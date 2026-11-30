# BrandDad integration audit

## Existing Partnero bridge preserved

- Reused system: `bds-partnero-ref-bridge-mu.php` version 1.2.1.
- Matching reviewed source hashes were found in the prior SEO/store and Rafter worktrees: `9C1BA3C8E3D42F432ADDD9B56398733E7AE10FB7C0145DA577740B46D9D23CE9`.
- Existing deployment evidence records the bridge on Directory, Social, BrandDad.co, and HostTech, with live HTML markers/ref propagation verified at the time of that deployment.
- This bridge preserves referral attribution only. Current official API/event capabilities are now documented, but the bridge does not prove BrandDad's actual Partnero program configuration, API authentication, commission creation, recurring conversion events, refund/cancellation adjustments, or payout terms. Those lifecycle items remain blocked pending authenticated account evidence and safe staging tests.
- Decision: preserve the existing bridge; do not create a duplicate referral-cookie system.

## Provider cost accounting

- Added a private, append-only verified-cost ledger and admin-only contribution aggregate.
- No provider cost is fabricated from customer credits. Adapters must supply a provider/processor-reported, invoice-reconciled, or contract-unit-reconciled amount.
- Until adapters are connected and invoices reconciled, the API reports incomplete coverage rather than claiming profit.

Updated: 2026-11-28

## FormWise published-contract verification — 2026-11-19

- Read-only workspace inspection reconfirmed the BrandDad Social organization, owner role, published AI Studio App, published execution Flows, restricted portals, and seven commercial tier plans.
- The six FormWise assets used by `bds-ai-execution-mu.php` match the published UUIDs: Copy and Reviews, SEO Action Planner, Website Improvement Planner, Directory Listing Studio, LinkedIn Profile Analyzer, and BrandDad AI Studio.
- Every WordPress allowlisted Flow question key, required flag, and enum option matches the current published FormWise schema. The app request remains a single validated `message`.
- The WordPress seven-day trial remains intentionally separate from FormWise plan billing: FormWise's Business Essentials plan has no provider-side trial, while WordPress enforces the bounded 25-credit trial ledger and expiration.
- Added `tests/formwise-published-contract.mjs` to fail if a referenced UUID, question key, enum value, endpoint shape, payload shape, or server-side bearer-auth contract drifts.
- No FormWise Agent, Flow, App, plan, group, portal, or end-user was changed. No credit-consuming execution was run during this read-only verification.

