<?php
/**
 * Plugin Name: BrandDad Eco Early HTML Cache
 * Description: Serves cached Directory guest home/listing/browse/product/feedback HTML during MU include (before heavier bds-* MUs load). Paired with bd-ecosystem-perf-mu.php writer.
 * Version: 1.1.63
 *
 * Must stay alphabetically early (aaa-*) so cache HITs skip most MU bootstrap cost.
 * WAVE 2: LC cookie strip removed (WAVE 1 stopped Set-Cookie at source; header_remove hung).
 * 1.1.24 — Cache guest membership/marketing shells (select-your-plan, help, contact, claim).
 * 1.1.25 — Cache guest /registration/; allow ?ref=/utm_* HITs (Partnero cookie set on early serve).
 * 1.1.26 — Same attr reuse for guest homepage `/` (Partnero/utm must not fall to 20s PHP).
 * 1.1.27 — Inject Directory GA4 (G-49THM9FMHY) into early HIT when disk shell predates the tag.
 * 1.1.28 — Kill theme #theme-preloader on early HIT (was mobile LCP; ~10s+ render delay).
 * 1.1.29 — Also hide home Elementor image-box widgets on early HIT (post-preloader LCP).
 * 1.1.30 — System font on hero LCP text in early CSS (cut webfont render delay).
 * 1.1.31 — Reserve #bds-wa-hero / search / type-doors min-heights on early HIT (CLS).
 * 1.1.32 — Mobile type-doors min-height ≈ final stack height (was 280px → 2100px CLS).
 * 1.1.33 — Header min-height reserve when Bootstrap CSS is deferred (LCP follow-up).
 * 1.1.34 — Desktop header/logo/nav reserves to cut CLS from deferred Bootstrap/theme CSS.
 * 1.1.35 — Cache gen prod0821lcp10 (static hero search / Finder off LCP path).
 * 1.1.36 — Cache gen prod0821lcp10b (Finder 30s / no place-script idle).
 * 1.1.37 — Do not ignore ?bds_gift_guest= (Gyfty Telegram guest checkout must run PHP).
 * 1.1.38 — Also do not ignore ?gift_guest= (StackCDN / dual-flag Telegram links).
 * 1.1.39 — Send HSTS / XFO / nosniff / Referrer-Policy on cache HIT (WP send_headers never runs).
 * 1.1.40 — Cache gen prod0823lh1 (Directory home WebP / main landmark / CLS cards).
 * 1.1.41 — Exact Directory Host match (no substring Host poison); Permissions-Policy on HIT.
 * 1.1.42 — Cache gen prod0823lh3 + Cache-Tag; guest home s-maxage 300 (MIA StackCDN bust).
 * 1.1.44 — Strip X-Powered-By on cache HIT (no visual chrome change).
 * 1.1.45 — Cache gen prod0823lh4 (unused CSS drop + a11y label-name).
 * 1.1.46 — Signed Gyfty order handoff/session always bypasses shared HTML.
 * 1.1.47 — Homepage/cache HIT uses BrandDad /favicon.ico + 48/192 PNG (aa0 rewriter).
 * 1.1.50 — CSP Report-Only + COOP same-origin-allow-popups on early HIT (Rafter headers).
 * 1.1.51 — Strip generator meta fingerprints from early HIT HTML (Elementor version leak).
 * 1.1.52 — Directory home early HIT uses longer CDN s-maxage to avoid slow public MISS rebuilds.
 * 1.1.53 — Shared private-request guard; cosmetic early-HIT patches stay in memory.
 * 1.1.54 — Key all-listings cache by type/city/category; allow cached in_loc browse.
 * 1.1.63 — Validate the current homepage after demoting its retained discovery-section H1.
 * 1.1.62 — Accept the current Directory homepage shell and cache category/location indexes.
 * 1.1.61 — Allow tagged EN/ES homepage copy; refuse leftover mixed Spanish and compose below 1.5.35.
 * 1.1.60 — Refuse homepage HIT that still mixes Spanish into the English hero.
 * 1.1.59 — Strip unused-CSS dumps from homepage early HIT so phones are not served 2MB.
 * 1.1.58 — Refuse a homepage disk HIT whose heading is the old WhatsApp line or has two H1s.
 * 1.1.57 — New HTML cache generation so the homepage is not a 7-hour-old heading shell.
 * 1.1.56 — Do not serve cached /contact-us/ HTML so conversion heading rewrites can run.
 * 1.1.55 — Internal attributed browse links reuse the public disk shell and stamp cookies.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BD_ECO_EARLY_HTML_VER' ) ) {
	return;
}
define( 'BD_ECO_EARLY_HTML_VER', '1.1.63' );
if ( ! defined( 'BD_ECO_HTML_CACHE_GEN' ) ) {
	define( 'BD_ECO_HTML_CACHE_GEN', 'prod1201dir06816' );
}

/**
 * Safe browser headers on early HIT. WP send_headers / harden MU never run on this path.
 * No enforcing Content-Security-Policy — Elementor / Stripe / checkout need inline scripts.
 * COOP is same-origin-allow-popups (not same-origin) so checkout/OAuth popups keep working.
 *
 * @return void
 */
