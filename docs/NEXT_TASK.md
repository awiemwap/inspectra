# Current checkpoint — v0.18.1 Inspection reports & offline review candidate (16 December 2026 WIB)

Built from packaged v0.18.0 (actual user-local SHA/test totals not supplied). All inspections retain independent final approval. New tenant management report page separates pending anomalous submissions from latest-approved unique active-asset status, category filter, annual print/XLSX/PDF from immutable snapshots, explicit approved QR badge and offline Livewire selected-ID/data alias fix. Repair history immutable; only approved passing reinspection changes result. Offline evidence acceptance still NOT official inspection completion. No schema/dependency changes; Android v0.18.0+180 is byte-identical. New export reuses existing plan flags and dependencies, no plan changes. Six new feature tests; actual PHP/Flutter/MariaDB/browser not run here. See docs/releases/v0.18.1.md for UAT, limits, apply/verify/commit. Restore/compare local source rather than replacing credentials/data. User reported production offline 500 and wants direct reports; no independent PASS claim.

---

# Next task after v0.18.0 candidate
1. Apply package after v0.17.1 backup. Run migration and all targeted/full tests, strict audits and Blade cache. Run Flutter analyze/test and debug on connected device. Verify live FCM and signed APK.
2. Capture exact regression logs, MariaDB concurrent repair/recheck and rollback UAT, acceptance of retirement and old open/closed findings; never declare PASS from static checks.
3. Update CHECKPOINT and tag only after user acceptance. Resolve bugs before new features.
4. Next planned release: v0.18.x pilot and production hardening (billing/entitlements mapping, data backup restoration, scheduler, observability, privacy and offline reconciliation design). Do not reintroduce risk analysis, work orders or advanced KPI without explicit product approval. Stable 1.0 requires actual production and UAT evidence.
Read docs/releases/v0.18.0.md for authoritative instructions. Actual local accepted Git tree takes precedence over reconstructed package.

---

# Next task — proposed v0.18.0 Production Readiness & Commercial Cutover

**Baseline: v0.17.1 development accepted, 696 tests expected and owner reports all pass. Commit/tag/push v0.17.1 first.** No production code changes in this checkpoint beyond test fixture hotfix. Do not advance the version before examining the current Git state and test evidence.

## First actions

1. Read CHECKPOINT.md, PROJECT_HANDOFF.md, PRODUCTION_READINESS.md and TECHNICAL_DEBT.md. Confirm actual repo working tree, release tag and native mobile configuration. Use user-approved test database only; SQLite memory regression; staging MariaDB restore/test distinct from live DB.
2. Inventory production configuration using sanitized statuses only: actual HTTPS route/tunnel, PHP extensions, DB, cache/session, scheduler/queue, mail, FCM OAuth/applicationId/signing, trial and billing switches, SaaS mapping, storage and retention. Never request passwords, private keys, real billing or tenant data.
3. Run audits and cutover check from PRODUCTION_READINESS.md. For any active unmapped/invalid/over-quota or read-only tenant, report and get Owner's plan mapping/terms before altering. Never automatically enable flags. Determine plan fixtures for active/trial/grace/read-only and blocked, downgrade/upgrade and quotas under concurrent requests on MariaDB.
4. Backup DB + private evidence + application config and verified signed APK; restore on separate staging environment. No data loss during migrations; rehearse rollback via previous source + verified backup, avoid down migrations/destructive commands on live DB.
5. Run full web/API/software and actual Android UAT (QR, GPS, APAR, photos, offline queue, push, marquee, exports, billing, roles), test customer email delivery and schedule, collect evidence and timings. Verify signed release APK via apksigner then upgrade without uninstall preserving offline evidence. 
6. Only implement changes needed to close proven P0 defects. Keep existing scope and contracts. Add focused tests for each defect, retain 696 baseline. Update docs and deliver one cumulative ZIP plus safe overlay manifest; label candidate until local tests/UAT accepted.
7. Ask Owner whether approved offline evidence must complete standard inspection/patrol in v1.0. Current choice was review offline/GPS-less evidence, not automatic certification; design explicit reconciliation in separate milestone if approved. Do not silently alter metrics/history.

**Exit gate:** actual staging/audit/security/backup/P0 UAT accepted by Owner; no unresolved critical defect or unmapped active production pilot tenant. Next v0.18.1 only if needed, otherwise v0.19.0 RC. Never mark v1.0 due to date or test count alone.

