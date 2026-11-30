<?php
/**
 * Plugin Name: BrandDad Retired Product Catalog Exclusion
 * Description: Excludes the retired Growth Studio twin from public WooCommerce product queries so counts and pagination remain accurate.
 * Version: 0.1.0
 * Author: BrandDad Social
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BDS_RETIRED_PRODUCT_CATALOG_EXCLUSION_VERSION' ) ) {
	return;
}

define( 'BDS_RETIRED_PRODUCT_CATALOG_EXCLUSION_VERSION', '0.1.0' );

/**
 * The retired product remains in WooCommerce for historical-order integrity.
 * It must not be counted or rendered in new-customer product queries.
 *
 * @return int[]
 */
function bds_retired_product_catalog_exclusion_ids(): array {
	return array( 53641 );
}

/**
 * Scope the correction from WordPress's configured home URL, not a request Host.
 */
function bds_retired_product_catalog_exclusion_is_social(): bool {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return in_array( $host, array( 'branddad.social', 'www.branddad.social' ), true );
}

/**
 * Keep the product available to administrators while removing it from public
 * catalog queries before WooCommerce calculates totals and page ranges.
 *
 * @param WC_Query|object $query WooCommerce product query wrapper.
 */
function bds_retired_product_catalog_exclusion_apply( $query ): void {
	if ( ! bds_retired_product_catalog_exclusion_is_social()
		|| is_admin()
		|| ! is_object( $query )
		|| ! is_callable( array( $query, 'get' ) )
		|| ! is_callable( array( $query, 'set' ) ) ) {
		return;
	}

	$excluded = $query->get( 'post__not_in' );
	$excluded = is_array( $excluded ) ? $excluded : array();
	$excluded = array_merge( $excluded, bds_retired_product_catalog_exclusion_ids() );
	$normalized = array();
	foreach ( $excluded as $post_id ) {
		$post_id = (int) $post_id;
		if ( 0 < $post_id ) {
			$normalized[ $post_id ] = $post_id;
		}
	}

	$query->set( 'post__not_in', array_values( $normalized ) );
}
add_action( 'woocommerce_product_query', 'bds_retired_product_catalog_exclusion_apply', 99 );

