# BrandDad AI Video Jobs — Secure Design

Status: provider-neutral backend foundation; no renderer or publisher is claimed operational.

## Scope

- Add a private, owner-scoped job model and REST contract for future AI Video Director requests.
- Reuse WordPress identity, the local control plane, and future subscription/credit adapters.
- Do not publish a product, connect a renderer, purchase a provider, upload media, scrape a website, or publish to social networks in this release.

## Trust boundaries

- The browser supplies a bounded creative brief, mode, style, duration, aspect ratio, language, and optional HTTPS source URL.
- The server chooses the provider, model, workflow, price/credit reservation, callback policy, and execution limits.
- A separately reviewed entitlement/reservation adapter must approve and reserve usage before a job record is created.
- A separately reviewed provider adapter must submit work. The core does not contain or accept a provider URL, API key, model name, price, or raw provider response.

## Security controls

- Delivery defaults off and also honors the deny-only `video_jobs` control-plane pause.
- Every route requires an authenticated WordPress session. Job reads verify `post_author`; administrators may inspect through native capability only when explicitly implemented later.
- Request bodies are capped at 24 KB. Modes/styles/aspect ratios/durations/languages are fixed allowlists; prompt/title lengths are bounded.
- Optional source URLs require credential-free HTTPS on port 443 and are stored as references only. This core never fetches them, preventing SSRF.
- An idempotency key is required and HMAC-bound to user plus normalized request body. Creation uses a stale-safe lock.
- Jobs are private posts and store normalized inputs, status, reservation reference, provider reference, cost ceiling, timestamps, and bounded customer-facing output only.
- Provider references must be opaque bounded strings. Raw responses, credentials, signed download URLs, customer media, and debug traces are not stored.
- Output/download delivery is unavailable until a provider-specific adapter defines verified URL expiry, ownership, malware/media validation, and retention.
- Network uncertainty is not automatically retried. Provider submission and polling require provider-specific idempotency and cost evidence.
- Failed pre-provider creation/scheduling releases the reservation through the adapter contract. Failed or uncertain provider submission is marked for review and is not blindly reissued.

## Cost and privacy

- The browser cannot choose a provider, model, cost, or credit value.
- The entitlement adapter supplies a server-owned reservation and maximum cost in minor currency units. The job refuses unbounded or invalid cost ceilings.
- No customer input/output appears in aggregate analytics, control-plane status, logs, or audit events.
- Customer job data remains private. A future deletion/retention policy must account for provider deletion and customer deliverables before public activation.

## Release gates

1. Local contracts, runtime behavior, PHP lint, complete regression, manual Rafter/OWASP review, and local secret detection.
2. One final standard remote Rafter scan at the frozen release commit; paid Plus is not authorized.
3. One approved provider adapter, verified commercial rights, cost ceilings, entitlement reservation/release/commit behavior, real provider sandbox job, failure/timeout acceptance, secure delivery, deletion, and rollback.
4. Cursor frontend and public sales copy remain disabled until those gates pass.
