# Staging AI Retry Acceptance Security Review

## Reviewed surface

- `deploy/bds-000-staging-ai-retry-acceptance-mu.php` `0.1.0`
- `tests/staging-ai-retry-acceptance-contract.mjs`
- Staging manifest, release scope, handoff, and test evidence.

## Findings and corrections

The first review found a small concurrency window in which the fixture lock was
released immediately before the one-time report was stored. The order is now
report persistence first and lock release second, with release in `finally`.

No remaining blocking local defect was found.

## Security evidence

- Exact configured staging host; no caller-controlled Host-header decision.
- One-time report and stale-safe five-minute lock.
- Reuses only exact-marker non-administrator fixture users A and B.
- Fails before fixture creation on missing dependencies, identity mismatch, or
  a preexisting exact fixture marker.
- Creates only private `bds_ai_job` posts with an exact unique marker.
- Uses server-generated HMAC fingerprints and calls only the production policy,
  gate, and owner-response functions.
- Performs no provider request, allowance reservation/commit, order/product/user
  creation, payment, subscription mutation, email, message, or publishing.
- Exact deletion revalidates id, post type, private state, owner, and marker.
- Restores the original current user and records cleanup as an explicit check.
- Public staging report contains only allowlisted booleans, bounded sanitized
  error codes, version, completion flag, and timestamp.
- Route accepts no parameters and is absent on any other configured host.

## Remaining release gate

The helper is not approved for production. The frozen commit still requires the
reserved standard Rafter scan. After that pass it may be uploaded only to the
isolated Social staging host, where the boolean report and exact cleanup must be
verified before the helper is removed.
