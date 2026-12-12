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

## v0.8.1-alpha.3.5 — Localization coverage
Alpha.3.4 user-reported 131/131 UAT and 279 tests PASS. Alpha.3.5 target 282 tests; runtime pending. Audit command `php artisan inspectra:audit-localization --strict` checks seven custom catalogs, literal references, registered dynamic keys, placeholders and empty translations. Hardcoded candidates are advisory; unknown dynamic references and framework/vendor strings require manual review. Preserve core.location_management. Added selected notifications, GPS/map messages, QR print labels, common Indonesian validation rules and display-only formatting for analytics metrics and calendar. No service, migration, API, CSV or theme changes. Framework built-in translations and remaining validation/notification strings require runtime review; do not claim complete coverage. Next: Alpha.4 theme engine after UAT and any localization follow-up.
