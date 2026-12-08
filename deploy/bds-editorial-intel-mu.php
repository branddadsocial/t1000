<?php
/**
 * Plugin Name: BrandDad Editorial Intelligence
 * Description: Private editorial memory, subject status, and a notification gate for Make. Does not publish, send, or overwrite articles.
 * Version: 1.0.3
 *
 * Auth reuses BrandDad Make Editorial Drafts (bds_ed_permission). Cookie sessions stay rejected.
 * Responses omit email, phone, WhatsApp, prices, and affiliate codes.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_EI_VER' ) ) {
	return;
}
define( 'BDS_EI_VER', '1.0.3' );

add_action( 'init', 'bds_ei_register_type' );
add_action( 'init', 'bds_ei_remove_probe', 30 );
add_action( 'rest_api_init', 'bds_ei_routes' );
add_action( 'wp_head', 'bds_ei_article_schema', 20 );
add_filter( 'the_content', 'bds_ei_listing_features', 22 );

/**
 * Private memory. Not public, not searchable, not in the admin menu.
 */
function bds_ei_register_type() {
	register_post_type(
		'bds_ed_memory',
		array(
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'hierarchical'        => true,
			'supports'            => array( 'title', 'custom-fields' ),
			'capability_type'     => 'post',
		)
	);
}

/**
 * Same application-password gate as the draft route.
 *
 * @return true|WP_Error
 */
function bds_ei_permission() {
	if ( ! function_exists( 'bds_ed_permission' ) ) {
		return new WP_Error( 'bds_ed_auth', 'Application password required.', array( 'status' => 401 ) );
	}
	return bds_ed_permission();
}

/**
 * Routes. Hidden from the REST index.
 */
function bds_ei_routes() {
	$routes = array(
		array( '/subject', WP_REST_Server::READABLE, 'bds_ei_subject' ),
		array( '/history', WP_REST_Server::READABLE, 'bds_ei_history' ),
		array( '/memory', WP_REST_Server::CREATABLE, 'bds_ei_memory' ),
		array( '/import', WP_REST_Server::CREATABLE, 'bds_ei_import' ),
		array( '/notify', WP_REST_Server::CREATABLE, 'bds_ei_notify' ),
		array( '/discover', WP_REST_Server::READABLE, 'bds_ei_discover' ),
		array( '/maintenance', WP_REST_Server::READABLE, 'bds_ei_maintenance' ),
		array( '/seo', WP_REST_Server::READABLE, 'bds_ei_seo' ),
		array( '/readiness', WP_REST_Server::READABLE, 'bds_ei_readiness' ),
	);
	foreach ( $routes as $row ) {
		register_rest_route(
			'bds-editorial/v1',
			$row[0],
			array(
				'methods'             => $row[1],
				'callback'            => $row[2],
				'permission_callback' => 'bds_ei_permission',
				'show_in_index'       => false,
			)
		);
	}
}

/**
 * @param WP_REST_Request $request Request.
 * @param array<int,string> $allowed Allowed keys.
 * @return array<string,mixed>|WP_Error
 */
function bds_ei_json( WP_REST_Request $request, $allowed ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		return new WP_Error( 'bds_ei_type', 'JSON object required.', array( 'status' => 415 ) );
	}
	$extra = array_diff( array_keys( $params ), $allowed );
	if ( $extra ) {
		return new WP_Error( 'bds_ei_invalid', 'Unexpected field.', array( 'status' => 422 ) );
	}
	$out = array();
	foreach ( $allowed as $key ) {
		$out[ $key ] = $params[ $key ] ?? null;
	}
	return $out;
}

/**
 * JSON consent flags must be the boolean value true, never a truthy string.
 *
 * @param mixed $value Raw JSON value.
 * @return bool
 */
function bds_ei_is_true( $value ) {
	return true === $value;
}

/**
 * Website host or public handle. Email addresses are refused.
 *
 * @param mixed $raw Raw key.
 * @return string|WP_Error
 */
function bds_ei_subject_key( $raw ) {
	$key = strtolower( trim( sanitize_text_field( (string) $raw ) ) );
	$key = ltrim( $key, '@' );
	if ( strlen( $key ) < 2 || strlen( $key ) > 120 || is_email( $key ) ) {
		return new WP_Error( 'bds_ei_invalid', 'Use a website or public username.', array( 'status' => 422 ) );
	}
	if ( ! preg_match( '/^[a-z0-9][a-z0-9._:\/-]{1,119}$/', $key ) ) {
		return new WP_Error( 'bds_ei_invalid', 'Use a website or public username.', array( 'status' => 422 ) );
	}
	return $key;
}

/**
 * @param string $key Subject key.
 * @return string
 */
function bds_ei_hash( $key ) {
	return 'sub-' . substr( hash( 'sha256', $key ), 0, 20 );
}

/**
 * @param string $host Host.
 * @return string
 */
function bds_ei_host( $host ) {
	$host = strtolower( (string) $host );
	return preg_replace( '/^www\./', '', $host );
}

/**
 * @param string $url URL.
 * @return string
 */
function bds_ei_url_host( $url ) {
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return '';
	}
	return bds_ei_host( $parts['host'] );
}

/**
 * @return bool
 */
function bds_ei_is_directory() {
	return 'directory.branddad.social' === bds_ei_url_host( home_url( '/' ) );
}

/**
 * @param string $key Subject key.
 * @return WP_Post|null
 */
