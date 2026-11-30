import fs from 'node:fs';

const source = fs.readFileSync('deploy/010-bds-directory-free-listing-guard-mu.php', 'utf8');

const checks = [
  ['version is explicit', /BDS_DIRECTORY_FREE_LISTING_GUARD_VERSION', '0\.1\.0'/.test(source)],
  ['guard is Directory-host bound', /directory\.branddad\.social/.test(source) && /home_url/.test(source)],
  ['admin ajax cron and REST are excluded', /is_admin\(\)[\s\S]*wp_doing_ajax\(\)[\s\S]*wp_doing_cron\(\)[\s\S]*REST_REQUEST/.test(source)],
  ['only GET and POST are eligible', /in_array\( \$method, array\( 'GET', 'POST' \), true \)/.test(source)],
  ['request path and scalar GET or POST tier are normalized', /REQUEST_URI[\s\S]*wp_parse_url[\s\S]*\$_GET\['tier'\][\s\S]*\$_POST\['tier'\][\s\S]*is_scalar[\s\S]*sanitize_key/.test(source)],
  ['match is exact retired path and tier', /'\/membership-checkout' === \$path && 'activation' === \$tier/.test(source)],
  ['redirect is fixed same-origin free listing with POST-safe status', /'POST' ===[\s\S]*\? 303 : 302[\s\S]*wp_safe_redirect\( home_url\( '\/add-listing\/' \), \$status/.test(source)],
  ['redirect runs before checkout handlers', /template_redirect', 'bds_directory_free_listing_guard_redirect', 1/.test(source)],
  ['presentation is limited to two approved pages', /select-your-plan[\s\S]*featured-advertising/.test(source)],
  ['all retired checkout anchors are replaced', /membership-checkout[\s\S]*tier=activation[\s\S]*List my business free/.test(source)],
  ['legacy card and comparison column are removed', /older activation plan[\s\S]*card\.remove\(\)[\s\S]*bds-mt-compare__table/.test(source)],
  ['no product order entitlement or user mutation is present', !/wc_create_order|wp_insert_user|update_user_meta|update_post_meta|wp_delete_post|wp_delete_user|set_price|payment_complete/.test(source)],
];

let failures = 0;
for (const [label, pass] of checks) {
  console.log(`${pass ? 'PASS' : 'FAIL'} ${label}`);
  if (!pass) failures += 1;
}

if (failures) process.exit(1);
console.log(`\nDirectory free-listing guard contract passed (${checks.length} assertions).`);
