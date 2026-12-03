<?php
/**
 * BrandDad Customer Fulfillment and Revenue Intelligence.
 *
 * Pure decision functions only. This file performs no authentication, network,
 * database, filesystem, billing, publishing, messaging, or provider action.
 *
 * @package BrandDad
 */

if ( defined( 'BDS_FULFILLMENT_CORE_VERSION' ) ) {
	return;
}

define( 'BDS_FULFILLMENT_CORE_VERSION', '0.1.0' );

/**
 * Bounded non-negative integer.
 *
 * @param mixed $value Raw value.
 * @param int   $maximum Upper bound.
 * @return int
 */
function bds_fulfill_uint( $value, $maximum = 1000000000 ) {
	if ( ! is_numeric( $value ) ) {
		return 0;
	}
	return max( 0, min( (int) $maximum, (int) $value ) );
}

/**
 * Validate and clamp a finite floating-point observation.
 *
 * @param mixed $value Raw value.
 * @param float $minimum Lower bound.
 * @param float $maximum Upper bound.
 * @param float $default Default for non-finite/non-numeric values.
 * @return float
 */
function bds_fulfill_float( $value, $minimum, $maximum, $default = 0.0 ) {
	if ( ! is_numeric( $value ) ) {
		return (float) $default;
	}
	$number = (float) $value;
	if ( ! is_finite( $number ) ) {
		return (float) $default;
	}
	return max( (float) $minimum, min( (float) $maximum, $number ) );
}

/**
 * Bounded normalized text.
 *
 * @param mixed $value Raw value.
 * @param int   $maximum Maximum bytes.
 * @return string
 */
function bds_fulfill_text( $value, $maximum = 500 ) {
	$text = trim( wp_strip_all_tags( (string) $value ) );
	$maximum = max( 1, min( 20000, (int) $maximum ) );
	return strlen( $text ) > $maximum ? substr( $text, 0, $maximum ) : $text;
}

/**
 * Resolve a product to an approved fulfillment contract.
 *
 * @param array<string,mixed> $product Live server-side product DTO.
 * @param array<string,mixed> $catalog Product snapshot entry.
 * @param array<string,mixed> $contracts Contract document.
 * @param array<string,mixed> $context Verified order/connection context.
 * @return array<string,mixed>
 */
function bds_fulfill_contract_decision( $product, $catalog, $contracts, $context ) {
	$holds      = array();
	$product_id = isset( $product['id'] ) ? (int) $product['id'] : 0;
	$catalog_id = isset( $catalog['id'] ) ? (int) $catalog['id'] : 0;
	if ( $product_id < 1 || $product_id !== $catalog_id ) {
		$holds[] = 'product_mapping';
	}
	$contract_id = sanitize_key( isset( $catalog['fulfillment_contract'] ) ? $catalog['fulfillment_contract'] : '' );
	$contract    = isset( $contracts['contracts'][ $contract_id ] ) && is_array( $contracts['contracts'][ $contract_id ] ) ? $contracts['contracts'][ $contract_id ] : null;
	if ( ! $contract ) {
		$holds[] = 'contract_missing';
	}
	$price_cents = isset( $product['price_cents'] ) && is_numeric( $product['price_cents'] ) ? (int) $product['price_cents'] : -1;
	$currency    = strtolower( bds_fulfill_text( isset( $product['currency'] ) ? $product['currency'] : '', 3 ) );
	if ( $price_cents < 0 || 3 !== strlen( $currency ) ) {
		$holds[] = 'live_price';
	}
	$mode = $contract ? sanitize_key( isset( $contract['mode'] ) ? $contract['mode'] : '' ) : '';
	if ( 0 === $price_cents && 'quote_first' !== $mode ) {
		$holds[] = 'zero_price_ambiguous';
	}
	if ( 'restricted' === $mode ) {
		$holds[] = 'restricted';
	}
	if ( $contract && empty( $contract['enabled'] ) ) {
		$holds[] = 'contract_disabled';
	}
	if ( 'quote_first' === $mode && ( empty( $context['accepted_quote_id'] ) || empty( $context['paid_order_id'] ) ) ) {
		$holds[] = 'accepted_quote_and_order';
	}
	if ( empty( $context['customer_id'] ) || empty( $context['business_id'] ) || empty( $context['owner_verified'] ) ) {
		$holds[] = 'customer_ownership';
	}
	if ( empty( $context['request_id'] ) ) {
		$holds[] = 'request_id';
	}
	$holds = array_values( array_unique( $holds ) );
	return array(
		'eligible_to_create_job' => ! $holds,
		'holds'                  => $holds,
		'product_id'             => $product_id,
		'contract_id'            => $contract_id,
		'mode'                   => $mode,
		'workflows'              => $contract && isset( $contract['workflows'] ) ? array_slice( (array) $contract['workflows'], 0, 20 ) : array(),
		'customer_review_required' => $contract ? ! empty( $contract['customer_review_required'] ) : true,
		'next'                   => $holds ? 'hold_for_reconciliation' : 'create_idempotent_job_and_reserve',
	);
}

