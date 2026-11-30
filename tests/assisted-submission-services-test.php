<?php
define( 'ABSPATH', __DIR__ );

function add_filter() {}
$submit_actions = array();
function add_action( $hook, $callback ) { global $submit_actions; $submit_actions[ $hook ] = $callback; }
function sanitize_title( $value ) { return strtolower( preg_replace( '/[^a-z0-9-]+/i', '-', trim( (string) $value ) ) ); }
function sanitize_key( $value ) { return strtolower( preg_replace( '/[^a-z0-9_-]+/i', '', (string) $value ) ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $value ) { return (string) $value; }
function esc_attr( $value ) { return esc_html( $value ); }
function is_product() { return false; }
function is_admin() { return false; }
function is_front_page() { return true; }
function wp_json_encode( $value ) { return json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); }
function absint( $value ) { return abs( (int) $value ); }
function do_action() {}

$submit_options = array();
function add_option( $key, $value ) { global $submit_options; if ( array_key_exists( $key, $submit_options ) ) { return false; } $submit_options[ $key ] = $value; return true; }
function delete_option( $key ) { global $submit_options; unset( $submit_options[ $key ] ); return true; }

require dirname( __DIR__ ) . '/deploy/bds-assisted-submission-services-mu.php';

$failed = 0;
function submit_expect( $condition, $message ) {
	global $failed;
	if ( ! $condition ) {
		$failed++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

$services = bds_submit_services();
submit_expect( 4 === count( $services ), 'four bounded submission services exist' );
submit_expect( '$9.99 one time' === $services['branddad-ai-review-dispute-assistant']['price'], 'Airbnb price is preserved' );
submit_expect( '$29.99 one time' === $services['ai-imdb-submission-pack']['price'], 'IMDb price is preserved' );
submit_expect( '$49.99 one time' === $services['ai-billboard-creative-pack']['price'], 'billboard price is preserved' );
submit_expect( '$39.99 one time' === $services['ai-press-release-pack']['price'], 'press price is preserved' );
submit_expect( 'customer_assisted' === $services['branddad-ai-review-dispute-assistant']['mode'], 'Airbnb requires an eligible customer-assisted final submission' );
submit_expect( 'branddad_submits' === $services['ai-imdb-submission-pack']['mode'], 'BrandDad submits IMDb contribution' );

foreach ( $services as $slug => $service ) {
	$html = bds_submit_product_html( $service );
	submit_expect( false !== stripos( $html, 'submit' ), $slug . ' product copy includes submission' );
	submit_expect( false !== stripos( $html, 'approve' ), $slug . ' product copy requires approval' );
	submit_expect( false !== stripos( $html, 'not guaranteed' ), $slug . ' product copy avoids an outcome guarantee' );
	submit_expect( false === stripos( $html, 'send yourself' ), $slug . ' product copy is not draft-only' );
	submit_expect( false === stripos( $html, 'copy and paste yourself' ), $slug . ' product copy is not self-submission copy' );
}

$legacy = '<h3>AI Press Release Pack</h3><p>Pay once. Describe the announcement. Receive a press release and media pitch emails to send yourself. This is writing help, not a wire distribution buy.</p><a>Buy this AI service</a>';
$fixed  = bds_submit_rewrite_legacy_copy( $legacy );
submit_expect( false !== strpos( $fixed, 'Press Release Submission — One Submission Round' ), 'legacy press title is corrected' );
submit_expect( false !== strpos( $fixed, 'completes one approved submission round' ), 'legacy press card promises bounded submission' );
submit_expect( false === strpos( $fixed, 'send yourself' ), 'legacy self-submission wording is removed' );
submit_expect( false !== strpos( $fixed, 'Buy this submission service' ), 'legacy CTA sells the submission service' );

ob_start();
bds_submit_home_legacy_patch();
$home_patch = ob_get_clean();
submit_expect( false !== strpos( $home_patch, 'data-version="0.3.0"' ), 'late homepage patch exposes the current submission-copy version' );
submit_expect( false !== strpos( $home_patch, 'branddad-ai-help' ), 'late homepage patch is limited to the exact legacy section' );
submit_expect( false !== strpos( $home_patch, 'IMDb Submission Service — One Contribution' ), 'late homepage patch contains approved submission wording' );
submit_expect( false === strpos( $home_patch, '/product/branddad-ai-imdb-submission-pack/' ), 'late homepage patch does not invent a second IMDb product path' );
submit_expect( false !== strpos( $home_patch, "link.href='/product/ai-press-release-pack/" ), 'late homepage patch restores the missing live press-release card' );
submit_expect( false === strpos( $home_patch, 'innerHTML' ), 'late homepage patch constructs the trusted card without an HTML injection sink' );

class BdsSubmitTestProduct {
	private $slug;
	public function __construct( $slug ) { $this->slug = $slug; }
	public function get_slug() { return $this->slug; }
}

submit_expect(
	'Buy this submission service' === bds_submit_add_to_cart_text( 'Add to cart', new BdsSubmitTestProduct( 'ai-imdb-submission-pack' ) ),
	'one-time submission products use a specific purchase action'
);
submit_expect(
	'Add to cart' === bds_submit_add_to_cart_text( 'Add to cart', new BdsSubmitTestProduct( 'unrelated-product' ) ),
	'unrelated products keep their existing purchase action'
);

class BdsSubmitTestItem {
	public $meta = array();
	private $product;
	public function __construct( $product = null ) { $this->product = $product; }
	public function add_meta_data( $key, $value, $unique = false ) { $this->meta[ $key ] = $value; }
	public function get_meta( $key, $single = true ) { return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : ''; }
	public function get_product() { return $this->product; }
}

class BdsSubmitTestOrder {
	public $items = array();
	public $notes = array();
	public $meta = array();
	public $paid = false;
	public $created_via = 'checkout';
	public $status = 'pending';
	private $id;
	public function __construct( $id = 1001 ) { $this->id = $id; }
	public function get_id() { return $this->id; }
	public function get_items() { return $this->items; }
	public function add_order_note( $note ) { $this->notes[] = $note; return count( $this->notes ); }
	public function is_paid() { return $this->paid; }
	public function get_created_via() { return $this->created_via; }
	public function has_status( $statuses ) { return in_array( $this->status, (array) $statuses, true ); }
	public function get_meta( $key, $single = true ) { return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : ''; }
	public function update_meta_data( $key, $value ) { $this->meta[ $key ] = $value; }
	public function save() { return $this->id; }
}

$item = new BdsSubmitTestItem();
bds_submit_order_line_item( $item, 'key', array( 'data' => new BdsSubmitTestProduct( 'ai-imdb-submission-pack' ) ), null );
submit_expect( 'ai-imdb-submission-pack' === $item->meta['_bds_submission_service_slug'], 'immutable service slug is recorded' );
submit_expect( 'branddad_submits' === $item->meta['_bds_submission_mode'], 'submission mode is recorded' );
submit_expect( 'awaiting_customer_details' === $item->meta['_bds_submission_status'], 'initial fulfillment status is fail-closed' );
submit_expect( 'yes' === $item->meta['_bds_customer_approval_required'], 'customer approval is required' );
submit_expect( 'no' === $item->meta['_bds_external_fee_included'], 'external fees are not silently included' );

$unrelated = new BdsSubmitTestItem();
bds_submit_order_line_item( $unrelated, 'key', array( 'data' => new BdsSubmitTestProduct( 'unrelated-product' ) ), null );
submit_expect( array() === $unrelated->meta, 'unrelated products receive no submission metadata' );

$order = new BdsSubmitTestOrder( 1001 );
$order->items[] = $item;
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $order ), 'unpaid checkout creates no staff task' );
submit_expect( 0 === count( $order->notes ), 'unpaid order contains no fulfillment note' );
submit_expect( '' === (string) $order->get_meta( '_bds_submission_staff_task_note_id', true ), 'unpaid order has no task marker' );

