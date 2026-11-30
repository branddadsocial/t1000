import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const source = fs.readFileSync(path.resolve('deploy/009-bds-directory-external-ticket-cta-mu.php'), 'utf8');

const checks = [
  ['version is explicit', source.includes("define( 'BDS_DIRECTORY_EXTERNAL_TICKET_CTA_VERSION', '0.1.0' )")],
  ['feature defaults off', /defined\( 'BDS_DIRECTORY_EXTERNAL_TICKET_CTA_ENABLED' \)[\s\S]*true === BDS_DIRECTORY_EXTERNAL_TICKET_CTA_ENABLED/.test(source)],
  ['configured host is authoritative', /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/.test(source)],
  ['published Directorist listing is required', /'at_biz_dir' !== get_post_type[\s\S]*'publish' !== get_post_status/.test(source)],
  ['supported Directorist type helper is required', /function_exists\( 'directorist_get_listings_directory_type' \)[\s\S]*directorist_get_listings_directory_type\( \$listing_id \)/.test(source)],
  ['exact Event id and slug are required', /BDS_DIRECTORY_EXTERNAL_TICKET_EVENT_TYPE_ID', 162[\s\S]*'events' !== \(string\) \$term->slug/.test(source)],
  ['taxonomy and meta must agree', /\$type_id !== \$taxonomy_type \|\| \$type_id !== \$meta_type/.test(source)],
  ['policy filter runs only after authoritative proof', /\$type_id !== \$taxonomy_type[\s\S]*apply_filters\( 'bds_directory_external_ticket_event_allowed', true/.test(source)],
  ['native Directorist custom URL keys are used', source.includes("'_custom-url'") && source.includes("'custom-url'")],
  ['URL is scalar and length bounded', /! is_scalar\( \$value \)[\s\S]*strlen\( \$url \) > 2048/.test(source)],
  ['HTTPS is mandatory', /'https' !== strtolower/.test(source)],
  ['embedded credentials are denied', /isset\( \$parts\['user'\] \)[\s\S]*isset\( \$parts\['pass'\] \)/.test(source)],
  ['nonstandard ports are denied', /443 !== absint\( \$parts\['port'\] \)/.test(source)],
  ['WordPress HTTP URL validation is mandatory', /wp_http_validate_url\( \$url \)/.test(source)],
  ['Directory self-link is denied', /\$destination_host === rtrim\( \$directory_host/.test(source)],
  ['only the exact native Event field is suppressed', /'custom-url' !== \(string\) \( \$data\['field_key'\]/.test(source)],
  ['CTA output is explicitly marked', source.includes('data-bds-external-ticket-cta="0.1.0"')],
  ['external control disclosure is present', source.includes('They control pricing, availability, payment, refunds, and terms.')],
  ['link uses safe external relationship', source.includes('rel="noopener noreferrer nofollow external"')],
  ['URL output is escaped', /href="' \. esc_url\( \$url \)/.test(source)],
  ['mobile layout is explicit', source.includes('@media(max-width:640px)') && source.includes('width:100%')],
  ['no request query or Host trust exists', !/(\$_GET|\$_POST|\$_REQUEST|HTTP_HOST)/.test(source)],
  ['no database write exists', !/(update_post_meta|add_post_meta|wp_insert_post|wp_update_post|delete_post_meta|\$wpdb)/.test(source)],
  ['no outbound fetch or messaging exists', !/(wp_remote_|curl_exec|wp_mail|sendgrid|twilio)/i.test(source)],
  ['no commerce or payment integration exists', !/(wc_get_order|wc_create_order|woocommerce_|stripe_|payment_intent|connected_account)/i.test(source)],
  ['no upload or deletion surface exists', !/(\$_FILES|media_handle_upload|wp_delete_post|DELETE FROM)/i.test(source)],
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
console.log(`Directory external ticket CTA contract passed (${checks.length} assertions).`);
