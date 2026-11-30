<?php
/**
 * Plugin Name: BrandDad Directory Social Analytics Core
 * Description: Private, owner-scoped social connection and verified analytics foundation for Directory Smart Profiles.
 * Version: 0.1.1
 * Author: BrandDad Social
 *
 * Provider adapters are separate and must use official APIs. This core is
 * fail-closed until server configuration and an approved adapter are present.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDS_SOCIAL_ANALYTICS_VERSION', '0.1.1' );
define( 'BDS_SOCIAL_CONNECTION_TYPE', 'bds_social_conn' );
define( 'BDS_SOCIAL_METRIC_TYPE', 'bds_social_metric' );

/** @return bool */
function bds_social_analytics_enabled() {
	$enabled = defined( 'BDS_SOCIAL_ANALYTICS_ENABLED' ) && true === BDS_SOCIAL_ANALYTICS_ENABLED;
	return (bool) apply_filters( 'bds_social_analytics_enabled', $enabled );
}

/** @return array<string> */
function bds_social_allowed_providers() {
	return array( 'instagram', 'facebook', 'tiktok', 'youtube', 'linkedin', 'x' );
}

/** @return array<string> */
function bds_social_allowed_metrics() {
	return array(
		'followers', 'subscribers', 'following', 'total_posts', 'recent_posts',
		'likes', 'comments', 'shares', 'saves', 'views', 'average_views',
		'reach', 'impressions', 'engagement_rate', 'follower_growth',
	);
}

/** @return array<string> */
function bds_social_connection_statuses() {
	return array( 'active', 'reconnect', 'disconnected', 'error' );
}

