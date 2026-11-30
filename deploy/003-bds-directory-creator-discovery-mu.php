<?php
/**
 * Plugin Name: BrandDad Directory Creator Discovery
 * Description: Opt-in creator profiles and privacy-safe public discovery on existing Directorist listings.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'BDS_CREATOR_DISCOVERY_VERSION' ) ) {
	define( 'BDS_CREATOR_DISCOVERY_VERSION', '0.1.0' );
}

if ( ! defined( 'BDS_CREATOR_PROFILE_PREFIX' ) ) {
	define( 'BDS_CREATOR_PROFILE_PREFIX', '_bds_creator_' );
}

/**
 * Delivery is deliberately disabled until deployment configuration enables it.
 */
function bds_creator_discovery_enabled() {
	$enabled = defined( 'BDS_CREATOR_DISCOVERY_ENABLED' ) && true === BDS_CREATOR_DISCOVERY_ENABLED;
	return (bool) apply_filters( 'bds_creator_discovery_enabled', $enabled );
}

function bds_creator_profile_allowlists() {
	return array(
		'niches' => array(
			'beauty', 'business', 'education', 'entertainment', 'family', 'fashion',
			'fitness', 'food', 'gaming', 'home', 'lifestyle', 'music', 'pets',
			'photography', 'technology', 'travel',
		),
		'languages' => array( 'en', 'es', 'fr', 'pt', 'de', 'it', 'ar', 'hi' ),
		'collaboration_types' => array(
			'brand-content', 'event-appearance', 'product-demo', 'review',
			'sponsored-post', 'ugc', 'video', 'voiceover',
		),
		'availability' => array( 'open', 'limited', 'unavailable' ),
		'currencies'   => array( 'USD', 'MXN', 'CAD', 'GBP', 'EUR' ),
	);
}

function bds_creator_text_limit( $value, $limit ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	$value = trim( wp_strip_all_tags( $value, true ) );
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $value, 0, $limit, 'UTF-8' );
	}
	return substr( $value, 0, $limit );
}

function bds_creator_normalize_enum_list( $value, $allowed, $limit ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	$allowed = array_fill_keys( $allowed, true );
	$output  = array();
	foreach ( array_slice( $value, 0, $limit ) as $item ) {
		if ( ! is_scalar( $item ) ) {
			continue;
		}
		$item = sanitize_key( (string) $item );
		if ( isset( $allowed[ $item ] ) ) {
			$output[ $item ] = $item;
		}
	}
	return array_values( $output );
}

function bds_creator_normalize_portfolio_urls( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	$output = array();
	foreach ( array_slice( $value, 0, 5 ) as $raw_url ) {
		if ( ! is_scalar( $raw_url ) ) {
			continue;
		}
		$url   = esc_url_raw( trim( (string) $raw_url ), array( 'https' ) );
		$parts = $url ? wp_parse_url( $url ) : false;
		if (
			! is_array( $parts )
			|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
			|| empty( $parts['host'] )
			|| isset( $parts['user'] )
			|| isset( $parts['pass'] )
			|| ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] )
		) {
			continue;
		}
		$output[ $url ] = $url;
	}
	return array_values( $output );
}

function bds_creator_profile_listing( $listing_id, $require_edit = false ) {
	$listing_id = absint( $listing_id );
	$post       = get_post( $listing_id );
	if ( ! $post instanceof WP_Post || 'at_biz_dir' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'bds_creator_listing_not_found', 'Published listing not found.', array( 'status' => 404 ) );
	}
	if ( $require_edit && ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $listing_id ) ) ) {
		return new WP_Error( 'bds_creator_forbidden', 'You cannot manage this listing.', array( 'status' => 403 ) );
	}
	return $post;
}

function bds_creator_request_payload( WP_REST_Request $request ) {
	$content_length = absint( $request->get_header( 'content-length' ) );
	if ( $content_length > 24576 || strlen( (string) $request->get_body() ) > 24576 ) {
		return new WP_Error( 'bds_creator_payload_too_large', 'Request is too large.', array( 'status' => 413 ) );
	}
	$payload = $request->get_json_params();
	if ( ! is_array( $payload ) ) {
		return new WP_Error( 'bds_creator_invalid_payload', 'A JSON object is required.', array( 'status' => 400 ) );
	}
	return $payload;
}

function bds_creator_profile_meta_keys() {
	$keys = array(
		'discoverable', 'bio', 'niches', 'languages', 'collaboration_types',
		'availability', 'starting_price_cents', 'currency', 'portfolio_urls',
		'revision', 'updated_at',
	);
	return array_map(
		static function ( $key ) {
			return BDS_CREATOR_PROFILE_PREFIX . $key;
		},
		$keys
	);
}

