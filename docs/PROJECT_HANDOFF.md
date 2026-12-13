<!-- Latest checkpoint: v0.10.0-alpha.3 enforcement preview; see docs/releases/v0.10.0-alpha.3.md. Default OFF; complete alpha.3.1 coverage before cutover or quota. 500 baseline owner-reported; 502 expected, unverified. -->
# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

Current scope and acceptance gate here supersede historical alpha.1 status. Read docs/releases/v0.10.0-alpha.2.md.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Active project handoff — v0.10.0-alpha.1

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

Source inventory: app/Services/Saas/SaasRegistry.php, PlanCatalog.php, app/Filament/Pages/SubscriptionPlans.php, app/Console/Commands/AuditSaasCatalog.php, resources/views/inspectra/subscription-plans.blade.php, database/migrations/2026_12_13_170000_create_subscription_plan_catalog.php, tests/Feature/SaasPlanCatalogTest.php, lang/en and lang/id inspectra-ui.php. AdminPanelProvider already discovers pages; no provider modification.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Authoritative handoff — v0.9.0 Development Stable

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

v0.9.0 delivers manager-only inventory, approved inspection compliance and trend, assessment/open-risk readiness, corrective findings, work-order/SLA, executive priority, site/building/floor/area and PIC rollups, shared applied UTC period/area/report filters, CSV/XLSX/PDF aggregate exports, private delivery, report snapshot and profiling. Owner/admin/supervisor via inspections.verify; existing inspector/viewer roles unchanged. Current area/PIC, not historical location or physical safety certification. Null rates distinct from zero, current vs cohort and unknown/anomaly counts. Per-request snapshot, not a frozen previous page. Encrypted actor/tenant-bound scope 15 min, POST with auth/CSRF/throttle, fresh authorization before/during/after encoding, private no-store, no persisted exports. 50 groups/table and top 5 priorities with truncation notes. PDF text-only with unsupported Unicode shown as [U+XXXX]; CSV/XLSX text alternatives, XLSX visibly replaces XML-invalid controls. XLSX typed text IDs and numeric rates; CSV formula guard. No migration or new dependencies throughout v0.9.

Record alpha.4 and stable Git hashes. Use fresh actual committed source rather than stale archive. Windows Git Bash /c/Projects/inspectra/backend, /c/php84/php.exe, Laravel 13/Filament 5/Livewire 4/MariaDB. SQLite :memory: and empty DB_URL pre-migration test guard. Never destroy inspectra_dev; disposable DB for concurrency.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Active handoff — alpha.4 (13 December 2026)

Alpha.3 local acceptance (13 December 2026): Product Owner reported 412/412 automated tests and 24/24 UAT PASS. User confirmation, not an independently rerun suite or separately supplied log. Verify alpha.3 commit and tag before applying this patch.

Alpha.4 source patch prepared. Added 25 ReportExportTest methods: expected targeted 25/25 and full regression 437 (412 + 25), NOT reported PASS. 27 EN/ID additions: target app audit 827 keys (800 + 27, if baseline unchanged), vendor 1107 unchanged. PHP lint, Laravel tests, localization/integrity audits, actual MySQL/MariaDB profile, downloads and browser UAT remain local gates. Do not mark v0.9.0 stable until all are satisfied.

Manager-only KPI Dashboard exports (CSV, genuine OOXML XLSX, text PDF) reuse PerformanceDashboard, ReportFilters and applied filters. Each file is recalculated in its own read snapshot; matching report scope does not mean frozen metrics from a previously rendered page. Snapshot read-only mode where supported; authorization before, during, and after snapshot/encoding; native private POST downloads, encrypted scope expires in 15 minutes. No migration, package, API workflow, public export storage or entitlement-engine changes. Aggregate report limits remain 50 groups per table and top 5 priority groups; note truncation. PDF uses fixed text-only A4, no embedded Unicode font; unsupported characters shown as U+ notation. CSV and XLSX preserve UTF-8 except XML-invalid controls replaced visibly in XLSX. XLSX (not CSV) guarantees typed text/leading-zero identifiers and numeric cells.

Read docs/releases/v0.9.0-alpha.4.md for copy/paste installation, tests, profile, 28-step UAT and release gate. Stop for failure; supply exact output and fix alpha.4 before stable. No deployment or v0.10.0 until stable acceptance; entitlement/trial/self-registration scope remains on roadmap.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Current handoff — v0.9.0-alpha.3 source patch

