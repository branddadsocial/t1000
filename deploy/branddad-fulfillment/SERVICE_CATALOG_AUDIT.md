# BrandDad Social Service Catalog Fulfillment Audit

Audit date: 2026-12-03

Public source: WooCommerce Store API

Coverage: 98 of 98 public products mapped to one fulfillment contract

This is an engineering fulfillment audit, not customer-facing copy and not authorization to change a product. WooCommerce remains authoritative at execution time.

## Findings requiring reconciliation

1. **Duplicate Website Improvement products:** IDs 53645 and 53082 have the same public name and $19.99 price but different URLs. Keep both untouched until Cursor confirms the intended canonical buy path and legacy-order obligations.
2. **IMDb price/copy mismatch:** product 50083 has a $400.00 Store API price while its public description references packages starting at $477.99 and $597.99. Hold new automated fulfillment/checkout changes until the authoritative sell price and package are reconciled.
3. **Incomplete management definitions:** products 53785–53788 expose only minimal public descriptions. Do not infer allowances; exact plan contracts and human capacity must be approved before customer execution.
4. **Zero-price products are quote-first:** 53644, 53643, 53642, and 53641 must never be provisioned as free merely because the Store API price is zero.
5. **SEO link/campaign risk:** Money Robot can assist authorized delivery, but every target and method needs a quality/search-policy review. No automatic spam campaign and no ranking guarantee.
6. **Restricted LinkedIn:** product 53790 may produce offline drafts only until the confirmed restriction and official authorization are cleared.

## Automation classification

- **Automated but reviewed:** AI Business Essentials, recurring AI workspaces, and one-time AI writing/analysis deliverables. Customer execution stays disabled until entitlements, metering, cost controls, and staging tests pass.
- **Automated with authorized connection:** sales assistants, complete management, and ads. These require customer connection, consent/approval, provider permissions, and usage caps.
- **Provider-assisted:** audience/social growth, SEO campaigns/link packs, press distribution, and Spotify promotion. AI can intake, validate, prepare, monitor, and report; provider completion must be verified.
- **Human creative/submission:** music, consulting/business fixes, IMDb profile creation, and billboard inventory. AI assists; a person owns eligibility, rights, submission, vendor coordination, or final quality.
- **Quote-first/restricted:** zero-price assessments/custom work and LinkedIn while restricted.

## Complete product coverage

### AI Business Essentials — 1 product

- 53760 — AI Business Essentials — USD 29.99 — `business_essentials`

### Recurring AI self-service — 6 products

- 53757 — AI Social Growth — USD 29.99 — `ai_recurring_self_service`
- 53756 — AI Lead Assistant — USD 19.99 — `ai_recurring_self_service`
- 53755 — AI Local SEO — USD 19.99 — `ai_recurring_self_service`
- 53593 — BrandDad AI — Pro — USD 49.99 — `ai_recurring_self_service`
- 53592 — BrandDad AI — Growth — USD 29.99 — `ai_recurring_self_service`
- 53591 — BrandDad AI — Starter — USD 14.99 — `ai_recurring_self_service`

### One-time AI deliverables — 6 products

- 53798 — AI Billboard Creative Pack — USD 49.99 — `one_time_ai_deliverable`
- 53797 — AI Press Release Pack — USD 39.99 — `one_time_ai_deliverable`
- 53796 — AI IMDb Submission Pack — USD 29.99 — `one_time_ai_deliverable`
- 53645 — AI Website Improvement Plan — USD 19.99 — `one_time_ai_deliverable`
- 53640 — BrandDad AI Review Dispute Assistant — USD 9.99 — `one_time_ai_deliverable`
- 53082 — AI Website Improvement Plan — USD 19.99 — `one_time_ai_deliverable`

### Quote-first AI assessments — 4 products

- 53644 — BrandDad AI Instagram Domain Recovery Assessment — USD 0.00 — `quote_first_ai`
- 53643 — BrandDad AI Reputation Manager — USD 0.00 — `quote_first_ai`
- 53642 — BrandDad AI SEO Growth Suite — USD 0.00 — `quote_first_ai`
- 53641 — BrandDad Social Media Growth Studio — USD 0.00 — `quote_first_ai`

### AI sales assistants — 2 products

