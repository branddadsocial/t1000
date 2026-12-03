<?php
/**
 * Side-effect-free BrandDad revenue and growth decisions.
 *
 * No database, network, billing, affiliate, messaging, publishing, experiment,
 * filesystem, or customer-account action is performed here.
 */

function bds_rev_is_list( $value ) {
	if ( ! is_array( $value ) ) {
		return false;
	}
	$index = 0;
	foreach ( $value as $key => $_value ) {
		if ( $key !== $index++ ) {
			return false;
		}
	}
	return true;
}

function bds_rev_text( $value, $maximum = 500 ) {
	if ( ! is_string( $value ) ) {
		return null;
	}
	$clean = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value );
	if ( null === $clean ) {
		return null;
	}
	$clean = trim( $clean );
	return '' !== $clean && strlen( $clean ) <= $maximum ? $clean : null;
}

function bds_rev_slug( $value, $maximum = 80 ) {
	$value = bds_rev_text( $value, $maximum );
	if ( null === $value || ! preg_match( '/\A[a-z0-9]+(?:[._-][a-z0-9]+)*\z/', $value ) ) {
		return null;
	}
	return $value;
}

function bds_rev_uint( $value, $maximum = 2000000000 ) {
	if ( is_int( $value ) ) {
		$number = $value;
	} elseif ( is_string( $value ) && preg_match( '/\A(?:0|[1-9][0-9]*)\z/', $value ) ) {
		$number = (int) $value;
	} else {
		return null;
	}
	return $number >= 0 && $number <= $maximum ? $number : null;
}

function bds_rev_number( $value, $minimum = 0.0, $maximum = 1000000000.0 ) {
	if ( ! is_int( $value ) && ! is_float( $value ) && ! ( is_string( $value ) && preg_match( '/\A(?:0|[1-9][0-9]*)(?:\.[0-9]+)?\z/', $value ) ) ) {
		return null;
	}
	$number = (float) $value;
	return is_finite( $number ) && $number >= $minimum && $number <= $maximum ? $number : null;
}

function bds_rev_normalized_list( $values, $maximum_items = 20, $maximum_length = 80 ) {
	if ( ! bds_rev_is_list( $values ) || count( $values ) > $maximum_items ) {
		return null;
	}
	$result = array();
	foreach ( $values as $value ) {
		$value = bds_rev_slug( $value, $maximum_length );
		if ( null === $value ) {
			return null;
		}
		$result[ $value ] = true;
	}
	return array_map( 'strval', array_keys( $result ) );
}

/** Convert verified, sourced profile and performance signals into capabilities. */
function bds_rev_capabilities_from_signals( $profile, $signals, $policy ) {
	if ( ! is_array( $profile ) || ! is_array( $signals ) || ! is_array( $policy ) ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_signal_context' ), 'capabilities' => array(), 'evidence' => array() );
	}
	$goals = bds_rev_normalized_list( $profile['goals'] ?? array(), 10, 80 );
	if ( null === $goals ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_goals' ), 'capabilities' => array(), 'evidence' => array() );
	}
	$capabilities = array();
	$evidence     = array();
	foreach ( $goals as $goal ) {
		foreach ( $policy['goal_capabilities'][ $goal ] ?? array() as $capability ) {
			$capability = bds_rev_slug( $capability, 80 );
			if ( null !== $capability ) { $capabilities[ $capability ] = true; }
		}
	}
	$metric_rules = array(
		'website_health_score' => array( 'operator' => 'below', 'threshold' => $policy['website_health_below'] ?? 70, 'capability' => 'business_health' ),
		'social_posts_30d'     => array( 'operator' => 'below', 'threshold' => $policy['social_posts_30d_below'] ?? 4, 'capability' => 'social_content' ),
		'unanswered_reviews'   => array( 'operator' => 'above', 'threshold' => $policy['unanswered_reviews_above'] ?? 0, 'capability' => 'review_responses' )
	);
	foreach ( $metric_rules as $metric => $rule ) {
		$row = $signals[ $metric ] ?? null;
		if ( ! is_array( $row ) || true !== ( $row['verified'] ?? false ) ) { continue; }
		$value = bds_rev_number( $row['value'] ?? null, 0, 100000000 );
		$age   = bds_rev_uint( $row['age_days'] ?? null, 3650 );
		$source= bds_rev_text( $row['source'] ?? '', 120 );
		if ( null === $value || null === $age || null === $source || $age > ( $policy['minimum_metric_freshness_days'] ?? 35 ) ) { continue; }
		$matches = 'below' === $rule['operator'] ? $value < $rule['threshold'] : $value > $rule['threshold'];
		if ( $matches ) {
			$capabilities[ $rule['capability'] ] = true;
			$evidence[] = array( 'metric' => $metric, 'value' => $value, 'source' => $source, 'age_days' => $age );
		}
	}
	$next_step = empty( $profile['directory_member'] ) ? 'claim_or_create_free_directory_listing' : null;
	return array(
		'eligible' => true, 'holds' => array(), 'capabilities' => array_keys( $capabilities ), 'evidence' => $evidence,
		'profile_context' => array(
			'industry' => bds_rev_text( $profile['industry'] ?? 'not_supplied', 120 ) ?? 'not_supplied',
			'location' => bds_rev_text( $profile['location'] ?? 'not_supplied', 160 ) ?? 'not_supplied',
			'directory_member' => true === ( $profile['directory_member'] ?? false )
		),
		'free_next_step' => $next_step
	);
}

