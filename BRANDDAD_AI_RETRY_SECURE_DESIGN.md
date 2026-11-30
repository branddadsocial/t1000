# BrandDad AI Retry Secure Design

## Scope

This design applies only to the existing private `bds_ai_job` execution records.
It does not create a generic retry endpoint, retry a payment, resend a message,
republish social content, or perform a cross-site request.

## Security invariants

- The authenticated job owner remains the only customer who can read a job.
- Provider credentials, request bodies, provider responses, reservation tokens,
  order identifiers, and internal failure details remain server-side.
- A network timeout or an ambiguous provider response is never replayed
  automatically because the provider may already have completed the work.
- A payment failure is never retried by the AI execution layer.
- A metering failure after successful output is never replayed; it requires
  reconciliation so the provider is not charged twice.
- Customer allowance reservations continue to be released on failed work and
  committed only after a successful provider result.
- Idempotency remains body-bound and customer-bound for new requests.
- A server-owned HMAC request fingerprint serializes identical customer/tool/input
  bodies even when a caller changes the idempotency key. The latest identical
  active or manual-review job blocks another reservation and provider call.
- Completed work and definite pre-provider failures do not permanently block a
  later intentional request. A manual-review hold can be cleared only through a
  separately authorized reconciliation process; this batch adds no public or
  customer-controlled bypass.
- The retry policy is advisory. It cannot enable a disabled feature, create an
  entitlement, reserve credits, execute a provider, or mutate another site.

## Fixed dispositions

| State | Disposition | Meaning |
|---|---|---|
| Pending or running | `wait` | The original job is still active; do not resubmit. |
| Pre-provider configuration or scheduling failure | `new_request_after_fix` | The provider was not called. The customer may submit a new request after the underlying issue is corrected. |
| Explicit provider rate limit | `new_request_after_backoff` | The provider rejected the request. A new request may be made after the fixed minimum delay. |
| Inactive one-time payment | `resolve_payment` | Resolve authoritative order state; never retry a charge from this layer. |
| Network uncertainty, ambiguous provider failure, or metering review | `manual_review` | Do not replay until an operator reconciles the provider and local ledgers. |
| Completed or cancelled | `none` | No retry action is available. |

Unknown error codes fail closed to `manual_review`.

## Cross-site administration boundary

Both WordPress installs keep their local database, session, orders, and job
records. This batch exposes only a local policy summary. It does not aggregate
across hosts and does not invent `BDS_ACCOUNT_LINK_SECRET`. Any future
cross-site read model requires a separately reviewed, authenticated,
least-privilege protocol after both local control planes pass hosted staging.

## Verification required before deployment

1. Static contract checks for every disposition and fail-closed default.
2. PHP syntax and complete repository regression.
3. Rafter code review and the reserved final remote scan on the frozen release.
4. Hosted staging with owner A/owner B isolation and each failure state.
5. Evidence that no retry response itself schedules work or consumes credits.
