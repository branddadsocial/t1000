<?php

require_once dirname( __DIR__ ) . '/revenue-intelligence-core.php';

$tests = 0;
$failures = 0;
function rev_test( $condition, $message ) {
	global $tests, $failures;
	$tests++;
	if ( $condition ) { echo "PASS: {$message}\n"; return; }
	$failures++;
	echo "FAIL: {$message}\n";
}
function rev_json( $path ) {
	$data = json_decode( file_get_contents( $path ), true );
	rev_test( is_array( $data ) && JSON_ERROR_NONE === json_last_error(), basename( $path ) . ' parses' );
	return $data;
}

$root      = dirname( __DIR__, 2 );
$rules     = rev_json( dirname( __DIR__ ) . '/revenue-engine.v1.json' );
$catalog   = rev_json( $root . '/branddad-fulfillment/service-catalog-snapshot.v1.json' );
$contracts = rev_json( $root . '/branddad-fulfillment/fulfillment-contracts.v1.json' );

rev_test( false === $rules['enabled'] && false === $rules['automatic_messages'] && false === $rules['automatic_experiment_winner'], 'all execution defaults off' );
rev_test( 98 === count( $catalog['products'] ), 'reuses all 98 audited products' );
rev_test( 19 === count( $contracts['contracts'] ), 'reuses all 19 fulfillment contracts' );
rev_test( 3000 === $rules['affiliate_commission_basis_points'], 'eligible affiliate policy is 30 percent' );
rev_test( 3 === $rules['recommendation_limit'], 'recommendation count is bounded to three' );
rev_test( 8 === count( $rules['journeys'] ), 'eight customer journeys are defined' );

$signals = bds_rev_capabilities_from_signals(
	array( 'goals' => array( 'more_leads', 'local_visibility' ), 'industry' => 'restaurant', 'location' => 'Playa del Carmen', 'directory_member' => false ),
	array(
		'website_health_score' => array( 'verified' => true, 'value' => 65, 'source' => 'website-check', 'age_days' => 1 ),
		'social_posts_30d' => array( 'verified' => true, 'value' => 2, 'source' => 'connected-platform', 'age_days' => 2 ),
		'unanswered_reviews' => array( 'verified' => false, 'value' => 10, 'source' => 'unverified', 'age_days' => 1 )
	),
	$rules['signal_policy']
);
rev_test( true === $signals['eligible'] && in_array( 'lead_assistance', $signals['capabilities'], true ), 'stated lead goal maps to lead assistance' );
rev_test( in_array( 'local_seo', $signals['capabilities'], true ) && in_array( 'business_health', $signals['capabilities'], true ), 'verified goals and website signal map to capabilities' );
rev_test( in_array( 'social_content', $signals['capabilities'], true ) && ! in_array( 'review_responses', $signals['capabilities'], true ), 'only verified performance signals are used' );
rev_test( 'claim_or_create_free_directory_listing' === $signals['free_next_step'], 'nonmember receives the free Directory step' );
$stale_signals = bds_rev_capabilities_from_signals( array( 'goals' => array(), 'directory_member' => true ), array( 'website_health_score' => array( 'verified' => true, 'value' => 20, 'source' => 'old-check', 'age_days' => 90 ) ), $rules['signal_policy'] );
rev_test( empty( $stale_signals['capabilities'] ), 'stale metrics do not drive recommendations' );

$runtime_catalog = array();
foreach ( $catalog['products'] as $product ) {
	$product['runtime_active'] = in_array( $product['id'], array( 53760, 53755, 53756, 53757, 53591, 53592, 53593 ), true );
	$product['fulfillment_ready'] = $product['runtime_active'];
	$runtime_catalog[] = $product;
}

$result = bds_rev_recommendations(
	array( 'required_capabilities' => array( 'social_content', 'local_seo' ), 'active_product_ids' => array(), 'budget_cents' => 3000, 'allowances' => array() ),
	$runtime_catalog, $contracts['contracts'], $rules
);
rev_test( true === $result['eligible'] && 53760 === $result['products'][0]['product_id'], 'Business Essentials is the verified combined fit' );
rev_test( 1 === count( $result['products'] ), 'combined need does not overwhelm with unrelated choices' );

