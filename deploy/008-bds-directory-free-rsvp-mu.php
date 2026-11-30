<?php
/**
 * Plugin Name: BrandDad Directory Free RSVP Core
 * Description: Private account-based free RSVP, attendee, cancellation, and check-in foundation for eligible Directorist events.
 * Version: 0.2.0
 *
 * Default off. This core has no guest RSVP, email, export, QR, payment, ticket,
 * payout, marketing consent, or external provider integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_DIRECTORY_FREE_RSVP_VERSION' ) ) {
	return;
}

define( 'BDS_DIRECTORY_FREE_RSVP_VERSION', '0.2.0' );
define( 'BDS_DIRECTORY_FREE_RSVP_POST_TYPE', 'bds_event_rsvp' );
define( 'BDS_DIRECTORY_FREE_RSVP_CONSENT_VERSION', '2026-11-30' );
define( 'BDS_DIRECTORY_FREE_RSVP_EVENT_TYPE_ID', 162 );

add_action( 'init', 'bds_directory_rsvp_register_type' );
add_action( 'rest_api_init', 'bds_directory_rsvp_register_routes' );

/** Register non-public operational RSVP records. */
function bds_directory_rsvp_register_type() {
	register_post_type(
		BDS_DIRECTORY_FREE_RSVP_POST_TYPE,
		array(
			'label'               => 'Event RSVPs',
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'supports'            => array( 'author' ),
		)
	);
}

/** Feature reads require the reviewed explicit flag. */
function bds_directory_rsvp_enabled() {
	return defined( 'BDS_DIRECTORY_FREE_RSVP_ENABLED' ) && true === BDS_DIRECTORY_FREE_RSVP_ENABLED;
}

/** A separate emergency pause denies new writes without hiding customer records. */
function bds_directory_rsvp_writes_enabled() {
	return bds_directory_rsvp_enabled()
		&& ! ( defined( 'BDS_DIRECTORY_FREE_RSVP_PAUSED' ) && true === BDS_DIRECTORY_FREE_RSVP_PAUSED );
}

/** Directory host is derived from configuration, never the request Host header. */
function bds_directory_rsvp_is_directory_site() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return 'directory.branddad.social' === $host;
}

/**
 * Authoritative Directorist Event adapter.
 *
 * Directorist's own setter writes both the listing-type taxonomy and the
 * _directory_type meta value. Requiring both prevents a stale or partial
 * association from enabling RSVP on the wrong listing. The term id and slug
 * are verified together so a recycled id also fails closed.
 */
function bds_directory_rsvp_directorist_event_eligible( $event_id ) {
	$event_id = absint( $event_id );
	if (
		! $event_id
		|| ! function_exists( 'directorist_get_listings_directory_type' )
		|| ! defined( 'ATBDP_DIRECTORY_TYPE' )
		|| 'atbdp_listing_types' !== ATBDP_DIRECTORY_TYPE
	) {
		return false;
	}

	$type_id = BDS_DIRECTORY_FREE_RSVP_EVENT_TYPE_ID;
	$term    = get_term( $type_id, ATBDP_DIRECTORY_TYPE );
	if ( ! $term || is_wp_error( $term ) || 'events' !== (string) $term->slug ) {
		return false;
	}

	$taxonomy_type = absint( directorist_get_listings_directory_type( $event_id ) );
	$meta_type     = absint( get_post_meta( $event_id, '_directory_type', true ) );

	return $type_id === $taxonomy_type && $type_id === $meta_type;
}

/** Event eligibility defaults deny; filters may restrict but cannot bypass the adapter. */
function bds_directory_rsvp_event_eligible( $event_id ) {
	$event_id = absint( $event_id );
	if ( ! $event_id || 'at_biz_dir' !== get_post_type( $event_id ) || 'publish' !== get_post_status( $event_id ) ) {
		return false;
	}
	if ( ! bds_directory_rsvp_directorist_event_eligible( $event_id ) ) {
		return false;
	}
	return true === apply_filters( 'bds_directory_rsvp_event_eligible', true, $event_id );
}

/** @return bool */
function bds_directory_rsvp_authenticated() {
	return bds_directory_rsvp_is_directory_site() && is_user_logged_in() && get_current_user_id() > 0;
}

