import fs from 'node:fs';

const source = fs.readFileSync('deploy/bds-000-staging-paid-receipt-acceptance-mu.php', 'utf8');
const checks = [
  ['exact canonical staging host is server-derived', /staging-branddad-social\.stackstaging\.com[\s\S]*wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/.test(source)],
  ['runner is one-time and stale-lock bounded', /get_option\( BDS_STAGING_RECEIPT_ACCEPTANCE_REPORT[\s\S]*add_option\( \$lock[\s\S]*time\(\) - 300/.test(source)],
  ['fixtures require exact existing staging user markers', source.includes("bds_stage_acceptance_a") && source.includes("bds_stage_acceptance_b") && (source.match(/_bds_staging_auth_fixture/g) || []).length >= 2],
  ['orders use a synthetic no-gateway method', /bds_staging_synthetic_no_gateway/.test(source) && !/payment_complete\(|process_payment\(|wp_remote_|curl_/.test(source)],
  ['owner foreign unpaid nonce logout and admin paths are exercised', /paid_owner_authorized[\s\S]*foreign_owner_denied[\s\S]*unpaid_owner_denied[\s\S]*invalid_nonce_denied[\s\S]*logged_out_denied[\s\S]*shop_manager_authorized/.test(source)],
  ['temporary capability is always restored', /finally[\s\S]*remove_cap\( 'manage_woocommerce' \)[\s\S]*fixture_capability_restored/.test(source)],
  ['orders delete only after exact marker verification', /function bds_staging_receipt_acceptance_delete_order[\s\S]*BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER[\s\S]*\$order->delete\( true \)/.test(source)],
  ['product delete rechecks the exact marker', /BDS_STAGING_RECEIPT_ACCEPTANCE_MARKER === \(string\) \$product->get_meta[\s\S]*wp_delete_post\( \$product_id, true \)/.test(source)],
  ['public report is a fixed boolean and error-code DTO', /array_intersect_key\( array_map\( 'boolval'[\s\S]*array_slice\( \(array\) \$errors, 0, 12 \)[\s\S]*rest_ensure_response/.test(source)],
  ['route accepts no caller-selected object', !/\$_(?:GET|POST|REQUEST)|get_param\(|get_json_params\(/.test(source)],
  ['staging helper is not a production manifest artifact', !fs.readFileSync('SHA256SUMS.txt', 'utf8').includes('bds-000-staging-paid-receipt-acceptance-mu.php')],
];

let failures = 0;
for (const [name, ok] of checks) {
  if (!ok) {
    failures += 1;
    console.error(`FAIL: ${name}`);
  } else {
    console.log(`PASS: ${name}`);
  }
}
if (failures) process.exit(1);

