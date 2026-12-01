# Release 0.68.16

## Launch repairs

- Restores the white-labeled Directory Concierge launcher for both `/tools/`
  and `/toolsets/` FormWise URLs, while keeping the assistant closed until the
  visitor opens it.
- Removes the WooCommerce analytics bundle from replacement templates so it no
  longer throws `jQuery is not defined` on the public Directory pages.
- Moves approximate IP-based location lookup behind a same-origin endpoint.
  Browser JavaScript receives only city, region, and country; it never receives
  or sends the raw address to a third-party endpoint.
- Supports common reverse-proxy client headers for display-only location
  selection. They are not used for authentication, authorization, billing, or
  entitlements.
- Repairs the active category page heading so the rendered page has one visible
  primary heading.
- Pairs with the 2026-12-01 cache compatibility hotfix so the current homepage,
  category index, and location index can use the existing anonymous disk cache.

## Verification

- PHP and JavaScript syntax: pass.
- Homepage, navigation, and ticketing contract suites: pass.
- 144 safe internal destinations: 144 passed, 0 failed.
- Responsive public audit: no horizontal overflow, broken visible images,
  public FormWise branding, or Social gift-card leakage on sampled pages.
- Paid fulfillment staging acceptance: complete; unpaid creates zero tasks,
  confirmed payment creates one, and duplicate notifications remain one.
- Final Rafter result is recorded in `SECURITY-REVIEW-0.68.16.md`.
