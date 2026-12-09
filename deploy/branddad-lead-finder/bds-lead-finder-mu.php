<?php
/**
 * Plugin Name: BrandDad Lead Finder
 * Description: Discovery, qualification, and Make APIs for BrandDad Intelligence. Fail-closed HMAC. Live catalog prices only. Production outreach off.
 * Version: 1.0.0
 * Author: BrandDad
 *
 * Deploy:
 *   Copy this file and lead-finder-core.php into wp-content/mu-plugins/ on
 *   branddad.social and directory.branddad.social. Do not overwrite catalog 0.4.0,
 *   launch 0.5.26, featured 0.2.54, look-lock 0.1.49, menu chrome 1.0.21,
 *   revenue 0.2.60, or jap 0.3.2-hard.
 *
 * Secure design (auth + api + ingestion + data):
 * - Identity: Make is a derived HMAC principal. Humans use WP manage_options.
 * - AuthN: BDS_LEAD_FINDER_HMAC length >= 32. Empty disables (503), it does not open.
 * - AuthZ: tenant from home_url host, never from the body. Object ids scoped to tenant.
 * - Secrets: never invent HMAC, FormWise, JAP, DMChamp, or SendFox keys.
 * - Catalog: Woo/Store API or bds_svc_catalog() live rows only. Empty catalog → empty offers.
 * - Outreach: BDS_LEAD_FINDER_OUTREACH_ENABLED and BDS_LEAD_FINDER_PRODUCTION_OUTREACH
 *   default false. This plugin records eligibility; it does not send WhatsApp or email.
 * - Abandoned Make lead webhooks are not restored.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_LF_VER' ) ) {
	return;
}
define( 'BDS_LF_VER', '1.0.0' );
define( 'BDS_LF_NS', 'bds-lead-finder/v1' );
define( 'BDS_LF_OPTION', 'bds_lf_state_v1' );

$bds_lf_core = __DIR__ . '/lead-finder-core.php';
if ( is_readable( $bds_lf_core ) ) {
	require_once $bds_lf_core;
}

/**
 * @return string
 */
function bds_lf_hmac_secret() {
	return defined( 'BDS_LEAD_FINDER_HMAC' ) ? trim( (string) BDS_LEAD_FINDER_HMAC ) : '';
}

/**
 * @return bool
 */
function bds_lf_outreach_flag() {
	return defined( 'BDS_LEAD_FINDER_OUTREACH_ENABLED' ) && true === BDS_LEAD_FINDER_OUTREACH_ENABLED;
}

/**
 * @return bool
 */
function bds_lf_production_outreach_flag() {
	return defined( 'BDS_LEAD_FINDER_PRODUCTION_OUTREACH' ) && true === BDS_LEAD_FINDER_PRODUCTION_OUTREACH;
}

/**
 * @return bool
 */
function bds_lf_ai_flag() {
	return defined( 'BDS_LEAD_FINDER_AI_ENABLED' ) && true === BDS_LEAD_FINDER_AI_ENABLED;
}

/**
 * @return string
 */
function bds_lf_site_tenant() {
	$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	return bds_lf_tenant_from_host( is_string( $host ) ? $host : '' );
}

/**
 * @return array<string,mixed>
 */
function bds_lf_state() {
	$raw  = get_option( BDS_LF_OPTION, array() );
	$base = array(
		'emergency_stop'    => false,
		'discovered_today'  => 0,
		'period_day'        => gmdate( 'Ymd' ),
		'spend_minor'       => 0,
		'funnel'            => array(),
		'replays'           => array(),
	);
	$state = is_array( $raw ) ? array_merge( $base, $raw ) : $base;
	$day   = gmdate( 'Ymd' );
	if ( (string) ( $state['period_day'] ?? '' ) !== $day ) {
		$state['discovered_today'] = 0;
		$state['period_day']       = $day;
	}
	return $state;
}

/**
 * @param array<string,mixed> $state State.
 * @return array<string,mixed>
 */
function bds_lf_store_state( $state ) {
	update_option( BDS_LF_OPTION, $state, false );
	return $state;
}

/**
 * @return array<string,string>
 */
function bds_lf_table_names() {
	global $wpdb;
	return array(
		'leads'     => $wpdb->prefix . 'bds_lf_leads',
		'campaigns' => $wpdb->prefix . 'bds_lf_campaigns',
		'events'    => $wpdb->prefix . 'bds_lf_events',
		'jobs'      => $wpdb->prefix . 'bds_lf_jobs',
	);
}

/**
 * @return void
 */
