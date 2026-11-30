<?php
/**
 * Plugin Name: BrandDad Directory Device Router
 * Description: Private administration and stable public routing for future BrandDad NFC and QR items.
 * Version: 0.1.0
 *
 * Deploy only to directory.branddad.social/wp-content/mu-plugins/ after the
 * required final security gate. This foundation does not sell, encode, ship,
 * or activate third-party hardware.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_DIRECTORY_DEVICE_ROUTER_VERSION' ) ) {
	return;
}

define( 'BDS_DIRECTORY_DEVICE_ROUTER_VERSION', '0.1.0' );
define( 'BDS_DIRECTORY_DEVICE_POST_TYPE', 'bds_nfc_device' );
define( 'BDS_DIRECTORY_DEVICE_LISTING_TYPE', 'at_biz_dir' );

add_action( 'init', 'bds_directory_device_register_type' );
add_action( 'template_redirect', 'bds_directory_device_maybe_redirect', -1 );
add_action( 'admin_menu', 'bds_directory_device_admin_menu' );
add_action( 'admin_post_bds_directory_device_save', 'bds_directory_device_admin_save' );

/** Register a private storage type with no public query or customer editor. */
function bds_directory_device_register_type() {
	register_post_type(
		BDS_DIRECTORY_DEVICE_POST_TYPE,
		array(
			'label'               => 'BrandDad devices',
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'supports'            => array( 'title' ),
		)
	);
}

/** Use the configured home host rather than trusting the request Host header. */
function bds_directory_device_is_directory_site() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return 'directory.branddad.social' === $host;
}

/** @return array<string,string> */
function bds_directory_device_product_types() {
	return array(
		'card'      => 'Business card',
		'tag'       => 'Phone tag',
		'sticker'   => 'Sticker',
		'wristband' => 'Wristband',
		'keychain'  => 'Keychain',
		'stand'     => 'Countertop stand',
		'badge'     => 'Event badge',
	);
}

/** @param mixed $raw Untrusted token. */
function bds_directory_device_normalize_token( $raw ) {
	$token = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	return preg_match( '/^[A-Za-z0-9_-]{32}$/', $token ) ? $token : '';
}

/** @param string $token Normalized public token. */
function bds_directory_device_index_key( $token ) {
	$token = bds_directory_device_normalize_token( $token );
	return '' === $token ? '' : 'bds_device_token_' . hash( 'sha256', $token );
}

/** Generate a 192-bit public routing identifier. */
function bds_directory_device_generate_token() {
	try {
		return rtrim( strtr( base64_encode( random_bytes( 24 ) ), '+/', '-_' ), '=' );
	} catch ( Throwable $error ) {
		return '';
	}
}

/** @param int $listing_id Directorist listing id. */
function bds_directory_device_valid_listing( $listing_id ) {
	$listing_id = absint( $listing_id );
	if ( ! $listing_id || BDS_DIRECTORY_DEVICE_LISTING_TYPE !== get_post_type( $listing_id ) || 'publish' !== get_post_status( $listing_id ) ) {
		return false;
	}
	if ( ! function_exists( 'bds_smart_profile_config' ) || ! function_exists( 'bds_smart_profile_public_url' ) ) {
		return false;
	}
	$config = bds_smart_profile_config( $listing_id );
	return ! empty( $config['enabled'] ) && '' !== bds_smart_profile_public_url( $listing_id );
}

/** @param int $device_id Private device post id. */
function bds_directory_device_is_device( $device_id ) {
	return absint( $device_id ) > 0
		&& BDS_DIRECTORY_DEVICE_POST_TYPE === get_post_type( absint( $device_id ) )
		&& 'private' === get_post_status( absint( $device_id ) );
}

/** @param string $token Normalized token. */
function bds_directory_device_resolve( $token ) {
	$token = bds_directory_device_normalize_token( $token );
	$key   = bds_directory_device_index_key( $token );
	if ( '' === $token || '' === $key ) {
		return 0;
	}
	$device_id = absint( get_option( $key, 0 ) );
	if ( ! bds_directory_device_is_device( $device_id ) ) {
		return 0;
	}
	$stored_hash = (string) get_post_meta( $device_id, '_bds_device_token_hash', true );
	if ( ! hash_equals( hash( 'sha256', $token ), $stored_hash ) || 'yes' !== (string) get_post_meta( $device_id, '_bds_device_active', true ) ) {
		return 0;
	}
	$listing_id = absint( get_post_meta( $device_id, '_bds_device_listing_id', true ) );
	return bds_directory_device_valid_listing( $listing_id ) ? $device_id : 0;
}

