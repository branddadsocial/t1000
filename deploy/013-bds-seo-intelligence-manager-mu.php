<?php
/**
 * Plugin Name: BrandDad SEO Intelligence & Indexing Manager
 * Description: Private multi-site SEO inventory, verified search intelligence, safe indexing notifications, and bounded technical monitoring.
 * Version: 0.1.2
 * Author: BrandDad Social
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BDS_SEOIM_VERSION' ) ) {
	return;
}

define( 'BDS_SEOIM_VERSION', '0.1.2' );
define( 'BDS_SEOIM_SCHEMA_VERSION', '1' );
define( 'BDS_SEOIM_MAX_BODY', 8192 );
define( 'BDS_SEOIM_ADMIN_MAX_BODY', 2048 );
define( 'BDS_SEOIM_MAX_HTML', 524288 );
define( 'BDS_SEOIM_MAX_LINKS', 200 );
define( 'BDS_SEOIM_MAX_JOBS_RUN', 10 );

/** Canonical local host; never trust the request Host header for enablement. */
function bds_seoim_host() {
	$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	return is_string( $host ) ? strtolower( rtrim( $host, '.' ) ) : '';
}

function bds_seoim_allowed_host() {
	return in_array(
		bds_seoim_host(),
		array(
			'branddad.social',
			'www.branddad.social',
			'directory.branddad.social',
			'www.directory.branddad.social',
			'staging-branddad-social.stackstaging.com',
		),
		true
	);
}

function bds_seoim_enabled() {
	$enabled = bds_seoim_allowed_host();
	if ( defined( 'BDS_SEO_MANAGER_ENABLED' ) ) {
		$enabled = true === BDS_SEO_MANAGER_ENABLED && $enabled;
	}
	return (bool) apply_filters( 'bds_seoim_enabled', $enabled );
}

function bds_seoim_tables() {
	global $wpdb;
	return array(
		'sites'   => $wpdb->prefix . 'bds_seo_sites',
		'urls'    => $wpdb->prefix . 'bds_seo_urls',
		'links'   => $wpdb->prefix . 'bds_seo_links',
		'metrics' => $wpdb->prefix . 'bds_seo_metrics',
		'jobs'    => $wpdb->prefix . 'bds_seo_jobs',
		'audit'   => $wpdb->prefix . 'bds_seo_audit',
		'content' => $wpdb->prefix . 'bds_seo_content_history',
	);
}

/** Install private local tables. MU plugins have no activation hook. */
function bds_seoim_install() {
	if ( ! bds_seoim_allowed_host() || BDS_SEOIM_SCHEMA_VERSION === (string) get_option( 'bds_seoim_schema_version', '' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$tables  = bds_seoim_tables();
	$charset = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$tables['sites']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		owner_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		host varchar(253) NOT NULL,
		base_url varchar(500) NOT NULL,
		label varchar(120) NOT NULL DEFAULT '',
		authorization_status varchar(24) NOT NULL DEFAULT 'pending',
		permission_level varchar(24) NOT NULL DEFAULT 'monitor',
		status varchar(20) NOT NULL DEFAULT 'active',
		daily_fetch_limit smallint unsigned NOT NULL DEFAULT 50,
		daily_provider_limit smallint unsigned NOT NULL DEFAULT 20,
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY owner_host (owner_user_id,host),
		KEY status_owner (status,owner_user_id)
	) $charset;" );

	dbDelta( "CREATE TABLE {$tables['urls']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		site_id bigint(20) unsigned NOT NULL,
		url_hash char(64) NOT NULL,
		url varchar(1000) NOT NULL,
		source_type varchar(40) NOT NULL DEFAULT '',
		source_id bigint(20) unsigned NOT NULL DEFAULT 0,
		content_type varchar(40) NOT NULL DEFAULT '',
		language varchar(12) NOT NULL DEFAULT '',
		country varchar(3) NOT NULL DEFAULT '',
		city varchar(120) NOT NULL DEFAULT '',
		category varchar(120) NOT NULL DEFAULT '',
		canonical_url varchar(1000) NOT NULL DEFAULT '',
		title varchar(300) NOT NULL DEFAULT '',
		meta_description varchar(500) NOT NULL DEFAULT '',
		robots_directive varchar(120) NOT NULL DEFAULT '',
		schema_types varchar(500) NOT NULL DEFAULT '',
		h1_count smallint unsigned NOT NULL DEFAULT 0,
		word_count int unsigned NOT NULL DEFAULT 0,
		http_status smallint unsigned NOT NULL DEFAULT 0,
		latency_ms int unsigned NOT NULL DEFAULT 0,
		content_bytes int unsigned NOT NULL DEFAULT 0,
		content_hash char(64) NOT NULL DEFAULT '',
		issues_json text NULL,
		inbound_count int unsigned NOT NULL DEFAULT 0,
		outbound_count int unsigned NOT NULL DEFAULT 0,
		index_state varchar(32) NOT NULL DEFAULT 'unknown',
		index_source varchar(24) NOT NULL DEFAULT '',
		last_discovered_at datetime NOT NULL,
		last_checked_at datetime NULL,
		last_index_checked_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY site_url_hash (site_id,url_hash),
		KEY source (source_type,source_id),
		KEY check_queue (site_id,last_checked_at),
		KEY index_state (site_id,index_state)
	) $charset;" );

	dbDelta( "CREATE TABLE {$tables['links']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		from_url_id bigint(20) unsigned NOT NULL,
		to_url_hash char(64) NOT NULL,
		to_url varchar(1000) NOT NULL,
		internal tinyint(1) unsigned NOT NULL DEFAULT 1,
		first_seen_at datetime NOT NULL,
		last_seen_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY edge (from_url_id,to_url_hash),
		KEY target (to_url_hash,internal)
	) $charset;" );

	dbDelta( "CREATE TABLE {$tables['metrics']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		site_id bigint(20) unsigned NOT NULL,
		url_id bigint(20) unsigned NOT NULL DEFAULT 0,
		metric_date date NOT NULL,
		query_hash char(64) NOT NULL,
		query_text varchar(300) NOT NULL DEFAULT '',
		country varchar(3) NOT NULL DEFAULT '',
		device varchar(12) NOT NULL DEFAULT '',
		search_type varchar(24) NOT NULL DEFAULT 'web',
		clicks decimal(18,4) NOT NULL DEFAULT 0,
		impressions decimal(18,4) NOT NULL DEFAULT 0,
		ctr decimal(10,8) NOT NULL DEFAULT 0,
		position decimal(10,4) NOT NULL DEFAULT 0,
		source varchar(24) NOT NULL DEFAULT 'gsc',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY metric_identity (site_id,url_id,metric_date,query_hash,country,device,search_type),
		KEY date_site (metric_date,site_id),
		KEY query_site (query_hash,site_id)
	) $charset;" );

	dbDelta( "CREATE TABLE {$tables['jobs']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		idempotency_key char(64) NOT NULL,
		type varchar(32) NOT NULL,
		status varchar(24) NOT NULL DEFAULT 'pending',
		site_id bigint(20) unsigned NOT NULL DEFAULT 0,
		url_id bigint(20) unsigned NOT NULL DEFAULT 0,
		payload_json text NULL,
		attempt smallint unsigned NOT NULL DEFAULT 0,
		max_attempts smallint unsigned NOT NULL DEFAULT 3,
		available_at datetime NOT NULL,
		locked_at datetime NULL,
		finished_at datetime NULL,
		error_code varchar(80) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY idempotency_key (idempotency_key),
		KEY queue (status,available_at)
	) $charset;" );

	dbDelta( "CREATE TABLE {$tables['audit']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		actor_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(60) NOT NULL,
		object_type varchar(40) NOT NULL DEFAULT '',
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		details_json text NULL,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY created_action (created_at,action)
	) $charset;" );

	dbDelta( "CREATE TABLE {$tables['content']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		site_id bigint(20) unsigned NOT NULL,
		source_type varchar(40) NOT NULL,
		source_id bigint(20) unsigned NOT NULL,
		topic_fingerprint char(64) NOT NULL,
		content_hash char(64) NOT NULL,
		primary_keyword varchar(200) NOT NULL DEFAULT '',
		subject_keys text NULL,
		published_at datetime NULL,
		last_reviewed_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY source (site_id,source_type,source_id),
		KEY topic (site_id,topic_fingerprint)
	) $charset;" );

	if ( bds_seoim_ensure_system_site() ) {
		update_option( 'bds_seoim_schema_version', BDS_SEOIM_SCHEMA_VERSION, false );
	}
}
add_action( 'init', 'bds_seoim_install', 2 );

function bds_seoim_normalize_url( $url ) {
	$url = esc_url_raw( trim( (string) $url ), array( 'http', 'https' ) );
	if ( ! $url || strlen( $url ) > 1000 ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	$scheme = strtolower( (string) $parts['scheme'] );
	$host   = strtolower( rtrim( (string) $parts['host'], '.' ) );
	$port   = absint( $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 ) );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	if ( ( 'https' === $scheme && 443 !== $port ) || ( 'http' === $scheme && 80 !== $port ) ) {
		return '';
	}
	$path  = isset( $parts['path'] ) && '' !== $parts['path'] ? $parts['path'] : '/';
	$query = isset( $parts['query'] ) && '' !== $parts['query'] ? '?' . $parts['query'] : '';
	return $scheme . '://' . $host . $path . $query;
}

function bds_seoim_public_ip( $ip ) {
	return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

function bds_seoim_public_dns( $host ) {
	$host = strtolower( rtrim( sanitize_text_field( (string) $host ), '.' ) );
	if ( 1 !== preg_match( '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])$/', $host ) || ! function_exists( 'dns_get_record' ) ) {
		return false;
	}
	$cache_key = 'bds_seoim_dns_' . substr( hash( 'sha256', $host ), 0, 32 );
	$cached    = get_transient( $cache_key );
	if ( in_array( $cached, array( 'public', 'blocked' ), true ) ) {
		return 'public' === $cached;
	}
	$type    = defined( 'DNS_AAAA' ) ? DNS_A | DNS_AAAA : DNS_A;
	$records = dns_get_record( $host, $type );
	$ips     = array();
	foreach ( is_array( $records ) ? $records : array() as $record ) {
		if ( ! empty( $record['ip'] ) ) {
			$ips[] = (string) $record['ip'];
		}
		if ( ! empty( $record['ipv6'] ) ) {
			$ips[] = (string) $record['ipv6'];
		}
	}
	if ( ! $ips ) {
		set_transient( $cache_key, 'blocked', 5 * MINUTE_IN_SECONDS );
		return false;
	}
	foreach ( array_unique( $ips ) as $ip ) {
		if ( ! bds_seoim_public_ip( $ip ) ) {
			set_transient( $cache_key, 'blocked', 5 * MINUTE_IN_SECONDS );
			return false;
		}
	}
	set_transient( $cache_key, 'public', 5 * MINUTE_IN_SECONDS );
	return true;
}

function bds_seoim_safe_public_url( $url, $required_host = '' ) {
	$url = bds_seoim_normalize_url( $url );
	if ( ! $url ) {
		return '';
	}
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( $required_host && ! hash_equals( strtolower( (string) $required_host ), $host ) ) {
		return '';
	}
	return bds_seoim_public_dns( $host ) ? $url : '';
}

function bds_seoim_ensure_system_site() {
	global $wpdb;
	$tables = bds_seoim_tables();
	$host   = bds_seoim_host();
	if ( ! $host ) {
		return 0;
	}
	$id = absint( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['sites']} WHERE owner_user_id = 0 AND host = %s LIMIT 1", $host ) ) );
	$now = current_time( 'mysql', true );
	if ( $id ) {
		$wpdb->update( $tables['sites'], array( 'base_url' => home_url( '/' ), 'updated_at' => $now ), array( 'id' => $id ), array( '%s', '%s' ), array( '%d' ) );
		return $id;
	}
	$wpdb->insert(
		$tables['sites'],
		array(
			'owner_user_id'      => 0,
			'host'               => $host,
			'base_url'           => home_url( '/' ),
			'label'              => 'directory.branddad.social' === $host ? 'BrandDad Directory' : 'BrandDad Social',
			'authorization_status'=> 'verified',
			'permission_level'   => 'recommend',
			'status'             => 'active',
			'daily_fetch_limit'  => 50,
			'daily_provider_limit'=> 20,
			'created_at'         => $now,
			'updated_at'         => $now,
		),
		array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
	);
	return absint( $wpdb->insert_id );
}

function bds_seoim_state() {
	$stored = get_option( 'bds_seoim_state_v1', array() );
	$stored = is_array( $stored ) ? $stored : array();
	return array(
		'revision' => max( 1, absint( $stored['revision'] ?? 1 ) ),
		'paused'   => array(
			'crawl'          => ! empty( $stored['paused']['crawl'] ),
			'providers'      => ! empty( $stored['paused']['providers'] ),
			'recommendations'=> ! empty( $stored['paused']['recommendations'] ),
		),
		'updated_at' => sanitize_text_field( (string) ( $stored['updated_at'] ?? '' ) ),
	);
}

function bds_seoim_allows( $capability ) {
	$capability = sanitize_key( (string) $capability );
	$state      = bds_seoim_state();
	return bds_seoim_enabled() && isset( $state['paused'][ $capability ] ) && ! $state['paused'][ $capability ];
}

function bds_seoim_audit( $action, $object_type = '', $object_id = 0, $details = array(), $actor = 0 ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$allowed = array();
	foreach ( array( 'status', 'task', 'source', 'reason', 'revision' ) as $key ) {
		if ( isset( $details[ $key ] ) && is_scalar( $details[ $key ] ) ) {
			$allowed[ $key ] = substr( sanitize_text_field( (string) $details[ $key ] ), 0, 120 );
		}
	}
	$wpdb->insert(
		$tables['audit'],
		array(
			'actor_user_id' => absint( $actor ?: get_current_user_id() ),
			'action'        => substr( sanitize_key( $action ), 0, 60 ),
			'object_type'   => substr( sanitize_key( $object_type ), 0, 40 ),
			'object_id'     => absint( $object_id ),
			'details_json'  => wp_json_encode( $allowed ),
			'created_at'    => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%s', '%d', '%s', '%s' )
	);
}

function bds_seoim_url_hash( $url ) {
	return hash( 'sha256', bds_seoim_normalize_url( $url ) );
}

function bds_seoim_upsert_url( $site_id, $url, $source_type = '', $source_id = 0, $content_type = '' ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$site   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tables['sites']} WHERE id = %d AND status = 'active' LIMIT 1", absint( $site_id ) ), ARRAY_A );
	$url    = $site ? bds_seoim_safe_public_url( $url, $site['host'] ) : '';
	if ( ! $site || ! $url ) {
		return 0;
	}
	$hash = bds_seoim_url_hash( $url );
	$id   = absint( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['urls']} WHERE site_id = %d AND url_hash = %s LIMIT 1", $site_id, $hash ) ) );
	$data = array(
		'url'                => $url,
		'source_type'        => substr( sanitize_key( $source_type ), 0, 40 ),
		'source_id'          => absint( $source_id ),
		'content_type'       => substr( sanitize_key( $content_type ), 0, 40 ),
		'last_discovered_at' => current_time( 'mysql', true ),
	);
	if ( $id ) {
		$wpdb->update( $tables['urls'], $data, array( 'id' => $id ), array( '%s', '%s', '%d', '%s', '%s' ), array( '%d' ) );
		return $id;
	}
	$data['site_id']  = absint( $site_id );
	$data['url_hash'] = $hash;
	$wpdb->insert( $tables['urls'], $data, array( '%s', '%s', '%d', '%s', '%s', '%d', '%s' ) );
	return absint( $wpdb->insert_id );
}

function bds_seoim_job_types() {
	return array( 'inspect_page', 'indexnow', 'gsc_sync', 'gsc_inspect', 'gsc_sitemaps', 'gsc_submit_sitemaps', 'recompute_links', 'monthly_summary' );
}

function bds_seoim_enqueue( $type, $site_id, $url_id = 0, $payload = array(), $bucket = '' ) {
	global $wpdb;
	$type = sanitize_key( (string) $type );
	if ( ! in_array( $type, bds_seoim_job_types(), true ) ) {
		return 0;
	}
	$payload = is_array( $payload ) ? $payload : array();
	$allowed_payload = array();
	foreach ( array( 'start_date', 'end_date', 'search_type' ) as $key ) {
		if ( isset( $payload[ $key ] ) && is_scalar( $payload[ $key ] ) ) {
			$allowed_payload[ $key ] = substr( sanitize_text_field( (string) $payload[ $key ] ), 0, 32 );
		}
	}
	$bucket = $bucket ? sanitize_key( $bucket ) : gmdate( 'Y-m-d-H' );
	$key    = hash_hmac( 'sha256', $type . '|' . absint( $site_id ) . '|' . absint( $url_id ) . '|' . wp_json_encode( $allowed_payload ) . '|' . $bucket, wp_salt( 'auth' ) );
	$tables = bds_seoim_tables();
	$wpdb->query(
		$wpdb->prepare(
			"INSERT IGNORE INTO {$tables['jobs']} (idempotency_key,type,status,site_id,url_id,payload_json,attempt,max_attempts,available_at,created_at) VALUES (%s,%s,'pending',%d,%d,%s,0,3,%s,%s)",
			$key,
			$type,
			absint( $site_id ),
			absint( $url_id ),
			wp_json_encode( $allowed_payload ),
			current_time( 'mysql', true ),
			current_time( 'mysql', true )
		)
	);
	return absint( $wpdb->insert_id ?: $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['jobs']} WHERE idempotency_key = %s LIMIT 1", $key ) ) );
}

function bds_seoim_discover_posts( $limit = 100 ) {
	if ( ! bds_seoim_allows( 'crawl' ) ) {
		return 0;
	}
	$site_id = bds_seoim_ensure_system_site();
	$types   = get_post_types( array( 'public' => true ), 'names' );
	$types   = array_values( array_diff( $types, array( 'attachment', 'nav_menu_item' ) ) );
	$posts   = get_posts(
		array(
			'post_type'              => $types,
			'post_status'            => 'publish',
			'posts_per_page'         => min( 250, max( 1, absint( $limit ) ) ),
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$count = 0;
	foreach ( $posts as $post_id ) {
		$url_id = bds_seoim_upsert_url( $site_id, get_permalink( $post_id ), get_post_type( $post_id ), $post_id, get_post_type( $post_id ) );
		if ( $url_id ) {
			bds_seoim_enqueue( 'inspect_page', $site_id, $url_id, array(), gmdate( 'Y-m-d' ) );
			++$count;
		}
	}
	$home_id = bds_seoim_upsert_url( $site_id, home_url( '/' ), 'home', 0, 'home' );
	if ( $home_id ) {
		bds_seoim_enqueue( 'inspect_page', $site_id, $home_id, array(), gmdate( 'Y-m-d' ) );
	}
	foreach ( array( '/wp-sitemap.xml', '/robots.txt' ) as $path ) {
		$url_id = bds_seoim_upsert_url( $site_id, home_url( $path ), 'system', 0, ltrim( $path, '/.' ) );
		if ( $url_id ) {
			bds_seoim_enqueue( 'inspect_page', $site_id, $url_id, array(), gmdate( 'Y-m-d' ) );
		}
	}
	return $count;
}

function bds_seoim_on_publish( $new_status, $old_status, $post ) {
	if ( ! $post instanceof WP_Post || 'publish' !== $new_status || wp_is_post_revision( $post->ID ) || ! is_post_type_viewable( get_post_type_object( $post->post_type ) ) ) {
		return;
	}
	$site_id = bds_seoim_ensure_system_site();
	$url_id  = bds_seoim_upsert_url( $site_id, get_permalink( $post ), $post->post_type, $post->ID, $post->post_type );
	if ( ! $url_id ) {
		return;
	}
	bds_seoim_record_content_history( $site_id, $post );
	bds_seoim_enqueue( 'inspect_page', $site_id, $url_id, array(), gmdate( 'Y-m-d-H' ) );
	bds_seoim_enqueue( 'indexnow', $site_id, $url_id, array(), gmdate( 'Y-m-d-H' ) );
}
add_action( 'transition_post_status', 'bds_seoim_on_publish', 30, 3 );

function bds_seoim_record_content_history( $site_id, $post ) {
	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
		return 0;
	}
	global $wpdb;
	$tables  = bds_seoim_tables();
	$title   = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $post->post_title ) ) );
	$content = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $post->post_content ) ) );
	$topic   = strtolower( remove_accents( $title ) );
	$topic   = trim( preg_replace( '/[^a-z0-9]+/', ' ', $topic ) );
	$keyword = substr( sanitize_text_field( (string) get_post_meta( $post->ID, '_bds_primary_keyword', true ) ), 0, 200 );
	$subjects = array();
	foreach ( get_object_taxonomies( $post->post_type, 'names' ) as $taxonomy ) {
		$terms = wp_get_post_terms( $post->ID, $taxonomy, array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $terms ) ) {
			$subjects = array_merge( $subjects, array_map( 'sanitize_key', array_slice( $terms, 0, 20 ) ) );
		}
	}
	$subjects = array_slice( array_values( array_unique( array_filter( $subjects ) ) ), 0, 50 );
	$now      = current_time( 'mysql', true );
	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$tables['content']} (site_id,source_type,source_id,topic_fingerprint,content_hash,primary_keyword,subject_keys,published_at,last_reviewed_at) VALUES (%d,%s,%d,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE topic_fingerprint=VALUES(topic_fingerprint),content_hash=VALUES(content_hash),primary_keyword=VALUES(primary_keyword),subject_keys=VALUES(subject_keys),published_at=VALUES(published_at),last_reviewed_at=VALUES(last_reviewed_at)",
			absint( $site_id ),
			sanitize_key( $post->post_type ),
			absint( $post->ID ),
			hash( 'sha256', $topic ),
			hash( 'sha256', $title . "\n" . $content ),
			$keyword,
			wp_json_encode( $subjects ),
			get_post_time( 'Y-m-d H:i:s', true, $post ),
			$now
		)
	);
	return absint( $wpdb->insert_id ?: $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['content']} WHERE site_id=%d AND source_type=%s AND source_id=%d LIMIT 1", absint( $site_id ), sanitize_key( $post->post_type ), absint( $post->ID ) ) ) );
}

