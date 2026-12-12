# Changelog
## 0.0.1 — Documentation starter
Initial proposed blueprint; runtime not installed or tested.


## v0.8.0 — 2026-12-11
# Development baseline — 2026-12-11
v0.8.0 development stable based on user-confirmed 90/90 UAT, 265/265 automated tests, 52 lifecycle tests and seven database integrity checks. Git tag/push not independently verified. 8/15 major milestones (53.3% by count, not effort).

Completed: v0.1 tenancy; v0.2 locations; v0.3 assets; v0.4 QR; v0.5 templates; v0.6 scheduling; v0.7 execution; v0.8 corrective action.
Next: v0.8.1 UI foundation, then v0.9 dashboard/reporting; v0.10 notifications; v0.11 API; v0.12 Flutter; v0.13 offline sync; v0.14 subscription; v1 production.

## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.


## v0.8.1 UI architecture amendment
Approved insertion before v0.9.0. Alpha.1 introduces an opt-in token stylesheet, allowlisted registry, reusable metric and empty-state components and seed en/id catalogs. No global theme or locale switch yet. Preserve service contracts, permission checks, stable codes and Livewire bindings. No executable tenant templates. Baseline 265 user-confirmed tests; Alpha.1 target 268, pending runtime. See docs/ROADMAP_v0.8.1.md.


## Alpha.2 localization update
Alpha.1.1 user-confirmed 34/34 UAT and 268 tests PASS. Alpha.2 introduces en/id allowlist, authenticated user-keyed session preference, persistent panel middleware, user menu actions and pilot analytics labels. Default/fallback English. Preserve stored codes, UTC dates, CSV contract, authorization and theme. No database migration. Full navigation and content translation deferred to Alpha.3; permanent preferences to Alpha.6. Target 271 tests, runtime pending.

## v0.8.1-alpha.3.1
Alpha.2 user-confirmed 54/54 UAT and 271 automated tests PASS. Alpha.3 split into 3.1 core/master data, 3.2 inspection management, 3.3 execution, 3.4 findings/work orders, 3.5 coverage and finalization. This patch localizes resource names, selected form/table labels, tenant roles/status and QR actions. Stored codes and authorization unchanged. Target 273 tests; runtime pending. Remaining built-in Filament strings, validation, print output and full navigation coverage require follow-up. Next: complete 3.1 UAT then 3.2.

## v0.8.1-alpha.3.2
Alpha.3.1 user-confirmed 79/79 UAT and 273 tests PASS. Inspection management localization: resource names, forms, options, table labels, selected actions, calendar and geofence controls. No migration or dependency changes. Target 275 tests, runtime pending. Service validation messages, remaining dynamic notifications and execution UI deferred. Next: Alpha.3.3 execution localization after UAT.

## v0.8.1-alpha.3.3
Alpha.3.2 user-reported 109/109 UAT and 275 tests PASS. Preserve manual hotfix core.location_management in both catalogs. Alpha.3.3 localizes execution UI, GPS/QR messages, evidence controls, scoring, findings display, submission, review and history. Stored codes, evidence bytes/hashes, service logic and authorization unchanged. Literal translation reference audit and catalog parity test plus state label test; target 277 tests, runtime pending. Browser-native messages, dynamic service validation and full coverage remain for Alpha.3.5. Next: Alpha.3.4 finding and corrective action localization after UAT.


# v0.8.1-alpha.3.4 — Finding & Corrective Action Localization
Baseline alpha.3.3: user-reported 120/120 UAT, 277 tests PASS. Target 279 tests, runtime pending.
Presentation-only incremental patch: finding and work order catalogs, resource labels, Blade labels and notification titles. No services, migrations, CSS, CSV exporter or existing catalogs changed. Preserve manual core.location_management hotfix. Remaining dynamic labels, JavaScript errors, raw audit JSON and validation messages require Alpha.3.5 coverage. CSV schema intentionally unchanged.
Next: Alpha.3.5 localization coverage and finalization; then Alpha.4 theme engine, Alpha.5 branding, Alpha.6 preferences, Alpha.7 regression.

## v0.8.1-alpha.3.5 — Localization coverage
Alpha.3.4 user-reported 131/131 UAT and 279 tests PASS. Alpha.3.5 target 282 tests; runtime pending. Audit command `php artisan inspectra:audit-localization --strict` checks seven custom catalogs, literal references, registered dynamic keys, placeholders and empty translations. Hardcoded candidates are advisory; unknown dynamic references and framework/vendor strings require manual review. Preserve core.location_management. Added selected notifications, GPS/map messages, QR print labels, common Indonesian validation rules and display-only formatting for analytics metrics and calendar. No service, migration, API, CSV or theme changes. Framework built-in translations and remaining validation/notification strings require runtime review; do not claim complete coverage. Next: Alpha.4 theme engine after UAT and any localization follow-up.