/**
 * Build a safe allowance summary.
 *
 * @param array<string,mixed> $limits Operation limits.
 * @param array<string,mixed> $used Committed usage.
 * @param array<string,mixed> $reserved Reserved usage.
 * @return array<string,array<string,int|bool>>
 */
function bds_fulfill_allowance_summary( $limits, $used, $reserved ) {
	$summary = array();
	foreach ( array_slice( $limits, 0, 50, true ) as $raw_operation => $raw_limit ) {
		$operation = sanitize_key( $raw_operation );
		if ( '' === $operation ) {
			continue;
		}
		$limit = bds_fulfill_uint( $raw_limit, 1000000 );
		$spent = bds_fulfill_uint( isset( $used[ $operation ] ) ? $used[ $operation ] : 0, 1000000 );
		$held  = bds_fulfill_uint( isset( $reserved[ $operation ] ) ? $reserved[ $operation ] : 0, 1000000 );
		$summary[ $operation ] = array(
			'limit'     => $limit,
			'used'      => $spent,
			'reserved'  => $held,
			'remaining' => max( 0, $limit - $spent - $held ),
			'exhausted' => ( $spent + $held ) >= $limit,
			'anomaly'   => ( $spent + $held ) > $limit,
		);
	}
	ksort( $summary );
	return $summary;
}

/**
 * Build the customer dashboard DTO from verified server-side state.
 *
 * @param array<string,mixed> $context Verified customer/business state.
 * @return array<string,mixed>
 */
function bds_fulfill_dashboard_decision( $context ) {
	$holds = array();
	if ( empty( $context['customer_id'] ) || empty( $context['business_id'] ) || empty( $context['owner_verified'] ) ) {
		$holds[] = 'customer_ownership';
	}
	$billing_state = isset( $context['billing_state'] ) ? sanitize_key( $context['billing_state'] ) : '';
	if ( ! in_array( $billing_state, array( 'trialing', 'active', 'past_due', 'cancelled', 'none' ), true ) ) {
		$holds[] = 'billing_state';
	}
	$allowances = bds_fulfill_allowance_summary(
		isset( $context['limits'] ) && is_array( $context['limits'] ) ? $context['limits'] : array(),
		isset( $context['used'] ) && is_array( $context['used'] ) ? $context['used'] : array(),
		isset( $context['reserved'] ) && is_array( $context['reserved'] ) ? $context['reserved'] : array()
	);
	$profile = isset( $context['profile'] ) && is_array( $context['profile'] ) ? $context['profile'] : array();
	$required_profile = array( 'business_name', 'industry', 'goals', 'location', 'target_customers' );
	$missing = array();
	foreach ( $required_profile as $field ) {
		if ( empty( $profile[ $field ] ) ) {
			$missing[] = $field;
		}
	}
	$jobs = array();
	foreach ( array_slice( isset( $context['recent_jobs'] ) && is_array( $context['recent_jobs'] ) ? $context['recent_jobs'] : array(), 0, 20 ) as $job ) {
		if ( ! is_array( $job ) || empty( $job['id'] ) || empty( $job['operation'] ) || empty( $job['state'] ) ) {
			continue;
		}
		$jobs[] = array(
			'id'        => bds_fulfill_text( $job['id'], 120 ),
			'operation' => sanitize_key( $job['operation'] ),
			'state'     => sanitize_key( $job['state'] ),
			'updated_at'=> bds_fulfill_text( isset( $job['updated_at'] ) ? $job['updated_at'] : '', 40 ),
		);
	}
	$performance = array();
	foreach ( array_slice( isset( $context['performance'] ) && is_array( $context['performance'] ) ? $context['performance'] : array(), 0, 20 ) as $metric ) {
		if ( ! is_array( $metric ) || empty( $metric['name'] ) || ! isset( $metric['value'] ) || ! is_numeric( $metric['value'] ) || ! is_finite( (float) $metric['value'] ) || empty( $metric['source'] ) || empty( $metric['observed_at'] ) ) {
			continue;
		}
		$performance[] = array(
			'name'        => sanitize_key( $metric['name'] ),
			'value'       => (float) $metric['value'],
			'unit'        => bds_fulfill_text( isset( $metric['unit'] ) ? $metric['unit'] : 'count', 20 ),
			'source'      => bds_fulfill_text( $metric['source'], 80 ),
			'observed_at' => bds_fulfill_text( $metric['observed_at'], 40 ),
		);
	}
	return array(
		'available'           => ! $holds,
		'holds'               => $holds,
		'billing_state'       => $billing_state,
		'plan_id'             => sanitize_key( isset( $context['plan_id'] ) ? $context['plan_id'] : '' ),
		'allowances'          => $allowances,
		'profile_complete'    => ! $missing,
		'missing_profile'     => $missing,
		'recent_work'         => $jobs,
		'performance'         => $performance,
		'primary_next_action' => $missing ? 'complete_business_profile' : 'use_included_allowance_or_review_work',
	);
}

