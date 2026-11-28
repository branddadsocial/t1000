<?php

define( 'ABSPATH', __DIR__ . '/wp/' );

$GLOBALS['bds_seo_actions'] = array();

function add_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['bds_seo_actions'][] = array( $hook, $callback, $priority );
}
function is_admin() { return false; }
function wp_doing_ajax() { return false; }
function wp_doing_cron() { return false; }
function wp_parse_url( $value, $part = -1 ) { return parse_url( $value, $part ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }

function seo_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST']      = 'branddad.social';
$_SERVER['REQUEST_URI']   = '/shop/?bdsqa=test';

require dirname( __DIR__ ) . '/deploy/00-bds-public-seo-integrity-mu.php';

seo_expect( in_array( array( 'template_redirect', 'bds_public_seo_start', -10000 ), $GLOBALS['bds_seo_actions'], true ), 'outer response filter is registered first' );

$shop = '<!doctype html><html><head><link rel="canonical" href="https://branddad.social/shop/?bdsqa=test"><link rel="canonical" href="https://branddad.social/shop/" data-bd-seo-eco="1"></head><body><h1>Shop</h1></body></html>';
$shop = bds_public_seo_filter( $shop );
seo_expect( 1 === substr_count( $shop, 'rel="canonical"' ), 'Shop emits one canonical' );
seo_expect( false === strpos( $shop, 'canonical" href="https://branddad.social/shop/?bdsqa=test' ), 'query-string canonical is discarded' );
seo_expect( 1 === substr_count( $shop, 'name="description"' ), 'Shop receives one reviewed description' );

$_SERVER['REQUEST_URI'] = '/services/';
$services = '<!doctype html><html><head><link rel="canonical" href="https://branddad.social/services/"><meta name="description" content="Keep"></head><body><h1 class="page-title">Services</h1><main><h1>Choose what you need.</h1></main></body></html>';
$services = bds_public_seo_filter( $services );
seo_expect( 1 === preg_match_all( '~<h1\b~i', $services ), 'Services retains exactly one H1' );
seo_expect( false !== strpos( $services, 'data-bds-seo-demoted="0.1.0"' ), 'exact legacy Services heading is demoted' );
seo_expect( false !== strpos( $services, '<h1>Choose what you need.</h1>' ), 'conversion H1 is preserved' );

$_SERVER['REQUEST_URI'] = '/product/done-for-you-ai-management/';
$dfy = '<!doctype html><html><head><link rel="canonical" href="https://branddad.social/product/done-for-you-ai-management/"><link rel="canonical" href="https://branddad.social/product/done-for-you-ai-management/" data-bd-seo-eco="1"></head><body><h1>Done-for-You AI Management</h1></body></html>';
$dfy = bds_public_seo_filter( $dfy );
seo_expect( 1 === substr_count( $dfy, 'rel="canonical"' ), 'Done-for-You emits one canonical' );
seo_expect( 1 === substr_count( $dfy, 'name="description"' ), 'Done-for-You receives one reviewed description' );

$_SERVER['HTTP_HOST']    = 'directory.branddad.social';
$_SERVER['REQUEST_URI'] = '/';
$directory = '<!doctype html><html><head><meta name="description" content="First"><link rel="canonical" href="https://directory.branddad.social/"><meta name="description" content="Second"><link rel="canonical" href="https://directory.branddad.social/"></head><body><h1>Find What You Need Near You—Fast.</h1><h1>Find a business. See what it offers. Contact it.</h1></body></html>';
$directory = bds_public_seo_filter( $directory );
seo_expect( 1 === substr_count( $directory, 'rel="canonical"' ), 'Directory home emits one canonical' );
seo_expect( 1 === substr_count( $directory, 'name="description"' ), 'Directory home emits one reviewed description' );
seo_expect( false === strpos( $directory, 'verified local businesses' ), 'Directory metadata makes no unverified claim' );
seo_expect( 1 === preg_match_all( '~<h1\b~i', $directory ), 'Directory home retains exactly one H1' );
seo_expect( false !== strpos( $directory, 'Find What You Need Near You—Fast.' ), 'Directory conversion H1 is preserved' );

$_SERVER['HTTP_HOST'] = 'attacker.example';
seo_expect( false === bds_public_seo_request_allowed(), 'wrong host is refused' );

echo "PASS public SEO integrity\n";
