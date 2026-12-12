# Development baseline — 2026-12-11
v0.8.0 development stable based on user-confirmed 90/90 UAT, 265/265 automated tests, 52 lifecycle tests and seven database integrity checks. Git tag/push not independently verified. 8/15 major milestones (53.3% by count, not effort).

Completed: v0.1 tenancy; v0.2 locations; v0.3 assets; v0.4 QR; v0.5 templates; v0.6 scheduling; v0.7 execution; v0.8 corrective action.
Next: v0.8.1 UI foundation, then v0.9 dashboard/reporting; v0.10 notifications; v0.11 API; v0.12 Flutter; v0.13 offline sync; v0.14 subscription; v1 production.

## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.

## Release source notes
### docs/releases/v0.8.0-alpha.1.md
# v0.8.0-alpha.1 — Corrective finding foundation
Adds corrective_findings, a tenant-scoped read-only model, approval-time synchronization and explicit tenant backfill command. Only latest approved submission of a completed execution is eligible. Source findings remain unchanged. One operational row per source submission/question, not per asset defect across inspections. No severity editing, work order, UI or closure yet. Approval and creation share a transaction. Backfill is per task, rerunnable, and may partially complete on failure. Existing approvals require explicit backfill. SQLite regression target 240; MySQL runtime and concurrency not verified by package author. Backup before migration.


### docs/releases/v0.8.0-alpha.2.md
# Finding Registry & Management UI
Read-only registry, scoped joined query, asset search, status/severity filters, detail and source inspection link. Owners/admins/supervisors/viewers see tenant records; inspectors see assigned task records only. No migration. One additional lifecycle test. Runtime validation pending. Current master asset/area names are not historical snapshots. No severity editing or corrective actions yet.


### docs/releases/v0.8.0-alpha.3.md
# Risk Classification & Severity
Requires v0.8.0-alpha.2. Back up database, extract, optimize:clear, migrate, run tests. Target 30 lifecycle / 243 full tests. Owner/admin/supervisor use existing inspections.verify permission. Open findings only. Required notes, 1–5 integer inputs, server-calculated score, fixed matrix, append-only assessment history, row lock and optimistic revision check. Existing finding severity updated transactionally; source inspection unchanged. History visible to existing registry readers. No SLA or work order yet. Rollback drops assessment history but does not reset severity; restore backup for complete rollback. PHP lint only; runtime and concurrent MySQL testing pending.


### docs/releases/v0.8.0-alpha.4.md
# Corrective Action Planning
Requires alpha.3. Back up database and migrate. Two new tables, one migration. Plans are append-only revisions tied to risk revision. Approval is independent (different user), latest saved revision only. Risk reassessment invalidates current approval for operational use; historical approval remains. No work order, SLA or closure yet. All five text fields required (use explicit not applicable rationale where appropriate). Finding remains open. Test target 244 total, 31 lifecycle. PHP lint only; runtime pending. Rollback removes plan and approval history.


### docs/releases/v0.8.0-alpha.4.1.md
# Bulk Risk Assessment & Action Planning
Requires alpha.4. No migration or dependencies. Registry toolbar action opens a preview page for 1–100 selected findings. Shared risk or plan inputs require explicit confirmation. Locked revision snapshot, deterministic row locks, outer transaction, existing individual services. Plans remain pending independent approval. No bulk approval, templates, grouped work orders or persistent batch identifier yet. Risk and plan are separate operations. Test target: 33 lifecycle / 246 total. PHP lint only; Laravel/Filament/MySQL runtime must be verified locally.


### docs/releases/v0.8.0-alpha.4.2.md
# Alpha.4.2
Tenant action template library, editable copy into individual and bulk plans. Deactivate instead of delete. Existing plan content remains immutable; template provenance is not stored. Migration required. Target 248 tests.


### docs/releases/v0.8.0-alpha.4.3.md
# Alpha.4.3
Bulk approval, selected-set grouping by reason, area name or severity. No migration. Group suggestions are not work orders. Run lifecycle and full regression tests.


### docs/releases/v0.8.0-alpha.5.md
# Grouped Work Orders
Requires alpha.4.3. Back up database, migrate, run full tests. Select 1–100 open findings with current approved plans. Assign active owner/admin/supervisor/inspector. Priority is highest risk. Number uses year + ULID. One work order per finding enforced; no cancellation or replacement yet. Reassignment only before start. PIC alone starts; outdated plan blocks start. Item completion, deadlines, evidence and closure deferred. Registry lists latest 100 visible orders. Rollback deletes orders/items/events. Tests added: grouped assignment/start and stale rollback. Runtime not verified.


### docs/releases/v0.8.0-alpha.5-hotfix.1.md
# Hotfix 1
Rename Livewire input title to workOrderTitle to avoid inherited Filament static property collision. No migration or service changes.


