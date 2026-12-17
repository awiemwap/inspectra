# Current checkpoint — v0.18.0 Simplified Inspection Workflow candidate (15 December 2026 WIB)

Owner requests removing analysis/risk/work orders, retaining normal inspection, independent approval and simple repair/reinspection. New candidate built on accepted v0.17.1 checkpoint (owner reported all tests PASS, expected 696). One additive migration, existing records preserved, web/Android follow-up and legacy route/reminder retirement. Manager web approval unchanged; manager follow-up online in Android, Inspector normal recheck task. Advanced KPI and its legacy report export retired; basic dashboard, operations monitor and asset recap CSV retained. No secret/native Android/plan snapshot changes. Mobile 0.18.0+180. Target 702 backend tests (not executed here), 2 new Flutter tests. Static verification only; require local runtime and device UAT before tagging. Read docs/releases/v0.18.0.md and docs/NEXT_TASK.md. Historical guidance below is superseded where conflicting.

---

# Current contract — v0.17.1
Actual backend/routes/api.php, controllers and docs/api/v1.md active appendix supersede historical descriptions. API v1 unchanged by this checkpoint. Markdown covers field/patrol/push/offline and asset profile; old OpenAPI/Postman artifacts historical partial coverage only, reconcile before external use. HTTPS bearer, tenant/role/plan and safe replay remain required.

---

# Historical reference — earlier snapshots; superseded where conflicting

## Current checkpoint — v0.15.0 Flutter Online Inspection MVP candidate (14 December 2026 WIB)

Product Owner reports v0.14.3 successful and all tests PASS; exact count/log not supplied. Full source package based on retained v0.14.3 source. All 521 backend files (55 migration files) byte-identical; no new database, business, API, role or web UI changes. Android-first Flutter source under mobile/ uses existing API v1: secure origin/tenant/user-bound session, explicit HTTPS or private debug HTTP, device revocation, read-only assets/QR/findings/work orders, assigned Inspector list, actual fresh foreground GPS + QR start/resume/submit, pinned dynamic checklist all scalar types, camera evidence and self-drawn signature, separate revisioned evidence, exact operation UUID replay in memory. EN/ID Material 3. No online API auto-enable or mapping, no offline persistence/sync, no iOS, no APK, no signing. Native Android source overlays + one-time safe SDK platform bootstrap; user must generate native scaffold, pubspec.lock, run flutter analyze/test and build on laptop. 14 Flutter tests prepared, 32 UAT; backend count unchanged (historical conditional 658), not an assertion of runtime PASS. Static checks and simulated Bash scaffold no-overwrite test only; PHP/Flutter SDKs/Gradle/physical device unavailable here. See docs/releases/v0.15.0.md and mobile/README.md for full installation, commercial setup, APP_URL, UAT, commit and rollback. Next v0.16.0 production hardening and pilot after actual mobile + web acceptance; conditional v1.0. Earlier checkpoints retained, superseded where conflicting.

---

## Current checkpoint — v0.14.0 REST API & Authentication Foundation candidate (14 December 2026 WIB)

Product Owner reported v0.13.0 + hotfix.1 acceptance: **604 automated tests / 3018 assertions PASS** (212.23 s), 1104 app localization keys and 69 vendor files / 1107 keys zero errors/warnings, UI/SaaS/catalog/subscriptions/outbox/invitations/billing audits clean (4 plans/4 versions; mapped 1/unmapped 2; billing/invitation/outbox counts zero), scheduler and Blade cache PASS. This is user-reported; MariaDB concurrency, UAT coverage and Git tags not independently verified. One v0.14.0 candidate upgrade ZIP adds tenant-bound opaque hashed bearer authentication, device revoke/logout, fresh role/tenant/credential/commercial checks, API-specific checklist grants, assigned online task start/draft/evidence/submit reusing existing validation and evidence services, operation UUID idempotency + state revision, read-only assets/QR/findings/work-orders, audit and emergency revoke CLI. API OFF by default; explicit mapped tenant with api.external, no implicit activation, API quota/feature checks even when web enforcement OFF. Three additive tables, no dependency updates, no localization key changes. 30 new MobileApiTest methods; target 634 not a PASS claim. Local runtime/SQLite/MariaDB/concurrent/browser and security acceptance required. Read docs/releases/v0.14.0.md (32 UAT), docs/api/v1.md, v1.openapi.json and Postman collection. Next after acceptance v0.15.0 Flutter online MVP, v0.16 pilot/hardening, conditional v1.0; no production certification. Previous historical instructions below superseded where conflicting.

---

# Alpha.1 no public API contract change

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

Internal authenticated Filament admin web page only, no public catalog API/pricing/registration. Plan version ID future lifecycle reference, no client-trusted entitlement.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Accepted internal report contract

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

Existing POST /app/{tenant}/report-download is web-session route, not public REST API. No new API/billing route. Future verify per-format commercial feature and lifecycle on generation and delivery; scope token is not entitlement.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Alpha.4 internal web delivery contract

No public/API workflow change. POST /app/{tenant}/report-download, named inspectra.reports.download, web session and CSRF. Scope encrypted token from current applied KPI report (not a bearer auth credential), format csv|xlsx|pdf; other supplied values ignored. Role and tenant checked afresh. Success returns attachment with private no-store and real format MIME; malformed/expired/cross-subject scope denied (403), foreign tenant/area denied, invalid format/scope filter validation, limit 422, throttle 429, unsupported snapshot 503/nested 409. No GET download, stored report or external service. Authenticated locale chosen by existing global user preference. Refresh or reapply filters after token expiry. See release UAT.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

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
