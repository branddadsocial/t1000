<?php
/**
 * Plugin Name: BrandDad.co V5 Storefront (staging)
 * Description: Full BrandDad.co V5 pages. Staging/noindex. Hard no-op on Social and Directory.
 * Version: 0.1.2
 * Author: BrandDad
 *
 * Drop beside other mu-plugins. Do not overwrite look-lock, catalog, launch,
 * featured, menu chrome, revenue, or jap.
 *
 * Secure design: host allowlist, staging flag, sibling HTML only, no secrets,
 * no live charge, no Social/Directory rewrite.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDS_V5_CO_STOREFRONT_VER', '0.1.2' );

require_once __DIR__ . '/bds-v5-storefront-lib.php';

function bds_v5_co_storefront_boot() {
	if ( bds_v5_is_social_or_directory() || ! bds_v5_is_co_host() ) {
		return;
	}
	if ( ! bds_v5_may_render() ) {
		return;
	}
	bds_v5_send( 'co', bds_v5_co_routes() );
}
add_action( 'template_redirect', 'bds_v5_co_storefront_boot', 0 );
