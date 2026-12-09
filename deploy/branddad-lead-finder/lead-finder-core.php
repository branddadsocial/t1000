<?php
/**
 * BrandDad Lead Finder core.
 *
 * Pure decision functions. No database, network, filesystem, billing,
 * messaging, publishing, or AI-provider action.
 *
 * @package BrandDad
 */

if ( defined( 'BDS_LF_CORE_VERSION' ) ) {
	return;
}
define( 'BDS_LF_CORE_VERSION', '1.0.0' );
define( 'BDS_LF_HMAC_CONTEXT', 'branddad-lead-finder-make-v1' );
define( 'BDS_LF_AFFILIATE_RATE', 0.30 );
define( 'BDS_LF_DISCOVERY_CAP', 500 );
define( 'BDS_LF_BODY_MAX', 65536 );
define( 'BDS_LF_HMAC_MIN', 32 );

/**
 * @param mixed $value Raw.
 * @param int   $max   Max bytes.
 * @return string
 */
function bds_lf_text( $value, $max = 2000 ) {
	$text = trim( wp_strip_all_tags( (string) $value ) );
	$max  = max( 1, min( 20000, (int) $max ) );
	if ( strlen( $text ) > $max ) {
		$text = substr( $text, 0, $max );
	}
	return $text;
}

/**
 * @param mixed         $value   Raw.
 * @param array<int,string> $allowed Allowed.
 * @param string        $default Default.
 * @return string
 */
function bds_lf_enum( $value, $allowed, $default = '' ) {
	$value = strtolower( trim( (string) $value ) );
	return in_array( $value, $allowed, true ) ? $value : $default;
}

/**
 * @param mixed $value Raw email.
 * @return string
 */
function bds_lf_email( $value ) {
	$email = strtolower( trim( bds_lf_text( $value, 254 ) ) );
	if ( '' === $email || ! is_email( $email ) ) {
		return '';
	}
	return $email;
}

/**
 * Digits only. Never invent a number. 8–15 digits when present.
 *
 * @param mixed $value Raw phone or WhatsApp.
 * @return string
 */
function bds_lf_phone_digits( $value ) {
	$digits = preg_replace( '/\D+/', '', (string) $value );
	$len    = strlen( (string) $digits );
	if ( $len < 8 || $len > 15 ) {
		return '';
	}
	return (string) $digits;
}

/**
 * HTTPS URL without credentials. Optional host allowlist.
 *
 * @param mixed              $value          Raw URL.
 * @param array<int,string>|null $allowed_hosts Hosts or null for any https host.
 * @return string
 */
function bds_lf_https_url( $value, $allowed_hosts = null ) {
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
	if ( '' === $host ) {
		return '';
	}
	if ( is_array( $allowed_hosts ) ) {
		$ok = array();
		foreach ( $allowed_hosts as $allowed ) {
			$ok[] = strtolower( (string) $allowed );
		}
		if ( ! in_array( $host, $ok, true ) ) {
			return '';
		}
	}
	return $url;
}

/**
 * Public wa.me link is a contact hint, never WhatsApp consent.
 *
 * @param mixed $value Raw URL.
 * @return string
 */
