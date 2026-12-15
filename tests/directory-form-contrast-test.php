<?php
/**
 * Directory form contrast rules. No WordPress.
 */

function contrast_fail( $message ) {
	fwrite( STDERR, 'FAIL: ' . $message . "\n" );
	exit( 1 );
}

function contrast_expect( $condition, $message ) {
	if ( ! $condition ) {
		contrast_fail( $message );
	}
}

function contrast_lum_channel( $value ) {
	$c = $value / 255;
	return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
}

function contrast_hex_lum( $hex ) {
	$hex = ltrim( $hex, '#' );
	$r   = hexdec( substr( $hex, 0, 2 ) );
	$g   = hexdec( substr( $hex, 2, 2 ) );
	$b   = hexdec( substr( $hex, 4, 2 ) );
	return 0.2126 * contrast_lum_channel( $r ) + 0.7152 * contrast_lum_channel( $g ) + 0.0722 * contrast_lum_channel( $b );
}

function contrast_ratio( $a, $b ) {
	$l1 = contrast_hex_lum( $a );
	$l2 = contrast_hex_lum( $b );
	$hi = max( $l1, $l2 );
	$lo = min( $l1, $l2 );
	return ( $hi + 0.05 ) / ( $lo + 0.05 );
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ );
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action() {}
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

$file = dirname( __DIR__ ) . '/deploy/bds-directory-form-contrast-mu.php';
contrast_expect( is_file( $file ), 'contrast MU exists' );
require_once $file;

$source = file_get_contents( $file );
$css    = bds_dir_form_contrast_css();

contrast_expect( false !== strpos( $source, 'Version: 0.1.0' ), 'stamps 0.1.0' );
contrast_expect( '0.1.0' === BDS_DIR_FORM_CONTRAST_VER, 'version constant matches' );
contrast_expect( false !== strpos( $source, 'directory.branddad.social' ), 'Directory host allowlist is present' );
contrast_expect( false !== strpos( $css, '#0668d8' ), 'approved accessible blue is present' );
contrast_expect( false !== strpos( $css, '#10243a' ), 'ink color is present' );
contrast_expect( false === stripos( $source, '#0878ed' ), 'lower-contrast primary blue is absent' );
contrast_expect( false === stripos( $source, '#0878f9' ), 'unapproved bright blue is absent' );
contrast_expect( false === stripos( $source, '#25d366' ), 'WhatsApp green is absent' );
contrast_expect( false === stripos( $source, '#128c7e' ), 'WhatsApp teal is absent' );
contrast_expect( false === stripos( $css, 'bds-wa-hero' ), 'does not restore the WhatsApp homepage hero' );
contrast_expect( false !== strpos( $css, ':focus-visible' ), 'visible focus ring is present' );
contrast_expect( false !== strpos( $css, '#insert-media-button' ), 'Add Media control is covered' );
contrast_expect( false !== strpos( $css, '.wp-switch-editor' ), 'Visual/Code editor tabs are covered' );
contrast_expect( false !== strpos( $css, '.switch-tmce' ), 'Visual tab class is covered' );
contrast_expect( false !== strpos( $css, '.switch-html' ), 'Code tab class is covered' );
contrast_expect( false !== strpos( $css, '.mce-listbox' ), 'Paragraph format control is covered' );
contrast_expect( false !== strpos( $css, '.directorist-authentication' ), 'registration/sign-in forms are covered' );
contrast_expect( false !== strpos( $css, '.directorist-add-listing-form' ), 'add-listing form is covered' );
contrast_expect( false !== strpos( $css, '.directorist-user-dashboard' ), 'account/dashboard forms are covered' );
contrast_expect( false !== strpos( $css, 'facebook' ), 'Facebook continue control is covered' );
contrast_expect( false !== strpos( $css, '::placeholder' ), 'placeholders are covered' );
contrast_expect( false !== strpos( $source, 'look-lock 0.1.49' ), 'documents that look-lock stays locked' );
contrast_expect( false === strpos( $source, 'BDS_JAP' ), 'does not invent a JAP key' );
contrast_expect( false === strpos( $source, 'BDS_ACCOUNT_LINK_SECRET' ), 'does not invent HMAC/account-link secrets' );
contrast_expect( false === strpos( $source, 'FORMWISE' ), 'does not invent FormWise keys' );

$_SERVER['HTTP_HOST'] = "directory.branddad.social\r\nX-Injected: 1";
contrast_expect( 'directory.branddad.social' === bds_dir_form_contrast_host(), 'host header CRLF is stripped' );
$_SERVER['HTTP_HOST'] = 'directory.branddad.social:443';
contrast_expect( 'directory.branddad.social' === bds_dir_form_contrast_host(), 'host port is stripped' );
$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
contrast_expect( true === bds_dir_form_contrast_is_directory(), 'Directory host is allowed' );
$_SERVER['HTTP_HOST'] = 'branddad.social';
contrast_expect( false === bds_dir_form_contrast_is_directory(), 'Social host is not restyled' );
$_SERVER['HTTP_HOST'] = 'evil.example';
contrast_expect( false === bds_dir_form_contrast_is_directory(), 'unknown host is refused' );

contrast_expect( contrast_ratio( '#0668d8', '#ffffff' ) >= 4.5, 'primary blue on white meets AA' );
contrast_expect( contrast_ratio( '#ffffff', '#0668d8' ) >= 4.5, 'white on primary blue meets AA' );
contrast_expect( contrast_ratio( '#10243a', '#ffffff' ) >= 7, 'ink on white meets AAA body text' );
contrast_expect( contrast_ratio( '#52677d', '#ffffff' ) >= 4.5, 'placeholder muted on white meets AA' );
contrast_expect( false !== strpos( $css, 'color:#fff!important' ), 'filled buttons use white text' );
contrast_expect( false === strpos( basename( $file ), 'look-lock' ), 'this MU is not look-lock' );
contrast_expect( false === strpos( basename( $file ), 'catalog' ), 'this MU is not catalog' );
contrast_expect( false === strpos( $source, '000-bds-directory-look-lock-mu.php' ), 'does not overwrite the look-lock file' );

echo "directory-form-contrast ok\n";
