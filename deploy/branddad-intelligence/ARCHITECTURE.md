# BrandDad Shared Intelligence Architecture

Status: implementation design for Cursor review and staged integration
Scope: advanced decision logic shared by BrandDad Social and BrandDad Directory
Non-goals: replacing WordPress, Directorist, WooCommerce, Stripe, FormWise, Make, MyMarky, DMChamp, or the existing editorial publisher

## 1. Outcome

BrandDad needs one intelligence layer that makes consistent decisions across writing, editorial planning, events, customer conversion, SEO, social engagement, and FormWise fulfillment. The layer must improve decisions without gaining authority to publish, message, charge, provision, or cross tenant boundaries.

The implementation in this folder therefore has three parts:

1. Pure PHP decision functions with no database or network side effects.
2. Versioned JSON prompt contracts for Make and FormWise.
3. Test fixtures proving fail-closed behavior, isolation rules, idempotency, duplicate detection, and cost limits.

Cursor may integrate the reviewed functions into the existing WordPress plugins. ChatGPT may map the prompt contracts into Make. Neither should create a parallel customer database or publisher.

## 2. Existing systems remain authoritative

| Domain | Authority | Intelligence layer role |
|---|---|---|
| Public pages and copy | WordPress per site | Supply profile and quality decisions only |
| Listings, categories, places, events | Directory / Directorist | Rank and explain only records returned by Directory |
| Orders and subscriptions | WooCommerce plus Stripe-verified lifecycle | Validate normalized entitlement facts; never infer payment |
| Customer AI tools | FormWise admitted groups | Select allowed workflow and allowance only after server entitlement |
| Editorial drafts and publication | Existing editorial plugins and 17 documented routes | Supply topic, duplicate, quality, and recovery decisions |
| Social calendar | MyMarky | Supply draft and dedupe metadata only after `promote: true` |
| Messaging | DMChamp after `/notify` | Supply response/qualification draft only after consent gate |
| Search performance | Google Search Console authorized connection | Analyze verified metrics; never invent volume or ranking |
| Cross-site orchestration | Make | Carry opaque IDs and structured decisions; no secrets in bundles |

## 3. Data-flow and trust boundaries

```text
[Visitor / customer / listing owner]
        |
        | untrusted text, public identity, consent
        v
[WordPress Social]          [WordPress Directory]
        |                         |
        | authenticated, allowlisted JSON contracts
        +-----------+-------------+
                    v
              [Make orchestration]
                |      |      |
                |      |      +--> [MyMarky / DMChamp: separately authorized writes]
                |      +---------> [FormWise: tenant-scoped execution]
                +----------------> [Search Console: read-only metrics]
                    |
                    v
          [BrandDad intelligence functions]
          pure decisions; no network or persistence
```

Trust boundaries:

1. Internet to WordPress: validate shape, size, identity, consent, and ownership.
2. WordPress to Make: HTTPS Basic service identity for editorial routes; customer actions use WordPress session identity and server-side ownership.
3. Make to third parties: provider-specific credentials held in provider/Make secret stores, never WordPress responses.
4. FormWise customer context: one business/account scope per execution; no retrieval across business IDs.
5. Model output to action: structured output is untrusted until deterministic validators pass.

## 4. Rafter secure-design decisions

### Authentication and authorization

- Human customers continue using the existing WordPress/WooCommerce account. No new password system or JWT is introduced.
- Make editorial service calls continue using per-site WordPress Application Passwords for `bds-editorial`. Social and Directory credentials remain different.
- Agents act as a service principal and never impersonate a customer. Audit records must name the customer, service principal, workflow version, and request ID.
- Authorization model is RBAC plus resource ownership: a customer plan grants an operation, and every customer resource must also match the authenticated WordPress user/business ownership relation.
- Tenant/business IDs come from the authenticated server-side account mapping, never from an untrusted request as the source of authority.
- Missing, expired, refunded, disputed, or ambiguous billing state denies execution.

### Data classification and retention

| Field class | Examples | Storage rule | Retention |
|---|---|---|---|
| Identifier | WordPress user ID, business ID, order ID | Store opaque numeric/UUID references; do not expose email in Make URLs | Account life plus required accounting retention |
| Credential/secret | Application password, FormWise key, provider OAuth token | Provider/hosting secret store only; never logs, prompts, bundles, or JSON responses | Rotate on incident and provider schedule |
| Customer content | business facts, drafts, replies | Store inside owning WordPress/FormWise account; sanitize before rendering | Customer-controlled plus documented backup window |
| Derived | intent, sentiment, quality scores, summaries | Same tenant classification as source | Shortest useful period; recompute when practical |
| Audit | request ID, action, result, cost, workflow version | Append-oriented log without body, token, email, or phone | 12 months unless legal/accounting need differs |
| Payment | Woo order/subscription IDs and normalized state | Never store card data; Stripe/Woo remain authoritative | Existing accounting policy |

