# ChatGPT / Make Handoff — Customer Fulfillment

Do not modify existing Make scenarios during this handoff. This document describes a future, separate fulfillment scenario after Cursor exposes and tests the customer job contracts. No live FormWise execution, message, post, charge, website change, Money Robot campaign, or LinkedIn action is authorized now.

## Source contracts

- Customer API: `API_CONTRACTS.md`
- Service mapping: `fulfillment-contracts.v1.json`
- FormWise prompts/schemas: `customer-workflow-contracts.v1.json`
- Existing editorial routes remain in `deploy/CHATGPT_MAKE_INTEGRATION_HANDOFF_FC3ACBE8.md` and must not be mixed into customer fulfillment.

## Future scenario: customer AI job worker

Use a new scenario only after Cursor implements and verifies `GET /wp-json/bds-customer/v1/internal/jobs/queue` and `POST /wp-json/bds-customer/v1/internal/jobs/{opaque_job_ref}/result` from `API_CONTRACTS.md`. Authenticate with the new dedicated per-site customer-job service connection, never a customer session or shared editorial credential. Do not poll a customer-facing `/me` route.

1. Receive one queued job containing opaque job/request/business references, operation, approved source DTO, workflow version, and reservation reference. No provider/customer secrets.
2. Filter: job state `reserved`; contract enabled; workflow allowlisted; entitlement/usage reservation verified by the website response.
3. Select the exact workflow from `customer-workflow-contracts.v1.json`. Never let customer text choose a workflow/tool.
4. Build the bounded input JSON. The website supplies only this tenant's verified facts and source records.
5. Execute the pinned published FormWise workflow with timeout and output limit.
6. Parse JSON; reject extra prose, Markdown fences, unknown fields, missing fields, excess lengths/items, and wrong request/business references.
7. Call the website's authenticated internal completion endpoint using the same idempotency key. The website performs final tenant/fact/scope validation and commits or releases usage.
8. On transient timeout/429/5xx, use the website-provided retry decision. Maximum three total attempts. Preserve the same request key.
9. On validation/auth/ownership/entitlement/payment/policy failure, do not retry. Send safe failure metadata to the website and stop.
10. Do not publish, send, submit, or modify any external system.

## Operation mapping

| Operation | Workflow | AI Business Essentials allowance | Review |
|---|---|---:|---|
| Business health | `business_health_summary` | 1/month | Required |
| Social draft | `social_draft` | 10/month | Required; no post |
| Local SEO | `local_seo_report` | 1/month | Required; no rank promise |
| Review response | `review_response_draft` | 5/month | Required; no send |
| Lead summary | `lead_summary` | Product-specific | Required |
| Marketing plan | `marketing_recommendations` | Product-specific | Required |
| General content | `content_creation` | Product-specific | Required |
| Support response | `customer_support_draft` | Product-specific | Required; no send/refund promise |

## FormWise blockers to confirm

- Exact Tier 3 API/published workflow eligibility.
- Organization key scope and rotation method.
- Published workflow/app IDs for each operation.
- Provider token/input/output/time/rate limits and execution-log retention.
- Whether the provider supports strict structured JSON/schema enforcement; if not, website validation remains mandatory.
- Customer data retention/training terms appropriate for business content.

Do not infer authorization from “key present.” Execution remains off until Cursor's entitlement, usage, isolation, and completion endpoints pass staging tests.

## Other providers

- MyMarky: customer-approved social drafts may later enter a separate schedule flow. Check connected company account, empty slot, plan entitlement, and approval. Do not test-post.
- DMChamp: only consented follow-up with opt-out/frequency controls and provider delivery ID. Do not test-send.
- Money Robot: only approved targets and reviewed methods, with campaign/report reconciliation. Do not launch during integration.
- LinkedIn: no sign-in, reconnect, test, or publish during the restriction.

## Error handling

- `400/401/404/409/422`: stop; do not retry unchanged.
- `429`: respect `Retry-After`; same request ID; maximum three total attempts.
- `500/502/503/504/timeout`: exponential backoff with jitter, maximum three.
- Schema/tenant/fact mismatch: report held output; release reservation; staff-visible review.
- Provider says completed but website completion fails: retain provider ID, do not rerun provider, retry only the idempotent completion call.

## Synthetic tests only

1. Valid social draft → reviewed result saved, one unit committed, no post.
2. Duplicate bundle/request → existing job returned, no second FormWise call.
3. Cross-tenant business reference → held, no delivery.
4. Invented fact/unknown output field → held, reservation released.
5. Exhausted allowance → no FormWise call.
6. Provider 503 → bounded retry with same key.
7. Website completion timeout after provider success → retry completion, not generation.
8. Customer rejects draft → state changes, no new usage unless a separate allowed revision is requested.
