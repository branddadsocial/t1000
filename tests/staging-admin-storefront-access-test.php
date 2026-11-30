<?php

define( 'ABSPATH', __DIR__ . '/' );

$bds_sas_filters = array();
$bds_sas_host    = 'staging-branddad-social.stackstaging.com';
$bds_sas_login   = false;
$bds_sas_caps    = array();

function add_filter( $hook, $callback, $priority = 10 ) {
	global $bds_sas_filters;
	$bds_sas_filters[ $hook ][ $priority ] = $callback;
}

function home_url( $path = '/' ) {
	global $bds_sas_host;
	return 'https://' . $bds_sas_host . $path;
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function is_user_logged_in() {
	global $bds_sas_login;
	return $bds_sas_login;
}

function current_user_can( $capability ) {
	global $bds_sas_caps;
	return ! empty( $bds_sas_caps[ $capability ] );
}

function bds_sas_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/deploy/bds-000-staging-admin-storefront-access-mu.php';

bds_sas_expect( isset( $bds_sas_filters['pre_option_woocommerce_coming_soon'][1] ), 'Coming Soon option filter is registered' );
bds_sas_expect( isset( $bds_sas_filters['pre_option_woocommerce_store_pages_only'][1] ), 'store-pages-only option filter is registered' );
bds_sas_expect( 'yes' === bds_staging_admin_storefront_pre_option( 'yes' ), 'anonymous staging visitor remains in Coming Soon mode' );

$bds_sas_login = true;
bds_sas_expect( 'yes' === bds_staging_admin_storefront_pre_option( 'yes' ), 'ordinary logged-in account receives no bypass' );
$bds_sas_caps['manage_woocommerce'] = true;
bds_sas_expect( 'no' === bds_staging_admin_storefront_pre_option( 'yes' ), 'WooCommerce manager gets request-local staging access' );

$bds_sas_caps = array( 'manage_options' => true );
bds_sas_expect( 'no' === bds_staging_admin_storefront_pre_option( 'yes' ), 'administrator gets request-local staging access' );
$bds_sas_host = 'branddad.social';
bds_sas_expect( 'yes' === bds_staging_admin_storefront_pre_option( 'yes' ), 'production canonical host can never receive the bypass' );
$bds_sas_host = 'staging-branddad-social.stackstaging.com.attacker.example';
bds_sas_expect( 'yes' === bds_staging_admin_storefront_pre_option( 'yes' ), 'host suffix confusion is rejected' );

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/bds-000-staging-admin-storefront-access-mu.php' );
bds_sas_expect( false === strpos( $source, 'update_option' ), 'helper cannot persistently change Woo visibility' );
bds_sas_expect( false === strpos( $source, 'admin_post' ), 'helper has no write handler' );
bds_sas_expect( false === strpos( $source, 'register_rest_route' ), 'helper has no public route' );
bds_sas_expect( false === strpos( $source, '$_GET' ) && false === strpos( $source, '$_POST' ) && false === strpos( $source, '$_COOKIE' ), 'caller input cannot choose storefront access' );
bds_sas_expect( false === strpos( $source, 'HTTP_HOST' ), 'caller-controlled Host header is not trusted' );

fwrite( STDOUT, "Staging administrator storefront access tests passed.\n" );
