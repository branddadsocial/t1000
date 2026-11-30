# BrandDad Directory NFC router secure design

Date: 2026-11-29

Status: design accepted for a staged, admin-only software foundation. This does not authorize hardware sales, supplier orders, customer billing, or production deployment before the final Rafter gate.

## Scope and trust boundaries

The first release provides a Directory-owned stable URL for a future NFC or QR item and an administrator-only assignment surface. It deliberately does not create a supplier integration, customer checkout, self-service activation, device-writing utility, or new account system.

Data flow:

```text
[Public phone/browser]
  -> [StartHost/StackProtect]
  -> GET directory.branddad.social/t/{opaque-public-token}
  -> [WordPress MU plugin]
  -> [private device post + non-autoload token index]
  -> [enabled published Directorist listing]
  -> 302 to the existing Directory Smart Profile URL

[Authenticated WordPress administrator]
  -> POST /wp-admin/admin-post.php
  -> WordPress session + manage_options + action nonce
  -> explicit create/reassign/deactivate operation
  -> [private device post + bounded assignment history]
```

Trust boundaries are the public visitor to the edge, edge to WordPress, authenticated administrator to WordPress, and WordPress to its own database. There is no outbound network request and no third-party data recipient.

## Authentication and authorization decisions

- Human authentication remains the existing WordPress server-side session. No JWT, API key, custom password, or device claim secret is introduced.
- Every write requires `is_user_logged_in()`, `manage_options`, POST, a 4 KB request ceiling, and a WordPress action nonce.
- Public tokens grant no management authority. They are opaque routing identifiers for an already public enabled profile.
- The domain function revalidates the device post type/status, stored token hash, activation state, assigned listing type/status, and Smart Profile enabled state on every redirect.
- Invalid, inactive, missing, or mismatched devices share the same 404 response to avoid an existence oracle.
- The first release is administrator-only. Owner self-service activation is rejected until a separate possession/claim design and owner-isolation test exist.

## Data classification, retention, and deletion

Stored fields:

- Public identifier: 192-bit random URL token and its SHA-256 index/hash.
- Business configuration: product-type enum, active/inactive state, assigned Directorist listing ID.
- Audit identifiers: administrator user ID, previous/new listing IDs, action enum, UTC timestamp. History is capped at 50 rows per device.
- Derived aggregate activity: monthly tap totals only, capped to 24 months.
- Runtime abuse controls: short-lived HMAC visitor dedupe and minute rate-cap transients. Raw IP addresses and user agents are never stored.

The device record is a private custom post. Token-index options are explicitly non-autoloaded. Deactivation preserves bounded audit history; a later reviewed administrative deletion workflow must remove both the record and token index atomically. No customer email, phone, order, payment, subscription, or social metric is copied.

## Input and API decisions

- No REST endpoint is introduced.
- The public route accepts exactly one 32-character base64url token segment.
- The administrator action allowlists product type (`card`, `tag`, `sticker`, `wristband`, `keychain`, `stand`, `badge`), operation (`activate`, `reassign`, `deactivate`), one integer device ID, and one integer listing ID.
- Listing IDs are never trusted from the request: the domain layer revalidates the exact Directorist type, published state, enabled Smart Profile, and administrator permission.
- Redirect targets are produced by the existing server-owned `bds_smart_profile_public_url()` function; the request cannot supply a destination.
- No user-supplied URL is fetched. No redirects are followed server-side. No file is created or uploaded.

## Token and dependency decisions

- Tokens use PHP `random_bytes(24)` and unpadded base64url encoding. There is no homegrown encryption, signature, or authentication protocol.
- A SHA-256 token hash is stored on the device and used in the non-autoload lookup key. The plaintext token is stored only because the value is a public URL identifier, not a credential; it cannot authorize reassignment.
- No new dependency, Composer package, install script, SaaS, QR renderer, or supplier API is added.

## STRIDE findings and controls

- Spoofing: public token possession cannot perform writes; administrator writes require the existing session, `manage_options`, and a nonce.
- Tampering: every requested device/listing association is reloaded and allowlisted server-side; tokens are generated server-side only.
- Repudiation: bounded history records actor, action, old/new listing, and time. It contains no free-text request content.
- Information disclosure: public failures are uniform; admin output escapes every field; analytics are aggregate only.
- Denial of service: the route is a cheap indexed option lookup, public metric writes have HMAC dedupe and a per-device minute cap, and the admin body is capped.
- Elevation of privilege: no request-supplied tenant/owner or redirect URL is accepted, and public tokens have no control-plane meaning.

Abuse twins:

- Normal tap -> attacker repeatedly requests a token: short-lived HMAC dedupe plus per-device cap bounds database writes.
- Administrator assigns a card -> lower-privileged account attempts the same POST: capability and nonce checks deny it.
- Lost card is disabled -> attacker keeps using the printed token: activation is rechecked for every request and returns the same 404 as an unknown token.
- Token is guessed -> 192 bits of server-generated entropy and uniform 404 behavior make enumeration impractical and unrewarding.

## Residual risks and release gates

- StartHost/StackProtect currently challenges some anonymous Directory requests. The router cannot be considered usable until public Directory access is repaired and clean-mobile acceptance passes.
- WordPress database compromise could alter device assignments; the bounded in-database audit is not tamper-evident against a full database administrator compromise.
- Hardware quality, NFC encoding, supplier fulfillment, returns, and unit economics remain external and off sale.
- QR image generation remains out of scope until a mature self-hosted encoder is selected, pinned, licensed, reviewed, and included in the one final scan.
- Required before deployment: focused tests, full regression, `rafter-code-review`, local secret scan, the reserved final `rafter run --mode fast`, rollback package, and staging proof for active/inactive/reassigned/invalid tokens plus owner A/B isolation.
