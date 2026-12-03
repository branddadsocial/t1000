# Security Review — Customer Fulfillment Intelligence

Scope: `deploy/branddad-fulfillment` only. Review basis: Rafter secure-design plus Rafter API, LLM, and CWE code-review walkthroughs.

## Deterministic/local checks

- PHP syntax: clean.
- JSON parsing: all three versioned contracts valid.
- Automated tests: 31 passed, 0 failed at the time of this review.
- `rafter secrets deploy/branddad-fulfillment --format json`: no results. Betterleaks reported a local version-mismatch warning, so the built-in local result is treated as a guardrail, not a full security scan.
- Dangerous sink grep over the PHP core found no SQL, shell/exec, deserialization, remote fetch, filesystem write/delete, or dynamic code sink.

## API review

- **BOLA:** `API_CONTRACTS.md:10-11` requires server-derived identity and owner-scoped queries; `:131` forbids global/other-tenant job lookup. The package defines no route implementation, so Cursor's adapter must prove these controls with cross-tenant tests.
- **Authentication:** `API_CONTRACTS.md:9` preserves WordPress sessions and requires REST nonce/same-origin CORS for cookie writes. Internal worker routes use a dedicated custom capability and per-site service connection (`:201+` after the staff routes), not the editorial/customer credential.
- **BOPLA/mass assignment:** shared rules reject authority fields and unknown fields (`API_CONTRACTS.md:10-12`); profile writes list explicit writable and read-only fields (`:149-155`).
- **Resource consumption:** public body cap, cursor pagination, list caps, per-user/IP/operation limits, plan quotas, concurrency, and cost reservation are specified throughout `API_CONTRACTS.md` (`:12`, `:57`, `:91-116`, `:163`). Internal result bodies are separately capped at 256 KB.
- **Function authorization:** finance/reconciliation require explicit staff capability (`API_CONTRACTS.md:189+`); internal execution requires only the dedicated job capability; customer routes require owner scope.
- **Sensitive flows:** job creation is idempotent and allowance/cost-reserved (`API_CONTRACTS.md:97-116`); service requests do not create orders (`:177-183`); approval does not publish/send (`:137-145`).
- **SSRF:** profile URL is stored as a fact and not fetched (`API_CONTRACTS.md:155`; `ARCHITECTURE.md:84+`).
- **Errors/data exposure:** stable non-enumerating errors are defined; job DTOs omit prompts, secrets, provider bodies, staff notes, cost, and other-tenant references (`API_CONTRACTS.md:17-34`, `:91`).
- **Third parties:** `CURSOR_HANDOFF.md:79+` requires server credentials, provider-specific scope, strict output validation, cost/rate controls, and separate authorization gates.

## LLM review

- **Prompt injection:** the workflow rules treat all customer/provider/retrieved content as untrusted data (`customer-workflow-contracts.v1.json:6-13`). Customer text cannot choose workflow/tool; `CHATGPT_MAKE_HANDOFF.md:17-25` requires allowlisted selection and final website validation.
- **Sensitive disclosure:** only tenant-scoped verified facts/sources cross the provider boundary; credentials/private IDs/other-customer context are prohibited (`customer-workflow-contracts.v1.json:9`).
- **Supply chain:** prompts and schemas are pinned at version `1.0.0`; no remote prompt registry, dependency, plugin, MCP, or model package was added.
- **Poisoning/RAG:** no vector store or training feedback path is added. Source records carry server-selected IDs/types and are untrusted input.
- **Output handling:** every workflow has `additionalProperties: false`, bounded nested items, shared strict claims/assumptions/holds definitions, and `review_required: true`. No output is code, SQL, shell, URL authority, or direct HTML sink.
- **Excessive agency:** the core performs no provider or consequential action (`customer-fulfillment-core.php:5-7`; `README.md:21`). Approval is separate from publication/sending.
- **Prompt leakage:** no secret appears in prompts; prompts do not enforce authorization.
- **Misinformation:** factual claims require fact/source IDs; analytics/rank/outcomes cannot be invented; reports are review-required.
- **Consumption:** input/output/list bounds, plan allowances, cost reservations, two-job concurrency, timeouts, three-attempt retries, and provider circuit breakers are specified.

## PHP/CWE review

- Numeric/text inputs are bounded by `bds_fulfill_uint`, `bds_fulfill_float`, and `bds_fulfill_text` (`customer-fulfillment-core.php:24-64`). Non-finite floats are rejected.
- Arrays/catalog/history are sliced before processing. Profit multiplication bounds remain below 64-bit integer limits.
- No raw HTML render, SQL, OS command, user-controlled file path, cryptography, deserialization, dependency change, or remote URL fetch exists.
- Job events and provider failures use bounded state/retry decisions (`customer-fulfillment-core.php:466+` and `:512+`).
- Missing provider cost is `cost_data_incomplete`, never zero-cost success (`customer-fulfillment-core.php:409+`).

## Findings and residual gate

No critical or high-severity issue was found in this side-effect-free package. The production adapter is intentionally not present and is not covered by this result. Its authentication, SQL/migrations, credentials, network calls, webhooks, concurrency transactions, rendering, and provider integrations require a new final Rafter review after Cursor implements them.

## Remote Rafter gate

The isolated branch was committed and pushed before requesting the final remote scan.

- Branch: `codex/customer-fulfillment-intelligence-20261203`
- Commit: `b9a9dc3`
- Requested command: `rafter run --mode fast --format json`
- Result: the scan did not start because the account reported `30/30` fast scans used and `0` remaining.
- Reported reset: `2026-12-30T15:29:03+00:00`.
- Plus was not used because it is a paid scan and requires explicit owner approval.

Therefore, this package is locally implemented and tested but must not be described as having passed the remote Rafter gate. Keep every execution flag disabled. Before production adapter integration or customer enablement, run the standard remote scan after quota reset (or run Plus only with explicit approval), remediate any finding, rerun the tests, and record the final result here.