/** Register private storage types. */
function bds_social_register_types() {
	register_post_type(
		BDS_SOCIAL_CONNECTION_TYPE,
		array(
			'label'           => 'Social connections',
			'public'          => false,
			'show_ui'         => false,
			'show_in_rest'    => false,
			'supports'        => array( 'author' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		)
	);
	register_post_type(
		BDS_SOCIAL_METRIC_TYPE,
		array(
			'label'           => 'Social metric snapshots',
			'public'          => false,
			'show_ui'         => false,
			'show_in_rest'    => false,
			'supports'        => array( 'author' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'bds_social_register_types' );

/**
 * Token encryption key is a dedicated 32-byte base64 server secret.
 *
 * @return string Binary key or empty string.
 */
function bds_social_token_key() {
	if ( ! defined( 'BDS_SOCIAL_TOKEN_KEY_B64' ) || ! function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) ) {
		return '';
	}
	$encoded = trim( (string) BDS_SOCIAL_TOKEN_KEY_B64 );
	$key     = base64_decode( $encoded, true );
	return is_string( $key ) && SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES === strlen( $key ) ? $key : '';
}

/**
 * @param string $reference Opaque connection reference.
 * @param string $provider  Approved provider.
 * @param int    $user_id   WordPress user.
 * @param int    $listing_id Directorist listing.
 * @return string
 */
function bds_social_token_aad( $reference, $provider, $user_id, $listing_id ) {
	return 'bds-social-v1|' . $reference . '|' . $provider . '|' . absint( $user_id ) . '|' . absint( $listing_id );
}

/**
 * @param string $plaintext Sensitive provider value.
 * @param string $aad       Versioned associated data.
 * @return string JSON envelope or empty string.
 */
function bds_social_encrypt( $plaintext, $aad ) {
	$key = bds_social_token_key();
	if ( '' === $key || ! is_string( $plaintext ) || '' === $plaintext || strlen( $plaintext ) > 16384 ) {
		return '';
	}
	try {
		$nonce  = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
		$cipher = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $plaintext, $aad, $nonce, $key );
		return wp_json_encode(
			array(
				'v' => 1,
				'n' => base64_encode( $nonce ),
				'c' => base64_encode( $cipher ),
			)
		);
	} catch ( Throwable $error ) {
		return '';
	}
}

/**
 * @param string $envelope Stored JSON envelope.
 * @param string $aad      Exact associated data.
 * @return string
 */
function bds_social_decrypt( $envelope, $aad ) {
	$key = bds_social_token_key();
	if ( '' === $key || ! is_string( $envelope ) || strlen( $envelope ) > 32768 ) {
		return '';
	}
	$data = json_decode( $envelope, true, 8 );
	if ( ! is_array( $data ) || 1 !== ( $data['v'] ?? 0 ) || ! isset( $data['n'], $data['c'] ) ) {
		return '';
	}
	$nonce  = base64_decode( (string) $data['n'], true );
	$cipher = base64_decode( (string) $data['c'], true );
	if ( ! is_string( $nonce ) || SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES !== strlen( $nonce ) || ! is_string( $cipher ) ) {
		return '';
	}
	try {
		$value = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( $cipher, $aad, $nonce, $key );
		return is_string( $value ) ? $value : '';
	} catch ( Throwable $error ) {
		return '';
	}
}

/**
 * @param int $listing_id Listing id.
 * @param int $user_id    User id.
 * @return bool
 */
function bds_social_can_manage_listing( $listing_id, $user_id = 0 ) {
	$listing_id = absint( $listing_id );
	$user_id    = $user_id ? absint( $user_id ) : get_current_user_id();
	return $listing_id > 0
		&& 'at_biz_dir' === get_post_type( $listing_id )
		&& 'publish' === get_post_status( $listing_id )
		&& $user_id > 0
		&& user_can( $user_id, 'edit_post', $listing_id );
}

/**
 * Internal provider-adapter API. No REST route accepts provider tokens.
 *
 * @param int                 $user_id User id.
 * @param int                 $listing_id Listing id.
 * @param string              $provider Provider slug.
 * @param array<string,mixed> $verified Verified official-provider result.
 * @return string|WP_Error Opaque reference or error.
 */
function bds_social_connection_upsert( $user_id, $listing_id, $provider, $verified ) {
	$user_id   = absint( $user_id );
	$listing_id = absint( $listing_id );
	$provider  = sanitize_key( (string) $provider );
	$verified  = is_array( $verified ) ? $verified : array();
	if ( ! bds_social_analytics_enabled() || ! bds_social_can_manage_listing( $listing_id, $user_id ) || ! in_array( $provider, bds_social_allowed_providers(), true ) ) {
		return new WP_Error( 'social_connection_denied', 'The social connection is unavailable.', array( 'status' => 403 ) );
	}
	$external_id = sanitize_text_field( (string) ( $verified['external_account_id'] ?? '' ) );
	$username    = sanitize_text_field( (string) ( $verified['username'] ?? '' ) );
	$account_type = sanitize_key( (string) ( $verified['account_type'] ?? '' ) );
	$access      = (string) ( $verified['access_token'] ?? '' );
	$refresh     = (string) ( $verified['refresh_token'] ?? '' );
	$expires     = absint( $verified['token_expires_at'] ?? 0 );
	$scopes      = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) ( $verified['granted_scopes'] ?? array() ) ) ) ) );
	if ( '' === $external_id || strlen( $external_id ) > 300 || '' === $username || strlen( $username ) > 100 || strlen( $account_type ) > 60 || '' === $access || count( $scopes ) > 30 ) {
		return new WP_Error( 'invalid_social_identity', 'The provider identity is incomplete.', array( 'status' => 422 ) );
	}

	$matches = get_posts(
		array(
			'post_type'      => BDS_SOCIAL_CONNECTION_TYPE,
			'post_status'    => 'private',
			'author'         => $user_id,
			'posts_per_page' => 2,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => '_bds_social_listing_id', 'value' => $listing_id, 'compare' => '=' ),
				array( 'key' => '_bds_social_provider', 'value' => $provider, 'compare' => '=' ),
			),
		)
	);
	if ( count( $matches ) > 1 ) {
		return new WP_Error( 'social_connection_conflict', 'The social connection could not be resolved.', array( 'status' => 409 ) );
	}
	$post_id   = $matches ? absint( $matches[0] ) : 0;
	$reference = $post_id ? sanitize_text_field( (string) get_post_meta( $post_id, '_bds_social_reference', true ) ) : '';
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $reference ) ) {
		$reference = bin2hex( random_bytes( 16 ) );
	}
	$aad        = bds_social_token_aad( $reference, $provider, $user_id, $listing_id );
	$access_enc = bds_social_encrypt( $access, $aad . '|access' );
	$refresh_enc = '' !== $refresh ? bds_social_encrypt( $refresh, $aad . '|refresh' ) : '';
	$external_enc = bds_social_encrypt( $external_id, $aad . '|external' );
	if ( '' === $access_enc || '' === $external_enc || ( '' !== $refresh && '' === $refresh_enc ) ) {
		return new WP_Error( 'social_encryption_unavailable', 'Secure token storage is unavailable.', array( 'status' => 503 ) );
	}
	$is_new = ! $post_id;
	if ( $is_new ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => BDS_SOCIAL_CONNECTION_TYPE,
				'post_status' => 'private',
				'post_author' => $user_id,
				'post_title'  => 'BrandDad social connection ' . $reference,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return new WP_Error( 'social_connection_save_failed', 'The social connection could not be saved.', array( 'status' => 503 ) );
		}
		update_post_meta( $post_id, '_bds_social_reference', $reference );
		update_post_meta( $post_id, '_bds_social_created_at', gmdate( DATE_ATOM ) );
	}
	update_post_meta( $post_id, '_bds_social_listing_id', $listing_id );
	update_post_meta( $post_id, '_bds_social_provider', $provider );
	update_post_meta( $post_id, '_bds_social_username', $username );
	update_post_meta( $post_id, '_bds_social_account_type', $account_type );
	update_post_meta( $post_id, '_bds_social_access_token', $access_enc );
	update_post_meta( $post_id, '_bds_social_refresh_token', $refresh_enc );
	update_post_meta( $post_id, '_bds_social_external_id', $external_enc );
	update_post_meta( $post_id, '_bds_social_token_expires_at', $expires );
	update_post_meta( $post_id, '_bds_social_scopes', array_slice( $scopes, 0, 30 ) );
	update_post_meta( $post_id, '_bds_social_status', 'active' );
	if ( $is_new ) {
		update_post_meta( $post_id, '_bds_social_collection_consent', 'yes' );
		update_post_meta( $post_id, '_bds_social_public_consent', 'no' );
		update_post_meta( $post_id, '_bds_social_recommendation_consent', 'no' );
	}
	update_post_meta( $post_id, '_bds_social_version', max( 1, absint( get_post_meta( $post_id, '_bds_social_version', true ) ) + 1 ) );
	update_post_meta( $post_id, '_bds_social_updated_at', gmdate( DATE_ATOM ) );
	do_action( 'bds_social_connection_saved', $post_id, $user_id, $listing_id, $provider );
	return $reference;
}

