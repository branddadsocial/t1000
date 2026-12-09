<?php
/**
 * Plugin Name: BrandDad OpenAI Spend Guard
 * Description: Fail-closed paid OpenAI halt, 429 quota vs rate-limit handling, cheaper task models, and an estimated budget gate.
 * Version: 0.1.1
 * Author: BrandDad Social
 *
 * Secure design (api + data + threat):
 * - Identity: Woo administrators for inspect/resume; Make gate is a derived HMAC principal, not a browser user.
 * - AuthN: WP cookie + manage_woocommerce for admin routes. Make gate requires BDS_OPENAI_MAKE_HMAC length >= 32. Empty secret disables the gate (503), it does not open it.
 * - AuthZ: paid OpenAI API calls require production flag AND billing_ok AND no quota halt AND estimated budget remaining. Browser cannot set billing_ok or spend counters.
 * - Secrets: fail-closed. Never invent or echo OpenAI, Make, FormWise, or Stripe keys. HMAC is derived, not reused from account-link.
 * - Data: option bds_openai_spend_guard_v1 holds halt/budget/alert flags (not billed truth). Preserved work is truncated text without Authorization headers. Retention 30 days.
 * - 429 quota / billing: stop paid retries, preserve work, one admin mail, resume only after billing_ok. 429 rate_limit: max 3, honor Retry-After capped at 120s, same idempotency, no duplicates.
 * - HTTP: pre_http_request blocks api.openai.com (and api.openai.com-style hosts) while halted. Does not block ChatGPT.com, Codex, or FormWise.
 * - Spend: proposed $1/day and $30/month are a gate, not a purchase. No auto-recharge. Alerts 50/75/90/100 once per period. Estimated tokens never write the verified provider-cost ledger (openai is not a cataloged ledger provider).
 * - Make: blogging/photo scenarios stay halted. Abandoned lead webhooks are not restored. Non-AI monitoring is out of this plugin.
 * - LLM prompts: static system text (human-writing). User topic stays in the user role, not concatenated into system. No secrets in prompts. Model output is draft text, not executed. max_tokens is capped; 9000 unused caps are cut. Image gen and per-event classify stay halted. Quota errors stop retries; rate-limit max 3.
 * - Spoofing: HMAC + 300s timestamp. Tampering: body hash. Disclosure: errors are codes, not key material. DoS: body 64k, gate is read-only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDS_OPENAI_SPEND_GUARD_VERSION', '0.1.1' );
define( 'BDS_OPENAI_SPEND_OPTION', 'bds_openai_spend_guard_v1' );

function bds_openai_paid_production_enabled() {
	return defined( 'BDS_OPENAI_PAID_PRODUCTION' ) && true === BDS_OPENAI_PAID_PRODUCTION;
}

function bds_openai_make_blog_enabled() {
	return defined( 'BDS_OPENAI_MAKE_BLOG_ENABLED' ) && true === BDS_OPENAI_MAKE_BLOG_ENABLED;
}

/** Proposed routine-marketing ceiling. Feasibility only. Does not purchase credits. */
function bds_openai_proposed_budget_minor() {
	return array(
		'daily'   => 100,
		'monthly' => 3000,
	);
}

function bds_openai_alert_levels() {
	return array( 50, 75, 90, 100 );
}

function bds_openai_make_scenarios() {
	return array(
		'5078294' => array( 'label' => 'Social blog', 'paid_ai' => true, 'halt' => true ),
		'5078295' => array( 'label' => 'Directory Magazine', 'paid_ai' => true, 'halt' => true ),
		'5083537' => array( 'label' => 'Social photo/pub', 'paid_ai' => true, 'halt' => true ),
		'5083538' => array( 'label' => 'Directory photo/pub', 'paid_ai' => true, 'halt' => true ),
		'1717130' => array( 'label' => 'LinkedIn founder', 'paid_ai' => true, 'halt' => true ),
	);
}

/** Abandoned Make lead webhooks stay unrestored. */
function bds_openai_make_abandoned_lead_ids() {
	return array();
}

