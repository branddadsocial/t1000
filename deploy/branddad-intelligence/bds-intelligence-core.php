<?php
/**
 * BrandDad Intelligence Core.
 *
 * Pure decision functions only. This file performs no network, database,
 * filesystem, billing, publishing, messaging, or AI-provider action.
 *
 * @package BrandDad
 */

if ( defined( 'BDS_INTELLIGENCE_CORE_VERSION' ) ) {
	return;
}
define( 'BDS_INTELLIGENCE_CORE_VERSION', '0.1.0' );

/**
 * Normalize bounded text for deterministic comparisons.
 *
 * @param mixed $value Raw value.
 * @param int   $max Maximum bytes.
 * @return string
 */
function bds_intel_text( $value, $max = 2000 ) {
	$text = trim( wp_strip_all_tags( (string) $value ) );
	$max  = max( 1, min( 20000, (int) $max ) );
	if ( strlen( $text ) > $max ) {
		$text = substr( $text, 0, $max );
	}
	return $text;
}

/**
 * Normalize a scalar enum using an allowlist.
 *
 * @param mixed         $value Raw value.
 * @param array<int,string> $allowed Allowed values.
 * @param string        $default Default value.
 * @return string
 */
function bds_intel_enum( $value, $allowed, $default = '' ) {
	$value = strtolower( trim( (string) $value ) );
	return in_array( $value, $allowed, true ) ? $value : $default;
}

/**
 * Validate a customer-facing BrandDad HTTPS URL.
 *
 * The intelligence layer must never send a model-generated or catalog-tampered
 * checkout destination to a customer.
 *
 * @param mixed $value Raw URL.
 * @return string Empty when the URL is not an approved BrandDad destination.
 */
function bds_intel_branddad_url( $value ) {
	$url = esc_url_raw( (string) $value );
	if ( '' === $url ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || 'https' !== strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' ) ) {
		return '';
	}
	if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	$host = strtolower( isset( $parts['host'] ) ? $parts['host'] : '' );
	$allowed_hosts = array( 'branddad.social', 'www.branddad.social', 'directory.branddad.social' );
	return in_array( $host, $allowed_hosts, true ) ? $url : '';
}

/**
 * Stable SHA-256 idempotency key without embedding customer content.
 *
 * @param string $tenant Tenant/business key.
 * @param string $operation Operation.
 * @param string $request_id Request id.
 * @return string
 */
function bds_intel_idempotency_key( $tenant, $operation, $request_id ) {
	$tenant     = bds_intel_text( $tenant, 120 );
	$operation  = bds_intel_text( $operation, 80 );
	$request_id = bds_intel_text( $request_id, 120 );
	if ( '' === $tenant || '' === $operation || '' === $request_id ) {
		return '';
	}
	return hash( 'sha256', strtolower( $tenant ) . '|' . strtolower( $operation ) . '|' . $request_id );
}

/**
 * Token frequency map for duplicate scoring.
 *
 * @param string $text Text.
 * @return array<string,int>
 */
function bds_intel_token_map( $text ) {
	$text = strtolower( bds_intel_text( $text, 12000 ) );
	$text = preg_replace( '/[^a-z0-9]+/i', ' ', $text );
	$stop = array_flip(
		array(
			'the', 'and', 'for', 'with', 'that', 'this', 'from', 'your', 'you', 'are', 'was', 'were',
			'have', 'has', 'had', 'into', 'about', 'how', 'what', 'when', 'where', 'who', 'why', 'our',
			'their', 'they', 'them', 'its', 'but', 'not', 'can', 'will', 'all', 'more', 'than', 'then',
		)
	);
	$map = array();
	foreach ( preg_split( '/\s+/', trim( (string) $text ) ) as $token ) {
		if ( strlen( $token ) < 3 || isset( $stop[ $token ] ) ) {
			continue;
		}
		$map[ $token ] = isset( $map[ $token ] ) ? $map[ $token ] + 1 : 1;
	}
	return $map;
}

/**
 * Cosine similarity for bounded token maps.
 *
 * @param string $left Left text.
 * @param string $right Right text.
 * @return float
 */