function bds_ei_find_subject( $key ) {
	$posts = get_posts(
		array(
			'post_type'      => 'bds_ed_memory',
			'post_status'    => 'private',
			'name'           => bds_ei_hash( $key ),
			'post_parent__in'=> array( 0 ),
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	return $posts ? $posts[0] : null;
}

/**
 * @param string $key Subject key.
 * @return WP_Post
 */
function bds_ei_ensure_subject( $key ) {
	$existing = bds_ei_find_subject( $key );
	if ( $existing ) {
		return $existing;
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'bds_ed_memory',
			'post_status' => 'private',
			'post_title'  => $key,
			'post_name'   => bds_ei_hash( $key ),
			'post_parent' => 0,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	update_post_meta( (int) $id, '_bds_ei_opt_out', '0' );
	return get_post( (int) $id );
}

/**
 * Placeholder and reserved hosts are never a business identity.
 *
 * @param string $host Host.
 * @return bool
 */
function bds_ei_reserved_host( $host ) {
	$host = bds_ei_host( $host );
	if ( '' === $host ) {
		return true;
	}
	$suffixes = array( 'example.com', 'example.org', 'example.net', 'example.edu', 'localhost', 'invalid', 'test' );
	foreach ( $suffixes as $suffix ) {
		if ( $host === $suffix || substr( $host, -1 - strlen( $suffix ) ) === '.' . $suffix ) {
			return true;
		}
	}
	return in_array( $host, array( 'test.com', 'domain.com', 'website.com', 'yoursite.com', 'yourdomain.com' ), true );
}

/**
 * Published listings whose website host equals this host. Zero or many means no match.
 *
 * @param string $host Host.
 * @return array{listing:WP_Post|null,reason:string}
 */
function bds_ei_host_matches( $host ) {
	$host = bds_ei_host( $host );
	if ( '' === $host || bds_ei_reserved_host( $host ) ) {
		return array( 'listing' => null, 'reason' => 'reserved_website' );
	}
	if ( ! post_type_exists( 'at_biz_dir' ) && ! post_type_exists( 'atbdp_listing' ) ) {
		return array( 'listing' => null, 'reason' => 'no_exact_website' );
	}
	$q = new WP_Query(
		array(
			'post_type'      => array( 'at_biz_dir', 'atbdp_listing' ),
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'     => '_website',
					'value'   => $host,
					'compare' => 'LIKE',
				),
			),
		)
	);
	$matches = array();
	foreach ( $q->posts as $post ) {
		$site = bds_ei_url_host( (string) get_post_meta( $post->ID, '_website', true ) );
		if ( $site === $host ) {
			$matches[ $post->ID ] = $post;
		}
	}
	if ( 1 === count( $matches ) ) {
		return array( 'listing' => reset( $matches ), 'reason' => 'exact_website_host' );
	}
	if ( count( $matches ) > 1 ) {
		return array( 'listing' => null, 'reason' => 'ambiguous_website' );
	}
	return array( 'listing' => null, 'reason' => 'no_exact_website' );
}

/**
 * Exact website host match against one published listing.
 *
 * @param string $host Host.
 * @return WP_Post|null
 */
function bds_ei_listing_by_host( $host ) {
	$match = bds_ei_host_matches( $host );
	return $match['listing'];
}

/**
 * A listing may be linked only when its website host is this subject and unique.
 *
 * @param string $key Subject key.
 * @param int    $listing_id Listing id.
 * @return WP_Post|WP_Error
 */
function bds_ei_require_listing_subject( $key, $listing_id ) {
	$listing = bds_ei_listing_by_id( $listing_id );
	if ( ! $listing ) {
		return new WP_Error( 'bds_ei_invalid', 'Listing was not found.', array( 'status' => 422 ) );
	}
	$site = bds_ei_url_host( (string) get_post_meta( $listing->ID, '_website', true ) );
	if ( '' === $site || bds_ei_reserved_host( $site ) || bds_ei_host( $key ) !== $site ) {
		return new WP_Error( 'bds_ei_invalid', 'Listing website does not match this subject.', array( 'status' => 422 ) );
	}
	$match = bds_ei_host_matches( $site );
	if ( 'exact_website_host' !== $match['reason'] || ! $match['listing'] || (int) $match['listing']->ID !== (int) $listing->ID ) {
		return new WP_Error( 'bds_ei_invalid', 'Listing website is not a unique match for this subject.', array( 'status' => 422 ) );
	}
	return $listing;
}

/**
 * Exact public-handle match. A placeholder website cannot identify the business.
 *
 * @param string $handle Public handle.
 * @return array{listing:WP_Post|null,reason:string}
 */
function bds_ei_handle_matches( $handle ) {
	$handle = strtolower( ltrim( trim( $handle ), '@' ) );
	if ( strlen( $handle ) < 3 ) {
		return array( 'listing' => null, 'reason' => 'no_exact_handle' );
	}
	$keys = array( '_instagram', '_facebook', '_tiktok', '_linkedin', '_x', '_twitter', '_youtube' );
	$matches = array();
	foreach ( $keys as $meta_key ) {
		$q = new WP_Query(
			array(
				'post_type'      => array( 'at_biz_dir', 'atbdp_listing' ),
				'post_status'    => 'publish',
				'posts_per_page' => 10,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => $meta_key,
						'value'   => $handle,
						'compare' => 'LIKE',
					),
				),
			)
		);
		foreach ( $q->posts as $post ) {
			$raw = strtolower( (string) get_post_meta( $post->ID, $meta_key, true ) );
			$raw = rtrim( $raw, '/' );
			$tail = ltrim( basename( $raw ), '@' );
			if ( $tail === $handle || $raw === $handle ) {
				$matches[ $post->ID ] = $post;
			}
		}
	}
	if ( 1 !== count( $matches ) ) {
		return array( 'listing' => null, 'reason' => count( $matches ) > 1 ? 'ambiguous_handle' : 'no_exact_handle' );
	}
	$listing = reset( $matches );
	$site    = bds_ei_url_host( (string) get_post_meta( $listing->ID, '_website', true ) );
	if ( '' === $site || bds_ei_reserved_host( $site ) ) {
		return array( 'listing' => null, 'reason' => 'placeholder_listing' );
	}
	return array( 'listing' => $listing, 'reason' => 'exact_handle' );
}