| System | Verified state | Status |
|---|---|---|
| GitHub | One repo `branddadsocial/t1000`; Cursor and Codex branches/worktrees identified | Operational, dirty worktrees preserved |
| Hosting | Separate WordPress roots on StackCP/StartHost; prior File Manager deploy; SSH currently unreliable | Deployment blocker |
| WordPress | Social and Directory separate installs; existing cookie identity on each | Operational, cross-site link staged |
| WooCommerce | Live products/orders preserved | Operational |
| Subscriptions for WooCommerce | Version previously verified; lifecycle hooks and metadata audited | Bridge implemented; E2E acceptance required |
| Stripe | Live checkout observed previously; card data remains with gateway | No account changes made; safe E2E required |
| WP Swings trial | Official installed-plugin source confirms `wps_schedule_start`, `wps_susbcription_trial_end`, `wps_next_payment_date`, and seven/day subscription metadata | Local backend enforces exact terms, separate trial credits, one customer history, and renewal-only paid provisioning; staging transaction required |
| Social-to-Directory free membership | Existing account-link shared secret is the approved trust root | New protocol-specific HMAC bridge is implemented default-fail-closed; checkout consent UI and cross-host staging replay test remain |
| FormWise | BrandDad Social org, owner access, published app/agents/flows, plans, restricted portal, and official External API scope model verified | Operational surface. A fresh 2026-11-30 view confirms the API page explicitly says keys are org-wide and one key works across every endpoint and portal. Existing keys visibly carry edit access for Agents, Flows, Teams, knowledgebases, and End users; the creation form offers only a name and optional knowledgebase restriction, not endpoint scopes. One bounded published Website Improvement Planner execution returned a valid result, proving the provider execution lane itself works. Keep existing credentials unchanged and the WordPress proxy fail closed until FormWise provides a supported least-privilege key method. |
| Directorist | Existing listing ownership/publication source | Operational; Cursor owns listing/search UX |
| Directory Featured billing | Cursor owns grant inventory/rotation; four intended SKUs are absent | Codex lifecycle adapter implemented fail-closed; Cursor selection/geography + SKUs + staging payment remain |
| Lifecycle analytics | Private WordPress event ledger with admin-only aggregate | Implemented locally; duplicate/refund/capability staging tests remain |
| BrandDad acquisition leads | Private deduplicated lead records, verified lifecycle hooks, separate consent, retention | Implemented default-off; Cursor form/privacy and WordPress staging acceptance remain |
| Website monitoring | Paid-entitlement worker, public-DNS/SSRF controls, safe HTTP, queues, actual counters | Implemented default-off; real-host DNS/queue/fetch and notification acceptance remain |
| Customer inquiries | Paid owner form reference, private inbox/status, tenant isolation, actual counts | Implemented default-off; Cursor hosted form/inbox and WordPress staging acceptance remain |
| Partnero | Existing affiliate portal retained; current official API/event capabilities verified in `BRANDDAD_PARTNERO_INTEGRATION_AUDIT.md` | Actual program settings, keys, one emission path, signed webhook, and staging lifecycle remain unverified |
| Make | Eight bounded BrandDad scenarios are active; provider read-back on 2026-11-30 shows zero stored incomplete runs and real successful executions across the four Facebook/Instagram reply lanes, both Facebook publishing lanes, daily group drafts, and protected LinkedIn publishing | Operational only for these approved lanes; retired lead-capture/legacy bots and deferred video autopost remain inactive |
| AutoTranslator | Present historically; latest Directory direction removed public translator clutter | Needs dedicated production verification |
| Warpindex | Existing integration referenced | Authentication/current operation not reverified |
| Vexp | Daemon `2.6.3` is healthy, but its only indexed repository is the older `branddad-seoestore`; the current Codex workspace resolves incorrectly to `C:\Users\iamtd`, the one-repository limit is reached, and `vexp doctor` reports an expired license-token warning | Development aid only; do not spend limited calls on the wrong repository or reconfigure the user's global workspace during launch deployment |
| Rafter | Existing scans; secure-design gate applied to this branch | Code review/scan required before release |
| Make execution history | All eight active scenarios were checked individually. No active lane has an error run after 2026-11-24; LinkedIn recovered from three historical setup errors and has five later successes, including 2026-11-30 | Keep the bounded schedules and HOLD/dedupe controls; do not reactivate retired or deferred scenarios merely to increase coverage |

## FormWise content and access reconciliation — 2026-11-20

- The restricted customer portal now admits the existing Business Essentials, AI Lead Assistant, AI Local SEO, and AI Social Growth groups in addition to the previously admitted customer and AI Studio groups. The four repaired groups already had scoped grants; the repair added only the portal door.
- The public Directory has converged at the sampled page layer: home, Events, Jobs, and Classifieds each reference only the Finder-enabled Concierge UUID, while Social home references only the Sales Assistant UUID. No sampled page references the older no-flow Directory Assistant. The older agent nevertheless remains published and should be retired or restricted after a broader no-reference sweep.
- The three public agents currently allow direct links and embedding anywhere. Domain restriction remains an external configuration gate for the stated BrandDad-only white-label policy.
- The Sales Assistant knowledge remains legacy-first, but its draft now contains an authoritative current-launch override for Business Essentials, Lead Assistant, Local SEO, Social Growth, AI Studio, and quote-only Business Automation. Stale setup-fee offers and the private-preview claim were removed from the draft, and the saved test set was revised. The published version remains intentionally unchanged until controlled semantic/cost tests pass.
- FormWise documentation confirms the intended hardening model is `listed_sites` with `allowedSites`; Suite settings expose authorized URLs and make direct opening return 404. The current standalone Agent tools expose the effective share state but not a supported write for those permissions, so migration must be staged through the provider-supported Suite/settings surface before changing live embeds.
| MyMarky/social publishers | No verified production authorization in this pass | Not operationally claimed |
| WhatsApp | Public 312 number/links exist; official Business API automation not verified | Manual contact only |
| Video providers | Staged planning work only | Not production-ready |
| Music providers/distribution | Commission workflow concept only | Not production-ready |

