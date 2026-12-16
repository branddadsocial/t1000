# BrandDad V5 handoff

Updated: 15 Dec 2026 (America/Cancun). No secrets. No live deploy.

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

Primary visual reference: **Directory white/blue Experience + Hub**, because look-lock and Hub already lock the family.

| Token | Value | Source |
|---|---|---|
| Primary | `#0668d8` | `deploy/cursor/000-bds-directory-look-lock-mu.php` (git 0.1.46), live 0.1.49; Hub `bds-customer-surfaces-mu.php`; nav-fix; form-contrast |
| Ink | `#0b172a` Hub / `#10243a` Directory | Hub CSS; look-lock body color |
| Muted | `#526070` | Hub disabled + Social launch `--muted` |
| Line | `#dbe5ef` | Hub section border; Social `--line` |
| Soft | `#f4f8fc` / `#e8eef5` | Social `--soft`; Hub disabled fill |
| Hero navy | `#071a33` | Social launch pages `.bdai-hero` |
| Type | Arial, Helvetica, sans-serif | Social launch `font-family:Arial,sans-serif` |
| Buttons | min-height 44–48px, radius 10px, weight 800, white on `#0668d8` | Hub + launch |
| Cards | 18px radius, 1px `#dbe5ef` | launch `.bdai-card` |
| Header | sticky white, 72px, `#e2e8f0` border | nav-fix `#site-header` |

This PR **does not** use `#0878ed` (git launch 0.5.3) as the family primary. Directory/Hub `#0668d8` is the locked Experience color. Live Social was not restyled.

Shared files in this PR:

- `deploy/v5-storefronts/family.css`
- `deploy/v5-storefronts/family.js`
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
| `/` `/hosting/` HostTech | HostTech | Starter/Growth/Business/Pro monthly `$9.99/$14.99/$19.99/$29.99` | Monthly **observed live** on hosttech.net. Yearly pending catalog. Staging cart does not charge. |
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

## Still git-only vs live

| Item | State |
|---|---|
| This V5 storefront | Git-only. Not on live Co/HostTech. |
| PR 9 Co login host | Git-only. Live `.co` login still leaves for Directory (StartHost package blocker). |
| Social homepage | Live, unchanged. |
| Directory Experience | Live, unchanged. Headless Chrome from this VM hit Cloudflare challenge; WebFetch still returned the current Experience copy. |
| HostTech live shop | Unchanged. Monthly prices reused as observed. |
| Co live public model | Still logos from $19 / sites from $199. Replaced only in this staging overlay. |