$order->paid = true;
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $order ), 'confirmed payment creates the staff task' );
submit_expect( 1 === count( $order->notes ), 'confirmed payment creates exactly one fulfillment note' );
submit_expect( false !== strpos( $order->notes[0], 'Never request a password' ), 'staff note forbids password collection' );
submit_expect( 1 === absint( $order->get_meta( '_bds_submission_staff_task_note_id', true ) ), 'paid task note id is recorded' );
submit_expect( 'queued' === $order->get_meta( '_bds_submission_fulfillment_status', true ), 'paid task records a queued fulfillment status' );
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $order ), 'duplicate payment notification is idempotent' );
submit_expect( 1 === count( $order->notes ), 'duplicate payment notification creates no second task' );

$manual_quote = new BdsSubmitTestOrder( 1002 );
$manual_quote->paid = true;
$manual_quote->created_via = 'admin';
$manual_quote->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'done-for-you-ai-management' ) );
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $manual_quote ), 'paid admin order for accepted Done-for-You quote creates a task' );
submit_expect( 1 === count( $manual_quote->notes ), 'accepted quote produces one paid fulfillment task' );
submit_expect( false !== strpos( $manual_quote->notes[0], 'accepted written scope' ), 'quote task names the accepted scope boundary' );

$public_quote = new BdsSubmitTestOrder( 1003 );
$public_quote->paid = true;
$public_quote->created_via = 'checkout';
$public_quote->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'done-for-you-ai-management' ) );
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $public_quote ), 'browser checkout cannot activate quote-only fulfillment' );
submit_expect( 0 === count( $public_quote->notes ), 'quote-only browser order creates no staff task' );

