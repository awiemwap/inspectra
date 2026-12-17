# Current status — v0.17.1
Verified self-service registration, selected trial plan/version/days, atomic tenant/owner provisioning implemented v0.11. Confirm actual terms, current flags and SMTP before launch; no invented pricing/duration.

---

# Historical reference — earlier snapshots; superseded where conflicting

# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

Manual mapping to trial version is internal metadata only, not self-service trial activation. No trial duration/grace default imposed. Trial eligibility/verified registration/one-time provisioning deferred v0.11.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Alpha.1 trial configuration status

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

Trial interval flag and zero price validated in internal catalog, no trial provisioning, duration/grace enforcement, registration or real trial customer. Defaults still proposals; do not present as commercial promise.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Trial planning status after stable

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

No public trial flow yet. v0.10 builds entitlement/lifecycle/quota; v0.11 verified registration/provisioning. Proposed 14-day trial, 7-day grace and quotas configurable, not published customer promises.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Free Trial Policy — planned configurable defaults
Trial implemented in v0.11 atop v0.10 entitlement/lifecycle. Not implemented baseline. Customer can try without card or contacting admin. Start only when email verified and tenant/owner/subscription provisioned successfully. UTC starts_at inclusive and ends_at exclusive; duration configurable, default 14 days. Trial config published/version-pinned like other plans; changes do not silently alter existing trial, explicit extension audited.

| Metric/feature | Proposed initial default (admin configurable, not hardcoded commercial limits) |
|---|---|
| Users | 5 |
| Locations | 2 (quota definition to confirm, proposed sites) |
| Assets | 50 |
| Inspection templates | 10 |
| Storage | 250 MB (proposal decimal 250,000,000 bytes, confirm unit in UI/spec) |
| Advanced dashboard | enabled |
| QR inspection | enabled |
| Geofencing | enabled |
| Risk assessment | enabled |
| Corrective action | enabled |
| Work order and SLA | enabled |
| PDF/Excel/CSV | enabled |
| Custom branding | enabled subject to platform policy |
| Remove INSPECTRA branding | disabled |
| External API access | disabled |

Base safety workflows enabled as needed; feature dependencies verified, unknown key deny. No quota/feature supplied by client. Super Admin configures duration/features/limits/lifecycle/grace/retention; monitors remaining trials, expiry, conversion, extensions, abuse, usage. Use registry and versioned config, no permanent hardcoded rules. Quota enforcement includes storage and all creation paths, concurrency and downgrade; see SAAS_ENTITLEMENTS_SPEC.

## Expiry and conversion
Remaining days = ceil(max(0, ends_at-now)/86400) for display (label days, show exact expiry); server evaluates exact UTC instant, not client countdown/scheduler. Reminder defaults proposal 7/3/1 days and expiry, configurable/dedup per trial/version/time; only essential verified-recipient transactional email. Upgrade CTA with available plans. At exact expiry block all operational creates/updates/deletes/inspections/WO/branding regardless of role. Grace proposal 7 days read-only, then read_only per subscription spec: authorized reads and previously entitled export only, billing/upgrade permitted; no automatic delete. Suspended administrative status still denies. No writes to existing business work after expiry. Paid conversion only after verified manual payment; retain tenant/data/audit, plan version/limits applied, over quota no net-new additions. No credit card.
Retention: define explicit approved transparent retention period, export window, deletion/legal exceptions and recovery before commercial go-live; configurable, no automatic deletion on expiry. Separate controlled deletion policy with audit/notice; do not promise indefinite hosting. Privacy Policy/Terms must describe actual limits and retention.

## Abuse prevention and audit
Verify email, Turnstile server-side, rate limiting, dedup and normalize identity; proposed one trial per verified account/company subject to review, privacy-conscious hashed signals and limited retention; shared IP alone not sufficient to block unrelated customers. Audit trial provision/extension/expiry/upgrade/abuse decisions (actor/reason/time/version), no password/token/plain sensitive signal. Admin exception explicitly recorded with expiry. Conversion analytics: unique trial cohort by provisioning date; converted = trial tenants with verified active paid subscription in selected window, denominator unique trial tenants in same cohort, show time window/lag and zero denom N/A; no fabricated revenue.

## Acceptance
Test no card/manual activation, verified start only, default and custom version, exact clock boundary before/at/after, scheduler down enforcement, countdown no authority, quota concurrency, reminders dedup, downgrade data preserved, grace/read-only permissions and export, Owner denial, paid conversion exactly once, abuse protections/privacy and tenant isolation. Report approved assumptions before implementing. No production certification.
