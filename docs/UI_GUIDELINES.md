## Current checkpoint — v0.16.0 safety patrol, push, photo lifecycle, marquee and biometric session candidate (14 December 2026 WIB)

Product Owner reports v0.15.3 all test PASS (no exact count); new release adds Owner-configurable one ordered QR/geofence route, min/max server duration, minimum checkpoint interval, token-bound one-use challenge, fresh explicit non-mock GPS and same-image replay denial; Inspector assigned own session histories, no continuous tracking/attestation claim. Android camera-only new photos compressed <=100,000 bytes on device and server, server UTC receipt stamp, existing package storage quota shared; prospective configurable 1–3650 day retention, default 90, approved/completed inspection only; no signatures, legacy/web photo or immutable manifest purge. New Owner text marquee, FCM generic existing reminder outbox opt-in (Firebase account setup required, no credentials included), Android API30+ opt-in auth-per-use biometric encrypted saved bearer (no password persisted). Existing API, plan snapshots, QR history and unrelated workflows unchanged; additive schema and new Firebase client dependencies. Eight added Laravel methods and five Flutter tests prepared, no runtime tools present; static source and archive verification only plus SQLite constraint rehearsal. See docs/releases/v0.16.0.md for exact scope, 33 focused UAT, secure backup, native upgrade, FCM setup, test/commit/deployment and rollback. Require actual local full test/build/device acceptance before tagging. Earlier checkpoints historical and superseded where conflicting.

---

## Current checkpoint — v0.15.3 annual public QR history, role dashboard & task actions candidate (14 December 2026 WIB)

Product Owner reports v0.15.2 works (exact test count not supplied), requests annual public APAR history including actual results, informative post-login web dashboard by role, and task row action dropdown. Expanded public results now require separate Owner opt-in per asset, one additive default-false column; legacy public dates-only consent/URL retained, no new QR required. Approved latest manual or scheduled inspections in tenant-local calendar year, allowlisted pass/fail/N/A counts only, 25 per page; no private data or safety certification. Public proof, entitlement, review and tenant controls retained. Role/plan-scoped real dashboard using existing task visibility, native widgets and theme, allowed navigation; native grouped task actions with unchanged handlers and bulk actions. Android/API/dependencies/55 prior migrations unchanged. Nine additional backend regression methods prepared; static source/manifest checks only, PHP/vendor/Vite/actual browser unavailable. See docs/releases/v0.15.3.md for backup-first overlay, migration, test/audit, 25 focused UAT, commit/deploy and rollback. Next v0.16 after actual acceptance. Earlier checkpoints below historical and superseded where conflicting.

---

## Current checkpoint — v0.15.2 Android APAR & editable HTTPS server candidate (14 December 2026 WIB)

Product Owner confirmed previous production login/QR fixed, requests APAR menu, editable server and GitHub backup commands. Concrete additive API route asset-types and optional assigned task type/asset filters before pagination; no migrations or new dependencies; scope and existing execution/checklist/QR/GPS/evidence/review unchanged. Inspector quick-access corporate APAR screen with explicitly chosen tenant types (1–25, stored per origin/tenant/user), status and QR lookup of assigned tasks, no guesses or ad hoc task creation. Runtime HTTPS domain editor on login/recovery (logout from profile), separate persisted preference, no credentials in probe, explicit confirmation and clear old local session before new origin, new login required. Same-host loopback trusted proxy fix included as prior guidance; retain actual verified deployment config. Five new backend tests and ten Flutter tests (34 prepared total), static structural/manifest verification only, SDK/PHP/physical device unavailable. Full source ZIP; backend overlay required; no built APK, Git push or verified PASS claim. See docs/releases/v0.15.2.md for backup-first commands, upgrade/deploy, 20 focused UAT, rollback. Next v0.16 after actual acceptance. Earlier checkpoints below historical and superseded where conflicting.

---

## Current checkpoint — v0.15.1 Production HTTPS & Corporate Mobile UI candidate (14 December 2026 WIB)

