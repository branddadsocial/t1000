<?php
/**
 * Plugin Name: BrandDad Directory Section Results Router
 * Description: Routes completed location-first Events, Jobs, and Classifieds searches to the existing Directorist results page.
 * Version: 0.1.0
 *
 * Deploy only to directory.branddad.social/wp-content/mu-plugins/ after the
 * required release gates. Enable with BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_DIRECTORY_SECTION_RESULTS_ROUTER_VERSION' ) ) {
	return;
}

define( 'BDS_DIRECTORY_SECTION_RESULTS_ROUTER_VERSION', '0.1.0' );

add_action( 'template_redirect', 'bds_directory_section_results_maybe_redirect', -50 );

/** Return true only when the separately reviewed release flag is enabled. */
function bds_directory_section_results_enabled() {
	return defined( 'BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED' )
		&& true === BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED;
}

/** Use the configured site URL rather than the untrusted request Host header. */
function bds_directory_section_results_is_directory_site() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return 'directory.branddad.social' === $host;
}

/**
 * Read one scalar query value. Arrays and objects are rejected.
 *
 * @param string $key Query key.
 * @return string
 */
function bds_directory_section_results_scalar( $key ) {
	if ( ! isset( $_GET[ $key ] ) || ! is_scalar( $_GET[ $key ] ) ) {
		return '';
	}
	return trim( (string) wp_unslash( $_GET[ $key ] ) );
}

/**
 * Normalize one positive 32-bit identifier without accepting PHP casts such as `12x`.
 *
 * @param mixed $raw Untrusted value.
 * @return int
 */
function bds_directory_section_results_positive_id( $raw ) {
	$value = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	if ( 1 !== preg_match( '/^[1-9][0-9]{0,9}$/', $value ) ) {
		return 0;
	}
	$number = (int) $value;
	return $number > 0 && $number <= 2147483647 ? $number : 0;
}

/**
 * Bound visitor-facing plain text while preserving Unicode when available.
 *
 * @param mixed $raw Untrusted text.
 * @param int   $limit Character limit.
 * @return string
 */
function bds_directory_section_results_text( $raw, $limit ) {
	if ( ! is_scalar( $raw ) ) {
		return '';
	}
	$value = sanitize_text_field( (string) $raw );
	$value = preg_replace( '/\s+/u', ' ', trim( $value ) );
	$value = is_string( $value ) ? $value : '';
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $value, 0, $limit );
	}
	return substr( $value, 0, $limit );
}

/**
 * Build a same-origin Directorist results target from a strict query allowlist.
 *
 * @return string Empty string means the existing landing page must remain in control.
 */
function bds_directory_section_results_target() {
	$allowed_types = array( 'events', 'jobs-careers', 'classifieds' );
	$type          = sanitize_key( bds_directory_section_results_scalar( 'directory_type' ) );
	$location_id   = bds_directory_section_results_positive_id( bds_directory_section_results_scalar( 'in_loc' ) );
	if ( ! in_array( $type, $allowed_types, true ) || ! $location_id ) {
		return '';
	}

	$args = array(
		'in_loc'        => $location_id,
		'directory_type'=> $type,
	);

	$query = bds_directory_section_results_text( bds_directory_section_results_scalar( 'q' ), 120 );
	if ( '' !== $query ) {
		$args['q'] = $query;
	}

	$category_id = bds_directory_section_results_positive_id( bds_directory_section_results_scalar( 'in_cat' ) );
	if ( $category_id ) {
		$args['in_cat'] = $category_id;
	}

	$ref = bds_directory_section_results_scalar( 'ref' );
	if ( 1 === preg_match( '/^[A-Za-z0-9._~-]{1,80}$/', $ref ) ) {
		$args['ref'] = $ref;
	}

	return add_query_arg( $args, home_url( '/search-result/' ) );
}

/** Route only completed public specialized-section searches. */
function bds_directory_section_results_maybe_redirect() {
	if (
		! bds_directory_section_results_enabled()
		|| ! bds_directory_section_results_is_directory_site()
		|| 'GET' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) )
		|| is_admin()
		|| wp_doing_ajax()
		|| wp_doing_cron()
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		|| is_feed()
		|| is_robots()
		|| is_trackback()
		|| ! is_page( 'all-listings' )
	) {
		return;
	}

	$target = bds_directory_section_results_target();
	if ( '' === $target ) {
		return;
	}

	if ( wp_safe_redirect( $target, 302, 'BrandDad Directory' ) ) {
		exit;
	}
}
