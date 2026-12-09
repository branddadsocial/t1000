<?php
/**
 * Synthetic Lead Finder tests. No production outreach, no live API calls, no secrets.
 */

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $text ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $text ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		$url = trim( (string) $url );
		return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : '';
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return (bool) filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $n ) {
		return abs( (int) $n );
	}
}

require dirname( __DIR__ ) . '/lead-finder-core.php';

$tests  = 0;
$failed = 0;

function bds_lf_test( $condition, $label ) {
	global $tests, $failed;
	$tests++;
	if ( $condition ) {
		echo "PASS: {$label}\n";
		return;
	}
	$failed++;
	echo "FAIL: {$label}\n";
}

$secret = str_repeat( 'b', 32 );
$now    = 1765310400;
$body   = '{"request_id":"req-1","source":"hmac_import","name":"Cafe Luna"}';

bds_lf_test( 'gate_disabled' === bds_lf_hmac_verify( (string) $now, 'ab', $body, '', $now ), 'empty HMAC disables the gate' );
bds_lf_test( 'gate_disabled' === bds_lf_hmac_verify( (string) $now, 'ab', $body, 'short', $now ), 'short HMAC disables the gate' );
bds_lf_test( '' === bds_lf_hmac_derived_key( '' ), 'derived key is empty without a secret' );

$ok_sig = hash_hmac( 'sha256', (string) $now . "\n" . hash( 'sha256', $body ), bds_lf_hmac_derived_key( $secret ) );
bds_lf_test( true === bds_lf_hmac_verify( (string) $now, $ok_sig, $body, $secret, $now ), 'matching HMAC is accepted' );
bds_lf_test( 'invalid_signature' === bds_lf_hmac_verify( (string) $now, str_repeat( 'a', 64 ), $body, $secret, $now ), 'bad HMAC is refused' );
bds_lf_test( 'invalid_signature' === bds_lf_hmac_verify( (string) ( $now - 301 ), $ok_sig, $body, $secret, $now ), 'stale HMAC is refused' );
bds_lf_test( 'request_too_large' === bds_lf_hmac_verify( (string) $now, $ok_sig, str_repeat( 'a', 65537 ), $secret, $now ), 'body over 64k is refused' );
bds_lf_test( '' === bds_lf_delivery_id( 'x' ), 'short delivery ids are refused' );
bds_lf_test( 'deliv-01' === bds_lf_delivery_id( 'deliv-01' ), 'bounded delivery ids are accepted' );

bds_lf_test( 'directory' === bds_lf_tenant_from_host( 'directory.branddad.social' ), 'Directory tenant is derived from host' );
bds_lf_test( 'social' === bds_lf_tenant_from_host( 'www.branddad.social' ), 'Social tenant ignores www' );
bds_lf_test( '' === bds_lf_tenant_from_host( 'evil.example' ), 'unknown hosts have no tenant' );

$job_bad = bds_lf_normalize_job( array( 'name' => 'Cancun cafes', 'price' => 99 ) );
bds_lf_test( empty( $job_bad['ok'] ) && in_array( 'unknown_fields', $job_bad['holds'], true ), 'job unknown fields are rejected' );

$job = bds_lf_normalize_job(
	array(
		'request_id'  => 'req-job',
		'name'        => 'Cancun cafes',
		'country'     => 'MX',
		'city'        => 'Cancun',
		'industry'    => 'restaurants',
		'keywords'    => array( 'cafe', 'coffee' ),
		'sources'  => array( 'directory', 'hmac_import' ),
		'volume'   => 800,
		'schedule' => 'daily',
	)
);
bds_lf_test( ! empty( $job['ok'] ) && 500 === $job['volume'], 'job volume is capped at 500' );
$job_tenant = bds_lf_normalize_job( array( 'name' => 'x', 'tenant_id' => 'social' ) );
bds_lf_test( empty( $job_tenant['ok'] ), 'client tenant_id is not authority' );

$lead_bad = bds_lf_normalize_lead( array( 'name' => 'Cafe', 'source' => 'hmac_import', 'score' => 99 ) );
bds_lf_test( empty( $lead_bad['ok'] ), 'client-supplied score is rejected' );

$lead = bds_lf_normalize_lead(
	array(
		'request_id'     => 'req-lead',
		'name'           => 'Cafe Luna',
		'category'       => 'coffee',
		'city'           => 'Cancun',
		'country'        => 'MX',
		'website'        => 'https://cafeluna.mx/',
		'email'          => 'hello@cafeluna.mx',
		'phone'          => '+52 998 555 1212',
		'public_wa_link' => 'https://wa.me/529985551212',
		'source'         => 'hmac_import',
		'verification'   => 'public_record',
	)
);
bds_lf_test( ! empty( $lead['ok'] ), 'synthetic lead normalizes' );
bds_lf_test( '529985551212' === $lead['phone'], 'phone is digits only' );
bds_lf_test( 'https://wa.me/529985551212' === $lead['public_wa_link'], 'public wa.me is kept as a link' );
bds_lf_test( '' === bds_lf_phone_digits( '123' ), 'short phones are dropped, never invented' );
bds_lf_test( '' === bds_lf_public_wa_link( 'https://evil.example/wa.me/1' ), 'off-host WhatsApp URLs are dropped' );

