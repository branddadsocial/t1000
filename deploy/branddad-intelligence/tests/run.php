<?php
/**
 * Deterministic tests for BrandDad Intelligence Core.
 */

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return strip_tags( (string) $text );
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $text ) {
		$text = strtolower( trim( (string) $text ) );
		$text = preg_replace( '/[^a-z0-9]+/', '-', $text );
		return trim( (string) $text, '-' );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $text ) {
		return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $text ) );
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

require dirname( __DIR__ ) . '/bds-intelligence-core.php';

$tests  = 0;
$failed = 0;

function bds_test( $condition, $label ) {
	global $tests, $failed;
	$tests++;
	if ( $condition ) {
		echo "PASS: {$label}\n";
		return;
	}
	$failed++;
	echo "FAIL: {$label}\n";
}

$key = bds_intel_idempotency_key( 'business-7', 'social_draft', 'request-123456' );
bds_test( 64 === strlen( $key ), 'idempotency key is a SHA-256 digest' );
bds_test( '' === bds_intel_idempotency_key( '', 'social_draft', 'request-123456' ), 'missing tenant fails closed' );

$duplicate = bds_intel_duplicate_decision(
	array( 'title' => 'Local SEO checklist for restaurants', 'slug' => 'local-seo-restaurants', 'summary' => 'A practical checklist.' ),
	array(
		array( 'id' => 4, 'site' => 'social', 'title' => 'Local SEO checklist for restaurants', 'slug' => 'local-seo-restaurants', 'summary' => 'A practical checklist.' ),
	)
);
bds_test( true === $duplicate['hold'] && 1.0 === $duplicate['score'], 'exact editorial duplicate is held' );

$distinct = bds_intel_duplicate_decision(
	array( 'title' => 'How coffee shops prepare for holiday events', 'slug' => 'coffee-holiday-events', 'summary' => 'Event preparation for independent cafes.' ),
	array(
		array( 'id' => 5, 'site' => 'directory', 'title' => 'Choosing a remote web designer', 'slug' => 'remote-web-designer', 'summary' => 'A buyer guide for website work.' ),
	)
);
bds_test( false === $distinct['hold'], 'materially different topic is not held' );

$quality_pass = bds_intel_quality_decision(
	array(
		'verdict' => 'pass',
		'score' => 91,
		'dimensions' => array( 'rhythm' => 14, 'specificity' => 14, 'structure' => 14, 'voice' => 14, 'cliche_density' => 14, 'hedging' => 8, 'narrative_grounding' => 8, 'natural_read' => 5 ),
		'invented_claims' => 0,
		'unsupported_claims' => 0,
		'fact_errors' => 0,
		'blockers' => array(),
	),
	array( 'minimum_score' => 88 )
);
bds_test( true === $quality_pass['pass'], 'quality passes only with score and zero factual blockers' );

$quality_hold = bds_intel_quality_decision(
	array(
		'verdict' => 'pass',
		'score' => 95,
		'dimensions' => array( 'rhythm' => 15, 'specificity' => 15, 'structure' => 15, 'voice' => 15, 'cliche_density' => 15, 'hedging' => 10, 'narrative_grounding' => 5, 'natural_read' => 5 ),
		'invented_claims' => 1,
		'unsupported_claims' => 0,
		'fact_errors' => 0,
		'blockers' => array(),
	),
	array( 'minimum_score' => 88 )
);
bds_test( false === $quality_hold['pass'] && in_array( 'invented_claims', $quality_hold['issues'], true ), 'invented claim always holds' );

$quality_tampered = bds_intel_quality_decision(
	array(
		'verdict' => 'pass',
		'score' => 99,
		'dimensions' => array( 'rhythm' => 10, 'specificity' => 10, 'structure' => 10, 'voice' => 10, 'cliche_density' => 10, 'hedging' => 10, 'narrative_grounding' => 10, 'natural_read' => 5 ),
		'invented_claims' => 0,
		'unsupported_claims' => 0,
		'fact_errors' => 0,
		'blockers' => array(),
	),
	array( 'minimum_score' => 88 )
);
bds_test( false === $quality_tampered['pass'] && in_array( 'dimension_integrity', $quality_tampered['issues'], true ), 'quality score must equal its component scores' );

