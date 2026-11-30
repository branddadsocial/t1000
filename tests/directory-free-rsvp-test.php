<?php

define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'ATBDP_DIRECTORY_TYPE', 'atbdp_listing_types' );

$bds_rsvp_actions      = array();
$bds_rsvp_types        = array();
$bds_rsvp_routes       = array();
$bds_rsvp_meta         = array();
$bds_rsvp_filters      = array();
$bds_rsvp_directory_types = array( 1620 => 162 );
$bds_rsvp_options      = array();
$bds_rsvp_transients   = array();
$bds_rsvp_posts        = array(
	1620 => array( 'ID' => 1620, 'post_type' => 'at_biz_dir', 'post_status' => 'publish', 'post_author' => 99 ),
);
$bds_rsvp_users        = array(
	7  => array( 'display_name' => 'Attendee A', 'user_email' => 'a@example.test' ),
	8  => array( 'display_name' => 'Attendee B', 'user_email' => 'b@example.test' ),
	99 => array( 'display_name' => 'Organizer', 'user_email' => 'owner@example.test' ),
);
$bds_rsvp_current_user = 7;
$bds_rsvp_next_post_id = 2000;

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code, $message, $data = array() ) { $this->code = $code; $this->message = $message; $this->data = $data; }
}
class WP_REST_Response {
	public $data;
	public $status;
	public $headers = array();
	public function __construct( $data, $status = 200 ) { $this->data = $data; $this->status = $status; }
	public function header( $key, $value ) { $this->headers[ $key ] = $value; }
}
class BDS_Rsvp_Request implements ArrayAccess {
	private $route;
	private $json;
	private $headers;
	private $query;
	public function __construct( $route, $json = array(), $headers = array(), $query = array() ) { $this->route = $route; $this->json = $json; $this->headers = $headers; $this->query = $query; }
	public function offsetExists( mixed $offset ): bool { return isset( $this->route[ $offset ] ); }
	public function offsetGet( mixed $offset ): mixed { return $this->route[ $offset ] ?? null; }
	public function offsetSet( mixed $offset, mixed $value ): void { $this->route[ $offset ] = $value; }
	public function offsetUnset( mixed $offset ): void { unset( $this->route[ $offset ] ); }
	public function get_body() { return wp_json_encode( $this->json ); }
	public function get_json_params() { return $this->json; }
	public function get_header( $name ) { return $this->headers[ $name ] ?? ''; }
	public function get_param( $name ) { return $this->query[ $name ] ?? null; }
}
class WP_Query {
	public $posts = array();
	public $found_posts = 0;
	public $max_num_pages = 0;
	public function __construct( $args ) {
		global $bds_rsvp_posts, $bds_rsvp_meta;
		$matches = array();
		foreach ( $bds_rsvp_posts as $id => $post ) {
			if ( isset( $args['post_type'] ) && $post['post_type'] !== $args['post_type'] ) { continue; }
			if ( isset( $args['post_status'] ) && $post['post_status'] !== $args['post_status'] ) { continue; }
			if ( ! empty( $args['author'] ) && (int) $post['post_author'] !== (int) $args['author'] ) { continue; }
			$ok = true;
			foreach ( $args['meta_query'] ?? array() as $clause ) {
				$actual = $bds_rsvp_meta[ $id ][ $clause['key'] ] ?? '';
				if ( (string) $actual !== (string) $clause['value'] ) { $ok = false; break; }
			}
			if ( $ok ) { $matches[] = $id; }
		}
		$this->found_posts = count( $matches );
		$per_page = max( 1, (int) ( $args['posts_per_page'] ?? 20 ) );
		$page = max( 1, (int) ( $args['paged'] ?? 1 ) );
		$this->max_num_pages = (int) ceil( $this->found_posts / $per_page );
		$this->posts = array_slice( $matches, ( $page - 1 ) * $per_page, $per_page );
	}
}

