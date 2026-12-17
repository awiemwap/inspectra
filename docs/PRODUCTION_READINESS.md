# Current checkpoint — v0.18.0 Simplified Inspection Workflow candidate (15 December 2026 WIB)

Owner requests removing analysis/risk/work orders, retaining normal inspection, independent approval and simple repair/reinspection. New candidate built on accepted v0.17.1 checkpoint (owner reported all tests PASS, expected 696). One additive migration, existing records preserved, web/Android follow-up and legacy route/reminder retirement. Manager web approval unchanged; manager follow-up online in Android, Inspector normal recheck task. Advanced KPI and its legacy report export retired; basic dashboard, operations monitor and asset recap CSV retained. No secret/native Android/plan snapshot changes. Mobile 0.18.0+180. Target 702 backend tests (not executed here), 2 new Flutter tests. Static verification only; require local runtime and device UAT before tagging. Read docs/releases/v0.18.0.md and docs/NEXT_TASK.md. Historical guidance below is superseded where conflicting.

---

# Production readiness — v0.17.1 (15 December 2026 WIB)

Development accepted: 696 expected tests, owner confirms all passed. Production readiness NOT yet certified. This checklist is current; historical gates below provide context only. Target 31 December 2026 conditional.

## P0 launch gates (all require evidence and owner sign-off)

| Gate | Current evidence | Acceptance before v1.0 |
|---|---|---|
| Git/source | Full release archive and user-reported PASS | Compare deployed commit/tag, clean verified backup, no secrets |
| Database | SQLite automated regression accepted, older MariaDB checks passed historically | Current migrations on disposable MariaDB clone, tenant isolation, duplicate/idempotency and quota races, profiles at realistic volume |
| Commercial | Plans/quotas/usage/cutover command implemented; historical unmapped tenants | All active serving/pilot tenants mapped explicitly; users/locations/assets/templates/storage limits, trial/grace/read-only/suspended; Owner reviews over-quota; all three switches enabled only after dry-run/backup and approval |
| Self-service and billing | Trial + manual billing implemented | Verify actual email, invitation seats, replays and expiry, payment verification with dummy data, pricing/terms/refund process agreed, no automated billing promise |
| Infra/security | Live HTTPS over Cloudflare reported working, OAuth OK | APP_ENV production/debug off, restricted proxy trust/headers, TLS CA validation, service users/private storage, secrets/rotation, dependency and tenant API/public access assessment, rate limits/shared cache, log hygiene; fix high-risk findings |
| Backup & recovery | Not evidenced | Encrypted scheduled backup (DB, private evidence, secure config), restore on isolated clone including links/QR, documented RPO/RTO and rollback rehearsal |
| Scheduler & delivery | Audit/schedule historically passed, FCM registered device | Actual one scheduler runs generation/delivery/purge, controlled SMTP and FCM delivery foreground/background, retry/failure/duplicate visibility, retention and quotas |
| Mobile | Android Debug successful, code candidate accepted | flutter analyze/test, real-device offline/online/GPS assertions, signed release verify with apksigner, upgrade existing applicationId/cert without uninstall, preserve pending reports, test Android 16 and supported devices |
| Offline policy | Offline evidence-only review implemented | Confirm evidence-only accepted for pilot or approved explicit reconciliation; data not falsely presented as official. Test restart/time mismatch/not available GPS, QR revoked, no signal, retry/conflict, expiry and storage |
| UX/customer | Corporate theme and operational screens built | Full role-based acceptance of workflows (including CSV/bulk QR, APAR detail, expiry conflict and year boundaries), onboarding docs, help/privacy/retention/operating terms, pilot feedback |
| Monitoring/support | Operations page and audits implemented | Actual alarms on scheduler/DB/storage/FCM/email, error tracking with redaction, named operational owner, triage/runbook |

## Non-destructive local / staging checks (Git Bash)

    cd /c/Projects/inspectra/backend
    php artisan optimize:clear
    php artisan test
    php artisan inspectra:audit-localization --strict
    php artisan inspectra:audit-vendor-localization --strict
    php artisan inspectra:audit-ui-integrity
    php artisan inspectra:audit-saas-catalog
    php artisan inspectra:audit-saas-subscriptions
    php artisan inspectra:check-saas-cutover
    php artisan inspectra:notifications:status
    php artisan inspectra:invitations:status
    php artisan inspectra:audit-billing
    php artisan inspectra:audit-api
    php artisan inspectra:audit-field
    php artisan inspectra:push:diagnose --probe
    php artisan inspectra:photos:purge --dry-run
    php artisan schedule:list
    php artisan migrate:status
    php artisan view:cache
    php artisan optimize:clear