$spoofed_admin_quote = new BdsSubmitTestOrder( 1007 );
$spoofed_admin_quote->paid = true;
$spoofed_admin_quote->created_via = 'admin';
$spoofed_admin_item = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'unrelated-product' ) );
$spoofed_admin_item->meta['_bds_submission_service_slug'] = 'done-for-you-ai-management';
$spoofed_admin_quote->items[] = $spoofed_admin_item;
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $spoofed_admin_quote ), 'admin metadata cannot impersonate the Done-for-You product' );
submit_expect( 0 === count( $spoofed_admin_quote->notes ), 'spoofed admin quote creates no task' );

$custom_unpaid = new BdsSubmitTestOrder( 1004 );
$custom_unpaid->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'branddad-custom-automation' ) );
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $custom_unpaid ), 'unpaid custom automation checkout creates no staff task' );
submit_expect( 0 === count( $custom_unpaid->notes ), 'unpaid custom automation order has no task note' );

$custom_unpaid->paid = true;
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $custom_unpaid ), 'paid custom automation order creates one onboarding task' );
submit_expect( 1 === count( $custom_unpaid->notes ), 'paid custom automation order has exactly one task note' );
submit_expect( false !== strpos( $custom_unpaid->notes[0], 'minimum onboarding facts' ), 'custom automation task sets the onboarding boundary' );
submit_expect( false !== strpos( $custom_unpaid->notes[0], 'separate written approval' ), 'custom automation task protects scope and extra charges' );
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $custom_unpaid ), 'custom automation duplicate paid event is idempotent' );
submit_expect( 1 === count( $custom_unpaid->notes ), 'custom automation duplicate event creates no second task' );

$custom_renewal = new BdsSubmitTestOrder( 1005 );
$custom_renewal->paid = true;
$custom_renewal->created_via = 'subscription';
$custom_renewal->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'branddad-custom-automation' ) );
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $custom_renewal ), 'paid custom automation renewal creates one continuation task' );
submit_expect( 1 === count( $custom_renewal->notes ), 'custom automation renewal has exactly one task note' );
submit_expect( false !== strpos( $custom_renewal->notes[0], 'this billing period' ), 'custom automation renewal task is billing-period scoped' );
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $custom_renewal ), 'custom automation renewal replay is idempotent' );
submit_expect( 1 === count( $custom_renewal->notes ), 'custom automation renewal replay creates no second task' );

$custom_spoof = new BdsSubmitTestOrder( 1006 );
$custom_spoof->paid = true;
$custom_spoof_item = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'unrelated-product' ) );
$custom_spoof_item->meta['_bds_submission_service_slug'] = 'branddad-custom-automation';
$custom_spoof->items[] = $custom_spoof_item;
submit_expect( false === bds_submit_maybe_create_paid_staff_task( $custom_spoof ), 'submission metadata cannot impersonate the custom automation product' );
submit_expect( 0 === count( $custom_spoof->notes ), 'spoofed custom automation metadata creates no task' );

$sales_plans = array(
	'branddad-ai-sales-basic' => array( '25 approved knowledge items', 'one lead form' ),
	'branddad-ai-sales-plus'  => array( '75 approved knowledge items', 'two supported integrations' ),
);
$sales_order_id = 1010;
foreach ( $sales_plans as $sales_slug => $expected_scope ) {
	$sales_order_id++;
	$sales_order = new BdsSubmitTestOrder( $sales_order_id );
	$sales_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( $sales_slug ) );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $sales_order ), $sales_slug . ' creates no installation task before payment' );
	$sales_order->paid = true;
	submit_expect( true === bds_submit_maybe_create_paid_staff_task( $sales_order ), $sales_slug . ' creates one installation task after payment' );
	submit_expect( 1 === count( $sales_order->notes ), $sales_slug . ' has exactly one installation task' );
	submit_expect( false !== strpos( $sales_order->notes[0], $expected_scope[0] ), $sales_slug . ' task includes its knowledge limit' );
	submit_expect( false !== strpos( $sales_order->notes[0], $expected_scope[1] ), $sales_slug . ' task includes its integration limit' );
	submit_expect( false !== strpos( $sales_order->notes[0], 'do not request credentials in an order note' ), $sales_slug . ' task protects credentials' );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $sales_order ), $sales_slug . ' duplicate paid event is idempotent' );
	submit_expect( 1 === count( $sales_order->notes ), $sales_slug . ' duplicate event creates no second task' );
}

