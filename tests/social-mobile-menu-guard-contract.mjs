import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const source = fs.readFileSync(path.join(root, 'deploy', '011-bds-social-mobile-menu-guard-mu.php'), 'utf8');

assert.match(source, /in_array\( \$host, array\( 'branddad\.social', 'www\.branddad\.social' \), true \)/);
assert.match(source, /\.bds-nav-fix-mobile:not\(\[open\]\) > div\s*\{[\s\S]*?display: none !important;/);
assert.match(source, /\.bds-nav-fix-mobile\[open\] > div\s*\{[\s\S]*?display: flex !important;/);
assert.match(source, /width: min\(18rem, calc\(100vw - 2rem\)\) !important;/);
assert.match(source, /max-height: calc\(100dvh - 5rem\) !important;/);
assert.match(source, /min-height: 44px !important;/);
assert.match(source, /focus-visible/);
assert.doesNotMatch(source, /wp_nav_menu|wp_redirect|wp_safe_redirect|add_filter\(\s*['"]wp_nav_menu/);

console.log('social mobile menu guard contract: PASS');
