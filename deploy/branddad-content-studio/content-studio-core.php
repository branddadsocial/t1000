<?php
/**
 * Side-effect-free BrandDad Content Studio decisions.
 *
 * This file performs no authentication, database, filesystem, network, provider,
 * billing, messaging, publishing, upload, image, audio, or video operation.
 */

if ( ! function_exists( 'bds_content_is_list' ) ) {
	function bds_content_is_list( $value ) {
		if ( ! is_array( $value ) ) {
			return false;
		}
		$index = 0;
		foreach ( $value as $key => $_item ) {
			if ( $key !== $index ) {
				return false;
			}
			$index++;
		}
		return true;
	}
}

if ( ! function_exists( 'bds_content_uint' ) ) {
	function bds_content_uint( $value, $minimum = 0, $maximum = 1000000 ) {
		if ( is_int( $value ) ) {
			$number = $value;
		} elseif ( is_string( $value ) && preg_match( '/\A(?:0|[1-9][0-9]*)\z/', $value ) ) {
			$number = (int) $value;
		} else {
			return null;
		}
		return $number >= $minimum && $number <= $maximum ? $number : null;
	}
}

if ( ! function_exists( 'bds_content_number' ) ) {
	function bds_content_number( $value, $minimum = 0.0, $maximum = 1000000.0 ) {
		if ( ! is_int( $value ) && ! is_float( $value ) && ! ( is_string( $value ) && preg_match( '/\A(?:0|[1-9][0-9]*)(?:\.[0-9]+)?\z/', $value ) ) ) {
			return null;
		}
		$number = (float) $value;
		if ( ! is_finite( $number ) || $number < $minimum || $number > $maximum ) {
			return null;
		}
		return $number;
	}
}

if ( ! function_exists( 'bds_content_text' ) ) {
	function bds_content_text( $value, $maximum = 1000 ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = trim( preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value ) );
		if ( '' === $value || strlen( $value ) > $maximum ) {
			return null;
		}
		return $value;
	}
}

if ( ! function_exists( 'bds_content_hex_rgb' ) ) {
	function bds_content_hex_rgb( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/\A#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})\z/', $value, $match ) ) {
			return null;
		}
		$hex = $match[1];
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}
}

if ( ! function_exists( 'bds_content_contrast_ratio' ) ) {
	function bds_content_contrast_ratio( $foreground, $background ) {
		$foreground = bds_content_hex_rgb( $foreground );
		$background = bds_content_hex_rgb( $background );
		if ( null === $foreground || null === $background ) {
			return null;
		}
		$luminance = static function ( $rgb ) {
			$channels = array_map(
				static function ( $channel ) {
					$value = $channel / 255;
					return $value <= 0.04045 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
				},
				$rgb
			);
			return ( 0.2126 * $channels[0] ) + ( 0.7152 * $channels[1] ) + ( 0.0722 * $channels[2] );
		};
		$first  = $luminance( $foreground );
		$second = $luminance( $background );
		return round( ( max( $first, $second ) + 0.05 ) / ( min( $first, $second ) + 0.05 ), 2 );
	}
}