### docs/releases/v0.8.0-alpha.5.1.md
# Work Order Items & Partial Completion
Apply after alpha.5 hotfix.1. Backup DB; migrate; run lifecycle and full tests (targets 41 and 254). PIC starts order then selects assigned items and starts them; select in-progress items and complete with notes and confirmation. Mixed invalid transitions roll back. All remediated moves header to pending_verification; findings remain open. Audit per item. No evidence or closure yet. Existing stale plans block affected item transitions. Rollback drops item audit, does not reverse statuses; restore backup for full rollback.


### docs/releases/v0.8.0-alpha.6.md
# Alpha.6 — SLA & Deadline Management
Requires Alpha.5.1. Back up DB, extract at repository root, optimize:clear, migrate, test. Calendar UTC hours from WO creation, per approved risk severity. Defaults 4/24/72/168 are illustrative, not safety standards. Policy changes affect new orders only. Existing items backfilled from creation and remediation events. Extensions add hours to current deadline, preserve original and audit; recorded breaches never cleared. Live overdue calculated on page render; persisted first breach on migration, item transition or extension, no scheduler. Remediation stops clock, verification SLA not included. No notifications. Rollback loses SLA metadata. PHP lint only; runtime UAT required.


### docs/releases/v0.8.0-alpha.7.md
# Remediation evidence
Requires Alpha.6. Migrate, clear caches, run lifecycle and full tests. Before photo required before starting an assigned item; after photo required before completion. Up to three per phase, append-only, JPEG reencoding via InspectionEvidence, private authorized preview, hash validation, revision increment per upload. Existing in-progress items can upload after photos; historical remediated items are not retroactively certified. No deletion, camera attestation, or historical backfill. Database storage; review legacy evidence gaps before closure in Alpha.8. Runtime not verified here.


### docs/releases/v0.8.0-alpha.8.md
# Alpha.8 Supervisor Verification & Closure
Independent manager review of remediated items, atomic batch decisions, closed findings and completed work orders. Return resets item to assigned and increments attempt; fresh before/after evidence required. Historical evidence and review manifests retained. Original SLA deadline and recorded breach retained; remediation timestamp reset on return. Review notes and confirmation mandatory. Legacy items without evidence must be returned and documented before closure. No post-closure reopening. Backup before migration; down is not a semantic rollback. PHP lint only; run Laravel tests and browser UAT locally.


### docs/releases/v0.8.0-alpha.9.md
# Alpha.9 — Finding History & Analytics
Read-only manager report, UTC opened-date cohort, current state, area filter, severity, aging, SLA, PIC ID, repeat heuristic, history and CSV. No migration. Limit 366 days and 10,000 rows; first 100 displayed. CSV formula mitigation. Trend groups by opening month, not closure month. Rework and first-pass denominators are reviewed items. Runtime testing required. History uses existing audit tables, not a new immutable timeline. 


### docs/releases/v0.8.0-alpha.10.md
# v0.8.0-alpha.10 — Security Hardening & Finalization
Release candidate, pending local UAT. No migrations or dependencies.

- Freeze risk and plan revisions after work order assignment; prevents new stale orders. Existing stale orders need manual investigation and a future controlled cancellation/replanning workflow.
- Require approved plan during start, item transitions and evidence upload; recheck upload permission inside transaction.
- Require authorized work order access for evidence phase checks; reject missing item and invalid phase.
- Reject inconsistent bulk approval preview revision.
- Avoid delimiter collisions in recurring finding grouping; expand CSV formula prefix mitigation.
- Add three regression tests: assigned finding freeze, corrupt evidence atomic rollback, CSV prefixes.

Expected 52 lifecycle tests, 265 total if previous baseline is 262. Runtime not executed by package author. Run tests with existing SQLite memory guard; never migrate:fresh on development MySQL.

Known limits: no cancellation/replanning, no MySQL concurrency test, no immutable external evidence archive, no consistent report snapshot, no complete production security audit. CSV mitigation is defense in depth, not a guarantee across spreadsheet applications. Evidence phase authorization uses existing detail query and adds overhead. Stable tag only after local verification.


## v0.8.1 UI architecture amendment
Approved insertion before v0.9.0. Alpha.1 introduces an opt-in token stylesheet, allowlisted registry, reusable metric and empty-state components and seed en/id catalogs. No global theme or locale switch yet. Preserve service contracts, permission checks, stable codes and Livewire bindings. No executable tenant templates. Baseline 265 user-confirmed tests; Alpha.1 target 268, pending runtime. See docs/ROADMAP_v0.8.1.md.

## v0.8.1-alpha.3.5 — Localization coverage
Alpha.3.4 user-reported 131/131 UAT and 279 tests PASS. Alpha.3.5 target 282 tests; runtime pending. Audit command `php artisan inspectra:audit-localization --strict` checks seven custom catalogs, literal references, registered dynamic keys, placeholders and empty translations. Hardcoded candidates are advisory; unknown dynamic references and framework/vendor strings require manual review. Preserve core.location_management. Added selected notifications, GPS/map messages, QR print labels, common Indonesian validation rules and display-only formatting for analytics metrics and calendar. No service, migration, API, CSV or theme changes. Framework built-in translations and remaining validation/notification strings require runtime review; do not claim complete coverage. Next: Alpha.4 theme engine after UAT and any localization follow-up.