- 53595 — BrandDad AI Sales Assistant — Plus — USD 79.00 — `sales_assistant`
- 53594 — BrandDad AI Sales Assistant — Basic — USD 39.00 — `sales_assistant`

### Custom automation — 1 product

- 53596 — BrandDad Custom Business Automation — USD 149.00 — `custom_automation`

### Complete AI management — 4 products

- 53788 — Done-for-You AI Management — USD 399.00 — `complete_ai_management`
- 53787 — Complete AI Pro — USD 249.99 — `complete_ai_management`
- 53786 — Complete AI Growth — USD 149.99 — `complete_ai_management`
- 53785 — Complete AI Starter — USD 79.99 — `complete_ai_management`

### Audience visibility and growth add-ons — 11 products

- 53809 — Optional worldwide audience visibility — USD 99.00 — `audience_visibility_growth`
- 53808 — Optional US audience visibility — USD 79.00 — `audience_visibility_growth`
- 53807 — Complete Management + Pro Engagement — USD 599.00 — `audience_visibility_growth`
- 53806 — Complete Management + Growth Engagement — USD 499.00 — `audience_visibility_growth`
- 53805 — Complete Management + Starter Engagement — USD 449.00 — `audience_visibility_growth`
- 53804 — Complete Management + Worldwide Growth — Pro — USD 628.00 — `audience_visibility_growth`
- 53803 — Complete Management + Worldwide Growth — USD 548.00 — `audience_visibility_growth`
- 53802 — Complete Management + Worldwide Growth — Starter — USD 498.00 — `audience_visibility_growth`
- 53801 — Complete Management + US Growth — Pro — USD 628.00 — `audience_visibility_growth`
- 53800 — Complete Management + US Growth — USD 548.00 — `audience_visibility_growth`
- 53799 — Complete Management + US Growth — Starter — USD 478.00 — `audience_visibility_growth`

### LinkedIn growth (restricted) — 1 product

- 53790 — AI LinkedIn Growth — USD 29.99 — `linkedin_growth_restricted`

### BrandDad Music commissions — 6 products

- 53795 — BrandDad Music — 12-Song Album — USD 799.00 — `music_commission`
- 53794 — BrandDad Music — 6-Song Album — USD 449.00 — `music_commission`
- 53793 — BrandDad Music — 3-Song EP — USD 249.00 — `music_commission`
- 53792 — BrandDad Music — Premium Single + Artwork — USD 129.00 — `music_commission`
- 53791 — BrandDad Music — Original Single — USD 79.00 — `music_commission`
- 53789 — BrandDad Music — Monthly Partnership — USD 199.00 — `music_commission`

### SEO campaigns — 5 products

- 53531 — SEO Scale Campaign — USD 2159.99 — `seo_provider_campaign`
- 53530 — SEO Authority Campaign — USD 1079.99 — `seo_provider_campaign`
- 53529 — SEO Pro Campaign — USD 539.99 — `seo_provider_campaign`
- 53528 — SEO Growth Campaign — USD 215.99 — `seo_provider_campaign`
- 53527 — SEO Starter Campaign — USD 107.99 — `seo_provider_campaign`

### SEO link packs — 27 products

