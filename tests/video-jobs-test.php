<?php

define( 'ABSPATH', __DIR__ );
define( 'BDS_VIDEO_STUDIO_ENABLED', true );

class WP_Error {
	public $code;
	public $data;
	public function __construct( $code = '', $message = '', $data = array() ) { $this->code = $code; $this->data = $data; }
}
class WP_Post {
	public $ID;
	public $post_type;
	public $post_status;
	public $post_author;
	public function __construct( $id, $type, $status, $author ) { $this->ID = $id; $this->post_type = $type; $this->post_status = $status; $this->post_author = $author; }
}
class WP_REST_Server {
	const READABLE = 'GET';
	const CREATABLE = 'POST';
}
class WP_REST_Response {
	public $data;
	public $status;
	public $headers = array();
	public function __construct( $data, $status = 200 ) { $this->data = $data; $this->status = $status; }
	public function header( $name, $value ) { $this->headers[ $name ] = $value; }
}
class WP_REST_Request implements ArrayAccess {
	private $payload;
	private $headers;
	public function __construct( $payload = array(), $headers = array() ) { $this->payload = $payload; $this->headers = $headers; }
	public function get_header( $name ) { return $this->headers[ strtolower( $name ) ] ?? ( 'content-length' === strtolower( $name ) ? strlen( json_encode( $this->payload ) ) : '' ); }
	public function get_body() { return json_encode( $this->payload ); }
	public function get_json_params() { return $this->payload; }
	public function get_param( $name ) { return $this->payload[ $name ] ?? null; }
	public function offsetExists( mixed $offset ): bool { return isset( $this->payload[ $offset ] ); }
	public function offsetGet( mixed $offset ): mixed { return $this->payload[ $offset ] ?? null; }
	public function offsetSet( mixed $offset, mixed $value ): void { $this->payload[ $offset ] = $value; }
	public function offsetUnset( mixed $offset ): void { unset( $this->payload[ $offset ] ); }
}

$GLOBALS['bds_video_posts'] = array();
$GLOBALS['bds_video_meta'] = array();
$GLOBALS['bds_video_options'] = array();
$GLOBALS['bds_video_current_user'] = 11;
$GLOBALS['bds_video_reservations'] = 0;
$GLOBALS['bds_video_actions'] = array();
$GLOBALS['bds_video_adapter_calls'] = 0;
$GLOBALS['bds_video_commit_success'] = true;

