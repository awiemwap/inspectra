# v0.9.0 completed — alpha.1 through alpha.4 accepted

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

v0.9.0 delivers manager-only inventory, approved inspection compliance and trend, assessment/open-risk readiness, corrective findings, work-order/SLA, executive priority, site/building/floor/area and PIC rollups, shared applied UTC period/area/report filters, CSV/XLSX/PDF aggregate exports, private delivery, report snapshot and profiling. Owner/admin/supervisor via inspections.verify; existing inspector/viewer roles unchanged. Current area/PIC, not historical location or physical safety certification. Null rates distinct from zero, current vs cohort and unknown/anomaly counts. Per-request snapshot, not a frozen previous page. Encrypted actor/tenant-bound scope 15 min, POST with auth/CSRF/throttle, fresh authorization before/during/after encoding, private no-store, no persisted exports. 50 groups/table and top 5 priorities with truncation notes. PDF text-only with unsupported Unicode shown as [U+XXXX]; CSV/XLSX text alternatives, XLSX visibly replaces XML-invalid controls. XLSX typed text IDs and numeric rates; CSV formula guard. No migration or new dependencies throughout v0.9.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Active roadmap — alpha.3 accepted, alpha.4 prepared (13 December 2026)

Alpha.3 local acceptance (13 December 2026): Product Owner reported 412/412 automated tests and 24/24 UAT PASS. User confirmation, not an independently rerun suite or separately supplied log. Verify alpha.3 commit and tag before applying this patch.

Alpha.4 source patch prepared. Added 25 ReportExportTest methods: expected targeted 25/25 and full regression 437 (412 + 25), NOT reported PASS. 27 EN/ID additions: target app audit 827 keys (800 + 27, if baseline unchanged), vendor 1107 unchanged. PHP lint, Laravel tests, localization/integrity audits, actual MySQL/MariaDB profile, downloads and browser UAT remain local gates. Do not mark v0.9.0 stable until all are satisfied.

Manager-only KPI Dashboard exports (CSV, genuine OOXML XLSX, text PDF) reuse PerformanceDashboard, ReportFilters and applied filters. Each file is recalculated in its own read snapshot; matching report scope does not mean frozen metrics from a previously rendered page. Snapshot read-only mode where supported; authorization before, during, and after snapshot/encoding; native private POST downloads, encrypted scope expires in 15 minutes. No migration, package, API workflow, public export storage or entitlement-engine changes. Aggregate report limits remain 50 groups per table and top 5 priority groups; note truncation. PDF uses fixed text-only A4, no embedded Unicode font; unsupported characters shown as U+ notation. CSV and XLSX preserve UTF-8 except XML-invalid controls replaced visibly in XLSX. XLSX (not CSV) guarantees typed text/leading-zero identifiers and numeric cells.

Read docs/releases/v0.9.0-alpha.4.md for copy/paste installation, tests, profile, 28-step UAT and release gate. Stop for failure; supply exact output and fix alpha.4 before stable. No deployment or v0.10.0 until stable acceptance; entitlement/trial/self-registration scope remains on roadmap.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Active roadmap status — alpha.2 accepted; alpha.3 implementation prepared

Alpha.2 local acceptance (13 December 2026): Product Owner reported 393/393 automated tests and 20/20 UAT PASS. This is user confirmation, not an independently rerun suite or separately supplied terminal log. Alpha.1 earlier evidence: 377 tests and 16/16 UAT PASS. Verify local commit/tag status before applying the next patch; never move stable tags.

Alpha.3 source patch implemented; PHP lint, Laravel automated tests, strict localization audits, MySQL runtime and browser UAT remain pending locally. Added 19 PerformanceDashboardTest methods; expected full regression 412 tests (393 + 19). Added 35 EN/ID keys; target app audit 800 keys if the accepted alpha.2 catalog has 765. No schema, dependency, route/provider registration, entitlement code or business workflow changes.

Existing manager-only KPI Dashboard now has executive indicators/percentage bars, deterministic top-five attention locations, current site/building/floor/area rollups, PIC workload and completion rollups, and shared report-type/location-level allowlists alongside the existing validated UTC date/area filters. Default All preserves alpha.2 details. Location level controls aggregation, not an additional hierarchy-wide filter. Area-level focus drill-down reuses the same guarded applied area filter.

Grouped roadmap: alpha.1 accepted; alpha.2 accepted; alpha.3 implemented, acceptance pending; alpha.4 export formats + security/performance + stable final gate remains next. No stable or production-readiness claim, retain December conditional commercial target.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Active roadmap status — alpha.1 accepted; alpha.2 implementation prepared

