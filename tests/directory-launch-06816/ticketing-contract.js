const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..', '..', 'deploy', 'directory', 'branddad-directory-experience');
const php = fs.readFileSync(path.join(root, 'includes', 'ticketing.php'), 'utf8');
const release = fs.readFileSync(path.join(__dirname, '..', '..', 'docs', 'RELEASE-0.68.0.md'), 'utf8');

const required = [
  "BDD_STRIPE_TICKETING_ENABLED') || BDD_STRIPE_TICKETING_ENABLED !== true",
  'START TRANSACTION',
  'COMMIT',
  'ROLLBACK',
  'FOR UPDATE',
  'sold+reserved+',
  'bdd_ticket_holds',
  'bdd_ticket_orders',
  'bdd_stripe_events',
  'Idempotency-Key',
  "metadata[hold_token]",
  "checkout.session.expired",
  "checkout.session.completed",
  "charge.refunded",
  "charge.dispute.created",
  "charge.dispute.closed",
  'verify_stripe_signature',
  'hash_equals',
  'BDD_STRIPE_CONNECT_TEST_SECRET_KEY',
  'BDD_STRIPE_CONNECT_TEST_WEBHOOK_SECRET',
  "str_starts_with($secret, 'rk_test_')",
  "str_starts_with($secret, 'rk_live_')",
];

for (const marker of required) {
  if (!php.includes(marker)) {
    throw new Error(`Missing ticketing safety marker: ${marker}`);
  }
}

if (php.includes("update_post_meta($event_post_id, '_bdd_ticket_sold'")) {
  throw new Error('Non-atomic post-meta sold counter must not remain.');
}

if (!release.includes('Keeps `BDD_STRIPE_TICKETING_ENABLED` false')) {
  throw new Error('Release notes must retain the fail-closed launch gate.');
}

let sold = 0;
let reserved = 0;
const capacity = 1;
const reserve = (quantity) => {
  if (sold + reserved + quantity > capacity) return false;
  reserved += quantity;
  return true;
};

if (!reserve(1) || reserve(1)) {
  throw new Error('The conditional-reservation model did not reject a concurrent oversell.');
}

reserved -= 1;
if (!reserve(1)) {
  throw new Error('Released inventory was not reservable.');
}
reserved -= 1;
sold += 1;
if (reserve(1)) {
  throw new Error('Sold inventory was incorrectly reservable.');
}

console.log('Ticketing contract checks passed.');
