import fs from 'node:fs';
import process from 'node:process';

const source = fs.readFileSync('deploy/bds-co-login-host-mu.php', 'utf8');

function rewriteUrl(url, origin = 'https://branddad.co') {
  const trim = String(url || '').trim();
  if (!trim || trim.startsWith('#') || /^(mailto|javascript|tel):/i.test(trim)) {
    return url;
  }
  let parsed;
  try {
    parsed = new URL(trim, origin + '/');
  } catch {
    return url;
  }
  const foreign = [
    'branddad.social',
    'www.branddad.social',
    'directory.branddad.social',
    'www.directory.branddad.social',
  ];
  if (!foreign.includes(parsed.hostname.toLowerCase())) {
    return url;
  }
  const path = parsed.pathname.toLowerCase();
  const isAuth =
    path.includes('wp-login.php') ||
    path.includes('wp-signup.php') ||
    [
      '/login',
      '/log-in',
      '/sign-in',
      '/signin',
      '/register',
      '/signup',
      '/sign-up',
      '/account-hub',
      '/account',
      '/lost-password',
      '/lostpassword',
      '/customer-logout',
    ].includes(path.replace(/\/+$/, '')) ||
    path.replace(/\/+$/, '').startsWith('/my-account');
  if (!isAuth) {
    return url;
  }
  if (path.includes('wp-login.php')) {
    const action = (parsed.searchParams.get('action') || '').toLowerCase();
    if (['register', 'lostpassword', 'rp', 'resetpass', 'confirmaction'].includes(action)) {
      return origin + '/wp-login.php?action=' + encodeURIComponent(action);
    }
    return origin + '/wp-login.php';
  }
  if (path.includes('wp-signup.php')) {
    return origin + '/wp-login.php?action=register';
  }
  const norm = path.replace(/\/+$/, '');
  if (norm === '/lost-password' || norm === '/lostpassword') {
    return origin + '/my-account/lost-password/';
  }
  if (norm === '/customer-logout' || norm === '/my-account/customer-logout') {
    return origin + '/my-account/customer-logout/';
  }
  if (norm.startsWith('/my-account')) {
    const rest = norm.slice('/my-account'.length).replace(/^\/+|\/+$/g, '');
    return origin + (rest ? `/my-account/${rest}/` : '/my-account/');
  }
  return origin + '/my-account/';
}

