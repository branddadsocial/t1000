# BrandDad customer journey audit

Audit date: 2026-12-03. Evidence: public pages available to the crawler plus the existing repository catalog, fulfillment, account, attribution, and Directory contracts. No production records or private analytics were queried, so opportunities below are hypotheses until instrumented.

## What already works

- BrandDad Social clearly separates AI self-service, recurring services, complete packages, and the free Directory listing.
- AI Business Essentials has a real product ID, price, scope, and fulfillment contract.
- Directory browsing is available to guests; registration is optional until an account action is needed.
- Featured advertising requires a claimed/published listing before activation, which prevents buying an unusable placement.
- The account hub distinguishes Social billing/orders from Directory listings.
- The 98-product audit maps every public product to one of 19 fulfillment contracts.

## Highest-value measurable gaps

1. **Trial wording is inconsistent.** Current public results use both “7 Days free trial” and “card-required seven-day trial” language across project requirements. Cursor should choose one verified checkout truth and use it everywhere. Measure product-page-to-checkout rate, checkout completion, trial activation, and trial-to-paid conversion.
2. **The Services page is long and repeats offers.** It exposes many plans, proposed bundles, specialty services, and repeated CTA rows. Keep the catalog available but give each visitor one primary recommendation plus at most two alternatives. Measure recommendation click-through and completed purchase by recommended product.
3. **Product maturity is mixed.** Some live-priced complete packages are described as proposed or contain unverified allowances. The recommendation engine must exclude them until runtime fulfillment readiness is true. Measure held recommendations and the reason.
4. **Directory registration is heavier than browsing.** The observed registration interface asks for name, website, bio, role, terms, location, and optional WhatsApp verification. Defer nonessential profile fields until after account creation while retaining required consent. Measure registration start/completion and field-level abandonment without recording private field values.
5. **Featured advertising has two paths.** Subscribe and request/quote are both visible. Preserve both only when state explains why: eligible listing → checkout; missing/unclaimed listing → claim/create; checkout unavailable → request. Measure state-to-completion, not raw clicks.
6. **Old Directory shop results can surface unrelated catalog items.** Keep public Directory discovery focused on listings, memberships, events, and Featured. Treat stale shop visibility as a Cursor-owned presentation issue; do not build another store.
7. **Cross-site identity remains local.** Same email is the current account story, but it is not identity proof. Attribution should remain site-local until the existing fail-closed bridge is configured and verified.

## Customer-specific pathways

| Persona | First useful action | Next verified value | Paid path only when eligible |
|---|---|---|---|
| Local restaurant | Browse or claim Directory listing | Complete hours, menu/service facts, location | AI Local SEO or Business Essentials |
| Small business | Read relevant guide or run assessment | Use an included/free result | Lowest-priced verified recurring fit |
| Influencer/creator | Create creator profile | Review Partnero terms and link tools | Existing affiliate enrollment or relevant promotion |
| Event organizer | Publish a complete event | Appear in city/date discovery | Featured event/listing opportunity if available |
| Free member | Complete listing/profile | Use available member benefit | Upgrade only for a documented gap |
| Existing customer | Finish onboarding and first task | Receive verified value report | Add-on only after included allowances are used/relevant |

## Instrumentation required before conclusions

Use the event taxonomy in `revenue-engine.v1.json`. Record impressions/exposures separately from clicks, registrations, trials, purchases, renewals, refunds, cancellations, and fulfillment costs. Financial events must originate from verified adapters. Use deterministic dedupe keys, first/last touch windows, consent, and opaque subjects. Never infer a sale from a click, WhatsApp open, or generated draft.
