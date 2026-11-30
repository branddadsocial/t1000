# BrandDad Local Control Plane — Secure Design

Status: implementation design for a shared code contract deployed independently to Social and Directory.

## Architecture boundary

- BrandDad Social and BrandDad Directory remain separate WordPress installations and separate local Woo/order databases.
- Each installation exposes its own administrator-only control-plane response. This component performs no cross-site fetch and creates no shared database.
- A future unified interface may request each site's local endpoint through its own authenticated session or a separately reviewed server integration. This release does not invent a cross-site credential.

## Assets and threats

Protected assets:

- AI execution availability.
- Social analytics collection/publication availability.
- Creator discovery availability.
- Future video and outbound-follow-up availability.
- Operational counts and configuration readiness.
- Administrator actions and audit evidence.

Threats:

- An ordinary customer discovers operational or configuration details.
- A forged request disables revenue services.
- A pause switch accidentally enables a feature whose own prerequisites are absent.
- Concurrent administrators overwrite one another.
- Secrets or customer records appear in the status response or log.
- A generic “retry” duplicates a paid/provider action.

## Security controls

- Routes require an authenticated WordPress session and `manage_options`; REST cookie nonce enforcement remains WordPress's responsibility.
- Request bodies are capped at 8 KB. Capability names come from a fixed server allowlist and values must be JSON booleans.
- Updates require an optimistic revision and a short option-level lock.
- Controls are deny-only: a pause may turn an otherwise enabled capability off, but clearing a pause cannot bypass the feature's own flag, credentials, entitlement, consent, or provider checks.
- AI job creation checks the deny-only gate before entitlement reservation or job creation. Already accepted jobs continue through their existing idempotent worker so pausing cannot strand a paid reservation or consume a queued action without a safe resume path.
- Responses contain readiness booleans, versions, aggregate task counts, and fixed labels only. They never contain secrets, tokens, customer identities, order records, inputs, results, or provider bodies.
- Audit events contain only capability, paused state, UTC timestamp, and administrator user ID. The list is private and bounded to 50 entries.
- No generic retry endpoint is included. Retrying provider/payment work without per-operation idempotency evidence could duplicate a charge, message, post, or fulfillment. Each subsystem must add its own safe retry contract later.

## Operational behavior

- Stored pause state defaults to all false so the component does not silently stop an existing site when first installed.
- If the control-plane plugin is absent, existing features behave as before.
- Feature-specific configuration remains authoritative. The control plane is an emergency stop, not a source of enablement.
- Status aggregation is cached briefly and uses bounded queries.
- Production activation still requires the final consolidated Rafter scan plus hosted administrator/ordinary-user/CSRF/concurrency/pause/resume/rollback acceptance on each WordPress install.