Alpha.1 local acceptance evidence (13 December 2026): user confirmed browser UAT 16/16; supplied terminal transcript shows DashboardKpiTest 14/14 (83 assertions), full suite 377/377 (1463 assertions), application localization 699 keys, 0 errors/review candidates; vendor localization 1107 keys, 0 errors/warnings. These are user-run results, verified against the supplied output; they were not rerun in the patch environment. Local Git commit/tag state still needs verification.

Alpha.2 source patch prepared; local PHP lint, automated suite, localization audits and browser UAT still pending. 16 new OperationalDashboardTest methods; expected full suite 393 tests (377 + 16), not a reported PASS. No migration, dependency, default Dashboard or business workflow changes. Next alpha.3 only after alpha.2 acceptance.

Extend the existing manager-only KPI Dashboard with current asset readiness and category/type counts, due-month trends, opened-date finding/risk cohort, and work-order-created item/SLA cohort. Fresh tenant authorization, same validated UTC date/area filter and report clock. Current inventory/readiness do not change with date range. Area means asset current area; this is not a historical location or atomic snapshot. All counts are read-only; no physical safety certification.

Grouped roadmap remains alpha.1 foundation (accepted), alpha.2 four operational dashboards (verification pending), alpha.3 location/PIC + executive + shared report filters, alpha.4 exports/security/performance. Prior ten-increment historical sequence remains superseded.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.1 checkpoint — implementation package, 13 December 2026
Alpha.1 source implementation completed; local acceptance pending, so v0.9.0 not stable. DashboardKpi implements current inventory by area and due-cohort counts with approved latest independent review; all-due on-time denominator includes future deadlines explicitly, cancelled excluded. Approved rate is null if denominator zero or completed records lack valid final approval / status is unknown. Overdue includes known pending/in_progress/submitted tasks strictly before as-of. Completion unknown is separate. Area options search by name/code returns at most 200 matches plus selected area. Existing location is current asset area; no approval-as-of historical reconstruction nor consistent transaction snapshot claim.
Owner/Admin/Supervisor gate inspections.verify independently in service and page; default dashboard unchanged. No migration/dependency/entitlement engine. 14 tests pending local run, expected 377. After local PASS, proceed alpha.2 per grouped roadmap below. Assets readiness/risk, trends, WO/SLA, location/PIC/executive, exports belong to later increments.

---

# v0.9.0 Dashboard & Reporting (13–14 December target)
Baseline v0.8.1, 363 automated tests and 96 UAT user-reported. Preserve all tests/business code and v0.8.1 theme/localization. Read-only, real data. Accelerated grouping replaces old ten sequential increments; retain old coverage. No entitlement engine/schema change by default; expose a single authorization seam for v0.10.

| Increment | Scope | Gate |
|---|---|---|
| alpha.1 (first) | Central KPI query engine, dashboard foundation, UTC date/area filter, asset inventory/task counts and approved completion | Isolation, fresh authorization, invalid/foreign filter, boundaries, null denominator, cancellation, no mutation, bounded queries; localized responsive UI |
| alpha.2 | Readiness + inspection compliance + findings/risk + WO/SLA | Latest approved result, open risk, distinct rows, reconcile existing registry/CSV and SLA semantics, current vs cohort |
| alpha.3 | Location/PIC + executive dashboard + shared report filters | Tenant authorized names, unassigned bucket, rollups no duplication, role matrix, bounded chart/drill-down; allowlisted filters/report types |
| alpha.4 | CSV/XLSX/PDF exports + security/performance finalization | Match query filters, injection defense, private delivery, limits, PDF pagination/Excel types, MySQL profiling/index/snapshot review, full regression & UAT |

User confirms actual local PASS at every checkpoint; split any increment if risk warrants. No next increment on failure.

