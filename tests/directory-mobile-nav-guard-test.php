<?php

define( 'ABSPATH', __DIR__ . '/' );

$bds_directory_mobile_nav_actions = array();
$bds_directory_mobile_nav_host    = 'directory.branddad.social';

function add_action( $hook, $callback, $priority = 10 ) {
	global $bds_directory_mobile_nav_actions;
	$bds_directory_mobile_nav_actions[ $hook ][ $priority ] = $callback;
}

function home_url() {
	global $bds_directory_mobile_nav_host;
	return 'https://' . $bds_directory_mobile_nav_host . '/';
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function bds_directory_mobile_nav_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/deploy/zzzzzzzzzzzzz-bds-directory-mobile-nav-guard-mu.php';

bds_directory_mobile_nav_expect(
	isset( $bds_directory_mobile_nav_actions['wp_head'][1000] ),
	'the layout guard is printed after the shared header styles'
);

ob_start();
bds_directory_mobile_nav_guard_css();
$directory_css = ob_get_clean();

bds_directory_mobile_nav_expect( false !== strpos( $directory_css, '@media (max-width: 520px)' ), 'the guard is limited to narrow screens' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, '.bdd-header__actions' ), 'the shared action row is constrained' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, '#bds-lang-switch button' ), 'language controls receive bounded widths' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, '.bdd-mobile-menu > summary' ), 'the hamburger keeps a dedicated reachable width' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, '.bdd-brand__name' ), 'the text wordmark yields to the full control set on narrow screens' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, '.bdd-add-menu' ), 'the wide desktop add-listing control yields to the complete mobile menu' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, 'display: none !important' ), 'the desktop add-listing control cannot push the mobile menu off screen' );
bds_directory_mobile_nav_expect( false !== strpos( $directory_css, 'data-version="0.1.1"' ), 'the handoff-page correction has a distinct production marker' );

$bds_directory_mobile_nav_host = 'branddad.social';
ob_start();
bds_directory_mobile_nav_guard_css();
$social_css = ob_get_clean();

bds_directory_mobile_nav_expect( '' === $social_css, 'the guard never changes BrandDad Social' );

fwrite( STDOUT, "Directory mobile navigation guard tests passed.\n" );
