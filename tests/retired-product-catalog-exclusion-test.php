<?php

define( 'ABSPATH', __DIR__ );

$bds_test_home_url = 'https://branddad.social/';
$bds_test_admin    = false;
$bds_test_hooks    = array();

function home_url( $path = '' ) {
	global $bds_test_home_url;
	return rtrim( $bds_test_home_url, '/' ) . '/' . ltrim( (string) $path, '/' );
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function is_admin() {
	global $bds_test_admin;
	return $bds_test_admin;
}

function add_action( $hook, $callback, $priority = 10 ) {
	global $bds_test_hooks;
	$bds_test_hooks[] = array( $hook, $callback, $priority );
}

final class BdsRetiredProductQuery {
	private $vars;

	public function __construct( array $vars = array() ) {
		$this->vars = $vars;
	}

	public function get( $key ) {
		return $this->vars[ $key ] ?? null;
	}

	public function set( $key, $value ) {
		$this->vars[ $key ] = $value;
	}
}

require dirname( __DIR__ ) . '/deploy/bds-retired-product-catalog-exclusion-mu.php';

$failures = 0;
function retired_catalog_expect( $condition, $message ) {
	global $failures;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

retired_catalog_expect(
	array( array( 'woocommerce_product_query', 'bds_retired_product_catalog_exclusion_apply', 99 ) ) === $bds_test_hooks,
	'filter is registered on WooCommerce product queries after standard query setup'
);

$query = new BdsRetiredProductQuery( array( 'post__not_in' => array( 101, '53641', 0, -202 ) ) );
bds_retired_product_catalog_exclusion_apply( $query );
retired_catalog_expect(
	array( 101, 53641 ) === $query->get( 'post__not_in' ),
	'retired id is merged once without discarding existing exclusions'
);

$bds_test_home_url = 'https://directory.branddad.social/';
$directory_query   = new BdsRetiredProductQuery( array( 'post__not_in' => array( 101 ) ) );
bds_retired_product_catalog_exclusion_apply( $directory_query );
retired_catalog_expect(
	array( 101 ) === $directory_query->get( 'post__not_in' ),
	'Directory product queries are untouched'
);

$bds_test_home_url = 'https://branddad.social/';
$bds_test_admin    = true;
$admin_query       = new BdsRetiredProductQuery();
bds_retired_product_catalog_exclusion_apply( $admin_query );
retired_catalog_expect( null === $admin_query->get( 'post__not_in' ), 'non-AJAX administration remains able to inspect the retired record' );

bds_retired_product_catalog_exclusion_apply( new stdClass() );
retired_catalog_expect( array( 53641 ) === bds_retired_product_catalog_exclusion_ids(), 'only the exact retired twin is excluded' );

if ( $failures ) {
	fwrite( STDERR, "{$failures} retired product catalog exclusion tests failed\n" );
	exit( 1 );
}

echo "retired product catalog exclusion tests passed\n";