/**
 * @param string $handle Public handle.
 * @return WP_Post|null
 */
function bds_ei_listing_by_handle( $handle ) {
	$match = bds_ei_handle_matches( $handle );
	return $match['listing'];
}

/**
 * @param int $id Listing id.
 * @return WP_Post|null
 */
function bds_ei_listing_by_id( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return null;
	}
	if ( ! in_array( $post->post_type, array( 'at_biz_dir', 'atbdp_listing' ), true ) ) {
		return null;
	}
	return $post;
}

/**
 * @param WP_Post $listing Listing.
 * @param string  $tax Taxonomy.
 * @return array<int,string>
 */
function bds_ei_terms( $listing, $tax ) {
	$terms = get_the_terms( $listing, $tax );
	if ( ! is_array( $terms ) ) {
		return array();
	}
	$names = array();
	foreach ( $terms as $term ) {
		$names[] = $term->name;
		if ( count( $names ) >= 8 ) {
			break;
		}
	}
	return $names;
}

/**
 * Stored rating only. No live Google call and no review text.
 *
 * @param int $id Listing id.
 * @return array<string,string>|null
 */
function bds_ei_stored_rating( $id ) {
	$rating = get_post_meta( $id, 'gbp_rating', true );
	$count  = get_post_meta( $id, 'gbp_reviews', true );
	if ( '' === (string) $rating && '' === (string) $count ) {
		$rating = get_post_meta( $id, '_gbp_rating', true );
		$count  = get_post_meta( $id, '_gbp_reviews', true );
	}
	if ( ! is_numeric( $rating ) || ! is_numeric( $count ) ) {
		return null;
	}
	return array(
		'rating'       => (string) $rating,
		'review_count' => (string) absint( $count ),
		'source'       => 'stored_listing_meta',
	);
}

/**
 * @param int $user_id User id.
 * @return array<string,bool>
 */
function bds_ei_customer_flags( $user_id ) {
	$flags = array(
		'affiliate_joined'   => false,
		'purchased_services' => false,
		'trial_activated'    => false,
	);
	if ( $user_id < 1 ) {
		return $flags;
	}
	$ref = get_user_meta( $user_id, '_bds_partnero_ref', true );
	$flags['affiliate_joined'] = is_string( $ref ) && '' !== $ref;
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return $flags;
	}
	$orders = wc_get_orders(
		array(
			'customer_id' => $user_id,
			'limit'       => 15,
			'status'      => array( 'completed', 'processing' ),
			'return'      => 'objects',
		)
	);
	foreach ( $orders as $order ) {
		if ( (float) $order->get_total() > 0 ) {
			$flags['purchased_services'] = true;
		}
		foreach ( $order->get_items() as $item ) {
			$product_id = (int) $item->get_product_id();
			$trial_days = (int) get_post_meta( $product_id, 'wps_sfw_subscription_free_trial_number', true );
			if ( $trial_days > 0 ) {
				$flags['trial_activated'] = true;
			}
		}
	}
	return $flags;
}

/**
 * @param string       $key Subject key.
 * @param WP_Post|null $listing Listing.
 * @param string       $keyword Keyword.
 * @param string       $reason Identity reason.
 * @return array<string,mixed>
 */