function bds_lf_public_wa_link( $value ) {
	$url  = bds_lf_https_url( $value, array( 'wa.me', 'api.whatsapp.com' ) );
	if ( '' === $url ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	$path  = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	$host  = strtolower( isset( $parts['host'] ) ? $parts['host'] : '' );
	if ( 'wa.me' === $host ) {
		$digits = bds_lf_phone_digits( $path );
		return '' === $digits ? '' : 'https://wa.me/' . $digits;
	}
	if ( 'api.whatsapp.com' === $host ) {
		$query = array();
		if ( isset( $parts['query'] ) ) {
			parse_str( (string) $parts['query'], $query );
		}
		$digits = bds_lf_phone_digits( isset( $query['phone'] ) ? $query['phone'] : '' );
		return '' === $digits ? '' : 'https://wa.me/' . $digits;
	}
	return '';
}

/**
 * BrandDad checkout hosts only.
 *
 * @param mixed $value Raw URL.
 * @return string
 */
function bds_lf_catalog_url( $value ) {
	return bds_lf_https_url(
		$value,
		array( 'branddad.social', 'www.branddad.social', 'directory.branddad.social' )
	);
}

/**
 * @param mixed $payload Payload.
 * @param array<int,string> $allowed Allowed keys.
 * @return array<int,string>
 */
function bds_lf_unknown_fields( $payload, $allowed ) {
	if ( ! is_array( $payload ) ) {
		return array( '_not_object' );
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
 * Fail-closed HMAC: empty or short secret disables the gate (does not open it).
 *
 * @param mixed $secret Raw secret.
 * @return string Binary derived key or empty.
 */
function bds_lf_hmac_derived_key( $secret ) {
	$secret = trim( (string) $secret );
	if ( strlen( $secret ) < BDS_LF_HMAC_MIN ) {
		return '';
	}
	return hash_hmac( 'sha256', BDS_LF_HMAC_CONTEXT, $secret, true );
}

/**
 * Verify Make HMAC. Never invent a secret.
 *
 * @param mixed  $timestamp Unix seconds.
 * @param mixed  $signature Hex HMAC.
 * @param mixed  $body      Raw body.
 * @param mixed  $secret    Configured secret.
 * @param int    $now       Now.
 * @return true|string true or a stable error code.
 */
function bds_lf_hmac_verify( $timestamp, $signature, $body, $secret, $now = 0 ) {
	$now       = $now > 0 ? (int) $now : time();
	$timestamp = (string) $timestamp;
	$signature = strtolower( (string) $signature );
	$body      = (string) $body;
	$key       = bds_lf_hmac_derived_key( $secret );
	if ( '' === $key ) {
		return 'gate_disabled';
	}
	if ( strlen( $body ) > BDS_LF_BODY_MAX ) {
		return 'request_too_large';
	}
	if ( ! ctype_digit( $timestamp ) || abs( $now - (int) $timestamp ) > 300 || ! preg_match( '/\A[a-f0-9]{64}\z/', $signature ) ) {
		return 'invalid_signature';
	}
	$expected = hash_hmac( 'sha256', $timestamp . "\n" . hash( 'sha256', $body ), $key );
	return hash_equals( $expected, $signature ) ? true : 'invalid_signature';
}

/**
 * Delivery UUID format for replay rejection.
 *
 * @param mixed $delivery Header.
 * @return string
 */
function bds_lf_delivery_id( $delivery ) {
	$delivery = sanitize_text_field( (string) $delivery );
	if ( ! preg_match( '/\A[A-Za-z0-9._:-]{8,100}\z/', $delivery ) ) {
		return '';
	}
	return $delivery;
}

/**
 * Tenant from the site host, never from the request body.
 *
 * @param mixed $host Host.
 * @return string
 */
function bds_lf_tenant_from_host( $host ) {
	$host = strtolower( preg_replace( '/^www\./', '', (string) $host ) );
	$map  = array(
		'branddad.social'            => 'social',
		'directory.branddad.social'  => 'directory',
		'branddad.co'                => 'co',
		'hosttech.net'               => 'hosttech',
	);
	return isset( $map[ $host ] ) ? $map[ $host ] : '';
}

/**
 * @param mixed $value Cell.
 * @return string
 */
function bds_lf_csv_cell( $value ) {
	$text = bds_lf_text( $value, 500 );
	if ( '' === $text ) {
		return '';
	}
	if ( preg_match( '/^[=+\-@\t\r]/', $text ) ) {
		$text = "'" . $text;
	}
	return $text;
}

/**
 * Allowed campaign/job fields.
 *
 * @return array<int,string>
 */
function bds_lf_job_fields() {
	return array(
		'request_id',
		'idempotency_key',
		'campaign_id',
		'name',
		'country',
		'city',
		'industry',
		'keywords',
		'sources',
		'volume',
		'schedule',
	);
}

/**
 * Allowed lead import/update fields. Price, tenant, score, and consent are not client authority.
 *
 * @return array<int,string>
 */
function bds_lf_lead_fields() {
	return array(
		'request_id',
		'idempotency_key',
		'lead_id',
		'name',
		'category',
		'location',
		'country',
		'city',
		'website',
		'email',
		'phone',
		'social',
		'public_wa_link',
		'seo',
		'social_activity',
		'reputation',
		'verification',
		'source',
		'source_date',
		'listing_id',
		'creator_id',
		'campaign_id',
	);
}

/**
 * @return array<int,string>
 */
function bds_lf_consent_fields() {
	return array( 'request_id', 'idempotency_key', 'lead_id', 'channel', 'action', 'evidence' );
}

/**
 * @return array<int,string>
 */
function bds_lf_outreach_record_fields() {
	return array( 'request_id', 'idempotency_key', 'lead_id', 'channel', 'outcome', 'provider_id' );
}

/**
 * Normalize a campaign job. tenant_hint is ignored as authority.
 *
 * @param mixed $raw Raw.
 * @return array<string,mixed>
 */
function bds_lf_normalize_job( $raw ) {
	if ( ! is_array( $raw ) ) {
		return array( 'ok' => false, 'holds' => array( 'body' ) );
	}
	$unknown = bds_lf_unknown_fields( $raw, bds_lf_job_fields() );
	if ( $unknown ) {
		return array( 'ok' => false, 'holds' => array( 'unknown_fields' ), 'unknown' => $unknown );
	}
	$sources = array();
	if ( isset( $raw['sources'] ) && is_array( $raw['sources'] ) ) {
		foreach ( array_slice( $raw['sources'], 0, 8 ) as $source ) {
			$item = bds_lf_enum( $source, array( 'directory', 'hmac_import', 'creator', 'authorized_api', 'public_site' ), '' );
			if ( '' !== $item ) {
				$sources[ $item ] = true;
			}
		}
	}
	$keywords = array();
	if ( isset( $raw['keywords'] ) && is_array( $raw['keywords'] ) ) {
		foreach ( array_slice( $raw['keywords'], 0, 20 ) as $word ) {
			$word = bds_lf_text( $word, 80 );
			if ( '' !== $word ) {
				$keywords[] = $word;
			}
		}
	}
	$volume = isset( $raw['volume'] ) && is_numeric( $raw['volume'] ) ? (int) $raw['volume'] : BDS_LF_DISCOVERY_CAP;
	$volume = max( 1, min( BDS_LF_DISCOVERY_CAP, $volume ) );
	$schedule = bds_lf_enum( isset( $raw['schedule'] ) ? $raw['schedule'] : 'manual', array( 'manual', 'daily', 'weekly' ), 'manual' );
	return array(
		'ok'              => true,
		'holds'           => array(),
		'request_id'      => bds_lf_text( isset( $raw['request_id'] ) ? $raw['request_id'] : '', 120 ),
		'idempotency_key' => bds_lf_text( isset( $raw['idempotency_key'] ) ? $raw['idempotency_key'] : '', 120 ),
		'campaign_id'     => sanitize_key( isset( $raw['campaign_id'] ) ? $raw['campaign_id'] : '' ),
		'name'            => bds_lf_text( isset( $raw['name'] ) ? $raw['name'] : '', 120 ),
		'country'         => bds_lf_text( isset( $raw['country'] ) ? $raw['country'] : '', 80 ),
		'city'            => bds_lf_text( isset( $raw['city'] ) ? $raw['city'] : '', 80 ),
		'industry'        => bds_lf_text( isset( $raw['industry'] ) ? $raw['industry'] : '', 80 ),
		'keywords'        => $keywords,
		'sources'         => array_keys( $sources ),
		'volume'          => $volume,
		'schedule'        => $schedule,
	);
}

/**
 * Normalize a lead. Client cannot set score, tenant, prices, or consent.
 *
 * @param mixed $raw Raw.
 * @return array<string,mixed>
 */
function bds_lf_normalize_lead( $raw ) {
	if ( ! is_array( $raw ) ) {
		return array( 'ok' => false, 'holds' => array( 'body' ) );
	}
	$unknown = bds_lf_unknown_fields( $raw, bds_lf_lead_fields() );
	if ( $unknown ) {
		return array( 'ok' => false, 'holds' => array( 'unknown_fields' ), 'unknown' => $unknown );
	}
	$social = array();
	if ( isset( $raw['social'] ) && is_array( $raw['social'] ) ) {
		foreach ( array_slice( $raw['social'], 0, 8 ) as $item ) {
			$url = bds_lf_https_url( $item );
			if ( '' !== $url ) {
				$social[] = $url;
			}
		}
	}
	$seo = array();
	if ( isset( $raw['seo'] ) && is_array( $raw['seo'] ) ) {
		foreach ( array_slice( $raw['seo'], 0, 12 ) as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( '' === $key ) {
				continue;
			}
			$seo[ $key ] = bds_lf_text( $value, 120 );
		}
	}
	$source = bds_lf_enum(
		isset( $raw['source'] ) ? $raw['source'] : '',
		array( 'directory', 'hmac_import', 'creator', 'authorized_api', 'public_site' ),
		''
	);
	if ( '' === $source ) {
		return array( 'ok' => false, 'holds' => array( 'source' ) );
	}
	$name = bds_lf_text( isset( $raw['name'] ) ? $raw['name'] : '', 160 );
	if ( '' === $name ) {
		return array( 'ok' => false, 'holds' => array( 'name' ) );
	}
	$verification = bds_lf_enum(
		isset( $raw['verification'] ) ? $raw['verification'] : 'unverified',
		array( 'unverified', 'public_record', 'directory', 'claimed' ),
		'unverified'
	);
	return array(
		'ok'               => true,
		'holds'            => array(),
		'request_id'       => bds_lf_text( isset( $raw['request_id'] ) ? $raw['request_id'] : '', 120 ),
		'idempotency_key'  => bds_lf_text( isset( $raw['idempotency_key'] ) ? $raw['idempotency_key'] : '', 120 ),
		'lead_id'          => sanitize_key( isset( $raw['lead_id'] ) ? $raw['lead_id'] : '' ),
		'name'             => $name,
		'category'         => bds_lf_text( isset( $raw['category'] ) ? $raw['category'] : '', 80 ),
		'location'         => bds_lf_text( isset( $raw['location'] ) ? $raw['location'] : '', 120 ),
		'country'          => bds_lf_text( isset( $raw['country'] ) ? $raw['country'] : '', 80 ),
		'city'             => bds_lf_text( isset( $raw['city'] ) ? $raw['city'] : '', 80 ),
		'website'          => bds_lf_https_url( isset( $raw['website'] ) ? $raw['website'] : '' ),
		'email'            => bds_lf_email( isset( $raw['email'] ) ? $raw['email'] : '' ),
		'phone'            => bds_lf_phone_digits( isset( $raw['phone'] ) ? $raw['phone'] : '' ),
		'social'           => $social,
		'public_wa_link'   => bds_lf_public_wa_link( isset( $raw['public_wa_link'] ) ? $raw['public_wa_link'] : '' ),
		'seo'              => $seo,
		'social_activity'  => bds_lf_text( isset( $raw['social_activity'] ) ? $raw['social_activity'] : '', 240 ),
		'reputation'       => bds_lf_text( isset( $raw['reputation'] ) ? $raw['reputation'] : '', 240 ),
		'verification'     => $verification,
		'source'           => $source,
		'source_date'      => bds_lf_text( isset( $raw['source_date'] ) ? $raw['source_date'] : '', 40 ),
		'listing_id'       => absint( isset( $raw['listing_id'] ) ? $raw['listing_id'] : 0 ),
		'creator_id'       => bds_lf_text( isset( $raw['creator_id'] ) ? $raw['creator_id'] : '', 80 ),
		'campaign_id'      => sanitize_key( isset( $raw['campaign_id'] ) ? $raw['campaign_id'] : '' ),
	);
}

/**
 * Dedup keys across the ecosystem.
 *
 * @param array<string,mixed> $lead Lead.
 * @return array<string,string>
 */
function bds_lf_dedupe_keys( $lead ) {
	$keys = array();
	if ( ! empty( $lead['email'] ) ) {
		$keys['email'] = 'e:' . hash( 'sha256', strtolower( (string) $lead['email'] ) );
	}
	if ( ! empty( $lead['website'] ) ) {
		$host = strtolower( (string) wp_parse_url( (string) $lead['website'], PHP_URL_HOST ) );
		$host = preg_replace( '/^www\./', '', (string) $host );
		if ( $host ) {
			$keys['website'] = 'w:' . $host;
		}
	}
	if ( ! empty( $lead['phone'] ) ) {
		$keys['phone'] = 'p:' . (string) $lead['phone'];
	}
	if ( ! empty( $lead['listing_id'] ) ) {
		$keys['listing'] = 'l:' . (int) $lead['listing_id'];
	}
	if ( ! empty( $lead['public_wa_link'] ) ) {
		$keys['wa_public'] = 'wa:' . bds_lf_phone_digits( $lead['public_wa_link'] );
	}
	return $keys;
}

/**
 * @param array<string,mixed> $lead     Candidate.
 * @param array<int,array<string,mixed>> $existing Existing.
 * @return array<string,mixed>
 */
function bds_lf_find_duplicate( $lead, $existing ) {
	$keys = bds_lf_dedupe_keys( $lead );
	if ( ! $keys || ! is_array( $existing ) ) {
		return array( 'duplicate' => false, 'match_id' => '', 'via' => '' );
	}
	foreach ( array_slice( $existing, 0, 500 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$other = bds_lf_dedupe_keys( $row );
		foreach ( $keys as $via => $key ) {
			if ( isset( $other[ $via ] ) && hash_equals( (string) $other[ $via ], (string) $key ) ) {
				return array(
					'duplicate' => true,
					'match_id'  => bds_lf_text( isset( $row['lead_id'] ) ? $row['lead_id'] : '', 40 ),
					'via'       => $via,
				);
			}
		}
	}
	return array( 'duplicate' => false, 'match_id' => '', 'via' => '' );
}

/**
 * Deterministic score 0–100. No AI.
 *
 * @param array<string,mixed> $lead Lead.
 * @return int
 */
function bds_lf_score( $lead ) {
	$score = 0;
	if ( ! empty( $lead['website'] ) ) {
		$score += 18;
	}
	if ( ! empty( $lead['email'] ) ) {
		$score += 12;
	}
	if ( ! empty( $lead['phone'] ) ) {
		$score += 6;
	}
	if ( ! empty( $lead['public_wa_link'] ) ) {
		$score += 8;
	}
	if ( ! empty( $lead['social'] ) && is_array( $lead['social'] ) ) {
		$score += min( 6, count( $lead['social'] ) * 2 );
	}
	if ( 'directory' === ( isset( $lead['verification'] ) ? $lead['verification'] : '' ) || 'public_record' === ( isset( $lead['verification'] ) ? $lead['verification'] : '' ) ) {
		$score += 10;
	}
	if ( 'claimed' === ( isset( $lead['verification'] ) ? $lead['verification'] : '' ) ) {
		$score -= 15;
	} elseif ( 'directory' === ( isset( $lead['source'] ) ? $lead['source'] : '' ) ) {
		$score += 15;
	}
	if ( ! empty( $lead['category'] ) ) {
		$score += 8;
	}
	if ( ! empty( $lead['city'] ) || ! empty( $lead['location'] ) ) {
		$score += 8;
	}
	if ( ! empty( $lead['seo'] ) && is_array( $lead['seo'] ) ) {
		$score += min( 9, count( $lead['seo'] ) * 3 );
	}
	if ( $score < 0 ) {
		$score = 0;
	}
	if ( $score > 100 ) {
		$score = 100;
	}
	return (int) $score;
}

/**
 * @param array<string,mixed> $lead Lead.
 * @return array<int,string>
 */
function bds_lf_opportunities( $lead ) {
	$out = array();
	if ( bds_lf_directory_claim_eligible( $lead ) ) {
		$out[] = 'directory_claim';
	}
	if ( empty( $lead['website'] ) ) {
		$out[] = 'website';
	}
	if ( ! empty( $lead['website'] ) ) {
		$out[] = 'local_seo';
	}
	$out[] = 'essentials_trial';
	if ( ! empty( $lead['social'] ) || ! empty( $lead['social_activity'] ) ) {
		$out[] = 'social_management';
	}
	return array_values( array_unique( $out ) );
}

/**
 * Unclaimed Directory listing may be offered a claim when quality allows.
 *
 * @param array<string,mixed> $lead Lead.
 * @return bool
 */
function bds_lf_directory_claim_eligible( $lead ) {
	if ( 'claimed' === ( isset( $lead['verification'] ) ? $lead['verification'] : '' ) ) {
		return false;
	}
	if ( 'directory' !== ( isset( $lead['source'] ) ? $lead['source'] : '' ) ) {
		return false;
	}
	if ( empty( $lead['listing_id'] ) ) {
		return false;
	}
	$country = strtolower( (string) ( isset( $lead['country'] ) ? $lead['country'] : '' ) );
	$us      = in_array( $country, array( 'us', 'usa', 'united states', 'united states of america' ), true );
	if ( $us ) {
		return '' !== (string) ( isset( $lead['website'] ) ? $lead['website'] : '' );
	}
	return '' !== (string) ( isset( $lead['public_wa_link'] ) ? $lead['public_wa_link'] : '' );
}

/**
 * Offers from the live catalog only. Empty catalog → empty offers. Never invent a price.
 *
 * @param array<string,mixed>            $lead    Lead.
 * @param array<int,array<string,mixed>> $catalog Catalog rows.
 * @return array<string,mixed>
 */
function bds_lf_offers( $lead, $catalog ) {
	if ( ! is_array( $catalog ) || ! $catalog ) {
		return array( 'ok' => true, 'offers' => array(), 'reason' => 'catalog_empty' );
	}
	$opps     = bds_lf_opportunities( is_array( $lead ) ? $lead : array() );
	$wanted   = array();
	if ( in_array( 'essentials_trial', $opps, true ) ) {
		$wanted[] = 'trial';
	}
	if ( in_array( 'local_seo', $opps, true ) ) {
		$wanted[] = 'local_seo';
	}
	if ( in_array( 'website', $opps, true ) ) {
		$wanted[] = 'website';
	}
	if ( in_array( 'social_management', $opps, true ) ) {
		$wanted[] = 'social';
	}
	if ( in_array( 'directory_claim', $opps, true ) ) {
		$wanted[] = 'directory';
	}
	$offers = array();
	foreach ( array_slice( $catalog, 0, 120 ) as $row ) {
		if ( ! is_array( $row ) || empty( $row['active'] ) ) {
			continue;
		}
		$price = isset( $row['price_cents'] ) && is_numeric( $row['price_cents'] ) ? (int) $row['price_cents'] : -1;
		$url   = bds_lf_catalog_url( isset( $row['checkout_url'] ) ? $row['checkout_url'] : ( isset( $row['url'] ) ? $row['url'] : '' ) );
		$id    = bds_lf_text( isset( $row['id'] ) ? $row['id'] : ( isset( $row['slug'] ) ? $row['slug'] : '' ), 80 );
		if ( $price < 0 || '' === $url || '' === $id ) {
			continue;
		}
		$tags = isset( $row['tags'] ) && is_array( $row['tags'] ) ? $row['tags'] : array();
		$fit  = array_intersect( $wanted, array_map( 'sanitize_key', $tags ) );
		if ( ! $fit && ! empty( $wanted ) ) {
			continue;
		}
		$trial_days = isset( $row['trial_days'] ) && is_numeric( $row['trial_days'] ) ? (int) $row['trial_days'] : 0;
		$offers[]   = array(
			'id'            => $id,
			'name'          => bds_lf_text( isset( $row['name'] ) ? $row['name'] : '', 120 ),
			'price_cents'   => $price,
			'currency'      => strtolower( bds_lf_text( isset( $row['currency'] ) ? $row['currency'] : 'usd', 3 ) ),
			'checkout_url'  => $url,
			'trial_days'    => max( 0, min( 30, $trial_days ) ),
			'affiliate_rate'=> BDS_LF_AFFILIATE_RATE,
		);
	}
	usort(
		$offers,
		static function ( $a, $b ) {
			$at = ! empty( $a['trial_days'] ) ? 0 : 1;
			$bt = ! empty( $b['trial_days'] ) ? 0 : 1;
			if ( $at !== $bt ) {
				return $at <=> $bt;
			}
			return $a['price_cents'] <=> $b['price_cents'];
		}
	);
	return array(
		'ok'     => true,
		'offers' => array_slice( $offers, 0, 5 ),
		'reason' => $offers ? 'live_catalog' : 'no_verified_fit',
	);
}

/**
 * Outreach eligibility. Production send stays false until T Dash flags are on
 * AND channel consent exists. Public phone is not WhatsApp consent.
 *
 * @param array<string,mixed> $lead  Stored lead plus consent/history.
 * @param array<string,mixed> $flags Server flags.
 * @return array<string,mixed>
 */
function bds_lf_outreach_eligibility( $lead, $flags ) {
	$channel = bds_lf_enum( isset( $flags['channel'] ) ? $flags['channel'] : '', array( 'dmchamp_wa', 'sendfox_email' ), '' );
	$holds   = array();
	if ( '' === $channel ) {
		$holds[] = 'channel';
	}
	if ( empty( $flags['hmac_ok'] ) ) {
		$holds[] = 'hmac';
	}
	if ( ! empty( $flags['emergency_stop'] ) ) {
		$holds[] = 'emergency_stop';
	}
	if ( empty( $flags['outreach_enabled'] ) || empty( $flags['production_outreach'] ) ) {
		$holds[] = 'production_outreach_off';
	}
	if ( ! empty( $lead['unsub'] ) || ! empty( $lead['declined'] ) ) {
		$holds[] = 'suppressed';
	}
	if ( ! empty( $lead['replied'] ) ) {
		$holds[] = 'stop_on_reply';
	}
	if ( 'dmchamp_wa' === $channel ) {
		if ( empty( $flags['dmchamp_configured'] ) ) {
			$holds[] = 'dmchamp_unverified';
		}
		if ( empty( $lead['wa_opt_in'] ) ) {
			$holds[] = 'wa_consent';
		}
		if ( ! empty( $lead['phone'] ) && empty( $lead['wa_opt_in'] ) ) {
			$holds[] = 'public_phone_is_not_wa_consent';
		}
		if ( empty( $lead['public_wa_link'] ) && empty( $lead['wa_opt_in'] ) ) {
			$holds[] = 'no_opted_in_wa';
		}
	}
	if ( 'sendfox_email' === $channel ) {
		if ( empty( $flags['sendfox_configured'] ) ) {
			$holds[] = 'sendfox_unverified';
		}
		if ( empty( $lead['email_opt_in'] ) ) {
			$holds[] = 'email_consent';
		}
		$list = bds_lf_enum( isset( $lead['sendfox_list'] ) ? $lead['sendfox_list'] : '', array( 'directory_news', 'directory_opt_in' ), '' );
		if ( '' === $list ) {
			$holds[] = 'sendfox_not_cold';
		}
		if ( ! empty( $flags['mix_sendfox_social_followup'] ) ) {
			$holds[] = 'sendfox_social_mix';
		}
	}
	$holds = array_values( array_unique( $holds ) );
	return array(
		'send'    => false === (bool) $holds,
		'holds'   => $holds,
		'channel' => $channel,
		'record'  => true,
	);
}

/**
 * Apply a consent or suppression event.
 *
 * @param array<string,mixed> $lead  Lead.
 * @param array<string,mixed> $event Event.
 * @return array<string,mixed>
 */
function bds_lf_consent_apply( $lead, $event ) {
	if ( ! is_array( $lead ) ) {
		$lead = array();
	}
	if ( ! is_array( $event ) ) {
		return array( 'ok' => false, 'holds' => array( 'body' ), 'lead' => $lead );
	}
	$unknown = bds_lf_unknown_fields( $event, bds_lf_consent_fields() );
	if ( $unknown ) {
		return array( 'ok' => false, 'holds' => array( 'unknown_fields' ), 'unknown' => $unknown, 'lead' => $lead );
	}
	$channel = bds_lf_enum( isset( $event['channel'] ) ? $event['channel'] : '', array( 'dmchamp_wa', 'sendfox_email', 'all' ), '' );
	$action  = bds_lf_enum( isset( $event['action'] ) ? $event['action'] : '', array( 'opt_in', 'unsub', 'decline', 'reply' ), '' );
	if ( '' === $channel || '' === $action ) {
		return array( 'ok' => false, 'holds' => array( 'channel_or_action' ), 'lead' => $lead );
	}
	if ( 'opt_in' === $action && 'dmchamp_wa' === $channel ) {
		$lead['wa_opt_in'] = true;
	}
	if ( 'opt_in' === $action && 'sendfox_email' === $channel ) {
		$lead['email_opt_in']  = true;
		$lead['sendfox_list']  = 'directory_opt_in';
	}
	if ( 'unsub' === $action ) {
		$lead['unsub']        = true;
		$lead['email_opt_in'] = false;
		$lead['wa_opt_in']    = ( 'sendfox_email' === $channel ) ? ! empty( $lead['wa_opt_in'] ) : false;
	}
	if ( 'decline' === $action ) {
		$lead['declined'] = true;
	}
	if ( 'reply' === $action ) {
		$lead['replied'] = true;
	}
	return array( 'ok' => true, 'holds' => array(), 'lead' => $lead, 'stop_outreach' => in_array( $action, array( 'unsub', 'decline', 'reply' ), true ) );
}

/**
 * Record outreach/reply/conversion. Does not send.
 *
 * @param array<string,mixed> $event Event.
 * @return array<string,mixed>
 */
function bds_lf_normalize_outreach_record( $event ) {
	if ( ! is_array( $event ) ) {
		return array( 'ok' => false, 'holds' => array( 'body' ) );
	}
	$unknown = bds_lf_unknown_fields( $event, bds_lf_outreach_record_fields() );
	if ( $unknown ) {
		return array( 'ok' => false, 'holds' => array( 'unknown_fields' ), 'unknown' => $unknown );
	}
	$channel = bds_lf_enum( isset( $event['channel'] ) ? $event['channel'] : '', array( 'dmchamp_wa', 'sendfox_email', 'directory_claim', 'manual' ), '' );
	$outcome = bds_lf_enum( isset( $event['outcome'] ) ? $event['outcome'] : '', array( 'queued', 'recorded', 'replied', 'converted', 'declined', 'unsub', 'failed' ), '' );
	if ( '' === $channel || '' === $outcome ) {
		return array( 'ok' => false, 'holds' => array( 'channel_or_outcome' ) );
	}
	return array(
		'ok'              => true,
		'holds'           => array(),
		'send'            => false,
		'request_id'      => bds_lf_text( isset( $event['request_id'] ) ? $event['request_id'] : '', 120 ),
		'idempotency_key' => bds_lf_text( isset( $event['idempotency_key'] ) ? $event['idempotency_key'] : '', 120 ),
		'lead_id'         => sanitize_key( isset( $event['lead_id'] ) ? $event['lead_id'] : '' ),
		'channel'         => $channel,
		'outcome'         => $outcome,
		'provider_id'     => bds_lf_text( isset( $event['provider_id'] ) ? $event['provider_id'] : '', 80 ),
	);
}

/**
 * Volume gate. Discovery target 500/day. Outreach pilot defaults to 0.
 *
 * @param array<string,mixed> $campaign Campaign.
 * @param int                 $today    Count today.
 * @param string              $lane     discovery|outreach.
 * @return array<string,mixed>
 */
function bds_lf_volume_gate( $campaign, $today, $lane = 'discovery' ) {
	$today = max( 0, (int) $today );
	$lane  = bds_lf_enum( $lane, array( 'discovery', 'outreach' ), 'discovery' );
	$cap   = 'outreach' === $lane
		? ( isset( $campaign['outreach_cap'] ) ? (int) $campaign['outreach_cap'] : 0 )
		: ( isset( $campaign['volume'] ) ? (int) $campaign['volume'] : BDS_LF_DISCOVERY_CAP );
	if ( 'discovery' === $lane ) {
		$cap = max( 0, min( BDS_LF_DISCOVERY_CAP, $cap ) );
	} else {
		$cap = max( 0, min( 50, $cap ) );
	}
	return array(
		'allowed'   => $today < $cap,
		'cap'       => $cap,
		'today'     => $today,
		'remaining' => max( 0, $cap - $today ),
		'lane'      => $lane,
	);
}

/**
 * AI qualify is allowed only when spend-guard says paid OpenAI may run
 * AND the Lead Finder AI flag is on AND deterministic score is in the mid band.
 *
 * @param array<string,mixed> $flags Flags.
 * @param int                 $score Score.
 * @return array<string,mixed>
 */
function bds_lf_ai_qualify_allowed( $flags, $score ) {
	$score = (int) $score;
	$holds = array();
	if ( empty( $flags['lead_finder_ai_enabled'] ) ) {
		$holds[] = 'ai_flag_off';
	}
	if ( empty( $flags['openai_paid_may_run'] ) ) {
		$holds[] = 'openai_halted';
	}
	if ( $score < 40 || $score >= 85 ) {
		$holds[] = 'deterministic_sufficient';
	}
	return array(
		'allowed' => ! $holds,
		'holds'   => $holds,
		'score'   => $score,
	);
}

/**
 * Funnel stats from bounded counters. No invented revenue.
 *
 * @param array<string,int> $counts Counts.
 * @return array<string,mixed>
 */
function bds_lf_funnel( $counts ) {
	$n = static function ( $key ) use ( $counts ) {
		return isset( $counts[ $key ] ) ? max( 0, (int) $counts[ $key ] ) : 0;
	};
	$discovered = $n( 'discovered' );
	$qualified  = $n( 'qualified' );
	$eligible   = $n( 'eligible' );
	$sent       = $n( 'sent' );
	$replied    = $n( 'replied' );
	$converted  = $n( 'converted' );
	$spend      = $n( 'spend_minor' );
	$cpl        = ( $discovered > 0 && $spend > 0 ) ? (int) round( $spend / $discovered ) : 0;
	$cpa        = ( $converted > 0 && $spend > 0 ) ? (int) round( $spend / $converted ) : 0;
	return array(
		'discovered' => $discovered,
		'qualified'  => $qualified,
		'eligible'   => $eligible,
		'sent'       => $sent,
		'replied'    => $replied,
		'converted'  => $converted,
		'spend_minor'=> $spend,
		'cpl_minor'  => $cpl,
		'cpa_minor'  => $cpa,
		'note'       => 'Counters are observed. Prices come from the live catalog. Outreach send stays off until T Dash approves.',
	);
}

/**
 * Status DTO. No secrets.
 *
 * @param array<string,mixed> $state State.
 * @return array<string,mixed>
 */
function bds_lf_status_dto( $state ) {
	return array(
		'plugin'                 => '1.0.0',
		'core'                   => BDS_LF_CORE_VERSION,
		'hmac_configured'        => ! empty( $state['hmac_configured'] ),
		'outreach_enabled'       => ! empty( $state['outreach_enabled'] ),
		'production_outreach'    => ! empty( $state['production_outreach'] ),
		'emergency_stop'         => ! empty( $state['emergency_stop'] ),
		'ai_qualify'             => ! empty( $state['ai_qualify'] ),
		'dmchamp_configured'     => ! empty( $state['dmchamp_configured'] ),
		'sendfox_configured'     => ! empty( $state['sendfox_configured'] ),
		'catalog_live'           => ! empty( $state['catalog_live'] ),
		'discovery_cap'          => BDS_LF_DISCOVERY_CAP,
		'send'                   => false,
		'publish'                => false,
		'promote'                => false,
		'note'                   => 'Fail-closed HMAC. Live catalog prices only. No production outreach until T Dash approves.',
	);
}