Product Owner reports mobile v0.15.0 login failed, live domain https://inspect.patroliqr.id, and supplied corporate blue UX reference. Browser anonymous GET https://inspect.patroliqr.id/api/v1/me reached JSON unauthenticated (no credentials or actual authenticated login). Prior default emulator host replaced with exact HTTPS production API, still no redirects/certificate bypass, debug private HTTP only if explicitly allowed. Anonymous connection probe only accepts expected 401 unauthenticated; targeted ID/EN safe allowlisted login diagnostics including entitlement and HTTPS/proxy rejection, mandatory /me binding, best-effort revoke issued token after failure, no unverified token persisted. Original INSPECTRA navy/royal Material 3 design: login, real home quick actions, loaded task summary (not total/safety metrics), record search loaded rows only, details, checklist answer progress + sticky draft/submit, camera and profile/devices. No logo of third-party company, fake state/photos, offline, dependency change or backend/migration changes. Prepared 14 prior + 8 client + 2 widget tests = 24 total, 18 focused UAT plus prior regression; SDK/Flutter runtime/actual device unavailable, no APK or PASS claim. Full source ZIP; existing deployed backend unchanged. See docs/releases/v0.15.1.md, mobile/README.md and old API docs for secure config, API entitlement, install, compile, tests, commit. Next v0.16 after mobile acceptance. Earlier checkpoints below superseded where conflicting.

---

## Current checkpoint — v0.15.0 Flutter Online Inspection MVP candidate (14 December 2026 WIB)

Product Owner reports v0.14.3 successful and all tests PASS; exact count/log not supplied. Full source package based on retained v0.14.3 source. All 521 backend files (55 migration files) byte-identical; no new database, business, API, role or web UI changes. Android-first Flutter source under mobile/ uses existing API v1: secure origin/tenant/user-bound session, explicit HTTPS or private debug HTTP, device revocation, read-only assets/QR/findings/work orders, assigned Inspector list, actual fresh foreground GPS + QR start/resume/submit, pinned dynamic checklist all scalar types, camera evidence and self-drawn signature, separate revisioned evidence, exact operation UUID replay in memory. EN/ID Material 3. No online API auto-enable or mapping, no offline persistence/sync, no iOS, no APK, no signing. Native Android source overlays + one-time safe SDK platform bootstrap; user must generate native scaffold, pubspec.lock, run flutter analyze/test and build on laptop. 14 Flutter tests prepared, 32 UAT; backend count unchanged (historical conditional 658), not an assertion of runtime PASS. Static checks and simulated Bash scaffold no-overwrite test only; PHP/Flutter SDKs/Gradle/physical device unavailable here. See docs/releases/v0.15.0.md and mobile/README.md for full installation, commercial setup, APP_URL, UAT, commit and rollback. Next v0.16.0 production hardening and pilot after actual mobile + web acceptance; conditional v1.0. Earlier checkpoints retained, superseded where conflicting.

---

## Current checkpoint — v0.14.3 Asset Table & Branded Public QR (candidate, 14 December 2026 WIB)

Owner requested sticky compact action group on asset index, branded QR (actual company/site/floor/name/logo) and scan-to-public read-only history. Overlay on v0.14.2; v0.14.2 test count not supplied. Native Filament ActionGroup keeps existing actions; scoped sticky trigger cell; branded authenticated preview/portable print, 50x70 recommended, compact retained; one additive public_enabled column default false. Owner explicitly opts in per asset, audit existing QR events. HMAC capability URL derived from identity and token, raw legacy token never in URL; legacy inspectra:v1 payload and canonical URL validated in existing auth/tenant/geofence/role/commercial flows (max 512). QR public GET read-only, active asset/tenant/identity, share flag+proof+commercial gate, 20 approved scheduled completed dates only, no private metadata, no logo public, no authentication grant. Global switch and revocation. APP_URL reachable HTTPS/LAN required, old printed labels remain internal; reprint not regenerate. 13 tests added (target 658 if baseline 645, new 22 app locale keys target 1132; not PASS). PHP/vendor/Vite runtime/browser and physical QR scan unavailable here. Follow docs/releases/v0.14.3.md (26 UAT, installation/migration/commit/rollback). Next v0.15 after UX/security acceptance; historical checkpoints below retained.

---

## Current checkpoint — v0.14.2 Navigation & Form Icon Polish (candidate, 14 December 2026 WIB)