/** Recommend included work first, then at most three verified products. */
function bds_rev_recommendations( $context, $catalog, $contracts, $rules ) {
	if ( ! is_array( $context ) || ! is_array( $catalog ) || ! is_array( $contracts ) || ! is_array( $rules ) ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_request' ), 'included_actions' => array(), 'products' => array() );
	}
	$required = bds_rev_normalized_list( $context['required_capabilities'] ?? array(), 10, 80 );
	$active   = bds_rev_normalized_list( array_map( 'strval', $context['active_product_ids'] ?? array() ), 50, 80 );
	$budget   = bds_rev_uint( $context['budget_cents'] ?? 0, 100000000 );
	if ( null === $required || null === $active || null === $budget || true === ( $context['opted_out'] ?? false ) ) {
		return array( 'eligible' => false, 'holds' => array( true === ( $context['opted_out'] ?? false ) ? 'opted_out' : 'invalid_context' ), 'included_actions' => array(), 'products' => array() );
	}

	$included = array();
	foreach ( $rules['included_allowance_map'] ?? array() as $allowance => $capability ) {
		$remaining = bds_rev_uint( $context['allowances'][ $allowance ]['remaining'] ?? 0, 1000000 );
		if ( null !== $remaining && $remaining > 0 && in_array( $capability, $required, true ) ) {
			$included[] = array( 'allowance' => $allowance, 'capability' => $capability, 'remaining' => $remaining, 'cost' => 'included' );
		}
	}
	$covered = array_column( $included, 'capability' );
	$needed  = array_values( array_diff( $required, $covered ) );
	if ( ! $needed ) {
		return array( 'eligible' => true, 'holds' => array(), 'included_actions' => $included, 'products' => array(), 'reason' => 'included_allowances_cover_need' );
	}

	$product_rules = $rules['product_rules'] ?? array();
	$candidates    = array();
	foreach ( array_slice( $catalog, 0, 200 ) as $product ) {
		if ( ! is_array( $product ) ) {
			continue;
		}
		$id = bds_rev_uint( $product['id'] ?? null, 100000000 );
		if ( null === $id || ! isset( $product_rules[ (string) $id ] ) || in_array( (string) $id, $active, true ) ) {
			continue;
		}
		if ( true !== ( $product['runtime_active'] ?? false ) || true !== ( $product['fulfillment_ready'] ?? false ) ) {
			continue;
		}
		$contract_id = bds_rev_slug( $product['fulfillment_contract'] ?? '', 100 );
		if ( null === $contract_id || ! isset( $contracts[ $contract_id ] ) ) {
			continue;
		}
		$price = bds_rev_uint( $product['price_cents'] ?? null, 100000000 );
		$name  = bds_rev_text( $product['name'] ?? '', 160 );
		if ( null === $price || null === $name || $price > $budget ) {
			continue;
		}
		$rule         = $product_rules[ (string) $id ];
		$capabilities = bds_rev_normalized_list( $rule['capabilities'] ?? array(), 20, 80 );
		if ( null === $capabilities || array_diff( $needed, $capabilities ) ) {
			continue;
		}
		$candidates[] = array(
			'product_id'          => $id,
			'name'                => $name,
			'price_cents'         => $price,
			'fulfillment_contract'=> $contract_id,
			'capabilities'        => $capabilities,
			'recurring'           => true === ( $rule['recurring'] ?? false ),
			'priority'            => bds_rev_uint( $rule['priority'] ?? 0, 1000 ) ?? 0,
			'reason'              => 'verified_fulfillable_fit'
		);
	}
	usort( $candidates, static function ( $left, $right ) {
		if ( $left['recurring'] !== $right['recurring'] ) {
			return $left['recurring'] ? -1 : 1;
		}
		if ( $left['price_cents'] !== $right['price_cents'] ) {
			return $left['price_cents'] <=> $right['price_cents'];
		}
		return $right['priority'] <=> $left['priority'];
	} );
	$limit = bds_rev_uint( $rules['recommendation_limit'] ?? 3, 10 ) ?? 3;
	return array(
		'eligible'         => true,
		'holds'            => array(),
		'included_actions' => $included,
		'products'         => array_slice( $candidates, 0, $limit ),
		'reason'           => $candidates ? 'lowest_priced_verified_fits' : 'no_verified_fulfillable_fit'
	);
}

