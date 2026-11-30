<?php
/**
 * Plugin Name: BrandDad Directory External Event CTA
 * Description: Converts the existing Directorist Event ticket URL into one disclosed external HTTPS call to action.
 * Version: 0.1.0
 *
 * Default off. This adapter does not sell tickets, check availability, collect
 * attendee data, create orders, process payments, or contact external services.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_DIRECTORY_EXTERNAL_TICKET_CTA_VERSION' ) ) {
	return;
}

define( 'BDS_DIRECTORY_EXTERNAL_TICKET_CTA_VERSION', '0.1.0' );
define( 'BDS_DIRECTORY_EXTERNAL_TICKET_EVENT_TYPE_ID', 162 );

add_action( 'directorist_single_listing_after_title', 'bds_directory_external_ticket_render', 20, 1 );
add_action( 'wp_enqueue_scripts', 'bds_directory_external_ticket_styles', 30 );
add_filter( 'directorist_single_listing_widget_value', 'bds_directory_external_ticket_hide_native_url', 20, 2 );

/** Explicit activation gate. */
function bds_directory_external_ticket_enabled() {
	return defined( 'BDS_DIRECTORY_EXTERNAL_TICKET_CTA_ENABLED' )
		&& true === BDS_DIRECTORY_EXTERNAL_TICKET_CTA_ENABLED;
}

/** The configured Directory host is authoritative, never the request Host header. */
function bds_directory_external_ticket_is_directory_site() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return 'directory.branddad.social' === $host;
}

/** Prove the exact listing belongs to the real Directorist Events type. */
function bds_directory_external_ticket_is_event( $listing_id ) {
	$listing_id = absint( $listing_id );
	if (
		! $listing_id
		|| 'at_biz_dir' !== get_post_type( $listing_id )
		|| 'publish' !== get_post_status( $listing_id )
		|| ! function_exists( 'directorist_get_listings_directory_type' )
		|| ! defined( 'ATBDP_DIRECTORY_TYPE' )
		|| 'atbdp_listing_types' !== ATBDP_DIRECTORY_TYPE
	) {
		return false;
	}

	$type_id = BDS_DIRECTORY_EXTERNAL_TICKET_EVENT_TYPE_ID;
	$term    = get_term( $type_id, ATBDP_DIRECTORY_TYPE );
	if ( ! $term || is_wp_error( $term ) || 'events' !== (string) $term->slug ) {
		return false;
	}

	$taxonomy_type = absint( directorist_get_listings_directory_type( $listing_id ) );
	$meta_type     = absint( get_post_meta( $listing_id, '_directory_type', true ) );
	if ( $type_id !== $taxonomy_type || $type_id !== $meta_type ) {
		return false;
	}

	return true === apply_filters( 'bds_directory_external_ticket_event_allowed', true, $listing_id );
}

/** Return one validated external HTTPS destination or an empty string. */
function bds_directory_external_ticket_url( $listing_id ) {
	$listing_id = absint( $listing_id );
	if ( ! $listing_id ) {
		return '';
	}

	$value = get_post_meta( $listing_id, '_custom-url', true );
	if ( '' === $value || null === $value ) {
		$value = get_post_meta( $listing_id, 'custom-url', true );
	}
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$url = trim( (string) $value );
	if ( '' === $url || strlen( $url ) > 2048 || ! function_exists( 'wp_http_validate_url' ) ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if (
		! is_array( $parts )
		|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
		|| empty( $parts['host'] )
		|| isset( $parts['user'] )
		|| isset( $parts['pass'] )
		|| ( isset( $parts['port'] ) && 443 !== absint( $parts['port'] ) )
	) {
		return '';
	}

	$destination_host = strtolower( rtrim( (string) $parts['host'], '.' ) );
	$directory_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( '' === $destination_host || $destination_host === rtrim( $directory_host, '.' ) ) {
		return '';
	}

	$validated = wp_http_validate_url( $url );
	return is_string( $validated ) && '' !== $validated ? $validated : '';
}

/** Suppress only the native raw Event ticket URL so the disclosed CTA is not duplicated. */
function bds_directory_external_ticket_hide_native_url( $value, $data ) {
	if (
		! bds_directory_external_ticket_enabled()
		|| ! bds_directory_external_ticket_is_directory_site()
		|| ! is_singular( 'at_biz_dir' )
		|| ! is_array( $data )
		|| 'custom-url' !== (string) ( $data['field_key'] ?? '' )
	) {
		return $value;
	}

	$listing_id = absint( get_queried_object_id() );
	return bds_directory_external_ticket_is_event( $listing_id ) ? '' : $value;
}

/** Render one honest external-provider CTA after the Event title. */
function bds_directory_external_ticket_render( $listing_id ) {
	$listing_id = absint( $listing_id );
	if (
		! bds_directory_external_ticket_enabled()
		|| ! bds_directory_external_ticket_is_directory_site()
		|| ! bds_directory_external_ticket_is_event( $listing_id )
	) {
		return;
	}

	$url = bds_directory_external_ticket_url( $listing_id );
	if ( '' === $url ) {
		return;
	}

	echo '<section class="bds-external-ticket-cta" data-bds-external-ticket-cta="0.1.0" aria-label="External event registration">';
	echo '<div class="bds-external-ticket-cta__copy"><strong>Tickets or registration</strong><span>You will leave BrandDad to continue with the organizer or ticket provider. They control pricing, availability, payment, refunds, and terms.</span></div>';
	echo '<a class="bds-external-ticket-cta__button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer nofollow external">Get Tickets or Register</a>';
	echo '</section>';
}

/** Add self-contained responsive presentation only when a valid CTA can render. */
function bds_directory_external_ticket_styles() {
	if (
		! bds_directory_external_ticket_enabled()
		|| ! bds_directory_external_ticket_is_directory_site()
		|| ! is_singular( 'at_biz_dir' )
	) {
		return;
	}

	$listing_id = absint( get_queried_object_id() );
	if ( ! bds_directory_external_ticket_is_event( $listing_id ) || '' === bds_directory_external_ticket_url( $listing_id ) ) {
		return;
	}

	wp_register_style( 'bds-directory-external-ticket', false, array(), BDS_DIRECTORY_EXTERNAL_TICKET_CTA_VERSION );
	wp_enqueue_style( 'bds-directory-external-ticket' );
	wp_add_inline_style(
		'bds-directory-external-ticket',
		'.bds-external-ticket-cta{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:20px 0;padding:18px 20px;border:1px solid #253b53;border-radius:16px;background:#0b1726;color:#fff;box-shadow:0 12px 30px rgba(5,16,30,.16)}.bds-external-ticket-cta__copy{display:grid;gap:5px;min-width:0}.bds-external-ticket-cta__copy strong{font-size:1.05rem;line-height:1.3;color:#fff}.bds-external-ticket-cta__copy span{max-width:720px;font-size:.9rem;line-height:1.5;color:#dce8f5}.bds-external-ticket-cta__button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:12px 18px;border-radius:10px;background:#087cf0;color:#fff!important;font-weight:700;line-height:1.2;text-decoration:none!important;white-space:nowrap}.bds-external-ticket-cta__button:hover,.bds-external-ticket-cta__button:focus-visible{background:#fff;color:#0b1726!important;outline:3px solid #74b9ff;outline-offset:3px}@media(max-width:640px){.bds-external-ticket-cta{align-items:stretch;flex-direction:column;padding:16px}.bds-external-ticket-cta__button{width:100%;white-space:normal;text-align:center}}'
	);
}
