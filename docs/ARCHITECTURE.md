# Alpha.1 implementation amendment — 13 December 2026
The first part of the planned v0.9 reporting boundary is now implemented: App/Services/DashboardKpi (fixed parameter-bound task cohort aggregate SQL, latest submission/review, explicit tenant equality on every join, current inventory and bounded area search) and App/Filament/Tenant/Pages/KpiDashboard (new page alongside default, locked applied filters and identity, guarded hydrate/actions/render). Scope only manager inspections.verify. Service central authorize seam for v0.10; entitlements not implemented. No data mutations or API routes, no model or migration changes. Read queries not a transactional common snapshot; MySQL profiling/residual consistency verification pending. See release notes for alpha.1 status, roadmap for remaining v0.9 work. Prior architecture plan remains valid for future additions.

---

# Architecture — active planning revision
Preserve modular monolith. Existing TenantContext, TenantScope, BelongsToTenant, TenantPermissions and persistent ResolvePanelTenant middleware, distinct AdminPanelProvider/TenantPanelProvider. Fresh active membership/role and administrative tenant status; tenant status active/suspended/inactive is not subscription. Raw DB joins constrain every tenant-owned relation. Platform no implicit operational access.

## Planned logical boundaries (not existing classes)
- v0.9 read-only KPI/query engine: validated filters, manager permission, aggregates, consistent cohort, private bounded exports, reuse FindingAnalytics and WorkOrderSla semantics; entitlement seam only, no mutation or engine yet.
- v0.10 central registry/entitlement/quota: versioned config, lifecycle+permission+feature+quota conjunction, transactional current read/lock, quota mutation+audit same transaction, async recheck. Shared service across UI/API/mobile/import/export/jobs. No executable tenant definitions or client authority.
- v0.11 registration/public onboarding: public CSRF/session/Turnstile/rate limits, verified identity, transactional idempotent tenant+owner+trial provisioning, post-commit email, private data. Legacy tenant migration must be explicitly mapped; do not silently grant unlimited access or deny service.
- v0.10 lifecycle minimum required for v0.11; v0.13 completes billing, plan-version snapshot, immutable invoice lines, unique payment activation, audit. Expiry checked server side, not scheduler only.
- v0.14 REST and v0.15 Flutter use same services; token revocation/tenant-user partition. Offline later if unstable.
- Existing UI support classes in app/Support/Ui, metric/empty-state Blade, en/id; public site separate from tenant theme; branding security intersects entitlement.
Infrastructure planned Debian 12/Nginx/PHP-FPM/verified DB/Cloudflare Tunnel HTTPS, dedicated routes/vhost/db account/private storage, worker/scheduler, encrypted backup/restore and monitoring. Isolate PatroliQR. MySQL concurrency/load/security and rollback mandatory before production. No migrations in planning.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Architecture
Modular monolith, API-first, monorepo backend/ and mobile/. Laravel + Filament panels /admin and /app; REST /api/v1; Sanctum mobile tokens. Shared database with tenant_id, server-resolved context, policies and composite tenant foreign keys. Modules Tenancy, Organization, Assets, Inspection, Findings, WorkOrders, Patrol, Reporting, Subscription. Services shared by web/API. Flutter feature-based, Riverpod, Dio, Drift/SQLite, secure storage. Local database queue/cache/session and private disk; production Redis and private S3-compatible storage when justified. Apache document root backend/public; production Nginx/PHP-FPM. Versions pending compatibility check. No microservices initially.


## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.


## v0.8.1 UI architecture amendment
Approved insertion before v0.9.0. Alpha.1 introduces an opt-in token stylesheet, allowlisted registry, reusable metric and empty-state components and seed en/id catalogs. No global theme or locale switch yet. Preserve service contracts, permission checks, stable codes and Livewire bindings. No executable tenant templates. Baseline 265 user-confirmed tests; Alpha.1 target 268, pending runtime. See docs/ROADMAP_v0.8.1.md.


## Alpha.2 localization update
Alpha.1.1 user-confirmed 34/34 UAT and 268 tests PASS. Alpha.2 introduces en/id allowlist, authenticated user-keyed session preference, persistent panel middleware, user menu actions and pilot analytics labels. Default/fallback English. Preserve stored codes, UTC dates, CSV contract, authorization and theme. No database migration. Full navigation and content translation deferred to Alpha.3; permanent preferences to Alpha.6. Target 271 tests, runtime pending.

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

## v0.8.1-alpha.6.1 — User Preference Foundation
Baseline Alpha.5.4: user-reported 341 tests and 109 UAT passed. Adds three preference tables and three append-only audit tables. Global locale is account-scoped; tenant preferences are account+tenant scoped. Owner policy intersects code-owned platform allowlist; defaults allow appearance and density only. Empty preference map inherits; policy empty allowed list denies all. Writes are revision-checked, transactional, and audited; user/tenant/membership locks serialize writes. Corporate primary color is preserved in effectiveTheme. No panel, session or locale integration yet; Alpha.6.2 will implement UI and actual rendering. Admin remains unchanged. Platform policy is config-based. No new dependencies.

## v0.8.1-alpha.6.2 — Settings UI & Actual Integration
Baseline Alpha.6.1: user-reported 34/34 UAT and 349/349 regression. Adds tenant My Preferences, owner Preference Policy, global Language Preferences in both panels, persistent locale menu, and tenant presentation resolution. Admin retains platform theme; only global language is shared. Platform policy remains config-owned. No migration or dependency changes. Save/reset reload the page; discard restores saved draft. Policy changes take effect on next request. Existing session language is not migrated automatically. Target 354 tests; runtime verification pending. Next: Alpha.6.3 hardening.


## Stable checkpoint amendment
See PROJECT_HANDOFF.md and SOURCE_INVENTORY.md for current source baseline; historical descriptions of deferred UI features are superseded by Alpha.7. Existing business contracts remain unchanged. Production debt is tracked in TECHNICAL_DEBT.md. No schema or code change in this release.
