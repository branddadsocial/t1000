# BrandDad Smart Profile QR — Secure Design

Date: 2026-11-29
Status: implemented locally; production deployment remains gated by the final standard Rafter scan and staging acceptance.

## Scope and data flow

An enabled, published Directory Smart Profile may show a QR image and an owner download link. WordPress constructs one server-owned canonical URL in the fixed form `https://directory.branddad.social/go/{slug}/`. The browser passes that public URL to a pinned, self-hosted QR encoder and creates a GIF data URL locally. No profile URL, image, customer record, secret, token, order, or analytics data is sent to another service.

The QR URL contains no referral parameter, credential, write authority, private field, or supplier identifier. It opens the existing public Smart Profile. Updating that profile therefore does not require replacing the QR image.

## Trust boundaries and controls

- WordPress remains authoritative for listing type, publication state, Smart Profile enablement, and the bounded slug.
- The PHP renderer refuses missing, disabled, unpublished, or wrong-post-type records.
- The JavaScript renderer independently enforces the exact owned-host URL grammar before encoding.
- PHP escapes the context, URL, filename, and visible copy before emitting attributes or text.
- JavaScript uses DOM creation and `replaceChildren`; it does not use `innerHTML`, `eval`, network APIs, or executable HTML.
- The generated result must begin with `data:image/gif;base64,` before it can be displayed or downloaded.
- The download filename is allowlisted to a short lowercase slug form with a safe fixed fallback.
- The visible canonical profile link remains available if JavaScript or QR generation fails.
- The encoder and renderer are served from the Directory origin. No CDN or runtime package manager is involved.

## Dependency control

`qrcode-generator` 2.0.4 by Kazuhiko Arase was selected from its official repository/package, has an MIT license, and declares no runtime dependencies. The exact vendored encoder, BrandDad renderer, and license/provenance record are pinned in `ASSET_SHA256SUMS.txt`. The package integrity recorded during review is:

`sha512-mZSiP6RnbHl4xL2Ap5HfkjLnmxfKcPWpWe/c+5XxCuetEenqmNFf1FH/ftXPCtFG5/TDobjsjz6sSNL0Sr8Z9g==`

The dependency is intentionally not loaded from npm or a third party in production.

## Abuse and privacy analysis

- A public Smart Profile URL is intentionally scannable; the QR adds no new private projection.
- QR creation is local and synchronous over a short bounded URL, avoiding SSRF and external availability/cost risk.
- A user cannot supply an arbitrary QR destination through this feature.
- Existing privacy-conscious aggregate profile views remain the only profile metric. The QR renderer adds no fingerprint, cookie, beacon, or new data store.
- A generated QR is not proof of business verification, sales, leads, or performance; the UI makes no such claim.

## Acceptance gates

Before production activation:

1. Run the final standard Rafter scan against the consolidated release revision when the existing quota resets or a scan is otherwise available.
2. Stage the exact checksummed files with a recoverable rollback.
3. Scan a generated code with representative Android and iOS cameras and verify the exact owned-host destination.
4. Test enabled, disabled, unpublished, and changed-profile cases at 320, 375, 390, 430, 768, and desktop widths.
5. Confirm no third-party request appears in browser network logs and the visible fallback link works with JavaScript disabled.