function bds_seoim_dom_value( DOMXPath $xpath, $expression, $attribute = '' ) {
	$nodes = $xpath->query( $expression );
	if ( ! $nodes || ! $nodes->length ) {
		return '';
	}
	$node = $nodes->item( 0 );
	$value = $attribute && $node instanceof DOMElement ? $node->getAttribute( $attribute ) : $node->textContent;
	return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $value ) ) );
}

function bds_seoim_parse_html( $html, $base_url ) {
	$result = array( 'title' => '', 'description' => '', 'canonical' => '', 'robots' => '', 'h1_count' => 0, 'word_count' => 0, 'schema_types' => array(), 'links' => array() );
	if ( ! class_exists( 'DOMDocument' ) || ! is_string( $html ) || '' === $html ) {
		return $result;
	}
	$previous = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$options  = defined( 'LIBXML_NONET' ) ? LIBXML_NONET : 0;
	$loaded   = $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, $options );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( ! $loaded ) {
		return $result;
	}
	$xpath = new DOMXPath( $dom );
	$result['title']       = substr( bds_seoim_dom_value( $xpath, '//title[1]' ), 0, 300 );
	$result['description'] = substr( bds_seoim_dom_value( $xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"][1]', 'content' ), 0, 500 );
	$result['canonical']   = substr( esc_url_raw( bds_seoim_dom_value( $xpath, '//link[contains(concat(" ",normalize-space(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"))," ")," canonical ")][1]', 'href' ), array( 'http', 'https' ) ), 0, 1000 );
	$result['robots']      = substr( strtolower( bds_seoim_dom_value( $xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots"][1]', 'content' ) ), 0, 120 );
	$h1s = $xpath->query( '//h1' );
	$result['h1_count'] = $h1s ? min( 65535, $h1s->length ) : 0;
	$body = bds_seoim_dom_value( $xpath, '//body[1]' );
	$result['word_count'] = min( 1000000, str_word_count( $body ) );
	$scripts = $xpath->query( '//script[@type="application/ld+json"]' );
	foreach ( $scripts ? $scripts : array() as $script ) {
		$json = json_decode( (string) $script->textContent, true );
		$items = isset( $json['@graph'] ) && is_array( $json['@graph'] ) ? $json['@graph'] : array( $json );
		foreach ( $items as $item ) {
			$type = is_array( $item ) ? ( $item['@type'] ?? '' ) : '';
			foreach ( is_array( $type ) ? $type : array( $type ) as $one ) {
				$one = sanitize_key( (string) $one );
				if ( $one ) {
					$result['schema_types'][] = $one;
				}
			}
		}
	}
	$base_host = strtolower( (string) wp_parse_url( $base_url, PHP_URL_HOST ) );
	$anchors   = $xpath->query( '//a[@href]' );
	foreach ( $anchors ? $anchors : array() as $anchor ) {
		if ( count( $result['links'] ) >= BDS_SEOIM_MAX_LINKS ) {
			break;
		}
		$href = trim( (string) $anchor->getAttribute( 'href' ) );
		if ( '' === $href || 0 === strpos( $href, '#' ) || 0 === stripos( $href, 'mailto:' ) || 0 === stripos( $href, 'tel:' ) ) {
			continue;
		}
		if ( 0 === strpos( $href, '/' ) ) {
			$href = (string) wp_parse_url( $base_url, PHP_URL_SCHEME ) . '://' . $base_host . $href;
		}
		$href = bds_seoim_normalize_url( $href );
		if ( $href && hash_equals( $base_host, strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) ) ) ) {
			$result['links'][ bds_seoim_url_hash( $href ) ] = $href;
		}
	}
	$result['schema_types'] = array_slice( array_values( array_unique( $result['schema_types'] ) ), 0, 20 );
	$result['links']        = array_slice( $result['links'], 0, BDS_SEOIM_MAX_LINKS, true );
	return $result;
}

function bds_seoim_issue_codes( $row, $parsed ) {
	$issues = array();
	$status = absint( $row['http_status'] ?? 0 );
	if ( $status < 200 || $status >= 400 ) {
		$issues[] = 'http_error';
	}
	$content_type = sanitize_key( (string) ( $row['content_type'] ?? '' ) );
	if ( in_array( $content_type, array( 'wp-sitemapxml', 'robotstxt' ), true ) ) {
		return $issues;
	}
	if ( empty( $parsed['title'] ) ) {
		$issues[] = 'missing_title';
	} elseif ( strlen( $parsed['title'] ) > 65 ) {
		$issues[] = 'long_title';
	}
	if ( empty( $parsed['description'] ) ) {
		$issues[] = 'missing_meta_description';
	}
	if ( 0 === absint( $parsed['h1_count'] ) ) {
		$issues[] = 'missing_h1';
	} elseif ( absint( $parsed['h1_count'] ) > 1 ) {
		$issues[] = 'multiple_h1';
	}
	if ( false !== strpos( (string) $parsed['robots'], 'noindex' ) ) {
		$issues[] = 'noindex';
	}
	if ( ! empty( $parsed['canonical'] ) && bds_seoim_normalize_url( $parsed['canonical'] ) !== bds_seoim_normalize_url( $row['url'] ?? '' ) ) {
		$issues[] = 'canonical_mismatch';
	}
	if ( empty( $parsed['schema_types'] ) ) {
		$issues[] = 'missing_structured_data';
	}
	if ( absint( $parsed['word_count'] ) > 0 && absint( $parsed['word_count'] ) < 150 ) {
		$issues[] = 'thin_content_signal';
	}
	if ( absint( $row['latency_ms'] ?? 0 ) > 1500 ) {
		$issues[] = 'slow_response_signal';
	}
	return array_values( array_unique( $issues ) );
}

function bds_seoim_inspect_url( $url_id ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$row    = $wpdb->get_row( $wpdb->prepare( "SELECT u.*, s.host FROM {$tables['urls']} u INNER JOIN {$tables['sites']} s ON s.id=u.site_id WHERE u.id=%d AND s.status='active' LIMIT 1", absint( $url_id ) ), ARRAY_A );
	if ( ! $row || ! bds_seoim_allows( 'crawl' ) ) {
		return new WP_Error( 'seoim_url_unavailable', 'URL is unavailable.', array( 'status' => 404 ) );
	}
	$url = bds_seoim_safe_public_url( $row['url'], $row['host'] );
	if ( ! $url ) {
		return new WP_Error( 'seoim_url_unsafe', 'URL failed the safety policy.' );
	}
	$started  = microtime( true );
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 10,
			'redirection'         => 0,
			'reject_unsafe_urls'  => true,
			'limit_response_size' => BDS_SEOIM_MAX_HTML,
			'user-agent'          => 'BrandDadSEOIntelligence/0.1 (+https://branddad.social/)',
			'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,text/plain;q=0.8' ),
		)
	);
	if ( is_wp_error( $response ) ) {
		$wpdb->update( $tables['urls'], array( 'last_checked_at' => current_time( 'mysql', true ), 'issues_json' => wp_json_encode( array( 'fetch_failed' ) ) ), array( 'id' => $url_id ), array( '%s', '%s' ), array( '%d' ) );
		return new WP_Error( 'seoim_fetch_failed', 'The page check failed.' );
	}
	$body    = (string) wp_remote_retrieve_body( $response );
	$status  = absint( wp_remote_retrieve_response_code( $response ) );
	$latency = max( 0, (int) round( ( microtime( true ) - $started ) * 1000 ) );
	$type    = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
	$parsed  = false !== strpos( $type, 'html' ) ? bds_seoim_parse_html( $body, $url ) : array( 'title' => '', 'description' => '', 'canonical' => '', 'robots' => '', 'h1_count' => 0, 'word_count' => 0, 'schema_types' => array(), 'links' => array() );
	$facts   = array( 'url' => $url, 'http_status' => $status, 'latency_ms' => $latency );
	$issues  = bds_seoim_issue_codes( $facts + $row, $parsed );
	if ( 'wp-sitemapxml' === sanitize_key( $row['content_type'] ) && 1 !== preg_match( '/<(?:urlset|sitemapindex)\b/i', $body ) ) {
		$issues[] = 'invalid_sitemap';
	}
	if ( 'robotstxt' === sanitize_key( $row['content_type'] ) && false === stripos( $body, 'user-agent:' ) ) {
		$issues[] = 'invalid_robots';
	}
	$issues = array_values( array_unique( $issues ) );
	$wpdb->update(
		$tables['urls'],
		array(
			'canonical_url'       => substr( (string) $parsed['canonical'], 0, 1000 ),
			'title'               => substr( (string) $parsed['title'], 0, 300 ),
			'meta_description'    => substr( (string) $parsed['description'], 0, 500 ),
			'robots_directive'    => substr( (string) $parsed['robots'], 0, 120 ),
			'schema_types'        => implode( ',', $parsed['schema_types'] ),
			'h1_count'            => absint( $parsed['h1_count'] ),
			'word_count'          => absint( $parsed['word_count'] ),
			'http_status'         => $status,
			'latency_ms'          => $latency,
			'content_bytes'       => strlen( $body ),
			'content_hash'        => hash( 'sha256', $body ),
			'issues_json'         => wp_json_encode( $issues ),
			'outbound_count'      => count( $parsed['links'] ),
			'last_checked_at'     => current_time( 'mysql', true ),
		),
		array( 'id' => absint( $url_id ) )
	);
	$wpdb->delete( $tables['links'], array( 'from_url_id' => absint( $url_id ) ), array( '%d' ) );
	$now = current_time( 'mysql', true );
	foreach ( $parsed['links'] as $hash => $link ) {
		$wpdb->insert( $tables['links'], array( 'from_url_id' => absint( $url_id ), 'to_url_hash' => $hash, 'to_url' => $link, 'internal' => 1, 'first_seen_at' => $now, 'last_seen_at' => $now ), array( '%d', '%s', '%s', '%d', '%s', '%s' ) );
	}
	return array( 'status' => $status, 'issues' => $issues );
}

