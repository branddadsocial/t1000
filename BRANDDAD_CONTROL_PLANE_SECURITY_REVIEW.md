# BrandDad Local Control Plane — Security Review

Reviewed: 2026-11-29

## Result

No blocking local code defect remains after manual Rafter surface review and focused OWASP web/API review. Production activation remains blocked on the consolidated remote Rafter scan and hosted acceptance on both WordPress installations.

## Review evidence

- **Access control:** the only route requires an authenticated WordPress session and `manage_options`. No public status or mutation path exists.
- **CSRF/session:** writes use WordPress REST cookie authentication/nonce enforcement and cannot be reached through an unauthenticated admin-post fallback.
- **Input handling:** body bytes are capped at 8 KB; revision is a positive integer; capability names are fixed; values must be actual JSON booleans.
- **Concurrency:** option writes use a stale-safe lock and recheck the optimistic revision after the lock is acquired.
- **Fail-closed behavior:** unknown capabilities deny; pause filters can only turn an already enabled feature off. They cannot enable a feature or supply credentials/consent/entitlements.
- **Data minimization:** status includes host, environment label, versions, readiness booleans, and bounded aggregate job counts. It returns no secret value, customer record, order, job input/output, token, or provider body.
- **Audit:** private audit events are fixed-shape and bounded to 50. They contain only capability, paused state, UTC timestamp, and administrator user ID.
- **Cross-site isolation:** the component performs no network request and stores state only in the local WordPress installation.
- **AI execution:** new AI job creation checks the pause gate before entitlement reservation or job creation. Accepted jobs continue normally so a pause does not strand a paid reservation.
- **Retry safety:** no generic retry endpoint exists. This deliberately avoids duplicate payment/provider/message/post effects until each subsystem has an idempotent retry contract.

## Remaining acceptance

1. Run the one final standard Rafter scan at the frozen release commit after quota reset; paid Plus is not authorized.
2. On both Social and Directory staging, test administrator and ordinary-user access, missing/invalid nonce, oversized/invalid input, stale revision, simultaneous updates, every pause/resume transition, AI reservation non-creation while paused, aggregate accuracy, and rollback.
3. Connect a Cursor-owned administration view only after those tests. Do not merge the two WordPress databases or invent a cross-site secret.