/** @param int $device_id Private device post id. */
function bds_directory_device_public_url( $device_id ) {
	if ( ! bds_directory_device_is_device( $device_id ) ) {
		return '';
	}
	$token = bds_directory_device_normalize_token( get_post_meta( $device_id, '_bds_device_token', true ) );
	return '' === $token ? '' : 'https://directory.branddad.social/t/' . rawurlencode( $token ) . '/';
}

/**
 * Append a bounded, content-free device assignment audit row.
 *
 * @param int    $device_id Private device post id.
 * @param string $action    create|reassign|deactivate.
 * @param int    $old_id    Previous listing id.
 * @param int    $new_id    New listing id.
 */
function bds_directory_device_audit( $device_id, $action, $old_id, $new_id ) {
	$allowed = array( 'create', 'reassign', 'deactivate' );
	$action  = sanitize_key( $action );
	if ( ! bds_directory_device_is_device( $device_id ) || ! in_array( $action, $allowed, true ) ) {
		return;
	}
	$rows = get_post_meta( $device_id, '_bds_device_assignment_history_v1', true );
	$rows = is_array( $rows ) ? $rows : array();
	$rows[] = array(
		'actor_id'      => get_current_user_id(),
		'action'        => $action,
		'old_listing_id'=> absint( $old_id ),
		'new_listing_id'=> absint( $new_id ),
		'time'          => time(),
	);
	update_post_meta( $device_id, '_bds_device_assignment_history_v1', array_slice( $rows, -50 ) );
}

/**
 * Create one inactive-by-default private record and atomically claim its token.
 *
 * @param int    $listing_id  Published enabled listing.
 * @param string $product_type Allowlisted type.
 * @return int|WP_Error
 */
function bds_directory_device_create( $listing_id, $product_type ) {
	$listing_id  = absint( $listing_id );
	$product_type = sanitize_key( $product_type );
	if ( ! bds_directory_device_valid_listing( $listing_id ) || ! isset( bds_directory_device_product_types()[ $product_type ] ) ) {
		return new WP_Error( 'invalid_device_request', 'The device assignment is not available.' );
	}
	$device_id = wp_insert_post(
		array(
			'post_type'   => BDS_DIRECTORY_DEVICE_POST_TYPE,
			'post_status' => 'private',
			'post_title'  => 'BrandDad device pending',
		),
		true
	);
	if ( is_wp_error( $device_id ) || ! $device_id ) {
		return new WP_Error( 'device_create_failed', 'The device could not be created.' );
	}
	$token = '';
	for ( $attempt = 0; $attempt < 5; $attempt++ ) {
		$candidate = bds_directory_device_generate_token();
		$key       = bds_directory_device_index_key( $candidate );
		if ( '' !== $candidate && '' !== $key && add_option( $key, absint( $device_id ), '', false ) ) {
			$token = $candidate;
			break;
		}
	}
	if ( '' === $token ) {
		wp_update_post( array( 'ID' => absint( $device_id ), 'post_status' => 'draft', 'post_title' => 'BrandDad device setup failed' ) );
		return new WP_Error( 'device_token_failed', 'The device token could not be created.' );
	}
	wp_update_post( array( 'ID' => absint( $device_id ), 'post_title' => 'BrandDad device ' . substr( $token, -8 ) ) );
	update_post_meta( $device_id, '_bds_device_token', $token );
	update_post_meta( $device_id, '_bds_device_token_hash', hash( 'sha256', $token ) );
	update_post_meta( $device_id, '_bds_device_listing_id', $listing_id );
	update_post_meta( $device_id, '_bds_device_product_type', $product_type );
	update_post_meta( $device_id, '_bds_device_active', 'yes' );
	bds_directory_device_audit( $device_id, 'create', 0, $listing_id );
	return absint( $device_id );
}

/** @param int $device_id Private device post id. @param int $listing_id New listing id. */
function bds_directory_device_reassign( $device_id, $listing_id ) {
	$device_id = absint( $device_id );
	$listing_id = absint( $listing_id );
	if ( ! bds_directory_device_is_device( $device_id ) || ! bds_directory_device_valid_listing( $listing_id ) ) {
		return false;
	}
	$old_id = absint( get_post_meta( $device_id, '_bds_device_listing_id', true ) );
	update_post_meta( $device_id, '_bds_device_listing_id', $listing_id );
	update_post_meta( $device_id, '_bds_device_active', 'yes' );
	bds_directory_device_audit( $device_id, 'reassign', $old_id, $listing_id );
	return true;
}