/** Select the next truthful journey step from verified state only. */
function bds_rev_journey_step( $persona, $state, $journeys ) {
	$persona = bds_rev_slug( $persona, 80 );
	if ( null === $persona || ! is_array( $state ) || ! isset( $journeys[ $persona ] ) || ! bds_rev_is_list( $journeys[ $persona ] ) ) {
		return array( 'eligible' => false, 'hold' => 'unknown_journey' );
	}
	$completed = bds_rev_normalized_list( $state['completed_steps'] ?? array(), 50, 100 );
	if ( null === $completed ) {
		return array( 'eligible' => false, 'hold' => 'invalid_journey_state' );
	}
	foreach ( $journeys[ $persona ] as $step ) {
		$step = bds_rev_slug( $step, 100 );
		if ( null !== $step && ! in_array( $step, $completed, true ) ) {
			return array( 'eligible' => true, 'next_step' => $step, 'persona' => $persona );
		}
	}
	return array( 'eligible' => true, 'next_step' => null, 'persona' => $persona, 'complete' => true );
}

/** Normalize a privacy-conscious event and produce a deterministic dedupe key. */
function bds_rev_attribution_event( $event, $policy ) {
	$holds = array();
	if ( ! is_array( $event ) || ! is_array( $policy ) ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_event' ) );
	}
	$event_id   = bds_rev_text( $event['event_id'] ?? '', 120 );
	$subject    = bds_rev_text( $event['subject_ref'] ?? '', 120 );
	$site       = bds_rev_slug( $event['site'] ?? '', 20 );
	$type       = bds_rev_slug( $event['event_type'] ?? '', 40 );
	$source     = bds_rev_slug( $event['source'] ?? '', 40 );
	$occurred   = bds_rev_text( $event['occurred_at'] ?? '', 40 );
	if ( null === $event_id || null === $subject || null === $occurred ) {
		$holds[] = 'missing_identity_or_time';
	}
	if ( null === $site || ! in_array( $site, $policy['allowed_sites'] ?? array(), true ) ) {
		$holds[] = 'invalid_site';
	}
	if ( null === $type || ! in_array( $type, $policy['allowed_events'] ?? array(), true ) ) {
		$holds[] = 'invalid_event_type';
	}
	if ( null === $source || ! in_array( $source, $policy['allowed_sources'] ?? array(), true ) ) {
		$holds[] = 'invalid_source';
	}
	if ( true !== ( $event['analytics_consent'] ?? false ) && ! in_array( $type, array( 'purchase', 'renewal', 'refund', 'cancellation' ), true ) ) {
		$holds[] = 'analytics_consent';
	}
	$financial = in_array( $type, array( 'purchase', 'renewal', 'refund' ), true );
	$amount    = bds_rev_uint( $event['amount_cents'] ?? 0, 100000000 );
	$cost      = bds_rev_uint( $event['cost_cents'] ?? 0, 100000000 );
	if ( null === $amount || null === $cost ) {
		$holds[] = 'invalid_money';
	}
	if ( $financial && true !== ( $event['financial_verified'] ?? false ) ) {
		$holds[] = 'unverified_financial_event';
	}
	if ( $holds ) {
		return array( 'eligible' => false, 'holds' => array_values( array_unique( $holds ) ) );
	}
	$key = hash( 'sha256', implode( '|', array( $site, $event_id, $type, $subject ) ) );
	return array(
		'eligible'      => true,
		'dedupe_key'    => $key,
		'event'         => array(
			'event_id' => $event_id, 'subject_ref' => $subject, 'site' => $site, 'event_type' => $type,
			'source' => $source, 'occurred_at' => $occurred, 'amount_cents' => $financial ? $amount : 0,
			'cost_cents' => $financial ? $cost : 0, 'campaign' => bds_rev_text( $event['campaign'] ?? 'none', 100 ) ?? 'none'
		)
	);
}