---

# Historical reference — earlier snapshots; superseded where conflicting

## Current checkpoint — v0.16.1 operations monitoring, asset recap and bulk public QR candidate (14 December 2026 WIB)

User reported v0.16.0 route group bootstrap TypeError then one Windows OpenSSL RSA fake transport test error (43 pass, 1 fail), Gradle artifact timeout followed by successful APK build; install outcome unverified. This backend-only candidate includes both fixes (nested where array, portable test-only OpenSSL configuration), two Owner-only pages (10s visible Livewire polling, pause, patrol detail/stats, current and latest inspection activity with category filter; category/date-filtered asset preview and inventory, approved per-asset recap and detailed CSV), native asset category filter and consent-confirmed/audited atomic public QR batch actions, HTML public cards, link CSV and public-result CSV. Enforces tenant, role, current plan and existing public projections; no raw tokens, internal data or new migrations, no Android/dependency modifications. Seven new feature tests prepared; static and modeled SQLite query checks, OpenSSL CLI and ZIP integrity only; actual PHP/Blade/browser/MariaDB/Android runtime not executed. See docs/releases/v0.16.1.md for limits, 20 UAT, Firebase/install guidance, backup/test/commit/rollback and verification file. Earlier checkpoints historical and superseded where conflicting.

---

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

## Current checkpoint — v0.14.0 REST API & Authentication Foundation candidate (14 December 2026 WIB)

Product Owner reported v0.13.0 + hotfix.1 acceptance: **604 automated tests / 3018 assertions PASS** (212.23 s), 1104 app localization keys and 69 vendor files / 1107 keys zero errors/warnings, UI/SaaS/catalog/subscriptions/outbox/invitations/billing audits clean (4 plans/4 versions; mapped 1/unmapped 2; billing/invitation/outbox counts zero), scheduler and Blade cache PASS. This is user-reported; MariaDB concurrency, UAT coverage and Git tags not independently verified. One v0.14.0 candidate upgrade ZIP adds tenant-bound opaque hashed bearer authentication, device revoke/logout, fresh role/tenant/credential/commercial checks, API-specific checklist grants, assigned online task start/draft/evidence/submit reusing existing validation and evidence services, operation UUID idempotency + state revision, read-only assets/QR/findings/work-orders, audit and emergency revoke CLI. API OFF by default; explicit mapped tenant with api.external, no implicit activation, API quota/feature checks even when web enforcement OFF. Three additive tables, no dependency updates, no localization key changes. 30 new MobileApiTest methods; target 634 not a PASS claim. Local runtime/SQLite/MariaDB/concurrent/browser and security acceptance required. Read docs/releases/v0.14.0.md (32 UAT), docs/api/v1.md, v1.openapi.json and Postman collection. Next after acceptance v0.15.0 Flutter online MVP, v0.16 pilot/hardening, conditional v1.0; no production certification. Previous historical instructions below superseded where conflicting.

---

## Current checkpoint — v0.13.0 Billing & Payment Management candidate (14 December 2026 WIB)

Owner-reported v0.12.0 acceptance: **577 automated tests / 2936 assertions PASS** (212.88 s), app 1061/vendor 1107 localization keys zero errors/warnings, UI and SaaS audits zero anomalies; 4 plans/4 versions, mapped 1/unmapped 2/errors 0; notification and invitation status zero anomalies, scheduler and Blade cache PASS. Baseline is user-reported, MariaDB concurrency scope not independently verified. This cumulative v0.13.0 candidate implements owner invoice/history, private optional transfer proof, Super Admin independent verified reference/amount/currency approval or rejection, atomic idempotent paid activation/renewal and after-expiry plan change, new billing audit and paid-event subscription audit. One additive migration (billing_invoices, billing_submissions, billing_verified_payments, billing_invoice_events); no dependency or historical data changes. 27 new tests, **target total 604**, 43 extra paired UI translation keys (check actual strict audit). Billing creation OFF by default; explicit one-payee configuration, no automatic mapping, no gateway, no proration/refunds, no production certification. IDR catalog values are minor units, verify price display before launch. Actual PHP lint, tests, migration, browser and MariaDB concurrency remain pending. See docs/releases/v0.13.0.md for all install/test/30 UAT/commit instructions and commercial limitations. Next after acceptance: v0.14.0 REST/auth/revocation, then Flutter v0.15, pilot/hardening v0.16, conditional v1.0; prioritize web P0 if deadlines slip. Historical material below superseded where conflicting.

