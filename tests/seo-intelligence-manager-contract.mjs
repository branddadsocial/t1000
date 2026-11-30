import fs from 'node:fs';

const source = fs.readFileSync(new URL('../deploy/013-bds-seo-intelligence-manager-mu.php', import.meta.url), 'utf8');
const design = fs.readFileSync(new URL('../BRANDDAD_SEO_MANAGER_SECURE_DESIGN.md', import.meta.url), 'utf8');
const auditFunction = source.slice(source.indexOf('function bds_seoim_audit'), source.indexOf('function bds_seoim_url_hash'));

const checks = [
  ['version and six private data stores exist', /BDS_SEOIM_VERSION', '0\.1\.2'/.test(source) && /bds_seo_(sites|urls|links|metrics|jobs|audit)/.test(source)],
  ['canonical host is derived from home_url', /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/.test(source)],
  ['public URL policy rejects credentials, IP literals, and nonstandard ports', /isset\( \$parts\['user'\] \).*isset\( \$parts\['pass'\] \)/s.test(source) && /FILTER_VALIDATE_IP/.test(source) && /8443/.test(fs.readFileSync(new URL('./seo-intelligence-manager-test.php', import.meta.url), 'utf8'))],
  ['same-host fetch is capped and redirect-free', /limit_response_size'\s*=>\s*BDS_SEOIM_MAX_HTML/.test(source) && /'redirection'\s*=>\s*0/.test(source) && /bds_seoim_safe_public_url\( \$row\['url'\], \$row\['host'\] \)/.test(source)],
  ['admin and owner routes use named permission callbacks', !/permission_callback'\s*=>\s*'__return_true'/.test(source) && /bds_seoim_admin_permission/.test(source) && /bds_seoim_user_permission/.test(source)],
  ['customer rows are derived from current user ownership', /\$user_id\s*=\s*get_current_user_id\(\)/.test(source) && /WHERE owner_user_id=%d/.test(source)],
  ['write body is bounded and input fields are allowlisted', /BDS_SEOIM_MAX_BODY/.test(source) && /authorization_confirmed/.test(source) && /permission_level/.test(source)],
  ['jobs are idempotent, bounded, locked, and retry-capped', /UNIQUE KEY idempotency_key/.test(source) && /BDS_SEOIM_MAX_JOBS_RUN/.test(source) && /status='pending'/.test(source) && /max_attempts/.test(source)],
  ['daily crawl and provider budgets are enforced before execution', /function bds_seoim_job_budget_allowed/.test(source) && /daily_fetch_limit,daily_provider_limit/.test(source) && /seoim_provider_budget_exhausted/.test(source) && /attempt=GREATEST\(0,attempt-1\)/.test(source)],
  ['connected customer home monitors are queued on the daily schedule', /function bds_seoim_enqueue_customer_monitors/.test(source) && /authorization_status='declared'/.test(source) && /bds_seoim_enqueue_customer_monitors\( 100 \)/.test(source)],
  ['official fixed provider endpoints are used', source.includes('https://api.indexnow.org/indexnow') && source.includes('https://www.googleapis.com/webmasters/v3/sites/') && source.includes('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect')],
  ['provider responses are size-capped and JSON schema-gated', /limit_response_size/.test(source) && /function bds_seoim_remote_json/.test(source) && /application\/json/.test(source)],
  ['unsupported generic Google Indexing API is absent', !source.includes('indexing.googleapis.com') && !source.includes('urlNotifications:publish')],
  ['provider credentials are server-side and never accepted by REST', /BDS_SEO_GSC_CLIENT_SECRET/.test(source) && !/get_param\(\s*['"](?:key|secret|token)/.test(source)],
  ['provider bodies and tokens are not written to audit', /array\( 'status', 'task', 'source', 'reason', 'revision' \)/.test(auditFunction) && !/token|body|credential|email|query_text/i.test(auditFunction)],
  ['news sitemap is bounded to recent published editorial posts', /branddad-news-sitemap\.xml/.test(source) && /48 hours ago/.test(source) && /posts_per_page'\s*=>\s*1000/.test(source)],
  ['Search Console sitemap status and submit are separated', /function bds_seoim_gsc_sitemaps/.test(source) && /BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT/.test(source) && /'method'\s*=>\s*'PUT'/.test(source)],
  ['verified metrics are distinguished from estimates', /'verified'\s*=>\s*true/.test(source) && /'estimated'\s*=>\s*false/.test(source) && /Unknown is not treated as unindexed/.test(source)],
  ['deny-only emergency controls are revisioned and allowlisted', /seo\/controls/.test(source) && /seoim_stale_revision/.test(source) && /array\( 'crawl', 'providers', 'recommendations' \)/.test(source)],
  ['admin operations are POST-only capability and nonce protected', /admin_post_bds_seoim_admin_action/.test(source) && /'POST' !== \$method/.test(source) && /current_user_can\( 'manage_options' \)/.test(source) && /check_admin_referer\( 'bds_seoim_admin_action' \)/.test(source)],
  ['admin operations are body capped rate limited and task allowlisted', /BDS_SEOIM_ADMIN_MAX_BODY/.test(source) && /bds_seoim_admin_rate_limit/.test(source) && /array\( 'discover', 'worker', 'pause_all', 'resume_all' \)/.test(source)],
  ['admin operations redirect only to fixed local status codes', /wp_safe_redirect\( admin_url\( 'tools\.php\?page=branddad-seo-intelligence&seoim_status='/.test(source) && /\$notices = array\(/.test(source)],
  ['customer summary rechecks entitlement and exact owner and removes global configuration', /bds_seoim_rest_me_summary[\s\S]*bds_seoim_user_entitled/.test(source) && /WHERE id=%d AND owner_user_id=%d/.test(source) && /unset\( \$summary\['providers'\], \$summary\['controls'\], \$summary\['schedules'\] \)/.test(source)],
  ['existing customer site can be updated at the five-site ceiling', /SELECT id FROM \{\$tables\['sites'\]\} WHERE owner_user_id=%d AND host=%s/.test(source) && /if \( ! \$existing && \$count >= 5 \)/.test(source)],
  ['provider adapters fail closed instead of inventing integrations', /adapter_required/.test(source) && /retained_no_spam_automation/.test(source)],
  ['secure design documents DFD, authz, SSRF, cost controls, admin actions, abuse cases, and residual blockers', /Data-flow and trust boundaries/.test(design) && /Authentication and authorization/.test(design) && /SSRF/.test(design) && /Jobs, budgets, and safe automation/.test(design) && /Administrator operational controls/.test(design) && /Abuse twin/.test(design) && /Residual risks/.test(design)],
  ['JAP is not referenced or modified', !/JustAnotherPanel|\bJAP\b|service\s*id/i.test(source)],
];

let failures = 0;
for (const [name, ok] of checks) {
  if (!ok) {
    failures += 1;
    console.error(`FAIL: ${name}`);
  }
}
if (failures) process.exit(1);
console.log(`PASS ${checks.length}/${checks.length} SEO intelligence manager contracts`);

