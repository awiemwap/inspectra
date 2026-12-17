# Current checkpoint — v0.18.1 Inspection reports & offline review candidate (16 December 2026 WIB)

Built from packaged v0.18.0 (actual user-local SHA/test totals not supplied). All inspections retain independent final approval. New tenant management report page separates pending anomalous submissions from latest-approved unique active-asset status, category filter, annual print/XLSX/PDF from immutable snapshots, explicit approved QR badge and offline Livewire selected-ID/data alias fix. Repair history immutable; only approved passing reinspection changes result. Offline evidence acceptance still NOT official inspection completion. No schema/dependency changes; Android v0.18.0+180 is byte-identical. New export reuses existing plan flags and dependencies, no plan changes. Six new feature tests; actual PHP/Flutter/MariaDB/browser not run here. See docs/releases/v0.18.1.md for UAT, limits, apply/verify/commit. Restore/compare local source rather than replacing credentials/data. User reported production offline 500 and wants direct reports; no independent PASS claim.

---

# Current checkpoint — v0.18.0 Simplified Inspection Workflow candidate (15 December 2026 WIB)

Owner requests removing analysis/risk/work orders, retaining normal inspection, independent approval and simple repair/reinspection. New candidate built on accepted v0.17.1 checkpoint (owner reported all tests PASS, expected 696). One additive migration, existing records preserved, web/Android follow-up and legacy route/reminder retirement. Manager web approval unchanged; manager follow-up online in Android, Inspector normal recheck task. Advanced KPI and its legacy report export retired; basic dashboard, operations monitor and asset recap CSV retained. No secret/native Android/plan snapshot changes. Mobile 0.18.0+180. Target 702 backend tests (not executed here), 2 new Flutter tests. Static verification only; require local runtime and device UAT before tagging. Read docs/releases/v0.18.0.md and docs/NEXT_TASK.md. Historical guidance below is superseded where conflicting.

---

# INSPECTRA — Authoritative checkpoint v0.17.1 (15 December 2026 WIB)

**Status: development accepted by Product Owner Awim Krisdianto. Not production-certified; Git commit/tag/push to be verified locally.** This is the single latest state. Earlier docs are historical where they name pending steps, old versions, test counts, unsupported features or earlier release targets. Actual local verified Git tree takes precedence over reconstructed source. This ZIP is cumulative retained source plus the final test hotfix and refreshed documentation, not a live export of the user's laptop/server. No production implementation, migrations, application version or dependency versions changed from the v0.17.1 candidate. The mobile version remains 0.17.1+171.

## Evidence, provenance and status

- Baseline before v0.17.1: owner reported 692 automated tests / 3831 assertions PASS (249.71 s).
- v0.17.1 candidate run: **695 passed, 1 failed; 3871 assertions; 252.06 s**. Only failing test was MobileApiTest::test_asset_profile_respects_history_entitlement_without_hiding_asset. The test's simulated plan disabled inspections.execute without disabling dependent features; SaasRegistry correctly rejected it. The first manually applied fix left an undefined off variable; the final accepted fix supplies a literal array of all six disabled flags: inspections.execute, inspections.geofence, findings.risk, findings.corrective, work_orders.core, work_orders.sla. Asset and API entitlements stay enabled. Only this test fixture is changed, no commercial validation bypass.
- Owner confirmed **all tests successful** after final fix. Expected full count **696** (695 previously passing + 1 corrected test), final exact assertion count/time and full terminal log not supplied. Do not reuse the prior 3871 assertions as the final count. Final device-UAT matrix and Flutter test/analyze logs not separately supplied.
- Last supplied audits: app localization 1325 keys checked, 0 errors, 0 review candidates; API 1 live token, 0 expired, 6 revoked, 0 membership denied, 6 operations, 0 errors; FCM OAuth OK, 1 registered device, pending/sent/failed all 0. FCM setup reported working. OAuth success and device registration alone do not prove scheduled end-to-end notification delivery. Prior vendor localization audit 69 files/1107 keys pass; previous UI/SaaS/catalog/billing/etc audited, but repeat on final deployment.
- Earlier SaaS audit: 4 plans/4 versions, 1 mapped and 2 unmapped, no anomalies; this was historical, today's counts and flags not independently checked. Do not assume cutover already complete or auto-map existing tenants.
- Public domain reported https://inspect.patroliqr.id via Cloudflare Tunnel; actual deployed commit, PHP/MariaDB server settings, queue/scheduler, signing configuration, tenant plans and secrets not accessible here. Real source package deliberately excludes environment-specific files, generated mobile/android, pubspec.lock generated on user's device, vendor/node_modules, database/backups and APK.
- Static archive and source integrity verification in preparation workspace; PHP/Flutter runtime unavailable there. Do not claim independently executed tests, production security assessment, signed release APK, penetration test, backup restoration or production SLA.

