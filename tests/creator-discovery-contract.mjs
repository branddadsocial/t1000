import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const file = path.resolve('deploy/003-bds-directory-creator-discovery-mu.php');
const source = fs.readFileSync(file, 'utf8');

const checks = [
  ['version is explicit', source.includes("define( 'BDS_CREATOR_DISCOVERY_VERSION', '0.1.0' )")],
  ['delivery defaults off', /defined\( 'BDS_CREATOR_DISCOVERY_ENABLED' \)[\s\S]*true === BDS_CREATOR_DISCOVERY_ENABLED/.test(source)],
  ['Directorist remains authoritative', /'at_biz_dir' !== \$post->post_type/.test(source)],
  ['only published listings qualify', /'publish' !== \$post->post_status/.test(source)],
  ['owner routes require login', source.includes("'permission_callback' => 'is_user_logged_in'")],
  ['native edit permission is required', source.includes("current_user_can( 'edit_post', $listing_id )")],
  ['request bodies are capped', /content_length > 24576/.test(source)],
  ['niches are allowlisted', /'niches' => array\([\s\S]*'beauty'[\s\S]*'travel'/.test(source)],
  ['languages are allowlisted', source.includes("'languages' => array( 'en', 'es', 'fr', 'pt', 'de', 'it', 'ar', 'hi' )")],
  ['collaboration types are allowlisted', /'collaboration_types' => array\([\s\S]*'sponsored-post'[\s\S]*'voiceover'/.test(source)],
  ['array inputs are bounded', source.includes('array_slice( $value, 0, $limit )')],
  ['bio is plain text and capped', /bds_creator_text_limit\( \$payload\['bio'\][\s\S]*500/.test(source)],
  ['portfolio is limited to five', source.includes('array_slice( $value, 0, 5 )')],
  ['portfolio requires HTTPS', /'https' !== strtolower/.test(source)],
  ['portfolio credentials are rejected', /isset\( \$parts\['user'\] \)[\s\S]*isset\( \$parts\['pass'\] \)/.test(source)],
  ['nonstandard portfolio ports are rejected', /443 !== \(int\) \$parts\['port'\]/.test(source)],
  ['server does not fetch portfolio URLs', !/(wp_remote_get|wp_remote_post|curl_exec)\s*\(/.test(source)],
  ['public opt-in is required', source.includes("BDS_CREATOR_PROFILE_PREFIX . 'discoverable'") && /'value'\s*=>\s*'1'/.test(source)],
  ['empty profiles cannot opt in', /\$discoverable = \$discoverable_requested && ! empty\( \$bio \) && ! empty\( \$niches \)/.test(source)],
  ['optimistic revision is enforced', /\(int\) \$requested_revision !== \$current\['revision'\]/.test(source)],
  ['stale-safe update lock exists', source.includes('bds_creator_profile_lock') && source.includes('bds_creator_profile_unlock')],
  ['price has a hard cap', source.includes('min( 10000000')],
  ['filter metadata is server generated', source.includes("BDS_CREATOR_PROFILE_PREFIX . $field . '_' . sanitize_key( $slug )")],
  ['search accepts no raw SQL', !/\$wpdb|prepare\s*\(/.test(source)],
  ['public page size is capped', /min\( 24, max\( 1, absint/.test(source)],
  ['public page number is capped', /min\( 100, max\( 1, absint/.test(source)],
  ['location uses Directorist taxonomy', source.includes("term_exists( $location_id, 'at_biz_dir-location' )")],
  ['response excludes account identities', !/['"](?:email|phone|user_id|author_id)['"]\s*=>/.test(source)],
  ['social proof uses consented projection only', source.includes("function_exists( 'bds_social_public_metrics_for_listing' ) ? bds_social_public_metrics_for_listing")],
  ['self-reported metric fields are absent', !/(followers|likes|views|impressions)_count/.test(source)],
  ['featured status is fail-closed', source.includes("apply_filters( 'bds_creator_featured_entitled', false, $listing_id )")],
  ['feature creates no billing records', !/(wc_create_order|stripe|subscription|payment_intent)/i.test(source)],
  ['hard deletion needs exact confirmation', source.includes("'delete_creator_profile' !==")],
  ['hard deletion clears all profile keys', /foreach \( bds_creator_profile_meta_keys\(\) as \$key \)[\s\S]*delete_post_meta/.test(source)],
  ['shadow filter metadata is cleared', /bds_creator_replace_shadow_meta\([\s\S]*array\(\)/.test(source)],
  ['owner GET route exists', source.includes("'callback'            => 'bds_creator_get_profile'")],
  ['owner update route exists', source.includes("'callback'            => 'bds_creator_update_profile'")],
  ['owner delete route exists', source.includes("'callback'            => 'bds_creator_delete_profile'")],
  ['owner responses are private no-store', source.includes("'Cache-Control', 'private, no-store, max-age=0'")],
  ['owner responses are noindex', source.includes("'X-Robots-Tag', 'noindex, nofollow'")],
  ['public discovery route exists', /'\/creators'[\s\S]*bds_creator_discovery/.test(source)],
  ['no upload surface is introduced', !/(media_handle_upload|wp_handle_upload|move_uploaded_file)/.test(source)],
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
console.log(`Creator discovery contract passed (${checks.length} assertions).`);
