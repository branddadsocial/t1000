<?php
/**
 * Plugin Name: BrandDad Staging Paid Receipt Acceptance
 * Description: One-time, exact-host acceptance for owner-scoped paid-order receipts without a real gateway or payment.
 * Version: 0.1.0
 * Author: BrandDad Social
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_STAGING_RECEIPT_ACCEPTANCE_VERSION', '0.1.0' );
define( 'BDS_STAGING_RECEIPT_ACCEPTANCE_HOST', 'staging-branddad-social.stackstaging.com' );
define( 'BDS_STAGING_RECEIPT_ACCEPTANCE_REPORT', 'bds_staging_paid_receipt_acceptance_report_v1' );
define( 'BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER', 'paid-receipt-acceptance-v1' );

/** The canonical installed staging host, never a caller-controlled Host header. */
function bds_staging_receipt_acceptance_is_host() {
	return BDS_STAGING_RECEIPT_ACCEPTANCE_HOST === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
}

/** Fixed checklist prevents accidental report expansion. */
function bds_staging_receipt_acceptance_checks() {
	return array_fill_keys(
		array(
			'exact_staging_host',
			'dependencies_loaded',
			'fixture_users_verified',
			'fixture_product_created',
			'synthetic_orders_created',
			'paid_owner_authorized',
			'foreign_owner_denied',
			'unpaid_owner_denied',
			'invalid_nonce_denied',
			'logged_out_denied',
			'shop_manager_authorized',
			'owner_action_visible',
			'foreign_and_unpaid_actions_hidden',
			'receipt_fields_minimized',
			'no_real_gateway_or_payment',
			'fixture_records_cleaned',
			'fixture_capability_restored',
		),
		false
	);
}

/** Save only allowlisted booleans and bounded error codes. */
function bds_staging_receipt_acceptance_save_report( $checks, $errors ) {
	$allowed = bds_staging_receipt_acceptance_checks();
	$safe    = array_intersect_key( array_map( 'boolval', (array) $checks ), $allowed );
	$errors  = array_map(
		static function ( $error ) {
			return substr( sanitize_key( (string) $error ), 0, 80 );
		},
		array_slice( (array) $errors, 0, 12 )
	);
	update_option(
		BDS_STAGING_RECEIPT_ACCEPTANCE_REPORT,
		array(
			'version'      => BDS_STAGING_RECEIPT_ACCEPTANCE_VERSION,
			'complete'     => count( $safe ) === count( array_filter( $safe ) ) && empty( $errors ),
			'checks'       => $safe,
			'error_codes'  => array_values( array_unique( array_filter( $errors ) ) ),
			'completed_at' => gmdate( DATE_ATOM ),
		),
		false
	);
}

/** Temporarily exercise the production-host seam without changing staging configuration. */
function bds_staging_receipt_acceptance_social_home( $url, $path = '', $orig_scheme = null, $blog_id = null ) {
	unset( $url, $orig_scheme, $blog_id );
	return 'https://branddad.social' . ( $path ? '/' . ltrim( (string) $path, '/' ) : '/' );
}

/** Create one hidden, marked staging-only product. */
function bds_staging_receipt_acceptance_product() {
	$product = new WC_Product_Simple();
	$product->set_name( 'Paid receipt staging acceptance' );
	$product->set_status( 'private' );
	$product->set_catalog_visibility( 'hidden' );
	$product->set_virtual( true );
	$product->set_sold_individually( true );
	$product->set_regular_price( '9.99' );
	$product->set_price( '9.99' );
	$product->update_meta_data( '_bds_staging_paid_receipt', BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER );
	$id = $product->save();
	return $id ? wc_get_product( $id ) : null;
}

/** Create a marked order without invoking checkout, a gateway, or a payment API. */
function bds_staging_receipt_acceptance_order( $product, $user_id, $paid ) {
	$order = wc_create_order( array( 'customer_id' => absint( $user_id ), 'created_via' => 'staging_acceptance' ) );
	if ( ! $order instanceof WC_Order ) {
		return null;
	}
	$order->set_payment_method( 'bds_staging_synthetic_no_gateway' );
	$order->set_payment_method_title( 'Staging synthetic — no gateway' );
	if ( ! $order->add_product( $product, 1 ) ) {
		$order->delete( true );
		return null;
	}
	$order->calculate_totals( false );
	$order->update_meta_data( '_bds_staging_paid_receipt', BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER );
	if ( $paid ) {
		$order->set_date_paid( time() );
		$order->set_status( 'completed' );
	} else {
		$order->set_status( 'pending' );
	}
	$order->save();
	return wc_get_order( $order->get_id() );
}

