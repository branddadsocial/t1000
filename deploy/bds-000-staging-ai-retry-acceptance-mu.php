<?php
/**
 * Plugin Name: BrandDad Staging AI Retry Acceptance
 * Description: One-time exact-host proof of AI retry dispositions, owner isolation, duplicate blocking, and cleanup.
 * Version: 0.1.0
 * Author: BrandDad Social
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_STAGING_AI_RETRY_VERSION', '0.1.0' );
define( 'BDS_STAGING_AI_RETRY_HOST', 'staging-branddad-social.stackstaging.com' );
define( 'BDS_STAGING_AI_RETRY_MARKER', 'bds-staging-ai-retry-v1-20261130' );
define( 'BDS_STAGING_AI_RETRY_REPORT', 'bds_staging_ai_retry_report_v1' );

function bds_staging_ai_retry_is_host() {
	return BDS_STAGING_AI_RETRY_HOST === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
}

function bds_staging_ai_retry_save_report( $complete, $checks, $errors ) {
	$allowlist = array(
		'dependencies_loaded',
		'fixture_users_verified',
		'no_marker_collision',
		'four_jobs_created',
		'owner_retry_manual_review',
		'cross_owner_read_denied',
		'active_identical_blocked',
		'uncertain_identical_blocked',
		'safe_failure_allowed',
		'completed_allowed',
		'cross_owner_fingerprint_isolated',
		'malformed_fingerprint_denied',
		'fixture_records_cleaned',
		'original_context_restored',
	);
	$safe_checks = array();
	foreach ( $allowlist as $key ) {
		$safe_checks[ $key ] = true === ( $checks[ $key ] ?? false );
	}
	$safe_errors = array();
	foreach ( array_slice( (array) $errors, 0, 10 ) as $error ) {
		$safe_errors[] = substr( sanitize_key( (string) $error ), 0, 80 );
	}
	update_option(
		BDS_STAGING_AI_RETRY_REPORT,
		array(
			'version'      => BDS_STAGING_AI_RETRY_VERSION,
			'complete'     => true === $complete,
			'checks'       => $safe_checks,
			'error_codes'  => $safe_errors,
			'completed_at' => gmdate( DATE_ATOM ),
		),
		false
	);
}

/** Create one private, marker-owned test job. */
function bds_staging_ai_retry_job( $user_id, $fingerprint, $status, $error_code ) {
	$job_id = wp_insert_post(
		array(
			'post_type'   => 'bds_ai_job',
			'post_status' => 'private',
			'post_author' => absint( $user_id ),
			'post_title'  => 'Staging AI retry acceptance',
		),
		true
	);
	if ( is_wp_error( $job_id ) ) {
		return $job_id;
	}
	update_post_meta( $job_id, '_bds_staging_ai_retry_fixture', BDS_STAGING_AI_RETRY_MARKER );
	update_post_meta( $job_id, '_bds_request_fingerprint', $fingerprint );
	update_post_meta( $job_id, '_bds_tool', 'social_draft' );
	update_post_meta( $job_id, '_bds_status', sanitize_key( $status ) );
	update_post_meta( $job_id, '_bds_error_code', sanitize_key( $error_code ) );
	update_post_meta( $job_id, '_bds_credit_cost', 5 );
	return absint( $job_id );
}

/** Delete only an exact fixture created by this acceptance invocation. */
function bds_staging_ai_retry_delete_job( $job_id, $user_id ) {
	$post = get_post( absint( $job_id ) );
	if ( ! $post instanceof WP_Post
		|| 'bds_ai_job' !== $post->post_type
		|| 'private' !== $post->post_status
		|| absint( $user_id ) !== absint( $post->post_author )
		|| BDS_STAGING_AI_RETRY_MARKER !== (string) get_post_meta( $post->ID, '_bds_staging_ai_retry_fixture', true ) ) {
		return false;
	}
	return (bool) wp_delete_post( $post->ID, true );
}

