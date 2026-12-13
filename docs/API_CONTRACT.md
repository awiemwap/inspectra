# Current API state and planned contract
Existing backend/routes/web.php: GET / welcome, authenticated GET /branding-assets/{tenant}/{kind} (inspectra.branding.asset, logo/favicon allowlist); current panels web/Livewire. No routes/api.php or REST v1 observed; subscription.manage is just role permission.
Planned v0.14: /api/v1, candidate Sanctum after dependency review, login/logout/token revocation/me/tenants/assets/QR/tasks/inspection submissions/evidence/findings/WO/future patrol. Validate tenant selection against fresh membership/token user; reuse same business services. No trusted client tenant/user/role/feature/price/quota/subscription; unique operation UUID tenant+user, payload conflict detection, stale revisions, independent private upload authorization. ISO UTC, stable machine codes, bounded pagination/filters.
401 unauthenticated; 403 denied permission/lifecycle/feature; 404 missing or concealed cross-tenant; 409 stale revision/idempotency/quota conflict with stable error code; 422 validation; 429 throttling. Exact schemas and errors at implementation. Safe effective-feature/remaining-quota response only UX hint; API access separate entitlement disabled in trial default. Expiry server-side. Signup/billing initially web/session CSRF signed verification; no REST required P0 and no tenant endpoint activating payments. Dashboard v0.9 web read-only; preserve CSV/API contracts, no new REST yet. Document tests and concrete schemas before implementing routes.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Proposed API contract
Base /api/v1. JSON, Bearer Sanctum token, validated tenant selection. HTTP 401 unauthenticated, 403 forbidden, 404 missing or hidden cross-tenant object, 422 validation, 409 conflict, 429 rate limit. Laravel resource data/meta and validation errors. Proposed endpoints: POST /auth/login, POST /auth/logout, GET /me, GET /tenants, GET /assets, GET /assets/qr/{token}, GET /inspection-tasks, POST /inspections, POST /findings, GET /work-orders, POST /patrol-visits. Tenant routing convention pending implementation. Mobile writes carry client operation UUID; unique tenant/user/operation key, transactional deduplication and payload conflict detection. Private evidence upload separately authorized. Exact request/response schemas documented before each implementation.


## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.