- 53569 — Exploit Links Pack (10k) — USD 6.99 — `seo_link_pack`
- 53568 — .EDU Backlinks Pack (1k) — USD 7.99 — `seo_link_pack`
- 53567 — URL Shortener Links (15k pack) — USD 9.99 — `seo_link_pack`
- 53566 — Comment Links Pack (5k) — USD 9.99 — `seo_link_pack`
- 53565 — Wiki Article Links (10k pack) — USD 13.99 — `seo_link_pack`
- 53564 — Wiki Links Pack (10k) — USD 9.99 — `seo_link_pack`
- 53563 — Forum Profile Links (15k pack) — USD 9.99 — `seo_link_pack`
- 53562 — Social Profile Links (15k pack) — USD 9.99 — `seo_link_pack`
- 53561 — Profile Links Pack (15k) — USD 9.99 — `seo_link_pack`
- 53560 — Article Directory Links (5k pack) — USD 9.99 — `seo_link_pack`
- 53559 — Do-Follow Mix Links (5k pack) — USD 9.99 — `seo_link_pack`
- 53558 — Mix Platform Links (10k pack) — USD 9.99 — `seo_link_pack`
- 53557 — Full Monty V4 — USD 2.99 — `seo_link_pack`
- 53556 — Full Monty 2014 — USD 2.99 — `seo_link_pack`
- 53555 — Full Monty 2015 — USD 2.99 — `seo_link_pack`
- 53554 — Full Monty TNG — USD 3.99 — `seo_link_pack`
- 53553 — Full Monty V5 — USD 5.99 — `seo_link_pack`
- 53552 — Full Monty 2020 — USD 8.99 — `seo_link_pack`
- 53551 — Full Monty Premium (FM+) — USD 9.99 — `seo_link_pack`
- 53550 — DA 30+ Do-Follow Pack — USD 20.99 — `seo_link_pack`
- 53549 — DA 30+ Links Pack — USD 14.99 — `seo_link_pack`
- 53548 — DA 50+ Do-Follow Pack — USD 20.99 — `seo_link_pack`
- 53547 — DA 50+ Links Pack — USD 15.99 — `seo_link_pack`
- 53546 — DA 70+ Authority Links — USD 9.99 — `seo_link_pack`
- 53545 — Web 2.0 Blogs (Dedicated Accounts) — USD 13.99 — `seo_link_pack`
- 53544 — Web 2.0 Blogs (Shared) — USD 6.99 — `seo_link_pack`
- 53543 — Web 2.0 Blogs Premium — USD 26.99 — `seo_link_pack`

### Press release distribution — 6 products

- 53570 — Press Release — Classic Premium News — USD 258.99 — `press_release_distribution`
- 53535 — Press Release Distribution — Research & Write — USD 431.99 — `press_release_distribution`
- 53534 — Press Release Distribution — We Write It — USD 323.99 — `press_release_distribution`
- 53533 — Press Release Distribution — You Write It — USD 258.99 — `press_release_distribution`
- 53532 — Press Release Distribution — Recommended — USD 776.99 — `press_release_distribution`
- 49746 — Press Release Distribution — USD 239.99 — `press_release_distribution`

### Spotify campaigns — 4 products

- 53542 — Spotify Promotion Campaign – 500k Estimated — USD 2148.99 — `spotify_campaign`
- 53541 — Spotify Promotion Campaign – 300k Estimated — USD 1349.99 — `spotify_campaign`
- 53540 — Spotify Promotion Campaign – 150k Estimated — USD 701.99 — `spotify_campaign`
- 53539 — Spotify Promotion Campaign – 50k Estimated — USD 269.99 — `spotify_campaign`

### Business fixes and consulting — 2 products

- 53499 — BrandDad Complete Business Fix — USD 499.00 — `business_fix_consulting`
- 53305 — Business Growth Consultation (60 min) — USD 149.00 — `business_fix_consulting`

### AI ads management — 5 products

- 53098 — AI Ads – Extra Spend Tier – Monthly — USD 99.00 — `ads_management`
- 53097 — AI Ads Scale – Monthly — USD 499.00 — `ads_management`
- 53096 — AI Ads Growth – Monthly — USD 299.00 — `ads_management`
- 53095 — AI Ads Starter – Monthly — USD 149.00 — `ads_management`
- 53094 — AI Ads Setup — USD 99.00 — `ads_management`

### Social growth provider services — 5 products

- 51413 — Telegram Growth & Engagement System — USD 99.00 — `social_growth_provider`
- 51336 — Facebook Growth & Visibility Campaigns — USD 149.00 — `social_growth_provider`
- 51313 — Instagram Viral Growth + Discovery System™ — USD 299.00 — `social_growth_provider`
- 50066 — Instagram Story Boost — USD 2.50 — `social_growth_provider`
- 50002 — Real Influencer Engagements — USD 5.00 — `social_growth_provider`

### IMDb human submission — 1 product

- 50083 — IMDb Profile Creation — USD 400.00 — `imdb_human_submission`

### Billboard inventory — 1 product

- 49750 — Times Square Billboard Video Ads — USD 497.99 — `billboard_inventory`

## Delivery rule

A paid order does not by itself prove successful fulfillment. The production adapter must validate the exact product contract, create one idempotent customer job, reserve its allowance/cost, perform the approved workflow, validate and store the result, then commit usage and mark delivery. Unpaid, refunded, disputed, duplicate, ambiguous, or unmapped orders create no fulfillment job.
