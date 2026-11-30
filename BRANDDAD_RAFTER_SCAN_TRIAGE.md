# BrandDad Rafter Scan Triage

Date: 2026-11-30

Scan: `aafa05a2-a315-420d-891f-4fca71d94111`

Mode: standard fast (not Plus)

Scanned commit: `3a4c40285b0779d3f7d8a5a310f33c96ab7ddb7c`

## Quota discipline

- The scan consumed exactly one paid fast scan.
- The earlier detached-worktree attempt `e6b33df5-98d7-460c-ae8d-a848c7f15c10` failed with `BRANCH_NOT_FOUND` before analysis and did not reduce the remaining quota.
- No additional scan is permitted until the complete local regression, checksum verification, diff review, and local secret scan pass on the final candidate.
- Paid Plus is not authorized and must not be run.

## Result and disposition

The scan reported 25 errors, 3 warnings, and 9 notes across six rule families. The findings were grouped and traced rather than rescanned piecemeal.

### REST permission callbacks — fixed

- 24 error findings reported literal `permission_callback => '__return_true'`; one additional error reported the intentionally public sales-chat POST as a public write.
- Every literal `__return_true` permission callback was removed from `deploy/`.
- Public creator discovery, public RSVP availability, and the sales catalog now have named GET-only permission callbacks.
- Every staging acceptance report now repeats its exact configured-host predicate in `permission_callback`; these routes remain GET-only, parameter-free, minimized reports.
- The anonymous sales chat remains intentionally public, but its named permission callback now enforces POST, configured-provider readiness, the owned-origin browser policy, and the 16 KiB request ceiling before the handler runs. The handler still enforces serialized per-client/global rate limits, a bounded message, a fixed provider endpoint, no redirects, a bounded response, link stripping, and authoritative server-side offers.
- Contract: `tests/rafter-rest-hardening-contract.mjs` prevents reintroduction of the literal bypass.

### Smart Profile admin-post nonces — reviewed false positives

The three warnings point at hook registration lines for export, delete, and media-kit actions. They are not nonce-free handlers. All three call `bds_smart_profile_analytics_action_listing()`, which requires POST, bounds the request, resolves the exact listing id, calls `check_admin_referer()` with an action and listing-bound nonce, and then requires native `edit_post` authority. The originating forms use matching `wp_nonce_field()` values. No anonymous `admin_post_nopriv_*` hook exists.

### `preg_match` comparisons — fixed

All seven reported comparisons were changed to explicit `1 === preg_match(...)` or fail-closed `1 !== preg_match(...)`. The same strict comparison was applied to the remaining validation branches in the touched files so a regex error cannot be interpreted as a match.

### Media-kit HTML content type — reviewed false positive

