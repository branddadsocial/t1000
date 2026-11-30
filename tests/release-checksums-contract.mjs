import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { basename } from 'node:path';

const root = new URL('../', import.meta.url);

function sha256(path) {
  // Deployment PHP is UTF-8 text. Hash its canonical LF representation so a
  // Windows checkout cannot invalidate a reviewed artifact solely by applying
  // CRLF translation. No other byte or whitespace normalization is permitted.
  const canonical = Buffer.from(
    readFileSync(path).toString('latin1').replace(/\r\n/g, '\n'),
    'latin1',
  );
  return createHash('sha256').update(canonical).digest('hex').toUpperCase();
}

function verifyManifest(manifestName) {
  const manifestPath = new URL(manifestName, root);
  const rows = readFileSync(manifestPath, 'utf8')
    .split(/\r?\n/)
    .filter(Boolean)
    .map((line) => {
      const match = line.match(/^([A-F0-9]{64}) {2}([a-z0-9-]+\.php)$/);
      assert.ok(match, `${manifestName} has a malformed line: ${line}`);
      return { expected: match[1], file: match[2] };
    });

  assert.ok(rows.length > 0, `${manifestName} must not be empty`);
  const names = rows.map(({ file }) => file);
  assert.equal(new Set(names).size, names.length, `${manifestName} contains duplicate filenames`);

  for (const { expected, file } of rows) {
    const sourcePath = new URL(`deploy/${file}`, root);
    assert.equal(sha256(sourcePath), expected, `${basename(file)} checksum is stale`);
  }
}

function verifyAssetManifest() {
  const manifestName = 'ASSET_SHA256SUMS.txt';
  const rows = readFileSync(new URL(manifestName, root), 'utf8')
    .split(/\r?\n/)
    .filter(Boolean)
    .map((line) => {
      const match = line.match(/^([A-F0-9]{64}) {2}(assets\/[A-Za-z0-9.-]+\.(?:js|txt))$/);
      assert.ok(match, `${manifestName} has a malformed line: ${line}`);
      return { expected: match[1], file: match[2] };
    });

  assert.equal(rows.length, 3, `${manifestName} must cover the complete pinned QR asset set`);
  const names = rows.map(({ file }) => file);
  assert.equal(new Set(names).size, names.length, `${manifestName} contains duplicate filenames`);
  assert.deepEqual(
    names.sort(),
    [
      'assets/bds-smart-profile-qr.js',
      'assets/qrcode-generator-2.0.4-LICENSE.txt',
      'assets/qrcode-generator-2.0.4.js',
    ],
    `${manifestName} must not omit or add an unreviewed QR asset`,
  );

  for (const { expected, file } of rows) {
    assert.equal(sha256(new URL(`deploy/${file}`, root)), expected, `${basename(file)} checksum is stale`);
  }
}

verifyManifest('SHA256SUMS.txt');
verifyManifest('STAGING_SHA256SUMS.txt');
verifyAssetManifest();

const stagingRows = readFileSync(new URL('STAGING_SHA256SUMS.txt', root), 'utf8');
const productionRows = readFileSync(new URL('SHA256SUMS.txt', root), 'utf8');
assert.match(stagingRows, /bds-customer-status-api-mu\.php/);
assert.match(stagingRows, /bds-000-staging-admin-storefront-access-mu\.php/);
assert.match(stagingRows, /bds-000-staging-subscription-lifecycle-acceptance-mu\.php/);
assert.match(stagingRows, /bds-000-staging-report-stages-acceptance-mu\.php/);
assert.match(stagingRows, /013-bds-seo-intelligence-manager-mu\.php/);
assert.match(stagingRows, /bds-000-staging-seo-manager-acceptance-mu\.php/);
assert.match(productionRows, /00-bds-directory-import-retirement-guard-mu\.php/);
assert.match(productionRows, /000-bds-directory-preloader-release-mu\.php/);
assert.match(productionRows, /000-bds-directory-smart-profile-links-mu\.php/);
assert.match(productionRows, /003-bds-directory-creator-discovery-mu\.php/);
assert.match(productionRows, /004-bds-local-control-plane-mu\.php/);
assert.match(productionRows, /005-bds-ai-video-jobs-mu\.php/);
assert.match(productionRows, /006-bds-video-editor-projects-mu\.php/);
  assert.match(productionRows, /007-bds-directory-section-results-router-mu\.php/);
  assert.match(productionRows, /008-bds-directory-free-rsvp-mu\.php/);
  assert.match(productionRows, /009-bds-directory-external-ticket-cta-mu\.php/);
  assert.match(productionRows, /010-bds-directory-free-listing-guard-mu\.php/);
assert.match(productionRows, /001-bds-directory-device-router-mu\.php/);
assert.match(productionRows, /002-bds-directory-social-analytics-mu\.php/);
assert.match(productionRows, /013-bds-seo-intelligence-manager-mu\.php/);
assert.match(productionRows, /zzzzz-bds-dfy-official-promotion-hotfix-mu\.php/);
assert.match(productionRows, /bds-retired-product-catalog-exclusion-mu\.php/);
assert.doesNotMatch(
	productionRows,
  /bds-000-staging-report-stages-acceptance-mu\.php/,
  'staging-only acceptance helper must not enter the production checksum manifest',
);
assert.doesNotMatch(
  productionRows,
  /bds-000-staging-seo-manager-acceptance-mu\.php/,
  'SEO staging-only acceptance helper must not enter the production checksum manifest',
);
assert.doesNotMatch(productionRows, /bds-000-staging-[a-z0-9-]+\.php/, 'staging-only helper must not enter the production checksum manifest');

console.log('release checksum contracts passed');