function bds_ei_subject_payload( $key, $listing, $keyword, $reason = 'no_listing' ) {
	$canonical_key = $key;
	if ( $listing ) {
		$listing_host = bds_ei_url_host( (string) get_post_meta( $listing->ID, '_website', true ) );
		if ( '' !== $listing_host && ! bds_ei_reserved_host( $listing_host ) ) {
			$canonical_key = $listing_host;
		}
	}
	$memory   = bds_ei_find_subject( $key );
	if ( $canonical_key !== $key ) {
		$canonical_memory = bds_ei_find_subject( $canonical_key );
		if ( $canonical_memory ) {
			$memory = $canonical_memory;
		}
	}
	$claimed  = 0;
	$listing_out = null;
	if ( $listing ) {
		$claimed     = (int) get_post_meta( $listing->ID, '_bds_claimed_by', true );
		$listing_out = array(
			'id'         => (int) $listing->ID,
			'title'      => get_the_title( $listing ),
			'url'        => get_permalink( $listing ),
			'claimed'    => $claimed > 0,
			'categories' => bds_ei_terms( $listing, 'at_biz_dir-category' ),
			'places'     => bds_ei_terms( $listing, 'at_biz_dir-location' ),
			'google'     => bds_ei_stored_rating( $listing->ID ),
		);
	}
	$flags    = bds_ei_customer_flags( $claimed );
	$feature  = $memory ? (string) get_post_meta( $memory->ID, '_bds_ei_first_feature_gmt', true ) : '';
	$after    = false;
	if ( $claimed > 0 && '' !== $feature ) {
		$user = get_userdata( $claimed );
		$after = $user && strtotime( $user->user_registered ) > strtotime( $feature );
	}
	$contacted = $memory && '' !== (string) get_post_meta( $memory->ID, '_bds_ei_last_contact_gmt', true );
	$opt_out   = $memory && '1' === (string) get_post_meta( $memory->ID, '_bds_ei_opt_out', true );
	return array(
		'subject_id' => bds_ei_hash( $canonical_key ),
		'subject'    => $canonical_key,
		'found'   => (bool) ( $listing || $memory ),
		'identity' => array(
			'reliable' => (bool) $listing,
			'reason'   => (string) $reason,
		),
		'listing' => $listing_out,
		'conversion' => array(
			'has_directory_listing'    => (bool) $listing,
			'listing_claimed'          => $claimed > 0,
			'registered_after_featured'=> $after,
			'affiliate_joined'         => $flags['affiliate_joined'],
			'purchased_services'       => $flags['purchased_services'],
			'trial_activated'          => $flags['trial_activated'],
			'previously_contacted'     => $contacted,
			'opted_out'                => $opt_out,
		),
		'duplicates'    => bds_ei_duplicates( $keyword ),
		'history_count' => $memory ? bds_ei_child_count( $memory->ID ) : 0,
		'plugin'        => BDS_EI_VER,
	);
}

/**
 * @param string $keyword Keyword.
 * @return array<int,array<string,mixed>>
 */
function bds_ei_duplicates( $keyword ) {
	$keyword = sanitize_text_field( $keyword );
	if ( strlen( $keyword ) < 3 ) {
		return array();
	}
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $keyword ) . '%';
	$ids  = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND (post_title LIKE %s OR post_name LIKE %s) ORDER BY post_date DESC LIMIT 8",
			$like,
			$like
		)
	);
	$rows = array();
	foreach ( $ids as $id ) {
		$post = get_post( (int) $id );
		if ( ! $post ) {
			continue;
		}
		$rows[] = array(
			'id'     => (int) $post->ID,
			'slug'   => $post->post_name,
			'status' => $post->post_status,
			'title'  => $post->post_title,
		);
	}
	return $rows;
}

/**
 * @param int $parent Parent id.
 * @return int
 */
function bds_ei_child_count( $parent ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'bds_ed_memory',
			'post_status'    => 'private',
			'post_parent'    => $parent,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return (int) $q->found_posts;
}

/**
 * GET /subject
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_ei_subject( WP_REST_Request $request ) {
	$website = (string) $request->get_param( 'website' );
	$handle  = (string) $request->get_param( 'username' );
	$profile = absint( $request->get_param( 'profile_id' ) );
	$key_raw = (string) $request->get_param( 'subject' );
	$listing = null;
	$key     = '';
	$reason  = 'no_listing';
	if ( '' !== $website ) {
		$host = bds_ei_url_host( esc_url_raw( $website ) );
		if ( '' === $host ) {
			return new WP_Error( 'bds_ei_invalid', 'Website must include a host.', array( 'status' => 422 ) );
		}
		$key    = bds_ei_subject_key( $host );
		$match  = bds_ei_host_matches( $host );
		$listing = $match['listing'];
		$reason  = $match['reason'];
	} elseif ( '' !== $handle ) {
		$key = bds_ei_subject_key( $handle );
		if ( ! is_wp_error( $key ) ) {
			$match   = bds_ei_handle_matches( $key );
			$listing = $match['listing'];
			$reason  = $match['reason'];
		}
	} elseif ( $profile > 0 ) {
		$listing = bds_ei_listing_by_id( $profile );
		$key     = $listing ? bds_ei_subject_key( 'listing-' . $listing->ID ) : bds_ei_subject_key( 'listing-' . $profile );
		$reason  = 'no_listing';
		if ( $listing ) {
			$site = bds_ei_url_host( (string) get_post_meta( $listing->ID, '_website', true ) );
			$match = bds_ei_host_matches( $site );
			if ( 'exact_website_host' === $match['reason'] && $match['listing'] && (int) $match['listing']->ID === (int) $listing->ID ) {
				$reason = 'explicit_profile_id';
			} else {
				$listing = null;
				$reason  = ( '' === $site || bds_ei_reserved_host( $site ) ) ? 'placeholder_listing' : 'ambiguous_website';
			}
		}
	} elseif ( '' !== $key_raw ) {
		$key    = bds_ei_subject_key( $key_raw );
		$reason = 'subject_only';
	} else {
		return new WP_Error( 'bds_ei_invalid', 'Provide a website, username, profile_id, or subject.', array( 'status' => 422 ) );
	}
	if ( is_wp_error( $key ) ) {
		return $key;
	}
	$keyword = (string) $request->get_param( 'keyword' );
	return rest_ensure_response( bds_ei_subject_payload( $key, $listing, $keyword, $reason ) );
}

/**
 * GET /history
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_ei_history( WP_REST_Request $request ) {
	$key = bds_ei_subject_key( (string) $request->get_param( 'subject' ) );
	if ( is_wp_error( $key ) ) {
		return $key;
	}
	$parent = bds_ei_find_subject( $key );
	$scope  = bds_ei_history_scope();
	if ( ! $parent ) {
		return rest_ensure_response( array_merge( $scope, array( 'found' => false, 'subject' => $key, 'items' => array() ) ) );
	}
	$q = new WP_Query(
		array(
			'post_type'      => 'bds_ed_memory',
			'post_status'    => 'private',
			'post_parent'    => $parent->ID,
			'posts_per_page' => 20,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);
	$items = array();
	foreach ( $q->posts as $post ) {
		$items[] = array(
			'topic'    => $post->post_title,
			'slug'     => (string) get_post_meta( $post->ID, '_bds_ei_slug', true ),
			'post_id'  => (int) get_post_meta( $post->ID, '_bds_ei_post_id', true ),
			'category' => (string) get_post_meta( $post->ID, '_bds_ei_category', true ),
			'place'    => (string) get_post_meta( $post->ID, '_bds_ei_place', true ),
			'kind'     => (string) get_post_meta( $post->ID, '_bds_ei_kind', true ),
			'date_gmt' => get_post_time( 'c', true, $post ),
		);
	}
	return rest_ensure_response( array_merge( $scope, array( 'found' => true, 'subject' => $key, 'items' => $items ) ) );
}

/**
 * Each site keeps its own memory. Make merges the peer history with this site's history.
 *
 * @return array<string,string>
 */
