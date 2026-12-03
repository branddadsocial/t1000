<?php
/**
 * Plugin Name: BrandDad Intelligence Adapter
 * Description: Read-only production adapter for the reviewed intelligence core. Flags stay off. It does not publish, send, charge, or call a provider.
 * Version: 1.0.0
 * Author: BrandDad
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_INTELLIGENCE_ADAPTER_VER' ) ) {
	return;
}
define( 'BDS_INTELLIGENCE_ADAPTER_VER', '1.0.0' );

require_once __DIR__ . '/bds-intelligence-adapter-lib.php';

/**
 * @return string
 */
function bds_intel_adapter_site() {
	$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	return bds_intel_adapter_site_from_host( is_string( $host ) ? $host : '' );
}

/**
 * @return true|WP_Error
 */
function bds_intel_adapter_permission() {
	if ( function_exists( 'bds_ed_permission' ) ) {
		$result = bds_ed_permission();
		if ( true === $result ) {
			return true;
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}
	if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
		return true;
	}
	return new WP_Error( 'bds_intel_auth', 'Application password required.', array( 'status' => 401 ) );
}

/**
 * Keep the hourly window fixed. A later call must not extend it.
 *
 * @return true|WP_Error
 */
function bds_intel_adapter_rate_limit() {
	$user = (int) get_current_user_id();
	if ( $user < 1 ) {
		return new WP_Error( 'bds_intel_auth', 'Application password required.', array( 'status' => 401 ) );
	}
	$key    = 'bds_intel_rl_' . $user;
	$now    = time();
	$bucket = get_transient( $key );
	if ( ! is_array( $bucket ) || ! isset( $bucket['start'], $bucket['n'] ) || ( $now - (int) $bucket['start'] ) >= 3600 ) {
		$bucket = array(
			'start' => $now,
			'n'     => 0,
		);
	}
	if ( (int) $bucket['n'] >= 30 ) {
		return new WP_Error( 'bds_intel_rate', 'Hourly intelligence limit reached.', array( 'status' => 429 ) );
	}
	$bucket['n'] = (int) $bucket['n'] + 1;
	$ttl         = max( 1, 3600 - ( $now - (int) $bucket['start'] ) );
	set_transient( $key, $bucket, $ttl );
	return true;
}

/**
 * @return string
 */
function bds_intel_adapter_request_id() {
	if ( function_exists( 'wp_generate_uuid4' ) ) {
		return wp_generate_uuid4();
	}
	return bin2hex( random_bytes( 16 ) );
}

/**
 * @param array<string,mixed> $payload Payload.
 * @return WP_REST_Response
 */