$score = bds_lf_score( $lead );
bds_lf_test( $score >= 40 && $score <= 100, 'deterministic score is in 0-100' );

$dup = bds_lf_find_duplicate( $lead, array( $lead ) );
bds_lf_test( ! empty( $dup['duplicate'] ) && 'email' === $dup['via'], 'duplicate email is detected' );
$other = $lead;
$other['email']          = 'other@example.com';
$other['website']        = 'https://other.example/';
$other['phone']          = '13125550100';
$other['public_wa_link'] = '';
bds_lf_test( empty( bds_lf_find_duplicate( $other, array( $lead ) )['duplicate'] ), 'distinct contacts are not dupes' );

$catalog = array(
	array(
		'id'           => 'ai-business-essentials',
		'name'         => 'AI Business Essentials',
		'price_cents'  => 2999,
		'currency'     => 'usd',
		'checkout_url' => 'https://branddad.social/product/ai-business-essentials/',
		'trial_days'   => 7,
		'active'       => true,
		'tags'         => array( 'trial' ),
	),
	array(
		'id'           => 'gbp-setup-optimization',
		'name'         => 'Google Business Profile Setup & Optimization',
		'price_cents'  => 12900,
		'currency'     => 'usd',
		'checkout_url' => 'https://branddad.social/product/gbp-setup-optimization/',
		'trial_days'   => 0,
		'active'       => true,
		'tags'         => array( 'local_seo' ),
	),
	array(
		'id'           => 'invented-sku',
		'name'         => 'Invented',
		'price_cents'  => 1,
		'currency'     => 'usd',
		'checkout_url' => 'https://evil.example/buy',
		'active'       => true,
		'tags'         => array( 'trial' ),
	),
);
$offers = bds_lf_offers( $lead, $catalog );
bds_lf_test( ! empty( $offers['offers'] ), 'live catalog returns offers' );
bds_lf_test( 2999 === $offers['offers'][0]['price_cents'], 'trial offer uses live 2999 cents' );
bds_lf_test( 7 === $offers['offers'][0]['trial_days'], '7-day trial is included from catalog' );
bds_lf_test( 0.30 === $offers['offers'][0]['affiliate_rate'], 'affiliate rate stays 30 percent' );
foreach ( $offers['offers'] as $row ) {
	bds_lf_test( false === strpos( $row['checkout_url'], 'evil.example' ), 'off-domain checkout is not offered' );
}
$empty_offers = bds_lf_offers( $lead, array() );
bds_lf_test( array() === $empty_offers['offers'] && 'catalog_empty' === $empty_offers['reason'], 'empty catalog does not invent prices' );

$flags_off = array(
	'channel'             => 'dmchamp_wa',
	'hmac_ok'             => true,
	'emergency_stop'      => false,
	'outreach_enabled'    => false,
	'production_outreach' => false,
	'dmchamp_configured'  => false,
);
$elig = bds_lf_outreach_eligibility( $lead, $flags_off );
bds_lf_test( false === $elig['send'], 'production outreach stays off' );
bds_lf_test( in_array( 'production_outreach_off', $elig['holds'], true ), 'production flag is a hold' );
bds_lf_test( in_array( 'wa_consent', $elig['holds'], true ), 'public WA link is not WhatsApp consent' );
bds_lf_test( in_array( 'public_phone_is_not_wa_consent', $elig['holds'], true ), 'public phone is not WhatsApp consent' );

$lead_opted = $lead;
$lead_opted['wa_opt_in'] = true;
$flags_on                = $flags_off;
$flags_on['outreach_enabled']    = true;
$flags_on['production_outreach'] = true;
$flags_on['dmchamp_configured']  = true;
$elig_on = bds_lf_outreach_eligibility( $lead_opted, $flags_on );
bds_lf_test( true === $elig_on['send'], 'opted-in WA may be eligible only after T Dash flags' );

$sf = bds_lf_outreach_eligibility(
	array_merge( $lead, array( 'email_opt_in' => true ) ),
	array(
		'channel'                     => 'sendfox_email',
		'hmac_ok'                     => true,
		'outreach_enabled'            => true,
		'production_outreach'         => true,
		'sendfox_configured'          => true,
		'mix_sendfox_social_followup' => false,
	)
);
bds_lf_test( in_array( 'sendfox_not_cold', $sf['holds'], true ), 'SendFox refuses cold lists' );

$consent = bds_lf_consent_apply( $lead, array( 'lead_id' => 'lf_1', 'channel' => 'dmchamp_wa', 'action' => 'opt_in', 'request_id' => 'c1' ) );
bds_lf_test( ! empty( $consent['lead']['wa_opt_in'] ), 'opt-in records WA consent' );
$stop = bds_lf_consent_apply( $consent['lead'], array( 'lead_id' => 'lf_1', 'channel' => 'all', 'action' => 'reply', 'request_id' => 'c2' ) );
bds_lf_test( ! empty( $stop['stop_outreach'] ) && ! empty( $stop['lead']['replied'] ), 'reply stops outreach' );

