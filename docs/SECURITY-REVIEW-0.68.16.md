# Security Review 0.68.16

Scope: Directory Experience 0.68.16 and the paired anonymous HTML-cache
compatibility hotfix.

ASVS level: L2 because the broader WordPress installations contain accounts and
payments. This release does not change account, order, subscription, or billing
state.

## Automated Rafter review

- Fast scan ID: `08b10c23-bd5c-4404-ba87-3be33f0093ea`
- Branch: `codex/directory-launch-06816-20261201`
- Commit scanned: `2ca7a2aea2b917108ea2ce73f2ca191e73e596a3`
- Paid Plus mode was not used.
- Result: 53 reported locations grouped under six rules; manual data-flow review
  found no exploitable release-blocking issue.

### R-4DC75 — public Directory read endpoints (2 locations)

Disposition: acceptable intentional public access. `/find` is a published-listing
search and `/geo` is a read-only GET returning only sanitized city, region, and
country. Neither writes WordPress data nor returns private objects. Search input is
bounded and sanitized, search is rate-limited, and geo calls have per-address cache
plus a global hourly budget (`branddad-directory-experience.php:548-672`).

### R-F0587 — ticketing public POST routes (2 locations)

Disposition: false positive after flow tracing.

- `/tickets/checkout` must be callable by a guest buyer. It fails closed unless the
  explicit ticketing flag, restricted Stripe key, webhook secret, and schema are all
  ready; accepts only event ID and quantity; caps quantity at ten; applies a rate
  limit; loads price/currency/capacity and destination from a published event; uses
  transactional inventory locks and Stripe idempotency
  (`includes/ticketing.php:416-495`). Native ticketing remains disabled for launch.
- `/stripe/webhook` must be public to Stripe but authenticates the raw request with a
  five-minute HMAC signature window before parsing it. Event IDs are idempotently
  claimed and payment metadata is reconciled against the locked server-side hold
  (`includes/ticketing.php:498-679`). Replacing this with a WordPress capability
  check would break legitimate Stripe delivery without improving security.

### R-82D8E — deferred iframe source (1 location)

Disposition: false positive. `data-src` is assigned only after a full-string HTTPS
allowlist permits `ai.branddad.social` or `builder.formwise.ai`, an exact tool(s|sets)
path, and a UUID (`assets/assistant-dialog.js:24-30`). Arbitrary or relative origins
cannot reach the `iframe.src` sink.

### R-A7480 — `preg_match` strict comparison notes (43 locations)

Disposition: false positives. The reported checks are either boolean casts for path
classification or negative validation checks where both `0` and `false` correctly
fail closed. No reported expression treats `preg_match` error `false` as a successful
match. The cache path allowlist remains exact and excludes account, cart, checkout,
and dashboard routes.

### R-AEC8A — `empty()` LDAP notes (3 locations)

Disposition: false positives. The reported variables are an in-memory map of already
sent HTTP security-header names. There is no LDAP client, LDAP bind, username, or
credential in either cache file.

### R-2CF47 — HTML content type notes (2 locations)

Disposition: false positives. These functions serve complete cached HTML documents,
not AJAX or JSON. `text/html; charset=UTF-8` is the correct media type. Private and
personalized routes are excluded before this response path.

## Manual OWASP / API walk

- Access control / BOLA / BFLA: the two new public endpoints expose no user-owned
  object or privileged function. Existing administrative and Stripe Connect routes
  retain capability or cryptographic checks.
- Injection / XSS: location values are sanitized and length-bounded. Browser results
  continue to use text nodes and escaped WordPress output. No new SQL or shell sink is
  introduced.
- Resource use: geo lookup is cached for 12 hours on success and 15 minutes on
  failure, capped at 120 upstream calls per hour, limited to 16 KiB, and times out in
  four seconds.
- SSRF / unsafe third-party consumption: the outbound origin and path format are
  fixed to `https://ipapi.co/{validated-public-IP}/json/`; redirects are disabled,
  private/reserved IPs are rejected, response status/type is checked, and only three
  fields survive sanitization.
