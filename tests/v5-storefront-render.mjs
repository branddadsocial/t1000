import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve( 'deploy/v5-storefronts' );

function read(rel) {
  const full = path.resolve( root, rel );
  if ( ! full.startsWith( root ) ) {
    throw new Error( 'path' );
  }
  return fs.readFileSync( full, 'utf8' );
}

const css = read( 'family.css' );
const js = read( 'family.js' );
const banner = read( 'partials/banner.html' );
const coLogo = read( 'logos/co-lockup.svg' );
const htLogo = read( 'logos/hosttech-logo.svg' );

const coNav = `<nav class="bds-v5-nav" aria-label="Primary">
<details><summary>Websites</summary><div class="bds-v5-menu">
<a href="/websites/">Get a Website</a>
<a href="/get-started/?path=improve">Website Redesign</a>
<a href="/custom-development/">Custom Development</a>
<a href="/website-pricing/">Website on Your Hosting</a>
</div></details>
<details><summary>Online Businesses</summary><div class="bds-v5-menu">
<a href="/online-businesses/">Browse Niches</a>
<a href="/how-it-works/">How It Works</a>
<a href="/online-businesses/#calculator">Monetization</a>
<a href="/examples/">Examples</a>
</div></details>
<a href="/examples/">Examples</a>
<a href="/website-pricing/">Pricing</a>
<a href="/help/">Help</a>
<div class="bds-v5-nav-end">
<a href="/account/">Account</a>
<a class="bds-v5-btn" href="/get-started/">Get Started</a>
</div></nav>`;

const htNav = `<nav class="bds-v5-nav" aria-label="Primary">
<details><summary>Hosting</summary><div class="bds-v5-menu">
<a href="/hosting/">Shared/Web Hosting</a>
<a href="/hosting/">Compare Plans</a>
<a href="/migration/">Move a Website</a>
</div></details>
<a href="/domains/">Domains</a>
<a href="/help/">Help</a>
<div class="bds-v5-nav-end">
<a href="/account/">Account</a>
<a class="bds-v5-btn" href="/hosting/">Get Hosting</a>
</div></nav>`;

const coFooter = `<footer class="bds-v5-footer">
<p><strong>Your Website. Your Business. Your Opportunity.</strong></p>
<nav aria-label="Footer">
<a href="/websites/">Websites</a>
<a href="/online-businesses/">Online businesses</a>
<a href="/examples/">Examples</a>
<a href="/website-pricing/">Pricing</a>
<a href="/help/">Help</a>
<a href="/account/">Account</a>
<a href="/privacy/">Privacy</a>
<a href="/terms/">Terms</a>
<a href="/refunds/">Refunds</a>
</nav>
<p>Family links to Social, Directory, and HostTech stay off this public footer until both storefronts are owner-approved. Staging is noindex.</p>
<p>© 2026 BrandDad</p>
</footer>`;

const htFooter = `<footer class="bds-v5-footer">
<p><strong>Reliable Hosting. Affordable Prices.</strong></p>
<nav aria-label="Footer">
<a href="/hosting/">Hosting</a>
<a href="/migration/">Migration</a>
<a href="/domains/">Domains</a>
<a href="/help/">Help</a>
<a href="/account/">Account</a>
<a href="/privacy/">Privacy</a>
<a href="/terms/">Terms</a>
<a href="/aup/">Acceptable use</a>
<a href="/refunds/">Refunds</a>
</nav>
<p>Need-a-website and Social/Directory promo panels stay hidden until the dual readiness gate. Staging is noindex.</p>
<p>© 2026 HostTech</p>
</footer>`;