function bds_creator_profile_read( $listing_id ) {
	$allowlists = bds_creator_profile_allowlists();
	$profile    = array(
		'listing_id'          => absint( $listing_id ),
		'discoverable'        => '1' === (string) get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'discoverable', true ),
		'bio'                 => (string) get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'bio', true ),
		'niches'              => get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'niches', true ),
		'languages'           => get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'languages', true ),
		'collaboration_types' => get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'collaboration_types', true ),
		'availability'        => (string) get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'availability', true ),
		'starting_price_cents'=> absint( get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'starting_price_cents', true ) ),
		'currency'            => (string) get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'currency', true ),
		'portfolio_urls'      => get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'portfolio_urls', true ),
		'revision'            => max( 1, absint( get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'revision', true ) ) ),
		'updated_at'          => (string) get_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . 'updated_at', true ),
	);
	$profile['niches']              = bds_creator_normalize_enum_list( $profile['niches'], $allowlists['niches'], 5 );
	$profile['languages']           = bds_creator_normalize_enum_list( $profile['languages'], $allowlists['languages'], 5 );
	$profile['collaboration_types'] = bds_creator_normalize_enum_list( $profile['collaboration_types'], $allowlists['collaboration_types'], 6 );
	$profile['portfolio_urls']      = bds_creator_normalize_portfolio_urls( $profile['portfolio_urls'] );
	if ( ! in_array( $profile['availability'], $allowlists['availability'], true ) ) {
		$profile['availability'] = 'unavailable';
	}
	if ( ! in_array( $profile['currency'], $allowlists['currencies'], true ) ) {
		$profile['currency'] = 'USD';
	}
	return $profile;
}

function bds_creator_profile_lock( $listing_id ) {
	$key   = 'bds_creator_profile_lock_' . absint( $listing_id );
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
	return new WP_Error( 'bds_creator_busy', 'This profile is being updated. Try again.', array( 'status' => 409 ) );
}

function bds_creator_profile_unlock( $lock ) {
	if ( is_array( $lock ) && 2 === count( $lock ) && hash_equals( (string) get_option( $lock[0], '' ), (string) $lock[1] ) ) {
		delete_option( $lock[0] );
	}
}

function bds_creator_replace_shadow_meta( $listing_id, $field, $old_values, $new_values ) {
	foreach ( (array) $old_values as $slug ) {
		delete_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . $field . '_' . sanitize_key( $slug ) );
	}
	foreach ( (array) $new_values as $slug ) {
		update_post_meta( $listing_id, BDS_CREATOR_PROFILE_PREFIX . $field . '_' . sanitize_key( $slug ), '1' );
	}
}

function bds_creator_profile_response( $listing_id, $owner_view = false ) {
	$profile = bds_creator_profile_read( $listing_id );
	if ( ! $owner_view ) {
		$profile = array(
			'listing_id'          => $profile['listing_id'],
			'name'                => get_the_title( $listing_id ),
			'url'                 => get_permalink( $listing_id ),
			'image'               => get_the_post_thumbnail_url( $listing_id, 'medium' ) ?: '',
			'bio'                 => $profile['bio'],
			'niches'              => $profile['niches'],
			'languages'           => $profile['languages'],
			'collaboration_types' => $profile['collaboration_types'],
			'availability'        => $profile['availability'],
			'starting_price_cents'=> $profile['starting_price_cents'],
			'currency'            => $profile['currency'],
			'portfolio_urls'      => $profile['portfolio_urls'],
			'featured'            => (bool) apply_filters( 'bds_creator_featured_entitled', false, $listing_id ),
			'updated_at'          => $profile['updated_at'],
			'social'              => function_exists( 'bds_social_public_metrics_for_listing' ) ? bds_social_public_metrics_for_listing( $listing_id ) : array(),
		);
	}
	return $profile;
}

function bds_creator_private_response( $data ) {
	$response = rest_ensure_response( $data );
	if ( method_exists( $response, 'header' ) ) {
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
		$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
	}
	return $response;
}

function bds_creator_get_profile( WP_REST_Request $request ) {
	if ( ! bds_creator_discovery_enabled() ) {
		return new WP_Error( 'bds_creator_disabled', 'Creator profiles are not available.', array( 'status' => 503 ) );
	}
	$listing = bds_creator_profile_listing( $request['listing_id'], true );
	if ( is_wp_error( $listing ) ) {
		return $listing;
	}
	return bds_creator_private_response( bds_creator_profile_response( $listing->ID, true ) );
}

