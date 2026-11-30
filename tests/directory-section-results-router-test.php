<?php

define( 'ABSPATH', __DIR__ . '/' );

$bds_section_router_actions = array();

function add_action( $hook, $callback, $priority = 10 ) {
	global $bds_section_router_actions;
	$bds_section_router_actions[ $hook ][ $priority ] = $callback;
}
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function home_url( $path = '/' ) { return 'https://directory.branddad.social' . $path; }
function wp_unslash( $value ) { return $value; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ); }

require dirname( __DIR__ ) . '/deploy/007-bds-directory-section-results-router-mu.php';

function bds_section_router_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

bds_section_router_expect( isset( $bds_section_router_actions['template_redirect'][-50] ), 'router runs before template replacement' );
bds_section_router_expect( ! bds_directory_section_results_enabled(), 'router is disabled by default' );
bds_section_router_expect( bds_directory_section_results_is_directory_site(), 'router trusts configured Directory host' );
bds_section_router_expect( 13445 === bds_directory_section_results_positive_id( '13445' ), 'positive location id is accepted exactly' );
bds_section_router_expect( 0 === bds_directory_section_results_positive_id( '13445x' ), 'partial numeric location is rejected' );
bds_section_router_expect( 0 === bds_directory_section_results_positive_id( array( '13445' ) ), 'structured location is rejected' );
bds_section_router_expect( 0 === bds_directory_section_results_positive_id( '2147483648' ), 'oversized location id is rejected' );

$_GET = array( 'directory_type' => 'events', 'in_loc' => '13445' );
$target = bds_directory_section_results_target();
bds_section_router_expect( 'https://directory.branddad.social/search-result/?in_loc=13445&directory_type=events' === $target, 'location-only event browsing reaches existing results' );

$_GET = array(
	'directory_type' => 'jobs-careers',
	'in_loc'         => '13445',
	'in_cat'         => '77',
	'q'              => str_repeat( 'A', 140 ),
	'ref'            => 'mcdqf8t1iinf',
	'next'           => 'https://attacker.example/',
);
$target = bds_directory_section_results_target();
bds_section_router_expect( false !== strpos( $target, 'directory_type=jobs-careers' ), 'allowlisted job type is retained' );
bds_section_router_expect( false !== strpos( $target, 'in_cat=77' ), 'valid category is retained' );
bds_section_router_expect( false !== strpos( $target, 'ref=mcdqf8t1iinf' ), 'valid referral is retained' );
bds_section_router_expect( false === strpos( $target, 'next=' ) && false === strpos( $target, 'attacker' ), 'unknown redirect input is discarded' );
parse_str( (string) parse_url( $target, PHP_URL_QUERY ), $target_args );
bds_section_router_expect( 120 === strlen( $target_args['q'] ), 'keyword is bounded to 120 characters' );

$_GET = array( 'directory_type' => 'businesses', 'in_loc' => '13445' );
bds_section_router_expect( '' === bds_directory_section_results_target(), 'non-specialized business archive is left unchanged' );

$_GET = array( 'directory_type' => 'events', 'in_loc' => array( '13445' ) );
bds_section_router_expect( '' === bds_directory_section_results_target(), 'structured query input fails closed' );

$_GET = array( 'directory_type' => 'events', 'in_loc' => '13445', 'ref' => 'bad/ref' );
$target = bds_directory_section_results_target();
bds_section_router_expect( false === strpos( $target, 'ref=' ), 'invalid referral is discarded without blocking search' );

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/007-bds-directory-section-results-router-mu.php' );
bds_section_router_expect( false !== strpos( $source, 'if ( wp_safe_redirect( $target, 302' ), 'redirect exits only after WordPress same-origin guard succeeds' );
bds_section_router_expect( false !== strpos( $source, "'GET' !== strtoupper" ), 'router never redirects a write request' );
bds_section_router_expect( false === stripos( $source, 'bds_po_url' ), 'router never restamps URLs through the legacy helper' );
bds_section_router_expect( false === stripos( $source, 'wp_remote_' ) && false === stripos( $source, 'curl_' ), 'router performs no outbound request' );
bds_section_router_expect( false === stripos( $source, 'update_option' ) && false === stripos( $source, 'wp_insert_post' ), 'router performs no persistence' );

fwrite( STDOUT, "Directory section results router tests passed.\n" );