/** Affiliate eligibility/reconciliation decision; never enrolls, messages, or pays. */
function bds_rev_affiliate_decision( $context, $commission_basis_points = 3000 ) {
	$holds = array();
	if ( ! is_array( $context ) ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_affiliate_context' ) );
	}
	$affiliate_ref = bds_rev_text( $context['affiliate_ref'] ?? '', 120 );
	$customer_ref  = bds_rev_text( $context['referred_customer_ref'] ?? '', 120 );
	if ( null === $affiliate_ref || null === $customer_ref || true !== ( $context['partnero_verified'] ?? false ) ) { $holds[] = 'affiliate_identity'; }
	if ( true !== ( $context['terms_accepted'] ?? false ) ) { $holds[] = 'terms'; }
	if ( true !== ( $context['contact_consent'] ?? false ) ) { $holds[] = 'consent'; }
	if ( true === ( $context['self_referral'] ?? false ) ) { $holds[] = 'self_referral'; }
	if ( true === ( $context['existing_customer_before_referral'] ?? false ) ) { $holds[] = 'preexisting_customer'; }
	if ( true === ( $context['refund_or_chargeback'] ?? false ) ) { $holds[] = 'refund_or_chargeback'; }
	if ( true === ( $context['fraud_hold'] ?? false ) ) { $holds[] = 'fraud_hold'; }
	$revenue = bds_rev_uint( $context['eligible_net_revenue_cents'] ?? 0, 100000000 );
	$bps     = bds_rev_uint( $commission_basis_points, 10000 );
	if ( null === $revenue || null === $bps || 3000 !== $bps ) { $holds[] = 'commission_policy'; }
	$commission = ! $holds ? (int) floor( $revenue * $bps / 10000 ) : 0;
	return array(
		'eligible' => ! $holds, 'holds' => array_values( array_unique( $holds ) ),
		'commission_cents' => $commission, 'action' => $holds ? 'hold' : 'prepare_reconciliation_event',
		'send_message' => false, 'pay_commission' => false
	);
}

