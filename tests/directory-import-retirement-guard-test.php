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
	'the retirement guard runs before both legacy init callbacks'
);

$_GET = array();
bds_directory_guard_retired_privileged_triggers();
bds_directory_guard_expect( null === $bds_directory_guard_response, 'ordinary requests are unchanged' );
bds_directory_guard_expect( false === $bds_directory_guard_nocache, 'ordinary requests retain existing cache behavior' );

$_GET = array(
	'bds_mc_leads' => 'attacker-controlled-value',
	'batch'        => '999999',
	'finish'       => '1',
);

try {
	bds_directory_guard_retired_privileged_triggers();
} catch ( RuntimeException $exception ) {
	bds_directory_guard_expect( 'bds_test_json_exit' === $exception->getMessage(), 'the guard terminates through the JSON response path' );
}

bds_directory_guard_expect( true === $bds_directory_guard_nocache, 'retired importer responses are not cached' );
bds_directory_guard_expect( 410 === $bds_directory_guard_response['status'], 'retired importer returns HTTP 410' );
bds_directory_guard_expect(
	'bds_directory_legacy_trigger_retired' === $bds_directory_guard_response['payload']['code'],
	'response uses the stable retired-route error code'
);
bds_directory_guard_expect(
	false === strpos( json_encode( $bds_directory_guard_response ), 'attacker-controlled-value' ),
	'untrusted input is never reflected'
);

$bds_directory_guard_response = null;
$bds_directory_guard_nocache  = false;
$_GET = array(
	'bds_seed' => 'attacker-controlled-seed-value',
);

try {
	bds_directory_guard_retired_privileged_triggers();
} catch ( RuntimeException $exception ) {
	bds_directory_guard_expect( 'bds_test_json_exit' === $exception->getMessage(), 'the seed guard terminates through the JSON response path' );
}

bds_directory_guard_expect( true === $bds_directory_guard_nocache, 'retired seed responses are not cached' );
bds_directory_guard_expect( 410 === $bds_directory_guard_response['status'], 'retired seed returns HTTP 410' );
bds_directory_guard_expect(
	'bds_directory_legacy_trigger_retired' === $bds_directory_guard_response['payload']['code'],
	'seed response uses the same stable retired-route error code'
);
bds_directory_guard_expect(
	false === strpos( json_encode( $bds_directory_guard_response ), 'attacker-controlled-seed-value' ),
	'untrusted seed input is never reflected'
);

$bds_directory_guard_response = null;
$bds_directory_guard_nocache  = false;
$_GET = array(
	'bds_mc_leads' => 'first-attacker-value',
	'bds_seed'     => 'second-attacker-value',
);

try {
	bds_directory_guard_retired_privileged_triggers();
} catch ( RuntimeException $exception ) {
	bds_directory_guard_expect( 'bds_test_json_exit' === $exception->getMessage(), 'a combined legacy request still terminates once' );
}

bds_directory_guard_expect( 410 === $bds_directory_guard_response['status'], 'combined legacy request returns HTTP 410' );
bds_directory_guard_expect(
	false === strpos( json_encode( $bds_directory_guard_response ), 'first-attacker-value' )
	&& false === strpos( json_encode( $bds_directory_guard_response ), 'second-attacker-value' ),
	'combined untrusted values are never reflected'
);

fwrite( STDOUT, "Directory privileged-trigger retirement guard tests passed.\n" );