---

## Current checkpoint — v0.12.0 development stable candidate (14 December 2026 WIB)
Owner-reported alpha.1 acceptance: 549 tests / 2793 assertions PASS (98.95 s); app 1035/vendor 1107 locale keys, zero errors/warnings; UI/SaaS audits zero anomalies; 4 plans/4 versions, mapped 1/unmapped 2/errors 0, outbox zero rows/anomalies, schedule list and Blade cache PASS. Scope of browser/SMTP/nonempty fixture and MariaDB tests not independently established. Single alpha.2 + stable candidate overlay requires accepted alpha.1. Adds verified-owner email-only hashed single-use 48h invitations, seat reservation across owner writes and quota-enforced platform path, correct existing-account credentials and new self-chosen password, safe fragment-to-POST, cancellation/resend and status audit. Adds opt-in manager escalation at >=24h, cursor inbox and one-time manual terminal reminder recovery, makes historical demo schedule opt-in non-production. 22 invitation + 6 added notification tests; target 577, target app 1061 keys. Static checks only; local runtime/UAT required. Two additive migrations, no package changes. All new feature flags OFF by default; no auto remapping, no destructive retention or production certification. See docs/releases/v0.12.0.md for installation/30 UAT/known limits/commit. After acceptance next v0.13 billing. Historical directions below are superseded where conflicting.

---

## Current checkpoint — v0.12.0-alpha.1 candidate (14 December 2026 WIB)
Product Owner confirmed v0.11.1: 532 automated tests / 2708 assertions PASS, browser verification PASS; app 1021/vendor 1107 translation keys, no errors; UI and SaaS audits zero anomalies, 4 plans/4 versions, mapped 1/unmapped 2/errors 0 (informational before cutover). This is reported baseline, not an independent rerun. Alpha.1 actual incremental source adds private notification inbox, overdue assigned inspection and SLA reminders, trial ending/expired owner reminders, opt-in verified-recipient generic email database outbox, dedupe, retry, status and scheduler entries. One additive migration; no dependency changes. Flags default OFF; no auto mapping. 17 added tests, target 549; 14 added locale keys, target 1035. Runtime PHP/SQLite/MariaDB/SMTP/browser acceptance pending. See docs/releases/v0.12.0-alpha.1.md for install/24 UAT, safety limits, and Git checkpoint. Only advance after PASS. Alpha.2: escalation, paged inbox, notification hardening/retention/recovery and secure invitations with reserved seats; not yet implemented. Prior historical instructions below superseded where they conflict. Never migrate:fresh on inspectra_dev or deploy a candidate.

---

## Current candidate — v0.10.0-alpha.4 (13 December 2026 WIB)
Alpha.3.1 owner reports tests and all audits PASS, two tenants unmapped; expected baseline 506, exact independently verified count unavailable. Alpha.4 candidate implements atomic count quotas for active memberships, retained sites/assets, root inspection templates, and pinned plan names in admin mapping list. Default both commercial and quota enforcement OFF; enable only on mapped disposable dev tenants. No migration/dependencies/storage quota/automatic assignment. 16 new tests (target 522 from 506), 1 locale key (target 995 app keys), all runtime checks pending. Read docs/releases/v0.10.0-alpha.4.md for install, 20 UAT and MariaDB race/rollback/snapshot gate. Next alpha.4.1 storage reservation/reconciliation, then alpha.4.2 usage/coverage and alpha.5 cutover. Do not tag/deploy before PASS. Raw SQL/bulk writes must not bypass guarded models. Historical directions superseded.

<!-- Latest checkpoint: v0.10.0-alpha.3 enforcement preview; see docs/releases/v0.10.0-alpha.3.md. Default OFF; complete alpha.3.1 coverage before cutover or quota. 500 baseline owner-reported; 502 expected, unverified. -->
# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

Run the release guide and stop on any failure. After local acceptance implement alpha.3; include actual call-site inventory, dual RBAC/commercial controls, regression and safe observe/cutover plan.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Next task — verify alpha.1 and implement lifecycle alpha.2 only after PASS

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

