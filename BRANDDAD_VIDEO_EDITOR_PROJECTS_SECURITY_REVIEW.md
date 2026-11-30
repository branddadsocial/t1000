# BrandDad Video Editor Projects — Security Review

Reviewed: 2026-11-30

Scope: `deploy/006-bds-video-editor-projects-mu.php` `0.1.0` and its focused tests.

Status: no blocking local defect found; default-off and not production-verified.

## OWASP web application review

- A01 access control: all REST methods use the authenticated-user permission callback at lines 37–39 and 344–351. Single-record access calls the author-scoped lookup at lines 222–226; list access derives the author from the current session at line 337. Foreign and absent records share the same 404 response.
- A02 cryptography: public project references use 192 bits from `random_bytes()` at lines 201–203. Idempotency storage uses HMAC-SHA-256 with the WordPress auth salt at line 269. No password, token, credential, or custom session primitive is introduced.
- A03 injection: unknown fields are rejected at lines 46–51 and throughout the fixed shallow schemas. Stored text is stripped and length bounded at lines 41–44, while WordPress query arguments remain fixed arrays. No SQL string, shell command, HTML renderer, deserializer, or dynamic code execution is present.
- A04 insecure design: the feature is default off at lines 12–18; creation is idempotent and locked at lines 267–284; updates use a lock and inside-lock revision plus asset-authorization recheck at lines 304–315. Per-user stored projects are capped at 100 at line 275. Hosted edge/user request-rate evidence is still a release gate.
- A05 misconfiguration: the post type is private and excluded from REST at lines 20–35. Responses are private, no-store, and noindex at lines 253–258. No debug route, permissive CORS rule, or production override is added.
- A06 dependencies: no dependency or manifest is added.
- A07 authentication: the plugin reuses WordPress cookie/session REST authentication; it adds no login, reset, token, or credential endpoint. WordPress cookie authentication continues to require its normal REST nonce.
- A08 integrity: JSON is normalized before persistence; updates are revisioned, stale-safe, and revalidated inside the lock. No remote update channel or unsafe deserialization exists.
- A09 logging: timeline content is not logged. Revision and bounded update time are stored; later rendering and publishing need a separately reviewed execution audit.
- A10 SSRF: no URL field or outbound request exists. Media is represented by an opaque reference and must be explicitly authorized for the current user at lines 70–72, 96–97, and 147–148.

## OWASP API review

- API1 BOLA: every project lookup includes the current server-derived user ID; a random reference never substitutes for ownership authorization.
- API2 authentication: there are no anonymous project routes. Existing WordPress session rules apply.
- API3 property authorization: accepted request and response fields are explicit DTO-style arrays. The browser cannot set author, owner, provider, path, URL, execution state, price, or entitlement.
- API4 resource consumption: bodies are capped at 64 KB at lines 192–198; timeline collections, text, duration, page, and per-user project count are bounded. There is no media decoding or external call. Hosted rate limiting remains required before activation.
- API5 function authorization: create and update additionally require the default-off feature gate; read and owner-confirmed delete remain available so customers can retrieve or erase existing data during a pause. No privileged/admin operation exists.
- API6 sensitive flows: create is HMAC idempotent; update is optimistic; deletion requires exact confirmation and an owner-scoped lock at lines 319–331. There is no purchase, publish, share, invitation, or provider action.
- API7 SSRF: not present; the accepted schema has no URL.
- API8 configuration: stable generic errors are returned without stack traces, queries, paths, credentials, or internal provider data.
- API9 inventory: the four routes and their release state are documented in `BRANDDAD_SHARED_API_CONTRACTS.md` and `BRANDDAD_CURSOR_HANDOFF.md`.
- API10 third parties: not applicable; no third-party request or response is part of this core.

## Test and scanner evidence

- `node tests/video-editor-projects-contract.mjs`: 41 assertions passed.
- `php tests/video-editor-projects-test.php`: runtime normalization, authorization, idempotency, revision, deletion, and privacy cases passed.
- `rafter secrets .`: required in the final full preflight.
- The standard remote `rafter run --mode fast` remains mandatory on the frozen clean commit. The current allowance is exhausted until its recorded reset, and paid Plus is not authorized; therefore this component is **implemented but not production-verified**, not complete/live.

## Residual release gates

- Add and verify hosted per-user/edge rate controls.
- Connect only a separately reviewed customer-owned media service; upload, malware scanning, delivery, retention, rendering, auto-clip, and publishing are out of scope here.
- Run owner A/B, nonce, body-boundary, quota, simultaneous update/delete, rollback, mobile, and accessibility acceptance on isolated staging.
- Pass the one final standard Rafter scan on the exact checksum-pinned clean commit.
