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

Local source was found for five of the seven named candidates. The live file must still be hash-matched before relying on this classification.

- `bds-directory-seed-branddad-mu.php`: strongest archive candidate. The reviewed source exits through an unconditional top-level `return;` before registering any hook; the former GET force trigger is explicitly retired. If the live hash matches the reviewed source, moving this one file to a dated non-executable archive should remove include/parse work without changing runtime behavior.
- `bds-directory-home-cache-repair-mu.php`: strong archive candidate after the already verified repair. The reviewed source is an administrator-only single-use homepage cache tool and explicitly says it is intended to be removed after the repair. Its exact removal remains a separate confirmed production action.
- `bds-directory-engagement-group-mu.php`: **keep for now**. Although the product is retired, the file still registers the `/engagement/` redirect, retired REST responses, legacy status/admin compatibility, and related hooks. Removing it without a smaller compatibility replacement could revive dead routes or break callers.
- `aaa-bd-lc-killswitch.php`: **keep for now**. It actively suppresses the older language/currency UI and assets. Removing it by itself could restore the translator clutter the owner asked to keep off the public site. Retire it only together with the underlying obsolete switcher layer.
- `bds-smm-prepaid-rest-mu.php`: **keep for now**. It still registers an authenticated status/cutover route and can mutate exact product metadata when deliberately invoked. Confirm cutover completion, remove every dependency, and preserve status evidence before retirement.
- `bds-gsc-verify-meta-mu.php`: source not found locally. Verify Search Console ownership no longer depends on its meta tag and capture the live source/hash before considering retirement.
- `bds-directory-mc-leads-import-oneshot.php`: source not found locally. Verify its completion marker, source, and live hash before considering retirement.

No source-backed evidence currently supports removing the engagement compatibility layer, language kill switch, or SMM cutover route.

## Live-source capture status

The 2026-11-28 read-only StartHost File Manager attempt did not reach the Directory MU-plugin folder. The hosting file browser reported `CONNECTION PROBLEM` while listing the account root, then the authenticated session expired. No file was opened, edited, moved, renamed, uploaded, or deleted. Live hash capture remains blocked until StartHost's file-manager connection is healthy and a fresh authenticated session is available.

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