function bds_lf_install_tables() {
	global $wpdb;
	$tables  = bds_lf_table_names();
	$charset = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$tables['leads']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			lead_id varchar(40) NOT NULL,
			tenant varchar(20) NOT NULL,
			campaign_id varchar(80) NOT NULL DEFAULT '',
			name varchar(160) NOT NULL,
			payload longtext NOT NULL,
			score smallint NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY lead_id (lead_id),
			KEY tenant_score (tenant, score)
		) {$charset};"
	);
	dbDelta(
		"CREATE TABLE {$tables['campaigns']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id varchar(80) NOT NULL,
			tenant varchar(20) NOT NULL,
			payload longtext NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY campaign_id (campaign_id)
		) {$charset};"
	);
	dbDelta(
		"CREATE TABLE {$tables['events']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			tenant varchar(20) NOT NULL,
			lead_id varchar(40) NOT NULL DEFAULT '',
			kind varchar(40) NOT NULL,
			payload longtext NOT NULL,
			idempotency_key varchar(120) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY tenant_kind (tenant, kind),
			KEY idempotency_key (idempotency_key)
		) {$charset};"
	);
	dbDelta(
		"CREATE TABLE {$tables['jobs']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			job_id varchar(40) NOT NULL,
			tenant varchar(20) NOT NULL,
			status varchar(20) NOT NULL,
			payload longtext NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY job_id (job_id)
		) {$charset};"
	);
}
add_action( 'admin_init', 'bds_lf_install_tables' );

/**
 * Live catalog only. Empty when Woo/catalog helpers are missing. Never invent prices.
 *
 * @return array<int,array<string,mixed>>
 */
function bds_lf_live_catalog() {
	$cached = get_transient( 'bds_lf_catalog_v1' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$rows = array();
	if ( function_exists( 'wc_get_products' ) ) {
		$products = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 100,
				'orderby' => 'price',
				'order'   => 'ASC',
			)
		);
		if ( is_array( $products ) ) {
			foreach ( $products as $product ) {
				if ( ! is_object( $product ) || ! method_exists( $product, 'get_price' ) ) {
					continue;
				}
				$price = $product->get_price();
				if ( '' === (string) $price || ! is_numeric( $price ) ) {
					continue;
				}
				$slug = method_exists( $product, 'get_slug' ) ? (string) $product->get_slug() : '';
				$url  = method_exists( $product, 'get_permalink' ) ? (string) $product->get_permalink() : '';
				$trial = 0;
				if ( 'ai-business-essentials' === $slug ) {
					$trial = 7;
				} elseif ( method_exists( $product, 'get_meta' ) ) {
					$trial = absint( $product->get_meta( '_bds_trial_days' ) );
				}
				$tags = array();
				if ( 'ai-business-essentials' === $slug ) {
					$tags = array( 'trial' );
				}
				if ( false !== strpos( $slug, 'seo' ) || false !== strpos( $slug, 'gbp' ) ) {
					$tags[] = 'local_seo';
				}
				if ( false !== strpos( $slug, 'website' ) || false !== strpos( $slug, 'fix' ) ) {
					$tags[] = 'website';
				}
				if ( false !== strpos( $slug, 'social' ) || false !== strpos( $slug, 'management' ) ) {
					$tags[] = 'social';
				}
				if ( false !== strpos( $slug, 'listing' ) || false !== strpos( $slug, 'directory' ) ) {
					$tags[] = 'directory';
				}
				$rows[] = array(
					'id'           => $slug,
					'name'         => method_exists( $product, 'get_name' ) ? (string) $product->get_name() : $slug,
					'price_cents'  => (int) round( (float) $price * 100 ),
					'currency'     => function_exists( 'get_woocommerce_currency' ) ? strtolower( (string) get_woocommerce_currency() ) : 'usd',
					'checkout_url' => $url,
					'trial_days'   => $trial,
					'active'       => true,
					'tags'         => array_values( array_unique( $tags ) ),
				);
			}
		}
	} elseif ( function_exists( 'bds_svc_catalog' ) ) {
		foreach ( bds_svc_catalog() as $slug => $row ) {
			if ( ! is_array( $row ) || ! isset( $row['price'] ) || ! is_numeric( $row['price'] ) ) {
				continue;
			}
			$tags = array();
			if ( 'complete-business-fix' === $slug || 'website-speed-optimization' === $slug || 'fix-my-website' === $slug ) {
				$tags[] = 'website';
			}
			if ( false !== strpos( (string) $slug, 'seo' ) || false !== strpos( (string) $slug, 'gbp' ) ) {
				$tags[] = 'local_seo';
			}
			$rows[] = array(
				'id'           => (string) $slug,
				'name'         => isset( $row['title'] ) ? (string) $row['title'] : (string) $slug,
				'price_cents'  => (int) round( (float) $row['price'] * 100 ),
				'currency'     => 'usd',
				'checkout_url' => isset( $row['url'] ) ? (string) $row['url'] : '',
				'trial_days'   => 0,
				'active'       => true,
				'tags'         => $tags,
			);
		}
	}
	set_transient( 'bds_lf_catalog_v1', $rows, 15 * MINUTE_IN_SECONDS );
	return $rows;
}

