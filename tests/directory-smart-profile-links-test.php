<?php

define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );

$bds_sp_actions       = array();
$bds_sp_filters       = array();
$bds_sp_options       = array();
$bds_sp_meta          = array();
$bds_sp_posts         = array();
$bds_sp_logged_in     = true;
$bds_sp_editable      = array();
$bds_sp_current_user  = 17;

function add_action( $hook, $callback, $priority = 10 ) {
	global $bds_sp_actions;
	$bds_sp_actions[ $hook ][ $priority ] = $callback;
}

function add_filter( $hook, $callback, $priority = 10 ) {
	global $bds_sp_filters;
	$bds_sp_filters[ $hook ][ $priority ] = $callback;
}

function sanitize_title( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$value = preg_replace( '/[^a-z0-9-]+/', '-', $value );
	return trim( $value, '-' );
}

function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function is_user_logged_in() {
	global $bds_sp_logged_in;
	return $bds_sp_logged_in;
}

function current_user_can( $capability, $listing_id ) {
	global $bds_sp_editable;
	return 'edit_post' === $capability && ! empty( $bds_sp_editable[ (int) $listing_id ] );
}

function get_current_user_id() {
	global $bds_sp_current_user;
	return $bds_sp_current_user;
}

function get_post_type( $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ]['type'] ?? '';
}

function get_post_status( $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ]['status'] ?? '';
}

function get_post_field( $field, $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ][ $field ] ?? '';
}

function get_post_meta( $listing_id, $key, $single = false ) {
	global $bds_sp_meta;
	return $bds_sp_meta[ (int) $listing_id ][ $key ] ?? '';
}

function update_post_meta( $listing_id, $key, $value ) {
	global $bds_sp_meta;
	$bds_sp_meta[ (int) $listing_id ][ $key ] = $value;
	return true;
}

function get_option( $key, $default = false ) {
	global $bds_sp_options;
	return array_key_exists( $key, $bds_sp_options ) ? $bds_sp_options[ $key ] : $default;
}

function add_option( $key, $value, $deprecated = '', $autoload = true ) {
	global $bds_sp_options;
	if ( array_key_exists( $key, $bds_sp_options ) ) {
		return false;
	}
	$bds_sp_options[ $key ] = $value;
	return true;
}

function update_option( $key, $value, $autoload = null ) {
	global $bds_sp_options;
	$bds_sp_options[ $key ] = $value;
	return true;
}

function delete_option( $key ) {
	global $bds_sp_options;
	unset( $bds_sp_options[ $key ] );
	return true;
}

function absint( $value ) {
	return abs( (int) $value );
}

function get_page_by_path( $slug, $output = OBJECT, $type = 'page' ) {
	global $bds_sp_posts;
	foreach ( $bds_sp_posts as $id => $post ) {
		if ( $type === $post['type'] && $slug === $post['post_name'] ) {
			return (object) array( 'ID' => $id );
		}
	}
	return null;
}