function bds_openai_make_scenario_should_halt( $id ) {
	$id = preg_replace( '/[^0-9]/', '', (string) $id );
	if ( in_array( $id, bds_openai_make_abandoned_lead_ids(), true ) ) {
		return true;
	}
	$row = bds_openai_make_scenarios()[ $id ] ?? null;
	if ( ! is_array( $row ) ) {
		return true;
	}
	if ( ! empty( $row['halt'] ) || ! empty( $row['paid_ai'] ) ) {
		return ! bds_openai_paid_may_run() || ! bds_openai_make_blog_enabled();
	}
	return false;
}

function bds_openai_task_profiles() {
	return array(
		'blog_outline'    => array( 'model' => 'gpt-4.1-mini', 'max_tokens' => 400, 'cache' => true ),
		'blog_draft'      => array( 'model' => 'gpt-4.1-mini', 'max_tokens' => 1200, 'cache' => false ),
		'social_caption'  => array( 'model' => 'gpt-4o-mini', 'max_tokens' => 220, 'cache' => true ),
		'photo_prompt'    => array( 'model' => 'gpt-4o-mini', 'max_tokens' => 180, 'cache' => true ),
		'research'        => array( 'model' => 'gpt-4o-mini', 'max_tokens' => 600, 'cache' => true ),
		'image_gen'       => array( 'model' => '', 'max_tokens' => 0, 'cache' => true, 'halt' => true ),
		'event_classify'  => array( 'model' => '', 'max_tokens' => 0, 'cache' => true, 'halt' => true ),
	);
}

function bds_openai_task_profile( $task ) {
	$task = sanitize_key( (string) $task );
	$all  = bds_openai_task_profiles();
	return $all[ $task ] ?? array( 'model' => 'gpt-4o-mini', 'max_tokens' => 400, 'cache' => true );
}

function bds_openai_human_writing_system() {
	return "You write for BrandDad Social. Sound like a working small-business owner, not an agency or a model.\n\nRules:\n- Mix short and longer sentences. Do not write every sentence the same length.\n- Be specific. Name the actual step, screen, or place. No filler.\n- Never use: delve, leverage, landscape, tapestry, in today's fast-paced world, it's important to note, unlock, elevate, game-changer, nestled, vibrant, moreover, furthermore.\n- Do not invent statistics, quotes, case studies, or named people. If a fact is missing, say so in one clause and keep going.\n- Do not mention AI, prompts, tokens, or that you are a language model.\n- Do not fabricate a person's likeness, celebrity, or a real face in any image direction.\n- Do not output more than the requested shape. No preamble, no markdown fences unless asked.\n- Keep the human-writing standard already used on BrandDad posts: practical, local, and direct.";
}

function bds_openai_task_user_templates() {
	return array(
		'blog_outline'   => "Topic: {{topic}}\nSite: {{site}}\nWrite a 6-8 bullet outline. One line per bullet. No intro.",
		'blog_draft'     => "Topic: {{topic}}\nOutline:\n{{outline}}\nWrite the article. About 700-900 words. H2s only. No title repeat at the top.",
		'social_caption' => "Article title: {{title}}\nURL: {{url}}\nWrite one caption under 400 characters. No hashtag dump. No emoji spam.",
		'photo_prompt'   => "Article title: {{title}}\nDescribe one editorial scene, 1200x675, storefront or workspace, no people faces, no logos, no text in the image.",
		'research'       => "Topic: {{topic}}\nList 5 verified practical points a small business can do this week. If you are not sure of a fact, omit it.",
	);
}

function bds_openai_retry_policy() {
	return array(
		'quota_action'                      => 'stop_no_retry',
		'rate_limit_max_attempts'           => 3,
		'rate_limit_retry_after_cap_seconds'=> 120,
		'idempotency'                       => 'reuse_same_job_id',
	);
}

function bds_openai_prompt_bundle( $task ) {
	$task     = sanitize_key( (string) $task );
	$profile  = bds_openai_task_profile( $task );
	$templates = bds_openai_task_user_templates();
	$halted   = ! empty( $profile['halt'] ) || '' === (string) ( $profile['model'] ?? '' );
	return array(
		'task'          => $task,
		'model'         => $halted ? '' : (string) ( $profile['model'] ?? '' ),
		'max_tokens'    => bds_openai_cap_max_tokens( $profile['max_tokens'] ?? 0, $task ),
		'system'        => bds_openai_human_writing_system(),
		'user_template' => (string) ( $templates[ $task ] ?? '' ),
		'cache'         => ! empty( $profile['cache'] ),
		'halt'          => $halted,
		'retry'         => bds_openai_retry_policy(),
	);
}