- Privacy: raw IP values are not returned to browser JavaScript, stored in WordPress,
  or logged by this feature. The transient key uses HMAC-SHA-256.
- Cache isolation: logged-in, WordPress-settings, Woo session/cart, and guest-order
  cookies bypass shared HTML. Account, cart, checkout, and dashboard routes remain
  outside the cache allowlist.
- Configuration / dependencies: no dependency, package manifest, secret, API key,
  payment price, or customer billing agreement changes.

## Verification

- PHP syntax: pass for the Directory plugin, ticketing module, and both cache files.
- JavaScript syntax: pass for assistant and location finder.
- Homepage, navigation, ticketing, and cache compatibility contracts: pass.
- Responsive render: 390, 768, and 1440 pixels passed without horizontal overflow.
- 144 safe internal destinations: 144 passed, 0 failed.

No suppression rule was added. Findings remain visible and reviewable in Rafter.

## Root-cache writer follow-up (Perf MU 1.1.66)

- Fast scan ID: `7e6d97d4-e6b5-40a3-ae25-a56c472092af`
- Scanned commit: `4f35ac6`
- Result: the same 53 previously triaged locations; no new rule or finding was
  introduced by the exact-root writer fallback. Paid Plus mode was not used.

Observed production evidence showed `/all-locations/` and `/all-categories/`
reaching `X-BD-Eco-Cache: html-early` while `/` remained on the 22–26 second
WordPress render path. The custom homepage did not reliably satisfy
`is_front_page()`/`is_home()`, so no root cache file was written.

Manual OWASP web-application review of the one-line writer predicate change:

- A01 access control: anonymous caching remains behind the existing exact host,
  request-method, query, private-request, and session/cart-cookie guards
  (`bd-ecosystem-perf-mu.php:4070-4104`).
- A02 cryptography: no cryptographic or secret-handling change.
- A03 injection: the only new value is the literal normalized path `/`; request
  text still cannot become a filesystem path because the cache filename is a hash
  of the bounded key (`bd-ecosystem-perf-mu.php:2463-2519`).
- A04 design: the data flow, STRIDE pass, abuse twin, and residual first-request
  cost are recorded in `LAUNCH-READINESS-SECURE-DESIGN-2026-12-01.md`.
- A05 configuration: private/account/cart/checkout routes and security headers are
  unchanged.
- A06 components: no dependency or manifest change.
- A07 authentication: authenticated/session-bearing requests continue to bypass
  the shared cache.
- A08 integrity: the existing verified temporary-file write and atomic rename are
  reused (`bd-ecosystem-perf-mu.php:2495-2519`).
- A09 monitoring: existing warm failure and status records remain active.
- A10 SSRF: the change introduces no fetch destination; the existing warmer stays
  HTTPS, same-origin, redirect-revalidated, size-limited, and time-bounded
  (`bd-ecosystem-perf-mu.php:2624-2687`).

No public API, database schema, payment, customer, listing, or dependency contract
changes. No Rafter suppression was added.

## Current-home heading compatibility (Early 1.1.63 / Perf 1.1.67)

- Fast scan ID: `38b5a720-e194-4ef8-b66d-6771744c1319`
- Scanned commit: `47db00e`
- Result: the same 53 already-triaged rule locations; no new finding was
  introduced by the heading compatibility change. Paid Plus mode was not used.

Production acceptance testing showed that the redesigned homepage correctly owns
its primary H1 at `#bdd-title`, while the retained discovery band still emitted its
legacy `bds-wah__title` as a second H1. The cache validator rejected that otherwise
valid shell before the existing heading-normalization pass ran.

The compatibility update demotes only an H1 whose class contains the exact
`bds-wah__title` token, and only when `#bdd-title` is present. It preserves all
attributes and inner markup, changes no visible copy, and leaves legacy pages
without the redesign marker unchanged. Validation now evaluates the normalized
in-memory copy before accepting the shell. No request value, URL, file path,
credential, payment state, database value, or customer data enters the new branch.
