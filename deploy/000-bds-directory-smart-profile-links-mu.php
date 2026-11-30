<?php
/**
 * Plugin Name: BrandDad Directory Smart Profile Links
 * Description: Directory-owned /go/{slug} links and owner controls for one existing Directorist listing.
 * Version: 0.1.0
 *
 * Deploy only to directory.branddad.social/wp-content/mu-plugins/ after the
 * required security gate. This file intentionally does not serve the separate
 * go host and does not create a second account, listing, or affiliate ledger.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_SMART_PROFILE_LINKS_VERSION' ) ) {
	return;
}

define( 'BDS_SMART_PROFILE_LINKS_VERSION', '0.1.0' );
define( 'BDS_SMART_PROFILE_LISTING_TYPE', 'at_biz_dir' );
define( 'BDS_SMART_PROFILE_HOUSE_REF', 'mcdqf8t1iinf' );

add_action( 'template_redirect', 'bds_smart_profile_maybe_redirect', 0 );
add_action( 'admin_post_bds_smart_profile_save_slug', 'bds_smart_profile_save_slug' );
add_action( 'add_meta_boxes', 'bds_smart_profile_add_meta_box' );
add_filter( 'directorist_dashboard_tabs', 'bds_smart_profile_dashboard_tab', 39 );

/**
 * The approved short-link surface is the Directory host only.
 *
 * @return bool
 */
function bds_smart_profile_is_directory_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( trim( (string) $_SERVER['HTTP_HOST'] ) ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	return 'directory.branddad.social' === $host;
}

/**
 * Normalize a proposed public profile slug.
 *
 * @param mixed $raw Untrusted proposed slug.
 * @return string
 */
function bds_smart_profile_normalize_slug( $raw ) {
	$raw  = is_scalar( $raw ) ? (string) $raw : '';
	$slug = strtolower( sanitize_title( $raw ) );
	if ( strlen( $slug ) < 3 || strlen( $slug ) > 40 ) {
		return '';
	}
	if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])$/', $slug ) ) {
		return '';
	}
	$reserved = array(
		'admin', 'api', 'account', 'dashboard', 'directory', 'feed', 'go',
		'help', 'login', 'logout', 'register', 'search', 'support', 'tg',
		'wp-admin', 'wp-json', 'wp-login',
	);
	return in_array( $slug, $reserved, true ) ? '' : $slug;
}

/**
 * @param string $slug Normalized slug.
 * @return string
 */
function bds_smart_profile_slug_index_key( $slug ) {
	return 'bds_sp_slug_' . (string) $slug;
}

/**
 * @param int $listing_id Listing id.
 * @return bool
 */
function bds_smart_profile_is_listing( $listing_id ) {
	return $listing_id > 0 && BDS_SMART_PROFILE_LISTING_TYPE === get_post_type( $listing_id );
}

/**
 * Resource authorization belongs here, not only in the UI.
 *
 * @param int $listing_id Listing id.
 * @return bool
 */
function bds_smart_profile_can_manage( $listing_id ) {
	return is_user_logged_in()
		&& bds_smart_profile_is_listing( (int) $listing_id )
		&& current_user_can( 'edit_post', (int) $listing_id );
}

/**
 * @param mixed $raw Partnero referral identifier or referral URL.
 * @return string
 */
function bds_smart_profile_sanitize_ref( $raw ) {
	$raw = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	if ( preg_match( '#[?&]ref=([a-zA-Z0-9_-]{4,64})(?:&|$)#', $raw, $matches ) ) {
		$raw = $matches[1];
	}
	$raw = strtolower( $raw );
	return preg_match( '/^[a-z0-9_-]{4,64}$/', $raw ) ? $raw : '';
}

/**
 * Read the existing authoritative referral bridge without adding a new ledger.
 *
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_listing_ref( $listing_id ) {
	if ( function_exists( 'bds_vb_listing_ref' ) ) {
		$ref = bds_smart_profile_sanitize_ref( bds_vb_listing_ref( (int) $listing_id ) );
		if ( '' !== $ref ) {
			return $ref;
		}
	}
	$ref = bds_smart_profile_sanitize_ref( get_post_meta( (int) $listing_id, '_bds_partnero_ref', true ) );
	return '' !== $ref ? $ref : BDS_SMART_PROFILE_HOUSE_REF;
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_listing_slug( $listing_id ) {
	$stored = get_post_meta( (int) $listing_id, '_bds_smart_profile_slug', true );
	$slug   = bds_smart_profile_normalize_slug( $stored );
	if ( '' !== $slug ) {
		return $slug;
	}
	return bds_smart_profile_normalize_slug( get_post_field( 'post_name', (int) $listing_id ) );
}

/**
 * Claim a slug with an atomic WordPress option-name index.
 *
 * @param int    $listing_id Listing id.
 * @param string $slug       Normalized slug.
 * @return string saved|unchanged|conflict|failed.
 */
