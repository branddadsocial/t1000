<?php
/**
 * Pure production adapter for the BrandDad intelligence core.
 *
 * No network, database, publishing, billing, or provider calls.
 *
 * @package BrandDad
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_INTELLIGENCE_ADAPTER_LIB' ) ) {
	return;
}
define( 'BDS_INTELLIGENCE_ADAPTER_LIB', '1.0.0' );

if ( ! defined( 'BDS_INTELLIGENCE_CORE_VERSION' ) ) {
	require_once __DIR__ . '/bds-intelligence-core.php';
}

/**
 * Site key from a host name. Empty means this install is out of scope.
 *
 * @param string $host Host.
 * @return string
 */
function bds_intel_adapter_site_from_host( $host ) {
	$host = strtolower( trim( (string) $host ) );
	if ( 0 === strpos( $host, 'www.' ) ) {
		$host = substr( $host, 4 );
	}
	if ( 'branddad.social' === $host ) {
		return 'social';
	}
	if ( 'directory.branddad.social' === $host ) {
		return 'directory';
	}
	return '';
}

/**
 * Pinned editorial minimums from make-prompt-contracts.v1.json.
 * The caller cannot choose a lower profile.
 *
 * @param string $site social or directory.
 * @return int
 */
function bds_intel_adapter_minimum_score( $site ) {
	$scores = array(
		'social'    => 84,
		'directory' => 88,
	);
	return isset( $scores[ $site ] ) ? (int) $scores[ $site ] : 95;
}

/**
 * Effects that stay off during the posting hold and while customer execution is postponed.
 *
 * @param string $effect Effect name.
 * @return bool
 */
function bds_intel_adapter_effect_allowed( $effect ) {
	unset( $effect );
	return false;
}

/**
 * Field names the client is not allowed to send.
 *
 * @param array<string,mixed> $payload Payload.
 * @return array<int,string>
 */
function bds_intel_adapter_forbidden_fields( $payload ) {
	if ( ! is_array( $payload ) ) {
		return array( 'body' );
	}
	$forbidden = array(
		'tenant_id',
		'role',
		'price',
		'currency',
		'entitlement',
		'ownership',
		'promote',
		'publish',
		'send',
		'profile',
		'minimum_score',
	);
	$found = array();
	foreach ( $forbidden as $field ) {
		if ( array_key_exists( $field, $payload ) ) {
			$found[] = $field;
		}
	}
	return $found;
}

/**
 * Unknown top-level fields.
 *
 * @param array<string,mixed> $payload Payload.
 * @param array<int,string>   $allowed Allowed keys.
 * @return array<int,string>
 */
function bds_intel_adapter_unknown_fields( $payload, $allowed ) {
	if ( ! is_array( $payload ) ) {
		return array( 'body' );
	}
	$unknown = array();
	foreach ( array_keys( $payload ) as $key ) {
		if ( ! in_array( (string) $key, $allowed, true ) ) {
			$unknown[] = (string) $key;
		}
	}
	return $unknown;
}

/**
 * Read-only editorial decision. Never publishes.
 *
 * @param string              $site Site.
 * @param array<string,mixed> $candidate Candidate.
 * @param array<int,mixed>    $history Public history.
 * @param array<int,string>   $published_iso Publication times.
 * @param array<string,mixed> $review Structured review.
 * @return array<string,mixed>
 */
function bds_intel_adapter_editorial_plan( $site, $candidate, $history, $published_iso, $review ) {
	$site      = bds_intel_adapter_site_from_host( 'directory' === $site ? 'directory.branddad.social' : ( 'social' === $site ? 'branddad.social' : $site ) );
	$candidate = is_array( $candidate ) ? $candidate : array();
	$history   = is_array( $history ) ? array_slice( $history, 0, 30 ) : array();
	$published = is_array( $published_iso ) ? array_slice( $published_iso, 0, 100 ) : array();
	$review    = is_array( $review ) ? $review : array();
	$when      = isset( $candidate['candidate_iso'] ) ? (string) $candidate['candidate_iso'] : '';
	$duplicate = bds_intel_duplicate_decision( $candidate, $history );
	$quality   = bds_intel_quality_decision(
		$review,
		array( 'minimum_score' => bds_intel_adapter_minimum_score( $site ) )
	);
	$cadence   = bds_intel_cadence_decision( $site, $when, $published );
	$holds     = array();
	if ( '' === $site ) {
		$holds[] = 'site';
	}
	if ( ! empty( $duplicate['hold'] ) ) {
		$holds[] = 'duplicate';
	}
	if ( empty( $quality['pass'] ) ) {
		$holds[] = 'quality';
	}
	if ( empty( $cadence['eligible'] ) ) {
		$holds[] = 'cadence';
	}
	return array(
		'eligible_for_existing_gate' => array() === $holds,
		'publish'                    => false,
		'promote'                    => false,
		'send'                       => false,
		'holds'                      => $holds,
		'duplicate'                  => $duplicate,
		'quality'                    => $quality,
		'cadence'                    => $cadence,
	);
}

/**
 * Read-only event decisions. Does not draw or schedule.
 *
 * @param array<int,mixed> $events Events.
 * @param string           $now_iso Now.
 * @return array<string,mixed>
 */
function bds_intel_adapter_event_plan( $events, $now_iso ) {
	$items = array();
	foreach ( array_slice( is_array( $events ) ? $events : array(), 0, 20 ) as $event ) {
		if ( ! is_array( $event ) ) {
			continue;
		}
		$decision = bds_intel_event_decision( $event, $now_iso );
		$items[]  = array(
			'event_id'             => isset( $decision['event_id'] ) ? (int) $decision['event_id'] : 0,
			'eligible'             => ! empty( $decision['eligible'] ),
			'holds'                => isset( $decision['holds'] ) && is_array( $decision['holds'] ) ? $decision['holds'] : array(),
			'guide_place'          => isset( $decision['guide_place'] ) ? (string) $decision['guide_place'] : '',
			'recommended_channels' => isset( $decision['recommended_channels'] ) && is_array( $decision['recommended_channels'] ) ? $decision['recommended_channels'] : array(),
			'graphic'              => isset( $decision['graphic'] ) ? (string) $decision['graphic'] : '',
			'promote'              => false,
			'generate'             => false,
		);
	}
	return array(
		'items'    => $items,
		'promote'  => false,
		'generate' => false,
		'send'     => false,
	);
}
