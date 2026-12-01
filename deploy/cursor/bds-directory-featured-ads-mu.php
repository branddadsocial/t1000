<?php
/**
 * Plugin Name: BrandDad Directory Featured Ads
 * Description: Placement inventory, complimentary trials, partnership grants, and fair rotation. Paid reservations stay inactive until WooCommerce confirms payment. No automatic charges.
 * Version: 0.2.55
 * Author: BrandDad
 *
 * Deploy: wp-content/mu-plugins/bds-directory-featured-ads-mu.php
 * Secure design:
 * - Humans use WordPress cookies. Admin grants need manage_options + nonce.
 * - Public featured inquiry: nonce, honeypot, 5/hour hashed IP, allowlisted level, length-capped text. No URL fetch, no file upload, no card data. Price is never taken from POST.
 * - Paid activation still requires Woo is_paid() plus an allowlisted SKU. listing_id is an int on a published at_biz_dir. Client-supplied totals are ignored.
 * - Empty-lane CTA and /featured-advertising/ do not charge. Virtual path is an exact allowlist.
 * - GET listing is digits-only then a published at_biz_dir check. Fail closed to empty. Value is escaped into the form. No outbound fetch.
 * - GET lane is an allowlisted key (local|regional|national|global). Unknown values do not preselect.
 * - Featured checkout requires a signed-in customer to select a published listing
 *   they own. The server revalidates ownership and capacity at cart/checkout, and
 *   writes the listing id to the order item. The product SKU remains authoritative
 *   for the lane and price; duplicate paid-status events remain idempotent.
 * - Gift marketplace/sell pages and Gift cards menu items are members only.
 *   Guests are told discounted gift cards are a member benefit and 302 to
 *   `/sign-in/?redirect_to=` the gift URL. Identity is the Directory WordPress
 *   user cookie. No new login, no secrets, no BrandDad charge.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/bds-directory-featured-ads-lib.php';

const BDS_FEAT_OPTION = 'bds_directory_featured_grants_v1';
const BDS_FEAT_AUDIT  = 'bds_directory_featured_audit_v1';
const BDS_FEAT_SWITCH = 'bds_directory_featured_enabled';

function bds_feat_is_directory() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return 'directory.branddad.social' === $host;
}

function bds_feat_grants() {
	$grants = get_option( BDS_FEAT_OPTION, array() );
	return is_array( $grants ) ? $grants : array();
}

function bds_feat_save_grants( array $grants ) {
	update_option( BDS_FEAT_OPTION, $grants, false );
}

function bds_feat_audit( $action, $grant_id, array $extra = array() ) {
	$log   = get_option( BDS_FEAT_AUDIT, array() );
	$log   = is_array( $log ) ? $log : array();
	$log[] = array(
		'time'     => gmdate( 'c' ),
		'user_id'  => get_current_user_id(),
		'action'   => sanitize_key( $action ),
		'grant_id' => sanitize_text_field( (string) $grant_id ),
		'extra'    => array_map( 'sanitize_text_field', array_map( 'strval', $extra ) ),
	);
	if ( count( $log ) > 500 ) {
		$log = array_slice( $log, -500 );
	}
	update_option( BDS_FEAT_AUDIT, $log, false );
}

function bds_feat_expire_grant( array $grant ) {
	if ( empty( $grant['ends'] ) || 'active' !== ( $grant['status'] ?? '' ) ) {
		return $grant;
	}
	if ( strtotime( (string) $grant['ends'] ) < time() ) {
		$grant['status'] = 'expired';
	}
	return $grant;
}

function bds_feat_listing_card( array $grant ) {
	$grant   = bds_feat_expire_grant( $grant );
	$listing = (int) ( $grant['listing_id'] ?? 0 );
	$post    = $listing > 0 ? get_post( $listing ) : null;
	return array(
		'id'          => (string) ( $grant['id'] ?? '' ),
		'kind'        => (string) ( $grant['kind'] ?? '' ),
		'level'       => (string) ( $grant['level'] ?? '' ),
		'active'      => 'active' === ( $grant['status'] ?? '' ) && '1' === (string) get_option( BDS_FEAT_SWITCH, '1' ),
		'country'     => (string) ( $grant['country'] ?? '' ),
		'lat'         => isset( $grant['lat'] ) && '' !== $grant['lat'] ? (float) $grant['lat'] : null,
		'lng'         => isset( $grant['lng'] ) && '' !== $grant['lng'] ? (float) $grant['lng'] : null,
		'radius_km'   => isset( $grant['radius_km'] ) && '' !== $grant['radius_km'] ? (float) $grant['radius_km'] : null,
		'impressions' => (int) ( $grant['impressions'] ?? 0 ),
		'title'       => $post instanceof WP_Post ? get_the_title( $post ) : '',
		'url'         => $post instanceof WP_Post ? get_permalink( $post ) : '',
	);
}

function bds_feat_viewer_from_request() {
	$country = isset( $_GET['bds_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['bds_country'] ) ) ) : '';
	$lat     = null;
	$lng     = null;
	if ( isset( $_GET['bds_lat'], $_GET['bds_lng'] ) ) {
		$lat = (float) wp_unslash( $_GET['bds_lat'] );
		$lng = (float) wp_unslash( $_GET['bds_lng'] );
		if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			$lat = null;
			$lng = null;
		}
	}
	return array(
		'country' => preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '',
		'lat'     => $lat,
		'lng'     => $lng,
	);
}

function bds_feat_sign_token( $grant_id ) {
	$exp     = time() + 15 * MINUTE_IN_SECONDS;
	$payload = $grant_id . '|' . $exp;
	return $payload . '|' . hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
}

function bds_feat_token_ok( $token, $grant_id ) {
	$parts = explode( '|', (string) $token );
	if ( 3 !== count( $parts ) || ! hash_equals( (string) $grant_id, $parts[0] ) ) {
		return false;
	}
	if ( (int) $parts[1] < time() ) {
		return false;
	}
	$payload = $parts[0] . '|' . $parts[1];
	return hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), $parts[2] );
}

function bds_feat_sign_event_token( $grant_id, $type, $event_id ) {
	$exp     = time() + 15 * MINUTE_IN_SECONDS;
	$payload = $grant_id . '|' . $type . '|' . $event_id . '|' . $exp;
	return $payload . '|' . hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
}

function bds_feat_event_token_ok( $token, $grant_id, $type, $event_id ) {
	$parts = explode( '|', (string) $token );
	if ( 5 !== count( $parts ) ) {
		return false;
	}
	if ( ! hash_equals( (string) $grant_id, $parts[0] ) || ! hash_equals( (string) $type, $parts[1] ) || ! hash_equals( (string) $event_id, $parts[2] ) ) {
		return false;
	}
	if ( (int) $parts[3] < time() ) {
		return false;
	}
	$payload = $parts[0] . '|' . $parts[1] . '|' . $parts[2] . '|' . $parts[3];
	return hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), $parts[4] );
}

function bds_feat_render_lane( $title, $level, array $viewer, $title_es = '' ) {
	$levels = bds_feat_levels();
	$cap    = (int) $levels[ $level ]['cap'];
	$cards  = array();
	$sw     = function_exists( 'bds_lang_swap_attrs' );
	foreach ( bds_feat_grants() as $grant ) {
		if ( $level !== ( $grant['level'] ?? '' ) ) {
			continue;
		}
		$cards[] = bds_feat_listing_card( $grant );
	}
	$picked = bds_feat_select( $cards, $viewer, $cap );
	$html   = '<section class="bds-feat-lane"><h2' . ( $sw && '' !== $title_es ? bds_lang_swap_attrs( $title, $title_es ) : '' ) . '>' . esc_html( $title ) . '</h2>';
	if ( empty( $picked['shown'] ) ) {
		$copy = bds_feat_empty_copy( $level );
		$buy  = esc_url( home_url( '/featured-advertising/' ) );
		if ( function_exists( 'bds_lang_pair' ) ) {
			$html .= bds_lang_pair( 'No featured businesses are showing here yet.', 'Aún no hay negocios destacados aquí.' );
		} else {
			$html .= '<p>' . esc_html__( 'No featured businesses are showing here yet.', 'branddad' ) . '</p>';
		}
		if ( '' !== $copy['price'] ) {
			$en = sprintf( '%1$s is $%2$s per month after the listing is claimed. Request a placement — checkout opens only when that product is already for sale.', $copy['label'], $copy['price'] );
			$es = sprintf( '%1$s es $%2$s al mes después de reclamar el listado. Pida un espacio — el checkout abre solo si ese producto ya está a la venta.', $copy['label'], $copy['price'] );
			if ( function_exists( 'bds_lang_pair' ) ) {
				$html .= bds_lang_pair( $en, $es );
			} else {
				$html .= '<p>' . esc_html( $en ) . '</p>';
			}
		}
		$html .= '<a class="bds-feat-buy" href="' . $buy . '"' . ( $sw ? bds_lang_swap_attrs( $copy['cta'], 'Salir destacado' ) : '' ) . '>' . esc_html( $copy['cta'] ) . '</a></section>';
		return $html;
	}
	$html .= '<div class="bds-feat-grid">';
	foreach ( $picked['shown'] as $card ) {
		if ( '' === $card['url'] || '' === $card['title'] ) {
			continue;
		}
		$disclosure = bds_feat_public_disclosure( $card['kind'] );
		$seen_id    = 'i' . substr( hash( 'sha256', $card['id'] . '|' . wp_rand() ), 0, 16 );
		$click_id   = 'c' . substr( $seen_id, 1 );
		$html      .= '<article class="bds-feat-card" data-grant="' . esc_attr( $card['id'] ) . '" data-seen="' . esc_attr( $seen_id ) . '" data-seen-token="' . esc_attr( bds_feat_sign_event_token( $card['id'], 'impression', $seen_id ) ) . '" data-click="' . esc_attr( $click_id ) . '" data-click-token="' . esc_attr( bds_feat_sign_event_token( $card['id'], 'click', $click_id ) ) . '"><h3><a href="' . esc_url( $card['url'] ) . '">' . esc_html( $card['title'] ) . '</a></h3>';
		if ( '' !== $disclosure ) {
			$html .= '<p class="bds-feat-sponsored">' . esc_html( $disclosure ) . '</p>';
		}
		$html .= '</article>';
	}
	$html .= '</div></section>';
	return $html;
}

function bds_feat_shortcode() {
	if ( ! bds_feat_is_directory() ) {
		return '';
	}
	$viewer = bds_feat_viewer_from_request();
	return bds_feat_render_lane( __( 'Featured Worldwide', 'branddad' ), 'global', $viewer, 'Destacados en todo el mundo' )
		. bds_feat_render_lane( __( 'Featured Near You', 'branddad' ), 'local', $viewer, 'Destacados cerca de usted' );
}
add_shortcode( 'bds_featured_lanes', 'bds_feat_shortcode' );

function bds_feat_print_home_lanes() {
	if ( ! bds_feat_is_directory() || ! is_front_page() ) {
		return;
	}
	echo '<div id="bds-featured-lanes" class="bds-feat-home">' . bds_feat_shortcode() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_footer', 'bds_feat_print_home_lanes', 20 );

function bds_feat_listing_eligible_for_trial( $listing_id ) {
	$listing_id = (int) $listing_id;
	$post       = get_post( $listing_id );
	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
		return array( 'ok' => false, 'reason' => 'listing_missing' );
	}
	$claimed  = (int) get_post_meta( $listing_id, '_bds_claimed_by', true ) > 0;
	$verified = '1' === (string) get_post_meta( $listing_id, '_bds_verified', true );
	$used     = '1' === (string) get_post_meta( $listing_id, '_bds_feat_trial_used', true );
	$active   = false;
	foreach ( bds_feat_grants() as $grant ) {
		if ( (int) ( $grant['listing_id'] ?? 0 ) === $listing_id && 'active' === ( $grant['status'] ?? '' ) ) {
			$active = true;
		}
	}
	return bds_feat_trial_decision(
		array(
			'verified'     => $verified,
			'claimed'      => $claimed,
			'trial_used'   => $used,
			'grant_active' => $active,
		)
	);
}

function bds_feat_order_is_paid( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return false;
	}
	$order = wc_get_order( (int) $order_id );
	return $order && method_exists( $order, 'is_paid' ) && $order->is_paid();
}

function bds_feat_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$levels = bds_feat_levels();
	echo '<div class="wrap"><h1>Directory featured placements</h1>';
	echo '<p>Paid placements stay off until WooCommerce reports the order paid. Trials do not collect a payment method.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bds_feat_grant' );
	echo '<input type="hidden" name="action" value="bds_feat_grant" />';
	echo '<p><label>Listing ID <input name="listing_id" type="number" min="1" required /></label></p>';
	echo '<p><label>Kind <select name="kind"><option value="trial">14-day local trial</option><option value="partnership">Partnership</option><option value="paid">Paid reservation</option></select></label></p>';
	echo '<p><label>Level <select name="level">';
	foreach ( $levels as $key => $level ) {
		echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $level['label'] . ' $' . $level['price'] ) . '</option>';
	}
	echo '</select></label></p>';
	echo '<p><label>Days <input name="days" type="number" min="1" max="3650" value="14" /></label></p>';
	echo '<p><label>Country <input name="country" maxlength="2" /></label></p>';
	echo '<p><label>Latitude <input name="lat" type="text" inputmode="decimal" /></label></p>';
	echo '<p><label>Longitude <input name="lng" type="text" inputmode="decimal" /></label></p>';
	echo '<p><label>Order ID for paid <input name="order_id" type="number" min="1" /></label></p>';
	echo '<p><label>Private note <input name="notes" maxlength="240" /></label></p>';
	submit_button( 'Save placement' );
	echo '</form><h2>Current grants</h2><ul>';
	foreach ( bds_feat_grants() as $grant ) {
		$grant = bds_feat_expire_grant( $grant );
		echo '<li>' . esc_html( ( $grant['id'] ?? '' ) . ' listing ' . ( $grant['listing_id'] ?? '' ) . ' ' . ( $grant['kind'] ?? '' ) . ' ' . ( $grant['level'] ?? '' ) . ' ' . ( $grant['status'] ?? '' ) ) . '</li>';
	}
	echo '</ul>';
	echo '<h2>Change a placement</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bds_feat_status' );
	echo '<input type="hidden" name="action" value="bds_feat_status" />';
	echo '<p><label>Grant ID <input name="grant_id" required /></label></p>';
	echo '<p><label>Status <select name="status"><option value="paused">Pause</option><option value="active">Resume</option><option value="revoked">Revoke</option></select></label></p>';
	submit_button( 'Update placement' );
	echo '</form></div>';
}

function bds_feat_admin_menu() {
	if ( ! bds_feat_is_directory() ) {
		return;
	}
	add_management_page( 'Featured placements', 'Featured placements', 'manage_options', 'bds-featured', 'bds_feat_admin_page' );
}
add_action( 'admin_menu', 'bds_feat_admin_menu' );

function bds_feat_handle_grant() {
	if ( ! current_user_can( 'manage_options' ) || ! bds_feat_is_directory() ) {
		wp_die( esc_html__( 'You cannot change placements.', 'branddad' ), 403 );
	}
	check_admin_referer( 'bds_feat_grant' );
	$levels     = bds_feat_levels();
	$kind       = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
	$level      = isset( $_POST['level'] ) ? sanitize_key( wp_unslash( $_POST['level'] ) ) : '';
	$listing_id = isset( $_POST['listing_id'] ) ? (int) $_POST['listing_id'] : 0;
	$days       = isset( $_POST['days'] ) ? (int) $_POST['days'] : 14;
	$country    = isset( $_POST['country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country'] ) ) ) : '';
	$notes      = isset( $_POST['notes'] ) ? sanitize_text_field( wp_unslash( $_POST['notes'] ) ) : '';
	$order_id   = isset( $_POST['order_id'] ) ? (int) $_POST['order_id'] : 0;
	if ( ! isset( $levels[ $level ] ) || ! in_array( $kind, array( 'trial', 'partnership', 'paid' ), true ) || $listing_id <= 0 ) {
		wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=invalid' ) );
		exit;
	}
	$status = 'active';
	if ( 'paid' === $kind ) {
		$status = bds_feat_order_is_paid( $order_id ) ? 'active' : 'pending_payment';
	}
	if ( 'trial' === $kind ) {
		$decision = bds_feat_listing_eligible_for_trial( $listing_id );
		if ( empty( $decision['ok'] ) ) {
			wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=' . rawurlencode( (string) $decision['reason'] ) ) );
			exit;
		}
		$level = 'local';
		$days  = 14;
		update_post_meta( $listing_id, '_bds_feat_trial_used', '1' );
	}
	if ( ! bds_feat_has_capacity( bds_feat_grants(), $level ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=capacity' ) );
		exit;
	}
	$lat_raw = isset( $_POST['lat'] ) ? trim( (string) wp_unslash( $_POST['lat'] ) ) : '';
	$lng_raw = isset( $_POST['lng'] ) ? trim( (string) wp_unslash( $_POST['lng'] ) ) : '';
	$lat     = is_numeric( $lat_raw ) ? (float) $lat_raw : null;
	$lng     = is_numeric( $lng_raw ) ? (float) $lng_raw : null;
	if ( null !== $lat && ( $lat < -90 || $lat > 90 ) ) {
		$lat = null;
	}
	if ( null !== $lng && ( $lng < -180 || $lng > 180 ) ) {
		$lng = null;
	}
	$grant = array(
		'id'         => 'g_' . wp_generate_password( 12, false, false ),
		'listing_id' => $listing_id,
		'kind'       => $kind,
		'level'      => $level,
		'status'     => $status,
		'starts'     => gmdate( 'c' ),
		'ends'       => $days > 0 ? gmdate( 'c', time() + $days * DAY_IN_SECONDS ) : '',
		'country'    => preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '',
		'lat'        => $lat,
		'lng'        => $lng,
		'notes'      => $notes,
		'order_id'   => $order_id,
		'actor'      => get_current_user_id(),
	);
	$grants   = bds_feat_grants();
	$grants[] = $grant;
	bds_feat_save_grants( $grants );
	bds_feat_audit( 'create', $grant['id'], array( 'kind' => $kind, 'status' => $status ) );
	wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=saved' ) );
	exit;
}
add_action( 'admin_post_bds_feat_grant', 'bds_feat_handle_grant' );

function bds_feat_handle_status() {
	if ( ! current_user_can( 'manage_options' ) || ! bds_feat_is_directory() ) {
		wp_die( esc_html__( 'You cannot change placements.', 'branddad' ), 403 );
	}
	check_admin_referer( 'bds_feat_status' );
	$grant_id = isset( $_POST['grant_id'] ) ? sanitize_text_field( wp_unslash( $_POST['grant_id'] ) ) : '';
	$status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( ! in_array( $status, array( 'active', 'paused', 'revoked' ), true ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=invalid' ) );
		exit;
	}
	$grants = bds_feat_grants();
	$found  = false;
	foreach ( $grants as $index => $grant ) {
		if ( (string) ( $grant['id'] ?? '' ) !== $grant_id ) {
			continue;
		}
		if ( 'active' === $status && 'paid' === ( $grant['kind'] ?? '' ) && ! bds_feat_order_is_paid( (int) ( $grant['order_id'] ?? 0 ) ) ) {
			wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=payment_unconfirmed' ) );
			exit;
		}
		$grants[ $index ]['status'] = $status;
		$found                      = true;
		break;
	}
	if ( ! $found ) {
		wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=missing' ) );
		exit;
	}
	bds_feat_save_grants( $grants );
	bds_feat_audit( 'status', $grant_id, array( 'status' => $status ) );
	wp_safe_redirect( admin_url( 'tools.php?page=bds-featured&bds_feat=saved' ) );
	exit;
}
add_action( 'admin_post_bds_feat_status', 'bds_feat_handle_status' );

function bds_feat_handle_event() {
	if ( ! bds_feat_is_directory() ) {
		status_header( 404 );
		exit;
	}
	$grant_id = isset( $_POST['grant_id'] ) ? sanitize_text_field( wp_unslash( $_POST['grant_id'] ) ) : '';
	$token    = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$type     = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	$event_id = isset( $_POST['event_id'] ) ? sanitize_text_field( wp_unslash( $_POST['event_id'] ) ) : '';
	if ( ! bds_feat_event_token_ok( $token, $grant_id, $type, $event_id ) ) {
		status_header( 403 );
		exit;
	}
	$grants = bds_feat_grants();
	foreach ( $grants as $index => $grant ) {
		if ( (string) ( $grant['id'] ?? '' ) !== $grant_id ) {
			continue;
		}
		$result = bds_feat_apply_event(
			$grant,
			array(
				'type'     => $type,
				'event_id' => $event_id,
			)
		);
		if ( empty( $result['ok'] ) ) {
			status_header( 409 );
			exit;
		}
		$grants[ $index ] = $result['grant'];
		bds_feat_save_grants( $grants );
		bds_feat_audit( 'event', $grant_id, array( 'type' => $type ) );
		status_header( 204 );
		exit;
	}
	status_header( 404 );
	exit;
}
add_action( 'admin_post_bds_feat_event', 'bds_feat_handle_event' );
add_action( 'admin_post_nopriv_bds_feat_event', 'bds_feat_handle_event' );

function bds_feat_event_script() {
	if ( ! bds_feat_is_directory() || ! is_front_page() ) {
		return;
	}
	$endpoint = admin_url( 'admin-post.php' );
	echo '<script id="bds-feat-events">document.querySelectorAll(".bds-feat-card").forEach(function(card){function send(type){var body=new URLSearchParams();body.set("action","bds_feat_event");body.set("grant_id",card.dataset.grant||"");body.set("type",type);if(type==="click"){body.set("token",card.dataset.clickToken||"");body.set("event_id",card.dataset.click||"");}else{body.set("token",card.dataset.seenToken||"");body.set("event_id",card.dataset.seen||"");}if(navigator.sendBeacon){navigator.sendBeacon(' . wp_json_encode( $endpoint ) . ',body);}else{fetch(' . wp_json_encode( $endpoint ) . ',{method:"POST",body:body,credentials:"same-origin",keepalive:true});}}send("impression");var link=card.querySelector("a");if(link){link.addEventListener("click",function(){send("click");});}});</script>';
}
add_action( 'wp_footer', 'bds_feat_event_script', 30 );

function bds_feat_styles() {
	if ( ! bds_feat_is_directory() ) {
		return;
	}
	$css = <<<'CSS'
<style id="bds-feat-css">
.bds-feat-home,.bds-feat-buy-page{max-width:1180px;margin:0 auto;padding:28px 20px 56px;color:#10243a;box-sizing:border-box}.bds-featured-page .bds-nav-fix-wallet{display:none!important}.bds-feat-hero{position:relative;overflow:hidden;padding:clamp(28px,5vw,60px);border-radius:28px;background:linear-gradient(135deg,#071a33 0%,#0a3d79 58%,#0668d8 100%);box-shadow:0 22px 60px rgba(7,26,51,.18);color:#fff}.bds-feat-hero:after{content:"";position:absolute;right:-80px;bottom:-110px;width:300px;height:300px;border:52px solid rgba(255,255,255,.08);border-radius:50%}.bds-feat-hero>*{position:relative;z-index:1}.bds-feat-hero__eyebrow{display:inline-flex;align-items:center;min-height:32px;padding:0 12px;border:1px solid rgba(255,255,255,.3);border-radius:999px;background:rgba(255,255,255,.1);font-size:.82rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}.bds-feat-hero h1{max-width:780px;margin:18px 0 14px;color:#fff;font-size:clamp(2rem,5vw,4rem);line-height:1.02;letter-spacing:-.035em}.bds-feat-hero__lead{max-width:760px;margin:0;color:#eaf3ff;font-size:clamp(1.05rem,2vw,1.3rem);line-height:1.65}.bds-feat-trust{display:flex;flex-wrap:wrap;gap:10px 20px;margin:24px 0 0;padding:0;list-style:none;color:#fff;font-weight:700}.bds-feat-trust li:before{content:"✓";margin-right:8px;color:#8dd5ff}.bds-feat-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:26px}.bds-feat-actions .bds-feat-buy{margin:0}.bds-feat-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:26px 0 42px}.bds-feat-step{display:grid;grid-template-columns:44px 1fr;gap:14px;align-items:start;padding:20px;border:1px solid #dbe7f4;border-radius:18px;background:#fff;box-shadow:0 10px 30px rgba(16,36,58,.07)}.bds-feat-step__number{display:grid;width:44px;height:44px;place-items:center;border-radius:14px;background:#eaf4ff;color:#0668d8;font-size:1.1rem;font-weight:900}.bds-feat-step h2{margin:2px 0 6px;font-size:1.05rem}.bds-feat-step p{margin:0;color:#526579;line-height:1.55}.bds-feat-section-head{max-width:760px;margin:0 auto 24px;text-align:center}.bds-feat-section-head h2{margin:0 0 10px;font-size:clamp(1.7rem,3vw,2.5rem);letter-spacing:-.025em}.bds-feat-section-head p{margin:0;color:#526579;font-size:1.05rem;line-height:1.65}.bds-feat-listing-note{margin:0 0 24px;padding:15px 18px;border:1px solid #bcd9f8;border-radius:14px;background:#f1f8ff;color:#173b61;font-weight:700}.bds-feat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin:0 0 44px}.bds-feat-lane{display:flex;min-width:0;flex-direction:column;margin:0;padding:24px;border:1px solid #dbe7f4;border-radius:22px;background:#fff;box-shadow:0 12px 34px rgba(16,36,58,.08)}.bds-feat-lane--highlight{border:2px solid #0668d8;box-shadow:0 16px 42px rgba(6,104,216,.16)}.bds-feat-plan-badge{display:inline-flex;align-self:flex-start;min-height:28px;align-items:center;margin:0 0 12px;padding:0 10px;border-radius:999px;background:#eaf4ff;color:#0658b6;font-size:.76rem;font-weight:900;letter-spacing:.04em;text-transform:uppercase}.bds-feat-lane h3{margin:0;font-size:1.25rem}.bds-feat-price{display:flex;align-items:baseline;gap:5px;margin:12px 0 4px;color:#071a33}.bds-feat-price strong{font-size:2.25rem;line-height:1}.bds-feat-price span{color:#64768a;font-size:.95rem}.bds-feat-scope{min-height:72px;margin:12px 0;color:#526579;line-height:1.55}.bds-feat-benefits{margin:8px 0 22px;padding:0;list-style:none}.bds-feat-benefits li{position:relative;margin:10px 0;padding-left:23px;color:#2d4156;line-height:1.45}.bds-feat-benefits li:before{content:"✓";position:absolute;left:0;color:#0668d8;font-weight:900}.bds-feat-lane .bds-feat-buy{width:100%;margin:auto 0 0;box-sizing:border-box}.bds-feat-buy,.bds-feat-buy-page a.bds-feat-buy{display:inline-flex;align-items:center;justify-content:center;min-height:48px;margin:8px 8px 0 0;padding:0 18px;border:0;border-radius:12px;background:#0668d8;color:#fff;font-weight:850;text-decoration:none;cursor:pointer;box-shadow:none}.bds-feat-buy:hover{background:#0559ba;color:#fff}.bds-feat-buy--quiet,.bds-feat-buy-page a.bds-feat-buy--quiet{background:#fff;color:#0b3564;border:1px solid #b9cde2}.bds-feat-buy--quiet:hover{background:#edf6ff;color:#0b3564}.bds-feat-request{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:32px;padding:clamp(24px,4vw,42px);border:1px solid #dbe7f4;border-radius:24px;background:#f7fbff}.bds-feat-request h2{margin:0 0 10px;font-size:clamp(1.5rem,3vw,2rem)}.bds-feat-request__copy p{color:#526579;line-height:1.65}.bds-feat-request__copy ul{margin:20px 0 0;padding-left:20px;color:#2d4156;line-height:1.7}.bds-feat-request form{display:grid;grid-template-columns:1fr 1fr;gap:14px}.bds-feat-request form p{display:flex;max-width:none;flex-direction:column;gap:6px;margin:0}.bds-feat-request form p:nth-of-type(1),.bds-feat-request form p:nth-of-type(2),.bds-feat-request form p:nth-of-type(5),.bds-feat-request form p:nth-of-type(6){grid-column:1/-1}.bds-feat-request label span{font-weight:800}.bds-feat-buy-page input,.bds-feat-buy-page select,.bds-feat-buy-page textarea,.bds-feat-product-listing select{width:100%;min-height:48px;padding:10px 12px;border:1px solid #b9cde2;border-radius:10px;background:#fff;color:#10243a;box-sizing:border-box}.bds-feat-buy-page textarea{min-height:112px;resize:vertical}.bds-feat-faq{margin:42px auto 0;max-width:900px}.bds-feat-faq h2{text-align:center}.bds-feat-faq details{margin:12px 0;border:1px solid #dbe7f4;border-radius:14px;background:#fff}.bds-feat-faq summary{padding:18px 20px;font-weight:850;cursor:pointer}.bds-feat-faq details p{margin:0;padding:0 20px 20px;color:#526579;line-height:1.65}.bds-feat-product-listing{margin:16px 0;padding:18px;border:1px solid #bcd9f8;border-radius:14px;background:#f1f8ff}.bds-feat-product-listing label{display:flex;flex-direction:column;gap:8px;font-weight:850}.bds-feat-product-listing p{margin:0 0 12px;color:#526579}.bds-feat-product-listing__actions{display:flex;flex-wrap:wrap;gap:8px}.bds-feat-product-listing__actions .button{margin:0}.bds-feat-hp{position:absolute!important;left:-9999px!important;width:1px!important;height:1px!important;overflow:hidden!important}.bds-feat-status{margin:0 0 22px;padding:15px 18px;border:1px solid #91d8ae;border-radius:14px;background:#effcf4;color:#14532d;font-weight:800}#bds-feat-claim-ctas,#bds-feat-listing-ctas,#bds-feat-plans-ctas,#bds-feat-door-ctas{margin:24px auto;padding:20px;border:1px solid #dbe5ef;border-radius:16px;background:#fff;max-width:1100px;color:#0b172a}.bds-feat-buy:focus-visible,.bds-feat-buy-page a:focus-visible,#bds-feat-door-ctas a:focus-visible,.bds-feat-buy-page input:focus-visible,.bds-feat-buy-page select:focus-visible,.bds-feat-buy-page textarea:focus-visible{outline:3px solid #65b4ff;outline-offset:3px}body:not(.logged-in) a[href^="https://directory.branddad.social/gift-card-marketplace"],body:not(.logged-in) a[href^="/gift-card-marketplace"],body:not(.logged-in) a[href^="https://directory.branddad.social/sell-gift-card"],body:not(.logged-in) a[href^="/sell-gift-card"],body:not(.logged-in) #bds-gift-save-copy{display:none!important}.bds-gift-member-perk{max-width:1100px;margin:16px auto;padding:16px 20px;border:1px solid #dbe5ef;border-radius:16px;background:#fff;color:#0b172a}.bds-gift-member-perk a{display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:10px;background:#0668d8;color:#fff;font-weight:800;text-decoration:none}.bds-gift-member-perk a:focus-visible{outline:3px solid #0668d8;outline-offset:2px}.bds-gift-member-perk--foot{margin:12px auto}.bdd-nav .bds-gift-member-perk,.bdd-mobile-menu .bds-gift-member-perk{display:none!important}@media(max-width:980px){.bds-feat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.bds-feat-request{grid-template-columns:1fr}}@media(max-width:700px){.bds-feat-buy-page{padding:18px 16px 44px}.bds-feat-hero{border-radius:20px;padding:26px 20px}.bds-feat-hero h1{font-size:2.25rem}.bds-feat-trust{display:grid;gap:8px}.bds-feat-actions{display:grid}.bds-feat-actions .bds-feat-buy{width:100%;margin:0}.bds-feat-steps,.bds-feat-grid{grid-template-columns:1fr}.bds-feat-step{grid-template-columns:40px 1fr;padding:18px}.bds-feat-request{padding:22px 18px}.bds-feat-request form{grid-template-columns:1fr}.bds-feat-request form p{grid-column:1/-1}.bds-feat-buy-page .bds-feat-buy{width:100%;margin:8px 0 0}.bds-feat-scope{min-height:0}}
.bds-feat-request form .bds-feat-field--full{grid-column:1/-1}
.bds-feat-product-overview{margin:18px 0;padding:20px;border:1px solid #dbe7f4;border-radius:18px;background:#fff}.bds-feat-product-overview .bds-feat-scope{min-height:0;margin:8px 0}.bds-feat-product-overview .bds-feat-benefits{margin-bottom:14px}.bds-feat-product-disclaimer{margin:0;padding-top:12px;border-top:1px solid #e4edf6;color:#64768a;font-size:.92rem;line-height:1.55}
</style>
CSS;
	echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'bds_feat_styles', 40 );

function bds_feat_body_class( $classes ) {
	if ( bds_feat_buy_path() ) {
		$classes[] = 'bds-featured-page';
	}
	return $classes;
}
add_filter( 'body_class', 'bds_feat_body_class' );

/** Leftover live copy. Does not start a charge. */
function bds_feat_rewrite_subscribe_now( $html ) {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return $html;
	}
	$html = (string) $html;
	if ( false === strpos( $html, 'Subscribe now' ) && false === strpos( $html, 'Suscribirse ahora' ) ) {
		return $html;
	}
	$out = preg_replace( '#data-bds-copy-en="Subscribe now"#', 'data-bds-copy-en="Subscribe monthly"', $html );
	$out = preg_replace( '#data-bds-copy-es="Suscribirse ahora"#', 'data-bds-copy-es="Suscribirse cada mes"', is_string( $out ) ? $out : $html );
	$out = preg_replace( '#(<a\b[^>]*>)Subscribe now</a>#', '$1Subscribe monthly</a>', is_string( $out ) ? $out : $html );
	return is_string( $out ) ? $out : $html;
}
add_filter( 'the_content', 'bds_feat_rewrite_subscribe_now', 1100 );