function bds_smart_profile_claim_slug( $listing_id, $slug ) {
	$listing_id = (int) $listing_id;
	$slug       = bds_smart_profile_normalize_slug( $slug );
	if ( ! bds_smart_profile_is_listing( $listing_id ) || '' === $slug ) {
		return 'failed';
	}
	$old = bds_smart_profile_normalize_slug( get_post_meta( $listing_id, '_bds_smart_profile_slug', true ) );
	if ( $old === $slug ) {
		return 'unchanged';
	}
	$canonical_listing = get_page_by_path( $slug, OBJECT, BDS_SMART_PROFILE_LISTING_TYPE );
	if ( $canonical_listing && isset( $canonical_listing->ID ) && $listing_id !== absint( $canonical_listing->ID ) ) {
		return 'conflict';
	}
	$key      = bds_smart_profile_slug_index_key( $slug );
	$owner    = absint( get_option( $key, 0 ) );
	$inserted = false;
	if ( 0 === $owner ) {
		$inserted = add_option( $key, $listing_id, '', false );
		$owner    = $inserted ? $listing_id : absint( get_option( $key, 0 ) );
	}
	if ( $listing_id !== $owner ) {
		return 'conflict';
	}
	$updated = update_post_meta( $listing_id, '_bds_smart_profile_slug', $slug );
	if ( false === $updated && $slug !== get_post_meta( $listing_id, '_bds_smart_profile_slug', true ) ) {
		if ( $inserted ) {
			delete_option( $key );
		}
		return 'failed';
	}
	if ( '' !== $old && $old !== $slug ) {
		$old_key = bds_smart_profile_slug_index_key( $old );
		if ( $listing_id === absint( get_option( $old_key, 0 ) ) ) {
			delete_option( $old_key );
		}
	}
	return 'saved';
}

/**
 * Resolve a public slug to a published Directory listing.
 *
 * @param mixed $raw_slug Untrusted URL segment.
 * @return int
 */
function bds_smart_profile_resolve_listing_id( $raw_slug ) {
	$slug = bds_smart_profile_normalize_slug( $raw_slug );
	if ( '' === $slug ) {
		return 0;
	}
	$listing_id = absint( get_option( bds_smart_profile_slug_index_key( $slug ), 0 ) );
	if ( 0 === $listing_id ) {
		$listing = get_page_by_path( $slug, OBJECT, BDS_SMART_PROFILE_LISTING_TYPE );
		$listing_id = $listing && isset( $listing->ID ) ? absint( $listing->ID ) : 0;
	}
	if ( ! bds_smart_profile_is_listing( $listing_id ) || 'publish' !== get_post_status( $listing_id ) ) {
		return 0;
	}
	return $listing_id;
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_public_url( $listing_id ) {
	$slug = bds_smart_profile_listing_slug( (int) $listing_id );
	if ( '' === $slug ) {
		return '';
	}
	return add_query_arg(
		'ref',
		bds_smart_profile_listing_ref( (int) $listing_id ),
		'https://directory.branddad.social/go/' . rawurlencode( $slug ) . '/'
	);
}

/**
 * Directory-only short redirect. Incoming ref values are deliberately ignored.
 *
 * @return void
 */
function bds_smart_profile_maybe_redirect() {
	if ( is_admin() || ! bds_smart_profile_is_directory_host() ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	if ( ! preg_match( '#^/go/([a-zA-Z0-9-]{3,40})/?$#', $path, $matches ) ) {
		return;
	}
	$listing_id = bds_smart_profile_resolve_listing_id( $matches[1] );
	if ( 0 === $listing_id ) {
		return;
	}
	$target = get_permalink( $listing_id );
	if ( ! is_string( $target ) || '' === $target ) {
		return;
	}
	$target = add_query_arg( 'ref', bds_smart_profile_listing_ref( $listing_id ), $target );
	wp_safe_redirect( $target, 302, 'BrandDad Smart Profile' );
	exit;
}

/**
 * @return void
 */
function bds_smart_profile_save_slug() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'Sign in required.', 'Forbidden', array( 'response' => 403 ) );
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';
	if ( 'POST' !== $method ) {
		wp_die( 'Method not allowed.', 'Method not allowed', array( 'response' => 405 ) );
	}
	$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	check_admin_referer( 'bds_smart_profile_save_slug_' . $listing_id );
	if ( ! bds_smart_profile_can_manage( $listing_id ) ) {
		wp_die( 'This profile is not available.', 'Not found', array( 'response' => 404 ) );
	}
	$raw    = isset( $_POST['profile_slug'] ) ? wp_unslash( $_POST['profile_slug'] ) : '';
	$slug   = bds_smart_profile_normalize_slug( $raw );
	$status = '' === $slug ? 'invalid' : bds_smart_profile_claim_slug( $listing_id, $slug );
	if ( in_array( $status, array( 'saved', 'unchanged' ), true ) ) {
		bds_smart_profile_record_audit( get_current_user_id(), $listing_id, 'slug_saved', $slug );
	}
	$back = wp_get_referer();
	if ( ! is_string( $back ) || '' === $back ) {
		$back = admin_url( 'post.php?post=' . $listing_id . '&action=edit' );
	}
	wp_safe_redirect( add_query_arg( 'bds_profile_status', $status, $back ) );
	exit;
}

