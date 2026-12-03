# Content Studio security review

Reviewed: 2026-12-03

Scope: the disabled Content Studio specifications, side-effect-free decision library, and local tests in this directory. No production adapter, upload handler, provider call, database migration, scheduler, customer execution, payment, message, or publishing action is included.

## Automated checks

- PHP syntax checks: passed.
- Local unit/contract tests: passed.
- JSON parsing: passed.
- `git diff --check`: passed.
- Local Rafter secrets scan: passed with zero findings. Rafter reported a Betterleaks version-mismatch warning; the command still completed successfully and returned an empty results array.
- Remote Rafter SAST/SCA: not run. The user prohibited consuming a paid scan without approval, and the available standard scan allocation was previously exhausted. This is an explicit release blocker for any future production adapter, not a claim of a remote pass.

## API surface review

The API document is a proposal, not registered code. Every proposed customer resource is scoped by authenticated tenant plus owner/business, staff routes require a dedicated capability, and worker routes require a separate service identity. The contracts specify bounded pagination, stable DTOs, request-size limits, idempotency, rate limits, and redacted errors. Feature flags are not treated as authorization.

The future implementation must prove object-level authorization in the query itself and must not return provider bodies, internal costs, prompts, filesystem paths, credentials, or cross-tenant existence.

## LLM surface review

All prompt profiles treat source material and model output as untrusted. The architecture requires role separation, supported-fact manifests, schema validation, tenant-filtered retrieval, output sanitization, cost/token limits, and human approval. No model output can authorize, publish, charge, message, select a tenant, or invoke an irreversible tool.

The package contains no model call, tool call, RAG write, prompt registry download, or executable model output sink.

## File and media surface review

The package performs no customer file read/write or upload. The future upload route is specified to return unavailable until a quarantine pipeline exists. The design requires MIME verification by content, decompression limits, image re-encoding, metadata stripping, malware scanning, random server-generated names, object-store isolation, license manifests, and short-lived delivery URLs.

## Code review findings

- Numeric input rejects non-finite values and enforces bounds.
- Text input rejects non-strings, strips control characters, and enforces length.
- Platform dimensions, output counts, scene counts, asset references, and cost components are allowlisted and bounded.
- Brand profiles fail closed on missing typography and invalid or insufficient color contrast; blue-on-blue is rejected.
- Rights checks require tenant ownership, an allowlisted license, required license evidence, and likeness/voice consent.
- Duplicate prevention uses deterministic SHA-256 over validated canonical fields; it is not used as an authorization secret.
- Cost estimation holds unknown components and excessive aggregate reservations.
- Recovery retries only recognized transient errors, caps attempts, and requires an active reservation.
- No shell, SQL, network, credential, deletion, dynamic include, deserialization, HTML sink, or dependency change exists in executable code.

## Release blockers

Before any live customer execution: implement the production adapter separately, run the required Rafter code review and available remote scan on that exact diff, validate object-level authorization and rate limits, benchmark costs, connect a quarantined media pipeline and isolated worker, complete provider/license review, and pass staging tests with synthetic tenants. Automatic publication remains prohibited.
