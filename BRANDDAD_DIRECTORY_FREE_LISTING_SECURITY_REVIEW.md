# Directory free-listing retirement guard — security review

Date: 2026-11-30
Scope: `deploy/010-bds-directory-free-listing-guard-mu.php` `0.1.0`
Review baseline: OWASP Top 10 web application walk and ASVS L2 spot checks because the change removes a public payment choice.

## OWASP web-application review

- A01 access control: the handler grants no access and reads no user/object id. It is exact-host bound at lines 13–16, excludes admin/AJAX/cron/REST at lines 18–20, and matches only the retired path/tier at lines 28–33. Pro, Elite, account, and order behavior tests pass.
- A02 cryptography: N/A. The diff stores no secret, token, credential, payment data, or customer data. `rafter secrets .` is required before release.
- A03 injection/XSS: request method/path/tier are unescaped, scalar-checked, normalized, and compared only to fixed literals at lines 23–33. No query, command, template evaluation, or deserialization exists. The fixed `home_url()` destination is JSON encoded and URL sanitized before inline JavaScript at line 65; DOM writes use `textContent`, not `innerHTML`, at lines 72 and 82–84.
- A04 insecure design/business flow: both normal GET and crafted POST requests are intercepted at lines 23–33. POST receives a 303 and GET a 302 at lines 41–42, preventing checkout-body replay to the free-listing target. Historical entitlements are neither read nor mutated.
- A05 misconfiguration: the plugin is inert on non-Directory hosts and non-approved presentation pages (lines 13–20 and 47–52).
- A06 dependencies: no dependency is added.
- A07 authentication: N/A. The retired purchase path is intentionally unavailable to anonymous and authenticated new purchasers; no login/session behavior is changed.
- A08 integrity: the checksum manifest pins canonical-LF SHA-256 `31452BF125A28C53602517BA81D4B56879F855376C51D45C6FD83BAC527381BC`. No remote update or deserialization exists.
- A09 logging: no customer/financial write occurs and no sensitive value is logged. The redirect identifies the fixed plugin in WordPress's safe redirect header only.
- A10 SSRF: no outbound request or caller-controlled destination exists. The target is fixed from configured `home_url()` at line 42.

## ASVS L2 spot checks

- V1 threat model: complete in `BRANDDAD_DIRECTORY_FREE_LISTING_SECURE_DESIGN.md`.
- V4 deny-by-default/business-flow boundary: non-exact hosts, paths, tiers, methods, and WordPress execution contexts return without action (lines 18–33).
- V5 input validation/output encoding: scalar tier, `sanitize_key`, fixed path equality, `wp_safe_redirect`, `esc_url_raw`, `wp_json_encode`, and DOM `textContent` (lines 23–33, 42, 65–96).
- V7 errors/logging: no raw error, request body, PII, credential, order, or payment value is emitted or logged.
- V11 business logic: GET/POST, wrong tier, wrong path, Social host, administrator, Pro, Elite, and historical order cases are covered by focused behavior tests.
- V14 configuration: exact host allowlist; no secret or runtime setting is introduced.

## Findings and disposition

The first draft guarded only GET. Manual business-logic review identified the unproven crafted-POST path. The final revision accepts only GET/POST, checks the tier from a scalar query or form field, and uses a 303 after POST. No open finding remains from the manual walk.

## Automated Rafter result

- Exact reviewed commit: `8ff92c426fcd2db6381d792947668b02c87e97e6`.
- Standard fast scan: `e14c6327-c17b-45bf-885d-b0cba65c057d`.
- Result: 0 errors, 3 warnings, and 2 notes.
- The new `deploy/010-bds-directory-free-listing-guard-mu.php` file produced no finding.
- The five reported findings are the same previously traced false positives in the unchanged Smart Profile nonce/media-kit handlers and bounded AI provider-output parser. Their dispositions remain documented in `BRANDDAD_RAFTER_SCAN_TRIAGE.md`.
- Local secret review found no secret. Paid Plus was not used.

The automated review gate is closed for this exact revision. Any later security-sensitive change requires a new review.
