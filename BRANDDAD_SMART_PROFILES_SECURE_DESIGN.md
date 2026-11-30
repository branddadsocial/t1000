# BrandDad Smart Profiles secure design

Status: design gate complete; Smart Profile, private aggregate analytics, and public vCard implementation are staged but not production-verified. This design extends the existing Directory listing and WordPress identity model. It does not create a second account, listing, billing, or affiliate ledger.

## Scope and invariants

- Canonical ownership remains the existing WordPress user plus Directorist listing ownership.
- The first public route is Directory-owned: `https://directory.branddad.social/go/{slug}`. `go.branddad.social` remains a hard no-op under the current authoritative rule.
- A profile slug is an alias to one eligible Directory listing, not a new customer identity.
- Partnero remains the authoritative affiliate ledger. BrandDad stores only the referral identifier needed for an authorized handoff and audit.
- No profile feature may expose private listing fields, customer email, account metadata, order data, or unpublished content.
- No profile edit may be authorized by a caller-supplied user, tenant, or listing owner id.

## Identity and authorization

- Human authentication: existing WordPress secure cookie sessions; WordPress remains responsible for password hashing, reset, and session invalidation.
- Coarse authorization: require an authenticated user and a nonce on every write.
- Resource authorization: require `current_user_can( 'edit_post', $listing_id )` and re-check that the post is a supported listing type. A matching numeric author id alone is insufficient where Directorist ownership rules grant or revoke access.
- Administrators use the same domain service and leave an audit event naming the administrator and listing.
- Public reads expose only the published projection. Draft/private profiles return the same not-found response as missing profiles.
- No service tokens, JWTs, or cross-site sessions are introduced in this phase.

Policy sketch:

| Action | Visitor | Listing owner/editor | Administrator |
|---|---:|---:|---:|
| Read published profile | Yes | Yes | Yes |
| Read draft preview | No | Own editable listing only | Yes |
| Change slug/blocks/theme/privacy | No | Own editable listing only | Yes |
| Read private analytics | No | Own editable listing only | Yes |
| Change another listing | No | No | Yes, audited |

## Data classification and retention

| Field | Class | Source | Retention |
|---|---|---|---|
| WordPress user/listing id | Identifier | Server | Life of listing plus existing WordPress deletion policy |
| Public slug | Public identifier | Owner proposal, server normalized | Until changed or listing deleted; old aliases expire after a bounded redirect window |
| Profile blocks/theme/privacy | User content/configuration | Owner | Until owner deletes profile/listing |
| Public business contact fields | PII/business content | Existing published listing allowlist | Mirrors listing publication state; never copy private fields |
| Partnero referral id | Identifier | Existing bridge / owner | Existing affiliate retention agreement; no commission values duplicated |
| View/click event | Derived/audit | Server | Aggregate promptly; raw hashed-client event data maximum 30 days |
| Audit event | Audit | Server | 12 months initially, excluding request bodies and secrets |

- Store configuration as allowlisted, versioned WordPress post metadata on the existing listing. Do not store arbitrary serialized PHP objects from a request.
- Keep payment/card data out of this feature.
- WordPress/host disk encryption and TLS are inherited controls; credentials remain in host/provider secret storage, never profile metadata or the repository.
- User deletion must remove profile configuration, aliases, raw analytics events, and generated QR assets while preserving only accounting/audit records required by existing policy.

## API and request design

- Public read: server-rendered canonical page by normalized slug; no private REST payload.
- Owner reads/writes use listing-scoped routes or existing admin-post flow; every handler derives the current user from the WordPress session.
- Explicit field allowlists only: `slug`, `theme`, `privacy`, and a bounded array of supported blocks. Ignore nothing silently; reject unknown fields.
- Limits: slug 3-40 lowercase ASCII characters after normalization; maximum 20 blocks; block title 80; body 1,000; URL 2,048; image references must be WordPress attachment ids the caller can use.
- Slugs use WordPress `sanitize_title`, then an explicit reserved-word denylist and case-insensitive uniqueness check. The final database write must use an atomic uniqueness mechanism; a preflight check alone is race-prone.
- Writes are nonce-protected and idempotent by `(listing_id, configuration_version)`. Stale versions return a conflict rather than overwriting a newer edit.
- Errors return stable codes and no SQL, filesystem path, stack trace, or resource-existence oracle.
- Analytics writes accept only a server-known profile and event enum. Counters are deduplicated within a short privacy window and bounded per IP/profile; clients cannot submit totals.
- Pagination caps private analytics results at 100 rows per request.

## Ingestion and rendering

- Text fields are length-bounded and sanitized with WordPress primitives; output is escaped by context (`esc_html`, `esc_attr`, `esc_url`).
- Rich HTML, arbitrary CSS, JavaScript, SVG, iframe blocks, and shortcodes are excluded from the first release.
- External links accept only `https` and allowed communication schemes that are already supported by listing data. `javascript:`, `data:`, credential-bearing URLs, and protocol-relative URLs are rejected.
- The first release performs no server-side fetch of owner-supplied URLs. This avoids an SSRF boundary.
- Images reuse WordPress media ids and existing attachment authorization. No new upload endpoint is introduced.
- QR codes encode only the server-owned canonical public URL. They contain no email, token, secret, or mutable customer state.
- The first digital-card increment is a vCard download served only for an owner-enabled published profile. Its projection is limited to the public listing name, existing public WhatsApp field, existing public HTTPS website, existing public address, and the server-owned Directory profile URL. It never reads account email, order data, private phone fields, or arbitrary metadata.
- vCard values remove CR/LF, escape separators, and use a fixed ASCII filename derived only from the normalized profile slug. The response is no-cache, attachment-only, and `nosniff`; there is no filesystem path or generated asset.

