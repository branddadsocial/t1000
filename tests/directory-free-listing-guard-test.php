<?php

function dflg_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

function dflg_matches( $host, $method, $path, $tier, $admin = false ) {
	if ( ! in_array( strtolower( $host ), array( 'directory.branddad.social', 'www.directory.branddad.social' ), true ) || $admin ) {
		return false;
	}
	$normalized_tier = preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $tier ) );
	return in_array( strtoupper( $method ), array( 'GET', 'POST' ), true ) && '/membership-checkout' === rtrim( $path, '/' ) && 'activation' === $normalized_tier;
}

dflg_expect( dflg_matches( 'directory.branddad.social', 'GET', '/membership-checkout/', 'activation' ), 'exact retired request is intercepted' );
dflg_expect( dflg_matches( 'www.directory.branddad.social', 'get', '/membership-checkout', 'ACTIVATION' ), 'configured www host and normalized tier are intercepted' );
dflg_expect( ! dflg_matches( 'branddad.social', 'GET', '/membership-checkout/', 'activation' ), 'Social host is untouched' );
dflg_expect( dflg_matches( 'directory.branddad.social', 'POST', '/membership-checkout/', 'activation' ), 'direct retired checkout POST is intercepted' );
dflg_expect( ! dflg_matches( 'directory.branddad.social', 'PUT', '/membership-checkout/', 'activation' ), 'unsupported method is untouched' );
dflg_expect( ! dflg_matches( 'directory.branddad.social', 'GET', '/membership-checkout/', 'pro' ), 'Pro remains available' );
dflg_expect( ! dflg_matches( 'directory.branddad.social', 'GET', '/membership-checkout/', 'elite' ), 'Elite remains available' );
dflg_expect( ! dflg_matches( 'directory.branddad.social', 'GET', '/my-account/orders/', 'activation' ), 'historical order routes are untouched' );
dflg_expect( ! dflg_matches( 'directory.branddad.social', 'GET', '/membership-checkout/', 'activation', true ), 'administrator requests are untouched by the public guard' );

echo "\nDirectory free-listing guard behavior passed.\n";