function bd_eco_early_html_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	if ( function_exists( 'header_remove' ) ) {
		header_remove( 'X-Powered-By' );
	}
	$have = array();
	foreach ( headers_list() as $h ) {
		$p = strpos( $h, ':' );
		if ( false !== $p ) {
			$have[ strtolower( trim( substr( $h, 0, $p ) ) ) ] = true;
		}
	}
	if ( empty( $have['x-frame-options'] ) ) {
		header( 'X-Frame-Options: SAMEORIGIN', false );
	}
	if ( empty( $have['referrer-policy'] ) ) {
		header( 'Referrer-Policy: strict-origin-when-cross-origin', false );
	}
	if ( empty( $have['x-content-type-options'] ) ) {
		header( 'X-Content-Type-Options: nosniff', false );
	}
	$https = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== strtolower( (string) $_SERVER['HTTPS'] ) )
		|| ( isset( $_SERVER['SERVER_PORT'] ) && '443' === (string) $_SERVER['SERVER_PORT'] )
		|| ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ) );
	if ( $https && empty( $have['strict-transport-security'] ) ) {
		header( 'Strict-Transport-Security: max-age=15552000; includeSubDomains', false );
	}
	if ( empty( $have['permissions-policy'] ) ) {
		header( 'Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(self)', false );
	}
	if ( empty( $have['cross-origin-opener-policy'] ) ) {
		header( 'Cross-Origin-Opener-Policy: same-origin-allow-popups', false );
	}
	if ( empty( $have['content-security-policy-report-only'] ) && empty( $have['content-security-policy'] ) ) {
		$csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; "
			. "form-action 'self' https:; img-src 'self' data: blob: https:; font-src 'self' data: https:; "
			. "style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https:; "
			. "connect-src 'self' https: wss:; frame-src 'self' https:; media-src 'self' https: blob:; "
			. "worker-src 'self' blob:; upgrade-insecure-requests";
		header( 'Content-Security-Policy-Report-Only: ' . $csp, false );
	}
}

/**
 * Paths safe for anonymous disk HTML (must stay in sync with bd-ecosystem-perf-mu.php).
 *
 * @param string $path Request path.
 * @return bool
 */
function bd_eco_early_html_path_ok( $path ) {
	if ( '/' === $path || '' === $path ) {
		return true;
	}
	if ( preg_match( '#^/listing/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/all-listings/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/(all-categories|all-locations)/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/search-result/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/single-category/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/(location|locations)/[^/]+/?$#', $path ) ) {
		return true;
	}
	// Guest Woo product singles + shop/category archives (never cart/checkout).
	if ( preg_match( '#^/product/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/product-category/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/shop/?$#', $path ) ) {
		return true;
	}
	// Public feedback board (guest HTML only; logged-in cookies already skip).
	if ( preg_match( '#^/feedback/?$#', $path ) ) {
		return true;
	}
	// Membership / help / claim / registration shells (guest HTML; never cart/checkout/dashboard).
	if ( preg_match( '#^/(select-your-plan|help|claim-your-business-listing-branddad-directory|registration)/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/(ai-network|autopilot|engagement|account|sign-in|ai-social-marketing|ai-ads|cart|checkout|my-account)/#', $path ) ) {
		return false;
	}
	return false;
}

/**
 * Guest shells where attribution query may reuse the same disk HTML.
 * Partnero/revenue cookies are stamped on early HIT (see bd_eco_early_html_stamp_attr_cookies).
 *
 * @param string $path Request path.
 * @return bool
 */
function bd_eco_early_html_attr_reuse_path( $path ) {
	if ( '/' === $path || '' === $path ) {
		return true;
	}
	return (bool) preg_match( '#^/(registration|all-listings|all-categories|all-locations|single-category|single-location|location|locations|search-result)(/|$)#', $path );
}

