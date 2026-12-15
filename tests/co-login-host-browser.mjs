import { createServer } from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const root = path.resolve('tests/fixtures');
const shots = process.argv[2] || path.resolve('tests/fixtures/shots');
fs.mkdirSync(shots, { recursive: true });

const server = createServer((req, res) => {
  const file = req.url === '/after' ? 'co-login-after.html' : 'co-login-before.html';
  const body = fs.readFileSync(path.join(root, file));
  res.writeHead(200, { 'content-type': 'text/html; charset=utf-8' });
  res.end(body);
});

await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
const port = server.address().port;
const base = `http://127.0.0.1:${port}`;

const browser = await chromium.launch({ headless: true });
const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });

async function capture(route, name) {
  await page.goto(`${base}/${route}`, { waitUntil: 'domcontentloaded' });
  const hrefs = await page.$$eval('a[href]', (els) =>
    els.map((el) => ({ text: (el.textContent || '').trim(), href: el.href }))
  );
  await page.screenshot({ path: path.join(shots, `${name}.png`), fullPage: true });
  return hrefs;
}

const before = await capture('', 'fixture-before-desktop');
await page.setViewportSize({ width: 390, height: 844 });
await page.screenshot({ path: path.join(shots, 'fixture-before-mobile.png'), fullPage: true });
await page.setViewportSize({ width: 1280, height: 800 });
const after = await capture('after', 'fixture-after-desktop');
await page.setViewportSize({ width: 390, height: 844 });
await page.screenshot({ path: path.join(shots, 'fixture-after-mobile.png'), fullPage: true });
await page.setViewportSize({ width: 1280, height: 800 });
await page.goto(`${base}/after`, { waitUntil: 'domcontentloaded' });

const login = page.locator('a.login');
const loginHref = await login.getAttribute('href');
if (loginHref !== 'https://branddad.co/my-account/') {
  throw new Error(`Log in href was ${loginHref}`);
}

let destination = '';
page.once('request', (req) => {
  if (!destination) destination = req.url();
});
await Promise.all([
  page.waitForURL((url) => url.hostname === 'branddad.co', { timeout: 8000 }).catch(() => null),
  login.click(),
]);
if (!destination) {
  destination = page.url();
}
await page.screenshot({ path: path.join(shots, 'click-login-destination.png'), fullPage: true });

const report = {
  before,
  after,
  loginHref,
  destination,
  destinationHost: (() => {
    try {
      return new URL(destination).hostname;
    } catch {
      return '';
    }
  })(),
};
fs.writeFileSync(path.join(shots, 'browser-verify.json'), JSON.stringify(report, null, 2));

if (report.destinationHost !== 'branddad.co') {
  console.error(report);
  throw new Error(`click destination host was ${report.destinationHost}`);
}

const afterLogin = after.filter((row) => /^(Log in|My Account|Register|sign in|wp-login)$/.test(row.text));
for (const row of afterLogin) {
  const host = new URL(row.href).hostname;
  if (host !== 'branddad.co') {
    throw new Error(`${row.text} still points at ${row.href}`);
  }
}
const family = after.filter((row) => /branddad\.social —|Directory —/.test(row.text));
if (family.some((row) => new URL(row.href).hostname === 'branddad.co')) {
  throw new Error('family cards were retargeted onto branddad.co');
}

await browser.close();
server.close();
console.log('browser verify ok');
console.log(JSON.stringify(report, null, 2));
