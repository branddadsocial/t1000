<?php
/**
 * WordPress gate for the Content Studio adapter.
 *
 * Loading this file does not register /wp-json/bds-content/v1.
 * Do not define BDS_CONTENT_ROUTES_ENABLED or BDS_CONTENT_STORAGE_READY.
 * Do not connect Make.com, FormWise, MyMarky, the editorial imager, or the video worker here.
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== PHP_SAPI ) {
	exit;
}

require_once __DIR__ . '/bds-content-adapter-lib.php';

if ( ! function_exists( 'bds_content_adapter_register_routes' ) ) {
	function bds_content_adapter_register_routes() {
		return false;
	}
}