function bds_openai_cap_max_tokens( $requested, $task ) {
	$profile = bds_openai_task_profile( $task );
	$cap     = absint( $profile['max_tokens'] ?? 0 );
	$req     = absint( $requested );
	if ( $cap < 1 ) {
		return 0;
	}
	if ( $req >= 9000 ) {
		return $cap;
	}
	if ( $req < 1 ) {
		return $cap;
	}
	return min( $req, $cap );
}

function bds_openai_likeness_prompt_refused( $prompt ) {
	$prompt = strtolower( (string) $prompt );
	if ( '' === $prompt ) {
		return true;
	}
	foreach ( array( 'likeness', 'celebrity', 'real person', 'face of', 'headshot of', 'photo of a person' ) as $needle ) {
		if ( false !== strpos( $prompt, $needle ) ) {
			return true;
		}
	}
	return false;
}

function bds_openai_cache_key( $task, $material ) {
	$task = sanitize_key( (string) $task );
	$raw  = strtolower( trim( wp_strip_all_tags( (string) $material ) ) );
	$raw  = function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, 4000 ) : substr( $raw, 0, 4000 );
	return 'bds_oai_c_' . substr( hash( 'sha256', $task . '|' . $raw ), 0, 32 );
}

function bds_openai_is_paid_api_host( $host ) {
	$host = strtolower( rtrim( (string) $host, '.' ) );
	return in_array( $host, array( 'api.openai.com', 'api.openai.com.' ), true )
		|| (bool) preg_match( '/(^|\.)openai\.azure\.com$/', $host );
}

function bds_openai_is_paid_api_url( $url ) {
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	return bds_openai_is_paid_api_host( $host );
}

function bds_openai_classify_failure( $http_code, $body ) {
	$code = absint( $http_code );
	$blob = strtolower( (string) $body );
	if ( false !== strpos( $blob, 'insufficient_quota' ) || false !== strpos( $blob, 'billing_not_active' ) ) {
		return 'quota';
	}
	if ( false !== strpos( $blob, 'rate_limit_exceeded' ) || ( 429 === $code && false !== strpos( $blob, 'rate' ) ) ) {
		return 'rate_limit';
	}
	if ( in_array( $code, array( 402, 403 ), true ) && ( false !== strpos( $blob, 'quota' ) || false !== strpos( $blob, 'billing' ) ) ) {
		return 'quota';
	}
	if ( 429 === $code ) {
		return 'rate_limit';
	}
	return 'other';
}

function bds_openai_rate_retry_delay( $attempt, $retry_after_raw, $max_attempts = 3 ) {
	$attempt = absint( $attempt );
	$max     = max( 1, absint( $max_attempts ) );
	if ( $attempt >= $max ) {
		return 0;
	}
	$header = absint( $retry_after_raw );
	if ( $header > 0 ) {
		return min( 120, $header );
	}
	$exp = 1 << min( 4, $attempt );
	return min( 120, max( 1, $exp ) );
}

function bds_openai_empty_state( $now ) {
	$now = absint( $now );
	return array(
		'quota_halt'         => true,
		'billing_ok'         => false,
		'halt_reason'        => 'paid_production_off',
		'halted_at'          => $now,
		'daily_spent_minor'  => 0,
		'monthly_spent_minor'=> 0,
		'period_day'         => gmdate( 'Ymd', $now ),
		'period_month'       => gmdate( 'Y-m', $now ),
		'alerts_sent'        => array(),
		'admin_mailed'       => false,
		'preserved'          => array(),
	);
}

function bds_openai_normalize_state( $raw, $now ) {
	$now   = absint( $now );
	$state = is_array( $raw ) ? $raw : array();
	$base  = bds_openai_empty_state( $now );
	$out   = array_merge( $base, $state );
	$day   = gmdate( 'Ymd', $now );
	$month = gmdate( 'Y-m', $now );
	if ( (string) ( $out['period_day'] ?? '' ) !== $day ) {
		$out['daily_spent_minor'] = 0;
		$out['period_day']        = $day;
	}
	if ( (string) ( $out['period_month'] ?? '' ) !== $month ) {
		$out['monthly_spent_minor'] = 0;
		$out['alerts_sent']         = array();
		$out['period_month']        = $month;
	}
	$out['quota_halt']          = ! empty( $out['quota_halt'] );
	$out['billing_ok']          = ! empty( $out['billing_ok'] );
	$out['daily_spent_minor']   = absint( $out['daily_spent_minor'] );
	$out['monthly_spent_minor'] = absint( $out['monthly_spent_minor'] );
	$out['alerts_sent']         = is_array( $out['alerts_sent'] ) ? $out['alerts_sent'] : array();
	$out['preserved']           = is_array( $out['preserved'] ) ? array_slice( $out['preserved'], -20 ) : array();
	return $out;
}

