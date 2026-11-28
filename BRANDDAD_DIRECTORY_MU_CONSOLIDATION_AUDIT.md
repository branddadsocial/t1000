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

Local or archived source evidence was found for all seven named candidates. On 2026-11-28, the four priority live files were also opened read-only in the authenticated StartHost editor and copied exactly for byte-count and SHA-256 comparison. No file was saved or changed.

- `bds-directory-seed-branddad-mu.php`: **do not classify from the archived no-op copy**. The live 29,144-byte source does not match the 30,209-byte reviewed no-op copy. The live source still accepts the public shared token `bds_seed=BDS_SEED_2026`, assigns WordPress user ID 1, and runs the seed routine. It normally no-ops after `bds_seed_branddad_done`, but the force token bypasses that completion option. Treat it as an executable privileged legacy trigger until a fail-closed replacement is reviewed and the completion marker is proved; then archive it recoverably.
- `bds-directory-home-cache-repair-mu.php`: strong archive candidate after the already verified repair. The live 3,702-byte source is an exact SHA-256 match for the reviewed administrator-only single-use homepage cache tool and explicitly says it is intended to be removed after the repair. Its exact removal remains a separate confirmed production action.
- `bds-directory-engagement-group-mu.php`: **keep for now**. Although the product is retired, the file still registers the `/engagement/` redirect, retired REST responses, legacy status/admin compatibility, and related hooks. Removing it without a smaller compatibility replacement could revive dead routes or break callers.
- `aaa-bd-lc-killswitch.php`: **keep for now**. It actively suppresses the older language/currency UI and assets. Removing it by itself could restore the translator clutter the owner asked to keep off the public site. Retire it only together with the underlying obsolete switcher layer.
- `bds-smm-prepaid-rest-mu.php`: **keep for now**. It still registers an authenticated status/cutover route and can mutate exact product metadata when deliberately invoked. Confirm cutover completion, remove every dependency, and preserve status evidence before retirement.
- `bds-gsc-verify-meta-mu.php`: **keep for now**. A 296-byte archived source stub adds the Google verification meta at `wp_head` priority 1, and a fresh public homepage response still contains that exact tag. No alternative DNS verification record was observed in the focused check. Removing it could break Search Console ownership.
- `bds-directory-mc-leads-import-oneshot.php`: **block execution, then archive after proof**. The exact live 64,425-byte source confirms the unauthenticated shared GET token, elevation to WordPress user ID 1, and listing writes. It self-renames only when the final run supplies `finish=1` and completes without errors. Because production still exposes the executable `.php` filename, the staged fail-closed 410 guard remains required before any release; completion evidence and a recoverable archive are still required before moving the legacy file.

No source-backed evidence currently supports removing the GSC ownership tag, engagement compatibility layer, language kill switch, or SMM cutover route.

Reviewed-source SHA-256 references for later live comparison:

- Seed: `A94D565516296D6C191A338CF0E6BE27263AB931F7603A1E771E2E51402A9392`
- Homepage cache repair: `4BE0D58578E6662E1DE16888BD64CECE37E40AB42874348BBB2E97B5C4588B08`
- Engagement compatibility layer: `D982942910EEFC1AF06EE55AE3FFDB7407385288D9DED735A9462FA90952547C`
- Language/currency kill switch: `8FD9090799402E9644322DED920042FCDCE3B8767FF6672D3F39C10741369114`
- SMM cutover route: `32FBC219BDC7C2BFCDF41BA7769E870C8326C15D3A6D1AF47A38117E04AB3E1A`
- Multi-city importer historical template: `DAA42B01B014D5282A36F1FF3DCCAA54906B9D0A499117A738BAF8B270EEA223`

## Live-source capture status

The first 2026-11-28 StartHost attempt ended on `CONNECTION PROBLEM` without reaching the Directory files. A later authenticated retry succeeded. Each target was opened in the StartHost code editor, selected and copied without saving; the editor was closed after capture. No live file was edited, moved, renamed, uploaded, or deleted.

| Live file | Bytes | Live SHA-256 | Comparison / decision |
|---|---:|---|---|
| `bds-gsc-verify-meta-mu.php` | 296 | `EFEED0E8CA76227799C03F4ED9933658C46D738515EE47FEE38E0F44F96B8235` | Exact live source emits the currently observed Search Console verification tag. Keep until an authoritative alternate ownership method is proved. |
| `bds-directory-mc-leads-import-oneshot.php` | 64,425 | `27392BBBF6878C30B60C45CCFA47803C676F89CFF470ACF302A1838836E9D6A0` | Exact live source confirms the public shared-token/user-1 importer. Do not invoke. Staged 410 guard must pass final Rafter before deployment; archive only after completion/rollback proof. |
| `bds-directory-seed-branddad-mu.php` | 29,144 | `BFA8BFC77B37B7E7981A81C9D14AFE30B4238B894E1DA235EC23F2AF0AE5D0FA` | Does **not** match reviewed no-op copy `A94D...9392`; exact live source still exposes a public force token and user-1 elevation. Do not invoke or archive based on the old copy. |
| `bds-directory-home-cache-repair-mu.php` | 3,702 | `4BE0D58578E6662E1DE16888BD64CECE37E40AB42874348BBB2E97B5C4588B08` | Exact match to reviewed temporary admin-only repair. Remains a recoverable archive candidate after separate destructive-action approval. |