if ( ! function_exists( 'bds_content_brand_profile_decision' ) ) {
	function bds_content_brand_profile_decision( $profile ) {
		$holds    = array();
		$warnings = array();
		if ( ! is_array( $profile ) ) {
			return array( 'eligible' => false, 'holds' => array( 'invalid_brand_profile' ), 'warnings' => array() );
		}

		$id      = bds_content_text( $profile['profile_id'] ?? null, 100 );
		$version = bds_content_uint( $profile['version'] ?? null, 1, 1000000 );
		$voice   = bds_content_text( $profile['voice'] ?? null, 2000 );
		$logo    = bds_content_text( $profile['logo_asset_id'] ?? null, 100 );
		if ( null === $id || null === $version ) {
			$holds[] = 'missing_profile_identity';
		}
		if ( null === $voice ) {
			$holds[] = 'missing_brand_voice';
		}
		if ( null === $logo ) {
			$warnings[] = 'missing_logo_asset';
		}

		$text       = $profile['text_color'] ?? null;
		$background = $profile['background_color'] ?? null;
		$accent     = $profile['accent_color'] ?? null;
		if ( null === bds_content_hex_rgb( $text ) || null === bds_content_hex_rgb( $background ) || null === bds_content_hex_rgb( $accent ) ) {
			$holds[] = 'invalid_brand_colors';
			$ratio   = null;
		} else {
			$ratio = bds_content_contrast_ratio( $text, $background );
			if ( $ratio < 4.5 ) {
				$holds[] = 'insufficient_text_contrast';
			}
			if ( strtolower( $text ) === strtolower( $background ) ) {
				$holds[] = 'same_text_and_background_color';
			}
		}

		$fonts = $profile['fonts'] ?? array();
		if ( ! bds_content_is_list( $fonts ) || count( $fonts ) < 1 || count( $fonts ) > 4 ) {
			$holds[] = 'invalid_font_list';
		} else {
			foreach ( $fonts as $font ) {
				if ( null === bds_content_text( $font, 100 ) ) {
					$holds[] = 'invalid_font';
					break;
				}
			}
		}

		return array(
			'eligible'       => 0 === count( array_unique( $holds ) ),
			'profile_id'     => $id,
			'version'        => $version,
			'contrast_ratio' => $ratio,
			'holds'          => array_values( array_unique( $holds ) ),
			'warnings'       => array_values( array_unique( $warnings ) ),
		);
	}
}

if ( ! function_exists( 'bds_content_rights_decision' ) ) {
	function bds_content_rights_decision( $asset ) {
		$holds    = array();
		$warnings = array();
		if ( ! is_array( $asset ) ) {
			return array( 'eligible' => false, 'holds' => array( 'invalid_asset_manifest' ), 'warnings' => array() );
		}
		$asset_id     = bds_content_text( $asset['asset_id'] ?? null, 100 );
		$tenant_owned = true === ( $asset['tenant_owned'] ?? false );
		$license      = $asset['license_type'] ?? '';
		$allowed      = array( 'brand_owned', 'customer_owned', 'licensed_stock', 'public_domain', 'ai_generated' );
		if ( null === $asset_id || ! $tenant_owned ) {
			$holds[] = 'asset_ownership_scope_failed';
		}
		if ( ! in_array( $license, $allowed, true ) ) {
			$holds[] = 'missing_or_invalid_license';
		}
		if ( in_array( $license, array( 'licensed_stock', 'public_domain', 'ai_generated' ), true ) && null === bds_content_text( $asset['license_reference'] ?? null, 500 ) ) {
			$holds[] = 'missing_license_reference';
		}
		if ( 'ai_generated' === $license && true !== ( $asset['provider_terms_verified'] ?? false ) ) {
			$holds[] = 'provider_rights_unverified';
		}
		if ( true === ( $asset['contains_person_likeness'] ?? false ) && true !== ( $asset['likeness_consent'] ?? false ) ) {
			$holds[] = 'missing_likeness_consent';
		}
		if ( true === ( $asset['contains_cloned_voice'] ?? false ) && true !== ( $asset['voice_consent'] ?? false ) ) {
			$holds[] = 'missing_voice_consent';
		}
		if ( 'ai_generated' === $license && true !== ( $asset['synthetic_disclosure_reviewed'] ?? false ) ) {
			$warnings[] = 'synthetic_disclosure_review_required';
		}
		return array(
			'eligible' => 0 === count( array_unique( $holds ) ),
			'asset_id' => $asset_id,
			'holds'    => array_values( array_unique( $holds ) ),
			'warnings' => array_values( array_unique( $warnings ) ),
		);
	}
}

if ( ! function_exists( 'bds_content_platform_spec' ) ) {
	function bds_content_platform_spec( $specs, $spec_id ) {
		if ( ! is_array( $specs ) || null === bds_content_text( $spec_id, 100 ) || ! isset( $specs[ $spec_id ] ) || ! is_array( $specs[ $spec_id ] ) ) {
			return array( 'eligible' => false, 'hold' => 'unknown_platform_spec' );
		}
		$spec   = $specs[ $spec_id ];
		$width  = bds_content_uint( $spec['width'] ?? null, 100, 10000 );
		$height = bds_content_uint( $spec['height'] ?? null, 100, 10000 );
		$safe   = bds_content_uint( $spec['safe_area_percent'] ?? null, 50, 100 );
		$format = $spec['format'] ?? '';
		if ( null === $width || null === $height || null === $safe || ! in_array( $format, array( 'webp', 'png', 'jpg', 'mp4' ), true ) ) {
			return array( 'eligible' => false, 'hold' => 'invalid_platform_spec' );
		}
		return array( 'eligible' => true, 'id' => $spec_id, 'width' => $width, 'height' => $height, 'safe_area_percent' => $safe, 'format' => $format );
	}
}