## Shared KPI contract (proposed UI, verified underlying source)
Initial authorization: TenantPermissions inspections.verify (owner/admin/supervisor only), fresh TenantContext for all data; existing dashboard.view broader, reports.view includes viewer, neither substitutes for manager analytics. Preserve existing panel access for other roles. Future role changes need tests.
- Date filter inclusive date input translated to UTC half-open [start 00:00, day after end 00:00); at most 366 calendar days; optional area ULID validated and tenant-owned; invalid 422/hidden foreign 404. Current inventory unaffected by date, location based on asset's current area (historical location snapshot not promised). As-of now UTC once per report. Validate filter each query/export, no client tenant_id.
- Aggregate by distinct IDs with tenant equality on every join. Scope to applicable area via current asset area. All raw tables explicitly scoped. No evidence/blob loading. Count 0 when no rows; ratio denominator 0 → null/N/A, missing evidence → unknown; surface anomalies instead of silent ready/complete. Each report labels current vs cohort, timestamp and UTC. Date/authorization applied consistently on drill-down. Do not count future due as overdue.
| KPI | Numerator/count | Denominator/cohort |
|---|---|---|
| Active inventory | distinct assets is_active=true | current all assets; area filter; active count vs total (ratio optional) |
| Readiness | active with latest approved inspection and no open corrective findings = assessed/no open findings, NOT certified safe | active assets current; unknown if no approved inspection, separately flag open high/critical risk regardless |
| Tasks due | distinct task.id status != cancelled | due_at UTC window, all status non-cancelled; cancelled separate |
| On-time compliance | completed task with approve review reviewed_at <= task.due_at (not submission timestamp); use approved revision | non-cancelled due-task cohort; show future due separately or label all-due rate; explicitly label denominator, mature-due rate if provided uses due_at <= as_of |
| Overdue | non-cancelled not completed, due_at < as_of | due cohort; completed late separately; submitted not verified |
| Findings | distinct corrective_findings status closed/current open; severity buckets incl unclassified | opened_at UTC cohort; closure rate closed/total; aging open as_of-opened_at; registry filters |
| WO/SLA | distinct items verified vs outstanding; SLA completed on time by remediated_at <= current due_at, recorded breach disqualifies | current/WO created cohort explicitly labeled; configured remediated items denominator for compliance, no SLA separate; preserve original due, breach, rework/attempt; remediation ≠ verification |
| Location/PIC | distinct assets/tasks/findings/items grouped by current hierarchy and authorized assigned user; unassigned/unknown separate | same cohort and filters, aggregate counts not sum of percentages; no double counting |

Existing actual inspection_reviews reviewed_at and decision approve/return, keyed by submission; InspectionSubmission::review sets completed on approval. CorrectiveFindingRegistry joins through submissions/tasks/assets/areas and visible task assignment. FindingAnalytics existing report uses opened_at UTC, area and max 10,000 rows; WorkOrderSla::state current remediation timing, not verification. Reuse existing services without changing contracts. For readiness latest approved review order by reviewed_at then stable ID tie-break; if ambiguous or stale data do not assert ready. Explicitly test return/re-submit and late approval.
- Report builder only allowlisted types/columns/filters, bounded rows (initial existing 10k ceiling or lower after profile), no arbitrary SQL, exports fresh permission/scope, CSV injection neutralization using existing csvCell where appropriate; XLSX input typed as text for untrusted values, PDF escaped/paginated. Dependency/license/security review before new packages. Private stored artifacts with expiry and authorized download; no public storage. Consistent snapshot semantics documented, no claim of atomic snapshot without implementation.
- Tests: cross tenant/user, revoked membership, role, invalid/stale filter, UTC boundaries and 366 days, empty/zero, duplicate joins, cancellations, approval timestamp vs submitted, current-vs-cohort, no write, query count/load, bilingual UX, output encoding/authorization. SQLite memory guard; separate MySQL profile/load. Full UAT and static verification at stable.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Current authoritative checkpoint — v0.8.1 development stable (2026-12-12)

Alpha.7 user-reported local results: 363/363 automated tests, 96/96 final UAT, zero UI integrity anomalies, 660 application translation keys (zero errors and hardcoded candidates), 1107 vendor keys (zero errors/warnings). Alpha.6.3 includes Hotfix.1 correcting the test exception namespace. These are user-reported results, not independently rerun in this documentation build. Historical pending/target statements below are retained for traceability and superseded by this checkpoint. Stable tag is pending user commit/tag/push. Development stable is not production certification. Next: v0.9.0-alpha.1, read docs/PROJECT_HANDOFF.md and docs/ROADMAP_v0.9.0.md. No business source changes in this documentation package.

---

# v0.9.0 Dashboard & Reporting — implementation roadmap

Baseline: v0.8.0 local stable, 265 automated tests and 90/90 final UAT reported by user. No production certification.

