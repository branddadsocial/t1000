# BrandDad Directory device router — manual security review

Date: 2026-11-29

Scope: `deploy/001-bds-directory-device-router-mu.php` and `tests/directory-device-router-test.php`.

Result: manual OWASP web/API review passes for a staged administrator-only foundation. Automated remote Rafter remains mandatory and intentionally reserved for the one final consolidated scan; this feature is not approved for production before that pass.

## Review evidence

- Access control: the only mutation handler requires a WordPress login and `manage_options` at lines 318–320, enforces POST and a 4 KB request ceiling at 322–327, and verifies the action nonce at line 329. The admin renderer independently repeats the capability check at lines 348–351.
- Object authorization: create and reassign call the domain-level listing validator, which requires the exact Directorist post type, published status, enabled Smart Profile, and existing server-owned public URL at lines 86–96. Device operations require the exact private device post type/status.
- Token integrity: public identifiers use `random_bytes(24)` at line 79, normalize to an exact 32-character base64url grammar at lines 65–68, claim an atomic non-autoload option index at line 187, and compare the stored SHA-256 hash with `hash_equals()` at line 117. Tokens are public routing identifiers and do not authorize writes.
- Redirect integrity/SSRF: the route is an exact `/t/{32-char-token}` match at line 290. The destination comes only from `bds_smart_profile_public_url()` at line 298 and is sent through `wp_safe_redirect()` at line 303. There is no outbound fetch, request-supplied destination, cURL, or `wp_remote_*` call.
- Injection/XSS: the plugin uses no SQL, shell command, deserialization, file path, upload, or rich-text renderer. Every value printed in the admin table/form is escaped at lines 368–406.
- Data minimization: records contain only token/index, device type/state, listing ID, bounded assignment audit, and aggregate taps. Assignment history is capped at 50 rows at line 156; monthly aggregates are capped at 24 months at line 268. Customer email, phone, orders, payments, subscriptions, and raw visitor identifiers are not stored.
- Abuse/resource controls: public taps use an HMAC-derived transient dedupe, a 120-per-device-minute cap, a short atomic lock, and a 24-month aggregate. Admin lists are capped to 100 rows per query at lines 352–385. No one public request fans out to a third party.
- Failure behavior: inactive, missing, type-mismatched, hash-mismatched, and listing-ineligible tokens resolve to the same no-cache 404 with `noindex,nofollow`; errors do not reveal whether the token exists.
- Dependency and integrity surface: no new package, library, install hook, SaaS, supplier API, or QR service was added. Hardware and QR rendering remain explicitly off sale/pending.

## OWASP categories

- A01 / API1 / API5: handled by administrator capability + nonce + domain object validation; public route is intentionally anonymous and read-only.
- A02 / API2: WordPress owns the authenticated session; tokens use PHP CSPRNG and are not credentials.
- A03 / API3: no SQL/shell/deserialization; admin output is escaped; input is explicitly allowlisted.
- A04 / API4 / API6: body/list limits, transient dedupe, minute cap, bounded history/metrics, and no expensive downstream calls.
- A05 / API8: exact configured host, no debug output, uniform public failure, no REST/CORS surface.
- A06 / A08: no dependency or remote update channel introduced.
- A07: WordPress owns login/session/MFA policy; the feature adds no authentication primitive.
- A09: bounded assignment audit identifies administrator, action, old/new listing, and time without request bodies or secrets.
- A10 / API7 / API10: not applicable; there is no server-side fetch or third-party response.
- API9: the only new public route is documented in the secure design and shared contracts before deployment.

## Residual findings

1. `P0-13` remains a blocker: StartHost/StackProtect must allow normal anonymous Directory requests before device URLs can be considered usable.
2. The administrator list is intentionally capped at 100 for the pre-sale foundation; pagination/search is required before material scale.
3. Database administrators could tamper with the in-database audit. An external append-only audit is not justified before hardware launch but should be revisited for paid inventory.
4. There is no customer self-service claim, QR encoder, supplier, checkout, or order fulfillment in this revision. Marketing must not claim otherwise.
5. The exact consolidated revision still requires `rafter run --mode fast`; the standard quota is currently exhausted and paid Plus is not authorized.