/**
 * @param string $reference Opaque reference.
 * @param int    $user_id Owner.
 * @return int
 */
function bds_social_owned_connection_id( $reference, $user_id ) {
	$reference = sanitize_text_field( (string) $reference );
	$user_id   = absint( $user_id );
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $reference ) || ! $user_id ) {
		return 0;
	}
	$posts = get_posts( array( 'post_type' => BDS_SOCIAL_CONNECTION_TYPE, 'post_status' => 'private', 'author' => $user_id, 'posts_per_page' => 2, 'fields' => 'ids', 'meta_key' => '_bds_social_reference', 'meta_value' => $reference ) );
	return 1 === count( $posts ) ? absint( $posts[0] ) : 0;
}

/** @param int $post_id Connection post. @return array<string,mixed> */
function bds_social_connection_item( $post_id ) {
	$provider = sanitize_key( (string) get_post_meta( $post_id, '_bds_social_provider', true ) );
	$status   = sanitize_key( (string) get_post_meta( $post_id, '_bds_social_status', true ) );
	return array(
		'reference'              => sanitize_text_field( (string) get_post_meta( $post_id, '_bds_social_reference', true ) ),
		'listing_id'             => absint( get_post_meta( $post_id, '_bds_social_listing_id', true ) ),
		'provider'               => in_array( $provider, bds_social_allowed_providers(), true ) ? $provider : '',
		'username'               => sanitize_text_field( (string) get_post_meta( $post_id, '_bds_social_username', true ) ),
		'account_type'           => sanitize_key( (string) get_post_meta( $post_id, '_bds_social_account_type', true ) ),
		'status'                 => in_array( $status, bds_social_connection_statuses(), true ) ? $status : 'error',
		'collection_consent'     => 'yes' === get_post_meta( $post_id, '_bds_social_collection_consent', true ),
		'public_consent'         => 'yes' === get_post_meta( $post_id, '_bds_social_public_consent', true ),
		'recommendation_consent' => 'yes' === get_post_meta( $post_id, '_bds_social_recommendation_consent', true ),
		'public_metrics'         => bds_social_public_metric_names( $post_id ),
		'last_successful_sync'   => sanitize_text_field( (string) get_post_meta( $post_id, '_bds_social_last_success', true ) ),
		'version'                => absint( get_post_meta( $post_id, '_bds_social_version', true ) ),
	);
}

