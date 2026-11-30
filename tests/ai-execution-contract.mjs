import fs from 'node:fs';
import process from 'node:process';

const source = fs.readFileSync('deploy/bds-ai-execution-mu.php', 'utf8');

const checks = [
  ['version is pinned', /BDS_AI_EXECUTION_VERSION', '0\.3\.4'/],
  ['provider origin is fixed', /https:\/\/builder\.formwise\.ai\/api\/v1\/flows\//],
  ['only verified workflow UUIDs are in the catalog', /0cc9b6ff-309a-49f7-9a47-dd66c926208a[\s\S]*86c87c94-2054-4641-87e1-2a70a0a9b1d4[\s\S]*2e9921a0-5996-4bc9-a053-49fab3a7fc58[\s\S]*571f6f9c-7f7a-4b44-9e32-5d5b2fe11c6e/],
  ['provider key is server-only', /defined\( 'BDS_FORMWISE_EXECUTION_KEY' \)/],
  ['credential is never rendered', !/echo\s+[^;]*BDS_FORMWISE_EXECUTION_KEY/.test(source)],
  ['REST routes require authentication callback', (source.match(/permission_callback' => 'bds_ai_exec_permission'/g) || []).length === 3],
  ['inputs use explicit per-tool allowlists', /function bds_ai_exec_validate_inputs[\s\S]*foreach \( \$tool\['fields'\]/],
  ['request bodies are capped', /strlen\( \$encoded \) > 32768/],
  ['raw REST body size is capped before execution', /CONTENT_LENGTH[\s\S]*> 65536/],
  ['active paid access comes from server-side subscription metadata', /wps_customer_id[\s\S]*wps_subscription_status[\s\S]*array\( 'active', 'cancelled' \)[\s\S]*wps_subscriptions/],
  ['cancelled subscriptions retain access only through the server-owned paid-through boundary', /'cancelled' === \$status[\s\S]*_bds_ai_paid_through[\s\S]*<= time\(\)[\s\S]*continue/],
  ['plan identity comes from provisioned FormWise metadata', /_bds_ai_formwise_plan_id/],
  ['paid credits are reserved atomically', /function bds_ai_exec_paid_reserve[\s\S]*bds_ai_exec_lock/],
  ['paid ledger is tied to subscription renewal cycle', /_bds_ai_allowance_cycle[\s\S]*allowance_cycle[\s\S]*bds_ai_exec_paid_ledger_key/],
  ['free credits reserve before execution', /bds_dir_free_ai_reserve/],
  ['paid and trial access take precedence over Directory free allowances', /bds_ai_exec_active_plan\( \$user_id \)[\s\S]*'one_time_case' !== \$access_mode && 'directory_free' === \$access_mode/],
  ['failed work releases both allowance sources', /bds_dir_free_ai_release[\s\S]*bds_ai_exec_paid_finish\( \$user_id, \$plan, \$reservation, false \)/],
  ['successful work commits both allowance sources', /bds_dir_free_ai_commit[\s\S]*bds_ai_exec_paid_finish\( \$user_id, \$plan, \$reservation, true \)/],
  ['one-time products are allowlisted from the server catalog', /function bds_ai_exec_one_time_product_slugs[\s\S]*one_time_product_slug/],
  ['idempotency is required and body-bound', /Idempotency-Key[\s\S]*hash_hmac\( 'sha256', \$idempotency \. '\|' \. \$body_hash/],
  ['identical bodies use a separate server-owned HMAC fingerprint', /\$fingerprint = hash_hmac\( 'sha256', 'request\|' \. \$body_hash, wp_salt\( 'auth' \) \)/],
  ['request fingerprint serializes different idempotency keys', /bds_ai_exec_lock\( 'request\|' \. \$user_id \. '\|' \. \$fingerprint \)/],
  ['idempotent replay is resolved before the request gate', source.indexOf('if ( $existing )', source.indexOf('function bds_ai_exec_create_job')) < source.indexOf('bds_ai_exec_request_gate( $user_id, $fingerprint )', source.indexOf('function bds_ai_exec_create_job'))],
  ['latest identical job is queried owner-scoped and bounded', /function bds_ai_exec_request_gate[\s\S]*'author'\s*=>\s*absint\( \$user_id \)[\s\S]*'posts_per_page' => 1[\s\S]*_bds_request_fingerprint/],
  ['active identical work is blocked before another reservation', /'wait' === \$policy\['disposition'\][\s\S]*request_already_active[\s\S]*'status' => 409/],
  ['uncertain identical work is blocked for manual review', /'manual_review' === \$policy\['disposition'\][\s\S]*manual_review_required[\s\S]*'status' => 409/],
  ['job stores the server-owned request fingerprint', /update_post_meta\( \$job_id, '_bds_request_fingerprint', \$fingerprint \)/],
  ['job ownership comes from the authenticated session', /get_current_user_id\(\) !== absint\( \$post->post_author \)/],
  ['outbound redirects are disabled', /'redirection'\s*=>\s*0/],
  ['outbound response size is capped', /'limit_response_size'\s*=>\s*131072/],
  ['network uncertainty is not auto-retried', /provider_network_uncertain/],
  ['job responses expose a fixed retry policy', /function bds_ai_exec_retry_policy[\s\S]*'retry'\s*=>\s*bds_ai_exec_retry_policy/],
  ['active jobs tell clients to wait', /array\( 'pending', 'running', 'awaiting_customer_approval' \)[\s\S]*'disposition' => 'wait'/],
  ['only pre-provider failures allow resubmission after repair', /case_reservation_attach_failed[\s\S]*execution_not_configured[\s\S]*job_schedule_failed[\s\S]*new_request_after_fix/],
  ['explicit rate limits require a fixed backoff', /provider_rate_limited[\s\S]*new_request_after_backoff[\s\S]*'retry_after' => 900/],
  ['payment state is resolved without retrying a charge', /case_payment_inactive[\s\S]*'disposition' => 'resolve_payment'/],
  ['unknown and uncertain failures require manual review', /return array\([\s\S]*'disposition' => 'manual_review'[\s\S]*'retry_after' => 0/],
  ['no retry execution route exists', !/register_rest_route[\s\S]*\/retry/.test(source)],
  ['model output is sanitized and bounded', /\$text = wp_strip_all_tags[\s\S]*mb_substr\( \$text, 0, 12000 \)[\s\S]*substr\( \$text, 0, 12000 \)/],
  ['async processing uses Action Scheduler with cron fallback', /as_enqueue_async_action[\s\S]*wp_schedule_single_event/],
  ['failed scheduling releases the reservation', /job_schedule_failed[\s\S]*bds_dir_free_ai_release[\s\S]*bds_ai_exec_paid_finish/],
];

let failures = 0;
for (const [label, test] of checks) {
  const passed = test instanceof RegExp ? test.test(source) : test;
  if (passed) console.log(`PASS: ${label}`);
  else { failures += 1; console.error(`FAIL: ${label}`); }
}

if (failures) {
  console.error(`\n${failures} AI execution contract check(s) failed.`);
  process.exit(1);
}

console.log('\nAI execution contract passed.');