Check real exit codes. A passing cutover command can still emit over-quota warnings; read output and resolve or document Owner-approved action. Never use migrate:fresh, db:wipe, production seed, automatic rollback/down or purge --apply against live data. The photo purge dry-run is a status check; actual retention policy requires consent and scheduler monitoring. On production only run authorized read-only checks as appropriate; tests belong to isolated environment. --probe contacts Google OAuth but does not deliver push. Production scheduler writes are not triggered in this checklist.

Mobile: keep existing android/, plugin, client config and signing; from mobile, flutter pub get, flutter analyze, flutter test, flutter devices, flutter run on connected device; controlled release build with existing signing followed by apksigner verify and adb install -r only after signature verification. Do not uninstall or clear app data before offline reports synchronized.

---

# Historical reference — earlier snapshots; superseded where conflicting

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

## Current checkpoint — v0.14.0 REST API & Authentication Foundation candidate (14 December 2026 WIB)

Product Owner reported v0.13.0 + hotfix.1 acceptance: **604 automated tests / 3018 assertions PASS** (212.23 s), 1104 app localization keys and 69 vendor files / 1107 keys zero errors/warnings, UI/SaaS/catalog/subscriptions/outbox/invitations/billing audits clean (4 plans/4 versions; mapped 1/unmapped 2; billing/invitation/outbox counts zero), scheduler and Blade cache PASS. This is user-reported; MariaDB concurrency, UAT coverage and Git tags not independently verified. One v0.14.0 candidate upgrade ZIP adds tenant-bound opaque hashed bearer authentication, device revoke/logout, fresh role/tenant/credential/commercial checks, API-specific checklist grants, assigned online task start/draft/evidence/submit reusing existing validation and evidence services, operation UUID idempotency + state revision, read-only assets/QR/findings/work-orders, audit and emergency revoke CLI. API OFF by default; explicit mapped tenant with api.external, no implicit activation, API quota/feature checks even when web enforcement OFF. Three additive tables, no dependency updates, no localization key changes. 30 new MobileApiTest methods; target 634 not a PASS claim. Local runtime/SQLite/MariaDB/concurrent/browser and security acceptance required. Read docs/releases/v0.14.0.md (32 UAT), docs/api/v1.md, v1.openapi.json and Postman collection. Next after acceptance v0.15.0 Flutter online MVP, v0.16 pilot/hardening, conditional v1.0; no production certification. Previous historical instructions below superseded where conflicting.

---

## Current checkpoint — v0.13.0 Billing & Payment Management candidate (14 December 2026 WIB)

Owner-reported v0.12.0 acceptance: **577 automated tests / 2936 assertions PASS** (212.88 s), app 1061/vendor 1107 localization keys zero errors/warnings, UI and SaaS audits zero anomalies; 4 plans/4 versions, mapped 1/unmapped 2/errors 0; notification and invitation status zero anomalies, scheduler and Blade cache PASS. Baseline is user-reported, MariaDB concurrency scope not independently verified. This cumulative v0.13.0 candidate implements owner invoice/history, private optional transfer proof, Super Admin independent verified reference/amount/currency approval or rejection, atomic idempotent paid activation/renewal and after-expiry plan change, new billing audit and paid-event subscription audit. One additive migration (billing_invoices, billing_submissions, billing_verified_payments, billing_invoice_events); no dependency or historical data changes. 27 new tests, **target total 604**, 43 extra paired UI translation keys (check actual strict audit). Billing creation OFF by default; explicit one-payee configuration, no automatic mapping, no gateway, no proration/refunds, no production certification. IDR catalog values are minor units, verify price display before launch. Actual PHP lint, tests, migration, browser and MariaDB concurrency remain pending. See docs/releases/v0.13.0.md for all install/test/30 UAT/commit instructions and commercial limitations. Next after acceptance: v0.14.0 REST/auth/revocation, then Flutter v0.15, pilot/hardening v0.16, conditional v1.0; prioritize web P0 if deadlines slip. Historical material below superseded where conflicting.

---

# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

P0 incomplete: alpha.2 not enforcement. Local migration/lint, 500 expected tests, 28 UAT and all audits, MariaDB races, future quota enforcement and mapping cutover, verification/load/security/pilot still required.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.1 local acceptance and production gates

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

No production deployment. Actual MariaDB additive migrations and concurrent publish/clone checks on disposable/local test dataset required; retain full test/audit output. Production P0 gates unchanged.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Development gate accepted; production gates open

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