$direct_services = array(
	'business-growth-consultation-60' => array( '60-minute session', 'written priority summary' ),
	'complete-business-fix'          => array( 'secure intake', 'rollback information' ),
);
foreach ( $direct_services as $direct_slug => $expected_scope ) {
	$sales_order_id++;
	$direct_order = new BdsSubmitTestOrder( $sales_order_id );
	$direct_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( $direct_slug ) );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $direct_order ), $direct_slug . ' creates no work before payment' );
	$direct_order->paid = true;
	submit_expect( true === bds_submit_maybe_create_paid_staff_task( $direct_order ), $direct_slug . ' creates one staff task after payment' );
	submit_expect( 1 === count( $direct_order->notes ), $direct_slug . ' creates exactly one task' );
	submit_expect( false !== strpos( $direct_order->notes[0], $expected_scope[0] ), $direct_slug . ' task contains the first scope boundary' );
	submit_expect( false !== strpos( $direct_order->notes[0], $expected_scope[1] ), $direct_slug . ' task contains the second scope boundary' );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $direct_order ), $direct_slug . ' duplicate paid event is idempotent' );
	submit_expect( 1 === count( $direct_order->notes ), $direct_slug . ' duplicate event creates no second task' );
}

$paid_registry = bds_submit_paid_service_registry();
submit_expect( 17 === count( $paid_registry ), 'all approved staff-delivered products are registered' );
foreach ( $paid_registry as $registered_slug => $registered_service ) {
	submit_expect( '' !== trim( (string) $registered_service['label'] ), $registered_slug . ' has a private task label' );
	submit_expect( '' !== trim( (string) $registered_service['required'] ), $registered_slug . ' defines the minimum intake' );
	submit_expect( '' !== trim( (string) $registered_service['instructions'] ), $registered_slug . ' defines a bounded delivery instruction' );
}

$expanded_staff_services = array(
	'gbp-setup-optimization',
	'fix-my-website',
	'website-seo-audit',
	'website-seo-fixes',
	'local-seo-management-starter',
	'local-seo-management-growth',
	'google-review-growth-setup',
	'google-review-growth-monthly',
	'business-directory-distribution',
	'website-conversion-makeover',
	'social-profile-optimization-bundle',
	'monthly-website-care',
);
foreach ( $expanded_staff_services as $staff_slug ) {
	$sales_order_id++;
	$staff_order = new BdsSubmitTestOrder( $sales_order_id );
	$staff_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( $staff_slug ) );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $staff_order ), $staff_slug . ' creates no task before payment' );
	$staff_order->paid = true;
	submit_expect( true === bds_submit_maybe_create_paid_staff_task( $staff_order ), $staff_slug . ' creates one task after payment' );
	submit_expect( 1 === count( $staff_order->notes ), $staff_slug . ' creates exactly one task note' );
	submit_expect( false !== strpos( $staff_order->notes[0], 'Required intake:' ), $staff_slug . ' task contains bounded intake' );
	submit_expect( 'queued' === $staff_order->get_meta( '_bds_submission_fulfillment_status', true ), $staff_slug . ' records queued fulfillment' );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $staff_order ), $staff_slug . ' ignores a duplicate paid event' );
	submit_expect( 1 === count( $staff_order->notes ), $staff_slug . ' remains exactly one task after replay' );
}

$cancelled_order = new BdsSubmitTestOrder( 3001 );
$cancelled_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'fix-my-website' ) );
$cancelled_order->paid = true;
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $cancelled_order ), 'cancellation test begins with one paid task' );
$cancelled_order->status = 'cancelled';
submit_expect( true === bds_submit_maybe_stop_paid_staff_task( $cancelled_order ), 'cancelled order adds one stop/review task' );
submit_expect( 2 === count( $cancelled_order->notes ), 'cancelled order preserves the original task and adds one stop note' );
submit_expect( 'cancelled' === $cancelled_order->get_meta( '_bds_submission_fulfillment_status', true ), 'cancelled order records stopped fulfillment status' );
submit_expect( '' !== $cancelled_order->get_meta( '_bds_submission_staff_task_stopped_at', true ), 'cancelled order records the stop time' );
submit_expect( false === bds_submit_maybe_stop_paid_staff_task( $cancelled_order ), 'duplicate cancellation event is idempotent' );
submit_expect( 2 === count( $cancelled_order->notes ), 'duplicate cancellation creates no extra note' );