function add_query_arg( $key, $value, $url ) {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

function bds_sp_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/deploy/000-bds-directory-smart-profile-links-mu.php';

bds_sp_expect( isset( $bds_sp_actions['template_redirect'][0] ), 'public redirect is registered at the start of template routing' );
bds_sp_expect( isset( $bds_sp_actions['admin_post_bds_smart_profile_save_slug'][10] ), 'slug save is authenticated admin-post only' );
bds_sp_expect( ! isset( $bds_sp_actions['admin_post_nopriv_bds_smart_profile_save_slug'] ), 'no anonymous slug-save handler exists' );

$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
bds_sp_expect( bds_smart_profile_is_directory_host(), 'the Directory host is accepted' );
$_SERVER['HTTP_HOST'] = 'go.branddad.social';
bds_sp_expect( ! bds_smart_profile_is_directory_host(), 'the separate go host remains a hard no-op' );
$_SERVER['HTTP_HOST'] = 'directory.branddad.social.attacker.example';
bds_sp_expect( ! bds_smart_profile_is_directory_host(), 'host suffix confusion is rejected' );

bds_sp_expect( 'playa-plumber' === bds_smart_profile_normalize_slug( 'Playa Plumber' ), 'plain owner text becomes a bounded ASCII slug' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( 'go' ), 'reserved route is rejected' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( 'ab' ), 'short slug is rejected' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( str_repeat( 'a', 41 ) ), 'long slug is rejected' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( array( 'not', 'scalar' ) ), 'non-scalar input is rejected' );

$bds_sp_posts[101] = array( 'type' => 'at_biz_dir', 'status' => 'publish', 'post_name' => 'original-business' );
$bds_sp_posts[102] = array( 'type' => 'at_biz_dir', 'status' => 'draft', 'post_name' => 'draft-business' );
$bds_sp_posts[103] = array( 'type' => 'post', 'status' => 'publish', 'post_name' => 'ordinary-post' );
$bds_sp_posts[104] = array( 'type' => 'at_biz_dir', 'status' => 'publish', 'post_name' => 'existing-listing' );
$bds_sp_editable[101] = true;

bds_sp_expect( bds_smart_profile_can_manage( 101 ), 'WordPress edit_post capability authorizes the listing' );
bds_sp_expect( ! bds_smart_profile_can_manage( 102 ), 'authorship alone is never used as authorization' );
$bds_sp_logged_in = false;
bds_sp_expect( ! bds_smart_profile_can_manage( 101 ), 'an authenticated capability is not enough after logout' );
$bds_sp_logged_in = true;

bds_sp_expect( 'saved' === bds_smart_profile_claim_slug( 101, 'playa-plumber' ), 'an owner slug receives the atomic index' );
bds_sp_expect( 101 === $bds_sp_options['bds_sp_slug_playa-plumber'], 'slug index records the exact listing id' );
bds_sp_expect( 'playa-plumber' === $bds_sp_meta[101]['_bds_smart_profile_slug'], 'listing stores the selected slug' );
bds_sp_expect( 'unchanged' === bds_smart_profile_claim_slug( 101, 'playa-plumber' ), 'a retry is idempotent' );

$bds_sp_options['bds_sp_slug_taken-name'] = 999;
bds_sp_expect( 'conflict' === bds_smart_profile_claim_slug( 101, 'taken-name' ), 'a slug owned by another listing is refused' );
bds_sp_expect( 'playa-plumber' === $bds_sp_meta[101]['_bds_smart_profile_slug'], 'a conflict does not overwrite the current slug' );
bds_sp_expect( 'conflict' === bds_smart_profile_claim_slug( 101, 'existing-listing' ), 'another listing canonical slug cannot be shadowed' );

bds_sp_expect( 101 === bds_smart_profile_resolve_listing_id( 'playa-plumber' ), 'indexed published slug resolves' );
bds_sp_expect( 0 === bds_smart_profile_resolve_listing_id( 'draft-business' ), 'draft listing never resolves publicly' );
bds_sp_expect( 0 === bds_smart_profile_resolve_listing_id( 'ordinary-post' ), 'wrong post type never resolves publicly' );
bds_sp_expect( 0 === bds_smart_profile_resolve_listing_id( 'missing-business' ), 'missing slug returns no resource' );

$bds_sp_meta[101]['_bds_partnero_ref'] = 'Owner_1234';
bds_sp_expect( 'owner_1234' === bds_smart_profile_listing_ref( 101 ), 'existing Partnero identifier is normalized without a new ledger' );
$url = bds_smart_profile_public_url( 101 );
bds_sp_expect( 'https://directory.branddad.social/go/playa-plumber/?ref=owner_1234' === $url, 'public URL is fixed to the Directory host and authoritative ref' );
bds_sp_expect( false === strpos( $url, 'go.branddad.social' ), 'public URL never enables the separate go host' );

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/000-bds-directory-smart-profile-links-mu.php' );
bds_sp_expect( false === strpos( $source, "admin_post_nopriv_bds_smart_profile_save_slug" ), 'source contains no anonymous write route' );
bds_sp_expect( false === strpos( $source, "get_post_field( 'post_author'" ), 'source contains no post-author authorization fallback' );
bds_sp_expect( false === strpos( $source, "'go.branddad.social' ===" ), 'source contains no executable go-host allow rule' );
bds_sp_expect( false === strpos( $source, '$_GET' ), 'incoming query values cannot choose the authoritative referral id' );
bds_sp_expect( false !== strpos( $source, "'POST' !== \$method" ), 'state-changing handler rejects non-POST methods' );

fwrite( STDOUT, "Directory Smart Profile link tests passed.\n" );
