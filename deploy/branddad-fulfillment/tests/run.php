<?php
/**
 * Deterministic tests for BrandDad Customer Fulfillment Intelligence.
 */

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return strip_tags( (string) $text );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $text ) {
		return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $text ) );
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $text ) {
		$text = strtolower( trim( (string) $text ) );
		$text = preg_replace( '/[^a-z0-9]+/', '-', $text );
		return trim( (string) $text, '-' );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return filter_var( $url, FILTER_VALIDATE_URL ) ? (string) $url : '';
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url ) {
		return parse_url( (string) $url );
	}
}

require dirname( __DIR__, 2 ) . '/branddad-intelligence/bds-intelligence-core.php';
require dirname( __DIR__ ) . '/customer-fulfillment-core.php';

$tests  = 0;
$failed = 0;

function bds_fulfill_test( $condition, $label ) {
	global $tests, $failed;
	$tests++;
	if ( $condition ) {
		echo "PASS: {$label}\n";
		return;
	}
	$failed++;
	echo "FAIL: {$label}\n";
}

$catalog = json_decode( file_get_contents( dirname( __DIR__ ) . '/service-catalog-snapshot.v1.json' ), true );
$contracts = json_decode( file_get_contents( dirname( __DIR__ ) . '/fulfillment-contracts.v1.json' ), true );
$workflows = json_decode( file_get_contents( dirname( __DIR__ ) . '/customer-workflow-contracts.v1.json' ), true );

bds_fulfill_test( is_array( $catalog ) && JSON_ERROR_NONE === json_last_error(), 'catalog snapshot is valid JSON' );
bds_fulfill_test( 98 === count( $catalog['products'] ), 'all 98 public products are inventoried' );
bds_fulfill_test( 19 === count( $contracts['contracts'] ), 'all 19 fulfillment contracts are defined' );
bds_fulfill_test( is_array( $workflows ) && 8 === count( $workflows['workflows'] ), 'all eight customer AI workflow contracts are defined' );
$workflow_schemas_valid = true;
foreach ( $workflows['workflows'] as $workflow ) {
	if ( empty( $workflow['allowance_key'] ) || empty( $workflow['system_prompt'] ) || empty( $workflow['output_schema'] ) || ! array_key_exists( 'additionalProperties', $workflow['output_schema'] ) || false !== $workflow['output_schema']['additionalProperties'] ) {
		$workflow_schemas_valid = false;
		break;
	}
	if ( '#/shared_output_fields/claims' !== $workflow['output_schema']['properties']['claims']['$ref'] ) {
		$workflow_schemas_valid = false;
		break;
	}
}
bds_fulfill_test( $workflow_schemas_valid, 'every customer workflow has an allowance, prompt, and strict output schema' );

$ids = array();
$all_mapped = true;
foreach ( $catalog['products'] as $product ) {
	if ( isset( $ids[ $product['id'] ] ) || empty( $contracts['contracts'][ $product['fulfillment_contract'] ] ) ) {
		$all_mapped = false;
	}
	$ids[ $product['id'] ] = true;
}
bds_fulfill_test( $all_mapped && 98 === count( $ids ), 'every product maps uniquely to an existing contract' );

$essentials = $contracts['contracts']['business_essentials'];
bds_fulfill_test( 7 === $essentials['billing']['trial_days'] && true === $essentials['billing']['card_required'] && false === $essentials['billing']['trial_is_free'] && 2999 === $essentials['billing']['monthly_price_cents'], 'Business Essentials billing contract is exact' );
bds_fulfill_test( array( 'business_health_summary' => 1, 'social_draft' => 10, 'local_seo_report' => 1, 'review_response_draft' => 5 ) === $essentials['allowances'], 'Business Essentials allowances are exact' );
bds_fulfill_test( false === $contracts['contracts']['linkedin_growth_restricted']['enabled'], 'LinkedIn fulfillment stays disabled during restriction' );

$live_product = array( 'id' => 53760, 'price_cents' => 2999, 'currency' => 'USD' );
$catalog_product = null;
foreach ( $catalog['products'] as $row ) {
	if ( 53760 === $row['id'] ) {
		$catalog_product = $row;
		break;
	}
}
$context = array( 'customer_id' => 10, 'business_id' => 20, 'owner_verified' => true, 'request_id' => 'request-essentials-1' );
$disabled = bds_fulfill_contract_decision( $live_product, $catalog_product, $contracts, $context );
bds_fulfill_test( false === $disabled['eligible_to_create_job'] && in_array( 'contract_disabled', $disabled['holds'], true ), 'customer execution fails closed while contract is disabled' );

$enabled_contracts = $contracts;
$enabled_contracts['contracts']['business_essentials']['enabled'] = true;
$enabled = bds_fulfill_contract_decision( $live_product, $catalog_product, $enabled_contracts, $context );
bds_fulfill_test( true === $enabled['eligible_to_create_job'] && 'create_idempotent_job_and_reserve' === $enabled['next'], 'verified enabled product can create an idempotent job' );