$included = bds_rev_recommendations(
	array( 'required_capabilities' => array( 'social_content', 'local_seo' ), 'active_product_ids' => array(), 'budget_cents' => 3000, 'allowances' => array( 'social_draft' => array( 'remaining' => 4 ) ) ),
	$runtime_catalog, $contracts['contracts'], $rules
);
rev_test( 'social_draft' === $included['included_actions'][0]['allowance'], 'included allowance is offered before upsell' );
rev_test( 53755 === $included['products'][0]['product_id'], 'remaining uncovered need selects lowest-priced fit' );

$already_owned = bds_rev_recommendations(
	array( 'required_capabilities' => array( 'local_seo' ), 'active_product_ids' => array( '53755' ), 'budget_cents' => 5000, 'allowances' => array() ),
	$runtime_catalog, $contracts['contracts'], $rules
);
rev_test( 53755 !== ( $already_owned['products'][0]['product_id'] ?? 0 ), 'active product is not recommended again' );

$unready = $runtime_catalog;
foreach ( $unready as &$product ) { if ( 53755 === $product['id'] ) { $product['fulfillment_ready'] = false; } }
unset( $product );
$unready_result = bds_rev_recommendations(
	array( 'required_capabilities' => array( 'local_seo' ), 'active_product_ids' => array(), 'budget_cents' => 2500, 'allowances' => array() ),
	$unready, $contracts['contracts'], $rules
);
rev_test( empty( $unready_result['products'] ), 'unready products are never recommended' );

$opted_out = bds_rev_recommendations( array( 'required_capabilities' => array( 'local_seo' ), 'active_product_ids' => array(), 'budget_cents' => 3000, 'opted_out' => true ), $runtime_catalog, $contracts['contracts'], $rules );
rev_test( false === $opted_out['eligible'] && 'opted_out' === $opted_out['holds'][0], 'opt-out suppresses recommendation' );

$step = bds_rev_journey_step( 'event_organizer', array( 'completed_steps' => array( 'publish_event' ) ), $rules['journeys'] );
rev_test( 'verify_event_details' === $step['next_step'], 'event organizer receives the next useful step' );
$guest = bds_rev_journey_step( 'directory_guest', array( 'completed_steps' => array() ), $rules['journeys'] );
rev_test( 'browse_without_registration' === $guest['next_step'], 'Directory guests can browse first' );
rev_test( false === bds_rev_journey_step( 'unknown', array(), $rules['journeys'] )['eligible'], 'unknown journey fails closed' );

$event = array(
	'event_id' => 'evt_001', 'subject_ref' => 'subject_1', 'site' => 'social', 'event_type' => 'purchase',
	'source' => 'organic', 'occurred_at' => '2026-12-03T12:00:00Z', 'amount_cents' => 2999, 'cost_cents' => 500,
	'financial_verified' => true, 'analytics_consent' => false, 'campaign' => 'business-essentials'
);
$normalized = bds_rev_attribution_event( $event, $rules['attribution'] );
rev_test( true === $normalized['eligible'] && 64 === strlen( $normalized['dedupe_key'] ), 'verified purchase normalizes with deterministic dedupe key' );
rev_test( $normalized['dedupe_key'] === bds_rev_attribution_event( $event, $rules['attribution'] )['dedupe_key'], 'same event dedupes consistently' );
$fake_revenue = bds_rev_attribution_event( array_merge( $event, array( 'financial_verified' => false ) ), $rules['attribution'] );
rev_test( false === $fake_revenue['eligible'] && in_array( 'unverified_financial_event', $fake_revenue['holds'], true ), 'browser cannot invent revenue' );
$no_consent = bds_rev_attribution_event( array_merge( $event, array( 'event_type' => 'article_view', 'financial_verified' => false ) ), $rules['attribution'] );
rev_test( false === $no_consent['eligible'] && in_array( 'analytics_consent', $no_consent['holds'], true ), 'nonfinancial analytics requires consent' );
$bad_source = bds_rev_attribution_event( array_merge( $event, array( 'source' => 'invented' ) ), $rules['attribution'] );
rev_test( false === $bad_source['eligible'], 'unknown attribution source fails closed' );