if ( ! function_exists( 'bds_content_dedupe_key' ) ) {
	function bds_content_dedupe_key( $parts ) {
		$required = array( 'tenant_key', 'source_id', 'source_version', 'brand_profile_version', 'output_id', 'platform', 'angle', 'language', 'contract_version' );
		if ( ! is_array( $parts ) || array_diff( $required, array_keys( $parts ) ) ) {
			return null;
		}
		$normalized = array();
		foreach ( $required as $field ) {
			$value = bds_content_text( (string) $parts[ $field ], 200 );
			if ( null === $value ) {
				return null;
			}
			$normalized[ $field ] = strtolower( $value );
		}
		return hash( 'sha256', json_encode( $normalized, JSON_UNESCAPED_SLASHES ) );
	}
}

if ( ! function_exists( 'bds_content_repurpose_plan' ) ) {
	function bds_content_repurpose_plan( $source, $profile, $requested_outputs, $contract, $existing_keys = array() ) {
		$holds   = array();
		$skipped = array();
		$assets  = array();
		if ( ! is_array( $source ) || ! is_array( $profile ) || ! bds_content_is_list( $requested_outputs ) || ! is_array( $contract ) || ! bds_content_is_list( $existing_keys ) ) {
			return array( 'eligible' => false, 'holds' => array( 'invalid_repurpose_request' ), 'assets' => array(), 'skipped' => array() );
		}
		$source_id      = bds_content_text( $source['source_id'] ?? null, 100 );
		$source_version = bds_content_uint( $source['source_version'] ?? null, 1, 1000000 );
		$tenant         = bds_content_text( $source['tenant_key'] ?? null, 100 );
		$language       = bds_content_text( $source['language'] ?? 'en', 20 );
		$profile_ver    = bds_content_uint( $profile['version'] ?? null, 1, 1000000 );
		$rights         = true === ( $source['rights_approved'] ?? false );
		if ( null === $source_id || null === $source_version || null === $tenant || null === $profile_ver ) {
			$holds[] = 'missing_source_or_profile_identity';
		}
		if ( ! $rights ) {
			$holds[] = 'source_rights_not_approved';
		}
		$outputs = array();
		foreach ( $contract['outputs'] ?? array() as $output ) {
			if ( is_array( $output ) && isset( $output['id'] ) ) {
				$outputs[ $output['id'] ] = $output;
			}
		}
		$angles  = array_values( array_filter( $contract['angles'] ?? array(), 'is_string' ) );
		$maximum = bds_content_uint( $contract['maximum_derivatives_per_source_version'] ?? 0, 1, 100 );
		if ( null === $maximum || ! $angles ) {
			$holds[] = 'invalid_repurpose_contract';
		}
		if ( $holds ) {
			return array( 'eligible' => false, 'holds' => array_values( array_unique( $holds ) ), 'assets' => array(), 'skipped' => array() );
		}

		$existing = array_fill_keys( $existing_keys, true );
		foreach ( array_slice( array_values( array_unique( $requested_outputs ) ), 0, $maximum ) as $index => $output_id ) {
			if ( ! isset( $outputs[ $output_id ] ) ) {
				$skipped[] = array( 'output_id' => $output_id, 'reason' => 'unknown_output' );
				continue;
			}
			$angle    = $angles[ $index % count( $angles ) ];
			$platform = $output_id;
			$key      = bds_content_dedupe_key(
				array(
					'tenant_key'           => $tenant,
					'source_id'            => $source_id,
					'source_version'       => (string) $source_version,
					'brand_profile_version'=> (string) $profile_ver,
					'output_id'            => $output_id,
					'platform'             => $platform,
					'angle'                => $angle,
					'language'             => $language,
					'contract_version'     => $contract['version'] ?? 'unknown',
				)
			);
			if ( null === $key || isset( $existing[ $key ] ) ) {
				$skipped[] = array( 'output_id' => $output_id, 'reason' => 'duplicate' );
				continue;
			}
			$existing[ $key ] = true;
			$assets[] = array( 'output_id' => $output_id, 'angle' => $angle, 'dedupe_key' => $key, 'review_required' => true );
		}
		return array( 'eligible' => true, 'holds' => array(), 'assets' => $assets, 'skipped' => $skipped );
	}
}