$quote_product = array( 'id' => 53644, 'price_cents' => 0, 'currency' => 'USD' );
$quote_catalog = null;
foreach ( $catalog['products'] as $row ) {
	if ( 53644 === $row['id'] ) {
		$quote_catalog = $row;
		break;
	}
}
$quote_contracts = $contracts;
$quote_contracts['contracts']['quote_first_ai']['enabled'] = true;
$quote_no = bds_fulfill_contract_decision( $quote_product, $quote_catalog, $quote_contracts, $context );
bds_fulfill_test( false === $quote_no['eligible_to_create_job'] && in_array( 'accepted_quote_and_order', $quote_no['holds'], true ) && ! in_array( 'zero_price_ambiguous', $quote_no['holds'], true ), 'zero-price quote product is not mistaken for free fulfillment' );

$quote_context = $context;
$quote_context['accepted_quote_id'] = 'quote-1';
$quote_context['paid_order_id'] = 'order-1';
$quote_yes = bds_fulfill_contract_decision( $quote_product, $quote_catalog, $quote_contracts, $quote_context );
bds_fulfill_test( true === $quote_yes['eligible_to_create_job'], 'accepted paid quote can enter its scoped workflow' );

$allowances = bds_fulfill_allowance_summary(
	array( 'social_draft' => 10, 'local_seo_report' => 1 ),
	array( 'social_draft' => 3, 'local_seo_report' => 1 ),
	array( 'social_draft' => 2 )
);
bds_fulfill_test( 5 === $allowances['social_draft']['remaining'] && true === $allowances['local_seo_report']['exhausted'], 'allowance summary subtracts committed and reserved usage' );

$dashboard = bds_fulfill_dashboard_decision(
	array(
		'customer_id' => 10,
		'business_id' => 20,
		'owner_verified' => true,
		'billing_state' => 'active',
		'plan_id' => 'business-essentials',
		'limits' => array( 'social_draft' => 10 ),
		'used' => array( 'social_draft' => 2 ),
		'reserved' => array( 'social_draft' => 1 ),
		'profile' => array( 'business_name' => 'Example', 'industry' => 'Restaurant', 'goals' => array( 'local discovery' ), 'location' => 'Cancun', 'target_customers' => 'Visitors' ),
		'recent_jobs' => array( array( 'id' => 'job-1', 'operation' => 'social_draft', 'state' => 'review_required', 'updated_at' => '2026-12-03T10:00:00-05:00' ) ),
		'performance' => array(
			array( 'name' => 'directory_views', 'value' => 12, 'unit' => 'count', 'source' => 'directory', 'observed_at' => '2026-12-03T10:00:00-05:00' ),
			array( 'name' => 'invalid_without_source', 'value' => 99 ),
			array( 'name' => 'invalid_infinite', 'value' => INF, 'source' => 'test', 'observed_at' => '2026-12-03T10:00:00-05:00' ),
		),
	)
);
bds_fulfill_test( true === $dashboard['available'] && true === $dashboard['profile_complete'] && 7 === $dashboard['allowances']['social_draft']['remaining'], 'dashboard DTO exposes verified plan, work, and remaining allowance' );
bds_fulfill_test( 1 === count( $dashboard['performance'] ) && 'directory' === $dashboard['performance'][0]['source'], 'dashboard includes only measured metrics with source and observation time' );

$dashboard_no = bds_fulfill_dashboard_decision( array( 'billing_state' => 'active' ) );
bds_fulfill_test( false === $dashboard_no['available'] && in_array( 'customer_ownership', $dashboard_no['holds'], true ), 'dashboard fails closed without customer ownership' );

$growth = bds_fulfill_growth_plan(
	array(
		'profile' => array( 'industry' => 'Restaurant', 'location' => 'Playa del Carmen', 'target_customers' => 'Local diners', 'goals' => array( 'more social content' ) ),
		'allowances' => array( 'social_draft' => array( 'remaining' => 4 ), 'local_seo_report' => array( 'remaining' => 1 ) ),
		'budget_cents' => 3000,
		'observed_metrics' => array( 'source' => 'verified_test_fixture' ),
	),
	array(
		array( 'id' => 'social', 'name' => 'AI Social Growth', 'price' => 29.99, 'checkout_url' => 'https://branddad.social/product/ai-social-growth/', 'active' => true, 'features' => array( 'social_content' ) ),
	)
);
bds_fulfill_test( 'create_social_draft' === $growth['actions'][0]['action'] || 'create_social_draft' === $growth['actions'][1]['action'], 'growth assistant prioritizes an included relevant allowance' );
bds_fulfill_test( 'social' === $growth['product']['id'], 'growth assistant selects the lowest-priced verified fit inside budget' );

