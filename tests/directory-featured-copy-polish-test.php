<?php

$filters = array();
$actions = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	global $filters;
	$filters[ $hook ][] = array( $callback, $priority, $accepted_args );
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	global $actions;
	$actions[ $hook ][] = array( $callback, $priority, $accepted_args );
}

define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/deploy/zz-bds-directory-featured-copy-polish-mu.php';

function assert_same( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$label}\nExpected: {$expected}\nActual: {$actual}\n" );
		exit( 1 );
	}
}

assert_same(
	'Want your business to stand out here?',
	bds_directory_featured_polish_text( 'No featured businesses are showing here yet.', 'No featured businesses are showing here yet.', 'branddad' ),
	'empty-lane heading'
);

assert_same(
	'Claim your listing, then request %1$s for $%2$s per month. We will confirm availability before payment.',
	bds_directory_featured_polish_text(
		'unchanged',
		'%1$s is $%2$s per month after the listing is claimed. Request a placement — checkout opens only when that product is already for sale.',
		'branddad'
	),
	'empty-lane detail'
);

assert_same(
	'No featured businesses are showing here yet.',
	bds_directory_featured_polish_text( 'No featured businesses are showing here yet.', 'No featured businesses are showing here yet.', 'another-domain' ),
	'unrelated text domain'
);

assert_same(
	'Keep this copy',
	bds_directory_featured_polish_text( 'Keep this copy', 'Keep this copy', 'branddad' ),
	'unrelated BrandDad copy'
);

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/zz-bds-directory-featured-copy-polish-mu.php' );
assert_same( true, false !== strpos( $source, 'Version: 0.1.1' ), 'version is pinned' );
assert_same( true, false !== strpos( $source, "document.querySelector('.bds-featured-lanes')" ), 'fallback is scoped to Featured lanes' );
assert_same( true, false !== strpos( $source, 'We will confirm availability before payment.' ), 'fallback keeps customer-facing availability copy' );
assert_same( true, false === strpos( $source, 'innerHTML' ), 'fallback avoids HTML injection' );

echo "Directory featured copy polish tests passed.\n";