if ( ! function_exists( 'bds_content_quality_decision' ) ) {
	function bds_content_quality_decision( $checks ) {
		if ( ! is_array( $checks ) ) {
			return array( 'eligible' => false, 'score' => 0, 'holds' => array( 'invalid_quality_checks' ), 'warnings' => array() );
		}
		$critical = array( 'tenant_scope', 'facts_supported', 'rights_complete', 'cost_reserved', 'duplicate_free' );
		$weighted = array(
			'brand_match'         => 15,
			'contrast_pass'       => 10,
			'safe_area_pass'      => 10,
			'alt_text_present'    => 10,
			'format_pass'         => 10,
			'copy_readable'       => 10,
			'platform_adapted'    => 10,
			'fact_guard_pass'     => 15,
			'human_review_ready'  => 10,
		);
		$holds    = array();
		$warnings = array();
		foreach ( $critical as $check ) {
			if ( true !== ( $checks[ $check ] ?? false ) ) {
				$holds[] = $check;
			}
		}
		$score = 0;
		foreach ( $weighted as $check => $weight ) {
			if ( true === ( $checks[ $check ] ?? false ) ) {
				$score += $weight;
			} else {
				$warnings[] = $check;
			}
		}
		return array(
			'eligible' => ! $holds && $score >= 80,
			'score'    => $score,
			'holds'    => $holds,
			'warnings' => $warnings,
		);
	}
}

if ( ! function_exists( 'bds_content_cost_estimate' ) ) {
	function bds_content_cost_estimate( $components, $catalog ) {
		$holds       = array();
		$breakdown   = array();
		$low_total   = 0;
		$high_total  = 0;
		$reservation = 0;
		if ( ! is_array( $components ) || ! is_array( $catalog ) ) {
			return array( 'eligible' => false, 'holds' => array( 'invalid_cost_request' ), 'breakdown' => array() );
		}
		foreach ( array_slice( $components, 0, 30, true ) as $component_id => $quantity_value ) {
			$quantity = bds_content_number( $quantity_value, 0.000001, 10000 );
			if ( null === $quantity || ! isset( $catalog[ $component_id ] ) || ! is_array( $catalog[ $component_id ] ) ) {
				$holds[] = 'invalid_or_unknown_component:' . (string) $component_id;
				continue;
			}
			$item        = $catalog[ $component_id ];
			$estimate    = $item['estimated_microdollars'] ?? null;
			$low         = $item['estimated_low_microdollars'] ?? $estimate;
			$high        = $item['estimated_high_microdollars'] ?? $estimate;
			$reserve     = $item['reservation_microdollars'] ?? null;
			$low_unit    = bds_content_number( $low, 0, 10000000 );
			$high_unit   = bds_content_number( $high, 0, 10000000 );
			$reserve_unit= bds_content_number( $reserve, 0, 10000000 );
			if ( null === $low_unit || null === $high_unit || null === $reserve_unit || $low_unit > $high_unit || $high_unit > $reserve_unit ) {
				$holds[] = 'cost_data_incomplete:' . (string) $component_id;
				continue;
			}
			$line_low     = (int) round( $low_unit * $quantity );
			$line_high    = (int) round( $high_unit * $quantity );
			$line_reserve = (int) round( $reserve_unit * $quantity );
			$low_total   += $line_low;
			$high_total  += $line_high;
			$reservation += $line_reserve;
			$breakdown[]  = array( 'component' => $component_id, 'quantity' => $quantity, 'low_microdollars' => $line_low, 'high_microdollars' => $line_high, 'reservation_microdollars' => $line_reserve );
		}
		if ( $low_total > 2000000000 || $high_total > 2000000000 || $reservation > 2000000000 ) {
			$holds[] = 'reservation_overflow';
		}
		return array(
			'eligible'                 => 0 === count( $holds ),
			'low_microdollars'         => $low_total,
			'high_microdollars'        => $high_total,
			'reservation_microdollars' => $reservation,
			'holds'                    => array_values( array_unique( $holds ) ),
			'breakdown'                => $breakdown,
		);
	}
}