function bds_seoim_recompute_links( $site_id ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$wpdb->query( $wpdb->prepare( "UPDATE {$tables['urls']} SET inbound_count=0 WHERE site_id=%d", absint( $site_id ) ) );
	$targets = $wpdb->get_results( $wpdb->prepare( "SELECT u.id, COUNT(l.id) AS inbound_count FROM {$tables['urls']} u LEFT JOIN {$tables['links']} l ON l.to_url_hash=u.url_hash WHERE u.site_id=%d GROUP BY u.id LIMIT 5000", absint( $site_id ) ), ARRAY_A );
	foreach ( $targets as $target ) {
		$wpdb->update( $tables['urls'], array( 'inbound_count' => absint( $target['inbound_count'] ) ), array( 'id' => absint( $target['id'] ) ), array( '%d' ), array( '%d' ) );
	}
	return count( $targets );
}

function bds_seoim_indexnow_ready() {
	$key      = defined( 'BDS_SEO_INDEXNOW_KEY' ) ? trim( (string) BDS_SEO_INDEXNOW_KEY ) : '';
	$location = defined( 'BDS_SEO_INDEXNOW_KEY_LOCATION' ) ? bds_seoim_normalize_url( BDS_SEO_INDEXNOW_KEY_LOCATION ) : '';
	return 1 === preg_match( '/^[A-Za-z0-9-]{8,128}$/', $key ) && $location && hash_equals( bds_seoim_host(), strtolower( (string) wp_parse_url( $location, PHP_URL_HOST ) ) );
}

function bds_seoim_indexnow_submit( $url_id ) {
	if ( ! bds_seoim_allows( 'providers' ) || ! bds_seoim_indexnow_ready() ) {
		return new WP_Error( 'seoim_indexnow_not_configured', 'IndexNow is not configured.' );
	}
	global $wpdb;
	$tables = bds_seoim_tables();
	$row    = $wpdb->get_row( $wpdb->prepare( "SELECT u.url,s.host FROM {$tables['urls']} u INNER JOIN {$tables['sites']} s ON s.id=u.site_id WHERE u.id=%d LIMIT 1", absint( $url_id ) ), ARRAY_A );
	$url    = $row ? bds_seoim_safe_public_url( $row['url'], $row['host'] ) : '';
	if ( ! $url ) {
		return new WP_Error( 'seoim_indexnow_url_denied', 'The URL is not eligible.' );
	}
	$response = wp_safe_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'timeout'     => 10,
			'redirection' => 0,
			'limit_response_size' => 65536,
			'headers'     => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'        => wp_json_encode( array( 'host' => $row['host'], 'key' => (string) BDS_SEO_INDEXNOW_KEY, 'keyLocation' => (string) BDS_SEO_INDEXNOW_KEY_LOCATION, 'urlList' => array( $url ) ) ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'seoim_indexnow_transport', 'IndexNow transport failed.' );
	}
	$code = absint( wp_remote_retrieve_response_code( $response ) );
	return in_array( $code, array( 200, 202 ), true ) ? array( 'status' => $code ) : new WP_Error( 'seoim_indexnow_rejected', 'IndexNow rejected the notification.' );
}

function bds_seoim_gsc_property() {
	return defined( 'BDS_SEO_GSC_PROPERTY' ) ? substr( sanitize_text_field( (string) BDS_SEO_GSC_PROPERTY ), 0, 500 ) : '';
}

function bds_seoim_remote_json( $response, $expected_status = 200 ) {
	if ( is_wp_error( $response ) || absint( wp_remote_retrieve_response_code( $response ) ) !== absint( $expected_status ) ) {
		return new WP_Error( 'seoim_provider_response', 'Provider request failed.' );
	}
	$content_type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
	if ( false === strpos( $content_type, 'application/json' ) ) {
		return new WP_Error( 'seoim_provider_content_type', 'Provider returned an unsupported response.' );
	}
	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	return is_array( $data ) ? $data : new WP_Error( 'seoim_provider_json', 'Provider returned invalid JSON.' );
}

function bds_seoim_gsc_token() {
	$cached = get_transient( 'bds_seoim_gsc_token_v1' );
	if ( is_string( $cached ) && strlen( $cached ) > 20 ) {
		return $cached;
	}
	if ( defined( 'BDS_SEO_GSC_ACCESS_TOKEN' ) && strlen( trim( (string) BDS_SEO_GSC_ACCESS_TOKEN ) ) > 20 ) {
		return trim( (string) BDS_SEO_GSC_ACCESS_TOKEN );
	}
	$required = array( 'BDS_SEO_GSC_CLIENT_ID', 'BDS_SEO_GSC_CLIENT_SECRET', 'BDS_SEO_GSC_REFRESH_TOKEN' );
	foreach ( $required as $constant ) {
		if ( ! defined( $constant ) || '' === trim( (string) constant( $constant ) ) ) {
			return '';
		}
	}
	$response = wp_safe_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout'     => 10,
			'redirection' => 0,
			'limit_response_size' => 32768,
			'body'        => array(
				'client_id'     => (string) BDS_SEO_GSC_CLIENT_ID,
				'client_secret' => (string) BDS_SEO_GSC_CLIENT_SECRET,
				'refresh_token' => (string) BDS_SEO_GSC_REFRESH_TOKEN,
				'grant_type'    => 'refresh_token',
			),
		)
	);
	$data  = bds_seoim_remote_json( $response );
	if ( is_wp_error( $data ) ) {
		return '';
	}
	$token = is_array( $data ) ? (string) ( $data['access_token'] ?? '' ) : '';
	if ( strlen( $token ) < 20 ) {
		return '';
	}
	set_transient( 'bds_seoim_gsc_token_v1', $token, max( 60, min( 3300, absint( $data['expires_in'] ?? 3600 ) - 60 ) ) );
	return $token;
}

