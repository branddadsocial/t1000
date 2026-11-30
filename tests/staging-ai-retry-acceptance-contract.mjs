import fs from 'node:fs';
import process from 'node:process';

const source = fs.readFileSync('deploy/bds-000-staging-ai-retry-acceptance-mu.php', 'utf8');

const checks = [
  ['helper is explicitly versioned', /BDS_STAGING_AI_RETRY_VERSION', '0\.1\.0'/],
  ['helper is pinned to the exact isolated staging host', /BDS_STAGING_AI_RETRY_HOST', 'staging-branddad-social\.stackstaging\.com'/],
  ['host decision uses configured home URL', /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/],
  ['run is one-time and report keyed', /get_option\( BDS_STAGING_AI_RETRY_REPORT, false \)/],
  ['lock recovers only after five minutes', /time\(\) - 300[\s\S]*delete_option\( \$lock_key \)/],
  ['production retry functions are required', /bds_ai_exec_retry_policy[\s\S]*bds_ai_exec_request_gate[\s\S]*bds_ai_exec_job_response/],
  ['both fixture users require exact markers', /'a' === \(string\) get_user_meta\( \$user_a, '_bds_staging_auth_fixture', true \)[\s\S]*'b' === \(string\) get_user_meta\( \$user_b, '_bds_staging_auth_fixture', true \)/],
  ['fixture users cannot be administrators', /! user_can\( \$user_a, 'manage_options' \)[\s\S]*! user_can\( \$user_b, 'manage_options' \)/],
  ['preexisting marked record fails closed', /_bds_staging_ai_retry_fixture[\s\S]*fixture_record_collision/],
  ['jobs are private AI jobs owned by fixture A', /'post_type'\s*=>\s*'bds_ai_job'[\s\S]*'post_status'\s*=>\s*'private'[\s\S]*'post_author'\s*=>\s*absint\( \$user_id \)/],
  ['fingerprints are server HMAC values', /hash_hmac\( 'sha256', 'active', wp_salt\( 'auth' \) \)[\s\S]*hash_hmac\( 'sha256', 'uncertain', wp_salt\( 'auth' \) \)/],
  ['active identical work must be denied', /active_identical_blocked[\s\S]*request_already_active/],
  ['uncertain identical work must be denied', /uncertain_identical_blocked[\s\S]*manual_review_required/],
  ['safe pre-provider failure remains repeatable', /safe_failure_allowed[\s\S]*bds_ai_exec_request_gate/],
  ['completed work remains intentionally repeatable', /completed_allowed[\s\S]*bds_ai_exec_request_gate/],
  ['fingerprints remain isolated by owner', /cross_owner_fingerprint_isolated[\s\S]*\$user_b/],
  ['owner response exposes manual review', /owner_retry_manual_review[\s\S]*manual_review/],
  ['foreign owner read is denied as not found', /cross_owner_read_denied[\s\S]*not_found[\s\S]*404/],
  ['malformed fingerprint fails closed', /malformed_fingerprint_denied[\s\S]*request_fingerprint_invalid/],
  ['deletion verifies type status owner and exact marker', /function bds_staging_ai_retry_delete_job[\s\S]*bds_ai_job[\s\S]*private[\s\S]*post_author[\s\S]*BDS_STAGING_AI_RETRY_MARKER[\s\S]*wp_delete_post/],
  ['original user context is restored', /wp_set_current_user\( \$original_user \)[\s\S]*original_context_restored/],
  ['one-time report is saved before the lock is released', source.indexOf('bds_staging_ai_retry_save_report( $complete, $checks, $errors )') < source.lastIndexOf('delete_option( $lock_key )')],
  ['public report is boolean and bounded-error only', /\$allowlist = array\([\s\S]*\$safe_checks[\s\S]*array_slice\( \(array\) \$errors, 0, 10 \)/],
  ['report exposes no ids fingerprints inputs outputs or credentials', !/'user_id'\s*=>|'job_id'\s*=>|'fingerprint'\s*=>|'inputs'\s*=>|'result'\s*=>|'credential'\s*=>/.test(source)],
  ['route is exact-host gated', /function bds_staging_ai_retry_register_route[\s\S]*bds_staging_ai_retry_is_host[\s\S]*register_rest_route/],
  ['helper accepts no request parameters', !/\$_GET|\$_POST|\$_REQUEST|get_param|get_header/.test(source)],
  ['helper performs no outbound request', !/wp_(safe_)?remote_|curl_|file_get_contents\s*\(/.test(source)],
  ['helper creates no order product subscription user or payment', !/wc_create_order|new WC_Product|wp_insert_user|wps_subscriptions|payment_intent|stripe/i.test(source)],
  ['helper does not reserve or commit customer usage', !/bds_ai_exec_paid_reserve|bds_ai_exec_paid_finish|bds_dir_free_ai_reserve|bds_dir_free_ai_commit/.test(source)],
];

let failures = 0;
for (const [label, test] of checks) {
  const passed = test instanceof RegExp ? test.test(source) : test;
  if (passed) console.log(`PASS: ${label}`);
  else { failures += 1; console.error(`FAIL: ${label}`); }
}

if (failures) {
  console.error(`\n${failures} staging AI retry acceptance contract check(s) failed.`);
  process.exit(1);
}

console.log('\nStaging AI retry acceptance contract passed.');