/** @param int $event_id Event listing id. */
function bds_directory_rsvp_can_manage_event( $event_id ) {
	$event_id = absint( $event_id );
	return bds_directory_rsvp_authenticated()
		&& bds_directory_rsvp_event_eligible( $event_id )
		&& current_user_can( 'edit_post', $event_id );
}

/** Public availability is deliberately read-only. */
function bds_directory_rsvp_availability_permission( WP_REST_Request $request ) {
	return 'GET' === strtoupper( $request->get_method() );
}

function bds_directory_rsvp_register_routes() {
	register_rest_route(
		'branddad/v1',
		'/events/(?P<event_id>\d+)/rsvp-availability',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_directory_rsvp_availability_route',
			'permission_callback' => 'bds_directory_rsvp_availability_permission',
		)
	);
	register_rest_route(
		'branddad/v1',
		'/events/(?P<event_id>\d+)/rsvps',
		array(
			'methods'             => 'POST',
			'callback'            => 'bds_directory_rsvp_create_route',
			'permission_callback' => 'bds_directory_rsvp_authenticated',
		)
	);
	register_rest_route(
		'branddad/v1',
		'/me/rsvps',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_directory_rsvp_list_mine_route',
			'permission_callback' => 'bds_directory_rsvp_authenticated',
		)
	);
	register_rest_route(
		'branddad/v1',
		'/me/rsvps/(?P<reference>[A-Za-z0-9_-]{32})',
		array(
			'methods'             => 'DELETE',
			'callback'            => 'bds_directory_rsvp_cancel_route',
			'permission_callback' => 'bds_directory_rsvp_authenticated',
		)
	);
	register_rest_route(
		'branddad/v1',
		'/me/events/(?P<event_id>\d+)/rsvp-config',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'bds_directory_rsvp_get_config_route',
				'permission_callback' => 'bds_directory_rsvp_authenticated',
			),
			array(
				'methods'             => array( 'PUT', 'PATCH' ),
				'callback'            => 'bds_directory_rsvp_update_config_route',
				'permission_callback' => 'bds_directory_rsvp_authenticated',
			),
		)
	);
	register_rest_route(
		'branddad/v1',
		'/me/events/(?P<event_id>\d+)/attendees',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_directory_rsvp_attendees_route',
			'permission_callback' => 'bds_directory_rsvp_authenticated',
		)
	);
	register_rest_route(
		'branddad/v1',
		'/me/events/(?P<event_id>\d+)/attendees/(?P<reference>[A-Za-z0-9_-]{32})/check-in',
		array(
			'methods'             => 'POST',
			'callback'            => 'bds_directory_rsvp_checkin_route',
			'permission_callback' => 'bds_directory_rsvp_authenticated',
		)
	);
}

/** @return WP_REST_Response */
function bds_directory_rsvp_private_response( $data, $status = 200 ) {
	$response = new WP_REST_Response( $data, $status );
	$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
	$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
	return $response;
}

/** @return WP_REST_Response */
function bds_directory_rsvp_public_response( $data, $status = 200 ) {
	$response = new WP_REST_Response( $data, $status );
	$response->header( 'Cache-Control', 'public, max-age=60, stale-while-revalidate=60' );
	$response->header( 'X-Robots-Tag', 'noindex, follow' );
	return $response;
}

/** Reject oversized JSON before parsing or storing it. */
function bds_directory_rsvp_payload( $request, $allowed_keys ) {
	$length = isset( $_SERVER['CONTENT_LENGTH'] ) ? absint( $_SERVER['CONTENT_LENGTH'] ) : 0;
	$body   = (string) $request->get_body();
	if ( $length > 8192 || strlen( $body ) > 8192 ) {
		return new WP_Error( 'bds_rsvp_body_too_large', 'The request is too large.', array( 'status' => 413 ) );
	}
	$payload = $request->get_json_params();
	if ( ! is_array( $payload ) || array_is_list( $payload ) ) {
		return new WP_Error( 'bds_rsvp_invalid_json', 'A JSON object is required.', array( 'status' => 400 ) );
	}
	$unknown = array_diff( array_keys( $payload ), $allowed_keys );
	if ( $unknown !== array() ) {
		return new WP_Error( 'bds_rsvp_unknown_field', 'The request contains an unsupported field.', array( 'status' => 400 ) );
	}
	return $payload;
}