function bds_staging_ai_retry_run() {
	if ( ! bds_staging_ai_retry_is_host() || get_option( BDS_STAGING_AI_RETRY_REPORT, false ) ) {
		return;
	}
	$lock_key = 'bds_staging_ai_retry_lock_v1';
	if ( ! add_option( $lock_key, time(), '', false ) ) {
		if ( absint( get_option( $lock_key, 0 ) ) >= time() - 300 ) {
			return;
		}
		delete_option( $lock_key );
		if ( ! add_option( $lock_key, time(), '', false ) ) {
			return;
		}
	}

	$original_user = get_current_user_id();
	$checks        = array();
	$errors        = array();
	$jobs          = array();
	$user_a        = 0;
	try {
		$required = array( 'bds_ai_exec_retry_policy', 'bds_ai_exec_request_gate', 'bds_ai_exec_job_response' );
		$checks['dependencies_loaded'] = true;
		foreach ( $required as $function ) {
			if ( ! function_exists( $function ) ) {
				$checks['dependencies_loaded'] = false;
			}
		}
		if ( ! $checks['dependencies_loaded'] ) {
			throw new RuntimeException( 'missing_dependency' );
		}

		$user_a = absint( username_exists( 'bds_stage_acceptance_a' ) );
		$user_b = absint( username_exists( 'bds_stage_acceptance_b' ) );
		$checks['fixture_users_verified'] = $user_a && $user_b
			&& 'a' === (string) get_user_meta( $user_a, '_bds_staging_auth_fixture', true )
			&& 'b' === (string) get_user_meta( $user_b, '_bds_staging_auth_fixture', true )
			&& ! user_can( $user_a, 'manage_options' )
			&& ! user_can( $user_b, 'manage_options' );
		if ( ! $checks['fixture_users_verified'] ) {
			throw new RuntimeException( 'fixture_users_unavailable' );
		}

		$collision = get_posts(
			array(
				'post_type'      => 'bds_ai_job',
				'post_status'    => 'private',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_bds_staging_ai_retry_fixture',
				'meta_value'     => BDS_STAGING_AI_RETRY_MARKER,
			)
		);
		$checks['no_marker_collision'] = empty( $collision );
		if ( ! $checks['no_marker_collision'] ) {
			throw new RuntimeException( 'fixture_record_collision' );
		}

		$fingerprints = array(
			'active'    => hash_hmac( 'sha256', 'active', wp_salt( 'auth' ) ),
			'uncertain' => hash_hmac( 'sha256', 'uncertain', wp_salt( 'auth' ) ),
			'safe'      => hash_hmac( 'sha256', 'safe', wp_salt( 'auth' ) ),
			'completed' => hash_hmac( 'sha256', 'completed', wp_salt( 'auth' ) ),
		);
		$definitions = array(
			'active'    => array( 'running', '' ),
			'uncertain' => array( 'failed', 'provider_network_uncertain' ),
			'safe'      => array( 'failed', 'job_schedule_failed' ),
			'completed' => array( 'completed', '' ),
		);
		foreach ( $definitions as $key => $definition ) {
			$job_id = bds_staging_ai_retry_job( $user_a, $fingerprints[ $key ], $definition[0], $definition[1] );
			if ( is_wp_error( $job_id ) ) {
				throw new RuntimeException( 'fixture_job_create_failed' );
			}
			$jobs[ $key ] = absint( $job_id );
		}
		$checks['four_jobs_created'] = 4 === count( $jobs );

		wp_set_current_user( $user_a );
		$owner_job = bds_ai_exec_job_response( $jobs['uncertain'] );
		$checks['owner_retry_manual_review'] = is_array( $owner_job )
			&& 'manual_review' === (string) ( $owner_job['retry']['disposition'] ?? '' );

		wp_set_current_user( $user_b );
		$foreign_job = bds_ai_exec_job_response( $jobs['uncertain'] );
		$foreign_data = is_wp_error( $foreign_job ) ? $foreign_job->get_error_data() : array();
		$checks['cross_owner_read_denied'] = is_wp_error( $foreign_job )
			&& 'not_found' === $foreign_job->get_error_code()
			&& 404 === absint( $foreign_data['status'] ?? 0 );

		wp_set_current_user( $user_a );
		$active = bds_ai_exec_request_gate( $user_a, $fingerprints['active'] );
		$uncertain = bds_ai_exec_request_gate( $user_a, $fingerprints['uncertain'] );
		$checks['active_identical_blocked'] = is_wp_error( $active ) && 'request_already_active' === $active->get_error_code();
		$checks['uncertain_identical_blocked'] = is_wp_error( $uncertain ) && 'manual_review_required' === $uncertain->get_error_code();
		$checks['safe_failure_allowed'] = true === bds_ai_exec_request_gate( $user_a, $fingerprints['safe'] );
		$checks['completed_allowed'] = true === bds_ai_exec_request_gate( $user_a, $fingerprints['completed'] );
		$checks['cross_owner_fingerprint_isolated'] = true === bds_ai_exec_request_gate( $user_b, $fingerprints['active'] );
		$malformed = bds_ai_exec_request_gate( $user_a, 'not-a-server-fingerprint' );
		$checks['malformed_fingerprint_denied'] = is_wp_error( $malformed ) && 'request_fingerprint_invalid' === $malformed->get_error_code();
	} catch ( Throwable $error ) {
		$errors[] = $error->getMessage();
	} finally {
		$clean = true;
		foreach ( $jobs as $job_id ) {
			if ( ! bds_staging_ai_retry_delete_job( $job_id, $user_a ) || get_post( $job_id ) ) {
				$clean = false;
			}
		}
		$checks['fixture_records_cleaned'] = $clean;
		wp_set_current_user( $original_user );
		$checks['original_context_restored'] = $original_user === get_current_user_id();
	}

	$complete = 14 === count( $checks ) && 14 === count( array_filter( $checks ) ) && empty( $errors );
	try {
		bds_staging_ai_retry_save_report( $complete, $checks, $errors );
	} finally {
		delete_option( $lock_key );
	}
}
add_action( 'init', 'bds_staging_ai_retry_run', 101 );

function bds_staging_ai_retry_report() {
	$report = get_option( BDS_STAGING_AI_RETRY_REPORT, array() );
	return rest_ensure_response( is_array( $report ) ? $report : array() );
}

function bds_staging_ai_retry_register_route() {
	if ( ! bds_staging_ai_retry_is_host() ) {
		return;
	}
	register_rest_route(
		'branddad/v1',
		'/staging/ai-retry-acceptance',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_staging_ai_retry_report',
			'permission_callback' => 'bds_staging_ai_retry_is_host',
		)
	);
}
add_action( 'rest_api_init', 'bds_staging_ai_retry_register_route' );
