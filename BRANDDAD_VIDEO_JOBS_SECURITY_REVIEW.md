# BrandDad AI Video Jobs — Security Review

Reviewed: 2026-11-29

## Result

No blocking defect remains in the local provider-neutral foundation after manual Rafter surface review and focused OWASP web/API review. It is not a working renderer and must remain disabled until the provider, entitlement, delivery, retention, and hosted gates pass.

## Review evidence and corrections

- **Access/BOLA:** routes require an authenticated WordPress session; every single-job read compares the private post author to the current user; lists are author scoped and capped.
- **Input/SSRF:** request bytes, prompt, title, modes, styles, duration, language, and pagination are bounded. Source references require credential-free HTTPS on port 443 and reject localhost, local/internal suffixes, and all IP literals. The core performs no fetch.
- **Provider isolation:** the browser cannot select an endpoint, provider, model, key, price, or cost. No endpoint or credential appears in the component.
- **Entitlements/cost:** a server adapter must reserve usage before job creation and supply a bounded opaque reservation, credit cost, currency, and cost ceiling. Provider-reported actual cost cannot exceed the reserved ceiling.
- **Idempotency:** the client key is HMAC-bound to authenticated user plus normalized spec under a stale-safe creation lock. Duplicate requests return the existing private job without another reservation.
- **Failure behavior:** definitive pre-provider failures release usage; uncertain provider outcomes become `failed_review` and are not blindly retried.
- **Metering correction:** initial review found that an action hook could not prove a reservation commit. The core now requires the metering adapter to return explicit `true`; otherwise it records `*_metering_review` and never marks usage committed.
- **Data minimization:** only normalized inputs, bounded customer output, opaque references, state, and cost accounting are stored. Raw provider responses, credentials, debug traces, signed delivery URLs, and uploads are absent.
- **Delivery/publishing:** no upload, download, social publishing, cancel, callback, or public webhook endpoint exists. Provider completion is an internal PHP contract whose adapter must independently authenticate its webhook.

## Remaining release gates

1. One final standard remote Rafter scan at the frozen release commit after quota reset; paid Plus is not authorized.
2. Approved provider and commercial-rights review, server credentials, hard cost ceilings, reservation/release/commit adapter, authenticated callback adapter, and provider-specific idempotency.
3. Real sandbox tests for submit, asynchronous completion, timeout, rejection, uncertain response, metering failure, secure deliverable validation, deletion/retention, and rollback.
4. Cursor frontend and public checkout remain disabled until the real end-to-end evidence passes.