Require actual 466/466 expected regression (29 targeted), 24/24 UAT and MariaDB race results incl 1 publish and one stale denial. Do not claim pending results pass. After acceptance design lifecycle version pointer, effective state and explicit legacy mapping dry-run, bounded grants, no operational enforcement yet.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Next task — commit v0.9.0 Stable, then v0.10.0-alpha.1

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

Apply docs and verify local Git checkpoint per stable release. Alpha.1 only as ROADMAP_v0.10.0: actual code, additive migrations, version validation, designated platform admin, tests, EN/ID, incremental ZIP. No operational enrollment/enforcement against unmapped tenants, no pricing promises.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Next task — verify alpha.4 then stable gate (13 December 2026)

Alpha.3 local acceptance (13 December 2026): Product Owner reported 412/412 automated tests and 24/24 UAT PASS. User confirmation, not an independently rerun suite or separately supplied log. Verify alpha.3 commit and tag before applying this patch.

Alpha.4 source patch prepared. Added 25 ReportExportTest methods: expected targeted 25/25 and full regression 437 (412 + 25), NOT reported PASS. 27 EN/ID additions: target app audit 827 keys (800 + 27, if baseline unchanged), vendor 1107 unchanged. PHP lint, Laravel tests, localization/integrity audits, actual MySQL/MariaDB profile, downloads and browser UAT remain local gates. Do not mark v0.9.0 stable until all are satisfied.

Manager-only KPI Dashboard exports (CSV, genuine OOXML XLSX, text PDF) reuse PerformanceDashboard, ReportFilters and applied filters. Each file is recalculated in its own read snapshot; matching report scope does not mean frozen metrics from a previously rendered page. Snapshot read-only mode where supported; authorization before, during, and after snapshot/encoding; native private POST downloads, encrypted scope expires in 15 minutes. No migration, package, API workflow, public export storage or entitlement-engine changes. Aggregate report limits remain 50 groups per table and top 5 priority groups; note truncation. PDF uses fixed text-only A4, no embedded Unicode font; unsupported characters shown as U+ notation. CSV and XLSX preserve UTF-8 except XML-invalid controls replaced visibly in XLSX. XLSX (not CSV) guarantees typed text/leading-zero identifiers and numeric cells.

Read docs/releases/v0.9.0-alpha.4.md for copy/paste installation, tests, profile, 28-step UAT and release gate. Stop for failure; supply exact output and fix alpha.4 before stable. No deployment or v0.10.0 until stable acceptance; entitlement/trial/self-registration scope remains on roadmap.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Next task — verify v0.9.0-alpha.3 locally

Alpha.2 local acceptance (13 December 2026): Product Owner reported 393/393 automated tests and 20/20 UAT PASS. This is user confirmation, not an independently rerun suite or separately supplied terminal log. Alpha.1 earlier evidence: 377 tests and 16/16 UAT PASS. Verify local commit/tag status before applying the next patch; never move stable tags.

Alpha.3 source patch implemented; PHP lint, Laravel automated tests, strict localization audits, MySQL runtime and browser UAT remain pending locally. Added 19 PerformanceDashboardTest methods; expected full regression 412 tests (393 + 19). Added 35 EN/ID keys; target app audit 800 keys if the accepted alpha.2 catalog has 765. No schema, dependency, route/provider registration, entitlement code or business workflow changes.
1. Establish clean accepted alpha.2 commit checkpoint, then unzip alpha.3 at repository root.
2. Follow all lint/build/test/audit and P01–P24 UAT checks in docs/releases/v0.9.0-alpha.3.md. Do not migrate/reset development database.
3. Stop on FAIL; report exact output and fix first. If all pass, commit staged patch and optionally create a new immutable prerelease tag. Preserve stable tags.
4. Then proceed alpha.4: CSV/XLSX/PDF with allowlisted report types/columns, fresh authorization at data/export/download, private files/bounded rows/formula injection safety, pagination, MySQL explain/load and snapshot consistency, final regression + final UAT. Review dependency/security/license before adding export packages. No SaaS code in alpha.3/alpha.4 unless separately planned.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Next task — verify v0.9.0-alpha.2 locally

