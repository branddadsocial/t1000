<?php
/**
 * branddad.co login-host rules. No WordPress.
 */

function co_login_fail( $message ) {
	fwrite( STDERR, 'FAIL: ' . $message . "\n" );
	exit( 1 );
}

function co_login_expect( $condition, $message ) {
	if ( ! $condition ) {
		co_login_fail( $message );
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ );
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action() {}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter() {}
}
if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return false;
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return wp_parse_url_compat( $url, $component );
	}
	function wp_parse_url_compat( $url, $component = -1 ) {
		$parts = parse_url( $url );
		if ( false === $parts ) {
			return null;
		}
		if ( -1 === $component ) {
			return $parts;
		}
		$map = array(
			PHP_URL_SCHEME   => 'scheme',
			PHP_URL_HOST     => 'host',
			PHP_URL_PORT     => 'port',
			PHP_URL_USER     => 'user',
			PHP_URL_PASS     => 'pass',
			PHP_URL_PATH     => 'path',
			PHP_URL_QUERY    => 'query',
			PHP_URL_FRAGMENT => 'fragment',
		);
		$key = isset( $map[ $component ] ) ? $map[ $component ] : null;
		return ( null !== $key && isset( $parts[ $key ] ) ) ? $parts[ $key ] : null;
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}

$file = dirname( __DIR__ ) . '/deploy/bds-co-login-host-mu.php';
co_login_expect( is_file( $file ), 'login-host MU exists' );
require_once $file;

$source = file_get_contents( $file );

co_login_expect( false !== strpos( $source, 'Version: 0.1.1' ), 'stamps 0.1.1' );
co_login_expect( '0.1.1' === BDS_CO_LOGIN_HOST_VER, 'version constant matches' );
co_login_expect( false !== strpos( $source, 'branddad.co' ), 'branddad.co host allowlist is present' );
co_login_expect( false !== strpos( $source, 'look-lock 0.1.49' ), 'documents that look-lock stays locked' );
co_login_expect( false !== strpos( $source, 'catalog 0.4.0' ), 'documents that catalog stays locked' );
co_login_expect( false !== strpos( $source, 'launch 0.5.26' ), 'documents that launch stays locked' );
co_login_expect( false !== strpos( $source, 'featured 0.2.54' ), 'documents that featured stays locked' );
co_login_expect( false !== strpos( $source, 'menu chrome 1.0.21' ), 'documents that menu chrome stays locked' );
co_login_expect( false !== strpos( $source, 'revenue 0.2.60' ), 'documents that revenue stays locked' );
co_login_expect( false !== strpos( $source, 'jap 0.3.2-hard' ), 'documents that jap stays locked' );
co_login_expect( false === strpos( $source, 'BDS_JAP' ), 'does not invent a JAP key' );
co_login_expect( false === strpos( $source, 'BDS_ACCOUNT_LINK_SECRET' ), 'does not name an account-link secret' );
co_login_expect( false === stripos( $source, 'FORMWISE' ), 'does not name FormWise keys' );
co_login_expect( false === stripos( $source, '#25d366' ), 'WhatsApp green is absent' );
co_login_expect( false === strpos( basename( $file ), 'look-lock' ), 'this MU is not look-lock' );
co_login_expect( false === strpos( $source, '000-bds-directory-look-lock-mu.php' ), 'does not overwrite the look-lock file' );

$_SERVER['HTTP_HOST'] = "branddad.co\r\nX-Injected: 1";
co_login_expect( 'branddad.co' === bds_co_login_host(), 'host header CRLF is stripped' );
$_SERVER['HTTP_HOST'] = 'branddad.co:443';
co_login_expect( 'branddad.co' === bds_co_login_host(), 'host port is stripped' );
$_SERVER['HTTP_HOST'] = 'branddad.co';
co_login_expect( true === bds_co_login_is_co(), 'branddad.co is in scope' );
co_login_expect( false === bds_co_login_is_social(), 'Social is not treated as .co' );
co_login_expect( false === bds_co_login_is_directory(), 'Directory is not treated as .co' );

$_SERVER['HTTP_HOST'] = 'branddad.social';
co_login_expect( false === bds_co_login_is_co(), 'Social host is a no-op for this MU' );
$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
co_login_expect( false === bds_co_login_is_co(), 'Directory host is a no-op for this MU' );
$_SERVER['HTTP_HOST'] = 'branddad.co';