function bds_seoim_gsc_ready() {
	$direct = defined( 'BDS_SEO_GSC_ACCESS_TOKEN' ) && strlen( trim( (string) BDS_SEO_GSC_ACCESS_TOKEN ) ) > 20;
	$refresh = defined( 'BDS_SEO_GSC_CLIENT_ID' ) && '' !== trim( (string) BDS_SEO_GSC_CLIENT_ID )
		&& defined( 'BDS_SEO_GSC_CLIENT_SECRET' ) && '' !== trim( (string) BDS_SEO_GSC_CLIENT_SECRET )
		&& defined( 'BDS_SEO_GSC_REFRESH_TOKEN' ) && '' !== trim( (string) BDS_SEO_GSC_REFRESH_TOKEN );
	return '' !== bds_seoim_gsc_property() && ( $direct || $refresh );
}

function bds_seoim_gsc_sync( $site_id, $payload ) {
	if ( ! bds_seoim_allows( 'providers' ) || ! bds_seoim_gsc_ready() ) {
		return new WP_Error( 'seoim_gsc_not_configured', 'Search Console is not configured.' );
	}
	$token = bds_seoim_gsc_token();
	if ( ! $token ) {
		return new WP_Error( 'seoim_gsc_auth_failed', 'Search Console authorization failed.' );
	}
	$end   = ! empty( $payload['end_date'] ) && 1 === preg_match( '/^20\d{2}-\d{2}-\d{2}$/', $payload['end_date'] ) ? $payload['end_date'] : gmdate( 'Y-m-d', strtotime( '-3 days' ) );
	$start = ! empty( $payload['start_date'] ) && 1 === preg_match( '/^20\d{2}-\d{2}-\d{2}$/', $payload['start_date'] ) ? $payload['start_date'] : gmdate( 'Y-m-d', strtotime( $end . ' -27 days' ) );
	$type  = in_array( $payload['search_type'] ?? 'web', array( 'web', 'image', 'video', 'news', 'discover', 'googleNews' ), true ) ? $payload['search_type'] : 'web';
	$url   = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( bds_seoim_gsc_property() ) . '/searchAnalytics/query';
	$response = wp_safe_remote_post(
		$url,
		array(
			'timeout'     => 20,
			'redirection' => 0,
			'limit_response_size' => 2097152,
			'headers'     => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
			'body'        => wp_json_encode( array( 'startDate' => $start, 'endDate' => $end, 'dimensions' => array( 'date', 'page', 'query', 'country', 'device' ), 'type' => $type, 'dataState' => 'final', 'rowLimit' => 2500, 'startRow' => 0 ) ),
		)
	);
	$data = bds_seoim_remote_json( $response );
	if ( is_wp_error( $data ) ) {
		return new WP_Error( 'seoim_gsc_query_failed', 'Search Console query failed.' );
	}
	$rows = is_array( $data ) && is_array( $data['rows'] ?? null ) ? array_slice( $data['rows'], 0, 2500 ) : array();
	global $wpdb;
	$tables = bds_seoim_tables();
	$saved  = 0;
	foreach ( $rows as $row ) {
		$keys = is_array( $row['keys'] ?? null ) ? $row['keys'] : array();
		if ( count( $keys ) < 5 ) {
			continue;
		}
		$date    = 1 === preg_match( '/^20\d{2}-\d{2}-\d{2}$/', (string) $keys[0] ) ? (string) $keys[0] : '';
		$page    = bds_seoim_normalize_url( (string) $keys[1] );
		$query   = substr( sanitize_text_field( (string) $keys[2] ), 0, 300 );
		$country = 1 === preg_match( '/^[a-z]{3}$/', strtolower( (string) $keys[3] ) ) ? strtolower( (string) $keys[3] ) : '';
		$device  = in_array( strtolower( (string) $keys[4] ), array( 'desktop', 'mobile', 'tablet' ), true ) ? strtolower( (string) $keys[4] ) : '';
		if ( ! $date || ! $page ) {
			continue;
		}
		$url_id = absint( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['urls']} WHERE site_id=%d AND url_hash=%s LIMIT 1", absint( $site_id ), bds_seoim_url_hash( $page ) ) ) );
		if ( ! $url_id ) {
			$url_id = bds_seoim_upsert_url( $site_id, $page, 'gsc', 0, 'search_result' );
		}
		$wpdb->replace(
			$tables['metrics'],
			array(
				'site_id' => absint( $site_id ), 'url_id' => $url_id, 'metric_date' => $date,
				'query_hash' => hash_hmac( 'sha256', $query, wp_salt( 'auth' ) ), 'query_text' => $query,
				'country' => $country, 'device' => $device, 'search_type' => $type,
				'clicks' => max( 0, (float) ( $row['clicks'] ?? 0 ) ), 'impressions' => max( 0, (float) ( $row['impressions'] ?? 0 ) ),
				'ctr' => max( 0, min( 1, (float) ( $row['ctr'] ?? 0 ) ) ), 'position' => max( 0, (float) ( $row['position'] ?? 0 ) ),
				'source' => 'gsc', 'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%s', '%s' )
		);
		++$saved;
	}
	return array( 'rows_saved' => $saved, 'truncated' => count( $rows ) >= 2500, 'start_date' => $start, 'end_date' => $end, 'search_type' => $type );
}

function bds_seoim_gsc_inspect( $url_id ) {
	if ( ! bds_seoim_allows( 'providers' ) || ! bds_seoim_gsc_ready() ) {
		return new WP_Error( 'seoim_gsc_not_configured', 'Search Console is not configured.' );
	}
	global $wpdb;
	$tables = bds_seoim_tables();
	$row    = $wpdb->get_row( $wpdb->prepare( "SELECT u.url,s.host FROM {$tables['urls']} u INNER JOIN {$tables['sites']} s ON s.id=u.site_id WHERE u.id=%d LIMIT 1", absint( $url_id ) ), ARRAY_A );
	$url    = $row ? bds_seoim_safe_public_url( $row['url'], $row['host'] ) : '';
	$token  = bds_seoim_gsc_token();
	if ( ! $url || ! $token ) {
		return new WP_Error( 'seoim_gsc_inspection_denied', 'URL inspection is unavailable.' );
	}
	$response = wp_safe_remote_post(
		'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect',
		array( 'timeout' => 15, 'redirection' => 0, 'limit_response_size' => 262144, 'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( array( 'inspectionUrl' => $url, 'siteUrl' => bds_seoim_gsc_property(), 'languageCode' => 'en-US' ) ) )
	);
	$data = bds_seoim_remote_json( $response );
	if ( is_wp_error( $data ) ) {
		return new WP_Error( 'seoim_gsc_inspection_failed', 'URL inspection failed.' );
	}
	$verdict = sanitize_key( (string) ( $data['inspectionResult']['indexStatusResult']['verdict'] ?? '' ) );
	$state   = 'pass' === $verdict ? 'verified_indexed' : ( $verdict ? 'verified_not_indexed' : 'inspection_unavailable' );
	$wpdb->update( $tables['urls'], array( 'index_state' => $state, 'index_source' => 'gsc', 'last_index_checked_at' => current_time( 'mysql', true ) ), array( 'id' => absint( $url_id ) ), array( '%s', '%s', '%s' ), array( '%d' ) );
	return array( 'index_state' => $state );
}

function bds_seoim_gsc_sitemaps( $site_id ) {
	if ( ! bds_seoim_allows( 'providers' ) || ! bds_seoim_gsc_ready() ) {
		return new WP_Error( 'seoim_gsc_not_configured', 'Search Console is not configured.' );
	}
	$token = bds_seoim_gsc_token();
	if ( ! $token ) {
		return new WP_Error( 'seoim_gsc_auth_failed', 'Search Console authorization failed.' );
	}
	$url = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( bds_seoim_gsc_property() ) . '/sitemaps';
	$response = wp_safe_remote_get( $url, array( 'timeout' => 15, 'redirection' => 0, 'limit_response_size' => 1048576, 'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ) ) );
	$data = bds_seoim_remote_json( $response );
	if ( is_wp_error( $data ) ) {
		return new WP_Error( 'seoim_gsc_sitemaps_failed', 'Search Console sitemap status failed.' );
	}
	$items = array();
	foreach ( array_slice( is_array( $data['sitemap'] ?? null ) ? $data['sitemap'] : array(), 0, 100 ) as $item ) {
		$path = bds_seoim_normalize_url( (string) ( $item['path'] ?? '' ) );
		if ( ! $path || ! hash_equals( bds_seoim_host(), strtolower( (string) wp_parse_url( $path, PHP_URL_HOST ) ) ) ) {
			continue;
		}
		$items[] = array(
			'path' => $path,
			'last_submitted' => substr( sanitize_text_field( (string) ( $item['lastSubmitted'] ?? '' ) ), 0, 40 ),
			'last_downloaded' => substr( sanitize_text_field( (string) ( $item['lastDownloaded'] ?? '' ) ), 0, 40 ),
			'pending' => ! empty( $item['isPending'] ),
			'errors' => absint( $item['errors'] ?? 0 ),
			'warnings' => absint( $item['warnings'] ?? 0 ),
			'type' => substr( sanitize_key( (string) ( $item['type'] ?? '' ) ), 0, 32 ),
		);
	}
	$stored = get_option( 'bds_seoim_gsc_sitemaps_v1', array() );
	$stored = is_array( $stored ) ? $stored : array();
	$stored[ absint( $site_id ) ] = array( 'checked_at' => gmdate( 'c' ), 'items' => $items );
	update_option( 'bds_seoim_gsc_sitemaps_v1', $stored, false );
	return array( 'sitemaps' => count( $items ) );
}

function bds_seoim_gsc_submit_sitemaps( $site_id ) {
	$allowed = defined( 'BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT' ) && true === BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT;
	if ( ! $allowed || ! bds_seoim_allows( 'providers' ) || ! bds_seoim_gsc_ready() ) {
		return new WP_Error( 'seoim_gsc_submit_disabled', 'Search Console sitemap submission is disabled.' );
	}
	$token = bds_seoim_gsc_token();
	if ( ! $token ) {
		return new WP_Error( 'seoim_gsc_auth_failed', 'Search Console authorization failed.' );
	}
	$submitted = 0;
	foreach ( array( home_url( '/wp-sitemap.xml' ), home_url( '/branddad-news-sitemap.xml' ) ) as $sitemap ) {
		$endpoint = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( bds_seoim_gsc_property() ) . '/sitemaps/' . rawurlencode( $sitemap );
		$response = wp_safe_remote_request( $endpoint, array( 'method' => 'PUT', 'timeout' => 15, 'redirection' => 0, 'limit_response_size' => 65536, 'headers' => array( 'Authorization' => 'Bearer ' . $token ) ) );
		if ( is_wp_error( $response ) || ! in_array( absint( wp_remote_retrieve_response_code( $response ) ), array( 200, 204 ), true ) ) {
			return new WP_Error( 'seoim_gsc_submit_failed', 'Search Console sitemap submission failed.' );
		}
		++$submitted;
	}
	bds_seoim_audit( 'sitemaps_submitted', 'site', absint( $site_id ), array( 'status' => 'completed', 'source' => 'gsc' ), 0 );
	return array( 'submitted' => $submitted );
}

function bds_seoim_execute_job( $job ) {
	$payload = json_decode( (string) ( $job['payload_json'] ?? '' ), true );
	$payload = is_array( $payload ) ? $payload : array();
	switch ( $job['type'] ) {
		case 'inspect_page': return bds_seoim_inspect_url( $job['url_id'] );
		case 'indexnow': return bds_seoim_indexnow_submit( $job['url_id'] );
		case 'gsc_sync': return bds_seoim_gsc_sync( $job['site_id'], $payload );
		case 'gsc_inspect': return bds_seoim_gsc_inspect( $job['url_id'] );
		case 'gsc_sitemaps': return bds_seoim_gsc_sitemaps( $job['site_id'] );
		case 'gsc_submit_sitemaps': return bds_seoim_gsc_submit_sitemaps( $job['site_id'] );
		case 'recompute_links': return array( 'urls' => bds_seoim_recompute_links( $job['site_id'] ) );
		case 'monthly_summary': return bds_seoim_store_monthly_summary( $job['site_id'] );
	}
	return new WP_Error( 'seoim_unknown_job', 'Unknown job.' );
}

/** Enforce the configured local daily budget before an outbound or crawl job runs. */
function bds_seoim_job_budget_allowed( $job ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$type   = sanitize_key( (string) ( $job['type'] ?? '' ) );
	$site_id = absint( $job['site_id'] ?? 0 );
	$fetch_types    = array( 'inspect_page' );
	$provider_types = array( 'indexnow', 'gsc_sync', 'gsc_inspect', 'gsc_sitemaps', 'gsc_submit_sitemaps' );
	if ( ! $site_id || ( ! in_array( $type, $fetch_types, true ) && ! in_array( $type, $provider_types, true ) ) ) {
		return true;
	}
	$site = $wpdb->get_row( $wpdb->prepare( "SELECT daily_fetch_limit,daily_provider_limit FROM {$tables['sites']} WHERE id=%d AND status='active' LIMIT 1", $site_id ), ARRAY_A );
	if ( ! $site ) {
		return new WP_Error( 'seoim_site_unavailable', 'Website is unavailable.' );
	}
	$is_provider = in_array( $type, $provider_types, true );
	$limit       = absint( $is_provider ? $site['daily_provider_limit'] : $site['daily_fetch_limit'] );
	$allowed     = $is_provider ? $provider_types : $fetch_types;
	$placeholders = implode( ',', array_fill( 0, count( $allowed ), '%s' ) );
	$since       = gmdate( 'Y-m-d 00:00:00' );
	$params      = array_merge( array( $site_id ), $allowed, array( $since ) );
	$count       = absint(
		$wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$tables['jobs']} WHERE site_id=%d AND type IN ($placeholders) AND status IN ('running','completed','failed') AND COALESCE(finished_at,locked_at,created_at)>=%s",
				$params
			)
		)
	);
	return $limit > 0 && $count <= $limit ? true : new WP_Error( $is_provider ? 'seoim_provider_budget_exhausted' : 'seoim_fetch_budget_exhausted', 'Daily website budget is exhausted.' );
}

