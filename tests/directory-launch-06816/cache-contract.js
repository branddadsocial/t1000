const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..', 'deploy', 'directory', 'mu-plugins-cache-hotfix');
const early = fs.readFileSync(path.join(root, 'aaa-bd-eco-early-html.php'), 'utf8');
const writer = fs.readFileSync(path.join(root, 'bd-ecosystem-perf-mu.php'), 'utf8');

function requireText(source, text, label) {
  if (!source.includes(text)) {
    throw new Error(`Missing ${label}: ${text}`);
  }
}

requireText(early, "Version: 1.1.63", 'early cache release');
requireText(writer, "Version: 1.1.67", 'cache writer release');
requireText(early, "prod1201dir06816", 'early cache generation');
requireText(writer, "prod1201dir06816", 'writer cache generation');
requireText(early, 'all-categories|all-locations', 'early index path allowlist');
requireText(writer, 'all-categories|all-locations', 'writer index path allowlist');
requireText(early, 'branddad-directory-redesign', 'current home shell marker');
requireText(early, 'id="bdd-title"', 'current home primary-heading marker');
requireText(early, 'bds-wah__title', 'early current-home section-heading normalization');
requireText(writer, 'bds-wah__title', 'writer current-home section-heading normalization');
requireText(writer, "'/all-categories/'", 'category index warmer');
requireText(writer, "'/all-locations/'", 'location index warmer');
requireText(writer, "bd_eco_early_html_home_cache_ok( $html )", 'matching home validation on late cache path');
requireText(writer, "$writable = ( '/' === $path )", 'exact root-path cache writer fallback');

if (early.includes("prod1119convh1") || writer.includes("prod1119convh1")) {
  throw new Error('Old cache generation is still active.');
}

console.log('Directory cache compatibility contract: PASS');