function bds_intel_adapter_send( $payload ) {
	$response = rest_ensure_response( $payload );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_intel_adapter_guard( WP_REST_Request $request ) {
	unset( $request );
	if ( '' === bds_intel_adapter_site() ) {
		return new WP_Error( 'bds_intel_site', 'This site is outside the intelligence adapter.', array( 'status' => 404 ) );
	}
	$rate = bds_intel_adapter_rate_limit();
	if ( is_wp_error( $rate ) ) {
		return $rate;
	}
	return true;
}

/**
 * @return WP_REST_Response|WP_Error
 */
function bds_intel_adapter_status() {
	$guard = bds_intel_adapter_guard( new WP_REST_Request( 'GET' ) );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	return bds_intel_adapter_send(
		array(
			'plugin'          => BDS_INTELLIGENCE_ADAPTER_VER,
			'core'            => BDS_INTELLIGENCE_CORE_VERSION,
			'contracts'       => '1.0.0',
			'site'            => bds_intel_adapter_site(),
			'flags'           => array(
				'editorial'          => false,
				'engagement'         => false,
				'conversion'         => false,
				'formwise'           => false,
				'customer_execution' => false,
				'social_send'        => false,
			),
			'publisher_hook'  => false,
			'publish'         => false,
			'promote'         => false,
			'send'            => bds_intel_adapter_effect_allowed( 'social_send' ),
			'stripe_charge'   => bds_intel_adapter_effect_allowed( 'stripe_charge' ),
			'formwise_call'   => bds_intel_adapter_effect_allowed( 'formwise' ),
			'linkedin'        => 'restricted',
			'mymarky'         => 'not_called',
			'request_id'      => bds_intel_adapter_request_id(),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_intel_adapter_editorial( WP_REST_Request $request ) {
	$guard = bds_intel_adapter_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$payload = $request->get_json_params();
	if ( ! is_array( $payload ) ) {
		return new WP_Error( 'bds_intel_body', 'JSON object required.', array( 'status' => 422 ) );
	}
	$forbidden = bds_intel_adapter_forbidden_fields( $payload );
	$unknown   = bds_intel_adapter_unknown_fields( $payload, array( 'title', 'slug', 'summary', 'candidate_iso', 'review' ) );
	if ( $forbidden || $unknown ) {
		return new WP_Error( 'bds_intel_fields', 'Unknown fields were rejected.', array( 'status' => 422 ) );
	}
	$review = isset( $payload['review'] ) && is_array( $payload['review'] ) ? $payload['review'] : array();
	$review_unknown = bds_intel_adapter_unknown_fields(
		$review,
		array( 'verdict', 'score', 'dimensions', 'invented_claims', 'unsupported_claims', 'fact_errors', 'blockers' )
	);
	if ( $review_unknown ) {
		return new WP_Error( 'bds_intel_fields', 'Unknown fields were rejected.', array( 'status' => 422 ) );
	}
	if ( isset( $review['dimensions'] ) && is_array( $review['dimensions'] ) ) {
		$allowed_dimensions = array( 'rhythm', 'specificity', 'structure', 'voice', 'cliche_density', 'hedging', 'narrative_grounding', 'natural_read' );
		if ( bds_intel_adapter_unknown_fields( $review['dimensions'], $allowed_dimensions ) ) {
			return new WP_Error( 'bds_intel_fields', 'Unknown fields were rejected.', array( 'status' => 422 ) );
		}
	}
	$history   = bds_intel_adapter_public_history();
	$published = array();
	foreach ( $history as $row ) {
		if ( ! empty( $row['published_iso'] ) ) {
			$published[] = (string) $row['published_iso'];
		}
	}
	$plan = bds_intel_adapter_editorial_plan(
		bds_intel_adapter_site(),
		array(
			'title'         => isset( $payload['title'] ) ? $payload['title'] : '',
			'slug'          => isset( $payload['slug'] ) ? $payload['slug'] : '',
			'summary'       => isset( $payload['summary'] ) ? $payload['summary'] : '',
			'candidate_iso' => isset( $payload['candidate_iso'] ) ? $payload['candidate_iso'] : gmdate( 'c' ),
		),
		$history,
		$published,
		$review
	);
	$plan['request_id'] = bds_intel_adapter_request_id();
	return bds_intel_adapter_send( $plan );
}

/**
 * Public published posts only. No drafts and no private meta.
 *
 * @return array<int,array<string,mixed>>
 */
function bds_intel_adapter_public_history() {
	$query = new WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 30,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'orderby'                => 'date',
			'order'                  => 'DESC',
		)
	);
	$rows = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		$rows[] = array(
			'id'            => (int) $post->ID,
			'site'          => bds_intel_adapter_site(),
			'title'         => get_the_title( $post ),
			'slug'          => $post->post_name,
			'summary'       => wp_trim_words( wp_strip_all_tags( $post->post_excerpt ), 40, '' ),
			'published_iso' => get_post_time( 'c', true, $post ),
		);
	}
	return $rows;
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_intel_adapter_events( WP_REST_Request $request ) {
	$guard = bds_intel_adapter_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	if ( 'directory' !== bds_intel_adapter_site() ) {
		return bds_intel_adapter_send(
			array(
				'reason'   => 'not_a_directory',
				'items'    => array(),
				'promote'  => false,
				'generate' => false,
				'send'     => false,
			)
		);
	}
	if ( ! function_exists( 'bds_eops_collect' ) ) {
		return bds_intel_adapter_send(
			array(
				'reason'   => 'events_source_unavailable',
				'items'    => array(),
				'promote'  => false,
				'generate' => false,
				'send'     => false,
			)
		);
	}
	$rows   = bds_eops_collect( $request );
	$events = array();
	foreach ( array_slice( is_array( $rows ) ? $rows : array(), 0, 20 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$events[] = array(
			'id'        => isset( $row['id'] ) ? (int) $row['id'] : 0,
			'title'     => isset( $row['title'] ) ? $row['title'] : '',
			'url'       => isset( $row['url'] ) ? $row['url'] : '',
			'start'     => isset( $row['start'] ) ? $row['start'] : '',
			'cancelled' => ! empty( $row['cancelled'] ),
			'places'    => isset( $row['places'] ) && is_array( $row['places'] ) ? $row['places'] : array(),
			'image'     => ! empty( $row['image'] ) ? 'verified' : '',
		);
	}
	$plan = bds_intel_adapter_event_plan( $events, gmdate( 'c' ) );
	$plan['request_id'] = bds_intel_adapter_request_id();
	return bds_intel_adapter_send( $plan );
}

/**
 * Disabled effects. The body is not stored and nothing is sent.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_Error
 */
function bds_intel_adapter_disabled( WP_REST_Request $request ) {
	unset( $request );
	$guard = bds_intel_adapter_guard( new WP_REST_Request( 'POST' ) );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	return new WP_Error( 'bds_intel_disabled', 'This effect is off.', array( 'status' => 403 ) );
}

/**
 * @return void
 */
function bds_intel_adapter_routes() {
	if ( '' === bds_intel_adapter_site() ) {
		return;
	}
	register_rest_route(
		'bds-intelligence/v1',
		'/status',
		array(
			'methods'             => 'GET',
			'permission_callback' => 'bds_intel_adapter_permission',
			'callback'            => 'bds_intel_adapter_status',
		)
	);
	register_rest_route(
		'bds-intelligence/v1',
		'/editorial-check',
		array(
			'methods'             => 'POST',
			'permission_callback' => 'bds_intel_adapter_permission',
			'callback'            => 'bds_intel_adapter_editorial',
		)
	);
	register_rest_route(
		'bds-intelligence/v1',
		'/events',
		array(
			'methods'             => 'GET',
			'permission_callback' => 'bds_intel_adapter_permission',
			'callback'            => 'bds_intel_adapter_events',
		)
	);
	foreach ( array( '/engagement', '/conversion', '/formwise' ) as $path ) {
		register_rest_route(
			'bds-intelligence/v1',
			$path,
			array(
				'methods'             => 'POST',
				'permission_callback' => 'bds_intel_adapter_permission',
				'callback'            => 'bds_intel_adapter_disabled',
			)
		);
	}
}
add_action( 'rest_api_init', 'bds_intel_adapter_routes' );