## Scope implemented and local development status

| Capability | Release | Status and constraints |
|---|---|---|
| Tenant/RBAC, locations, asset/attribute management, QR, versioned templates, manual and scheduled inspections, QR/GPS checks, evidence, independent review | v0.1–v0.7 | Implemented historical baseline |
| Corrective findings, risk assessment, action plan, grouped work orders, SLA, verification, reporting and UI preferences | v0.7–v0.9 | Implemented; approval is not safety certification |
| SaaS versioned plans, grants, subscription lifecycle, count quotas, storage quota, usage dashboard, cutover command | v0.10 | Implemented; enforcement defaults OFF, enable only after explicit mapping and UAT |
| Self-service verification, trial and tenant/owner provisioning, member CRUD and seat enforcement | v0.11 | Implemented; verify live mail and trial configuration |
| Notification outbox, reminders/escalation, secure tenant invitations and reserved seats | v0.12 | Implemented; scheduler, mail and failures need live checks |
| Manual billing: invoice, evidence, independent bank transaction verification, paid activation/renewal | v0.13 | Implemented; no payment gateway, recurring debit, refund automation or tax invoice claim |
| API v1 bearer/device security, mobile role/scope/entitlements; grouped nav, icons, forms and table actions, branded QR/public opt-in | v0.14 | Implemented; retain token/proof separation |
| Android Material 3 corporate UI, runtime HTTPS server, APAR types explicitly selected, real QR/GPS/checklist, annual approved public results and role dashboard | v0.15 | Implemented; maintain QR requirements and independent review |
| Owner-configured ordered patrol route/duration/geofence/challenges, photo quota/retention, FCM, marquee, biometric saved bearer, operations monitor, CSV inventory/recap and bulk QR | v0.16 | Implemented; no claim of tamper-proof device/GPS; polling, not push-streaming |
| Offline permits + encrypted local evidence queue, sync/retry, optional unverified GPS, supervisor review and FCM diagnostic fixes | v0.17.0 | Implemented; approved offline evidence is NOT official task/patrol completion |
| Authenticated QR asset detail, type/serial/location, expiry attribute, annual approved inspection history, task-return link | v0.17.1 | Accepted by operator after test-only hotfix; online detail, no cache |

## Current architecture and invariant decisions