Product Owner reports v0.14.1 successful (exact count/log not supplied). One presentation overlay v0.14.2 on v0.14.1: native Filament navigation-group keys/localized deferred labels, stable sort, existing Heroicons outline for actual registered tenant and admin resources/pages, native TextInput/Select/Section and Blade affix/button icons, responsive member form and screen-only sidebar polish. No custom authorization or URL, no app routes/logic/rules/DB/API/dependency changes; no public auth edits. 6 paired locale keys and 6 new tests (target 645 if baseline 639, app localization 1110 if baseline 1104; not PASS). 35 presentation PHP and 16 Blade changes exactly reversible to baseline metadata/classes, two panel providers nav registration only; 275 protected backend/test/config files unchanged. PHP/vendor/Vite/live visual runtime not tested in patch environment, user acceptance required. Docs release v0.14.2 (24 UAT, safe install/commit/rollback), static example preview under docs/ui. Next roadmap v0.15.0 after visual acceptance. Earlier history retained, superseded if conflicting.

---

## Current checkpoint — v0.14.1 UI/UX presentation-only candidate (14 December 2026 WIB)

User-reported accepted v0.13.0 + hotfix.1: 604 automated tests / 3018 assertions PASS, all documented audits clean. v0.14.0 REST API candidate target 634 not yet confirmed; v0.14.1 assumes that exact candidate is applied and accepted. The UI overlay introduces scoped screen-only CSS, presentation classes on existing Blade markup, and standalone auth CSS/markup. Preserves existing theme/density/layout/branding, translations, protected business code, routes, DB/migrations, composer/npm dependencies, all previous tests, API and permissions. No new migrations or feature flags. Five static presentation contract tests, target 639 (not PASS). Source invariants checked against baseline; PHP/vendor/Vite build and live browser acceptance pending. Static preview is a fixture, not application output. See docs/releases/v0.14.1.md (installation, 32 UAT, rollback and commit), docs/UI_DESIGN_SYSTEM_v0.14.1.md. Next only after baseline/API and UI acceptance: v0.15.0 Flutter online MVP; v0.16 pilot/hardening; conditional v1.0. Historical material below is retained, superseded where conflicting.

---

# Alpha.1 admin plan catalog UX

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

Existing Filament admin panel/theme and EN/ID. Plan listing/search by code and version pagination, draft-only editing, publish confirms internal freeze, clone new revision, explicit reason and recent audit. Currency minor units (not displayed customer pricing), unlimited requires blank value, storage bytes, planned quota meanings labelled. Save before publish; switching/reload drops unsaved edits with hint. Existing tenant nav and workflows unchanged.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Accepted reports UI; commercial design next

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

Preserve bilingual theme, applied scope, recalculation, truncation, private branding and preferences. Commercial UI uses actual plan metadata, localized restriction/grace/usage states and server checks, not hidden nav as authorization.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Alpha.4 exports UI

Existing KPI dashboard contains localized export card and three native POST submit buttons, using the applied scope, not draft values. Reapply filters after expiry. Explain that download recalculates report, current location/PIC and UTC cohorts, group display caps, null rates distinct from zero. CSV/XLSX are long-form editable aggregate rows with sections and metric codes. PDF is paginated text report, not a screenshot or safety certification; unsupported Unicode shown using code-point notation. Verify browsers, Excel and PDF viewers in UAT.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.3 presentation contract

The existing KPI Dashboard keeps filter/search and original detailed sections. Default All displays new executive section above details, dropdown selects allowed report view, location level site/building/floor/area. Applied selection displayed and guards locked, draft invalid values do not replace last valid state. Executive six metrics and four progress bars pair numbers with text; N/A dash rather than false 0, anomaly warning, top five location attention table. Location and PIC semantic tables horizontally scroll; only active tenant members named, same-name identity IDs distinguish active members; no email or foreign/inactive name. Area-level drill down invokes validated focusArea and preserves period/report selection. Parent levels are grouping, not hierarchy filters; selecting a specific area filters all rollups. Explicit truncation note at 50 rows; no artificial totals. EN/ID, theme/mobile browser verification pending.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.2 KPI presentation contract

