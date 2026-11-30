# BrandDad unmanifested deployables audit

Prepared: 2026-11-30

## Purpose

This audit prevents an already-live compatibility layer, a staging fixture, or a one-time repair helper from being silently promoted into the frozen backend release. It changes no executable code, production file, product, price, checkout, order, account, customer data, or provider configuration.

The immutable 2026-11-20 archives and the current checksum-pinned candidates remain authoritative. A file's presence under `deploy/` is not deployment authorization.

## Already-live compatibility and presentation layers

These files are intentionally outside the backend package manifests. Read-only public HTML evidence on 2026-11-30 exposed matching plugin/version markers for the applicable Social or Directory surfaces. That identifies the live compatibility role; it is not a byte-for-byte live hash assertion.

| File | Version | Role / disposition |
|---|---:|---|
| `bds-dfy-engagement-catalog-mu.php` | 0.3.0 | Protected Done-for-You promotion catalog. Preserve; JustAnotherPanel remains out of scope and untouched. |
| `bds-directory-facet-browse-mu.php` | 1.1.4 | Live Directory location/category facet presentation. Preserve; do not replace it with the staged section-results router. |
| `zzz-bds-frontend-polish-mu.php` | 1.0.20 | Live Social presentation compatibility. Preserve and coordinate with Cursor ownership. |
| `zzzz-bds-dfy-packages-mu.php` | 1.3.0 | Live Done-for-You package overlay. Preserve; checkout/quote behavior remains governed by the separately reviewed guards. |
| `zzzzzzz-bds-submission-homecard-hotfix-mu.php` | 0.1.0 | Live Social submission-card correction. Preserve until a separately tested consolidation supersedes it. |
| `zzzzzzzz-bds-dfy-price-refresh-mu.php` | 1.0.0 | Live Done-for-You price presentation. Preserve; do not infer entitlement or fulfillment from copy. |
| `zzzzzzzzz-bds-health-offer-consistency-mu.php` | 1.0.0 | Live website-checker/product consistency layer. Preserve while the canonical AI Website Improvement Plan remains the public offer. |
| `zzzzzzzzz-bds-home-bottom-polish-mu.php` | 1.2.0 | Live Social conversion-funnel polish. Preserve. |
| `zzzzzzzzzz-bds-branded-product-placeholder-mu.php` | 1.0.1 | Live fallback product art. Preserve until unique catalog images are deliberately supplied. |
| `zzzzzzzzzzz-bds-directory-owner-strip-mu.php` | 1.2.0 | Live Directory owner utility strip. Preserve. |
| `zzzzzzzzzzzzz-bds-directory-mobile-nav-guard-mu.php` | 0.1.1 | Live Directory mobile navigation guard with completed viewport evidence. Preserve and do not overwrite `bds-dir-menu-chrome`. |

These files must not be copied into a new archive merely because they are absent from `RELEASE_SHA256SUMS.txt`. Any future consolidation requires exact live-source capture, compatibility testing, rollback, the applicable Cursor handoff, and security review if the change touches a protected surface.

## Staging-only acceptance and fixture files

Every `bds-000-staging-*` and `bds-staging-*` file is non-production test infrastructure. Only the exact current files listed in `STAGING_SHA256SUMS.txt` may be uploaded to the isolated staging host, and only for the acceptance named in the deployment manifest. Historical helpers remain excluded even if their tests or documentation remain useful.

Rules:

- Never include a staging helper in a production archive.
- Require the exact Stackstaging host guard and checksum before use.
- Capture the bounded report, verify exact cleanup, then remove or leave inert according to its reviewed design.
- Do not use a fixture to represent a live provider, payment, subscription, or customer result.

## One-time repair helpers

`000-bds-directory-targeted-cache-refresh-mu.php` is a recoverable, fixed-target cache repair helper, not a standing release component. It remains excluded from production manifests unless the already-documented three-object repair is explicitly reauthorized, the exact target evidence still applies, and the normal scan/deploy/rollback gate passes. It must never become a broad cache purge.

## Candidate modules outside immutable archives

The numbered `000` through `009` foundations and the newer billing, lifecycle, AI, fulfillment, and integrity candidates are governed by `BRANDDAD_DEPLOYMENT_MANIFEST.md`, `SHA256SUMS.txt`, `STAGING_SHA256SUMS.txt`, and `BRANDDAD_FINAL_SECURITY_SCAN_SCOPE.md`. They are not live merely because they are implemented or locally tested.

## Outcome

- No unmanifested file was promoted.
- No live compatibility layer was overwritten.
- No staging helper was treated as production code.
- No JustAnotherPanel integration or order was accessed or changed.
- No additional Rafter credit was consumed; this was a documentation and read-only evidence reconciliation with no executable diff.
