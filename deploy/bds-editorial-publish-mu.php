<?php
/**
 * Plugin Name: BrandDad Editorial Publication Approval
 * Description: Reviews a Make editorial draft. Publishes only when every hold is clear. Prepares a generated editorial photograph on this server. Does not call social networks.
 * Version: 1.1.3
 *
 * Auth reuses the draft plugin's application-password gate. Cookie sessions stay rejected.
 * The request cannot choose publish mode, post status, or a role. Mode is the constant gated.
 * The contributor role is not given publish_posts. Core REST still cannot publish.
 *
 * POST /wp-json/bds-editorial/v1/publication
 * GET  /wp-json/bds-editorial/v1/publication?slug=example
 * GET  /wp-json/bds-editorial/v1/publication-queue
 * GET  /wp-json/bds-editorial/v1/publication-events?since=0
 * GET  /wp-json/bds-editorial/v1/promotion-queue
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_EDPUB_VER' ) ) {
	return;
}
define( 'BDS_EDPUB_VER', '1.1.3' );
define( 'BDS_EDPUB_MODE', 'gated' );


require_once __DIR__ . '/bds-edpub-lib.php';
require_once __DIR__ . '/bds-edpub-review.php';
if ( ! function_exists( 'bds_edprompt_visual_plan' ) && is_readable( __DIR__ . '/bds-edprompt-library.php' ) ) {
	require_once __DIR__ . '/bds-edprompt-library.php';
}
require_once __DIR__ . '/bds-edpub-image.php';

add_action( 'rest_api_init', 'bds_edpub_routes' );

/**
 * Hidden routes. The draft plugin must already be loaded.
 */
function bds_edpub_routes() {
	register_rest_route(
		'bds-editorial/v1',
		'/publication',
		array(
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'bds_edpub_post',
				'permission_callback' => 'bds_edpub_permission',
				'show_in_index'       => false,
			),
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'bds_edpub_get',
				'permission_callback' => 'bds_edpub_permission',
				'show_in_index'       => false,
				'args'                => array(
					'slug' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_title',
					),
				),
			),
		)
	);
	register_rest_route(
		'bds-editorial/v1',
		'/publication-queue',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bds_edpub_queue',
			'permission_callback' => 'bds_edpub_permission',
			'show_in_index'       => false,
		)
	);
	register_rest_route(
		'bds-editorial/v1',
		'/publication-events',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bds_edpub_events',
			'permission_callback' => 'bds_edpub_permission',
			'show_in_index'       => false,
			'args'                => array(
				'since' => array(
					'type'              => 'integer',
					'required'          => false,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		'bds-editorial/v1',
		'/promotion-queue',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bds_edpub_promo_queue',
			'permission_callback' => 'bds_edpub_permission',
			'show_in_index'       => false,
		)
	);
	register_rest_route(
		'bds-editorial/v1',
		'/publication-image',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'bds_edpub_image_post',
			'permission_callback' => 'bds_edpub_permission',
			'show_in_index'       => false,
		)
	);
}

/**
 * Same Basic Auth gate as draft creation. No extra privilege.
 *
 * @return true|WP_Error
 */
function bds_edpub_permission() {
	if ( ! function_exists( 'bds_ed_permission' ) || ! function_exists( 'bds_ed_find' ) ) {
		return new WP_Error( 'bds_ed_auth', 'Application password required.', array( 'status' => 401 ) );
	}
	return bds_ed_permission();
}

/**
 * @return WP_Error
 */
function bds_edpub_missing() {
	return new WP_Error( 'bds_edpub_not_found', 'Publication target was not found.', array( 'status' => 404 ) );
}

/**
 * Own Make draft or published editorial post only. Other authors look missing.
 *
 * @param string $slug Slug.
 * @return WP_Post|null
 */