Extend existing guarded KPI route and applied filters. Use Filament sections, existing localized metric/empty-state components, semantic tables with horizontal scroll, native progress bars plus textual percentages, no color-only status. All 66 new EN/ID keys checked for parity; runtime localization audit and EN/ID theme/mobile UAT pending. Group rows capped at 50 with clear notice; monthly rows include zero months, rate N/A rather than misleading 0%. Label current inventory/readiness vs due/opened/created cohort, current asset location, UTC and as-of. Explicitly distinguish assessment coverage from certification, open high/critical from readiness partition, remediation from verified completion, unknown and unconfigured SLA. Do not display evidence or raw personal data.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.1 UI implementation amendment
Tenant KPI dashboard adds current inventory and due-cohort metric groups using existing metric/empty-state Blade and inspectra-filter-bar + inspectra-metric-grid CSS; real numbers, read-only, no demo data. Page is separate from default dashboard; restricted to managers. Area search bound 200 plus selected; validated applied UTC filter shown separately from draft; exact as-of UTC label, cancellation and unknown approval status separate, dash means N/A, zero remains zero. 39 EN/ID keys in existing inspectra-ui catalogs. Existing theme/accessibility contract remains; local mobile/light/dark/EN/ID browser UAT pending (no actual browser test). No public marketing site or subscription UI yet.

---

# UI — current foundation and planned SaaS
Existing ThemeRegistry, ThemeResolver, PanelTheme, TenantPresentation, PlatformThemeSettings, tenant branding/assets, UserPreferences and policy, persistent locale EN/ID. Presets corporate/minimalist/professional/compact; sidebar/top nav; light/dark/system; comfortable/standard/compact. Protect corporate primary and attribution, private logo/favicon, code-owned allowlists, no executable tenant content. Reuse metric/empty-state Blade components. Stable stored codes, localized display.
- v0.9: explicit KPI numerator/denominator/cohort/as-of UTC, N/A not false zero, real data, validated filters, clear error/empty/loading, separate current vs cohort; accessible responsive light/dark charts/tables.
- Public v0.11: modern responsive EN/ID product overview/benefits/features/demo preview (synthetic only)/published pricing comparison/FAQ/start trial/login/register/privacy/terms/contact; separate from tenant theme.
- Onboarding progress/resume verified email/company/first location/asset/template/schedule/inspection; mark optional sample data, no destructive cleanup.
- Trial day/expiry, upgrade CTA, read-only notice, quotas and reason for blocked operation, order/invoice/proof/status/expiry; platform config plans/versions/features/quotas/trials and conversion metrics. Hide forbidden controls but enforce on server. Remove branding only if entitlement AND platform policy allow.
- Audit both EN/ID and vendor localization, theme/layout/density/mobile/keyboard/contrast/focus; no hardcoded UI labels.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# UI guidelines
Clean professional safety dashboard; navy/blue primary, neutral surfaces, semantic warning and danger colors with text labels. Indonesian labels, responsive layouts, accessible contrast and keyboard navigation. Mobile large touch targets, visible offline/sync status, clear errors, QR scan and camera evidence. Never rely on color alone. Separate platform and tenant panels.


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


## v0.8.1-alpha.3.5.1 — Vendor localization hardening
Baseline: Alpha.3.5, target 282 prior tests; local regression must be reconfirmed. Source snapshot 0a808ce8f6cd913111791dc5d7e4bc6ad2d47a52. Laravel 13.46.0 / Filament 5.12.5. Static comparison: 970 Filament keys across 68 files, 137 Laravel validation message keys, zero missing/placeholder errors after three application override files. No vendor edits, migrations, dependencies, business logic or API changes. Run `php artisan inspectra:audit-localization --strict`, `php artisan inspectra:audit-vendor-localization --strict`, `php artisan test --filter=VendorLocalizationTest`, then full suite (target 285). Runtime and browser UAT pending. Reaudit after dependency updates. Extra vendor keys are warnings; semantic translation quality and runtime namespace resolution require UAT. Next: Alpha.3.5.2 dynamic/runtime and hardcoded audit, Alpha.3.5.3 formatting and documentation finalization; Alpha.4 remains gated.

