# BrandDad V5 handoff

Updated: 15 Dec 2026 (America/Cancun). Overlay 0.1.4 leftover HostTech theme nav hide. Prices unchanged from 0.1.3. No secrets. Overlay does not charge.

## Branch / commit

- Repo: branddadsocial/t1000
- Branch: `cursor/v5-co-hosttech-storefronts-dbbe`
- First PR: opened from this branch (Co + HostTech staging storefronts)
- Baseline: `main` (workflow + README only). Feature work lives on this branch, same pattern as PR 9.

## Ownership

| Surface | Owner | Notes |
|---|---|---|
| Co/HostTech frontend, tokens, assets, metadata | Cursor (this PR) | Staging/noindex. Does not reskin Social/Directory. |
| Catalog, entitlements, Woo checkout, provisioning, registrar, Hub auth | Codex / existing MUs | Do not invent contracts. Hold unverified SKUs. |
| Live Social/Directory | Do not change for consistency | look-lock 0.1.49, launch 0.5.26, catalog 0.4.0, featured 0.2.54, menu chrome 1.0.21, revenue 0.2.60, jap 0.3.2-hard stay locked. |

## UI reference / token / component paths

Shared **quality** (not a 1:1 Social/Directory clone): Arial, 44–52px controls, Hub chrome, 72px header. Layout is brand-specific as of 0.1.2 — not one navy rounded-hero with swapped logos.

| | Co | HostTech | Social (live, untouched) | Directory (live, untouched) |
|---|---|---|---|---|
| Hero | Full-bleed `#001C44` studio, 10px `#1D8DFE` rail, giant B-mark, 86px type | Light `#f3f7ff` split + `#1E6BFF`→`#3B9EFF` price panel, 46px type | Navy rounded launch `#071a33` | White/blue Experience `#0668d8` |
| Buttons | 4px square, `#001C44` fill | Pill + gradient `#1E6BFF` | Launch navy / `#0878ed` (live) | `#0668d8` |
| Hub | `#0668d8` | `#0668d8` | `#0668d8` | `#0668d8` |

Each storefront’s accent still comes from its live logo.

| Token | Co | HostTech | Source |
|---|---|---|---|
| Accent | `#1D8DFE` | `#1E6BFF` | Co B-mark light; HostTech SVG gradient start |
| Accent 2 | — | `#3B9EFF` | HostTech SVG gradient end / kicker |
| Hero / deep | `#001C44` | `#0A2540` | Co B-mark dark; HostTech word `#0A2540` |
| Solid buttons | `#001C44` (white 16.8:1) | `#1E6BFF` (white 4.56:1) | Co bright `#1D8DFE` fails AA for white text (3.34:1) |
| Hub buttons | `#0668d8` both | `#0668d8` both | Shared Hub, not storefront identity |
| Ink / muted / line / type | `#0b172a` / `#526070` / `#dbe5ef` / Arial | same | Family quality |

Logos in `deploy/v5-storefronts/logos/`. Live sources: `branddad.co` B-mark PNG (`#1D8DFE` / `#001C44`); `https://hosttech.net/wp-content/uploads/hosttech-brand/hosttech-logo.svg`.

This PR **does not** use Directory `#0668d8` or Social `#071a33` / `#0878ed` as Co/HostTech identity. Hub stays `#0668d8`. Live Social/Directory were not restyled.

Shared files in this PR:

- `deploy/v5-storefronts/family.css`
- `deploy/v5-storefronts/family.js`
- `deploy/v5-storefronts/logos/co-lockup.svg`
- `deploy/v5-storefronts/logos/hosttech-logo.svg`
- `deploy/bds-v5-storefront-lib.php`
- `deploy/bds-v5-co-storefront-mu.php`
- `deploy/bds-v5-hosttech-storefront-mu.php`

Hub markup reuses `.bds-hub` rules copied from `deploy/cursor/bds-customer-surfaces-mu.php` (branch `cursor/openai-cost-cut-fbe6`).

## Existing Co/HostTech source blocker

PHP theme/backend for live Co and HostTech is **not** in this repo on `main`.

