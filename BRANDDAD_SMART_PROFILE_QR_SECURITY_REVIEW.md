# BrandDad Smart Profile QR — Manual Security Review

Date: 2026-11-29
Review basis: Rafter code-review web/API checklist plus local focused and regression tests. A remote Rafter run remains part of the consolidated final gate and was not consumed for this isolated batch.

## Findings

No blocking finding was identified in the reviewed QR implementation.

- **Authorization and data exposure:** QR markup is produced only from the existing enabled, published Smart Profile projection. It includes the public canonical profile URL only and does not expose email, phone, order, customer, payment, provider, token, or referral data.
- **Injection/XSS:** the server escapes every dynamic attribute/text value. The client enforces an exact Directory URL grammar, creates an `img` node, and never parses HTML.
- **SSRF/network:** neither the renderer nor encoder performs a fetch. No arbitrary destination reaches a server-side or browser network client.
- **Dependency/SCA:** the vendored encoder is pinned to version 2.0.4, has no runtime dependencies, retains its MIT license and provenance, and is covered by a canonical-LF SHA-256 manifest. The final remote SCA gate is still pending.
- **Availability/cost:** the payload is a bounded short URL, generation occurs once on page load, and no metered QR provider or recurring task is introduced.
- **Failure behavior:** an invalid URL, missing dependency, malformed data URL, or encoder error leaves the visible canonical link intact and does not disclose the error or attempt another provider.
- **Tracking/privacy:** the generated URL contains no query string. Existing aggregate Smart Profile observations remain subject to their existing deduplication, rate caps, and retention controls.

## Residual acceptance work

Production remains blocked on the single consolidated standard Rafter scan, staged browser/network verification, real Android/iOS camera scans, responsive layout checks, and rollback verification. These are release gates, not missing implementation.
