<?php
/**
 * OpenAI spend guard stays halted without billing confirm. No keys, no credit purchase.
 */
define( 'ABSPATH', __DIR__ );

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code, $message = '', $data = array() ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_data() {
		return $this->data;
	}
}

class WP_REST_Request {
	public $headers = array();
	public $body    = '';
	public function get_header( $key ) {
		return $this->headers[ strtolower( (string) $key ) ] ?? '';
	}
	public function get_body() {
		return $this->body;
	}
}

$GLOBALS['bds_opts']        = array();
$GLOBALS['bds_mail_sends']  = 0;
$GLOBALS['bds_mail_bodies'] = array();

function add_action() {}
function add_filter() {}
function register_rest_route() {}
function rest_ensure_response( $v ) {
	return $v;
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function absint( $n ) {
	return abs( (int) $n );
}
function sanitize_key( $s ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) );
}
function sanitize_text_field( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function sanitize_email( $s ) {
	return filter_var( (string) $s, FILTER_SANITIZE_EMAIL );
}
function is_email( $s ) {
	return (bool) filter_var( (string) $s, FILTER_VALIDATE_EMAIL );
}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}
function wp_json_encode( $v ) {
	return json_encode( $v );
}
function current_user_can() {
	return false;
}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['bds_opts'] ) ? $GLOBALS['bds_opts'][ $key ] : $default;
}
function update_option( $key, $value, $autoload = false ) {
	$GLOBALS['bds_opts'][ $key ] = $value;
	return true;
}
function wp_mail( $to, $subject, $body ) {
	$GLOBALS['bds_mail_sends']++;
	$GLOBALS['bds_mail_bodies'][] = (string) $body;
	return true;
}

require dirname( __DIR__ ) . '/deploy/cursor/bds-000-openai-halt-mu.php';
require dirname( __DIR__ ) . '/deploy/cursor/backend/bds-openai-spend-guard-mu.php';