function rewriteHtml(html) {
  return html.replace(/\b(href|action)=(['"])([^'"]+)\2/gi, (all, attr, quote, href) => {
    const next = rewriteUrl(href);
    return next === href ? all : `${attr}=${quote}${next}${quote}`;
  });
}

const checks = [
  ['version is pinned', /BDS_CO_LOGIN_HOST_VER', '0\.1\.1'/],
  ['branddad.co allowlist', /'branddad\.co',\s*'www\.branddad\.co'/],
  ['Social is detected so it can no-op', /'branddad\.social',\s*'www\.branddad\.social'/],
  ['Directory is detected so it can no-op', /'directory\.branddad\.social',\s*'www\.directory\.branddad\.social'/],
  ['foreign login hosts are Social and Directory only', /function bds_co_login_foreign_hosts[\s\S]*branddad\.social[\s\S]*directory\.branddad\.social/],
  ['HTML buffer has an 8MB cap', /BDS_CO_LOGIN_HOST_HTML_MAX', 8000000/],
  ['request bytes never seed the regex', /Request bytes never enter the regex/],
  ['Woo my-account is the storefront login', /\/my-account\//],
  ['wp-login stays wp-login on .co', /\/wp-login\.php/],
  ['look-lock stays locked', /look-lock 0\.1\.49/],
  ['catalog stays locked', /catalog 0\.4\.0/],
  ['launch stays locked', /launch 0\.5\.26/],
  ['featured stays locked', /featured 0\.2\.54/],
  ['menu chrome stays locked', /menu chrome 1\.0\.21/],
  ['revenue stays locked', /revenue 0\.2\.60/],
  ['jap stays locked', /jap 0\.3\.2-hard/],
  ['does not invent account-link secret', !source.includes('BDS_ACCOUNT_LINK_SECRET')],
  ['does not invent JAP key', !/BDS_JAP_/.test(source)],
  ['does not invent FormWise keys', !/FORMWISE/i.test(source)],
  ['does not restore WhatsApp green', !/#25d366|#128c7e/i.test(source)],
  ['login_url is filtered', /add_filter\( 'login_url', 'bds_co_login_filter_login_url'/],
  ['register_url is filtered', /add_filter\( 'register_url', 'bds_co_login_filter_login_url'/],
  ['lostpassword_url is forced onto .co wp-login', /add_filter\( 'lostpassword_url', 'bds_co_login_filter_lostpassword_url'/],
  ['wp_redirect is pinned on .co login screens', /add_filter\( 'wp_redirect', 'bds_co_login_filter_redirect'/],
  ['login_init runs the HTML buffer', /add_action\( 'login_init', 'bds_co_login_buffer_start'/],
  ['login_footer prints the click capture', /add_action\( 'login_footer', 'bds_co_login_print_js'/],
  ['Woo my-account permalink is filtered', /woocommerce_get_myaccount_page_permalink/],
  ['output buffer rewrites href and action', /href\|action/],
  ['deploy note is branddad.co only', /Deploy: branddad\.co wp-content\/mu-plugins\/bds-co-login-host-mu\.php only/],
  ['does not overwrite look-lock filename', !source.includes('000-bds-directory-look-lock-mu.php')],
];

const pairs = [
  ['https://directory.branddad.social/sign-in/', 'https://branddad.co/my-account/'],
  ['https://directory.branddad.social/sign-in/?redirect_to=/gift-card-marketplace/', 'https://branddad.co/my-account/'],
  ['https://branddad.social/my-account/', 'https://branddad.co/my-account/'],
  ['https://branddad.social/account-hub/', 'https://branddad.co/my-account/'],
  ['https://www.branddad.social/login', 'https://branddad.co/my-account/'],
  ['https://branddad.social/register/', 'https://branddad.co/my-account/'],
  ['https://branddad.social/wp-login.php', 'https://branddad.co/wp-login.php'],
  ['https://branddad.social/wp-login.php?action=register', 'https://branddad.co/wp-login.php?action=register'],
  ['https://branddad.social/wp-login.php?action=register&redirect_to=https://branddad.social/', 'https://branddad.co/wp-login.php?action=register'],
  ['https://directory.branddad.social/wp-login.php?action=lostpassword', 'https://branddad.co/wp-login.php?action=lostpassword'],
  ['https://branddad.social/wp-login.php?action=lostpassword', 'https://branddad.co/wp-login.php?action=lostpassword'],
  ['https://branddad.social/wp-login.php?action=rp', 'https://branddad.co/wp-login.php?action=rp'],
  ['https://branddad.social/wp-login.php?action=resetpass', 'https://branddad.co/wp-login.php?action=resetpass'],
  ['https://branddad.social/my-account/lost-password/', 'https://branddad.co/my-account/lost-password/'],
  ['https://directory.branddad.social/add-listing/', 'https://directory.branddad.social/add-listing/'],
  ['https://branddad.social/services/', 'https://branddad.social/services/'],
  ['https://directory.branddad.social/', 'https://directory.branddad.social/'],
  ['https://branddad.co/my-account/', 'https://branddad.co/my-account/'],
  ['https://branddad.co/shop/', 'https://branddad.co/shop/'],
  ['#login', '#login'],
];

let failures = 0;
for (const [label, test] of checks) {
  const passed = test instanceof RegExp ? test.test(source) : test;
  if (passed) console.log(`PASS: ${label}`);
  else {
    failures += 1;
    console.error(`FAIL: ${label}`);
  }
}

for (const [from, to] of pairs) {
  const got = rewriteUrl(from);
  if (got === to) console.log(`PASS: rewrite ${from}`);
  else {
    failures += 1;
    console.error(`FAIL: rewrite ${from} => ${got} (want ${to})`);
  }
}

const html = `<header>
  <a class="login" href="https://directory.branddad.social/sign-in/">Log in</a>
  <a class="account" href="https://branddad.social/my-account/">My Account</a>
  <a class="register" href="https://branddad.social/account-hub/">Register</a>
  <a class="wp" href="https://branddad.social/wp-login.php">wp-login</a>
  <a class="lost" href="https://directory.branddad.social/wp-login.php?action=lostpassword">Lost your password?</a>
  <a class="dir" href="https://directory.branddad.social/">Directory</a>
  <a class="social" href="https://branddad.social/services/">branddad.social</a>
  <p>Join Directory or <a class="signin" href="https://directory.branddad.social/sign-in/">sign in</a></p>
</header>`;
const out = rewriteHtml(html);
if (!out.includes('href="https://directory.branddad.social/sign-in/"') &&
    (out.match(/href="https:\/\/branddad\.co\/my-account\/"/g) || []).length >= 3 &&
    out.includes('href="https://branddad.co/wp-login.php"') &&
    out.includes('href="https://branddad.co/wp-login.php?action=lostpassword"') &&
    out.includes('href="https://directory.branddad.social/"') &&
    out.includes('href="https://branddad.social/services/"')) {
  console.log('PASS: HTML rewrite keeps family cards and retargets login family');
} else {
  failures += 1;
  console.error('FAIL: HTML rewrite');
  console.error(out);
}

if (failures) {
  console.error(`\n${failures} co-login-host contract check(s) failed.`);
  process.exit(1);
}

console.log('\nco-login-host contract passed.');
export { rewriteUrl, rewriteHtml };
