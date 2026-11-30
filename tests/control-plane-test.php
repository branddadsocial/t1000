<?php

define( 'ABSPATH', __DIR__ );

class WP_Error {
	public $code;
	public $data;
	public function __construct( $code = '', $message = '', $data = array() ) { $this->code = $code; $this->data = $data; }
}
class WP_REST_Server {
	const READABLE = 'GET';
	const EDITABLE = 'POST,PUT,PATCH';
}
class WP_REST_Response {
	public $data;
	public $headers = array();
	public function __construct( $data ) { $this->data = $data; }
	public function header( $name, $value ) { $this->headers[ $name ] = $value; }
}
class WP_REST_Request implements ArrayAccess {
	private $payload;
	public function __construct( $payload ) { $this->payload = $payload; }
	public function get_header( $name ) { return 'content-length' === strtolower( $name ) ? strlen( json_encode( $this->payload ) ) : ''; }
	public function get_body() { return json_encode( $this->payload ); }
	public function get_json_params() { return $this->payload; }
	public function offsetExists( mixed $offset ): bool { return false; }
	public function offsetGet( mixed $offset ): mixed { return null; }
	public function offsetSet( mixed $offset, mixed $value ): void {}
	public function offsetUnset( mixed $offset ): void {}
}

$GLOBALS['bds_cp_options'] = array();
$GLOBALS['bds_cp_filters'] = array();

function add_action() {}
function register_rest_route() {}
function add_filter( $name, $callback ) { $GLOBALS['bds_cp_filters'][ $name ] = $callback; }
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['bds_cp_options'] ) ? $GLOBALS['bds_cp_options'][ $key ] : $default; }
function add_option( $key, $value ) { if ( array_key_exists( $key, $GLOBALS['bds_cp_options'] ) ) { return false; } $GLOBALS['bds_cp_options'][ $key ] = $value; return true; }
function update_option( $key, $value ) { $GLOBALS['bds_cp_options'][ $key ] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['bds_cp_options'][ $key ] ); return true; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_generate_password() { return 'fixed-test-token'; }
function is_user_logged_in() { return true; }
function current_user_can( $capability ) { return 'manage_options' === $capability; }
function get_current_user_id() { return 7; }
function rest_ensure_response( $data ) { return new WP_REST_Response( $data ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function home_url() { return 'https://branddad.social/'; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function wp_get_environment_type() { return 'staging'; }
function post_type_exists() { return false; }
function get_transient( $key ) { return false; }
function set_transient() { return true; }

require dirname( __DIR__ ) . '/deploy/004-bds-local-control-plane-mu.php';

function bds_cp_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

$initial = bds_control_plane_state();
bds_cp_assert( 1 === $initial['revision'] && ! array_filter( $initial['pauses'] ), 'first install is non-disruptive with every pause false' );
bds_cp_assert( true === bds_control_plane_allows( 'ai_execution' ), 'known unpaused capability is allowed' );
bds_cp_assert( false === bds_control_plane_allows( 'unknown' ), 'unknown capability fails closed' );

$response = bds_control_plane_update(
	new WP_REST_Request(
		array(
			'revision' => 1,
			'pauses'   => array( 'ai_execution' => true, 'creator_discovery' => true ),
		)
	)
);
bds_cp_assert( $response instanceof WP_REST_Response, 'valid administrator update returns a REST response' );
bds_cp_assert( 'private, no-store, max-age=0' === $response->headers['Cache-Control'], 'administrator response is private no-store' );
$updated = bds_control_plane_state();
bds_cp_assert( 2 === $updated['revision'] && $updated['pauses']['ai_execution'] && $updated['pauses']['creator_discovery'], 'pause update is revisioned and stored' );
bds_cp_assert( false === bds_control_plane_allows( 'ai_execution' ), 'stored pause denies new AI work' );
bds_cp_assert( false === bds_control_plane_filter_creator( true ) && false === bds_control_plane_filter_creator( false ), 'creator filter is deny-only' );

$audit = get_option( BDS_CONTROL_PLANE_AUDIT_OPTION, array() );
bds_cp_assert( 2 === count( $audit ) && 7 === $audit[0]['actor'], 'bounded audit records fixed control events and administrator identity' );

$stale = bds_control_plane_update( new WP_REST_Request( array( 'revision' => 1, 'pauses' => array( 'ai_execution' => false ) ) ) );
bds_cp_assert( $stale instanceof WP_Error && 'bds_control_plane_stale' === $stale->code, 'stale administrator update is rejected' );

$invalid = bds_control_plane_update( new WP_REST_Request( array( 'revision' => 2, 'pauses' => array( 'not_real' => true ) ) ) );
bds_cp_assert( $invalid instanceof WP_Error && 'bds_control_plane_invalid_pause' === $invalid->code, 'unknown pause name is rejected' );

echo "Control-plane runtime tests passed.\n";