$seo = bds_fulfill_seo_analysis(
	array(
		array( 'query' => 'cancun restaurant marketing', 'page' => 'https://branddad.social/a/', 'clicks' => 5, 'previous_clicks' => 20, 'impressions' => 500, 'ctr' => 0.01, 'position' => 9.2 ),
		array( 'query' => 'cancun restaurant marketing', 'page' => 'https://branddad.social/b/', 'clicks' => 2, 'previous_clicks' => 2, 'impressions' => 150, 'ctr' => 0.013, 'position' => 18.0 ),
	),
	array(
		array( 'source_url' => 'https://branddad.social/source/', 'target_url' => 'https://branddad.social/a/', 'relevance_score' => 0.82, 'verified_same_tenant' => true, 'already_linked' => false ),
	)
);
$seo_types = array_column( $seo['opportunities'], 'type' );
bds_fulfill_test( in_array( 'near_page_one', $seo_types, true ) && in_array( 'low_ctr', $seo_types, true ) && in_array( 'content_decay', $seo_types, true ), 'SEO analysis identifies grounded near-page-one, low-CTR, and decay opportunities' );
bds_fulfill_test( 1 === count( $seo['cannibalization'] ) && 1 === count( $seo['internal_links'] ) && false === $seo['guarantees'], 'SEO analysis identifies cannibalization and approved link candidates without guarantees' );

$profit = bds_fulfill_profitability(
	array(
		'recognized_revenue_cents' => 2999,
		'payment_processing_cents' => 117,
		'platform_cents' => 200,
		'human_fulfillment_cents' => 100,
		'variable_budget_cents' => 600,
		'minimum_margin_bps' => 7000,
	),
	array( 'social_draft' => array( 'used' => 5, 'reserved' => 2 ) ),
	array( 'social_draft' => 50000 )
);
bds_fulfill_test( 350000 === $profit['variable_cost_micros'] && false === $profit['over_variable_budget'], 'profitability includes used and reserved variable cost in microdollars' );
bds_fulfill_test( $profit['gross_micros'] > 0 && $profit['margin_bps'] > 7000, 'profitable subscription reports positive contribution and margin' );

$profit_incomplete = bds_fulfill_profitability(
	array( 'recognized_revenue_cents' => 2999, 'variable_budget_cents' => 600, 'minimum_margin_bps' => 7000 ),
	array( 'unknown_provider_task' => array( 'used' => 1, 'reserved' => 0 ) ),
	array()
);
bds_fulfill_test( false === $profit_incomplete['complete'] && 'cost_data_incomplete' === $profit_incomplete['action'], 'missing provider cost is held instead of treated as free' );

$transition = bds_fulfill_job_transition(
	array( 'id' => 'job-1', 'business_id' => 20, 'state' => 'running', 'processed_event_keys' => array() ),
	array( 'target_state' => 'review_required', 'idempotency_key' => 'event-1' )
);
bds_fulfill_test( true === $transition['apply'], 'valid job transition is accepted' );

$invalid_transition = bds_fulfill_job_transition(
	array( 'id' => 'job-1', 'business_id' => 20, 'state' => 'delivered', 'processed_event_keys' => array() ),
	array( 'target_state' => 'running', 'idempotency_key' => 'event-2' )
);
bds_fulfill_test( false === $invalid_transition['apply'] && in_array( 'invalid_transition', $invalid_transition['holds'], true ), 'terminal job cannot return to running' );

$duplicate_transition = bds_fulfill_job_transition(
	array( 'id' => 'job-1', 'business_id' => 20, 'state' => 'running', 'processed_event_keys' => array( 'event-1' ) ),
	array( 'target_state' => 'review_required', 'idempotency_key' => 'event-1' )
);
bds_fulfill_test( true === $duplicate_transition['duplicate'] && false === $duplicate_transition['apply'], 'duplicate job event is acknowledged without a second transition' );

$recovery = bds_fulfill_recovery_decision( array( 'code' => 'provider_503', 'attempt' => 1, 'retry_after' => 90, 'deliverable_stored' => false ) );
bds_fulfill_test( true === $recovery['retry'] && 90 === $recovery['delay_seconds'] && 'retain_reservation' === $recovery['reservation_action'], 'transient provider failure retries with the same reservation' );

$recovery_no = bds_fulfill_recovery_decision( array( 'code' => 'authorization', 'attempt' => 1, 'deliverable_stored' => false ) );
bds_fulfill_test( false === $recovery_no['retry'] && 'release_reservation' === $recovery_no['reservation_action'], 'authorization failure does not retry and releases reservation' );

$reconcile = bds_fulfill_reconciliation_decision(
	array(
		'billing_state' => 'active',
		'entitlement_state' => 'missing',
		'limit' => 10,
		'used' => 9,
		'reserved' => 2,
		'reservation_stale' => true,
		'provider_completed' => false,
	)
);
bds_fulfill_test( false === $reconcile['consistent'] && in_array( 'reconcile_missing_entitlement', $reconcile['actions'], true ) && in_array( 'pause_usage_and_reconcile_allowance', $reconcile['actions'], true ), 'reconciliation detects missing entitlement and excessive usage' );
bds_fulfill_test( false === $reconcile['automatic_mutation_allowed'], 'reconciliation never mutates billing or entitlement automatically' );

echo "\nTests: {$tests}; failures: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
