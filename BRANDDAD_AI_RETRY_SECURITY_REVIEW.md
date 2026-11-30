# BrandDad AI Retry Security Review

## Reviewed surface

- `deploy/bds-ai-execution-mu.php` `0.3.4`
- `deploy/004-bds-local-control-plane-mu.php` `0.1.1`
- Owner-visible retry disposition, identical-request gating, local readiness
  projection, tests, and documentation.

## Authorization and object isolation

- Job responses still require the authenticated WordPress session and compare
  `post_author` to the current user before returning any data.
- The duplicate gate queries private `bds_ai_job` posts for the same author and
  the server-generated request fingerprint. A customer cannot supply an owner,
  fingerprint, status, error code, provider id, or reservation token.
- The local control plane remains restricted to authenticated administrators
  with `manage_options` and returns only fixed readiness text/booleans.

## Replay and concurrency

- The request fingerprint is an HMAC of the normalized customer/tool/input body
  using the WordPress auth salt; it is not a raw input digest.
- The fingerprint lock is acquired before entitlement reservation. Different
  idempotency keys for the same normalized body therefore cannot race into two
  reservations.
- Exact idempotency replay is resolved before the duplicate gate and returns the
  existing owner-scoped job.
- The latest identical active job returns HTTP 409. The latest identical
  manual-review job also returns HTTP 409. Completed work and definite
  pre-provider failures remain eligible for a later intentional request.
- There is no retry execution route and no browser-selectable status transition.

## Failure classification

- `job_schedule_failed`, `case_reservation_attach_failed`, and
  `execution_not_configured` occur before the provider call and may be
  resubmitted only after repair.
- A provider HTTP 429 uses a fixed 900-second backoff disposition.
- Inactive one-time payment routes to authoritative payment resolution; this
  layer never retries a charge.
- Network uncertainty, ambiguous provider failure/empty output, metering review,
  and unknown future errors fail closed to manual review.
- The advisory does not consume credits, reserve entitlement, call FormWise,
  send a message, publish content, or mutate another WordPress install.

## Data and resource bounds

- The existing 64 KB request cap and per-field 32 KB normalized-body cap remain.
- The duplicate lookup is owner-scoped, exact-meta matched, date ordered, and
  limited to one private job id.
- Responses expose no fingerprint, idempotency HMAC, reservation, order id,
  provider body, credential, raw inputs, or provider request id.

## Review result

No blocking local defect remains in the reviewed diff. The first review did find
and correct an advisory-only bypass: a caller could previously use a new
idempotency key after an uncertain result. The HMAC request lock and latest-job
gate now enforce that decision server-side.

This is not production approval. The frozen release still requires the reserved
standard `rafter run` and hosted tests for owner A/B isolation, changed-key
concurrency, every disposition, manual-review denial, definite-failure recovery,
nonce/auth boundaries, logs, and rollback.
