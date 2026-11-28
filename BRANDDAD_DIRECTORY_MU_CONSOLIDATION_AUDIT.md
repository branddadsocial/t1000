# BrandDad Directory must-use plugin consolidation audit

Date: 2026-11-28  
Environment: production WordPress admin, read-only inspection  
Status: inventory complete; no plugin was disabled, moved, deleted, renamed, or edited

## Verified inventory

- WordPress reports **178 must-use plugins** in `wp-content/mu-plugins`.
- WordPress also reports 51 regular plugins: 39 active and 12 inactive.
- Because every root-level must-use PHP file is loaded automatically, the 178-file layer is a credible contributor to the Directory's slow and intermittent requests. It is not proof of the hosting/database incident by itself; StartHost database/PHP-worker telemetry remains required.
- The audited Food & Beverage browse route was restored after inspection and still showed the intended location-first flow with no listings before a city is selected.

## Raw or library entries visible as root-level must-use files

- `00-bds-dir-hang-guard-mu.php`
- `000-bd-cache-gen.php`
- `bd-network-home-blog.php`
- `bds-codex-bridge-lib.php`
- `bds-customer-hub-lib.php`
- `bds-directory-ai-precision-lib.php`
- `bds-directory-featured-ads-lib.php`
- `bds-directory-go-links-lib.php`
- `bds-directory-smc-image-fit-mu.php`
- `bds-preaug7-hide-mu.php`
- `security.php`

Library files may be deliberately loaded directly or may be harmless no-ops. Do not move them until their include graph and direct-load behavior are proven.

## Highest-confidence retirement candidates

These names explicitly describe temporary, one-run, retired, or cutover behavior. They are candidates for a controlled archive only after their completion marker, dependent hooks, and rollback file are verified:

- BDS GSC verify meta — `bds-gsc-verify-meta-mu.php`
- BrandDad Directory Home Cache Repair (Temporary) — `bds-directory-home-cache-repair-mu.php`
- BrandDad Directory Multi-City Leads Import (one-run) — `bds-directory-mc-leads-import-oneshot.php`
- BrandDad Directory Seed (one-run) — `bds-directory-seed-branddad-mu.php`
- BrandDad Engagement Group (RETIRED — API Account Control) — `bds-directory-engagement-group-mu.php`
- BrandDad SMM prepaid cutover (REST once) — `bds-smm-prepaid-rest-mu.php`
- BrandDad LC Kill Switch — `aaa-bd-lc-killswitch.php`

The already documented exact-file removal for `bds-directory-home-cache-repair-mu.php` remains a separate destructive production action and must not be combined with other cleanup.

## Local-source classification

Local or archived source evidence was found for all seven named candidates. The live file must still be hash-matched before relying on a retirement classification.

- `bds-directory-seed-branddad-mu.php`: strongest archive candidate. The reviewed source exits through an unconditional top-level `return;` before registering any hook; the former GET force trigger is explicitly retired. If the live hash matches the reviewed source, moving this one file to a dated non-executable archive should remove include/parse work without changing runtime behavior.
- `bds-directory-home-cache-repair-mu.php`: strong archive candidate after the already verified repair. The reviewed source is an administrator-only single-use homepage cache tool and explicitly says it is intended to be removed after the repair. Its exact removal remains a separate confirmed production action.
- `bds-directory-engagement-group-mu.php`: **keep for now**. Although the product is retired, the file still registers the `/engagement/` redirect, retired REST responses, legacy status/admin compatibility, and related hooks. Removing it without a smaller compatibility replacement could revive dead routes or break callers.
- `aaa-bd-lc-killswitch.php`: **keep for now**. It actively suppresses the older language/currency UI and assets. Removing it by itself could restore the translator clutter the owner asked to keep off the public site. Retire it only together with the underlying obsolete switcher layer.
- `bds-smm-prepaid-rest-mu.php`: **keep for now**. It still registers an authenticated status/cutover route and can mutate exact product metadata when deliberately invoked. Confirm cutover completion, remove every dependency, and preserve status evidence before retirement.
- `bds-gsc-verify-meta-mu.php`: **keep for now**. A 296-byte archived source stub adds the Google verification meta at `wp_head` priority 1, and a fresh public homepage response still contains that exact tag. No alternative DNS verification record was observed in the focused check. Removing it could break Search Console ownership.
- `bds-directory-mc-leads-import-oneshot.php`: **block execution, then archive after proof**. The historical template uses an unauthenticated shared GET token, elevates the request to WordPress user ID 1, and writes listings. It self-renames only when the final run supplies `finish=1` and completes without errors. Because production still reports the executable `.php` filename, the safe release adds a fail-closed 410 guard; exact live source/hash and completion evidence are still required before moving the legacy file.

No source-backed evidence currently supports removing the GSC ownership tag, engagement compatibility layer, language kill switch, or SMM cutover route.

Reviewed-source SHA-256 references for later live comparison:

- Seed: `A94D565516296D6C191A338CF0E6BE27263AB931F7603A1E771E2E51402A9392`
- Homepage cache repair: `4BE0D58578E6662E1DE16888BD64CECE37E40AB42874348BBB2E97B5C4588B08`
- Engagement compatibility layer: `D982942910EEFC1AF06EE55AE3FFDB7407385288D9DED735A9462FA90952547C`
- Language/currency kill switch: `8FD9090799402E9644322DED920042FCDCE3B8767FF6672D3F39C10741369114`
- SMM cutover route: `32FBC219BDC7C2BFCDF41BA7769E870C8326C15D3A6D1AF47A38117E04AB3E1A`
- Multi-city importer historical template: `DAA42B01B014D5282A36F1FF3DCCAA54906B9D0A499117A738BAF8B270EEA223`

## Live-source capture status