No installed plugin or subscription was treated as proof of API readiness.

## Directory must-use layer audit — 2026-11-28

- Production WordPress reports 178 automatically loaded must-use plugins, plus 51 regular plugins (39 active, 12 inactive).
- The must-use inventory contains explicit temporary, one-run, retired, cutover, and overlapping cache/navigation/language layers. This is a credible performance risk, but it does not replace StartHost's required database/PHP-worker telemetry for the intermittent timeouts and database failures.
- No live plugin was disabled, moved, deleted, renamed, or edited during the audit.
- The exact inventory, overlap groups, retirement candidates, and one-file-at-a-time rollback sequence are recorded in `BRANDDAD_DIRECTORY_MU_CONSOLIDATION_AUDIT.md`.
- Decision: do not broad-purge or consolidate live files before source/include analysis and isolated staging proof. Preserve protected production modules and use one final Rafter scan only after the release revision is stable.

## Woo/WP Swings customer billing audit — 2026-11-29

- Production read-only evidence confirms native Orders, Payment Methods, and WP Swings Subscriptions account surfaces are installed. The correct subscription endpoint is `wps_subscriptions`; the generic Woo `subscriptions` path is absent.
- The native subscription UI exposes next payment and a nonce-protected Cancel action. No cancel, payment method, order, charge, or refund was submitted during the audit.
- The custom Account Hub purchase cards omit the order id from their view-order URLs; the backend status API previously returned the absent generic subscription endpoint. The backend URL contract is corrected locally; Cursor owns the custom-card binding.
- Paid-through FormWise access is now modeled from the server-owned WP Swings next-payment timestamp after a verified paid order. Hosted renewal/cancel/reactivation and invoice/download acceptance remain required before production activation.

## WP Swings dual-storage entitlement design — 2026-11-30

Staging proved that WooCommerce HPOS can be enabled while WP Swings subscription
records still exist as the plugin's `wps_subscriptions` custom posts. Selecting a
single storage path from the global HPOS setting therefore denies valid trial and
paid access.

Security design decisions:

- Identity remains the authenticated WordPress user id supplied by server-side
  session state. No request parameter selects another customer.
- Authorization remains resource ownership plus entitlement attributes: every
  candidate subscription must be re-read through the WP Swings metadata accessor,
  and `wps_customer_id` must exactly equal the requested positive user id.
- The resolver queries both supported storage representations, limits each query,
  deduplicates positive integer ids, sorts deterministically, and returns at most
  the configured bound. A query failure in one store does not expand access; only
  candidates that pass the authoritative ownership and fixed-status checks survive.
- Paid plan identity remains a server-owned FormWise plan UUID compared with
  `hash_equals`; cancelled access remains bounded by the server-owned paid-through
  timestamp. Trial product, term, and order checks are unchanged.
- No new endpoint, credential, payment mutation, gateway call, customer record, or
  cross-site identity mechanism is introduced.

Trust-boundary sketch:

`WordPress session user -> entitlement resolver -> {Woo order store, WP post store}
-> WP Swings metadata accessor -> trial/paid entitlement decision`.

STRIDE/abuse review:

- Spoofing/elevation: a subscription id from either store cannot grant access
  unless its stored customer id equals the session-derived user id.
- Tampering: query metadata is treated only as discovery; ownership, status, plan,
  and paid-through values are re-read before access is returned.
- Repudiation: existing lifecycle and provisioning event ledgers remain unchanged.
- Disclosure: the helper returns ids internally and adds no customer-facing output.
- Denial of service: both store queries and the merged result are bounded; exceptions
  fail closed for the affected store.
