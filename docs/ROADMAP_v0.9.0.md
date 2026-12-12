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
