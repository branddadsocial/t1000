import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const root = new URL('../', import.meta.url);
const renderer = readFileSync(new URL('deploy/assets/bds-smart-profile-qr.js', root), 'utf8');
const encoder = readFileSync(new URL('deploy/assets/qrcode-generator-2.0.4.js', root), 'utf8');
const license = readFileSync(new URL('deploy/assets/qrcode-generator-2.0.4-LICENSE.txt', root), 'utf8');

assert.match(encoder, /Copyright \(c\) 2009 Kazuhiko Arase/);
assert.match(encoder, /var qrcode = function\(\) \{/);
assert.match(license, /MIT License/);
assert.match(license, /Package: qrcode-generator 2\.0\.4/);
assert.match(license, /NPM integrity: sha512-mZSiP6RnbHl4xL2Ap5HfkjLnmxfKcPWpWe\/c\+5XxCuetEenqmNFf1FH\/ftXPCtFG5\/TDobjsjz6sSNL0Sr8Z9g==/);

assert.match(renderer, /\^https:\\\/\\\/directory\\\.branddad\\\.social\\\/go\\\//);
assert.match(renderer, /window\.qrcode\(0, 'M'\)/);
assert.match(renderer, /data:image\/gif;base64,/);
assert.match(renderer, /document\.createElement\('img'\)/);
assert.match(renderer, /replaceChildren\(image\)/);
assert.match(renderer, /branddad-profile-qr\.gif/);
assert.match(renderer, /The profile link still works\./);

assert.doesNotMatch(renderer, /fetch\s*\(/);
assert.doesNotMatch(renderer, /XMLHttpRequest/);
assert.doesNotMatch(renderer, /innerHTML/);
assert.doesNotMatch(renderer, /https?:\/\//);
assert.doesNotMatch(renderer, /eval\s*\(/);

console.log('Smart Profile QR asset contracts passed');