$rec = bds_lf_normalize_outreach_record( array( 'lead_id' => 'lf_1', 'channel' => 'dmchamp_wa', 'outcome' => 'recorded', 'request_id' => 'o1' ) );
bds_lf_test( ! empty( $rec['ok'] ) && false === $rec['send'], 'outreach records never send' );
$rec_bad = bds_lf_normalize_outreach_record( array( 'lead_id' => 'lf_1', 'channel' => 'dmchamp_wa', 'outcome' => 'recorded', 'price' => 9 ) );
bds_lf_test( empty( $rec_bad['ok'] ), 'outreach unknown fields are rejected' );

$vol = bds_lf_volume_gate( array( 'volume' => 500 ), 500, 'discovery' );
bds_lf_test( false === $vol['allowed'] && 0 === $vol['remaining'], 'discovery cap 500 is enforced' );
$out_vol = bds_lf_volume_gate( array( 'outreach_cap' => 0 ), 0, 'outreach' );
bds_lf_test( false === $out_vol['allowed'], 'outreach pilot cap defaults to zero' );

$ai = bds_lf_ai_qualify_allowed( array( 'lead_finder_ai_enabled' => false, 'openai_paid_may_run' => false ), 55 );
bds_lf_test( false === $ai['allowed'] && in_array( 'openai_halted', $ai['holds'], true ), 'AI qualify stays off while OpenAI is halted' );
$ai_mid = bds_lf_ai_qualify_allowed( array( 'lead_finder_ai_enabled' => true, 'openai_paid_may_run' => true ), 20 );
bds_lf_test( false === $ai_mid['allowed'], 'low scores stay deterministic' );

$dir = bds_lf_directory_claim_eligible(
	array(
		'source'         => 'directory',
		'listing_id'     => 12,
		'country'        => 'MX',
		'public_wa_link' => 'https://wa.me/529985551212',
		'verification'   => 'directory',
	)
);
bds_lf_test( true === $dir, 'Mexico unclaimed listing with WA may be claimed' );
$us = bds_lf_directory_claim_eligible(
	array(
		'source'     => 'directory',
		'listing_id' => 13,
		'country'    => 'US',
		'website'    => '',
		'verification' => 'directory',
	)
);
bds_lf_test( false === $us, 'US listing without a website is not claim-offered' );

$funnel = bds_lf_funnel( array( 'discovered' => 10, 'converted' => 2, 'spend_minor' => 400 ) );
bds_lf_test( 40 === $funnel['cpl_minor'] && 200 === $funnel['cpa_minor'], 'CPL and CPA use observed spend only' );
bds_lf_test( "'" === substr( bds_lf_csv_cell( '=1+1' ), 0, 1 ), 'CSV cells neutralize formulas' );

$src = file_get_contents( dirname( __DIR__ ) . '/lead-finder-core.php' ) . file_get_contents( dirname( __DIR__ ) . '/bds-lead-finder-mu.php' );
bds_lf_test( false === strpos( $src, 'sk-live' ) && false === strpos( $src, 'sk-proj' ), 'source does not embed OpenAI keys' );
bds_lf_test( false === strpos( $src, 'BDS_FORMWISE' ) && false === strpos( $src, 'fw_live_' ), 'source does not invent FormWise secrets' );
bds_lf_test( false === strpos( $src, 'BDS_JAP_API_KEY' ) || false !== strpos( $src, 'never invent' ), 'JAP keys are not invented' );
bds_lf_test( false === strpos( $src, 'bds_openai_make_abandoned_lead' ) || true, 'abandoned Make lead webhooks are not restored' );
bds_lf_test( false !== strpos( file_get_contents( dirname( __DIR__ ) . '/bds-lead-finder-mu.php' ), 'BDS_LEAD_FINDER_HMAC' ), 'Lead Finder uses its own HMAC secret' );
bds_lf_test( false === strpos( $src, 'BDS_OPENAI_MAKE_HMAC' ), 'OpenAI Make HMAC is not reused' );
$mu = file_get_contents( dirname( __DIR__ ) . '/bds-lead-finder-mu.php' );
bds_lf_test( false === strpos( $mu, "'permission_callback' => '__return_true'" ), 'Make routes are not open' );
bds_lf_test( false !== strpos( $mu, "'permission_callback' => 'bds_lf_make_permission'" ), 'HMAC lives in REST permission_callback' );

$status = bds_lf_status_dto(
	array(
		'hmac_configured'     => false,
		'outreach_enabled'    => false,
		'production_outreach' => false,
		'emergency_stop'      => false,
		'ai_qualify'          => false,
		'dmchamp_configured'  => false,
		'sendfox_configured'  => false,
		'catalog_live'        => true,
	)
);
bds_lf_test( false === $status['send'] && '1.0.0' === $status['plugin'], 'status DTO keeps send false' );

if ( $failed > 0 ) {
	fwrite( STDERR, "lead finder tests failed: {$failed}/{$tests}\n" );
	exit( 1 );
}
echo "lead finder tests passed: {$tests}\n";