$social_cadence = bds_intel_cadence_decision(
	'social',
	'2026-12-04T12:30:00-05:00',
	array( '2026-12-01T12:30:00-05:00', '2026-12-02T12:30:00-05:00', '2026-12-03T12:30:00-05:00' )
);
bds_test( false === $social_cadence['eligible'] && 3 === $social_cadence['limit'], 'Social cadence stops after three weekly articles' );

$directory_cadence = bds_intel_cadence_decision(
	'directory',
	'2026-12-04T12:30:00-05:00',
	array( '2026-12-04T08:00:00-05:00' )
);
bds_test( false === $directory_cadence['eligible'] && 1 === $directory_cadence['limit'], 'Directory cadence stops after one daily article' );

$event = array(
	'id'        => 10,
	'title'     => 'Playa Business Meetup',
	'url'       => 'https://directory.branddad.social/listing/playa-business-meetup/',
	'start'     => '2026-12-10T18:00:00-05:00',
	'places'    => array( 'playa-del-carmen' ),
	'cancelled' => false,
	'image'     => 'https://directory.branddad.social/wp-content/uploads/event.webp',
);
$event_ok = bds_intel_event_decision( $event, '2026-12-03T12:00:00-05:00' );
bds_test( true === $event_ok['eligible'] && array( 'facebook', 'instagram' ) === $event_ok['recommended_channels'], 'verified upcoming event is eligible for a recommendation' );

$event['cancelled'] = true;
$event_no = bds_intel_event_decision( $event, '2026-12-03T12:00:00-05:00' );
bds_test( false === $event_no['eligible'] && in_array( 'event_cancelled', $event_no['holds'], true ), 'cancelled event is held' );

$engagement = bds_intel_engagement_decision(
	array(
		'tenant_id'          => 'business-7',
		'conversation_id'    => 'conversation-8',
		'provider_authorized'=> true,
		'consent'            => true,
		'opted_out'          => false,
		'duplicate'          => false,
		'frequency_blocked'  => false,
		'human_escalation'   => false,
		'approval_mode'      => 'automatic',
	)
);
bds_test( true === $engagement['eligible_to_send'], 'authorized consented interaction can reach the existing provider send gate' );

$engagement['opted_out'] = true;
$engagement_no = bds_intel_engagement_decision( $engagement );
bds_test( false === $engagement_no['eligible_to_send'] && in_array( 'opted_out', $engagement_no['holds'], true ), 'opt-out prevents sending' );

$catalog = array(
	array( 'id' => 'pro', 'name' => 'Pro', 'price' => 49.99, 'checkout_url' => 'https://branddad.social/product/pro/', 'active' => true, 'features' => array( 'seo', 'social' ) ),
	array( 'id' => 'starter', 'name' => 'Starter', 'price' => 19.99, 'checkout_url' => 'https://branddad.social/product/starter/', 'active' => true, 'features' => array( 'seo' ) ),
	array( 'id' => 'draft', 'name' => 'Draft', 'price' => 1, 'checkout_url' => 'https://branddad.social/product/draft/', 'active' => false, 'features' => array( 'seo', 'social' ) ),
);
$recommend = bds_intel_conversion_decision( array( 'trial_eligible' => true, 'trial_used' => false ), $catalog, array( 'seo' ) );
bds_test( 'starter' === $recommend['recommendation']['id'], 'lowest-priced verified active product is selected' );

$unsafe_catalog = array(
	array( 'id' => 'bad', 'name' => 'Bad', 'price' => 1, 'checkout_url' => 'https://attacker.example/checkout', 'active' => true, 'features' => array( 'seo' ) ),
);
$unsafe_recommend = bds_intel_conversion_decision( array(), $unsafe_catalog, array( 'seo' ) );
bds_test( null === $unsafe_recommend['recommendation'], 'off-domain checkout links are never recommended' );

