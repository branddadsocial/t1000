# Conversion launch fixes — Rafter code review

Reviewed file: `deploy/zzz-bds-frontend-polish-mu.php`
Review basis: OWASP Top 10 web-application walk from `rafter-code-review`
Date: December 3, 2026

## A01 — Broken access control

N/A for new behavior. The plugin is public presentation only and registers no route or write handler. It exits outside WordPress at line 15, excludes admin/REST transformations at lines 303 and 311, and does not alter Directorist or WooCommerce authorization.

## A02 — Cryptographic failures

N/A. The diff adds no cryptography, credentials, cookies, tokens, password handling, or secret material. Targeted local secrets scans of the changed PHP, documentation, and test file returned no findings.

The repository-wide baseline secrets command reported many pre-existing findings in unrelated archived reports, probes, and assets. None are introduced or referenced by this diff. They require a separate repository-cleanup effort and are not deployed with this single-file patch.

## A03 — Injection and XSS

- Product slugs are normalized with `sanitize_title` at line 94.
- Dynamic card copy uses `esc_html` at lines 116–124.
- Product and page links use `esc_url` at lines 126 and 179–182.
- The Health Check language, charset, and logo URL are escaped at lines 41–58.
- The two `innerHTML` assignments at lines 348 and 356 contain fixed developer-authored literals only; no form value, request value, API response, or stored customer content reaches them.
- Output-buffer replacements use fixed literals and never interpolate request data.

Finding status: no injection path identified in the diff.

## A04 — Insecure design

- The registration script changes visibility only. It does not remove inputs, required attributes, consent fields, nonces, or server validation.
- Initial visible fields are checked with native `checkValidity`/`reportValidity` at line 366 before details are revealed.
- The original submit control is hidden until details are shown at lines 360 and 367.
- With JavaScript disabled or markup drift, the original server-rendered form remains the fallback.

Finding status: fail-closed with respect to existing registration validation.

## A05 — Security misconfiguration

N/A. The diff adds no server, debug, CORS, header, directory-listing, metadata, or environment configuration. The public HTML changes do not weaken existing security headers.

## A06 — Components

N/A. No dependency, manifest, package, plugin installation, or remote script is added.

## A07 — Authentication failures

N/A. Authentication and session behavior are unchanged. The existing login, password-reset, email verification, Directorist registration, and WordPress session handlers remain authoritative.

## A08 — Software/data integrity

No deserialization or remote update path is added. Deployment is a reviewed replacement of one existing MU-plugin filename and is validated by PHP syntax and contract tests before upload.

## A09 — Logging and monitoring

No customer values are logged. The new scripts read no field values. Deployment verification must record plugin version `1.1.4`, public page results, and rollback filename/hash outside customer-facing output.

## A10 — SSRF

N/A. No outbound server-side request or user-supplied URL fetcher is added. The Directory brand repair uses one fixed, same-origin WordPress media URL.

## Request and rendering boundaries

- Host input is stripped of control characters and port at lines 77–80, then matched to fixed Social and Directory allowlists at lines 85 and 89.
- Request paths are parsed with `wp_parse_url` at lines 248 and 327 and used only for fixed route comparisons.
- HTML transformations retain the existing 8 MB cap at lines 244 and 281.
- REST and admin responses are excluded.

## Test evidence

- `php -l deploy/zzz-bds-frontend-polish-mu.php` — passed.
- `node tests/conversion-launch-fixes-contract.mjs` — 30 passed, 0 failed.
- `git diff --check` — passed.
- Targeted `rafter secrets` checks — no secrets detected.
- `rafter run` was submitted against the remote branch but the service rejected it before scanning because the account is at its 30/30 fast-scan limit. No Plus scan was requested or used.

## Directory logo consistency addendum

- The repair is restricted to the Directory host and public rendering at lines 380–406.
- The asset URL is produced by `home_url`, escaped server-side, and serialized with `wp_json_encode` at lines 384 and 392.
- DOM matching is restricted to two fixed legacy header image filenames at line 394. The responsive candidates are removed at lines 395–396 before the fixed same-origin mark is assigned. No visitor input, HTML string, or remote URL is accepted.
- The script changes presentation only. It does not change navigation, forms, authentication, checkout, payment, entitlements, or stored content.
- Version 1.1.2 removes legacy `srcset` and `sizes` attributes only from those allowlisted old logo images before assigning the approved mark. This prevents mobile browsers from selecting an outdated responsive candidate without widening the selector or accepting request-controlled input.

## Social price-label presentation addendum

- Version 1.1.3 adds a CSS-only override for `.bdai-use-grid .bdai-price span` so the existing “one time” label cannot inherit the launch template's circular feature-icon styling.
- The change does not read visitor input, alter product data or prices, change links, or touch checkout and payment handlers.

## Directory mobile brand addendum

- Version 1.1.4 overrides the legacy 44-pixel brand-width constraint so the approved mark and the existing “BrandDad Directory” name remain visible on mobile.
- Search, Account, and Menu retain fixed usable space; the brand name may truncate rather than overlap controls at the narrowest supported width.
- This is presentation-only CSS and does not change navigation destinations, permissions, authentication, or stored content.

## Deployment safety

1. Replace only `zzz-bds-frontend-polish-mu.php` in each applicable site's `wp-content/mu-plugins` folder.
2. Do not delete or replace catalog, launch, revenue, menu, footer, FormWise, or account-link plugins.
3. Verify Social first. The Directory uses the same file only for existing Directory text corrections and progressive registration presentation.
4. Purge normal page cache after upload.
5. Roll back by restoring the immediately previous `zzz-bds-frontend-polish-mu.php` file if any smoke test fails.