Reporting profile PASS reported but no numeric profile logs or pilot proof supplied. Retain profile evidence locally, repeat with representative production-like volume. No commercial gate waived; all P0 production gates below remain open until documented.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Alpha.4 release gate update

Alpha.3 local acceptance (13 December 2026): Product Owner reported 412/412 automated tests and 24/24 UAT PASS. User confirmation, not an independently rerun suite or separately supplied log. Verify alpha.3 commit and tag before applying this patch.

Alpha.4 source patch prepared. Added 25 ReportExportTest methods: expected targeted 25/25 and full regression 437 (412 + 25), NOT reported PASS. 27 EN/ID additions: target app audit 827 keys (800 + 27, if baseline unchanged), vendor 1107 unchanged. PHP lint, Laravel tests, localization/integrity audits, actual MySQL/MariaDB profile, downloads and browser UAT remain local gates. Do not mark v0.9.0 stable until all are satisfied.

Read docs/releases/v0.9.0-alpha.4.md for copy/paste installation, tests, profile, 28-step UAT and release gate. Stop for failure; supply exact output and fix alpha.4 before stable. No deployment or v0.10.0 until stable acceptance; entitlement/trial/self-registration scope remains on roadmap. Representative MySQL/MariaDB profile and actual generated file opens required before stable; SQLite alone is not production proof. No commercial production certification. No schema changes or package updates.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Conditional release gates — 31 December 2026 target
NOT PRODUCTION READY. v0.8.1 tests/UAT user-reported only; all new commercial gates open. Require artifact/date/environment/owner and evidence for each, plus explicit go-live approval.

- [ ] Full automated regression PASS (SQLite safe test env), final functional UAT across all released scopes, DB integrity audit PASS and no critical/high unresolved findings.
- [ ] Cross-tenant/user, role, Livewire tampering, direct service/export/file/job/API where released security tests PASS; entitlement bypass including Owner PASS.
- [ ] Disposable MySQL concurrent quota, provisioning, billing, task/review, rollback/migration and first-write races PASS; DB integrity and no over-cap commits.
- [ ] Public registration abuse/Turnstile/rate limit/CSRF/unique slug/duplicate and verified email/password reset PASS.
- [ ] Trial expiry independent of scheduler, lifecycle/grace, retention/downgrade/writes and subscription/billing integrity PASS; invoice/payment review, immutable snapshot.
- [ ] Dependency vulnerabilities reviewed and threats remediated; GPS evidence residual risks documented and tested.
- [ ] Production Debian/Nginx/PHP-FPM/database/Tunnel/HTTPS verified, proxy/cookie/TLS/secrets/APP_DEBUG=false, private storage/access and quota; PatroliQR unaffected.
- [ ] Encrypted backup database and private files, actual restore drill/RPO/RTO and rollback rehearsal.
- [ ] Load testing representative data, MySQL EXPLAIN/query profiling/index review, limits, measured capacity/latency.
- [ ] Queue/scheduler/SMTP verification, monitoring/error logging redaction, alert drill, operational runbook/owner.
- [ ] Privacy Policy/Terms, consent versions, retention/deletion, contact, billing/tax/payment/refund rules reviewed; no customer data deleted automatically.
- [ ] Pilot with realistic isolated data, accessibility/browser matrix, final go-live/rollback decision.
P1 REST/mobile can be deferred/disabled explicitly and not advertised as delivered; P0 cannot be waived. If gates unmet, remain Development Stable / staging or controlled pilot and postpone public commercial availability.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Production readiness gates
Development stable only; no production sign-off. User-reported local functional baseline passed. All production-specific gates below remain open.

- [ ] Independent tenant/role and Livewire penetration test; fix critical/high findings.
- [ ] Disposable MySQL concurrency, isolation, rollback and migration rehearsal.
- [ ] Load test representative tenants, evidence and exports; define latency and capacity targets.
- [ ] Debian/Nginx/Tunnel deployment isolation, TLS, firewall, least privilege, APP_DEBUG=false, secret rotation.
- [ ] Backup database and private storage; encrypted offsite copies; restore drill and RPO/RTO agreement.
- [ ] Queue/scheduler supervision, monitoring, alerting, log redaction and incident response.
- [ ] Dependency vulnerability review and patch policy; browser/accessibility matrix.
- [ ] Data retention, privacy, audit integrity and evidence recovery policy.
- [ ] Staging acceptance, rollback plan, operational owner and formal go-live approval.
