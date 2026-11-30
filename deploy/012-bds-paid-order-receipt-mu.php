<?php
/**
 * Plugin Name: BrandDad Paid Order Receipt
 * Description: Owner-scoped downloadable HTML receipts for paid BrandDad Social WooCommerce orders.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BDS_PAID_ORDER_RECEIPT_VERSION' ) ) {
	return;
}

define( 'BDS_PAID_ORDER_RECEIPT_VERSION', '0.1.0' );

/** @return bool */
function bds_paid_order_receipt_is_social_host() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return 'branddad.social' === $host;
}

/** @param int $order_id Order id. */
function bds_paid_order_receipt_nonce_action( $order_id ) {
	return 'bds_paid_order_receipt_' . absint( $order_id );
}

/**
 * Domain authorization: return only a paid Woo order owned by this customer,
 * or an order an authorized shop administrator may inspect.
 *
 * @param mixed $raw_order_id Untrusted order id.
 * @param mixed $raw_nonce    Untrusted nonce.
 * @param int   $user_id      Optional explicit current user for focused tests.
 * @return WC_Order|WP_Error
 */
function bds_paid_order_receipt_authorize( $raw_order_id, $raw_nonce, $user_id = 0 ) {
	if ( ! bds_paid_order_receipt_is_social_host() || ! is_user_logged_in() || ! function_exists( 'wc_get_order' ) ) {
		return new WP_Error( 'bds_receipt_unavailable', 'Receipt unavailable.', array( 'status' => 404 ) );
	}

	$order_id = is_scalar( $raw_order_id ) ? absint( $raw_order_id ) : 0;
	$nonce    = is_scalar( $raw_nonce ) ? sanitize_text_field( wp_unslash( (string) $raw_nonce ) ) : '';
	$user_id  = $user_id > 0 ? absint( $user_id ) : get_current_user_id();
	$order    = $order_id > 0 ? wc_get_order( $order_id ) : false;

	if ( ! $order instanceof WC_Order || $user_id < 1 ) {
		return new WP_Error( 'bds_receipt_unavailable', 'Receipt unavailable.', array( 'status' => 404 ) );
	}

	$is_admin = current_user_can( 'manage_woocommerce' );
	$is_owner = $user_id === absint( $order->get_user_id() );
	$is_paid  = is_callable( array( $order, 'is_paid' ) ) && $order->is_paid();
	$valid    = '' !== $nonce && wp_verify_nonce( $nonce, bds_paid_order_receipt_nonce_action( $order_id ) );

	if ( ( ! $is_admin && ! $is_owner ) || ! $is_paid || ! $valid ) {
		return new WP_Error( 'bds_receipt_unavailable', 'Receipt unavailable.', array( 'status' => 404 ) );
	}

	return $order;
}

/**
 * Add one read-only receipt action beside an already-paid owned order.
 *
 * @param array<string,array<string,string>> $actions Existing order actions.
 * @param mixed                              $order   Woo order.
 * @return array<string,array<string,string>>
 */
function bds_paid_order_receipt_add_action( $actions, $order ) {
	if ( ! bds_paid_order_receipt_is_social_host() || ! $order instanceof WC_Order || ! is_user_logged_in() ) {
		return $actions;
	}
	$order_id = absint( $order->get_id() );
	if ( $order_id < 1 || ! $order->is_paid() || get_current_user_id() !== absint( $order->get_user_id() ) ) {
		return $actions;
	}
	$url = add_query_arg(
		array(
			'action'   => 'bds_download_order_receipt',
			'order_id' => $order_id,
		),
		admin_url( 'admin-post.php' )
	);
	$actions['bds_download_receipt'] = array(
		'url'  => wp_nonce_url( $url, bds_paid_order_receipt_nonce_action( $order_id ) ),
		'name' => 'Download receipt',
	);
	return $actions;
}
add_filter( 'woocommerce_my_account_my_orders_actions', 'bds_paid_order_receipt_add_action', 20, 2 );