/** Exact positive integer parsing without permissive PHP casts. */
function bds_directory_rsvp_positive_int( $raw, $minimum, $maximum ) {
	$value = is_int( $raw ) ? (string) $raw : ( is_string( $raw ) ? trim( $raw ) : '' );
	if ( 1 !== preg_match( '/^[1-9][0-9]*$/', $value ) ) {
		return 0;
	}
	$number = (int) $value;
	return $number >= $minimum && $number <= $maximum ? $number : 0;
}

/** Zero means no boundary. */
function bds_directory_rsvp_timestamp( $raw ) {
	if ( 0 === $raw || '0' === $raw || null === $raw || '' === $raw ) {
		return 0;
	}
	return bds_directory_rsvp_positive_int( $raw, 1, 2147483647 );
}

/** Bound creation attempts per authenticated account without storing network identifiers. */
function bds_directory_rsvp_rate_limit( $user_id ) {
	$key   = 'bds_rsvp_rate_' . hash_hmac( 'sha256', absint( $user_id ) . '|' . gmdate( 'YmdHi' ), wp_salt( 'auth' ) );
	$count = absint( get_transient( $key ) );
	if ( $count >= 12 ) {
		return false;
	}
	set_transient( $key, $count + 1, 5 * MINUTE_IN_SECONDS );
	return true;
}

/** @return array<string,mixed> */
function bds_directory_rsvp_config( $event_id ) {
	$stored = get_post_meta( absint( $event_id ), '_bds_free_rsvp_config_v1', true );
	$stored = is_array( $stored ) ? $stored : array();
	return array(
		'revision'       => max( 1, absint( $stored['revision'] ?? 1 ) ),
		'enabled'        => true === ( $stored['enabled'] ?? false ),
		'capacity'       => bds_directory_rsvp_positive_int( $stored['capacity'] ?? 0, 1, 10000 ),
		'max_party_size' => bds_directory_rsvp_positive_int( $stored['max_party_size'] ?? 0, 1, 10 ),
		'opens_at'       => bds_directory_rsvp_timestamp( $stored['opens_at'] ?? 0 ),
		'closes_at'      => bds_directory_rsvp_timestamp( $stored['closes_at'] ?? 0 ),
	);
}

/** @return array{0:string,1:string}|WP_Error */
function bds_directory_rsvp_lock( $event_id ) {
	$key = 'bds_rsvp_lock_' . absint( $event_id );
	for ( $attempt = 0; $attempt < 2; $attempt++ ) {
		$token = time() . '|' . wp_generate_password( 24, false, false );
		if ( add_option( $key, $token, '', false ) ) {
			return array( $key, $token );
		}
		$parts = explode( '|', (string) get_option( $key, '' ), 2 );
		if ( 2 === count( $parts ) && time() - absint( $parts[0] ) > 20 ) {
			delete_option( $key );
		}
	}
	return new WP_Error( 'bds_rsvp_busy', 'The RSVP list is being updated. Try again.', array( 'status' => 409 ) );
}

/** Release only the lock instance acquired by this request. */
function bds_directory_rsvp_unlock( $lock ) {
	if ( is_array( $lock ) && 2 === count( $lock ) && hash_equals( (string) get_option( $lock[0], '' ), (string) $lock[1] ) ) {
		delete_option( $lock[0] );
	}
}

/** Generate a 192-bit opaque reference. */
function bds_directory_rsvp_reference() {
	try {
		return rtrim( strtr( base64_encode( random_bytes( 24 ) ), '+/', '-_' ), '=' );
	} catch ( Throwable $error ) {
		return '';
	}
}

