# Current checkpoint — v0.18.0 Simplified Inspection Workflow candidate (15 December 2026 WIB)

Owner requests removing analysis/risk/work orders, retaining normal inspection, independent approval and simple repair/reinspection. New candidate built on accepted v0.17.1 checkpoint (owner reported all tests PASS, expected 696). One additive migration, existing records preserved, web/Android follow-up and legacy route/reminder retirement. Manager web approval unchanged; manager follow-up online in Android, Inspector normal recheck task. Advanced KPI and its legacy report export retired; basic dashboard, operations monitor and asset recap CSV retained. No secret/native Android/plan snapshot changes. Mobile 0.18.0+180. Target 702 backend tests (not executed here), 2 new Flutter tests. Static verification only; require local runtime and device UAT before tagging. Read docs/releases/v0.18.0.md and docs/NEXT_TASK.md. Historical guidance below is superseded where conflicting.

---

# Current debt register — v0.17.1

| Priority | Open issue | Required resolution |
|---|---|---|
| P0 | Deployment commercial flags/mapping unknown, previous unmapped tenants | Explicit mapping, cutover check, quota/lifecycle UAT and approval |
| P0 | Current MariaDB, security and restore not evidenced | Staging race/load/integration, security checks, verified backup restore |
| P0 | FCM OAuth/device registration not delivery, actual scheduler/mail | Live delivery/retries, duplicate prevention, retention monitoring |
| P0 | Signed release physical upgrade not evidenced | Analyzer/test/device UAT, apksigner, preserve pending reports |
| P0 decision | Offline evidence approval not official completion/KPI | Owner agrees pilot limitation or approves separate reconciliation |
| P1 | Foreground queue, no offline first login, online-only profile | Verify recovery, no fake data; background sync optional design later |
| P1 | Polling operations, fixed route, GPS/device trust | Pilot performance, no tamper-proof claim |
| P1 | Manual payment proof retention and refunds/gateway deferred | Terms and operational process before customer onboarding |
| P1 | OpenAPI/Postman older than current routes | Reconcile machine-readable docs before external integrations |
| P2 | Further modules, SSO/iOS/IoT and advanced analytics | Post-release |

See PRODUCTION_READINESS.md. Prior debt below is historical; not all older items remain open.

---

# Historical reference — earlier snapshots; superseded where conflicting

# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

New debt: no enforcement/usage, no actual invoice/past_due, no public signup, latest 25 event summaries per type (complete DB retained; full history UI later), no bulk mapping, 250 live/future grant cap, MariaDB DDL/runtime and races unverified here. Existing repeated brand_asset_invalid and brand_asset_conflict locale keys in both languages predate alpha.2 and are preserved to avoid unrelated wording change; audit key count uses unique keys. Review later.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.1 residual design and verification

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

PHP lint/runtime + actual migration and MariaDB concurrency locally pending. Operator privileged DB users can mutate rows; app immutability + read-only anomaly check not cryptographic tamper-proof. UI shows latest 25 events, DB retains all. Registry version evolutions require explicit compatibility; current version 1 only, no automatic backfill. Limit units/price and sale terms require customer policy approval; no assignment until alpha.2. No unreviewed dependency.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Reporting residual limitations and open SaaS debt

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

Profile user-confirmed; numeric details not supplied. No speculative index changes. Fixed text PDF/no embedded font, current locations/PIC, group caps, no scheduled/raw unlimited exports retained. Commercial mapping, coverage, storage quota/concurrency, lifecycle, privacy and production gates open.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Alpha.4 active reporting verification/debt

MySQL/MariaDB query plan, representative tenant-scale latency, concurrency snapshot validation, Excel and PDF real runtime verification remain pending. No new index without evidence. Review tenant/due_at for inspection_tasks, tenant/opened_at for corrective_findings, tenant/created_at for work_orders and tenant/join-key indexes using EXPLAIN and observed load; existing composite indexes may already suffice. Fixed ReportExportWriters and ReportPdfWriter deliberately avoid adding dependencies or temp-file retention; no rich PDF layout, font embedding, historical snapshot, scheduled exports or unlimited row-level detail. Assess full Unicode PDF and external output library if feature requires it; do not replace without format/security regression. No unresolved feature regression claimed PASS.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.3 remaining verification and performance items

Standalone Python SQLite executed exact grouped CTE SQL and existing aggregate queries against synthetic fixtures with duplicate cross-tenant identifiers. Exact alpha.2 predicates matched, scope/count/risk/SLA/bounds/privacy checked. PHP CLI/Composer/vendor absent; PHP lint, Laravel 412-target regression, UI/Blade/hydration, localization audits and 24 UAT pending locally. DB compatibility: CTE runtime/EXPLAIN on actual MySQL/MariaDB must be verified; no row-by-row query fanout, but grouping scans still potentially expensive on high volume. Profile representative safe disposable data, index/snapshot decisions in alpha.4. Rate and counts share server UTC timestamp, not an atomic transaction snapshot. Only current membership/current assignment/area; no historical PIC or location attribution. Location 50-row cap, PIC 50-row cap and top-five attention queue are intentional presentation limits. Per-view selection skips irrelevant optional CTEs but still calculates base operational metrics. No exports, arbitrary column selection or saved presets yet; explicit export whitelist/authorization in alpha.4.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.2 open verification and bounded reporting debt