export const pages = [
  { brand: 'co', file: 'co/home.html', out: 'co-home.html', title: 'Your next website. Built for you.', desc: 'Launch a website for your business, or start a new online business.' },
  { brand: 'co', file: 'co/websites.html', out: 'co-websites.html', title: 'A website built around your business.', desc: 'Hosted basic, standalone, or custom.' },
  { brand: 'co', file: 'co/website-pricing.html', out: 'co-pricing.html', title: 'Simple website pricing. No surprises.', desc: 'Honest website pricing.' },
  { brand: 'co', file: 'co/online-businesses.html', out: 'co-online-businesses.html', title: 'Start an online business around a topic you love.', desc: 'Niche websites.' },
  { brand: 'co', file: 'co/custom-development.html', out: 'co-custom.html', title: 'Need something more advanced?', desc: 'Paid custom development.' },
  { brand: 'co', file: 'co/get-started.html', out: 'co-get-started.html', title: "Let's find the right website for you.", desc: 'Website brief. No charge.' },
  { brand: 'co', file: 'co/examples.html', out: 'co-examples.html', title: 'Website examples', desc: 'Design examples.' },
  { brand: 'co', file: 'co/how-it-works.html', out: 'co-how.html', title: 'How it works', desc: 'From an idea to a live website.' },
  { brand: 'co', file: 'co/help.html', out: 'co-help.html', title: 'Help', desc: 'BrandDad.co help.' },
  { brand: 'co', file: 'co/cart.html', out: 'co-cart.html', title: 'Review your website order', desc: 'Staging cart.' },
  { brand: 'co', file: 'co/account.html', out: 'co-account.html', title: 'Your BrandDad dashboard', desc: 'Common Hub.' },
  { brand: 'ht', file: 'hosttech/home.html', out: 'ht-home.html', title: 'Give your website a reliable home.', desc: 'HostTech hosting and domains.' },
  { brand: 'ht', file: 'hosttech/hosting.html', out: 'ht-hosting.html', title: 'Web hosting for every stage of your website.', desc: 'Hosting plans.' },
  { brand: 'ht', file: 'hosttech/domains.html', out: 'ht-domains.html', title: 'Find and manage your domain.', desc: 'Domain search.' },
  { brand: 'ht', file: 'hosttech/migration.html', out: 'ht-migration.html', title: 'Bring your website to HostTech.', desc: 'Migration review.' },
  { brand: 'ht', file: 'hosttech/help.html', out: 'ht-help.html', title: 'How can we help?', desc: 'HostTech help.' },
  { brand: 'ht', file: 'hosttech/cart.html', out: 'ht-cart.html', title: 'Review your hosting order', desc: 'Staging cart.' },
  { brand: 'ht', file: 'hosttech/account.html', out: 'ht-account.html', title: 'Your hosting and domains', desc: 'Common Hub.' },
];

export function wrap(page) {
  const isCo = page.brand === 'co';
  const logo = '<a class="bds-v5-logo" href="/">' + ( isCo ? coLogo : htLogo ) + '</a>';
  const theme = isCo ? '#001C44' : '#1E6BFF';
  let body = read( page.file );
  if ( page.h1 ) {
    body = body.replace( '>Start this website<', '>' + page.h1 + '<' );
  }
  return `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${page.title}</title>
<meta name="description" content="${page.desc}">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="${theme}">
<style id="bds-v5-family">${css}</style>
</head><body class="bds-v5 bds-v5--${isCo ? 'co' : 'ht'}">
<a class="bds-v5-skip" href="#main">Skip to content</a>
${banner}
<header class="bds-v5-header">
${logo}
<button type="button" class="bds-v5-burger" data-bds-burger aria-expanded="false" aria-label="Menu">Menu</button>
${isCo ? coNav : htNav}
</header>
<main id="main" class="bds-v5-wrap">${body}</main>
${isCo ? coFooter : htFooter}
<script>${js}</script>
</body></html>`;
}

export function writeFixtures( destDir ) {
  fs.mkdirSync( destDir, { recursive: true } );
  const written = [];
  for ( const page of pages ) {
    const out = path.join( destDir, page.out );
    fs.writeFileSync( out, wrap( page ) );
    written.push( out );
  }
  return written;
}

if ( process.argv[1] && process.argv[1].endsWith( 'v5-storefront-render.mjs' ) ) {
  const dest = process.argv[2] || 'tests/fixtures/v5';
  const files = writeFixtures( dest );
  console.log( files.join( '\n' ) );
}