/**
 * Tracking keys that must not bust disk HTML.
 * Attribution params (utm_*, ref, partnero) normally force MISS — except homepage `/`
 * and /registration/ where early HIT stamps Partnero cookies (see attr_reuse_path).
 * Only ad-click noise (fbclid/gclid/…) stays ignorable. ?nocache= still forces MISS.
 *
 * @param string $qk Query key.
 * @return bool
 */
function bd_eco_early_html_query_ignored( $qk ) {
	$qk = (string) $qk;
	// Gyfty guest checkout — must miss disk HTML so the gate MU can set a cookie and show ATC.
	if ( in_array( strtolower( $qk ), array( 'bds_gift_guest', 'gift_guest', 'bds_gyfty_token' ), true ) ) {
		return false;
	}
	return (bool) preg_match( '/^(bds_|bd_|fbclid|gclid|msclkid|ttclid|srsltid|_ga|_gl|mc_|cky_)/i', $qk );
}

/**
 * @return string
 */
function bd_eco_early_html_request_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = parse_url( $uri, PHP_URL_PATH );
	if ( ! is_string( $path ) || $path === '' ) {
		$path = '/';
	}
	return $path;
}

/**
 * Allowlisted Directorist browse query only (never ?s= / nocache / filters spam).
 *
 * @return bool
 */
