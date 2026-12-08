<?php
/**
 * Local-only tests for side-effect-free editorial growth helpers.
 */

define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );

class WP_Error {
	public function __construct( $code = '', $message = '', $data = array() ) {
		unset( $code, $message, $data );
	}
}

function add_action() {}
function add_filter() {}
function absint( $value ) { return abs( (int) $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_parse_url( $value, $component = -1 ) { return parse_url( $value, $component ); }

require dirname( __DIR__ ) . '/bds-editorial-ops-mu.php';
require dirname( __DIR__ ) . '/bds-editorial-intel-mu.php';

$failures = 0;
function bds_test( $condition, $label ) {
	global $failures;
	if ( $condition ) {
		echo "PASS: {$label}\n";
		return;
	}
	++$failures;
	echo "FAIL: {$label}\n";
}

$counts = bds_eops_value_counts( array( 'Restaurants', 'Cafes', 'Restaurants', '', '<b>Cafes</b>' ), 20 );
bds_test( 2 === count( $counts ), 'empty values are removed and HTML is stripped' );
bds_test( 'Restaurants' === $counts[0]['value'] && 2 === $counts[0]['count'], 'values are sorted by measured count' );
bds_test( 'Cafes' === $counts[1]['value'] && 2 === $counts[1]['count'], 'equivalent sanitized values are combined' );

$bounded = bds_eops_value_counts( array( 'one', 'two', 'three' ), 2 );
bds_test( 2 === count( $bounded ), 'output respects its explicit limit' );

$host = bds_ei_url_host( 'https://www.ExampleBusiness.com/about' );
bds_test( 'examplebusiness.com' === $host, 'canonical host removes www and normalizes case' );
bds_test( bds_ei_hash( $host ) === bds_ei_hash( 'examplebusiness.com' ), 'stable subject id is deterministic' );
bds_test( is_wp_error( bds_ei_subject_key( 'owner@example.com' ) ), 'email addresses cannot become subject identities' );
bds_test( bds_ei_is_true( true ), 'literal JSON true satisfies the consent gate' );
bds_test( ! bds_ei_is_true( 'true' ) && ! bds_ei_is_true( 'false' ) && ! bds_ei_is_true( 1 ), 'truthy strings and numbers cannot satisfy consent' );

echo "Tests: 9; failures: {$failures}\n";
exit( $failures > 0 ? 1 : 0 );
