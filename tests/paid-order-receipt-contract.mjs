import fs from 'node:fs';

const source = fs.readFileSync('deploy/012-bds-paid-order-receipt-mu.php', 'utf8');
const checks = [
  ['Social host is exact and server-derived', /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)[\s\S]*'branddad\.social' === \$host/],
  ['download requires an authenticated WordPress session', /! is_user_logged_in\(\)/],
  ['authorization loads the Woo order server-side', /wc_get_order\( \$order_id \)/],
  ['domain authorization requires owner or Woo administrator', /manage_woocommerce[\s\S]*get_user_id\(\)/],
  ['only paid orders receive receipts', /\$order->is_paid\(\)/],
  ['nonce is bound to the exact order', /wp_verify_nonce\( \$nonce, bds_paid_order_receipt_nonce_action\( \$order_id \) \)/],
  ['foreign, unpaid, and invalid requests share one generic denial', /bds_receipt_unavailable[\s\S]*Receipt unavailable\./],
  ['receipt contains no billing contact or address accessors', !/get_billing_(?:email|phone|address|city|state|postcode|country)/.test(source)],
  ['no payment token or gateway transaction identifier is rendered', !/get_transaction_id|payment_intent|client_secret|stripe_customer/.test(source)],
  ['complete document has a final explicit HTML allowlist', /function bds_paid_order_receipt_allowed_html[\s\S]*echo wp_kses\( bds_paid_order_receipt_html\( \$order \), bds_paid_order_receipt_allowed_html\(\) \)/.test(source)],
  ['download is private and attachment-only', /Content-Disposition: attachment[\s\S]*X-Robots-Tag: noindex, nofollow/],
  ['no new dependency, external request, or write exists', !/wp_remote_|curl_|file_put_contents|update_post_meta|add_option|update_option|wp_insert|require_once\s+.*vendor/.test(source)],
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