$billing_catalog = array(
	array( 'product_id' => 'business-essentials', 'price_id' => 'price_verified', 'amount_cents' => 2999, 'currency' => 'usd', 'active' => true ),
);
$billing_event = array(
	'signature_verified' => true,
	'event_id' => 'evt_verified_1',
	'event_type' => 'invoice.paid',
	'payment_status' => 'paid',
	'customer_id' => 'cus_server_side',
	'order_id' => 'order_server_side',
	'livemode' => false,
	'expected_livemode' => false,
	'product_id' => 'business-essentials',
	'price_id' => 'price_verified',
	'amount_cents' => 2999,
	'currency' => 'usd',
);
$billing_ok = bds_intel_billing_event_decision( $billing_event, $billing_catalog );
bds_test( true === $billing_ok['accepted'] && 'provision_idempotently' === $billing_ok['action'], 'verified paid catalog event is eligible for idempotent provisioning' );

$billing_event['amount_cents'] = 1999;
$billing_bad = bds_intel_billing_event_decision( $billing_event, $billing_catalog );
bds_test( false === $billing_bad['accepted'] && in_array( 'price_mismatch', $billing_bad['holds'], true ), 'billing amount mismatch is held for reconciliation' );

$billing_event['amount_cents'] = 2999;
$billing_event['duplicate'] = true;
$billing_duplicate = bds_intel_billing_event_decision( $billing_event, $billing_catalog );
bds_test( true === $billing_duplicate['accepted'] && 'no_op_duplicate' === $billing_duplicate['action'], 'duplicate verified payment event is acknowledged without duplicate provisioning' );

$context = array(
	'user_id'          => 9,
	'business_id'      => 77,
	'owner_verified'   => true,
	'billing_state'    => 'active',
	'features'         => array( 'social_draft' => 10, 'health_summary' => 1 ),
	'used'             => array( 'social_draft' => 3 ),
	'reserved'         => array( 'social_draft' => 1 ),
	'request_id'       => 'request-123456',
);
$entitled = bds_intel_entitlement_decision( $context, 'social_draft' );
bds_test( true === $entitled['allowed'] && 5 === $entitled['remaining_after'], 'active owner receives one reserved social-draft unit' );

$context['used']['social_draft'] = 9;
$entitlement_no = bds_intel_entitlement_decision( $context, 'social_draft' );
bds_test( false === $entitlement_no['allowed'] && in_array( 'allowance', $entitlement_no['holds'], true ), 'used plus reserved allowance fails closed' );

$trial = $context;
$trial['used']['social_draft'] = 0;
$trial['reserved']['social_draft'] = 0;
$trial['billing_state'] = 'trialing';
$trial['card_required_met'] = true;
$trial['trial_expires_at'] = '2026-12-02T00:00:00Z';
$trial['now'] = '2026-12-03T00:00:00Z';
$trial_no = bds_intel_entitlement_decision( $trial, 'social_draft' );
bds_test( false === $trial_no['allowed'] && in_array( 'trial_expired', $trial_no['holds'], true ), 'expired card-required trial fails closed' );

$retry = bds_intel_retry_decision( 'provider_503', 1, 120 );
bds_test( true === $retry['retry'] && 120 === $retry['delay_seconds'], 'transient provider error respects Retry-After' );

$no_retry = bds_intel_retry_decision( 'authorization', 1 );
bds_test( false === $no_retry['retry'] && 'dead_letter' === $no_retry['next_state'], 'authorization error never retries automatically' );

$contract_path = dirname( __DIR__ ) . '/make-prompt-contracts.v1.json';
$contracts = json_decode( file_get_contents( $contract_path ), true );
bds_test( is_array( $contracts ) && JSON_ERROR_NONE === json_last_error(), 'Make prompt contract is valid JSON' );
bds_test( 12 === count( isset( $contracts['writing_profiles'] ) ? $contracts['writing_profiles'] : array() ), 'all twelve BrandDad writing profiles are present' );
bds_test( 8 === count( isset( $contracts['workflows'] ) ? $contracts['workflows'] : array() ), 'all eight intelligence workflows are present' );
$workflow_contracts_valid = true;
foreach ( isset( $contracts['workflows'] ) ? $contracts['workflows'] : array() as $workflow ) {
	if ( empty( $workflow['system_prompt'] ) || empty( $workflow['user_prompt'] ) || empty( $workflow['output_schema'] ) ) {
		$workflow_contracts_valid = false;
		break;
	}
}
bds_test( $workflow_contracts_valid, 'every intelligence workflow has system, user, and output schema contracts' );

echo "\nTests: {$tests}; failures: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
