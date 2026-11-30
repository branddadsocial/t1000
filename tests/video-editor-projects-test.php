<?php

define( 'ABSPATH', __DIR__ );
define( 'BDS_VIDEO_EDITOR_ENABLED', true );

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
	const EDITABLE = 'PUT';
	const DELETABLE = 'DELETE';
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
	private $route = array();
	public function __construct( $payload = array(), $headers = array() ) { if ( isset( $payload['reference'] ) ) { $this->route['reference'] = $payload['reference']; unset( $payload['reference'] ); } $this->payload = $payload; $this->headers = array_change_key_case( $headers ); }
	public function get_header( $name ) { return $this->headers[ strtolower( $name ) ] ?? ( 'content-length' === strtolower( $name ) ? strlen( json_encode( $this->payload ) ) : '' ); }
	public function get_body() { return json_encode( $this->payload ); }
	public function get_json_params() { return $this->payload; }
	public function get_param( $name ) { return $this->payload[ $name ] ?? null; }
	public function offsetExists( mixed $offset ): bool { return isset( $this->route[ $offset ] ) || isset( $this->payload[ $offset ] ); }
	public function offsetGet( mixed $offset ): mixed { return $this->route[ $offset ] ?? $this->payload[ $offset ] ?? null; }
	public function offsetSet( mixed $offset, mixed $value ): void { $this->route[ $offset ] = $value; }
	public function offsetUnset( mixed $offset ): void { unset( $this->route[ $offset ], $this->payload[ $offset ] ); }
}
class WP_Query {
	public $posts = array();
	public $found_posts = 0;
	public $max_num_pages = 0;
	public function __construct( $args ) {
		foreach ( $GLOBALS['bds_editor_posts'] as $id => $post ) {
			if ( $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && $post->post_author === $args['author'] ) { $this->posts[] = isset( $args['fields'] ) && 'ids' === $args['fields'] ? $id : $post; }
		}
		$this->found_posts = count( $this->posts );
		$this->max_num_pages = (int) ceil( $this->found_posts / max( 1, (int) $args['posts_per_page'] ) );
		$this->posts = array_slice( $this->posts, 0, max( 1, (int) $args['posts_per_page'] ) );
	}
}

$GLOBALS['bds_editor_posts'] = array();
$GLOBALS['bds_editor_meta'] = array();
$GLOBALS['bds_editor_options'] = array();
$GLOBALS['bds_editor_current_user'] = 11;
$GLOBALS['bds_editor_assets'] = array( 11 => array( 'video_asset_0001', 'audio_asset_0001' ) );

