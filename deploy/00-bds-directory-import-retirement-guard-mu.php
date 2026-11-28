<?php
/**
 * Plugin Name: BrandDad Directory Legacy Import Guard
 * Description: Fails closed when the retired public multi-city import trigger is requested.
 * Version: 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stop the retired URL-token importer before its legacy init callback can run.
 *
 * The request value is deliberately never parsed, logged, or reflected. Any future
 * import must use a new authenticated, nonce-protected, bounded workflow.
 */
function bds_directory_guard_retired_import_trigger() {
	if ( ! array_key_exists( 'bds_mc_leads', $_GET ) ) {
		return;
	}

	nocache_headers();
	wp_send_json(
		array(
			'code'    => 'bds_directory_import_retired',
			'message' => 'This retired import route is no longer available.',
		),
		410
	);
}
add_action( 'init', 'bds_directory_guard_retired_import_trigger', -1000 );
