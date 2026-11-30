# Smart Profile owner media kit — secure design

Prepared: 2026-11-29

Status: approved for local implementation; deployment remains behind the single final Rafter scan and hosted owner-isolation acceptance.

## Purpose and boundary

Give the authenticated owner of one existing Directorist listing a print-ready BrandDad media-kit page built from that listing's approved public facts and its existing aggregate Smart Profile activity. This is not a public media kit, a social-network analytics importer, a PDF upload, or a cross-platform performance claim.

Data flow:

`[Owner browser] -> [WordPress session + POST nonce] -> [admin-post handler] -> [listing capability check] -> [existing listing/public projection + bounded aggregate metrics] -> [no-cache escaped HTML response]`

Trust boundaries are the browser-to-WordPress request and the listing-id-to-resource authorization check. There is no third-party service, outbound request, file write, provider credential, or new data store.

## Authentication and authorization decisions

- Identity primitive: the existing WordPress authenticated human session. No new token, JWT, account, or password path.
- Authorization model: resource ownership/capability. The current user must pass native `edit_post` for the exact Directorist listing after its type is verified.
- Entry point: native authenticated `admin-post.php`, POST only.
- CSRF: exact listing-bound WordPress nonce.
- IDOR/BOLA behavior: a missing, wrong-type, disabled, unpublished, or unauthorized listing returns the existing generic not-found response; the request cannot choose an owner.
- Administrators retain native WordPress capability behavior; no role is promoted and no impersonation path is added.

## Input and output decisions

- Accepted fields: `action`, `listing_id`, and native `_wpnonce` only.
- Request body: maximum 4 KiB before processing.
- `listing_id`: positive integer followed by the existing listing-type and `edit_post` checks.
- Output facts: public listing name, bounded plain-text summary, public address, approved HTTPS website, verified listing WhatsApp number, canonical Directory profile URL, and up to 24 normalized months of aggregate Directory profile views/link taps.
- Explicit exclusions: account email, private phone, user metadata, order/subscription/payment data, IP/user-agent material, raw transient keys, customer inquiries, provider credentials, and unverified social-platform statistics.
- Rendering: every text value is escaped as HTML and every URL through the WordPress URL escaper. No stored HTML, Markdown, shortcode, SVG, or model output is rendered.
- Response headers: no-cache, `nosniff`, restrictive CSP, no-referrer, and frame denial.

## Data storage and retention

- No new persistent field or file.
- The handler reads the existing public contact projection and normalized 24-month aggregate activity store.
- It adds only the existing content-free bounded audit event: actor id, listing id, action enum, time, and a one-way constant-value hash.
- Existing owner export/delete controls remain authoritative for aggregate activity retention.
- Browser printing or Save as PDF is a local owner action; BrandDad does not store the generated document.

## STRIDE and abuse cases

- Spoofing: mitigated by the existing WordPress session and listing-bound nonce.
- Tampering: request values are allowlisted and the listing id is reauthorized in the domain helper.
- Repudiation: a bounded `media_kit_opened` audit event records actor/listing/time without kit content.
- Information disclosure: owner-only capability, generic not-found response, no-cache/CSP headers, and strict field projection prevent cross-listing/private-field leakage.
- Denial of service: response reads at most one listing and 24 bounded months; request body is capped; no renderer, network call, or background job exists.
- Elevation: the caller cannot select an owner, role, field set, or storage key.
- Abuse twin — owner opens another business's kit: denied by exact `edit_post` authorization.
- Abuse twin — attacker injects script through listing text: server strips/escapes all content and CSP permits no script.
- Abuse twin — marketer presents activity as customers or sales: labels explicitly state observed Directory activity, not unique people, leads, customers, revenue, or guaranteed results.

## Rejected alternatives

- Public or guessable media-kit URLs: rejected because the activity summary is owner data.
- Third-party PDF or QR APIs: rejected because they would receive customer/profile URLs and add an unverified processor.
- Server-side PDF generation dependency: rejected for this release because no reviewed dependency is installed or costed.
- Cross-platform metrics: rejected until official provider-returned metrics and account authorization are available.
- Homegrown QR encoding: deferred rather than shipping an unreliable code. A future QR feature must use a reviewed self-hosted encoder, server-owned canonical URL, no secret in the code, and separate security/testing evidence.

## Acceptance requirements

- Owner A can open only listing A's kit; owner B and anonymous sessions cannot.
- Draft, disabled, missing, and wrong-type listings fail closed.
- Output contains only the approved public projection and bounded aggregates.
- Zero email, private phone, order, subscription, IP, user-agent, or provider data.
- All hostile title/summary/address/link text renders inert.
- Response is no-cache with the documented security headers.
- Existing CSV export, delete-my-activity, vCard, public profile, redirects, and listing remain unchanged.
- Desktop and mobile HTML are readable and print cleanly.

## Manual Rafter / OWASP code review

Reviewed after implementation on 2026-11-29. Result: **PASS for local release preparation; remote Rafter and hosted acceptance still required.**

- A01 Broken access control: PASS. The route is registered only as authenticated `admin_post` (`deploy/000-bds-directory-smart-profile-links-mu.php:28`) and reuses the exact-listing POST, nonce, type, session, and `edit_post` boundary (`:606-623`, `:713-714`, `:1081-1082`). There is no anonymous handler or post-author fallback.
- A02 Cryptographic failures: PASS. No secret or credential is introduced. The feature does not weaken the existing WordPress session/nonce primitive or add home-grown encryption.
- A03 Injection: PASS. The projection is fixed to approved public fields (`:374-389`, `:688-710`), summary markup/shortcodes are stripped (`:762-768`), text is escaped, and URLs pass `esc_url` (`:728-754`). No SQL, shell, template evaluation, raw SVG, or client HTML sink is added.
- A04 Insecure design: PASS. One listing and at most 24 normalized months are read (`:575-598`); the body is capped at 4 KiB (`:614-617`); draft, disabled, wrong-type, missing, and unauthorized resources fail closed. No renderer, queue, filesystem write, or external processor exists.
- A05 Security misconfiguration: PASS. The response is no-cache and sends `nosniff`, `DENY`, `no-referrer`, and a deny-by-default CSP with no script/frame/form destinations (`:721-726`). The new-tab form uses `rel="noopener"` (`:1081`).
- A06 Vulnerable components: PASS. No dependency or provider is introduced. Browser print/Save as PDF is used instead of a server PDF library.
- A07 Authentication failures: PASS. Existing WordPress authentication is required and there is no alternate token, account, password, or recovery flow.
- A08 Integrity failures: PASS. Version is pinned to `0.5.0`; the canonical-LF SHA-256 is recorded in `SHA256SUMS.txt`; focused and full release contracts pass.
- A09 Logging and monitoring: PASS. The bounded existing audit store records only actor id, listing id, action enum, time, and a one-way constant-value hash (`:717`, `:959-969`). It excludes kit contents, email, phone, IP, user agent, orders, and provider data.
- A10 SSRF: PASS. The handler performs no outbound fetch or DNS resolution. Public website/WhatsApp values are displayed only after the existing strict projection; no third-party QR or PDF endpoint receives them.
- Residual operational risk: owner isolation, cache behavior, mobile/print layout, and rollback still require hosted Directory staging evidence after the single final Rafter scan. QR remains intentionally unimplemented until a reviewed self-hosted encoder is available.
