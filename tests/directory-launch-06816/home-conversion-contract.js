const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..', 'deploy', 'directory', 'branddad-directory-experience');
const php = fs.readFileSync(path.join(root, 'branddad-directory-experience.php'), 'utf8');
const css = fs.readFileSync(path.join(root, 'assets', 'directory.css'), 'utf8');
const finder = fs.readFileSync(path.join(root, 'assets', 'finder.js'), 'utf8');
const assistant = fs.readFileSync(path.join(root, 'assets', 'assistant-dialog.js'), 'utf8');

function requireText(haystack, needle, label) {
  if (!haystack.includes(needle)) {
    throw new Error(`Missing ${label}: ${needle}`);
  }
}

requireText(php, "const VERSION = '0.68.16';", 'release version');
requireText(php, "rest_url('branddad-directory/v1/geo')", 'same-origin location endpoint');
requireText(php, 'function request_public_ip(): string', 'public client IP normalization');
requireText(php, "'HTTP_X_FORWARDED_FOR'", 'reverse-proxy location support');
requireText(php, "wp_safe_remote_get(\n        'https://ipapi.co/'", 'fixed safe server-side location provider');
requireText(php, '<small>Choose a location first</small>', 'local-first category labels replace global counts');
requireText(php, 'Find What You Need Near You—Fast.', 'plain-language hero headline');
requireText(php, 'Restaurant, plumber, job, event…', 'concrete search example');
requireText(php, 'Show Me Results', 'direct search call to action');
requireText(php, 'List My Business', 'above-the-fold business call to action');
requireText(php, 'We do not mix unrelated cities into your results.', 'location promise');
requireText(php, 'Not Sure What to Search For?', 'concierge question');
requireText(php, 'It only recommends published Directory listings.', 'grounding statement');
requireText(php, 'Put Your Business in Front of People Who Are Looking.', 'owner value proposition');
requireText(php, 'No technical skills needed.', 'owner reassurance');
requireText(php, 'Find What You Need—or Help Customers Find You.', 'final two-path call to action');
requireText(css, '.bdd-owner-benefits', 'owner benefit styles');
requireText(css, '.bdd-owner-card--final', 'final call-to-action styles');
requireText(finder, 'window.BrandDadFinder.geoEndpoint', 'same-origin location lookup');
requireText(assistant, '#bdd-category-title', 'category primary heading repair');
requireText(assistant, "replaceHeadingTag(primary, 'h1')", 'active template keeps one H1');

if (finder.includes('https://ipapi.co')) {
  throw new Error('The browser still sends the visitor IP directly to ipapi.co.');
}

if (php.includes('Find What You Need. Connect With the Right People.')) {
  throw new Error('The old abstract hero headline is still present.');
}

console.log('Homepage conversion copy contract: PASS');
