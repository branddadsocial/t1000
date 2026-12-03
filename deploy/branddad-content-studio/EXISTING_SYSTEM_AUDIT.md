# Existing Content Studio Audit

Audit date: 2026-12-03

This audit used repository evidence, read-only FormWise inventory, and public website pages. It made no FormWise run, provider call, publication, upload, charge, or Make change.

## Operational and reusable

- **FormWise BrandDad AI Studio:** published app with conversation API enabled and transaction API disabled. It currently contains eight published writing, strategy, review, SEO, website, recovery, and campaign-brief workflows.
- **Customer fulfillment foundation:** commit `d8b18376` supplies disabled fulfillment contracts, allowances, job states, profitability and reconciliation decisions. Creative jobs must reuse those authorities and ledgers.
- **Editorial image preparation:** existing `/publication-image` logic creates a server-drawn 1200×675 WebP cover plus a 1000×1500 Pinterest asset, records rights metadata, and never publishes by itself.
- **Editorial gates:** existing publication queues require clean holds, valid categories, and licensed on-site images. Promotion remains a separate gate.
- **MyMarky:** existing company-page connections and calendars are readable. BrandDad rules already require dedupe, an empty eligible slot, customer/staff approval, and review-draft behavior before any later scheduling.
- **User-supplied human-writing toolkit:** the available `Write Like a Human` package documents voice profiles, platform adaptation, specificity, sentence rhythm, cliché removal, AI-tell review and fact guarding. It was inspected as reference only and was not installed or copied.

## Implemented elsewhere but still staged

- **BrandDad AI Video Director — Staged:** unpublished FormWise flow `c4a5d2bc-6201-4aaa-b3d6-a9056467b617`. It produces factual hooks, scripts, scenes, captions and quality checks. It cannot render, browse, call tools or publish.
- **Video Studio control plane:** branch `codex/video-studio-security-scan-v2` contains tenant-scoped projects, strict scenes, deterministic quotes, idempotent dispatch, signed callbacks, credit reservations and immutable approvals. Its Studio, provider, upload and publishing flags default off.
- **Video worker:** the existing private Node worker validates HMAC render requests and queues data-only jobs. It does not execute FFmpeg or a paid generator. Its Marky adapter can create a private `NEW` review draft from an already-approved MP4 and cannot schedule or publish.
- **AI Studio workspace:** the staged private WordPress workspace provides admin-only brand kits, saved drafts and a planning calendar. It is not a customer asset library.

## Incomplete

- The live Social account hub labels Video Studio as inquiry-only and not connected.
- The published FormWise Studio has no creative-image member workflow.
- No shared customer brand-profile/asset-rights schema exists.
- No unified creative job contract connects fulfillment allowances to images, carousels, repurposing and video planning.
- The staged video worker has no renderer/consumer, transcription/highlight engine, licensed audio provider or durable managed queue.
- There is no customer-safe upload/quarantine/re-encode pipeline, separate media origin, retention worker or deletion proof.
- No provider-backed image generation is authorized or cost-measured for BrandDad customer use.
- No exact local asset named “AI BlackMagic Lite” exists in the repository or FormWise inventory. This package therefore preserves the requested human-first techniques as explicit, auditable prompt profiles without claiming to import an unavailable proprietary asset.
- HyperFrames is not installed in the workspace. It was not installed because this assignment forbids new software purchases/installations. The architecture remains compatible with a future reviewed HyperFrames or FFmpeg renderer.

## Missing before customer execution

1. Cursor adapter implementation with tenant-safe storage and the API contracts in this package.
2. Approved media storage, quarantine scanner, re-encoder and separate delivery origin.
3. A licensed image/render/voice provider selection or an approved isolated local worker.
4. Measured provider costs, scoped credentials, contractual data/rights review and kill switches.
5. Private synthetic end-to-end tests for upload, generation, approval, delivery and deletion.
6. Final security review of the production adapter and worker changes.

## Ownership boundary

This branch owns only `deploy/branddad-content-studio/`. It does not modify Cursor production adapters, Make scenarios, the existing video branches/workers, live FormWise assets, WordPress, MyMarky, LinkedIn, checkout, or subscriptions.
