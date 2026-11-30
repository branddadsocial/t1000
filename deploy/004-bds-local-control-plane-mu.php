<?php
/**
 * Plugin Name: BrandDad Local Control Plane
 * Description: Administrator-only local health summary and deny-only feature pause controls.
 * Version: 0.1.1
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_CONTROL_PLANE_VERSION', '0.1.1' );
define( 'BDS_CONTROL_PLANE_OPTION', 'bds_control_plane_state_v1' );
define( 'BDS_CONTROL_PLANE_AUDIT_OPTION', 'bds_control_plane_audit_v1' );

function bds_control_plane_capabilities() {
	return array( 'ai_execution', 'social_analytics', 'creator_discovery', 'video_jobs', 'outbound_followup' );
}

function bds_control_plane_state() {
	$stored = get_option( BDS_CONTROL_PLANE_OPTION, array() );
	$stored = is_array( $stored ) ? $stored : array();
	$pauses = array();
	$updated_at = $stored['updated_at'] ?? '';
	foreach ( bds_control_plane_capabilities() as $capability ) {
		$pauses[ $capability ] = ! empty( $stored['pauses'][ $capability ] );
	}
	return array(
		'revision'   => max( 1, absint( $stored['revision'] ?? 1 ) ),
		'pauses'     => $pauses,
		'updated_at' => is_scalar( $updated_at ) ? sanitize_text_field( (string) $updated_at ) : '',
	);
}

/**
 * Deny-only gate. A false result can stop work; a true result cannot enable a
 * feature whose own configuration, entitlement, consent, or credentials fail.
 */
function bds_control_plane_allows( $capability ) {
	$capability = sanitize_key( is_scalar( $capability ) ? (string) $capability : '' );
	if ( ! in_array( $capability, bds_control_plane_capabilities(), true ) ) {
		return false;
	}
	$state = bds_control_plane_state();
	return empty( $state['pauses'][ $capability ] );
}

function bds_control_plane_permission() {
	return is_user_logged_in() && current_user_can( 'manage_options' );
}

function bds_control_plane_lock() {
	$key   = 'bds_control_plane_write_lock';
	$token = time() . '|' . wp_generate_password( 24, false, false );
	if ( add_option( $key, $token, '', 'no' ) ) {
		return array( $key, $token );
	}
	$current = (string) get_option( $key, '' );
	$parts   = explode( '|', $current, 2 );
	if ( ! empty( $parts[0] ) && ( time() - absint( $parts[0] ) ) > 15 ) {
		delete_option( $key );
		if ( add_option( $key, $token, '', 'no' ) ) {
			return array( $key, $token );
		}
	}
	return new WP_Error( 'bds_control_plane_busy', 'Controls are being updated. Try again.', array( 'status' => 409 ) );
}

function bds_control_plane_unlock( $lock ) {
	if ( is_array( $lock ) && 2 === count( $lock ) && hash_equals( (string) get_option( $lock[0], '' ), (string) $lock[1] ) ) {
		delete_option( $lock[0] );
	}
}

function bds_control_plane_private_response( $data ) {
	$response = rest_ensure_response( $data );
	if ( method_exists( $response, 'header' ) ) {
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
		$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
	}
	return $response;
}

function bds_control_plane_count_ai_jobs() {
	$cached = get_transient( 'bds_control_plane_ai_counts_v1' );
	if ( is_array( $cached ) && isset( $cached['status'], $cached['counts'] ) ) {
		return $cached;
	}
	$statuses = array( 'pending', 'running', 'awaiting_customer_approval', 'completed', 'failed', 'cancelled' );
	$counts   = array_fill_keys( $statuses, 0 );
	if ( ! post_type_exists( 'bds_ai_job' ) ) {
		$result = array( 'status' => 'unavailable', 'counts' => $counts );
		set_transient( 'bds_control_plane_ai_counts_v1', $result, 30 );
		return $result;
	}
	foreach ( $statuses as $status ) {
		$query = new WP_Query(
			array(
				'post_type'              => 'bds_ai_job',
				'post_status'            => 'private',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'     => '_bds_status',
						'value'   => $status,
						'compare' => '=',
					),
				),
			)
		);
		$counts[ $status ] = absint( $query->found_posts );
	}
	$result = array( 'status' => 'measured', 'counts' => $counts );
	set_transient( 'bds_control_plane_ai_counts_v1', $result, 30 );
	return $result;
}