co_login_expect( 'https://branddad.co/my-account/' === bds_co_login_rewrite_url( 'https://directory.branddad.social/sign-in/' ), 'Directory sign-in becomes .co my-account' );
co_login_expect( 'https://branddad.co/my-account/' === bds_co_login_rewrite_url( 'https://branddad.social/my-account/' ), 'Social my-account becomes .co my-account' );
co_login_expect( 'https://branddad.co/my-account/' === bds_co_login_rewrite_url( 'https://branddad.social/account-hub/' ), 'Social account-hub becomes .co my-account' );
co_login_expect( 'https://branddad.co/my-account/' === bds_co_login_rewrite_url( 'https://www.branddad.social/login' ), 'Social /login becomes .co my-account' );
co_login_expect( 'https://branddad.co/my-account/' === bds_co_login_rewrite_url( 'https://directory.branddad.social/register/' ), 'Directory register becomes .co my-account' );
co_login_expect( 'https://branddad.co/wp-login.php' === bds_co_login_rewrite_url( 'https://branddad.social/wp-login.php' ), 'Social wp-login stays wp-login on .co' );
co_login_expect( 'https://branddad.co/wp-login.php?action=register' === bds_co_login_rewrite_url( 'https://branddad.social/wp-login.php?action=register&redirect_to=https://branddad.social/' ), 'register action is kept and foreign redirect_to is dropped' );
co_login_expect( 'https://branddad.co/wp-login.php?action=lostpassword' === bds_co_login_rewrite_url( 'https://directory.branddad.social/wp-login.php?action=lostpassword' ), 'Directory wp-login lostpassword stays lostpassword on .co' );
co_login_expect( 'https://branddad.co/my-account/lost-password/' === bds_co_login_rewrite_url( 'https://branddad.social/my-account/lost-password/' ), 'lost-password suffix is kept on .co' );

$keep_dir   = 'https://directory.branddad.social/add-listing/';
$keep_svc   = 'https://branddad.social/services/';
$keep_home  = 'https://directory.branddad.social/';
$keep_local = 'https://branddad.co/my-account/';
co_login_expect( $keep_dir === bds_co_login_rewrite_url( $keep_dir ), 'Directory add-listing is not retargeted' );
co_login_expect( $keep_svc === bds_co_login_rewrite_url( $keep_svc ), 'Social services is not retargeted' );
co_login_expect( $keep_home === bds_co_login_rewrite_url( $keep_home ), 'Directory homepage is not retargeted' );
co_login_expect( $keep_local === bds_co_login_rewrite_url( $keep_local ), 'already-local my-account is unchanged' );

$html = '<header><a class="login" href="https://directory.branddad.social/sign-in/">Log in</a>'
	. '<a class="account" href="https://branddad.social/my-account/">My Account</a>'
	. '<a class="register" href="https://branddad.social/account-hub/">Register</a>'
	. '<a class="lost" href="https://directory.branddad.social/wp-login.php?action=lostpassword">Lost your password?</a>'
	. '<a class="dir" href="https://directory.branddad.social/">Directory</a>'
	. '<a class="social" href="https://branddad.social/services/">branddad.social</a>'
	. '<p>Join Directory or <a class="signin" href="https://directory.branddad.social/sign-in/">sign in</a></p>'
	. '</header>';
$out = bds_co_login_rewrite_html( $html );
co_login_expect( false !== strpos( $out, 'href="https://branddad.co/my-account/"' ), 'HTML login hrefs land on branddad.co' );
co_login_expect( 4 === substr_count( $out, 'href="https://branddad.co/my-account/"' ), 'Log in, My Account, Register, and sign in all stay on .co' );
co_login_expect( false !== strpos( $out, 'href="https://branddad.co/wp-login.php?action=lostpassword"' ), 'Lost password stays on branddad.co wp-login' );
$form = '<form action="https://directory.branddad.social/wp-login.php?action=lostpassword" method="post"></form>';
co_login_expect( false !== strpos( bds_co_login_rewrite_html( $form ), 'action="https://branddad.co/wp-login.php?action=lostpassword"' ), 'lostpassword form action stays on branddad.co' );
co_login_expect( false !== strpos( $out, 'href="https://directory.branddad.social/"' ), 'Directory family card stays on Directory' );
co_login_expect( false !== strpos( $out, 'href="https://branddad.social/services/"' ), 'Social services card stays on Social' );
co_login_expect( false === strpos( $out, 'href="https://directory.branddad.social/sign-in/"' ), 'Directory sign-in is gone from .co chrome' );
co_login_expect( false === strpos( $out, 'href="https://branddad.social/my-account/"' ), 'Social my-account is gone from .co chrome' );

