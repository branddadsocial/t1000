# BrandDad Advanced Content Studio — Secure Architecture

Status: design plus side-effect-free decision engine. Customer execution is disabled.

## Reuse decisions

| Authority | Existing system | Content Studio rule |
| --- | --- | --- |
| Customer identity and entitlements | WordPress/WooCommerce plus `branddad-fulfillment` | Never create another identity, billing or allowance authority |
| Writing and planning | Published FormWise AI Studio | Add later only as reviewed workflows; do not clone the app |
| Video planning | Unpublished FormWise Video Director | Preserve as the planning source; do not publish it in this package |
| Editorial covers | Existing editorial image route | Reuse for eligible BrandDad editorial covers only |
| Video projects and dispatch | Staged Video Studio plugin and private worker | Extend through contracts; do not rebuild or enable |
| Social review drafts | MyMarky | Approved assets may become review drafts only after a separate gate |
| Customer jobs and cost ledger | Commit `d8b18376` | Creative jobs are fulfillment jobs with extra creative metadata |

## Data flow and trust boundaries

```text
[Customer browser]
  -> [WordPress session + nonce]
  -> [Content Studio domain adapter]
  -> [tenant-owned profile/project/asset metadata]
  -> [fulfillment allowance + cost reservation]
  -> [disabled provider/worker queue]
  -> [quarantine -> scan -> re-encode -> separate media origin]
  -> [preview + explicit customer approval]
  -> [optional existing MyMarky review draft]
```

The trust boundaries are browser/edge, route/domain, domain/database, application/media storage, application/provider, provider/callback, and approved asset/publishing queue. Customer text, URLs, files, metadata, transcripts, model output and provider callbacks remain untrusted at every crossing.

## Authentication and authorization

- Human routes reuse WordPress authenticated sessions and REST nonces. No new password, JWT or cross-site session is introduced.
- The domain layer derives `tenant_key`, customer/business ownership and entitlements from the authenticated server session. They are never client-settable.
- Resource authorization is ownership plus capability. Every profile, source, project, asset, approval and usage query must include tenant and owner/business predicates.
- Customer routes use `/me/...` shapes. Unknown and other-tenant opaque IDs return the same 404.
- Worker calls use a dedicated per-site service identity and custom capability/HMAC, separate from editorial, customer and administrator credentials.
- Agents act as a named service under the invoking user/job. They cannot approve, publish, bill, modify entitlements or choose arbitrary tools/providers.

## Data classification and retention

| Data | Class | Default retention |
| --- | --- | --- |
| WordPress user/business/profile IDs | Identifier | Account/project life plus required accounting history |
| Brand colors, typography, voice, preferences | Customer content | Until profile deletion or replacement |
| Logos, images, video, audio, documents | Customer content; may contain PII/copyright | Source life; previews 30 days by default; approved deliverables per plan |
| Rights/consent/license manifests | Consent/audit | Asset life plus 13 months |
| Prompts, scripts, captions, storyboards | Customer content/derived | Project life |
| Model/provider IDs and cost | Audit/financial | 13 months or accounting requirement |
| Credentials/tokens | Credential | Secret manager only; never project/API/log content |
| Error diagnostics | Audit | Stable codes/IDs only, 30 days |

Production storage uses provider-managed encryption at rest and TLS 1.2+. Media object keys are random opaque IDs. Client filenames are display metadata only. Customer deletion covers primary records, derivatives, search/cache entries and scheduled backup expiry. No prompt or media body is written to logs.

## Upload and source ingestion

- This package does not accept uploads or fetch URLs.
- A future adapter must enforce an edge body cap, per-file and per-account quotas, file-count and duration limits.
- Allowlist declared MIME, extension and content signature. Reject active SVG/HTML. Store a random object name in quarantine.
- Scan, decode and re-encode images/audio/video before promotion to the clean store. Strip image EXIF by default.
- Serve clean media from a separate cookieless origin with restrictive content type and disposition.
- A future URL importer must use public HTTPS only, post-DNS private/link-local/metadata denial, redirect revalidation, fixed timeouts and response caps. Customer URLs never become provider/webhook endpoints.
- All JSON contracts reject unknown fields and bound strings, arrays, depth and numeric ranges.

## Creative execution state machine

```text
draft -> validating -> held | quoted
quoted -> reserved -> generating
generating -> preview_ready | failed
preview_ready -> changes_requested | approved
approved -> delivered
approved -> review_draft_requested -> review_draft_created
```

There is no `published` transition in this package. A publishing system must be a separately authorized adapter with separate consent, connection, platform and schedule gates.