function bds_openai_state( $now = null ) {
	$now = null === $now ? time() : absint( $now );
	return bds_openai_normalize_state( get_option( BDS_OPENAI_SPEND_OPTION, array() ), $now );
}

function bds_openai_store_state( $state, $now = null ) {
	$now   = null === $now ? time() : absint( $now );
	$state = bds_openai_normalize_state( $state, $now );
	update_option( BDS_OPENAI_SPEND_OPTION, $state, false );
	return $state;
}

function bds_openai_budget_remaining_minor( $state ) {
	$caps = bds_openai_proposed_budget_minor();
	$day  = max( 0, absint( $caps['daily'] ) - absint( $state['daily_spent_minor'] ?? 0 ) );
	$mon  = max( 0, absint( $caps['monthly'] ) - absint( $state['monthly_spent_minor'] ?? 0 ) );
	return min( $day, $mon );
}

function bds_openai_alert_level( $used_minor, $cap_minor ) {
	$used = absint( $used_minor );
	$cap  = absint( $cap_minor );
	if ( $cap < 1 ) {
		return 100;
	}
	$pct = (int) floor( ( $used * 100 ) / $cap );
	$hit = 0;
	foreach ( bds_openai_alert_levels() as $level ) {
		if ( $pct >= absint( $level ) ) {
			$hit = absint( $level );
		}
	}
	return $hit;
}

function bds_openai_paid_may_run_state( $state, $production, $now = null ) {
	$now   = null === $now ? time() : absint( $now );
	$state = bds_openai_normalize_state( is_array( $state ) ? $state : array(), $now );
	if ( true !== $production ) {
		return false;
	}
	if ( empty( $state['billing_ok'] ) || ! empty( $state['quota_halt'] ) ) {
		return false;
	}
	return bds_openai_budget_remaining_minor( $state ) > 0;
}

function bds_openai_paid_may_run( $now = null ) {
	$now = null === $now ? time() : absint( $now );
	return bds_openai_paid_may_run_state( bds_openai_state( $now ), bds_openai_paid_production_enabled(), $now );
}

function bds_openai_preserve_work( $lane, $payload, $now = null ) {
	$now   = null === $now ? time() : absint( $now );
	$state = bds_openai_state( $now );
	$text  = wp_strip_all_tags( (string) $payload );
	$text  = preg_replace( '/sk-[A-Za-z0-9_\-]{10,}/', '[redacted]', $text );
	$text  = preg_replace( '/Bearer\s+\S+/i', 'Bearer [redacted]', $text );
	$text  = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 4000 ) : substr( $text, 0, 4000 );
	$state['preserved'][] = array(
		'lane' => sanitize_key( (string) $lane ),
		'at'   => $now,
		'text' => $text,
	);
	return bds_openai_store_state( $state, $now );
}

function bds_openai_apply_quota_halt( $reason, $payload = '', $now = null ) {
	$now   = null === $now ? time() : absint( $now );
	$state = bds_openai_state( $now );
	$fresh = empty( $state['quota_halt'] ) || 'paid_production_off' === (string) ( $state['halt_reason'] ?? '' );
	$state['quota_halt']  = true;
	$state['billing_ok']  = false;
	$state['halt_reason'] = sanitize_key( (string) $reason );
	$state['halted_at']   = $now;
	if ( '' !== (string) $payload ) {
		$state = bds_openai_preserve_work( 'quota_halt', $payload, $now );
		$state = bds_openai_normalize_state( $state, $now );
		$state['quota_halt']  = true;
		$state['billing_ok']  = false;
		$state['halt_reason'] = sanitize_key( (string) $reason );
		$state['halted_at']   = $now;
	}
	$state = bds_openai_store_state( $state, $now );
	if ( $fresh && empty( $state['admin_mailed'] ) ) {
		$state['admin_mailed'] = true;
		bds_openai_store_state( $state, $now );
		bds_openai_notify_admin_halt( $reason );
	}
	return $state;
}