Alpha.2 local acceptance (13 December 2026): Product Owner reported 393/393 automated tests and 20/20 UAT PASS. This is user confirmation, not an independently rerun suite or separately supplied terminal log. Alpha.1 earlier evidence: 377 tests and 16/16 UAT PASS. Verify local commit/tag status before applying the next patch; never move stable tags.

Alpha.3 source patch implemented; PHP lint, Laravel automated tests, strict localization audits, MySQL runtime and browser UAT remain pending locally. Added 19 PerformanceDashboardTest methods; expected full regression 412 tests (393 + 19). Added 35 EN/ID keys; target app audit 800 keys if the accepted alpha.2 catalog has 765. No schema, dependency, route/provider registration, entitlement code or business workflow changes.

Existing manager-only KPI Dashboard now has executive indicators/percentage bars, deterministic top-five attention locations, current site/building/floor/area rollups, PIC workload and completion rollups, and shared report-type/location-level allowlists alongside the existing validated UTC date/area filters. Default All preserves alpha.2 details. Location level controls aggregation, not an additional hierarchy-wide filter. Area-level focus drill-down reuses the same guarded applied area filter.
- app/Services/ReportFilters.php: report_type allowlist all/executive/inventory/inspections/findings/work_orders/location/pic; location_level site/building/floor/area. Existing DashboardKpi date/tenant-owned area rules apply. All values strict; no arbitrary SQL, fields or templates. Alpha.4 export columns/formats require a separate explicit allowlist, not implemented here.
- app/Services/DashboardKpi.php and OperationalDashboard.php: unchanged aggregate definitions, additional current area/PIC cohort projections and shared fixed finding/WO cohort SQL/bindings. No lifecycle/dashboard write.
- app/Services/PerformanceDashboard.php: calls OperationalDashboard with same trusted filter/clock; two bounded CTE queries group only if relevant to selected view; final fresh auth/actor validation. Location groups by stable hierarchy IDs using tenant-qualified parent joins; current assets, due task counts, opened findings, WO-created items. Group % uses group numerator/denominator, not average. Current assignment PIC: task assigned_user_id and WO assigned_user_id; active tenant membership names only; unknown/inactive/foreign and unassigned separated; no finding-PIC performance inferred.
- KpiDashboard: retains default dashboard and navigation, original filter inputs/search, adds locked applied reportType/locationLevel, validated apply and reset, authorized focusArea drill-down. Existing Blade sections retained and conditionally shown, executive above original sections, rollup views.
- tests/Feature/PerformanceDashboardTest.php: 19 methods, SQLite :memory: guard before migration; 35 EN/ID catalog additions.
- Static fixture SQL verified all four hierarchy levels, area/tenant/empty, PIC groups, reconciliation, priority, bounds and persistent SLA. Actual PHP/runtime not executed here.
- Next alpha.4 ONLY after alpha.3 412 expected tests, strict localization/UI audit and 24/24 targeted UAT PASS. Alpha.4 covers authorized CSV/XLSX/PDF, private delivery, security/performance, MySQL profile/snapshot review and final stable gate. No SaaS entitlement/self-registration/billing until v0.10 plan.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Current handoff — v0.9.0-alpha.2 source patch

Alpha.1 local acceptance evidence (13 December 2026): user confirmed browser UAT 16/16; supplied terminal transcript shows DashboardKpiTest 14/14 (83 assertions), full suite 377/377 (1463 assertions), application localization 699 keys, 0 errors/review candidates; vendor localization 1107 keys, 0 errors/warnings. These are user-run results, verified against the supplied output; they were not rerun in the patch environment. Local Git commit/tag state still needs verification.

Alpha.2 source patch prepared; local PHP lint, automated suite, localization audits and browser UAT still pending. 16 new OperationalDashboardTest methods; expected full suite 393 tests (377 + 16), not a reported PASS. No migration, dependency, default Dashboard or business workflow changes. Next alpha.3 only after alpha.2 acceptance.