/** Leftover live copy. Does not start a charge. */
function bds_feat_rewrite_see_plans( $html ) {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return $html;
	}
	$html = (string) $html;
	if ( false === strpos( $html, 'See plans' ) && false === strpos( $html, 'Ver planes' ) ) {
		return $html;
	}
	$out = preg_replace(
		'#data-bds-copy-en="See plans"(\s+data-bds-copy-es=")Ver planes"#',
		'data-bds-copy-en="See membership plans"$1Ver planes de membresía"',
		$html
	);
	$out = preg_replace( '#(<a\b[^>]*href="[^"]*(?:select-your-plan|registration|\#bds-mt-plans)[^"]*"[^>]*)>See plans</a>#', '$1>See membership plans</a>', is_string( $out ) ? $out : $html );
	return is_string( $out ) ? $out : $html;
}
add_filter( 'the_content', 'bds_feat_rewrite_see_plans', 1101 );

function bds_feat_product_url( $level ) {
	$sku = bds_feat_product_sku( $level );
	if ( '' === $sku ) {
		return '';
	}
	if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
		$pid = (int) wc_get_product_id_by_sku( $sku );
		if ( $pid > 0 && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $pid );
			if ( $product && method_exists( $product, 'is_purchasable' ) && $product->is_purchasable() && 'publish' === get_post_status( $pid ) ) {
				return apply_filters( 'bds_feat_product_permalink', get_permalink( $pid ), $level );
			}
		}
	}
	$post = get_page_by_path( 'featured-' . sanitize_title( $level ), OBJECT, 'product' );
	if ( $post instanceof WP_Post && 'publish' === $post->post_status ) {
		return apply_filters( 'bds_feat_product_permalink', get_permalink( $post ), $level );
	}
	return apply_filters( 'bds_feat_product_permalink', '', $level );
}

