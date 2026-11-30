# BrandDad Directory Section Results Router — Manual Security Review

Reviewed: 2026-11-30

Scope: `deploy/007-bds-directory-section-results-router-mu.php` `0.1.0`, its focused tests, and the live read-only route comparison.

## Review result

No blocking local issue was found. The candidate is disabled by default, same-origin, read-only, and narrowly scoped to a completed location-first GET on the Events, Jobs, or Classifieds landing page. It remains **implemented but not production verified** until the frozen standard Rafter scan and hosted acceptance pass.

## Surface review

- Injection: untrusted values are scalar-only, type allowlisted, exact-integer normalized, bounded, sanitized, and encoded with `add_query_arg()`.
- Open redirect / SSRF: the visitor cannot provide a host or path. The destination is server-derived `home_url('/search-result/')`, and `wp_safe_redirect()` must succeed before exit.
- Request confusion: only GET can redirect; admin, AJAX, cron, REST, feed, robots, and trackback contexts are excluded.
- Loop: the source requires the `all-listings` WordPress page while the destination is `search-result`.
- Data exposure: only public search parameters are forwarded. Unknown parameters are dropped. No cookie, account, email, phone, order, listing content, or credential is read or returned.
- Integrity: no database write, option update, post update, deletion, remote request, dependency, or dynamic code execution exists.
- Availability: invalid/incomplete input falls through to the existing landing page; no request fan-out occurs.
- Referral safety: only an anchored bounded referral token is preserved; the legacy URL-restamping helper is not used.

## Verification evidence

- Live read-only request: `/search-result/?q=event&in_loc=13445&directory_type=events` returned HTTP 200 and Directorist archive markup; the equivalent `/all-listings/` request still showed the location gate.
- Focused PHP behavior test: valid location-only routing, keyword/category/referral preservation, structured-input rejection, identifier bounds, wrong-section refusal, and prohibited-surface assertions pass.
- Node contract: 19 security and scope assertions pass.
- PHP syntax and diff checks pass.
- Local `rafter secrets .` passed with no detected secret; the known Betterleaks output-version warning remains a tooling warning.
- Remote `rafter run --mode fast` remains a mandatory release gate; quota is exhausted until the recorded reset and paid Plus is not authorized.

Canonical-LF SHA-256: `3AE0BA1B74E414C308724D1C5EFB3B468046D7A8D1752A7B02BFAC802AAF7979`.
