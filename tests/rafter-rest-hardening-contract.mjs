import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname.replace(/^\/(.:)/, '$1');
const deploy = join(root, 'deploy');
const phpFiles = readdirSync(deploy).filter((name) => name.endsWith('.php'));

for (const name of phpFiles) {
  const source = readFileSync(join(deploy, name), 'utf8');
  assert.equal(
    source.includes("'permission_callback' => '__return_true'"),
    false,
    `${name} must not bypass the WordPress REST permission callback`,
  );
}

const creators = readFileSync(join(deploy, '003-bds-directory-creator-discovery-mu.php'), 'utf8');
assert.match(creators, /permission_callback'\s*=>\s*'bds_creator_discovery_public_read_permission'/);
assert.match(creators, /return 'GET' === strtoupper\( \$request->get_method\(\) \);/);

const rsvp = readFileSync(join(deploy, '008-bds-directory-free-rsvp-mu.php'), 'utf8');
assert.match(rsvp, /permission_callback'\s*=>\s*'bds_directory_rsvp_availability_permission'/);
assert.match(rsvp, /return 'GET' === strtoupper\( \$request->get_method\(\) \);/);

const sales = readFileSync(join(deploy, 'bds-sales-assistant-api-mu.php'), 'utf8');
assert.match(sales, /permission_callback'\s*=>\s*'bds_sales_assistant_catalog_permission'/);
assert.match(sales, /permission_callback'\s*=>\s*'bds_sales_assistant_chat_permission'/);
assert.match(sales, /function bds_sales_assistant_chat_permission[\s\S]*?'POST' !== strtoupper/);
assert.match(sales, /function bds_sales_assistant_chat_permission[\s\S]*?bds_sales_assistant_ready\(\)/);
assert.match(sales, /function bds_sales_assistant_chat_permission[\s\S]*?bds_sales_assistant_origin_allowed\(\)/);
assert.match(sales, /function bds_sales_assistant_chat_permission[\s\S]*?CONTENT_LENGTH[\s\S]*?16384/);

const staging = phpFiles.filter((name) => /staging.*acceptance|staging-launch-products-fixture/.test(name));
for (const name of staging) {
  const source = readFileSync(join(deploy, name), 'utf8');
  if (!source.includes('register_rest_route')) continue;
  assert.doesNotMatch(source, /permission_callback'\s*=>\s*'__return_true'/, `${name} must repeat its exact-host gate`);
  assert.match(source, /'methods'\s*=>\s*'GET'/, `${name} report must remain read-only`);
  const callbacks = [...source.matchAll(/permission_callback'\s*=>\s*'([^']+)'/g)].map((match) => match[1]);
  assert.ok(callbacks.length > 0, `${name} report must have an explicit permission callback`);
  for (const callback of callbacks) {
    assert.match(callback, /_is_host$/, `${name} must use its exact-host predicate as the permission callback`);
    assert.match(source, new RegExp(`function\\s+${callback.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\s*\\(`));
  }
}

console.log(`Rafter REST hardening contract passed (${phpFiles.length} deployable files checked).`);
