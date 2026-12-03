# Content Studio production adapter — design decisions

Branch: `cursor/content-studio-adapters-20261203`  
Base: `a86ca5b2` (`codex/content-studio-intelligence-20261203`)  
Date: 2026-12-03

This adapter is not deployed. `/wp-json/bds-content/v1` is not registered. Do not connect Make.com to it. Do not enable customer generation, social publishing, billing, or video rendering from this package.

Codex owns `deploy/branddad-content-studio/` except this `adapter/` directory. FormWise Studio, the editorial photography pipeline, MyMarky, and the staged video worker are not replaced or called.

## What this package does

Steps 1–6 from `CURSOR_HANDOFF.md` are implemented in the domain layer and covered by `tests/adapter-run.php`.

1. Feature flags `studio`, `uploads`, `image_provider`, `video_provider`, `voice_provider`, `review_drafts`, and `publishing` are hard-coded false. There is no setter and no WordPress option.
2. Every repository read and the SQL shape require `tenant_id` and `owner_id`. Both come from the server actor. Unknown and other-tenant ids return the same not-found result.
3. Brand profile and summary routes exist on the domain dispatcher.
4. Source and project routes store metadata only. `canonical_url` is not fetched.
5. Brand, rights, platform, dedupe, repurpose, quality, cost, video-plan, and recovery decisions call `content-studio-core.php`. Video planning never calls a renderer.
6. Validate, quote, and repurpose are deterministic. Quote does not reserve or charge. Repurpose does not execute.

Step 7 is a closed quarantine. Intake can reject a bad declared MIME, a path, a symlink request, or an oversized declaration, and it still accepts no bytes. A record cannot become `clean` in this version. The scanner, re-encoder, and object store are not deployed. Remote Rafter SAST has not passed, so the design is not cleared for a real upload pipeline.

Steps 8–10 are not connected. The video control plane, FormWise, image, voice, render providers, and MyMarky review handoff return a not-called result. There is no publication route.

## Secure design

### Authentication and authorization

- Customers are existing WordPress users. The browser proof is the WordPress session cookie plus `X-WP-Nonce` (`wp_rest`). This package does not add passwords, MFA, OAuth, or JWT.
- The domain actor is built by the server: `tenant_id` is the site host (`branddad.social` or `directory.branddad.social`) and `owner_id` is the numeric WordPress user id. Body, query, and path values for tenant, owner, business, entitlement, cost, provider, and publish are rejected.
- Authorization is resource ownership plus two capabilities. Customer routes require the caller’s tenant and owner on the row. Staff routes require `manage_branddad_content`. Worker routes require a separate HMAC service identity. A customer session cannot satisfy the worker check.
- Absence of a worker secret is a refusal, not an allow. HMAC is SHA-256 over `timestamp.body`, with a 300-second window. The secret is not in the repository. The WordPress entrypoint does not read a secret.
- Logout and session lifetime stay with WordPress. This package does not issue a token.
- No support impersonation and no cross-tenant sharing are implemented.

### Data storage

| Data | Class | Retention in this package |
| --- | --- | --- |
| Tenant and owner ids | Identifier | Life of the row |
| Brand voice, brief, facts, approval note | Customer content | Life of the row; no log copy |
| Rights assertion | Customer content | Life of the row |
| Idempotency response | Operational | 24 hours |
| Audit row (route, owner id, status, request id) | Audit | Process-local cap, no body |
| Provider secret, upload bytes, prompts | Not stored | — |

