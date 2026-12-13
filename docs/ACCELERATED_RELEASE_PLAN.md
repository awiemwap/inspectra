# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

31 December goal remains conditional; do not skip audit, concurrency, entitlement and quota cutover.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# v0.10.0-alpha.1 implementation prepared

13 December 2026: hotfix 437 tests PASS reported. Alpha.1 internal catalog prepared; expected 466 (29 new), 24 targeted UAT and actual MariaDB concurrency gate pending. 15–17 Dec v0.10 target remains conditional; start alpha.2 after PASS, no shipment of incomplete commercial enforcement. See roadmap and release notes.

---

# Previous checkpoint (historical; status superseded where conflicts)

# Accelerated release checkpoint — 13 December 2026

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

v0.9 target 13–14 Dec reached at local acceptance; stable Git tag pending. Start v0.10 as soon as stable checkpoint verified; 15–17 Dec is a planning target. Defer P1 API/mobile if necessary.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Accelerated commercial release plan — target 31 December 2026
Planning as of 13 Dec; baseline v0.8.1 stable user-reported. Dates targets not guarantees; do not trade tenant isolation/data integrity/security for speed. P0 secure web SaaS is cut line; P1 optional; P2 after release. Parallelize conceptual design but integrate/test cohesive increments, not giant patches.

| Dates Dec | Version / priority | Increment & dependency | Acceptance |
|---|---|---|---|
| 13–14 | v0.9 P0 | alpha.1 KPI foundation; alpha.2 operational KPIs; alpha.3 location/PIC/executive filters; alpha.4 exports/hardening | local regression/UAT per increment, actual KPI definitions, auth and private exports; MySQL profile |
| 15–17 | v0.10 P0 | registry/versioned plans/overrides/add-ons; lifecycle minimum; atomic quotas; legacy tenant mapping | fail closed and owner bypass tests, expiry policy, MySQL concurrency; all service entrypoints covered |
| 18–19 | v0.11 P0 | public site/pricing, verification/reset/Turnstile, atomic self-registration/trial, basic onboarding; requires v0.10 | verified end-to-end registration no admin approval, duplicate/rollback/tenant isolation, trial expiry, essential email |
| 20 | v0.12 P0/P1 | essential email/outbox/retry/reminders, escalation as feasible; use existing work/SLA | worker/scheduler and fresh recipient scope, retries/dedup; advanced notifications may defer |
| 21 | v0.13 P0 | subscription order/immutable invoice/manual transfer/proof/admin approval/activation/up-down/extensions; existing lifecycle | verified activation only, concurrency/idempotency, invoice integrity, grace/retention |
| 22–23 | v0.14 P1 | REST/auth/revocation; reuse services and entitlements | security/contract tests, not required if web SaaS P0 not yet stable |
| 24–26 | v0.15 P1 | Flutter MVP online inspection with API; offline defer | actual device UAT, tenant-user partition, feature and evidence security |
| 27–30 | v0.16 P0 | hardening/pilot: MySQL concurrency, security, load/profile, HTTPS/private storage, deploy isolation, backups/restore, SMTP/queue/scheduler, monitoring, privacy/terms and ops | ALL production gates, representative pilot and rollback |
| 31 | v1.0 conditional P0 | commercial release approved only on evidence | full regression/UAT/integrity/security/operational go-live sign-off |

## Feasibility and decisions
Dashboard+reports in two days, full entitlements in three, signup in two, billing one day and production pilot four days are aggressive. Most critical path: v0.9 → registry/lifecycle/quota → registration/trial → billing/notification → commercial hardening. Start threat model, test design and staging preparation continuously; production-specific gates not postponed solely to final 4 days. Verification/reset must work in v0.11 (v0.12 enhances notifications, not dependency inversion). Subscription lifecycle/plan trial seeding in v0.10 (do not wait until v0.13). Legacy tenants explicitly migrated before enforcement. Existing core remains intact.
If slipping, defer v0.14/v0.15 and use 22–26 Dec to finish P0 and hardening; advanced notifications/sample data/advanced onboarding P1; online web-only commercial release acceptable if ALL P0 confirmed. P2: offline v1.1 if unstable, automated payments, WhatsApp automation, custom domains, SSO, advanced designer, AI predictive maintenance, template marketplace, IoT, ERP. Never announce unavailable features as delivered. If any P0 gate unmet, postpone release or controlled staging/pilot; no production-ready declaration.
## Execution
Per increment inspect source and docs, implement actual code/tests, static lint and localization, ZIP repo-relative+integrity, install instructions, SQLite guarded local tests full regression, focused UAT, Git checkpoint after PASS. Full UAT at stable, consolidate docs. Use exact source from checkpoint, keep v0.8.1 tag unchanged, no business code in planning ZIP. User handles installs/tests/browser/Git. Evidence distinguishes static vs local vs MySQL/pilot. Final gates PRODUCTION_READINESS. P0 unresolved critical/high security blocks all public commercial access.
