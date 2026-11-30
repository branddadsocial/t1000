import fs from 'node:fs';

const source = fs.readFileSync(new URL('../deploy/bds-000-staging-seo-manager-acceptance-mu.php', import.meta.url), 'utf8');

const checks = [
  ['exact canonical staging host is server-derived', /staging-branddad-social\.stackstaging\.com/.test(source) && /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/.test(source)],
  ['runner is one-time and stale-lock protected', /get_option\( BDS_STAGING_SEOIM_REPORT/.test(source) && /time\(\) - 300/.test(source)],
  ['existing exact-marked non-admin users are required', /bds_stage_acceptance_a/.test(source) && /bds_stage_acceptance_b/.test(source) && /_bds_staging_auth_fixture/.test(source) && /! user_can\( \$user_a_id, 'manage_options' \)/.test(source)],
  ['fixtures use invalid host and exact marker', /seoim-acceptance\.invalid/.test(source) && /seoim-acceptance-v3/.test(source)],
  ['administrator control hook is verified without invoking it', /admin_control_hook_registered/.test(source) && /has_action\( 'admin_post_bds_seoim_admin_action', 'bds_seoim_admin_action' \)/.test(source)],
  ['owner and foreign-owner paths are both exercised', /owner_summary_allowed/.test(source) && /foreign_summary_denied/.test(source) && /seoim_site_not_found/.test(source)],
  ['fixture entitlement is exact and removed after the run', /bds_staging_seoim_entitle_fixture/.test(source) && /add_filter\( 'bds_seoim_user_entitled'/.test(source) && /remove_filter\( 'bds_seoim_user_entitled'/.test(source)],
  ['job idempotency is verified', /job_idempotency_enforced/.test(source) && /\$job_a === \$job_b/.test(source)],
  ['unsafe URL inputs are exercised', /127\.0\.0\.1/.test(source) && /user:pass/.test(source) && /:8443/.test(source)],
  ['no worker or provider function is invoked', !/bds_seoim_run_jobs\(|bds_seoim_gsc_sync\(|bds_seoim_indexnow_submit\(|wp_safe_remote/i.test(source)],
  ['cleanup is exact and always runs', /BDS_STAGING_SEOIM_MARKER !==/.test(source) && /finally/.test(source) && /bds_staging_seoim_cleanup/.test(source)],
  ['report is boolean and error-code minimized', /array_map\( 'boolval'/.test(source) && /sanitize_key/.test(source) && /array_slice\( \(array\) \$errors, 0, 12 \)/.test(source)],
  ['public report route directly reuses exact-host permission', /permission_callback'\s*=>\s*'bds_staging_seoim_is_host'/.test(source)],
];

let failures = 0;
for (const [name, ok] of checks) {
  if (!ok) {
    failures += 1;
    console.error(`FAIL: ${name}`);
  }
}
if (failures) process.exit(1);
console.log(`PASS ${checks.length}/${checks.length} staging SEO manager acceptance contracts`);

