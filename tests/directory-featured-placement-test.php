<?php

define( 'ABSPATH', __DIR__ . '/wp/' );

$GLOBALS['bds_test_actions'] = array();
$GLOBALS['bds_test_admin']   = false;
$GLOBALS['bds_test_front']   = true;

function add_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['bds_test_actions'][] = array( $hook, $callback, $priority );
}

function is_admin() {
	return $GLOBALS['bds_test_admin'];
}

function is_front_page() {
	return $GLOBALS['bds_test_front'];
}

function bds_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
require dirname( __DIR__ ) . '/deploy/zzzzzzzzzzzz-bds-directory-featured-placement-mu.php';

bds_test_assert( '1.0.0' === BDS_DIRECTORY_FEATURED_PLACEMENT_VERSION, 'version is explicit' );
bds_test_assert(
	in_array( array( 'wp_footer', 'bds_directory_featured_placement_repair', 9999 ), $GLOBALS['bds_test_actions'], true ),
	'repair runs after the existing featured and footer renderers'
);

ob_start();
bds_directory_featured_placement_repair();
$html = ob_get_clean();
bds_test_assert( false !== strpos( $html, "getElementById('bds-featured-lanes')" ), 'selects the existing featured lanes by exact id' );
bds_test_assert( false !== strpos( $html, 'footer[aria-label="BrandDad Directory footer"]' ), 'uses the verified Directory footer selector' );
bds_test_assert( false !== strpos( $html, 'insertBefore(lanes,footer)' ), 'moves the existing node before the footer' );
bds_test_assert( false === strpos( $html, 'cloneNode' ), 'never clones or duplicates the featured lanes' );
bds_test_assert( false !== strpos( $html, "setAttribute('data-bds-placement','before-footer')" ), 'marks the repaired placement for live verification' );

$_SERVER['HTTP_HOST'] = 'attacker.example';
ob_start();
bds_directory_featured_placement_repair();
bds_test_assert( '' === ob_get_clean(), 'wrong host receives no repair script' );

$_SERVER['HTTP_HOST']   = 'directory.branddad.social';
$GLOBALS['bds_test_front'] = false;
ob_start();
bds_directory_featured_placement_repair();
bds_test_assert( '' === ob_get_clean(), 'non-home pages receive no repair script' );

echo "PASS Directory featured placement repair\n";
