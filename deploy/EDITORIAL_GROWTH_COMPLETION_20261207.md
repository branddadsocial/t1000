# BrandDad Automated Editorial Growth — implementation status

Date: 2026-12-07 (America/Cancun)

## Implemented and verified in Make

- Scenario **5078295** remains active at 07:00 daily. Its research prompt contains the approved Monday–Sunday international rotation, requires credible public sources, forbids invented interviews/ratings/private information, and holds named-person work without identity and image-rights certainty.
- Scenario **5079430** now resolves Directory identity before reading either site's subject history. History reads use the canonical subject returned by the Directory API when available. Shared snapshots use the deterministic `subject_id` when available and the prior normalized subject as a backward-compatible fallback.
- Scenario **5091282** remains an active read-only audit using the approved MyMarky connection **4910212**. Four prerequisite reads were added: Social promotion queue, Social website calendar, Directory promotion queue, and Directory website calendar. It still reads each MyMarky workspace's published and scheduled posts and Instagram statistics. No create/schedule/publish module was added.
- Scenario **1717130** remains active. It reads the Social publication event feed, runs an independent editor, and its LinkedIn publish module is gated against empty, `HOLD`, shorter-than-50, and longer-than-3000-character output.
- Scenarios **5083537**, **5083538**, **5081569**, and **5081571** remain active with no module issues and no incomplete executions.

## Website code completed locally

- `bds-editorial-intel-mu.php` **1.0.3**
  - Adds a deterministic opaque `subject_id` and canonical `subject` to `/subject`.
  - Canonicalizes exact handle/profile matches to the one verified website host.
  - Canonicalizes `/memory` and `/import` when a validated unique listing is supplied.
  - Preserves all existing history; no destructive merge or deletion occurs.
- `bds-editorial-ops-mu.php` **1.0.1**
  - Adds authenticated read-only `GET /wp-json/bds-editorial/v1/growth-dashboard?days=30`.
  - Reports measured published Make articles, feature records, unique subjects, stored categories/places, linked and claimed profiles, recorded notification deliveries, and verified account flags.
  - Caps the period at 365 days, article/memory rows at 500, and customer checks at 100.
  - Returns search, social, inquiry, and revenue fields as unavailable instead of inventing attribution.
  - Does not call a third party, publish, message, charge, or expose contact values/order amounts.
- API documentation and local helper tests were updated.

## Test evidence

- PHP syntax: passed for both edited MU plugins.
- Local helper tests: **7 passed, 0 failed**.
- Local secrets scans: no findings in either edited MU plugin.
- Manual API review:
  - Function-level authorization reuses the fail-closed WordPress Application Password gate and `edit_posts` capability.
  - The shared authenticated attempt limit remains 30 requests per user per hour.
  - No caller-supplied object ID is accepted by the growth route.
  - Returned data is aggregate and excludes email, phone, WhatsApp, customer names, order values, credentials, and message bodies.
  - Work is bounded and no outbound request or mutation occurs.

## Deployment blocker

The required Rafter fast scan could not run because the account reports **30/30 fast scans used**. Reset: **2026-12-30 10:29 America/Cancun**. Plus was not used because it is paid and requires approval. SSH preflight also timed out at `ssh.clientpanel.us`; no live file was changed.

Therefore the Make changes above are live, but the two new website plugin versions are **implemented locally and not yet deployed**. Do not describe `/growth-dashboard` or stable `subject_id` as live until the Rafter gate passes and both files are uploaded to:

- `/public_html/branddad.social/wp-content/mu-plugins/`
- `/public_html/directory.branddad.social/wp-content/mu-plugins/`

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