function bds_seoim_run_jobs() {
	if ( ! bds_seoim_enabled() ) {
		return;
	}
	global $wpdb;
	$tables = bds_seoim_tables();
	$now    = current_time( 'mysql', true );
	$stale  = gmdate( 'Y-m-d H:i:s', time() - 30 * MINUTE_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( "UPDATE {$tables['jobs']} SET status=CASE WHEN attempt<max_attempts THEN 'pending' ELSE 'failed' END,available_at=%s,locked_at=NULL,error_code='stale_lock' WHERE status='running' AND locked_at<%s", $now, $stale ) );
	$jobs   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$tables['jobs']} WHERE status='pending' AND available_at<=%s ORDER BY id ASC LIMIT %d", $now, BDS_SEOIM_MAX_JOBS_RUN ), ARRAY_A );
	foreach ( $jobs as $job ) {
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE {$tables['jobs']} SET status='running', locked_at=%s, attempt=attempt+1 WHERE id=%d AND status='pending'", $now, absint( $job['id'] ) ) );
		if ( 1 !== $claimed ) {
			continue;
		}
		$budget = bds_seoim_job_budget_allowed( $job );
		if ( is_wp_error( $budget ) ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$tables['jobs']} SET status='pending',attempt=GREATEST(0,attempt-1),available_at=%s,locked_at=NULL,error_code=%s WHERE id=%d AND status='running'",
					gmdate( 'Y-m-d H:i:s', strtotime( 'tomorrow 00:10 UTC' ) ),
					substr( sanitize_key( $budget->get_error_code() ), 0, 80 ),
					absint( $job['id'] )
				)
			);
			continue;
		}
		$result = bds_seoim_execute_job( $job );
		if ( is_wp_error( $result ) ) {
			$attempt = absint( $job['attempt'] ) + 1;
			$retry   = $attempt < absint( $job['max_attempts'] );
			$wpdb->update(
				$tables['jobs'],
				array( 'status' => $retry ? 'pending' : 'failed', 'available_at' => gmdate( 'Y-m-d H:i:s', time() + min( DAY_IN_SECONDS, 300 * ( 2 ** max( 0, $attempt - 1 ) ) ) ), 'locked_at' => null, 'finished_at' => $retry ? null : current_time( 'mysql', true ), 'error_code' => substr( sanitize_key( $result->get_error_code() ), 0, 80 ) ),
				array( 'id' => absint( $job['id'] ) )
			);
		} else {
			$wpdb->update( $tables['jobs'], array( 'status' => 'completed', 'locked_at' => null, 'finished_at' => current_time( 'mysql', true ), 'error_code' => '' ), array( 'id' => absint( $job['id'] ) ) );
		}
	}
}
add_action( 'bds_seoim_worker', 'bds_seoim_run_jobs' );

/** Queue one bounded home-page monitor for each explicitly connected customer site. */
function bds_seoim_enqueue_customer_monitors( $limit = 100 ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$limit  = min( 250, max( 1, absint( $limit ) ) );
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT s.id,u.id url_id FROM {$tables['sites']} s INNER JOIN {$tables['urls']} u ON u.site_id=s.id AND u.content_type='home' WHERE s.owner_user_id>0 AND s.status='active' AND s.authorization_status='declared' ORDER BY s.id ASC LIMIT %d",
			$limit
		),
		ARRAY_A
	);
	$count = 0;
	foreach ( $rows as $row ) {
		if ( bds_seoim_enqueue( 'inspect_page', absint( $row['id'] ), absint( $row['url_id'] ), array(), gmdate( 'Y-m-d' ) ) ) {
			++$count;
		}
	}
	return $count;
}

function bds_seoim_daily() {
	$count   = bds_seoim_discover_posts( 100 );
	$site_id = bds_seoim_ensure_system_site();
	bds_seoim_enqueue_customer_monitors( 100 );
	bds_seoim_enqueue( 'recompute_links', $site_id, 0, array(), gmdate( 'Y-m-d' ) );
	if ( bds_seoim_gsc_ready() ) {
		bds_seoim_enqueue( 'gsc_sync', $site_id, 0, array(), gmdate( 'Y-m-d' ) );
		bds_seoim_enqueue( 'gsc_sitemaps', $site_id, 0, array(), gmdate( 'Y-m-d' ) );
		bds_seoim_enqueue_index_inspections( $site_id, 10 );
	}
	bds_seoim_audit( 'daily_discovery', 'site', $site_id, array( 'status' => 'queued', 'reason' => (string) $count ), 0 );
}
add_action( 'bds_seoim_daily', 'bds_seoim_daily' );

function bds_seoim_enqueue_index_inspections( $site_id, $limit = 10 ) {
	if ( ! bds_seoim_gsc_ready() || ! bds_seoim_allows( 'providers' ) ) {
		return 0;
	}
	global $wpdb;
	$tables = bds_seoim_tables();
	$limit  = min( 20, max( 1, absint( $limit ) ) );
	$rows   = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$tables['urls']} WHERE site_id=%d AND http_status BETWEEN 200 AND 299 AND robots_directive NOT LIKE %s ORDER BY COALESCE(last_index_checked_at,'1970-01-01 00:00:00') ASC,id ASC LIMIT %d", absint( $site_id ), '%noindex%', $limit ) );
	$count  = 0;
	foreach ( $rows as $url_id ) {
		if ( bds_seoim_enqueue( 'gsc_inspect', $site_id, absint( $url_id ), array(), gmdate( 'Y-m-d' ) ) ) {
			++$count;
		}
	}
	return $count;
}

function bds_seoim_weekly() {
	$site_id = bds_seoim_ensure_system_site();
	bds_seoim_enqueue( 'recompute_links', $site_id, 0, array(), gmdate( 'o-W' ) );
	if ( bds_seoim_gsc_ready() ) {
		bds_seoim_enqueue( 'gsc_sync', $site_id, 0, array( 'start_date' => gmdate( 'Y-m-d', strtotime( '-56 days' ) ), 'end_date' => gmdate( 'Y-m-d', strtotime( '-3 days' ) ), 'search_type' => 'web' ), gmdate( 'o-W' ) );
	}
}
add_action( 'bds_seoim_weekly', 'bds_seoim_weekly' );

function bds_seoim_monthly() {
	bds_seoim_enqueue( 'monthly_summary', bds_seoim_ensure_system_site(), 0, array(), gmdate( 'Y-m' ) );
	bds_seoim_cleanup_retention();
}
add_action( 'bds_seoim_monthly', 'bds_seoim_monthly' );

function bds_seoim_store_monthly_summary( $site_id ) {
	$summary = bds_seoim_summary( absint( $site_id ) );
	$reports = get_option( 'bds_seoim_monthly_reports_v1', array() );
	$reports = is_array( $reports ) ? $reports : array();
	$key     = absint( $site_id ) . '|' . gmdate( 'Y-m' );
	$reports[ $key ] = array(
		'generated_at' => gmdate( 'c' ),
		'site'         => sanitize_text_field( (string) ( $summary['site']['host'] ?? '' ) ),
		'inventory'    => $summary['inventory'],
		'search_28d'   => $summary['search_28d'],
		'issues'       => array_slice( $summary['technical_issues'], 0, 50, true ),
	);
	if ( count( $reports ) > 48 ) {
		$reports = array_slice( $reports, -48, null, true );
	}
	update_option( 'bds_seoim_monthly_reports_v1', $reports, false );
	return array( 'stored' => true, 'period' => gmdate( 'Y-m' ) );
}

function bds_seoim_cleanup_retention() {
	global $wpdb;
	$tables = bds_seoim_tables();
	$metrics_before = gmdate( 'Y-m-d', strtotime( '-16 months' ) );
	$audit_before   = gmdate( 'Y-m-d H:i:s', strtotime( '-24 months' ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$tables['metrics']} WHERE metric_date<%s LIMIT 5000", $metrics_before ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$tables['audit']} WHERE created_at<%s LIMIT 5000", $audit_before ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$tables['jobs']} WHERE status IN ('completed','failed') AND finished_at IS NOT NULL AND finished_at<%s LIMIT 5000", $audit_before ) );
}

function bds_seoim_cron_schedules( $schedules ) {
	$schedules['bds_seoim_15min'] = array( 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'Every 15 minutes (BrandDad SEO)' );
	$schedules['bds_seoim_weekly'] = array( 'interval' => 7 * DAY_IN_SECONDS, 'display' => 'Every 7 days (BrandDad SEO)' );
	$schedules['bds_seoim_monthly'] = array( 'interval' => 30 * DAY_IN_SECONDS, 'display' => 'Every 30 days (BrandDad SEO)' );
	return $schedules;
}
add_filter( 'cron_schedules', 'bds_seoim_cron_schedules' );

function bds_seoim_schedule() {
	if ( ! bds_seoim_enabled() ) {
		return;
	}
	if ( ! wp_next_scheduled( 'bds_seoim_worker' ) ) {
		wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'bds_seoim_15min', 'bds_seoim_worker' );
	}
	if ( ! wp_next_scheduled( 'bds_seoim_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bds_seoim_daily' );
	}
	if ( ! wp_next_scheduled( 'bds_seoim_weekly' ) ) {
		wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'bds_seoim_weekly', 'bds_seoim_weekly' );
	}
	if ( ! wp_next_scheduled( 'bds_seoim_monthly' ) ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'bds_seoim_monthly', 'bds_seoim_monthly' );
	}
}
add_action( 'init', 'bds_seoim_schedule', 20 );