/**
 * @return array<string,mixed>
 */
function bds_lf_runtime_flags() {
	$sendfox = get_option( 'branddad_sendfox_settings', array() );
	$dmchamp = defined( 'BDS_DMCHAMP_API_KEY' ) && strlen( (string) BDS_DMCHAMP_API_KEY ) >= 16;
	$openai  = function_exists( 'bds_openai_paid_may_run' ) ? (bool) bds_openai_paid_may_run() : false;
	$state   = bds_lf_state();
	return array(
		'hmac_ok'                     => strlen( bds_lf_hmac_secret() ) >= BDS_LF_HMAC_MIN,
		'emergency_stop'              => ! empty( $state['emergency_stop'] ),
		'outreach_enabled'            => bds_lf_outreach_flag(),
		'production_outreach'         => bds_lf_production_outreach_flag(),
		'dmchamp_configured'          => $dmchamp,
		'sendfox_configured'          => is_array( $sendfox ) && ! empty( $sendfox['token'] ),
		'mix_sendfox_social_followup' => false,
		'lead_finder_ai_enabled'      => bds_lf_ai_flag(),
		'openai_paid_may_run'         => $openai,
	);
}

/**
 * @param mixed $payload Payload.
 * @return WP_REST_Response
 */
function bds_lf_send( $payload ) {
	$response = rest_ensure_response( $payload );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * @param string $code   Code.
 * @param string $message Message.
 * @param int    $status Status.
 * @return WP_Error
 */
function bds_lf_error( $code, $message, $status ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

/**
 * HMAC permission. No transients — WP REST re-calls this for Allow headers.
 *
 * @param WP_REST_Request $request Request.
 * @return true|WP_Error
 */
function bds_lf_make_permission( WP_REST_Request $request ) {
	if ( '' === bds_lf_site_tenant() ) {
		return bds_lf_error( 'bds_lf_site', 'This site is outside Lead Finder.', 404 );
	}
	if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( $_SERVER['CONTENT_LENGTH'] ) > BDS_LF_BODY_MAX ) {
		return bds_lf_error( 'request_too_large', 'The request is too large.', 413 );
	}
	$body = (string) $request->get_body();
	if ( strlen( $body ) > BDS_LF_BODY_MAX ) {
		return bds_lf_error( 'request_too_large', 'The request is too large.', 413 );
	}
	$ok = bds_lf_hmac_verify(
		$request->get_header( 'x-bds-timestamp' ),
		$request->get_header( 'x-bds-signature' ),
		$body,
		bds_lf_hmac_secret()
	);
	if ( true !== $ok ) {
		$code = 'gate_disabled' === $ok ? 503 : ( 'request_too_large' === $ok ? 413 : 401 );
		return bds_lf_error( $ok, 'Make gate refused.', $code );
	}
	return true;
}

/**
 * HMAC plus replay UUID and hourly rate. Call once from the route callback.
 *
 * @param WP_REST_Request $request Request.
 * @return true|WP_Error
 */
function bds_lf_make_guard( WP_REST_Request $request ) {
	$perm = bds_lf_make_permission( $request );
	if ( is_wp_error( $perm ) ) {
		return $perm;
	}
	$delivery = bds_lf_delivery_id( $request->get_header( 'x-bds-delivery' ) );
	if ( '' === $delivery && in_array( $request->get_method(), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
		return bds_lf_error( 'invalid_signature', 'Make gate refused.', 401 );
	}
	if ( '' !== $delivery ) {
		$key = 'bds_lf_rp_' . md5( $delivery );
		if ( get_transient( $key ) ) {
			return bds_lf_error( 'replay', 'Make gate refused.', 401 );
		}
		set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );
	}
	$user = get_current_user_id();
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$rl   = 'bds_lf_rl_' . md5( (string) $user . '|' . $ip . '|' . $request->get_route() );
	$n    = (int) get_transient( $rl );
	if ( $n >= 60 ) {
		return bds_lf_error( 'bds_lf_rate', 'Hourly Lead Finder limit reached.', 429 );
	}
	set_transient( $rl, $n + 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * @return true|WP_Error
 */
function bds_lf_admin_permission() {
	return current_user_can( 'manage_options' ) ? true : bds_lf_error( 'bds_lf_auth', 'Administrator required.', 401 );
}

/**
 * @return string
 */
function bds_lf_new_id( $prefix ) {
	return $prefix . substr( bin2hex( random_bytes( 12 ) ), 0, 20 );
}

/**
 * @param array<string,mixed> $lead Lead.
 * @return string
 */
function bds_lf_store_lead( $lead ) {
	global $wpdb;
	$tables = bds_lf_table_names();
	$tenant = bds_lf_site_tenant();
	$id     = ! empty( $lead['lead_id'] ) ? (string) $lead['lead_id'] : bds_lf_new_id( 'lf_' );
	$now    = current_time( 'mysql', true );
	$lead['lead_id'] = $id;
	$lead['tenant']  = $tenant;
	$lead['score']   = bds_lf_score( $lead );
	$existing        = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['leads']} WHERE lead_id = %s AND tenant = %s", $id, $tenant ) );
	$row             = array(
		'lead_id'     => $id,
		'tenant'      => $tenant,
		'campaign_id' => (string) ( $lead['campaign_id'] ?? '' ),
		'name'        => (string) $lead['name'],
		'payload'     => wp_json_encode( $lead ),
		'score'       => (int) $lead['score'],
		'updated_at'  => $now,
	);
	if ( $existing ) {
		$wpdb->update( $tables['leads'], $row, array( 'id' => (int) $existing ), array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' ), array( '%d' ) );
	} else {
		$row['created_at'] = $now;
		$wpdb->insert( $tables['leads'], $row, array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' ) );
		$state = bds_lf_state();
		$state['discovered_today'] = absint( $state['discovered_today'] ) + 1;
		$funnel                    = isset( $state['funnel'] ) && is_array( $state['funnel'] ) ? $state['funnel'] : array();
		$funnel['discovered']      = absint( $funnel['discovered'] ?? 0 ) + 1;
		$funnel['qualified']       = absint( $funnel['qualified'] ?? 0 ) + ( $lead['score'] >= 40 ? 1 : 0 );
		$state['funnel']           = $funnel;
		bds_lf_store_state( $state );
	}
	return $id;
}

/**
 * @param string $lead_id Lead id.
 * @return array<string,mixed>|null
 */
function bds_lf_get_lead( $lead_id ) {
	global $wpdb;
	$tables = bds_lf_table_names();
	$row    = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT payload FROM {$tables['leads']} WHERE lead_id = %s AND tenant = %s LIMIT 1",
			sanitize_key( $lead_id ),
			bds_lf_site_tenant()
		),
		ARRAY_A
	);
	if ( ! $row ) {
		return null;
	}
	$data = json_decode( (string) $row['payload'], true );
	return is_array( $data ) ? $data : null;
}

/**
 * @param int $limit Limit.
 * @return array<int,array<string,mixed>>
 */
function bds_lf_list_leads( $limit = 50 ) {
	global $wpdb;
	$tables = bds_lf_table_names();
	$limit  = max( 1, min( 50, (int) $limit ) );
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT payload FROM {$tables['leads']} WHERE tenant = %s ORDER BY id DESC LIMIT %d",
			bds_lf_site_tenant(),
			$limit
		),
		ARRAY_A
	);
	$out = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$data = json_decode( (string) $row['payload'], true );
			if ( is_array( $data ) ) {
				$out[] = $data;
			}
		}
	}
	return $out;
}