/** @param int $post_id Connection post. @return array<string> */
function bds_social_public_metric_names( $post_id ) {
	$stored = get_post_meta( $post_id, '_bds_social_public_metrics', true );
	$stored = is_array( $stored ) ? $stored : array();
	return array_values( array_intersect( bds_social_allowed_metrics(), array_unique( array_map( 'sanitize_key', $stored ) ) ) );
}

/** REST permission with an early body cap. */
function bds_social_rest_permission() {
	if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( $_SERVER['CONTENT_LENGTH'] ) > 8192 ) {
		return new WP_Error( 'request_too_large', 'The request is too large.', array( 'status' => 413 ) );
	}
	return is_user_logged_in();
}

/** @return WP_REST_Response */
function bds_social_connections_list() {
	$user_id = get_current_user_id();
	$posts   = get_posts( array( 'post_type' => BDS_SOCIAL_CONNECTION_TYPE, 'post_status' => 'private', 'author' => $user_id, 'posts_per_page' => 50, 'orderby' => 'date', 'order' => 'DESC' ) );
	return rest_ensure_response( array( 'items' => array_map( static fn( $post ) => bds_social_connection_item( $post->ID ), $posts ) ) );
}

/** @param string $scope Lock material. @return string */
function bds_social_lock( $scope ) {
	$key = 'bds_social_lock_' . substr( hash( 'sha256', (string) $scope ), 0, 28 );
	if ( add_option( $key, time(), '', false ) ) {
		return $key;
	}
	if ( absint( get_option( $key, 0 ) ) < time() - 60 ) {
		delete_option( $key );
		return add_option( $key, time(), '', false ) ? $key : '';
	}
	return '';
}