function bds_ei_history_scope() {
	$site = bds_ei_url_host( home_url( '/' ) );
	$peer = ( 'directory.branddad.social' === $site )
		? 'https://branddad.social/wp-json/bds-editorial/v1/history'
		: 'https://directory.branddad.social/wp-json/bds-editorial/v1/history';
	return array(
		'storage'      => 'independent',
		'site'         => $site,
		'peer_history' => $peer,
	);
}

/**
 * POST /memory
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_ei_memory( WP_REST_Request $request ) {
	$body = bds_ei_json( $request, array( 'subject', 'topic', 'slug', 'keyword', 'category', 'place', 'kind', 'listing_id', 'opt_out' ) );
	if ( is_wp_error( $body ) ) {
		return $body;
	}
	$key = bds_ei_subject_key( $body['subject'] );
	if ( is_wp_error( $key ) ) {
		return $key;
	}
	$topic = sanitize_text_field( (string) $body['topic'] );
	$slug  = sanitize_title( (string) $body['slug'] );
	if ( strlen( $topic ) < 4 || strlen( $topic ) > 180 || '' === $slug ) {
		return new WP_Error( 'bds_ei_invalid', 'Topic and slug are required.', array( 'status' => 422 ) );
	}
	$listing_id = absint( $body['listing_id'] );
	if ( $listing_id ) {
		$linked = bds_ei_require_listing_subject( $key, $listing_id );
		if ( is_wp_error( $linked ) ) {
			return $linked;
		}
		$canonical_host = bds_ei_url_host( (string) get_post_meta( $linked->ID, '_website', true ) );
		$canonical_key  = bds_ei_subject_key( $canonical_host );
		if ( is_wp_error( $canonical_key ) ) {
			return $canonical_key;
		}
		$key = $canonical_key;
	}
	$kind = sanitize_key( (string) $body['kind'] );
	if ( ! in_array( $kind, array( 'article', 'follow_up', 'editors_choice' ), true ) ) {
		$kind = 'article';
	}
	$parent = bds_ei_ensure_subject( $key );
	if ( is_wp_error( $parent ) || ! $parent ) {
		return new WP_Error( 'bds_ei_write', 'Memory was not saved.', array( 'status' => 500 ) );
	}
	if ( null !== $body['opt_out'] ) {
		update_post_meta( $parent->ID, '_bds_ei_opt_out', $body['opt_out'] ? '1' : '0' );
	}
	$existing = get_posts(
		array(
			'post_type'      => 'bds_ed_memory',
			'post_status'    => 'private',
			'post_parent'    => $parent->ID,
			'name'           => $slug,
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	if ( $existing ) {
		return rest_ensure_response(
			array(
				'created' => false,
				'id'      => (int) $existing[0]->ID,
				'subject' => $key,
				'slug'    => $slug,
			)
		);
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'bds_ed_memory',
			'post_status' => 'private',
			'post_title'  => $topic,
			'post_name'   => $slug,
			'post_parent' => $parent->ID,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'bds_ei_write', 'Memory was not saved.', array( 'status' => 500 ) );
	}
	update_post_meta( $id, '_bds_ei_slug', $slug );
	update_post_meta( $id, '_bds_ei_keyword', sanitize_text_field( (string) $body['keyword'] ) );
	update_post_meta( $id, '_bds_ei_category', sanitize_text_field( (string) $body['category'] ) );
	update_post_meta( $id, '_bds_ei_place', sanitize_text_field( (string) $body['place'] ) );
	update_post_meta( $id, '_bds_ei_kind', $kind );
	if ( $listing_id ) {
		update_post_meta( $id, '_bds_ei_listing_id', $listing_id );
	}
	if ( '' === (string) get_post_meta( $parent->ID, '_bds_ei_first_feature_gmt', true ) ) {
		update_post_meta( $parent->ID, '_bds_ei_first_feature_gmt', gmdate( 'c' ) );
	}
	return new WP_REST_Response(
		array(
			'created' => true,
			'id'      => (int) $id,
			'subject' => $key,
			'slug'    => $slug,
			'kind'    => $kind,
			'storage' => 'independent',
			'site'    => bds_ei_url_host( home_url( '/' ) ),
		),
		201
	);
}

/**
 * POST /import indexes an existing post. It does not change that post's content or status.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_ei_import( WP_REST_Request $request ) {
	$body = bds_ei_json( $request, array( 'subject', 'post_id', 'listing_id' ) );
	if ( is_wp_error( $body ) ) {
		return $body;
	}
	$key = bds_ei_subject_key( $body['subject'] );
	if ( is_wp_error( $key ) ) {
		return $key;
	}
	$post = get_post( absint( $body['post_id'] ) );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || ! current_user_can( 'read_post', $post->ID ) ) {
		return new WP_Error( 'bds_ei_invalid', 'That article was not found on this site.', array( 'status' => 422 ) );
	}
	$listing_id = absint( $body['listing_id'] );
	if ( $listing_id ) {
		$linked = bds_ei_require_listing_subject( $key, $listing_id );
		if ( is_wp_error( $linked ) ) {
			return $linked;
		}
		$canonical_host = bds_ei_url_host( (string) get_post_meta( $linked->ID, '_website', true ) );
		$canonical_key  = bds_ei_subject_key( $canonical_host );
		if ( is_wp_error( $canonical_key ) ) {
			return $canonical_key;
		}
		$key = $canonical_key;
	}
	$parent = bds_ei_ensure_subject( $key );
	if ( is_wp_error( $parent ) || ! $parent ) {
		return new WP_Error( 'bds_ei_write', 'Memory was not saved.', array( 'status' => 500 ) );
	}
	$slug = $post->post_name ? $post->post_name : 'post-' . $post->ID;
	$existing = get_posts(
		array(
			'post_type'      => 'bds_ed_memory',
			'post_status'    => 'private',
			'post_parent'    => $parent->ID,
			'meta_key'       => '_bds_ei_post_id',
			'meta_value'     => (string) $post->ID,
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	if ( $existing ) {
		return rest_ensure_response( array( 'created' => false, 'id' => (int) $existing[0]->ID, 'post_id' => (int) $post->ID ) );
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'bds_ed_memory',
			'post_status' => 'private',
			'post_title'  => get_the_title( $post ),
			'post_name'   => $slug,
			'post_parent' => $parent->ID,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'bds_ei_write', 'Memory was not saved.', array( 'status' => 500 ) );
	}
	update_post_meta( $id, '_bds_ei_slug', $slug );
	update_post_meta( $id, '_bds_ei_post_id', (int) $post->ID );
	update_post_meta( $id, '_bds_ei_kind', 'import' );
	if ( 'publish' === $post->post_status && $listing_id ) {
		update_post_meta( $id, '_bds_ei_listing_id', $listing_id );
		update_post_meta( $post->ID, '_bds_ei_listing_id', $listing_id );
	}
	if ( '' === (string) get_post_meta( $parent->ID, '_bds_ei_first_feature_gmt', true ) ) {
		update_post_meta( $parent->ID, '_bds_ei_first_feature_gmt', get_post_time( 'c', true, $post ) );
	}
	return new WP_REST_Response( array( 'created' => true, 'id' => (int) $id, 'post_id' => (int) $post->ID, 'status' => $post->post_status ), 201 );
}

/**
 * POST /notify decides. It does not send.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_ei_notify( WP_REST_Request $request ) {
	$body = bds_ei_json( $request, array( 'subject', 'article_url', 'consent', 'editors_choice', 'channel', 'record_sent' ) );
	if ( is_wp_error( $body ) ) {
		return $body;
	}
	$key = bds_ei_subject_key( $body['subject'] );
	if ( is_wp_error( $key ) ) {
		return $key;
	}
	$url  = esc_url_raw( (string) $body['article_url'] );
	$host = bds_ei_url_host( $url );
	$mine = bds_ei_url_host( home_url( '/' ) );
	if ( '' === $host || $host !== $mine || 0 !== strpos( $url, 'https://' ) ) {
		return new WP_Error( 'bds_ei_invalid', 'Article URL must be an https URL on this site.', array( 'status' => 422 ) );
	}
	$channel = sanitize_key( (string) $body['channel'] );
	if ( 'dmchamp' !== $channel ) {
		return new WP_Error( 'bds_ei_invalid', 'Channel must be dmchamp.', array( 'status' => 422 ) );
	}
	$parent = bds_ei_find_subject( $key );
	$reason = 'ready';
	if ( bds_ei_reserved_host( $key ) ) {
		$reason = 'reserved_website';
	} elseif ( ! empty( $body['editors_choice'] ) ) {
		$reason = 'editors_choice_needs_approval';
	} elseif ( ! bds_ei_is_true( $body['consent'] ) ) {
		$reason = 'no_consent';
	} elseif ( $parent && '1' === (string) get_post_meta( $parent->ID, '_bds_ei_opt_out', true ) ) {
		$reason = 'opted_out';
	} else {
		$last = $parent ? (string) get_post_meta( $parent->ID, '_bds_ei_last_contact_gmt', true ) : '';
		if ( '' !== $last && strtotime( $last ) > time() - ( 30 * DAY_IN_SECONDS ) ) {
			$reason = 'already_contacted';
		}
	}
	$ready = 'ready' === $reason;
	if ( $ready && bds_ei_is_true( $body['record_sent'] ) ) {
		$parent = bds_ei_ensure_subject( $key );
		if ( ! is_wp_error( $parent ) && $parent ) {
			update_post_meta( $parent->ID, '_bds_ei_last_contact_gmt', gmdate( 'c' ) );
			$reason = 'recorded';
		}
	}
	return rest_ensure_response(
		array(
			'status'      => $ready ? 'ready' : 'held',
			'send'        => false,
			'reason'      => $ready ? ( bds_ei_is_true( $body['record_sent'] ) ? 'recorded' : 'prepared_not_sent' ) : $reason,
			'subject'     => $key,
			'article_url' => $url,
			'channel'     => 'dmchamp',
			'note'        => 'This route does not message anyone. Make may hand a ready result to the existing DMChamp module.',
		)
	);
}

/**
 * Category slugs that exist on this Directory for a requested word.
 *
 * @param string $category Requested category.
 * @return array<int,string>
 */