The live hashes close the source-identification gate, not the security/deployment gate. The importer guard and any seed-trigger retirement change touch privileged request execution and remain undeployed until the required final Rafter fast scan can review the exact release revision.

## Legacy privileged-trigger retirement guard design

The exact live `bds-directory-mc-leads-import-oneshot.php` source accepts a public GET query, sets WordPress user ID 1, and performs listing writes. Its self-retirement occurs only when the caller supplies `finish=1`, the final batch completes, and the run has no errors. The exact live `bds-directory-seed-branddad-mu.php` also accepts a public GET force token, sets WordPress user ID 1, and can seed listings/products even after the normal completion option is present. Because production still exposes both executable `.php` files, both public force triggers must be treated as live until the reviewed guard is deployed and archive proof is complete.

Secure-design decisions for the staged guard:

- **Data flow / trust boundary:** Internet request query → CDN/WAF → WordPress MU bootstrap → local retirement guard. No request field is persisted or forwarded.
- **Accepted input:** only the presence of either exact legacy key, `bds_mc_leads` or `bds_seed`, matters. Values and companion parameters are never parsed, normalized, logged, stored, or reflected. Unknown keys remain untouched.
- **Behavior:** a request containing either retired key receives one generic HTTP 410 response before either legacy callback runs. Every request without both exact keys is unchanged.
- **Authorization:** there is no public or administrator bypass. Any future import requires a new authenticated, nonce-protected, bounded workflow instead of re-enabling the shared URL token.
- **Side effects:** the guard performs no database, file, cache, account, listing, payment, or provider write. It only terminates the retired trigger request.
- **Abuse twin:** an attacker replays either known legacy URL to create/update listings/products or consume server resources; the guard turns both requests into the same constant-cost 410 response.
- **STRIDE:** spoofing/elevation are closed by removing both URL-token paths; tampering is prevented because no request value reaches an importer/seed routine; disclosure is limited by one generic response; denial risk is bounded to ordinary WordPress bootstrap cost; repudiation is not material because the retired endpoints perform no action.
- **Negative-space assumptions:** the guard must load before both priority-5 and priority-99 legacy callbacks; WordPress core `wp_send_json()` remains the sole termination mechanism; no hidden caller is permitted to depend on the public tokens. The safer failure is an explicit 410 rather than silently retaining privileged backdoors.
- **Baseline:** OWASP ASVS L2, specifically V4 access control, V5 input handling, V7 error/logging behavior, and V11 abuse resistance; NIST SSDF PW.1/PW.6 and RV.1 apply to review, deployment, and subsequent vulnerability handling.
- **Residual risk:** both legacy files remain parsed on normal requests until separately archived. The guard prevents trigger execution but does not remove their parse cost. Completion proof and recoverable archive remain separate follow-up work.

Manual Rafter/OWASP review of the staged guard (ASVS L2 because the retired path formerly performed privileged listing writes):

- A01 / V4 deny-by-default: `deploy/00-bds-directory-import-retirement-guard-mu.php:18-35` offers no authenticated or unauthenticated bypass and runs at init priority `-1000`, before the historical priority-5 seed and priority-99 importer callbacks.
- A03 / V5 input and output handling: lines 19-22 check only the presence of the two exact query keys; lines 26-33 return one constant JSON body and never parse, persist, log, execute, or reflect either request value.
- A04 / V11 abuse resistance: every legacy-trigger request takes the same bounded termination path; the focused behavior test covers importer-only, seed-only, combined-key, attacker-controlled value, batch, and finish cases.
- A05 / V7 error handling: the response is generic, cache-disabled, and contains no token, path, stack, database, or listing detail.
- API1/BOLA and API3/BOPLA: N/A; the guard accepts no resource identifier/body and returns no object/property data. API5/BFLA is closed by making both formerly privileged public flows unconditionally unavailable. API4/API6 resource and business-flow abuse are bounded to ordinary WordPress bootstrap plus a constant response. API8 uses a fixed non-diagnostic response. API9 records the retired surface and exact live hashes here. API7/API10 are N/A because no fetch or third party is introduced.
- A02, A06-A10 / V2-V3, V6, V8-V10, V12-V14: no credential, cryptography, dependency, session, deserialization, file operation, outbound request, database query, or new external service is introduced. File-scoped `rafter secrets` found no secret.
- Deterministic verification: focused behavior passes; complete local regression passes 49 Node contracts, 23 PHP behavior tests, 70 deployment PHP lints, and `git diff --check` with zero failures.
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
