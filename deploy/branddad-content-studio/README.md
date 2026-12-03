# BrandDad Content Studio Intelligence

This package is the additive, execution-disabled intelligence layer for BrandDad creative work. It does not replace the published FormWise AI Studio, the staged Video Director, the editorial image route, the existing video control plane or worker, MyMarky, or the customer-fulfillment package.

## What is included

- Audited inventory of reusable BrandDad creative systems.
- Versioned creative, video, repurposing, prompt, platform, and cost contracts.
- Side-effect-free PHP decision helpers for brand validation, format selection, rights/quality holds, duplicate prevention, repurposing, cost reservations, and recovery.
- Proposed customer and worker API contracts for Cursor.
- Exact Cursor and Make handoffs. Make scenarios are not modified.
- Local automated tests using synthetic data only.

## Package map

- `EXISTING_SYSTEM_AUDIT.md` — operational, staged, incomplete, and missing systems.
- `ARCHITECTURE.md` — trust boundaries, storage, workflow states, video architecture, and release gates.
- `creative-workflows.v1.json` — ten creative workflows and fourteen platform specifications.
- `video-pipeline.v1.json` — gated faceless, educational, storyboard, and highlight architecture.
- `repurposing-contracts.v1.json` — eight derivative types with deterministic duplicate prevention.
- `prompt-profiles.v1.json` — reusable writing and visual-intelligence profiles.
- `cost-model.v1.json` and `COST_REPORT.md` — machine-readable and human-readable cost controls.
- `API_CONTRACTS.md` — proposed customer, staff, and worker contracts.
- `CURSOR_HANDOFF.md` and `MAKE_HANDOFF.md` — exact integration boundaries.
- `SECURITY_REVIEW.md` and `TEST_RESULTS.md` — review evidence and 51-test result.

## Safety status

All contracts have `enabled: false`. The PHP core performs no database, file, network, provider, billing, messaging, publishing, or rendering action. It does not accept uploads or fetch URLs. Automatic publication remains disabled.

## Local verification

```text
php -l deploy/branddad-content-studio/content-studio-core.php
php -l deploy/branddad-content-studio/tests/run.php
php deploy/branddad-content-studio/tests/run.php
```

These commands do not consume WordPress, FormWise, Make, MyMarky, Stripe, LinkedIn, media-provider, or Rafter API usage.