`origin/cursor/save-branddad-depository-0105` only has Rosenburg v4.1 **CSS + screenshot snapshots**:

- `wp-content/themes/rosenburg-v41/branddad.co/{style.css,brandfini.css,screenshot.png}`
- `wp-content/themes/rosenburg-v41/hosttech.net/{style.css,hostfini.css,screenshot.png}`

Do not push those snapshots over live themes. This PR is an MU overlay plus sibling HTML, fail-closed until staging host or `BDS_V5_STOREFRONT_STAGING === true`.

## Route-to-SKU map

| Route | Brand | SKU / action | Readiness |
|---|---|---|---|
| `/` Co | Co | Selector | Staging HTML. No charge. |
| `/websites/`, `/website-pricing/`, `/get-started/` | Co | Hosted basic `$0` design + HostTech hosting | Quote/brief only. `$0` design not live-verified. Hosting monthly from live HostTech. |
| `/custom-development/` | Co | Standalone / Shopify / Woo | Quote only. Old `$199/$399/$699` not offered. |
| `/online-businesses/*` | Co | Niche 15/30/90 article SKUs | Held. Proposed prices not checkout. |
| `/cart/` Co | Co | Order review | Empty. No Complete Order. |
| `/account/` Co | All | Hub | Staging empty states. |
| `/` `/hosting/` HostTech | HostTech | Starter/Growth/Business/Pro | **Monthly live Woo product pages** `$9.99/$14.99/$19.99/$29.99`. **Yearly V5 owner-stated** `$99/$149/$199/$299` (not listed on those product pages). Overlay does not charge. |
| `/domains/` | HostTech | Registrar | Honest “couldn’t check” until adapter. No fake RDAP. |
| `/migration/` | HostTech | Migration | Review form. Not claimed free. |

`bds_ai_commercial_checkout_url()` remains the rule for any future purchase link. This PR does not call it with unverified slugs.

## Auth / billing / readiness

- Render only on `branddad.co` / `hosttech.net` / `staging.branddad.co` / `staging.hosttech.net`.
- Social, Directory, `go.branddad.social`, `staging.branddad.social`: hard no-op.
- Live Co/HostTech without `BDS_V5_STOREFRONT_STAGING`: no-op (does not clobber live Rosenburg/Woo pages).
- Always `X-Robots-Tag: noindex, nofollow` unless `BDS_V5_STOREFRONT_INDEX === true`.
- Skips `wp-login.php`, admin, ajax, cron, REST.
- Co login host remains PR 9 (`deploy/bds-co-login-host-mu.php`). Still git-only vs live until File Manager on the `.co` package.
- No passwords, no live charge, no domain buy, no Make 5078294/5078295/5083537/5083538/1717130.

## Cross-promo

Off. Co footer has no Social/Directory/HostTech public links. HostTech has no “Need a Website?” panel. Do not send Social/Directory traffic here.

## Tests

```
node tests/v5-storefront-contract.mjs
```

## Rollback

Delete the three PHP files and the `deploy/v5-storefronts/` folder from `wp-content/mu-plugins/` (or never drop them). Live sites unchanged if the staging constant was never set.

## Git vs live (15 Dec 2026, America/Cancun)

| Item | State |
|---|---|
| Overlay 0.1.2 | Already on live HostTech `/` and `/shopping/` (BrandDadSocial1). Yearly still **Pending catalog**. |
| Overlay 0.1.3 | Monthly live Woo + V5 owner-stated yearly. Overlay does not charge. |
| Overlay 0.1.4 (this commit) | Same prices as 0.1.3. Hides leftover HostTech theme nav (`#htSiteNav` / `nav.ht-site-nav`) so git matches the live FM CSS/JS hide. This VM does not File Manager. |
| Woo product pages | Starter $9.99, Growth $14.99, Business $19.99, Pro $29.99 **/ mo only**. No yearly dollar on those pages. |
| Social homepage | Live, unchanged. |
| Directory Experience | Live, unchanged. |
| Co live public model | Still logos / $199 sites on un-overlaid Co product URLs. Overlay `$0` design is not checkout. |
