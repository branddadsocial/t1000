# BrandDad live deployment status

Date: 2026-12-03
Branch: `codex/conversion-launch-fixes-20261203-r1`
Runtime plugin: `zzz-bds-frontend-polish-mu.php` 1.1.4

## Live deployment

- Uploaded version 1.1.4 to `branddad.social/wp-content/mu-plugins`.
- Uploaded version 1.1.4 to `directory.branddad.social/wp-content/mu-plugins`.
- Social homepage verification passed: the four one-time price labels no longer inherit circular feature-icon styling, and the page has no horizontal overflow.
- The Directory mobile header patch is present in the deployed file and is designed to show the approved B mark plus the existing “BrandDad Directory” name while retaining Search, Account, and Menu space.

## Directory infrastructure blocker

- The Directory returned both Cloudflare 524 and WordPress `Error establishing a database connection` responses before WordPress could render the deployed header.
- StartHost ClientCP confirms database `bddirwp-35303439ecae` exists on `sdb-68.hosting.stackcp.net` and uses 185.48 MB of its 1 GB allowance.
- Read-only phpMyAdmin login succeeded and the WordPress tables are present.
- No database content, password, user mapping, or production customer record was changed.
- StartHost support ticket `898981000` is open requesting a check of web-node-to-MySQL connectivity, connection limits, database mapping, and database-service health.
- Do not use ClientCP's bulk **Fix Permissions** action; its diagnostic scope includes 301 files and is unrelated to the verified database connectivity path.

## Verification remaining after recovery

1. Reload the Directory homepage and confirm a normal HTTP response.
2. Verify the approved B mark and “BrandDad Directory” name at 320, 375, 390, and 430 pixels.
3. Confirm Search, Account, and Menu remain visible and clickable with no horizontal overflow.
4. Smoke-test Featured Advertising and one standard Directory page.

