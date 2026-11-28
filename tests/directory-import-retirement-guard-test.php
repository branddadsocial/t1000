<?php

define( 'ABSPATH', __DIR__ . '/' );

$bds_directory_guard_actions = array();
$bds_directory_guard_response = null;
$bds_directory_guard_nocache = false;

function add_action( $hook, $callback, $priority = 10 ) {
	global $bds_directory_guard_actions;
	$bds_directory_guard_actions[ $hook ][ $priority ] = $callback;
}

function nocache_headers() {
	global $bds_directory_guard_nocache;
	$bds_directory_guard_nocache = true;
}

function wp_send_json( $payload, $status = null ) {
	global $bds_directory_guard_response;
	$bds_directory_guard_response = array(
		'payload' => $payload,
		'status'  => $status,
	);
	throw new RuntimeException( 'bds_test_json_exit' );
}

function bds_directory_guard_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/deploy/00-bds-directory-import-retirement-guard-mu.php';

bds_directory_guard_expect(
	isset( $bds_directory_guard_actions['init'][-1000] ),
	'the retirement guard runs before the legacy importer init callback'
);

$_GET = array();
bds_directory_guard_retired_import_trigger();
bds_directory_guard_expect( null === $bds_directory_guard_response, 'ordinary requests are unchanged' );
bds_directory_guard_expect( false === $bds_directory_guard_nocache, 'ordinary requests retain existing cache behavior' );

$_GET = array(
	'bds_mc_leads' => 'attacker-controlled-value',
	'batch'        => '999999',
	'finish'       => '1',
);

try {
	bds_directory_guard_retired_import_trigger();
} catch ( RuntimeException $exception ) {
	bds_directory_guard_expect( 'bds_test_json_exit' === $exception->getMessage(), 'the guard terminates through the JSON response path' );
}

bds_directory_guard_expect( true === $bds_directory_guard_nocache, 'retired trigger responses are not cached' );
bds_directory_guard_expect( 410 === $bds_directory_guard_response['status'], 'retired trigger returns HTTP 410' );
bds_directory_guard_expect(
	'bds_directory_import_retired' === $bds_directory_guard_response['payload']['code'],
	'response uses the stable retired-route error code'
);
bds_directory_guard_expect(
	false === strpos( json_encode( $bds_directory_guard_response ), 'attacker-controlled-value' ),
	'untrusted input is never reflected'
);

fwrite( STDOUT, "Directory import retirement guard tests passed.\n" );
