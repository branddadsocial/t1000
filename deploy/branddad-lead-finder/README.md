# BrandDad Lead Finder 1.0.0

Worldwide discovery, qualification, and sales-intelligence APIs inside existing BrandDad Intelligence. Inspired by Getlead lifetime, implemented without buying APIs or sending production outreach.

## Reuse

- Intelligence adapter live on Social and Directory (`bds-intelligence/v1` returns 401 anonymous).
- Editorial HMAC/Basic connections stay as they are. This package uses a **dedicated** `BDS_LEAD_FINDER_HMAC`.
- Live catalog: Woo products or `bds_svc_catalog()`. AI Business Essentials live PDP is 7-day trial then $29.99/month.
- Directory listings (`at_biz_dir`, `_website`, `_whatsapp`, `_bds_claimed_by`).
- SendFox connector option `branddad_sendfox_settings` (Directory news/opt-in only).
- DMChamp exists as an account; WhatsApp was not connected in the operator log. Do not invent a key.
- OpenAI stay halted (PR 6). AI qualify is off unless spend-guard `may_run` and `BDS_LEAD_FINDER_AI_ENABLED`.

## Do not

- Restore abandoned Make lead webhooks.
- Overwrite catalog 0.4.0, launch 0.5.26, featured 0.2.54, look-lock 0.1.49, menu chrome 1.0.21, revenue 0.2.60, jap 0.3.2-hard.
- Mix SendFox with Social follow-up. Gift cards stay Directory.
- Type passwords or buy APIs.

## Deploy (File Manager, later)

Copy `lead-finder-core.php` and `bds-lead-finder-mu.php` into both `wp-content/mu-plugins/` folders. Set `BDS_LEAD_FINDER_HMAC` in wp-config (>= 32 chars). Leave outreach flags unset.

## Tests

```
php deploy/branddad-lead-finder/tests/run.php
```