/** @param WC_Order $order Authorized paid order. */
function bds_paid_order_receipt_html( $order ) {
	$order_number = sanitize_text_field( (string) $order->get_order_number() );
	$date_created = $order->get_date_created();
	$date_label   = $date_created && function_exists( 'wc_format_datetime' )
		? wc_format_datetime( $date_created )
		: '';
	$payment      = sanitize_text_field( (string) $order->get_payment_method_title() );
	$rows         = '';

	foreach ( $order->get_items() as $item ) {
		$name     = sanitize_text_field( (string) $item->get_name() );
		$quantity = max( 0, absint( $item->get_quantity() ) );
		$total    = function_exists( 'wc_price' ) ? wc_price( (float) $item->get_total(), array( 'currency' => $order->get_currency() ) ) : '';
		$rows    .= '<tr><td>' . esc_html( $name ) . '</td><td>' . esc_html( (string) $quantity ) . '</td><td>' . wp_kses_post( $total ) . '</td></tr>';
	}

	$total = function_exists( 'wc_price' ) ? wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) : '';
	return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BrandDad receipt ' . esc_html( $order_number ) . '</title><style>body{font:16px/1.5 Arial,sans-serif;color:#101828;max-width:760px;margin:40px auto;padding:0 20px}h1{font-size:30px;margin-bottom:4px}.muted{color:#667085}table{width:100%;border-collapse:collapse;margin:28px 0}th,td{text-align:left;border-bottom:1px solid #d0d5dd;padding:12px 8px}th:last-child,td:last-child{text-align:right}.total{font-size:20px;font-weight:700;text-align:right}.notice{background:#f2f4f7;border-radius:10px;padding:12px 16px;margin-top:28px}@media print{body{margin:0}.notice{border:1px solid #d0d5dd}}</style></head><body><header><strong>BrandDad Social</strong><h1>Payment receipt</h1><div class="muted">Order #' . esc_html( $order_number ) . ( '' !== $date_label ? ' &middot; ' . esc_html( $date_label ) : '' ) . '</div></header><table><thead><tr><th>Service</th><th>Quantity</th><th>Total</th></tr></thead><tbody>' . $rows . '</tbody></table><p class="total">Paid total: ' . wp_kses_post( $total ) . '</p>' . ( '' !== $payment ? '<p>Payment method: ' . esc_html( $payment ) . '</p>' : '' ) . '<p class="notice">This confirms payment for the order shown above. It is a receipt, not a jurisdiction-specific tax invoice.</p></body></html>';
}

/**
 * Final allowlist for the fixed receipt document. Dynamic fields are escaped
 * during construction and the complete document is filtered again here.
 *
 * @return array<string,array<string,bool>>
 */
function bds_paid_order_receipt_allowed_html() {
	return array(
		'html'   => array( 'lang' => true ),
		'head'   => array(),
		'meta'   => array( 'charset' => true, 'name' => true, 'content' => true ),
		'title'  => array(),
		'style'  => array(),
		'body'   => array(),
		'header' => array(),
		'strong' => array(),
		'h1'     => array(),
		'div'    => array( 'class' => true ),
		'table'  => array(),
		'thead'  => array(),
		'tbody'  => array(),
		'tr'     => array(),
		'th'     => array(),
		'td'     => array(),
		'p'      => array( 'class' => true ),
	);
}

/** Send a generic denial without revealing order existence or status. */
function bds_paid_order_receipt_deny() {
	if ( function_exists( 'nocache_headers' ) ) {
		nocache_headers();
	}
	wp_die( esc_html__( 'Receipt unavailable.', 'branddad' ), esc_html__( 'Unavailable', 'branddad' ), array( 'response' => 404 ) );
}

/** Authenticated download handler. */
function bds_paid_order_receipt_download() {
	if ( 'GET' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		bds_paid_order_receipt_deny();
	}
	$order = bds_paid_order_receipt_authorize( $_GET['order_id'] ?? 0, $_GET['_wpnonce'] ?? '' );
	if ( is_wp_error( $order ) ) {
		bds_paid_order_receipt_deny();
	}

	$order_number = sanitize_file_name( (string) $order->get_order_number() );
	$filename     = 'branddad-receipt-' . ( '' !== $order_number ? $order_number : absint( $order->get_id() ) ) . '.html';
	if ( function_exists( 'nocache_headers' ) ) {
		nocache_headers();
	}
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'' );
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	echo wp_kses( bds_paid_order_receipt_html( $order ), bds_paid_order_receipt_allowed_html() );
	exit;
}
add_action( 'admin_post_bds_download_order_receipt', 'bds_paid_order_receipt_download' );
add_action( 'admin_post_nopriv_bds_download_order_receipt', 'bds_paid_order_receipt_deny' );