/**
 * @param string $kind Kind.
 * @param array<string,mixed> $payload Payload.
 * @param string $idempotency Idempotency.
 * @return void
 */
function bds_lf_store_event( $kind, $payload, $idempotency = '' ) {
	global $wpdb;
	$tables = bds_lf_table_names();
	if ( '' !== $idempotency ) {
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tables['events']} WHERE tenant = %s AND idempotency_key = %s LIMIT 1",
				bds_lf_site_tenant(),
				$idempotency
			)
		);
		if ( $found ) {
			return;
		}
	}
	$wpdb->insert(
		$tables['events'],
		array(
			'tenant'          => bds_lf_site_tenant(),
			'lead_id'         => sanitize_key( isset( $payload['lead_id'] ) ? $payload['lead_id'] : '' ),
			'kind'            => sanitize_key( $kind ),
			'payload'         => wp_json_encode( $payload ),
			'idempotency_key' => bds_lf_text( $idempotency, 120 ),
			'created_at'      => current_time( 'mysql', true ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s' )
	);
}

/**
 * Directory listings already on this site. No extra API purchase.
 *
 * @param array<string,mixed> $job Job.
 * @param int                 $limit Limit.
 * @return array<int,array<string,mixed>>
 */
function bds_lf_directory_discover( $job, $limit ) {
	if ( 'directory' !== bds_lf_site_tenant() || ! post_type_exists( 'at_biz_dir' ) ) {
		return array();
	}
	$limit = max( 1, min( 25, (int) $limit ) );
	$query = new WP_Query(
		array(
			'post_type'              => 'at_biz_dir',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		)
	);
	$out = array();
	foreach ( $query->posts as $post ) {
		$id      = (int) $post->ID;
		$claimed = function_exists( 'bds_home_featured_is_claimed' ) ? bds_home_featured_is_claimed( $id ) : ( (int) get_post_meta( $id, '_bds_claimed_by', true ) > 0 );
		$website = (string) get_post_meta( $id, '_website', true );
		$wa      = (string) get_post_meta( $id, '_whatsapp', true );
		if ( '' === $wa ) {
			$wa = (string) get_post_meta( $id, '_bds_whatsapp', true );
		}
		$cats = wp_get_post_terms( $id, 'at_biz_dir-category', array( 'fields' => 'names' ) );
		$locs = wp_get_post_terms( $id, 'at_biz_dir-location', array( 'fields' => 'names' ) );
		$out[] = array(
			'name'           => get_the_title( $id ),
			'category'       => is_array( $cats ) && $cats ? (string) $cats[0] : '',
			'location'       => is_array( $locs ) && $locs ? implode( ', ', array_slice( $locs, 0, 3 ) ) : '',
			'city'           => bds_lf_text( isset( $job['city'] ) ? $job['city'] : '', 80 ),
			'country'        => bds_lf_text( isset( $job['country'] ) ? $job['country'] : '', 80 ),
			'website'        => $website,
			'email'          => '',
			'phone'          => '',
			'public_wa_link' => bds_lf_phone_digits( $wa ) ? 'https://wa.me/' . bds_lf_phone_digits( $wa ) : '',
			'source'         => 'directory',
			'source_date'    => gmdate( 'c' ),
			'listing_id'     => $id,
			'verification'   => $claimed ? 'claimed' : 'directory',
			'campaign_id'    => isset( $job['campaign_id'] ) ? $job['campaign_id'] : '',
			'request_id'     => isset( $job['request_id'] ) ? $job['request_id'] : '',
		);
	}
	return $out;
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_status( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$flags = bds_lf_runtime_flags();
	return bds_lf_send(
		bds_lf_status_dto(
			array(
				'hmac_configured'     => $flags['hmac_ok'],
				'outreach_enabled'    => $flags['outreach_enabled'],
				'production_outreach' => $flags['production_outreach'],
				'emergency_stop'      => $flags['emergency_stop'],
				'ai_qualify'          => false,
				'dmchamp_configured'  => $flags['dmchamp_configured'],
				'sendfox_configured'  => $flags['sendfox_configured'],
				'catalog_live'        => (bool) bds_lf_live_catalog(),
			)
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_jobs( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$job = bds_lf_normalize_job( $request->get_json_params() );
	if ( empty( $job['ok'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid job fields were rejected.', 422 );
	}
	$state = bds_lf_state();
	$gate  = bds_lf_volume_gate( $job, (int) $state['discovered_today'], 'discovery' );
	if ( empty( $gate['allowed'] ) ) {
		return bds_lf_error( 'bds_lf_volume', 'Daily discovery cap reached.', 429 );
	}
	global $wpdb;
	$tables = bds_lf_table_names();
	$job_id = bds_lf_new_id( 'job_' );
	$wpdb->insert(
		$tables['jobs'],
		array(
			'job_id'     => $job_id,
			'tenant'     => bds_lf_site_tenant(),
			'status'     => 'queued',
			'payload'    => wp_json_encode( $job ),
			'created_at' => current_time( 'mysql', true ),
		),
		array( '%s', '%s', '%s', '%s', '%s' )
	);
	$imported = array();
	if ( in_array( 'directory', $job['sources'], true ) ) {
		foreach ( bds_lf_directory_discover( $job, min( 10, (int) $gate['remaining'] ) ) as $raw ) {
			$norm = bds_lf_normalize_lead( $raw );
			if ( empty( $norm['ok'] ) ) {
				continue;
			}
			$dup = bds_lf_find_duplicate( $norm, bds_lf_list_leads( 50 ) );
			if ( ! empty( $dup['duplicate'] ) ) {
				continue;
			}
			$imported[] = bds_lf_store_lead( $norm );
		}
	}
	return bds_lf_send(
		array(
			'job_id'     => $job_id,
			'status'     => 'queued',
			'send'       => false,
			'volume'     => $gate,
			'imported'   => $imported,
			'ai_qualify' => bds_lf_ai_qualify_allowed( bds_lf_runtime_flags(), 50 ),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_leads_get( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$lead_id = sanitize_key( (string) $request->get_param( 'lead_id' ) );
	if ( $lead_id ) {
		$lead = bds_lf_get_lead( $lead_id );
		if ( ! $lead ) {
			return bds_lf_error( 'not_found', 'Not found.', 404 );
		}
		return bds_lf_send( array( 'lead' => $lead, 'send' => false ) );
	}
	return bds_lf_send( array( 'leads' => bds_lf_list_leads( absint( $request->get_param( 'limit' ) ) ), 'send' => false ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_leads_import( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$state = bds_lf_state();
	$gate  = bds_lf_volume_gate( array( 'volume' => BDS_LF_DISCOVERY_CAP ), (int) $state['discovered_today'], 'discovery' );
	if ( empty( $gate['allowed'] ) ) {
		return bds_lf_error( 'bds_lf_volume', 'Daily discovery cap reached.', 429 );
	}
	$norm = bds_lf_normalize_lead( $request->get_json_params() );
	if ( empty( $norm['ok'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid lead fields were rejected.', 422 );
	}
	$dup = bds_lf_find_duplicate( $norm, bds_lf_list_leads( 50 ) );
	if ( ! empty( $dup['duplicate'] ) ) {
		return bds_lf_send( array( 'duplicate' => true, 'match_id' => $dup['match_id'], 'via' => $dup['via'], 'send' => false ) );
	}
	$id = bds_lf_store_lead( $norm );
	return bds_lf_send( array( 'lead_id' => $id, 'score' => bds_lf_score( $norm ), 'duplicate' => false, 'send' => false ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_leads_update( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$body = $request->get_json_params();
	if ( ! is_array( $body ) || empty( $body['lead_id'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'lead_id is required.', 422 );
	}
	$existing = bds_lf_get_lead( (string) $body['lead_id'] );
	if ( ! $existing ) {
		return bds_lf_error( 'not_found', 'Not found.', 404 );
	}
	$allowed = bds_lf_lead_fields();
	$merged  = array();
	foreach ( $allowed as $field ) {
		if ( array_key_exists( $field, $body ) ) {
			$merged[ $field ] = $body[ $field ];
		} elseif ( array_key_exists( $field, $existing ) ) {
			$merged[ $field ] = $existing[ $field ];
		}
	}
	$norm = bds_lf_normalize_lead( $merged );
	if ( empty( $norm['ok'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid lead fields were rejected.', 422 );
	}
	$norm['lead_id'] = $existing['lead_id'];
	foreach ( array( 'wa_opt_in', 'email_opt_in', 'unsub', 'declined', 'replied', 'sendfox_list', 'tenant' ) as $keep ) {
		if ( isset( $existing[ $keep ] ) ) {
			$norm[ $keep ] = $existing[ $keep ];
		}
	}
	bds_lf_store_lead( $norm );
	return bds_lf_send( array( 'lead_id' => $norm['lead_id'], 'score' => bds_lf_score( $norm ), 'send' => false ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_dupes( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$norm = bds_lf_normalize_lead( $request->get_json_params() );
	if ( empty( $norm['ok'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid lead fields were rejected.', 422 );
	}
	return bds_lf_send( bds_lf_find_duplicate( $norm, bds_lf_list_leads( 50 ) ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_eligibility( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$body = $request->get_json_params();
	if ( ! is_array( $body ) || bds_lf_unknown_fields( $body, array( 'request_id', 'lead_id', 'channel' ) ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid fields were rejected.', 422 );
	}
	$lead = bds_lf_get_lead( (string) ( $body['lead_id'] ?? '' ) );
	if ( ! $lead ) {
		return bds_lf_error( 'not_found', 'Not found.', 404 );
	}
	$flags            = bds_lf_runtime_flags();
	$flags['channel'] = isset( $body['channel'] ) ? $body['channel'] : '';
	$flags['hmac_ok'] = true;
	return bds_lf_send( bds_lf_outreach_eligibility( $lead, $flags ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_offers( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$lead_id = sanitize_key( (string) $request->get_param( 'lead_id' ) );
	$lead    = $lead_id ? bds_lf_get_lead( $lead_id ) : array();
	$result  = bds_lf_offers( is_array( $lead ) ? $lead : array(), bds_lf_live_catalog() );
	$result['send'] = false;
	return bds_lf_send( $result );
}

/**
 * Record only. Never dispatches DMChamp or SendFox.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_record( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$rec = bds_lf_normalize_outreach_record( $request->get_json_params() );
	if ( empty( $rec['ok'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid fields were rejected.', 422 );
	}
	if ( $rec['lead_id'] && ! bds_lf_get_lead( $rec['lead_id'] ) ) {
		return bds_lf_error( 'not_found', 'Not found.', 404 );
	}
	bds_lf_store_event( $rec['outcome'], $rec, $rec['idempotency_key'] );
	$state  = bds_lf_state();
	$funnel = isset( $state['funnel'] ) && is_array( $state['funnel'] ) ? $state['funnel'] : array();
	if ( 'converted' === $rec['outcome'] ) {
		$funnel['converted'] = absint( $funnel['converted'] ?? 0 ) + 1;
	}
	if ( 'replied' === $rec['outcome'] ) {
		$funnel['replied'] = absint( $funnel['replied'] ?? 0 ) + 1;
	}
	$state['funnel'] = $funnel;
	bds_lf_store_state( $state );
	$rec['dispatched'] = false;
	return bds_lf_send( $rec );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_consent( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$body = $request->get_json_params();
	if ( ! is_array( $body ) || empty( $body['lead_id'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'lead_id is required.', 422 );
	}
	$lead = bds_lf_get_lead( (string) $body['lead_id'] );
	if ( ! $lead ) {
		return bds_lf_error( 'not_found', 'Not found.', 404 );
	}
	$result = bds_lf_consent_apply( $lead, $body );
	if ( empty( $result['ok'] ) ) {
		return bds_lf_error( 'bds_lf_fields', 'Unknown or invalid consent fields were rejected.', 422 );
	}
	$result['lead']['lead_id'] = $lead['lead_id'];
	bds_lf_store_lead( $result['lead'] );
	bds_lf_store_event( 'consent', $body, isset( $body['idempotency_key'] ) ? (string) $body['idempotency_key'] : '' );
	return bds_lf_send( array( 'ok' => true, 'stop_outreach' => ! empty( $result['stop_outreach'] ), 'send' => false ) );
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_stats( WP_REST_Request $request ) {
	$guard = bds_lf_make_guard( $request );
	if ( is_wp_error( $guard ) ) {
		return $guard;
	}
	$state  = bds_lf_state();
	$funnel = isset( $state['funnel'] ) && is_array( $state['funnel'] ) ? $state['funnel'] : array();
	$funnel['spend_minor'] = absint( $state['spend_minor'] ?? 0 );
	return bds_lf_send( array( 'campaign_id' => sanitize_key( (string) $request->get_param( 'campaign_id' ) ), 'funnel' => bds_lf_funnel( $funnel ), 'send' => false ) );
}

/**
 * @return WP_REST_Response
 */
function bds_lf_rest_admin_dashboard() {
	$state  = bds_lf_state();
	$funnel = isset( $state['funnel'] ) && is_array( $state['funnel'] ) ? $state['funnel'] : array();
	$funnel['spend_minor'] = absint( $state['spend_minor'] ?? 0 );
	$flags  = bds_lf_runtime_flags();
	return bds_lf_send(
		array(
			'funnel'           => bds_lf_funnel( $funnel ),
			'emergency_stop'   => ! empty( $state['emergency_stop'] ),
			'discovered_today' => absint( $state['discovered_today'] ),
			'flags'            => array(
				'outreach_enabled'    => $flags['outreach_enabled'],
				'production_outreach' => $flags['production_outreach'],
				'ai'                  => $flags['lead_finder_ai_enabled'] && $flags['openai_paid_may_run'],
				'dmchamp'             => $flags['dmchamp_configured'],
				'sendfox'             => $flags['sendfox_configured'],
			),
			'catalog_count'    => count( bds_lf_live_catalog() ),
			'send'             => false,
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bds_lf_rest_admin_stop( WP_REST_Request $request ) {
	$body  = $request->get_json_params();
	$stop  = ! is_array( $body ) || ! array_key_exists( 'emergency_stop', $body ) || ! empty( $body['emergency_stop'] );
	$state = bds_lf_state();
	$state['emergency_stop'] = (bool) $stop;
	bds_lf_store_state( $state );
	return bds_lf_send( array( 'emergency_stop' => (bool) $state['emergency_stop'], 'send' => false ) );
}

/**
 * @return WP_REST_Response
 */
function bds_lf_rest_admin_csv() {
	$leads = bds_lf_list_leads( 50 );
	$lines = array( 'lead_id,name,category,city,score,source,website' );
	foreach ( $leads as $lead ) {
		$lines[] = implode(
			',',
			array(
				bds_lf_csv_cell( $lead['lead_id'] ?? '' ),
				bds_lf_csv_cell( $lead['name'] ?? '' ),
				bds_lf_csv_cell( $lead['category'] ?? '' ),
				bds_lf_csv_cell( $lead['city'] ?? '' ),
				(int) ( $lead['score'] ?? 0 ),
				bds_lf_csv_cell( $lead['source'] ?? '' ),
				bds_lf_csv_cell( $lead['website'] ?? '' ),
			)
		);
	}
	return bds_lf_send( array( 'csv' => implode( "\n", $lines ), 'send' => false ) );
}

/**
 * @return void
 */
function bds_lf_routes() {
	if ( '' === bds_lf_site_tenant() ) {
		return;
	}
	$make = array(
		'permission_callback' => 'bds_lf_make_permission',
		'show_in_index'       => false,
	);
	register_rest_route( BDS_LF_NS, '/status', array_merge( $make, array( 'methods' => 'GET', 'callback' => 'bds_lf_rest_status' ) ) );
	register_rest_route( BDS_LF_NS, '/jobs', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_jobs' ) ) );
	register_rest_route( BDS_LF_NS, '/leads', array_merge( $make, array( 'methods' => 'GET', 'callback' => 'bds_lf_rest_leads_get' ) ) );
	register_rest_route( BDS_LF_NS, '/leads', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_leads_import' ) ) );
	register_rest_route( BDS_LF_NS, '/leads/update', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_leads_update' ) ) );
	register_rest_route( BDS_LF_NS, '/dupes', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_dupes' ) ) );
	register_rest_route( BDS_LF_NS, '/outreach-eligibility', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_eligibility' ) ) );
	register_rest_route( BDS_LF_NS, '/offers', array_merge( $make, array( 'methods' => 'GET', 'callback' => 'bds_lf_rest_offers' ) ) );
	register_rest_route( BDS_LF_NS, '/outreach', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_record' ) ) );
	register_rest_route( BDS_LF_NS, '/replies', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_record' ) ) );
	register_rest_route( BDS_LF_NS, '/conversions', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_record' ) ) );
	register_rest_route( BDS_LF_NS, '/consent', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_consent' ) ) );
	register_rest_route( BDS_LF_NS, '/unsub', array_merge( $make, array( 'methods' => 'POST', 'callback' => 'bds_lf_rest_consent' ) ) );
	register_rest_route(
		BDS_LF_NS,
		'/campaigns/(?P<campaign_id>[a-z0-9_-]{1,80})/stats',
		array_merge( $make, array( 'methods' => 'GET', 'callback' => 'bds_lf_rest_stats' ) )
	);
	register_rest_route(
		BDS_LF_NS,
		'/admin/dashboard',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_lf_rest_admin_dashboard',
			'permission_callback' => 'bds_lf_admin_permission',
			'show_in_index'       => false,
		)
	);
	register_rest_route(
		BDS_LF_NS,
		'/admin/emergency-stop',
		array(
			'methods'             => 'POST',
			'callback'            => 'bds_lf_rest_admin_stop',
			'permission_callback' => 'bds_lf_admin_permission',
			'show_in_index'       => false,
		)
	);
	register_rest_route(
		BDS_LF_NS,
		'/admin/csv',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_lf_rest_admin_csv',
			'permission_callback' => 'bds_lf_admin_permission',
			'show_in_index'       => false,
		)
	);
}
add_action( 'rest_api_init', 'bds_lf_routes' );

/**
 * @return void
 */
function bds_lf_admin_menu() {
	add_menu_page(
		'Lead Finder',
		'Lead Finder',
		'manage_options',
		'bds-lead-finder',
		'bds_lf_admin_page',
		'dashicons-groups',
		58
	);
}
add_action( 'admin_menu', 'bds_lf_admin_menu' );

/**
 * @return void
 */
function bds_lf_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['bds_lf_stop'] ) && check_admin_referer( 'bds_lf_admin' ) ) {
		$state                     = bds_lf_state();
		$state['emergency_stop']   = ! empty( $_POST['emergency_stop'] );
		bds_lf_store_state( $state );
		echo '<div class="updated"><p>Lead Finder stop updated. Outreach remains off until T Dash sets the production flags.</p></div>';
	}
	$state  = bds_lf_state();
	$funnel = bds_lf_funnel( isset( $state['funnel'] ) && is_array( $state['funnel'] ) ? $state['funnel'] : array() );
	$flags  = bds_lf_runtime_flags();
	echo '<div class="wrap"><h1>BrandDad Lead Finder</h1>';
	echo '<p>HMAC ' . ( $flags['hmac_ok'] ? 'configured' : 'missing (Make gate 503)' ) . '. Production outreach is off. Live catalog rows: ' . esc_html( (string) count( bds_lf_live_catalog() ) ) . '.</p>';
	echo '<table class="widefat"><tbody>';
	foreach ( $funnel as $key => $value ) {
		echo '<tr><th>' . esc_html( (string) $key ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post">';
	wp_nonce_field( 'bds_lf_admin' );
	echo '<p><label><input type="checkbox" name="emergency_stop" value="1"' . checked( ! empty( $state['emergency_stop'] ), true, false ) . ' /> Emergency stop</label></p>';
	submit_button( 'Save stop', 'primary', 'bds_lf_stop' );
	echo '</form></div>';
}