function bds_intel_text_similarity( $left, $right ) {
	$a = bds_intel_token_map( $left );
	$b = bds_intel_token_map( $right );
	if ( ! $a || ! $b ) {
		return 0.0;
	}
	$dot = 0.0;
	$aa  = 0.0;
	$bb  = 0.0;
	foreach ( $a as $token => $count ) {
		$aa += $count * $count;
		if ( isset( $b[ $token ] ) ) {
			$dot += $count * $b[ $token ];
		}
	}
	foreach ( $b as $count ) {
		$bb += $count * $count;
	}
	if ( $aa <= 0 || $bb <= 0 ) {
		return 0.0;
	}
	return round( $dot / ( sqrt( $aa ) * sqrt( $bb ) ), 4 );
}

/**
 * Hybrid duplicate decision across bounded cross-site history.
 *
 * @param array<string,mixed> $candidate Candidate with title, slug, summary.
 * @param array<int,array<string,mixed>> $history Existing items.
 * @return array<string,mixed>
 */
function bds_intel_duplicate_decision( $candidate, $history ) {
	$title   = bds_intel_text( isset( $candidate['title'] ) ? $candidate['title'] : '', 180 );
	$slug    = sanitize_title( isset( $candidate['slug'] ) ? (string) $candidate['slug'] : '' );
	$summary = bds_intel_text( isset( $candidate['summary'] ) ? $candidate['summary'] : '', 2000 );
	$best    = null;
	$score   = 0.0;
	$reason  = 'no_material_match';
	foreach ( array_slice( $history, 0, 100 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$row_title = bds_intel_text( isset( $row['title'] ) ? $row['title'] : '', 180 );
		$row_slug  = sanitize_title( isset( $row['slug'] ) ? (string) $row['slug'] : '' );
		$row_text  = $row_title . ' ' . bds_intel_text( isset( $row['summary'] ) ? $row['summary'] : '', 2000 );
		$exact     = ( '' !== $slug && $slug === $row_slug ) || ( '' !== $title && strtolower( $title ) === strtolower( $row_title ) );
		$current   = $exact ? 1.0 : bds_intel_text_similarity( $title . ' ' . $summary, $row_text );
		if ( $current > $score ) {
			$score  = $current;
			$best   = array(
				'id'    => isset( $row['id'] ) ? (int) $row['id'] : 0,
				'site'  => bds_intel_enum( isset( $row['site'] ) ? $row['site'] : '', array( 'social', 'directory' ), '' ),
				'slug'  => $row_slug,
				'title' => $row_title,
			);
			$reason = $exact ? 'exact_title_or_slug' : 'token_similarity';
		}
	}
	$hold = $score >= 0.78;
	return array(
		'hold'       => $hold,
		'score'      => round( $score, 4 ),
		'risk'       => $score >= 0.9 ? 'high' : ( $score >= 0.65 ? 'review' : 'low' ),
		'reason'     => $reason,
		'best_match' => $best,
		'note'       => $hold ? 'Choose a materially different angle or require editorial review.' : 'No deterministic duplicate hold.',
	);
}

/**
 * Fail-closed writing quality decision over a structured reviewer response.
 *
 * @param array<string,mixed> $review Review payload.
 * @param array<string,mixed> $profile Profile policy.
 * @return array<string,mixed>
 */
function bds_intel_quality_decision( $review, $profile ) {
	$threshold = isset( $profile['minimum_score'] ) ? (int) $profile['minimum_score'] : 80;
	$threshold = max( 60, min( 95, $threshold ) );
	$score     = isset( $review['score'] ) ? (int) $review['score'] : -1;
	$invented  = isset( $review['invented_claims'] ) ? (int) $review['invented_claims'] : 1;
	$unsupported = isset( $review['unsupported_claims'] ) ? (int) $review['unsupported_claims'] : 1;
	$fact_errors = isset( $review['fact_errors'] ) ? (int) $review['fact_errors'] : 1;
	$blockers  = isset( $review['blockers'] ) && is_array( $review['blockers'] ) ? array_slice( $review['blockers'], 0, 20 ) : array( 'missing_blocker_list' );
	$verdict   = bds_intel_enum( isset( $review['verdict'] ) ? $review['verdict'] : '', array( 'pass', 'hold' ), 'hold' );
	$dimensions = isset( $review['dimensions'] ) && is_array( $review['dimensions'] ) ? $review['dimensions'] : array();
	$dimension_limits = array(
		'rhythm'             => 15,
		'specificity'         => 15,
		'structure'           => 15,
		'voice'               => 15,
		'cliche_density'      => 15,
		'hedging'             => 10,
		'narrative_grounding' => 10,
		'natural_read'        => 5,
	);
	$dimension_sum = 0;
	$dimensions_valid = count( $dimensions ) === count( $dimension_limits );
	foreach ( $dimension_limits as $name => $maximum ) {
		if ( ! array_key_exists( $name, $dimensions ) || ! is_numeric( $dimensions[ $name ] ) ) {
			$dimensions_valid = false;
			continue;
		}
		$value = (int) $dimensions[ $name ];
		if ( $value < 0 || $value > $maximum ) {
			$dimensions_valid = false;
		}
		$dimension_sum += $value;
	}
	$issues    = array();
	if ( $score < $threshold || $score > 100 ) {
		$issues[] = 'quality_score';
	}
	if ( 0 !== $invented ) {
		$issues[] = 'invented_claims';
	}
	if ( 0 !== $unsupported ) {
		$issues[] = 'unsupported_claims';
	}
	if ( 0 !== $fact_errors ) {
		$issues[] = 'fact_errors';
	}
	if ( $blockers ) {
		$issues[] = 'review_blockers';
	}
	if ( 'pass' !== $verdict ) {
		$issues[] = 'review_verdict';
	}
	if ( ! $dimensions_valid || $dimension_sum !== $score ) {
		$issues[] = 'dimension_integrity';
	}
	$issues = array_values( array_unique( $issues ) );
	return array(
		'pass'          => ! $issues,
		'score'         => $score,
		'minimum_score' => $threshold,
		'dimension_sum' => $dimension_sum,
		'issues'        => $issues,
		'next'          => ! $issues ? 'eligible_for_existing_action_gate' : 'targeted_retry_or_human_hold',
	);
}

/**
 * Publication cadence decision. Quality gates are intentionally separate.
 *
 * @param string $site social or directory.
 * @param string $candidate_iso ISO timestamp.
 * @param array<int,string> $published_iso Existing publication timestamps.
 * @return array<string,mixed>
 */
function bds_intel_cadence_decision( $site, $candidate_iso, $published_iso ) {
	$site = bds_intel_enum( $site, array( 'social', 'directory' ), '' );
	$at   = strtotime( (string) $candidate_iso );
	if ( '' === $site || false === $at ) {
		return array( 'eligible' => false, 'reason' => 'invalid_site_or_time' );
	}
	$zone = new DateTimeZone( 'America/Cancun' );
	$when = new DateTime( '@' . $at );
	$when->setTimezone( $zone );
	$count = 0;
	foreach ( array_slice( $published_iso, 0, 100 ) as $stamp ) {
		$time = strtotime( (string) $stamp );
		if ( false === $time ) {
			continue;
		}
		$row = new DateTime( '@' . $time );
		$row->setTimezone( $zone );
		if ( 'directory' === $site && $row->format( 'Y-m-d' ) === $when->format( 'Y-m-d' ) ) {
			$count++;
		}
		if ( 'social' === $site && $row->format( 'o-W' ) === $when->format( 'o-W' ) ) {
			$count++;
		}
	}
	$limit = 'social' === $site ? 3 : 1;
	return array(
		'eligible' => $count < $limit,
		'reason'   => $count < $limit ? 'cadence_available' : 'cadence_full',
		'site'     => $site,
		'count'    => $count,
		'limit'    => $limit,
		'period'   => 'social' === $site ? $when->format( 'o-W' ) : $when->format( 'Y-m-d' ),
	);
}

/**
 * Event eligibility and recommendation decision from verified Directory data.
 *
 * @param array<string,mixed> $event Event row.
 * @param string $now_iso Current time for deterministic tests.
 * @return array<string,mixed>
 */
function bds_intel_event_decision( $event, $now_iso ) {
	$holds = array();
	$id    = isset( $event['id'] ) ? (int) $event['id'] : 0;
	$title = bds_intel_text( isset( $event['title'] ) ? $event['title'] : '', 180 );
	$url   = isset( $event['url'] ) ? esc_url_raw( (string) $event['url'] ) : '';
	$start = isset( $event['start'] ) ? strtotime( (string) $event['start'] ) : false;
	$now   = strtotime( $now_iso );
	if ( $id < 1 || '' === $title ) {
		$holds[] = 'event_identity';
	}
	if ( '' === $url || 0 !== strpos( $url, 'https://directory.branddad.social/' ) ) {
		$holds[] = 'event_url';
	}
	if ( false === $start || false === $now ) {
		$holds[] = 'event_schedule';
	} elseif ( $start < $now ) {
		$holds[] = 'event_expired';
	}
	if ( ! empty( $event['cancelled'] ) ) {
		$holds[] = 'event_cancelled';
	}
	$places = isset( $event['places'] ) && is_array( $event['places'] ) ? array_values( array_filter( array_slice( $event['places'], 0, 4 ) ) ) : array();
	if ( ! $places ) {
		$holds[] = 'event_location';
	}
	$holds = array_values( array_unique( $holds ) );
	return array(
		'eligible'             => ! $holds,
		'holds'                => $holds,
		'event_id'             => $id,
		'guide_place'          => $places ? sanitize_title( (string) $places[0] ) : '',
		'recommended_channels' => ! $holds ? array( 'facebook', 'instagram' ) : array(),
		'graphic'              => ! $holds && ! empty( $event['image'] ) ? 'use_verified_event_image' : 'hold_or_prepare_reviewed_graphic',
		'note'                 => 'Recommendation only. Existing promotion and provider gates decide whether anything is scheduled.',
	);
}

/**
 * Consent and delivery decision for a social/customer interaction.
 *
 * @param array<string,mixed> $interaction Interaction state.
 * @return array<string,mixed>
 */
function bds_intel_engagement_decision( $interaction ) {
	$holds = array();
	if ( empty( $interaction['tenant_id'] ) || empty( $interaction['conversation_id'] ) ) {
		$holds[] = 'identity';
	}
	if ( empty( $interaction['provider_authorized'] ) ) {
		$holds[] = 'provider_authorization';
	}
	if ( empty( $interaction['consent'] ) ) {
		$holds[] = 'consent';
	}
	if ( ! empty( $interaction['opted_out'] ) ) {
		$holds[] = 'opted_out';
	}
	if ( ! empty( $interaction['duplicate'] ) ) {
		$holds[] = 'duplicate';
	}
	if ( ! empty( $interaction['frequency_blocked'] ) ) {
		$holds[] = 'frequency';
	}
	if ( ! empty( $interaction['human_escalation'] ) ) {
		$holds[] = 'human_escalation';
	}
	$approval = bds_intel_enum( isset( $interaction['approval_mode'] ) ? $interaction['approval_mode'] : '', array( 'approval', 'automatic' ), 'approval' );
	return array(
		'eligible_to_draft' => ! in_array( 'identity', $holds, true ),
		'eligible_to_send'  => ! $holds && 'automatic' === $approval,
		'approval_required' => 'approval' === $approval || in_array( 'human_escalation', $holds, true ),
		'holds'             => array_values( array_unique( $holds ) ),
		'next'              => ! $holds && 'automatic' === $approval ? 'existing_provider_send_gate' : 'hold_or_review',
	);
}

/**
 * Select the lowest-priced active product whose features cover the goal.
 *
 * @param array<string,mixed> $customer Verified customer state.
 * @param array<int,array<string,mixed>> $catalog Authoritative catalog rows.
 * @param array<int,string> $required_features Required feature slugs.
 * @return array<string,mixed>
 */
function bds_intel_conversion_decision( $customer, $catalog, $required_features ) {
	if ( ! empty( $customer['opted_out'] ) ) {
		return array( 'recommendation' => null, 'reason' => 'opted_out', 'upsell' => false );
	}
	$required = array_values( array_unique( array_filter( array_map( 'sanitize_key', array_slice( $required_features, 0, 20 ) ) ) ) );
	$eligible = array();
	foreach ( array_slice( $catalog, 0, 100 ) as $product ) {
		if ( ! is_array( $product ) || empty( $product['active'] ) || empty( $product['id'] ) || empty( $product['checkout_url'] ) ) {
			continue;
		}
		$features = isset( $product['features'] ) && is_array( $product['features'] ) ? array_map( 'sanitize_key', $product['features'] ) : array();
		if ( array_diff( $required, $features ) ) {
			continue;
		}
		$price = isset( $product['price'] ) && is_numeric( $product['price'] ) ? (float) $product['price'] : null;
		if ( null === $price || $price < 0 ) {
			continue;
		}
		$checkout_url = bds_intel_branddad_url( $product['checkout_url'] );
		if ( '' === $checkout_url ) {
			continue;
		}
		$eligible[] = array(
			'id'           => bds_intel_text( $product['id'], 80 ),
			'name'         => bds_intel_text( isset( $product['name'] ) ? $product['name'] : '', 120 ),
			'price'        => $price,
			'checkout_url' => $checkout_url,
			'features'     => $features,
		);
	}
	usort(
		$eligible,
		function ( $a, $b ) {
			return $a['price'] <=> $b['price'];
		}
	);
	$pick = $eligible ? $eligible[0] : null;
	return array(
		'recommendation' => $pick,
		'reason'         => $pick ? 'lowest_priced_verified_fit' : 'no_verified_product_fit',
		'upsell'         => $pick && ! empty( $customer['active_product_ids'] ) && ! in_array( $pick['id'], (array) $customer['active_product_ids'], true ),
		'trial_eligible' => ! empty( $customer['trial_eligible'] ) && empty( $customer['trial_used'] ),
	);
}

/**
 * Validate an entitlement-granting billing event against the server catalog.
 *
 * Signature verification is performed by the payment adapter. This function
 * requires the adapter's verified result and never consumes raw webhook input.
 *
 * @param array<string,mixed> $event Normalized event from the payment adapter.
 * @param array<int,array<string,mixed>> $catalog Server-side product mappings.
 * @return array<string,mixed>
 */
function bds_intel_billing_event_decision( $event, $catalog ) {
	$holds = array();
	if ( empty( $event['signature_verified'] ) ) {
		$holds[] = 'signature';
	}
	$event_id = bds_intel_text( isset( $event['event_id'] ) ? $event['event_id'] : '', 120 );
	if ( '' === $event_id ) {
		$holds[] = 'event_id';
	}
	$type = bds_intel_enum(
		isset( $event['event_type'] ) ? $event['event_type'] : '',
		array( 'checkout.session.completed', 'invoice.paid' ),
		''
	);
	if ( '' === $type ) {
		$holds[] = 'event_type';
	}
	if ( ! empty( $event['duplicate'] ) && ! $holds ) {
		return array(
			'accepted'   => true,
			'action'     => 'no_op_duplicate',
			'holds'      => array(),
			'event_id'   => $event_id,
			'product_id' => '',
		);
	}
	if ( 'paid' !== bds_intel_enum( isset( $event['payment_status'] ) ? $event['payment_status'] : '', array( 'paid', 'unpaid', 'no_payment_required' ), '' ) ) {
		$holds[] = 'payment_status';
	}
	if ( empty( $event['customer_id'] ) || empty( $event['order_id'] ) ) {
		$holds[] = 'customer_or_order';
	}
	if ( ! array_key_exists( 'livemode', $event ) || ! array_key_exists( 'expected_livemode', $event ) || (bool) $event['livemode'] !== (bool) $event['expected_livemode'] ) {
		$holds[] = 'environment';
	}
	$product_id = bds_intel_text( isset( $event['product_id'] ) ? $event['product_id'] : '', 80 );
	$price_id   = bds_intel_text( isset( $event['price_id'] ) ? $event['price_id'] : '', 120 );
	$amount     = isset( $event['amount_cents'] ) && is_numeric( $event['amount_cents'] ) ? (int) $event['amount_cents'] : -1;
	$currency   = strtolower( bds_intel_text( isset( $event['currency'] ) ? $event['currency'] : '', 3 ) );
	$match      = null;
	foreach ( array_slice( $catalog, 0, 200 ) as $row ) {
		if ( ! is_array( $row ) || empty( $row['active'] ) ) {
			continue;
		}
		if ( $product_id === (string) ( isset( $row['product_id'] ) ? $row['product_id'] : '' ) && $price_id === (string) ( isset( $row['price_id'] ) ? $row['price_id'] : '' ) ) {
			$match = $row;
			break;
		}
	}
	if ( ! $match ) {
		$holds[] = 'catalog_mapping';
	} else {
		if ( $amount !== (int) $match['amount_cents'] || $currency !== strtolower( (string) $match['currency'] ) ) {
			$holds[] = 'price_mismatch';
		}
	}
	$holds = array_values( array_unique( $holds ) );
	return array(
		'accepted'   => ! $holds,
		'action'     => $holds ? 'hold_for_reconciliation' : 'provision_idempotently',
		'holds'      => $holds,
		'event_id'   => $event_id,
		'product_id' => $product_id,
	);
}

/**
 * Fail-closed entitlement and allowance decision.
 *
 * @param array<string,mixed> $context Verified server-side context.
 * @param string $operation Operation slug.
 * @return array<string,mixed>
 */
function bds_intel_entitlement_decision( $context, $operation ) {
	$operation = sanitize_key( $operation );
	$holds     = array();
	if ( empty( $context['user_id'] ) || empty( $context['business_id'] ) || empty( $context['owner_verified'] ) ) {
		$holds[] = 'ownership';
	}
	$state = bds_intel_enum( isset( $context['billing_state'] ) ? $context['billing_state'] : '', array( 'trialing', 'active', 'past_due', 'cancelled', 'refunded', 'disputed' ), '' );
	if ( ! in_array( $state, array( 'trialing', 'active' ), true ) ) {
		$holds[] = 'billing_state';
	}
	if ( 'trialing' === $state ) {
		if ( empty( $context['card_required_met'] ) ) {
			$holds[] = 'trial_card';
		}
		$expires = isset( $context['trial_expires_at'] ) ? strtotime( (string) $context['trial_expires_at'] ) : false;
		$now     = isset( $context['now'] ) ? strtotime( (string) $context['now'] ) : time();
		if ( false === $expires || false === $now || $expires <= $now ) {
			$holds[] = 'trial_expired';
		}
	}
	$features = isset( $context['features'] ) && is_array( $context['features'] ) ? $context['features'] : array();
	if ( ! array_key_exists( $operation, $features ) ) {
		$holds[] = 'feature';
	}
	$limit    = isset( $features[ $operation ] ) ? (int) $features[ $operation ] : 0;
	$used     = isset( $context['used'][ $operation ] ) ? (int) $context['used'][ $operation ] : 0;
	$reserved = isset( $context['reserved'][ $operation ] ) ? (int) $context['reserved'][ $operation ] : 0;
	if ( $limit < 1 || $used < 0 || $reserved < 0 || ( $used + $reserved ) >= $limit ) {
		$holds[] = 'allowance';
	}
	$request_id = isset( $context['request_id'] ) ? bds_intel_text( $context['request_id'], 120 ) : '';
	$key = bds_intel_idempotency_key( (string) ( isset( $context['business_id'] ) ? $context['business_id'] : '' ), $operation, $request_id );
	if ( '' === $key ) {
		$holds[] = 'request_id';
	}
	$holds = array_values( array_unique( $holds ) );
	return array(
		'allowed'         => ! $holds,
		'holds'           => $holds,
		'operation'       => $operation,
		'limit'           => $limit,
		'used'            => $used,
		'reserved'        => $reserved,
		'remaining_after' => ! $holds ? max( 0, $limit - $used - $reserved - 1 ) : max( 0, $limit - $used - $reserved ),
		'reservation_key' => $key,
		'commit_rule'     => 'commit only after a validated deliverable is stored; release on failure',
	);
}

/**
 * Bounded retry decision for provider operations.
 *
 * @param string $error_code Normalized safe code.
 * @param int    $attempt One-based attempt.
 * @param int    $retry_after Optional provider delay.
 * @return array<string,mixed>
 */
function bds_intel_retry_decision( $error_code, $attempt, $retry_after = 0 ) {
	$transient = array( 'timeout', 'provider_429', 'provider_500', 'provider_502', 'provider_503', 'provider_504', 'connection_reset' );
	$attempt   = max( 1, (int) $attempt );
	$can       = in_array( $error_code, $transient, true ) && $attempt < 3;
	$base      = min( 3600, (int) pow( 2, $attempt ) * 30 );
	$delay     = max( $base, max( 0, min( 86400, (int) $retry_after ) ) );
	return array(
		'retry'         => $can,
		'delay_seconds' => $can ? $delay : 0,
		'next_state'    => $can ? 'retry_wait' : 'dead_letter',
		'attempt'       => $attempt,
		'max_attempts'  => 3,
	);
}