function bds_seoim_provider_readiness() {
	return array(
		'google_search_console' => array( 'configured' => bds_seoim_gsc_ready(), 'source' => 'official_api', 'supports' => array( 'search_analytics', 'url_inspection', 'sitemap_status', 'optional_sitemap_submit' ) ),
		'indexnow'              => array( 'configured' => bds_seoim_indexnow_ready(), 'source' => 'official_api', 'supports' => array( 'url_notifications' ) ),
		'warpindex'             => array( 'configured' => has_filter( 'bds_seoim_warpindex_adapter' ), 'source' => 'adapter_required', 'supports' => array() ),
		'ranklytics'            => array( 'configured' => has_filter( 'bds_seoim_ranklytics_adapter' ), 'source' => 'adapter_required', 'supports' => array() ),
		'money_robot'           => array( 'configured' => false, 'source' => 'retained_no_spam_automation', 'supports' => array() ),
		'formwise'              => array( 'configured' => function_exists( 'bds_ai_exec_create_job' ), 'source' => 'existing_ai_execution', 'supports' => array( 'approved_seo_assistance' ) ),
		'make'                  => array( 'configured' => false, 'source' => 'scenario_authorization_required', 'supports' => array() ),
		'marky'                 => array( 'configured' => false, 'source' => 'separate_social_provider', 'supports' => array() ),
	);
}

function bds_seoim_opportunities( $site_id, $limit = 25 ) {
	global $wpdb;
	$tables = bds_seoim_tables();
	$limit  = min( 100, max( 1, absint( $limit ) ) );
	$since  = gmdate( 'Y-m-d', strtotime( '-28 days' ) );
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT m.url_id,m.query_text,SUM(m.clicks) clicks,SUM(m.impressions) impressions,CASE WHEN SUM(m.impressions)>0 THEN SUM(m.clicks)/SUM(m.impressions) ELSE 0 END ctr,CASE WHEN SUM(m.impressions)>0 THEN SUM(m.position*m.impressions)/SUM(m.impressions) ELSE 0 END position,u.url FROM {$tables['metrics']} m INNER JOIN {$tables['urls']} u ON u.id=m.url_id WHERE m.site_id=%d AND m.metric_date>=%s GROUP BY m.url_id,m.query_hash,m.query_text,u.url HAVING impressions>=10 AND ((position>=4 AND position<=20) OR ctr<0.02) ORDER BY impressions DESC LIMIT %d",
			absint( $site_id ),
			$since,
			$limit
		),
		ARRAY_A
	);
	$result = array();
	foreach ( $rows as $row ) {
		$result[] = array(
			'type' => (float) $row['position'] >= 4 && (float) $row['position'] <= 20 ? 'near_first_page' : 'high_impression_low_ctr',
			'url' => esc_url_raw( $row['url'] ), 'query' => sanitize_text_field( $row['query_text'] ),
			'clicks' => (float) $row['clicks'], 'impressions' => (float) $row['impressions'], 'ctr' => (float) $row['ctr'], 'position' => (float) $row['position'],
			'source' => 'google_search_console', 'verified' => true,
		);
	}
	$declines = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT m.url_id,u.url,SUM(CASE WHEN m.metric_date>=%s THEN m.clicks ELSE 0 END) current_clicks,SUM(CASE WHEN m.metric_date<%s THEN m.clicks ELSE 0 END) previous_clicks FROM {$tables['metrics']} m INNER JOIN {$tables['urls']} u ON u.id=m.url_id WHERE m.site_id=%d AND m.metric_date>=%s GROUP BY m.url_id,u.url HAVING previous_clicks>=5 AND current_clicks<(previous_clicks*0.7) ORDER BY previous_clicks DESC LIMIT 10",
			gmdate( 'Y-m-d', strtotime( '-28 days' ) ),
			gmdate( 'Y-m-d', strtotime( '-28 days' ) ),
			absint( $site_id ),
			gmdate( 'Y-m-d', strtotime( '-56 days' ) )
		),
		ARRAY_A
	);
	foreach ( $declines as $row ) {
		$result[] = array( 'type' => 'declining_clicks', 'url' => esc_url_raw( $row['url'] ), 'query' => '', 'clicks' => (float) $row['current_clicks'], 'previous_clicks' => (float) $row['previous_clicks'], 'impressions' => 0, 'ctr' => 0, 'position' => 0, 'source' => 'google_search_console', 'verified' => true );
	}
	$cannibal = $wpdb->get_results( $wpdb->prepare( "SELECT MAX(query_text) query_text,COUNT(DISTINCT url_id) competing_urls,SUM(impressions) impressions FROM {$tables['metrics']} WHERE site_id=%d AND metric_date>=%s AND query_text<>'' GROUP BY query_hash HAVING competing_urls>1 ORDER BY impressions DESC LIMIT 10", absint( $site_id ), $since ), ARRAY_A );
	foreach ( $cannibal as $row ) {
		$result[] = array( 'type' => 'keyword_cannibalization', 'url' => '', 'query' => sanitize_text_field( $row['query_text'] ), 'clicks' => 0, 'impressions' => (float) $row['impressions'], 'ctr' => 0, 'position' => 0, 'competing_urls' => absint( $row['competing_urls'] ), 'source' => 'google_search_console', 'verified' => true );
	}
	$orphans = $wpdb->get_results( $wpdb->prepare( "SELECT url FROM {$tables['urls']} WHERE site_id=%d AND inbound_count=0 AND last_checked_at IS NOT NULL AND content_type NOT IN ('home','wp-sitemapxml','robotstxt') ORDER BY last_checked_at DESC LIMIT 10", absint( $site_id ) ), ARRAY_A );
	foreach ( $orphans as $row ) {
		$result[] = array( 'type' => 'missing_internal_links', 'url' => esc_url_raw( $row['url'] ), 'query' => '', 'clicks' => 0, 'impressions' => 0, 'ctr' => 0, 'position' => 0, 'source' => 'verified_link_graph', 'verified' => true );
	}
	$duplicates = $wpdb->get_results( $wpdb->prepare( "SELECT topic_fingerprint,COUNT(*) duplicate_count FROM {$tables['content']} WHERE site_id=%d GROUP BY topic_fingerprint HAVING duplicate_count>1 ORDER BY duplicate_count DESC LIMIT 10", absint( $site_id ) ), ARRAY_A );
	foreach ( $duplicates as $row ) {
		$result[] = array( 'type' => 'duplicate_topic_fingerprint', 'url' => '', 'query' => '', 'clicks' => 0, 'impressions' => 0, 'ctr' => 0, 'position' => 0, 'duplicate_count' => absint( $row['duplicate_count'] ), 'source' => 'editorial_history', 'verified' => true );
	}
	return array_slice( $result, 0, $limit );
}

function bds_seoim_summary( $site_id = 0 ) {
	global $wpdb;
	$tables  = bds_seoim_tables();
	$site_id = absint( $site_id ?: bds_seoim_ensure_system_site() );
	$site    = $wpdb->get_row( $wpdb->prepare( "SELECT id,host,label,status FROM {$tables['sites']} WHERE id=%d LIMIT 1", $site_id ), ARRAY_A );
	$urls    = absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tables['urls']} WHERE site_id=%d", $site_id ) ) );
	$checked = absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tables['urls']} WHERE site_id=%d AND last_checked_at IS NOT NULL", $site_id ) ) );
	$indexed = absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tables['urls']} WHERE site_id=%d AND index_state='verified_indexed'", $site_id ) ) );
	$not_indexed = absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tables['urls']} WHERE site_id=%d AND index_state='verified_not_indexed'", $site_id ) ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT issues_json FROM {$tables['urls']} WHERE site_id=%d AND issues_json IS NOT NULL LIMIT 1000", $site_id ), ARRAY_A );
	$issues = array();
	foreach ( $rows as $row ) {
		foreach ( (array) json_decode( (string) $row['issues_json'], true ) as $issue ) {
			$issue = sanitize_key( (string) $issue );
			if ( $issue ) {
				$issues[ $issue ] = absint( $issues[ $issue ] ?? 0 ) + 1;
			}
		}
	}
	$since = gmdate( 'Y-m-d', strtotime( '-28 days' ) );
	$search = $wpdb->get_row( $wpdb->prepare( "SELECT COALESCE(SUM(clicks),0) clicks,COALESCE(SUM(impressions),0) impressions,CASE WHEN SUM(impressions)>0 THEN SUM(clicks)/SUM(impressions) ELSE 0 END ctr,CASE WHEN SUM(impressions)>0 THEN SUM(position*impressions)/SUM(impressions) ELSE 0 END position FROM {$tables['metrics']} WHERE site_id=%d AND metric_date>=%s", $site_id, $since ), ARRAY_A );
	$jobs = $wpdb->get_results( $wpdb->prepare( "SELECT status,COUNT(*) count FROM {$tables['jobs']} WHERE site_id=%d GROUP BY status", $site_id ), ARRAY_A );
	$sitemap_status = get_option( 'bds_seoim_gsc_sitemaps_v1', array() );
	$sitemap_status = is_array( $sitemap_status ) && is_array( $sitemap_status[ $site_id ] ?? null ) ? $sitemap_status[ $site_id ] : array( 'checked_at' => '', 'items' => array() );
	return array(
		'version' => BDS_SEOIM_VERSION,
		'site' => $site ?: array(),
		'inventory' => array( 'total_urls' => $urls, 'checked_urls' => $checked, 'verified_indexed' => $indexed, 'verified_not_indexed' => $not_indexed, 'index_unknown' => max( 0, $urls - $indexed - $not_indexed ) ),
		'search_28d' => array( 'clicks' => (float) ( $search['clicks'] ?? 0 ), 'impressions' => (float) ( $search['impressions'] ?? 0 ), 'ctr' => (float) ( $search['ctr'] ?? 0 ), 'average_position' => (float) ( $search['position'] ?? 0 ), 'source' => 'google_search_console', 'available' => bds_seoim_gsc_ready() ),
		'technical_issues' => $issues,
		'issue_scan_truncated' => count( $rows ) >= 1000,
		'jobs' => array_column( $jobs, 'count', 'status' ),
		'providers' => bds_seoim_provider_readiness(),
		'sitemaps' => $sitemap_status,
		'controls' => bds_seoim_state(),
		'schedules' => array( 'worker' => wp_next_scheduled( 'bds_seoim_worker' ), 'daily' => wp_next_scheduled( 'bds_seoim_daily' ), 'weekly' => wp_next_scheduled( 'bds_seoim_weekly' ), 'monthly' => wp_next_scheduled( 'bds_seoim_monthly' ) ),
		'note' => 'Search and index figures are shown only from connected verified sources. Unknown is not treated as unindexed.',
	);
}

function bds_seoim_admin_permission() {
	return is_user_logged_in() && current_user_can( 'manage_options' );
}

function bds_seoim_user_entitled( $user_id ) {
	$allowed = false;
	if ( function_exists( 'bds_ai_exec_active_plan' ) ) {
		$plan = bds_ai_exec_active_plan( absint( $user_id ) );
		$slug = sanitize_key( (string) ( is_array( $plan ) ? ( $plan['slug'] ?? '' ) : '' ) );
		$allowed = in_array( $slug, array( 'ai-local-seo', 'ai-business-essentials', 'ai-business-essentials-pro', 'ai-local-seo-autopilot', 'ai-seo-growth-autopilot', 'ai-seo-pro', 'complete-ai-starter', 'complete-ai-growth', 'complete-ai-pro' ), true );
	}
	return (bool) apply_filters( 'bds_seoim_user_entitled', $allowed, absint( $user_id ) );
}

function bds_seoim_user_permission() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( $_SERVER['CONTENT_LENGTH'] ) > BDS_SEOIM_MAX_BODY ) {
		return new WP_Error( 'seoim_request_too_large', 'Request is too large.', array( 'status' => 413 ) );
	}
	return true;
}

function bds_seoim_user_write_rate_limit( $user_id ) {
	$key   = 'bds_seoim_write_' . absint( $user_id );
	$count = absint( get_transient( $key ) );
	if ( $count >= 10 ) {
		return false;
	}
	set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
	return true;
}

function bds_seoim_private_response( $data ) {
	$response = rest_ensure_response( $data );
	$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
	$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
	return $response;
}

function bds_seoim_rest_summary() {
	return bds_seoim_private_response( bds_seoim_summary() );
}

function bds_seoim_rest_opportunities( WP_REST_Request $request ) {
	$limit = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 25 ) ) );
	return bds_seoim_private_response( array( 'items' => bds_seoim_opportunities( bds_seoim_ensure_system_site(), $limit ), 'source' => 'google_search_console', 'estimated' => false ) );
}