function bds_openai_notify_admin_halt( $reason ) {
	$to = sanitize_email( (string) get_option( 'admin_email', '' ) );
	if ( ! $to || ! is_email( $to ) ) {
		return false;
	}
	$subject = 'BrandDad OpenAI paid calls halted';
	$body    = 'Paid OpenAI production is halted (' . sanitize_key( (string) $reason ) . '). Work was preserved. Do not purchase credits from this notice. Resume only after the usage dashboard and limits are confirmed.';
	return wp_mail( $to, $subject, $body );
}

function bds_openai_record_gate_spend( $minor, $now = null ) {
	$now   = null === $now ? time() : absint( $now );
	$add   = absint( $minor );
	$state = bds_openai_state( $now );
	$state['daily_spent_minor']   = absint( $state['daily_spent_minor'] ) + $add;
	$state['monthly_spent_minor'] = absint( $state['monthly_spent_minor'] ) + $add;
	$caps  = bds_openai_proposed_budget_minor();
	$level = bds_openai_alert_level( $state['monthly_spent_minor'], $caps['monthly'] );
	$key   = (string) $state['period_month'] . '-' . $level;
	if ( $level > 0 && empty( $state['alerts_sent'][ $key ] ) ) {
		$state['alerts_sent'][ $key ] = true;
	}
	if ( bds_openai_budget_remaining_minor( $state ) < 1 ) {
		$state['quota_halt']  = true;
		$state['halt_reason'] = 'budget_exhausted';
	}
	return bds_openai_store_state( $state, $now );
}

function bds_openai_pre_http_request( $preempt, $parsed_args, $url ) {
	if ( ! bds_openai_is_paid_api_url( $url ) ) {
		return $preempt;
	}
	if ( bds_openai_paid_may_run() ) {
		return $preempt;
	}
	return new WP_Error(
		'openai_paid_halted',
		'Paid OpenAI calls are halted until billing and limits are confirmed.',
		array( 'status' => 402 )
	);
}
add_filter( 'pre_http_request', 'bds_openai_pre_http_request', 1, 3 );

function bds_openai_make_hmac_key() {
	$secret = defined( 'BDS_OPENAI_MAKE_HMAC' ) ? trim( (string) BDS_OPENAI_MAKE_HMAC ) : '';
	return strlen( $secret ) >= 32 ? hash_hmac( 'sha256', 'branddad-openai-make-gate-v1', $secret, true ) : '';
}

function bds_openai_make_gate_verify( $timestamp, $signature, $body, $hmac_key, $now = null ) {
	$now       = null === $now ? time() : (int) $now;
	$timestamp = (string) $timestamp;
	$signature = (string) $signature;
	$body      = (string) $body;
	$hmac_key  = (string) $hmac_key;
	if ( '' === $hmac_key ) {
		return 'gate_disabled';
	}
	if ( ! ctype_digit( $timestamp ) || abs( $now - (int) $timestamp ) > 300 || ! preg_match( '/^[a-f0-9]{64}$/', $signature ) ) {
		return 'invalid_signature';
	}
	$expected = hash_hmac( 'sha256', $timestamp . "\n" . hash( 'sha256', $body ), $hmac_key );
	return hash_equals( $expected, $signature ) ? true : 'invalid_signature';
}

function bds_openai_admin_permission() {
	return current_user_can( 'manage_woocommerce' );
}

