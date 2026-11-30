<?php

define( 'ABSPATH', __DIR__ );

function add_action() {}
function add_filter() {}
function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}
function absint( $value ) {
	return abs( (int) $value );
}

$GLOBALS['bds_retry_job_ids']  = array();
$GLOBALS['bds_retry_job_meta'] = array();

function get_posts() {
	return $GLOBALS['bds_retry_job_ids'];
}
function get_post_meta( $id, $key ) {
	return $GLOBALS['bds_retry_job_meta'][ $id ][ $key ] ?? '';
}

class WP_Error {
	public $code;
	public $data;
	public function __construct( $code = '', $message = '', $data = array() ) {
		$this->code = $code;
		$this->data = $data;
	}
}

require dirname( __DIR__ ) . '/deploy/bds-ai-execution-mu.php';

function bds_retry_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

$cases = array(
	array( 'pending', '', 'wait', 0 ),
	array( 'running', '', 'wait', 0 ),
	array( 'failed', 'job_schedule_failed', 'new_request_after_fix', 0 ),
	array( 'failed', 'execution_not_configured', 'new_request_after_fix', 0 ),
	array( 'failed', 'provider_rate_limited', 'new_request_after_backoff', 900 ),
	array( 'failed', 'case_payment_inactive', 'resolve_payment', 0 ),
	array( 'failed', 'provider_network_uncertain', 'manual_review', 0 ),
	array( 'failed', 'provider_failed', 'manual_review', 0 ),
	array( 'completed_metering_review', 'metering_commit_failed', 'manual_review', 0 ),
	array( 'failed', 'unexpected_future_code', 'manual_review', 0 ),
	array( 'completed', '', 'none', 0 ),
	array( 'cancelled', '', 'none', 0 ),
);

foreach ( $cases as $case ) {
	$result = bds_ai_exec_retry_policy( $case[0], $case[1] );
	bds_retry_assert(
		$case[2] === $result['disposition'] && $case[3] === $result['retry_after'],
		$case[0] . '/' . ( $case[1] ?: 'none' ) . ' maps to ' . $case[2]
	);
}

$malformed = bds_ai_exec_retry_policy( array( 'failed' ), array( 'provider_rate_limited' ) );
bds_retry_assert( 'none' === $malformed['disposition'], 'non-scalar state fails closed without enabling resubmission' );

$fingerprint = str_repeat( 'a', 64 );
bds_retry_assert( true === bds_ai_exec_request_gate( 7, $fingerprint ), 'no matching job permits the request' );

$GLOBALS['bds_retry_job_ids'] = array( 99 );
$GLOBALS['bds_retry_job_meta'][99] = array( '_bds_status' => 'running', '_bds_error_code' => '' );
$active = bds_ai_exec_request_gate( 7, $fingerprint );
bds_retry_assert( $active instanceof WP_Error && 'request_already_active' === $active->code, 'active identical work is blocked' );

$GLOBALS['bds_retry_job_meta'][99] = array( '_bds_status' => 'failed', '_bds_error_code' => 'provider_network_uncertain' );
$uncertain = bds_ai_exec_request_gate( 7, $fingerprint );
bds_retry_assert( $uncertain instanceof WP_Error && 'manual_review_required' === $uncertain->code, 'uncertain identical work is blocked' );

$GLOBALS['bds_retry_job_meta'][99] = array( '_bds_status' => 'failed', '_bds_error_code' => 'job_schedule_failed' );
bds_retry_assert( true === bds_ai_exec_request_gate( 7, $fingerprint ), 'definite pre-provider failure permits a new request' );

$GLOBALS['bds_retry_job_meta'][99] = array( '_bds_status' => 'completed', '_bds_error_code' => '' );
bds_retry_assert( true === bds_ai_exec_request_gate( 7, $fingerprint ), 'completed work does not block a later intentional request' );

$bad_fingerprint = bds_ai_exec_request_gate( 7, 'not-a-server-fingerprint' );
bds_retry_assert( $bad_fingerprint instanceof WP_Error && 'request_fingerprint_invalid' === $bad_fingerprint->code, 'malformed fingerprint fails closed' );

echo "AI retry policy runtime tests passed.\n";