- Isolation is row-level `tenant_id` + `owner_id` on every lookup. The cost of a cross-tenant leak is another customer’s brand and source text, so the predicate is in the repository function, not left to the caller. Schema-per-tenant is not available on these WordPress databases.
- Payload storage is JSON text plus a SHA-256 checksum. Reads use `json_decode`. `unserialize` is not used. A checksum mismatch returns nothing.
- No application-level encryption. There is no customer KMS in this package, and inventing one would store the key beside the data. Disk encryption remains the host’s. Do not add a homemade cipher.
- No credentials, tokens, or provider bodies are columns.
- The WordPress entrypoint does not open a database connection and does not keep a shared in-memory store. Defining a route flag still returns storage-not-ready. Tables are not created by this package.
- Logs must not include bodies, cookies, nonces, or the worker secret. The domain audit record stores the route, owner id, status, and request id only.
- Deletion is not exposed as a customer route. A future account-deletion job must delete these tables’ rows for that owner and the matching audit lines. This package does not delete WordPress users.

### API

- Customer resources use `/me` and opaque UUID v4 ids. Staff and worker routes are separate code paths.
- Allowlists are per route. Unknown fields are rejected. Read-only authority fields are rejected even when the name is the only problem.
- Writes require an `Idempotency-Key` of 8–128 printable ASCII characters. The same tenant, actor, route, and key with the same body returns the first response. A different body is a conflict. The record expires after 24 hours.
- Customer quote DTOs say the numbers are estimates, `actual` is false, and they omit catalog component ids, provider names, and the internal breakdown. Staff profitability does not label a missing measurement as actual.
- Errors are `{code, message, request_id}`. Other-tenant and unknown ids are both `404 resource_not_found`.
- Rate limits are per user and, when the server supplies an IP, per IP. Limits match the contract. This in-memory counter is the tested behavior; it is not a live WordPress transient yet.
- No user-supplied URL is fetched. No outbound webhook is registered. Worker signatures are verified only by the pure function. The worker HTTP path does not settle.

### Ingestion

- JSON objects only, 256 KB, depth at most 6. Parser is `json_decode`.
- Source `canonical_url` is optional data. It must be `https`, without userinfo, and must not be a local or private host. It is not resolved and not requested.
- Intake allowlist: display name, declared MIME, byte size, checksum, intended use, rights assertion, and an optional signature hex. Storage paths, callback URLs, raw bytes, and base64 payloads are rejected.
- A declared MIME outside `image/png`, `image/jpeg`, and `image/webp` is rejected. A signature that disagrees with that MIME is rejected. A matching signature is still not accepted.
- No file is written. The clean transition requires content sniff, re-encode, metadata strip, malware scan, and a random server key. `bds_content_adapter_quarantine_decision()` stays `clean: false` even when every flag is true, because this package has no scanner.
- Editorial photography and blog featured-image workflows are refused so this namespace cannot replace that pipeline.

### Threat model

```text
[Browser session + nonce] -> [domain dispatcher] -> [memory repository in tests]
[Worker HMAC] -> [dispatcher refuses] 
[Provider / video worker / MyMarky / editorial imager]  (no arrow)
```

Boundaries: browser to dispatcher, dispatcher to repository, dispatcher to any future provider. The provider boundary has no call.

- Spoofing: missing actor or missing nonce is 401. Worker HMAC fails closed without a secret. Tenant is not taken from the request.
- Tampering: checksums cover stored JSON. Approval records the version and checksum. A later edit creates a new version and does not extend the old approval. Idempotency conflict blocks a changed body.
- Repudiation: approval rows store actor, version, decision, and checksum. The audit row has no body. A process-local audit can be edited by the same code; a separate append-only log is still required before live execution.
- Disclosure: one not-found response for missing and other-tenant rows. Customer DTOs omit prompts, provider bodies, wholesale breakdowns, and storage paths. Quote text does not name FormWise or the model vendors.
- Denial of service: body size, depth, list caps, and route rate limits. Generation, intake, and worker result do not enqueue work.
- Elevation: client authority fields are rejected. Staff data requires the staff flag on the server actor. Approval cannot publish. Measurement settlement checks the owner and settles a delivery id once.
- Abuse twin of “save my brand”: another customer submits the victim’s project id and a publish flag. The id is not found for that actor, and publish is a rejected field.
- Abuse twin of “upload a logo”: a PHP payload or `../` path is rejected, and a well-formed image declaration still receives `feature_disabled` with no stored bytes.
- Abuse twin of “quote this project”: the quote cannot reserve allowance or settle cost. Unmeasured copy and worker components force `cost_evidence_missing`.
- LLM: no model is called. Source text cannot authorize a tool. Output manifests that contain a provider body, prompt, secret, or storage path fail schema validation.

