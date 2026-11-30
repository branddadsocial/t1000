import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const source = fs.readFileSync(path.resolve('deploy/006-bds-video-editor-projects-mu.php'), 'utf8');

const checks = [
  ['version is explicit', source.includes("define( 'BDS_VIDEO_PROJECTS_VERSION', '0.1.0' )")],
  ['feature defaults off', /defined\( 'BDS_VIDEO_EDITOR_ENABLED' \)[\s\S]*true === BDS_VIDEO_EDITOR_ENABLED/.test(source)],
  ['control-plane pause is honored', source.includes("bds_control_plane_allows( 'video_jobs' )")],
  ['projects use a private post type', /register_post_type[\s\S]*'public'\s*=>\s*false[\s\S]*'show_in_rest'\s*=>\s*false/.test(source)],
  ['routes require an authenticated user', /return is_user_logged_in\(\) && get_current_user_id\(\) > 0/.test(source)],
  ['request bodies are capped at 64 KB', /length > 65536[\s\S]*get_body\(\)[\s\S]*> 65536/.test(source)],
  ['top-level fields are allowlisted', /array\( 'title', 'aspect_ratio', 'duration_ms', 'scenes', 'captions', 'audio' \)/.test(source)],
  ['scene fields are allowlisted', /array\( 'id', 'type', 'layer', 'start_ms', 'end_ms', 'source_in_ms', 'source_out_ms', 'asset_reference', 'text', 'color', 'transition' \)/.test(source)],
  ['caption fields are allowlisted', /array\( 'id', 'start_ms', 'end_ms', 'text', 'style' \)/.test(source)],
  ['audio fields are allowlisted', /array\( 'id', 'asset_reference', 'start_ms', 'end_ms', 'volume' \)/.test(source)],
  ['aspect ratios are allowlisted', /array\( '9:16', '1:1', '16:9' \)/.test(source)],
  ['duration is capped at ten minutes', /duration_ms[\s\S]*1000, 600000/.test(source)],
  ['timeline collections are bounded', /count\( \$scenes \) > 40[\s\S]*count\( \$captions \) > 200[\s\S]*count\( \$audio \) > 10/.test(source)],
  ['project titles are bounded plain text', /bds_video_projects_text\( \$payload\['title'\][\s\S]*120/.test(source)],
  ['scene text is bounded', /bds_video_projects_text\( \$scene\['text'\][^\n]*1000/.test(source)],
  ['caption text is bounded', /bds_video_projects_text\( \$caption\['text'\][\s\S]*240/.test(source)],
  ['colors use anchored six-digit hex', /\^#\[A-F0-9\]\{6\}\$/.test(source)],
  ['timeline IDs must be unique', source.includes('bds_video_project_duplicate_id')],
  ['asset authorization defaults to deny', /apply_filters\( 'bds_video_project_asset_authorized', false/.test(source)],
  ['asset authorization is user scoped', /absint\( \$user_id \), \$reference, \$kind/.test(source)],
  ['updates revalidate assets inside the lock', /try \{[\s\S]*bds_video_projects_normalize\( \$payload\['project'\], \$user_id \)[\s\S]*update_post_meta\( \$project_id, '_bds_project_data'/.test(source)],
  ['references use 192 random bits', /random_bytes\( 24 \)/.test(source)],
  ['lookups are owner scoped', /'author'\s*=>\s*absint\( \$user_id \)/.test(source)],
  ['creation requires an idempotency key', /Idempotency-Key[\s\S]*\{16,64\}/.test(source)],
  ['idempotency binds user key and normalized body', /\$user_id \. '\|' \. \$idempotency \. '\|' \. hash\( 'sha256', wp_json_encode\( \$data \) \)/.test(source)],
  ['creation uses a stale-safe lock', /time\(\) - absint\( \$parts\[0\] \) > 20/.test(source)],
  ['per-user project count is capped', /bds_video_projects_count_for_user\( \$user_id \) >= 100/.test(source)],
  ['updates use optimistic revision checks', /\$revision !== \$current[\s\S]*bds_video_project_stale/.test(source)],
  ['deletion needs exact confirmation', /'delete_video_project' !== \(string\) \$payload\['confirm'\]/.test(source)],
  ['deletion remains owner scoped', /bds_video_projects_find\( \$request\['reference'\], \$user_id \)[\s\S]*wp_delete_post/.test(source)],
  ['lists are owner scoped and page bounded', /min\( 100[\s\S]*'author' => get_current_user_id\(\)[\s\S]*'posts_per_page' => 20/.test(source)],
  ['responses are private no-store', source.includes("'Cache-Control', 'private, no-store, max-age=0'")],
  ['responses are noindex', source.includes("'X-Robots-Tag', 'noindex, nofollow'")],
  ['routes live under the authenticated me namespace', source.includes("'/me/video-projects'") && source.includes("'/me/video-projects/(?P<reference>[")],
  ['no public sharing endpoint exists', !/(public-share|share-token|guest-project)/i.test(source)],
  ['no remote fetcher exists', !/(wp_remote_get|wp_remote_post|wp_safe_remote_request|curl_exec)\s*\(/.test(source)],
  ['no upload surface exists', !/(media_handle_upload|wp_handle_upload|move_uploaded_file|\$_FILES)/.test(source)],
  ['no renderer or publisher is invoked', !/(ffmpeg|render_provider|youtube_upload|social_publish|publish_video)/i.test(source)],
  ['no filesystem path field exists', !/(file_path|filesystem_path|local_path)/i.test(source)],
  ['no URL field exists in accepted schema', !/(source_url|asset_url|download_url)/i.test(source)],
  ['no credentials or provider key is introduced', !/(api_key|bearer|authorization|client_secret)/i.test(source)],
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
console.log(`Video editor project contract passed (${checks.length} assertions).`);
