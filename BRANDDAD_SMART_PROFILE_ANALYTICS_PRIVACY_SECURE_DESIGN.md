# Smart Profile analytics privacy secure design

Date: 2026-11-29

Baseline: OWASP ASVS L2 and the Rafter surface-driven design gate.

## Bounded objective

Add two owner tools to the existing Directory Smart Profile panel:

1. Export the selected listing's existing 24-month aggregate profile-view, link-tap, and per-link-index counts as CSV.
2. Delete only that selected listing's aggregate Smart Profile analytics after an explicit confirmation.

This work does not delete the Directorist listing, profile slug, links, theme, vCard, Partnero attribution, customer account, order, subscription, or audit history. It adds no cross-platform analytics and does not represent counts as unique people, customers, leads, or revenue.

## Trust boundaries and authorization

`[authenticated Directory owner/admin] -> [WordPress admin-post + per-listing nonce] -> [edit_post capability on exact Directorist listing] -> [one allowlisted post-meta key] -> [CSV response or exact-key deletion]`

- Both actions are POST-only and body-limited.
- The listing id is integer-normalized, then checked through the existing `bds_smart_profile_can_manage()` capability boundary.
- Each action has its own nonce tied to the exact listing id.
- Deletion additionally requires the exact confirmation value `delete_metrics`.
- Cross-owner or wrong-post-type access returns the same 404-style response.
- No anonymous handler, REST route, bulk id list, wildcard metadata operation, or browser-supplied meta key is introduced.

## Data and output

- The source is `_bds_smart_profile_metrics_v1` on the authorized listing.
- Export re-normalizes month keys to `YYYY-MM`, scalar counts to nonnegative integers, link indexes to `0..4`, sorts months, and emits at most 24 rows.
- CSV contains month, observed profile views, observed link taps, and link 1–5 tap counts. It contains no IP, user agent, email, phone, name, address, URL, referrer, cookie, nonce, user id, listing id, or audit hash.
- The response uses a fixed sanitized filename, `text/csv`, no-sniff, no-cache, and attachment headers.
- Deletion removes only the exact aggregate meta key and writes a bounded content-free audit action. The audit value is a constant purpose label, not the deleted counts.

## STRIDE and abuse cases

- **Spoofing/elevation:** WordPress session, per-action nonce, exact `edit_post` capability, and Directorist post type are all required.
- **Tampering:** callers cannot select a meta key, another owner's listing, output fields, or delete scope.
- **Repudiation:** successful export/deletion records the existing bounded audit event without metric values.
- **Information disclosure:** CSV is owner-only, aggregate-only, and contains no customer/contact/client fingerprint data.
- **Denial/resource use:** fixed POST size, one listing, one meta read, at most 24 rows, and no queue/provider/network call.
- **Abuse twin — forged listing id:** capability check fails indistinguishably from absence.
- **Abuse twin — CSRF:** per-listing action nonce fails before data access.
- **Abuse twin — accidental deletion:** wrong/missing exact confirmation performs no deletion.
- **Abuse twin — broad delete:** the code has no dynamic key, query, loop, listing delete, user delete, or order delete primitive.

## Residual gates

- Local tests must prove POST-only, nonce/capability use, bounded normalized CSV, wrong confirmation no-op, exact-key deletion, and preservation of profile configuration.
- The exact final revision requires the standard Rafter scan and staging owner-A/owner-B/admin/mobile acceptance before production deployment.
- Paid Rafter Plus is not authorized.
