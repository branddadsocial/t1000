# BrandDad social connections and analytics — secure design

Date: 2026-11-29
Status: core implementation candidate; provider adapters remain fail-closed until official credentials, scopes, platform review, and hosted acceptance exist.

## Scope

This design adds one normalized, tenant-isolated backend for official social account connections, verified API metric snapshots, customer privacy choices, refresh scheduling, and public metric projection. It does not automate passwords, scrape platforms, infer unavailable metrics, publish content, buy engagement, or treat a connected account as proof that followers are authentic.

Provider-specific OAuth adapters are separate modules. The core never invents an authorization URL, scope, token exchange, metric, or platform capability. An absent adapter is unavailable rather than simulated.

## Data flow and trust boundaries

```text
[customer browser]
  -> [WordPress session + REST nonce]
  -> [BrandDad Social Analytics Core]
  -> [private WordPress connection/snapshot records]

[provider adapter]
  -> [official OAuth endpoint over TLS]
  -> [validated callback state bound to customer + listing + provider]
  -> [core internal connection API]

[scheduled core worker]
  -> [registered official provider adapter]
  -> [bounded normalized metrics]
  -> [private snapshot store]
  -> [public projection only for individually enabled metrics]
```

Trust boundaries are browser-to-WordPress, WordPress-to-provider, adapter-to-core, and private-store-to-public-projection.

## Authentication and authorization

- Humans use existing WordPress server-side sessions and REST nonces; no second login or JWT system is introduced.
- Every customer route requires a logged-in session. Listing-scoped actions also require native `edit_post` permission for the exact Directorist listing.
- Connection and metric identifiers are opaque random references. Resource access is scoped to both current WordPress user and listing ownership; a mismatched or missing record returns the same 404 shape.
- Provider adapters act as server code, not as the customer. Only an internal function may persist encrypted tokens or API-sourced metrics.
- Administrator reporting requires `manage_woocommerce` or the narrower approved capability when added. Customer support impersonation is not implemented.
- OAuth must use Authorization Code and PKCE where the platform supports/requires it, exact redirect URIs, a short-lived single-use state value, and provider-specific minimal scopes.

## Credentials and token storage

- The core requires a dedicated 32-byte token-encryption key supplied outside Git as `BDS_SOCIAL_TOKEN_KEY_B64`. It never falls back to WordPress salts for provider tokens.
- Tokens use libsodium XChaCha20-Poly1305 authenticated encryption with a fresh random nonce and versioned associated data containing the connection, provider, user, and listing identity.
- If sodium or the key is unavailable, token writes and refreshes fail closed. No plaintext token is stored, logged, returned, rendered, or placed in a URL.
- Client secrets remain provider-adapter server configuration. Browser JavaScript receives only the provider authorization URL and opaque state required by the official flow.
- Key rotation requires overlapping decrypt-only old key support in a later reviewed migration; this first candidate refuses unknown key versions rather than guessing.

## Stored fields, classification, and retention

Connection records are private custom posts owned by the WordPress user. Stored metadata is allowlisted:

- identifiers: opaque connection reference, WordPress user id, listing id, provider, bounded external account id, username, account type;
- credentials: encrypted access/refresh token envelopes, expiry, key version;
- permissions: bounded granted scopes and connection/collection/public/recommendation consent timestamps;
- state: active/reconnect/disconnected/error, last success, next attempt, bounded failure count and error code;
- audit: created/updated/disconnected timestamps with no raw token or provider response.

Metric snapshots are private records keyed to connection and month/day period. They contain only allowlisted metric name, nonnegative bounded numeric value, provider source, period, collection/expiry timestamps, and separate public/recommendation flags. Unavailable data is absent, never stored as zero.

Token envelopes are deleted after confirmed disconnect or a bounded revocation-pending period. Metric retention is at most 24 months unless a platform requires less. Disconnect stops refresh immediately. Customer deletion removes connection state, token envelopes, snapshots, public projections, and queued jobs after exact ownership verification. Logs contain opaque references and stable error codes only.

## API shape and input controls

- `/branddad/v1/me/social-connections` is authenticated, paginated, and returns no tokens, provider account ids beyond the public bounded username, scopes beyond customer-readable names, internal post ids, or error details.
- `/branddad/v1/me/social-connections/{opaque}/privacy` accepts a fixed boolean map only, has a small body cap, optimistic version, stale-safe lock, and exact ownership check.
- `/branddad/v1/me/social-connections/{opaque}/disconnect` is POST-only, nonce/session protected, idempotent, and records revocation outcome without leaking provider errors.
- `/branddad/v1/me/social-metrics` is authenticated, paginated, and returns only the caller's normalized metrics.
- Public projection is a server function used by Smart Profiles/creator discovery. It returns only allowlisted metrics with both current connection consent and per-metric public permission.
- All list limits are bounded. Unknown fields, metrics, providers, scopes, periods, statuses, and sort keys are rejected.

## Refresh worker

- The worker is disabled unless `BDS_SOCIAL_ANALYTICS_ENABLED` is true and a registered provider adapter passes a capability check.
- It processes a bounded due batch, takes a stale-safe per-connection lock, refreshes tokens only when required, and fetches only adapter-declared metrics.
- Provider responses are treated as untrusted: explicit schemas, count/value bounds, response-size caps, TLS, redirect denial, timeouts, and rate-limit handling belong in each adapter.
- Failed fetches never overwrite valid snapshots. Retries use bounded exponential backoff with jitter; authentication failures move to reconnect rather than retrying indefinitely.
- At most one scheduled job exists per connection. Disconnect, lost ownership, expired consent, or unavailable provider cancels future work.

## STRIDE and abuse cases

- **Spoofing:** state replay or a forged callback is blocked by single-use state, session binding, exact provider, exact redirect, PKCE, and expiry.
- **Tampering:** token envelopes use AEAD; normalized fields are allowlisted; snapshot writes require a registered adapter and an idempotent provider observation key.
- **Repudiation:** bounded audit records name user, listing, provider, action, and time without credentials or raw responses.
- **Information disclosure:** owner-scoped queries, uniform 404s, encrypted tokens, private posts, response allowlists, and explicit public flags prevent cross-customer or accidental public exposure.
- **Denial of service/cost:** body/list/batch limits, per-connection locks, rate-aware scheduling, bounded retries, and global enable/cost switches prevent unbounded provider calls.
- **Elevation:** request parameters cannot choose owner, tenant, token, provider capability, or internal status; native listing permission is rechecked at the domain function.

Abuse twins:

- Connect an account -> attacker replays another user's callback: single-use session-bound state and exact resource permission deny it.
- Display a metric -> attacker makes private analytics searchable: public projection requires current connection consent plus exact metric permission.
- Refresh metrics -> customer triggers infinite provider calls: no public refresh endpoint; scheduler and optional bounded manual request enforce cooldown and locks.
- Disconnect -> attacker deletes another tenant's history: opaque reference plus owner/listing domain authorization and uniform 404.

## Dependencies and residual risks

The core uses WordPress APIs and PHP libsodium only; no new package is introduced. Each official provider adapter requires a separate current API/permission review, credential inventory, cost/rate model, secure-design amendment, and hosted acceptance. Platform terms may limit storage, derived metrics, public display, or retention more strictly than this core; the stricter provider rule always wins.

The first core release is not operational social analytics until at least one official adapter has passed real OAuth, refresh, disconnect, API metric, privacy, rate-limit, and deletion tests. The final consolidated code revision also remains subject to the required Rafter scan.