Alpha.1 local acceptance evidence (13 December 2026): user confirmed browser UAT 16/16; supplied terminal transcript shows DashboardKpiTest 14/14 (83 assertions), full suite 377/377 (1463 assertions), application localization 699 keys, 0 errors/review candidates; vendor localization 1107 keys, 0 errors/warnings. These are user-run results, verified against the supplied output; they were not rerun in the patch environment. Local Git commit/tag state still needs verification.

Alpha.2 source patch prepared; local PHP lint, automated suite, localization audits and browser UAT still pending. 16 new OperationalDashboardTest methods; expected full suite 393 tests (377 + 16), not a reported PASS. No migration, dependency, default Dashboard or business workflow changes. Next alpha.3 only after alpha.2 acceptance.
1. Confirm clean, accepted alpha.1 checkpoint and apply alpha.2 ZIP at repository root.
2. Follow all lint/build/test/audit commands and UAT O01–O20 in docs/releases/v0.9.0-alpha.2.md (no migration in development DB).
3. If any FAIL, send exact output and fix before proceeding. If all PASS, commit staged patch and optionally create a new immutable prerelease tag; do not move v0.8.1.
4. Then implement alpha.3 location/PIC + executive + shared report filters. Do not begin export or SaaS changes in alpha.2. Make the next patch self-contained with tests, docs and actual acceptance gate.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Active task — validate v0.9.0-alpha.1 locally
Apply the v0.9.0 Planning Update if needed, then alpha.1 source patch. Do not move stable v0.8.1 tag.
1. Follow docs/releases/v0.9.0-alpha.1.md: explicit /c/php84/php.exe, verify source paths and migration safety, optimize:clear, npm run build, PHP lint (changed PHP only), DashboardKpiTest (14 tests) and full regression (expected 377 tests = prior 363 + 14). Run application/vendor localization audit; UI integrity audit with setting writes paused. No migrate:fresh/db:wipe; no migration or dependency installation required.
2. Execute focused UAT listed in release notes: manager role, default dashboard for viewer/inspector, tenant isolation, inventory vs date/area, inclusive UTC date boundary, approved-review time, empty and cancellation, invalid filters, search bound, EN/ID responsive theme and no write. Report actual outcomes; if error, diagnose before hotfix.
3. Only after PASS commit alpha.1 and optional immutable prerelease tag per local Git practice; never modify v0.8.1.
4. Next development: alpha.2 operational KPI expansion (asset readiness, inspection compliance trends, findings/risk, work orders/SLA). Reuse DashboardKpi read-only and central permission seam, CorrectiveFindingRegistry/FindingAnalytics and WorkOrderSla, actual states and review timestamps. No fake readiness or certification. Keep current cohort semantics intact or explicitly version any changes; add regression/authorization/duplicate-join tests and bilingual views. No v0.10 entitlement engine yet.

---

# Previous planning checkpoint (historical, superseded for alpha.1)

# Active task — after documentation checkpoint
**v0.9.0-alpha.1 Dashboard Foundation & KPI Engine**. Planning ZIP only; code not started. After applying, verify diff contains only Markdown and commit docs without moving v0.8.1 tag. Reconfirm 363 baseline tests locally, SQLite memory guard.

1. Inspect backend/app/Tenancy/TenantPermissions.php, TenantContext.php, TenantScope.php; TenantPanelProvider; models/migrations for assets, areas, tasks, executions, submissions, reviews; FindingAnalytics, CorrectiveFindingRegistry, WorkOrderSla, existing tests and two inspectra Blade components. Verify actual source, preserve local changes.
2. Implement cohesive read-only centralized queries, manager-only inspections.verify independently on service/page/action, tenant-derived scope, strictly validated UTC [start,next-day-end) <=366 calendar days and optional scoped area, current counts vs due cohort and approved timestamp. No mutation, no invented readiness, no raw user SQL, no new migration/dependency without justification. Make permission seam easy to extend v0.10; no commercial engine.
3. Integrate page/widgets without breaking default dashboard for roles or panel theme. EN/ID labels, metric/empty-state components, filter/empty/error states, responsive; show N/A denominator=0 and explicit as-of time/cohort.
4. Add automated isolation/permission/revocation, foreign area, invalid range, duplicate joins, cancellation, late vs approved on-time, empty cohort, read-only and query-bound tests. Keep all existing tests. Static lint (actual changed PHP), local localization audits and run full regression with /c/php84/php.exe artisan test. State actual executed vs pending.
5. Produce actual repo-relative incremental ZIP, validate archive; installation instructions, focused UAT (manager/inspector/viewer, tenant A/B, empty data, date boundaries, mobile light/dark EN/ID), DB unchanged. After user confirms PASS, git checkpoint then alpha.2. No production deployment.
Later grouping and KPI contracts in ROADMAP_v0.9.0; schedule in ACCELERATED_RELEASE_PLAN.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Current authoritative checkpoint — v0.8.1 development stable (2026-12-12)

