<?php

define( 'ABSPATH', __DIR__ . '/' );

$bds_receipt_user_id = 7;
$bds_receipt_logged_in = true;
$bds_receipt_admin = false;
$bds_receipt_nonce_valid = true;
$bds_receipt_orders = array();

class WP_Error {
	public $code;
	public function __construct( $code ) { $this->code = $code; }
}
class WC_Order {
	private $id;
	private $user_id;
	private $paid;
	public function __construct( $id, $user_id, $paid ) { $this->id = $id; $this->user_id = $user_id; $this->paid = $paid; }
	public function get_id() { return $this->id; }
	public function get_user_id() { return $this->user_id; }
	public function is_paid() { return $this->paid; }
}
function add_action() {}
function add_filter() {}
function home_url() { return 'https://branddad.social/'; }
function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
function is_user_logged_in() { global $bds_receipt_logged_in; return $bds_receipt_logged_in; }
function wc_get_order( $id ) { global $bds_receipt_orders; return $bds_receipt_orders[ $id ] ?? false; }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_unslash( $value ) { return $value; }
function get_current_user_id() { global $bds_receipt_user_id; return $bds_receipt_user_id; }
function current_user_can( $cap ) { global $bds_receipt_admin; return 'manage_woocommerce' === $cap && $bds_receipt_admin; }
function wp_verify_nonce() { global $bds_receipt_nonce_valid; return $bds_receipt_nonce_valid; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }

require dirname( __DIR__ ) . '/deploy/012-bds-paid-order-receipt-mu.php';

function bds_receipt_assert( $condition, $label ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "PASS: {$label}\n";
}

$bds_receipt_orders[101] = new WC_Order( 101, 7, true );
$bds_receipt_orders[102] = new WC_Order( 102, 8, true );
$bds_receipt_orders[103] = new WC_Order( 103, 7, false );

bds_receipt_assert( bds_paid_order_receipt_authorize( 101, 'valid' ) instanceof WC_Order, 'paid owner is authorized' );
bds_receipt_assert( is_wp_error( bds_paid_order_receipt_authorize( 102, 'valid' ) ), 'foreign paid order is denied' );
bds_receipt_assert( is_wp_error( bds_paid_order_receipt_authorize( 103, 'valid' ) ), 'unpaid owned order is denied' );

$bds_receipt_nonce_valid = false;
bds_receipt_assert( is_wp_error( bds_paid_order_receipt_authorize( 101, 'invalid' ) ), 'invalid nonce is denied' );
$bds_receipt_nonce_valid = true;

$bds_receipt_logged_in = false;
bds_receipt_assert( is_wp_error( bds_paid_order_receipt_authorize( 101, 'valid' ) ), 'logged-out request is denied' );
$bds_receipt_logged_in = true;

$bds_receipt_admin = true;
bds_receipt_assert( bds_paid_order_receipt_authorize( 102, 'valid' ) instanceof WC_Order, 'shop administrator may inspect paid order' );

echo "Paid order receipt behavior passed.\n";