- Laravel 13 + Filament 5 modular monolith, PHP local 8.4, MariaDB deployment and isolated SQLite memory tests, Laravel Vite UI, Flutter Android (Flutter >=3.38, Dart >=3.10) at mobile/. Indonesian/English, corporate blue theme. Source migrations (58 PHP migration files) are authoritative; do not reset user data.
- Tenant scope must cover every operational query/write/export, relationships and identities. Fresh active user+membership+tenant, role, plan lifecycle, feature and quota checks; commercial gate not a replacement for RBAC. Resource-specific role rules in code; never give Owner inspection execution capability in the mobile UI to bypass Inspector workflow.
- Subscription version pinned, dependency graph and grant constraints enforced; seat reservations count; storage shares photo quotas. Never turn off existing commercial safeguards to make a test work.
- Public QR consent per asset with separate results opt-in; approved latest final revision and independent review only, no private info. Mobile bearer asset profile independently scoped/authenticated; history requires inspections.execute/read, basic asset detail requires assets.core/read and assets.view. No guessed expiry; configure date-type expiry_date or existing recognized alias. 25 records/page up to 1000; tenant-local inclusive rolling year to server now. See release notes.
- Offline prepare online, permit bound to tenant/user/membership and exact payload replay. 12 unsynced packages, 6 MB encrypted logical queue, 48 h capture, 7 d upload. Foreground sync every 30 s and manual retry; no guaranteed background upload or offline first login. GPS/time unverified when offline; evidence accepted/rejected by Owner/Supervisor with note. No official inspection/verified KPI/public results until separately designed reconciliation protocol. Online history requires connectivity. Never delete pending device data or uninstall to troubleshoot.
- New mobile camera photos max 100,000 bytes, camera direct, server receipt UTC stamp (not trusted device capture), plan quota and configurable retention, default 90 days; review needs retention long enough. Legacy/immutable manifests/signatures not silently purged. Keep normal QR/GPS checks, exact replay prevention and independence; no promise of impossible-to-cheat.
- Push FCM HTTP v1, generic message, verified current opt-in device, proper Firebase project match and permission; service account only server outside webroot/Git. Android google-services.json and Gradle plugin maintained locally; never package service-account JSON or change signing/applicationId. Biometric stores protected bearer, not account password. Marquee from tenant field settings, refresh approximately 15 s, not dependent on FCM.
- Owner operations monitor polls ~10s when visible, reports filtered by tenant/role/plan; CSV/bulk public QR uses consent, no raw tokens or private submissions. Protect evidence and export against cross-tenant leaks. APP_URL canonical HTTPS. Cloudflare TLS termination must trust intended reverse proxy only; maintain certificate validation (no disable). User's previously fixed local CA path/Gradle and signing not in ZIP.
- Versioned incremental changes, no broad rework or unrelated UI changes. Full release packages plus minimal changed-file list, tests and docs. Keep any locally accepted implementation differences; verify diff before overlay. Never invent tests, release status, real business pricing or data.

## Proposed milestone plan (product-owner decision pending)

Feature MVP approx 85%, production readiness approx 70% as qualitative estimates, not a scored audit. Focus is stabilizing and making the existing core sellable; stop scope creep. Target 31 December 2026 conditional, not promised.

1. v0.18.0 — Production Readiness and Commercial Cutover: no new modules. Staging restore rehearsal, MariaDB integration/concurrency/load checks, tenant mapping and actual commercial flags, production config and scheduler, mail/FCM end-to-end, device APK signing and upgrade, audit/security/privacy/retention review, stable operational docs. Do not enable enforcement automatically or on unmapped tenants; report open issues and gate outcomes.
2. v0.18.1 — Offline reconciliation and reliability (only after Owner decides whether official offline completion is required for v1.0). Design explicit independent review, immutable source provenance and clear offline/GPS-no-fix flags, no fabricated GPS or silent auto-approved completion. If not accepted, pilot with evidence-only limitation documented. Also test network outage, app kill/recovery, duplicate sync, storage expiry and conflicts. No unbounded background location tracking.
3. v0.19.0-rc.1 — Release candidate, selected-tenant pilot, full regression/production-like UAT, signed Android upgrade, rollback/restore drill, audit runbooks, customer documentation, support/onboarding and release notes. Fix launch blockers; no feature creep.
4. v1.0.0 — Conditional stable commercial release after all P0 gates passed and accepted by Owner; manual payment MVP is acceptable if agreed; gateway automation, advanced reporting, more route templates, optional iOS/SSO/IoT remain post-release roadmap.

Start next session with START_NEW_CHAT.md and NEXT_TASK.md; see PRODUCTION_READINESS.md for explicit release gates.

## Handover read order

1. AGENTS.md (active top), this CHECKPOINT.md, docs/PROJECT_HANDOFF.md, docs/NEXT_TASK.md.
2. docs/ROADMAP.md, docs/PRODUCTION_READINESS.md, docs/TECHNICAL_DEBT.md.
3. docs/releases/v0.17.1.md, docs/releases/v0.17.0.md, docs/releases/v0.16.1.md and docs/api/v1.md; inspect actual relevant source before any edits.
4. Source inventory checksums, Git status and latest test results. If using actual local Git copy, reconcile this manifest against it; do not overwrite accepted local fixes.
5. Reconfirm next milestone with owner where it changes business rules. No credentials, real customer data, local app signing keys, Firebase service account, .env, APK or DB in uploads/chat.

