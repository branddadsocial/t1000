<?php
/**
 * Plugin Name: BrandDad AI Video Jobs Core
 * Description: Private provider-neutral video job, entitlement, and cost-control foundation.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_VIDEO_JOBS_VERSION', '0.1.0' );
define( 'BDS_VIDEO_JOB_TYPE', 'bds_video_job' );

function bds_video_jobs_enabled() {
	$enabled = defined( 'BDS_VIDEO_STUDIO_ENABLED' ) && true === BDS_VIDEO_STUDIO_ENABLED;
	if ( function_exists( 'bds_control_plane_allows' ) && ! bds_control_plane_allows( 'video_jobs' ) ) {
		return false;
	}
	return (bool) apply_filters( 'bds_video_jobs_enabled', $enabled );
}

function bds_video_register_type() {
	register_post_type(
		BDS_VIDEO_JOB_TYPE,
		array(
			'label'           => 'Video jobs',
			'public'          => false,
			'show_ui'         => false,
			'show_in_rest'    => false,
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'supports'        => array( 'author' ),
		)
	);
}
add_action( 'init', 'bds_video_register_type' );

function bds_video_catalog() {
	return array(
		'modes' => array( 'prompt', 'website', 'blog', 'product', 'directory-listing' ),
		'styles' => array( 'brand-story', 'educational', 'faceless', 'product-demo', 'social-short' ),
		'aspect_ratios' => array( '9:16', '1:1', '16:9' ),
		'durations' => array( 15, 30, 60 ),
		'languages' => array( 'en', 'es', 'fr', 'pt', 'de', 'it' ),
	);
}

function bds_video_permission() {
	return is_user_logged_in() && get_current_user_id() > 0;
}

function bds_video_text( $value, $limit ) {
	$value = is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value, true ) ) : '';
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $value, 0, $limit, 'UTF-8' );
	}
	return substr( $value, 0, $limit );
}

function bds_video_source_url( $value ) {
	if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
		return '';
	}
	$url   = esc_url_raw( trim( (string) $value ), array( 'https' ) );
	$parts = $url ? wp_parse_url( $url ) : false;
	if (
		! is_array( $parts )
		|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
		|| empty( $parts['host'] )
		|| isset( $parts['user'] )
		|| isset( $parts['pass'] )
		|| ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] )
	) {
		return '';
	}
	$host = strtolower( rtrim( (string) $parts['host'], '.' ) );
	if (
		'localhost' === $host
		|| filter_var( $host, FILTER_VALIDATE_IP )
		|| preg_match( '/\.(?:local|internal|localhost|test)$/', $host )
	) {
		return '';
	}
	return $url;
}

function bds_video_request_payload( WP_REST_Request $request ) {
	$content_length = absint( $request->get_header( 'content-length' ) );
	if ( $content_length > 24576 || strlen( (string) $request->get_body() ) > 24576 ) {
		return new WP_Error( 'bds_video_payload_too_large', 'Request is too large.', array( 'status' => 413 ) );
	}
	$payload = $request->get_json_params();
	return is_array( $payload ) ? $payload : new WP_Error( 'bds_video_invalid_payload', 'A JSON object is required.', array( 'status' => 400 ) );
}

function bds_video_normalize_spec( $payload ) {
	$catalog = bds_video_catalog();
	$mode    = sanitize_key( is_scalar( $payload['mode'] ?? null ) ? (string) $payload['mode'] : '' );
	$style   = sanitize_key( is_scalar( $payload['style'] ?? null ) ? (string) $payload['style'] : '' );
	$aspect  = is_scalar( $payload['aspect_ratio'] ?? null ) ? (string) $payload['aspect_ratio'] : '';
	$language= sanitize_key( is_scalar( $payload['language'] ?? null ) ? (string) $payload['language'] : '' );
	$duration= is_scalar( $payload['duration_seconds'] ?? null ) ? absint( $payload['duration_seconds'] ) : 0;
	$prompt  = bds_video_text( $payload['prompt'] ?? '', 2000 );
	$title   = bds_video_text( $payload['title'] ?? '', 120 );
	$source  = bds_video_source_url( $payload['source_url'] ?? '' );
	if ( ! in_array( $mode, $catalog['modes'], true ) ) {
		return new WP_Error( 'bds_video_invalid_mode', 'Choose a supported video mode.', array( 'status' => 422 ) );
	}
	if ( ! in_array( $style, $catalog['styles'], true ) ) {
		return new WP_Error( 'bds_video_invalid_style', 'Choose a supported video style.', array( 'status' => 422 ) );
	}
	if ( ! in_array( $aspect, $catalog['aspect_ratios'], true ) || ! in_array( $duration, $catalog['durations'], true ) || ! in_array( $language, $catalog['languages'], true ) ) {
		return new WP_Error( 'bds_video_invalid_format', 'Choose a supported format, duration, and language.', array( 'status' => 422 ) );
	}
	if ( strlen( $prompt ) < 10 ) {
		return new WP_Error( 'bds_video_prompt_required', 'Describe the video you want to create.', array( 'status' => 422 ) );
	}
	if ( 'prompt' !== $mode && '' === $source ) {
		return new WP_Error( 'bds_video_source_required', 'This mode requires an HTTPS source URL.', array( 'status' => 422 ) );
	}
	return array(
		'mode'             => $mode,
		'style'            => $style,
		'aspect_ratio'     => $aspect,
		'duration_seconds' => $duration,
		'language'         => $language,
		'title'            => $title,
		'prompt'           => $prompt,
		'source_url'       => $source,
	);
}

function bds_video_lock( $key ) {
	$key   = 'bds_video_lock_' . substr( hash( 'sha256', (string) $key ), 0, 40 );
	$token = time() . '|' . wp_generate_password( 24, false, false );
	if ( add_option( $key, $token, '', 'no' ) ) {
		return array( $key, $token );
	}
	$current = (string) get_option( $key, '' );
	$parts   = explode( '|', $current, 2 );
	if ( ! empty( $parts[0] ) && ( time() - absint( $parts[0] ) ) > 30 ) {
		delete_option( $key );
		if ( add_option( $key, $token, '', 'no' ) ) {
			return array( $key, $token );
		}
	}
	return false;
}

function bds_video_unlock( $lock ) {
	if ( is_array( $lock ) && 2 === count( $lock ) && hash_equals( (string) get_option( $lock[0], '' ), (string) $lock[1] ) ) {
		delete_option( $lock[0] );
	}
}

function bds_video_reserve_usage( $user_id, $spec, $idempotency_hash ) {
	$reservation = apply_filters( 'bds_video_usage_reserve', null, $user_id, $spec, $idempotency_hash );
	if ( ! is_array( $reservation ) ) {
		return new WP_Error( 'bds_video_entitlement_unavailable', 'Video access is not configured for this account.', array( 'status' => 403 ) );
	}
	$reference = is_scalar( $reservation['reference'] ?? null ) ? (string) $reservation['reference'] : '';
	$currency  = is_scalar( $reservation['currency'] ?? null ) ? strtoupper( (string) $reservation['currency'] ) : '';
	$max_cost  = is_scalar( $reservation['max_cost_minor'] ?? null ) ? filter_var( $reservation['max_cost_minor'], FILTER_VALIDATE_INT ) : false;
	$credits   = is_scalar( $reservation['credit_cost'] ?? null ) ? filter_var( $reservation['credit_cost'], FILTER_VALIDATE_INT ) : false;
	if (
		! preg_match( '/^[A-Za-z0-9._:-]{16,128}$/', $reference )
		|| ! in_array( $currency, array( 'USD', 'MXN', 'CAD', 'GBP', 'EUR' ), true )
		|| false === $max_cost || $max_cost < 0 || $max_cost > 100000
		|| false === $credits || $credits < 1 || $credits > 10000
	) {
		return new WP_Error( 'bds_video_invalid_reservation', 'Video usage could not be reserved safely.', array( 'status' => 503 ) );
	}
	return array(
		'reference'      => $reference,
		'currency'       => $currency,
		'max_cost_minor' => (int) $max_cost,
		'credit_cost'    => (int) $credits,
	);
}

function bds_video_release_usage( $user_id, $reservation, $reason ) {
	do_action( 'bds_video_usage_release', $user_id, $reservation, sanitize_key( (string) $reason ) );
}

function bds_video_commit_usage( $job_id ) {
	if ( '1' === (string) get_post_meta( $job_id, '_bds_usage_committed', true ) ) {
		return true;
	}
	$committed = apply_filters(
		'bds_video_usage_commit',
		false,
		absint( get_post_field( 'post_author', $job_id ) ),
		(string) get_post_meta( $job_id, '_bds_reservation', true ),
		absint( get_post_meta( $job_id, '_bds_actual_cost_minor', true ) ),
		(string) get_post_meta( $job_id, '_bds_currency', true )
	);
	if ( true !== $committed ) {
		return false;
	}
	update_post_meta( $job_id, '_bds_usage_committed', '1' );
	return true;
}

function bds_video_job_response( $job_id ) {
	$post = get_post( $job_id );
	if ( ! $post instanceof WP_Post || BDS_VIDEO_JOB_TYPE !== $post->post_type || absint( $post->post_author ) !== get_current_user_id() ) {
		return new WP_Error( 'bds_video_job_not_found', 'Video job not found.', array( 'status' => 404 ) );
	}
	$spec = json_decode( (string) get_post_meta( $job_id, '_bds_spec', true ), true );
	$spec = is_array( $spec ) ? $spec : array();
	return array(
		'id'          => absint( $job_id ),
		'status'      => sanitize_key( (string) get_post_meta( $job_id, '_bds_status', true ) ),
		'spec'        => $spec,
		'credit_cost' => absint( get_post_meta( $job_id, '_bds_credit_cost', true ) ),
		'result'      => (string) get_post_meta( $job_id, '_bds_result', true ),
		'error_code'  => sanitize_key( (string) get_post_meta( $job_id, '_bds_error_code', true ) ),
		'created_at'  => get_post_time( DATE_ATOM, true, $post ),
		'updated_at'  => get_post_modified_time( DATE_ATOM, true, $post ),
	);
}

function bds_video_private_response( $data, $status = 200 ) {
	$response = new WP_REST_Response( $data, $status );
	$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
	$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
	return $response;
}

function bds_video_get_job( WP_REST_Request $request ) {
	$data = bds_video_job_response( absint( $request['id'] ) );
	return is_wp_error( $data ) ? $data : bds_video_private_response( $data );
}

function bds_video_list_jobs( WP_REST_Request $request ) {
	$page_raw = $request->get_param( 'page' );
	$page     = min( 100, max( 1, absint( is_scalar( $page_raw ) ? $page_raw : 1 ) ) );
	$query    = new WP_Query(
		array(
			'post_type'      => BDS_VIDEO_JOB_TYPE,
			'post_status'    => 'private',
			'author'         => get_current_user_id(),
			'posts_per_page' => 20,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		$response = bds_video_job_response( $post->ID );
		if ( ! is_wp_error( $response ) ) {
			$items[] = $response;
		}
	}
	return bds_video_private_response( array( 'items' => $items, 'page' => $page, 'total' => absint( $query->found_posts ), 'total_pages' => absint( $query->max_num_pages ) ) );
}

function bds_video_create_job( WP_REST_Request $request ) {
	if ( ! bds_video_jobs_enabled() ) {
		return new WP_Error( 'bds_video_unavailable', 'Video creation is not available.', array( 'status' => 503 ) );
	}
	$payload = bds_video_request_payload( $request );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}
	$spec = bds_video_normalize_spec( $payload );
	if ( is_wp_error( $spec ) ) {
		return $spec;
	}
	$idempotency = bds_video_text( $request->get_header( 'Idempotency-Key' ), 128 );
	if ( ! preg_match( '/^[A-Za-z0-9._:-]{16,64}$/', $idempotency ) ) {
		return new WP_Error( 'bds_video_idempotency_required', 'A valid Idempotency-Key header is required.', array( 'status' => 422 ) );
	}
	$user_id   = get_current_user_id();
	$body_hash = hash( 'sha256', wp_json_encode( array( $user_id, $spec ) ) );
	$idem_hash = hash_hmac( 'sha256', $idempotency . '|' . $body_hash, wp_salt( 'auth' ) );
	$lock      = bds_video_lock( 'create|' . $user_id . '|' . $idem_hash );
	if ( ! $lock ) {
		return new WP_Error( 'bds_video_busy', 'This request is already being created.', array( 'status' => 409 ) );
	}
	try {
		$existing = get_posts(
			array(
				'post_type'      => BDS_VIDEO_JOB_TYPE,
				'post_status'    => 'private',
				'author'         => $user_id,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_bds_idempotency',
				'meta_value'     => $idem_hash,
			)
		);
		if ( $existing ) {
			return bds_video_private_response( bds_video_job_response( $existing[0] ) );
		}
		$reservation = bds_video_reserve_usage( $user_id, $spec, $idem_hash );
		if ( is_wp_error( $reservation ) ) {
			return $reservation;
		}
		$job_id = wp_insert_post(
			array(
				'post_type'   => BDS_VIDEO_JOB_TYPE,
				'post_status' => 'private',
				'post_author' => $user_id,
				'post_title'  => 'Video job ' . gmdate( 'Y-m-d H:i:s' ),
			),
			true
		);
		if ( is_wp_error( $job_id ) ) {
			bds_video_release_usage( $user_id, $reservation['reference'], 'job_create_failed' );
			return new WP_Error( 'bds_video_create_failed', 'Video job could not be created.', array( 'status' => 500 ) );
		}
		update_post_meta( $job_id, '_bds_status', 'pending' );
		update_post_meta( $job_id, '_bds_spec', wp_json_encode( $spec ) );
		update_post_meta( $job_id, '_bds_idempotency', $idem_hash );
		update_post_meta( $job_id, '_bds_reservation', $reservation['reference'] );
		update_post_meta( $job_id, '_bds_credit_cost', $reservation['credit_cost'] );
		update_post_meta( $job_id, '_bds_max_cost_minor', $reservation['max_cost_minor'] );
		update_post_meta( $job_id, '_bds_currency', $reservation['currency'] );
		$scheduled = false;
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			$action_id = as_enqueue_async_action( 'bds_video_process_job', array( $job_id ), 'branddad-video' );
			$scheduled = is_numeric( $action_id ) && absint( $action_id ) > 0;
		} else {
			$scheduled = true === wp_schedule_single_event( time() + 1, 'bds_video_process_job', array( $job_id ) );
		}
		if ( ! $scheduled ) {
			update_post_meta( $job_id, '_bds_status', 'failed' );
			update_post_meta( $job_id, '_bds_error_code', 'schedule_failed' );
			bds_video_release_usage( $user_id, $reservation['reference'], 'schedule_failed' );
			return new WP_Error( 'bds_video_schedule_failed', 'Video job could not be scheduled.', array( 'status' => 503 ) );
		}
		$response = bds_video_private_response( bds_video_job_response( $job_id ), 202 );
		$response->header( 'Location', rest_url( 'branddad/v1/video/jobs/' . $job_id ) );
		return $response;
	} finally {
		bds_video_unlock( $lock );
	}
}

function bds_video_fail_for_review( $job_id, $code ) {
	update_post_meta( $job_id, '_bds_status', 'failed_review' );
	update_post_meta( $job_id, '_bds_error_code', sanitize_key( (string) $code ) );
	do_action( 'bds_video_provider_review_required', $job_id, sanitize_key( (string) $code ) );
}

function bds_video_process_job( $job_id ) {
	$job_id = absint( $job_id );
	$post   = get_post( $job_id );
	if ( ! $post instanceof WP_Post || BDS_VIDEO_JOB_TYPE !== $post->post_type || 'pending' !== get_post_meta( $job_id, '_bds_status', true ) ) {
		return;
	}
	$adapter = apply_filters( 'bds_video_provider_adapter', null, 'submit', $job_id );
	if ( ! is_callable( $adapter ) ) {
		update_post_meta( $job_id, '_bds_status', 'failed' );
		update_post_meta( $job_id, '_bds_error_code', 'provider_unavailable' );
		bds_video_release_usage( $post->post_author, (string) get_post_meta( $job_id, '_bds_reservation', true ), 'provider_unavailable' );
		return;
	}
	update_post_meta( $job_id, '_bds_status', 'running' );
	$spec = json_decode( (string) get_post_meta( $job_id, '_bds_spec', true ), true );
	try {
		$result = call_user_func( $adapter, is_array( $spec ) ? $spec : array(), $job_id );
	} catch ( Throwable $throwable ) {
		bds_video_fail_for_review( $job_id, 'provider_exception' );
		return;
	}
	if ( ! is_array( $result ) || empty( $result['accepted'] ) ) {
		if ( is_array( $result ) && ! empty( $result['definitive_pre_submit_failure'] ) ) {
			update_post_meta( $job_id, '_bds_status', 'failed' );
			update_post_meta( $job_id, '_bds_error_code', 'provider_rejected' );
			bds_video_release_usage( $post->post_author, (string) get_post_meta( $job_id, '_bds_reservation', true ), 'provider_rejected' );
			return;
		}
		bds_video_fail_for_review( $job_id, 'provider_uncertain' );
		return;
	}
	$provider_ref = is_scalar( $result['provider_reference'] ?? null ) ? (string) $result['provider_reference'] : '';
	$status       = sanitize_key( is_scalar( $result['status'] ?? null ) ? (string) $result['status'] : '' );
	$actual_cost  = is_scalar( $result['actual_cost_minor'] ?? null ) ? filter_var( $result['actual_cost_minor'], FILTER_VALIDATE_INT ) : false;
	$max_cost     = absint( get_post_meta( $job_id, '_bds_max_cost_minor', true ) );
	if ( ! preg_match( '/^[A-Za-z0-9._:-]{8,160}$/', $provider_ref ) || ! in_array( $status, array( 'submitted', 'completed' ), true ) || false === $actual_cost || $actual_cost < 0 || $actual_cost > $max_cost ) {
		bds_video_fail_for_review( $job_id, 'provider_result_invalid' );
		return;
	}
	update_post_meta( $job_id, '_bds_provider_reference', $provider_ref );
	update_post_meta( $job_id, '_bds_actual_cost_minor', (int) $actual_cost );
	update_post_meta( $job_id, '_bds_status', $status );
	if ( 'completed' === $status ) {
		update_post_meta( $job_id, '_bds_result', bds_video_text( $result['output'] ?? '', 12000 ) );
	}
	if ( ! bds_video_commit_usage( $job_id ) ) {
		update_post_meta( $job_id, '_bds_status', $status . '_metering_review' );
		update_post_meta( $job_id, '_bds_error_code', 'usage_commit_unconfirmed' );
	}
}
add_action( 'bds_video_process_job', 'bds_video_process_job' );

/**
 * Server-only completion hook for a separately authenticated provider adapter.
 */