function bd_eco_early_html_query_ok() {
	if ( empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	if ( isset( $_GET['nocache'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	$path      = bd_eco_early_html_request_path();
	$attr_reuse = bd_eco_early_html_attr_reuse_path( $path );
	// Attribution landings must hit PHP (cookies + no CDN store) — except home/registration reuse.
	$attr_keys = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'ref', 'partnero' );
	foreach ( $attr_keys as $ak ) {
		if ( ! empty( $_GET[ $ak ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			if ( $attr_reuse ) {
				continue;
			}
			return false;
		}
	}
	$allow = array(
		'in_cat'         => true,
		'in_loc'         => true,
		'directory_type' => true,
		'paged'          => true,
		'page'           => true,
		's'              => true,
		'q'              => true,
	);
	foreach ( array_keys( $_GET ) as $qk ) { // phpcs:ignore WordPress.Security.NonceVerification
		$qk = (string) $qk;
		if ( 0 === stripos( $qk, 'bds_' ) || 0 === stripos( $qk, 'bd_' ) || 'gift_guest' === strtolower( $qk ) ) {
			return false;
		}
		if ( 'preview' === $qk || 'rest_route' === $qk ) {
			return false;
		}
		if ( bd_eco_early_html_query_ignored( $qk ) ) {
			continue;
		}
		if ( $attr_reuse && in_array( $qk, $attr_keys, true ) ) {
			continue;
		}
		if ( empty( $allow[ $qk ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Stamp Partnero (+ light revenue) cookies on early HTML HIT so ?ref= stays attributed
 * without a full WordPress bootstrap.
 *
 * @return bool True when any attribution cookie was stamped.
 */
function bd_eco_early_html_stamp_attr_cookies() {
	if ( headers_sent() ) {
		return false;
	}
	$stamped = false;
	$secure  = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== strtolower( (string) $_SERVER['HTTPS'] ) )
		|| ( isset( $_SERVER['SERVER_PORT'] ) && '443' === (string) $_SERVER['SERVER_PORT'] )
		|| ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ) );
	$ref     = '';
	if ( ! empty( $_GET['ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$raw_in = (string) $_GET['ref']; // phpcs:ignore WordPress.Security.NonceVerification
		$raw    = strtolower( trim( (string) ( function_exists( 'wp_unslash' ) ? wp_unslash( $raw_in ) : $raw_in ) ) );
		if ( preg_match( '/^[a-z0-9_-]{4,64}$/', $raw ) ) {
			$ref = $raw;
		}
	}
	$ttl = 30 * ( defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400 );
	if ( $ref !== '' ) {
		$existing = ! empty( $_COOKIE['partnero_partner'] ) ? strtolower( trim( (string) ( function_exists( 'wp_unslash' ) ? wp_unslash( $_COOKIE['partnero_partner'] ) : $_COOKIE['partnero_partner'] ) ) ) : '';
		if ( $existing !== $ref ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
			setcookie( 'partnero_partner', $ref, time() + $ttl, '/', '', $secure, false );
			$_COOKIE['partnero_partner'] = $ref;
			$stamped                    = true;
		}
	}
	$attr = array();
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'ref' ) as $k ) {
		if ( empty( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			continue;
		}
		$raw = (string) ( function_exists( 'wp_unslash' ) ? wp_unslash( $_GET[ $k ] ) : $_GET[ $k ] ); // phpcs:ignore WordPress.Security.NonceVerification
		$v   = strtolower( trim( $raw ) );
		$v   = preg_replace( '/[^a-z0-9_\-.:%]/', '', $v );
		if ( is_string( $v ) && $v !== '' && strlen( $v ) <= 120 ) {
			$attr[ $k ] = $v;
		}
	}
	if ( $attr ) {
		$attr['landed_host'] = 'directory';
		$attr['landed_path'] = bd_eco_early_html_request_path();
		$json                = function_exists( 'wp_json_encode' ) ? wp_json_encode( $attr ) : json_encode( $attr );
		if ( is_string( $json ) && strlen( $json ) <= 1900 ) {
			if ( empty( $_COOKIE['bds_attr_ft'] ) ) {
				// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
				setcookie( 'bds_attr_ft', $json, time() + $ttl, '/', '', $secure, true );
				$_COOKIE['bds_attr_ft'] = $json;
			}
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
			setcookie( 'bds_attr_lt', $json, time() + $ttl, '/', '', $secure, true );
			$_COOKIE['bds_attr_lt'] = $json;
			$stamped                = true;
		}
	}
	return $stamped;
}

/**
 * @return string
 */
function bd_eco_early_html_query_suffix() {
	$path = bd_eco_early_html_request_path();
	$browse_ignore_filters = (bool) preg_match( '#^/(single-category|location|locations)(/|$)#', $path );
	$keys                    = $browse_ignore_filters
		? array( 'paged', 'page' )
		: array( 'directory_type', 'in_cat', 'in_loc', 'paged', 'page', 's', 'q' );
	$parts = array();
	foreach ( $keys as $k ) {
		if ( ! isset( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			continue;
		}
		$v = (string) $_GET[ $k ]; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $v === '' ) {
			continue;
		}
		if ( 's' === $k || 'q' === $k ) {
			$v = strtolower( trim( preg_replace( '/\s+/', ' ', $v ) ) );
		}
		$parts[] = $k . '=' . rawurlencode( $v );
	}
	sort( $parts );
	return $parts ? ( '|' . implode( '&', $parts ) ) : '';
}

/**
 * Resolve Directory Measurement ID for early inject (private file / no WP options).
 * Never returns Social G-S4W6BZ1TWG.
 *
 * @return string
 */
function bd_eco_early_html_ga4_mid() {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$cached = '';
	$path   = WP_CONTENT_DIR . '/uploads/private/bds_directory_ga4_id.txt';
	if ( ! is_readable( $path ) ) {
		return $cached;
	}
	$raw = strtoupper( trim( (string) file_get_contents( $path ) ) );
	if ( ! preg_match( '/^G-[A-Z0-9]{6,}$/', $raw ) ) {
		return $cached;
	}
	if ( 'G-S4W6BZ1TWG' === $raw ) {
		return $cached;
	}
	$cached = $raw;
	return $cached;
}

/**
 * Minimal gtag bootstrap matching bds-directory-ga4-mu.php (page_view only; no PII).
 *
 * @param string $mid Measurement ID.
 * @return string
 */
function bd_eco_early_html_ga4_snippet( $mid ) {
	$mid = strtoupper( trim( (string) $mid ) );
	if ( ! preg_match( '/^G-[A-Z0-9]{6,}$/', $mid ) || 'G-S4W6BZ1TWG' === $mid ) {
		return '';
	}
	$src = 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $mid );
	$out  = "<!-- BDS Directory GA4 early-" . BD_ECO_EARLY_HTML_VER . " -->\n";
	$out .= '<script async src="' . htmlspecialchars( $src, ENT_QUOTES, 'UTF-8' ) . '"></script>' . "\n";
	$out .= "<script data-bds-dir-ga4=\"1\">\n";
	$out .= "window.dataLayer=window.dataLayer||[];\n";
	$out .= "function gtag(){dataLayer.push(arguments);}\n";
	$out .= "gtag('js', new Date());\n";
	$out .= "gtag('config','" . $mid . "',{send_page_view:true,anonymize_ip:true});\n";
	$out .= "</script>\n";
	return $out;
}

/**
 * Theme OneListing preloader was the mobile LCP element (full-viewport SVG overlay
 * until JS faded it). Hide + strip so real hero text paints as LCP.
 *
 * @param string $html Cached HTML.
 * @return string
 */
function bd_eco_early_html_kill_preloader( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$css = '<style id="bd-eco-kill-preloader">#theme-preloader,#preloader{display:none!important;visibility:hidden!important;opacity:0!important;pointer-events:none!important;background:none!important;background-image:none!important;width:0!important;height:0!important;max-height:0!important;overflow:hidden!important;position:absolute!important;left:-9999px!important}'
		. 'body.home .elementor-widget-image-box,body.home .elementor-image-box-wrapper,body.home [data-bds-dpo-hide]{display:none!important}'
		. 'body.home .bds-wah,body.home .bds-wah__title,body.home .bds-wah__lead,body.home #bds-wa-hero{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif!important}'
		. 'body.home #bds-wa-hero,body.home .bds-wah{min-height:min(92vh,1100px);box-sizing:border-box}'
		. 'body.home .bds-wah__search{min-height:58px}'
		. 'body.home #site-header.menu-area,body.home #site-header .theme-header-menu-full{min-height:56px;box-sizing:border-box}'
		. 'body.home #site-header .container{width:100%;max-width:1140px;margin-left:auto;margin-right:auto;padding-left:15px;padding-right:15px;box-sizing:border-box}'
		. 'body.home #site-header .row{display:flex;flex-wrap:wrap;align-items:center;margin-left:-15px;margin-right:-15px}'
		. 'body.home #site-header [class*="col-"]{position:relative;width:100%;padding-left:15px;padding-right:15px;box-sizing:border-box}'
		. 'body.home #site-header img{max-width:100%;height:auto;vertical-align:middle}'
		. 'body.home #site-header .theme-logo img,body.home #site-header .custom-logo,body.home #site-header .custom-logo-link img{display:block;max-height:44px;width:auto;height:auto}'
		. 'body.home #bds-dir-types,body.home .bds-dtd{min-height:420px;box-sizing:border-box}'
		. '@media(min-width:992px){body.home #site-header.menu-area,body.home #site-header .theme-header-menu-full{min-height:72px}'
		. 'body.home #site-header .theme-logo img,body.home #site-header .custom-logo,body.home #site-header .custom-logo-link img{max-height:48px}'
		. 'body.home #site-header .theme-main-navigation-inner,body.home #site-header .theme-header-menu-right{min-height:48px}'
		. 'body.home #bds-wa-hero .bds-wah__inner,body.home .bds-wah__inner{max-width:1140px;margin-left:auto;margin-right:auto;padding-left:15px;padding-right:15px;box-sizing:border-box}}'
		. '@media(max-width:900px){body.home #bds-dir-types,body.home .bds-dtd{min-height:920px}}'
		. '@media(max-width:620px){body.home #bds-dir-types,body.home .bds-dtd{min-height:2100px}}'
		. 'body.home .directorist-listing-single .directorist-thumnail-card,body.home .directorist-listing-single figure{aspect-ratio:4/3;overflow:hidden}'
		. 'body.home .directorist-thumnail-card-front-img{width:100%;height:auto;aspect-ratio:4/3;object-fit:cover}'
		. 'body.home .bd-home-blog__media{min-height:180px;aspect-ratio:3/2;display:block;overflow:hidden}'
		. 'body.home .bd-home-blog__media img{width:100%;height:100%;object-fit:cover;display:block}</style>';
	if ( preg_match( '/<style\s+id=(["\'])bd-eco-kill-preloader\1[^>]*>.*?<\/style>/is', $html ) ) {
		$html = preg_replace( '/<style\s+id=(["\'])bd-eco-kill-preloader\1[^>]*>.*?<\/style>/is', $css, $html, 1 );
	} elseif ( preg_match( '/<\/head>/i', $html ) ) {
		$html = preg_replace( '/<\/head>/i', $css . '</head>', $html, 1 );
	} else {
		$html = $css . $html;
	}
	$stripped = preg_replace( '#<div\s+id=(["\'])theme-preloader\1[^>]*>\s*</div>#i', '', $html );
	if ( is_string( $stripped ) && $stripped !== '' ) {
		$html = $stripped;
	}
	return $html;
}

/**
 * Ensure early disk HTML includes Directory GA4 config (inject before </head>).
 *
 * @param string $html Cached HTML.
 * @return string
 */
function bd_eco_early_html_ensure_ga4( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$mid = bd_eco_early_html_ga4_mid();
	if ( $mid === '' ) {
		return $html;
	}
	if ( false !== strpos( $html, 'data-bds-dir-ga4' ) || false !== strpos( $html, $mid ) ) {
		return $html;
	}
	// Refuse if Social id somehow present in shell.
	if ( false !== strpos( $html, 'G-S4W6BZ1TWG' ) ) {
		return $html;
	}
	$snip = bd_eco_early_html_ga4_snippet( $mid );
	if ( $snip === '' ) {
		return $html;
	}
	if ( preg_match( '/<\/head>/i', $html ) ) {
		return preg_replace( '/<\/head>/i', $snip . '</head>', $html, 1 );
	}
	return $snip . $html;
}

/**
 * Google Search needs 48x48+ PNG/ICO favicons. Perf WebP rewrite must not win on icon links.
 *
 * @param string $html Cached HTML.
 * @return string
 */
function bd_eco_early_html_ensure_favicon_png( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( function_exists( 'bds_dir_favicon_html_png_icons' ) ) {
		$rewritten = bds_dir_favicon_html_png_icons( $html );
		if ( is_string( $rewritten ) && $rewritten !== '' ) {
			return $rewritten;
		}
	}
	$out = preg_replace(
		'#((?:rel=["\'](?:shortcut )?icon["\'][^>]*href=["\']|rel=["\']apple-touch-icon[^"\']*["\'][^>]*href=["\']|name=["\']msapplication-TileImage["\'][^>]*content=["\'])https://directory\.branddad\.social/wp-content/uploads/2026/07/cropped-8-[0-9]+x[0-9]+)\.webp#i',
		'$1.png',
		$html
	);
	return is_string( $out ) ? $out : $html;
}

/**
 * Drop Bunny unused-CSS dumps. String search so a 2MB tag cannot skip PCRE.
 *
 * @param string $html HTML.
 * @return string
 */
function bd_eco_early_html_strip_bqucss( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return is_string( $html ) ? $html : '';
	}
	foreach ( array( 'id="bqucss-used-css-inline-css"', "id='bqucss-used-css-inline-css'" ) as $id ) {
		$p = stripos( $html, $id );
		if ( false === $p ) {
			continue;
		}
		$start = strripos( substr( $html, 0, $p ), '<style' );
		if ( false === $start ) {
			continue;
		}
		$end = stripos( $html, '</style>', $p );
		if ( false === $end ) {
			continue;
		}
		$html = substr( $html, 0, $start ) . substr( $html, $end + 8 );
	}
	return $html;
}

/**
 * Homepage: keep WA hero H1; demote section H1 bands to h2 on early disk HIT.
 *
 * @param string $html HTML.
 * @return string
 */
function bd_eco_early_html_home_cache_ok( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return false;
	}
	$current_home = false !== strpos( $html, 'branddad-directory-redesign' )
		&& false !== strpos( $html, 'id="bdd-title"' )
		&& false !== strpos( $html, 'Find What You Need Near You' );
	if ( $current_home ) {
		$normalized = bd_eco_early_html_home_single_h1( $html );
		return is_string( $normalized )
			&& substr_count( strtolower( $normalized ), '<h1' ) <= 1
			&& strlen( $normalized ) <= 900000;
	}
	if ( false !== strpos( $html, 'bd-home-blog__media--empty' ) ) {
		return false;
	}
	if ( false !== strpos( $html, 'Find a business. Message it on WhatsApp.' ) ) {
		return false;
	}
	$tagged = ( false !== strpos( $html, 'data-bds-copy="es"' ) ) || ( false !== strpos( $html, 'data-bds-copy-es="' ) );
	if ( ! $tagged && ( false !== strpos( $html, 'Listarlo es gratis' ) || false !== strpos( $html, 'Agregue su negocio' ) || false !== strpos( $html, 'Comida, eventos' ) ) ) {
		return false;
	}
	if ( false === strpos( $html, 'Find a business. See what it offers. Contact it.' ) ) {
		return false;
	}
	if ( substr_count( strtolower( $html ), '<h1' ) > 1 ) {
		return false;
	}
	if ( preg_match( '/data-bds-front-compose="([^"]+)"/', $html, $compose_ver ) && version_compare( $compose_ver[1], '1.5.35', '<' ) ) {
		return false;
	}
	if ( false === strpos( $html, 'id="bds-lang-switch"' ) ) {
		return false;
	}
	if ( strlen( $html ) > 900000 ) {
		return false;
	}
	return true;
}

function bd_eco_early_html_home_single_h1( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return is_string( $html ) ? $html : '';
	}
	if ( function_exists( 'bd_eco_perf_dir_home_single_h1' ) ) {
		return bd_eco_perf_dir_home_single_h1( $html );
	}
	if ( false !== strpos( $html, 'id="bdd-title"' ) ) {
		$html = preg_replace(
			'/<h1(\s+[^>]*class=(["\'])[^"\']*\bbds-wah__title\b[^"\']*\2[^>]*)>(.*?)<\/h1>/is',
			'<h2$1>$3</h2>',
			$html
		);
	}
	$html = preg_replace(
		'/<h1(\s+class="theme-section-title__title"[^>]*)>(.*?)<\/h1>/is',
		'<h2$1>$2</h2>',
		$html
	);
	return is_string( $html ) ? $html : '';
}

/**
 * @return void
 */
function bd_eco_early_html_maybe_serve() {
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/[\r\n\x00\t].*/', '', $host );
	$host = preg_replace( '/:\d+$/', '', $host );
	if ( 'directory.branddad.social' !== $host && 'www.directory.branddad.social' !== $host ) {
		return;
	}
	if ( function_exists( 'bds_dir_shared_cache_private_request' ) && bds_dir_shared_cache_private_request() ) {
		return;
	}
	if ( 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '' ) ) {
		return;
	}
	if ( ! bd_eco_early_html_query_ok() ) {
		return;
	}
	foreach ( array_keys( $_COOKIE ) as $ck ) {
		// Skip personalized commerce HTML; do NOT block on empty WC session cookies alone.
		if (
			0 === strpos( $ck, 'wordpress_logged_in_' )
			|| 0 === strpos( $ck, 'wp-settings-' )
			|| 0 === strpos( $ck, 'wp_woocommerce_session_' )
			|| 'woocommerce_items_in_cart' === $ck
			|| 'woocommerce_cart_hash' === $ck
			|| 'bds_tg_gift_guest' === $ck
			|| 'bds_gyfty_guest_session' === $ck
		) {
			return;
		}
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = parse_url( $uri, PHP_URL_PATH );
	if ( ! is_string( $path ) || $path === '' ) {
		$path = '/';
	}
	if ( ! bd_eco_early_html_path_ok( $path ) ) {
		return;
	}

	$dir  = WP_CONTENT_DIR . '/cache/bd-eco-html';
	$gen  = defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : 'prod1112';
	$key  = $host . '|' . $path . bd_eco_early_html_query_suffix() . '|' . $gen;
	$file = $dir . '/' . hash( 'sha256', $key ) . '.html';
	if ( ! is_file( $file ) ) {
		return;
	}
	$render_mtime = (int) filemtime( $file );
	$age       = time() - $render_mtime;
	$is_home   = ( '/' === $path ) && empty( $_GET['s'] ) && empty( $_GET['q'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$is_search = isset( $_GET['s'] ) || isset( $_GET['q'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$is_browse = (bool) preg_match( '#^/(all-listings|all-categories|all-locations|single-category|location|locations)(/|$)#', $path );
	$is_woo    = (bool) preg_match( '#^/(product|product-category|shop)(/|$)#', $path );
	$is_fb     = (bool) preg_match( '#^/feedback/?$#', $path );
	$is_reg    = (bool) preg_match( '#^/registration/?$#', $path );
	$ttl       = $is_search ? 180 : ( $is_home ? 21600 : ( $is_browse ? 10800 : ( $is_woo ? 600 : ( $is_fb ? 300 : ( $is_reg ? 1800 : 1800 ) ) ) ) );
	// Serve stale HTML while a background request regenerates (utm/ref must not fall to 20s PHP).
	$stale_grace = (int) min( $ttl, $is_home ? 7200 : ( $is_browse ? 3600 : 600 ) );
	$stale       = false;
	if ( $age < 0 ) {
		return;
	}
	if ( $age > $ttl ) {
		if ( $age > ( $ttl + $stale_grace ) ) {
			return;
		}
		$stale = true;
	}
	$html = file_get_contents( $file );
	if ( ! is_string( $html ) || strlen( $html ) < 500 ) {
		@unlink( $file );
		return;
	}
	if ( false !== stripos( $html, 'critical error' ) ) {
		@unlink( $file );
		return;
	}
	$html = bd_eco_early_html_strip_bqucss( $html );
	if ( false !== strpos( $path, '/listing/' ) ) {
		if ( false === strpos( $html, 'bds-gbp-rating-stack' ) && false === strpos( $html, 'data-bds-gbp' ) ) {
			return;
		}
	}
	if ( $is_home ) {
		$current_home = false !== strpos( $html, 'branddad-directory-redesign' ) && false !== strpos( $html, 'id="bdd-title"' );
		$legacy_home  = false !== strpos( $html, 'bds-gbp-card-js' ) || false !== strpos( $html, 'google-fallback' ) || false !== strpos( $html, 'data-bds-gbp' );
		if ( ! $current_home && ! $legacy_home ) {
			return;
		}
		if ( ! bd_eco_early_html_home_cache_ok( $html ) ) {
			@unlink( $file );
			return;
		}
	}
	if ( $is_search && false === stripos( $html, 'Search Results' ) && false === stripos( $html, 'search-result' ) ) {
		@unlink( $file );
		return;
	}
	if ( $is_woo ) {
		if ( false === stripos( $html, 'woocommerce' ) && false === stripos( $html, 'add-to-cart' ) && false === stripos( $html, 'single-product' ) ) {
			@unlink( $file );
			return;
		}
	}
	if ( $is_fb ) {
		if ( false === stripos( $html, 'bds-feedback' ) && false === stripos( $html, 'feedback' ) ) {
			@unlink( $file );
			return;
		}
	}
	if ( $is_reg ) {
		if ( false === stripos( $html, 'registration' ) && false === stripos( $html, 'directorist' ) && false === stripos( $html, 'atbdp' ) ) {
			@unlink( $file );
			return;
		}
		$stripped = bd_eco_early_html_strip_bqucss( $html );
		if ( is_string( $stripped ) && strlen( $stripped ) > 500 ) {
			$html = $stripped;
		}
	}

	// Early HIT skips wp_head — kill theme preloader (LCP) + inject Directory GA4 when
	// disk shell predates the tag (shop / plans / registration / claim / help).
	// Never Social G-S4W6BZ1TWG.
	$html         = bd_eco_early_html_kill_preloader( $html );
	$ga4_patched  = bd_eco_early_html_ensure_ga4( $html );
	if ( is_string( $ga4_patched ) ) {
		$html = $ga4_patched;
	}
	$fav_patched = bd_eco_early_html_ensure_favicon_png( $html );
	if ( is_string( $fav_patched ) ) {
		$html = $fav_patched;
	}
	if ( $is_home ) {
		$html = bd_eco_early_html_home_single_h1( $html );
	}

	$max_age  = $is_search ? 60 : ( $is_home ? 300 : ( $is_browse ? 180 : ( $is_woo ? 120 : ( $is_fb ? 60 : ( $is_reg ? 120 : 120 ) ) ) ) );
	$s_maxage = $is_search ? 120 : ( $is_home ? 1800 : ( $is_browse ? 900 : ( $is_woo ? 600 : ( $is_fb ? 300 : ( $is_reg ? 600 : 600 ) ) ) ) );
	$swr      = $is_search ? 60 : ( $is_home ? 600 : 180 );

	$has_attr = false;
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'ref', 'partnero' ) as $ak ) {
		if ( ! empty( $_GET[ $ak ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$has_attr = true;
			break;
		}
	}
	$attr_reuse_hit = $has_attr && bd_eco_early_html_attr_reuse_path( $path );
	if ( $attr_reuse_hit ) {
		bd_eco_early_html_stamp_attr_cookies();
	}

	if ( ! headers_sent() ) {
		header( 'Content-Type: text/html; charset=UTF-8' );
		bd_eco_early_html_security_headers();
		if ( $attr_reuse_hit ) {
			// Cookie landings: origin early HIT, do not advertise public CDN store.
			header( 'Cache-Control: private, max-age=0, s-maxage=0', true );
			header( 'CDN-Cache-Control: no-store', true );
			header( 'Surrogate-Control: no-store', true );
			header( 'X-BD-Dir-CDN: early-attr', true );
		} else {
			header( 'Cache-Control: public, max-age=' . $max_age . ', s-maxage=' . $s_maxage . ', stale-while-revalidate=' . $swr, true );
			header( 'CDN-Cache-Control: public, max-age=' . $s_maxage, true );
			header( 'Surrogate-Control: max-age=' . $s_maxage, true );
			header( 'Cache-Tag: bd-eco-html,bd-eco-early-' . BD_ECO_EARLY_HTML_VER . ',' . ( defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : 'gen' ), true );
			header( 'X-BD-Dir-CDN: early-' . BD_ECO_EARLY_HTML_VER, true );
		}
		header( 'X-BD-Eco-Cache: ' . ( $stale ? 'html-early-stale' : 'html-early' ) );
		header( 'X-BD-Eco-Cache-Age: ' . $age );
		header( 'X-BD-Eco-Early: ' . BD_ECO_EARLY_HTML_VER );
		if ( $stale ) {
			header( 'X-BD-Eco-Stale: 1', true );
		}
	}
	// Drop generator fingerprints from cached HTML (Elementor version string).
	$html = preg_replace( '/\s*<meta[^>]+name=[\'"]generator[\'"][^>]*>/i', '', $html );
	echo $html;
	exit;
}

bd_eco_early_html_maybe_serve();
