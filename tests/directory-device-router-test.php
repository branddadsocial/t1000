<?php

define( 'ABSPATH', __DIR__ . '/' );

$bds_dr_actions      = array();
$bds_dr_options      = array();
$bds_dr_meta         = array();
$bds_dr_posts        = array();
$bds_dr_transients   = array();
$bds_dr_next_post_id = 500;

class WP_Error {
	public $code;
	public $message;
	public function __construct( $code, $message ) {
		$this->code = $code;
		$this->message = $message;
	}
}

function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( $hook, $callback, $priority = 10 ) { global $bds_dr_actions; $bds_dr_actions[ $hook ][ $priority ] = $callback; }
function register_post_type( $type, $args ) { return true; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function home_url( $path = '/' ) { return 'https://directory.branddad.social' . $path; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function get_post_type( $id ) { global $bds_dr_posts; return $bds_dr_posts[ (int) $id ]['post_type'] ?? ''; }
function get_post_status( $id ) { global $bds_dr_posts; return $bds_dr_posts[ (int) $id ]['post_status'] ?? ''; }
function get_post_meta( $id, $key, $single = true ) { global $bds_dr_meta; return $bds_dr_meta[ (int) $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { global $bds_dr_meta; $bds_dr_meta[ (int) $id ][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { global $bds_dr_options; return array_key_exists( $key, $bds_dr_options ) ? $bds_dr_options[ $key ] : $default; }
function add_option( $key, $value, $deprecated = '', $autoload = true ) { global $bds_dr_options; if ( array_key_exists( $key, $bds_dr_options ) ) { return false; } $bds_dr_options[ $key ] = $value; return true; }
function delete_option( $key ) { global $bds_dr_options; unset( $bds_dr_options[ $key ] ); return true; }
function wp_insert_post( $row, $return_error = false ) { global $bds_dr_posts, $bds_dr_next_post_id; $id = ++$bds_dr_next_post_id; $bds_dr_posts[ $id ] = $row + array( 'ID' => $id ); return $id; }
function wp_update_post( $row ) { global $bds_dr_posts; $id = (int) $row['ID']; foreach ( $row as $key => $value ) { if ( 'ID' !== $key ) { $bds_dr_posts[ $id ][ $key ] = $value; } } return $id; }
function get_current_user_id() { return 7; }
function wp_salt( $scheme ) { return 'test-only-salt'; }
function get_transient( $key ) { global $bds_dr_transients; return $bds_dr_transients[ $key ] ?? false; }
function set_transient( $key, $value, $expiration ) { global $bds_dr_transients; $bds_dr_transients[ $key ] = $value; return true; }
function bds_smart_profile_config( $listing_id ) { return array( 'enabled' => 101 === (int) $listing_id || 102 === (int) $listing_id ); }
function bds_smart_profile_public_url( $listing_id ) { return bds_smart_profile_config( $listing_id )['enabled'] ? 'https://directory.branddad.social/go/test-' . (int) $listing_id . '/?ref=house' : ''; }

require dirname( __DIR__ ) . '/deploy/001-bds-directory-device-router-mu.php';

function bds_dr_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

$bds_dr_posts[101] = array( 'ID' => 101, 'post_type' => 'at_biz_dir', 'post_status' => 'publish', 'post_title' => 'Owner A' );
$bds_dr_posts[102] = array( 'ID' => 102, 'post_type' => 'at_biz_dir', 'post_status' => 'publish', 'post_title' => 'Owner B' );
$bds_dr_posts[103] = array( 'ID' => 103, 'post_type' => 'at_biz_dir', 'post_status' => 'draft', 'post_title' => 'Draft' );

bds_dr_expect( isset( $bds_dr_actions['template_redirect'][-1] ), 'public router runs before ordinary template routing' );
bds_dr_expect( isset( $bds_dr_actions['admin_post_bds_directory_device_save'][10] ), 'writes are authenticated admin-post actions' );
bds_dr_expect( bds_directory_device_is_directory_site(), 'router uses configured Directory home host' );
bds_dr_expect( '' === bds_directory_device_normalize_token( 'short' ), 'short tokens are rejected' );
bds_dr_expect( '' === bds_directory_device_normalize_token( str_repeat( 'a', 31 ) . '/' ), 'non-base64url token is rejected' );

$token_a = bds_directory_device_generate_token();
$token_b = bds_directory_device_generate_token();
bds_dr_expect( 32 === strlen( $token_a ) && preg_match( '/^[A-Za-z0-9_-]{32}$/', $token_a ), 'token has 192 bits in base64url form' );
bds_dr_expect( $token_a !== $token_b, 'token generation is not deterministic' );
bds_dr_expect( bds_directory_device_valid_listing( 101 ), 'published enabled Smart Profile is eligible' );
bds_dr_expect( ! bds_directory_device_valid_listing( 103 ), 'draft listing is ineligible' );

$device_id = bds_directory_device_create( 101, 'card' );
bds_dr_expect( is_int( $device_id ) && $device_id > 0, 'eligible device is created' );
bds_dr_expect( 'yes' === get_post_meta( $device_id, '_bds_device_active', true ), 'new device is active' );
$stored_token = get_post_meta( $device_id, '_bds_device_token', true );
bds_dr_expect( $device_id === bds_directory_device_resolve( $stored_token ), 'active token resolves to exact private device' );
bds_dr_expect( 101 === (int) get_post_meta( $device_id, '_bds_device_listing_id', true ), 'device is assigned to exact listing' );
bds_dr_expect( 1 === count( get_post_meta( $device_id, '_bds_device_assignment_history_v1', true ) ), 'create audit is recorded once' );

bds_dr_expect( bds_directory_device_reassign( $device_id, 102 ), 'administrator-domain reassign accepts another eligible listing' );
bds_dr_expect( 102 === (int) get_post_meta( $device_id, '_bds_device_listing_id', true ), 'reassign changes only the assigned listing' );
bds_dr_expect( 2 === count( get_post_meta( $device_id, '_bds_device_assignment_history_v1', true ) ), 'reassign audit is appended' );

$_SERVER['REMOTE_ADDR'] = '203.0.113.12';
$_SERVER['HTTP_USER_AGENT'] = 'BrandDad test';
bds_dr_expect( bds_directory_device_record_tap( $device_id ), 'first bounded tap is recorded' );
bds_dr_expect( ! bds_directory_device_record_tap( $device_id ), 'duplicate visitor tap inside dedupe window is ignored' );
$metrics = get_post_meta( $device_id, '_bds_device_metrics_v1', true );
bds_dr_expect( 1 === array_sum( $metrics ), 'only one aggregate tap is stored' );

bds_dr_expect( bds_directory_device_deactivate( $device_id ), 'device can be deactivated' );
bds_dr_expect( 0 === bds_directory_device_resolve( $stored_token ), 'deactivated token no longer resolves' );
bds_dr_expect( 3 === count( get_post_meta( $device_id, '_bds_device_assignment_history_v1', true ) ), 'deactivation audit is appended' );

$invalid_type = bds_directory_device_create( 101, 'unknown' );
bds_dr_expect( is_wp_error( $invalid_type ), 'unknown product types fail closed' );

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/001-bds-directory-device-router-mu.php' );
bds_dr_expect( false !== strpos( $source, "current_user_can( 'manage_options' )" ), 'control-plane writes require administrator capability' );
bds_dr_expect( false !== strpos( $source, "check_admin_referer( 'bds_directory_device_save' )" ), 'control-plane writes require nonce' );
bds_dr_expect( false !== strpos( $source, "CONTENT_LENGTH" ) && false !== strpos( $source, '> 4096' ), 'admin request body is bounded' );
bds_dr_expect( false !== strpos( $source, "^/t/([A-Za-z0-9_-]{32})" ), 'public route has an exact token schema' );
bds_dr_expect( false === stripos( $source, 'api.qrserver.com' ) && false === stripos( $source, 'chart.googleapis.com' ), 'no third-party QR or tracking service receives the profile URL' );
bds_dr_expect( false === stripos( $source, 'wp_remote_' ) && false === stripos( $source, 'curl_' ), 'router performs no outbound fetch' );
bds_dr_expect( false === stripos( $source, '_billing_' ) && false === stripos( $source, 'user_email' ) && false === stripos( $source, 'get_order' ) && false === stripos( $source, 'wc_get_order' ), 'device storage does not copy private contact or commerce data' );

fwrite( STDOUT, "Directory device router tests passed.\n" );
