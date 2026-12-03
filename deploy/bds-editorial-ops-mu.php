<?php
/**
 * Plugin Name: BrandDad Editorial Ops
 * Description: Read-only event, calendar, and entitlement routes for Make. Does not publish, post, charge, or message.
 * Version: 1.0.0
 *
 * Auth reuses the editorial application-password gate. Cookie sessions stay rejected.
 * A client cannot set promote, post status, or another customer's id.
 *
 * GET /wp-json/bds-editorial/v1/events
 * GET /wp-json/bds-editorial/v1/event-guides
 * GET /wp-json/bds-editorial/v1/event-promotion-queue
 * GET /wp-json/bds-editorial/v1/calendar-slots
 * GET /wp-json/bds-editorial/v1/fulfillment
 *
 * Design: same principal as the draft route. Events are published Directory listings
 * whose listing type is events. Phone, email, WhatsApp, price, and RSVP names are omitted.
 * Calendar occupancy is this site's published editorial posts for the America/Cancun day.
 * MyMarky is not called. Fulfillment reports the published product rules and keeps
 * customer AI execution off. No Stripe charge is created.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_EOPS_VER' ) ) {
	return;
}
define( 'BDS_EOPS_VER', '1.0.0' );

add_action( 'rest_api_init', 'bds_eops_routes' );
add_filter( 'rest_post_dispatch', 'bds_eops_subject_profile', 10, 3 );

/**
 * @return true|WP_Error
 */
function bds_eops_permission() {
	if ( ! function_exists( 'bds_ed_permission' ) ) {
		return new WP_Error( 'bds_ed_auth', 'Application password required.', array( 'status' => 401 ) );
	}
	return bds_ed_permission();
}

/**
 * Hidden read routes.
 */
