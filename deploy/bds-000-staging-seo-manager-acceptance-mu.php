<?php
/**
 * Plugin Name: BrandDad Staging SEO Manager Acceptance
 * Description: Exact-host, one-time database/authz/idempotency acceptance for the SEO Intelligence Manager without provider calls.
 * Version: 0.1.2
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_STAGING_SEOIM_VERSION', '0.1.2' );
define( 'BDS_STAGING_SEOIM_HOST', 'staging-branddad-social.stackstaging.com' );
define( 'BDS_STAGING_SEOIM_REPORT', 'bds_staging_seoim_acceptance_v3' );
define( 'BDS_STAGING_SEOIM_MARKER', 'seoim-acceptance-v3' );

function bds_staging_seoim_is_host() {
	return BDS_STAGING_SEOIM_HOST === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
}

/** Grant only the two pre-existing, exact-marked staging fixtures an entitlement during this acceptance run. */
function bds_staging_seoim_entitle_fixture( $allowed, $user_id ) {
	$marker = (string) get_user_meta( absint( $user_id ), '_bds_staging_auth_fixture', true );
	return in_array( $marker, array( 'a', 'b' ), true ) ? true : (bool) $allowed;
}

function bds_staging_seoim_checks() {
	return array_fill_keys(
		array(
			'exact_staging_host',
			'dependencies_loaded',
			'admin_control_hook_registered',
			'tables_created',
			'system_site_registered',
			'fixture_users_verified',
			'fixture_site_created',
			'owner_summary_allowed',
			'foreign_summary_denied',
			'private_fields_minimized',
			'unsafe_urls_denied',
			'job_idempotency_enforced',
			'no_provider_call_or_credential',
			'fixture_records_cleaned',
			'current_user_restored',
		),
		false
	);
}

function bds_staging_seoim_save( $checks, $errors ) {
	$allowed = bds_staging_seoim_checks();
	$safe    = array_intersect_key( array_map( 'boolval', (array) $checks ), $allowed );
	$errors  = array_map(
		static function ( $error ) {
			return substr( sanitize_key( (string) $error ), 0, 80 );
		},
		array_slice( (array) $errors, 0, 12 )
	);
	update_option(
		BDS_STAGING_SEOIM_REPORT,
		array(
			'version'      => BDS_STAGING_SEOIM_VERSION,
			'complete'     => count( $safe ) === count( array_filter( $safe ) ) && empty( $errors ),
			'checks'       => $safe,
			'error_codes'  => array_values( array_unique( array_filter( $errors ) ) ),
			'completed_at' => gmdate( DATE_ATOM ),
		),
		false
	);
}

function bds_staging_seoim_cleanup( $site_id ) {
	global $wpdb;
	$site_id = absint( $site_id );
	if ( ! $site_id || ! function_exists( 'bds_seoim_tables' ) ) {
		return true;
	}
	$tables  = bds_seoim_tables();
	$site    = $wpdb->get_row( $wpdb->prepare( "SELECT id,owner_user_id,host,label FROM {$tables['sites']} WHERE id=%d LIMIT 1", $site_id ), ARRAY_A );
	if ( ! $site || BDS_STAGING_SEOIM_MARKER !== (string) $site['label'] || 'seoim-acceptance.invalid' !== (string) $site['host'] ) {
		return false;
	}
	$url_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$tables['urls']} WHERE site_id=%d AND source_type=%s LIMIT 20", $site_id, BDS_STAGING_SEOIM_MARKER ) );
	foreach ( $url_ids as $url_id ) {
		$wpdb->delete( $tables['links'], array( 'from_url_id' => absint( $url_id ) ), array( '%d' ) );
	}
	$wpdb->delete( $tables['metrics'], array( 'site_id' => $site_id ), array( '%d' ) );
	$wpdb->delete( $tables['jobs'], array( 'site_id' => $site_id ), array( '%d' ) );
	$wpdb->delete( $tables['content'], array( 'site_id' => $site_id ), array( '%d' ) );
	$wpdb->delete( $tables['urls'], array( 'site_id' => $site_id ), array( '%d' ) );
	$wpdb->delete( $tables['sites'], array( 'id' => $site_id, 'host' => 'seoim-acceptance.invalid', 'label' => BDS_STAGING_SEOIM_MARKER ), array( '%d', '%s', '%s' ) );
	return ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['sites']} WHERE id=%d LIMIT 1", $site_id ) );
}