function bds_seoim_rest_urls( WP_REST_Request $request ) {
	global $wpdb;
	$tables  = bds_seoim_tables();
	$site_id = absint( $request->get_param( 'site_id' ) ?: bds_seoim_ensure_system_site() );
	$limit   = min( 100, max( 1, absint( $request->get_param( 'limit' ) ?: 50 ) ) );
	$page    = min( 1000, max( 1, absint( $request->get_param( 'page' ) ?: 1 ) ) );
	$where   = array( 'site_id=%d' );
	$params  = array( $site_id );
	$index_state = sanitize_key( (string) $request->get_param( 'index_state' ) );
	if ( in_array( $index_state, array( 'unknown', 'verified_indexed', 'verified_not_indexed', 'inspection_unavailable' ), true ) ) {
		$where[]  = 'index_state=%s';
		$params[] = $index_state;
	}
	foreach ( array( 'content_type' => 40, 'language' => 12, 'country' => 3, 'city' => 120, 'category' => 120 ) as $field => $max ) {
		$value = sanitize_text_field( (string) $request->get_param( $field ) );
		if ( '' !== $value && strlen( $value ) <= $max ) {
			$where[]  = "{$field}=%s";
			$params[] = $value;
		}
	}
	$from = sanitize_text_field( (string) $request->get_param( 'from' ) );
	$to   = sanitize_text_field( (string) $request->get_param( 'to' ) );
	if ( 1 === preg_match( '/^20\d{2}-\d{2}-\d{2}$/', $from ) ) {
		$where[]  = 'last_checked_at>=%s';
		$params[] = $from . ' 00:00:00';
	}
	if ( 1 === preg_match( '/^20\d{2}-\d{2}-\d{2}$/', $to ) ) {
		$where[]  = 'last_checked_at<=%s';
		$params[] = $to . ' 23:59:59';
	}
	$sql = "SELECT id,url,content_type,language,country,city,category,http_status,index_state,index_source,title,issues_json,inbound_count,outbound_count,last_checked_at FROM {$tables['urls']} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d OFFSET %d';
	$params[] = $limit;
	$params[] = ( $page - 1 ) * $limit;
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
	foreach ( $rows as &$row ) {
		$row['issues'] = array_values( array_filter( array_map( 'sanitize_key', (array) json_decode( (string) $row['issues_json'], true ) ) ) );
		unset( $row['issues_json'] );
	}
	unset( $row );
	return bds_seoim_private_response( array( 'items' => $rows, 'page' => $page, 'limit' => $limit, 'has_more' => count( $rows ) === $limit ) );
}

function bds_seoim_rest_controls( WP_REST_Request $request ) {
	if ( 'GET' === $request->get_method() ) {
		return bds_seoim_private_response( bds_seoim_state() );
	}
	if ( strlen( (string) $request->get_body() ) > 4096 ) {
		return new WP_Error( 'seoim_request_too_large', 'Request is too large.', array( 'status' => 413 ) );
	}
	$body = $request->get_json_params();
	if ( ! is_array( $body ) || ! isset( $body['revision'], $body['paused'] ) || ! is_array( $body['paused'] ) ) {
		return new WP_Error( 'seoim_invalid_controls', 'Revision and paused controls are required.', array( 'status' => 422 ) );
	}
	$revision = filter_var( $body['revision'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$allowed  = array( 'crawl', 'providers', 'recommendations' );
	$changes  = array();
	foreach ( $body['paused'] as $name => $value ) {
		$name = sanitize_key( (string) $name );
		if ( ! in_array( $name, $allowed, true ) || ! is_bool( $value ) ) {
			return new WP_Error( 'seoim_invalid_control', 'Controls must use allowlisted boolean values.', array( 'status' => 422 ) );
		}
		$changes[ $name ] = $value;
	}
	if ( false === $revision ) {
		return new WP_Error( 'seoim_invalid_revision', 'A valid revision is required.', array( 'status' => 422 ) );
	}
	$lock = 'bds_seoim_controls_lock';
	$now  = time();
	if ( ! add_option( $lock, $now, '', false ) ) {
		if ( absint( get_option( $lock, 0 ) ) < $now - 30 ) {
			delete_option( $lock );
		}
		if ( ! add_option( $lock, $now, '', false ) ) {
			return new WP_Error( 'seoim_controls_busy', 'Controls are being updated.', array( 'status' => 409 ) );
		}
	}
	try {
		$state = bds_seoim_state();
		if ( (int) $revision !== $state['revision'] ) {
			return new WP_Error( 'seoim_stale_revision', 'Controls changed. Refresh and try again.', array( 'status' => 409 ) );
		}
		$changed = false;
		foreach ( $changes as $name => $value ) {
			if ( $state['paused'][ $name ] !== $value ) {
				$state['paused'][ $name ] = $value;
				$changed = true;
			}
		}
		if ( $changed ) {
			++$state['revision'];
			$state['updated_at'] = gmdate( 'c' );
			update_option( 'bds_seoim_state_v1', $state, false );
			bds_seoim_audit( 'controls_updated', 'seo_manager', 0, array( 'status' => 'updated', 'revision' => $state['revision'] ) );
		}
	} finally {
		delete_option( $lock );
	}
	return bds_seoim_private_response( bds_seoim_state() );
}

function bds_seoim_rest_run( WP_REST_Request $request ) {
	if ( strlen( (string) $request->get_body() ) > BDS_SEOIM_MAX_BODY ) {
		return new WP_Error( 'seoim_request_too_large', 'Request is too large.', array( 'status' => 413 ) );
	}
	$body = $request->get_json_params();
	$task = is_array( $body ) && is_scalar( $body['task'] ?? null ) ? sanitize_key( (string) $body['task'] ) : '';
	$site = bds_seoim_ensure_system_site();
	if ( 'discover' === $task ) {
		$count = bds_seoim_discover_posts( 100 );
		bds_seoim_audit( 'manual_discovery', 'site', $site, array( 'status' => 'queued', 'reason' => (string) $count ) );
		return bds_seoim_private_response( array( 'queued' => true, 'discovered' => $count ) );
	}
	if ( 'worker' === $task ) {
		bds_seoim_run_jobs();
		return bds_seoim_private_response( array( 'completed' => true ) );
	}
	if ( 'gsc_sync' === $task && bds_seoim_gsc_ready() ) {
		$id = bds_seoim_enqueue( 'gsc_sync', $site, 0, array(), gmdate( 'Y-m-d-H' ) );
		return bds_seoim_private_response( array( 'queued' => (bool) $id, 'job_id' => $id ) );
	}
	if ( 'gsc_submit_sitemaps' === $task && defined( 'BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT' ) && true === BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT ) {
		$id = bds_seoim_enqueue( 'gsc_submit_sitemaps', $site, 0, array(), 'manual-' . gmdate( 'Y-m-d-H' ) );
		return bds_seoim_private_response( array( 'queued' => (bool) $id, 'job_id' => $id ) );
	}
	return new WP_Error( 'seoim_invalid_task', 'Task is not available.', array( 'status' => 422 ) );
}

function bds_seoim_rest_me_sites( WP_REST_Request $request ) {
	global $wpdb;
	$tables  = bds_seoim_tables();
	$user_id = get_current_user_id();
	if ( 'GET' === $request->get_method() ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,host,base_url,label,authorization_status,permission_level,status,daily_fetch_limit,updated_at FROM {$tables['sites']} WHERE owner_user_id=%d ORDER BY id DESC LIMIT 5", $user_id ), ARRAY_A );
		return bds_seoim_private_response( array( 'available' => bds_seoim_user_entitled( $user_id ), 'sites' => $rows ) );
	}
	if ( ! bds_seoim_user_entitled( $user_id ) ) {
		return new WP_Error( 'seoim_entitlement_required', 'An eligible SEO plan is required.', array( 'status' => 403 ) );
	}
	if ( ! bds_seoim_user_write_rate_limit( $user_id ) ) {
		return new WP_Error( 'seoim_rate_limited', 'Too many website changes. Try again shortly.', array( 'status' => 429 ) );
	}
	$body = $request->get_json_params();
	if ( ! is_array( $body ) || true !== ( $body['authorization_confirmed'] ?? false ) ) {
		return new WP_Error( 'seoim_authorization_required', 'Website authorization confirmation is required.', array( 'status' => 422 ) );
	}
	$url   = is_scalar( $body['base_url'] ?? null ) ? bds_seoim_safe_public_url( $body['base_url'] ) : '';
	$host  = $url ? strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) : '';
	$label = is_scalar( $body['label'] ?? null ) ? substr( sanitize_text_field( (string) $body['label'] ), 0, 120 ) : '';
	$level = in_array( $body['permission_level'] ?? '', array( 'monitor', 'recommend' ), true ) ? $body['permission_level'] : 'monitor';
	if ( ! $url || ! $host ) {
		return new WP_Error( 'seoim_invalid_url', 'A public website URL is required.', array( 'status' => 422 ) );
	}
	$existing = absint( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['sites']} WHERE owner_user_id=%d AND host=%s LIMIT 1", $user_id, $host ) ) );
	$count    = absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tables['sites']} WHERE owner_user_id=%d", $user_id ) ) );
	if ( ! $existing && $count >= 5 ) {
		return new WP_Error( 'seoim_site_limit', 'Website limit reached.', array( 'status' => 429 ) );
	}
	$now = current_time( 'mysql', true );
	$wpdb->query( $wpdb->prepare( "INSERT INTO {$tables['sites']} (owner_user_id,host,base_url,label,authorization_status,permission_level,status,daily_fetch_limit,daily_provider_limit,created_at,updated_at) VALUES (%d,%s,%s,%s,'declared','%s','active',10,0,%s,%s) ON DUPLICATE KEY UPDATE base_url=VALUES(base_url),label=VALUES(label),permission_level=VALUES(permission_level),status='active',updated_at=VALUES(updated_at)", $user_id, $host, $url, $label, $level, $now, $now ) );
	$id = absint( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['sites']} WHERE owner_user_id=%d AND host=%s LIMIT 1", $user_id, $host ) ) );
	$url_id = bds_seoim_upsert_url( $id, $url, 'customer_site', 0, 'home' );
	if ( $url_id ) {
		bds_seoim_enqueue( 'inspect_page', $id, $url_id, array(), gmdate( 'Y-m-d' ) );
	}
	bds_seoim_audit( 'customer_site_connected', 'site', $id, array( 'status' => 'declared', 'source' => 'customer' ), $user_id );
	return bds_seoim_private_response( array( 'created' => true, 'site_id' => $id, 'monitor_queued' => (bool) $url_id ) );
}

function bds_seoim_rest_me_summary( WP_REST_Request $request ) {
	global $wpdb;
	$tables  = bds_seoim_tables();
	$user_id = get_current_user_id();
	if ( ! bds_seoim_user_entitled( $user_id ) ) {
		return new WP_Error( 'seoim_entitlement_required', 'An eligible SEO plan is required.', array( 'status' => 403 ) );
	}
	$site_id = absint( $request->get_param( 'site_id' ) );
	$owned   = $site_id ? absint( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tables['sites']} WHERE id=%d AND owner_user_id=%d AND status='active' LIMIT 1", $site_id, $user_id ) ) ) : 0;
	if ( ! $owned ) {
		return new WP_Error( 'seoim_site_not_found', 'Website was not found.', array( 'status' => 404 ) );
	}
	$summary = bds_seoim_summary( $owned );
	unset( $summary['providers'], $summary['controls'], $summary['schedules'] );
	return bds_seoim_private_response( $summary );
}