$failed = 0;
function oai_expect( $cond, $message ) {
	global $failed;
	if ( ! $cond ) {
		$failed++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

$halt_src  = file_get_contents( dirname( __DIR__ ) . '/deploy/cursor/bds-000-openai-halt-mu.php' );
$guard_src = file_get_contents( dirname( __DIR__ ) . '/deploy/cursor/backend/bds-openai-spend-guard-mu.php' );

oai_expect( '0.1.1' === BDS_OPENAI_SPEND_GUARD_VERSION, 'spend guard stamps 0.1.1' );
oai_expect( false === BDS_OPENAI_PAID_PRODUCTION, 'paid production stays off' );
oai_expect( false === BDS_OPENAI_MAKE_BLOG_ENABLED, 'Make blogging stays off' );
oai_expect( false === bds_openai_paid_production_enabled(), 'production helper is false' );
oai_expect( false === bds_openai_paid_may_run(), 'paid OpenAI may not run' );
oai_expect( false === strpos( $halt_src, 'sk-live' ) && false === strpos( $halt_src, 'sk-proj' ), 'halt flags do not hardcode a live secret' );
oai_expect( false === strpos( $guard_src, 'sk-live' ) && false === strpos( $guard_src, 'sk-proj' ) && false === strpos( $guard_src, 'sk-svcacct' ), 'guard source does not embed a live API key prefix' );
oai_expect( false === strpos( $halt_src, 'BDS_FORMWISE' ) && false === strpos( $halt_src, 'BDS_OPENAI_API_KEY' ), 'halt flags do not define provider keys' );

oai_expect( 'quota' === bds_openai_classify_failure( 429, '{"error":{"code":"insufficient_quota"}}' ), 'insufficient_quota is a billing halt' );
oai_expect( 'rate_limit' === bds_openai_classify_failure( 429, '{"error":{"code":"rate_limit_exceeded"}}' ), 'rate_limit_exceeded stays a bounded retry class' );
oai_expect( 'rate_limit' === bds_openai_classify_failure( 429, '' ), 'a bare 429 without a body is treated as rate limit' );
oai_expect( 2 === bds_openai_rate_retry_delay( 1, 0, 3 ), 'attempt 1 backs off 2s' );
oai_expect( 30 === bds_openai_rate_retry_delay( 0, 30, 3 ), 'Retry-After is honored' );
oai_expect( 120 === bds_openai_rate_retry_delay( 0, 999, 3 ), 'Retry-After is capped at 120s' );
oai_expect( 0 === bds_openai_rate_retry_delay( 3, 10, 3 ), 'retries stop at the max' );

oai_expect( true === bds_openai_make_scenario_should_halt( '5078294' ), 'Social blog scenario is halted' );
oai_expect( true === bds_openai_make_scenario_should_halt( '5078295' ), 'Directory Magazine scenario is halted' );
oai_expect( true === bds_openai_make_scenario_should_halt( '5083537' ), 'Social photo scenario is halted' );
oai_expect( true === bds_openai_make_scenario_should_halt( '5083538' ), 'Directory photo scenario is halted' );
oai_expect( true === bds_openai_make_scenario_should_halt( '1717130' ), 'LinkedIn founder scenario is halted' );
oai_expect( array() === bds_openai_make_abandoned_lead_ids(), 'abandoned Make lead webhooks are not restored' );
oai_expect( true === bds_openai_make_scenario_should_halt( '999' ), 'unknown scenarios fail closed' );

$blog = bds_openai_task_profile( 'blog_draft' );
oai_expect( 'gpt-4.1-mini' === $blog['model'], 'blog drafts use a cheaper mini model' );
oai_expect( 1200 === bds_openai_cap_max_tokens( 9000, 'blog_draft' ), 'unused 9000 output tokens are cut' );
oai_expect( 400 === bds_openai_cap_max_tokens( 0, 'blog_outline' ), 'missing token caps use the task default' );
oai_expect( 0 === bds_openai_cap_max_tokens( 9000, 'image_gen' ), 'image generation stays halted at 0 tokens' );
oai_expect( true === bds_openai_likeness_prompt_refused( 'a photorealistic face of a real person' ), 'fabricated likeness prompts are refused' );
oai_expect( false === bds_openai_likeness_prompt_refused( 'a red storefront awning at dusk' ), 'non-person image prompts are not refused by likeness' );

oai_expect( true === bds_openai_is_paid_api_url( 'https://api.openai.com/v1/chat/completions' ), 'api.openai.com is a paid API host' );
oai_expect( false === bds_openai_is_paid_api_url( 'https://platform.openai.com/usage' ), 'the usage dashboard is not treated as a paid API call' );
oai_expect( false === bds_openai_is_paid_api_url( 'https://builder.formwise.ai/api/v1/flows/x/run' ), 'FormWise is not blocked as OpenAI' );

$blocked = bds_openai_pre_http_request( false, array(), 'https://api.openai.com/v1/chat/completions' );
oai_expect( is_wp_error( $blocked ) && 'openai_paid_halted' === $blocked->get_error_code(), 'outbound OpenAI is blocked while halted' );
oai_expect( false === bds_openai_pre_http_request( false, array(), 'https://branddad.social/' ), 'non-OpenAI HTTP is not preempted' );

$now   = 1765310400;
$state = bds_openai_empty_state( $now );
oai_expect( false === bds_openai_paid_may_run_state( $state, false, $now ), 'production off cannot run' );
$state['billing_ok'] = true;
$state['quota_halt'] = false;
oai_expect( true === bds_openai_paid_may_run_state( $state, true, $now ), 'confirmed billing plus production may run' );
$state['monthly_spent_minor'] = 3000;
oai_expect( false === bds_openai_paid_may_run_state( $state, true, $now ), 'an exhausted monthly gate cannot run' );
oai_expect( 50 === bds_openai_alert_level( 1500, 3000 ), '50 percent triggers the 50 alert' );
oai_expect( 90 === bds_openai_alert_level( 2700, 3000 ), '90 percent triggers the 90 alert' );
oai_expect( 100 === bds_openai_alert_level( 3000, 3000 ), '100 percent triggers the 100 alert' );

$GLOBALS['bds_opts']['admin_email'] = 'owner@branddad.social';
bds_openai_apply_quota_halt( 'insufficient_quota', 'draft body with Bearer sk-testsecretvaluehere', $now );
$stored = bds_openai_state( $now );
oai_expect( true === $stored['quota_halt'], 'quota halt is stored' );
oai_expect( false === $stored['billing_ok'], 'billing_ok is cleared on quota halt' );
oai_expect( 1 === $GLOBALS['bds_mail_sends'], 'admin is mailed once on halt' );
oai_expect( false === strpos( $stored['preserved'][0]['text'], 'sk-testsecretvaluehere' ), 'preserved work redacts key-shaped secrets' );
oai_expect( 1 === $GLOBALS['bds_mail_sends'], 'a second halt does not mail again yet' );
bds_openai_apply_quota_halt( 'insufficient_quota', 'again', $now );
oai_expect( 1 === $GLOBALS['bds_mail_sends'], 'repeat quota halt does not spam admin mail' );

oai_expect( '' === bds_openai_make_hmac_key(), 'missing Make HMAC disables the gate' );
$req = new WP_REST_Request();
$req->body = '{"scenario_id":"5078294"}';
$gate = bds_openai_make_gate( $req );
oai_expect( is_wp_error( $gate ) && 'gate_disabled' === $gate->get_error_code(), 'Make gate is 503 without a secret' );
$big = new WP_REST_Request();
$big->body = str_repeat( 'a', 65537 );
$too_big = bds_openai_make_gate( $big );
oai_expect( is_wp_error( $too_big ) && 'request_too_large' === $too_big->get_error_code(), 'Make gate refuses a body over 64k' );

$dummy = str_repeat( 'a', 32 );
$sig   = bds_openai_make_gate_verify( (string) $now, 'deadbeef', '{}', hash_hmac( 'sha256', 'branddad-openai-make-gate-v1', $dummy, true ), $now );
oai_expect( 'invalid_signature' === $sig, 'a bad Make HMAC is refused' );
$ok_body = '{"scenario_id":"5078294","task":"blog_draft"}';
$ok_key  = hash_hmac( 'sha256', 'branddad-openai-make-gate-v1', $dummy, true );
$ok_sig  = hash_hmac( 'sha256', (string) $now . "\n" . hash( 'sha256', $ok_body ), $ok_key );
oai_expect( true === bds_openai_make_gate_verify( (string) $now, $ok_sig, $ok_body, $ok_key, $now ), 'a matching Make HMAC is accepted' );
oai_expect( 'invalid_signature' === bds_openai_make_gate_verify( (string) ( $now - 301 ), $ok_sig, $ok_body, $ok_key, $now ), 'a stale Make HMAC is refused' );

$summary = bds_openai_public_summary( $now );
oai_expect( 'unavailable' === $summary['dashboard_spend'], 'dashboard dollars are not invented' );
oai_expect( false === $summary['may_run'], 'summary may_run stays false' );
oai_expect( in_array( '5078294', $summary['scenarios_halted'], true ), 'summary lists halted blog scenario' );
oai_expect( false === strpos( wp_json_encode( $summary ), 'sk-' ), 'summary does not leak keys' );
oai_expect( false === bds_openai_admin_permission(), 'contribution is not public' );

$cache = bds_openai_cache_key( 'research', 'Playa del Carmen Thursday markets' );
oai_expect( 0 === strpos( $cache, 'bds_oai_c_' ) && 32 === strlen( substr( $cache, 10 ) ), 'research cache keys are hashed' );

$sys = bds_openai_human_writing_system();
oai_expect( false !== strpos( $sys, 'small-business owner' ), 'human-writing system keeps BrandDad voice' );
oai_expect( false !== strpos( $sys, 'delve' ), 'human-writing system bans stock filler' );
oai_expect( false === strpos( $sys, 'sk-' ) && false === strpos( $sys, 'Bearer ' ), 'system prompt has no secrets' );
$draft = bds_openai_prompt_bundle( 'blog_draft' );
oai_expect( 'gpt-4.1-mini' === $draft['model'] && 1200 === $draft['max_tokens'], 'blog_draft bundle uses mini and a 1200 cap' );
oai_expect( false === $draft['halt'], 'blog_draft is not a halted task' );
$img = bds_openai_prompt_bundle( 'image_gen' );
oai_expect( true === $img['halt'] && '' === $img['model'] && 0 === $img['max_tokens'], 'image_gen bundle stays halted' );
$retry = bds_openai_retry_policy();
oai_expect( 'stop_no_retry' === $retry['quota_action'], 'quota errors do not retry' );
oai_expect( 3 === $retry['rate_limit_max_attempts'] && 120 === $retry['rate_limit_retry_after_cap_seconds'], 'rate-limit retries stay bounded' );

$pack_path = dirname( __DIR__ ) . '/deploy/cursor/make/bds-make-prompt-pack-v1.json';
oai_expect( is_file( $pack_path ), 'Make prompt pack file exists' );
$pack = json_decode( (string) file_get_contents( $pack_path ), true );
oai_expect( is_array( $pack ) && false === $pack['paid_production'], 'Make pack keeps paid production off' );
oai_expect( 1200 === (int) $pack['tasks']['blog_draft']['max_tokens'], 'Make pack cuts the 9000 blog cap to 1200' );
oai_expect( true === $pack['tasks']['image_gen']['halt'], 'Make pack leaves image gen halted' );
foreach ( (array) ( $pack['tasks'] ?? array() ) as $row ) {
	oai_expect( (int) ( $row['max_tokens'] ?? 0 ) < 9000, 'no Make task keeps a 9000 output cap' );
}
oai_expect( (string) $pack['human_writing_system'] === $sys, 'JSON pack matches PHP human-writing system' );
oai_expect( 'gpt-4o-mini' === $pack['tasks']['research']['model'], 'research uses gpt-4o-mini' );
oai_expect( ! empty( $pack['scenarios']['5078294']['halt'] ), 'Social blog stays halted in the pack' );

if ( $failed > 0 ) {
	fwrite( STDERR, "openai spend guard tests failed: {$failed}\n" );
	exit( 1 );
}
echo "openai spend guard tests passed\n";