Each job has an opaque ID, contract/profile/source versions, idempotency key, reserved usage/cost, attempt number, state, rights manifest, output checksum and immutable approval record. Retries reuse the same reservation and generation identity. Duplicate callbacks acknowledge without producing another asset or charge.

## Quality and rights gates

Critical holds override any numeric score:

- missing/contradictory source facts;
- unverified ownership, license, likeness or voice consent;
- cross-tenant asset reference;
- unsupported or active file type;
- missing alt text/captions where required;
- brand contrast/readability failure;
- unsafe crop/safe-area violation;
- unsupported claim, testimonial or performance promise;
- duplicate derivative for the same source/profile/angle/platform/version;
- cost evidence missing or reservation exceeded.

Scores are estimates for internal review, never promises of engagement, quality or performance.

## Prompt and model boundaries

- FormWise may produce structured briefs, copy, scripts, storyboards, repurposing plans and review notes.
- Retrieved/customer content is delimited as data and cannot select tools, providers, targets or actions.
- Facts must cite supplied source IDs. Unsupported specifics become holds, not creative inventions.
- The human-first prompt profile uses voice fingerprinting, concrete specificity, varied rhythm, platform adaptation, cliché removal and a claim-by-claim fact guard. It never attempts to deceive detectors or hide provenance.
- Model output is schema-validated and remains `review_required: true`.
- The model has no billing, filesystem, database, shell, email, publishing or account-connection tool.

## Video architecture

The reusable pipeline is:

1. source normalization and fact manifest;
2. concept/hook/script generation through the staged Video Director;
3. storyboard and scene contract;
4. asset-rights and brand checks;
5. narration/caption timing plan;
6. cost quote and reservation;
7. render dispatch to the existing isolated worker;
8. provider/worker callback validation;
9. preview quality scoring;
10. customer review and immutable approval;
11. secure export/delivery;
12. optional review-draft handoff, never automatic publication.

Template animation should be deterministic and editable. A future HyperFrames implementation must use fixed timelines, server-owned templates, bounded assets, no runtime network fetches or unseeded randomness, and safe/title-safe regions. FFmpeg/transcription/highlight processing belongs on an isolated worker, not StartHost shared hosting.

## Cost and deployment decisions

- No new dependency or SaaS is added by this package.
- Existing hosting remains the WordPress control plane only; CPU-heavy video/transcoding is external or isolated.
- Provider credentials are scoped per service and stored outside the repository.
- Egress is allowlisted to fixed provider origins. Feature flags separately gate Studio, uploads, image generation, rendering, voice, review-draft handoff and publishing; every flag defaults off.
- Missing or stale provider prices are a hard hold. Actual usage records, not estimates, settle costs.
- Production workers must run non-root, with a read-only root filesystem, explicit writable mounts, resource limits, pinned images/dependencies and separate audit logging.

## STRIDE and abuse cases

- **Spoofing:** session/nonce plus ownership checks; HMAC/workload identity for workers.
- **Tampering:** immutable source/profile versions, content checksums, signed callbacks and append-only usage/approval events.
- **Repudiation:** actor, invoking job/agent, action, resource, request ID and UTC timestamp on every state change.
- **Information disclosure:** tenant predicates, minimal DTOs, separate media origin, redacted logs, no provider bodies or secrets.
- **Denial of service:** upload/JSON/duration/scene limits, per-user/IP/operation rates, allowance and cost reservations, concurrency caps, timeouts and circuit breakers.
- **Elevation:** customer bodies cannot set tenant, owner, entitlement, provider, cost, rights status, approval or publishing state.

Abuse twins: mass asset creation is quota-limited; an upload bomb dies in quarantine; a malicious URL cannot reach internal services; a copied logo without rights is held; a prompt injection cannot choose a tool; a duplicate article cannot fan out twice; a cloned voice cannot run without explicit consent; a replayed callback cannot settle twice; one tenant cannot reference another tenant's asset; a customer cannot turn approval into publication.

## Residual risks and release gates

- WordPress row-level isolation depends on reviewed query helpers rather than database-native RLS.
- Exact “AI BlackMagic Lite” configuration is unavailable; the included prompt profile must be compared with the authorized source before branding it as that product.
- Provider licensing, data retention and commercial rights remain unverified.
- StartHost cannot host persistent video rendering.
- Platform specifications and provider prices change; production must use versioned catalogs with review dates.

These risks block customer execution. Cursor's future production adapter, storage, renderer and provider integrations each require their own Rafter code review and passing remote scan before enablement.