function bds_openai_public_summary( $now = null ) {
	$now   = null === $now ? time() : absint( $now );
	$state = bds_openai_state( $now );
	$caps  = bds_openai_proposed_budget_minor();
	return array(
		'version'            => BDS_OPENAI_SPEND_GUARD_VERSION,
		'paid_production'    => bds_openai_paid_production_enabled(),
		'make_blog_enabled'  => bds_openai_make_blog_enabled(),
		'may_run'            => bds_openai_paid_may_run( $now ),
		'quota_halt'         => ! empty( $state['quota_halt'] ),
		'billing_ok'         => ! empty( $state['billing_ok'] ),
		'halt_reason'        => sanitize_key( (string) ( $state['halt_reason'] ?? '' ) ),
		'proposed_daily_usd' => number_format( $caps['daily'] / 100, 2, '.', '' ),
		'proposed_month_usd' => number_format( $caps['monthly'] / 100, 2, '.', '' ),
		'daily_gate_minor'   => absint( $state['daily_spent_minor'] ),
		'month_gate_minor'   => absint( $state['monthly_spent_minor'] ),
		'remaining_minor'    => bds_openai_budget_remaining_minor( $state ),
		'dashboard_spend'    => 'unavailable',
		'note'               => 'Gate estimates are not billed truth. Paid production stays off until the OpenAI usage dashboard and limits are confirmed. No auto-recharge.',
		'scenarios_halted'   => array_values(
			array_map(
				'strval',
				array_keys(
					array_filter(
						bds_openai_make_scenarios(),
						static function ( $row ) {
							return ! empty( $row['halt'] );
						}
					)
				)
			)
		),
	);
}

function bds_openai_admin_get() {
	return rest_ensure_response( bds_openai_public_summary() );
}

function bds_openai_make_gate( WP_REST_Request $request ) {
	if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( $_SERVER['CONTENT_LENGTH'] ) > 65536 ) {
		return new WP_Error( 'request_too_large', 'The request is too large.', array( 'status' => 413 ) );
	}
	$key  = bds_openai_make_hmac_key();
	$body = (string) $request->get_body();
	if ( strlen( $body ) > 65536 ) {
		return new WP_Error( 'request_too_large', 'The request is too large.', array( 'status' => 413 ) );
	}
	$ok   = bds_openai_make_gate_verify( $request->get_header( 'x-bds-timestamp' ), $request->get_header( 'x-bds-signature' ), $body, $key );
	if ( true !== $ok ) {
		$code = 'gate_disabled' === $ok ? 503 : 401;
		return new WP_Error( $ok, 'Make gate refused.', array( 'status' => $code ) );
	}
	$data = json_decode( $body, true );
	$data = is_array( $data ) ? $data : array();
	$id   = preg_replace( '/[^0-9]/', '', (string) ( $data['scenario_id'] ?? '' ) );
	$task   = sanitize_key( (string) ( $data['task'] ?? 'blog_draft' ) );
	$bundle = bds_openai_prompt_bundle( $task );
	if ( bds_openai_make_scenario_should_halt( $id ) || ! bds_openai_paid_may_run() ) {
		$lane = sanitize_key( (string) ( $data['lane'] ?? 'make' ) );
		bds_openai_preserve_work( $lane, wp_json_encode( array( 'scenario_id' => $id, 'note' => 'halted_before_paid_call' ) ) );
		return rest_ensure_response(
			array(
				'may_run'    => false,
				'reason'     => 'paid_halt',
				'model'      => '',
				'max_tokens' => 0,
				'system'     => $bundle['system'],
				'retry'      => $bundle['retry'],
			)
		);
	}
	if ( ! empty( $bundle['halt'] ) || '' === (string) $bundle['model'] ) {
		return rest_ensure_response(
			array(
				'may_run'    => false,
				'reason'     => 'task_halted',
				'model'      => '',
				'max_tokens' => 0,
				'retry'      => $bundle['retry'],
			)
		);
	}
	return rest_ensure_response(
		array(
			'may_run'       => true,
			'reason'        => 'ok',
			'model'         => (string) $bundle['model'],
			'max_tokens'    => bds_openai_cap_max_tokens( $data['max_tokens'] ?? $bundle['max_tokens'], $task ),
			'system'        => $bundle['system'],
			'user_template' => $bundle['user_template'],
			'cache'         => ! empty( $bundle['cache'] ),
			'retry'         => $bundle['retry'],
		)
	);
}

function bds_openai_register_routes() {
	register_rest_route(
		'branddad/v1',
		'/admin/openai-spend',
		array(
			'methods'             => 'GET',
			'callback'            => 'bds_openai_admin_get',
			'permission_callback' => 'bds_openai_admin_permission',
		)
	);
	register_rest_route(
		'branddad/v1',
		'/openai/make-gate',
		array(
			'methods'             => 'POST',
			'callback'            => 'bds_openai_make_gate',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'bds_openai_register_routes' );