### Residual risk, accepted for this non-live package

- Remote Rafter SAST/SCA was not run. Codex already recorded the exhausted standard quota. This adapter must not be deployed, and customer execution must not be enabled, until a remote scan of this exact diff is available and passes, and the owner approves it.
- Row-level isolation fails if a later change writes a raw query that omits `tenant_id` or `owner_id`. The request path does not build SQL from input. The live entrypoint does not query the database yet.
- In-memory rate limits and idempotency are per test process. They are not a production control until they move to the database with the same predicates.
- Fulfillment is consulted as a read-only decision with billing state `none` and a zero content allowance. This package does not read the live entitlement tables and does not write a second billing ledger.

## Code review (API Security Top 10)

Reviewed against the domain dispatcher. Routes are not registered in WordPress.

- API1. Project, source, asset, and approval reads go through `bds_content_adapter_owned()` (`bds-content-adapter-lib.php`), which returns nothing unless both `tenant_id` and `owner_id` match the server actor. The SQL shape in `bds-content-adapter-schema.php` puts both predicates in the statement and keeps the id in a placeholder. UUID guesses use the same not-found response.
- API2. A missing actor is 401. Customer writes require `nonce_ok` from the WordPress nonce, not a new token. There is no JWT. Worker HMAC uses `hash_equals` through `bds_content_adapter_same()`, rejects a secret shorter than 32 characters, and rejects a timestamp outside 300 seconds. The WordPress file never calls the dispatcher.
- API3. Each write has an allowlist. `tenant`, `owner`, `publish`, `cost`, `provider`, and `version` are rejected before the handler. Customer project, quote, usage, and output DTOs are rebuilt from named fields. Quote tests reject provider names and wholesale breakdowns.
- API4. JSON is capped at 256 KB and depth 6. Lists are sliced to 50. Brand-profile writes stop at 10 per hour. Generate, intake, and worker result do not enqueue work.
- API5. Staff routes check the server actor's `staff` flag. A body field named `staff` is rejected. Worker routes require `worker_authenticated` and still return 503. Feature flags are hard-coded false and are not treated as authorization: generate returns 503 for an owned project.
- API6. Quote does not open a measurement. Approval cannot publish. Generation cannot reserve allowance. The account summary reports `execution_connected: false`.
- API7. `canonical_url` is stored only after `bds_content_adapter_public_url()` accepts `https` without userinfo or a private host. No HTTP client exists. `fetch_attempted` stays false.
- API8. Errors are `code`, `message`, and `request_id`. The only file read is the fixed local contract JSON in `bds_content_adapter_contracts()`. `unserialize` is not used. The mu plugin does not register a route, so it adds no CORS header.
- API9. The contract paths are `me/content-studio/*`, `staff/content-studio/*`, and `internal/content-studio/*`. None are mounted.
- API10. No provider, FormWise, editorial imager, MyMarky, or video worker call exists. `bds_content_adapter_provider_call()` and `bds_content_adapter_video_plan()` return not-called and do-not-render.

Remote `rafter run` was not executed. The standard scan allocation was already exhausted, and Plus was not approved. That remains a release blocker for any live customer execution.

## Deployment gate

`bds-content-adapter-mu.php` loads no routes. `BDS_CONTENT_ROUTES_ENABLED` and `BDS_CONTENT_STORAGE_READY` are not defined. Turning the route flag on without storage still returns not-ready and does not call the dispatcher. Schema SQL is provided for a later explicit migration and is not executed.
