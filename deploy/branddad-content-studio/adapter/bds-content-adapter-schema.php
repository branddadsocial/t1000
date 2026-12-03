<?php
/**
 * Content Studio table shapes.
 *
 * Strings only. Nothing in this file opens a database connection or runs SQL.
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== PHP_SAPI ) {
	exit;
}

if ( ! function_exists( 'bds_content_adapter_table_names' ) ) {
	function bds_content_adapter_table_names() {
		return array(
			'brand_profiles' => 'bds_content_brand_profiles',
			'assets'         => 'bds_content_assets',
			'sources'        => 'bds_content_sources',
			'projects'       => 'bds_content_projects',
			'versions'       => 'bds_content_project_versions',
			'derivatives'    => 'bds_content_derivatives',
			'approvals'      => 'bds_content_approvals',
			'idempotency'    => 'bds_content_idempotency',
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_select_sql' ) ) {
	function bds_content_adapter_select_sql( $table ) {
		$names = bds_content_adapter_table_names();
		if ( ! is_string( $table ) || ! isset( $names[ $table ] ) ) {
			return null;
		}
		return 'SELECT id, payload_json, checksum FROM ' . $names[ $table ] . ' WHERE id = %s AND tenant_id = %s AND owner_id = %s LIMIT 1';
	}
}

if ( ! function_exists( 'bds_content_adapter_schema_sql' ) ) {
	function bds_content_adapter_schema_sql() {
		$common = 'id char(36) NOT NULL, tenant_id varchar(100) NOT NULL, owner_id varchar(20) NOT NULL, payload_json longtext NOT NULL, checksum char(64) NOT NULL, created_at datetime NOT NULL, PRIMARY KEY (id), KEY tenant_owner (tenant_id, owner_id)';
		$sql    = array();
		$sql[]  = 'CREATE TABLE bds_content_brand_profiles (' . $common . ', version_no int NOT NULL, UNIQUE KEY tenant_owner_version (tenant_id, owner_id, version_no))';
		$sql[]  = 'CREATE TABLE bds_content_assets (' . $common . ', state varchar(20) NOT NULL)';
		$sql[]  = 'CREATE TABLE bds_content_sources (' . $common . ', version_no int NOT NULL, UNIQUE KEY tenant_owner_source_version (tenant_id, owner_id, id, version_no))';
		$sql[]  = 'CREATE TABLE bds_content_projects (' . $common . ', state varchar(20) NOT NULL)';
		$sql[]  = 'CREATE TABLE bds_content_project_versions (' . $common . ', project_id char(36) NOT NULL, version_no int NOT NULL, UNIQUE KEY tenant_project_version (tenant_id, owner_id, project_id, version_no))';
		$sql[]  = 'CREATE TABLE bds_content_derivatives (' . $common . ', dedupe_key char(64) NOT NULL, active_flag tinyint NOT NULL, UNIQUE KEY tenant_active_dedupe (tenant_id, dedupe_key, active_flag))';
		$sql[]  = 'CREATE TABLE bds_content_approvals (' . $common . ')';
		$sql[]  = 'CREATE TABLE bds_content_idempotency (' . $common . ', route_key varchar(160) NOT NULL, body_hash char(64) NOT NULL, UNIQUE KEY tenant_actor_route (tenant_id, owner_id, route_key))';
		return $sql;
	}
}

if ( ! function_exists( 'bds_content_adapter_rollback_sql' ) ) {
	function bds_content_adapter_rollback_sql() {
		$lines = array();
		foreach ( array_reverse( bds_content_adapter_table_names() ) as $name ) {
			$lines[] = 'DROP TABLE IF EXISTS ' . $name;
		}
		return $lines;
	}
}