$refunded_order = new BdsSubmitTestOrder( 3002 );
$refunded_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'website-seo-audit' ) );
$refunded_order->paid = true;
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $refunded_order ), 'refund test begins with one paid task' );
$refunded_order->status = 'refunded';
submit_expect( true === bds_submit_maybe_stop_paid_staff_task( $refunded_order ), 'fully refunded order adds one stop/review task' );
submit_expect( 2 === count( $refunded_order->notes ), 'fully refunded order preserves history and adds one stop note' );
submit_expect( 'refunded' === $refunded_order->get_meta( '_bds_submission_fulfillment_status', true ), 'fully refunded order records refunded fulfillment status' );
submit_expect( false === bds_submit_maybe_stop_paid_staff_task( $refunded_order ), 'duplicate refund event is idempotent' );

$unpaid_cancelled_order = new BdsSubmitTestOrder( 3003 );
$unpaid_cancelled_order->status = 'cancelled';
$unpaid_cancelled_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'fix-my-website' ) );
submit_expect( false === bds_submit_maybe_stop_paid_staff_task( $unpaid_cancelled_order ), 'cancelled order without a paid task creates no stop task' );
submit_expect( 0 === count( $unpaid_cancelled_order->notes ), 'cancelled unpaid order receives no fulfillment note' );

$active_order = new BdsSubmitTestOrder( 3004 );
$active_order->items[] = new BdsSubmitTestItem( new BdsSubmitTestProduct( 'fix-my-website' ) );
$active_order->paid = true;
submit_expect( true === bds_submit_maybe_create_paid_staff_task( $active_order ), 'active-order test begins with one paid task' );
$active_order->status = 'processing';
submit_expect( false === bds_submit_maybe_stop_paid_staff_task( $active_order ), 'processing or partially-refunded order is not automatically stopped' );
submit_expect( 1 === count( $active_order->notes ), 'active order keeps only its original task' );

$service_order_id = 2000;
foreach ( array_keys( $services ) as $service_slug ) {
	$service_order_id++;
	$service_item = new BdsSubmitTestItem( new BdsSubmitTestProduct( $service_slug ) );
	$service_order = new BdsSubmitTestOrder( $service_order_id );
	$service_order->items[] = $service_item;
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $service_order ), $service_slug . ' creates no task before payment' );
	$service_order->paid = true;
	submit_expect( true === bds_submit_maybe_create_paid_staff_task( $service_order ), $service_slug . ' creates one task after payment' );
	submit_expect( 1 === count( $service_order->notes ), $service_slug . ' has exactly one paid task' );
	submit_expect( false !== strpos( $service_order->notes[0], $services[ $service_slug ]['name'] ), $service_slug . ' task names the purchased service' );
	submit_expect( false === bds_submit_maybe_create_paid_staff_task( $service_order ), $service_slug . ' ignores a duplicate paid event' );
	submit_expect( 1 === count( $service_order->notes ), $service_slug . ' remains exactly one task after replay' );
}

submit_expect( ! isset( $submit_actions['woocommerce_checkout_order_created'] ), 'checkout creation is not a fulfillment trigger' );
submit_expect( 'bds_submit_maybe_create_paid_staff_task' === $submit_actions['woocommerce_payment_complete'], 'payment completion is a fulfillment trigger' );
submit_expect( 'bds_submit_maybe_create_paid_staff_task' === $submit_actions['woocommerce_order_status_processing'], 'paid processing status is a recovery trigger' );
submit_expect( 'bds_submit_maybe_create_paid_staff_task' === $submit_actions['woocommerce_order_status_completed'], 'paid completed status is a recovery trigger' );
submit_expect( 'bds_submit_maybe_stop_paid_staff_task' === $submit_actions['woocommerce_order_status_cancelled'], 'cancelled status is a fulfillment stop trigger' );
submit_expect( 'bds_submit_maybe_stop_paid_staff_task' === $submit_actions['woocommerce_order_status_refunded'], 'fully refunded status is a fulfillment stop trigger' );

if ( $failed ) {
	fwrite( STDERR, "{$failed} assisted submission tests failed\n" );
	exit( 1 );
}

echo "assisted submission tests passed\n";