/** @param WP_REST_Request $request Request. @return WP_REST_Response|WP_Error */
function bds_social_privacy_update( WP_REST_Request $request ) {
	$post_id = bds_social_owned_connection_id( $request['reference'], get_current_user_id() );
	if ( ! $post_id ) {
		return new WP_Error( 'social_connection_not_found', 'Social connection not found.', array( 'status' => 404 ) );
	}
	$listing_id = absint( get_post_meta( $post_id, '_bds_social_listing_id', true ) );
	if ( ! bds_social_can_manage_listing( $listing_id ) ) {
		return new WP_Error( 'social_connection_not_found', 'Social connection not found.', array( 'status' => 404 ) );
	}
	$version = absint( $request->get_param( 'version' ) );
	$current = absint( get_post_meta( $post_id, '_bds_social_version', true ) );
	if ( $version !== $current ) {
		return new WP_Error( 'version_conflict', 'This connection changed. Reload and try again.', array( 'status' => 409, 'current_version' => $current ) );
	}
	$metrics = $request->get_param( 'public_metrics' );
	if ( ! is_array( $metrics ) || count( $metrics ) > count( bds_social_allowed_metrics() ) ) {
		return new WP_Error( 'invalid_metrics', 'Choose only supported public metrics.', array( 'status' => 422 ) );
	}
	$metrics = array_values( array_intersect( bds_social_allowed_metrics(), array_unique( array_map( 'sanitize_key', $metrics ) ) ) );
	$lock    = bds_social_lock( 'privacy|' . $post_id );
	if ( ! $lock ) {
		return new WP_Error( 'social_connection_busy', 'This connection is already being updated.', array( 'status' => 409 ) );
	}
	try {
		update_post_meta( $post_id, '_bds_social_collection_consent', rest_sanitize_boolean( $request->get_param( 'collection_consent' ) ) ? 'yes' : 'no' );
		update_post_meta( $post_id, '_bds_social_public_consent', rest_sanitize_boolean( $request->get_param( 'public_consent' ) ) ? 'yes' : 'no' );
		update_post_meta( $post_id, '_bds_social_recommendation_consent', rest_sanitize_boolean( $request->get_param( 'recommendation_consent' ) ) ? 'yes' : 'no' );
		update_post_meta( $post_id, '_bds_social_public_metrics', $metrics );
		update_post_meta( $post_id, '_bds_social_version', $current + 1 );
		update_post_meta( $post_id, '_bds_social_updated_at', gmdate( DATE_ATOM ) );
		return rest_ensure_response( bds_social_connection_item( $post_id ) );
	} finally {
		delete_option( $lock );
	}
}