/**
 * Resolve a Featured lane only from an allowlisted product SKU.
 *
 * @param mixed $product WooCommerce product or product id.
 * @return string
 */
function bds_feat_product_level( $product ) {
	if ( is_numeric( $product ) && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( (int) $product );
	}
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_sku' ) ) {
		return '';
	}
	return bds_feat_sku_level( (string) $product->get_sku() );
}

/**
 * A claimed owner is authoritative. Imported/unclaimed listings fall back to the
 * WordPress author so a legitimate creator can complete the first purchase.
 */
function bds_feat_user_owns_listing( $listing_id, $user_id = 0 ) {
	$listing_id = absint( $listing_id );
	$user_id    = $user_id > 0 ? absint( $user_id ) : get_current_user_id();
	if ( $listing_id < 1 || $user_id < 1 ) {
		return false;
	}
	$post = get_post( $listing_id );
	if ( ! $post instanceof WP_Post || 'at_biz_dir' !== $post->post_type || 'publish' !== $post->post_status ) {
		return false;
	}
	$claimed_by = absint( get_post_meta( $listing_id, '_bds_claimed_by', true ) );
	return bds_feat_listing_owner_matches( $claimed_by, absint( $post->post_author ), $user_id );
}

/** @return int[] */
function bds_feat_owned_listing_ids( $user_id = 0 ) {
	$user_id = $user_id > 0 ? absint( $user_id ) : get_current_user_id();
	if ( $user_id < 1 ) {
		return array();
	}
	$common = array(
		'post_type'              => 'at_biz_dir',
		'post_status'            => 'publish',
		'fields'                 => 'ids',
		'posts_per_page'         => 100,
		'orderby'                => 'title',
		'order'                  => 'ASC',
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);
	$authored = get_posts( array_merge( $common, array( 'author' => $user_id ) ) );
	$claimed  = get_posts(
		array_merge(
			$common,
			array(
				'meta_query' => array(
					array(
						'key'     => '_bds_claimed_by',
						'value'   => $user_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		)
	);
	$ids = array_values( array_unique( array_map( 'absint', array_merge( (array) $authored, (array) $claimed ) ) ) );
	return array_values( array_filter( $ids, 'bds_feat_user_owns_listing' ) );
}

function bds_feat_posted_listing_id() {
	$raw = isset( $_POST['bds_feat_listing_id'] ) ? wp_unslash( $_POST['bds_feat_listing_id'] ) : '';
	return is_scalar( $raw ) ? absint( $raw ) : 0;
}

function bds_feat_product_listing_selector() {
	global $product;
	$level = bds_feat_product_level( $product );
	if ( '' === $level ) {
		return;
	}
	$signin = add_query_arg( 'redirect_to', get_permalink(), home_url( '/sign-in/' ) );
	if ( ! is_user_logged_in() ) {
		echo '<div class="bds-feat-product-listing"><p><strong>' . esc_html__( 'Choose the business to feature', 'branddad' ) . '</strong></p><p>' . esc_html__( 'Sign in first so we can attach this monthly placement to a listing you own.', 'branddad' ) . '</p><div class="bds-feat-product-listing__actions"><a class="button" href="' . esc_url( $signin ) . '">' . esc_html__( 'Sign in', 'branddad' ) . '</a><a class="button" href="' . esc_url( home_url( '/add-listing/' ) ) . '">' . esc_html__( 'List my business free', 'branddad' ) . '</a></div></div>';
		return;
	}
	$ids = bds_feat_owned_listing_ids();
	if ( empty( $ids ) ) {
		echo '<div class="bds-feat-product-listing"><p><strong>' . esc_html__( 'A published listing is required', 'branddad' ) . '</strong></p><p>' . esc_html__( 'Create a free listing or claim an existing one before adding Featured to your cart.', 'branddad' ) . '</p><div class="bds-feat-product-listing__actions"><a class="button" href="' . esc_url( home_url( '/add-listing/' ) ) . '">' . esc_html__( 'List my business free', 'branddad' ) . '</a><a class="button" href="' . esc_url( home_url( '/claim-your-business-listing-branddad-directory/' ) ) . '">' . esc_html__( 'Claim a listing', 'branddad' ) . '</a></div></div>';
		return;
	}
	$selected = bds_feat_requested_listing_id();
	if ( ! in_array( $selected, $ids, true ) ) {
		$selected = count( $ids ) === 1 ? (int) $ids[0] : 0;
	}
	echo '<div class="bds-feat-product-listing"><p><strong>' . esc_html__( 'Choose the business to feature', 'branddad' ) . '</strong></p><p>' . esc_html__( 'This listing will be stored with the order and activated only after payment is confirmed.', 'branddad' ) . '</p><label for="bds-feat-listing-id">' . esc_html__( 'Your published listing', 'branddad' ) . '<select id="bds-feat-listing-id" name="bds_feat_listing_id" required><option value="">' . esc_html__( 'Choose a listing', 'branddad' ) . '</option>';
	foreach ( $ids as $id ) {
		echo '<option value="' . esc_attr( $id ) . '"' . selected( $selected, $id, false ) . '>' . esc_html( get_the_title( $id ) . ' (#' . $id . ')' ) . '</option>';
	}
	echo '</select></label></div>';
}
add_action( 'woocommerce_before_add_to_cart_button', 'bds_feat_product_listing_selector', 5 );

function bds_feat_validate_add_to_cart( $passed, $product_id, $quantity = 1 ) {
	$level = bds_feat_product_level( $product_id );
	if ( '' === $level ) {
		return $passed;
	}
	if ( ! is_user_logged_in() ) {
		wc_add_notice( __( 'Sign in before purchasing Featured placement.', 'branddad' ), 'error' );
		return false;
	}
	$listing_id = bds_feat_posted_listing_id();
	if ( ! bds_feat_user_owns_listing( $listing_id ) ) {
		wc_add_notice( __( 'Choose a published listing you own.', 'branddad' ), 'error' );
		return false;
	}
	if ( ! bds_feat_has_capacity( bds_feat_grants(), $level ) ) {
		wc_add_notice( __( 'That Featured placement is currently full. Choose another reach or send a request.', 'branddad' ), 'error' );
		return false;
	}
	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'bds_feat_validate_add_to_cart', 20, 3 );

function bds_feat_add_cart_item_data( $cart_item_data, $product_id, $variation_id = 0 ) {
	if ( '' === bds_feat_product_level( $variation_id > 0 ? $variation_id : $product_id ) ) {
		return $cart_item_data;
	}
	$listing_id = bds_feat_posted_listing_id();
	if ( bds_feat_user_owns_listing( $listing_id ) ) {
		$cart_item_data['bds_feat_listing_id'] = $listing_id;
	}
	return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'bds_feat_add_cart_item_data', 20, 3 );

function bds_feat_cart_item_display( $item_data, $cart_item ) {
	$listing_id = isset( $cart_item['bds_feat_listing_id'] ) ? absint( $cart_item['bds_feat_listing_id'] ) : 0;
	if ( $listing_id > 0 ) {
		$item_data[] = array(
			'key'   => __( 'Featured business', 'branddad' ),
			'value' => get_the_title( $listing_id ) . ' (#' . $listing_id . ')',
		);
	}
	return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'bds_feat_cart_item_display', 20, 2 );

function bds_feat_validate_cart_items() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	foreach ( WC()->cart->get_cart() as $cart_item ) {
		$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
		$level   = bds_feat_product_level( $product );
		if ( '' === $level ) {
			continue;
		}
		$listing_id = isset( $cart_item['bds_feat_listing_id'] ) ? absint( $cart_item['bds_feat_listing_id'] ) : 0;
		if ( ! bds_feat_user_owns_listing( $listing_id ) ) {
			wc_add_notice( __( 'A Featured item is missing a valid listing you own. Remove it and choose the listing again.', 'branddad' ), 'error' );
			continue;
		}
		if ( ! bds_feat_has_capacity( bds_feat_grants(), $level ) ) {
			wc_add_notice( __( 'A Featured placement in your cart is currently full. Remove it or choose another reach.', 'branddad' ), 'error' );
		}
	}
}
add_action( 'woocommerce_check_cart_items', 'bds_feat_validate_cart_items' );

function bds_feat_create_order_line_item( $item, $cart_item_key, $values, $order ) {
	$product    = isset( $values['data'] ) ? $values['data'] : null;
	$level      = bds_feat_product_level( $product );
	$listing_id = isset( $values['bds_feat_listing_id'] ) ? absint( $values['bds_feat_listing_id'] ) : 0;
	if ( '' !== $level && bds_feat_user_owns_listing( $listing_id ) ) {
		$item->add_meta_data( '_bds_feat_listing_id', $listing_id, true );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'bds_feat_create_order_line_item', 20, 4 );

function bds_feat_copy_tag( $tag, $class, $en, $es ) {
	$tag   = in_array( $tag, array( 'p', 'span', 'h2', 'h3', 'li' ), true ) ? $tag : 'p';
	$class = sanitize_html_class( $class );
	$attrs = function_exists( 'bds_lang_swap_attrs' ) ? bds_lang_swap_attrs( $en, $es ) : '';
	return '<' . $tag . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . $attrs . '>' . esc_html( $en ) . '</' . $tag . '>';
}

function bds_feat_plan_copy( $level ) {
	$copy = array(
		'local' => array(
			'badge'      => array( 'Start local', 'Empiece local' ),
			'summary'    => array( 'Reach eligible customers browsing within about 25 km of your business.', 'Llegue a clientes elegibles que exploran a unos 25 km de su negocio.' ),
			'benefits'   => array( 'One city or nearby area', 'Priority in eligible local rotations', 'Clicks lead to your Directory profile' ),
			'benefits_es'=> array( 'Una ciudad o zona cercana', 'Prioridad en rotaciones locales elegibles', 'Los clics abren su perfil del directorio' ),
			'cta'        => array( 'Choose Local', 'Elegir Local' ),
		),
		'regional' => array(
			'badge'      => array( 'Wider local reach', 'Mayor alcance local' ),
			'summary'    => array( 'Reach eligible customers across a wider service area of about 100 km.', 'Llegue a clientes elegibles en una zona de servicio de unos 100 km.' ),
			'benefits'   => array( 'Multiple nearby cities', 'Priority in eligible regional rotations', 'Useful for service-area businesses' ),
			'benefits_es'=> array( 'Varias ciudades cercanas', 'Prioridad en rotaciones regionales elegibles', 'Útil para negocios con área de servicio' ),
			'cta'        => array( 'Choose Regional', 'Elegir Regional' ),
		),
		'national' => array(
			'badge'      => array( 'Countrywide', 'En todo el país' ),
			'summary'    => array( 'Reach eligible Directory visitors across the country attached to your listing.', 'Llegue a visitantes elegibles del directorio en el país de su listado.' ),
			'benefits'   => array( 'One-country reach', 'Priority in eligible national rotations', 'For businesses serving nationwide' ),
			'benefits_es'=> array( 'Alcance en un país', 'Prioridad en rotaciones nacionales elegibles', 'Para negocios con servicio nacional' ),
			'cta'        => array( 'Choose National', 'Elegir Nacional' ),
		),
		'global' => array(
			'badge'      => array( 'Maximum Directory reach', 'Máximo alcance del directorio' ),
			'summary'    => array( 'Enter eligible worldwide and homepage Featured rotations.', 'Participe en rotaciones destacadas elegibles mundiales y de la página principal.' ),
			'benefits'   => array( 'Worldwide eligibility', 'Homepage Featured rotation', 'Best for online or global businesses' ),
			'benefits_es'=> array( 'Elegibilidad mundial', 'Rotación destacada en la página principal', 'Ideal para negocios en línea o globales' ),
			'cta'        => array( 'Choose Global', 'Elegir Global' ),
		),
	);
	return isset( $copy[ $level ] ) ? $copy[ $level ] : array();
}

function bds_feat_product_overview() {
	global $product;
	$level = bds_feat_product_level( $product );
	$copy  = bds_feat_plan_copy( $level );
	if ( '' === $level || empty( $copy ) ) {
		return;
	}
	$sw   = function_exists( 'bds_lang_swap_attrs' );
	$html = '<section class="bds-feat-product-overview" aria-label="Featured placement details">';
	$html .= bds_feat_copy_tag( 'span', 'bds-feat-plan-badge', $copy['badge'][0], $copy['badge'][1] );
	$html .= bds_feat_copy_tag( 'p', 'bds-feat-scope', $copy['summary'][0], $copy['summary'][1] );
	$html .= '<ul class="bds-feat-benefits">';
	foreach ( $copy['benefits'] as $i => $benefit ) {
		$html .= bds_feat_copy_tag( 'li', '', $benefit, $copy['benefits_es'][ $i ] );
	}
	$html .= '</ul><p class="bds-feat-product-disclaimer"' . ( $sw ? bds_lang_swap_attrs( 'Featured receives priority in eligible rotations. Traffic, clicks, sales, and rankings are not guaranteed.', 'Featured recibe prioridad en rotaciones elegibles. No se garantizan tráfico, clics, ventas ni rankings.' ) : '' ) . '>' . esc_html__( 'Featured receives priority in eligible rotations. Traffic, clicks, sales, and rankings are not guaranteed.', 'branddad' ) . '</p></section>';
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'woocommerce_single_product_summary', 'bds_feat_product_overview', 25 );

function bds_feat_buy_markup() {
	$levels = bds_feat_levels();
	$status = isset( $_GET['bds_feat'] ) ? sanitize_key( wp_unslash( $_GET['bds_feat'] ) ) : '';
	$list   = esc_url( home_url( '/add-listing/' ) );
	$plans  = esc_url( home_url( '/select-your-plan/' ) );
	$claim  = esc_url( home_url( '/claim-your-business-listing-branddad-directory/' ) );
	$mine   = esc_url( home_url( '/dashboard/' ) );
	$sw     = function_exists( 'bds_lang_swap_attrs' );
	$asked  = bds_feat_requested_listing_id();
	$listing_id = bds_feat_user_owns_listing( $asked ) ? $asked : 0;
	$html   = '<div class="bds-feat-buy-page" id="bds-featured-buy">';
	$html  .= '<section class="bds-feat-hero">';
	$html  .= bds_feat_copy_tag( 'span', 'bds-feat-hero__eyebrow', 'Featured visibility for Directory businesses', 'Visibilidad destacada para negocios del directorio' );
	$html  .= '<h1' . ( $sw ? bds_lang_swap_attrs( 'Get seen by more customers in the places you serve', 'Sea visto por más clientes en las zonas donde trabaja' ) : '' ) . '>' . esc_html__( 'Get seen by more customers in the places you serve', 'branddad' ) . '</h1>';
	$html  .= bds_feat_copy_tag( 'p', 'bds-feat-hero__lead', 'Put your published business listing into eligible Featured rotations across BrandDad Directory. Choose how far you want to reach, then attach the plan to a listing you own.', 'Coloque su listado publicado en rotaciones destacadas elegibles del directorio BrandDad. Elija hasta dónde desea llegar y vincule el plan a un listado suyo.' );
	$html  .= '<ul class="bds-feat-trust">';
	$html  .= bds_feat_copy_tag( 'li', '', 'Paid placements receive first priority', 'Los espacios pagados reciben prioridad' );
	$html  .= bds_feat_copy_tag( 'li', '', 'Every click opens your real listing', 'Cada clic abre su listado real' );
	$html  .= bds_feat_copy_tag( 'li', '', 'No traffic or ranking guarantees', 'Sin garantías de tráfico ni ranking' );
	$html  .= '</ul><div class="bds-feat-actions">';
	$html  .= '<a class="bds-feat-buy" href="' . $mine . '"' . ( $sw ? bds_lang_swap_attrs( 'Choose one of my listings', 'Elegir uno de mis listados' ) : '' ) . '>' . esc_html__( 'Choose one of my listings', 'branddad' ) . '</a>';
	$html  .= '<a class="bds-feat-buy bds-feat-buy--quiet" href="' . $list . '"' . ( $sw ? bds_lang_swap_attrs( 'List my business free', 'Listar mi negocio gratis' ) : '' ) . '>' . esc_html__( 'List my business free', 'branddad' ) . '</a>';
	$html  .= '</div></section>';
	if ( 'saved' === $status ) {
		$html .= '<p class="bds-feat-status" role="status"' . ( $sw ? bds_lang_swap_attrs( 'Your request was saved. No payment was taken. BrandDad will verify the listing and contact you about the next step.', 'Guardamos su solicitud. No se realizó ningún cobro. BrandDad verificará el listado y le contactará con el siguiente paso.' ) : '' ) . '>' . esc_html__( 'Your request was saved. No payment was taken. BrandDad will verify the listing and contact you about the next step.', 'branddad' ) . '</p>';
	}
	$html .= '<section class="bds-feat-steps" aria-label="How Featured works">';
	$steps = array(
		array( 'Choose your listing', 'Start with a published listing you own. Create one free or claim the business already here.', 'Elija su listado', 'Empiece con un listado publicado suyo. Cree uno gratis o reclame el negocio que ya está aquí.' ),
		array( 'Choose your reach', 'Select local, regional, national, or global visibility based on where you serve customers.', 'Elija su alcance', 'Seleccione visibilidad local, regional, nacional o global según dónde atiende a clientes.' ),
		array( 'Confirm and go live', 'Checkout stores the selected listing. Placement starts only after payment is confirmed.', 'Confirme y salga en vivo', 'El checkout guarda el listado elegido. El espacio empieza solo después de confirmar el pago.' ),
	);
	foreach ( $steps as $index => $step ) {
		$html .= '<article class="bds-feat-step"><span class="bds-feat-step__number">' . esc_html( $index + 1 ) . '</span><div>';
		$html .= bds_feat_copy_tag( 'h2', '', $step[0], $step[2] );
		$html .= bds_feat_copy_tag( 'p', '', $step[1], $step[3] );
		$html .= '</div></article>';
	}
	$html .= '</section>';
	$html .= '<div class="bds-feat-section-head"><h2' . ( $sw ? bds_lang_swap_attrs( 'Choose the reach that fits your business', 'Elija el alcance adecuado para su negocio' ) : '' ) . '>' . esc_html__( 'Choose the reach that fits your business', 'branddad' ) . '</h2>';
	$html .= bds_feat_copy_tag( 'p', '', 'All plans are monthly Featured placements. They do not replace a Directory membership and do not guarantee traffic, leads, or rankings.', 'Todos los planes son espacios destacados mensuales. No reemplazan una membresía del directorio ni garantizan tráfico, clientes potenciales o rankings.' );
	$html .= '</div>';
	if ( $listing_id > 0 ) {
		$html .= '<p class="bds-feat-listing-note"' . ( $sw ? bds_lang_swap_attrs( 'Ready to feature: ' . get_the_title( $listing_id ) . '. You can confirm or change the listing on the product page.', 'Listo para destacar: ' . get_the_title( $listing_id ) . '. Puede confirmar o cambiar el listado en la página del producto.' ) : '' ) . '>' . esc_html( 'Ready to feature: ' . get_the_title( $listing_id ) . '. You can confirm or change the listing on the product page.' ) . '</p>';
	} else {
		$html .= '<p class="bds-feat-listing-note"' . ( $sw ? bds_lang_swap_attrs( 'You will choose a published listing you own before adding a plan to the cart.', 'Elegirá un listado publicado suyo antes de agregar un plan al carrito.' ) : '' ) . '>' . esc_html__( 'You will choose a published listing you own before adding a plan to the cart.', 'branddad' ) . '</p>';
	}
	$html .= '<div class="bds-feat-grid">';
	foreach ( $levels as $slug => $row ) {
		$url  = bds_feat_product_url( $slug );
		$copy = bds_feat_plan_copy( $slug );
		if ( $listing_id > 0 && '' !== $url ) {
			$url = add_query_arg( 'listing', $listing_id, $url );
		}
		$labels_es = array( 'local' => 'Destacado local', 'regional' => 'Destacado regional', 'national' => 'Destacado nacional', 'global' => 'Destacado global en la página principal' );
		$html .= '<article class="bds-feat-lane' . ( 'regional' === $slug ? ' bds-feat-lane--highlight' : '' ) . '">';
		$html .= bds_feat_copy_tag( 'span', 'bds-feat-plan-badge', $copy['badge'][0], $copy['badge'][1] );
		$html .= '<h3' . ( $sw ? bds_lang_swap_attrs( $row['label'], $labels_es[ $slug ] ) : '' ) . '>' . esc_html( $row['label'] ) . '</h3>';
		$html .= '<p class="bds-feat-price"><strong>$' . esc_html( $row['price'] ) . '</strong><span' . ( $sw ? bds_lang_swap_attrs( '/ month', '/ mes' ) : '' ) . '>' . esc_html__( '/ month', 'branddad' ) . '</span></p>';
		$html .= bds_feat_copy_tag( 'p', 'bds-feat-scope', $copy['summary'][0], $copy['summary'][1] );
		$html .= '<ul class="bds-feat-benefits">';
		foreach ( $copy['benefits'] as $i => $benefit ) {
			$html .= bds_feat_copy_tag( 'li', '', $benefit, $copy['benefits_es'][ $i ] );
		}
		$html .= '</ul>';
		if ( '' !== $url ) {
			$html .= '<a class="bds-feat-buy" href="' . esc_url( $url ) . '"' . ( $sw ? bds_lang_swap_attrs( $copy['cta'][0], $copy['cta'][1] ) : '' ) . '>' . esc_html( $copy['cta'][0] ) . '</a>';
		} else {
			$html .= bds_feat_copy_tag( 'p', '', 'Checkout is not open for this reach yet. Send a request below.', 'El checkout de este alcance aún no está abierto. Envíe una solicitud abajo.' );
		}
		$html .= '</article>';
	}
	$html .= '</div>';
	$html .= '<section class="bds-feat-request"><div class="bds-feat-request__copy"><h2' . ( $sw ? bds_lang_swap_attrs( 'Need help choosing?', '¿Necesita ayuda para elegir?' ) : '' ) . '>' . esc_html__( 'Need help choosing?', 'branddad' ) . '</h2>';
	$html .= bds_feat_copy_tag( 'p', '', 'Send a placement request if checkout is closed or you are unsure which reach fits. This form does not take payment or activate an ad.', 'Envíe una solicitud si el checkout está cerrado o no sabe qué alcance elegir. Este formulario no cobra ni activa un anuncio.' );
	$html .= '<ul><li>' . esc_html__( 'We verify the listing first.', 'branddad' ) . '</li><li>' . esc_html__( 'We confirm availability before a charge.', 'branddad' ) . '</li><li>' . esc_html__( 'Your normal business listing stays unchanged.', 'branddad' ) . '</li></ul>';
	$html .= '<p><a href="' . $claim . '"' . ( $sw ? bds_lang_swap_attrs( 'Claim an existing listing', 'Reclamar un listado existente' ) : '' ) . '>' . esc_html__( 'Claim an existing listing', 'branddad' ) . '</a> · <a href="' . $plans . '"' . ( $sw ? bds_lang_swap_attrs( 'Compare membership plans', 'Comparar planes de membresía' ) : '' ) . '>' . esc_html__( 'Compare membership plans', 'branddad' ) . '</a></p></div>';
	$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	$html .= wp_nonce_field( 'bds_feat_request', 'bds_feat_request_nonce', true, false );
	$html .= '<input type="hidden" name="action" value="bds_feat_request" />';
	$html .= '<p class="bds-feat-hp" aria-hidden="true"><label>Company website <input type="text" name="bds_company_url" tabindex="-1" autocomplete="off" /></label></p>';
	$html .= '<p class="bds-feat-field--full"><label><span' . ( $sw ? bds_lang_swap_attrs( 'Placement', 'Colocación' ) : '' ) . '>' . esc_html__( 'Placement', 'branddad' ) . '</span><select name="level" required>';
	$want = bds_feat_valid_lane( isset( $_GET['lane'] ) ? wp_unslash( $_GET['lane'] ) : '' );
	foreach ( $levels as $slug => $row ) {
		$sel   = ( $slug === $want ) ? ' selected="selected"' : '';
		$html .= '<option value="' . esc_attr( $slug ) . '"' . $sel . '>' . esc_html( $row['label'] . ' — $' . $row['price'] . '/month' ) . '</option>';
	}
	$html .= '</select></label></p>';
	$listing_val = $asked > 0 ? (string) $asked : '';
	$html .= '<p class="bds-feat-field--full"><label><span' . ( $sw ? bds_lang_swap_attrs( 'Listing ID or Directory URL', 'ID de listado o URL del directorio' ) : '' ) . '>' . esc_html__( 'Listing ID or Directory URL', 'branddad' ) . '</span><input name="listing_ref" maxlength="160" required value="' . esc_attr( $listing_val ) . '" /></label></p>';
	$html .= '<p><label><span' . ( $sw ? bds_lang_swap_attrs( 'Your name', 'Su nombre' ) : '' ) . '>' . esc_html__( 'Your name', 'branddad' ) . '</span><input name="customer_name" maxlength="80" required /></label></p>';
	$html .= '<p><label><span' . ( $sw ? bds_lang_swap_attrs( 'Email', 'Correo' ) : '' ) . '>' . esc_html__( 'Email', 'branddad' ) . '</span><input name="email" type="email" maxlength="120" required /></label></p>';
	$html .= '<p class="bds-feat-field--full"><label><span' . ( $sw ? bds_lang_swap_attrs( 'What should customers notice?', '¿Qué desea que noten los clientes?' ) : '' ) . '>' . esc_html__( 'What should customers notice?', 'branddad' ) . '</span><textarea name="note" maxlength="400"></textarea></label></p>';
	$html .= '<p class="bds-feat-field--full"><button class="bds-feat-buy" type="submit"' . ( $sw ? bds_lang_swap_attrs( 'Send my request', 'Enviar mi solicitud' ) : '' ) . '>' . esc_html__( 'Send my request', 'branddad' ) . '</button></p></form></section>';
	$html .= '<section class="bds-feat-faq"><h2' . ( $sw ? bds_lang_swap_attrs( 'Featured Advertising questions', 'Preguntas sobre publicidad destacada' ) : '' ) . '>' . esc_html__( 'Featured Advertising questions', 'branddad' ) . '</h2>';
	$faqs = array(
		array( 'Do I need a Directory listing?', 'Yes. Featured promotes one published listing you own. A basic business listing is free.', '¿Necesito un listado en el directorio?', 'Sí. Featured promociona un listado publicado suyo. Un listado básico de negocio es gratis.' ),
		array( 'Does Featured guarantee traffic or sales?', 'No. Paid placements receive priority in eligible rotations, but views, clicks, leads, sales, and rankings are not guaranteed.', '¿Featured garantiza tráfico o ventas?', 'No. Los espacios pagados reciben prioridad en rotaciones elegibles, pero no se garantizan vistas, clics, clientes, ventas o rankings.' ),
		array( 'Is Featured the same as a membership?', 'No. Featured is an optional monthly visibility add-on. Your Directory membership and listing remain separate.', '¿Featured es lo mismo que una membresía?', 'No. Featured es un complemento mensual opcional de visibilidad. Su membresía y listado permanecen separados.' ),
		array( 'When does placement begin?', 'Only after WooCommerce confirms payment and the order contains a valid listing you own.', '¿Cuándo empieza el espacio?', 'Solo después de que WooCommerce confirme el pago y el pedido contenga un listado válido suyo.' ),
	);
	foreach ( $faqs as $faq ) {
		$html .= '<details><summary' . ( $sw ? bds_lang_swap_attrs( $faq[0], $faq[2] ) : '' ) . '>' . esc_html( $faq[0] ) . '</summary>' . bds_feat_copy_tag( 'p', '', $faq[1], $faq[3] ) . '</details>';
	}
	$html .= '</section></div>';
	return $html;
}

function bds_feat_buy_path() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	return 'featured-advertising' === trim( $path, '/' );
}

function bds_feat_intercept_buy_page() {
	if ( ! bds_feat_is_directory() || is_admin() || ! bds_feat_buy_path() ) {
		return;
	}
	$page = get_page_by_path( 'featured-advertising' );
	if ( $page && 'publish' === get_post_status( $page ) ) {
		return;
	}
	global $wp_query;
	$wp_query->is_404  = false;
	$wp_query->is_page = true;
	status_header( 200 );
	nocache_headers();
	add_filter(
		'pre_get_document_title',
		static function () {
			return __( 'Get featured on BrandDad Directory', 'branddad' );
		},
		20
	);
	get_header();
	echo bds_feat_buy_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	get_footer();
	exit;
}
add_action( 'wp', 'bds_feat_clear_buy_404', 0 );
add_action( 'template_redirect', 'bds_feat_intercept_buy_page', 0 );

function bds_feat_clear_buy_404() {
	if ( ! bds_feat_is_directory() || is_admin() || ! bds_feat_buy_path() ) {
		return;
	}
	global $wp_query;
	$wp_query->is_404 = false;
	status_header( 200 );
}
add_shortcode( 'bds_featured_buy', 'bds_feat_buy_markup' );

function bds_feat_claim_guide_ctas( $content ) {
	if ( ! bds_feat_is_directory() || is_admin() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post || 'claim-your-business-listing-branddad-directory' !== $post->post_name ) {
		return $content;
	}
	if ( false !== strpos( $content, 'id="bds-feat-claim-ctas"' ) ) {
		return $content;
	}
	$sw    = function_exists( 'bds_lang_swap_attrs' );
	$band  = '<div id="bds-feat-claim-ctas"><h2' . ( $sw ? bds_lang_swap_attrs( 'Claim, list, or get featured', 'Reclame, liste o salga destacado' ) : '' ) . '>' . esc_html__( 'Claim, list, or get featured', 'branddad' ) . '</h2>';
	if ( function_exists( 'bds_lang_pair' ) ) {
		$band .= bds_lang_pair( 'Open your listing, use Claim this listing, or start a new listing. Featured placement is a separate paid lane after the listing is claimed.', 'Abra su listado, use Reclamar este listado o cree uno nuevo. Featured es un carril de pago aparte después de reclamar.' );
	} else {
		$band .= '<p>' . esc_html__( 'Open your listing, use Claim this listing, or start a new listing. Featured placement is a separate paid lane after the listing is claimed.', 'branddad' ) . '</p>';
	}
	$band .= '<p><a class="bds-feat-buy" href="' . esc_url( home_url( '/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'Find my listing', 'Encontrar mi listado' ) : '' ) . '>' . esc_html__( 'Find my listing', 'branddad' ) . '</a>';
	$band .= '<a class="bds-feat-buy" href="' . esc_url( home_url( '/add-listing/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'List my business free', 'Listar mi negocio gratis' ) : '' ) . '>' . esc_html__( 'List my business free', 'branddad' ) . '</a>';
	$band .= '<a class="bds-feat-buy bds-feat-buy--quiet" href="' . esc_url( home_url( '/featured-advertising/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'Get featured', 'Salir destacado' ) : '' ) . '>' . esc_html__( 'Get featured', 'branddad' ) . '</a>';
	$band .= '<a class="bds-feat-buy bds-feat-buy--quiet" href="' . esc_url( home_url( '/select-your-plan/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'See membership plans', 'Ver planes de membresía' ) : '' ) . '>' . esc_html__( 'See membership plans', 'branddad' ) . '</a></p></div>';
	return $content . $band;
}
add_filter( 'the_content', 'bds_feat_claim_guide_ctas', 30 );

function bds_feat_requested_listing_id() {
	$raw = isset( $_GET['listing'] ) ? wp_unslash( $_GET['listing'] ) : '';
	$id  = bds_feat_parse_listing_id( $raw );
	if ( $id < 1 ) {
		return 0;
	}
	$post = get_post( $id );
	if ( ! $post instanceof WP_Post || 'at_biz_dir' !== $post->post_type || 'publish' !== $post->post_status ) {
		return 0;
	}
	return $id;
}

function bds_feat_listing_cta_html() {
	static $printed = false;
	if ( $printed || ! bds_feat_is_directory() || is_admin() ) {
		return '';
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		$post = get_post();
	}
	if ( ! $post instanceof WP_Post || 'at_biz_dir' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}
	$id = (int) $post->ID;
	if ( $id < 1 ) {
		return '';
	}
	$printed = true;
	$feat    = add_query_arg( 'listing', $id, home_url( '/featured-advertising/' ) );
	$claim   = home_url( '/claim-your-business-listing-branddad-directory/' );
	$sw      = function_exists( 'bds_lang_swap_attrs' );
	$html    = '<div class="bds-feat-claim" id="bds-feat-listing-ctas">';
	$html   .= '<h2' . ( $sw ? bds_lang_swap_attrs( 'Claim or get featured', 'Reclame o salga destacado' ) : '' ) . '>' . esc_html__( 'Claim or get featured', 'branddad' ) . '</h2>';
	if ( function_exists( 'bds_lang_pair' ) ) {
		$html .= bds_lang_pair( 'If this is your business, claim the listing. Featured placement is a paid lane after that. This does not transfer ownership by itself.', 'Si este es su negocio, reclame el listado. Featured es un carril de pago después. Esto no transfiere la propiedad por sí solo.' );
	} else {
		$html .= '<p>' . esc_html__( 'If this is your business, claim the listing. Featured placement is a paid lane after that. This does not transfer ownership by itself.', 'branddad' ) . '</p>';
	}
	$html   .= '<p><a class="bds-feat-buy" href="' . esc_url( $feat ) . '"' . ( $sw ? bds_lang_swap_attrs( 'Get featured', 'Salir destacado' ) : '' ) . '>' . esc_html__( 'Get featured', 'branddad' ) . '</a>';
	$html   .= '<a class="bds-feat-buy bds-feat-buy--quiet" href="' . esc_url( $claim ) . '"' . ( $sw ? bds_lang_swap_attrs( 'How to claim', 'Cómo reclamar' ) : '' ) . '>' . esc_html__( 'How to claim', 'branddad' ) . '</a></p></div>';
	return $html;
}

function bds_feat_listing_cta_content( $content ) {
	if ( ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$html = bds_feat_listing_cta_html();
	if ( '' === $html ) {
		return $content;
	}
	return $content . $html;
}
add_filter( 'the_content', 'bds_feat_listing_cta_content', 32 );

function bds_feat_listing_cta_footer() {
	$html = bds_feat_listing_cta_html();
	if ( '' !== $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'wp_footer', 'bds_feat_listing_cta_footer', 25 );
add_action( 'atbdp_after_single_listing', 'bds_feat_listing_cta_footer', 25 );
add_action( 'directorist_single_listing_after_content', 'bds_feat_listing_cta_footer', 25 );

function bds_feat_plans_page_ctas() {
	return bds_feat_door_band(
		__( 'Also list or get featured', 'branddad' ),
		__( 'A basic listing is free. Featured placement is a separate monthly option and does not replace Pro or Elite.', 'branddad' ),
		'También liste o salga destacado',
		'Un listado básico es gratis. Featured es una opción mensual aparte y no reemplaza Pro o Elite.'
	);
}

function bds_feat_request_path() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	return trim( $path, '/' );
}

function bds_feat_door_band( $heading, $intro, $heading_es = '', $intro_es = '' ) {
	$sw    = function_exists( 'bds_lang_swap_attrs' );
	$html  = '<div id="bds-feat-door-ctas"><h2' . ( $sw && '' !== $heading_es ? bds_lang_swap_attrs( $heading, $heading_es ) : '' ) . '>' . esc_html( $heading ) . '</h2>';
	if ( '' !== $intro_es && function_exists( 'bds_lang_pair' ) ) {
		$html .= bds_lang_pair( $intro, $intro_es );
	} else {
		$html .= '<p>' . esc_html( $intro ) . '</p>';
	}
	$html .= '<p><a class="bds-feat-buy" href="' . esc_url( home_url( '/add-listing/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'List my business free', 'Listar mi negocio gratis' ) : '' ) . '>' . esc_html__( 'List my business free', 'branddad' ) . '</a>';
	$html .= '<a class="bds-feat-buy" href="' . esc_url( home_url( '/featured-advertising/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'Get featured', 'Salir destacado' ) : '' ) . '>' . esc_html__( 'Get featured', 'branddad' ) . '</a>';
	$html .= '<a class="bds-feat-buy bds-feat-buy--quiet" href="' . esc_url( home_url( '/claim-your-business-listing-branddad-directory/' ) ) . '"' . ( $sw ? bds_lang_swap_attrs( 'How to claim', 'Cómo reclamar' ) : '' ) . '>' . esc_html__( 'How to claim', 'branddad' ) . '</a></p></div>';
	return $html;
}

function bds_feat_path_ctas() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	$path = bds_feat_request_path();
	if ( is_404() ) {
		echo bds_feat_door_band(
			__( 'Find a business or get featured', 'branddad' ),
			__( 'This page is missing. List, claim, or request Featured instead. Membership prices on Select your plan are unchanged.', 'branddad' ),
			'Encuentre un negocio o salga destacado',
			'Esta página no existe. Liste, reclame o pida Featured. Los precios de membresía en Select your plan no cambian.'
		);
		return;
	}
	if ( is_front_page() ) {
		echo bds_feat_door_band(
			__( 'Own a business on this Directory?', 'branddad' ),
			__( 'List my business free, or claim the one that is already here. Featured is a separate monthly option.', 'branddad' ),
			'¿Tiene un negocio en este directorio?',
			'Liste mi negocio gratis, o reclame el que ya está aquí. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'select-your-plan' === $path ) {
		echo bds_feat_plans_page_ctas(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}
	if ( 'sign-in' === $path || 'login' === $path ) {
		$gift_next = isset( $_GET['redirect_to'] ) ? (string) wp_unslash( $_GET['redirect_to'] ) : '';
		if ( function_exists( 'bds_feat_href_is_gift_market' ) && bds_feat_href_is_gift_market( $gift_next ) ) {
			echo bds_feat_door_band(
				__( 'Discounted gift cards are a member benefit', 'branddad' ),
				__( 'Sign in to browse. BrandDad does not take that payment here. A basic listing is still free.', 'branddad' ),
				'Las tarjetas de regalo con descuento son un beneficio de miembro',
				'Inicie sesión para verlas. BrandDad no cobra ese pago aquí. Un listado básico sigue gratis.'
			);
			return;
		}
		echo bds_feat_door_band(
			__( 'Sign in to list free', 'branddad' ),
			__( 'A basic listing is free after you sign in. Featured is a separate monthly option. This screen does not start a charge.', 'branddad' ),
			'Entre para listar gratis',
			'Un listado básico es gratis después de entrar. Featured es una opción mensual aparte. Esta pantalla no inicia un cargo.'
		);
		return;
	}
	$surface = function_exists( 'bds_feat_directory_surface' ) ? bds_feat_directory_surface( $path ) : '';
	if ( '' === $surface && function_exists( 'bds_feat_listing_type_surface' ) ) {
		$type     = isset( $_GET['directory_type'] ) ? wp_unslash( $_GET['directory_type'] ) : '';
		$surface  = bds_feat_listing_type_surface( $type );
	}
	if ( 'events' === $surface ) {
		echo bds_feat_door_band(
			__( 'Find events, or list yours free', 'branddad' ),
			__( 'BrandDad does not sell tickets here. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'Encuentre eventos, o liste el suyo gratis',
			'BrandDad no vende boletos aquí. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'groups' === $surface ) {
		echo bds_feat_door_band(
			__( 'Find WhatsApp groups, or list yours free', 'branddad' ),
			__( 'BrandDad does not host the group chat. Join happens on WhatsApp with a real group the owner listed. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'Encuentre grupos de WhatsApp, o liste el suyo gratis',
			'BrandDad no hospeda el chat del grupo. Se entra en WhatsApp con un grupo real que el dueño listó. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'jobs' === $surface ) {
		echo bds_feat_door_band(
			__( 'Find work, or list a hiring business free', 'branddad' ),
			__( 'BrandDad does not take a hiring fee here. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'Encuentre trabajo, o liste un negocio que contrata gratis',
			'BrandDad no cobra una tarifa de contratación aquí. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'classifieds' === $surface ) {
		echo bds_feat_door_band(
			__( 'Browse classifieds, or list free', 'branddad' ),
			__( 'A basic classified listing is free. BrandDad does not take a sale fee here. Featured is a separate monthly option.', 'branddad' ),
			'Vea clasificados, o liste gratis',
			'Un clasificado básico es gratis. BrandDad no cobra una comisión de venta aquí. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'memberships' === $surface ) {
		echo bds_feat_door_band(
			__( 'See membership plans, or list free', 'branddad' ),
			__( 'A basic listing is free. Discounted gift cards are a member benefit after you sign in. Pro, Elite, and Featured stay paid options. Membership prices on Select your plan are unchanged.', 'branddad' ),
			'Vea planes de membresía, o liste gratis',
			'Un listado básico es gratis. Las tarjetas de regalo con descuento son un beneficio de miembro después de iniciar sesión. Pro, Elite y Featured siguen siendo opciones de pago. Los precios de membresía en Select your plan no cambian.'
		);
		return;
	}
	if ( 'travel' === $surface ) {
		echo bds_feat_door_band(
			__( 'Find travel stays, or list yours free', 'branddad' ),
			__( 'BrandDad does not sell tickets or book flights here. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'Encuentre hospedaje, o liste el suyo gratis',
			'BrandDad no vende boletos ni reserva vuelos aquí. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'hotels' === $surface ) {
		echo bds_feat_door_band(
			__( 'Find a stay, or list yours free', 'branddad' ),
			__( 'BrandDad does not take a booking fee here. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'Encuentre hospedaje, o liste el suyo gratis',
			'BrandDad no cobra una tarifa de reserva aquí. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'gifts' === $surface ) {
		echo bds_feat_door_band(
			__( 'Discounted gift cards are a member benefit', 'branddad' ),
			__( 'The gift marketplace is for signed-in members. BrandDad does not take that payment here. Ordinary gift-card business listings stay public. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'Las tarjetas de regalo con descuento son un beneficio de miembro',
			'El marketplace de tarjetas es para miembros con sesión. BrandDad no cobra ese pago aquí. Los listados de negocios de tarjetas siguen públicos. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( 'blog' === $surface ) {
		echo bds_feat_door_band(
			__( 'Read BrandDad, or list your business free', 'branddad' ),
			__( 'A basic listing is free. Featured is a separate monthly option. This page does not sell a listing.', 'branddad' ),
			'Lea BrandDad, o liste su negocio gratis',
			'Un listado básico es gratis. Featured es una opción mensual aparte. Esta página no vende un listado.'
		);
		return;
	}
	if ( 'add-listing' === $path ) {
		echo bds_feat_door_band(
			__( 'Get found, then get featured', 'branddad' ),
			__( 'A basic listing is free. We review it before it goes live. Featured placement is a separate monthly request.', 'branddad' ),
			'Que lo encuentren, luego salga destacado',
			'Un listado básico es gratis. Lo revisamos antes de publicarlo. Featured es una solicitud mensual aparte.'
		);
		return;
	}
	if ( is_search() && ! is_singular() ) {
		echo bds_feat_door_band(
			__( 'No listing matched? List yours free', 'branddad' ),
			__( 'This search does not sell a listing. A basic listing is free. Featured is a separate monthly option.', 'branddad' ),
			'¿No hubo un listado? Liste el suyo gratis',
			'Esta búsqueda no vende un listado. Un listado básico es gratis. Featured es una opción mensual aparte.'
		);
		return;
	}
	if ( is_post_type_archive( 'at_biz_dir' ) ) {
		echo bds_feat_door_band(
			__( 'Own a business on this list?', 'branddad' ),
			__( 'List my business free, or claim the one that is already here. Featured is a separate request. This does not invent rankings.', 'branddad' ),
			'¿Tiene un negocio en esta lista?',
			'Liste mi negocio gratis, o reclame el que ya está aquí. Featured es una solicitud aparte. Esto no inventa rankings.'
		);
		return;
	}
	if ( ( function_exists( 'is_singular' ) && is_singular( 'post' ) ) || bds_feat_path_needs_door( $path ) ) {
		echo bds_feat_door_band(
			__( 'Own a business?', 'branddad' ),
			__( 'A basic listing is free. We review it before it goes live. Featured placement is a separate request.', 'branddad' ),
			'¿Tiene un negocio?',
			'Un listado básico es gratis. Lo revisamos antes de publicarlo. Featured es una solicitud aparte.'
		);
	}
}
add_action( 'wp_footer', 'bds_feat_path_ctas', 24 );

/** Send /classifieds/ to the live classifieds directory type. */
function bds_feat_classifieds_alias() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	if ( 'classifieds' !== bds_feat_request_path() ) {
		return;
	}
	wp_safe_redirect( home_url( '/all-listings/?directory_type=classifieds' ), 302 );
	exit;
}
add_action( 'template_redirect', 'bds_feat_classifieds_alias', 8 );

/** Send leftover membership URLs to the live plans page. */
function bds_feat_memberships_alias() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	if ( ! in_array( bds_feat_request_path(), array( 'memberships', 'plans' ), true ) ) {
		return;
	}
	wp_safe_redirect( home_url( '/select-your-plan/' ), 302 );
	exit;
}
add_action( 'template_redirect', 'bds_feat_memberships_alias', 8 );

/** Send leftover FAQ, sitemap, how-it-works, and careers URLs to Directory help. Featured leftover opens the buy page. */
function bds_feat_help_alias() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	$path = bds_feat_request_path();
	if ( in_array( $path, array( 'faq', 'faqs', 'frequently-asked-questions', 'sitemap', 'site-map', 'how-it-works', 'careers', 'career', 'work-with-us', 'support', 'help-center' ), true ) ) {
		wp_safe_redirect( home_url( '/help/' ), 302 );
		exit;
	}
	if ( 'featured' === $path ) {
		wp_safe_redirect( home_url( '/featured-advertising/' ), 302 );
		exit;
	}
	if ( 'team' === $path ) {
		wp_safe_redirect( home_url( '/about-us/' ), 302 );
		exit;
	}
}
add_action( 'template_redirect', 'bds_feat_help_alias', 8 );

/**
 * More leftover Directory doors that abort until they open a live page.
 *
 * @param string $path Request path without slashes.
 * @return string
 */
function bds_feat_leftover_dest( $path ) {
	$path = strtolower( trim( (string) $path, '/' ) );
	if ( in_array( $path, array( 'gifts', 'marketplace', 'discount-gift-cards', 'cheap-gift-cards', 'giftcards', 'discount-cards' ), true ) ) {
		return home_url( '/gift-card-marketplace/' );
	}
	if ( in_array( $path, array( 'groups', 'group', 'whatsapp-groups', 'whatsapp-group', 'wa-groups', 'communities', 'community' ), true ) ) {
		return home_url( '/all-listings/?directory_type=whatsapp-groups' );
	}
	if ( in_array( $path, array( 'list-group', 'list-whatsapp-group', 'post-a-group', 'post-group' ), true ) ) {
		return home_url( '/add-listing/?directory_type=whatsapp-groups' );
	}
	if ( in_array( $path, array( 'meetups', 'meetup' ), true ) ) {
		return home_url( '/all-listings/?directory_type=events' );
	}
	if ( 'classified' === $path ) {
		return home_url( '/all-listings/?directory_type=classifieds' );
	}
	if ( 'sell-gift-cards' === $path ) {
		return home_url( '/sell-gift-card/' );
	}
	if ( in_array( $path, array( 'all-locations', 'locations' ), true ) ) {
		return home_url( '/all-listings/' );
	}
	if ( 'categories' === $path ) {
		return home_url( '/all-categories/' );
	}
	if ( 'partners' === $path ) {
		return home_url( '/contact-us/' );
	}
	if ( 'cookies' === $path || 'cookie-policy' === $path ) {
		return home_url( '/privacy-policy/' );
	}
	if ( in_array( $path, array( 'list-your-business', 'add-business', 'list-business', 'submit-listing', 'post-a-job', 'post-job', 'get-started', 'free-listing', 'list-now', 'list-free', 'register-business' ), true ) ) {
		return home_url( '/add-listing/' );
	}
	if ( 'advertise-with-us' === $path ) {
		return home_url( '/featured-advertising/' );
	}
	if ( 'subscribe' === $path ) {
		return home_url( '/select-your-plan/' );
	}
	if ( in_array( $path, array( 'select-plan', 'upgrade' ), true ) ) {
		return home_url( '/select-your-plan/' );
	}
	if ( 'signin' === $path ) {
		return home_url( '/sign-in/' );
	}
	if ( 'create-account' === $path ) {
		return home_url( '/registration/' );
	}
	if ( in_array( $path, array( 'create-listing', 'submit' ), true ) ) {
		return home_url( '/add-listing/' );
	}
	if ( 'my-listings' === $path ) {
		return home_url( '/dashboard/' );
	}
	if ( 'claim-listing' === $path ) {
		return home_url( '/claim-your-business-listing-branddad-directory/' );
	}
	if ( in_array( $path, array( 'featured-ads', 'featured-listing', 'advertising', 'boost', 'promote' ), true ) ) {
		return home_url( '/featured-advertising/' );
	}
	if ( 'legal' === $path ) {
		return home_url( '/terms-and-conditions/' );
	}
	if ( 'new-listing' === $path ) {
		return home_url( '/add-listing/' );
	}
	if ( 'claim-business' === $path ) {
		return home_url( '/claim-your-business-listing-branddad-directory/' );
	}
	if ( 'elite' === $path ) {
		return home_url( '/select-your-plan/' );
	}
	if ( 'businesses' === $path ) {
		return home_url( '/all-listings/' );
	}
	if ( 'trial' === $path ) {
		return 'https://branddad.social/product/ai-business-essentials/';
	}
	return '';
}

function bds_feat_leftover_alias() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	$dest = bds_feat_leftover_dest( bds_feat_request_path() );
	if ( '' === $dest ) {
		return;
	}
	if ( function_exists( 'bds_feat_href_is_gift_market' ) && bds_feat_href_is_gift_market( $dest ) && ! bds_feat_gift_member_ok() ) {
		$dest = bds_feat_gift_guest_login_url( $dest );
	}
	wp_safe_redirect( $dest, 302 );
	exit;
}
add_action( 'template_redirect', 'bds_feat_leftover_alias', 8 );

/**
 * Gift cards are a Directory member marketplace. Guests see the member-benefit copy.
 *
 * @return bool
 */
function bds_feat_gift_member_ok() {
	return function_exists( 'is_user_logged_in' ) && is_user_logged_in();
}

/**
 * Send guests to the live Directory sign-in, then back to the gift page.
 *
 * @param string $dest Gift URL.
 * @return string
 */
function bds_feat_gift_guest_login_url( $dest ) {
	$dest = (string) $dest;
	if ( '' === $dest ) {
		$dest = home_url( '/gift-card-marketplace/' );
	}
	return add_query_arg( 'redirect_to', $dest, home_url( '/sign-in/' ) );
}

function bds_feat_gift_member_gate() {
	if ( ! bds_feat_is_directory() || is_admin() || bds_feat_gift_member_ok() ) {
		return;
	}
	$path = bds_feat_request_path();
	if ( ! in_array( $path, array( 'gift-card-marketplace', 'sell-gift-card' ), true ) ) {
		return;
	}
	$dest = home_url( '/' . $path . '/' );
	wp_safe_redirect( bds_feat_gift_guest_login_url( $dest ), 302 );
	exit;
}
add_action( 'template_redirect', 'bds_feat_gift_member_gate', 9 );

function bds_feat_hide_guest_gift_menu( $items ) {
	if ( ! is_array( $items ) || is_admin() || ! bds_feat_is_directory() || bds_feat_gift_member_ok() ) {
		return $items;
	}
	$keep = array();
	foreach ( $items as $item ) {
		$url   = is_object( $item ) && isset( $item->url ) ? (string) $item->url : '';
		$title = is_object( $item ) && isset( $item->title ) ? strtolower( wp_strip_all_tags( (string) $item->title ) ) : '';
		if ( ( function_exists( 'bds_feat_href_is_gift_market' ) && bds_feat_href_is_gift_market( $url ) ) || false !== strpos( $title, 'gift card' ) || false !== strpos( $title, 'tarjeta de regalo' ) ) {
			continue;
		}
		$keep[] = $item;
	}
	return $keep;
}
add_filter( 'wp_nav_menu_objects', 'bds_feat_hide_guest_gift_menu', 30 );

/**
 * Directory leftover trial URLs open the live Social Essentials product.
 *
 * @param mixed $hosts Allowed hosts.
 * @return array<int,string>
 */
function bds_feat_allowed_redirect_hosts( $hosts ) {
	$hosts = is_array( $hosts ) ? $hosts : array();
	if ( bds_feat_is_directory() ) {
		$hosts[] = 'branddad.social';
		$hosts[] = 'www.branddad.social';
	}
	return $hosts;
}
add_filter( 'allowed_redirect_hosts', 'bds_feat_allowed_redirect_hosts' );

/** Hide the Directorist demo refund modal on public Directory pages. Account and checkout stay untouched. */
function bds_feat_hide_demo_refund() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	$path = bds_feat_request_path();
	if ( 0 === strpos( $path, 'dashboard' ) || 0 === strpos( $path, 'checkout' ) || 0 === strpos( $path, 'my-account' ) ) {
		return;
	}
	echo '<style id="bds-feat-hide-refund">.user-refund-modal,#dcl-claim-modal,textarea[name="payment_details"]{display:none!important}</style>';
}
add_action( 'wp_head', 'bds_feat_hide_demo_refund', 40 );

/**
 * Codex homepage leftover: #bdd-title was parked at 1px / -9999px, so the
 * visible journey started at an H2, and cached gift-homepage markup stayed in
 * the public DOM. Keep the current Directory Experience heading visible.
 * Gift inventory stays on /gift-card-marketplace/.
 *
 * @return void
 */
function bds_feat_home_legacy_css() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	if ( '' !== bds_feat_request_path() ) {
		return;
	}
	echo '<style id="bds-feat-home-legacy">body.home .bdd-hero,body.home .bdd-hero .bdd-hero__copy,body.home #bdd-title{display:block!important;visibility:visible!important;opacity:1!important;height:auto!important;max-height:none!important;overflow:visible!important;clip:auto!important;clip-path:none!important;position:static!important;left:auto!important;top:auto!important;width:auto!important;transform:none!important}body.home #bds-dfc-gift,body.home #bds-dfc-gift-place-js,body.home #bds-wav-hero,body.home .bds-wav,body.home #bds-dir-types,body.home .bds-dtd,body.home #bds-home-browse,body.home .bds-hbrowse,body.home #bds-home-cta-mid,body.home #bds-ai-local-pack,body.home #bdsNetworkConnectStrip{display:none!important;min-height:0!important;height:0!important;max-height:0!important;overflow:hidden!important;margin:0!important;padding:0!important}body.home #bds-wa-hero:not(:has(#bdd-title)),body.home .bds-wah:not(:has(#bdd-title)){display:none!important}@media(max-width:900px){body.home .bdd-search{display:flex;flex-direction:column;gap:12px}body.home .bdd-search .bdd-field,body.home .bdd-search__submit,body.home .bdd-hero__secondary .bdd-button,body.home .bdd-owner-card__actions .bdd-button{width:100%;min-height:48px;box-sizing:border-box}body.home .bdd-owner-card__actions,body.home .bdd-hero__secondary{display:flex;flex-direction:column;gap:8px}}</style>';
}
add_action( 'wp_head', 'bds_feat_home_legacy_css', 41 );

/**
 * Directory compose header uses .bdd-header, but live polish CSS still
 * targets .bdd-support-header, so nav/actions/hamburger stacked. Lay the
 * real header out so desktop and mobile controls do not sit on each other.
 *
 * @return void
 */
function bds_feat_menu_overlap_css() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	echo '<style id="bds-feat-menu-clear">'
		. 'body:has(.bdd-header) .theme-mobile-menu-trigger,body:has(.bdd-header) .theme-mobile-menu-overlay,body:has(.bdd-header) .theme-mobile-menu-close{display:none!important}'
		. '.bdd-header{position:relative;z-index:5000;border-bottom:1px solid #dbe5ef;background:#fff;color:#0b172a}'
		. '.bdd-header .bdd-shell,.bdd-header .bdd-header__inner{width:min(1180px,calc(100% - 32px));min-height:72px;display:flex;align-items:center;gap:16px;margin:0 auto;position:relative}'
		. '.bdd-brand{display:inline-flex;align-items:center;gap:8px;flex:0 0 auto;color:#0b172a;text-decoration:none;font-weight:800;white-space:nowrap}'
		. '.bdd-brand__mark{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:10px;background:#0668d8;color:#fff;font-size:13px}'
		. '.bdd-nav{display:flex;align-items:center;justify-content:center;flex:1 1 auto;flex-wrap:wrap;gap:4px;min-width:0}'
		. '.bdd-nav>a,.bdd-nav summary{display:inline-flex;align-items:center;min-height:44px;padding:0 10px;border-radius:8px;color:#27374a;font-weight:700;text-decoration:none;cursor:pointer;list-style:none;white-space:nowrap}'
		. '.bdd-nav summary::-webkit-details-marker{display:none}'
		. '.bdd-nav details{position:relative}'
		. '.bdd-nav-menu__panel{position:absolute;top:calc(100% + 8px);left:0;z-index:6;width:230px;display:grid;gap:2px;padding:9px;border:1px solid #dbe5ef;border-radius:12px;background:#fff;box-shadow:0 16px 42px rgba(15,23,42,.14)}'
		. '.bdd-nav-menu__panel--right{right:0;left:auto}'
		. '.bdd-nav details:not([open])>.bdd-nav-menu__panel{display:none}'
		. '.bdd-nav-menu__panel a,.bdd-nav-menu__panel span{min-height:42px;display:flex;align-items:center;padding:8px 10px;border-radius:8px;color:#27374a;text-decoration:none}'
		. '.bdd-header__actions{display:flex;align-items:center;gap:8px;flex:0 0 auto;margin-left:auto;position:relative;z-index:2}'
		. '.bdd-icon-link{width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;background:#f4f7fa;color:#0b172a;text-decoration:none}'
		. '.bdd-add-menu{position:relative}'
		. '.bdd-add-menu>summary{display:inline-flex;align-items:center;min-height:44px;padding:8px 14px;border-radius:10px;background:#0668d8;color:#fff;font-weight:800;cursor:pointer;list-style:none}'
		. '.bdd-add-menu>summary::-webkit-details-marker{display:none}'
		. '.bdd-add-menu nav{position:absolute;top:calc(100% + 8px);right:0;z-index:6;width:min(260px,calc(100vw - 24px));display:grid;gap:2px;padding:9px;border:1px solid #dbe5ef;border-radius:12px;background:#fff}'
		. '.bdd-add-menu:not([open])>nav{display:none}'
		. '.bdd-add-menu nav a{min-height:44px;display:flex;align-items:center;padding:8px 10px;color:#27374a;text-decoration:none}'
		. '.bdd-mobile-menu{display:none;position:relative}'
		. '.bdd-mobile-menu>summary{width:44px;height:44px;display:grid;place-items:center;border-radius:10px;background:#0b172a;color:#fff;cursor:pointer;list-style:none}'
		. '.bdd-mobile-menu>summary::-webkit-details-marker{display:none}'
		. '.bdd-mobile-menu>nav{position:absolute;top:calc(100% + 9px);right:0;z-index:7;width:min(320px,calc(100vw - 24px));max-height:calc(100vh - 100px);overflow:auto;display:grid;gap:3px;padding:12px;border:1px solid #dbe5ef;border-radius:14px;background:#fff}'
		. '.bdd-mobile-menu:not([open])>nav{display:none}'
		. '.bdd-mobile-menu a{min-height:44px;display:flex;align-items:center;padding:9px 11px;color:#27374a;text-decoration:none}'
		. '.bdd-header a:focus-visible,.bdd-header summary:focus-visible,.bdd-header button:focus-visible{outline:3px solid #0668d8;outline-offset:2px}'
		. '.bdd-header__actions #bds-lang-switch{flex:0 0 auto;position:static}'
		. '.bdd-mobile-menu nav #bds-lang-switch{margin:6px 0}'
		. '@media(max-width:900px){.bdd-nav{display:none}.bdd-add-menu{display:none}.bdd-mobile-menu{display:block}.bdd-header .bdd-shell,.bdd-header .bdd-header__inner{min-height:64px;gap:8px;flex-wrap:nowrap}.bdd-brand__name{max-width:42vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.bdd-header__actions{flex-wrap:nowrap;gap:6px}}'
		. '@media(max-width:420px){.bdd-header .bdd-shell,.bdd-header .bdd-header__inner{width:min(100% - 20px,1180px);gap:6px}.bdd-icon-link{width:40px;height:40px}.bdd-brand__name{max-width:34vw}}'
		. '</style>';
}
add_action( 'wp_head', 'bds_feat_menu_overlap_css', 42 );

/**
 * After the homepage paints: hide the retired WhatsApp hero when the current
 * Directory Experience heading is present, and drop leftover gift markup.
 *
 * @return void
 */
function bds_feat_home_legacy_js() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	if ( '' !== bds_feat_request_path() ) {
		return;
	}
	echo '<script id="bds-feat-home-legacy-js">(function(){if(!document.body||!document.body.classList.contains("home"))return;var heroes=document.querySelectorAll(".bdd-hero");for(var i=0;i<heroes.length;i++){heroes[i].hidden=false;heroes[i].removeAttribute("hidden");heroes[i].style.setProperty("display","block","important");heroes[i].style.setProperty("visibility","visible","important");heroes[i].style.setProperty("height","auto","important");}var current=document.getElementById("bdd-title");if(current){current.hidden=false;current.style.setProperty("display","block","important");current.style.setProperty("position","static","important");var wrap=document.getElementById("bds-wa-hero")||document.querySelector(".bds-wah");if(wrap&&!wrap.contains(current)){wrap.hidden=true;wrap.setAttribute("aria-hidden","true");}}var gift=document.getElementById("bds-dfc-gift");if(gift)gift.remove();var giftJs=document.getElementById("bds-dfc-gift-place-js");if(giftJs)giftJs.remove();})();</script>';
}
add_action( 'wp_footer', 'bds_feat_home_legacy_js', 33 );

/**
 * Rewrite Directory homepage HTML so the parked heading and leftover gift
 * block are gone before cache, not only after CSS/JS.
 *
 * @return void
 */
function bds_feat_rewrite_page_html( $html ) {
	$html = bds_feat_rewrite_subscribe_now( $html );
	$html = bds_feat_rewrite_see_plans( $html );
	if ( function_exists( 'bds_feat_rewrite_leftover_labels' ) ) {
		$html = bds_feat_rewrite_leftover_labels( $html );
	}
	if ( function_exists( 'bds_feat_gift_member_ok' ) && ! bds_feat_gift_member_ok() && function_exists( 'bds_feat_strip_guest_gift_nav' ) ) {
		$html = bds_feat_strip_guest_gift_nav( $html );
	}
	return $html;
}

function bds_feat_leftover_js() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	echo '<script id="bds-feat-leftover-js">(function(){var as=document.querySelectorAll("a");for(var i=0;i<as.length;i++){var t=(as[i].textContent||"").replace(/\\s+/g," ").trim();if(t==="See plans"||t==="See plans and prices"||t==="See plans & prices")as[i].textContent="See membership plans";if(t==="List your business"||t==="List My Business")as[i].textContent="List my business free";if(t==="Subscribe now")as[i].textContent="Subscribe monthly";}if(!document.body||!document.body.classList.contains("logged-in")){document.querySelectorAll("a[href]").forEach(function(a){if(a.closest(".bds-gift-member-perk"))return;var h=a.getAttribute("href")||"";if(h.indexOf("sign-in")!==-1)return;if(/gift-card-marketplace|sell-gift-card|discount-gift-cards/.test(h)){var li=a.closest("li");if(li&&!li.querySelector(".bds-gift-member-perk"))li.remove();else a.remove();}});var g=document.getElementById("bds-gift-save-copy");if(g&&!g.classList.contains("bds-gift-member-perk"))g.remove();}})();</script>';
}
add_action( 'wp_footer', 'bds_feat_leftover_js', 99 );

function bds_feat_home_legacy_buffer_start() {
	if ( ! bds_feat_is_directory() || is_admin() ) {
		return;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	if ( function_exists( 'is_feed' ) && is_feed() ) {
		return;
	}
	ob_start( 'bds_feat_rewrite_page_html' );
}
add_action( 'template_redirect', 'bds_feat_home_legacy_buffer_start', 0 );

function bds_feat_client_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
	return 'bds_feat_req_' . md5( $ip . '|' . wp_salt( 'auth' ) );
}

function bds_feat_handle_request() {
	if ( ! bds_feat_is_directory() ) {
		wp_die( esc_html__( 'This form is not available here.', 'branddad' ), 404 );
	}
	if ( ! isset( $_POST['bds_feat_request_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bds_feat_request_nonce'] ) ), 'bds_feat_request' ) ) {
		wp_die( esc_html__( 'The form expired. Reload the page and try again.', 'branddad' ), 403 );
	}
	if ( ! empty( $_POST['bds_company_url'] ) ) {
		wp_safe_redirect( home_url( '/featured-advertising/?bds_feat=saved' ) );
		exit;
	}
	$key = bds_feat_client_key();
	if ( (int) get_transient( $key ) >= 5 ) {
		wp_die( esc_html__( 'Too many requests were sent. Try again later.', 'branddad' ), 429 );
	}
	$levels = bds_feat_levels();
	$level  = isset( $_POST['level'] ) ? sanitize_key( wp_unslash( $_POST['level'] ) ) : '';
	$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$name   = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
	$ref    = isset( $_POST['listing_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['listing_ref'] ) ) : '';
	$note   = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
	if ( ! isset( $levels[ $level ] ) || ! is_email( $email ) || '' === $name || '' === $ref ) {
		wp_die( esc_html__( 'Check the placement, listing, name, and email.', 'branddad' ), 400 );
	}
	if ( strlen( $ref ) > 160 || strlen( $note ) > 400 ) {
		wp_die( esc_html__( 'That request is too long.', 'branddad' ), 400 );
	}
	$listing_id = ctype_digit( $ref ) ? (int) $ref : 0;
	$body       = implode(
		"\n\n",
		array(
			'Level: ' . $levels[ $level ]['label'] . ' ($' . $levels[ $level ]['price'] . '/month catalog)',
			'Name: ' . $name,
			'Email: ' . $email,
			'Listing ref: ' . $ref,
			'Listing ID parsed: ' . $listing_id,
			'Note: ' . $note,
			'Payment: not collected. Placement: not activated.',
		)
	);
	$post_id = wp_insert_post(
		array(
			'post_type'    => 'bds_feat_request',
			'post_status'  => 'private',
			'post_title'   => 'Featured request ' . $level,
			'post_content' => $body,
			'post_author'  => get_current_user_id(),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		wp_die( esc_html__( 'The request could not be saved. Try again later.', 'branddad' ), 500 );
	}
	update_post_meta( (int) $post_id, '_bds_feat_email', $email );
	update_post_meta( (int) $post_id, '_bds_feat_level', $level );
	update_post_meta( (int) $post_id, '_bds_feat_listing_ref', $ref );
	set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
	wp_safe_redirect( home_url( '/featured-advertising/?bds_feat=saved' ) );
	exit;
}
add_action( 'admin_post_bds_feat_request', 'bds_feat_handle_request' );
add_action( 'admin_post_nopriv_bds_feat_request', 'bds_feat_handle_request' );

function bds_feat_register_request_type() {
	if ( ! bds_feat_is_directory() ) {
		return;
	}
	register_post_type(
		'bds_feat_request',
		array(
			'label'           => 'Featured requests',
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'editor' ),
		)
	);
}
add_action( 'init', 'bds_feat_register_request_type' );

function bds_feat_sku_level( $sku ) {
	$sku = sanitize_title( (string) $sku );
	foreach ( array_keys( bds_feat_levels() ) as $level ) {
		if ( bds_feat_product_sku( $level ) === $sku ) {
			return $level;
		}
	}
	return '';
}

function bds_feat_activate_paid_order( $order_id ) {
	if ( ! bds_feat_is_directory() || ! bds_feat_order_is_paid( $order_id ) || ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( (int) $order_id );
	if ( ! $order ) {
		return;
	}
	$listing_id = (int) $order->get_meta( '_bds_feat_listing_id' );
	$level      = '';
	foreach ( $order->get_items() as $item ) {
		$product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
		$sku     = $product && method_exists( $product, 'get_sku' ) ? (string) $product->get_sku() : '';
		$found   = bds_feat_sku_level( $sku );
		if ( '' !== $found ) {
			$level = $found;
			if ( $listing_id < 1 ) {
				$listing_id = (int) $item->get_meta( '_bds_feat_listing_id' );
			}
			break;
		}
	}
	if ( '' === $level || $listing_id < 1 ) {
		return;
	}
	$post = get_post( $listing_id );
	if ( ! $post instanceof WP_Post || 'at_biz_dir' !== $post->post_type || 'publish' !== $post->post_status ) {
		return;
	}
	if ( ! bds_feat_has_capacity( bds_feat_grants(), $level ) ) {
		bds_feat_audit( 'capacity', 'order_' . (int) $order_id, array( 'level' => $level ) );
		return;
	}
	foreach ( bds_feat_grants() as $grant ) {
		if ( (int) ( $grant['order_id'] ?? 0 ) === (int) $order_id && 'paid' === ( $grant['kind'] ?? '' ) ) {
			return;
		}
	}
	$grant    = array(
		'id'         => 'g_' . wp_generate_password( 12, false, false ),
		'listing_id' => $listing_id,
		'kind'       => 'paid',
		'level'      => $level,
		'status'     => 'active',
		'starts'     => gmdate( 'c' ),
		'ends'       => gmdate( 'c', time() + 30 * DAY_IN_SECONDS ),
		'country'    => '',
		'lat'        => null,
		'lng'        => null,
		'notes'      => 'woo:' . (int) $order_id,
		'order_id'   => (int) $order_id,
		'actor'      => 0,
	);
	$grants   = bds_feat_grants();
	$grants[] = $grant;
	bds_feat_save_grants( $grants );
	bds_feat_audit( 'woo_activate', $grant['id'], array( 'order_id' => (string) (int) $order_id, 'level' => $level ) );
}
add_action( 'woocommerce_order_status_processing', 'bds_feat_activate_paid_order', 20, 1 );
add_action( 'woocommerce_order_status_completed', 'bds_feat_activate_paid_order', 20, 1 );