function add_action() {}
function register_rest_route() {}
function register_post_type() {}
function bds_control_plane_allows() { return true; }
function apply_filters( $name, $value ) {
	$args = func_get_args();
	if ( 'bds_video_jobs_enabled' === $name ) { return $value; }
	if ( 'bds_video_usage_reserve' === $name ) {
		$GLOBALS['bds_video_reservations']++;
		return array( 'reference' => 'reservation_test_0001', 'currency' => 'USD', 'max_cost_minor' => 500, 'credit_cost' => 5 );
	}
	if ( 'bds_video_provider_adapter' === $name ) {
		return static function () {
			$GLOBALS['bds_video_adapter_calls']++;
			return array( 'accepted' => true, 'provider_reference' => 'provider_job_001', 'status' => 'completed', 'actual_cost_minor' => 125, 'output' => '<b>Video ready</b>' );
		};
	}
	if ( 'bds_video_usage_commit' === $name ) { return $GLOBALS['bds_video_commit_success']; }
	return $value;
}
function do_action( $name ) { $GLOBALS['bds_video_actions'][] = array( $name, array_slice( func_get_args(), 1 ) ); }
function is_user_logged_in() { return true; }
function get_current_user_id() { return $GLOBALS['bds_video_current_user']; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function esc_url_raw( $url, $protocols = null ) { $url = filter_var( (string) $url, FILTER_SANITIZE_URL ); if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) { return ''; } if ( is_array( $protocols ) && ! in_array( parse_url( $url, PHP_URL_SCHEME ), $protocols, true ) ) { return ''; } return $url; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_generate_password() { return 'video-test-lock-token'; }
function add_option( $key, $value ) { if ( isset( $GLOBALS['bds_video_options'][ $key ] ) ) { return false; } $GLOBALS['bds_video_options'][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { return $GLOBALS['bds_video_options'][ $key ] ?? $default; }
function delete_option( $key ) { unset( $GLOBALS['bds_video_options'][ $key ] ); return true; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_salt() { return 'video-test-auth-salt'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_posts( $args ) {
	$result = array();
	foreach ( $GLOBALS['bds_video_posts'] as $id => $post ) {
		if ( $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && $post->post_author === $args['author'] && ( $GLOBALS['bds_video_meta'][ $id ][ $args['meta_key'] ] ?? '' ) === $args['meta_value'] ) { $result[] = $id; }
	}
	return array_slice( $result, 0, 1 );
}
function wp_insert_post( $args ) { $id = count( $GLOBALS['bds_video_posts'] ) + 100; $GLOBALS['bds_video_posts'][ $id ] = new WP_Post( $id, $args['post_type'], $args['post_status'], $args['post_author'] ); return $id; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['bds_video_meta'][ $id ][ $key ] = $value; return true; }
function get_post_meta( $id, $key ) { return $GLOBALS['bds_video_meta'][ $id ][ $key ] ?? ''; }
function get_post( $id ) { return $GLOBALS['bds_video_posts'][ $id ] ?? null; }
function get_post_field( $field, $id ) { $post = get_post( $id ); return $post ? $post->post_author : 0; }
function get_post_time() { return '2026-11-29T12:00:00+00:00'; }
function get_post_modified_time() { return '2026-11-29T12:00:01+00:00'; }
function as_enqueue_async_action() { return 55; }
function rest_url( $path ) { return 'https://branddad.social/wp-json/' . $path; }

require dirname( __DIR__ ) . '/deploy/005-bds-ai-video-jobs-mu.php';

function bds_video_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

$invalid_source = bds_video_source_url( 'https://user:pass@example.com/private' );
bds_video_assert( '' === $invalid_source, 'credential-bearing source URL is rejected' );
bds_video_assert( '' === bds_video_source_url( 'https://127.0.0.1/private' ), 'IP-literal source URL is rejected before any future adapter can consume it' );

$payload = array(
	'mode' => 'prompt', 'style' => 'social-short', 'aspect_ratio' => '9:16',
	'duration_seconds' => 30, 'language' => 'en', 'title' => 'Launch',
	'prompt' => 'Create a clear product launch video for a small business.',
);
$request = new WP_REST_Request( $payload, array( 'idempotency-key' => 'video-request-0001' ) );
$created = bds_video_create_job( $request );
bds_video_assert( $created instanceof WP_REST_Response && 202 === $created->status, 'entitled idempotent request creates an accepted private job' );
bds_video_assert( 'private, no-store, max-age=0' === $created->headers['Cache-Control'], 'customer video response is private no-store' );
bds_video_assert( 1 === $GLOBALS['bds_video_reservations'] && 1 === count( $GLOBALS['bds_video_posts'] ), 'usage is reserved exactly once before one job is stored' );

$duplicate = bds_video_create_job( $request );
bds_video_assert( $duplicate instanceof WP_REST_Response && 1 === $GLOBALS['bds_video_reservations'] && 1 === count( $GLOBALS['bds_video_posts'] ), 'duplicate idempotency request returns existing job without another reservation' );

$job_id = array_key_first( $GLOBALS['bds_video_posts'] );
bds_video_process_job( $job_id );
bds_video_assert( 'completed' === get_post_meta( $job_id, '_bds_status' ) && 1 === $GLOBALS['bds_video_adapter_calls'], 'server-selected provider completes the pending job once' );
bds_video_assert( 'Video ready' === get_post_meta( $job_id, '_bds_result' ), 'customer output is stripped of provider HTML' );
bds_video_assert( '1' === get_post_meta( $job_id, '_bds_usage_committed' ), 'accepted provider work commits the reserved usage' );

bds_video_process_job( $job_id );
bds_video_assert( 1 === $GLOBALS['bds_video_adapter_calls'], 'completed job is not submitted twice' );

$GLOBALS['bds_video_commit_success'] = false;
$metering_request = new WP_REST_Request( $payload, array( 'idempotency-key' => 'video-request-0002' ) );
$metering_created = bds_video_create_job( $metering_request );
$metering_id = max( array_keys( $GLOBALS['bds_video_posts'] ) );
bds_video_process_job( $metering_id );
bds_video_assert( $metering_created instanceof WP_REST_Response && 'completed_metering_review' === get_post_meta( $metering_id, '_bds_status' ), 'unconfirmed usage commit is preserved for metering review instead of claimed successful' );
bds_video_assert( '' === get_post_meta( $metering_id, '_bds_usage_committed' ), 'failed usage commit is not falsely marked committed' );

$GLOBALS['bds_video_current_user'] = 12;
$foreign = bds_video_job_response( $job_id );
bds_video_assert( $foreign instanceof WP_Error && 'bds_video_job_not_found' === $foreign->code, 'foreign customer cannot read another customer video job' );

echo "Video jobs runtime tests passed.\n";