## v0.8.1-alpha.3.5.2 — Dynamic translation monitoring
Alpha.3.5.1-hotfix.1 user-confirmed 9/9 UAT and 285/285 tests PASS. Support namespace is `filament`, not `filament-support`. Alpha.3.5.2 adds runtime namespace discovery, enum-derived registry checks, heuristic UI string review and opt-in redacted monitoring. Target 290 tests; runtime verification pending. Monitoring is disabled by default; enable with INSPECTRA_TRANSLATION_MONITOR=true and clear config cache. Missing-key callback covers unresolved translator lookups; fallback detection covers the four label helpers only, not every vendor or Blade lookup. Logs contain fixed event kind, locale and allowlisted catalog group only; no keys or replacements. Existing logging context must also be reviewed before production use. Review warnings manually; strict audit fails on catalog errors, not heuristic warnings. No migrations or dependencies. Next: Alpha.3.5.3 global formatting and historical documentation reconciliation after UAT.


## Current localization checkpoint — 2026-12-12
Alpha.3.5.2: user-confirmed 46/46 UAT and 290/290 tests, both strict audits zero errors. Alpha.3.5.3 is pending local UAT (target 293 tests). Display-only formatting uses explicit numeric fields and UTC database timestamps; identifiers, input values, CSV/API and persistence are unchanged. The landing page candidates are translated and language autonyms intentionally retained. Fallback monitoring extends to literal labels in inspection views; it is not universal. No application shared logging context calls were found in the inspected app source; external/vendor context remains unverified. Monitoring stays disabled by default. Historical pending statements above describe earlier release-time status, not the current checkpoint. Next: Alpha.4 only after UAT.


## Current checkpoint — v0.8.1-alpha.4.1 (2026-12-12)
Alpha.3.5.3 user-reported 61/61 UAT and 293/293 automated tests PASS; application audit 592 keys, vendor audit 1107 keys, zero errors. Alpha.4.1 is pending local UAT, target 298 tests. ThemeRegistry owns four allowlisted presets (corporate, minimalist, professional, compact); ThemeResolver is stateless and accepts trusted platform/tenant/user layers, with user overrides denied by default. Only platform config is connected to Filament panels in this release (primary color, top navigation and default appearance). Density, radius, typography tokens are metadata until Alpha.4.2; no tenant/user persistence or UI until later milestones. No migration, dependencies, business services or authorization changes. Never pass request-supplied tenant settings to the resolver without authorization. Next: Alpha.4.2 layout and design token integration after UAT; Alpha.4.3 preview UI; Alpha.4.4 security integration; Alpha.5 tenant branding; Alpha.6 user preferences; Alpha.7 regression. Historical pending statements are release-time records. Localization debt remains: universal fallback monitoring, dynamic attributes, tenant timezone and external logging context.


## Current checkpoint — v0.8.1-alpha.4.2 (2026-12-12)
Alpha.4.1 user-confirmed 57/57 UAT and 298/298 tests PASS. Alpha.4.2 adds platform-only allowlisted theme marker through Filament BODY_START and shared CSS tokens for density, radius, spacing, typography weight, navigation, controls, tables, cards, modal and KPI display. Requires npm run build; no migration or dependency changes. Modern browser :has() support required; older browsers retain Filament defaults. Browser and Filament runtime UAT pending, target 302 tests. CSS selector compatibility, dark contrast and accessibility require visual verification. Tenant/user persistence remains deferred. Next Alpha.4.3 preview and management UI after UAT. Historical checkpoints are release-time records.


## Current checkpoint — v0.8.1-alpha.4.3 (2026-12-12)
Alpha.4.2 user-confirmed 68/68 UAT, 302/302 tests and NPM build PASS. Alpha.4.3 adds platform-only Appearance & Themes, synthetic isolated preview, allowlisted settings, revision conflict detection and transactional audit. Migration 140000 creates singleton and audit tables. Run migrate, npm run build, optimize:clear, view:cache, strict localization audits and PlatformThemeSettingsTest, then full suite (target 308). Runtime pending. Config fallback applies before migration/first save; DB errors are not silently swallowed. Reset edits draft only; apply persists. Browser appearance preference may override default mode. Tenant/user persistence remains deferred. Next Alpha.4.4 after UAT. Historical checkpoints are release-time records.


