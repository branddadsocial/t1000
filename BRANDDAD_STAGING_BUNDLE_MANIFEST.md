# BrandDad Staging Bundle Manifest

Prepared: 2026-11-30

Exact scanned code commit: `e2b669009d546c0b602ce2814293c03e8918b8bf`

Final standard Rafter scan: `5b226d14-5416-4063-a49c-335c4a12eb22` — 0 errors; five documented false positives.

Local package directory: `C:\Users\iamtd\Documents\Codex\branddad-deployment-20261130`

These are separate staging groups, not one production release. Extract to a temporary non-executable hosting folder, verify entries, back up exact destination files, and move only the active group into the correct staging `wp-content/mu-plugins/` directory. Do not upload any staging helper to production.

## 01 — Social billing and retry

Archive: `01-social-billing-retry-staging-e2b6690.zip`

SHA-256: `214B48BE6AA0F60BAC8981DBCE5877E1D2E1367F1FD55D06923A69C1EFA496F4`

- `bds-000-staging-admin-storefront-access-mu.php`
- `bds-000-staging-ai-retry-acceptance-mu.php`
- `bds-000-staging-subscription-lifecycle-acceptance-mu.php`
- `bds-ai-execution-mu.php`
- `bds-ai-subscriptions-mu.php`
- `bds-customer-status-api-mu.php`

## 02 — Social paid fulfillment

Archive: `02-social-paid-fulfillment-staging-e2b6690.zip`

SHA-256: `CAD38C1E568E3CE2C81C1EA08E6A1ED508BABB8CDAB57EC9A3E44918D80865FD`

- `bds-000-staging-airbnb-case-acceptance-mu.php`
- `bds-000-staging-paid-fulfillment-acceptance-mu.php`
- `bds-000-staging-woo-refund-acceptance-mu.php`
- `bds-assisted-submission-services-mu.php`
- `bds-lifecycle-events-mu.php`

## 03 — Social sales assistant

Archive: `03-social-sales-assistant-staging-e2b6690.zip`

SHA-256: `E7A37FF5DDD3E50F5BA1039694433000284E5BC9059047E5D0A5964CDDE199BD`

- `bds-000-staging-sales-assistant-acceptance-mu.php`
- `bds-ai-commercial-catalog-mu.php`
- `bds-sales-assistant-api-mu.php`
- `zzzzzzzzzzzz-bds-sales-assistant-restore-mu.php`

## 04 — Directory UI and discovery

Archive: `04-directory-ui-staging-e2b6690.zip`

SHA-256: `FE6FF2E90F192637FA20ED5907EC794BB5786DA23322992BF8CB35501901CD7E`

- `007-bds-directory-section-results-router-mu.php`
- `008-bds-directory-free-rsvp-mu.php`
- `009-bds-directory-external-ticket-cta-mu.php`
- `zzzzzzzzzzzzzz-bds-directory-concierge-restore-mu.php`

## Activation discipline

1. Use bundle 01 first on isolated Social staging.
2. Prove administrator-only storefront visibility, ordinary-user denial, subscription lifecycle, AI retry disposition, scheduler health, and exact rollback.
3. Use bundle 02 only after bundle 01 evidence is clean; no real gateway charge is allowed.
4. Use bundle 03 only after the authoritative catalog and fixed FormWise configuration are present; prove origin, request-size, rate, link-stripping, checkout grounding, mobile layout, and rollback.
5. Use bundle 04 only on an isolated Directory-compatible staging host. Do not install its staging-dependent behavior on Social or mix its files into the production Social install.
6. Production upload remains file-by-file after hosted evidence and exact-file backup. Keep default-off feature constants disabled until each acceptance group passes.
