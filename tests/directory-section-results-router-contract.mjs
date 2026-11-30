import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const source = fs.readFileSync(path.resolve('deploy/007-bds-directory-section-results-router-mu.php'), 'utf8');

const checks = [
  ['version is explicit', source.includes("define( 'BDS_DIRECTORY_SECTION_RESULTS_ROUTER_VERSION', '0.1.0' )")],
  ['feature defaults off', /defined\( 'BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED' \)[\s\S]*true === BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED/.test(source)],
  ['configured home host is authoritative', /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/.test(source)],
  ['only specialized sections are allowed', /array\( 'events', 'jobs-careers', 'classifieds' \)/.test(source)],
  ['location is mandatory', /! in_array\( \$type, \$allowed_types, true \) \|\| ! \$location_id/.test(source)],
  ['location permits exact positive integers only', /\^\[1-9\]\[0-9\]\{0,9\}\$/.test(source)],
  ['location is 32-bit bounded', source.includes('2147483647')],
  ['keyword is optional and bounded', /bds_directory_section_results_text[\s\S]*'q'[\s\S]*120/.test(source)],
  ['category is positive-id normalized', /positive_id\( bds_directory_section_results_scalar\( 'in_cat' \) \)/.test(source)],
  ['referral token is anchored and bounded', /\^\[A-Za-z0-9\._~-\]\{1,80\}\$/.test(source)],
  ['target is server-derived same-origin path', source.includes("home_url( '/search-result/' )")],
  ['redirect uses safe temporary response', /wp_safe_redirect\( \$target, 302, 'BrandDad Directory' \)/.test(source)],
  ['source page guard prevents loops', source.includes("is_page( 'all-listings' )")],
  ['only GET requests can redirect', /'GET' !== strtoupper\([\s\S]*REQUEST_METHOD/.test(source)],
  ['non-page execution contexts are excluded', /is_admin\(\)[\s\S]*wp_doing_ajax\(\)[\s\S]*wp_doing_cron\(\)[\s\S]*REST_REQUEST[\s\S]*is_feed\(\)/.test(source)],
  ['no legacy URL restamping helper is used', !source.includes('bds_po_url')],
  ['no outbound fetcher exists', !/(wp_remote_get|wp_remote_post|wp_safe_remote_request|curl_exec)\s*\(/.test(source)],
  ['no write or deletion surface exists', !/(update_option|add_option|wp_insert_post|wp_update_post|wp_delete_post|delete_option)\s*\(/.test(source)],
  ['no auth, payment, or secret logic exists', !/(current_user_can|wc_get_order|stripe|api_key|client_secret)/i.test(source)],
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
console.log(`Directory section results router contract passed (${checks.length} assertions).`);
