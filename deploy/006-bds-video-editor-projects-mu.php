<?php
/**
 * Plugin Name: BrandDad Video Editor Projects
 * Description: Private owner-scoped metadata and timeline projects for the future Video Studio editor.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_VIDEO_PROJECTS_VERSION', '0.1.0' );
define( 'BDS_VIDEO_PROJECT_TYPE', 'bds_video_project' );

function bds_video_projects_enabled() {
	$enabled = defined( 'BDS_VIDEO_EDITOR_ENABLED' ) && true === BDS_VIDEO_EDITOR_ENABLED;
	if ( function_exists( 'bds_control_plane_allows' ) && ! bds_control_plane_allows( 'video_jobs' ) ) {
		return false;
	}
	return (bool) apply_filters( 'bds_video_projects_enabled', $enabled );
}

function bds_video_projects_register_type() {
	register_post_type(
		BDS_VIDEO_PROJECT_TYPE,
		array(
			'label'           => 'Video projects',
			'public'          => false,
			'show_ui'         => false,
			'show_in_rest'    => false,
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'supports'        => array( 'author' ),
		)
	);
}
add_action( 'init', 'bds_video_projects_register_type' );

function bds_video_projects_permission() {
	return is_user_logged_in() && get_current_user_id() > 0;
}

function bds_video_projects_text( $value, $limit ) {
	$value = is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value, true ) ) : '';
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $limit, 'UTF-8' ) : substr( $value, 0, $limit );
}

function bds_video_projects_unknown_fields( $value, $allowed ) {
	if ( ! is_array( $value ) ) {
		return true;
	}
	return (bool) array_diff_key( $value, array_fill_keys( $allowed, true ) );
}

function bds_video_projects_int( $value, $min, $max ) {
	if ( ! is_scalar( $value ) ) {
		return false;
	}
	$integer = filter_var( $value, FILTER_VALIDATE_INT );
	return false !== $integer && $integer >= $min && $integer <= $max ? (int) $integer : false;
}

function bds_video_projects_reference( $value, $min = 8, $max = 128 ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = (string) $value;
	$regex = '/^[A-Za-z0-9_-]{' . absint( $min ) . ',' . absint( $max ) . '}$/';
	return preg_match( $regex, $value ) ? $value : '';
}

function bds_video_projects_asset_allowed( $user_id, $reference, $kind ) {
	return true === apply_filters( 'bds_video_project_asset_authorized', false, absint( $user_id ), $reference, $kind );
}

function bds_video_projects_normalize_scene( $scene, $duration_ms, $user_id ) {
	$allowed = array( 'id', 'type', 'layer', 'start_ms', 'end_ms', 'source_in_ms', 'source_out_ms', 'asset_reference', 'text', 'color', 'transition' );
	if ( bds_video_projects_unknown_fields( $scene, $allowed ) ) {
		return new WP_Error( 'bds_video_project_scene_fields', 'A scene contains unsupported fields.', array( 'status' => 422 ) );
	}
	$id         = bds_video_projects_reference( $scene['id'] ?? '', 8, 40 );
	$type       = sanitize_key( is_scalar( $scene['type'] ?? null ) ? (string) $scene['type'] : '' );
	$layer      = bds_video_projects_int( $scene['layer'] ?? 0, 0, 5 );
	$start      = bds_video_projects_int( $scene['start_ms'] ?? null, 0, $duration_ms );
	$end        = bds_video_projects_int( $scene['end_ms'] ?? null, 1, $duration_ms );
	$source_in  = bds_video_projects_int( $scene['source_in_ms'] ?? 0, 0, 3600000 );
	$source_out = bds_video_projects_int( $scene['source_out_ms'] ?? 0, 0, 3600000 );
	$transition = sanitize_key( is_scalar( $scene['transition'] ?? null ) ? (string) $scene['transition'] : 'none' );
	if ( ! $id || ! in_array( $type, array( 'video', 'image', 'text', 'color' ), true ) || false === $layer || false === $start || false === $end || $start >= $end || false === $source_in || false === $source_out ) {
		return new WP_Error( 'bds_video_project_scene_invalid', 'A scene is invalid.', array( 'status' => 422 ) );
	}
	if ( ! in_array( $transition, array( 'none', 'cut', 'fade', 'dissolve', 'slide' ), true ) ) {
		return new WP_Error( 'bds_video_project_transition_invalid', 'A scene transition is invalid.', array( 'status' => 422 ) );
	}
	$asset = bds_video_projects_reference( $scene['asset_reference'] ?? '', 16, 128 );
	$text  = bds_video_projects_text( $scene['text'] ?? '', 1000 );
	$color = is_scalar( $scene['color'] ?? null ) ? strtoupper( (string) $scene['color'] ) : '';
	if ( in_array( $type, array( 'video', 'image' ), true ) && ( ! $asset || ! bds_video_projects_asset_allowed( $user_id, $asset, $type ) ) ) {
		return new WP_Error( 'bds_video_project_asset_forbidden', 'A media asset is unavailable.', array( 'status' => 404 ) );
	}
	if ( 'video' === $type && $source_in >= $source_out ) {
		return new WP_Error( 'bds_video_project_trim_invalid', 'Video trim points are invalid.', array( 'status' => 422 ) );
	}
	if ( 'text' === $type && '' === $text ) {
		return new WP_Error( 'bds_video_project_text_required', 'A text scene needs text.', array( 'status' => 422 ) );
	}
	if ( 'color' === $type && ! preg_match( '/^#[A-F0-9]{6}$/', $color ) ) {
		return new WP_Error( 'bds_video_project_color_invalid', 'A color scene needs a six-digit hex color.', array( 'status' => 422 ) );
	}
	return array(
		'id'              => $id,
		'type'            => $type,
		'layer'           => $layer,
		'start_ms'        => $start,
		'end_ms'          => $end,
		'source_in_ms'    => 'video' === $type ? $source_in : 0,
		'source_out_ms'   => 'video' === $type ? $source_out : 0,
		'asset_reference' => in_array( $type, array( 'video', 'image' ), true ) ? $asset : '',
		'text'            => 'text' === $type ? $text : '',
		'color'           => 'color' === $type ? $color : '',
		'transition'      => $transition,
	);
}

function bds_video_projects_normalize_caption( $caption, $duration_ms ) {
	if ( bds_video_projects_unknown_fields( $caption, array( 'id', 'start_ms', 'end_ms', 'text', 'style' ) ) ) {
		return new WP_Error( 'bds_video_project_caption_fields', 'A caption contains unsupported fields.', array( 'status' => 422 ) );
	}
	$id    = bds_video_projects_reference( $caption['id'] ?? '', 8, 40 );
	$start = bds_video_projects_int( $caption['start_ms'] ?? null, 0, $duration_ms );
	$end   = bds_video_projects_int( $caption['end_ms'] ?? null, 1, $duration_ms );
	$text  = bds_video_projects_text( $caption['text'] ?? '', 240 );
	$style = sanitize_key( is_scalar( $caption['style'] ?? null ) ? (string) $caption['style'] : 'standard' );
	if ( ! $id || false === $start || false === $end || $start >= $end || '' === $text || ! in_array( $style, array( 'standard', 'bold', 'highlight', 'minimal' ), true ) ) {
		return new WP_Error( 'bds_video_project_caption_invalid', 'A caption is invalid.', array( 'status' => 422 ) );
	}
	return array( 'id' => $id, 'start_ms' => $start, 'end_ms' => $end, 'text' => $text, 'style' => $style );
}

function bds_video_projects_normalize_audio( $audio, $duration_ms, $user_id ) {
	if ( bds_video_projects_unknown_fields( $audio, array( 'id', 'asset_reference', 'start_ms', 'end_ms', 'volume' ) ) ) {
		return new WP_Error( 'bds_video_project_audio_fields', 'An audio track contains unsupported fields.', array( 'status' => 422 ) );
	}
	$id     = bds_video_projects_reference( $audio['id'] ?? '', 8, 40 );
	$asset  = bds_video_projects_reference( $audio['asset_reference'] ?? '', 16, 128 );
	$start  = bds_video_projects_int( $audio['start_ms'] ?? null, 0, $duration_ms );
	$end    = bds_video_projects_int( $audio['end_ms'] ?? null, 1, $duration_ms );
	$volume = bds_video_projects_int( $audio['volume'] ?? 100, 0, 100 );
	if ( ! $id || ! $asset || false === $start || false === $end || $start >= $end || false === $volume || ! bds_video_projects_asset_allowed( $user_id, $asset, 'audio' ) ) {
		return new WP_Error( 'bds_video_project_audio_invalid', 'An audio track is invalid or unavailable.', array( 'status' => 404 ) );
	}
	return array( 'id' => $id, 'asset_reference' => $asset, 'start_ms' => $start, 'end_ms' => $end, 'volume' => $volume );
}

function bds_video_projects_normalize( $payload, $user_id ) {
	if ( bds_video_projects_unknown_fields( $payload, array( 'title', 'aspect_ratio', 'duration_ms', 'scenes', 'captions', 'audio' ) ) ) {
		return new WP_Error( 'bds_video_project_fields', 'The project contains unsupported fields.', array( 'status' => 422 ) );
	}
	$title    = bds_video_projects_text( $payload['title'] ?? '', 120 );
	$aspect   = is_scalar( $payload['aspect_ratio'] ?? null ) ? (string) $payload['aspect_ratio'] : '';
	$duration = bds_video_projects_int( $payload['duration_ms'] ?? null, 1000, 600000 );
	$scenes   = $payload['scenes'] ?? array();
	$captions = $payload['captions'] ?? array();
	$audio    = $payload['audio'] ?? array();
	if ( '' === $title || ! in_array( $aspect, array( '9:16', '1:1', '16:9' ), true ) || false === $duration || ! is_array( $scenes ) || ! is_array( $captions ) || ! is_array( $audio ) || count( $scenes ) > 40 || count( $captions ) > 200 || count( $audio ) > 10 ) {
		return new WP_Error( 'bds_video_project_invalid', 'The project shape is invalid.', array( 'status' => 422 ) );
	}
	$normalized = array( 'title' => $title, 'aspect_ratio' => $aspect, 'duration_ms' => $duration, 'scenes' => array(), 'captions' => array(), 'audio' => array() );
	$ids = array();
	foreach ( $scenes as $scene ) {
		$item = bds_video_projects_normalize_scene( $scene, $duration, $user_id );
		if ( is_wp_error( $item ) ) { return $item; }
		if ( isset( $ids[ $item['id'] ] ) ) { return new WP_Error( 'bds_video_project_duplicate_id', 'Timeline IDs must be unique.', array( 'status' => 422 ) ); }
		$ids[ $item['id'] ] = true;
		$normalized['scenes'][] = $item;
	}
	foreach ( $captions as $caption ) {
		$item = bds_video_projects_normalize_caption( $caption, $duration );
		if ( is_wp_error( $item ) ) { return $item; }
		if ( isset( $ids[ $item['id'] ] ) ) { return new WP_Error( 'bds_video_project_duplicate_id', 'Timeline IDs must be unique.', array( 'status' => 422 ) ); }
		$ids[ $item['id'] ] = true;
		$normalized['captions'][] = $item;
	}
	foreach ( $audio as $track ) {
		$item = bds_video_projects_normalize_audio( $track, $duration, $user_id );
		if ( is_wp_error( $item ) ) { return $item; }
		if ( isset( $ids[ $item['id'] ] ) ) { return new WP_Error( 'bds_video_project_duplicate_id', 'Timeline IDs must be unique.', array( 'status' => 422 ) ); }
		$ids[ $item['id'] ] = true;
		$normalized['audio'][] = $item;
	}
	return $normalized;
}

function bds_video_projects_payload( WP_REST_Request $request ) {
	$length = absint( $request->get_header( 'content-length' ) );
	if ( $length > 65536 || strlen( (string) $request->get_body() ) > 65536 ) {
		return new WP_Error( 'bds_video_project_too_large', 'Project request is too large.', array( 'status' => 413 ) );
	}
	$payload = $request->get_json_params();
	return is_array( $payload ) ? $payload : new WP_Error( 'bds_video_project_json', 'A JSON object is required.', array( 'status' => 400 ) );
}

function bds_video_projects_public_reference() {
	return rtrim( strtr( base64_encode( random_bytes( 24 ) ), '+/', '-_' ), '=' );
}

function bds_video_projects_lock( $scope ) {
	$key   = 'bds_video_project_lock_' . substr( hash( 'sha256', (string) $scope ), 0, 40 );
	$token = time() . '|' . wp_generate_password( 24, false, false );
	if ( add_option( $key, $token, '', 'no' ) ) { return array( $key, $token ); }
	$current = (string) get_option( $key, '' );
	$parts   = explode( '|', $current, 2 );
	if ( ! empty( $parts[0] ) && time() - absint( $parts[0] ) > 20 ) {
		delete_option( $key );
		if ( add_option( $key, $token, '', 'no' ) ) { return array( $key, $token ); }
	}
	return false;
}

function bds_video_projects_unlock( $lock ) {
	if ( is_array( $lock ) && 2 === count( $lock ) && hash_equals( (string) get_option( $lock[0], '' ), (string) $lock[1] ) ) { delete_option( $lock[0] ); }
}

function bds_video_projects_find( $reference, $user_id ) {
	$reference = bds_video_projects_reference( $reference, 32, 32 );
	if ( ! $reference ) { return 0; }
	$ids = get_posts( array( 'post_type' => BDS_VIDEO_PROJECT_TYPE, 'post_status' => 'private', 'author' => absint( $user_id ), 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_bds_project_reference', 'meta_value' => $reference ) );
	return $ids ? absint( $ids[0] ) : 0;
}

function bds_video_projects_count_for_user( $user_id ) {
	$query = new WP_Query(
		array(
			'post_type'      => BDS_VIDEO_PROJECT_TYPE,
			'post_status'    => 'private',
			'author'         => absint( $user_id ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
		)
	);
	return absint( $query->found_posts );
}

function bds_video_projects_response_data( $project_id ) {
	$data = json_decode( (string) get_post_meta( $project_id, '_bds_project_data', true ), true );
	return array(
		'reference'  => (string) get_post_meta( $project_id, '_bds_project_reference', true ),
		'revision'   => max( 1, absint( get_post_meta( $project_id, '_bds_project_revision', true ) ) ),
		'project'    => is_array( $data ) ? $data : array(),
		'updated_at' => (string) get_post_meta( $project_id, '_bds_project_updated_at', true ),
	);
}

function bds_video_projects_private_response( $data, $status = 200 ) {
	$response = new WP_REST_Response( $data, $status );
	$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
	$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
	return $response;
}

function bds_video_projects_create( WP_REST_Request $request ) {
	if ( ! bds_video_projects_enabled() ) { return new WP_Error( 'bds_video_projects_unavailable', 'Video projects are not available.', array( 'status' => 503 ) ); }
	$payload = bds_video_projects_payload( $request );
	if ( is_wp_error( $payload ) ) { return $payload; }
	$user_id = get_current_user_id();
	$data = bds_video_projects_normalize( $payload, $user_id );
	if ( is_wp_error( $data ) ) { return $data; }
	$idempotency = bds_video_projects_text( $request->get_header( 'Idempotency-Key' ), 64 );
	if ( ! preg_match( '/^[A-Za-z0-9._:-]{16,64}$/', $idempotency ) ) { return new WP_Error( 'bds_video_project_idempotency', 'A valid Idempotency-Key is required.', array( 'status' => 422 ) ); }
	$idem_hash = hash_hmac( 'sha256', $user_id . '|' . $idempotency . '|' . hash( 'sha256', wp_json_encode( $data ) ), wp_salt( 'auth' ) );
	$lock = bds_video_projects_lock( 'create|' . $user_id . '|' . $idem_hash );
	if ( ! $lock ) { return new WP_Error( 'bds_video_project_busy', 'This project is being created.', array( 'status' => 409 ) ); }
	try {
		$existing = get_posts( array( 'post_type' => BDS_VIDEO_PROJECT_TYPE, 'post_status' => 'private', 'author' => $user_id, 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_bds_project_idempotency', 'meta_value' => $idem_hash ) );
		if ( $existing ) { return bds_video_projects_private_response( bds_video_projects_response_data( $existing[0] ) ); }
		if ( bds_video_projects_count_for_user( $user_id ) >= 100 ) { return new WP_Error( 'bds_video_project_limit', 'Video project limit reached.', array( 'status' => 429 ) ); }
		$reference = bds_video_projects_public_reference();
		$project_id = wp_insert_post( array( 'post_type' => BDS_VIDEO_PROJECT_TYPE, 'post_status' => 'private', 'post_author' => $user_id, 'post_title' => 'Video project ' . gmdate( 'Y-m-d H:i:s' ) ), true );
		if ( is_wp_error( $project_id ) ) { return new WP_Error( 'bds_video_project_create_failed', 'Project could not be created.', array( 'status' => 500 ) ); }
		update_post_meta( $project_id, '_bds_project_reference', $reference );
		update_post_meta( $project_id, '_bds_project_idempotency', $idem_hash );
		update_post_meta( $project_id, '_bds_project_revision', 1 );
		update_post_meta( $project_id, '_bds_project_data', wp_json_encode( $data ) );
		update_post_meta( $project_id, '_bds_project_updated_at', gmdate( 'c' ) );
		return bds_video_projects_private_response( bds_video_projects_response_data( $project_id ), 201 );
	} finally { bds_video_projects_unlock( $lock ); }
}

function bds_video_projects_get( WP_REST_Request $request ) {
	$project_id = bds_video_projects_find( $request['reference'], get_current_user_id() );
	return $project_id ? bds_video_projects_private_response( bds_video_projects_response_data( $project_id ) ) : new WP_Error( 'bds_video_project_not_found', 'Project not found.', array( 'status' => 404 ) );
}

function bds_video_projects_update( WP_REST_Request $request ) {
	if ( ! bds_video_projects_enabled() ) { return new WP_Error( 'bds_video_projects_unavailable', 'Video projects are not available.', array( 'status' => 503 ) ); }
	$user_id = get_current_user_id();
	$project_id = bds_video_projects_find( $request['reference'], $user_id );
	if ( ! $project_id ) { return new WP_Error( 'bds_video_project_not_found', 'Project not found.', array( 'status' => 404 ) ); }
	$payload = bds_video_projects_payload( $request );
	if ( is_wp_error( $payload ) ) { return $payload; }
	if ( bds_video_projects_unknown_fields( $payload, array( 'revision', 'project' ) ) || ! isset( $payload['revision'], $payload['project'] ) || ! is_array( $payload['project'] ) ) { return new WP_Error( 'bds_video_project_update_shape', 'Revision and project are required.', array( 'status' => 422 ) ); }
	$revision = bds_video_projects_int( $payload['revision'], 1, PHP_INT_MAX );
	$data = bds_video_projects_normalize( $payload['project'], $user_id );
	if ( false === $revision || is_wp_error( $data ) ) { return is_wp_error( $data ) ? $data : new WP_Error( 'bds_video_project_revision', 'A valid revision is required.', array( 'status' => 422 ) ); }
	$lock = bds_video_projects_lock( 'update|' . $project_id );
	if ( ! $lock ) { return new WP_Error( 'bds_video_project_busy', 'This project is being updated.', array( 'status' => 409 ) ); }
	try {
		$current = max( 1, absint( get_post_meta( $project_id, '_bds_project_revision', true ) ) );
		if ( $revision !== $current ) { return new WP_Error( 'bds_video_project_stale', 'Project changed. Refresh and try again.', array( 'status' => 409 ) ); }
		$data = bds_video_projects_normalize( $payload['project'], $user_id );
		if ( is_wp_error( $data ) ) { return $data; }
		update_post_meta( $project_id, '_bds_project_data', wp_json_encode( $data ) );
		update_post_meta( $project_id, '_bds_project_revision', $current + 1 );
		update_post_meta( $project_id, '_bds_project_updated_at', gmdate( 'c' ) );
		return bds_video_projects_private_response( bds_video_projects_response_data( $project_id ) );
	} finally { bds_video_projects_unlock( $lock ); }
}

function bds_video_projects_delete( WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	$project_id = bds_video_projects_find( $request['reference'], $user_id );
	if ( ! $project_id ) { return new WP_Error( 'bds_video_project_not_found', 'Project not found.', array( 'status' => 404 ) ); }
	$payload = bds_video_projects_payload( $request );
	if ( is_wp_error( $payload ) ) { return $payload; }
	if ( bds_video_projects_unknown_fields( $payload, array( 'confirm' ) ) || ! is_scalar( $payload['confirm'] ?? null ) || 'delete_video_project' !== (string) $payload['confirm'] ) { return new WP_Error( 'bds_video_project_confirmation', 'Exact deletion confirmation is required.', array( 'status' => 400 ) ); }
	$lock = bds_video_projects_lock( 'delete|' . $project_id );
	if ( ! $lock ) { return new WP_Error( 'bds_video_project_busy', 'This project is being changed.', array( 'status' => 409 ) ); }
	try {
		$deleted = wp_delete_post( $project_id, true );
		if ( ! $deleted ) { return new WP_Error( 'bds_video_project_delete_failed', 'Project could not be deleted.', array( 'status' => 500 ) ); }
		return bds_video_projects_private_response( array( 'deleted' => true, 'reference' => (string) $request['reference'] ) );
	} finally { bds_video_projects_unlock( $lock ); }
}

function bds_video_projects_list( WP_REST_Request $request ) {
	$page_raw = $request->get_param( 'page' );
	$page = min( 100, max( 1, absint( is_scalar( $page_raw ) ? $page_raw : 1 ) ) );
	$query = new WP_Query( array( 'post_type' => BDS_VIDEO_PROJECT_TYPE, 'post_status' => 'private', 'author' => get_current_user_id(), 'posts_per_page' => 20, 'paged' => $page, 'orderby' => 'date', 'order' => 'DESC' ) );
	$items = array();
	foreach ( $query->posts as $post ) { $items[] = bds_video_projects_response_data( $post->ID ); }
	return bds_video_projects_private_response( array( 'items' => $items, 'page' => $page, 'total' => absint( $query->found_posts ), 'total_pages' => absint( $query->max_num_pages ) ) );
}

add_action( 'rest_api_init', static function () {
	register_rest_route( 'branddad/v1', '/me/video-projects', array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'bds_video_projects_list', 'permission_callback' => 'bds_video_projects_permission' ),
		array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'bds_video_projects_create', 'permission_callback' => 'bds_video_projects_permission' ),
	) );
	register_rest_route( 'branddad/v1', '/me/video-projects/(?P<reference>[A-Za-z0-9_-]{32})', array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'bds_video_projects_get', 'permission_callback' => 'bds_video_projects_permission' ),
		array( 'methods' => WP_REST_Server::EDITABLE, 'callback' => 'bds_video_projects_update', 'permission_callback' => 'bds_video_projects_permission' ),
		array( 'methods' => WP_REST_Server::DELETABLE, 'callback' => 'bds_video_projects_delete', 'permission_callback' => 'bds_video_projects_permission' ),
	) );
} );