function bds_creator_update_profile( WP_REST_Request $request ) {
	if ( ! bds_creator_discovery_enabled() ) {
		return new WP_Error( 'bds_creator_disabled', 'Creator profiles are not available.', array( 'status' => 503 ) );
	}
	$listing = bds_creator_profile_listing( $request['listing_id'], true );
	if ( is_wp_error( $listing ) ) {
		return $listing;
	}
	$payload = bds_creator_request_payload( $request );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}
	$current = bds_creator_profile_read( $listing->ID );
	$requested_revision = isset( $payload['revision'] ) && is_scalar( $payload['revision'] )
		? filter_var( $payload['revision'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) )
		: false;
	if ( false === $requested_revision || (int) $requested_revision !== $current['revision'] ) {
		return new WP_Error( 'bds_creator_stale', 'Profile changed. Refresh and try again.', array( 'status' => 409 ) );
	}
	$lock = bds_creator_profile_lock( $listing->ID );
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	$allowlists = bds_creator_profile_allowlists();
	try {
		$current = bds_creator_profile_read( $listing->ID );
		if ( (int) $requested_revision !== $current['revision'] ) {
			return new WP_Error( 'bds_creator_stale', 'Profile changed. Refresh and try again.', array( 'status' => 409 ) );
		}
		$niches        = bds_creator_normalize_enum_list( $payload['niches'] ?? array(), $allowlists['niches'], 5 );
		$languages     = bds_creator_normalize_enum_list( $payload['languages'] ?? array(), $allowlists['languages'], 5 );
		$collaborations= bds_creator_normalize_enum_list( $payload['collaboration_types'] ?? array(), $allowlists['collaboration_types'], 6 );
		$availability  = sanitize_key( is_scalar( $payload['availability'] ?? null ) ? (string) $payload['availability'] : 'unavailable' );
		$currency      = strtoupper( sanitize_text_field( is_scalar( $payload['currency'] ?? null ) ? (string) $payload['currency'] : 'USD' ) );
		if ( ! in_array( $availability, $allowlists['availability'], true ) ) {
			$availability = 'unavailable';
		}
		if ( ! in_array( $currency, $allowlists['currencies'], true ) ) {
			$currency = 'USD';
		}
		$raw_price = is_scalar( $payload['starting_price_cents'] ?? null ) ? (string) $payload['starting_price_cents'] : '0';
		$price     = 1 === preg_match( '/^\d{1,9}$/', $raw_price ) ? min( 10000000, (int) $raw_price ) : 0;
		$bio   = bds_creator_text_limit( $payload['bio'] ?? '', 500 );
		$urls  = bds_creator_normalize_portfolio_urls( $payload['portfolio_urls'] ?? array() );
		$discoverable_requested = true === ( $payload['discoverable'] ?? false ) || 1 === ( $payload['discoverable'] ?? false ) || '1' === ( $payload['discoverable'] ?? false );
		$discoverable = $discoverable_requested && ! empty( $bio ) && ! empty( $niches );

		bds_creator_replace_shadow_meta( $listing->ID, 'niche', $current['niches'], $niches );
		bds_creator_replace_shadow_meta( $listing->ID, 'language', $current['languages'], $languages );
		bds_creator_replace_shadow_meta( $listing->ID, 'collaboration', $current['collaboration_types'], $collaborations );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'discoverable', $discoverable ? '1' : '0' );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'bio', $bio );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'niches', $niches );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'languages', $languages );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'collaboration_types', $collaborations );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'availability', $availability );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'starting_price_cents', $price );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'currency', $currency );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'portfolio_urls', $urls );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'revision', $current['revision'] + 1 );
		update_post_meta( $listing->ID, BDS_CREATOR_PROFILE_PREFIX . 'updated_at', gmdate( 'c' ) );
	} finally {
		bds_creator_profile_unlock( $lock );
	}
	return bds_creator_private_response( bds_creator_profile_response( $listing->ID, true ) );
}

function bds_creator_delete_profile( WP_REST_Request $request ) {
	if ( ! bds_creator_discovery_enabled() ) {
		return new WP_Error( 'bds_creator_disabled', 'Creator profiles are not available.', array( 'status' => 503 ) );
	}
	$listing = bds_creator_profile_listing( $request['listing_id'], true );
	if ( is_wp_error( $listing ) ) {
		return $listing;
	}
	$payload = bds_creator_request_payload( $request );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}
	if ( ! is_scalar( $payload['confirm'] ?? null ) || 'delete_creator_profile' !== (string) $payload['confirm'] ) {
		return new WP_Error( 'bds_creator_confirmation_required', 'Exact deletion confirmation is required.', array( 'status' => 400 ) );
	}
	$lock = bds_creator_profile_lock( $listing->ID );
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	try {
		$current = bds_creator_profile_read( $listing->ID );
		bds_creator_replace_shadow_meta( $listing->ID, 'niche', $current['niches'], array() );
		bds_creator_replace_shadow_meta( $listing->ID, 'language', $current['languages'], array() );
		bds_creator_replace_shadow_meta( $listing->ID, 'collaboration', $current['collaboration_types'], array() );
		foreach ( bds_creator_profile_meta_keys() as $key ) {
			delete_post_meta( $listing->ID, $key );
		}
	} finally {
		bds_creator_profile_unlock( $lock );
	}
	return bds_creator_private_response( array( 'deleted' => true, 'listing_id' => $listing->ID ) );
}

