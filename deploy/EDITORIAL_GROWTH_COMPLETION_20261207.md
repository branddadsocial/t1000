# BrandDad Automated Editorial Growth — implementation status

Date: 2026-12-07 (America/Cancun)

## Implemented and verified in Make

- Scenario **5078295** remains active at 07:00 daily. Its research prompt contains the approved Monday–Sunday international rotation, requires credible public sources, forbids invented interviews/ratings/private information, and holds named-person work without identity and image-rights certainty.
- Scenario **5079430** now resolves Directory identity before reading either site's subject history. History reads use the canonical subject returned by the Directory API when available. Shared snapshots use the deterministic `subject_id` when available and the prior normalized subject as a backward-compatible fallback.
- Scenario **5091282** remains an active read-only audit using the approved MyMarky connection **4910212**. Four prerequisite reads were added: Social promotion queue, Social website calendar, Directory promotion queue, and Directory website calendar. It still reads each MyMarky workspace's published and scheduled posts and Instagram statistics. No create/schedule/publish module was added.
- Scenario **1717130** remains active. It reads the Social publication event feed, runs an independent editor, and its LinkedIn publish module is gated against empty, `HOLD`, shorter-than-50, and longer-than-3000-character output.
- Scenarios **5083537**, **5083538**, **5081569**, and **5081571** remain active with no module issues and no incomplete executions.

## Website code deployed

- `bds-editorial-intel-mu.php` **1.0.3**
  - Adds a deterministic opaque `subject_id` and canonical `subject` to `/subject`.
  - Canonicalizes exact handle/profile matches to the one verified website host.
  - Canonicalizes `/memory` and `/import` when a validated unique listing is supplied.
  - Preserves all existing history; no destructive merge or deletion occurs.
  - Restricts duplicate discovery to public posts and rejects non-public imports unless the authenticated user can read the post.
  - Requires literal JSON booleans for consent fields and safely hex-escapes JSON-LD embedded in HTML.
- `bds-editorial-ops-mu.php` **1.0.1**
  - Adds authenticated read-only `GET /wp-json/bds-editorial/v1/growth-dashboard?days=30`.
  - Reports measured published Make articles, feature records, unique subjects, stored categories/places, linked and claimed profiles, recorded notification deliveries, and verified account flags.
  - Caps the period at 365 days, article/memory rows at 500, and customer checks at 100.
  - Returns search, social, inquiry, and revenue fields as unavailable instead of inventing attribution.
  - Does not call a third party, publish, message, charge, or expose contact values/order amounts.
  - Restricts the aggregate growth dashboard to administrators with `manage_options`.
- API documentation and local helper tests were updated.
- Both plugin files were uploaded through the StartHost ClientPanel file manager to both production installations:
  - `/public_html/branddad.social/wp-content/mu-plugins/`
  - `/public_html/directory.branddad.social/wp-content/mu-plugins/`
- ClientPanel reported **Completed** for all four file transfers.

## Test evidence

- PHP syntax: passed for both edited MU plugins.
- Local helper tests: **9 passed, 0 failed**.
- Local secrets scans: no findings in either edited MU plugin.
- Rafter Plus scan **84b62125-2b4d-4e08-841e-274fd43b91c7** completed using the one approved paid scan.
- Six Rafter findings were fixed: private/draft metadata exposure, import authorization, consent boolean parsing, JSON-LD script escaping, growth-dashboard authorization, and sensitive verification details in documentation.
- Manual API review:
  - Function-level authorization reuses the fail-closed WordPress Application Password gate; the aggregate growth route additionally requires `manage_options`.
  - The shared authenticated attempt limit remains 30 requests per user per hour.
  - No caller-supplied object ID is accepted by the growth route.
  - Returned data is aggregate and excludes email, phone, WhatsApp, customer names, order values, credentials, and message bodies.
  - Work is bounded and no outbound request or mutation occurs.

## Deployment and live verification

The final user-approved Rafter Plus scan was used for this upload batch. No additional Rafter scan was consumed. SSH remained unavailable, so deployment used the working StartHost ClientPanel file manager.

The two production directories now contain the uploaded plugin files. Direct unauthenticated REST verification from the local command environment is blocked by the host's generic HTTP 403 rule for the entire `/wp-json/` index on both sites, not only the new route. Consequently:

- Production file transfer: verified in ClientPanel.
- Local syntax and helper behavior: verified.
- Unauthenticated route behavior from this host: not independently verified because the host intercepts `/wp-json/` with a generic HTML 403 response.
- No authenticated editorial request was consumed for this deployment check.

## Next scheduled executions

All times America/Cancun:

- 5078295 Directory research/draft: 2026-12-08 07:00.
- 5083537 Social publication queue: 2026-12-08 08:30.
- 5083538 Directory publication queue: 2026-12-08 08:40.
- 5081569 Social publication monitor: 2026-12-08 09:00.
- 5081571 Directory publication monitor: 2026-12-08 09:05.
- 1717130 founder LinkedIn: 2026-12-08 09:10.
- 5091282 MyMarky/calendar audit: 2026-12-08 15:00.
- 5078294 Social research/draft: 2026-12-09 07:00.

## Safeguards preserved

- `promote: false` remains a hard stop.
- No social content was created, scheduled, or published in testing.
- No subject notification was sent.
- No Stripe charge or customer AI execution was initiated.
- No purchase, plugin installation, price change, or customer-record mutation occurred.
