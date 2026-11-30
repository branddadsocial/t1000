# Business Essentials optional Directory consent — secure design

Prepared: 2026-11-29

Status: approved for local implementation; deployment remains behind the one final Rafter scan and hosted checkout acceptance.

## Purpose and data flow

Show one optional, unchecked choice during an eligible BrandDad Social AI Business Essentials checkout:

`[Customer browser] -> [WooCommerce checkout + existing CSRF/session controls] -> [server resolves exact cart/order product] -> [explicit yes value stored on that order] -> [existing signed, idempotent bridge after paid subscription activation] -> [private free Directory subscriber account]`

This is not marketing-email consent, a paid Directory upgrade, an automatic public listing, or permission to message the customer. It adds no charge and does not change checkout success requirements.

## Authentication and authorization decisions

- Human identity remains the existing WooCommerce/WordPress checkout account and order ownership model. No new password, session, token, or login path is added.
- Eligibility is server-owned: the cart and eventual order must resolve to the exact `ai-business-essentials` catalog product. A request field cannot make another product eligible.
- The bridge remains fail closed unless `BDS_ACCOUNT_LINK_SECRET` is configured outside Git at 32 or more bytes on both hosts.
- The existing signed receiver, timestamp window, replay-safe event id, private subscriber role, and same-email reuse rules remain unchanged.
- Consent does not bypass Directory business-ownership verification and never creates a public listing.

## Input and storage decisions

- Accepted input: one scalar checkbox value under the existing fixed name `bds_directory_membership_consent`.
- Accepted affirmative values remain the existing exact allowlist: `1`, `yes`, `true`, or `on`; absence and every other value mean no consent.
- The field is optional and rendered unchecked. No hidden affirmative default is emitted.
- Stored only on the exact Woo order after exact-product resolution: affirmative consent, UTC timestamp, and fixed copy version. No request text or customer-supplied purpose is stored.
- Email, first name, and last name already belong to the Woo order. They cross to the Directory only after paid subscription activation and explicit consent, through the existing signed HTTPS bridge.
- Order retention, access, deletion, and backups remain governed by WooCommerce. The bridge stores no marketing consent and sends no promotional communication.

## API, ingestion, and error decisions

- No new endpoint is added. The existing Woo checkout action captures the allowlisted field, and the existing internal REST receiver remains the only cross-host endpoint.
- The UI renders only fixed escaped copy. It accepts no HTML, URL, JSON, file, or free text.
- The choice is not required, so omission never blocks checkout. Bridge unavailability cannot cause a charge or checkout failure; it prevents provisioning and remains visible to administrators through existing readiness evidence.
- No email, WhatsApp, provider execution, public listing, plan upgrade, discount, or payment mutation is triggered by selecting the box.

## STRIDE and abuse cases

- Spoofing: checkout identity remains WooCommerce-controlled; cross-host calls require the existing HMAC protocol.
- Tampering: exact server-side product resolution is repeated on the order; the request cannot set source, role, user id, price, or event id.
- Repudiation: affirmative choice stores timestamp and fixed copy version on the order; no consent is inferred from purchase.
- Information disclosure: no consent value enters a URL, frontend script, log body, or provider call; the receiver returns only bounded status/created state.
- Denial of service: no synchronous cross-host call is added to checkout; provisioning remains bounded, queued, and retry-limited.
- Elevation: the Directory account is private `subscriber`; listing claims and paid access remain separate.
- Abuse twin — unchecked box treated as yes: prevented by the affirmative allowlist and absence of a hidden positive value.
- Abuse twin — another product gains membership: prevented by exact server-side cart/order catalog checks.
- Abuse twin — membership choice is reused for marketing: forbidden by purpose-specific order keys and explicit copy; the follow-up sender reads its separate consent ledger only.

## Acceptance requirements

- Eligible checkout shows one readable, unchecked, optional choice on desktop and 320/375/390/430 mobile.
- Ineligible products and non-Social hosts show no choice.
- Unchecked checkout stores no consent keys and queues no membership event.
- Checked eligible checkout stores `yes`, UTC timestamp, and the fixed copy version only.
- Missing/short shared secret remains fail closed and performs no cross-host request.
- No price, gateway, trial, renewal, order, subscription, customer, listing, or marketing-email behavior changes.
- Existing signed bridge tests and full regression remain green.

## Manual Rafter / OWASP code review

Reviewed after implementation on 2026-11-29. Result: **PASS for local release preparation; remote Rafter and hosted checkout acceptance remain required.**

- A01 / API1 access control: PASS. Visibility derives from the server-side cart and exact catalog slug (`deploy/bds-directory-membership-bridge-mu.php:32-55`). Capture repeats exact host, secret, Woo order type, and authoritative order-plan resolution (`:70-84`). The request cannot choose a user, product, role, source, or Directory listing.
- A02 cryptography / API2 authentication: PASS. No secret is added. The existing 32-byte minimum, protocol-derived HMAC key, five-minute timestamp, constant-time signature check, and event id remain intact (`:15-24`, `:178-194`).
- A03 / API3 injection and property authorization: PASS. The only input is sanitized to a key and matched against four exact affirmative values (`:78-83`). Fixed copy is HTML-escaped (`:57-65`). No SQL, raw HTML input, deserialization, or model binding exists.
- A04 / API4 resource use: PASS. Rendering performs one bounded cart walk. No synchronous bridge request, provider call, message, or expensive work is added to checkout. Existing queue/retry bounds remain unchanged (`:88-175`).
- A05 / API8 configuration: PASS. The UI and capture fail closed when the shared secret is absent/short and are pinned to `branddad.social` (`:32-33`, `:71`). No debug route, CORS, or error-detail surface is added.
- A06 components: PASS. No dependency, script, SDK, checkout block, or third-party package is added.
- A07 authentication: PASS. WooCommerce retains its native session, checkout, account, and CSRF handling. The feature adds no login or recovery mechanism.
- A08 integrity: PASS. Version and copy version are pinned (`:5`, `:13-14`); affirmative evidence is stored only on the exact order (`:80-83`); the canonical-LF release hash is pinned in `SHA256SUMS.txt`.
- A09 logging/privacy: PASS. Only yes/timestamp/copy-version consent evidence is added. No checkbox value, email, secret, signature, or request body is logged.
- A10 / API7 SSRF and API10 downstream trust: PASS. The new UI does not add a network call. The existing bridge destination remains fixed HTTPS with redirects disabled and response size bounded (`:138-153`); the receiver still validates signature, body, source, and same-email identity before mutation (`:178-270`).
- API5 function authorization: PASS. The new function only renders fixed optional copy. Paid activation still controls queueing; checkbox submission alone cannot create an account (`:88-108`).
- API6 business-flow abuse: PASS. The box is unchecked, optional, purpose-specific, and has no hidden affirmative value. It adds no charge, marketing permission, public listing, paid plan, or discount.
- API9 inventory: PASS. No route is added. The existing `/branddad/v1/internal/free-membership` endpoint and deployment dependency remain documented.
- Residual operational risk: Woo classic-checkout placement and 320/375/390/430 presentation require hosted staging evidence. Woo block checkout is not claimed supported until separately integrated and tested. The two hosts still need the same authorized 32+ byte secret configured outside Git; no secret was invented.