Standalone fixture checks verified exact SQL on SQLite, but PHP/Composer/vendor unavailable in patch environment; local PHP lint, Laravel 393-test target, strict locale audits and 20 UAT checks pending. MySQL runtime/EXPLAIN with representative data, composite index review and latency/load profile required before stable. Aggregates share a captured UTC clock but are not an atomic database snapshot; simultaneous changes can make totals and trends differ during a refresh. Current location/role and current status only, not reconstruction as-of historical dates. Readiness uses latest approval existence, not certificate validity/expiration (not defined). Existing FindingAnalytics opened-date cohort differs from WO created-date cohort; SLA reconciliation requires matching population. 50-type cap is presentation only. Future/open anomalous timestamps and invalid status surface warnings; no inference of historical state. Keep no new dependency or migration until justified. Fix any local failure before alpha.3.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.1 verification debt (additional)
- D17 remains open: manager aggregate uses two independent SELECTs and one captured UTC calculation time, not an atomic consistent snapshot or historical time-travel. Validate MySQL EXPLAIN/representative volume and concurrent changes during reporting before release; no index migration yet.
- Alpha.1 runtime gate: execute PHP lint, 14 new PHPUnit methods, full 377 tentative regression, app/vendor locale audit and actual mobile/role/tenant browser UAT before checkpoint. Static raw SQL fixture cannot certify Laravel runtime/Livewire/MySQL behavior.

---

# Open technical debt and commercial dependencies
All original D01–D18 remain open except where future evidence demonstrates closure. D17 report snapshot/export/query work is P0 for v0.9 release quality; D18 subscription now P0, API/mobile P1, offline P2. Promote monitoring, scheduler and query/load hardening to commercial gate. No automatic closure from docs.
| ID | Priority | Risk / closure evidence |
|---|---|---|
| D19 | P0 | Entitlement bypass across policy/service/Livewire/jobs/export/API; unregistered feature and revoked membership matrix PASS |
| D20 | P0 | Atomic users/locations/assets/templates/storage quotas including reservations/bulk/import and current-read locks; disposable MySQL parallel test + reconciliation |
| D21 | P0 | Legacy tenant subscription mapping, downgrade and disabled-feature completion rules; migration rehearsal and actual denial/retention tests |
| D22 | P0 | Public auth and verified provisioning, duplicate requests, slug race, Turnstile outage, abuse, terms/privacy; adversarial UAT + DB rollback tests |
| D23 | P0 | Trial UTC expiry independent of scheduler, grace/read-only/suspend transitions and reminders; clock-boundary tests |
| D24 | P0 | Manual invoice immutable, payment double approval/replay, currency mismatch, private proof; transaction and audit tests |
| D25 | P0 | SMTP TLS/verification/reset/notification delivery, scheduler/worker, failure/retry, monitoring; staging drill |
| D26 | P0 | Privacy terms, retention/deletion, refund/tax and billing operations; approved explicit business/legal policies before customer acceptance |
| D27 | P0 | Public deployment isolation from PatroliQR, backup/restore, load/EXPLAIN, dependency security, actual pilot |
| D28 | P1 | API/mobile token/revocation and safe device evidence; feature parity and mobile UAT or defer |
| D29 | P2 | Offline synchronization, advanced gateway/WhatsApp/integrations after release if not stable |
| D30 | P1 | Two empty tracked-looking source artifacts (backend/1, and backend/2027-01-31,) investigate cleanup in own reviewed patch; no change here |

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Technical debt register
All items open unless independently verified. P0 blocks production; P1 required before broad rollout; P2 improvement. Owner: project maintainer until assigned.

| ID | Priority | Risk / work | Closure evidence |
|---|---|---|---|
| D01 | P0 | MySQL concurrent preference, task, review and WO updates; deadlocks and first-write races | Disposable MySQL parallel tests |
| D02 | P0 | Tenant scope bypass via raw SQL, bulk operations, Livewire hydration and revoked membership | Independent adversarial tests and code review |
| D03 | P0 | GPS spoofing/replay; browser mock flag unavailable | Threat model, replay controls and device validation |
| D04 | P0 | Backup/restore, disaster recovery, secret rotation, TLS, least privilege | Restore drill and deployment evidence |
| D05 | P0 | Private evidence and branding storage, retention, hash verification, historical evidence durability | Access tests, retention policy and recovery drill |
| D06 | P0 | Dependency and penetration testing, rate limits, auth/session hardening | Security report and remediated findings |
| D07 | P1 | UI audit checks counts/min/max not cryptographic history or all file bytes | Stronger integrity verification and tamper tests |
| D08 | P1 | Query profiling, repeated fresh authorization queries, N+1 and report scaling | MySQL EXPLAIN and measured load; no cross-request auth cache |
| D09 | P1 | Scheduler explicit tenant/actor, job isolation and missed occurrence recovery | Scheduler operational tests |
| D10 | P1 | Task/version and event task/execution consistency; raw insert paths | Composite constraint review and negative tests |
| D11 | P1 | Base64 evidence storage and immutable historical archive | Private object storage migration plan and tests |
| D12 | P1 | Locale monitoring not universal, dynamic labels, external log context, tenant timezone | Runtime coverage and privacy audit |
| D13 | P1 | Browser storage and appearance behavior across devices, accessibility | Browser matrix and WCAG review |
| D14 | P1 | Platform customization policy config-only, admin visual preferences intentionally absent | Explicit product decision or separately approved feature |
| D15 | P1 | Stale checklist grants, repeated findings dedup, escalation | Lifecycle tests and notification milestone |
| D16 | P1 | Monitoring, alerting, audit retention and incident response | Operational runbooks and alert drill |
| D17 | P2 | Report snapshot semantics, export size, indexes and timezone presentation | v0.9.0 measured acceptance |
| D18 | P1 | API, mobile, offline idempotency and subscription not implemented | Future milestone acceptance |