$affiliate = bds_rev_affiliate_decision( array( 'affiliate_ref' => 'partner_1', 'referred_customer_ref' => 'customer_2', 'partnero_verified' => true, 'terms_accepted' => true, 'contact_consent' => true, 'eligible_net_revenue_cents' => 10000 ), 3000 );
rev_test( true === $affiliate['eligible'] && 3000 === $affiliate['commission_cents'], 'eligible commission calculates at 30 percent' );
rev_test( false === $affiliate['pay_commission'] && false === $affiliate['send_message'], 'decision neither pays nor messages' );
$self = bds_rev_affiliate_decision( array( 'affiliate_ref' => 'partner_1', 'referred_customer_ref' => 'customer_2', 'partnero_verified' => true, 'terms_accepted' => true, 'contact_consent' => true, 'self_referral' => true, 'eligible_net_revenue_cents' => 10000 ), 3000 );
rev_test( false === $self['eligible'] && in_array( 'self_referral', $self['holds'], true ), 'self-referral is held' );
$refund = bds_rev_affiliate_decision( array( 'affiliate_ref' => 'partner_1', 'referred_customer_ref' => 'customer_2', 'partnero_verified' => true, 'terms_accepted' => true, 'contact_consent' => true, 'refund_or_chargeback' => true, 'eligible_net_revenue_cents' => 10000 ), 3000 );
rev_test( false === $refund['eligible'], 'refund or chargeback blocks commission' );
$unverified_affiliate = bds_rev_affiliate_decision( array( 'affiliate_ref' => 'partner_1', 'referred_customer_ref' => 'customer_2', 'terms_accepted' => true, 'contact_consent' => true, 'eligible_net_revenue_cents' => 10000 ), 3000 );
rev_test( false === $unverified_affiliate['eligible'] && in_array( 'affiliate_identity', $unverified_affiliate['holds'], true ), 'unverified affiliate identity is held' );

$gap = bds_rev_network_gap( array( 'city' => 'Chicago', 'country' => 'United States', 'category' => 'Automotive', 'observed_searches' => 25, 'matching_listings' => 1, 'window_days' => 30 ), $rules['network_gap'] );
rev_test( true === $gap['is_gap'] && false === $gap['estimated'], 'actual city/category gap is identified' );
$not_gap = bds_rev_network_gap( array( 'city' => 'Cancun', 'country' => 'Mexico', 'category' => 'Restaurants', 'observed_searches' => 25, 'matching_listings' => 20, 'window_days' => 30 ), $rules['network_gap'] );
rev_test( false === $not_gap['is_gap'], 'well-supplied city/category is not called a gap' );
$too_short = bds_rev_network_gap( array( 'city' => 'Tulum', 'country' => 'Mexico', 'category' => 'Events', 'observed_searches' => 25, 'matching_listings' => 0, 'window_days' => 2 ), $rules['network_gap'] );
rev_test( false === $too_short['is_gap'], 'short observation window cannot produce a gap' );

$retention = bds_rev_retention_decision( array( 'days_active' => 10, 'tasks_used' => 0, 'failed_jobs' => 0, 'days_until_renewal' => 5, 'helpful_followups_30d' => 0 ), $rules['retention'] );
rev_test( 'medium' === $retention['risk'] && in_array( 'offer_included_first_result', $retention['actions'], true ), 'unused subscription gets included-value assistance' );
rev_test( false === $retention['send_message'] && false === $retention['upsell'], 'retention decision does not send or upsell automatically' );
$failure = bds_rev_retention_decision( array( 'days_active' => 3, 'tasks_used' => 1, 'failed_jobs' => 1, 'days_until_renewal' => 20, 'helpful_followups_30d' => 0 ), $rules['retention'] );
rev_test( 'high' === $failure['risk'] && 'resolve_fulfillment_problem' === $failure['actions'][0], 'fulfillment failure outranks sales' );
$cancelled = bds_rev_retention_decision( array( 'cancellation_requested' => true ), $rules['retention'] );
rev_test( empty( $cancelled['actions'] ) && false === $cancelled['upsell'], 'cancellation suppresses retention marketing' );

