'use strict';

const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..', '..', 'deploy', 'directory', 'branddad-directory-experience');
const php = fs.readFileSync(path.join(root, 'branddad-directory-experience.php'), 'utf8');
const css = fs.readFileSync(path.join(root, 'assets', 'directory.css'), 'utf8');
const finder = fs.readFileSync(path.join(root, 'assets', 'finder.js'), 'utf8');
const categories = fs.readFileSync(path.join(root, 'assets', 'category-results.js'), 'utf8');
const locationCategories = fs.readFileSync(path.join(root, 'assets', 'location-first-categories.js'), 'utf8');
const listingStudio = fs.readFileSync(path.join(root, 'assets', 'listing-studio.js'), 'utf8');
const ownerDashboard = fs.readFileSync(path.join(root, 'assets', 'owner-dashboard.js'), 'utf8');
const profile = fs.readFileSync(path.join(root, 'assets', 'listing-profile.js'), 'utf8');
const assistant = fs.readFileSync(path.join(root, 'assets', 'assistant-dialog.js'), 'utf8');
const logoPath = path.join(root, 'assets', 'branddad-logo-compact.png');
const whiteLogoPath = path.join(root, 'assets', 'branddad-logo-white-compact.png');

function requireMatch(source, pattern, label) {
  if (!pattern.test(source)) throw new Error(`Navigation contract failed: ${label}`);
}

function requireAbsent(source, pattern, label) {
  if (pattern.test(source)) throw new Error(`Navigation contract failed: ${label}`);
}