/** @param int $device_id Private device post id. */
function bds_directory_device_deactivate( $device_id ) {
	$device_id = absint( $device_id );
	if ( ! bds_directory_device_is_device( $device_id ) ) {
		return false;
	}
	$listing_id = absint( get_post_meta( $device_id, '_bds_device_listing_id', true ) );
	update_post_meta( $device_id, '_bds_device_active', 'no' );
	bds_directory_device_audit( $device_id, 'deactivate', $listing_id, 0 );
	return true;
}

/** Record only a bounded monthly aggregate; raw visitor data is not persisted. */
function bds_directory_device_record_tap( $device_id ) {
	$device_id = absint( $device_id );
	if ( ! bds_directory_device_is_device( $device_id ) ) {
		return false;
	}
	$ip        = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( (string) $_SERVER['HTTP_USER_AGENT'], 0, 200 ) : '';
	$visitor   = hash_hmac( 'sha256', $ip . "\n" . $user_agent, wp_salt( 'auth' ) );
	$seen_key  = 'bds_device_seen_' . hash( 'sha256', $device_id . '|' . $visitor );
	if ( get_transient( $seen_key ) ) {
		return false;
	}
	set_transient( $seen_key, 1, 5 * 60 );
	$rate_key = 'bds_device_rate_' . hash( 'sha256', $device_id . '|' . gmdate( 'YmdHi' ) );
	$rate     = absint( get_transient( $rate_key ) );
	if ( $rate >= 120 ) {
		return false;
	}
	set_transient( $rate_key, $rate + 1, 2 * 60 );
	$lock_key = 'bds_device_metric_lock_' . $device_id;
	$now      = time();
	if ( ! add_option( $lock_key, $now, '', false ) ) {
		$locked_at = absint( get_option( $lock_key, 0 ) );
		if ( $locked_at && $locked_at < $now - 10 ) {
			delete_option( $lock_key );
		}
		if ( ! add_option( $lock_key, $now, '', false ) ) {
			return false;
		}
	}
	$metrics = get_post_meta( $device_id, '_bds_device_metrics_v1', true );
	$metrics = is_array( $metrics ) ? $metrics : array();
	$month   = gmdate( 'Y-m' );
	$metrics[ $month ] = absint( $metrics[ $month ] ?? 0 ) + 1;
	ksort( $metrics );
	$saved = false !== update_post_meta( $device_id, '_bds_device_metrics_v1', array_slice( $metrics, -24, null, true ) );
	delete_option( $lock_key );
	return $saved;
}

/** Uniform public failure with no token-existence detail. */
function bds_directory_device_not_found() {
	status_header( 404 );
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow', true );
	header( 'X-Content-Type-Options: nosniff', true );
	echo 'This BrandDad device is not available.';
	exit;
}

/** Resolve a public device URL to its current enabled Smart Profile. */
function bds_directory_device_maybe_redirect() {
	if ( is_admin() || ! bds_directory_device_is_directory_site() ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	if ( ! preg_match( '#^/t/([A-Za-z0-9_-]{32})/?$#', $path, $matches ) ) {
		return;
	}
	$device_id = bds_directory_device_resolve( $matches[1] );
	if ( ! $device_id ) {
		bds_directory_device_not_found();
	}
	$listing_id = absint( get_post_meta( $device_id, '_bds_device_listing_id', true ) );
	$target     = bds_smart_profile_public_url( $listing_id );
	if ( '' === $target ) {
		bds_directory_device_not_found();
	}
	bds_directory_device_record_tap( $device_id );
	wp_safe_redirect( $target, 302, 'BrandDad Device' );
	exit;
}

function bds_directory_device_admin_menu() {
	add_management_page(
		'BrandDad devices',
		'BrandDad devices',
		'manage_options',
		'bds-directory-devices',
		'bds_directory_device_admin_page'
	);
}

/** Process exact allowlisted administrator mutations. */
function bds_directory_device_admin_save() {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		wp_die( 'This resource is not available.', 'Not found', array( 'response' => 404 ) );
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';
	if ( 'POST' !== $method ) {
		wp_die( 'Method not allowed.', 'Method not allowed', array( 'response' => 405 ) );
	}
	if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( $_SERVER['CONTENT_LENGTH'] ) > 4096 ) {
		wp_die( 'Request too large.', 'Request too large', array( 'response' => 413 ) );
	}
	check_admin_referer( 'bds_directory_device_save' );
	$operation  = isset( $_POST['device_operation'] ) ? sanitize_key( wp_unslash( $_POST['device_operation'] ) ) : '';
	$device_id  = isset( $_POST['device_id'] ) ? absint( $_POST['device_id'] ) : 0;
	$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	$type       = isset( $_POST['product_type'] ) ? sanitize_key( wp_unslash( $_POST['product_type'] ) ) : '';
	$status     = 'failed';
	if ( 'create' === $operation ) {
		$result = bds_directory_device_create( $listing_id, $type );
		$status = is_wp_error( $result ) ? 'failed' : 'created';
	} elseif ( 'reassign' === $operation ) {
		$status = bds_directory_device_reassign( $device_id, $listing_id ) ? 'reassigned' : 'failed';
	} elseif ( 'deactivate' === $operation ) {
		$status = bds_directory_device_deactivate( $device_id ) ? 'deactivated' : 'failed';
	}
	wp_safe_redirect( add_query_arg( 'bds_device_status', $status, admin_url( 'tools.php?page=bds-directory-devices' ) ) );
	exit;
}