/** Detect an underserved city/category using actual aggregate observations. */
function bds_rev_network_gap( $observation, $policy ) {
	if ( ! is_array( $observation ) || ! is_array( $policy ) ) {
		return array( 'eligible' => false, 'hold' => 'invalid_observation' );
	}
	$city      = bds_rev_text( $observation['city'] ?? '', 120 );
	$country   = bds_rev_text( $observation['country'] ?? '', 120 );
	$category  = bds_rev_text( $observation['category'] ?? '', 120 );
	$searches  = bds_rev_uint( $observation['observed_searches'] ?? null, 100000000 );
	$listings  = bds_rev_uint( $observation['matching_listings'] ?? null, 100000000 );
	$days      = bds_rev_uint( $observation['window_days'] ?? null, 3660 );
	$min_search= bds_rev_uint( $policy['minimum_observed_searches'] ?? 10, 1000000 );
	$max_list  = bds_rev_uint( $policy['maximum_matching_listings'] ?? 2, 1000000 );
	$min_days  = bds_rev_uint( $policy['minimum_window_days'] ?? 28, 3660 );
	if ( null === $city || null === $country || null === $category || null === $searches || null === $listings || null === $days || null === $min_search || null === $max_list || null === $min_days ) {
		return array( 'eligible' => false, 'hold' => 'invalid_observation' );
	}
	$is_gap = $searches >= $min_search && $listings <= $max_list && $days >= $min_days;
	return array(
		'eligible' => true, 'is_gap' => $is_gap, 'city' => $city, 'country' => $country, 'category' => $category,
		'observed_searches' => $searches, 'matching_listings' => $listings, 'window_days' => $days,
		'action' => $is_gap ? 'prioritize_recruitment_and_editorial_coverage' : 'no_gap_action', 'estimated' => false
	);
}

/** Retention assistance based on legitimate service signals, not hidden profiling. */
function bds_rev_retention_decision( $state, $policy ) {
	if ( ! is_array( $state ) || ! is_array( $policy ) ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_retention_state' ) );
	}
	if ( true === ( $state['opted_out'] ?? false ) || true === ( $state['cancellation_requested'] ?? false ) ) {
		return array( 'eligible' => true, 'risk' => 'none', 'actions' => array(), 'upsell' => false, 'reason' => 'contact_or_upsell_suppressed' );
	}
	$days_active = bds_rev_uint( $state['days_active'] ?? 0, 3650 );
	$tasks_used  = bds_rev_uint( $state['tasks_used'] ?? 0, 1000000 );
	$failed_jobs = bds_rev_uint( $state['failed_jobs'] ?? 0, 1000000 );
	$days_renew  = bds_rev_uint( $state['days_until_renewal'] ?? 365, 3650 );
	$followups   = bds_rev_uint( $state['helpful_followups_30d'] ?? 0, 1000 );
	if ( in_array( null, array( $days_active, $tasks_used, $failed_jobs, $days_renew, $followups ), true ) ) {
		return array( 'eligible' => false, 'holds' => array( 'invalid_retention_metrics' ) );
	}
	$actions = array();
	$risk    = 'low';
	if ( $failed_jobs >= ( $policy['failed_jobs_threshold'] ?? 1 ) ) {
		$risk = 'high';
		$actions[] = 'resolve_fulfillment_problem';
	}
	if ( $days_active >= ( $policy['unused_after_days'] ?? 7 ) && 0 === $tasks_used ) {
		$risk = 'high' === $risk ? 'high' : 'medium';
		$actions[] = 'offer_included_first_result';
	}
	if ( $days_renew <= ( $policy['renewal_attention_days'] ?? 7 ) ) {
		$actions[] = 'show_verified_value_summary';
	}
	$maximum = $policy['maximum_helpful_followups_per_30_days'] ?? 2;
	if ( $followups >= $maximum ) {
		$actions = array_values( array_filter( $actions, static function ( $action ) { return 'resolve_fulfillment_problem' === $action; } ) );
	}
	return array( 'eligible' => true, 'risk' => $risk, 'actions' => array_values( array_unique( $actions ) ), 'upsell' => false, 'send_message' => false );
}