/**
 * Store bounded, content-free audit evidence.
 *
 * @param int    $actor_id  User id.
 * @param int    $listing_id Listing id.
 * @param string $action    Action enum.
 * @param string $value     Value used only for a one-way hash.
 * @return void
 */
function bds_smart_profile_record_audit( $actor_id, $listing_id, $action, $value ) {
	$rows = get_option( 'bds_smart_profile_audit_v1', array() );
	$rows = is_array( $rows ) ? $rows : array();
	$rows[] = array(
		'actor_id'  => absint( $actor_id ),
		'listing_id'=> absint( $listing_id ),
		'action'    => sanitize_key( $action ),
		'time'      => time(),
		'value_hash'=> hash( 'sha256', (string) $value ),
	);
	update_option( 'bds_smart_profile_audit_v1', array_slice( $rows, -200 ), false );
}

/**
 * @return void
 */
function bds_smart_profile_add_meta_box() {
	add_meta_box(
		'bds-smart-profile-link',
		'BrandDad profile link',
		'bds_smart_profile_meta_box',
		BDS_SMART_PROFILE_LISTING_TYPE,
		'side',
		'high'
	);
}

/**
 * @param WP_Post $post Listing post.
 * @return void
 */
function bds_smart_profile_meta_box( $post ) {
	if ( ! $post || ! bds_smart_profile_can_manage( (int) $post->ID ) ) {
		echo '<p>This profile is not available.</p>';
		return;
	}
	bds_smart_profile_render_owner_panel( (int) $post->ID );
}

/**
 * @param array<string,mixed> $tabs Directorist tabs.
 * @return array<string,mixed>
 */
function bds_smart_profile_dashboard_tab( $tabs ) {
	$tabs = is_array( $tabs ) ? $tabs : array();
	$tabs['bds_smart_profile'] = array(
		'title'            => 'Profile link',
		'icon'             => 'las la-link',
		'content_callback' => 'bds_smart_profile_dashboard_content',
		'priority'         => 18,
	);
	return $tabs;
}

/**
 * @return void
 */
function bds_smart_profile_dashboard_content() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$listing_ids = get_posts(
		array(
			'post_type'      => BDS_SMART_PROFILE_LISTING_TYPE,
			'author'         => get_current_user_id(),
			'post_status'    => array( 'publish', 'pending', 'draft' ),
			'posts_per_page' => 20,
			'fields'         => 'ids',
		)
	);
	if ( ! is_array( $listing_ids ) || empty( $listing_ids ) ) {
		echo '<p>List or claim a business first. Your profile link stays connected to that listing.</p>';
		return;
	}
	foreach ( $listing_ids as $listing_id ) {
		if ( bds_smart_profile_can_manage( (int) $listing_id ) ) {
			bds_smart_profile_render_owner_panel( (int) $listing_id );
		}
	}
}

/**
 * @param int $listing_id Listing id.
 * @return void
 */
function bds_smart_profile_render_owner_panel( $listing_id ) {
	$slug = bds_smart_profile_listing_slug( $listing_id );
	$url  = bds_smart_profile_public_url( $listing_id );
	echo '<section class="bds-smart-profile-link" data-bds-smart-profile="' . esc_attr( BDS_SMART_PROFILE_LINKS_VERSION ) . '">';
	echo '<h2>Your BrandDad profile link</h2>';
	echo '<p>Use one short link for your Directory profile. Your normal listing and city pages stay unchanged.</p>';
	if ( '' !== $url ) {
		echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></p>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="bds_smart_profile_save_slug">';
	echo '<input type="hidden" name="listing_id" value="' . esc_attr( (string) $listing_id ) . '">';
	wp_nonce_field( 'bds_smart_profile_save_slug_' . $listing_id );
	echo '<label for="bds-smart-profile-slug-' . esc_attr( (string) $listing_id ) . '"><strong>Profile name</strong></label>';
	echo '<input id="bds-smart-profile-slug-' . esc_attr( (string) $listing_id ) . '" type="text" name="profile_slug" value="' . esc_attr( $slug ) . '" minlength="3" maxlength="40" pattern="[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])" required>';
	echo '<p><button type="submit">Save profile link</button></p>';
	echo '<p><small>Affiliate tracking is managed through your BrandDad affiliate settings. No payment or commission record is stored here.</small></p>';
	echo '</form></section>';
}