/** Render an administrator-only registry. */
function bds_directory_device_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$listings = get_posts(
		array(
			'post_type'      => BDS_DIRECTORY_DEVICE_LISTING_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$eligible = array();
	foreach ( is_array( $listings ) ? $listings : array() as $listing ) {
		if ( isset( $listing->ID ) && bds_directory_device_valid_listing( $listing->ID ) ) {
			$eligible[ absint( $listing->ID ) ] = get_the_title( absint( $listing->ID ) );
		}
	}
	echo '<div class="wrap"><h1>BrandDad devices</h1><p>This private registry prepares stable profile URLs for approved NFC or QR items. Hardware remains off sale until supplier and fulfillment acceptance passes.</p>';
	echo '<h2>Create and activate a device</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bds_directory_device_save"><input type="hidden" name="device_operation" value="create">';
	wp_nonce_field( 'bds_directory_device_save' );
	echo '<p><label>Device type <select name="product_type" required>';
	foreach ( bds_directory_device_product_types() as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
	}
	echo '</select></label></p><p><label>Enabled Smart Profile <select name="listing_id" required><option value="">Choose a profile</option>';
	foreach ( $eligible as $listing_id => $title ) {
		echo '<option value="' . esc_attr( (string) $listing_id ) . '">' . esc_html( $title ) . '</option>';
	}
	echo '</select></label></p><p><button class="button button-primary" type="submit">Create device URL</button></p></form>';

	$devices = get_posts(
		array(
			'post_type'      => BDS_DIRECTORY_DEVICE_POST_TYPE,
			'post_status'    => 'private',
			'posts_per_page' => 100,
			'orderby'        => 'ID',
			'order'          => 'DESC',
		)
	);
	echo '<h2>Current devices</h2><table class="widefat striped"><thead><tr><th>Device</th><th>Type</th><th>Profile</th><th>Status</th><th>Stable URL</th><th>Actions</th></tr></thead><tbody>';
	foreach ( is_array( $devices ) ? $devices : array() as $device ) {
		$device_id = absint( $device->ID ?? 0 );
		$listing_id = absint( get_post_meta( $device_id, '_bds_device_listing_id', true ) );
		$type = sanitize_key( get_post_meta( $device_id, '_bds_device_product_type', true ) );
		$active = 'yes' === (string) get_post_meta( $device_id, '_bds_device_active', true );
		$url = bds_directory_device_public_url( $device_id );
		echo '<tr><td>#' . esc_html( (string) $device_id ) . '</td><td>' . esc_html( bds_directory_device_product_types()[ $type ] ?? 'Device' ) . '</td><td>' . esc_html( get_the_title( $listing_id ) ) . '</td><td>' . esc_html( $active ? 'Active' : 'Inactive' ) . '</td><td><code>' . esc_html( $url ) . '</code></td><td>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bds_directory_device_save"><input type="hidden" name="device_operation" value="reassign"><input type="hidden" name="device_id" value="' . esc_attr( (string) $device_id ) . '">';
		wp_nonce_field( 'bds_directory_device_save' );
		echo '<label><span class="screen-reader-text">Reassign device #' . esc_html( (string) $device_id ) . '</span><select name="listing_id" required><option value="">Choose another profile</option>';
		foreach ( $eligible as $eligible_id => $title ) {
			echo '<option value="' . esc_attr( (string) $eligible_id ) . '"' . selected( $listing_id, $eligible_id, false ) . '>' . esc_html( $title ) . '</option>';
		}
		echo '</select></label> <button class="button" type="submit">Assign and activate</button></form>';
		if ( $active ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bds_directory_device_save"><input type="hidden" name="device_operation" value="deactivate"><input type="hidden" name="device_id" value="' . esc_attr( (string) $device_id ) . '">';
			wp_nonce_field( 'bds_directory_device_save' );
			echo '<button class="button" type="submit">Deactivate lost device</button></form>';
		}
		echo '</td></tr>';
	}
	if ( empty( $devices ) ) {
		echo '<tr><td colspan="6">No devices have been created.</td></tr>';
	}
	echo '</tbody></table></div>';
}