/** @param string $reference Exact normalized reference. @param int $author_id Optional author. @param int $event_id Optional event. */
function bds_directory_rsvp_find( $reference, $author_id = 0, $event_id = 0 ) {
	if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{32}$/', (string) $reference ) ) {
		return 0;
	}
	$meta_query = array(
		array( 'key' => '_bds_rsvp_reference', 'value' => (string) $reference, 'compare' => '=' ),
	);
	if ( $event_id ) {
		$meta_query[] = array( 'key' => '_bds_rsvp_event_id', 'value' => absint( $event_id ), 'compare' => '=' );
	}
	$query = new WP_Query(
		array(
			'post_type'              => BDS_DIRECTORY_FREE_RSVP_POST_TYPE,
			'post_status'            => 'private',
			'author'                 => absint( $author_id ) ?: '',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
			'meta_query'             => $meta_query,
		)
	);
	return isset( $query->posts[0] ) ? absint( $query->posts[0] ) : 0;
}

/** @return array<string,mixed> */
function bds_directory_rsvp_record( $rsvp_id, $include_identity = false ) {
	$rsvp_id = absint( $rsvp_id );
	$row = array(
		'reference'  => (string) get_post_meta( $rsvp_id, '_bds_rsvp_reference', true ),
		'event_id'   => absint( get_post_meta( $rsvp_id, '_bds_rsvp_event_id', true ) ),
		'party_size' => absint( get_post_meta( $rsvp_id, '_bds_rsvp_party_size', true ) ),
		'status'     => (string) get_post_meta( $rsvp_id, '_bds_rsvp_status', true ),
		'created_at' => (string) get_post_meta( $rsvp_id, '_bds_rsvp_created_at', true ),
		'cancelled_at'=> (string) get_post_meta( $rsvp_id, '_bds_rsvp_cancelled_at', true ),
		'checked_in_at'=> (string) get_post_meta( $rsvp_id, '_bds_rsvp_checked_in_at', true ),
	);
	if ( $include_identity ) {
		$user = get_user_by( 'id', absint( get_post_field( 'post_author', $rsvp_id ) ) );
		$row['attendee'] = $user
			? array( 'name' => sanitize_text_field( (string) $user->display_name ), 'email' => sanitize_email( (string) $user->user_email ) )
			: array( 'name' => 'Account unavailable', 'email' => '' );
	}
	return $row;
}

/** Return public admission state without a private count. */
function bds_directory_rsvp_availability_route( $request ) {
	$event_id = absint( $request['event_id'] );
	if ( ! bds_directory_rsvp_enabled() || ! bds_directory_rsvp_event_eligible( $event_id ) ) {
		return bds_directory_rsvp_public_response( array( 'status' => 'unavailable' ) );
	}
	$config   = bds_directory_rsvp_config( $event_id );
	$reserved = absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) );
	$now      = time();
	$status   = 'available';
	if ( ! $config['enabled'] || ! $config['capacity'] || ! $config['max_party_size'] ) {
		$status = 'unavailable';
	} elseif ( $config['opens_at'] && $now < $config['opens_at'] ) {
		$status = 'not_open';
	} elseif ( $config['closes_at'] && $now > $config['closes_at'] ) {
		$status = 'closed';
	} elseif ( $reserved >= $config['capacity'] ) {
		$status = 'full';
	}
	return bds_directory_rsvp_public_response( array( 'status' => $status, 'max_party_size' => 'available' === $status ? $config['max_party_size'] : 0 ) );
}

/** Owner-only configuration read. */
function bds_directory_rsvp_get_config_route( $request ) {
	$event_id = absint( $request['event_id'] );
	if ( ! bds_directory_rsvp_enabled() || ! bds_directory_rsvp_can_manage_event( $event_id ) ) {
		return new WP_Error( 'bds_rsvp_not_found', 'Event RSVP configuration was not found.', array( 'status' => 404 ) );
	}
	$data = bds_directory_rsvp_config( $event_id );
	$data['reserved'] = absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) );
	return bds_directory_rsvp_private_response( $data );
}

