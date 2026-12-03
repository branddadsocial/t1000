# Profitability and Usage-Control Policy

This policy defines calculations and decision thresholds. It does not change live prices or allowances.

## Principles

- Use recognized paid revenue only. Trials, failed/unpaid orders, estimates, and listed prices are not recognized revenue.
- Use integer cents for billing and microdollars for fractional provider/model costs.
- Include committed and reserved work so concurrent jobs cannot hide projected cost.
- Track actual provider cost by job; estimates are temporary and labeled.
- Separate gross contribution from claimed customer benefit. Never translate generated drafts into invented revenue or leads.
- Missing cost data is a hold, not zero cost.

## Margin guardrails

The approved business objective is at least 70% gross margin, preferably 80%, after variable fulfillment costs.

For AI Business Essentials at $29.99/month:

- 70% floor: total costs must not exceed $8.99 after conservative rounding.
- 80% target: total costs should not exceed $5.99 after conservative rounding.
- The AI/provider variable budget equals the selected total-cost cap minus actual payment processing, platform allocation, affiliate cost where applicable, refunds/credits, and human fulfillment allocation.

Do not hardcode the remaining AI budget until those actual costs are measured. If the remainder is zero or negative, pause new expensive work and reconcile the plan rather than silently removing purchased allowances.

## Product-class controls

| Class | Cost control |
|---|---|
| Automated reviewed | Per-workflow estimated reservation, actual provider reconciliation, monthly allowance, token/input/output cap, concurrency 2/business. |
| Automated with connection | Above plus channel/API metering, message/conversation cap, and explicit customer authorization. |
| Provider-assisted | Never accept order if current provider cost plus processing/operations buffer violates the margin floor; reconcile exact provider order cost. |
| Human creative/submission | Capacity and labor allowance included in quote/product; exception work requires a new approved scope. |
| Quote-first | Quote uses current provider/labor estimates and expires; fulfillment requires accepted paid order. |
| Restricted | Cost is zero because execution is disabled; no workaround purchase/provider. |

## Alerts

- Actual + reserved variable cost exceeds plan variable budget.
- Projected total cost exceeds the 70% margin floor.
- Usage velocity is more than twice the customer's even daily allowance pace for three consecutive days; this is a review signal, not proof of abuse.
- More than two provider failures for the same job or three total attempts.
- Provider-reported cost differs from reservation by more than the configured tolerance.
- Paid order has no job; job has no order; completed provider work has no stored deliverable; stored deliverable has no committed usage.
- Refund/dispute/cancellation conflicts with an active entitlement.

## Customer handling

Cost controls must not retroactively remove delivered work or silently reduce purchased allowances. When a budget/cost anomaly occurs, pause only new expensive execution, preserve the customer record and request, explain a temporary processing hold in plain language, and route staff to reconcile the provider cost or product contract.