function bds_edpub_owned( $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug || strlen( $slug ) > 100 || ! function_exists( 'bds_ed_find' ) ) {
		return null;
	}
	$post = bds_ed_find( $slug );
	if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
		return null;
	}
	if ( (int) $post->post_author !== (int) get_current_user_id() ) {
		return null;
	}
	if ( 'make' !== (string) get_post_meta( $post->ID, '_bds_editorial_origin', true ) ) {
		return null;
	}
	if ( ! in_array( $post->post_status, array( 'draft', 'pending', 'publish' ), true ) ) {
		return null;
	}
	return $post;
}

/**
 * Allowlisted fields only. JSON and form bodies use the same keys.
 * A slug may also arrive as a query field when the body does not include one.
 * Unknown fields, including a publish flag, are rejected.
 *
 * @param WP_REST_Request $request Request.
 * @return array{slug:string,key:string}|WP_Error
 */
function bds_edpub_body( WP_REST_Request $request ) {
	$raw = (string) $request->get_body();
	if ( strlen( $raw ) > 4096 ) {
		return new WP_Error( 'bds_ed_too_large', 'Body exceeds 4096 bytes.', array( 'status' => 413 ) );
	}
	$type = $request->get_content_type();
	$value = is_array( $type ) && isset( $type['value'] ) ? (string) $type['value'] : '';
	if ( false !== stripos( $value, 'application/json' ) ) {
		$data = $request->get_json_params();
		if ( null === $data && '' === trim( $raw ) ) {
			$data = array();
		}
	} elseif ( false !== stripos( $value, 'application/x-www-form-urlencoded' ) ) {
		$data = array();
		parse_str( $raw, $data );
	} else {
		return new WP_Error( 'bds_ed_type', 'Content-Type must be application/json or application/x-www-form-urlencoded.', array( 'status' => 415 ) );
	}
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'bds_ed_invalid', 'JSON object required.', array( 'status' => 422 ) );
	}
	$query = $request->get_query_params();
	foreach ( array( 'slug', 'idempotency_key' ) as $field ) {
		if ( ! array_key_exists( $field, $data ) && isset( $query[ $field ] ) && is_string( $query[ $field ] ) ) {
			$data[ $field ] = $query[ $field ];
		}
	}
	$extra = array_diff( array_keys( $data ), array( 'slug', 'idempotency_key' ) );
	if ( $extra ) {
		return new WP_Error( 'bds_ed_invalid', 'Unknown fields were rejected.', array( 'status' => 422 ) );
	}
	if ( ! isset( $data['slug'] ) || ! is_string( $data['slug'] ) ) {
		return new WP_Error( 'bds_ed_invalid', 'Slug is required.', array( 'status' => 422 ) );
	}
	$slug = sanitize_title( $data['slug'] );
	if ( '' === $slug || strlen( $slug ) > 100 ) {
		return new WP_Error( 'bds_ed_invalid', 'Slug is required.', array( 'status' => 422 ) );
	}
	$key = '';
	if ( array_key_exists( 'idempotency_key', $data ) && null !== $data['idempotency_key'] ) {
		if ( ! is_string( $data['idempotency_key'] ) || ! preg_match( '/^[A-Za-z0-9_-]{8,80}$/', $data['idempotency_key'] ) ) {
			return new WP_Error( 'bds_ed_invalid', 'Idempotency key is not allowed.', array( 'status' => 422 ) );
		}
		$key = $data['idempotency_key'];
	}
	return array(
		'slug' => $slug,
		'key'  => $key,
	);
}


/**
 * @param array<string,mixed> $plan Plan.
 * @return WP_REST_Response
 */