function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( $hook, $callback, $priority = 10 ) { global $bds_rsvp_actions; $bds_rsvp_actions[ $hook ][ $priority ] = $callback; }
function register_post_type( $type, $args ) { global $bds_rsvp_types; $bds_rsvp_types[ $type ] = $args; }
function register_rest_route( $namespace, $route, $args ) { global $bds_rsvp_routes; $bds_rsvp_routes[ $namespace . $route ] = $args; }
function home_url( $path = '/' ) { return 'https://directory.branddad.social' . $path; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function absint( $value ) { return abs( (int) $value ); }
function get_post_type( $id ) { global $bds_rsvp_posts; return $bds_rsvp_posts[ (int) $id ]['post_type'] ?? ''; }
function get_post_status( $id ) { global $bds_rsvp_posts; return $bds_rsvp_posts[ (int) $id ]['post_status'] ?? ''; }
function get_post_field( $field, $id ) { global $bds_rsvp_posts; return $bds_rsvp_posts[ (int) $id ][ $field ] ?? ''; }
function apply_filters( $name, $value, ...$args ) { global $bds_rsvp_filters; if ( empty( $bds_rsvp_filters[ $name ] ) ) { return $value; } ksort( $bds_rsvp_filters[ $name ] ); foreach ( $bds_rsvp_filters[ $name ] as $callback ) { $value = $callback( $value, ...$args ); } return $value; }
function directorist_get_listings_directory_type( $listing_id = 0 ) { global $bds_rsvp_directory_types; return $bds_rsvp_directory_types[ (int) $listing_id ] ?? 0; }
function get_term( $term_id, $taxonomy = '' ) { if ( 162 === (int) $term_id && 'atbdp_listing_types' === $taxonomy ) { return (object) array( 'term_id' => 162, 'slug' => 'events' ); } return false; }
function is_user_logged_in() { return true; }
function get_current_user_id() { global $bds_rsvp_current_user; return $bds_rsvp_current_user; }
function current_user_can( $capability, $id = 0 ) { return 'edit_post' === $capability && 99 === get_current_user_id() && 1620 === (int) $id; }
function get_post_meta( $id, $key, $single = true ) { global $bds_rsvp_meta; return $bds_rsvp_meta[ (int) $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { global $bds_rsvp_meta; $bds_rsvp_meta[ (int) $id ][ $key ] = $value; return true; }
function wp_insert_post( $row, $return_error = false ) { global $bds_rsvp_posts, $bds_rsvp_next_post_id; $id = ++$bds_rsvp_next_post_id; $bds_rsvp_posts[ $id ] = $row + array( 'ID' => $id ); return $id; }
function get_option( $key, $default = false ) { global $bds_rsvp_options; return array_key_exists( $key, $bds_rsvp_options ) ? $bds_rsvp_options[ $key ] : $default; }
function add_option( $key, $value, $deprecated = '', $autoload = true ) { global $bds_rsvp_options; if ( array_key_exists( $key, $bds_rsvp_options ) ) { return false; } $bds_rsvp_options[ $key ] = $value; return true; }
function delete_option( $key ) { global $bds_rsvp_options; unset( $bds_rsvp_options[ $key ] ); return true; }
function get_transient( $key ) { global $bds_rsvp_transients; return $bds_rsvp_transients[ $key ] ?? false; }
function set_transient( $key, $value, $expiration ) { global $bds_rsvp_transients; $bds_rsvp_transients[ $key ] = $value; return true; }
function wp_generate_password( $length, $special = true, $extra = false ) { return substr( str_repeat( 'x', $length ), 0, $length ); }
function wp_salt( $scheme = 'auth' ) { return 'test-only-rsvp-salt'; }
function current_time( $type, $gmt = false ) { return '2026-11-30 12:00:00'; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function get_user_by( $field, $id ) { global $bds_rsvp_users; return isset( $bds_rsvp_users[ (int) $id ] ) ? (object) $bds_rsvp_users[ (int) $id ] : false; }

require dirname( __DIR__ ) . '/deploy/008-bds-directory-free-rsvp-mu.php';

function bds_rsvp_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

bds_directory_rsvp_register_type();
bds_directory_rsvp_register_routes();
$bds_rsvp_meta[1620]['_directory_type'] = 162;

bds_rsvp_expect( isset( $bds_rsvp_types['bds_event_rsvp'] ), 'private RSVP post type is registered' );
bds_rsvp_expect( false === $bds_rsvp_types['bds_event_rsvp']['public'], 'RSVP records are not public' );
bds_rsvp_expect( false === $bds_rsvp_types['bds_event_rsvp']['show_in_rest'], 'RSVP records bypass native public REST' );
bds_rsvp_expect( isset( $bds_rsvp_routes['branddad/v1/events/(?P<event_id>\d+)/rsvp-availability'] ), 'public availability route exists' );
bds_rsvp_expect( isset( $bds_rsvp_routes['branddad/v1/me/events/(?P<event_id>\d+)/attendees'] ), 'private organizer attendee route exists' );
bds_rsvp_expect( ! bds_directory_rsvp_enabled(), 'feature defaults off' );
bds_rsvp_expect( bds_directory_rsvp_is_directory_site(), 'configured Directory host is authoritative' );
bds_rsvp_expect( bds_directory_rsvp_event_eligible( 1620 ), 'authoritative Directorist adapter allows the exact Events listing' );
$bds_rsvp_meta[1620]['_directory_type'] = 161;
bds_rsvp_expect( ! bds_directory_rsvp_event_eligible( 1620 ), 'taxonomy and meta mismatch fails closed' );
$bds_rsvp_meta[1620]['_directory_type'] = 162;
$bds_rsvp_filters['bds_directory_rsvp_event_eligible'][20] = static fn( $allowed, $event_id ) => false;
bds_rsvp_expect( ! bds_directory_rsvp_event_eligible( 1620 ), 'policy filter can further restrict an authoritative Event' );
unset( $bds_rsvp_filters['bds_directory_rsvp_event_eligible'] );
$bds_rsvp_current_user = 99;
bds_rsvp_expect( bds_directory_rsvp_can_manage_event( 1620 ), 'event owner permission is evaluated on exact event' );
$bds_rsvp_current_user = 7;
bds_rsvp_expect( 100 === bds_directory_rsvp_positive_int( '100', 1, 10000 ), 'strict bounded integer accepts valid capacity' );
bds_rsvp_expect( 0 === bds_directory_rsvp_positive_int( '100x', 1, 10000 ), 'strict bounded integer rejects partial numeric input' );
bds_rsvp_expect( 0 === bds_directory_rsvp_positive_int( array( 100 ), 1, 10000 ), 'strict bounded integer rejects structured input' );
bds_rsvp_expect( 0 === bds_directory_rsvp_timestamp( 0 ), 'zero timestamp means no boundary' );

$bds_rsvp_meta[1620]['_bds_free_rsvp_config_v1'] = array(
	'revision'       => 1,
	'enabled'        => true,
	'capacity'       => 3,
	'max_party_size' => 2,
	'opens_at'       => 0,
	'closes_at'      => 0,
);
$config = bds_directory_rsvp_config( 1620 );
bds_rsvp_expect( 1 === $config['revision'] && true === $config['enabled'], 'stored config preserves optimistic revision and exact enabled boolean' );
bds_rsvp_expect( 3 === $config['capacity'] && 2 === $config['max_party_size'], 'stored config enforces capacity and party bounds' );

$reference = bds_directory_rsvp_reference();
bds_rsvp_expect( 32 === strlen( $reference ) && preg_match( '/^[A-Za-z0-9_-]{32}$/', $reference ), 'reference contains 192 random bits in base64url form' );
$private = bds_directory_rsvp_private_response( array( 'ok' => true ) );
bds_rsvp_expect( 'private, no-store, max-age=0' === $private->headers['Cache-Control'], 'private response forbids caching' );
bds_rsvp_expect( 'noindex, nofollow' === $private->headers['X-Robots-Tag'], 'private response forbids indexing' );

define( 'BDS_DIRECTORY_FREE_RSVP_ENABLED', true );
$_SERVER['CONTENT_LENGTH'] = 100;
$create_a = new BDS_Rsvp_Request(
	array( 'event_id' => 1620 ),
	array( 'party_size' => 2, 'event_operations_consent' => true ),
	array( 'Idempotency-Key' => 'rsvp-user-a-0001' )
);
$created_a = bds_directory_rsvp_create_route( $create_a );
bds_rsvp_expect( $created_a instanceof WP_REST_Response && 201 === $created_a->status, 'first RSVP is created' );
bds_rsvp_expect( 2 === (int) $bds_rsvp_meta[1620]['_bds_free_rsvp_reserved_v1'], 'capacity is reserved by party size' );
$duplicate_a = bds_directory_rsvp_create_route( $create_a );
bds_rsvp_expect( $duplicate_a instanceof WP_REST_Response && 200 === $duplicate_a->status, 'same idempotency key returns existing RSVP' );
bds_rsvp_expect( $created_a->data['reference'] === $duplicate_a->data['reference'], 'duplicate response preserves exact RSVP reference' );

$bds_rsvp_current_user = 8;
$create_b = new BDS_Rsvp_Request(
	array( 'event_id' => 1620 ),
	array( 'party_size' => 2, 'event_operations_consent' => true ),
	array( 'Idempotency-Key' => 'rsvp-user-b-0001' )
);
$full_b = bds_directory_rsvp_create_route( $create_b );
bds_rsvp_expect( is_wp_error( $full_b ) && 'bds_rsvp_full' === $full_b->code, 'event capacity cannot be exceeded' );

$bds_rsvp_current_user = 7;
$cancel_a = bds_directory_rsvp_cancel_route( new BDS_Rsvp_Request( array( 'reference' => $created_a->data['reference'] ) ) );
bds_rsvp_expect( $cancel_a instanceof WP_REST_Response && 'cancelled' === $cancel_a->data['status'], 'owner cancels own RSVP' );
bds_rsvp_expect( 0 === (int) $bds_rsvp_meta[1620]['_bds_free_rsvp_reserved_v1'], 'cancellation releases capacity once' );
$cancel_a_again = bds_directory_rsvp_cancel_route( new BDS_Rsvp_Request( array( 'reference' => $created_a->data['reference'] ) ) );
bds_rsvp_expect( $cancel_a_again instanceof WP_REST_Response && 0 === (int) $bds_rsvp_meta[1620]['_bds_free_rsvp_reserved_v1'], 'duplicate cancellation does not release capacity twice' );

$bds_rsvp_current_user = 8;
$create_b2 = new BDS_Rsvp_Request(
	array( 'event_id' => 1620 ),
	array( 'party_size' => 2, 'event_operations_consent' => true ),
	array( 'Idempotency-Key' => 'rsvp-user-b-0002' )
);
$created_b = bds_directory_rsvp_create_route( $create_b2 );
bds_rsvp_expect( $created_b instanceof WP_REST_Response && 201 === $created_b->status, 'capacity can be reused after cancellation' );
$bds_rsvp_current_user = 7;
$foreign_cancel = bds_directory_rsvp_cancel_route( new BDS_Rsvp_Request( array( 'reference' => $created_b->data['reference'] ) ) );
bds_rsvp_expect( is_wp_error( $foreign_cancel ) && 404 === $foreign_cancel->data['status'], 'another attendee cannot cancel the RSVP' );

$bds_rsvp_current_user = 99;
$attendees = bds_directory_rsvp_attendees_route( new BDS_Rsvp_Request( array( 'event_id' => 1620 ), array(), array(), array( 'page' => 1 ) ) );
bds_rsvp_expect( $attendees instanceof WP_REST_Response && 2 === count( $attendees->data['items'] ), 'organizer can see only exact-event attendee records' );
$checked = bds_directory_rsvp_checkin_route( new BDS_Rsvp_Request( array( 'event_id' => 1620, 'reference' => $created_b->data['reference'] ) ) );
bds_rsvp_expect( $checked instanceof WP_REST_Response && 'checked_in' === $checked->data['status'], 'organizer can check in an active RSVP' );
$checked_again = bds_directory_rsvp_checkin_route( new BDS_Rsvp_Request( array( 'event_id' => 1620, 'reference' => $created_b->data['reference'] ) ) );
bds_rsvp_expect( $checked_again instanceof WP_REST_Response && $checked->data['checked_in_at'] === $checked_again->data['checked_in_at'], 'check-in replay is idempotent' );

$bds_rsvp_current_user = 8;
$checked_cancel = bds_directory_rsvp_cancel_route( new BDS_Rsvp_Request( array( 'reference' => $created_b->data['reference'] ) ) );
bds_rsvp_expect( is_wp_error( $checked_cancel ) && 'bds_rsvp_already_checked_in' === $checked_cancel->code, 'checked-in RSVP cannot release capacity' );

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/008-bds-directory-free-rsvp-mu.php' );
bds_rsvp_expect( false === stripos( $source, 'wc_get_order' ) && false === stripos( $source, 'stripe_' ), 'free RSVP core has no payment integration' );
bds_rsvp_expect( false === stripos( $source, 'wp_remote_' ) && false === stripos( $source, 'wp_mail' ), 'free RSVP core has no network or email action' );
bds_rsvp_expect( false === stripos( $source, 'wp_delete_post' ), 'free RSVP core preserves operational records' );

fwrite( STDOUT, "Directory free RSVP tests passed.\n" );