/** Owner-only optimistic configuration write. */
function bds_directory_rsvp_update_config_route( $request ) {
	$event_id = absint( $request['event_id'] );
	if ( ! bds_directory_rsvp_writes_enabled() || ! bds_directory_rsvp_can_manage_event( $event_id ) ) {
		return new WP_Error( 'bds_rsvp_not_found', 'Event RSVP configuration was not found.', array( 'status' => 404 ) );
	}
	$payload = bds_directory_rsvp_payload( $request, array( 'revision', 'enabled', 'capacity', 'max_party_size', 'opens_at', 'closes_at' ) );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}
	if ( ! isset( $payload['revision'], $payload['enabled'], $payload['capacity'], $payload['max_party_size'] ) || ! is_int( $payload['revision'] ) || ! is_bool( $payload['enabled'] ) ) {
		return new WP_Error( 'bds_rsvp_invalid_config', 'A complete valid RSVP configuration is required.', array( 'status' => 400 ) );
	}
	$capacity = bds_directory_rsvp_positive_int( $payload['capacity'], 1, 10000 );
	$max_party = bds_directory_rsvp_positive_int( $payload['max_party_size'], 1, 10 );
	$opens = bds_directory_rsvp_timestamp( $payload['opens_at'] ?? 0 );
	$closes = bds_directory_rsvp_timestamp( $payload['closes_at'] ?? 0 );
	if ( ! $capacity || ! $max_party || ( $opens && $closes && $opens >= $closes ) ) {
		return new WP_Error( 'bds_rsvp_invalid_config', 'Capacity, party limit, or registration window is invalid.', array( 'status' => 400 ) );
	}
	$lock = bds_directory_rsvp_lock( $event_id );
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	try {
		$current = bds_directory_rsvp_config( $event_id );
		if ( $payload['revision'] !== $current['revision'] ) {
			return new WP_Error( 'bds_rsvp_stale_config', 'The RSVP configuration changed. Refresh and try again.', array( 'status' => 409 ) );
		}
		$reserved = absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) );
		if ( $capacity < $reserved ) {
			return new WP_Error( 'bds_rsvp_capacity_below_reserved', 'Capacity cannot be lower than active reservations.', array( 'status' => 409 ) );
		}
		$config = array(
			'revision'       => $current['revision'] + 1,
			'enabled'        => $payload['enabled'],
			'capacity'       => $capacity,
			'max_party_size' => $max_party,
			'opens_at'       => $opens,
			'closes_at'      => $closes,
		);
		update_post_meta( $event_id, '_bds_free_rsvp_config_v1', $config );
		$saved = bds_directory_rsvp_config( $event_id );
		if ( $saved !== $config ) {
			return new WP_Error( 'bds_rsvp_config_persist_failed', 'The RSVP configuration could not be stored safely.', array( 'status' => 500 ) );
		}
		return bds_directory_rsvp_private_response( $saved );
	} finally {
		bds_directory_rsvp_unlock( $lock );
	}
}