## Alpha.1 — Dashboard Foundation & KPI Engine
- Scope: Shared read-only query service, permission gate, tenant and UTC date filters, KPI definitions, empty states.
- Acceptance gate: Cross-tenant and unauthorized access, empty denominator, date boundaries, query counts.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.2 — Asset Readiness Dashboard
- Scope: Active inventory by category/type/location; latest approved inspection and outstanding risk; unknown readiness distinct from ready.
- Acceptance gate: Inactive assets excluded, missing inspection unknown, latest approved result only.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.3 — Inspection Compliance Dashboard
- Scope: Due task cohort, completed on time, overdue, cancelled separately; monthly trend.
- Acceptance gate: UTC boundaries, late completion, cancelled denominator, duplicate tasks.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.4 — Finding & Risk Dashboard
- Scope: Reuse FindingAnalytics; severity, aging, closure cohort, critical attention.
- Acceptance gate: Reconcile with registry and existing CSV; no duplicate counts.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.5 — Work Order & SLA Dashboard
- Scope: Outstanding items, verified completion, SLA breach, rework, deadline extensions.
- Acceptance gate: Recorded breach preserved, no SLA shown separately, partial closure.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.6 — Location & PIC Performance
- Scope: Site/building/floor/area rollups; current PIC and workload; names tenant authorized.
- Acceptance gate: No cross-tenant names, no double counting, unassigned bucket.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.7 — Executive Dashboard
- Scope: Unified KPI cards, charts, drill-down, role-specific views and priority queue.
- Acceptance gate: Role matrix, filter consistency, accessible mobile layout.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.8 — Report Builder & Filters
- Scope: Allowlisted report types, columns, date/location filters, pagination and saved presets if justified.
- Acceptance gate: Reject arbitrary SQL/columns, enforce scope on every request.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.9 — PDF, Excel & CSV Reporting
- Scope: Server-side export with bounded rows, private delivery, CSV injection defense; choose dependencies after review.
- Acceptance gate: Export matches filters, authorization, spreadsheet safety, PDF pagination.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Alpha.10 — Security, Performance & Finalization
- Scope: Query profiling, index review, consistent report snapshot, regression and documentation.
- Acceptance gate: MySQL runtime and concurrency checks, cross-tenant tests, load test and UAT.
- Deliverable: incremental ZIP, release notes, automated regression tests and browser UAT. No next stage until gate passes.

## Shared contracts
- Use existing tenant context and server-side permissions; start manager-only (`inspections.verify`), expand roles only with explicit policy and tests.
- Read-only metrics; no status changes on render/export. Explicit UTC cohort and current-state semantics, tenant-local presentation later.
- Null denominator displays N/A; distinguish unknown from zero. Use aggregate SQL and bounded drill-down; no raw user SQL.
- Proposed compliance denominator: non-cancelled due tasks in period; numerator completed by due_at using verified completion timestamp if available; validate actual schema before coding. Do not infer readiness from inspection score alone.
- Proposed readiness: unknown without approved inspection; risk attention based on open findings, not a certification of physical safety.
- No new dependency or migration without explicit justification. Test SQLite memory only; separately validate MySQL using safe disposable environment when available.


## v0.8.1 UI architecture amendment
Approved insertion before v0.9.0. Alpha.1 introduces an opt-in token stylesheet, allowlisted registry, reusable metric and empty-state components and seed en/id catalogs. No global theme or locale switch yet. Preserve service contracts, permission checks, stable codes and Livewire bindings. No executable tenant templates. Baseline 265 user-confirmed tests; Alpha.1 target 268, pending runtime. See docs/ROADMAP_v0.8.1.md.


## Detailed Alpha.1 contract (proposed; verify actual schema)
Use a shared read-only dashboard service and manager-only inspections.verify gate; derive tenant from trusted context, never request tenant_id. Date range UTC [start,end), validate range <=366 days, optional scoped location filter; reject unknown IDs. Inventory counts are current state; task counts are due-date cohort; findings are opened-date cohort/current status; WO items are distinct items, not joined evidence rows. Show cohort label and as-of time. Empty denominator null/N/A, no invented zeros for unknown. For on-time completion, verify actual approved review timestamp and due_at; if unavailable defer KPI rather than substitute submitted_at. No migration/dependency by default. Use existing KPI components and bilingual catalogs, accessible mobile layout. Tests: unauthorized, revoked membership, cross-tenant location, UTC boundary, empty cohort, duplicate joins, cancellation, read-only behavior, query count measurement. Deliver actual patch and local UAT; baseline 363 tests must remain green.
## Later stages detailed acceptance
Alpha.2 readiness: active assets, latest approved inspection, open risk; unknown separate. Alpha.3 compliance: noncancelled due cohort, verified on-time numerator, overdue and cancelled separate. Alpha.4 findings: reconcile registry/CSV, severity and age buckets. Alpha.5 SLA: original/current deadlines, historical breach, attempts, verified vs remediated. Alpha.6 location/PIC: distinct rollups, unassigned bucket, no unauthorized names. Alpha.7 executive: consistent filters, drill-down and role checks. Alpha.8 report builder: allowlisted report/column/filter definitions, no arbitrary SQL. Alpha.9 exports: private authorized delivery, bounded rows, CSV injection protection, PDF pagination, XLSX types; approve dependencies first. Alpha.10: profile MySQL, index review, snapshot semantics, full regression, UAT and release notes. Each stage requires explicit local PASS before next.
