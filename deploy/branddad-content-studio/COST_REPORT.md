# Content Studio cost report

Status: planning estimates only. Customer execution and provider calls remain disabled.

All amounts below are estimated variable cost before FormWise/model execution, staff review, payment processing, support, or profit margin. The runtime must reserve the approved upper bound, settle from measured usage, and release the difference. Missing or stale cost evidence blocks execution.

| Deliverable | Estimated variable cost | Reservation ceiling | Important exclusions |
|---|---:|---:|---|
| One template graphic | $0.005 | $0.02 | FormWise/model work; generated imagery |
| Seven-slide template carousel | $0.014 | $0.035 | FormWise/model work; generated imagery |
| Seven-slide carousel plus one generated hero | $0.064-$0.314 | $0.385 | FormWise/model work |
| 15-second template video | $0.159 | $0.278 | FormWise/model work; worker-host cost |
| 30-second template video | $0.228 | $0.375 | FormWise/model work; worker-host cost |
| 60-second template video | $0.365 | $0.57 | FormWise/model work; worker-host cost |
| 90-second template video | $0.503 | $0.765 | FormWise/model work; worker-host cost |
| Transcribe 60 source minutes for highlights | $0.18 | $0.36 | Clip rendering, analysis, and worker-host cost |

## Cost controls

- Default per-job reservation ceiling: $2.00.
- Default per-tenant monthly variable-cost ceiling: $10.00 until plan economics are measured.
- Warn at 70% of the applicable budget; pause at 100%.
- Price evidence expires after 30 days.
- FormWise and isolated-worker compute remain hard holds until measured.
- No plan price or customer allowance should be activated from these estimates alone.

## Hosting split

- Existing WordPress hosting can store metadata, approvals, manifests, small final assets, and secure delivery references.
- Static templates can be rendered inexpensively in an isolated worker once benchmarked.
- Video, audio, transcription, generated imagery, and untrusted media processing should not run in the public WordPress request process.
- StartHost is not treated as a persistent render worker. A separately authorized worker is required before live video execution.

The machine-readable source of truth is `cost-model.v1.json`.