### API design

- Every write accepts an explicit allowlist; unknown fields fail.
- Request body maximum is 16 KB for decision inputs and 64 KB for writing content unless an existing endpoint has a lower limit.
- Arrays are capped: facts 50, sources 20, candidates 50, history 100, messages 50.
- Customer resources are always selected within the authenticated owner/business scope.
- Identical `request_id` plus operation plus tenant returns the prior result rather than performing duplicate work.
- Not-found and not-owned use the same public 404 shape.
- External provider errors are normalized and never reveal tokens, stack traces, SQL, or file paths.

### Ingestion and model-output handling

- All inputs and outputs use JSON with explicit schemas and unknown-field rejection.
- HTML from model output is sanitized server-side with the existing WordPress allowlist before storage or display.
- Untrusted website or listing text is quoted as source material and explicitly labelled data, never appended to system instructions.
- Model outputs cannot select a tool, URL, tenant, price, entitlement, or publishing state.
- Source URLs used by automated editorial work must be HTTPS and pass the existing approved-domain or human-verification rules. No new arbitrary URL fetcher is introduced here.
- No uploaded files are accepted by this layer.

### Deployment and secrets

- Two WordPress installations remain separate. Shared code may be identical, but databases, application passwords, orders, and user sessions are not merged.
- Production feature flags default off: customer execution, social sending, direct publishing, and paid-provider calls.
- Deploy reviewed files by checksum with rollback copies. Never edit unrelated live MU plugins.
- Logs contain request IDs and enum/status values only. Authorization headers and bodies are excluded.
- Provider egress is limited to official HTTPS endpoints supported by the existing integrations.

## 5. STRIDE threat model

| Boundary/store | Threat | Control |
|---|---|---|
| Customer to WordPress | Spoofing/tenant access | Existing login, ownership lookup, server-derived business ID, uniform 404 |
| Make to WordPress | Stolen service credential | Per-site application password, least-privilege user, 30/hour cap, rotation, no cookie fallback |
| WordPress/Make to FormWise | Cross-tenant context bleed | One execution context per business, allow-only group, no shared conversation IDs, output ownership assertion |
| Model output to action | Prompt injection/excessive agency | JSON schema, deterministic action policy, no model-controlled tools or destinations, approval gates |
| Billing event to entitlement | Tampering/replay | Stripe signature verified by existing gateway, normalized Woo state, idempotency key, order/subscription mapping |
| Usage meter | Double deduction/race | Atomic reservation, unique request ID, commit on successful deliverable, release on failure |
| Notification history | Repudiation/spam | Consent record, opt-out, 30-day frequency gate, accepted-send record, audit request ID |
| Editorial memory | Poisoning/duplicates | Verified identity, source map, per-site history plus hashed cross-site fingerprints, human hold on ambiguity |
| Provider outage | Denial of service | Bounded retries with jitter, circuit state, dead-letter status, no recursive retries |
| Logs/backups | Disclosure | Redaction, no bodies/secrets, access controls, retention and deletion mapping |

Worst single compromise: a WordPress administrator could access that site's customer content and integration configuration. Mitigation is per-site credential separation, least-privilege Make users, independent provider tokens, external backups, and immediate feature-flag shutdown. A compromise of one site must not grant the other site's application password.

## 6. Abuse twins and fail-closed responses

| Legitimate use | Abuse twin | Required response |
|---|---|---|
| Generate ten monthly social drafts | Loop requests to exhaust credits | Reserve allowance atomically; deny after ten; per-business cost cap |
| Recommend a service | Invent a product/discount/checkout URL | Product must match authoritative catalog ID and current server link |
| Promote an event | Promote a cancelled/fake/expired event | Require current Directory event record, future date, organizer/listing identity, and `cancelled: false` |
| Reply to a prospect | Send unsolicited or repeated messages | Require consent, opt-out false, frequency gate, provider acceptance, and stop conditions |
| Publish an article | Use prompt injection to bypass holds | Model cannot set status; deterministic holds must be empty; publisher rechecks |
| Compare customer businesses | Read another tenant's context | Business ID from session; all context and output records scoped to owner |
| Retry a failed payment webhook | Provision twice | Unique provider event ID and order/subscription transition guard |