/** Create exactly one active RSVP per account/event. */
function bds_directory_rsvp_create_route( $request ) {
	$event_id = absint( $request['event_id'] );
	$user_id  = get_current_user_id();
	if ( ! bds_directory_rsvp_writes_enabled() || ! bds_directory_rsvp_event_eligible( $event_id ) ) {
		return new WP_Error( 'bds_rsvp_unavailable', 'Free RSVP is not available.', array( 'status' => 404 ) );
	}
	$payload = bds_directory_rsvp_payload( $request, array( 'party_size', 'event_operations_consent' ) );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}
	if ( true !== ( $payload['event_operations_consent'] ?? false ) ) {
		return new WP_Error( 'bds_rsvp_consent_required', 'Event operations consent is required.', array( 'status' => 400 ) );
	}
	$config = bds_directory_rsvp_config( $event_id );
	$party  = bds_directory_rsvp_positive_int( $payload['party_size'] ?? 0, 1, min( 10, max( 1, $config['max_party_size'] ) ) );
	$key    = trim( (string) $request->get_header( 'Idempotency-Key' ) );
	if ( ! $party || 1 !== preg_match( '/^[A-Za-z0-9._:-]{16,64}$/', $key ) ) {
		return new WP_Error( 'bds_rsvp_invalid_request', 'Party size or idempotency key is invalid.', array( 'status' => 400 ) );
	}
	if ( ! bds_directory_rsvp_rate_limit( $user_id ) ) {
		return new WP_Error( 'bds_rsvp_rate_limited', 'Too many RSVP attempts. Try again later.', array( 'status' => 429 ) );
	}
	$idem_key = 'bds_rsvp_idem_' . hash_hmac( 'sha256', $user_id . '|' . $event_id . '|' . $party . '|' . BDS_DIRECTORY_FREE_RSVP_CONSENT_VERSION . '|' . $key, wp_salt( 'auth' ) );
	$existing = (string) get_option( $idem_key, '' );
	$existing_id = bds_directory_rsvp_find( $existing, $user_id, $event_id );
	if ( $existing_id ) {
		return bds_directory_rsvp_private_response( bds_directory_rsvp_record( $existing_id ), 200 );
	}
	$lock = bds_directory_rsvp_lock( $event_id );
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	try {
		$config = bds_directory_rsvp_config( $event_id );
		$now = time();
		if ( ! $config['enabled'] || ! $config['capacity'] || ! $config['max_party_size'] || $party > $config['max_party_size'] ) {
			return new WP_Error( 'bds_rsvp_unavailable', 'Free RSVP is not available.', array( 'status' => 409 ) );
		}
		if ( ( $config['opens_at'] && $now < $config['opens_at'] ) || ( $config['closes_at'] && $now > $config['closes_at'] ) ) {
			return new WP_Error( 'bds_rsvp_closed', 'Registration is not open.', array( 'status' => 409 ) );
		}
		$existing = (string) get_option( $idem_key, '' );
		$existing_id = bds_directory_rsvp_find( $existing, $user_id, $event_id );
		if ( $existing_id ) {
			return bds_directory_rsvp_private_response( bds_directory_rsvp_record( $existing_id ), 200 );
		}
		if ( '' !== $existing ) {
			delete_option( $idem_key );
		}
		$unique_key = 'bds_rsvp_unique_' . hash_hmac( 'sha256', $user_id . '|' . $event_id, wp_salt( 'auth' ) );
		$active_ref = (string) get_option( $unique_key, '' );
		$active_id  = bds_directory_rsvp_find( $active_ref, $user_id, $event_id );
		if ( $active_id && 'active' === get_post_meta( $active_id, '_bds_rsvp_status', true ) ) {
			return new WP_Error( 'bds_rsvp_already_exists', 'This account already has an active RSVP.', array( 'status' => 409 ) );
		}
		if ( '' !== $active_ref ) {
			delete_option( $unique_key );
		}
		$reserved = absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) );
		if ( $reserved + $party > $config['capacity'] ) {
			return new WP_Error( 'bds_rsvp_full', 'There is not enough remaining capacity.', array( 'status' => 409 ) );
		}
		$reference = bds_directory_rsvp_reference();
		if ( '' === $reference ) {
			return new WP_Error( 'bds_rsvp_reference_failed', 'The RSVP could not be created.', array( 'status' => 500 ) );
		}
		$rsvp_id = wp_insert_post(
			array(
				'post_type'   => BDS_DIRECTORY_FREE_RSVP_POST_TYPE,
				'post_status' => 'private',
				'post_author' => $user_id,
				'post_title'  => 'Private event RSVP',
			),
			true
		);
		if ( is_wp_error( $rsvp_id ) || ! $rsvp_id ) {
			return new WP_Error( 'bds_rsvp_create_failed', 'The RSVP could not be created.', array( 'status' => 500 ) );
		}
		update_post_meta( $rsvp_id, '_bds_rsvp_reference', $reference );
		update_post_meta( $rsvp_id, '_bds_rsvp_event_id', $event_id );
		update_post_meta( $rsvp_id, '_bds_rsvp_party_size', $party );
		update_post_meta( $rsvp_id, '_bds_rsvp_status', 'active' );
		update_post_meta( $rsvp_id, '_bds_rsvp_consent_version', BDS_DIRECTORY_FREE_RSVP_CONSENT_VERSION );
		update_post_meta( $rsvp_id, '_bds_rsvp_consented_at', current_time( 'mysql', true ) );
		update_post_meta( $rsvp_id, '_bds_rsvp_created_at', current_time( 'mysql', true ) );
		if (
			$reference !== (string) get_post_meta( $rsvp_id, '_bds_rsvp_reference', true )
			|| $event_id !== absint( get_post_meta( $rsvp_id, '_bds_rsvp_event_id', true ) )
			|| $party !== absint( get_post_meta( $rsvp_id, '_bds_rsvp_party_size', true ) )
			|| 'active' !== (string) get_post_meta( $rsvp_id, '_bds_rsvp_status', true )
		) {
			update_post_meta( $rsvp_id, '_bds_rsvp_status', 'cancelled' );
			return new WP_Error( 'bds_rsvp_persist_failed', 'The RSVP could not be stored safely.', array( 'status' => 500 ) );
		}
		if ( ! add_option( $unique_key, $reference, '', false ) ) {
			update_post_meta( $rsvp_id, '_bds_rsvp_status', 'cancelled' );
			return new WP_Error( 'bds_rsvp_claim_conflict', 'This account already has an RSVP.', array( 'status' => 409 ) );
		}
		$new_reserved = $reserved + $party;
		update_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', $new_reserved );
		if ( $new_reserved !== absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) ) ) {
			delete_option( $unique_key );
			update_post_meta( $rsvp_id, '_bds_rsvp_status', 'cancelled' );
			return new WP_Error( 'bds_rsvp_capacity_persist_failed', 'Capacity could not be reserved safely.', array( 'status' => 500 ) );
		}
		add_option( $idem_key, $reference, '', false );
		return bds_directory_rsvp_private_response( bds_directory_rsvp_record( $rsvp_id ), 201 );
	} finally {
		bds_directory_rsvp_unlock( $lock );
	}
}

