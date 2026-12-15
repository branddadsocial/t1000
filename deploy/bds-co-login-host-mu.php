<?php
/**
 * Plugin Name: BrandDad.co Login Host
 * Description: Keep login, register, account, and log-in controls on branddad.co. Does not retarget Social or Directory logins onto branddad.co. Does not replace look-lock, catalog, launch, featured, menu chrome, revenue, or jap.
 * Version: 0.1.0
 * Author: BrandDad Social
 *
 * Deploy: branddad.co wp-content/mu-plugins/bds-co-login-host-mu.php only.
 *
 * Secure design:
 * - Identity: none. Public URL rewrite only. No new auth, cookies, or sessions.
 * - AuthZ: HTTP_HOST allowlist (branddad.co / www.branddad.co). Social and Directory are a hard no-op.
 * - Ingestion: output buffer of WordPress HTML. Size cap 8MB. Request bytes never enter the regex.
 *   Destinations are hardcoded https://branddad.co (or the current .co host). Foreign login
 *   paths map to /my-account/ or /wp-login.php. Non-auth Directory/Social hrefs are left alone.
 * - Output: login_url / register_url / lostpassword_url / logout_url / Woo my-account permalink
 *   plus href/action rewrite and a same-origin click capture. No Stripe. No third-party keys.
 * - Secrets: none. Does not invent HMAC, panel, or assistant keys.
 * - Must not overwrite look-lock 0.1.49 / catalog 0.4.0 / launch 0.5.26 / featured 0.2.54 /
 *   menu chrome 1.0.21 / revenue 0.2.60 / jap 0.3.2-hard.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_CO_LOGIN_HOST_VER' ) ) {
	return;
}

define( 'BDS_CO_LOGIN_HOST_VER', '0.1.0' );
define( 'BDS_CO_LOGIN_HOST_HTML_MAX', 8000000 );

/**
 * @return string
 */
function bds_co_login_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/[\r\n\x00\t].*/', '', $host );
	$host = preg_replace( '/:\d+$/', '', (string) $host );
	return is_string( $host ) ? $host : '';
}

/**
 * @return bool
 */
function bds_co_login_is_co() {
	return in_array( bds_co_login_host(), array( 'branddad.co', 'www.branddad.co' ), true );
}

/**
 * @return bool
 */
function bds_co_login_is_social() {
	return in_array( bds_co_login_host(), array( 'branddad.social', 'www.branddad.social' ), true );
}

/**
 * @return bool
 */