function bds_control_plane_readiness() {
	$state = bds_control_plane_state();
	$host  = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	return array(
		'version' => BDS_CONTROL_PLANE_VERSION,
		'site'    => array(
			'host'        => is_string( $host ) ? strtolower( $host ) : '',
			'environment' => function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production',
		),
		'controls' => $state,
		'features' => array(
			'ai_execution' => array(
				'installed'              => function_exists( 'bds_ai_exec_create_job' ),
				'allowed'                => bds_control_plane_allows( 'ai_execution' ),
				'provider_key_configured'=> defined( 'BDS_FORMWISE_EXECUTION_KEY' ) && '' !== trim( (string) BDS_FORMWISE_EXECUTION_KEY ),
			),
			'social_analytics' => array(
				'installed' => function_exists( 'bds_social_analytics_enabled' ),
				'allowed'   => bds_control_plane_allows( 'social_analytics' ),
				'enabled'   => function_exists( 'bds_social_analytics_enabled' ) && bds_social_analytics_enabled(),
			),
			'creator_discovery' => array(
				'installed' => function_exists( 'bds_creator_discovery_enabled' ),
				'allowed'   => bds_control_plane_allows( 'creator_discovery' ),
				'enabled'   => function_exists( 'bds_creator_discovery_enabled' ) && bds_creator_discovery_enabled(),
			),
			'video_jobs' => array(
				'installed' => function_exists( 'bds_video_create_job' ),
				'allowed'   => bds_control_plane_allows( 'video_jobs' ),
			),
			'outbound_followup' => array(
				'installed' => function_exists( 'bds_sales_followup_schedule' ),
				'allowed'   => bds_control_plane_allows( 'outbound_followup' ),
			),
		),
		'configuration' => array(
			'account_link_secret_configured' => defined( 'BDS_ACCOUNT_LINK_SECRET' ) && strlen( (string) BDS_ACCOUNT_LINK_SECRET ) >= 32,
			'action_scheduler_available'      => function_exists( 'as_enqueue_async_action' ),
			'libsodium_available'             => function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ),
		),
		'work' => array(
			'ai_jobs' => bds_control_plane_count_ai_jobs(),
		),
		'retry' => array(
			'generic_replay_available' => false,
			'ai_policy_available'      => function_exists( 'bds_ai_exec_retry_policy' ),
			'customer_resubmission'    => 'Only pre-provider failures and explicit rate-limit rejection may produce a resubmission disposition.',
			'manual_reconciliation'    => 'Network uncertainty, ambiguous provider outcomes, and metering failures are never replayed automatically.',
		),
	);
}

function bds_control_plane_get() {
	return bds_control_plane_private_response( bds_control_plane_readiness() );
}

function bds_control_plane_update( WP_REST_Request $request ) {
	$content_length = absint( $request->get_header( 'content-length' ) );
	if ( $content_length > 8192 || strlen( (string) $request->get_body() ) > 8192 ) {
		return new WP_Error( 'bds_control_plane_payload_too_large', 'Request is too large.', array( 'status' => 413 ) );
	}
	$payload = $request->get_json_params();
	if ( ! is_array( $payload ) || ! isset( $payload['revision'], $payload['pauses'] ) || ! is_array( $payload['pauses'] ) ) {
		return new WP_Error( 'bds_control_plane_invalid', 'Revision and pauses object are required.', array( 'status' => 400 ) );
	}
	$revision = is_scalar( $payload['revision'] )
		? filter_var( $payload['revision'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) )
		: false;
	if ( false === $revision ) {
		return new WP_Error( 'bds_control_plane_invalid_revision', 'A valid revision is required.', array( 'status' => 422 ) );
	}
	$allowed = array_fill_keys( bds_control_plane_capabilities(), true );
	$changes = array();
	foreach ( $payload['pauses'] as $capability => $paused ) {
		$capability = sanitize_key( is_scalar( $capability ) ? (string) $capability : '' );
		if ( ! isset( $allowed[ $capability ] ) || ! is_bool( $paused ) ) {
			return new WP_Error( 'bds_control_plane_invalid_pause', 'Pause names and values must be allowlisted booleans.', array( 'status' => 422 ) );
		}
		$changes[ $capability ] = $paused;
	}
	$lock = bds_control_plane_lock();
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	try {
		$current = bds_control_plane_state();
		if ( (int) $revision !== $current['revision'] ) {
			return new WP_Error( 'bds_control_plane_stale', 'Controls changed. Refresh and try again.', array( 'status' => 409 ) );
		}
		$events = array();
		foreach ( $changes as $capability => $paused ) {
			if ( $current['pauses'][ $capability ] !== $paused ) {
				$current['pauses'][ $capability ] = $paused;
				$events[] = array(
					'capability' => $capability,
					'paused'     => $paused,
					'at'         => gmdate( 'c' ),
					'actor'      => get_current_user_id(),
				);
			}
		}
		if ( $events ) {
			$current['revision']++;
			$current['updated_at'] = gmdate( 'c' );
			update_option( BDS_CONTROL_PLANE_OPTION, $current, false );
			$audit = get_option( BDS_CONTROL_PLANE_AUDIT_OPTION, array() );
			$audit = is_array( $audit ) ? $audit : array();
			update_option( BDS_CONTROL_PLANE_AUDIT_OPTION, array_slice( array_merge( $events, $audit ), 0, 50 ), false );
		}
	} finally {
		bds_control_plane_unlock( $lock );
	}
	return bds_control_plane_private_response( bds_control_plane_readiness() );
}

function bds_control_plane_filter_social( $enabled ) {
	return (bool) $enabled && bds_control_plane_allows( 'social_analytics' );
}

function bds_control_plane_filter_creator( $enabled ) {
	return (bool) $enabled && bds_control_plane_allows( 'creator_discovery' );
}

add_filter( 'bds_social_analytics_enabled', 'bds_control_plane_filter_social' );
add_filter( 'bds_creator_discovery_enabled', 'bds_control_plane_filter_creator' );

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'branddad/v1',
			'/admin/control-plane',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => 'bds_control_plane_get',
					'permission_callback' => 'bds_control_plane_permission',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => 'bds_control_plane_update',
					'permission_callback' => 'bds_control_plane_permission',
				),
			)
		);
	}
);