/** Current customer's private RSVP list. */
function bds_directory_rsvp_list_mine_route( $request ) {
	if ( ! bds_directory_rsvp_enabled() ) {
		return new WP_Error( 'bds_rsvp_unavailable', 'RSVP records are unavailable.', array( 'status' => 404 ) );
	}
	$page = min( 100, max( 1, absint( $request->get_param( 'page' ) ) ) );
	$query = new WP_Query(
		array(
			'post_type'              => BDS_DIRECTORY_FREE_RSVP_POST_TYPE,
			'post_status'            => 'private',
			'author'                 => get_current_user_id(),
			'posts_per_page'         => 20,
			'paged'                  => $page,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		)
	);
	return bds_directory_rsvp_private_response( array( 'items' => array_map( 'bds_directory_rsvp_record', $query->posts ), 'page' => $page, 'pages' => min( 100, absint( $query->max_num_pages ) ) ) );
}

/** Customer cancellation releases reserved capacity exactly once. */
function bds_directory_rsvp_cancel_route( $request ) {
	if ( ! bds_directory_rsvp_enabled() ) {
		return new WP_Error( 'bds_rsvp_not_found', 'RSVP was not found.', array( 'status' => 404 ) );
	}
	$reference = (string) $request['reference'];
	$rsvp_id   = bds_directory_rsvp_find( $reference, get_current_user_id(), 0 );
	if ( ! $rsvp_id ) {
		return new WP_Error( 'bds_rsvp_not_found', 'RSVP was not found.', array( 'status' => 404 ) );
	}
	$event_id = absint( get_post_meta( $rsvp_id, '_bds_rsvp_event_id', true ) );
	$lock = bds_directory_rsvp_lock( $event_id );
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	try {
		if ( 'active' !== get_post_meta( $rsvp_id, '_bds_rsvp_status', true ) ) {
			return bds_directory_rsvp_private_response( bds_directory_rsvp_record( $rsvp_id ) );
		}
		if ( '' !== (string) get_post_meta( $rsvp_id, '_bds_rsvp_checked_in_at', true ) ) {
			return new WP_Error( 'bds_rsvp_already_checked_in', 'A checked-in RSVP cannot be cancelled.', array( 'status' => 409 ) );
		}
		$party = absint( get_post_meta( $rsvp_id, '_bds_rsvp_party_size', true ) );
		$reserved = absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) );
		update_post_meta( $rsvp_id, '_bds_rsvp_status', 'cancelled' );
		update_post_meta( $rsvp_id, '_bds_rsvp_cancelled_at', current_time( 'mysql', true ) );
		if ( 'cancelled' !== (string) get_post_meta( $rsvp_id, '_bds_rsvp_status', true ) ) {
			return new WP_Error( 'bds_rsvp_cancel_persist_failed', 'The cancellation could not be stored safely.', array( 'status' => 500 ) );
		}
		$new_reserved = max( 0, $reserved - $party );
		update_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', $new_reserved );
		if ( $new_reserved !== absint( get_post_meta( $event_id, '_bds_free_rsvp_reserved_v1', true ) ) ) {
			return new WP_Error( 'bds_rsvp_release_persist_failed', 'The reservation was cancelled but capacity needs review.', array( 'status' => 500 ) );
		}
		$unique_key = 'bds_rsvp_unique_' . hash_hmac( 'sha256', get_current_user_id() . '|' . $event_id, wp_salt( 'auth' ) );
		if ( hash_equals( $reference, (string) get_option( $unique_key, '' ) ) ) {
			delete_option( $unique_key );
		}
		return bds_directory_rsvp_private_response( bds_directory_rsvp_record( $rsvp_id ) );
	} finally {
		bds_directory_rsvp_unlock( $lock );
	}
}