function bds_video_provider_complete( $job_id, $provider_reference, $result ) {
	$job_id = absint( $job_id );
	$post   = get_post( $job_id );
	if ( ! $post instanceof WP_Post || BDS_VIDEO_JOB_TYPE !== $post->post_type || 'submitted' !== get_post_meta( $job_id, '_bds_status', true ) ) {
		return false;
	}
	$stored_ref = (string) get_post_meta( $job_id, '_bds_provider_reference', true );
	if ( ! is_scalar( $provider_reference ) || ! hash_equals( $stored_ref, (string) $provider_reference ) || ! is_array( $result ) ) {
		return false;
	}
	$status = sanitize_key( is_scalar( $result['status'] ?? null ) ? (string) $result['status'] : '' );
	if ( ! in_array( $status, array( 'completed', 'failed_review' ), true ) ) {
		return false;
	}
	update_post_meta( $job_id, '_bds_status', $status );
	if ( 'completed' === $status ) {
		update_post_meta( $job_id, '_bds_result', bds_video_text( $result['output'] ?? '', 12000 ) );
	} else {
		update_post_meta( $job_id, '_bds_error_code', 'provider_completion_failed' );
	}
	if ( 'completed' === $status && ! bds_video_commit_usage( $job_id ) ) {
		update_post_meta( $job_id, '_bds_status', 'completed_metering_review' );
		update_post_meta( $job_id, '_bds_error_code', 'usage_commit_unconfirmed' );
	}
	return true;
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route( 'branddad/v1', '/video/jobs', array(
			array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'bds_video_list_jobs', 'permission_callback' => 'bds_video_permission' ),
			array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'bds_video_create_job', 'permission_callback' => 'bds_video_permission' ),
		) );
		register_rest_route( 'branddad/v1', '/video/jobs/(?P<id>\d+)', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'bds_video_get_job', 'permission_callback' => 'bds_video_permission' ) );
	}
);