/**
 * Generate grounded growth actions without inventing analytics.
 *
 * @param array<string,mixed> $context Verified customer context.
 * @param array<int,array<string,mixed>> $catalog Authoritative active catalog DTOs.
 * @return array<string,mixed>
 */
function bds_fulfill_growth_plan( $context, $catalog ) {
	$profile = isset( $context['profile'] ) && is_array( $context['profile'] ) ? $context['profile'] : array();
	$allowances = isset( $context['allowances'] ) && is_array( $context['allowances'] ) ? $context['allowances'] : array();
	$goals = isset( $profile['goals'] ) ? strtolower( bds_fulfill_text( is_array( $profile['goals'] ) ? implode( ' ', $profile['goals'] ) : $profile['goals'], 1000 ) ) : '';
	$actions = array();
	$missing = array();
	foreach ( array( 'industry', 'location', 'target_customers' ) as $field ) {
		if ( empty( $profile[ $field ] ) ) {
			$missing[] = $field;
		}
	}
	if ( $missing ) {
		$actions[] = array(
			'priority' => 1,
			'type'     => 'profile',
			'action'   => 'complete_business_profile',
			'evidence' => $missing,
			'cost'     => 'included',
		);
	}
	$included_map = array(
		'business_health_summary' => 'run_business_health_summary',
		'local_seo_report'        => 'run_local_seo_report',
		'social_draft'            => 'create_social_draft',
		'review_response_draft'   => 'create_review_response_draft',
	);
	foreach ( $included_map as $operation => $action ) {
		if ( isset( $allowances[ $operation ]['remaining'] ) && (int) $allowances[ $operation ]['remaining'] > 0 ) {
			$relevant = true;
			if ( 'social_draft' === $operation ) {
				$relevant = '' === $goals || false !== strpos( $goals, 'social' ) || false !== strpos( $goals, 'content' ) || false !== strpos( $goals, 'customer' );
			}
			if ( 'local_seo_report' === $operation ) {
				$relevant = ! empty( $profile['location'] );
			}
			if ( $relevant ) {
				$actions[] = array(
					'priority' => 2,
					'type'     => 'included_allowance',
					'action'   => $action,
					'evidence' => array( 'remaining' => (int) $allowances[ $operation ]['remaining'] ),
					'cost'     => 'included',
				);
			}
		}
	}
	$budget_cents = isset( $context['budget_cents'] ) ? bds_fulfill_uint( $context['budget_cents'], 100000000 ) : 0;
	$required = array();
	if ( false !== strpos( $goals, 'lead' ) || false !== strpos( $goals, 'inquir' ) ) {
		$required[] = 'lead_assistance';
	}
	if ( false !== strpos( $goals, 'local' ) || false !== strpos( $goals, 'google' ) || false !== strpos( $goals, 'seo' ) ) {
		$required[] = 'local_seo';
	}
	if ( false !== strpos( $goals, 'social' ) || false !== strpos( $goals, 'content' ) ) {
		$required[] = 'social_content';
	}
	$recommendation = null;
	if ( $required && function_exists( 'bds_intel_conversion_decision' ) ) {
		$eligible_catalog = array();
		foreach ( array_slice( $catalog, 0, 200 ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$price_cents = isset( $row['price_cents'] ) && is_numeric( $row['price_cents'] ) ? bds_fulfill_uint( $row['price_cents'], 100000000 ) : ( isset( $row['price'] ) && is_numeric( $row['price'] ) ? bds_fulfill_uint( round( (float) $row['price'] * 100 ), 100000000 ) : null );
			if ( null === $price_cents || $price_cents > $budget_cents ) {
				continue;
			}
			$row['price'] = $price_cents / 100;
			$eligible_catalog[] = $row;
		}
		$pick = bds_intel_conversion_decision(
			array(
				'opted_out'         => ! empty( $context['opted_out'] ),
				'active_product_ids' => isset( $context['active_product_ids'] ) ? $context['active_product_ids'] : array(),
				'trial_eligible'     => ! empty( $context['trial_eligible'] ),
				'trial_used'         => ! empty( $context['trial_used'] ),
			),
			$eligible_catalog,
			$required
		);
		$recommendation = $pick['recommendation'];
	}
	usort(
		$actions,
		function ( $left, $right ) {
			return $left['priority'] <=> $right['priority'];
		}
	);
	return array(
		'actions'          => array_slice( $actions, 0, 8 ),
		'product'          => $recommendation,
		'observed_metrics' => isset( $context['observed_metrics'] ) && is_array( $context['observed_metrics'] ) ? array_slice( $context['observed_metrics'], 0, 20, true ) : array(),
		'note'             => 'Recommendations use verified profile, allowance, catalog, budget, and supplied observations only.',
	);
}

/**
 * Analyze verified Search Console rows and link candidates.
 *
 * @param array<int,array<string,mixed>> $rows Search Console rows.
 * @param array<int,array<string,mixed>> $link_candidates Precomputed same-tenant candidates.
 * @param array<string,mixed> $thresholds Configurable decision thresholds.
 * @return array<string,mixed>
 */
function bds_fulfill_seo_analysis( $rows, $link_candidates, $thresholds = array() ) {
	$min_impressions = isset( $thresholds['min_impressions'] ) ? bds_fulfill_uint( $thresholds['min_impressions'], 100000000 ) : 100;
	$low_ctr         = bds_fulfill_float( isset( $thresholds['low_ctr'] ) ? $thresholds['low_ctr'] : 0.02, 0.0, 1.0, 0.02 );
	$decay_ratio     = bds_fulfill_float( isset( $thresholds['decay_ratio'] ) ? $thresholds['decay_ratio'] : 0.70, 0.05, 0.95, 0.70 );
	$opportunities   = array();
	$by_query        = array();
	$observed_rows   = 0;
	foreach ( array_slice( $rows, 0, 1000 ) as $row ) {
		if ( ! is_array( $row ) || empty( $row['query'] ) || empty( $row['page'] ) ) {
			continue;
		}
		$query = bds_fulfill_text( $row['query'], 300 );
		$page  = esc_url_raw( $row['page'] );
		if ( '' === $query || '' === $page ) {
			continue;
		}
		$clicks      = bds_fulfill_uint( isset( $row['clicks'] ) ? $row['clicks'] : 0, 100000000 );
		$impressions = bds_fulfill_uint( isset( $row['impressions'] ) ? $row['impressions'] : 0, 100000000 );
		$ctr         = isset( $row['ctr'] ) ? bds_fulfill_float( $row['ctr'], 0.0, 1.0, $impressions > 0 ? $clicks / $impressions : 0.0 ) : ( $impressions > 0 ? $clicks / $impressions : 0.0 );
		$position    = bds_fulfill_float( isset( $row['position'] ) ? $row['position'] : 0.0, 0.0, 1000.0, 0.0 );
		$previous    = bds_fulfill_uint( isset( $row['previous_clicks'] ) ? $row['previous_clicks'] : 0, 100000000 );
		$observed_rows++;
		$by_query[ strtolower( $query ) ][] = array( 'page' => $page, 'impressions' => $impressions );
		if ( $impressions >= $min_impressions && $position > 4.0 && $position <= 15.0 ) {
			$opportunities[] = array( 'type' => 'near_page_one', 'query' => $query, 'page' => $page, 'observed' => array( 'impressions' => $impressions, 'position' => $position ) );
		}
		if ( $impressions >= $min_impressions && $ctr < $low_ctr ) {
			$opportunities[] = array( 'type' => 'low_ctr', 'query' => $query, 'page' => $page, 'observed' => array( 'impressions' => $impressions, 'clicks' => $clicks, 'ctr' => round( $ctr, 6 ) ) );
		}
		if ( $previous >= 10 && $clicks < (int) floor( $previous * $decay_ratio ) ) {
			$opportunities[] = array( 'type' => 'content_decay', 'query' => $query, 'page' => $page, 'observed' => array( 'current_clicks' => $clicks, 'previous_clicks' => $previous ) );
		}
	}
	$cannibalization = array();
	foreach ( $by_query as $query => $items ) {
		$pages = array_values( array_unique( array_column( $items, 'page' ) ) );
		$total_impressions = array_sum( array_column( $items, 'impressions' ) );
		if ( count( $pages ) > 1 && $total_impressions >= $min_impressions ) {
			$cannibalization[] = array( 'query' => $query, 'pages' => array_slice( $pages, 0, 10 ), 'observed_impressions' => $total_impressions );
		}
	}
	$internal_links = array();
	foreach ( array_slice( $link_candidates, 0, 500 ) as $candidate ) {
		if ( ! is_array( $candidate ) || empty( $candidate['verified_same_tenant'] ) || ! empty( $candidate['already_linked'] ) ) {
			continue;
		}
		$score = bds_fulfill_float( isset( $candidate['relevance_score'] ) ? $candidate['relevance_score'] : 0.0, 0.0, 1.0, 0.0 );
		if ( $score < 0.70 ) {
			continue;
		}
		$source = esc_url_raw( isset( $candidate['source_url'] ) ? $candidate['source_url'] : '' );
		$target = esc_url_raw( isset( $candidate['target_url'] ) ? $candidate['target_url'] : '' );
		if ( '' === $source || '' === $target || $source === $target ) {
			continue;
		}
		$internal_links[] = array( 'source_url' => $source, 'target_url' => $target, 'relevance_score' => round( $score, 4 ), 'approval_required' => true );
	}
	return array(
		'observed_rows'      => $observed_rows,
		'opportunities'      => array_slice( $opportunities, 0, 200 ),
		'cannibalization'    => array_slice( $cannibalization, 0, 100 ),
		'internal_links'     => array_slice( $internal_links, 0, 100 ),
		'thresholds'         => array( 'min_impressions' => $min_impressions, 'low_ctr' => $low_ctr, 'decay_ratio' => $decay_ratio ),
		'guarantees'         => false,
	);
}

/**
 * Calculate subscription contribution in integer microdollars.
 *
 * One USD cent equals 10,000 microdollars.
 *
 * @param array<string,mixed> $plan Revenue and fixed-cost inputs.
 * @param array<string,mixed> $usage Operation quantities including reservations.
 * @param array<string,mixed> $rates Per-operation microdollar rates.
 * @return array<string,mixed>
 */
function bds_fulfill_profitability( $plan, $usage, $rates ) {
	$cents_to_micros = 10000;
	$revenue = bds_fulfill_uint( isset( $plan['recognized_revenue_cents'] ) ? $plan['recognized_revenue_cents'] : 0, 100000000 ) * $cents_to_micros;
	$fixed_keys = array( 'refunds_cents', 'payment_processing_cents', 'affiliate_cents', 'platform_cents', 'human_fulfillment_cents' );
	$fixed = 0;
	foreach ( $fixed_keys as $key ) {
		$fixed += bds_fulfill_uint( isset( $plan[ $key ] ) ? $plan[ $key ] : 0, 100000000 ) * $cents_to_micros;
	}
	$variable = 0;
	$cost_lines = array();
	$missing_rates = array();
	foreach ( array_slice( $usage, 0, 100, true ) as $raw_operation => $row ) {
		$operation = sanitize_key( $raw_operation );
		if ( '' === $operation || ! is_array( $row ) ) {
			continue;
		}
		$used = bds_fulfill_uint( isset( $row['used'] ) ? $row['used'] : 0, 1000000 );
		$reserved = bds_fulfill_uint( isset( $row['reserved'] ) ? $row['reserved'] : 0, 1000000 );
		if ( ! array_key_exists( $operation, $rates ) || ! is_numeric( $rates[ $operation ] ) ) {
			$missing_rates[] = $operation;
		}
		$rate = isset( $rates[ $operation ] ) ? bds_fulfill_uint( $rates[ $operation ], 1000000000 ) : 0;
		$cost = ( $used + $reserved ) * $rate;
		$variable += $cost;
		$cost_lines[ $operation ] = array( 'used' => $used, 'reserved' => $reserved, 'unit_cost_micros' => $rate, 'cost_micros' => $cost );
	}
	$total_cost = $fixed + $variable;
	$gross      = $revenue - $total_cost;
	$margin_bps = $revenue > 0 ? (int) floor( ( $gross * 10000 ) / $revenue ) : 0;
	$budget = bds_fulfill_uint( isset( $plan['variable_budget_cents'] ) ? $plan['variable_budget_cents'] : 0, 100000000 ) * $cents_to_micros;
	$minimum_margin_bps = bds_fulfill_uint( isset( $plan['minimum_margin_bps'] ) ? $plan['minimum_margin_bps'] : 7000, 10000 );
	$over_budget = $budget > 0 && $variable > $budget;
	$below_floor = $revenue > 0 && $margin_bps < $minimum_margin_bps;
	$action = $missing_rates ? 'cost_data_incomplete' : ( ( $over_budget || $below_floor ) ? 'pause_new_expensive_work_and_review' : 'within_configured_limits' );
	return array(
		'revenue_micros'       => $revenue,
		'fixed_cost_micros'    => $fixed,
		'variable_cost_micros' => $variable,
		'total_cost_micros'    => $total_cost,
		'gross_micros'         => $gross,
		'margin_bps'           => $margin_bps,
		'cost_lines'           => $cost_lines,
		'missing_rates'        => array_values( array_unique( $missing_rates ) ),
		'complete'             => ! $missing_rates,
		'over_variable_budget' => $over_budget,
		'below_margin_floor'    => $below_floor,
		'action'                => $action,
	);
}

/**
 * Validate a job state transition.
 *
 * @param array<string,mixed> $job Existing job.
 * @param array<string,mixed> $event Requested transition.
 * @return array<string,mixed>
 */
function bds_fulfill_job_transition( $job, $event ) {
	$current = sanitize_key( isset( $job['state'] ) ? $job['state'] : '' );
	$target  = sanitize_key( isset( $event['target_state'] ) ? $event['target_state'] : '' );
	$key     = bds_fulfill_text( isset( $event['idempotency_key'] ) ? $event['idempotency_key'] : '', 128 );
	$allowed = array(
		'requested'       => array( 'validating', 'cancelled' ),
		'validating'      => array( 'reserved', 'held', 'cancelled' ),
		'reserved'        => array( 'running', 'cancelled', 'held' ),
		'running'         => array( 'review_required', 'delivered', 'retry_wait', 'held', 'cancelled' ),
		'review_required' => array( 'approved', 'rejected', 'held', 'cancelled' ),
		'approved'        => array( 'delivered', 'held', 'cancelled' ),
		'rejected'        => array( 'review_required', 'cancelled' ),
		'retry_wait'      => array( 'running', 'dead_letter', 'cancelled' ),
		'held'            => array( 'validating', 'cancelled' ),
		'dead_letter'     => array( 'validating', 'cancelled' ),
		'delivered'       => array(),
		'cancelled'       => array(),
	);
	$holds = array();
	if ( empty( $job['id'] ) || empty( $job['business_id'] ) ) {
		$holds[] = 'job_identity';
	}
	if ( '' === $key ) {
		$holds[] = 'idempotency_key';
	}
	if ( ! isset( $allowed[ $current ] ) || ! in_array( $target, $allowed[ $current ], true ) ) {
		$holds[] = 'invalid_transition';
	}
	if ( isset( $job['processed_event_keys'] ) && in_array( $key, (array) $job['processed_event_keys'], true ) ) {
		return array( 'apply' => false, 'duplicate' => true, 'holds' => array(), 'state' => $current );
	}
	return array(
		'apply'     => ! $holds,
		'duplicate' => false,
		'holds'     => $holds,
		'from'      => $current,
		'to'        => $target,
	);
}

/**
 * Recovery decision for a failed or interrupted operation.
 *
 * @param array<string,mixed> $failure Normalized failure.
 * @return array<string,mixed>
 */
function bds_fulfill_recovery_decision( $failure ) {
	$code = sanitize_key( isset( $failure['code'] ) ? $failure['code'] : '' );
	$attempt = max( 1, bds_fulfill_uint( isset( $failure['attempt'] ) ? $failure['attempt'] : 1, 100 ) );
	$retry_after = bds_fulfill_uint( isset( $failure['retry_after'] ) ? $failure['retry_after'] : 0, 86400 );
	if ( function_exists( 'bds_intel_retry_decision' ) ) {
		$retry = bds_intel_retry_decision( $code, $attempt, $retry_after );
	} else {
		$transient = in_array( $code, array( 'timeout', 'provider_429', 'provider_500', 'provider_502', 'provider_503', 'provider_504', 'connection_reset' ), true );
		$retry = array( 'retry' => $transient && $attempt < 3, 'delay_seconds' => $retry_after, 'next_state' => $transient && $attempt < 3 ? 'retry_wait' : 'dead_letter' );
	}
	$reservation_action = ! empty( $failure['deliverable_stored'] ) ? 'commit_after_validation' : ( $retry['retry'] ? 'retain_reservation' : 'release_reservation' );
	return array(
		'retry'              => $retry['retry'],
		'delay_seconds'      => $retry['delay_seconds'],
		'next_state'         => $retry['next_state'],
		'reservation_action' => $reservation_action,
		'notify_staff'       => ! $retry['retry'],
	);
}

/**
 * Detect billing, entitlement, usage, and provider reconciliation anomalies.
 *
 * @param array<string,mixed> $state Normalized authoritative state.
 * @return array<string,mixed>
 */
function bds_fulfill_reconciliation_decision( $state ) {
	$actions = array();
	$billing = sanitize_key( isset( $state['billing_state'] ) ? $state['billing_state'] : '' );
	$entitlement = sanitize_key( isset( $state['entitlement_state'] ) ? $state['entitlement_state'] : '' );
	if ( in_array( $billing, array( 'active', 'trialing' ), true ) && 'active' !== $entitlement ) {
		$actions[] = 'reconcile_missing_entitlement';
	}
	if ( in_array( $billing, array( 'cancelled', 'refunded', 'disputed' ), true ) && 'active' === $entitlement ) {
		$actions[] = 'reconcile_entitlement_end';
	}
	$limit = bds_fulfill_uint( isset( $state['limit'] ) ? $state['limit'] : 0, 1000000 );
	$used = bds_fulfill_uint( isset( $state['used'] ) ? $state['used'] : 0, 1000000 );
	$reserved = bds_fulfill_uint( isset( $state['reserved'] ) ? $state['reserved'] : 0, 1000000 );
	if ( ( $used + $reserved ) > $limit ) {
		$actions[] = 'pause_usage_and_reconcile_allowance';
	}
	if ( ! empty( $state['reservation_stale'] ) && empty( $state['provider_completed'] ) ) {
		$actions[] = 'release_stale_reservation_after_audit';
	}
	if ( ! empty( $state['provider_completed'] ) && empty( $state['deliverable_stored'] ) ) {
		$actions[] = 'retrieve_validate_and_finalize_provider_result';
	}
	if ( ! empty( $state['deliverable_stored'] ) && empty( $state['usage_committed'] ) ) {
		$actions[] = 'commit_usage_idempotently';
	}
	return array(
		'consistent' => ! $actions,
		'actions'    => array_values( array_unique( $actions ) ),
		'automatic_mutation_allowed' => false,
	);
}
