<?php
/**
 * Plugin Name: BrandDad Staging Administrator Storefront Access
 * Description: Lets an authorized staging administrator inspect Woo cart/checkout without changing Coming Soon settings.
 * Version: 0.1.0
 *
 * Staging only. Never deploy to production.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_STAGING_ADMIN_STOREFRONT_VERSION' ) ) {
	return;
}

define( 'BDS_STAGING_ADMIN_STOREFRONT_VERSION', '0.1.0' );
define( 'BDS_STAGING_ADMIN_STOREFRONT_HOST', 'staging-branddad-social.stackstaging.com' );

/**
 * Use the configured canonical URL so a forged HTTP Host cannot enable access.
 *
 * @return bool
 */
function bds_staging_admin_storefront_is_host() {
	return hash_equals(
		BDS_STAGING_ADMIN_STOREFRONT_HOST,
		strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) )
	);
}

/**
 * @return bool
 */
function bds_staging_admin_storefront_is_allowed() {
	if ( ! bds_staging_admin_storefront_is_host() || ! is_user_logged_in() ) {
		return false;
	}
	return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
}

/**
 * Override the option only in memory for this authorized staging request.
 *
 * @param mixed $pre_option Existing pre-option value.
 * @return mixed
 */
function bds_staging_admin_storefront_pre_option( $pre_option ) {
	return bds_staging_admin_storefront_is_allowed() ? 'no' : $pre_option;
}

add_filter( 'pre_option_woocommerce_coming_soon', 'bds_staging_admin_storefront_pre_option', 1 );
add_filter( 'pre_option_woocommerce_store_pages_only', 'bds_staging_admin_storefront_pre_option', 1 );