/** @param int $connection_id Connection. @return bool */
function bds_social_delete_metric_records( $connection_id ) {
	for ( $batch = 0; $batch < 10; $batch++ ) {
		$metrics = get_posts( array( 'post_type' => BDS_SOCIAL_METRIC_TYPE, 'post_status' => 'private', 'posts_per_page' => 500, 'fields' => 'ids', 'meta_key' => '_bds_social_connection_id', 'meta_value' => absint( $connection_id ) ) );
		if ( ! $metrics ) {
			return true;
		}
		foreach ( $metrics as $metric_id ) {
			wp_delete_post( absint( $metric_id ), true );
		}
	}
	return ! get_posts( array( 'post_type' => BDS_SOCIAL_METRIC_TYPE, 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_bds_social_connection_id', 'meta_value' => absint( $connection_id ) ) );
}

/** @param WP_REST_Request $request Request. @return WP_REST_Response|WP_Error */
function bds_social_disconnect( WP_REST_Request $request ) {
	$post_id = bds_social_owned_connection_id( $request['reference'], get_current_user_id() );
	if ( ! $post_id || ! bds_social_can_manage_listing( absint( get_post_meta( $post_id, '_bds_social_listing_id', true ) ) ) ) {
		return new WP_Error( 'social_connection_not_found', 'Social connection not found.', array( 'status' => 404 ) );
	}
	$lock = bds_social_lock( 'disconnect|' . $post_id );
	if ( ! $lock ) {
		return new WP_Error( 'social_connection_busy', 'This connection is already being updated.', array( 'status' => 409 ) );
	}
	try {
		$provider = sanitize_key( (string) get_post_meta( $post_id, '_bds_social_provider', true ) );
		do_action( 'bds_social_provider_disconnect_requested', $post_id, $provider );
		delete_post_meta( $post_id, '_bds_social_access_token' );
		delete_post_meta( $post_id, '_bds_social_refresh_token' );
		delete_post_meta( $post_id, '_bds_social_external_id' );
		update_post_meta( $post_id, '_bds_social_status', 'disconnected' );
		update_post_meta( $post_id, '_bds_social_collection_consent', 'no' );
		update_post_meta( $post_id, '_bds_social_public_consent', 'no' );
		update_post_meta( $post_id, '_bds_social_recommendation_consent', 'no' );
		update_post_meta( $post_id, '_bds_social_public_metrics', array() );
		update_post_meta( $post_id, '_bds_social_disconnected_at', gmdate( DATE_ATOM ) );
		update_post_meta( $post_id, '_bds_social_version', absint( get_post_meta( $post_id, '_bds_social_version', true ) ) + 1 );
		return rest_ensure_response( array( 'status' => 'disconnected' ) );
	} finally {
		delete_option( $lock );
	}
}

/** @param WP_REST_Request $request Request. @return WP_REST_Response|WP_Error */
function bds_social_delete_connection( WP_REST_Request $request ) {
	if ( 'delete_social_data' !== sanitize_key( (string) $request->get_param( 'confirm' ) ) ) {
		return new WP_Error( 'confirmation_required', 'Confirm deletion of this social connection.', array( 'status' => 422 ) );
	}
	$post_id = bds_social_owned_connection_id( $request['reference'], get_current_user_id() );
	if ( ! $post_id || ! bds_social_can_manage_listing( absint( get_post_meta( $post_id, '_bds_social_listing_id', true ) ) ) ) {
		return new WP_Error( 'social_connection_not_found', 'Social connection not found.', array( 'status' => 404 ) );
	}
	$lock = bds_social_lock( 'delete|' . $post_id );
	if ( ! $lock ) {
		return new WP_Error( 'social_connection_busy', 'This connection is already being updated.', array( 'status' => 409 ) );
	}
	try {
		do_action( 'bds_social_provider_disconnect_requested', $post_id, sanitize_key( (string) get_post_meta( $post_id, '_bds_social_provider', true ) ) );
		if ( ! bds_social_delete_metric_records( $post_id ) ) {
			return new WP_Error( 'social_data_delete_incomplete', 'The social data could not be completely deleted. Try again.', array( 'status' => 503 ) );
		}
		wp_delete_post( $post_id, true );
		return rest_ensure_response( array( 'status' => 'deleted' ) );
	} finally {
		delete_option( $lock );
	}
}

/**
 * Internal adapter API for one normalized provider observation.
 *
 * @param string              $reference Connection reference.
 * @param array<string,mixed> $observation Verified provider observation.
 * @return int Stored id or zero.
 */
function bds_social_metric_record( $reference, $observation ) {
	$observation = is_array( $observation ) ? $observation : array();
	$posts = get_posts( array( 'post_type' => BDS_SOCIAL_CONNECTION_TYPE, 'post_status' => 'private', 'posts_per_page' => 2, 'fields' => 'ids', 'meta_key' => '_bds_social_reference', 'meta_value' => sanitize_text_field( (string) $reference ) ) );
	if ( 1 !== count( $posts ) ) {
		return 0;
	}
	$connection_id = absint( $posts[0] );
	if ( 'active' !== get_post_meta( $connection_id, '_bds_social_status', true ) || 'yes' !== get_post_meta( $connection_id, '_bds_social_collection_consent', true ) ) {
		return 0;
	}
	$user_id = absint( get_post_field( 'post_author', $connection_id ) );
	$metric  = sanitize_key( (string) ( $observation['metric_name'] ?? '' ) );
	$period  = sanitize_text_field( (string) ( $observation['reporting_period'] ?? '' ) );
	$source  = sanitize_key( (string) ( $observation['source'] ?? '' ) );
	$value   = $observation['metric_value'] ?? null;
	$collected = absint( $observation['collected_at'] ?? time() );
	if ( ! in_array( $metric, bds_social_allowed_metrics(), true ) || ! preg_match( '/^\d{4}-(?:\d{2}|W\d{2}|Q[1-4])$/', $period ) || 'api' !== $source || ! is_numeric( $value ) || (float) $value < 0 || (float) $value > 1000000000000 || $collected < time() - YEAR_IN_SECONDS || $collected > time() + 300 ) {
		return 0;
	}
	$value = round( (float) $value, 4 );
	$key   = hash_hmac( 'sha256', $connection_id . '|' . $metric . '|' . $period . '|' . $collected . '|' . $value, wp_salt( 'auth' ) );
	$lock  = bds_social_lock( 'metric|' . $key );
	if ( ! $lock ) {
		return 0;
	}
	try {
		$existing = get_posts( array( 'post_type' => BDS_SOCIAL_METRIC_TYPE, 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_bds_social_metric_key', 'meta_value' => $key ) );
		if ( $existing ) {
			return absint( $existing[0] );
		}
		$post_id = wp_insert_post( array( 'post_type' => BDS_SOCIAL_METRIC_TYPE, 'post_status' => 'private', 'post_author' => $user_id, 'post_title' => 'BrandDad social metric ' . $metric ), true );
		if ( is_wp_error( $post_id ) ) {
			return 0;
		}
		update_post_meta( $post_id, '_bds_social_metric_key', $key );
		update_post_meta( $post_id, '_bds_social_connection_id', $connection_id );
		update_post_meta( $post_id, '_bds_social_metric_name', $metric );
		update_post_meta( $post_id, '_bds_social_metric_value', $value );
		update_post_meta( $post_id, '_bds_social_reporting_period', $period );
		update_post_meta( $post_id, '_bds_social_metric_source', 'api' );
		update_post_meta( $post_id, '_bds_social_collected_at', $collected );
		update_post_meta( $post_id, '_bds_social_expires_at', min( $collected + ( 2 * YEAR_IN_SECONDS ), time() + ( 2 * YEAR_IN_SECONDS ) ) );
		update_post_meta( $connection_id, '_bds_social_last_success', gmdate( DATE_ATOM, $collected ) );
		update_post_meta( $connection_id, '_bds_social_failure_count', 0 );
		return absint( $post_id );
	} finally {
		delete_option( $lock );
	}
}

/** @param int $connection_id Connection. @param bool $public_only Public projection. @return array<int,array<string,mixed>> */
function bds_social_metrics_for_connection( $connection_id, $public_only = false ) {
	$connection_id = absint( $connection_id );
	$allowed = $public_only ? bds_social_public_metric_names( $connection_id ) : bds_social_allowed_metrics();
	if ( $public_only && ( 'yes' !== get_post_meta( $connection_id, '_bds_social_public_consent', true ) || 'active' !== get_post_meta( $connection_id, '_bds_social_status', true ) ) ) {
		return array();
	}
	$posts = get_posts( array( 'post_type' => BDS_SOCIAL_METRIC_TYPE, 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_bds_social_connection_id', 'meta_value' => $connection_id ) );
	$items = array();
	$seen  = array();
	foreach ( $posts as $post ) {
		$name = sanitize_key( (string) get_post_meta( $post->ID, '_bds_social_metric_name', true ) );
		if ( isset( $seen[ $name ] ) || ! in_array( $name, $allowed, true ) ) {
			continue;
		}
		$seen[ $name ] = true;
		$items[] = array(
			'metric_name'     => $name,
			'metric_value'    => (float) get_post_meta( $post->ID, '_bds_social_metric_value', true ),
			'reporting_period'=> sanitize_text_field( (string) get_post_meta( $post->ID, '_bds_social_reporting_period', true ) ),
			'source'          => 'api',
			'collected_at'    => absint( get_post_meta( $post->ID, '_bds_social_collected_at', true ) ),
		);
	}
	return $items;
}

/** @return WP_REST_Response */
function bds_social_metrics_list() {
	$user_id = get_current_user_id();
	$connections = get_posts( array( 'post_type' => BDS_SOCIAL_CONNECTION_TYPE, 'post_status' => 'private', 'author' => $user_id, 'posts_per_page' => 50 ) );
	$items = array();
	foreach ( $connections as $connection ) {
		$items[] = array( 'connection' => bds_social_connection_item( $connection->ID ), 'metrics' => bds_social_metrics_for_connection( $connection->ID, false ) );
	}
	return rest_ensure_response( array( 'items' => $items ) );
}

/**
 * Public projection for Smart Profiles and creator discovery.
 *
 * @param int $listing_id Listing.
 * @return array<int,array<string,mixed>>
 */
function bds_social_public_metrics_for_listing( $listing_id ) {
	$listing_id = absint( $listing_id );
	if ( 'at_biz_dir' !== get_post_type( $listing_id ) || 'publish' !== get_post_status( $listing_id ) ) {
		return array();
	}
	$connections = get_posts( array( 'post_type' => BDS_SOCIAL_CONNECTION_TYPE, 'post_status' => 'private', 'posts_per_page' => 20, 'meta_key' => '_bds_social_listing_id', 'meta_value' => $listing_id ) );
	$items = array();
	foreach ( $connections as $connection ) {
		$metrics = bds_social_metrics_for_connection( $connection->ID, true );
		if ( $metrics ) {
			$item = bds_social_connection_item( $connection->ID );
			$items[] = array( 'provider' => $item['provider'], 'username' => $item['username'], 'metrics' => $metrics, 'last_successful_sync' => $item['last_successful_sync'] );
		}
	}
	return $items;
}

/** Register authenticated customer routes only. */
function bds_social_register_routes() {
	register_rest_route( 'branddad/v1', '/me/social-connections', array( 'methods' => 'GET', 'callback' => 'bds_social_connections_list', 'permission_callback' => 'bds_social_rest_permission' ) );
	register_rest_route( 'branddad/v1', '/me/social-connections/(?P<reference>[a-f0-9]{32})/privacy', array( 'methods' => 'POST', 'callback' => 'bds_social_privacy_update', 'permission_callback' => 'bds_social_rest_permission' ) );
	register_rest_route( 'branddad/v1', '/me/social-connections/(?P<reference>[a-f0-9]{32})/disconnect', array( 'methods' => 'POST', 'callback' => 'bds_social_disconnect', 'permission_callback' => 'bds_social_rest_permission' ) );
	register_rest_route( 'branddad/v1', '/me/social-connections/(?P<reference>[a-f0-9]{32})', array( 'methods' => 'DELETE', 'callback' => 'bds_social_delete_connection', 'permission_callback' => 'bds_social_rest_permission' ) );
	register_rest_route( 'branddad/v1', '/me/social-metrics', array( 'methods' => 'GET', 'callback' => 'bds_social_metrics_list', 'permission_callback' => 'bds_social_rest_permission' ) );
}
add_action( 'rest_api_init', 'bds_social_register_routes' );

/** Remove expired metric snapshots in bounded batches. */
function bds_social_retention_cleanup() {
	$expired = get_posts(
		array(
			'post_type'      => BDS_SOCIAL_METRIC_TYPE,
			'post_status'    => 'private',
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'meta_key'       => '_bds_social_expires_at',
			'meta_value'     => time(),
			'meta_compare'   => '<=',
			'meta_type'      => 'NUMERIC',
		)
	);
	foreach ( $expired as $post_id ) {
		wp_delete_post( absint( $post_id ), true );
	}
}
add_action( 'bds_social_retention_cleanup', 'bds_social_retention_cleanup' );

/** Schedule retention only. Provider adapters own their bounded refresh jobs. */
function bds_social_schedule_retention() {
	if ( ! bds_social_analytics_enabled() ) {
		return;
	}
	if ( function_exists( 'as_next_scheduled_action' ) && function_exists( 'as_schedule_recurring_action' ) ) {
		if ( ! as_next_scheduled_action( 'bds_social_retention_cleanup', array(), 'branddad' ) ) {
			as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, 'bds_social_retention_cleanup', array(), 'branddad', true );
		}
		return;
	}
	if ( ! wp_next_scheduled( 'bds_social_retention_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bds_social_retention_cleanup' );
	}
}
add_action( 'init', 'bds_social_schedule_retention', 30 );
