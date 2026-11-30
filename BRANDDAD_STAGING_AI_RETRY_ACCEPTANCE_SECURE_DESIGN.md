# Staging AI Retry Acceptance Secure Design

## Purpose

Provide one exact-host, one-time, boolean-only proof of the staged AI retry
policy without calling FormWise, reserving credits, creating an order, charging a
payment method, sending a message, or changing production.

## Environment and invocation

- Runs only when the configured WordPress `home_url()` host is exactly
  `staging-branddad-social.stackstaging.com`.
- Runs once after dependencies are loaded and writes a versioned report option.
- Uses a stale-safe option lock to prevent concurrent fixture creation.
- The report route is registered only on the exact staging host and accepts no
  parameters.

## Identity and fixtures

- Reuses only the two existing non-administrator staging subscribers whose
  `_bds_staging_auth_fixture` markers exactly equal `a` and `b`.
- A missing marker, administrator capability, missing dependency, or preexisting
  acceptance marker fails closed before fixture creation.
- Creates only private `bds_ai_job` posts with a unique exact marker and retains
  their ids in the current invocation.
- Every deletion verifies the id, post type, private state, author, and exact
  marker. No user, order, product, subscription, option outside the acceptance
  lock/report, customer record, or production record is deleted.

## Assertions

- Owner A sees the manual-review disposition; owner B receives not found.
- An active identical fingerprint is blocked.
- An uncertain identical fingerprint is blocked for manual review.
- A definite pre-provider failure permits a later request.
- Completed work permits a later intentional request.
- The same fingerprint is isolated by customer.
- Malformed fingerprints fail closed.
- Cleanup removes every exact fixture and restores the original current user.

## Public evidence minimization

The report contains only version, completion boolean, allowlisted boolean
checks, bounded sanitized error codes, and completion time. It contains no user
id, post id, fingerprint, idempotency value, input, output, credential, order,
reservation, provider request, email, or phone.

## Release gate

The helper remains staging-only and must pass contract checks, PHP syntax, the
full repository regression, Rafter review, the reserved frozen-release scan, and
exact hosted cleanup verification before use.
