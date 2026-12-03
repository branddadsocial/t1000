# Content Studio test results

Run date: 2026-12-03

## Passed

- `php -l content-studio-core.php`: no syntax errors.
- `php -l tests/run.php`: no syntax errors.
- `php tests/run.php`: 51 passed, 0 failed.
- All five JSON contracts parsed successfully.
- `git diff --check`: passed.
- `rafter secrets deploy/branddad-content-studio --format json`: zero findings; local pattern scan only.

The test suite covers disabled-by-default execution, workflow/output limits, platform dimensions, brand contrast, blue-on-blue rejection, required typography, media rights and consent, deterministic duplicate prevention, quality holds, cost estimates, unknown and excessive cost rejection, video timing and asset validation, and bounded recovery decisions.

## Not tested or claimed

- No live WordPress route was registered.
- No production database or customer data was touched.
- No FormWise workflow was executed.
- No Make scenario was created or changed.
- No image, audio, transcription, or video provider was called.
- No media was published, no message was sent, and no charge was initiated.
- No paid or remote Rafter scan was consumed.
- No customer execution is enabled.

Production integration remains gated by `SECURITY_REVIEW.md`, `CURSOR_HANDOFF.md`, and `MAKE_HANDOFF.md`.