if ( ! function_exists( 'bds_content_video_plan_decision' ) ) {
	function bds_content_video_plan_decision( $plan ) {
		$holds = array();
		if ( ! is_array( $plan ) || ! bds_content_is_list( $plan['scenes'] ?? null ) ) {
			return array( 'eligible' => false, 'holds' => array( 'invalid_video_plan' ), 'duration_seconds' => 0 );
		}
		$target = bds_content_uint( $plan['target_duration_seconds'] ?? null, 5, 1800 );
		$scenes = $plan['scenes'];
		if ( null === $target || count( $scenes ) < 1 || count( $scenes ) > 60 ) {
			$holds[] = 'invalid_scene_count_or_target';
		}
		$total = 0;
		foreach ( array_slice( $scenes, 0, 60 ) as $scene ) {
			if ( ! is_array( $scene ) || array_diff( array_keys( $scene ), array( 'duration_seconds', 'narration', 'on_screen_text', 'visual_direction', 'asset_ids' ) ) ) {
				$holds[] = 'invalid_scene_shape';
				continue;
			}
			$duration = bds_content_uint( $scene['duration_seconds'] ?? null, 1, 90 );
			$narration= '' === ( $scene['narration'] ?? '' ) ? '' : bds_content_text( $scene['narration'] ?? null, 1200 );
			$on_screen= '' === ( $scene['on_screen_text'] ?? '' ) ? '' : bds_content_text( $scene['on_screen_text'] ?? null, 500 );
			$visual   = bds_content_text( $scene['visual_direction'] ?? null, 1200 );
			$asset_ids= $scene['asset_ids'] ?? array();
			if ( null === $duration || null === $narration || null === $on_screen || null === $visual || ! bds_content_is_list( $asset_ids ) || count( $asset_ids ) > 20 ) {
				$holds[] = 'invalid_scene_content';
				continue;
			}
			foreach ( $asset_ids as $asset_id ) {
				if ( null === bds_content_text( $asset_id, 100 ) ) {
					$holds[] = 'invalid_scene_asset';
				}
			}
			$total += $duration;
		}
		if ( null !== $target && abs( $total - $target ) > 2 ) {
			$holds[] = 'scene_duration_mismatch';
		}
		foreach ( array( 'facts_supported', 'rights_complete', 'brand_approved', 'review_required' ) as $flag ) {
			if ( true !== ( $plan[ $flag ] ?? false ) ) {
				$holds[] = $flag;
			}
		}
		return array( 'eligible' => 0 === count( array_unique( $holds ) ), 'holds' => array_values( array_unique( $holds ) ), 'duration_seconds' => $total );
	}
}

if ( ! function_exists( 'bds_content_recovery_decision' ) ) {
	function bds_content_recovery_decision( $error_code, $attempt, $reservation_active ) {
		$attempt = bds_content_uint( $attempt, 1, 10 );
		if ( null === $attempt || ! is_string( $error_code ) || ! is_bool( $reservation_active ) ) {
			return array( 'action' => 'hold', 'reason' => 'invalid_recovery_input', 'release_reservation' => false );
		}
		$transient = array( 'provider_timeout', 'provider_rate_limited', 'worker_unavailable', 'temporary_storage_error' );
		$terminal  = array( 'authorization_failed', 'rights_failed', 'invalid_output', 'cost_limit_exceeded', 'tenant_scope_failed' );
		if ( in_array( $error_code, $transient, true ) && $attempt < 3 && $reservation_active ) {
			return array( 'action' => 'retry', 'reason' => $error_code, 'attempt' => $attempt + 1, 'release_reservation' => false );
		}
		if ( in_array( $error_code, $terminal, true ) || $attempt >= 3 ) {
			return array( 'action' => 'fail', 'reason' => $error_code, 'release_reservation' => $reservation_active );
		}
		return array( 'action' => 'hold', 'reason' => 'manual_review_required', 'release_reservation' => false );
	}
}