## Data flow and trust boundaries

```text
[Visitor browser] -> [CDN/WAF] -> [Directory WordPress] -> [published listing + profile projection]
[Owner browser + WP session] -> [CDN/WAF] -> [nonce/auth middleware] -> [profile domain service]
                                                            |-> [WordPress post/meta store]
                                                            |-> [bounded audit/analytics store]
[Profile click] -> [Directory redirect/event handler] -> [allowlisted public destination]
                                                      \-> [Partnero handoff when applicable]
```

Boundaries: browser-to-edge, edge-to-WordPress, WordPress-to-database, and WordPress-to-Partnero. No arbitrary egress is allowed.

## STRIDE findings and controls

- **Spoofing:** stolen WordPress session could edit a profile. Use secure cookies, nonce, resource capability check, and existing session revocation; sensitive administrator actions are audited.
- **Tampering:** attackers may race slug or block updates. Use configuration versions, atomic uniqueness, server-owned listing id, and post-write readback.
- **Repudiation:** owner/admin changes need actor, listing, action, timestamp, request id, and before/after configuration hash. Do not log full content or secrets.
- **Information disclosure:** draft existence, private contacts, analytics, and owner ids can leak. Return not-found for unauthorized resources and build a strict published-field projection.
- **Information disclosure (digital card):** an overly broad metadata copy could expose private contact fields. Control: exact public-meta allowlist, enabled/published-profile gate, no email projection, and no user/account metadata access.
- **Denial of service:** bound blocks, text, page size, analytics events, and request rates; cache only public projections and invalidate by exact listing.
- **Elevation of privilege:** caller-supplied listing/user ids can create BOLA. All writes resolve the listing and call the capability check in the domain service, not only in UI/controller code.

## Abuse twins

- Owner chooses a memorable slug -> attacker races or squats a reserved brand slug. Control: reserved names, ownership checks, atomic uniqueness, bounded rename history.
- Owner adds a link -> attacker adds a script/data URL or deceptive redirect. Control: scheme allowlist, escaped display label, optional external-link indicator.
- Visitor views a profile -> bot generates fake analytics. Control: bounded dedupe/rate logic and label metrics as observed activity, not unique people unless verified.
- Owner changes privacy -> stale cache keeps the page public. Control: exact cache invalidation plus an uncached authorization/readback test after privacy changes.
- Owner adds an image -> attacker references another tenant's private attachment. Control: attachment ownership/capability and public-status check.

## Deployment and operations

- Ship as a Directory-only MU plugin or a narrowly scoped extension of the existing Directory layer. Do not modify the Social billing database or merge the two WordPress installs.
- Staging uses synthetic listings/users. Test owner A vs owner B, administrator access, draft/private transitions, cache invalidation, slug collision/race, reserved slugs, output encoding, rate limits, and rollback.
- Production rollout is default-off behind a server-side flag. Enable for administrator fixtures, then a small owner cohort, then general availability after error/latency review.
- Preserve one rollback file and database migration reversal. Do not delete legacy aliases during initial rollout.
- The shared-host runtime cannot currently provide workload identity, container isolation, or a cloud secret manager. Residual risk is accepted temporarily: WordPress/host permissions and server configuration remain the control boundary. No new secrets are required for the Directory-only foundation.
- CI/deploy evidence must include PHP lint, focused behavior tests, contract tests, `git diff --check`, local secret scan, manual review, and the required standard Rafter run on the exact release revision.

## Standards and residual risks

- Baseline: OWASP ASVS Level 2 for authentication, session, access control, validation, and stored XSS; NIST SSDF PW.1/PW.4/PW.6 and RV.1.
- Privacy scope: public business data plus user/account identifiers; GDPR/CCPA data minimization, access, and deletion principles apply. No PCI data enters this feature.
- Residual risk: WordPress shared-host storage and logs are not a separately managed append-only audit service.
- Residual risk: public view counts can be influenced by sophisticated distributed traffic and must not be marketed as verified people or guaranteed reach.
- Residual risk: the existing Cursor short-link plugin authorizes with post-author fallback and enables `go.branddad.social`; neither behavior is accepted unchanged.

## Refuse-list check

- No homegrown authentication, JWT, crypto, or password storage.
- No caller-supplied tenant identity.
- No arbitrary request-to-meta binding.
- No unbounded list or request body.
- No arbitrary server-side URL fetch.
- No raw HTML/JS/SVG block in the initial release.
- No client-submitted analytics totals.
- No duplicate affiliate ledger.

Implementation may begin only against this design, and the final diff must pass the Rafter code-review gate before it is called complete.