- Abuse twin: planting another customer's subscription in a query result still
  fails the exact ownership check.

Residual risk: a provider update could introduce a third storage representation.
The safe result would be denied access until its supported accessor is added and
tested; it must not silently grant access.

Manual security review (OWASP web application / ASVS L2):

- A01/V4 access control: `deploy/bds-ai-subscriptions-mu.php:279-352`
  accepts only a positive customer id, bounds both discovery paths, rejects unknown
  statuses, and rechecks exact ownership; paid access then rechecks the status,
  paid-through boundary, and allowlisted plan UUID in
  `deploy/bds-ai-execution-mu.php:225-249`.
- A02/V6 cryptography: no credential, token, password, random value, or new
  cryptographic primitive is introduced. Existing constant-time plan comparison is
  retained at `deploy/bds-ai-execution-mu.php:239`.
- A03/V5 injection: no SQL, shell, deserialization, output rendering, or caller-built
  query string was introduced. WordPress/Woo query APIs receive fixed keys and
  sanitized scalar/allowlisted status values.
- A04/V1 design: the trust boundary and abuse case are documented above; query
  discovery is deliberately separated from authorization revalidation.
- A05 configuration: both storage adapters fail closed; no debug mode, default
  credential, CORS, header, or environment change exists in the diff.
- A06 dependencies: no dependency or manifest was added or changed.
- A07 authentication: WordPress session behavior is unchanged; user identity is not
  accepted from a public request by this helper.
- A08 integrity: canonical release checksums cover every changed deployable file.
- A09 logging: existing lifecycle/provisioning event records remain authoritative;
  the resolver adds no sensitive log output.
- A10 SSRF: no URL, redirect, DNS, or outbound network behavior was introduced.

Manual finding result: no unresolved security finding in this compatibility diff.
Automated Rafter fast scan `af3b86f8-b836-49e8-9bbd-b671003931f6` passed exact
commit `9118a6327f4e5c86a3e22d6e8b9f84649f8ad866` with 0 errors; its five
non-error findings are fully traced false positives. After backup and isolated
staging deployment, normal-TLS acceptance passed AI retry 14/14 and subscription
lifecycle 41/41 with no error codes. The compatibility diff's security and
no-gateway hosted acceptance gates are closed; real Stripe test-mode lifecycle
acceptance remains separate.

## 2026-11-30 SEO Intelligence integration audit

| System | Verified integration state | Release behavior |
|---|---|---|
| WordPress core sitemaps | Existing capability retained | Inventory and monitor `/wp-sitemap.xml`; no duplicate sitemap engine |
| BrandDad news sitemap | Implemented locally | Recent eligible posts only, two-day window, 1,000 item cap, accurate publication metadata |
| Google Search Console | Adapter implemented; production authorization not verified | Fixed official analytics, URL Inspection and sitemap endpoints; no generic Google Indexing API. The currently signed-in Google profile reaches Search Console's welcome/add-website screen and exposes no website property; no property or OAuth permission was created. |
| IndexNow | Adapter implemented; key not configured | Same-host inventoried URLs only; no submission without server-owned key and key location |
| WarpIndex | Subscription/tier/site coverage unverified | The official dashboard reaches its login/account-choice flow but has no authenticated session. No Google account was selected because OAuth may create a new WarpIndex account; no permission or account was created. Readiness remains unavailable until the owner identifies the existing WarpIndex login and a documented supported adapter is supplied. |
| Ranklytics | API/authorization unverified | Readiness remains unavailable until a documented supported adapter is supplied |
| Money Robot | Existing product retained; no API claim | No automatic spam-link campaign or link-farm behavior |
| FormWise | Existing execution layer detected when present | May support separately approved SEO assistance; never receives credentials or auto-publishes from this manager |
| Make / MyMarky | Separate systems retained | No scenario/account is claimed connected by this release |
| Existing AI SEO products | Preserved | Owner-scoped monitoring reuses eligible plan slugs; no duplicate product or price |

The two WordPress installs remain independent. Central cross-site aggregation stays fail closed until an approved signed protocol exists; no account-link secret was invented.