$_SERVER['HTTP_HOST'] = 'branddad.social';
co_login_expect( 'https://directory.branddad.social/sign-in/' === bds_co_login_filter_login_url( 'https://directory.branddad.social/sign-in/' ), 'Social login_url filter does not retarget onto branddad.co' );
$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
co_login_expect( 'https://branddad.social/my-account/' === bds_co_login_filter_myaccount( 'https://branddad.social/my-account/' ), 'Directory my-account filter does not retarget onto branddad.co' );
$_SERVER['HTTP_HOST'] = 'branddad.co';
co_login_expect( 'https://branddad.co/wp-login.php' === bds_co_login_filter_login_url( 'https://branddad.social/wp-login.php' ), 'login_url on .co keeps wp-login on branddad.co' );
co_login_expect( 'https://branddad.co/my-account/' === bds_co_login_filter_myaccount( 'https://directory.branddad.social/my-account/' ), 'Woo my-account on .co is forced onto branddad.co' );

$_SERVER['HTTP_HOST'] = 'branddad.co';
co_login_expect( 'https://branddad.co/wp-login.php?action=lostpassword' === bds_co_login_filter_lostpassword_url( 'https://directory.branddad.social/wp-login.php?action=lostpassword' ), 'lostpassword_url on .co is forced onto branddad.co wp-login' );
co_login_expect( 'https://branddad.co/wp-login.php?action=lostpassword' === bds_co_login_filter_lostpassword_url( 'https://branddad.social/my-account/lost-password/' ), 'lostpassword_url does not follow Social my-account' );

$_SERVER['HTTP_HOST']     = 'branddad.co';
$_SERVER['PHP_SELF']      = '/wp-login.php';
$_SERVER['REQUEST_URI']   = '/wp-login.php?action=lostpassword';
$_GET['action']           = 'lostpassword';
co_login_expect( true === bds_co_login_is_wp_login_request(), 'wp-login request is detected' );
co_login_expect( 'lostpassword' === bds_co_login_request_action(), 'lostpassword action is detected' );
co_login_expect( 'https://branddad.co/wp-login.php?action=lostpassword' === bds_co_login_filter_redirect( 'https://directory.branddad.social/sign-in/' ), 'wp-login lostpassword 302 to Directory is pinned on .co' );
co_login_expect( 'https://branddad.co/wp-login.php?action=lostpassword' === bds_co_login_filter_redirect( 'https://directory.branddad.social/' ), 'wp-login lostpassword 302 to Directory home is pinned on .co' );
co_login_expect( 'https://branddad.co/wp-login.php?action=lostpassword' === bds_co_login_filter_redirect( 'https://branddad.social/wp-login.php?action=lostpassword' ), 'wp-login lostpassword 302 to Social is pinned on .co' );
co_login_expect( 'https://branddad.co/wp-login.php?checkemail=confirm' === bds_co_login_filter_lostpassword_redirect( 'https://directory.branddad.social/' ), 'lostpassword success redirect stays on .co' );

$_SERVER['HTTP_HOST']   = 'branddad.co';
$_SERVER['PHP_SELF']    = '/index.php';
$_SERVER['REQUEST_URI'] = '/';
unset( $_GET['action'] );
co_login_expect( 'https://directory.branddad.social/' === bds_co_login_filter_redirect( 'https://directory.branddad.social/' ), 'homepage Directory cards are not pinned' );

$_SERVER['HTTP_HOST']     = 'directory.branddad.social';
$_SERVER['PHP_SELF']      = '/wp-login.php';
$_SERVER['REQUEST_URI']   = '/wp-login.php?action=lostpassword';
$_GET['action']           = 'lostpassword';
co_login_expect( 'https://directory.branddad.social/wp-login.php?action=lostpassword' === bds_co_login_filter_lostpassword_url( 'https://directory.branddad.social/wp-login.php?action=lostpassword' ), 'Directory lostpassword stays on Directory' );
co_login_expect( 'https://branddad.social/wp-login.php?action=lostpassword' === bds_co_login_filter_redirect( 'https://branddad.social/wp-login.php?action=lostpassword' ), 'Directory wp-login is not retargeted onto branddad.co' );

$_SERVER['HTTP_HOST'] = 'branddad.social';
co_login_expect( 'https://branddad.social/wp-login.php?action=lostpassword' === bds_co_login_filter_lostpassword_url( 'https://branddad.social/wp-login.php?action=lostpassword' ), 'Social lostpassword stays on Social' );

echo "co-login-host ok\n";