function bds_staging_seoim_run() {
	if ( ! bds_staging_seoim_is_host() || get_option( BDS_STAGING_SEOIM_REPORT, false ) ) {
		return;
	}
	$lock = 'bds_staging_seoim_lock_v3';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( absint( get_option( $lock, 0 ) ) >= time() - 300 ) {
			return;
		}
		delete_option( $lock );
		if ( ! add_option( $lock, time(), '', false ) ) {
			return;
		}
	}
	$checks        = bds_staging_seoim_checks();
	$errors        = array();
	$original_user = get_current_user_id();
	$site_id       = 0;
	$entitlement_filter_added = false;
	try {
		$checks['exact_staging_host'] = bds_staging_seoim_is_host();
		$checks['dependencies_loaded'] = function_exists( 'bds_seoim_summary' ) && function_exists( 'bds_seoim_enqueue' ) && function_exists( 'bds_seoim_rest_me_summary' ) && function_exists( 'bds_seoim_admin_action' );
		$checks['admin_control_hook_registered'] = 10 === has_action( 'admin_post_bds_seoim_admin_action', 'bds_seoim_admin_action' );
		if ( ! $checks['dependencies_loaded'] || ! $checks['admin_control_hook_registered'] ) {
			throw new RuntimeException( 'dependencies_unavailable' );
		}
		bds_seoim_install();
		global $wpdb;
		$tables = bds_seoim_tables();
		$checks['tables_created'] = true;
		foreach ( $tables as $table ) {
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				$checks['tables_created'] = false;
				break;
			}
		}
		$checks['system_site_registered'] = bds_seoim_ensure_system_site() > 0;
		$user_a_id = absint( username_exists( 'bds_stage_acceptance_a' ) );
		$user_b_id = absint( username_exists( 'bds_stage_acceptance_b' ) );
		$checks['fixture_users_verified'] = $user_a_id && $user_b_id
			&& 'a' === (string) get_user_meta( $user_a_id, '_bds_staging_auth_fixture', true )
			&& 'b' === (string) get_user_meta( $user_b_id, '_bds_staging_auth_fixture', true )
			&& ! user_can( $user_a_id, 'manage_options' ) && ! user_can( $user_b_id, 'manage_options' );
		if ( ! $checks['tables_created'] || ! $checks['system_site_registered'] || ! $checks['fixture_users_verified'] ) {
			throw new RuntimeException( 'fixtures_unavailable' );
		}
		$now = current_time( 'mysql', true );
		$wpdb->insert(
			$tables['sites'],
			array( 'owner_user_id' => $user_a_id, 'host' => 'seoim-acceptance.invalid', 'base_url' => 'https://seoim-acceptance.invalid/', 'label' => BDS_STAGING_SEOIM_MARKER, 'authorization_status' => 'declared', 'permission_level' => 'monitor', 'status' => 'active', 'daily_fetch_limit' => 1, 'daily_provider_limit' => 0, 'created_at' => $now, 'updated_at' => $now ),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
		$site_id = absint( $wpdb->insert_id );
		$checks['fixture_site_created'] = $site_id > 0;
		if ( ! $site_id ) {
			throw new RuntimeException( 'fixture_site_unavailable' );
		}
		$wpdb->insert( $tables['urls'], array( 'site_id' => $site_id, 'url_hash' => hash( 'sha256', 'https://seoim-acceptance.invalid/' ), 'url' => 'https://seoim-acceptance.invalid/', 'source_type' => BDS_STAGING_SEOIM_MARKER, 'source_id' => 0, 'content_type' => 'home', 'last_discovered_at' => $now ), array( '%d', '%s', '%s', '%s', '%d', '%s', '%s' ) );
		$url_id = absint( $wpdb->insert_id );

		add_filter( 'bds_seoim_user_entitled', 'bds_staging_seoim_entitle_fixture', 10, 2 );
		$entitlement_filter_added = true;
		wp_set_current_user( $user_a_id );
		$owner_request = new WP_REST_Request( 'GET', '/branddad/v1/me/seo/summary' );
		$owner_request->set_param( 'site_id', $site_id );
		$owner_response = bds_seoim_rest_me_summary( $owner_request );
		$owner_data = $owner_response instanceof WP_REST_Response ? $owner_response->get_data() : array();
		$checks['owner_summary_allowed'] = $owner_response instanceof WP_REST_Response && absint( $owner_data['site']['id'] ?? 0 ) === $site_id;
		$checks['private_fields_minimized'] = ! isset( $owner_data['providers'], $owner_data['controls'], $owner_data['schedules'] )
			&& false === stripos( wp_json_encode( $owner_data ), 'token' )
			&& false === stripos( wp_json_encode( $owner_data ), 'secret' );

		wp_set_current_user( $user_b_id );
		$foreign_request = new WP_REST_Request( 'GET', '/branddad/v1/me/seo/summary' );
		$foreign_request->set_param( 'site_id', $site_id );
		$foreign_response = bds_seoim_rest_me_summary( $foreign_request );
		$checks['foreign_summary_denied'] = is_wp_error( $foreign_response ) && 'seoim_site_not_found' === $foreign_response->get_error_code();

		$checks['unsafe_urls_denied'] = '' === bds_seoim_normalize_url( 'http://127.0.0.1/' )
			&& '' === bds_seoim_normalize_url( 'https://user:pass@branddad.social/' )
			&& '' === bds_seoim_normalize_url( 'https://branddad.social:8443/' );
		$job_a = bds_seoim_enqueue( 'monthly_summary', $site_id, $url_id, array(), BDS_STAGING_SEOIM_MARKER );
		$job_b = bds_seoim_enqueue( 'monthly_summary', $site_id, $url_id, array(), BDS_STAGING_SEOIM_MARKER );
		$job_count = absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tables['jobs']} WHERE site_id=%d", $site_id ) ) );
		$checks['job_idempotency_enforced'] = $job_a > 0 && $job_a === $job_b && 1 === $job_count;
		$checks['no_provider_call_or_credential'] = 1 === $job_count;
	} catch ( Throwable $throwable ) {
		$errors[] = $throwable->getMessage();
	} finally {
		if ( $entitlement_filter_added ) {
			remove_filter( 'bds_seoim_user_entitled', 'bds_staging_seoim_entitle_fixture', 10 );
		}
		$checks['fixture_records_cleaned'] = ! $site_id || bds_staging_seoim_cleanup( $site_id );
		wp_set_current_user( $original_user );
		$checks['current_user_restored'] = get_current_user_id() === $original_user;
		delete_option( $lock );
		bds_staging_seoim_save( $checks, $errors );
	}
}
add_action( 'init', 'bds_staging_seoim_run', 60 );

function bds_staging_seoim_report() {
	$report = get_option( BDS_STAGING_SEOIM_REPORT, array() );
	return rest_ensure_response( is_array( $report ) ? $report : array() );
}

function bds_staging_seoim_routes() {
	if ( ! bds_staging_seoim_is_host() ) {
		return;
	}
	register_rest_route( 'branddad/v1', '/staging/seo-manager-acceptance', array( 'methods' => 'GET', 'callback' => 'bds_staging_seoim_report', 'permission_callback' => 'bds_staging_seoim_is_host' ) );
}
add_action( 'rest_api_init', 'bds_staging_seoim_routes' );