/** Aggregate already-normalized verified events for the staff command center. */
function bds_rev_command_center( $events, $subscriptions = array() ) {
	if ( ! bds_rev_is_list( $events ) || ! bds_rev_is_list( $subscriptions ) || count( $events ) > 10000 || count( $subscriptions ) > 5000 ) {
		return array( 'eligible' => false, 'hold' => 'invalid_aggregate_input' );
	}
	$totals = array( 'recognized_revenue_cents' => 0, 'refund_cents' => 0, 'fulfillment_cost_cents' => 0, 'purchases' => 0, 'renewals' => 0, 'registrations' => 0, 'trials' => 0, 'cancellations' => 0 );
	$seen   = array();
	foreach ( $events as $row ) {
		if ( ! is_array( $row ) || true !== ( $row['verified'] ?? false ) ) { continue; }
		$key = bds_rev_text( $row['dedupe_key'] ?? '', 100 );
		$type= bds_rev_slug( $row['event_type'] ?? '', 40 );
		if ( null === $key || null === $type || isset( $seen[ $key ] ) ) { continue; }
		$seen[ $key ] = true;
		$amount = bds_rev_uint( $row['amount_cents'] ?? 0, 100000000 ) ?? 0;
		$cost   = bds_rev_uint( $row['cost_cents'] ?? 0, 100000000 ) ?? 0;
		if ( in_array( $type, array( 'purchase', 'renewal' ), true ) ) {
			$totals['recognized_revenue_cents'] += $amount;
			$totals[ $type . 's' ]++;
			$totals['fulfillment_cost_cents'] += $cost;
		} elseif ( 'refund' === $type ) {
			$totals['refund_cents'] += $amount;
		} elseif ( 'registration' === $type ) {
			$totals['registrations']++;
		} elseif ( 'trial_started' === $type ) {
			$totals['trials']++;
		} elseif ( 'cancellation' === $type ) {
			$totals['cancellations']++;
		}
	}
	$mrr = 0;
	$active = 0;
	foreach ( $subscriptions as $subscription ) {
		if ( ! is_array( $subscription ) || true !== ( $subscription['verified'] ?? false ) || 'active' !== ( $subscription['status'] ?? '' ) ) { continue; }
		$monthly = bds_rev_uint( $subscription['monthly_value_cents'] ?? null, 100000000 );
		if ( null !== $monthly ) { $mrr += $monthly; $active++; }
	}
	$net = $totals['recognized_revenue_cents'] - $totals['refund_cents'];
	$gross_profit = $net - $totals['fulfillment_cost_cents'];
	return array( 'eligible' => true, 'metrics' => array_merge( $totals, array( 'net_revenue_cents' => $net, 'gross_profit_cents' => $gross_profit, 'mrr_cents' => $mrr, 'active_subscriptions' => $active ) ), 'verified_event_count' => count( $seen ) );
}

/** Stable, disabled-by-default experiment assignment. */
function bds_rev_experiment_assignment( $subject_ref, $experiment, $policy ) {
	$subject = bds_rev_text( $subject_ref, 120 );
	if ( null === $subject || ! is_array( $experiment ) || ! is_array( $policy ) ) {
		return array( 'eligible' => false, 'hold' => 'invalid_experiment' );
	}
	if ( true !== ( $experiment['enabled'] ?? false ) || true !== ( $experiment['consent'] ?? false ) ) {
		return array( 'eligible' => false, 'hold' => 'experiment_disabled_or_no_consent' );
	}
	$surface = bds_rev_slug( $experiment['surface'] ?? '', 80 );
	$id      = bds_rev_slug( $experiment['id'] ?? '', 100 );
	$variants= bds_rev_normalized_list( $experiment['variants'] ?? array(), 5, 40 );
	if ( null === $surface || null === $id || null === $variants || count( $variants ) < 2 || in_array( $surface, $policy['excluded_surfaces'] ?? array(), true ) ) {
		return array( 'eligible' => false, 'hold' => 'invalid_or_excluded_experiment' );
	}
	$hash  = hash( 'sha256', $id . '|' . $subject );
	$index = hexdec( substr( $hash, 0, 8 ) ) % count( $variants );
	return array( 'eligible' => true, 'experiment_id' => $id, 'variant' => $variants[ $index ], 'assignment_key' => $hash, 'automatic_winner' => false );
}
