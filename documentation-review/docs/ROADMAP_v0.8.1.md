# UI Foundation, Theme & Localization
| Stage | Deliverable | Gate |
|---|---|---|
| Alpha.1 | Registry, tokens, reusable components, audit | 265 baseline + 3 tests, visual parity |
| Alpha.1.1 | Custom Filament theme and CSS integration (34/34 UAT PASS) | 268 tests PASS |
| Alpha.2 | Locale middleware, switcher, fallback, Livewire requests | locale isolation and persistence |
| Alpha.3 | Existing module translations, stable codes | translation coverage, all workflows |
| Alpha.4 | Built-in theme integration, layout variants, density | visual and interaction matrix |
| Alpha.5 | Tenant branding, validated private logo storage | tenant isolation, upload security |
| Alpha.6 | User preferences and settings | tenant/user precedence and authorization |
| Alpha.7 | Security, accessibility, regression | full suite and browser UAT |
Then v0.9.0 Dashboard & Reporting. User content translation is separate; no arbitrary executable templates. Platform defaults < tenant settings < permitted user preferences. No permission changes based on presentation.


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