function bds_eops_routes() {
	$routes = array(
		'/events'                  => 'bds_eops_events',
		'/event-guides'            => 'bds_eops_guides',
		'/event-promotion-queue'   => 'bds_eops_event_queue',
		'/calendar-slots'          => 'bds_eops_calendar',
		'/fulfillment'             => 'bds_eops_fulfillment',
	);
	foreach ( $routes as $path => $callback ) {
		register_rest_route(
			'bds-editorial/v1',
			$path,
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => $callback,
				'permission_callback' => 'bds_eops_permission',
				'show_in_index'       => false,
				'args'                => array(
					'place' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_title',
					),
					'limit' => array(
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}
}

/**
 * @return bool
 */
function bds_eops_is_directory() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return 'directory.branddad.social' === $host;
}

/**
 * @param WP_REST_Request $request Request.
 * @return int
 */
function bds_eops_limit( WP_REST_Request $request ) {
	$limit = absint( $request->get_param( 'limit' ) );
	if ( $limit < 1 ) {
		$limit = 20;
	}
	return min( 20, $limit );
}

/**
 * @param string $value Raw.
 * @return string
 */
function bds_eops_text( $value ) {
	$text = trim( wp_strip_all_tags( (string) $value ) );
	if ( strlen( $text ) > 180 ) {
		$text = substr( $text, 0, 180 );
	}
	return $text;
}

/**
 * @param int $post_id Listing.
 * @return string
 */
function bds_eops_start( $post_id ) {
	$keys = array( '_bds_event_start', '_event_start', 'event_date', '_bds_learn_event_date' );
	foreach ( $keys as $key ) {
		$raw = bds_eops_text( (string) get_post_meta( $post_id, $key, true ) );
		if ( '' === $raw ) {
			continue;
		}
		$stamp = strtotime( $raw );
		if ( false === $stamp ) {
			continue;
		}
		return gmdate( 'c', $stamp );
	}
	return '';
}

/**
 * @param int $post_id Listing.
 * @return string
 */
function bds_eops_timezone( $post_id ) {
	$raw = bds_eops_text( (string) get_post_meta( $post_id, '_bds_event_timezone', true ) );
	if ( '' === $raw || ! in_array( $raw, timezone_identifiers_list(), true ) ) {
		return '';
	}
	return $raw;
}

/**
 * @param int $post_id Listing.
 * @return string
 */
function bds_eops_image( $post_id ) {
	$url = get_the_post_thumbnail_url( $post_id, 'full' );
	if ( ! is_string( $url ) || '' === $url ) {
		$stored = (string) get_post_meta( $post_id, '_listing_prv_img', true );
		$url    = esc_url_raw( $stored );
	}
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	$home = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( '' === $host || $host !== $home || 0 !== strpos( (string) $url, 'https://' ) ) {
		return '';
	}
	return (string) $url;
}

/**
 * @param WP_Post $post Listing.
 * @return array<string,mixed>
 */
function bds_eops_event_row( WP_Post $post ) {
	$start     = bds_eops_start( $post->ID );
	$cancelled = '1' === (string) get_post_meta( $post->ID, '_bds_event_cancelled', true );
	$places    = array();
	$cats      = array();
	if ( taxonomy_exists( 'at_biz_dir-location' ) ) {
		$terms = get_the_terms( $post, 'at_biz_dir-location' );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$places[] = $term->slug;
				if ( count( $places ) >= 4 ) {
					break;
				}
			}
		}
	}
	if ( taxonomy_exists( 'at_biz_dir-category' ) ) {
		$terms = get_the_terms( $post, 'at_biz_dir-category' );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$cats[] = $term->name;
				if ( count( $cats ) >= 8 ) {
					break;
				}
			}
		}
	}
	$address = bds_eops_text( (string) get_post_meta( $post->ID, 'address', true ) );
	if ( '' === $address ) {
		$address = bds_eops_text( (string) get_post_meta( $post->ID, '_address', true ) );
	}
	$mode = sanitize_key( (string) get_post_meta( $post->ID, '_bds_ticket_mode', true ) );
	if ( ! in_array( $mode, array( 'none', 'rsvp', 'paid' ), true ) ) {
		$mode = '';
	}
	$upcoming = '' !== $start && strtotime( $start ) >= strtotime( gmdate( 'Y-m-d' ) ) && ! $cancelled;
	return array(
		'id'          => (int) $post->ID,
		'title'       => bds_eops_text( get_the_title( $post ) ),
		'url'         => get_permalink( $post ),
		'start'       => '' !== $start ? $start : null,
		'timezone'    => bds_eops_timezone( $post->ID ) ? bds_eops_timezone( $post->ID ) : null,
		'venue'       => '' !== $address ? $address : null,
		'organizer'   => bds_eops_text( get_the_title( $post ) ),
		'places'      => $places,
		'categories'  => $cats,
		'image'       => bds_eops_image( $post->ID ) ? bds_eops_image( $post->ID ) : null,
		'ticket_url'  => get_permalink( $post ),
		'registration'=> '' !== $mode ? $mode : null,
		'cancelled'   => $cancelled,
		'upcoming'    => $upcoming,
		'schedule'    => '' !== $start ? 'stored' : 'date_not_stored',
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return array<int,array<string,mixed>>
 */
function bds_eops_collect( WP_REST_Request $request ) {
	if ( ! taxonomy_exists( 'atbdp_listing_types' ) ) {
		return array();
	}
	$tax = array(
		array(
			'taxonomy' => 'atbdp_listing_types',
			'field'    => 'slug',
			'terms'    => array( 'events' ),
		),
	);
	$place = sanitize_title( (string) $request->get_param( 'place' ) );
	if ( '' !== $place && taxonomy_exists( 'at_biz_dir-location' ) ) {
		$tax[] = array(
			'taxonomy' => 'at_biz_dir-location',
			'field'    => 'slug',
			'terms'    => array( $place ),
		);
	}
	$query = new WP_Query(
		array(
			'post_type'      => array( 'at_biz_dir', 'atbdp_listing' ),
			'post_status'    => 'publish',
			'posts_per_page' => bds_eops_limit( $request ),
			'no_found_rows'  => true,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'tax_query'      => $tax,
		)
	);
	$rows = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		if ( function_exists( 'bds_guest_rsvp_is_event' ) && ! bds_guest_rsvp_is_event( $post->ID ) ) {
			continue;
		}
		$rows[] = bds_eops_event_row( $post );
	}
	return $rows;
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bds_eops_events( WP_REST_Request $request ) {
	if ( ! bds_eops_is_directory() ) {
		return bds_eops_nostore(
			array(
				'plugin'  => BDS_EOPS_VER,
				'reason'  => 'not_a_directory',
				'items'   => array(),
				'promote' => false,
			)
		);
	}
	$items = bds_eops_collect( $request );
	$upcoming = array();
	foreach ( $items as $row ) {
		if ( ! empty( $row['upcoming'] ) ) {
			$upcoming[] = $row;
		}
	}
	return bds_eops_nostore(
		array(
			'plugin'   => BDS_EOPS_VER,
			'source'   => 'directory_event_listings',
			'promote'  => false,
			'generate' => false,
			'items'    => $upcoming,
			'unscheduled_count' => count( $items ) - count( $upcoming ),
			'note'     => 'Dates appear only when the listing already stores one. Nothing was created.',
		)
	);
}

/**
 * @param array<string,mixed> $row Event.
 * @return array<string,string>
 */
function bds_eops_event_captions( $row ) {
	$title = isset( $row['title'] ) ? (string) $row['title'] : '';
	$url   = isset( $row['url'] ) ? (string) $row['url'] : '';
	$when  = ! empty( $row['start'] ) ? ' Confirm the time on the event page.' : ' The listing does not store a start time yet. Confirm it on the event page.';
	$line  = $title . ' is listed on BrandDad Directory.' . $when . ' ' . $url;
	return array(
		'facebook'  => $line,
		'instagram' => $title . ' is on BrandDad Directory. Confirm the details before you go. The link is in the bio.',
		'linkedin'  => $line,
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bds_eops_event_queue( WP_REST_Request $request ) {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( ! bds_eops_is_directory() ) {
		return bds_eops_nostore(
			array(
				'plugin'  => BDS_EOPS_VER,
				'reason'  => 'not_a_directory',
				'promote' => false,
				'items'   => array(),
			)
		);
	}
	$items = array();
	foreach ( bds_eops_collect( $request ) as $row ) {
		if ( empty( $row['upcoming'] ) || ! empty( $row['cancelled'] ) ) {
			continue;
		}
		$items[] = array(
			'id'         => $row['id'],
			'url'        => $row['url'],
			'promote'    => false,
			'reason'     => 'event_promotion_not_authorized_in_this_test',
			'dedupe_key' => hash( 'sha256', $host . '|event|' . $row['id'] ),
			'captions'   => bds_eops_event_captions( $row ),
			'graphic'    => array(
				'generate' => false,
				'brief'    => array(
					'headline' => $row['title'],
					'when'     => $row['start'],
					'places'   => $row['places'],
				),
			),
		);
	}
	return bds_eops_nostore(
		array(
			'plugin'  => BDS_EOPS_VER,
			'promote' => false,
			'items'   => $items,
			'note'    => 'Read only. Do not post these captions during testing.',
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bds_eops_guides( WP_REST_Request $request ) {
	if ( ! bds_eops_is_directory() ) {
		return bds_eops_nostore(
			array(
				'plugin'  => BDS_EOPS_VER,
				'reason'  => 'not_a_directory',
				'guides'  => array(),
				'promote' => false,
			)
		);
	}
	$groups = array();
	foreach ( bds_eops_collect( $request ) as $row ) {
		if ( empty( $row['upcoming'] ) ) {
			continue;
		}
		$place = ! empty( $row['places'][0] ) ? (string) $row['places'][0] : 'unplaced';
		if ( ! isset( $groups[ $place ] ) ) {
			$groups[ $place ] = array();
		}
		if ( count( $groups[ $place ] ) < 8 ) {
			$groups[ $place ][] = $row;
		}
		if ( count( $groups ) >= 5 && '' === sanitize_title( (string) $request->get_param( 'place' ) ) ) {
			break;
		}
	}
	$guides = array();
	foreach ( $groups as $place => $rows ) {
		$guides[] = array(
			'place'    => $place,
			'cadence'  => 'weekly',
			'title'    => 'Upcoming events in ' . str_replace( '-', ' ', $place ),
			'items'    => $rows,
			'generate' => false,
			'promote'  => false,
		);
	}
	return bds_eops_nostore(
		array(
			'plugin'  => BDS_EOPS_VER,
			'guides'  => $guides,
			'promote' => false,
			'note'    => 'A guide lists stored upcoming events. It does not draw a graphic or publish a post.',
		)
	);
}

/**
 * @return WP_REST_Response
 */
function bds_eops_calendar() {
	$zone  = new DateTimeZone( 'America/Cancun' );
	$now   = new DateTime( 'now', $zone );
	$start = clone $now;
	$start->setTime( 0, 0, 0 );
	$end = clone $start;
	$end->modify( '+1 day' );
	$weekday = (int) $now->format( 'N' );
	$query   = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			'no_found_rows'  => true,
			'date_query'     => array(
				array(
					'after'     => $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
					'before'    => $end->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
					'inclusive' => true,
					'column'    => 'post_date_gmt',
				),
			),
			'meta_query'     => array(
				array(
					'key'   => '_bds_editorial_origin',
					'value' => 'make',
				),
			),
		)
	);
	$occupied = count( $query->posts ) > 0;
	$reason   = $weekday >= 6 ? 'weekend' : ( $occupied ? 'local_publication_already_today' : 'local_slot_empty' );
	return bds_eops_nostore(
		array(
			'plugin'                     => BDS_EOPS_VER,
			'timezone'                   => 'America/Cancun',
			'slot'                       => '12:30',
			'weekdays'                   => array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri' ),
			'local_date'                 => $now->format( 'Y-m-d' ),
			'max_per_brand_platform_day' => 1,
			'occupied_today'             => $occupied,
			'reason'                     => $reason,
			'promote'                    => false,
			'mymarky'                    => 'not_called',
			'fs_poster'                  => 'disabled',
			'scope'                      => 'this_site_editorial_posts_only',
			'note'                       => 'This is not the MyMarky calendar. Do not post. Keep the caption until Make confirms that brand and platform have an empty 12:30 slot.',
		)
	);
}

/**
 * @return WP_REST_Response
 */
function bds_eops_fulfillment() {
	return bds_eops_nostore(
		array(
			'plugin'                => BDS_EOPS_VER,
			'product'               => 'AI Business Essentials',
			'price'                 => '29.99',
			'currency'              => 'USD',
			'interval'              => 'month',
			'trial_days'            => 7,
			'card_required'         => true,
			'trial_is_free'         => false,
			'customer_ai_execution' => false,
			'stripe_charge'         => false,
			'inclusions'            => array(
				'health_summary'   => 1,
				'social_drafts'    => 10,
				'local_seo_report' => 1,
				'review_drafts'    => 5,
			),
			'drafts_require_review' => true,
			'usage_meter'           => 'not_enabled',
			'account_isolation'     => 'this response has no customer id and no other account usage',
			'note'                  => 'Product rules only. Execution stays off and no charge was created.',
		)
	);
}

/**
 * Add profile booleans to the existing subject response. No contact values.
 *
 * @param WP_HTTP_Response $result Result.
 * @param WP_REST_Server   $server Server.
 * @param WP_REST_Request  $request Request.
 * @return WP_HTTP_Response
 */
function bds_eops_subject_profile( $result, $server, $request ) {
	unset( $server );
	if ( ! $result instanceof WP_REST_Response || '/bds-editorial/v1/subject' !== $request->get_route() ) {
		return $result;
	}
	$data = $result->get_data();
	if ( ! is_array( $data ) || empty( $data['listing']['id'] ) ) {
		return $result;
	}
	$id       = (int) $data['listing']['id'];
	$website  = bds_eops_text( (string) get_post_meta( $id, '_website', true ) );
	$photo    = '' !== bds_eops_image( $id );
	$whatsapp = '' !== bds_eops_text( (string) get_post_meta( $id, '_whatsapp', true ) ) || '' !== bds_eops_text( (string) get_post_meta( $id, '_bds_whatsapp', true ) );
	$located  = taxonomy_exists( 'at_biz_dir-location' ) && is_array( get_the_terms( $id, 'at_biz_dir-location' ) );
	if ( ! isset( $data['conversion'] ) || ! is_array( $data['conversion'] ) ) {
		$data['conversion'] = array();
	}
	$data['conversion']['has_photo']        = $photo;
	$data['conversion']['has_website']      = '' !== $website;
	$data['conversion']['has_location']     = $located;
	$data['conversion']['has_whatsapp']     = $whatsapp;
	$data['conversion']['profile_complete'] = $photo && '' !== $website && $located;
	$result->set_data( $data );
	return $result;
}

/**
 * @param array<string,mixed> $payload Payload.
 * @return WP_REST_Response
 */
function bds_eops_nostore( $payload ) {
	$response = rest_ensure_response( $payload );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}
