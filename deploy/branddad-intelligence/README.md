# BrandDad Intelligence Layer

This folder contains the advanced, shared decision layer requested for BrandDad Social and BrandDad Directory. It is deliberately separated from publishing, messaging, billing, and provider adapters so an AI response cannot authorize a consequential action.

## Contents

- `ARCHITECTURE.md` — trust boundaries, data flows, threat model, recovery states, and ownership.
- `bds-intelligence-core.php` — deterministic, side-effect-free decisions for duplicate detection, editorial quality, cadence, events, engagement, conversion, billing validation, entitlements, and retries.
- `make-prompt-contracts.v1.json` — 12 writing profiles and 8 structured Make-compatible AI workflows.
- `MAKE_INTELLIGENCE_HANDOFF.md` — exact Make mapping and stop conditions.
- `CURSOR_IMPLEMENTATION_HANDOFF.md` — production integration and deployment instructions.
- `SECURITY_REVIEW.md` — manual Rafter security review and remaining production gates.
- `tests/run.php` — deterministic CLI tests.

## Safety boundary

The core library performs no network, database, filesystem, billing, publishing, messaging, or model-provider action. Its positive decisions only mean “eligible for the existing server-side action gate.” They never mean “publish,” “send,” “charge,” or “provision.”

The two WordPress installations remain separate. A production adapter must establish the authenticated user and business server-side, enforce object ownership, reserve usage atomically, and validate every model/provider response before calling this library.

## Local verification

```powershell
php -l deploy/branddad-intelligence/bds-intelligence-core.php
php -l deploy/branddad-intelligence/tests/run.php
php deploy/branddad-intelligence/tests/run.php
Get-Content -Raw deploy/branddad-intelligence/make-prompt-contracts.v1.json | ConvertFrom-Json | Out-Null
git diff --check
```

These tests are local and do not consume WordPress, Make, FormWise, MyMarky, Stripe, LinkedIn, or Rafter API requests.

## Deployment status

This package is reviewed implementation material for Cursor and ChatGPT. It is not live until Cursor completes the authenticated WordPress adapters, database migrations, feature flags, staging tests, rollback check, and production deployment described in the handoff. ChatGPT must map the prompt contracts into Make without changing or testing existing production scenarios while the current hold remains active.
