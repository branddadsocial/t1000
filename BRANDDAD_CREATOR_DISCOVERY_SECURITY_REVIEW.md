# BrandDad Creator Discovery — Security Review

Reviewed: 2026-11-29
Candidate: `deploy/003-bds-directory-creator-discovery-mu.php` `0.1.0`

## Result

No blocking local code defect remains after manual Rafter surface review and focused OWASP web/API review. Production activation is still blocked on the consolidated remote Rafter scan and hosted WordPress acceptance.

## Findings and corrections

- **Authorization:** every owner read/write/delete revalidates a published `at_biz_dir` resource and native `edit_post`; no author-ID fallback exists.
- **Privacy:** public discovery is explicit opt-in and cannot be enabled without a nonempty bounded bio and allowlisted niche. Public responses omit user/account/contact/control metadata.
- **Input handling:** bodies, bio, search, arrays, price, pagination, enums, and portfolio links are bounded. Portfolio URLs require credential-free HTTPS and are never fetched server-side.
- **Query safety:** discovery uses `WP_Query` with server-generated meta keys and allowlisted exact values. No user SQL fragments or direct SQL are present.
- **Concurrency:** the initial draft checked its optimistic revision before acquiring the lock. Review corrected this by re-reading and rechecking the revision inside the listing lock. Hard deletion now uses the same lock.
- **Metrics integrity:** creator input contains no social-count fields. The public response can consume metrics only from `bds_social_public_metrics_for_listing()`.
- **Commercial integrity:** featured state defaults false and can change only through the existing entitlement filter. This component creates no order, payment, subscription, placement, or payout record.
- **Deletion:** exact confirmation is required; profile and allowlisted filter-shadow metadata are removed.

## Remaining release gates

1. One final standard remote Rafter scan at the frozen release commit after quota reset; paid Plus is not authorized.
2. Directory staging tests for owner A/B isolation, administrator behavior, anonymous public reads, opt-in/out, stale update conflict, deletion, search/filter pagination, featured entitlement, no-cache policy at the delivery layer, and rollback.
3. Responsive/public frontend acceptance after Cursor connects the documented APIs.