Alpha.7 user-reported local results: 363/363 automated tests, 96/96 final UAT, zero UI integrity anomalies, 660 application translation keys (zero errors and hardcoded candidates), 1107 vendor keys (zero errors/warnings). Alpha.6.3 includes Hotfix.1 correcting the test exception namespace. These are user-reported results, not independently rerun in this documentation build. Historical pending/target statements below are retained for traceability and superseded by this checkpoint. Stable tag is pending user commit/tag/push. Development stable is not production certification. Next: v0.9.0-alpha.1, read docs/PROJECT_HANDOFF.md and docs/ROADMAP_v0.9.0.md. No business source changes in this documentation package.

---

# Next task
Install Alpha.2, run 271 target tests and browser UAT. After passing, Alpha.3 existing module localization.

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

## v0.8.1-alpha.6.1 — User Preference Foundation
Baseline Alpha.5.4: user-reported 341 tests and 109 UAT passed. Adds three preference tables and three append-only audit tables. Global locale is account-scoped; tenant preferences are account+tenant scoped. Owner policy intersects code-owned platform allowlist; defaults allow appearance and density only. Empty preference map inherits; policy empty allowed list denies all. Writes are revision-checked, transactional, and audited; user/tenant/membership locks serialize writes. Corporate primary color is preserved in effectiveTheme. No panel, session or locale integration yet; Alpha.6.2 will implement UI and actual rendering. Admin remains unchanged. Platform policy is config-based. No new dependencies.

## v0.8.1-alpha.6.2 — Settings UI & Actual Integration
Baseline Alpha.6.1: user-reported 34/34 UAT and 349/349 regression. Adds tenant My Preferences, owner Preference Policy, global Language Preferences in both panels, persistent locale menu, and tenant presentation resolution. Admin retains platform theme; only global language is shared. Platform policy remains config-owned. No migration or dependency changes. Save/reset reload the page; discard restores saved draft. Policy changes take effect on next request. Existing session language is not migrated automatically. Target 354 tests; runtime verification pending. Next: Alpha.6.3 hardening.

## v0.8.1-alpha.6.3 — Preference Security Hardening
Baseline Alpha.6.2: user-reported 82/82 UAT and 354/354 tests. Current-read locks on policy and preference rows during writes, revision-qualified updates, bounded payloads, fresh page hydration authorization, discard reloads current revision, request/auth locale identity check, no new locale session writes. Six new tests; target 360. No migration or dependencies. Existing tests unchanged. MySQL concurrency, actual Livewire tampering, browser theme storage and performance remain runtime verification items; no production readiness claim.


# v0.8.1-alpha.7 — release audit increment
Baseline: Alpha.6.3 + Hotfix.1; user reported 360 tests and 66 UAT passing. This patch adds three tests (target 363), no migration or dependency. Run `php artisan inspectra:audit-ui-integrity` while settings writes are paused; read-only revision count/range, orphan events, paired branding rows and singleton checks. It does not prove audit content authenticity, file integrity or production concurrency. Scalar branding metadata now falls back to null; oversized policy lists rejected early. No runtime execution in build environment. Production gates: MySQL concurrent writes, actual Livewire tampering, browser storage and accessibility tests, query profiling, backup/restore and deployment security. Development stable only after local regression and review; not production certification.


## Active task (supersedes historical tasks)
v0.9.0-alpha.1 Dashboard Foundation & KPI Engine. Follow detailed contract in ROADMAP_v0.9.0. First inspect current source and run baseline tests; implement only Alpha.1. No production deployment.


## v0.10.0-alpha.3.1 candidate update
Baseline 502 PASS (user verified); candidate target 506, runtime pending. See docs/releases/v0.10.0-alpha.3.1.md for scope, limitations and UAT. Keep enforcement disabled outside development validation. Do not advance to quota enforcement until acceptance.