function bds_co_login_is_directory() {
	return in_array( bds_co_login_host(), array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

/**
 * Other BrandDad hosts whose login/account URLs must not stay in branddad.co chrome.
 *
 * @return array<int,string>
 */
function bds_co_login_foreign_hosts() {
	return array(
		'branddad.social',
		'www.branddad.social',
		'directory.branddad.social',
		'www.directory.branddad.social',
	);
}

/**
 * @return string
 */
function bds_co_login_origin() {
	return 'www.branddad.co' === bds_co_login_host() ? 'https://www.branddad.co' : 'https://branddad.co';
}

/**
 * @param string $path
 * @return string
 */
function bds_co_login_path_only( $path ) {
	$path = (string) $path;
	$cut  = strpos( $path, '?' );
	if ( false !== $cut ) {
		$path = substr( $path, 0, $cut );
	}
	$cut = strpos( $path, '#' );
	if ( false !== $cut ) {
		$path = substr( $path, 0, $cut );
	}
	return '/' . ltrim( strtolower( $path ), '/' );
}

/**
 * Login / register / account / wp-login family. Not Directory listings or Social shop.
 *
 * @param string $path
 * @return bool
 */
function bds_co_login_is_auth_path( $path ) {
	$path = bds_co_login_path_only( $path );
	if ( false !== strpos( $path, 'wp-login.php' ) || false !== strpos( $path, 'wp-signup.php' ) ) {
		return true;
	}
	$norm = rtrim( $path, '/' );
	if ( '' === $norm ) {
		return false;
	}
	$exact = array(
		'/login',
		'/log-in',
		'/sign-in',
		'/signin',
		'/register',
		'/signup',
		'/sign-up',
		'/account-hub',
		'/account',
		'/lost-password',
		'/lostpassword',
		'/customer-logout',
	);
	if ( in_array( $norm, $exact, true ) ) {
		return true;
	}
	return 0 === strpos( $norm, '/my-account' );
}

/**
 * Map a foreign auth path onto the WooCommerce account that already exists on branddad.co.
 *
 * @param string $path
 * @return string
 */
function bds_co_login_local_path( $path ) {
	$path = bds_co_login_path_only( $path );
	if ( false !== strpos( $path, 'wp-login.php' ) ) {
		return '/wp-login.php';
	}
	if ( false !== strpos( $path, 'wp-signup.php' ) ) {
		return '/wp-login.php?action=register';
	}
	$norm = rtrim( $path, '/' );
	if ( in_array( $norm, array( '/lost-password', '/lostpassword' ), true ) ) {
		return '/my-account/lost-password/';
	}
	if ( '/customer-logout' === $norm || '/my-account/customer-logout' === $norm ) {
		return '/my-account/customer-logout/';
	}
	if ( 0 === strpos( $norm, '/my-account' ) ) {
		$rest = substr( $norm, strlen( '/my-account' ) );
		$rest = is_string( $rest ) ? trim( $rest, '/' ) : '';
		return '' === $rest ? '/my-account/' : '/my-account/' . $rest . '/';
	}
	return '/my-account/';
}

/**
 * @param string $url
 * @return string
 */
function bds_co_login_rewrite_url( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return $url;
	}
	$trim = trim( $url );
	if ( '' === $trim || '#' === $trim[0] || 0 === stripos( $trim, 'mailto:' ) || 0 === stripos( $trim, 'javascript:' ) || 0 === stripos( $trim, 'tel:' ) ) {
		return $url;
	}
	$parts = wp_parse_url( $trim );
	if ( ! is_array( $parts ) ) {
		return $url;
	}
	$host = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
	if ( '' === $host || ! in_array( $host, bds_co_login_foreign_hosts(), true ) ) {
		return $url;
	}
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
	if ( ! bds_co_login_is_auth_path( $path ) ) {
		return $url;
	}
	$local = bds_co_login_local_path( $path );
	if ( '/wp-login.php' === $local && ! empty( $parts['query'] ) ) {
		parse_str( (string) $parts['query'], $query );
		$action = isset( $query['action'] ) ? strtolower( (string) $query['action'] ) : '';
		if ( in_array( $action, array( 'register', 'lostpassword', 'rp', 'resetpass', 'confirmaction' ), true ) ) {
			$local = '/wp-login.php?action=' . rawurlencode( $action );
		}
	}
	return bds_co_login_origin() . $local;
}

/**
 * @param string $html
 * @return string
 */
function bds_co_login_rewrite_html( $html ) {
	if ( ! is_string( $html ) || '' === $html || strlen( $html ) > BDS_CO_LOGIN_HOST_HTML_MAX ) {
		return $html;
	}
	$out = preg_replace_callback(
		'/\b(href|action)=([\'"])([^\'"]+)\2/i',
		static function ( $m ) {
			$next = bds_co_login_rewrite_url( html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' ) );
			if ( ! is_string( $next ) || $next === $m[3] ) {
				return $m[0];
			}
			return $m[1] . '=' . $m[2] . esc_attr( $next ) . $m[2];
		},
		$html
	);
	return is_string( $out ) ? $out : $html;
}

/**
 * @param string $url
 * @return string
 */
function bds_co_login_force_own( $url ) {
	if ( ! bds_co_login_is_co() || ! is_string( $url ) ) {
		return $url;
	}
	$rewritten = bds_co_login_rewrite_url( $url );
	$parts     = wp_parse_url( $rewritten );
	$host      = is_array( $parts ) && isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
	if ( '' !== $host && ! in_array( $host, array( 'branddad.co', 'www.branddad.co' ), true ) ) {
		return bds_co_login_origin() . '/my-account/';
	}
	if ( '' === $host && bds_co_login_is_auth_path( (string) ( is_array( $parts ) && isset( $parts['path'] ) ? $parts['path'] : $url ) ) ) {
		return bds_co_login_origin() . bds_co_login_local_path( is_array( $parts ) && isset( $parts['path'] ) ? $parts['path'] : $url );
	}
	return $rewritten;
}

/**
 * @param string $login_url
 * @return string
 */
function bds_co_login_filter_login_url( $login_url ) {
	if ( ! bds_co_login_is_co() ) {
		return $login_url;
	}
	$forced = bds_co_login_force_own( $login_url );
	$host   = strtolower( (string) wp_parse_url( $forced, PHP_URL_HOST ) );
	if ( in_array( $host, array( 'branddad.co', 'www.branddad.co' ), true ) ) {
		return $forced;
	}
	return bds_co_login_origin() . '/my-account/';
}

/**
 * @param string $url
 * @param string $path
 * @return string
 */
function bds_co_login_filter_site_url( $url, $path = '' ) {
	if ( ! bds_co_login_is_co() ) {
		return $url;
	}
	$path = (string) $path;
	if ( false === strpos( $path, 'wp-login.php' ) && false === strpos( $path, 'wp-signup.php' ) && ! bds_co_login_is_auth_path( $path ) ) {
		return $url;
	}
	return bds_co_login_filter_login_url( $url );
}

/**
 * @param string $url
 * @return string
 */
function bds_co_login_filter_myaccount( $url ) {
	if ( ! bds_co_login_is_co() ) {
		return $url;
	}
	$forced = bds_co_login_force_own( $url );
	$host   = strtolower( (string) wp_parse_url( $forced, PHP_URL_HOST ) );
	if ( in_array( $host, array( 'branddad.co', 'www.branddad.co' ), true ) ) {
		return $forced;
	}
	return bds_co_login_origin() . '/my-account/';
}

/**
 * @return void
 */
function bds_co_login_buffer_start() {
	if ( ! bds_co_login_is_co() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( 'bds_co_login_rewrite_html' );
}

/**
 * Late capture for Elementor / Woo fragments that inject login hrefs after the buffer.
 *
 * @return void
 */
function bds_co_login_print_js() {
	if ( ! bds_co_login_is_co() || is_admin() ) {
		return;
	}
	$origin = bds_co_login_origin();
	?>
	<script id="bds-co-login-host-js" data-version="<?php echo esc_attr( BDS_CO_LOGIN_HOST_VER ); ?>">
	(function(){
	  var origin=<?php echo wp_json_encode( $origin ); ?>;
	  var foreign=["branddad.social","www.branddad.social","directory.branddad.social","www.directory.branddad.social"];
	  function pathOnly(p){
	    p=String(p||"/").split("?")[0].split("#")[0].toLowerCase();
	    return "/" + p.replace(/^\/+/, "");
	  }
	  function isAuth(p){
	    p=pathOnly(p);
	    if(p.indexOf("wp-login.php")!==-1||p.indexOf("wp-signup.php")!==-1)return true;
	    var n=p.replace(/\/+$/,"");
	    if(!n)return false;
	    if(["/login","/log-in","/sign-in","/signin","/register","/signup","/sign-up","/account-hub","/account","/lost-password","/lostpassword","/customer-logout"].indexOf(n)!==-1)return true;
	    return n.indexOf("/my-account")===0;
	  }
	  function localPath(p){
	    p=pathOnly(p);
	    if(p.indexOf("wp-login.php")!==-1)return "/wp-login.php";
	    if(p.indexOf("wp-signup.php")!==-1)return "/wp-login.php?action=register";
	    var n=p.replace(/\/+$/,"");
	    if(n==="/lost-password"||n==="/lostpassword")return "/my-account/lost-password/";
	    if(n==="/customer-logout"||n==="/my-account/customer-logout")return "/my-account/customer-logout/";
	    if(n.indexOf("/my-account")===0){
	      var rest=n.slice("/my-account".length).replace(/^\/+|\/+$/g,"");
	      return rest?("/my-account/"+rest+"/"):"/my-account/";
	    }
	    return "/my-account/";
	  }
	  function rewrite(href){
	    if(!href)return href;
	    var url;
	    try{url=new URL(href, origin+"/");}catch(e){return href;}
	    if(foreign.indexOf(url.hostname.toLowerCase())===-1)return href;
	    if(!isAuth(url.pathname))return href;
	    var next=origin+localPath(url.pathname);
	    if(url.pathname.toLowerCase().indexOf("wp-login.php")!==-1){
	      var action=(url.searchParams.get("action")||"").toLowerCase();
	      if(["register","lostpassword","rp","resetpass","confirmaction"].indexOf(action)!==-1){
	        next=origin+"/wp-login.php?action="+encodeURIComponent(action);
	      }
	    }
	    return next;
	  }
	  function scan(root){
	    (root.querySelectorAll?root.querySelectorAll("a[href],form[action]"):[]).forEach(function(el){
	      var attr=el.tagName==="FORM"?"action":"href";
	      var next=rewrite(el.getAttribute(attr));
	      if(next && next!==el.getAttribute(attr))el.setAttribute(attr,next);
	    });
	  }
	  scan(document);
	  document.addEventListener("click",function(e){
	    var a=e.target && e.target.closest && e.target.closest("a[href]");
	    if(!a)return;
	    var next=rewrite(a.getAttribute("href"));
	    if(next && next!==a.getAttribute("href"))a.setAttribute("href",next);
	  },true);
	})();
	</script>
	<?php
}

if ( function_exists( 'add_action' ) && function_exists( 'add_filter' ) ) {
	add_action( 'template_redirect', 'bds_co_login_buffer_start', 20 );
	add_action( 'wp_footer', 'bds_co_login_print_js', 99 );
	add_filter( 'login_url', 'bds_co_login_filter_login_url', 99 );
	add_filter( 'register_url', 'bds_co_login_filter_login_url', 99 );
	add_filter( 'lostpassword_url', 'bds_co_login_filter_login_url', 99 );
	add_filter( 'logout_url', 'bds_co_login_filter_login_url', 99 );
	add_filter( 'site_url', 'bds_co_login_filter_site_url', 99, 2 );
	add_filter( 'woocommerce_get_myaccount_page_permalink', 'bds_co_login_filter_myaccount', 99 );
	add_filter( 'woocommerce_login_redirect', 'bds_co_login_filter_myaccount', 99 );
	add_filter( 'woocommerce_registration_redirect', 'bds_co_login_filter_myaccount', 99 );
	add_filter( 'login_redirect', 'bds_co_login_filter_myaccount', 99 );
}
