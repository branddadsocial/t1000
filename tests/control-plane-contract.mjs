import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const control = fs.readFileSync(path.resolve('deploy/004-bds-local-control-plane-mu.php'), 'utf8');
const ai = fs.readFileSync(path.resolve('deploy/bds-ai-execution-mu.php'), 'utf8');
const social = fs.readFileSync(path.resolve('deploy/002-bds-directory-social-analytics-mu.php'), 'utf8');
const creator = fs.readFileSync(path.resolve('deploy/003-bds-directory-creator-discovery-mu.php'), 'utf8');

const checks = [
  ['version is explicit', control.includes("define( 'BDS_CONTROL_PLANE_VERSION', '0.1.1' )")],
  ['capabilities are a fixed allowlist', /return array\( 'ai_execution', 'social_analytics', 'creator_discovery', 'video_jobs', 'outbound_followup' \)/.test(control)],
  ['unknown capabilities fail closed', /! in_array\( \$capability, bds_control_plane_capabilities\(\), true \)[\s\S]*return false/.test(control)],
  ['pause state defaults false', /\$pauses\[ \$capability \] = ! empty/.test(control)],
  ['admin session is required', control.includes('return is_user_logged_in()')],
  ['manage options is required', control.includes("current_user_can( 'manage_options' )")],
  ['request body is capped by header', /content_length > 8192/.test(control)],
  ['request body is capped by actual body', /strlen\( \(string\) \$request->get_body\(\) \) > 8192/.test(control)],
  ['pause values must be booleans', control.includes('! is_bool( $paused )')],
  ['pause names are allowlisted', control.includes('! isset( $allowed[ $capability ] )')],
  ['revision must be a positive integer', /FILTER_VALIDATE_INT[\s\S]*'min_range' => 1/.test(control)],
  ['optimistic revision is enforced inside lock', /\$lock = bds_control_plane_lock\(\)[\s\S]*\$current = bds_control_plane_state\(\)[\s\S]*\(int\) \$revision !== \$current\['revision'\]/.test(control)],
  ['write lock is stale safe', /time\(\) - absint\( \$parts\[0\] \)[\s\S]*> 15/.test(control)],
  ['audit is bounded to fifty', /array_slice\( array_merge\( \$events, \$audit \), 0, 50 \)/.test(control)],
  ['audit excludes request content', !/(inputs|result|email|phone|token|secret)'\s*=>\s*\$/.test(control)],
  ['admin response is no-store', control.includes("'Cache-Control', 'private, no-store, max-age=0'")],
  ['admin response is noindex', control.includes("'X-Robots-Tag', 'noindex, nofollow'")],
  ['AI job counts use fixed statuses', /\$statuses = array\( 'pending', 'running', 'awaiting_customer_approval', 'completed', 'failed', 'cancelled' \)/.test(control)],
  ['AI job count queries are bounded', /'posts_per_page'\s*=>\s*1/.test(control)],
  ['aggregate counts use a short cache', /set_transient\( 'bds_control_plane_ai_counts_v1', \$result, 30 \)/.test(control)],
  ['secret readiness is boolean only', control.includes("'account_link_secret_configured'") && !control.includes("'account_link_secret' =>")],
  ['provider key readiness is boolean only', control.includes("'provider_key_configured'") && !control.includes("'provider_key' =>")],
  ['no outbound request is performed', !/(wp_remote_get|wp_remote_post|wp_safe_remote_request|curl_exec)\s*\(/.test(control)],
  ['no generic retry endpoint exists', !/register_rest_route[\s\S]*\/retry/.test(control)],
  ['generic replay is explicitly unavailable', /'generic_replay_available'\s*=>\s*false/.test(control)],
  ['local response reports whether the AI retry policy is installed', /'ai_policy_available'\s*=>\s*function_exists\( 'bds_ai_exec_retry_policy' \)/.test(control)],
  ['uncertain outcomes require manual reconciliation', /'manual_reconciliation'[\s\S]*never replayed automatically/.test(control)],
  ['no payment mutation exists', !/(wc_create_order|payment_intent|update_status\(|process_payment)/.test(control)],
  ['no cross-site request exists', !/branddad\.social|directory\.branddad\.social/.test(control)],
  ['social filter is deny only', /return \(bool\) \$enabled && bds_control_plane_allows\( 'social_analytics' \)/.test(control)],
  ['creator filter is deny only', /return \(bool\) \$enabled && bds_control_plane_allows\( 'creator_discovery' \)/.test(control)],
  ['social core applies its filter', /apply_filters\( 'bds_social_analytics_enabled', \$enabled \)/.test(social)],
  ['creator core applies its filter', /apply_filters\( 'bds_creator_discovery_enabled', \$enabled \)/.test(creator)],
  ['AI create checks pause gate', /function bds_ai_exec_create_job[\s\S]*bds_control_plane_allows\( 'ai_execution' \)/.test(ai)],
  ['AI pause check precedes entitlement reservation', ai.indexOf("bds_control_plane_allows( 'ai_execution' )") < ai.indexOf('bds_ai_exec_case_reserve', ai.indexOf('function bds_ai_exec_create_job'))],
  ['AI pause check returns service unavailable', /ai_execution_paused[\s\S]*'status' => 503/.test(ai)],
  ['control plane exposes one local route', /'\/admin\/control-plane'/.test(control)],
  ['route uses the strict permission callback', control.includes("'permission_callback' => 'bds_control_plane_permission'")],
];

let failed = 0;
for (const [name, ok] of checks) {
  if (!ok) {
    failed += 1;
    console.error(`FAIL: ${name}`);
  } else {
    console.log(`PASS: ${name}`);
  }
}
if (failed) process.exit(1);
console.log(`Control-plane contract passed (${checks.length} assertions).`);