function bds_ei_category_slugs( $category ) {
	$category = sanitize_title( $category );
	if ( '' === $category ) {
		return array();
	}
	$aliases = array(
		'restaurant'   => array( 'restaurants' ),
		'cafe'         => array( 'cafes-coffee', 'coffee-shops', 'cafes-coffee-shops' ),
		'coffee'       => array( 'coffee-shops', 'cafes-coffee', 'cafes-coffee-shops' ),
		'coffee-shop'  => array( 'coffee-shops', 'cafes-coffee-shops', 'cafes-coffee' ),
		'coffee-shops' => array( 'coffee-shops', 'cafes-coffee-shops', 'cafes-coffee' ),
		'gym'          => array( 'gyms' ),
		'nightclub'    => array( 'night-clubs' ),
		'nightclubs'   => array( 'night-clubs' ),
		'night-club'   => array( 'night-clubs' ),
		'influencer'   => array( 'creators-influencers' ),
		'influencers'  => array( 'creators-influencers' ),
		'creator'      => array( 'creators-influencers' ),
		'creators'     => array( 'creators-influencers' ),
	);
	$slugs = array( $category );
	if ( isset( $aliases[ $category ] ) ) {
		$slugs = array_merge( $slugs, $aliases[ $category ] );
	}
	if ( in_array( $category, array( 'event', 'events' ), true ) ) {
		$found = get_terms(
			array(
				'taxonomy'   => 'at_biz_dir-category',
				'hide_empty' => true,
				'name__like' => 'Event',
				'number'     => 5,
			)
		);
		if ( is_array( $found ) ) {
			foreach ( $found as $term ) {
				$slugs[] = $term->slug;
			}
		}
	}
	$live = array();
	foreach ( array_values( array_unique( $slugs ) ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'at_biz_dir-category' );
		if ( $term && ! is_wp_error( $term ) ) {
			$live[] = $slug;
		}
	}
	return $live;
}