$events = array(
	array( 'verified' => true, 'dedupe_key' => 'k1', 'event_type' => 'purchase', 'amount_cents' => 2999, 'cost_cents' => 500 ),
	array( 'verified' => true, 'dedupe_key' => 'k1', 'event_type' => 'purchase', 'amount_cents' => 2999, 'cost_cents' => 500 ),
	array( 'verified' => true, 'dedupe_key' => 'k2', 'event_type' => 'renewal', 'amount_cents' => 2999, 'cost_cents' => 400 ),
	array( 'verified' => true, 'dedupe_key' => 'k3', 'event_type' => 'refund', 'amount_cents' => 1000, 'cost_cents' => 0 ),
	array( 'verified' => true, 'dedupe_key' => 'k4', 'event_type' => 'registration' ),
	array( 'verified' => false, 'dedupe_key' => 'k5', 'event_type' => 'purchase', 'amount_cents' => 999999 )
);
$summary = bds_rev_command_center( $events, array( array( 'verified' => true, 'status' => 'active', 'monthly_value_cents' => 2999 ) ) );
rev_test( 5998 === $summary['metrics']['recognized_revenue_cents'], 'verified revenue is counted once' );
rev_test( 1000 === $summary['metrics']['refund_cents'] && 4998 === $summary['metrics']['net_revenue_cents'], 'refund is separated from revenue' );
rev_test( 4098 === $summary['metrics']['gross_profit_cents'], 'gross profit uses verified fulfillment cost' );
rev_test( 2999 === $summary['metrics']['mrr_cents'] && 1 === $summary['metrics']['active_subscriptions'], 'MRR uses verified active subscriptions' );
rev_test( 4 === $summary['verified_event_count'], 'duplicate and unverified events are excluded' );

$experiment_policy = $rules['experiments'];
$assignment_a = bds_rev_experiment_assignment( 'subject_1', array( 'id' => 'services-headline-v1', 'surface' => 'landing_copy', 'variants' => array( 'control', 'plain_language' ), 'enabled' => true, 'consent' => true ), $experiment_policy );
$assignment_b = bds_rev_experiment_assignment( 'subject_1', array( 'id' => 'services-headline-v1', 'surface' => 'landing_copy', 'variants' => array( 'control', 'plain_language' ), 'enabled' => true, 'consent' => true ), $experiment_policy );
rev_test( true === $assignment_a['eligible'] && $assignment_a['variant'] === $assignment_b['variant'], 'experiment assignment is stable' );
rev_test( false === $assignment_a['automatic_winner'], 'experiment cannot deploy an automatic winner' );
$checkout_experiment = bds_rev_experiment_assignment( 'subject_1', array( 'id' => 'checkout-v1', 'surface' => 'checkout', 'variants' => array( 'a', 'b' ), 'enabled' => true, 'consent' => true ), $experiment_policy );
rev_test( false === $checkout_experiment['eligible'], 'checkout experiments are forbidden' );
$no_consent_experiment = bds_rev_experiment_assignment( 'subject_1', array( 'id' => 'copy-v1', 'surface' => 'landing_copy', 'variants' => array( 'a', 'b' ), 'enabled' => true, 'consent' => false ), $experiment_policy );
rev_test( false === $no_consent_experiment['eligible'], 'experiment requires consent' );

rev_test( null === bds_rev_number( INF ), 'non-finite numbers are rejected' );
rev_test( null === bds_rev_uint( -1 ), 'negative integers are rejected' );
rev_test( null === bds_rev_slug( '../tenant' ), 'path-like identifiers are rejected' );

echo "\nTests: {$tests}; failures: {$failures}\n";
exit( $failures ? 1 : 0 );
