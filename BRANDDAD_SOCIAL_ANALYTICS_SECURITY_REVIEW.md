# BrandDad social analytics core — manual security review

Date: 2026-11-29
Scope: `deploy/002-bds-directory-social-analytics-mu.php`, the consented media-kit projection in `deploy/000-bds-directory-smart-profile-links-mu.php`, and focused contracts.

Remote `rafter run` is intentionally reserved for the exact final consolidated revision because the standard quota is exhausted. This review applies the Rafter web/API walkthrough and does not classify the candidate as production-approved.

## OWASP web/API findings

- **A01/API1 access control and BOLA:** every customer record lookup includes the WordPress session owner, while listing mutations recheck native `edit_post` permission for the exact published Directorist record (`social-analytics-mu.php:155-162,265-273,331-341,382-388,411-418`). Missing and unauthorized resources share the same 404 response.
- **A02 cryptography:** the core requires a separate 32-byte server key and libsodium XChaCha20-Poly1305 (`:78-97,103-151`). Nonces use `random_bytes`; associated data binds reference, provider, user, listing, and token purpose. Encryption/decryption errors fail closed. No key or token is returned by the customer DTO (`:276-297`).
- **A03/API3 injection and property authorization:** no SQL, shell, HTML parser, deserializer, upload, or outbound fetch was added. Request fields are read individually, sanitized, and checked against fixed provider/metric/status lists. The media kit escapes provider, username, timestamps, labels, and numeric display (`smart-profile-links-mu.php:825-859`).
- **A04/API4 resource consumption:** request bodies are capped at 8 KiB (`social-analytics-mu.php:303-309`); list and cleanup queries have fixed limits; writes use stale-safe locks; deletion is bounded and fails closed rather than orphaning excess data (`:411-432,564-579`). Scheduled retention creates one recurring action (`:584-603`).
- **A05/API8 configuration:** the feature defaults off (`:20-23`), storage post types are private and excluded from REST (`:46-69`), and no provider endpoint, client id, credential, or permissive CORS configuration exists in the core.
- **A06 dependencies:** no new runtime package was added. WordPress APIs and the PHP sodium extension are the only primitives. Missing sodium/key configuration prevents connection storage.
- **A07/API2 authentication:** existing WordPress cookie/session authentication is reused; REST permission rejects logged-out calls and WordPress REST nonce handling remains authoritative (`:303-309,554-561`). The core does not implement passwords, JWTs, or API keys.
- **A08 integrity:** token envelopes are versioned; provider observations are normalized into an allowlist and keyed idempotently before write (`:442-490`). Reconnection preserves existing privacy choices rather than resetting them.
- **A09 logging/privacy:** no token, raw provider response, request body, email, IP, or external account id is logged or exposed. Disconnect clears token/external-id envelopes and every consent (`:382-408`). Exact confirmed deletion removes metric records before the connection (`:411-432`).
- **A10/API7 SSRF:** no server-side URL input or outbound provider call exists in this core. Official adapters will require separate review for TLS, endpoint pinning, redirects, schemas, timeouts, response caps, scopes, and platform-specific retention.
- **API5 function authorization:** there is no administrator route and no public write route. Token ingestion and metric ingestion are internal PHP APIs only; REST exposes owner reads, privacy choices, disconnect, and exact-confirm deletion (`:174-262,442-490,554-561`).
- **API6 sensitive flows:** an attacker cannot trigger refresh/provider cost through REST. Privacy/disconnect/delete actions are owner-bound, locked, and idempotent or exact-confirmed.
- **API9 inventory:** all routes use the existing `branddad/v1` namespace and are recorded in the shared contract/handoff before deployment.
- **API10 third parties:** no third party is consumed yet. The core therefore cannot be advertised as a functioning platform connection; each adapter remains a separate acceptance gate.

## Residual risks and required acceptance

1. WordPress staging must prove REST nonce behavior, owner A/B isolation, exact listing permissions, concurrent privacy updates, disconnect, deletion, retention, and no token leakage.
2. The final consolidated remote Rafter scan must review the exact committed revision.
3. Each official provider adapter requires current primary documentation, minimal scopes, official OAuth review, credential separation, refresh/revoke behavior, schema/rate tests, platform-specific public-display and retention rules, and real-account acceptance.
4. Provider revocation is requested synchronously before local token deletion. Local privacy takes priority; the customer must also be told how to revoke BrandDad from the provider if a provider outage prevents remote revocation.
5. WordPress custom posts are acceptable for the initial bounded launch, but measured query/index performance must be reviewed before large creator-marketplace scale.

No blocking code defect remains from this manual pass. Production approval remains pending the automated and hosted gates above.