function bds_seoim_register_routes() {
	register_rest_route( 'branddad/v1', '/admin/seo/summary', array( 'methods' => 'GET', 'callback' => 'bds_seoim_rest_summary', 'permission_callback' => 'bds_seoim_admin_permission' ) );
	register_rest_route( 'branddad/v1', '/admin/seo/opportunities', array( 'methods' => 'GET', 'callback' => 'bds_seoim_rest_opportunities', 'permission_callback' => 'bds_seoim_admin_permission', 'args' => array( 'limit' => array( 'sanitize_callback' => 'absint', 'validate_callback' => static function ( $value ) { return absint( $value ) <= 100; } ) ) ) );
	register_rest_route( 'branddad/v1', '/admin/seo/urls', array( 'methods' => 'GET', 'callback' => 'bds_seoim_rest_urls', 'permission_callback' => 'bds_seoim_admin_permission' ) );
	register_rest_route( 'branddad/v1', '/admin/seo/run', array( 'methods' => 'POST', 'callback' => 'bds_seoim_rest_run', 'permission_callback' => 'bds_seoim_admin_permission' ) );
	register_rest_route( 'branddad/v1', '/admin/seo/controls', array( array( 'methods' => 'GET', 'callback' => 'bds_seoim_rest_controls', 'permission_callback' => 'bds_seoim_admin_permission' ), array( 'methods' => 'POST', 'callback' => 'bds_seoim_rest_controls', 'permission_callback' => 'bds_seoim_admin_permission' ) ) );
	register_rest_route( 'branddad/v1', '/me/seo/sites', array( array( 'methods' => 'GET', 'callback' => 'bds_seoim_rest_me_sites', 'permission_callback' => 'bds_seoim_user_permission' ), array( 'methods' => 'POST', 'callback' => 'bds_seoim_rest_me_sites', 'permission_callback' => 'bds_seoim_user_permission' ) ) );
	register_rest_route( 'branddad/v1', '/me/seo/summary', array( 'methods' => 'GET', 'callback' => 'bds_seoim_rest_me_summary', 'permission_callback' => 'bds_seoim_user_permission', 'args' => array( 'site_id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ) ) );
}
add_action( 'rest_api_init', 'bds_seoim_register_routes' );

function bds_seoim_admin_menu() {
	add_management_page( 'BrandDad SEO Intelligence', 'BrandDad SEO', 'manage_options', 'branddad-seo-intelligence', 'bds_seoim_admin_page' );
}
add_action( 'admin_menu', 'bds_seoim_admin_menu' );

function bds_seoim_admin_rate_limit( $user_id ) {
	$key   = 'bds_seoim_admin_' . absint( $user_id );
	$count = absint( get_transient( $key ) );
	if ( $count >= 6 ) {
		return false;
	}
	set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
	return true;
}

function bds_seoim_set_all_paused( $paused ) {
	$lock = 'bds_seoim_controls_lock';
	$now  = time();
	if ( ! add_option( $lock, $now, '', false ) ) {
		if ( absint( get_option( $lock, 0 ) ) < $now - 30 ) {
			delete_option( $lock );
		}
		if ( ! add_option( $lock, $now, '', false ) ) {
			return false;
		}
	}
	try {
		$state = bds_seoim_state();
		$value = true === $paused;
		if ( count( array_filter( $state['paused'] ) ) !== ( $value ? 3 : 0 ) ) {
			$state['paused'] = array( 'crawl' => $value, 'providers' => $value, 'recommendations' => $value );
			++$state['revision'];
			$state['updated_at'] = gmdate( 'c' );
			update_option( 'bds_seoim_state_v1', $state, false );
		}
	} finally {
		delete_option( $lock );
	}
	return true;
}

function bds_seoim_admin_action() {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';
	if ( 'POST' !== $method ) {
		wp_die( esc_html__( 'This action requires a POST request.', 'branddad' ), '', array( 'response' => 405 ) );
	}
	if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( $_SERVER['CONTENT_LENGTH'] ) > BDS_SEOIM_ADMIN_MAX_BODY ) {
		wp_die( esc_html__( 'Request is too large.', 'branddad' ), '', array( 'response' => 413 ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to run this action.', 'branddad' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'bds_seoim_admin_action' );
	$user_id = get_current_user_id();
	if ( ! bds_seoim_admin_rate_limit( $user_id ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=branddad-seo-intelligence&seoim_status=rate_limited' ) );
		exit;
	}
	$task = isset( $_POST['task'] ) && is_scalar( $_POST['task'] ) ? sanitize_key( wp_unslash( (string) $_POST['task'] ) ) : '';
	if ( ! in_array( $task, array( 'discover', 'worker', 'pause_all', 'resume_all' ), true ) ) {
		wp_safe_redirect( admin_url( 'tools.php?page=branddad-seo-intelligence&seoim_status=invalid_task' ) );
		exit;
	}
	$site_id = bds_seoim_ensure_system_site();
	$status  = 'action_failed';
	if ( 'discover' === $task ) {
		$count  = bds_seoim_discover_posts( 100 );
		$status = 'discovery_queued';
		bds_seoim_audit( 'manual_discovery', 'site', $site_id, array( 'status' => 'queued', 'reason' => (string) $count ), $user_id );
	} elseif ( 'worker' === $task ) {
		bds_seoim_run_jobs();
		$status = 'worker_completed';
		bds_seoim_audit( 'manual_worker', 'site', $site_id, array( 'status' => 'completed' ), $user_id );
	} else {
		$paused = 'pause_all' === $task;
		if ( bds_seoim_set_all_paused( $paused ) ) {
			$status = $paused ? 'automation_paused' : 'automation_resumed';
			bds_seoim_audit( 'controls_updated', 'seo_manager', 0, array( 'status' => $paused ? 'paused' : 'resumed', 'revision' => bds_seoim_state()['revision'] ), $user_id );
		} else {
			$status = 'controls_busy';
		}
	}
	wp_safe_redirect( admin_url( 'tools.php?page=branddad-seo-intelligence&seoim_status=' . $status ) );
	exit;
}
add_action( 'admin_post_bds_seoim_admin_action', 'bds_seoim_admin_action' );

function bds_seoim_admin_action_form( $task, $label, $class = 'button' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 8px 8px 0">
		<input type="hidden" name="action" value="bds_seoim_admin_action">
		<input type="hidden" name="task" value="<?php echo esc_attr( $task ); ?>">
		<?php wp_nonce_field( 'bds_seoim_admin_action' ); ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

function bds_seoim_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to view this page.', 'branddad' ) );
	}
	$summary = bds_seoim_summary();
	$opps    = bds_seoim_opportunities( bds_seoim_ensure_system_site(), 10 );
	$status  = isset( $_GET['seoim_status'] ) && is_scalar( $_GET['seoim_status'] ) ? sanitize_key( wp_unslash( (string) $_GET['seoim_status'] ) ) : '';
	$notices = array(
		'discovery_queued'  => array( 'success', __( 'Eligible local content was added to the bounded inspection queue.', 'branddad' ) ),
		'worker_completed'  => array( 'success', __( 'One bounded worker batch completed.', 'branddad' ) ),
		'automation_paused' => array( 'warning', __( 'SEO automation is paused.', 'branddad' ) ),
		'automation_resumed'=> array( 'success', __( 'SEO automation resumed.', 'branddad' ) ),
		'rate_limited'      => array( 'error', __( 'Too many actions were requested. Wait one minute and try again.', 'branddad' ) ),
		'invalid_task'      => array( 'error', __( 'That SEO action is not available.', 'branddad' ) ),
		'controls_busy'     => array( 'error', __( 'SEO controls are busy. Refresh and try again.', 'branddad' ) ),
		'action_failed'     => array( 'error', __( 'The SEO action did not complete.', 'branddad' ) ),
	);
	?>
	<div class="wrap"><h1><?php esc_html_e( 'BrandDad SEO Intelligence', 'branddad' ); ?></h1>
	<?php if ( isset( $notices[ $status ] ) ) : ?><div class="notice notice-<?php echo esc_attr( $notices[ $status ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notices[ $status ][1] ); ?></p></div><?php endif; ?>
	<p><?php esc_html_e( 'Verified search data is labeled by source. Unknown indexing state is never counted as unindexed.', 'branddad' ); ?></p>
	<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;max-width:1000px">
	<?php foreach ( array( 'Total URLs' => $summary['inventory']['total_urls'], 'Checked' => $summary['inventory']['checked_urls'], 'Verified indexed' => $summary['inventory']['verified_indexed'], 'Index unknown' => $summary['inventory']['index_unknown'], '28-day clicks' => $summary['search_28d']['clicks'], '28-day impressions' => $summary['search_28d']['impressions'] ) as $label => $value ) : ?>
	<div class="card"><h2 style="margin-top:0"><?php echo esc_html( $label ); ?></h2><p style="font-size:1.5rem"><?php echo esc_html( number_format_i18n( $value ) ); ?></p></div>
	<?php endforeach; ?>
	</div>
	<h2><?php esc_html_e( 'Operations', 'branddad' ); ?></h2>
	<p><?php esc_html_e( 'Discover adds up to 100 eligible local pages to the queue. Run worker processes at most 10 queued jobs. Neither action bypasses provider configuration or daily budgets.', 'branddad' ); ?></p>
	<?php
	bds_seoim_admin_action_form( 'discover', __( 'Discover local content', 'branddad' ), 'button button-primary' );
	bds_seoim_admin_action_form( 'worker', __( 'Run bounded worker', 'branddad' ) );
	$all_paused = 3 === count( array_filter( $summary['controls']['paused'] ) );
	if ( $all_paused ) {
		bds_seoim_admin_action_form( 'resume_all', __( 'Resume automation', 'branddad' ) );
	} else {
		bds_seoim_admin_action_form( 'pause_all', __( 'Pause automation', 'branddad' ), 'button button-secondary' );
	}
	?>
	<p><strong><?php esc_html_e( 'Automation:', 'branddad' ); ?></strong> <?php echo $all_paused ? esc_html__( 'Paused', 'branddad' ) : esc_html__( 'Active', 'branddad' ); ?> &nbsp; <strong><?php esc_html_e( 'Jobs:', 'branddad' ); ?></strong> <?php echo esc_html( wp_json_encode( $summary['jobs'] ) ); ?></p>
	<h2><?php esc_html_e( 'Provider readiness', 'branddad' ); ?></h2><table class="widefat striped"><thead><tr><th>Provider</th><th>Configured</th><th>Source</th></tr></thead><tbody>
	<?php foreach ( $summary['providers'] as $name => $provider ) : ?><tr><td><?php echo esc_html( ucwords( str_replace( '_', ' ', $name ) ) ); ?></td><td><?php echo $provider['configured'] ? esc_html__( 'Yes', 'branddad' ) : esc_html__( 'No', 'branddad' ); ?></td><td><?php echo esc_html( $provider['source'] ); ?></td></tr><?php endforeach; ?>
	</tbody></table>
	<h2><?php esc_html_e( 'Verified opportunities', 'branddad' ); ?></h2><table class="widefat striped"><thead><tr><th>Type</th><th>Query</th><th>Impressions</th><th>Position</th><th>URL</th></tr></thead><tbody>
	<?php if ( ! $opps ) : ?><tr><td colspan="5"><?php esc_html_e( 'No verified Search Console opportunities are available yet.', 'branddad' ); ?></td></tr><?php endif; ?>
	<?php foreach ( $opps as $opp ) : ?><tr><td><?php echo esc_html( $opp['type'] ); ?></td><td><?php echo esc_html( $opp['query'] ); ?></td><td><?php echo esc_html( number_format_i18n( $opp['impressions'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $opp['position'], 1 ) ); ?></td><td><a href="<?php echo esc_url( $opp['url'] ); ?>" rel="noopener noreferrer"><?php echo esc_html( $opp['url'] ); ?></a></td></tr><?php endforeach; ?>
	</tbody></table>
	</div>
	<?php
}

function bds_seoim_news_sitemap_request() {
	if ( ! bds_seoim_allowed_host() || is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( strlen( $request_uri ) > 2048 ) {
		return;
	}
	$path = wp_parse_url( $request_uri, PHP_URL_PATH );
	if ( '/branddad-news-sitemap.xml' !== $path ) {
		return;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		status_header( 405 );
		exit;
	}
	$types = apply_filters( 'bds_seoim_news_post_types', array( 'post' ) );
	$types = array_values( array_intersect( array_map( 'sanitize_key', (array) $types ), get_post_types( array( 'public' => true ), 'names' ) ) );
	$posts = get_posts( array( 'post_type' => $types ?: array( 'post' ), 'post_status' => 'publish', 'posts_per_page' => 1000, 'date_query' => array( array( 'after' => '48 hours ago', 'inclusive' => true ) ), 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true ) );
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cache-Control: public, max-age=300' );
	if ( 'HEAD' === $method ) {
		exit;
	}
	$publication = 'directory.branddad.social' === bds_seoim_host() ? 'BrandDad Magazine' : 'BrandDad Social';
	echo '<?xml version="1.0" encoding="UTF-8"?>';
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';
	foreach ( $posts as $post ) {
		$url = get_permalink( $post );
		if ( ! $url ) { continue; }
		echo '<url><loc>' . esc_url( $url ) . '</loc><news:news><news:publication><news:name>' . esc_html( $publication ) . '</news:name><news:language>' . esc_html( substr( get_bloginfo( 'language' ), 0, 2 ) ?: 'en' ) . '</news:language></news:publication><news:publication_date>' . esc_html( get_post_time( DATE_W3C, true, $post ) ) . '</news:publication_date><news:title>' . esc_html( get_the_title( $post ) ) . '</news:title></news:news></url>';
	}
	echo '</urlset>';
	exit;
}
add_action( 'template_redirect', 'bds_seoim_news_sitemap_request', -20000 );