/**
 * Deletes the example.com probe rows created while testing this plugin.
 */
function bds_ei_remove_probe() {
	if ( get_option( 'bds_ei_probe_removed' ) ) {
		return;
	}
	$posts   = get_posts(
		array(
			'post_type'      => 'bds_ed_memory',
			'post_status'    => 'private',
			'name'           => 'probe-example-com',
			'posts_per_page' => 5,
		)
	);
	$parents = array();
	foreach ( $posts as $post ) {
		if ( 'Probe memory example' !== $post->post_title ) {
			continue;
		}
		$parents[] = (int) $post->post_parent;
		wp_delete_post( $post->ID, true );
	}
	foreach ( array_unique( $parents ) as $parent_id ) {
		$parent = get_post( $parent_id );
		if ( ! $parent || 'bds_ed_memory' !== $parent->post_type || 'example.com' !== $parent->post_title ) {
			continue;
		}
		$kids = get_posts(
			array(
				'post_type'      => 'bds_ed_memory',
				'post_status'    => 'private',
				'post_parent'    => $parent_id,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! $kids ) {
			wp_delete_post( $parent_id, true );
		}
	}
	update_option( 'bds_ei_probe_removed', '1', false );
}

/**
 * GET /discover searches listings already on this Directory. It does not crawl the web.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_ei_discover( WP_REST_Request $request ) {
	if ( ! bds_ei_is_directory() ) {
		return rest_ensure_response( array( 'results' => array(), 'reason' => 'not_a_directory' ) );
	}
	$category = sanitize_title( (string) $request->get_param( 'category' ) );
	$place    = sanitize_title( (string) $request->get_param( 'place' ) );
	$slugs    = bds_ei_category_slugs( $category );
	$tax      = array();
	if ( '' !== $category ) {
		if ( ! $slugs ) {
			return rest_ensure_response(
				array(
					'results'    => array(),
					'reason'     => 'no_matching_category',
					'categories' => array(),
				)
			);
		}
		$tax[] = array(
			'taxonomy' => 'at_biz_dir-category',
			'field'    => 'slug',
			'terms'    => $slugs,
			'operator' => 'IN',
		);
	}
	if ( '' !== $place ) {
		$tax[] = array(
			'taxonomy' => 'at_biz_dir-location',
			'field'    => 'slug',
			'terms'    => $place,
		);
	}
	if ( ! $tax ) {
		return new WP_Error( 'bds_ei_invalid', 'Provide a category or place slug.', array( 'status' => 422 ) );
	}
	$q = new WP_Query(
		array(
			'post_type'      => array( 'at_biz_dir', 'atbdp_listing' ),
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'no_found_rows'  => true,
			'tax_query'      => $tax,
		)
	);
	$rows = array();
	foreach ( $q->posts as $post ) {
		$rows[] = array(
			'id'         => (int) $post->ID,
			'title'      => get_the_title( $post ),
			'url'        => get_permalink( $post ),
			'categories' => bds_ei_terms( $post, 'at_biz_dir-category' ),
			'places'     => bds_ei_terms( $post, 'at_biz_dir-location' ),
		);
	}
	return rest_ensure_response(
		array(
			'results'    => $rows,
			'categories' => $slugs,
		)
	);
}

/**
 * GET /maintenance lists old published editorial posts. It does not edit them.
 *
 * @return WP_REST_Response
 */
function bds_ei_maintenance() {
	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'no_found_rows'  => true,
			'date_query'     => array(
				array(
					'before' => gmdate( 'Y-m-d', time() - ( 90 * DAY_IN_SECONDS ) ),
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
	$rows = array();
	foreach ( $q->posts as $post ) {
		$published = get_post_time( 'U', true, $post );
		$rows[]    = array(
			'id'        => (int) $post->ID,
			'slug'      => $post->post_name,
			'url'       => get_permalink( $post ),
			'age_days'  => (int) floor( ( time() - (int) $published ) / DAY_IN_SECONDS ),
			'signal'    => 'age_only',
		);
	}
	return rest_ensure_response( array( 'items' => $rows, 'note' => 'Age is not a ranking or decay score. Nothing was changed.' ) );
}

/**
 * GET /seo reports software that is installed. It does not call Google.
 *
 * @return WP_REST_Response
 */
function bds_ei_seo() {
	$sitemap = home_url( '/wp-sitemap.xml' );
	if ( defined( 'WPSEO_VERSION' ) ) {
		$sitemap = home_url( '/sitemap_index.xml' );
	}
	return rest_ensure_response(
		array(
			'yoast'              => defined( 'WPSEO_VERSION' ),
			'rank_math'          => defined( 'RANK_MATH_VERSION' ),
			'sitemap'            => $sitemap,
			'article_schema'     => true,
			'google_search_console' => 'use_the_make_connection',
			'warpindex'          => 'external_subscription',
			'ranklytics'         => 'external_subscription',
			'rankings'           => null,
			'note'               => 'This route does not promise indexing or rankings.',
		)
	);
}

/**
 * GET /readiness reports whether keys exist. It does not return them or spend credits.
 *
 * @return WP_REST_Response
 */
function bds_ei_readiness() {
	$stripe = get_option( 'woocommerce_stripe_settings' );
	$stripe = is_array( $stripe ) ? $stripe : array();
	$secret = isset( $stripe['webhook_secret'] ) ? (string) $stripe['webhook_secret'] : '';
	$fw     = defined( 'BDS_FORMWISE_EXECUTION_KEY' ) ? (string) BDS_FORMWISE_EXECUTION_KEY : '';
	$flag   = defined( 'BDS_AI_ENTITLEMENTS_ENABLED' ) && true === BDS_AI_ENTITLEMENTS_ENABLED;
	return rest_ensure_response(
		array(
			'editorial'                 => defined( 'BDS_ED_VER' ) ? BDS_ED_VER : '',
			'intelligence'              => BDS_EI_VER,
			'formwise_key_present'      => strlen( $fw ) > 20 && 0 === strpos( $fw, 'fw_live_' ),
			'formwise_entitlements_on'  => $flag,
			'stripe_webhook_present'    => strlen( $secret ) > 8,
			'stripe_testmode'           => isset( $stripe['testmode'] ) && 'yes' === $stripe['testmode'],
			'customer_ai_execution'     => false,
		)
	);
}

/**
 * JSON-LD for posts a person already published from the editorial queue.
 */
function bds_ei_article_schema() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post = get_post();
	if ( ! $post || 'publish' !== $post->post_status || 'make' !== (string) get_post_meta( $post->ID, '_bds_editorial_origin', true ) ) {
		return;
	}
	$image = get_the_post_thumbnail_url( $post, 'full' );
	$data  = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'NewsArticle',
		'headline'         => get_the_title( $post ),
		'datePublished'    => get_post_time( 'c', true, $post ),
		'dateModified'     => get_post_modified_time( 'c', true, $post ),
		'mainEntityOfPage' => get_permalink( $post ),
		'description'      => wp_strip_all_tags( get_the_excerpt( $post ) ),
		'author'           => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
		),
		'publisher'        => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
		),
	);
	if ( is_string( $image ) && '' !== $image ) {
		$data['image'] = array( $image );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
}

/**
 * Published article links on a Directory listing that was explicitly linked.
 *
 * @param string $content Content.
 * @return string
 */
function bds_ei_listing_features( $content ) {
	if ( ! bds_ei_is_directory() || ! is_singular( array( 'at_biz_dir', 'atbdp_listing' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$listing_id = get_the_ID();
	$q          = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'   => '_bds_ei_listing_id',
					'value' => (string) $listing_id,
				),
			),
		)
	);
	if ( ! $q->posts ) {
		return $content;
	}
	$html = '<section class="bds-ei-featured"><h2>Featured in</h2><ul>';
	foreach ( $q->posts as $post ) {
		$html .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></li>';
	}
	$html .= '</ul></section>';
	return $content . $html;
}
