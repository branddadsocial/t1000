import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import path from 'node:path';

const source = readFileSync(path.resolve('deploy/000-bds-directory-preloader-release-mu.php'), 'utf8');

assert.match(source, /BDS_DIRECTORY_PRELOADER_RELEASE_VERSION', '0\.1\.0'/);
assert.match(source, /wp_parse_url\( home_url\( '\/' \), PHP_URL_HOST \)/);
assert.match(source, /directory\.branddad\.social/);
assert.match(source, /document\.getElementById\('theme-preloader'\)/);
assert.match(source, /DOMContentLoaded/);
assert.match(source, /window\.addEventListener\('load'/);
assert.match(source, /window\.setTimeout\(releasePreloader,3500\)/);
assert.match(source, /preloader\.hidden=true/);
assert.match(source, /pointer-events:none!important/);
assert.doesNotMatch(source, /\$_(?:GET|POST|REQUEST|COOKIE|SERVER)\b/);
assert.doesNotMatch(source, /wp_remote_|curl_exec|wpdb|update_option|add_option|delete_option/);
assert.doesNotMatch(source, /current_user_can|wp_create_nonce|check_ajax_referer/);

console.log('Directory preloader release contract passed (12 assertions).');