Extend the existing manager-only KPI Dashboard with current asset readiness and category/type counts, due-month trends, opened-date finding/risk cohort, and work-order-created item/SLA cohort. Fresh tenant authorization, same validated UTC date/area filter and report clock. Current inventory/readiness do not change with date range. Area means asset current area; this is not a historical location or atomic snapshot. All counts are read-only; no physical safety certification.
- app/Services/DashboardKpi.php shares fixed task aggregate and approved-review SQL, preserving alpha.1 semantics.
- app/Services/OperationalDashboard.php builds readiness, inventory groups, monthly trend, findings and work order rollups. All raw joins match tenant_id and existing unique keys; no evidence detail retrieval.
- KpiDashboard existing guarded getViewData uses OperationalDashboard; appended localized read-only Blade sections, 66 keys in each catalog.
- tests/Feature/OperationalDashboardTest.php: 16 methods, in-memory SQLite fails closed pre-migration.
- No new routes/providers, no CRUD, no entitlement engine; keep separate FindingAnalytics / WorkOrderSla behavior untouched. Current reporting semantics and static outputs detailed in release notes.
- Next: local gate → Git checkpoint → alpha.3 grouped location/PIC rollups, executive dashboard, allowlisted shared report filters. Alpha.4 exports plus security/performance and stable preparation. SaaS entitlements, self-registration/free trial, billing remain planned; no change to December 31 conditional target.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Current handoff — v0.9.0-alpha.1 source patch, local verification pending
Code baseline v0.8.1 stable plus Planning Update, and this incremental implementation. Local source not independently verified after installation. Actual additions:
- backend/app/Services/DashboardKpi.php: authorize via inspections.verify, validated dates/area, bounded tenant area options, current inventory and fixed aggregate SQL (tenant+key joins) using latest submission and verified approval.
- backend/app/Filament/Tenant/Pages/KpiDashboard.php, resources/views/inspectra/kpi-dashboard.blade.php, TenantPanelProvider registration (default Dashboard unchanged); locked applied filters and user+tenant subject guard for mount/hydrate/actions/render.
- Existing EN/ID inspectra-ui.php catalogs extended with 39 key pairs; new DashboardKpiTest (14 methods, expected total 377). No changes to existing tests, schema, dependencies, admin panel, FindingAnalytics, WorkOrderSla or business services.
Static verification: exact raw task aggregate SQL tested on standalone SQLite memory fixture (6 scenario groups), catalog key/placeholder parity and existing values conserved; provider diff only registration. PHP/Composer/vendor unavailable, so PHP lint, Laravel test suite, actual localization artisan audits and browser UAT NOT executed. MySQL query plan/load and snapshot semantics remain open. SQL checks are not Laravel tests.
Active task: local install/verification checkpoint in docs/releases/v0.9.0-alpha.1.md and NEXT_TASK. If PASS, proceed alpha.2 combined readiness/compliance/findings/risk/WO/SLA; if failure, diagnose actual output first. Current development branch remains alpha, not stable or production ready. All SaaS specs and accelerated release target retained unchanged.

---

# Current handoff — v0.9.0 Planning, 13 December 2026
Code baseline v0.8.1 Development Stable (12 Dec); user-reported 363/363 automated tests, 96/96 final UAT, 0 UI integrity anomalies, 660 application translations 0 errors/candidates, 1107 vendor 0 errors/warnings. Stable tag/push verify locally. No production readiness nor runtime re-execution claimed.
Source and separate stable documentation unpacked; shared Markdown contents match after newline normalization. Actual code takes precedence: composer.lock Laravel v13.46.0, Filament v5.12.5, Livewire v4.4.12; /admin, /app/{tenant}, welcome and private branding route; no API routes/commercial registration, entitlements or billing. Existing subscription.manage is role-only. User has email_verified_at but does not implement MustVerifyEmail in source. Existing TenantPermissions inspections.verify = Owner/Admin/Supervisor, reports.view includes Viewer, dashboard.view all roles. Actual finding states open/closed, WO item assigned/in_progress/remediated/verified; historical conceptual state list is not schema. Source has distinct approvals with inspection_reviews.reviewed_at, decision approve/return; no need to infer completion from submission. Existing UI preference migration generates names dynamically; older source inventory omission corrected in DATABASE_SCHEMA. No standalone full dashboard, only default Filament Dashboard and existing FindingAnalytics/FindingAnalyticsPage. Source archive includes two empty backend files named 1, and 2027-01-31, (not modified; inspect accidental tracked artifacts before release).
Code source reviewed: backend app/Tenancy, Models, Services, Providers/Filament, Support/Ui, migrations and PHPUnit configuration/representative guards. Source archive contains no vendor; runtime not attempted. No business source modified.

## Working environment
C:/Projects/inspectra (backend subdir); Windows Git Bash, /c/php84/php.exe, MySQL inspectra_dev, Node 24/Vite. Automated tests SQLite memory with pre-migration safety guard, never destructive dev commands. GitHub awiemwap/inspectra. Production Debian 12/Nginx/Cloudflare Tunnel planned; isolate PatroliQR. No secrets in archive or commits.

