<?php
/**
 * Plugin Name: BrandDad Directory Legacy Privileged Trigger Guard
 * Description: Fails closed when a retired public import or seed trigger is requested.
 * Version: 0.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stop retired URL-token maintenance triggers before their legacy callbacks run.
 *
 * The request value is deliberately never parsed, logged, or reflected. Any future
 * import must use a new authenticated, nonce-protected, bounded workflow.
 */
function bds_directory_guard_retired_privileged_triggers() {
	if (
		! array_key_exists( 'bds_mc_leads', $_GET )
		&& ! array_key_exists( 'bds_seed', $_GET )
	) {
		return;
	}

	nocache_headers();
	wp_send_json(
		array(
			'code'    => 'bds_directory_legacy_trigger_retired',
			'message' => 'This retired maintenance route is no longer available.',
		),
		410
	);
}
add_action( 'init', 'bds_directory_guard_retired_privileged_triggers', -1000 );