function bds_creator_discovery( WP_REST_Request $request ) {
	if ( ! bds_creator_discovery_enabled() ) {
		return new WP_Error( 'bds_creator_disabled', 'Creator discovery is not available.', array( 'status' => 503 ) );
	}
	$allowlists = bds_creator_profile_allowlists();
	$page_raw   = $request->get_param( 'page' );
	$size_raw   = $request->get_param( 'per_page' );
	$page       = min( 100, max( 1, absint( is_scalar( $page_raw ) ? $page_raw : 1 ) ) );
	$per_page   = min( 24, max( 1, absint( is_scalar( $size_raw ) && '' !== (string) $size_raw ? $size_raw : 12 ) ) );
	$args       = array(
		'post_type'              => 'at_biz_dir',
		'post_status'            => 'publish',
		'paged'                  => $page,
		'posts_per_page'         => $per_page,
		'no_found_rows'          => false,
		'ignore_sticky_posts'    => true,
		'update_post_term_cache' => false,
		'meta_query'             => array(
			array(
				'key'     => BDS_CREATOR_PROFILE_PREFIX . 'discoverable',
				'value'   => '1',
				'compare' => '=',
			),
		),
	);
	$keyword = bds_creator_text_limit( $request->get_param( 'q' ), 80 );
	if ( '' !== $keyword ) {
		$args['s'] = $keyword;
	}
	$filters = array(
		'niche'        => array( 'allowed' => $allowlists['niches'], 'meta' => 'niche' ),
		'language'     => array( 'allowed' => $allowlists['languages'], 'meta' => 'language' ),
		'collaboration'=> array( 'allowed' => $allowlists['collaboration_types'], 'meta' => 'collaboration' ),
	);
	foreach ( $filters as $param => $filter ) {
		$raw_value = $request->get_param( $param );
		$value     = sanitize_key( is_scalar( $raw_value ) ? (string) $raw_value : '' );
		if ( in_array( $value, $filter['allowed'], true ) ) {
			$args['meta_query'][] = array(
				'key'     => BDS_CREATOR_PROFILE_PREFIX . $filter['meta'] . '_' . $value,
				'value'   => '1',
				'compare' => '=',
			);
		}
	}
	$location_raw = $request->get_param( 'location_id' );
	$location_id  = absint( is_scalar( $location_raw ) ? $location_raw : 0 );
	if ( $location_id && term_exists( $location_id, 'at_biz_dir-location' ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'at_biz_dir-location',
				'field'    => 'term_id',
				'terms'    => array( $location_id ),
			),
		);
	}
	$query = new WP_Query( $args );
	$items = array();
	foreach ( $query->posts as $post ) {
		$items[] = bds_creator_profile_response( $post->ID, false );
	}
	usort(
		$items,
		static function ( $left, $right ) {
			return (int) $right['featured'] <=> (int) $left['featured'];
		}
	);
	return rest_ensure_response(
		array(
			'items'       => $items,
			'page'        => $page,
			'per_page'    => $per_page,
			'total'       => absint( $query->found_posts ),
			'total_pages' => absint( $query->max_num_pages ),
		)
	);
}

/** Public discovery is deliberately read-only. */
function bds_creator_discovery_public_read_permission( WP_REST_Request $request ) {
	return 'GET' === strtoupper( $request->get_method() );
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'branddad/v1',
			'/creators',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'bds_creator_discovery',
				'permission_callback' => 'bds_creator_discovery_public_read_permission',
			)
		);
		register_rest_route(
			'branddad/v1',
			'/me/creator-profile/(?P<listing_id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => 'bds_creator_get_profile',
					'permission_callback' => 'is_user_logged_in',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => 'bds_creator_update_profile',
					'permission_callback' => 'is_user_logged_in',
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => 'bds_creator_delete_profile',
					'permission_callback' => 'is_user_logged_in',
				),
			)
		);
	}
);
