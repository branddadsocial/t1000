import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const source = fs.readFileSync(path.resolve('deploy/008-bds-directory-free-rsvp-mu.php'), 'utf8');

const checks = [
  ['version is explicit', source.includes("define( 'BDS_DIRECTORY_FREE_RSVP_VERSION', '0.2.0' )")],
  ['feature defaults off', /defined\( 'BDS_DIRECTORY_FREE_RSVP_ENABLED' \)[\s\S]*true === BDS_DIRECTORY_FREE_RSVP_ENABLED/.test(source)],
  ['emergency pause denies writes only', /BDS_DIRECTORY_FREE_RSVP_PAUSED[\s\S]*bds_directory_rsvp_writes_enabled/.test(source)],
  ['RSVP records use a private post type', /register_post_type[\s\S]*'public'\s*=>\s*false[\s\S]*'show_in_rest'\s*=>\s*false/.test(source)],
  ['configured Directory host is authoritative', /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/.test(source)],
  ['event records must be published Directorist listings', /'at_biz_dir' !== get_post_type[\s\S]*'publish' !== get_post_status/.test(source)],
  ['event eligibility adapter defaults deny', /if \( ! bds_directory_rsvp_directorist_event_eligible\( \$event_id \) \)[\s\S]*return false/.test(source)],
  ['event policy filter cannot bypass authoritative adapter', /bds_directory_rsvp_directorist_event_eligible\( \$event_id \)[\s\S]*apply_filters\( 'bds_directory_rsvp_event_eligible', true/.test(source)],
  ['Event adapter uses Directorist supported taxonomy helper', /function_exists\( 'directorist_get_listings_directory_type' \)[\s\S]*directorist_get_listings_directory_type\( \$event_id \)/.test(source)],
  ['Event adapter binds exact id and slug', /BDS_DIRECTORY_FREE_RSVP_EVENT_TYPE_ID', 162[\s\S]*'events' !== \(string\) \$term->slug/.test(source)],
  ['Event adapter requires taxonomy and meta agreement', /\$type_id === \$taxonomy_type && \$type_id === \$meta_type/.test(source)],
  ['organizer requires exact edit_post permission', /current_user_can\( 'edit_post', \$event_id \)/.test(source)],
  ['attendee routes require authentication', /is_user_logged_in\(\) && get_current_user_id\(\) > 0/.test(source)],
  ['public endpoint exposes availability only', source.includes('/rsvp-availability')],
  ['private customer list is me scoped', source.includes("'/me/rsvps'")],
  ['organizer attendee list is exact-event scoped', source.includes("'/me/events/(?P<event_id>\\d+)/attendees'")],
  ['check-in is organizer/event scoped', source.includes("/attendees/(?P<reference>[A-Za-z0-9_-]{32})/check-in")],
  ['request bodies are capped at 8 KB', /length > 8192[\s\S]*strlen\( \$body \) > 8192/.test(source)],
  ['unknown JSON fields are rejected', /array_diff\( array_keys\( \$payload \), \$allowed_keys \)/.test(source)],
  ['strict integer grammar is anchored', /\^\[1-9\]\[0-9\]\*\$/.test(source)],
  ['capacity is bounded', /capacity[\s\S]*1, 10000/.test(source)],
  ['party size is bounded', /max_party_size[\s\S]*1, 10/.test(source)],
  ['registration window is ordered', /\$opens >= \$closes/.test(source)],
  ['configuration uses optimistic revisions', /payload\['revision'\] !== \$current\['revision'\]/.test(source)],
  ['configuration cannot undercut reservations', /\$capacity < \$reserved/.test(source)],
  ['configuration persistence is read back', /bds_rsvp_config_persist_failed/.test(source)],
  ['operations consent must be exact true', /true !== \( \$payload\['event_operations_consent'\]/.test(source)],
  ['consent version and time are recorded', source.includes('_bds_rsvp_consent_version') && source.includes('_bds_rsvp_consented_at')],
  ['idempotency keys are bounded', /Idempotency-Key[\s\S]*\{16,64\}/.test(source)],
  ['idempotency binds account event party and consent', /\$user_id \. '\|' \. \$event_id \. '\|' \. \$party \. '\|' \. BDS_DIRECTORY_FREE_RSVP_CONSENT_VERSION/.test(source)],
  ['idempotency uses server HMAC', /hash_hmac\( 'sha256'[\s\S]*wp_salt\( 'auth' \)/.test(source)],
  ['creation attempts are account rate limited', /count >= 12[\s\S]*5 \* MINUTE_IN_SECONDS[\s\S]*bds_rsvp_rate_limited/.test(source)],
  ['event locks are stale safe', /time\(\) - absint\( \$parts\[0\] \) > 20/.test(source)],
  ['capacity check happens under lock', /try \{[\s\S]*\$reserved \+ \$party > \$config\['capacity'\][\s\S]*wp_insert_post/.test(source)],
  ['stored RSVP fields are verified before capacity changes', /bds_rsvp_persist_failed[\s\S]*add_option\( \$unique_key/.test(source)],
  ['capacity persistence failure cancels the claim', /bds_rsvp_capacity_persist_failed[\s\S]*status[^\n]*cancelled/.test(source)],
  ['one active RSVP per user/event is claimed', source.includes('bds_rsvp_unique_') && source.includes('bds_rsvp_already_exists')],
  ['opaque references use 192 random bits', /random_bytes\( 24 \)/.test(source)],
  ['customer cancellation lookup is author scoped', /bds_directory_rsvp_find\( \$reference, get_current_user_id\(\), 0 \)/.test(source)],
  ['checked-in reservations cannot release capacity', source.includes('bds_rsvp_already_checked_in')],
  ['cancellation releases capacity once under lock', /'active' !== get_post_meta[\s\S]*max\( 0, \$reserved - \$party \)/.test(source)],
  ['cancellation verifies status before releasing capacity', /bds_rsvp_cancel_persist_failed[\s\S]*\$new_reserved/.test(source)],
  ['capacity release failure remains reviewable', /bds_rsvp_release_persist_failed/.test(source)],
  ['check-in refuses inactive records', source.includes('bds_rsvp_inactive')],
  ['check-in records staff server-side', source.includes("'_bds_rsvp_checked_in_by', get_current_user_id()")],
  ['check-in persistence is read back', source.includes('bds_rsvp_checkin_persist_failed')],
  ['organizer identities resolve only for private rows', /bds_directory_rsvp_record\( \$rsvp_id, true \)/.test(source)],
  ['private responses are no-store and noindex', source.includes("'Cache-Control', 'private, no-store, max-age=0'") && source.includes("'X-Robots-Tag', 'noindex, nofollow'")],
  ['public availability has no email/name/count fields', !/public_response\([^;]*(email|attendee|reserved)/s.test(source)],
  ['no payment or order integration exists', !/(wc_get_order|wc_create_order|\bstripe_[a-z]|payment_intent|connected_account_id)/i.test(source)],
  ['no outbound network or messaging exists', !/(wp_remote_|curl_exec|wp_mail|sendgrid|twilio)/i.test(source)],
  ['no upload export or QR surface exists', !/(\$_FILES|media_handle_upload|fputcsv|Content-Disposition|qrcode|qr_code)/i.test(source)],
  ['no hard deletion exists', !/(wp_delete_post|delete_user|DELETE FROM)/i.test(source)],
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
console.log(`Directory free RSVP contract passed (${checks.length} assertions).`);
