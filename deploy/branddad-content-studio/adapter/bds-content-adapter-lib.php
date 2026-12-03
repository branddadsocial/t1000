<?php
/**
 * BrandDad Content Studio domain adapter.
 *
 * Flags are hard-off. This file does not register routes, fetch URLs, accept
 * upload bytes, call a provider, render video, publish, or charge.
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== PHP_SAPI ) {
	exit;
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $text ) {
		$text = strtolower( (string) $text );
		return preg_replace( '/[^a-z0-9_-]/', '', $text );
	}
}

require_once dirname( __DIR__ ) . '/content-studio-core.php';
require_once dirname( __DIR__, 2 ) . '/branddad-fulfillment/customer-fulfillment-core.php';
require_once __DIR__ . '/bds-content-adapter-schema.php';

if ( ! function_exists( 'bds_content_adapter_flags' ) ) {
	function bds_content_adapter_flags() {
		return array(
			'studio'         => false,
			'uploads'        => false,
			'image_provider' => false,
			'video_provider' => false,
			'voice_provider' => false,
			'review_drafts'  => false,
			'publishing'     => false,
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_effect_allowed' ) ) {
	function bds_content_adapter_effect_allowed( $effect ) {
		unset( $effect );
		return false;
	}
}

if ( ! function_exists( 'bds_content_adapter_routes_enabled' ) ) {
	function bds_content_adapter_routes_enabled() {
		return defined( 'BDS_CONTENT_ROUTES_ENABLED' ) && true === BDS_CONTENT_ROUTES_ENABLED;
	}
}

if ( ! function_exists( 'bds_content_adapter_storage_ready' ) ) {
	function bds_content_adapter_storage_ready() {
		return defined( 'BDS_CONTENT_STORAGE_READY' ) && true === BDS_CONTENT_STORAGE_READY;
	}
}

if ( ! function_exists( 'bds_content_adapter_same' ) ) {
	function bds_content_adapter_same( $left, $right ) {
		if ( ! is_string( $left ) || ! is_string( $right ) || strlen( $left ) !== strlen( $right ) ) {
			return false;
		}
		return hash_equals( $left, $right );
	}
}

if ( ! function_exists( 'bds_content_adapter_uuid' ) ) {
	function bds_content_adapter_uuid() {
		$bytes    = random_bytes( 16 );
		$bytes[6] = chr( ( ord( $bytes[6] ) & 0x0f ) | 0x40 );
		$bytes[8] = chr( ( ord( $bytes[8] ) & 0x3f ) | 0x80 );
		$hex      = bin2hex( $bytes );
		return substr( $hex, 0, 8 ) . '-' . substr( $hex, 8, 4 ) . '-' . substr( $hex, 12, 4 ) . '-' . substr( $hex, 16, 4 ) . '-' . substr( $hex, 20, 12 );
	}
}

if ( ! function_exists( 'bds_content_adapter_canonicalize' ) ) {
	function bds_content_adapter_canonicalize( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( bds_content_is_list( $value ) ) {
			$items = array();
			foreach ( $value as $item ) {
				$items[] = bds_content_adapter_canonicalize( $item );
			}
			return $items;
		}
		ksort( $value );
		$object = array();
		foreach ( $value as $key => $item ) {
			$object[ $key ] = bds_content_adapter_canonicalize( $item );
		}
		return $object;
	}
}

if ( ! function_exists( 'bds_content_adapter_checksum' ) ) {
	function bds_content_adapter_checksum( $value ) {
		$json = json_encode( bds_content_adapter_canonicalize( $value ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return is_string( $json ) ? hash( 'sha256', $json ) : '';
	}
}

if ( ! function_exists( 'bds_content_adapter_store' ) ) {
	function bds_content_adapter_store() {
		return array(
			'profiles'     => array(),
			'sources'      => array(),
			'projects'     => array(),
			'assets'       => array(),
			'derivatives'  => array(),
			'approvals'    => array(),
			'idempotency'  => array(),
			'measurements' => array(),
			'rates'        => array(),
			'audit'        => array(),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_owned' ) ) {
	function bds_content_adapter_owned( $rows, $id, $tenant, $owner ) {
		if ( ! is_array( $rows ) || ! is_string( $id ) || ! isset( $rows[ $id ] ) || ! is_array( $rows[ $id ] ) ) {
			return null;
		}
		$row = $rows[ $id ];
		if ( empty( $row['tenant_id'] ) || empty( $row['owner_id'] ) ) {
			return null;
		}
		if ( ! bds_content_adapter_same( (string) $row['tenant_id'], (string) $tenant ) ) {
			return null;
		}
		if ( ! bds_content_adapter_same( (string) $row['owner_id'], (string) $owner ) ) {
			return null;
		}
		return $row;
	}
}

if ( ! function_exists( 'bds_content_adapter_error' ) ) {
	function bds_content_adapter_error( $status, $code, $message ) {
		return array(
			'status' => (int) $status,
			'body'   => array(
				'code'       => $code,
				'message'    => $message,
				'request_id' => bds_content_adapter_uuid(),
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_explain' ) ) {
	function bds_content_adapter_explain( $hold ) {
		$messages = array(
			'insufficient_text_contrast'    => 'Text and background colors need stronger contrast before this can be used.',
			'same_text_and_background_color'=> 'Text and background colors cannot be the same.',
			'invalid_brand_colors'          => 'Brand colors must be hex colors.',
			'missing_brand_voice'           => 'A brand voice is required.',
			'invalid_font_list'             => 'At least one font is required.',
			'missing_logo_asset'            => 'A logo can be added later. Generation stays off.',
			'missing_or_invalid_license'    => 'A supported rights license is required.',
			'missing_likeness_consent'      => 'A person shown in the source needs a recorded consent.',
			'missing_voice_consent'         => 'A cloned voice needs a recorded consent.',
			'source_rights_not_approved'    => 'This source needs an approved rights record before it can be used.',
			'missing_source_facts'          => 'Add verified facts before this can be used.',
			'unsupported_claim'             => 'The brief includes a claim that is not in the verified facts.',
			'cost_evidence_missing'         => 'A current cost measurement is missing, so this cannot run.',
			'cost_reserved'                 => 'Cost has not been reserved because generation is not connected.',
			'entitlement_unavailable'       => 'No content allowance is available for this account.',
			'customer_execution_disabled'   => 'Content generation is not connected.',
			'duplicate'                     => 'An active version of this output already exists.',
			'asset_not_clean'               => 'That file is still in quarantine and cannot be used.',
		);
		return $messages[ $hold ] ?? 'This needs another check before it can run.';
	}
}

if ( ! function_exists( 'bds_content_adapter_explanations' ) ) {
	function bds_content_adapter_explanations( $holds ) {
		$lines = array();
		foreach ( (array) $holds as $hold ) {
			if ( is_string( $hold ) && '' !== $hold ) {
				$lines[] = bds_content_adapter_explain( $hold );
			}
		}
		return $lines;
	}
}

if ( ! function_exists( 'bds_content_adapter_depth' ) ) {
	function bds_content_adapter_depth( $value, $depth = 0 ) {
		if ( ! is_array( $value ) || $depth > 6 ) {
			return $depth;
		}
		$max = $depth;
		foreach ( $value as $item ) {
			$max = max( $max, bds_content_adapter_depth( $item, $depth + 1 ) );
		}
		return $max;
	}
}

if ( ! function_exists( 'bds_content_adapter_forbidden' ) ) {
	function bds_content_adapter_forbidden( $body ) {
		$names = array(
			'tenant', 'tenant_id', 'tenant_key', 'owner', 'owner_id', 'business', 'business_id',
			'entitlement', 'approval', 'cost', 'provider', 'provider_body', 'publish', 'promote',
			'version', 'rights',
			'send', 'role', 'wholesale_cost', 'prompt', 'storage_path', 'path', 'callback_url',
			'bytes', 'content_base64', 'staff', 'worker', 'nonce',
		);
		if ( ! is_array( $body ) ) {
			return false;
		}
		foreach ( $names as $name ) {
			if ( array_key_exists( $name, $body ) ) {
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'bds_content_adapter_unknown' ) ) {
	function bds_content_adapter_unknown( $body, $allow ) {
		if ( ! is_array( $body ) ) {
			return true;
		}
		foreach ( array_keys( $body ) as $key ) {
			if ( ! in_array( $key, $allow, true ) ) {
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'bds_content_adapter_actor' ) ) {
	function bds_content_adapter_actor( $actor ) {
		if ( ! is_array( $actor ) ) {
			return null;
		}
		$tenant = bds_content_text( $actor['tenant_id'] ?? null, 100 );
		$owner  = bds_content_text( isset( $actor['owner_id'] ) ? (string) $actor['owner_id'] : '', 20 );
		$sites  = array( 'branddad.social', 'directory.branddad.social' );
		if ( null === $tenant || null === $owner || ! in_array( $tenant, $sites, true ) || ! preg_match( '/\A[0-9]{1,20}\z/', $owner ) ) {
			return null;
		}
		return array(
			'tenant_id' => $tenant,
			'owner_id'  => $owner,
			'staff'     => true === ( $actor['staff'] ?? false ),
			'worker'    => true === ( $actor['worker'] ?? false ),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_contracts' ) ) {
	function bds_content_adapter_contracts() {
		static $loaded = null;
		if ( null !== $loaded ) {
			return $loaded;
		}
		$loaded = array();
		$dir    = dirname( __DIR__ );
		foreach ( array( 'creative-workflows.v1.json', 'cost-model.v1.json', 'repurposing-contracts.v1.json' ) as $name ) {
			$path = $dir . '/' . $name;
			$raw  = is_readable( $path ) ? file_get_contents( $path ) : false;
			$data = is_string( $raw ) ? json_decode( $raw, true ) : null;
			if ( ! is_array( $data ) ) {
				$loaded = array();
				return $loaded;
			}
			$loaded[ $name ] = $data;
		}
		return $loaded;
	}
}

if ( ! function_exists( 'bds_content_adapter_decode_payload' ) ) {
	function bds_content_adapter_decode_payload( $json, $checksum ) {
		if ( ! is_string( $json ) || ! is_string( $checksum ) ) {
			return null;
		}
		$trimmed = ltrim( $json );
		if ( '' === $trimmed || ( '{' !== $trimmed[0] && '[' !== $trimmed[0] ) ) {
			return null;
		}
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || JSON_ERROR_NONE !== json_last_error() ) {
			return null;
		}
		if ( ! bds_content_adapter_same( $checksum, bds_content_adapter_checksum( $data ) ) ) {
			return null;
		}
		return $data;
	}
}

if ( ! function_exists( 'bds_content_adapter_rate_ok' ) ) {
	function bds_content_adapter_rate_ok( array &$store, $bucket, $limit, $now ) {
		$hour  = (int) floor( (int) $now / 3600 );
		$key   = $bucket . '|' . $hour;
		$count = (int) ( $store['rates'][ $key ] ?? 0 );
		if ( $count >= (int) $limit ) {
			return false;
		}
		$store['rates'][ $key ] = $count + 1;
		return true;
	}
}

if ( ! function_exists( 'bds_content_adapter_current_profile' ) ) {
	function bds_content_adapter_current_profile( array $store, $actor ) {
		$best = null;
		foreach ( $store['profiles'] as $row ) {
			if ( ! is_array( $row ) || ! bds_content_adapter_same( (string) $row['tenant_id'], $actor['tenant_id'] ) || ! bds_content_adapter_same( (string) $row['owner_id'], $actor['owner_id'] ) ) {
				continue;
			}
			if ( null === $best || (int) $row['version'] > (int) $best['version'] ) {
				$best = $row;
			}
		}
		return $best;
	}
}

if ( ! function_exists( 'bds_content_adapter_profile_dto' ) ) {
	function bds_content_adapter_profile_dto( $row ) {
		if ( ! is_array( $row ) ) {
			return array( 'status' => 'missing', 'version' => 0 );
		}
		return array(
			'profile_id'       => $row['id'],
			'version'          => (int) $row['version'],
			'status'           => $row['status'],
			'display_name'     => $row['display_name'],
			'voice'            => $row['voice'],
			'audience'         => $row['audience'],
			'text_color'       => $row['text_color'],
			'background_color' => $row['background_color'],
			'accent_color'     => $row['accent_color'],
			'fonts'            => $row['fonts'],
			'logo_asset_id'    => $row['logo_asset_id'],
			'holds'            => $row['holds'],
			'warnings'         => $row['warnings'],
			'explanations'     => bds_content_adapter_explanations( array_merge( $row['holds'], $row['warnings'] ) ),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_fulfillment_context' ) ) {
	function bds_content_adapter_fulfillment_context( $actor ) {
		return array(
			'customer_id'    => $actor['owner_id'],
			'business_id'    => $actor['owner_id'],
			'owner_verified' => true,
			'billing_state'  => 'none',
			'plan_id'        => '',
			'limits'         => array( 'content_generation' => 0 ),
			'used'           => array(),
			'reserved'       => array(),
			'profile'        => array(),
			'recent_jobs'    => array(),
			'performance'    => array(),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_usage_dto' ) ) {
	function bds_content_adapter_usage_dto( $actor ) {
		$summary = bds_fulfill_allowance_summary( array( 'content_generation' => 0 ), array(), array() );
		return array(
			'allowances'           => $summary,
			'storage_bytes'        => 0,
			'execution_connected'  => false,
			'publishing_connected' => false,
			'charged'              => false,
			'billing_state'        => 'none',
			'owner_id'             => $actor['owner_id'],
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_quarantine_decision' ) ) {
	function bds_content_adapter_quarantine_decision( $evidence ) {
		$required = array( 'content_sniffed', 'declared_mime_matches', 'reencoded', 'metadata_stripped', 'malware_clean', 'random_server_key' );
		if ( ! is_array( $evidence ) ) {
			return array( 'state' => 'quarantine', 'clean' => false, 'code' => 'feature_disabled' );
		}
		foreach ( $required as $key ) {
			if ( true !== ( $evidence[ $key ] ?? false ) ) {
				return array( 'state' => 'quarantine', 'clean' => false, 'code' => 'feature_disabled' );
			}
		}
		return array( 'state' => 'quarantine', 'clean' => false, 'code' => 'scanner_not_deployed' );
	}
}

if ( ! function_exists( 'bds_content_adapter_intake_precheck' ) ) {
	function bds_content_adapter_intake_precheck( $body ) {
		if ( ! is_array( $body ) ) {
			return bds_content_adapter_error( 400, 'invalid_body', 'The request could not be read.' );
		}
		$allow = array( 'display_name', 'declared_mime', 'byte_size', 'checksum', 'intended_use', 'rights_assertion', 'signature_hex' );
		if ( bds_content_adapter_unknown( $body, $allow ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$joined = json_encode( $body );
		if ( is_string( $joined ) && ( false !== strpos( $joined, '../' ) || false !== strpos( $joined, '..\\' ) || false !== strpos( $joined, "\0" ) ) ) {
			return bds_content_adapter_error( 400, 'rejected_upload_target', 'That file target was rejected.' );
		}
		if ( isset( $body['symlink'] ) || ( isset( $body['intended_use'] ) && 'symlink' === $body['intended_use'] ) ) {
			return bds_content_adapter_error( 400, 'rejected_upload_target', 'That file target was rejected.' );
		}
		$size = bds_content_uint( $body['byte_size'] ?? null, 1, 50000000 );
		if ( null === $size ) {
			return bds_content_adapter_error( 400, 'invalid_upload', 'The file size was rejected.' );
		}
		if ( $size > 10485760 ) {
			return bds_content_adapter_error( 413, 'upload_too_large', 'The file is larger than this studio accepts.' );
		}
		$mime = $body['declared_mime'] ?? '';
		$magic = array(
			'image/png'  => '89504e470d0a1a0a',
			'image/jpeg' => 'ffd8ff',
			'image/webp' => '52494646',
		);
		if ( ! is_string( $mime ) || ! isset( $magic[ $mime ] ) ) {
			return bds_content_adapter_error( 400, 'mime_rejected', 'That file type was rejected.' );
		}
		$checksum = $body['checksum'] ?? '';
		if ( ! is_string( $checksum ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $checksum ) ) {
			return bds_content_adapter_error( 400, 'invalid_upload', 'The file checksum was rejected.' );
		}
		if ( isset( $body['signature_hex'] ) ) {
			$signature = is_string( $body['signature_hex'] ) ? strtolower( $body['signature_hex'] ) : '';
			if ( ! preg_match( '/\A[a-f0-9]{6,64}\z/', $signature ) || 0 !== strpos( $signature, $magic[ $mime ] ) ) {
				return bds_content_adapter_error( 400, 'mime_mismatch', 'The file contents do not match the declared type.' );
			}
		}
		return null;
	}
}

if ( ! function_exists( 'bds_content_adapter_customer_output' ) ) {
	function bds_content_adapter_customer_output( $manifest ) {
		$banned  = array( 'provider_body', 'provider_id', 'prompt', 'secret', 'token', 'storage_path', 'wholesale_microdollars', 'internal_cost' );
		$allowed = array( 'output_id', 'checksum', 'media_type', 'width', 'height', 'alt_text' );
		if ( ! is_array( $manifest ) ) {
			return array( 'ok' => false, 'code' => 'invalid_output' );
		}
		foreach ( $banned as $key ) {
			if ( array_key_exists( $key, $manifest ) ) {
				return array( 'ok' => false, 'code' => 'invalid_output' );
			}
		}
		if ( array_diff( array_keys( $manifest ), $allowed ) ) {
			return array( 'ok' => false, 'code' => 'invalid_output' );
		}
		$output = bds_content_text( $manifest['output_id'] ?? null, 100 );
		$sum    = $manifest['checksum'] ?? '';
		$media  = $manifest['media_type'] ?? '';
		$alt    = bds_content_text( $manifest['alt_text'] ?? null, 300 );
		$width  = bds_content_uint( $manifest['width'] ?? null, 1, 10000 );
		$height = bds_content_uint( $manifest['height'] ?? null, 1, 10000 );
		if ( null === $output || null === $alt || null === $width || null === $height || ! is_string( $sum ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $sum ) || ! in_array( $media, array( 'image/webp', 'image/png' ), true ) ) {
			return array( 'ok' => false, 'code' => 'invalid_output' );
		}
		return array(
			'ok'   => true,
			'dto'  => array(
				'output_id'  => $output,
				'checksum'   => $sum,
				'media_type' => $media,
				'width'      => $width,
				'height'     => $height,
				'alt_text'   => $alt,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_measurement_open' ) ) {
	function bds_content_adapter_measurement_open( array &$store, $job_id, $owner_id, $amount ) {
		$job_id   = bds_content_text( (string) $job_id, 100 );
		$owner_id = bds_content_text( (string) $owner_id, 20 );
		$amount   = bds_content_uint( $amount, 1, 2000000 );
		if ( null === $job_id || null === $owner_id || null === $amount || ! preg_match( '/\A[0-9]{1,20}\z/', $owner_id ) ) {
			return array( 'opened' => false, 'reason' => 'invalid' );
		}
		if ( isset( $store['measurements'][ $job_id ] ) ) {
			return array( 'opened' => false, 'reason' => 'exists' );
		}
		$store['measurements'][ $job_id ] = array(
			'owner_id'              => $owner_id,
			'reserved_microdollars' => $amount,
			'state'                 => 'active',
			'release_count'         => 0,
			'settlement_count'      => 0,
			'settled_microdollars'  => null,
			'deliveries'            => array(),
		);
		return array( 'opened' => true );
	}
}

if ( ! function_exists( 'bds_content_adapter_measurement_row' ) ) {
	function bds_content_adapter_measurement_row( array $store, $job_id, $owner_id ) {
		if ( ! is_string( $job_id ) || ! isset( $store['measurements'][ $job_id ] ) ) {
			return null;
		}
		$row = $store['measurements'][ $job_id ];
		if ( ! is_array( $row ) || ! bds_content_adapter_same( (string) $row['owner_id'], (string) $owner_id ) ) {
			return null;
		}
		return $row;
	}
}

if ( ! function_exists( 'bds_content_adapter_measurement_release' ) ) {
	function bds_content_adapter_measurement_release( array &$store, $job_id, $owner_id ) {
		$row = bds_content_adapter_measurement_row( $store, $job_id, $owner_id );
		if ( null === $row ) {
			return array( 'released' => false, 'release_count' => 0 );
		}
		if ( 'active' !== $row['state'] ) {
			return array( 'released' => false, 'release_count' => (int) $row['release_count'], 'state' => $row['state'] );
		}
		$store['measurements'][ $job_id ]['state']         = 'released';
		$store['measurements'][ $job_id ]['release_count'] = 1;
		return array( 'released' => true, 'release_count' => 1, 'state' => 'released' );
	}
}

if ( ! function_exists( 'bds_content_adapter_measurement_settle' ) ) {
	function bds_content_adapter_measurement_settle( array &$store, $job_id, $owner_id, $delivery_id, $measured ) {
		$row = bds_content_adapter_measurement_row( $store, $job_id, $owner_id );
		if ( null === $row ) {
			return array( 'settled' => false, 'reason' => 'not_found', 'duplicate' => false, 'settlement_count' => 0 );
		}
		$delivery_id = bds_content_text( (string) $delivery_id, 100 );
		if ( null === $delivery_id ) {
			return array( 'settled' => false, 'reason' => 'invalid_delivery', 'duplicate' => false, 'settlement_count' => (int) $row['settlement_count'] );
		}
		if ( isset( $row['deliveries'][ $delivery_id ] ) ) {
			$first = $row['deliveries'][ $delivery_id ];
			$first['duplicate']         = true;
			$first['settlement_count']  = (int) $row['settlement_count'];
			return $first;
		}
		if ( ! is_int( $measured ) || $measured < 0 ) {
			$result = array( 'settled' => false, 'reason' => 'missing_cost_evidence', 'duplicate' => false, 'settlement_count' => (int) $row['settlement_count'] );
			$store['measurements'][ $job_id ]['deliveries'][ $delivery_id ] = $result;
			return $result;
		}
		if ( $measured > (int) $row['reserved_microdollars'] ) {
			$result = array( 'settled' => false, 'reason' => 'cost_above_reservation', 'duplicate' => false, 'settlement_count' => 0 );
			$store['measurements'][ $job_id ]['deliveries'][ $delivery_id ] = $result;
			return $result;
		}
		if ( 'active' !== $row['state'] ) {
			return array( 'settled' => false, 'reason' => 'inactive', 'duplicate' => false, 'settlement_count' => (int) $row['settlement_count'] );
		}
		$result = array(
			'settled'                      => true,
			'reason'                       => 'measured',
			'settled_microdollars'         => $measured,
			'released_unused_microdollars' => (int) $row['reserved_microdollars'] - $measured,
			'duplicate'                    => false,
			'settlement_count'             => 1,
		);
		$store['measurements'][ $job_id ]['state']                = 'settled';
		$store['measurements'][ $job_id ]['settlement_count']     = 1;
		$store['measurements'][ $job_id ]['settled_microdollars'] = $measured;
		$store['measurements'][ $job_id ]['deliveries'][ $delivery_id ] = $result;
		return $result;
	}
}

if ( ! function_exists( 'bds_content_adapter_measurement_recover' ) ) {
	function bds_content_adapter_measurement_recover( array &$store, $job_id, $owner_id, $error, $attempt ) {
		$row      = bds_content_adapter_measurement_row( $store, $job_id, $owner_id );
		$active   = is_array( $row ) && 'active' === $row['state'];
		$decision = bds_content_recovery_decision( $error, $attempt, $active );
		$released = false;
		if ( ! empty( $decision['release_reservation'] ) && $active ) {
			$release  = bds_content_adapter_measurement_release( $store, $job_id, $owner_id );
			$released = true === $release['released'];
		}
		$after = bds_content_adapter_measurement_row( $store, $job_id, $owner_id );
		return array(
			'decision'      => $decision,
			'released'      => $released,
			'release_count' => is_array( $after ) ? (int) $after['release_count'] : 0,
			'settled'       => false,
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_video_plan' ) ) {
	function bds_content_adapter_video_plan( $plan ) {
		$decision = bds_content_video_plan_decision( $plan );
		return array(
			'render'             => false,
			'worker_called'      => false,
			'eligible_to_render' => false,
			'holds'              => $decision['holds'],
			'duration_seconds'   => $decision['duration_seconds'],
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_provider_call' ) ) {
	function bds_content_adapter_provider_call( $provider ) {
		unset( $provider );
		return array( 'called' => false, 'reason' => 'provider_not_enabled' );
	}
}

if ( ! function_exists( 'bds_content_adapter_review_handoff' ) ) {
	function bds_content_adapter_review_handoff( $project ) {
		unset( $project );
		return array( 'called' => false, 'destination' => null, 'reason' => 'review_drafts_disabled' );
	}
}

if ( ! function_exists( 'bds_content_adapter_worker_signature_ok' ) ) {
	function bds_content_adapter_worker_signature_ok( $secret, $timestamp, $body, $signature, $now ) {
		if ( ! is_string( $secret ) || strlen( $secret ) < 32 || ! is_int( $timestamp ) || ! is_int( $now ) ) {
			return false;
		}
		if ( abs( $now - $timestamp ) > 300 || ! is_string( $body ) || ! is_string( $signature ) ) {
			return false;
		}
		if ( ! preg_match( '/\A[a-f0-9]{64}\z/', $signature ) ) {
			return false;
		}
		$expect = hash_hmac( 'sha256', $timestamp . '.' . $body, $secret );
		return bds_content_adapter_same( $expect, $signature );
	}
}

if ( ! function_exists( 'bds_content_adapter_public_url' ) ) {
	function bds_content_adapter_public_url( $url ) {
		if ( ! is_string( $url ) || ! preg_match( '#\Ahttps://[^\s]{1,500}\z#', $url ) ) {
			return null;
		}
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return null;
		}
		$host = strtolower( $parts['host'] );
		if ( 'localhost' === $host || 'metadata.google.internal' === $host || substr( $host, -6 ) === '.local' ) {
			return null;
		}
		if ( filter_var( $host, FILTER_VALIDATE_IP ) && ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return null;
		}
		return $url;
	}
}

if ( ! function_exists( 'bds_content_adapter_workflow_map' ) ) {
	function bds_content_adapter_workflow_map() {
		$contracts = bds_content_adapter_contracts();
		$map       = array();
		foreach ( $contracts['creative-workflows.v1.json']['workflows'] ?? array() as $workflow ) {
			if ( is_array( $workflow ) && isset( $workflow['id'] ) ) {
				$map[ $workflow['id'] ] = $workflow;
			}
		}
		return $map;
	}
}

if ( ! function_exists( 'bds_content_adapter_source_family' ) ) {
	function bds_content_adapter_source_family( $type ) {
		$map = array(
			'published_article'   => 'article',
			'approved_article'    => 'article',
			'event'               => 'event',
			'service'             => 'service',
			'product'             => 'product',
			'directory_listing'   => 'directory_listing',
			'approved_transcript' => 'approved_text',
		);
		return $map[ $type ] ?? '';
	}
}

if ( ! function_exists( 'bds_content_adapter_text_list' ) ) {
	function bds_content_adapter_text_list( $value, $max_items, $max_length ) {
		if ( ! bds_content_is_list( $value ) || count( $value ) < 1 || count( $value ) > $max_items ) {
			return null;
		}
		$items = array();
		foreach ( $value as $item ) {
			$text = bds_content_text( $item, $max_length );
			if ( null === $text ) {
				return null;
			}
			$items[] = $text;
		}
		return $items;
	}
}

if ( ! function_exists( 'bds_content_adapter_facts_support' ) ) {
	function bds_content_adapter_facts_support( $text, $facts ) {
		$text = bds_content_text( $text, 20000 );
		if ( null === $text || ! is_array( $facts ) || ! $facts ) {
			return false;
		}
		$haystack = strtolower( implode( "\n", $facts ) );
		return false !== strpos( $haystack, strtolower( $text ) );
	}
}

if ( ! function_exists( 'bds_content_adapter_project_dto' ) ) {
	function bds_content_adapter_project_dto( $project ) {
		$versions = array();
		foreach ( $project['versions'] as $version => $row ) {
			$versions[] = array(
				'version'      => (int) $version,
				'checksum'     => $row['checksum'],
				'brief'        => $row['brief'],
				'output_specs' => $row['output_specs'],
				'language'     => $row['language'],
			);
		}
		$approvals = array();
		foreach ( $project['approvals'] as $approval ) {
			$approvals[] = array(
				'approval_id'     => $approval['id'],
				'project_version' => $approval['project_version'],
				'decision'        => $approval['decision'],
				'publish'         => false,
			);
		}
		$quote = $project['quote'];
		if ( ! is_array( $quote ) || (int) $quote['project_version'] !== (int) $project['current_version'] ) {
			$quote = null;
		} else {
			unset( $quote['project_version'] );
		}
		return array(
			'project_id'       => $project['id'],
			'workflow_name'    => $project['workflow_name'],
			'state'            => 'draft',
			'current_version'  => (int) $project['current_version'],
			'versions'         => $versions,
			'holds'            => $project['holds'],
			'estimate'         => $quote,
			'approvals'        => $approvals,
			'publish'          => false,
			'execution'        => false,
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_new_id' ) ) {
	function bds_content_adapter_new_id( array $rows ) {
		do {
			$id = bds_content_adapter_uuid();
		} while ( isset( $rows[ $id ] ) );
		return $id;
	}
}

if ( ! function_exists( 'bds_content_adapter_save_profile' ) ) {
	function bds_content_adapter_save_profile( array &$store, $actor, $body ) {
		$allow = array( 'display_name', 'voice', 'audience', 'text_color', 'background_color', 'accent_color', 'fonts', 'logo_asset_id', 'logo_rules', 'content_dos', 'content_donts' );
		if ( bds_content_adapter_unknown( $body, $allow ) || array_key_exists( 'version', $body ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$display = bds_content_text( $body['display_name'] ?? null, 100 );
		$voice   = bds_content_text( $body['voice'] ?? null, 2000 );
		$audience = isset( $body['audience'] ) ? bds_content_text( $body['audience'], 500 ) : '';
		$rules    = isset( $body['logo_rules'] ) ? bds_content_text( $body['logo_rules'], 500 ) : '';
		$dos      = isset( $body['content_dos'] ) ? bds_content_adapter_text_list( $body['content_dos'], 20, 200 ) : array();
		$donts    = isset( $body['content_donts'] ) ? bds_content_adapter_text_list( $body['content_donts'], 20, 200 ) : array();
		if ( null === $display || null === $voice || null === $audience || null === $rules || null === $dos || null === $donts ) {
			return bds_content_adapter_error( 422, 'invalid_brand_profile', 'The brand profile is incomplete.' );
		}
		$current = bds_content_adapter_current_profile( $store, $actor );
		$id      = is_array( $current ) ? $current['id'] : bds_content_adapter_new_id( $store['profiles'] );
		$version = is_array( $current ) ? ( (int) $current['version'] + 1 ) : 1;
		$logo    = $body['logo_asset_id'] ?? null;
		if ( null !== $logo && '' !== $logo ) {
			$asset = bds_content_adapter_owned( $store['assets'], is_string( $logo ) ? $logo : '', $actor['tenant_id'], $actor['owner_id'] );
			if ( null === $asset ) {
				return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
			}
			if ( 'clean' !== ( $asset['state'] ?? '' ) ) {
				return bds_content_adapter_error( 422, 'asset_not_clean', 'That file is still in quarantine and cannot be used.' );
			}
		}
		$decision = bds_content_brand_profile_decision(
			array(
				'profile_id'       => $id,
				'version'          => $version,
				'voice'            => $voice,
				'logo_asset_id'    => is_string( $logo ) && '' !== $logo ? $logo : null,
				'text_color'       => $body['text_color'] ?? null,
				'background_color' => $body['background_color'] ?? null,
				'accent_color'     => $body['accent_color'] ?? null,
				'fonts'            => $body['fonts'] ?? array(),
			)
		);
		$row = array(
			'id'               => $id,
			'tenant_id'        => $actor['tenant_id'],
			'owner_id'         => $actor['owner_id'],
			'version'          => $version,
			'status'           => $decision['eligible'] ? 'ready' : 'incomplete',
			'display_name'     => $display,
			'voice'            => $voice,
			'audience'         => $audience,
			'text_color'       => is_string( $body['text_color'] ?? null ) ? $body['text_color'] : '',
			'background_color' => is_string( $body['background_color'] ?? null ) ? $body['background_color'] : '',
			'accent_color'     => is_string( $body['accent_color'] ?? null ) ? $body['accent_color'] : '',
			'fonts'            => is_array( $body['fonts'] ?? null ) ? $body['fonts'] : array(),
			'logo_asset_id'    => is_string( $logo ) ? $logo : '',
			'logo_rules'       => $rules,
			'content_dos'      => $dos,
			'content_donts'    => $donts,
			'holds'            => $decision['holds'],
			'warnings'         => $decision['warnings'],
			'contrast_ratio'   => $decision['contrast_ratio'],
			'created_at'       => time(),
		);
		$row['checksum'] = bds_content_adapter_checksum( $row );
		$store['profiles'][ $id . ':' . $version ] = $row;
		$dto                        = bds_content_adapter_profile_dto( $row );
		$dto['eligible']            = $decision['eligible'];
		return array( 'status' => 200, 'body' => $dto );
	}
}

if ( ! function_exists( 'bds_content_adapter_save_source' ) ) {
	function bds_content_adapter_save_source( array &$store, $actor, $body ) {
		$allow = array( 'source_type', 'title', 'verified_facts', 'rights_assertion', 'canonical_url', 'approved_text' );
		if ( bds_content_adapter_unknown( $body, $allow ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$contracts = bds_content_adapter_contracts();
		$types     = $contracts['repurposing-contracts.v1.json']['source_contract']['allowed_types'] ?? array();
		$type      = $body['source_type'] ?? '';
		$title     = bds_content_text( $body['title'] ?? null, 200 );
		$facts     = bds_content_adapter_text_list( $body['verified_facts'] ?? null, 100, 500 );
		$rights    = $body['rights_assertion'] ?? null;
		if ( ! in_array( $type, $types, true ) || null === $title || null === $facts || ! is_array( $rights ) ) {
			return bds_content_adapter_error( 422, 'invalid_source', 'The source needs a type, title, verified facts, and a rights assertion.' );
		}
		if ( bds_content_adapter_forbidden( $rights ) ) {
			return bds_content_adapter_error( 400, 'client_authority_rejected', 'That field is controlled by the account.' );
		}
		$text = '';
		if ( isset( $body['approved_text'] ) ) {
			$text = bds_content_text( $body['approved_text'], 20000 );
			if ( null === $text || ! bds_content_adapter_facts_support( $text, $facts ) ) {
				return bds_content_adapter_error( 422, 'unsupported_claim', 'The text includes a claim that is not in the verified facts.' );
			}
		}
		$url = '';
		if ( isset( $body['canonical_url'] ) && '' !== $body['canonical_url'] ) {
			$url = bds_content_adapter_public_url( $body['canonical_url'] );
			if ( null === $url ) {
				return bds_content_adapter_error( 400, 'invalid_canonical_url', 'That address was rejected.' );
			}
		}
		$id = bds_content_adapter_new_id( $store['sources'] );
		$decision = bds_content_rights_decision(
			array(
				'asset_id'                      => $id,
				'tenant_owned'                  => true,
				'license_type'                  => $rights['license_type'] ?? '',
				'license_reference'             => $rights['license_reference'] ?? null,
				'contains_person_likeness'      => $rights['contains_person_likeness'] ?? false,
				'likeness_consent'              => $rights['likeness_consent'] ?? false,
				'contains_cloned_voice'         => $rights['contains_cloned_voice'] ?? false,
				'voice_consent'                 => $rights['voice_consent'] ?? false,
				'provider_terms_verified'       => $rights['provider_terms_verified'] ?? false,
				'synthetic_disclosure_reviewed' => $rights['synthetic_disclosure_reviewed'] ?? false,
			)
		);
		$row = array(
			'id'                => $id,
			'tenant_id'         => $actor['tenant_id'],
			'owner_id'          => $actor['owner_id'],
			'source_type'       => $type,
			'source_version'    => 1,
			'title'             => $title,
			'verified_facts'    => $facts,
			'approved_text'     => $text,
			'canonical_url'     => $url,
			'fetch_attempted'   => false,
			'rights_approved'   => true === $decision['eligible'],
			'rights_holds'      => $decision['holds'],
			'created_at'        => time(),
		);
		$row['checksum']          = bds_content_adapter_checksum( $row );
		$store['sources'][ $id ]  = $row;
		return array(
			'status' => 201,
			'body'   => array(
				'source_id'       => $id,
				'source_version'  => 1,
				'rights_approved' => $row['rights_approved'],
				'holds'           => $decision['holds'],
				'explanations'    => bds_content_adapter_explanations( $decision['holds'] ),
				'fetch_attempted' => false,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_asset_ok' ) ) {
	function bds_content_adapter_asset_ok( array $store, $actor, $asset_ids ) {
		if ( ! bds_content_is_list( $asset_ids ) || count( $asset_ids ) > 20 ) {
			return bds_content_adapter_error( 400, 'invalid_assets', 'The file list was rejected.' );
		}
		foreach ( $asset_ids as $asset_id ) {
			if ( ! is_string( $asset_id ) ) {
				return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
			}
			$asset = bds_content_adapter_owned( $store['assets'], $asset_id, $actor['tenant_id'], $actor['owner_id'] );
			if ( null === $asset ) {
				return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
			}
			if ( 'clean' !== ( $asset['state'] ?? '' ) ) {
				return bds_content_adapter_error( 422, 'asset_not_clean', 'That file is still in quarantine and cannot be used.' );
			}
		}
		return null;
	}
}

if ( ! function_exists( 'bds_content_adapter_version_row' ) ) {
	function bds_content_adapter_version_row( $brief, $specs, $language, $asset_ids ) {
		$row = array(
			'brief'        => $brief,
			'output_specs' => $specs,
			'language'     => $language,
			'asset_ids'    => $asset_ids,
		);
		$row['checksum'] = bds_content_adapter_checksum( $row );
		return $row;
	}
}

if ( ! function_exists( 'bds_content_adapter_save_project' ) ) {
	function bds_content_adapter_save_project( array &$store, $actor, $body ) {
		$allow = array( 'workflow_id', 'source_id', 'brand_profile_version', 'output_specs', 'language', 'brief', 'asset_ids' );
		if ( bds_content_adapter_unknown( $body, $allow ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$workflow_id = $body['workflow_id'] ?? '';
		if ( in_array( $workflow_id, array( 'editorial_photography', 'blog_featured_image' ), true ) ) {
			return bds_content_adapter_error( 409, 'uses_existing_editorial_system', 'Editorial images stay on the current editorial system.' );
		}
		$workflows = bds_content_adapter_workflow_map();
		if ( ! is_string( $workflow_id ) || ! isset( $workflows[ $workflow_id ] ) ) {
			return bds_content_adapter_error( 422, 'unknown_workflow', 'That content type is not available.' );
		}
		$workflow = $workflows[ $workflow_id ];
		$source   = bds_content_adapter_owned( $store['sources'], is_string( $body['source_id'] ?? null ) ? $body['source_id'] : '', $actor['tenant_id'], $actor['owner_id'] );
		if ( null === $source ) {
			return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}
		$family = bds_content_adapter_source_family( $source['source_type'] );
		if ( ! in_array( $family, $workflow['source_types'] ?? array(), true ) ) {
			return bds_content_adapter_error( 422, 'source_type_not_allowed', 'That source cannot be used for this content type.' );
		}
		$profile = bds_content_adapter_current_profile( $store, $actor );
		$wanted  = bds_content_uint( $body['brand_profile_version'] ?? null, 1, 1000000 );
		if ( null === $profile || null === $wanted || (int) $profile['version'] !== $wanted ) {
			return bds_content_adapter_error( 409, 'stale_brand_profile', 'Save the brand profile again before creating this project.' );
		}
		$specs = $body['output_specs'] ?? array();
		if ( ! bds_content_is_list( $specs ) || count( $specs ) < 1 || count( $specs ) > 10 ) {
			return bds_content_adapter_error( 422, 'invalid_platform_spec', 'Choose a supported size.' );
		}
		$contracts = bds_content_adapter_contracts();
		$platform  = $contracts['creative-workflows.v1.json']['platform_specs'] ?? array();
		foreach ( $specs as $spec_id ) {
			if ( isset( $workflow['output_specs'] ) && ! in_array( $spec_id, $workflow['output_specs'], true ) ) {
				return bds_content_adapter_error( 422, 'unknown_platform_spec', 'Choose a supported size.' );
			}
			$check = bds_content_platform_spec( $platform, $spec_id );
			if ( empty( $check['eligible'] ) ) {
				return bds_content_adapter_error( 422, 'unknown_platform_spec', 'Choose a supported size.' );
			}
		}
		$language = $body['language'] ?? 'en';
		if ( ! in_array( $language, array( 'en', 'es' ), true ) ) {
			return bds_content_adapter_error( 400, 'invalid_language', 'Language must be English or Spanish.' );
		}
		$brief = bds_content_text( $body['brief'] ?? null, 2000 );
		if ( null === $brief ) {
			return bds_content_adapter_error( 422, 'invalid_brief', 'A brief is required.' );
		}
		$asset_ids = $body['asset_ids'] ?? array();
		$asset     = bds_content_adapter_asset_ok( $store, $actor, $asset_ids );
		if ( null !== $asset ) {
			return $asset;
		}
		$id      = bds_content_adapter_new_id( $store['projects'] );
		$version = bds_content_adapter_version_row( $brief, $specs, $language, $asset_ids );
		$row     = array(
			'id'               => $id,
			'tenant_id'        => $actor['tenant_id'],
			'owner_id'         => $actor['owner_id'],
			'workflow_id'      => $workflow_id,
			'workflow_name'    => bds_content_text( $workflow['name'] ?? 'Content', 100 ),
			'source_id'        => $source['id'],
			'profile_version'  => $wanted,
			'state'            => 'draft',
			'current_version'  => 1,
			'versions'         => array( 1 => $version ),
			'holds'            => array( 'customer_execution_disabled' ),
			'quote'            => null,
			'approvals'        => array(),
			'publish'          => false,
			'created_at'       => time(),
		);
		$store['projects'][ $id ] = $row;
		return array( 'status' => 201, 'body' => bds_content_adapter_project_dto( $row ) );
	}
}

if ( ! function_exists( 'bds_content_adapter_patch_project' ) ) {
	function bds_content_adapter_patch_project( array &$store, $actor, $project_id, $body ) {
		$project = bds_content_adapter_owned( $store['projects'], $project_id, $actor['tenant_id'], $actor['owner_id'] );
		if ( null === $project || 'draft' !== $project['state'] ) {
			return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}
		$allow = array( 'brief', 'output_specs', 'asset_ids', 'language' );
		if ( bds_content_adapter_unknown( $body, $allow ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$current  = $project['versions'][ $project['current_version'] ];
		$brief    = isset( $body['brief'] ) ? bds_content_text( $body['brief'], 2000 ) : $current['brief'];
		$language = $body['language'] ?? $current['language'];
		$specs    = $body['output_specs'] ?? $current['output_specs'];
		$assets   = $body['asset_ids'] ?? $current['asset_ids'];
		if ( null === $brief || ! in_array( $language, array( 'en', 'es' ), true ) ) {
			return bds_content_adapter_error( 422, 'invalid_project', 'The project change was rejected.' );
		}
		$asset = bds_content_adapter_asset_ok( $store, $actor, $assets );
		if ( null !== $asset ) {
			return $asset;
		}
		$next = (int) $project['current_version'] + 1;
		$project['versions'][ $next ] = bds_content_adapter_version_row( $brief, $specs, $language, $assets );
		$project['current_version']   = $next;
		$project['quote']             = null;
		$store['projects'][ $project_id ] = $project;
		return array( 'status' => 200, 'body' => bds_content_adapter_project_dto( $project ) );
	}
}

if ( ! function_exists( 'bds_content_adapter_validate_project' ) ) {
	function bds_content_adapter_validate_project( array $store, $actor, $project_id ) {
		$project = bds_content_adapter_owned( $store['projects'], $project_id, $actor['tenant_id'], $actor['owner_id'] );
		if ( null === $project ) {
			return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}
		$profile = bds_content_adapter_current_profile( $store, $actor );
		$source  = bds_content_adapter_owned( $store['sources'], $project['source_id'], $actor['tenant_id'], $actor['owner_id'] );
		$version = $project['versions'][ $project['current_version'] ];
		$holds   = array( 'customer_execution_disabled', 'entitlement_unavailable' );
		$warnings = array();
		if ( null === $profile || (int) $profile['version'] !== (int) $project['profile_version'] ) {
			$holds[] = 'stale_brand_profile';
		} else {
			$holds    = array_merge( $holds, $profile['holds'] );
			$warnings = array_merge( $warnings, $profile['warnings'] );
		}
		$facts_ok  = is_array( $source ) && bds_content_adapter_facts_support( $version['brief'], $source['verified_facts'] ?? array() );
		$rights_ok = is_array( $source ) && true === $source['rights_approved'];
		if ( ! $facts_ok ) {
			$holds[] = 'unsupported_claim';
		}
		if ( ! $rights_ok ) {
			$holds[] = 'source_rights_not_approved';
		}
		$contracts = bds_content_adapter_contracts();
		$platform_ok = true;
		foreach ( $version['output_specs'] as $spec_id ) {
			$check = bds_content_platform_spec( $contracts['creative-workflows.v1.json']['platform_specs'] ?? array(), $spec_id );
			if ( empty( $check['eligible'] ) ) {
				$platform_ok = false;
				$holds[]     = 'unknown_platform_spec';
			}
		}
		$quality = bds_content_quality_decision(
			array(
				'tenant_scope'        => true,
				'facts_supported'     => $facts_ok,
				'rights_complete'     => $rights_ok,
				'cost_reserved'       => false,
				'duplicate_free'      => true,
				'brand_match'         => is_array( $profile ) && empty( $profile['holds'] ),
				'contrast_pass'       => is_array( $profile ) && ! in_array( 'insufficient_text_contrast', $profile['holds'], true ) && ! in_array( 'same_text_and_background_color', $profile['holds'], true ),
				'safe_area_pass'      => $platform_ok,
				'alt_text_present'    => false,
				'format_pass'         => $platform_ok,
				'copy_readable'       => $facts_ok,
				'platform_adapted'    => $platform_ok,
				'fact_guard_pass'     => $facts_ok,
				'human_review_ready'  => false,
			)
		);
		$holds = array_values( array_unique( array_merge( $holds, $quality['holds'] ) ) );
		return array(
			'status' => 200,
			'body'   => array(
				'eligible'        => false,
				'holds'           => $holds,
				'warnings'        => array_values( array_unique( array_merge( $warnings, $quality['warnings'] ) ) ),
				'explanations'    => bds_content_adapter_explanations( $holds ),
				'quality_preview' => array(
					'score'    => $quality['score'],
					'eligible' => false,
				),
				'execution'       => false,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_quote_project' ) ) {
	function bds_content_adapter_quote_project( array &$store, $actor, $project_id ) {
		$project = bds_content_adapter_owned( $store['projects'], $project_id, $actor['tenant_id'], $actor['owner_id'] );
		if ( null === $project ) {
			return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}
		$contracts  = bds_content_adapter_contracts();
		$catalog    = $contracts['cost-model.v1.json']['components'] ?? array();
		$components = 'instagram_carousel' === $project['workflow_id']
			? array( 'local_carousel_render' => 3, 'formwise_workflow' => 1, 'worker_compute' => 1 )
			: array( 'local_static_render' => 1, 'formwise_workflow' => 1, 'worker_compute' => 1 );
		$estimate   = bds_content_cost_estimate( $components, $catalog );
		$unmeasured = array();
		foreach ( $estimate['holds'] as $hold ) {
			if ( false !== strpos( (string) $hold, 'formwise' ) ) {
				$unmeasured[] = 'structured_copy';
			} elseif ( false !== strpos( (string) $hold, 'worker' ) ) {
				$unmeasured[] = 'worker';
			}
		}
		$quote = array(
			'project_version'          => (int) $project['current_version'],
			'eligible'                 => false,
			'estimate'                 => true,
			'actual'                   => false,
			'low_microdollars'         => (int) ( $estimate['low_microdollars'] ?? 0 ),
			'high_microdollars'        => (int) ( $estimate['high_microdollars'] ?? 0 ),
			'reservation_microdollars' => (int) ( $estimate['reservation_microdollars'] ?? 0 ),
			'holds'                    => array( 'cost_evidence_missing' ),
			'unmeasured'               => array_values( array_unique( $unmeasured ) ),
			'charged'                  => false,
			'reserved'                 => false,
			'explanations'             => bds_content_adapter_explanations( array( 'cost_evidence_missing' ) ),
		);
		$project['quote'] = $quote;
		$store['projects'][ $project_id ] = $project;
		$public = $quote;
		unset( $public['project_version'] );
		return array( 'status' => 200, 'body' => $public );
	}
}

if ( ! function_exists( 'bds_content_adapter_approve_project' ) ) {
	function bds_content_adapter_approve_project( array &$store, $actor, $project_id, $body ) {
		$project = bds_content_adapter_owned( $store['projects'], $project_id, $actor['tenant_id'], $actor['owner_id'] );
		if ( null === $project ) {
			return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}
		$allow = array( 'project_version', 'decision', 'note', 'checksum' );
		if ( bds_content_adapter_unknown( $body, $allow ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$version  = bds_content_uint( $body['project_version'] ?? null, 1, 1000000 );
		$decision = $body['decision'] ?? '';
		$note     = isset( $body['note'] ) ? bds_content_text( $body['note'], 500 ) : '';
		if ( null === $version || null === $note || ! in_array( $decision, array( 'approve', 'request_changes' ), true ) ) {
			return bds_content_adapter_error( 422, 'invalid_approval', 'The approval was rejected.' );
		}
		if ( (int) $version !== (int) $project['current_version'] || ! isset( $project['versions'][ $version ] ) ) {
			return bds_content_adapter_error( 409, 'stale_project_version', 'That version is no longer current.' );
		}
		$checksum = $project['versions'][ $version ]['checksum'];
		if ( isset( $body['checksum'] ) && ! bds_content_adapter_same( (string) $body['checksum'], $checksum ) ) {
			return bds_content_adapter_error( 409, 'stale_project_version', 'That version is no longer current.' );
		}
		$approval_id = bds_content_adapter_new_id( $store['approvals'] );
		$approval    = array(
			'id'              => $approval_id,
			'tenant_id'       => $actor['tenant_id'],
			'owner_id'        => $actor['owner_id'],
			'project_id'      => $project_id,
			'project_version' => (int) $version,
			'checksum'        => $checksum,
			'decision'        => $decision,
			'note'            => $note,
			'publish'         => false,
			'created_at'      => time(),
		);
		$store['approvals'][ $approval_id ] = $approval;
		$project['approvals'][]             = $approval;
		$project['state']                   = 'draft';
		$project['publish']                 = false;
		$store['projects'][ $project_id ]   = $project;
		return array(
			'status' => 200,
			'body'   => array(
				'approval_id'     => $approval_id,
				'project_id'      => $project_id,
				'project_version' => (int) $version,
				'checksum'        => $checksum,
				'decision'        => $decision,
				'publish'         => false,
				'sent'            => false,
				'scheduled'       => false,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_repurpose' ) ) {
	function bds_content_adapter_repurpose( array &$store, $actor, $body ) {
		$allow = array( 'source_id', 'source_version', 'output_ids', 'brand_profile_version', 'language' );
		if ( bds_content_adapter_unknown( $body, $allow ) ) {
			return bds_content_adapter_error( 400, 'unknown_fields', 'Unknown fields were rejected.' );
		}
		$source = bds_content_adapter_owned( $store['sources'], is_string( $body['source_id'] ?? null ) ? $body['source_id'] : '', $actor['tenant_id'], $actor['owner_id'] );
		if ( null === $source ) {
			return bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}
		$profile = bds_content_adapter_current_profile( $store, $actor );
		$wanted  = bds_content_uint( $body['brand_profile_version'] ?? null, 1, 1000000 );
		$outputs = $body['output_ids'] ?? array();
		if ( null === $profile || null === $wanted || (int) $profile['version'] !== $wanted || ! bds_content_is_list( $outputs ) || count( $outputs ) > 12 ) {
			return bds_content_adapter_error( 422, 'invalid_repurpose_request', 'The repurpose plan was rejected.' );
		}
		$existing = array();
		foreach ( $store['derivatives'] as $row ) {
			if ( is_array( $row ) && bds_content_adapter_same( (string) $row['tenant_id'], $actor['tenant_id'] ) && bds_content_adapter_same( (string) $row['owner_id'], $actor['owner_id'] ) && 'active' === $row['state'] ) {
				$existing[] = $row['dedupe_key'];
			}
		}
		$contracts = bds_content_adapter_contracts();
		$plan      = bds_content_repurpose_plan(
			array(
				'source_id'       => $source['id'],
				'source_version'  => (int) $source['source_version'],
				'tenant_key'      => $actor['tenant_id'],
				'language'        => $body['language'] ?? 'en',
				'rights_approved' => true === $source['rights_approved'],
			),
			array( 'version' => (int) $profile['version'] ),
			$outputs,
			$contracts['repurposing-contracts.v1.json'],
			$existing
		);
		if ( empty( $plan['eligible'] ) ) {
			return array(
				'status' => 200,
				'body'   => array(
					'eligible'  => false,
					'holds'     => $plan['holds'],
					'assets'    => array(),
					'skipped'   => array(),
					'execution' => false,
					'publish'   => false,
					'explanations' => bds_content_adapter_explanations( $plan['holds'] ),
				),
			);
		}
		$stored = array();
		foreach ( $plan['assets'] as $asset ) {
			$key = $asset['dedupe_key'];
			if ( isset( $store['derivatives'][ $key ] ) ) {
				continue;
			}
			$store['derivatives'][ $key ] = array(
				'dedupe_key'  => $key,
				'tenant_id'   => $actor['tenant_id'],
				'owner_id'    => $actor['owner_id'],
				'output_id'   => $asset['output_id'],
				'state'       => 'active',
				'render'      => false,
			);
			$stored[] = array(
				'output_id'       => $asset['output_id'],
				'angle'           => $asset['angle'],
				'dedupe_key'      => $key,
				'review_required' => true,
				'render'          => false,
				'publish'         => false,
				'offline_only'    => 'linkedin_article_draft' === $asset['output_id'],
			);
		}
		return array(
			'status' => 200,
			'body'   => array(
				'eligible'     => true,
				'holds'        => array(),
				'assets'       => $stored,
				'skipped'      => $plan['skipped'],
				'execution'    => false,
				'publish'      => false,
				'linkedin_access' => false,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_staff_profit' ) ) {
	function bds_content_adapter_staff_profit() {
		$decision = bds_fulfill_profitability(
			array( 'recognized_revenue_cents' => 0 ),
			array( 'content_generation' => array( 'used' => 0, 'reserved' => 0 ) ),
			array()
		);
		return array(
			'status' => 200,
			'body'   => array(
				'revenue'               => array( 'amount_microdollars' => null, 'actual' => false ),
				'settled_variable_cost' => array( 'amount_microdollars' => null, 'actual' => false ),
				'contribution'          => null,
				'margin'                => null,
				'holds'                 => array( 'cost_evidence_missing' ),
				'excessive_usage'       => false,
				'fulfillment_action'    => $decision['action'],
				'mutated'               => false,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_staff_reconcile' ) ) {
	function bds_content_adapter_staff_reconcile( array $store ) {
		$active = 0;
		foreach ( $store['measurements'] as $row ) {
			if ( is_array( $row ) && 'active' === ( $row['state'] ?? '' ) ) {
				$active++;
			}
		}
		$decision = bds_fulfill_reconciliation_decision(
			array(
				'billing_state'      => 'none',
				'entitlement_state'  => 'none',
				'limit'              => 0,
				'used'               => 0,
				'reserved'           => 0,
				'reservation_stale'  => $active > 0,
				'provider_completed' => false,
			)
		);
		return array(
			'status' => 200,
			'body'   => array(
				'consistent'                 => $active > 0 ? false : (bool) $decision['consistent'],
				'discrepancies'              => $active > 0 ? array( 'unsettled_measurement' ) : array(),
				'automatic_mutation_allowed' => false,
				'mutated'                    => false,
			),
		);
	}
}

if ( ! function_exists( 'bds_content_adapter_dispatch' ) ) {
	function bds_content_adapter_dispatch( array &$store, $actor_in, $method, $route, $body, array $meta = array() ) {
		$method = strtoupper( (string) $method );
		$route  = trim( (string) $route, '/' );
		$now    = isset( $meta['now'] ) ? (int) $meta['now'] : time();
		$actor  = bds_content_adapter_actor( $actor_in );
		if ( null === $actor ) {
			return bds_content_adapter_audit( $store, null, $method, $route, bds_content_adapter_error( 401, 'not_authenticated', 'Sign in is required.' ) );
		}
		$writes   = array( 'PUT', 'POST', 'PATCH', 'DELETE' );
		$internal = 0 === strpos( $route, 'internal/' );
		if ( in_array( $method, $writes, true ) && ! $internal && true !== ( $meta['nonce_ok'] ?? false ) ) {
			return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 401, 'missing_nonce', 'The page session expired. Reload and try again.' ) );
		}
		if ( null === $body ) {
			$body = array();
		}
		if ( ! is_array( $body ) || bds_content_adapter_depth( $body ) > 6 ) {
			return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 400, 'invalid_body', 'The request could not be read.' ) );
		}
		$encoded = json_encode( $body );
		if ( ! is_string( $encoded ) || strlen( $encoded ) > 262144 ) {
			return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 413, 'body_too_large', 'The request is too large.' ) );
		}
		if ( bds_content_adapter_forbidden( $body ) ) {
			return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 400, 'client_authority_rejected', 'That field is controlled by the account.' ) );
		}
		if ( false !== strpos( $route, 'publish' ) ) {
			return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' ) );
		}

		$project_id = null;
		$action     = null;
		if ( preg_match( '/\A(?P<collection>me\/content-studio\/projects|me\/content-studio\/jobs|internal\/content-studio\/jobs)\/(?P<id>[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})(?:\/(?P<action>validate|quote|generate|approval|result))?\z/', $route, $match ) ) {
			$project_id = $match['id'];
			$action     = $match['action'] ?? '';
			$route_name = $match['collection'] . ( '' !== $action ? '/' . $action : '' );
		} else {
			$route_name = $route;
		}

		$staff_routes  = array( 'staff/content-studio/profitability', 'staff/content-studio/reconciliation' );
		$worker_routes = array( 'internal/content-studio/jobs/queue', 'internal/content-studio/jobs/result' );
		if ( in_array( $route_name, $staff_routes, true ) ) {
			if ( true !== $actor['staff'] ) {
				return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 403, 'not_authorized', 'That action is not available.' ) );
			}
		} elseif ( in_array( $route_name, $worker_routes, true ) && true !== ( $meta['worker_authenticated'] ?? false ) ) {
			return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 401, 'not_authenticated', 'Sign in is required.' ) );
		}

		$limits = array(
			'PUT me/content-studio/brand-profile'     => 10,
			'POST me/content-studio/sources'          => 20,
			'POST me/content-studio/projects'         => 20,
			'PATCH me/content-studio/projects'        => 20,
			'POST me/content-studio/projects/validate'=> 30,
			'POST me/content-studio/projects/quote'   => 20,
			'POST me/content-studio/projects/generate'=> 10,
			'POST me/content-studio/projects/approval'=> 20,
			'POST me/content-studio/repurpose'        => 10,
			'POST me/content-studio/assets/intake'    => 10,
			'GET me/content-studio/summary'           => 60,
		);
		$limit_key = $method . ' ' . $route_name;
		if ( in_array( $method, $writes, true ) ) {
			$key = bds_content_adapter_idempotency_key( $meta['idempotency_key'] ?? '' );
			if ( null === $key ) {
				return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 400, 'idempotency_required', 'A valid idempotency key is required.' ) );
			}
			$slot = $actor['tenant_id'] . '|' . $actor['owner_id'] . '|' . $limit_key . '|' . $key;
			$hash = bds_content_adapter_checksum( $body );
			if ( isset( $store['idempotency'][ $slot ] ) ) {
				$prior = $store['idempotency'][ $slot ];
				if ( ( $now - (int) $prior['stored_at'] ) <= 86400 ) {
					if ( ! bds_content_adapter_same( $prior['body_hash'], $hash ) ) {
						return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 409, 'idempotency_conflict', 'That idempotency key was already used for a different request.' ) );
					}
					return $prior['response'];
				}
			}
		}

		if ( isset( $limits[ $limit_key ] ) ) {
			$bucket = $actor['tenant_id'] . '|' . $actor['owner_id'] . '|' . $limit_key;
			if ( ! bds_content_adapter_rate_ok( $store, $bucket, $limits[ $limit_key ], $now ) ) {
				return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 429, 'rate_limited', 'Too many requests this hour.' ) );
			}
			if ( isset( $meta['ip'] ) && ! bds_content_adapter_rate_ok( $store, 'ip|' . $meta['ip'] . '|' . $limit_key, $limits[ $limit_key ] * 2, $now ) ) {
				return bds_content_adapter_audit( $store, $actor, $method, $route, bds_content_adapter_error( 429, 'rate_limited', 'Too many requests this hour.' ) );
			}
		}

		if ( 'GET' === $method && 'me/content-studio/summary' === $route_name ) {
			$profile = bds_content_adapter_current_profile( $store, $actor );
			$recent  = array();
			foreach ( $store['projects'] as $project ) {
				if ( bds_content_adapter_same( (string) $project['tenant_id'], $actor['tenant_id'] ) && bds_content_adapter_same( (string) $project['owner_id'], $actor['owner_id'] ) ) {
					$recent[] = array(
						'project_id'    => $project['id'],
						'workflow_name' => $project['workflow_name'],
						'state'         => 'draft',
						'version'       => (int) $project['current_version'],
					);
				}
			}
			$response = array(
				'status' => 200,
				'body'   => array(
					'enabled'              => false,
					'execution_connected'  => false,
					'publishing_connected' => false,
					'brand_profile'        => is_array( $profile ) ? array( 'status' => $profile['status'], 'version' => (int) $profile['version'] ) : array( 'status' => 'missing', 'version' => 0 ),
					'allowances'           => bds_content_adapter_usage_dto( $actor )['allowances'],
					'recent_projects'      => array_slice( $recent, 0, 20 ),
					'holds'                => array( 'customer_execution_disabled' ),
					'explanations'         => bds_content_adapter_explanations( array( 'customer_execution_disabled' ) ),
					'flags'                => bds_content_adapter_flags(),
					'copy_workflow'        => 'not_called',
					'review_handoff'       => 'not_called',
					'video_worker'         => 'not_called',
					'editorial_images'     => 'unchanged',
				),
			);
		} elseif ( 'GET' === $method && 'me/content-studio/brand-profile' === $route_name ) {
			$response = array( 'status' => 200, 'body' => bds_content_adapter_profile_dto( bds_content_adapter_current_profile( $store, $actor ) ) );
		} elseif ( 'PUT' === $method && 'me/content-studio/brand-profile' === $route_name ) {
			$response = bds_content_adapter_save_profile( $store, $actor, $body );
		} elseif ( 'GET' === $method && 'me/content-studio/assets' === $route_name ) {
			$items = array();
			foreach ( $store['assets'] as $asset ) {
				if ( is_array( $asset ) && 'clean' === ( $asset['state'] ?? '' ) && bds_content_adapter_same( (string) $asset['tenant_id'], $actor['tenant_id'] ) && bds_content_adapter_same( (string) $asset['owner_id'], $actor['owner_id'] ) ) {
					$items[] = array( 'id' => $asset['id'], 'checksum' => $asset['checksum'], 'rights_status' => 'clean' );
				}
			}
			$response = array( 'status' => 200, 'body' => array( 'items' => array_slice( $items, 0, 50 ), 'next_cursor' => null ) );
		} elseif ( 'POST' === $method && 'me/content-studio/assets/intake' === $route_name ) {
			$precheck = bds_content_adapter_intake_precheck( $body );
			$response = $precheck ? $precheck : bds_content_adapter_error( 503, 'feature_disabled', 'File upload is not available.' );
		} elseif ( 'GET' === $method && 'me/content-studio/sources' === $route_name ) {
			$items = array();
			foreach ( $store['sources'] as $source ) {
				if ( bds_content_adapter_same( (string) $source['tenant_id'], $actor['tenant_id'] ) && bds_content_adapter_same( (string) $source['owner_id'], $actor['owner_id'] ) ) {
					$items[] = array( 'source_id' => $source['id'], 'title' => $source['title'], 'source_version' => 1, 'rights_approved' => $source['rights_approved'] );
				}
			}
			$response = array( 'status' => 200, 'body' => array( 'items' => array_slice( $items, 0, 50 ), 'next_cursor' => null ) );
		} elseif ( 'POST' === $method && 'me/content-studio/sources' === $route_name ) {
			$response = bds_content_adapter_save_source( $store, $actor, $body );
		} elseif ( 'POST' === $method && 'me/content-studio/projects' === $route_name && null === $project_id ) {
			$response = bds_content_adapter_save_project( $store, $actor, $body );
		} elseif ( 'GET' === $method && 'me/content-studio/projects' === $route_name && null !== $project_id ) {
			$project  = bds_content_adapter_owned( $store['projects'], $project_id, $actor['tenant_id'], $actor['owner_id'] );
			$response = null === $project ? bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' ) : array( 'status' => 200, 'body' => bds_content_adapter_project_dto( $project ) );
		} elseif ( 'PATCH' === $method && 'me/content-studio/projects' === $route_name ) {
			$response = bds_content_adapter_patch_project( $store, $actor, (string) $project_id, $body );
		} elseif ( 'POST' === $method && 'me/content-studio/projects/validate' === $route_name ) {
			$response = bds_content_adapter_validate_project( $store, $actor, (string) $project_id );
		} elseif ( 'POST' === $method && 'me/content-studio/projects/quote' === $route_name ) {
			$response = bds_content_adapter_quote_project( $store, $actor, (string) $project_id );
		} elseif ( 'POST' === $method && 'me/content-studio/projects/generate' === $route_name ) {
			$project  = bds_content_adapter_owned( $store['projects'], (string) $project_id, $actor['tenant_id'], $actor['owner_id'] );
			$response = null === $project
				? bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' )
				: bds_content_adapter_error( 503, 'feature_disabled', 'Content generation is not available.' );
		} elseif ( 'GET' === $method && 'me/content-studio/jobs' === $route_name ) {
			$response = bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		} elseif ( 'POST' === $method && 'me/content-studio/projects/approval' === $route_name ) {
			$response = bds_content_adapter_approve_project( $store, $actor, (string) $project_id, $body );
		} elseif ( 'POST' === $method && 'me/content-studio/repurpose' === $route_name ) {
			$response = bds_content_adapter_repurpose( $store, $actor, $body );
		} elseif ( 'GET' === $method && 'me/content-studio/usage' === $route_name ) {
			$usage = bds_content_adapter_usage_dto( $actor );
			unset( $usage['owner_id'] );
			$response = array( 'status' => 200, 'body' => $usage );
		} elseif ( 'GET' === $method && 'staff/content-studio/profitability' === $route_name ) {
			$response = bds_content_adapter_staff_profit();
		} elseif ( 'GET' === $method && 'staff/content-studio/reconciliation' === $route_name ) {
			$response = bds_content_adapter_staff_reconcile( $store );
		} elseif ( in_array( $route_name, $worker_routes, true ) ) {
			$response = bds_content_adapter_error( 503, 'feature_disabled', 'Content jobs are not available.' );
		} else {
			$response = bds_content_adapter_error( 404, 'resource_not_found', 'That record was not found.' );
		}

		if ( in_array( $method, $writes, true ) && isset( $slot, $hash ) && in_array( (int) $response['status'], array( 200, 201, 409, 422, 503 ), true ) ) {
			$store['idempotency'][ $slot ] = array(
				'body_hash' => $hash,
				'stored_at' => $now,
				'response'  => $response,
			);
		}
		return bds_content_adapter_audit( $store, $actor, $method, $route, $response );
	}
}

if ( ! function_exists( 'bds_content_adapter_idempotency_key' ) ) {
	function bds_content_adapter_idempotency_key( $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/\A[\x21-\x7E]{8,128}\z/', $key ) ) {
			return null;
		}
		return $key;
	}
}

if ( ! function_exists( 'bds_content_adapter_audit' ) ) {
	function bds_content_adapter_audit( array &$store, $actor, $method, $route, $response ) {
		$store['audit'][] = array(
			'request_id' => $response['body']['request_id'] ?? '',
			'route'      => $method . ' ' . $route,
			'owner_id'   => is_array( $actor ) ? $actor['owner_id'] : '',
			'status'     => (int) $response['status'],
		);
		if ( count( $store['audit'] ) > 200 ) {
			$store['audit'] = array_slice( $store['audit'], -200 );
		}
		return $response;
	}
}