The 2026-11-28 read-only StartHost File Manager attempt did not reach the Directory MU-plugin folder. The hosting file browser reported `CONNECTION PROBLEM` while listing the account root, then the authenticated session expired. No file was opened, edited, moved, renamed, uploaded, or deleted. Live hash capture remains blocked until StartHost's file-manager connection is healthy and a fresh authenticated session is available.

## Multi-city importer retirement guard design

The historical source inventory contains a template matching the live plugin name `bds-directory-mc-leads-import-oneshot.php`. That template accepts a public GET query, sets WordPress user ID 1, and performs listing writes. Its self-retirement occurs only when the caller supplies `finish=1`, the final batch completes, and the run has no errors. Because the production MU inventory still exposes the executable `.php` filename, the import trigger must be treated as live until its exact source/hash is captured.

Secure-design decisions for the staged guard:

- **Data flow / trust boundary:** Internet request query → CDN/WAF → WordPress MU bootstrap → local retirement guard. No request field is persisted or forwarded.
- **Accepted input:** only the presence of the exact legacy key `bds_mc_leads` matters. Its value, batch, size, city, photo, and finish parameters are never parsed or reflected.
- **Behavior:** a request containing that key receives a generic HTTP 410 response before the legacy importer callback runs. Every request without that exact key is unchanged.
- **Authorization:** there is no public or administrator bypass. Any future import requires a new authenticated, nonce-protected, bounded workflow instead of re-enabling the shared URL token.
- **Side effects:** the guard performs no database, file, cache, account, listing, payment, or provider write. It only terminates the retired trigger request.
- **Abuse twin:** an attacker replays the known legacy URL to create/update listings or consume server resources; the guard turns the request into a constant-cost 410 response.
- **STRIDE:** spoofing/elevation are closed by removing the URL-token path; tampering is prevented because no input reaches the importer; disclosure is limited by a generic response; denial risk is bounded to ordinary WordPress bootstrap cost; repudiation is not material because the retired endpoint performs no action.
- **Residual risk:** the legacy importer file remains parsed on normal requests until separately archived. The guard prevents execution but does not remove that parse cost. Exact live hash capture and recoverable archive remain separate follow-up work.

Manual Rafter/OWASP review of the staged guard (ASVS L2 because the retired path formerly performed privileged listing writes):

- A01 / V4 deny-by-default: `deploy/00-bds-directory-import-retirement-guard-mu.php:18-32` offers no authenticated or unauthenticated bypass and runs at init priority `-1000`, before the historical priority `99` callback.
- A03 / V5 input and output handling: lines 19-21 check only the exact query-key presence; lines 24-31 return a constant JSON body and never parse, persist, log, execute, or reflect the request value.
- A04 / V11 abuse resistance: every legacy-trigger request takes the same bounded termination path; the focused behavior test covers attacker-controlled value, batch, and finish inputs.
- A05 / V7 error handling: the response is generic, cache-disabled, and contains no token, path, stack, database, or listing detail.
- A02, A06-A10 / V2-V3, V6, V8-V10, V12-V14: not present in this diff—no credential, cryptography, dependency, session, deserialization, file operation, outbound request, database query, or new external service is introduced.
- Automated remote SAST/SCA remains intentionally deferred to the one final `rafter run --mode fast` on the stable release revision. The guard is not production-ready until that required gate passes.

## Overlap groups requiring source comparison

### Guest HTML/cache path

- BrandDad Directory Home Cache Repair (Temporary)
- BrandDad Directory Homepage Compatibility
- BrandDad Directory Look Lock
- BrandDad Directory origin HTML cache writer
- BrandDad Eco Early HTML Cache
- BrandDad Ecosystem Perf

### Language presentation

- BrandDad Language & Currency Switcher
- BrandDad Language Switch
- BrandDad LC Kill Switch

### Metadata and well-known files

- BrandDad Directory Rafter Meta
- BrandDad Directory Share Meta Fallback
- BrandDad Directory Sitemap + Robots Fix
- BrandDad Directory Well-Known

### Navigation and route chrome

- BrandDad Directory CTA Fix
- BrandDad Directory Menu Chrome Lock
- BrandDad Directory Support Chrome + Mobile Concierge Polish
- BrandDad Directory Type Doors
- BrandDad Nav Fix
- BrandDad Network Connect

### Homepage composition

- BrandDad Directory Front Compose
- BrandDad Directory Home Blog
- BrandDad Directory Home Browse
- BrandDad Directory Home Cache Repair (Temporary)
- BrandDad Directory Home CTA Place Fix
- BrandDad Directory Home Featured
- BrandDad Directory Home SEO Categories
- BrandDad Directory Home SEO Links
- BrandDad Directory Homepage Compatibility

Overlap does not mean duplication. Protected live versions, load order, cached output, and rollback dependencies must be compared before any consolidation.

## Safe consolidation sequence

1. Export a file-and-database backup and record hashes, permissions, and exact load order.
2. Obtain the source for only the named candidate group and map hooks, includes, options, scheduled actions, REST routes, and generated cache files.
3. Prove one candidate at a time on isolated staging with mobile, desktop, checkout, listing, account, cache, cron, and rollback smoke tests.
4. Move one proven-retired file to a non-executable dated archive rather than deleting it.
5. Observe production error rate, Directory response time, checkout, account, and Action Scheduler health before considering the next candidate.
6. Keep protected catalog, launch, Featured, Look Lock, Menu Chrome, and Revenue modules unchanged unless their current source and ownership contract explicitly authorize a replacement.

## Decision

No broad plugin purge is approved. The immediate release remains safer with the current working behavior plus the documented host telemetry blocker than with an untested 178-file cleanup. The final Rafter scan should cover the consolidated release code once; it should not be spent on exploratory cleanup revisions.