## Resume
Read AGENTS, NEXT_TASK, ROADMAP_v0.9.0, architecture/schema/security/tenancy/business/API/UI/coding standards. New master commercial decisions in four new specs and ACCELERATED_RELEASE_PLAN, source baseline preserved. Apply docs-only ZIP and Git checkpoint; then alpha.1 KPI engine. No premature entitlement implementation. See old release notes for earlier history; old roadmap numbering superseded. Deadline 31 Dec conditional; P0 secure web before P1 API/mobile. No tag move. All code changes require new incremental ZIP/tests/lint/targeted UAT and local PASS.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Current authoritative checkpoint — v0.8.1 development stable (2026-12-12)

Alpha.7 user-reported local results: 363/363 automated tests, 96/96 final UAT, zero UI integrity anomalies, 660 application translation keys (zero errors and hardcoded candidates), 1107 vendor keys (zero errors/warnings). Alpha.6.3 includes Hotfix.1 correcting the test exception namespace. These are user-reported results, not independently rerun in this documentation build. Historical pending/target statements below are retained for traceability and superseded by this checkpoint. Stable tag is pending user commit/tag/push. Development stable is not production certification. Next: v0.9.0-alpha.1, read docs/PROJECT_HANDOFF.md and docs/ROADMAP_v0.9.0.md. No business source changes in this documentation package.
## Working environment
Monorepo C:/Projects/inspectra, backend Laravel 13.46 / Filament 5.12.5 / Livewire 4.4.12 (last recorded versions; verify composer.lock). Windows Git Bash, PHP 8.4 at /c/php84/php.exe, MySQL inspectra_dev, Node 24, Vite. Remote https://github.com/awiemwap/inspectra.git. Local artisan serve on 127.0.0.1:8000; production Debian 12/Nginx/Cloudflare Tunnel planned, not deployed by this package. Do not disturb PatroliQR. Never commit .env, credentials, vendor or private evidence.
## Read order
AGENTS.md, this handoff, NEXT_TASK, ARCHITECTURE, DATABASE_SCHEMA, BUSINESS_RULES, TENANCY_RULES, SECURITY_RULES, API_CONTRACT, UI_GUIDELINES, ROADMAP_v0.9.0, TECHNICAL_DEBT, PRODUCTION_READINESS. Inspect actual migrations, services, policies and tests before coding. Earlier handoffs and release notes are historical.
## Implemented baseline
v0.1 tenancy (32 tests); v0.2 locations (50); v0.3 assets (80); v0.4 QR (103); v0.5 templates (145); v0.6 scheduling (194); v0.7 execution (238); v0.8 corrective actions (265); v0.8.1 UI (363). Platform /admin and tenant /app/{tenant} are distinct. Shared database tenant scope and composite FKs, fresh active membership, explicit permission gates. Site/building/floor/area; asset type dynamic attributes; QR revocation; published version pinned to assignment/task; recurring UTC tasks; assigned inspector GPS/QR validation; evidence and immutable submission manifests; independent verification; corrective finding risk/plan revisions; grouped work orders, SLA, evidence attempts, verification and analytics. Do not infer readiness from score or treat remediated as verified. REST/mobile/offline/subscriptions remain future work.
## UI baseline
Four presets corporate/minimalist/professional/compact; sidebar/top; light/dark/system; comfortable/standard/compact. Platform settings, tenant branding and user preference layers. Global en/id language; tenant-specific visual preferences; admin theme platform-only. Owner policy intersected with platform config; default tenant permits appearance/density. Corporate primary color, logo, favicon, name, tagline and attribution protected. Private normalized branding assets; revision/audit history; no arbitrary executable themes. Use existing translation catalogs, token CSS, resolver and components. See source inventory.
## Workflow
One incremental ZIP per milestone; inspect exact source, preserve unrelated files, PHP lint, ZIP integrity, local runtime tests and UAT, Git checkpoint only after PASS. Never claim unexecuted tests passed. Use SQLite :memory: safety guard before migration in tests; never run test migrations on inspectra_dev. No new dependency or schema without justification. User executes local commands. Ask for fresh git archive if local source differs from reconstructed baseline.
## Opening prompt for new chat
See START_NEW_CHAT.md. Upload current git archive and this documentation ZIP, not secrets or vendor. Begin Alpha.1 only; do not implement all ten stages at once.


## v0.10.0-alpha.3.1 candidate update
Baseline 502 PASS (user verified); candidate target 506, runtime pending. See docs/releases/v0.10.0-alpha.3.1.md for scope, limitations and UAT. Keep enforcement disabled outside development validation. Do not advance to quota enforcement until acceptance.