The reported response is not AJAX and does not return JSON. It is an owner-authorized, print-ready HTML media kit, so `text/html; charset=UTF-8` is the correct content type. Dynamic values are context-escaped. The response is no-cache and includes `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, and a restrictive CSP with no scripts, forms, frames, or remote resources.

### Provider-output extraction — reviewed false positive

`bds_ai_exec_extract_output()` receives one ordinary array argument and recursively inspects a fixed list of documented provider response keys. It is not variadic, does not unpack arguments, does not deserialize executable data, strips HTML, and bounds the returned text to 12,000 characters. The reported "only argument" pattern is not applicable.

## Rescan gate

One final standard fast scan may be run only after:

1. all focused and full local tests pass;
2. every changed deployable lints;
3. release and staging checksums pass from a clean checkout;
4. `git diff --check` passes;
5. `rafter secrets .` reports no secret;
6. the exact candidate commit is pushed to the named remote branch.

## Final scan result

- Final standard fast scan: `5b226d14-5416-4063-a49c-335c4a12eb22`
- Exact scanned code commit: `e2b669009d546c0b602ce2814293c03e8918b8bf`
- Result: **0 errors, 3 warnings, 2 notes**
- The 24 REST callback errors, public-write error, and seven regex notes are resolved.
- The remaining three warnings are the centralized nonce false positives described above. Each handler reaches the same POST/matching-nonce/native-capability gate before any action.
- The remaining HTML note is the intentional owner-only print document described above, not an AJAX/JSON response.
- The remaining array note is the fixed-key, single-argument, text-sanitizing provider-output parser described above, not argument unpacking or deserialization.
- No further scan was run. Usage after completion is 17/30 fast, leaving 13 fast scans; Plus remains unused at 0/1.
- A later documentation-only commit records this result. It does not change the scanned `deploy/` or `tests/` trees and therefore does not invalidate the code review.

## Dual-storage compatibility scan

- Scan: `af3b86f8-b836-49e8-9bbd-b671003931f6`
- Exact remote branch commit: `9118a6327f4e5c86a3e22d6e8b9f84649f8ad866`
- Result: **0 errors, 3 warnings, 2 notes**.
- The three nonce warnings, one intentional HTML media-kit note, and one bounded
  provider-output parser note are the same five fully traced false positives above.
  The new dual-storage entitlement resolver produced no finding.
- Detached-worktree submission `d2f66482-ec5b-47a4-963e-6f727249cadc` failed
  before analysis with `BRANCH_NOT_FOUND`, was marked non-retryable in that context,
  and did not consume quota. The exact commit was then scanned through its pushed
  named branch.
- Usage after the successful scan is 18/30 fast, leaving 12; Plus remains unused
  at 0/1. No further scan is needed unless security-sensitive deployable code changes.

## Directory free-listing retirement scan

- Scan: `e14c6327-c17b-45bf-885d-b0cba65c057d`.
- Exact remote branch commit: `8ff92c426fcd2db6381d792947668b02c87e97e6`.
- Result: **0 errors, 3 warnings, 2 notes**.
- The new Directory free-listing guard produced no finding.
- The three nonce warnings, intentional HTML media-kit note, and bounded provider-output parser note are the same five fully traced false positives above; none is in the new guard.
- A detached-worktree submission `cf6587c9-...` failed before analysis with `BRANCH_NOT_FOUND` and did not consume quota. The exact commit was then scanned through its pushed named branch.
- Paid Plus remains unused. No further scan is needed for this exact revision.

## Social paid-order receipt scan

- Initial scan `51c99be3-f0eb-4060-a262-44d290ec3d2b` started while the new commit was still being pushed and was not accepted as exact-revision evidence. It returned only the five already-triaged repository findings.
- First exact receipt scan `ca405511-cc74-4cc0-8bfe-196a361ea8d2` reviewed remote commit `3a9a1028d1784214ed0083abcf5c2c7f10ac1132`. It found one new output warning because the full HTML document reached `echo`; the implementation was changed to pass the complete document through an explicit `wp_kses()` element/attribute allowlist.
- Final scan `db8b03c1-16cd-4903-8266-dd5748a04003` reviewed exact remote commit `66e714149ac454298e77f4017858c0b1f683cada`. Result: **0 errors, 3 previously traced nonce warnings, and 3 notes**.
- The receipt produced no remaining warning. Its one new note is a false positive: `admin-post.php?action=bds_download_order_receipt` is not AJAX and is not a JSON response. It intentionally sends a no-cache `text/html` attachment after session, exact-order ownership/admin, paid-state, order-bound nonce, output-escaping, and final `wp_kses()` checks. JSON would break the customer download contract.
- The other five findings are the same centralized Smart Profile nonce warnings, intentional owner-only HTML media-kit note, and bounded provider-output parser note already traced above.
- Full regression after remediation passes 64 Node contracts, 37 PHP behavior tests (excluding the unrelated dirty Cursor-owned customer-hub test), 88 deploy PHP lints, `git diff --check`, and local secret scanning.
- Usage after the exact final scan is 22/30 fast, leaving 8; Plus remains unused at 0/1. No further scan is needed for this exact revision.

## Hosted receipt acceptance revision scan

- Scan `d5d4e236-8551-45c4-9282-b2d997e0ae3d` reviewed the exact hosted-acceptance revision on 2026-11-30.
- Result: six non-error findings and no new defect in the receipt or staging harness.
- Three warnings are the previously traced Smart Profile hook-registration nonce false positives; the centralized handler performs the matching action/listing nonce and native capability checks.
- Two HTML content-type notes are intentional attachment responses (owner-only media kit and paid-order receipt), not AJAX/JSON endpoints. Both are escaped/allowlisted and send restrictive no-cache/security headers.
- The remaining note is the existing bounded provider-output parser false positive; it uses a fixed response-key allowlist, strips HTML, and caps output.
- Plus was not run. Do not spend another scan on these unchanged bytes; the next standard scan is reserved for one coherent final SEO security-surface batch.

## SEO Intelligence & Indexing Manager scan

- Exact successful scan: `4de24760-f8c9-4271-b8e2-302ed283c318` on pushed branch commit `e0da8f1a2f62d0102f0266fd5da884accc478280`.
- Result: **0 errors; 7 non-error findings across four rule families**.
- Three Smart Profile nonce warnings are the previously traced hook-registration false positives. Each handler immediately reaches `bds_smart_profile_analytics_action_listing()`, which enforces POST, request size, action/listing-bound `check_admin_referer()`, and native listing authority; originating forms emit matching nonces.
- One new credential-in-URL warning points to the staging harness's literal hostile test input `https://user:pass@branddad.social/`. The value is passed only to `bds_seoim_normalize_url()` and the assertion requires an empty result. It never reaches `wp_safe_remote_*`, a log, a redirect, a browser, or a provider. Keeping the abuse input explicit proves credential-bearing URLs fail closed; this is a reviewed false positive.
- Two HTML content-type notes are the already-reviewed owner-only media-kit document and paid receipt attachment, not AJAX/JSON responses. Their contracts require HTML and both apply authorization plus restrictive response headers and escaped/allowlisted output.
- One array note is the already-reviewed single-argument fixed-key provider-output parser; it performs no argument unpacking or deserialization and strips/bounds returned text.
- The new SEO core produced no finding. No code change or rescan is warranted for these traced results.
- Detached-worktree submission `ddc6364f-dff5-4ed3-ba4d-b2581f9b0b4a` failed before analysis with `BRANCH_NOT_FOUND` because a detached HEAD was auto-selected. Unlike earlier failed submissions, current Rafter usage shows that this attempt consumed one fast credit. The successful explicitly named-branch scan consumed one more. Usage is now 24/30 fast, leaving 6; Plus remains unused at 0/1.

## SEO hosted-acceptance correction scan

- Exact successful scan: `1f894f18-bc72-4005-a7a2-2a4c29061fbd` on pushed branch commit `d051ab9e6624fcbb8e6953bad82f4c8f93171a0d`.
- Result: **0 errors, 4 warnings, 3 notes**.
- The only finding in a changed file is the same deliberate credential-bearing hostile input, now on its shifted helper line. It remains an assertion-only input to `bds_seoim_normalize_url()` and is required to return an empty string; it is never fetched, logged, redirected, rendered, or sent to a provider.
- The other three warnings and three notes are unchanged, previously traced repository false positives: centralized Smart Profile nonce enforcement, two intentional authenticated HTML document responses, and one bounded fixed-key output parser.
- The corrected sitemap status and fixture-only entitlement-filter changes introduced no finding. Paid Plus remained unused.