if (!php.startsWith('<?php')) {
  throw new Error('Navigation contract failed: no plaintext may precede the PHP opening tag');
}
const directorySuiteOccurrences = (php.match(/32733848-06ea-47ad-bff9-4a95b9a0e3c1/g) || []).length;
if (directorySuiteOccurrences !== 1) {
  throw new Error(`Navigation contract failed: expected one Directory Suite constant, found ${directorySuiteOccurrences}`);
}
requireMatch(php, /'business'\s*=>\s*\$add_listing_url/, 'business submission route');
requireMatch(php, /'events'\s*=>\s*add_query_arg\('directory_type',\s*'events'/, 'event submission route');
requireMatch(php, /'jobs'\s*=>\s*add_query_arg\('directory_type',\s*'jobs-careers'/, 'job submission route');
requireMatch(php, /'classifieds'\s*=>\s*add_query_arg\('directory_type',\s*'classifieds'/, 'classified submission route');
requireMatch(php, /const FORMWISE_SALES_URL = 'https:\/\/ai\.branddad\.social\/toolsets\/32733848-06ea-47ad-bff9-4a95b9a0e3c1'/, 'Domain-restricted Directory-only FormWise suite');
requireAbsent(php, /allow="[^"]*microphone/, 'inactive FormWise microphone permission remains');
requireAbsent(php, /FormWise AI Listing Studio/i, 'public provider-branded Listing Studio copy remains');
requireMatch(php, />BrandDad AI Listing Studio</, 'white-labeled Listing Studio copy');
requireMatch(php, /href="#bdd-ai-listing-studio-embed">Start AI Listing Studio</, 'Listing Studio stays on the Directory page');
requireMatch(php, /id="bdd-current-plans"/, 'clean current-plans destination');
requireMatch(php, /\$plans\s*=\s*home_url\('\/select-your-plan\/#bdd-current-plans'\)/, 'shared navigation uses clean plans section');
requireMatch(php, /\$plans_url\s*=\s*home_url\('\/select-your-plan\/#bdd-current-plans'\)/, 'homepage and owner plans links use clean plans section');
requireMatch(php, /add_query_arg\('tier',\s*'activation',\s*home_url\('\/membership-checkout\/'\)\)/, 'fixed Activation checkout destination');
requireMatch(php, /add_query_arg\('tier',\s*'pro',\s*home_url\('\/membership-checkout\/'\)\)/, 'fixed Business Pro checkout destination');
requireMatch(php, /add_query_arg\('tier',\s*'elite',\s*home_url\('\/membership-checkout\/'\)\)/, 'fixed Network Elite checkout destination');
requireMatch(php, /Paid access activates only after the payment processor confirms payment/, 'processor-confirmation disclosure');
requireMatch(php, /monthly plans renew automatically until canceled/, 'renewal disclosure');
requireMatch(php, /function render_directory_footer\(\): string/, 'shared footer helper');
requireMatch(php, /function render_directory_header\(string \$current_type = '', bool \$business_owner = false\): string/, 'shared responsive header helper');
if (!fs.existsSync(logoPath) || fs.statSync(logoPath).size < 1000) {
  throw new Error('Navigation contract failed: production BrandDad logo asset');
}
if (!fs.existsSync(whiteLogoPath) || fs.statSync(whiteLogoPath).size < 1000) {
  throw new Error('Navigation contract failed: white BrandDad logo asset');
}
requireMatch(css, /\.bdd-brand__mark[^}]*branddad-logo-compact\.png/s, 'official logo in Directory header');
requireMatch(css, /\.bdd-ai-fab__icon[^}]*branddad-logo-white-compact\.png/s, 'white logo on blue Directory concierge');
requireMatch(css, /\.bdd-footer__grid[^}]*branddad-logo-compact\.png/s, 'official logo in Directory footer');
requireAbsent(css, /\.bdd-ai-fab__icon[^}]*branddad-logo-compact\.png/s, 'blue-on-blue Directory concierge logo');
requireMatch(php, /function specialized_section_canonical\(string \$url\): string/, 'specialized canonical');
requireMatch(php, /function specialized_section_robots\(array \$robots\): array/, 'specialized robots policy');
requireMatch(php, /ob_start\(__NAMESPACE__\s*\.\s*'\\\\filter_specialized_section_document'\)/, 'specialized metadata outer buffer');
requireMatch(php, /function filter_specialized_section_document\(string \$html\): string/, 'specialized metadata consolidation');
requireMatch(php, /hreflang=.*?en\|es\|x-default/s, 'unverified specialized hreflang removal');
requireMatch(php, /<link rel=\\"canonical\\" href=\\"%s\\"/, 'one specialized canonical output');
requireMatch(php, /<meta name=\\"robots\\" content=\\"%s\\"/, 'one specialized robots output');
requireMatch(php, /<meta name=\\"description\\" content=\\"%s\\"/, 'one specialized description output');
requireMatch(css, /max-width:\s*900px[\s\S]*?\.bdd-header__inner\s*>\s*\.bdd-nav\s*\{\s*display:\s*none\s*!important/, 'mobile desktop-nav suppression');
requireMatch(css, /\.bdd-header__actions\s*>\s*\.bdd-mobile-menu\s*\{\s*display:\s*block\s*!important/, 'mobile menu visibility');
requireMatch(finder, /quickSubmit\.disabled\s*=\s*!quickQuery\.value\.trim\(\)\s*\|\|\s*!quickType\.value\s*\|\|[\s\S]*?!quickLocation\.value/, 'keyword, type, and location required');
requireMatch(finder, /function sameOriginUrl\(value\)/, 'finder same-origin URL guard');
requireMatch(finder, /sameOriginUrl\(window\.BrandDadFinder\.endpoint\)/, 'same-origin finder endpoint');
requireMatch(categories, /target\.origin\s*!==\s*window\.location\.origin/, 'same-origin result navigation');
requireMatch(categories, /pageNumber\s*>\s*5/, 'bounded listing pagination');
requireMatch(categories, /pageNumber\s*<\s*totalPages\s*\?\s*fetchPublishedRecords/, 'server-capped pages continue through the bounded total');
requireAbsent(categories, /pageNumber\s*<\s*totalPages\s*&&\s*items\.length\s*===\s*100/, 'pagination must not assume WordPress honors the requested page size');
requireMatch(php, /data-bdd-category-empty hidden/, 'premature category empty state is hidden');
requireMatch(categories, /setEmptyState\(!countries\.length\)/, 'empty state follows loaded location availability');
requireMatch(categories, /Location choices could not load\. Please refresh and try again\./, 'network failure is not misreported as no listings');
requireMatch(assistant, /ai\\\.branddad\\\.social\|builder\\\.formwise\\\.ai/, 'white-label and provider embed hosts are explicitly allowlisted');
requireMatch(assistant, /data-bdd-location-picker[\s\S]*?bdd-ai-fab--avoiding-search/, 'mobile launcher avoids the guided location form');
requireMatch(css, /\.bdd-ai-fab\.bdd-ai-fab--avoiding-search\s*\{[^}]*visibility:\s*hidden/, 'overlapping mobile launcher is visually and interactively hidden');
requireMatch(locationCategories, /safeLocalUrl\(config\.locationRestUrl\)/, 'same-origin location taxonomy endpoint');
requireMatch(locationCategories, /safeLocalUrl\(config\.browseUrl\)/, 'same-origin category browse endpoint');
requireAbsent(php + finder, /\/membership\//, 'unverified membership route remains');
requireMatch(php, /function finder_rate_limit_allows_request\(\): bool/, 'public finder rate limit');
requireMatch(php, /VERSION\s*\.\s*'\|'.*?\$query/s, 'finder cache policy versioning');
requireMatch(php, /\$query\s*===\s*''\s*\|\|\s*\$item\['score'\]\s*>=\s*1/, 'finder rejects zero-relevance keyword results');
requireMatch(php, /'_bdd_service_scope'/, 'verified service scope metadata');
requireMatch(php, /'category_id'\s*=>\s*\[/, 'bounded category finder input');
requireMatch(php, /'location_id'\s*=>\s*\[/, 'bounded location finder input');
requireMatch(listingStudio, /Possible duplicate|duplicate_check_failed|close published name match/i, 'listing duplicate warning');
requireMatch(listingStudio, /criteria\.filter\(Boolean\)/, 'defined listing health criteria');
requireMatch(ownerDashboard, /\['New', 'Contacted', 'Quoted', 'In Progress', 'Won', 'Lost', 'Closed'\]/, 'lead status vocabulary');
requireMatch(ownerDashboard, /DRAFT ONLY/, 'non-binding quote guardrail');
requireMatch(php, /data-bdd-quick-refine/, 'specialized content refinement');
requireMatch(php, /\$has_filter[\s\S]*?noindex/, 'filtered pages noindex policy');
requireMatch(profile, /WhatsApp Business/, 'truthful profile WhatsApp action');
requireMatch(profile, /url\.protocol === 'tel:'/, 'profile protocol allowlist');
requireMatch(profile, /target\.origin !== window\.location\.origin/, 'related-listing same-origin guard');
requireMatch(profile, /targetArea !== currentArea/, 'related listings stay in the current location path');
requireMatch(profile, /new MutationObserver/, 'late related-listing injection guard');
requireMatch(profile, /document\.createElement\('h1'\)/, 'visible profile name promoted to h1');
requireMatch(css, /\.bds-lfp \+ \.directorist-single-listing-top \+ \.directorist-single-wrapper/, 'legacy duplicate profile content suppression');
requireMatch(ownerDashboard, /classList\.add\('bdd-dashboard-enhanced'\)/, 'dashboard enhancement fallback marker');
requireMatch(css, /bdd-dashboard-enhanced \.directorist-user-dashboard__nav/, 'legacy dashboard navigation consolidation');
requireMatch(ownerDashboard, /rows currently rendered for your signed-in account/, 'dashboard real-data disclosure');
requireMatch(php, /data-bdd-formwise-deferred/, 'deferred public FormWise embed');
requireMatch(assistant, /builder\\\.formwise\\\.ai/, 'FormWise destination allowlist');
requireMatch(assistant, /dataset\.bddLoaded/, 'one-time FormWise initialization');
requireMatch(php, /get_option\(\$cache_key,\s*null\)/, 'durable locations index cache');
requireMatch(php, /add_action\('set_object_terms'[\s\S]*?invalidate_directory_locations_for_terms/, 'locations cache invalidation on assignments');
requireMatch(php, /add_action\('save_post_at_biz_dir'[\s\S]*?invalidate_directory_locations_for_listing/, 'locations cache invalidation on listing changes');
requireMatch(php, /add_action\('(?:created|edited|delete)_term'[\s\S]*?invalidate_directory_locations_for_term/, 'locations cache invalidation on taxonomy changes');
requireMatch(php, /get_option\(\$cache_key,\s*null\)[\s\S]*?bdd_home_search_locations_v2/, 'durable homepage location choices');
requireMatch(php, /bdd_home_categories_v2/, 'durable homepage category choices');
requireMatch(php, /bdd_home_published_listing_count_v1/, 'durable homepage listing count');
requireMatch(php, /function invalidate_home_discovery_cache\(\): void/, 'homepage discovery cache invalidator');

const footerUses = (php.match(/echo render_directory_footer\(\)/g) || []).length;
if (footerUses !== 6) throw new Error(`Navigation contract failed: expected 6 shared footer uses, found ${footerUses}`);
const headerUses = (php.match(/echo render_directory_header\(/g) || []).length;
if (headerUses !== 5) throw new Error(`Navigation contract failed: expected 5 shared header uses, found ${headerUses}`);

console.log('Navigation contract: PASS');