## Current checkpoint — v0.8.1-alpha.4.4 (2026-12-12)
Alpha.4.3 user-confirmed 81/81 UAT and 308/308 tests PASS, 627 application and 1107 vendor keys, zero audit errors. Alpha.4.4 adds preset-colored topbar, white foreground, scoped hover/active/focus, dropdown surfaces, sidebar and login accents, preview navigation consistency. Reads one settings snapshot for draft and revision to avoid concurrent mount mismatch. Strict write allowlist, fresh admin authorization and transactional audit retained. Adds five tests (target 313); runtime, browser and NPM build pending. No migration, dependency, business service or API changes. Tenant/user persistence remains deferred. Next Alpha.5 after UAT. CSS selectors require actual Filament browser verification, including login marker, mobile, dropdown and dark mode. Preview remains synthetic; not a full dashboard.


## v0.8.1-alpha.5.1 — Tenant Branding Foundation
Baseline Alpha.4.4: user-reported 78/78 UAT, 313/313 automated tests. New migration creates three tenant-scoped tables. TenantBrandingSettings reads active membership and writes only for owner; locks tenant then membership, checks revision, replaces complete override set, audits atomically. Config inspectra-branding defines platform policy; hidden attribution disabled by default. Reset removes overrides, preserving revision history. Primary color is strict six-digit hex with white foreground contrast >=4.5. Brand name max 80, tagline max 160; reject markup delimiters and control characters. Resolve only allowed values, platform fallback; no panel integration until 5.4. No logo upload until 5.2, no GUI until 5.3. No API/business changes. Target 321 tests. Runtime verification pending. Never run migrate:fresh on development DB.

## v0.8.1-alpha.5.2 — Secure Branding Assets
Baseline Alpha.5.1: user-reported 71/71 UAT and 321/321 tests. New migration creates tenant_branding_assets and tenant_branding_asset_events. Owner-only upload/remove, member-only authenticated delivery, policy allowed_assets, PNG re-encoding, per-kind revision and audit. Upload accepts bounded raw bytes; no HTTP upload endpoint yet. Logo max 2 MiB / 2048px, favicon 512 KiB / 512px; output logo 800x400 max, favicon 64x64. Private local disk; never expose through storage link. Files are staged under generated final paths inside tenant lock; old and failed files retained until reconciliation. Cleanup dry-run default, --apply explicitly deletes aged unreferenced files; tenant lock prevents racing writes. No immediate compensation on ambiguous transaction outcome. Default delivery is code-owned I icon. UI and visual integration deferred. Runtime and MySQL concurrency pending. Target 330 tests.


## v0.8.1-alpha.5.3 checkpoint
Alpha.5.2 reported 86/86 UAT and 330/330 tests PASS. Alpha.5.3 adds owner-only Branding & Appearance page; settings and asset actions separate, reset retains assets. Locked tenant/revisions and fresh owner checks. No migration or dependency changes. Target 335 tests; runtime UAT pending. Next: Alpha.5.4 actual panel integration.


## v0.8.1-alpha.5.4 — Tenant Branding Integration
Baseline Alpha.5.3 user-reported 107/107 UAT and 335/335 regression PASS. Tenant presentation resolved only after active tenant context; platform boot resets app branding. Authorized logo/favicon URLs include revision; missing/corrupt assets fall back to text/code-owned default icon. Validated primary color, navigation, density, appearance, escaped brand name/tagline and attribution. No migration or dependency changes. Settings save/reset refresh full page; clean asset actions refresh; dirty asset actions retain draft and offer explicit refresh. Browser appearance enforced by tenant marker without writing global localStorage. User preferences deferred to Alpha.6. Six new tests, target 341. Browser, NPM, Livewire and full runtime pending. No production readiness claim.

## v0.8.1-alpha.6.2 — Settings UI & Actual Integration
Baseline Alpha.6.1: user-reported 34/34 UAT and 349/349 regression. Adds tenant My Preferences, owner Preference Policy, global Language Preferences in both panels, persistent locale menu, and tenant presentation resolution. Admin retains platform theme; only global language is shared. Platform policy remains config-owned. No migration or dependency changes. Save/reset reload the page; discard restores saved draft. Policy changes take effect on next request. Existing session language is not migrated automatically. Target 354 tests; runtime verification pending. Next: Alpha.6.3 hardening.


## Stable checkpoint amendment
See PROJECT_HANDOFF.md and SOURCE_INVENTORY.md for current source baseline; historical descriptions of deferred UI features are superseded by Alpha.7. Existing business contracts remain unchanged. Production debt is tracked in TECHNICAL_DEBT.md. No schema or code change in this release.
