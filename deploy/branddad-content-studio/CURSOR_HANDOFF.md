# Cursor Handoff — Advanced Content Studio

## Branch and ownership

- Branch: `codex/content-studio-intelligence-20261203`
- Codex-owned path: `deploy/branddad-content-studio/`
- Base: customer fulfillment commit `d8b18376`
- Do not replace or pack over Cursor production adapters.

## Reuse, do not rebuild

1. Use the existing WordPress/WooCommerce account and entitlement authority.
2. Reuse fulfillment jobs, allowances, profitability and reconciliation from `deploy/branddad-fulfillment`.
3. Reuse the published FormWise AI Studio; add no duplicate customer app.
4. Preserve the unpublished `branddad-ai-video-director-staged` planning flow.
5. Reuse the existing editorial image preparation only for its current eligible editorial jobs.
6. Reuse the staged video control plane/worker from `codex/video-studio-security-scan-v2`; do not introduce another render API.
7. Reuse MyMarky only as a later review-draft handoff. Publishing remains outside this package.

## Suggested additive storage

Use migrations with explicit tenant/owner columns and unique constraints:

- `bds_content_brand_profiles`: opaque ID, tenant, owner/business, version, JSON tokens/preferences, status, timestamps; unique tenant+owner/business+version.
- `bds_content_assets`: opaque ID, tenant, owner/business, clean object reference, checksum, media metadata, rights/consent manifest, state, retention/expiry.
- `bds_content_sources`: opaque ID, tenant, owner/business, source version/type, canonical URL as data, verified fact manifest, rights state, checksum.
- `bds_content_projects`: opaque ID, tenant, owner/business, contract/version, profile/source versions, state, brief, timestamps.
- `bds_content_project_versions`: immutable normalized inputs and checksum.
- `bds_content_derivatives`: output/platform/angle/language, dedupe key, asset/job reference; unique tenant+dedupe key for active records.
- `bds_content_approvals`: immutable actor, exact project/output checksum, decision, timestamp.
- Extend or reference the existing fulfillment job/usage/cost ledgers; do not create a second billing authority.

JSON columns require schema validation before storage and after read. If the current WordPress database lacks safe native JSON support, store normalized JSON text with checksums and strict decoders; never PHP `unserialize`.

## Implementation order

1. Read contracts and add all feature flags default false.
2. Implement domain repositories with mandatory tenant+owner predicates.
3. Add brand profile and read-only summary routes.
4. Add source/project metadata routes without URL fetching or uploads.
5. Reuse the pure decisions in `content-studio-core.php` behind adapter tests.
6. Add deterministic validation, quote and repurposing-plan routes.
7. Implement quarantine/storage only after the storage/AV/re-encode design passes security review.
8. Connect the existing video control plane only after synthetic private tests.
9. Connect FormWise/image/voice/render providers one at a time with current price evidence and kill switches.
10. Add review-draft handoff last. Do not add publication in this namespace.

## UI expectations

- Customer dashboard: profile completeness, allowances, sources, projects, preview, holds, approvals and secure deliveries.
- Explain missing data and rights holds in plain language.
- Show estimates as estimates and actual usage only after settlement.
- Never show provider names as the product brand, wholesale cost, hidden prompts, internal IDs or other customers' data.
- Responsive at 320–1920 px, keyboard usable, no horizontal overflow, readable contrast, captions/alt text visible in review.

## Acceptance tests

- All contracts remain disabled by default.
- Cross-tenant reads/writes and guessed IDs return generic 404.
- No upload is accepted before quarantine/scanner/re-encoder exists.
- Same idempotency/body returns the first job; same key/different body conflicts.
- Missing rights, source facts, contrast, cost evidence or entitlement blocks execution.
- One source/output/profile/angle/version produces one active dedupe key.
- Approval is checksum/version-bound and never publishes.
- Failed jobs release one reservation; duplicate callbacks cannot settle twice.
- Provider output is schema-validated and customer-safe DTOs exclude secrets/internal cost/provider bodies.
- Account hub no longer says execution is connected until a real synthetic end-to-end test passes.

## Deployment gates

- Native PHP/unit/integration tests and database migration rollback.
- Storage and provider credentials in a secret manager; no repository or browser secrets.
- Production adapter Rafter review and passing remote scan.
- Synthetic staging data only; no real charge, customer message, LinkedIn access or social publication.
- Explicit owner approval before any provider purchase or customer-facing execution flag.