function add_action() {}
function register_rest_route() {}
function register_post_type() {}
function bds_control_plane_allows() { return true; }
function apply_filters( $name, $value ) {
	$args = func_get_args();
	if ( 'bds_video_project_asset_authorized' === $name ) {
		$user_id = $args[2];
		$reference = $args[3];
		return in_array( $reference, $GLOBALS['bds_editor_assets'][ $user_id ] ?? array(), true );
	}
	return $value;
}
function is_user_logged_in() { return true; }
function get_current_user_id() { return $GLOBALS['bds_editor_current_user']; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_generate_password() { return 'editor-test-lock-token'; }
function add_option( $key, $value ) { if ( isset( $GLOBALS['bds_editor_options'][ $key ] ) ) { return false; } $GLOBALS['bds_editor_options'][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { return $GLOBALS['bds_editor_options'][ $key ] ?? $default; }
function delete_option( $key ) { unset( $GLOBALS['bds_editor_options'][ $key ] ); return true; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_salt() { return 'editor-test-auth-salt'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_posts( $args ) {
	$result = array();
	foreach ( $GLOBALS['bds_editor_posts'] as $id => $post ) {
		if ( $post->post_type !== $args['post_type'] || $post->post_status !== $args['post_status'] || $post->post_author !== $args['author'] ) { continue; }
		if ( isset( $args['meta_key'] ) && ( $GLOBALS['bds_editor_meta'][ $id ][ $args['meta_key'] ] ?? '' ) !== $args['meta_value'] ) { continue; }
		$result[] = $id;
	}
	return array_slice( $result, 0, (int) ( $args['posts_per_page'] ?? 1 ) );
}
function wp_insert_post( $args ) { $id = count( $GLOBALS['bds_editor_posts'] ) + 100; $GLOBALS['bds_editor_posts'][ $id ] = new WP_Post( $id, $args['post_type'], $args['post_status'], $args['post_author'] ); return $id; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['bds_editor_meta'][ $id ][ $key ] = $value; return true; }
function get_post_meta( $id, $key ) { return $GLOBALS['bds_editor_meta'][ $id ][ $key ] ?? ''; }
function wp_delete_post( $id ) { if ( ! isset( $GLOBALS['bds_editor_posts'][ $id ] ) ) { return false; } $post = $GLOBALS['bds_editor_posts'][ $id ]; unset( $GLOBALS['bds_editor_posts'][ $id ], $GLOBALS['bds_editor_meta'][ $id ] ); return $post; }

require dirname( __DIR__ ) . '/deploy/006-bds-video-editor-projects-mu.php';

function bds_editor_assert( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

$project = array(
	'title' => '<b>Launch reel</b>', 'aspect_ratio' => '9:16', 'duration_ms' => 30000,
	'scenes' => array(
		array( 'id' => 'scene_0001', 'type' => 'video', 'layer' => 1, 'start_ms' => 0, 'end_ms' => 15000, 'source_in_ms' => 0, 'source_out_ms' => 15000, 'asset_reference' => 'video_asset_0001', 'text' => '', 'color' => '#1177EE', 'transition' => 'fade' ),
		array( 'id' => 'scene_0002', 'type' => 'text', 'layer' => 2, 'start_ms' => 1000, 'end_ms' => 5000, 'text' => '<script>bad</script>Start here', 'color' => '#FFFFFF', 'transition' => 'none' ),
	),
	'captions' => array( array( 'id' => 'caption_0001', 'start_ms' => 0, 'end_ms' => 2500, 'text' => '<b>Clear words</b>' ) ),
	'audio' => array( array( 'id' => 'audio_0001', 'asset_reference' => 'audio_asset_0001', 'start_ms' => 0, 'end_ms' => 30000, 'volume' => 80 ) ),
);

$normalized = bds_video_projects_normalize( $project, 11 );
bds_editor_assert( ! is_wp_error( $normalized ) && 'Launch reel' === $normalized['title'], 'valid project is normalized and title markup is removed' );
bds_editor_assert( 'badStart here' === $normalized['scenes'][1]['text'] && 'Clear words' === $normalized['captions'][0]['text'], 'timeline text is stored as bounded plain text' );

$unknown = $project;
$unknown['provider'] = 'browser-chosen';
bds_editor_assert( is_wp_error( bds_video_projects_normalize( $unknown, 11 ) ), 'unknown top-level fields are rejected' );

$bad_color = $project;
$bad_color['scenes'][0] = array( 'id' => 'scene_color_0001', 'type' => 'color', 'layer' => 1, 'start_ms' => 0, 'end_ms' => 15000, 'color' => 'blue', 'transition' => 'none' );
bds_editor_assert( is_wp_error( bds_video_projects_normalize( $bad_color, 11 ) ), 'non-hex colors are rejected' );

$foreign_asset = $project;
$foreign_asset['scenes'][0]['asset_reference'] = 'video_asset_other';
bds_editor_assert( is_wp_error( bds_video_projects_normalize( $foreign_asset, 11 ) ), 'unauthorized asset references are rejected' );

$create_request = new WP_REST_Request( $project, array( 'idempotency-key' => 'editor-project-0001' ) );
$created = bds_video_projects_create( $create_request );
bds_editor_assert( $created instanceof WP_REST_Response && 201 === $created->status, 'authenticated idempotent request creates a private project' );
bds_editor_assert( 'private, no-store, max-age=0' === $created->headers['Cache-Control'], 'project response is private no-store' );
bds_editor_assert( 1 === count( $GLOBALS['bds_editor_posts'] ) && 32 === strlen( $created->data['reference'] ), 'one project is stored with a 192-bit opaque reference' );

$duplicate = bds_video_projects_create( $create_request );
bds_editor_assert( $duplicate instanceof WP_REST_Response && 200 === $duplicate->status && 1 === count( $GLOBALS['bds_editor_posts'] ), 'duplicate idempotency request returns the existing project' );

$reference = $created->data['reference'];
$updated_project = $project;
$updated_project['title'] = 'Launch reel updated';
$update_request = new WP_REST_Request( array( 'reference' => $reference, 'revision' => 1, 'project' => $updated_project ) );
$updated = bds_video_projects_update( $update_request );
bds_editor_assert( $updated instanceof WP_REST_Response && 2 === $updated->data['revision'] && 'Launch reel updated' === $updated->data['project']['title'], 'matching revision updates the project exactly once' );

$stale = bds_video_projects_update( $update_request );
bds_editor_assert( $stale instanceof WP_Error && 'bds_video_project_stale' === $stale->code, 'stale revision is rejected' );

$GLOBALS['bds_editor_current_user'] = 12;
$foreign_get = bds_video_projects_get( new WP_REST_Request( array( 'reference' => $reference ) ) );
bds_editor_assert( $foreign_get instanceof WP_Error && 'bds_video_project_not_found' === $foreign_get->code, 'foreign customer receives the same not-found result' );

$GLOBALS['bds_editor_current_user'] = 11;
$wrong_delete = bds_video_projects_delete( new WP_REST_Request( array( 'reference' => $reference, 'confirm' => 'yes' ) ) );
bds_editor_assert( $wrong_delete instanceof WP_Error && 1 === count( $GLOBALS['bds_editor_posts'] ), 'deletion requires the exact confirmation phrase' );

$deleted = bds_video_projects_delete( new WP_REST_Request( array( 'reference' => $reference, 'confirm' => 'delete_video_project' ) ) );
bds_editor_assert( $deleted instanceof WP_REST_Response && true === $deleted->data['deleted'] && 0 === count( $GLOBALS['bds_editor_posts'] ), 'owner-confirmed deletion removes only the project metadata' );

echo "Video editor project runtime tests passed.\n";
