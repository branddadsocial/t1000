import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../deploy/002-bds-directory-social-analytics-mu.php', import.meta.url), 'utf8');
const connectionItem = source.match(/function bds_social_connection_item[\s\S]*?(?=function bds_social_public_metric_names)/)?.[0] ?? '';

const checks = [
  ['version is explicit', /Version: 0\.1\.0[\s\S]*BDS_SOCIAL_ANALYTICS_VERSION/, true],
  ['delivery defaults off', /defined\( 'BDS_SOCIAL_ANALYTICS_ENABLED' \) && true === BDS_SOCIAL_ANALYTICS_ENABLED/, true],
  ['six approved providers are fixed', /'instagram', 'facebook', 'tiktok', 'youtube', 'linkedin', 'x'/, true],
  ['metrics are allowlisted', /'followers'[\s\S]*'engagement_rate'[\s\S]*'follower_growth'/, true],
  ['connection records are private', /BDS_SOCIAL_CONNECTION_TYPE[\s\S]*'public'\s*=> false[\s\S]*'show_in_rest'\s*=> false/, true],
  ['metric records are private', /BDS_SOCIAL_METRIC_TYPE[\s\S]*'public'\s*=> false[\s\S]*'show_in_rest'\s*=> false/, true],
  ['dedicated server key is required', /BDS_SOCIAL_TOKEN_KEY_B64/, true],
  ['key must be exactly sodium key bytes', /SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES === strlen\( \$key \)/, true],
  ['AEAD encryption is used', /sodium_crypto_aead_xchacha20poly1305_ietf_encrypt/, true],
  ['AEAD decryption is used', /sodium_crypto_aead_xchacha20poly1305_ietf_decrypt/, true],
  ['fresh nonces use random bytes', /random_bytes\( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES \)/, true],
  ['associated data binds identity', /bds-social-v1\|[\s\S]*\$provider[\s\S]*\$user_id[\s\S]*\$listing_id/, true],
  ['wrong key version fails closed', /1 !== \( \$data\['v'\] \?\? 0 \)/, true],
  ['listing is Directorist and published', /'at_biz_dir' === get_post_type[\s\S]*'publish' === get_post_status/, true],
  ['native edit permission is required', /user_can\( \$user_id, 'edit_post', \$listing_id \)/, true],
  ['token writes have no REST route', /register_rest_route[\s\S]*access_token/, false],
  ['provider tokens are encrypted before storage', /_bds_social_access_token', \$access_enc[\s\S]*_bds_social_refresh_token', \$refresh_enc/, true],
  ['external provider id is encrypted', /_bds_social_external_id', \$external_enc/, true],
  ['public consent defaults off', /_bds_social_public_consent', 'no'/, true],
  ['recommendation consent defaults off', /_bds_social_recommendation_consent', 'no'/, true],
  ['only collection consent starts after verified connection', /_bds_social_collection_consent', 'yes'/, true],
  ['reconnection does not reset privacy choices', /\$is_new = ! \$post_id[\s\S]*if \( \$is_new \)[\s\S]*_bds_social_collection_consent[\s\S]*_bds_social_public_consent[\s\S]*_bds_social_recommendation_consent/, true],
  ['opaque references use CSPRNG', /bin2hex\( random_bytes\( 16 \) \)/, true],
  ['resource lookup is owner scoped', /'author' => \$user_id[\s\S]*_bds_social_reference/, true],
  ['customer response excludes token material', /access_token|refresh_token|external_id/.test(connectionItem), false],
  ['customer routes require login', /function bds_social_rest_permission[\s\S]*return is_user_logged_in\(\)/, true],
  ['request body is capped', /CONTENT_LENGTH[\s\S]*> 8192/, true],
  ['privacy update rechecks listing permission', /function bds_social_privacy_update[\s\S]*bds_social_can_manage_listing/, true],
  ['privacy update uses optimistic version', /version_conflict[\s\S]*current_version/, true],
  ['privacy update has stale-safe lock', /bds_social_lock\( 'privacy\|'[\s\S]*finally[\s\S]*delete_option\( \$lock \)/, true],
  ['public metric names are intersected with allowlist', /array_intersect\( bds_social_allowed_metrics\(\)/, true],
  ['disconnect removes all token envelopes', /function bds_social_disconnect[\s\S]*delete_post_meta\( \$post_id, '_bds_social_access_token'[\s\S]*delete_post_meta\( \$post_id, '_bds_social_refresh_token'[\s\S]*delete_post_meta\( \$post_id, '_bds_social_external_id'/, true],
  ['disconnect disables every consent', /_bds_social_collection_consent', 'no'[\s\S]*_bds_social_public_consent', 'no'[\s\S]*_bds_social_recommendation_consent', 'no'/, true],
  ['hard delete requires exact confirmation', /'delete_social_data' !== sanitize_key/, true],
  ['hard delete removes metric records first', /bds_social_delete_metric_records\( \$post_id \)[\s\S]*wp_delete_post\( \$post_id, true \)/, true],
  ['hard delete fails closed on incomplete metric deletion', /social_data_delete_incomplete[\s\S]*status' => 503/, true],
  ['metric ingest accepts API source only', /'api' !== \$source/, true],
  ['metric values are numeric and bounded', /! is_numeric\( \$value \)[\s\S]*\(float\) \$value > 1000000000000/, true],
  ['metric observations are idempotent', /_bds_social_metric_key[\s\S]*\$key/, true],
  ['metric ingest requires active collection consent', /'active' !== get_post_meta[\s\S]*_bds_social_collection_consent/, true],
  ['metric retention is bounded', /_bds_social_expires_at[\s\S]*2 \* YEAR_IN_SECONDS/, true],
  ['public projection requires public consent', /\$public_only[\s\S]*_bds_social_public_consent/, true],
  ['public projection requires active status', /\$public_only[\s\S]*_bds_social_status/, true],
  ['public projection requires a published Directorist listing', /function bds_social_public_metrics_for_listing[\s\S]*'at_biz_dir'[\s\S]*'publish'/, true],
  ['unavailable metrics are absent not zero-filled', /bds_social_allowed_metrics\(\).*array_fill/s, false],
  ['list endpoints are bounded', /'posts_per_page' => 50/, true],
  ['metric query is bounded', /'posts_per_page' => 100/, true],
  ['metric deletion is bounded', /'posts_per_page' => 500/, true],
  ['retention cleanup is bounded', /function bds_social_retention_cleanup[\s\S]*'posts_per_page' => 100/, true],
  ['retention schedules one daily job', /as_next_scheduled_action[\s\S]*as_schedule_recurring_action[\s\S]*DAY_IN_SECONDS/, true],
  ['WordPress cron is a fallback', /wp_next_scheduled[\s\S]*wp_schedule_event/, true],
  ['no provider endpoint is invented', /graph\.facebook|api\.tiktok|googleapis|api\.linkedin|api\.x\.com|twitter\.com/, false],
  ['no social password collection', /password/, false],
  ['no browser automation', /selenium|playwright|puppeteer/, false],
  ['no public refresh trigger', /register_rest_route[\s\S]*\/refresh/, false],
  ['no raw provider response storage', /provider_response|raw_response/, false],
  ['no metric authenticity claim', /authentic followers|verified followers/, false],
];

for (const [label, pattern, expected] of checks) {
  const actual = pattern instanceof RegExp ? pattern.test(source) : pattern;
  assert.equal(actual, expected, label);
  console.log(`PASS: ${label}`);
}

console.log(`Social analytics core contract passed (${checks.length} assertions).`);
