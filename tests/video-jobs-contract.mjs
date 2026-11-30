import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const source = fs.readFileSync(path.resolve('deploy/005-bds-ai-video-jobs-mu.php'), 'utf8');

const checks = [
  ['version is explicit', source.includes("define( 'BDS_VIDEO_JOBS_VERSION', '0.1.0' )")],
  ['delivery defaults off', /defined\( 'BDS_VIDEO_STUDIO_ENABLED' \)[\s\S]*true === BDS_VIDEO_STUDIO_ENABLED/.test(source)],
  ['control-plane pause is honored', source.includes("bds_control_plane_allows( 'video_jobs' )")],
  ['jobs use a private post type', /register_post_type[\s\S]*'public'\s*=>\s*false[\s\S]*'show_in_rest'\s*=>\s*false/.test(source)],
  ['routes require authentication', /return is_user_logged_in\(\) && get_current_user_id\(\) > 0/.test(source)],
  ['request bodies are capped', /content_length > 24576[\s\S]*get_body\(\)[\s\S]*> 24576/.test(source)],
  ['modes are allowlisted', /'modes' => array\( 'prompt', 'website', 'blog', 'product', 'directory-listing' \)/.test(source)],
  ['styles are allowlisted', /'styles' => array\( 'brand-story', 'educational', 'faceless', 'product-demo', 'social-short' \)/.test(source)],
  ['durations are allowlisted', /'durations' => array\( 15, 30, 60 \)/.test(source)],
  ['aspect ratios are allowlisted', /'aspect_ratios' => array\( '9:16', '1:1', '16:9' \)/.test(source)],
  ['prompt is bounded', /bds_video_text\( \$payload\['prompt'\][\s\S]*2000/.test(source)],
  ['source URL requires HTTPS', /'https' !== strtolower/.test(source)],
  ['source URL credentials are rejected', /isset\( \$parts\['user'\] \)[\s\S]*isset\( \$parts\['pass'\] \)/.test(source)],
  ['source URL nonstandard ports are rejected', /443 !== \(int\) \$parts\['port'\]/.test(source)],
  ['source URL IP literals are rejected', /filter_var\( \$host, FILTER_VALIDATE_IP \)/.test(source)],
  ['source URL local suffixes are rejected', /local\|internal\|localhost\|test/.test(source)],
  ['core never fetches a source URL', !/(wp_remote_get|wp_remote_post|wp_safe_remote_request|curl_exec)\s*\(/.test(source)],
  ['idempotency key is required', /Idempotency-Key[\s\S]*\{16,64\}/.test(source)],
  ['idempotency is user and body bound', /hash\( 'sha256', wp_json_encode\( array\( \$user_id, \$spec \) \) \)[\s\S]*hash_hmac/.test(source)],
  ['creation has a stale-safe lock', /time\(\) - absint\( \$parts\[0\] \)[\s\S]*> 30/.test(source)],
  ['entitlement reservation is server-side', /apply_filters\( 'bds_video_usage_reserve', null, \$user_id, \$spec, \$idempotency_hash \)/.test(source)],
  ['reservation references are bounded opaque values', /\^\[A-Za-z0-9\._:\-\]\{16,128\}\$/.test(source)],
  ['cost ceiling is bounded', /\$max_cost > 100000/.test(source)],
  ['credit cost is bounded', /\$credits < 1 \|\| \$credits > 10000/.test(source)],
  ['provider is server-selected', /apply_filters\( 'bds_video_provider_adapter', null, 'submit', \$job_id \)/.test(source)],
  ['browser cannot provide provider identity', !/get_param\( ['"]provider/.test(source)],
  ['pre-provider failures release usage', /provider_unavailable[\s\S]*bds_video_release_usage/.test(source)],
  ['scheduling failures release usage', /schedule_failed[\s\S]*bds_video_release_usage/.test(source)],
  ['uncertain provider results require review', /provider_uncertain[\s\S]*bds_video_fail_for_review/.test(source) || /bds_video_fail_for_review\( \$job_id, 'provider_uncertain' \)/.test(source)],
  ['provider results have an opaque reference', /\^\[A-Za-z0-9\._:\-\]\{8,160\}\$/.test(source)],
  ['actual cost cannot exceed reserved ceiling', /\$actual_cost > \$max_cost/.test(source)],
  ['usage commit is idempotent', /_bds_usage_committed[\s\S]*return true;[\s\S]*bds_video_usage_commit/.test(source)],
  ['usage commit requires explicit success', /true !== \$committed[\s\S]*return false/.test(source)],
  ['unconfirmed metering is marked for review', /usage_commit_unconfirmed/.test(source)],
  ['provider completion is server-only', source.includes('function bds_video_provider_complete') && !/provider-complete|provider\/webhook/.test(source)],
  ['provider completion binds stored reference', /hash_equals\( \$stored_ref, \(string\) \$provider_reference \)/.test(source)],
  ['customer job reads enforce author ownership', /absint\( \$post->post_author \) !== get_current_user_id\(\)/.test(source)],
  ['job lists are author scoped and bounded', /'author'\s*=>\s*get_current_user_id\(\)[\s\S]*'posts_per_page'\s*=>\s*20/.test(source)],
  ['private output is no-store', source.includes("'Cache-Control', 'private, no-store, max-age=0'")],
  ['private output is noindex', source.includes("'X-Robots-Tag', 'noindex, nofollow'")],
  ['raw provider responses are not stored', !/(raw_response|response_body|debug_trace)/.test(source)],
  ['no publish endpoint exists', !/publish|social\/post|youtube\/upload/i.test(source)],
  ['no file upload surface exists', !/(media_handle_upload|wp_handle_upload|move_uploaded_file)/.test(source)],
  ['no provider endpoint or credential is invented', !/(api_key|bearer|authorization|https:\/\/api\.)/i.test(source)],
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
console.log(`Video jobs contract passed (${checks.length} assertions).`);