function bds_edpub_send( $plan ) {
	unset( $plan['hash'] );
	$is_public = isset( $plan['status'] ) && 'publish' === $plan['status'];
	$plan['published']    = $is_public;
	$plan['auto_publish'] = 'gated' === BDS_EDPUB_MODE;
	$plan['mode']         = BDS_EDPUB_MODE;
	if ( isset( $plan['promotion'] ) && is_array( $plan['promotion'] ) ) {
		$plan['promotion']['promote'] = false;
		$plan['promotion']['queued']  = false;
		$plan['promotion']['fs_poster'] = 'disabled';
	}
	if ( isset( $plan['event'] ) && is_array( $plan['event'] ) ) {
		$plan['event']['promote']   = false;
		$plan['event']['platforms'] = array();
		$plan['event']['type']      = $is_public ? 'publication.published' : 'publication.held';
		$plan['event']['mode']      = BDS_EDPUB_MODE;
	}
	$response = rest_ensure_response( $plan );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_edpub_post( WP_REST_Request $request ) {
	$body = bds_edpub_body( $request );
	if ( is_wp_error( $body ) ) {
		return $body;
	}
	$post = bds_edpub_owned( $body['slug'] );
	if ( ! $post instanceof WP_Post ) {
		return bds_edpub_missing();
	}
	return bds_edpub_send( bds_edpub_review( $post, $body['key'] ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_edpub_get( WP_REST_Request $request ) {
	$post = bds_edpub_owned( (string) $request->get_param( 'slug' ) );
	if ( ! $post instanceof WP_Post ) {
		return bds_edpub_missing();
	}
	$plan = get_post_meta( $post->ID, '_bds_edpub_plan', true );
	if ( ! is_array( $plan ) ) {
		return bds_edpub_missing();
	}
	$plan['published'] = false;
	$plan['auto_publish'] = false;
	return bds_edpub_send( $plan );
}

/**
 * @return WP_REST_Response
 */
function bds_edpub_queue() {
	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'draft', 'pending' ),
			'author'         => get_current_user_id(),
			'posts_per_page' => 10,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_key'       => '_bds_editorial_origin',
			'meta_value'     => 'make',
		)
	);
	$rows = array();
	foreach ( $q->posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		$check = function_exists( 'bds_edpub_checks' ) ? bds_edpub_checks( $post ) : array();
		$holds = isset( $check['holds'] ) && is_array( $check['holds'] ) ? array_values( $check['holds'] ) : array();
		$image = isset( $check['image'] ) && is_array( $check['image'] ) ? $check['image'] : array();
		$thumb = (int) get_post_thumbnail_id( $post );
		$url   = $thumb > 0 ? (string) wp_get_attachment_url( $thumb ) : '';
		$licensed = ! empty( $image['licensed'] );
		$plan = get_post_meta( $post->ID, '_bds_edpub_plan', true );
		$rows[] = array(
			'id'                          => (int) $post->ID,
			'slug'                        => (string) $post->post_name,
			'title'                       => (string) $post->post_title,
			'status'                      => (string) $post->post_status,
			'modified'                    => get_post_modified_time( 'c', true, $post ),
			'decision'                    => is_array( $plan ) && isset( $plan['decision'] ) ? (string) $plan['decision'] : '',
			'published'                   => false,
			'promote'                     => false,
			'image_url'                   => '' !== $url ? $url : null,
			'image_rights'                => $licensed ? 'licensed' : ( isset( $image['status'] ) ? (string) $image['status'] : 'missing' ),
			'visual_relevance'            => isset( $image['visual_relevance'] ) ? (string) $image['visual_relevance'] : 'missing',
			'visual_quality'              => isset( $image['visual_quality'] ) ? (string) $image['visual_quality'] : 'missing',
			'visual_score'                => isset( $image['visual_score'] ) ? (int) $image['visual_score'] : 0,
			'depiction'                   => isset( $image['depiction'] ) ? (string) $image['depiction'] : '',
			'generic'                     => empty( $image['visual_pass'] ) || ! empty( $image['generic'] ),
			'image_preparation_required'  => empty( $image['visual_pass'] ),
			'editorial_status'            => empty( $check['eligible'] ) ? 'held' : 'eligible',
			'category_valid'              => ! in_array( 'category_unmatched', $holds, true ),
			'categories'                  => isset( $check['terms']['categories'] ) && is_array( $check['terms']['categories'] ) ? $check['terms']['categories'] : array(),
			'holds'                       => $holds,
		);
	}
	$response = rest_ensure_response(
		array(
			'plugin'       => BDS_EDPUB_VER,
			'mode'         => BDS_EDPUB_MODE,
			'auto_publish' => 'gated' === BDS_EDPUB_MODE,
			'promote'      => false,
			'items'        => $rows,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Pull events. Make must not create a social post when promote is false.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bds_edpub_events( WP_REST_Request $request ) {
	$since = absint( $request->get_param( 'since' ) );
	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'draft', 'pending', 'publish' ),
			'author'         => get_current_user_id(),
			'posts_per_page' => 20,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_key'       => '_bds_editorial_origin',
			'meta_value'     => 'make',
		)
	);
	$events = array();
	foreach ( $q->posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		$plan = get_post_meta( $post->ID, '_bds_edpub_plan', true );
		if ( ! is_array( $plan ) || empty( $plan['event'] ) || ! is_array( $plan['event'] ) ) {
			continue;
		}
		$at = isset( $plan['event']['occurred_at'] ) ? strtotime( (string) $plan['event']['occurred_at'] ) : 0;
		if ( $at < $since ) {
			continue;
		}
		$event = $plan['event'];
		$event['promote']   = false;
		$event['platforms'] = array();
		$public = isset( $event['status'] ) && 'publish' === $event['status'];
		$event['type'] = $public ? 'publication.published' : 'publication.held';
		$event['mode'] = BDS_EDPUB_MODE;
		$events[] = $event;
	}
	$response = rest_ensure_response(
		array(
			'mode'         => BDS_EDPUB_MODE,
			'auto_publish' => 'gated' === BDS_EDPUB_MODE,
			'events'       => $events,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Read-only queue of published articles waiting for a later company-page slot.
 * Does not post, and does not set promote to true.
 *
 * @return WP_REST_Response
 */
function bds_edpub_promo_queue() {
	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'author'         => get_current_user_id(),
			'posts_per_page' => 20,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_key'       => '_bds_editorial_origin',
			'meta_value'     => 'make',
		)
	);
	$rows = array();
	foreach ( $q->posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		$plan = get_post_meta( $post->ID, '_bds_edpub_plan', true );
		$promo = is_array( $plan ) && isset( $plan['promotion'] ) && is_array( $plan['promotion'] ) ? $plan['promotion'] : array();
		$captions = isset( $promo['captions'] ) && is_array( $promo['captions'] ) ? $promo['captions'] : array();
		if ( ! $captions && function_exists( 'bds_edpub_captions' ) ) {
			$captions = bds_edpub_captions( $post );
		}
		$thumb = (int) get_post_thumbnail_id( $post );
		$rows[] = array(
			'slug'       => (string) $post->post_name,
			'canonical'  => get_permalink( $post ),
			'modified'   => get_post_modified_time( 'c', true, $post ),
			'promote'    => false,
			'reason'     => isset( $promo['reason'] ) ? (string) $promo['reason'] : 'calendar_cap_one_per_platform_day',
			'image'      => $thumb > 0 ? (string) wp_get_attachment_url( $thumb ) : '',
			'captions'   => $captions,
			'repromote_after_days' => array( 30, 60, 90 ),
		);
	}
	$response = rest_ensure_response(
		array(
			'mode'                       => BDS_EDPUB_MODE,
			'auto_publish'               => 'gated' === BDS_EDPUB_MODE,
			'promote'                    => false,
			'max_per_brand_platform_day' => 1,
			'timezone'                   => 'America/Cancun',
			'slot'                       => '12:30',
			'fs_poster'                  => 'disabled',
			'items'                      => $rows,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Draw and attach a licensed illustration. Does not publish.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_edpub_image_post( WP_REST_Request $request ) {
	$body = bds_edpub_body( $request );
	if ( is_wp_error( $body ) ) {
		return $body;
	}
	if ( '' !== $body['key'] ) {
		return new WP_Error( 'bds_ed_invalid', 'Unknown fields were rejected.', array( 'status' => 422 ) );
	}
	$post = bds_edpub_owned( $body['slug'] );
	if ( ! $post instanceof WP_Post ) {
		return bds_edpub_missing();
	}
	$user = (int) get_current_user_id();
	$key  = 'bds_edpub_img_' . $user;
	$n    = (int) get_transient( $key );
	if ( $n >= 4 ) {
		return new WP_Error( 'bds_ed_rate', 'Too many editorial images this hour.', array( 'status' => 429 ) );
	}
	$existing = (int) get_post_thumbnail_id( $post );
	if ( $existing > 0 && function_exists( 'bds_edpub_image_ok' ) && bds_edpub_image_ok( $existing ) ) {
		$url = wp_get_attachment_url( $existing );
		return bds_edpub_image_response( $post, $existing, is_string( $url ) ? $url : '', true );
	}
	if ( ! function_exists( 'bds_edpub_prepare_photo' ) ) {
		return new WP_Error( 'bds_edpub_image', 'The cover tool is not loaded.', array( 'status' => 500 ) );
	}
	$prepared = bds_edpub_prepare_photo( $post, $n );
	if ( is_wp_error( $prepared ) ) {
		return $prepared;
	}
	set_transient( $key, (int) $prepared['used'], HOUR_IN_SECONDS );
	return bds_edpub_image_response( $post, (int) $prepared['attachment_id'], (string) $prepared['url'], false, (int) $prepared['pin_id'], $prepared );
}

/**
 * @param WP_Post $post Post.
 * @param int     $attachment_id Attachment.
 * @param string  $url URL.
 * @param bool    $reused Reused.
 * @param int     $pin_id Pin.
 * @return WP_REST_Response
 */
function bds_edpub_image_response( $post, $attachment_id, $url, $reused, $pin_id = 0, $prepared = array() ) {
	$visual = function_exists( 'bds_edpub_visual_meta' ) ? bds_edpub_visual_meta( (int) $attachment_id ) : array();
	$response = rest_ensure_response(
		array(
			'mode'              => BDS_EDPUB_MODE,
			'published'         => 'publish' === $post->post_status,
			'slug'              => (string) $post->post_name,
			'attachment_id'     => (int) $attachment_id,
			'url'               => $url,
			'alt'               => (string) get_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', true ),
			'width'             => 1200,
			'height'            => 675,
			'license'           => (string) get_post_meta( (int) $attachment_id, '_bds_image_license', true ),
			'depiction'         => isset( $visual['depiction'] ) ? (string) $visual['depiction'] : '',
			'visual_relevance'  => isset( $visual['relevance'] ) ? (string) $visual['relevance'] : 'missing',
			'visual_quality'    => isset( $visual['quality'] ) ? (string) $visual['quality'] : 'missing',
			'visual_score'      => isset( $visual['score'] ) ? (int) $visual['score'] : 0,
			'generic'           => ! empty( $visual['generic'] ),
			'subject'           => isset( $prepared['subject'] ) ? (string) $prepared['subject'] : (string) get_post_meta( (int) $attachment_id, '_bds_visual_subject', true ),
			'support_attachment_id' => isset( $prepared['support_id'] ) ? (int) $prepared['support_id'] : (int) get_post_meta( (int) $post->ID, '_bds_edpub_support_id', true ),
			'support_url'       => isset( $prepared['support_url'] ) ? (string) $prepared['support_url'] : '',
			'support_status'    => isset( $prepared['support_status'] ) ? (string) $prepared['support_status'] : '',
			'replaced'          => ! $reused,
			'reused'            => (bool) $reused,
			'pin_id'            => (int) $pin_id,
			'publish'           => false,
			'promote'           => false,
			'send'              => false,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}