/** Organizer-only private attendee list. */
function bds_directory_rsvp_attendees_route( $request ) {
	$event_id = absint( $request['event_id'] );
	if ( ! bds_directory_rsvp_enabled() || ! bds_directory_rsvp_can_manage_event( $event_id ) ) {
		return new WP_Error( 'bds_rsvp_not_found', 'Attendees were not found.', array( 'status' => 404 ) );
	}
	$page = min( 100, max( 1, absint( $request->get_param( 'page' ) ) ) );
	$query = new WP_Query(
		array(
			'post_type'              => BDS_DIRECTORY_FREE_RSVP_POST_TYPE,
			'post_status'            => 'private',
			'posts_per_page'         => 20,
			'paged'                  => $page,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
			'meta_query'             => array( array( 'key' => '_bds_rsvp_event_id', 'value' => $event_id, 'compare' => '=' ) ),
		)
	);
	$items = array();
	foreach ( $query->posts as $rsvp_id ) {
		$items[] = bds_directory_rsvp_record( $rsvp_id, true );
	}
	return bds_directory_rsvp_private_response( array( 'items' => $items, 'page' => $page, 'pages' => min( 100, absint( $query->max_num_pages ) ) ) );
}

/** Organizer-only idempotent check-in. */
function bds_directory_rsvp_checkin_route( $request ) {
	$event_id = absint( $request['event_id'] );
	if ( ! bds_directory_rsvp_writes_enabled() || ! bds_directory_rsvp_can_manage_event( $event_id ) ) {
		return new WP_Error( 'bds_rsvp_not_found', 'Attendee was not found.', array( 'status' => 404 ) );
	}
	$reference = (string) $request['reference'];
	$rsvp_id   = bds_directory_rsvp_find( $reference, 0, $event_id );
	if ( ! $rsvp_id ) {
		return new WP_Error( 'bds_rsvp_not_found', 'Attendee was not found.', array( 'status' => 404 ) );
	}
	$lock = bds_directory_rsvp_lock( $event_id );
	if ( is_wp_error( $lock ) ) {
		return $lock;
	}
	try {
		if ( 'active' !== get_post_meta( $rsvp_id, '_bds_rsvp_status', true ) ) {
			return new WP_Error( 'bds_rsvp_inactive', 'This RSVP is not active.', array( 'status' => 409 ) );
		}
		$checked = (string) get_post_meta( $rsvp_id, '_bds_rsvp_checked_in_at', true );
		if ( '' === $checked ) {
			$checked = current_time( 'mysql', true );
			update_post_meta( $rsvp_id, '_bds_rsvp_checked_in_by', get_current_user_id() );
			update_post_meta( $rsvp_id, '_bds_rsvp_checked_in_at', $checked );
			if (
				$checked !== (string) get_post_meta( $rsvp_id, '_bds_rsvp_checked_in_at', true )
				|| get_current_user_id() !== absint( get_post_meta( $rsvp_id, '_bds_rsvp_checked_in_by', true ) )
			) {
				return new WP_Error( 'bds_rsvp_checkin_persist_failed', 'Check-in could not be stored safely.', array( 'status' => 500 ) );
			}
		}
		return bds_directory_rsvp_private_response( array( 'reference' => $reference, 'status' => 'checked_in', 'checked_in_at' => $checked ) );
	} finally {
		bds_directory_rsvp_unlock( $lock );
	}
}