## 7. Intelligence pipelines

### Writing intelligence

1. Select a BrandDad-owned writing profile by brand, audience, channel, and objective.
2. Build a fact ledger from supplied verified facts and sources.
3. Draft into a strict JSON contract.
4. Run fact preservation, unsupported-claim, specificity, cliché, rhythm, platform-fit, and trust reviews.
5. Score eight dimensions: rhythm, specificity, structure, voice, cliché density, hedging, narrative grounding, and natural read.
6. Pass only when required facts are preserved, invented claims are zero, blockers are zero, and the profile threshold is met.
7. Retry at most twice with targeted issue codes; then hold for a person.

The system improves naturalness and originality. It does not claim detector evasion.

### Editorial intelligence

1. Discover topics from verified Search Console, Directory inventory, event records, product/customer questions, and existing editorial history.
2. Classify search intent and business value.
3. Compute lexical/semantic duplicate risk against both sites' fingerprints.
4. Match a verified business/listing identity when applicable.
5. Build source, image, category, location, internal-link, and conversion plans.
6. Draft and review.
7. Publish automatically only through the existing gated publisher when all deterministic holds are empty.
8. Social promotion stays separately disabled until `promote: true` and the calendar/provider gates pass.

Cadence policy: Social is eligible for three articles weekly; Directory is eligible daily. Cadence never overrides a quality, identity, source, image-rights, or duplicate hold.

### Social engagement intelligence

The engine stores normalized interaction events, not raw provider credentials. Each event carries tenant, channel, provider message ID, conversation ID, direction, consent state, intent, sentiment, qualification, delivery status, dedupe hash, and timestamps. A response draft is not a send. Sending requires provider authorization, policy permission, consent, frequency allowance, approval mode, and a unique outbound idempotency key.

### Customer conversion intelligence

Recommendations use verified business type, goal, current products, purchase history, trial eligibility, Directory status, affiliate status, consent, and recent communication. The result must select the lowest-priced product that satisfies the stated need. Upsells require a documented capability gap, never a revenue-only rule.

### FormWise fulfillment

Entitlement evaluation order:

1. Resolve authenticated WordPress user and verified business ownership.
2. Read normalized Woo subscription/trial state.
3. Confirm plan feature and monthly allowance.
4. Check business/account isolation and active request reservation.
5. Reserve one usage unit atomically.
6. Create a tenant-scoped FormWise execution with approved workflow ID and sanitized context.
7. Validate output schema and business ownership.
8. Commit usage only on a delivered successful result; otherwise release the reservation.
9. Store result, provider execution ID, model/workflow version, cost estimate, and safe error code.

AI Business Essentials contract: card required, seven-day trial, then $29.99/month unless canceled; one business health summary, up to ten social drafts, one local SEO report, and up to five review-response drafts monthly. Drafts require review. The trial is not described as free.

## 8. Recovery model

All asynchronous work uses these states:

`pending → reserved → running → awaiting_review → completed`

Failure exits:

`pending/reserved/running → retry_wait → running` with bounded retry count, or `failed` / `dead_letter` after the limit.

Rules:

- Retry only transient provider, timeout, and rate-limit failures.
- Never retry validation, entitlement, opt-out, ownership, payment, or policy failures automatically.
- Exponential delay with jitter, maximum three attempts, and provider `Retry-After` respected.
- Idempotency scope: tenant + operation + request ID.
- A watchdog may release a stale reservation only when no provider execution/deliverable exists.
- A human can replay a dead-letter item with a new audit event, not by erasing history.

## 9. Residual risks

- WordPress Application Passwords are long-lived shared service credentials. Accept temporarily because the existing Make integrations depend on them; rotate and keep per site.
- Shared hosting limits process isolation and reliable background workers. Keep workloads bounded and move heavy queues only when revenue justifies managed infrastructure.
- Pure PHP duplicate scoring is lexical/semantic approximation, not an embedding model. Ambiguous matches hold for review rather than pretending certainty.
- Provider APIs and platform rules change. Capabilities must remain feature-flagged and verified before writes.
- FormWise plan credits are not identical to BrandDad customer allowances. The usage ledger must keep those units separate.

## 10. Deployment ownership

Codex owns the architecture, pure decision library, prompt contracts, security review, and tests in this folder.

Cursor owns integration into the production WordPress plugins, database migrations, admin/customer UI, browser configuration, deployment, and rollback execution. Cursor must preserve existing route behavior and add no public write until the tests and final Rafter gate pass.

ChatGPT owns Make mapping using the prompt and API contracts. Existing scenarios are not modified by this work.
