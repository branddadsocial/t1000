# BrandDad entitlements

## Authoritative rules

- Woo/WPS subscription status is authoritative for paid BrandDad Social access.
- FormWise plan ids are remote access mirrors, not billing state.
- Directorist claim ownership and listing publication state are authoritative for Directory free-AI eligibility.
- Partnero remains authoritative for affiliate balances/commissions.
- Cursor Featured rotation consumes paid/trial/partnership grant records; Codex billing may activate a paid grant only after `wc_get_order( order_id )->is_paid()`.
- New basic Directory registration, listing creation, claiming, and management have no payment entitlement requirement. Historical activation purchases remain accounting history and keep any already-promised benefits.

## Paid AI

An eligible request needs an active `wps_subscriptions` record for the authenticated WordPress user and a recognized `_bds_ai_formwise_plan_id`. Monthly customer credits are reserved atomically before provider work and committed only after a usable result is stored. Failed work releases the reservation.

## Airbnb Review Appeal Assistant — one-time case

- This is not the monthly AI Review Assistant. It is a separate $9.99 target-price, one-time product for one Airbnb review case.
- One processing/completed Woo order line for the exact product slug grants one case to the order owner. Product quantity is intended to be sold individually.
- The platform is fixed to Airbnb. The customer must affirm authorization and provide only redacted, verifiable facts.
- One entitlement is reserved before FormWise execution and committed only after a usable result is stored. A definite failure releases it.
- Refunded/cancelled orders cannot start a new case. The order state and unrefunded line quantity are rechecked immediately before provider execution.
- A subscription, Directory allowance, or direct FormWise share link cannot substitute for the one-time order entitlement.
- The result is writing assistance, not legal representation, platform submission, or a removal guarantee.

## Seven-day Business Essentials trial

- Same product/entitlement family as paid Business Essentials.
- Trial dates and billing terms come from the exact Woo/WP Swings product and subscription data (`wps_schedule_start`, `wps_susbcription_trial_end`, seven/day terms).
- The bounded trial allowance is 25 BrandDad customer credits (five current 5-credit executions). Trial tools are server-allowlisted.
- A zero-dollar order/payment-method authorization does not receive the paid FormWise plan or paid allowance. The paid plan is provisioned after a verified recurring payment.
- One trial history is retained per WordPress customer; repeat signed-in add-to-cart and duplicate activation access are denied.
- Trial does not grant Directory Pro/Elite, Featured, Travel search, or an invented 10% discount.
- Expiration removes trial-only access but preserves the WordPress account, free Directory account/listing, customer-created records, and eligible free-AI allowances.

## Directory free AI

Per verified business per UTC month: one website-audit allowance reserved for a future real audit adapter, five social drafts, one local SEO action plan, five review responses, and ten assistant requests. Current execution API exposes only tools that map to verified workflows; it does not mislabel a customer-supplied website plan as a completed audit.

## Stacking

Each execution chooses exactly one source: `paid`, `trial`, or `directory_free`. Paid/trial access takes deterministic precedence, so an active subscriber or trial user cannot also spend the free Directory allowance. Trial and paid ledgers have distinct keys, so a renewal cannot inherit trial usage or deduct twice. There is no automatic fallback or double deduction. Separate purchased subscriptions remain separate unless a future approved migration explicitly combines them.

## Cancellation and failure

- A customer cancellation preserves the exact FormWise tier only through the future paid-through boundary copied from WP Swings after a verified paid order. One exact revocation event is scheduled just after that boundary.
- A cancellation with no trustworthy future paid-through value fails closed and revokes immediately. Expired, on-hold, paused, failed-renewal, and refunded access do not receive the cancellation grace path.
- Verified reactivation refreshes the boundary and removes the pending cancellation without resetting credits unless a new paid order starts a new allowance cycle.
- Renewal success provisions/reconciles once; failed renewal removes access according to subscription state.
- Historical orders, outputs, and audit records are preserved according to retention policy.

## Website monitoring

Monitoring requires an active allowlisted paid plan and an explicitly authorized onboarding website. Trials and Directory-free access do not receive recurring monitoring. Plan loss or a changed onboarding URL disables future checks. The customer may request at most one manual check per hour; the daily worker remains bounded. Availability evidence does not represent SEO rankings, traffic, leads, or revenue.

## Customer inquiries

One hosted inquiry form is available only to active allowlisted paid plans. The public form reference identifies the receiving owner but grants no account access. Historical inquiries remain customer-readable after cancellation, while new public submissions fail when the entitlement/form is inactive. Inquiry status is customer-managed; a stored inquiry is not a confirmed sale. Closed/lost PII follows bounded retention.