/** Delete only an exact marked fixture order. */
function bds_staging_receipt_acceptance_delete_order( $order_id ) {
	$order = wc_get_order( absint( $order_id ) );
	if ( ! $order instanceof WC_Order || BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER !== (string) $order->get_meta( '_bds_staging_paid_receipt', true ) ) {
		return false;
	}
	$order->delete( true );
	return ! wc_get_order( absint( $order_id ) );
}

/** Run once after WooCommerce and the receipt plugin are loaded. */
function bds_staging_receipt_acceptance_run() {
	if ( ! bds_staging_receipt_acceptance_is_host() || get_option( BDS_STAGING_RECEIPT_ACCEPTANCE_REPORT, false ) ) {
		return;
	}
	$lock = 'bds_staging_paid_receipt_acceptance_lock_v1';
	if ( ! add_option( $lock, time(), '', false ) ) {
		if ( absint( get_option( $lock, 0 ) ) >= time() - 300 ) {
			return;
		}
		delete_option( $lock );
		if ( ! add_option( $lock, time(), '', false ) ) {
			return;
		}
	}

	$checks            = bds_staging_receipt_acceptance_checks();
	$errors            = array();
	$original_user     = get_current_user_id();
	$product           = null;
	$order_ids         = array();
	$user_b_cap_added  = false;
	$home_filter_added = false;
	try {
		$checks['exact_staging_host'] = bds_staging_receipt_acceptance_is_host();
		$checks['dependencies_loaded'] = class_exists( 'WooCommerce' )
			&& class_exists( 'WC_Product_Simple' )
			&& function_exists( 'bds_paid_order_receipt_authorize' )
			&& function_exists( 'bds_paid_order_receipt_add_action' )
			&& function_exists( 'bds_paid_order_receipt_html' );
		if ( ! $checks['exact_staging_host'] || ! $checks['dependencies_loaded'] ) {
			throw new RuntimeException( 'dependencies_unavailable' );
		}

		$user_a_id = absint( username_exists( 'bds_stage_acceptance_a' ) );
		$user_b_id = absint( username_exists( 'bds_stage_acceptance_b' ) );
		$user_a    = $user_a_id ? get_userdata( $user_a_id ) : false;
		$user_b    = $user_b_id ? get_userdata( $user_b_id ) : false;
		$checks['fixture_users_verified'] = $user_a instanceof WP_User
			&& $user_b instanceof WP_User
			&& 'a' === (string) get_user_meta( $user_a_id, '_bds_staging_auth_fixture', true )
			&& 'b' === (string) get_user_meta( $user_b_id, '_bds_staging_auth_fixture', true )
			&& ! user_can( $user_a_id, 'manage_woocommerce' )
			&& ! user_can( $user_b_id, 'manage_woocommerce' );
		if ( ! $checks['fixture_users_verified'] ) {
			throw new RuntimeException( 'fixture_users_unavailable' );
		}

		$product = bds_staging_receipt_acceptance_product();
		$checks['fixture_product_created'] = $product instanceof WC_Product
			&& BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER === (string) $product->get_meta( '_bds_staging_paid_receipt', true );
		if ( ! $checks['fixture_product_created'] ) {
			throw new RuntimeException( 'fixture_product_unavailable' );
		}

		$owner_paid   = bds_staging_receipt_acceptance_order( $product, $user_a_id, true );
		$foreign_paid = bds_staging_receipt_acceptance_order( $product, $user_b_id, true );
		$owner_unpaid = bds_staging_receipt_acceptance_order( $product, $user_a_id, false );
		foreach ( array( $owner_paid, $foreign_paid, $owner_unpaid ) as $order ) {
			if ( $order instanceof WC_Order ) {
				$order_ids[] = $order->get_id();
			}
		}
		$checks['synthetic_orders_created'] = 3 === count( $order_ids );
		if ( ! $checks['synthetic_orders_created'] ) {
			throw new RuntimeException( 'fixture_orders_unavailable' );
		}

		add_filter( 'home_url', 'bds_staging_receipt_acceptance_social_home', PHP_INT_MAX, 4 );
		$home_filter_added = true;

		wp_set_current_user( $user_a_id );
		$owner_nonce   = wp_create_nonce( bds_paid_order_receipt_nonce_action( $owner_paid->get_id() ) );
		$foreign_nonce = wp_create_nonce( bds_paid_order_receipt_nonce_action( $foreign_paid->get_id() ) );
		$unpaid_nonce  = wp_create_nonce( bds_paid_order_receipt_nonce_action( $owner_unpaid->get_id() ) );
		$checks['paid_owner_authorized'] = bds_paid_order_receipt_authorize( $owner_paid->get_id(), $owner_nonce ) instanceof WC_Order;
		$checks['foreign_owner_denied'] = is_wp_error( bds_paid_order_receipt_authorize( $foreign_paid->get_id(), $foreign_nonce ) );
		$checks['unpaid_owner_denied'] = is_wp_error( bds_paid_order_receipt_authorize( $owner_unpaid->get_id(), $unpaid_nonce ) );
		$checks['invalid_nonce_denied'] = is_wp_error( bds_paid_order_receipt_authorize( $owner_paid->get_id(), 'invalid' ) );

		$owner_actions  = bds_paid_order_receipt_add_action( array(), $owner_paid );
		$foreign_action = bds_paid_order_receipt_add_action( array(), $foreign_paid );
		$unpaid_action  = bds_paid_order_receipt_add_action( array(), $owner_unpaid );
		$checks['owner_action_visible'] = isset( $owner_actions['bds_download_receipt']['url'], $owner_actions['bds_download_receipt']['name'] );
		$checks['foreign_and_unpaid_actions_hidden'] = empty( $foreign_action ) && empty( $unpaid_action );

		$receipt_html = bds_paid_order_receipt_html( $owner_paid );
		$checks['receipt_fields_minimized'] = false !== strpos( $receipt_html, 'Payment receipt' )
			&& false === stripos( $receipt_html, 'email' )
			&& false === stripos( $receipt_html, 'phone' )
			&& false === stripos( $receipt_html, 'address' )
			&& false === stripos( $receipt_html, 'transaction' );

		wp_set_current_user( 0 );
		$checks['logged_out_denied'] = is_wp_error( bds_paid_order_receipt_authorize( $owner_paid->get_id(), $owner_nonce ) );

		$user_b->add_cap( 'manage_woocommerce' );
		$user_b_cap_added = true;
		wp_set_current_user( $user_b_id );
		$admin_nonce = wp_create_nonce( bds_paid_order_receipt_nonce_action( $owner_paid->get_id() ) );
		$checks['shop_manager_authorized'] = bds_paid_order_receipt_authorize( $owner_paid->get_id(), $admin_nonce ) instanceof WC_Order;

		$checks['no_real_gateway_or_payment'] = 3 === count(
			array_filter(
				array_map(
					static function ( $order_id ) {
						$order = wc_get_order( $order_id );
						return $order instanceof WC_Order
							&& 'bds_staging_synthetic_no_gateway' === (string) $order->get_payment_method()
							&& 'staging_acceptance' === (string) $order->get_created_via();
					},
					$order_ids
				)
			)
		);
	} catch ( Throwable $exception ) {
		$errors[] = $exception->getMessage();
	} finally {
		if ( $user_b_cap_added && isset( $user_b ) && $user_b instanceof WP_User ) {
			$user_b->remove_cap( 'manage_woocommerce' );
		}
		$checks['fixture_capability_restored'] = ! isset( $user_b_id ) || ! $user_b_id || ! user_can( $user_b_id, 'manage_woocommerce' );
		if ( $home_filter_added ) {
			remove_filter( 'home_url', 'bds_staging_receipt_acceptance_social_home', PHP_INT_MAX );
		}
		wp_set_current_user( $original_user );

		$clean = true;
		foreach ( $order_ids as $order_id ) {
			$clean = bds_staging_receipt_acceptance_delete_order( $order_id ) && $clean;
		}
		if ( $product instanceof WC_Product ) {
			$product_id = $product->get_id();
			if ( BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER === (string) $product->get_meta( '_bds_staging_paid_receipt', true ) ) {
				wp_delete_post( $product_id, true );
				$clean = ! get_post( $product_id ) && $clean;
			} else {
				$clean = false;
			}
		}
		$checks['fixture_records_cleaned'] = $clean;
		delete_option( $lock );
		bds_staging_receipt_acceptance_save_report( $checks, $errors );
	}
}
add_action( 'init', 'bds_staging_receipt_acceptance_run', 170 );

/** Return only the stored safe report. */
function bds_staging_receipt_acceptance_report() {
	$report = get_option( BDS_STAGING_RECEIPT_ACCEPTANCE_REPORT, array() );
	return rest_ensure_response( is_array( $report ) ? $report : array() );
}

function bds_staging_receipt_acceptance_register_route() {
	if ( ! bds_staging_receipt_acceptance_is_host() ) {
		return;
	}
	register_rest_route(
		'branddad/v1',
		'/staging/paid-receipt-acceptance',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_staging_receipt_acceptance_report',
			'permission_callback' => 'bds_staging_receipt_acceptance_is_host',
		)
	);
}
add_action( 'rest_api_init', 'bds_staging_receipt_acceptance_register_route' );

