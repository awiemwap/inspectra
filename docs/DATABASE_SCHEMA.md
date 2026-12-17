# Current checkpoint — v0.18.0 Simplified Inspection Workflow candidate (15 December 2026 WIB)

Owner requests removing analysis/risk/work orders, retaining normal inspection, independent approval and simple repair/reinspection. New candidate built on accepted v0.17.1 checkpoint (owner reported all tests PASS, expected 696). One additive migration, existing records preserved, web/Android follow-up and legacy route/reminder retirement. Manager web approval unchanged; manager follow-up online in Android, Inspector normal recheck task. Advanced KPI and its legacy report export retired; basic dashboard, operations monitor and asset recap CSV retained. No secret/native Android/plan snapshot changes. Mobile 0.18.0+180. Target 702 backend tests (not executed here), 2 new Flutter tests. Static verification only; require local runtime and device UAT before tagging. Read docs/releases/v0.18.0.md and docs/NEXT_TASK.md. Historical guidance below is superseded where conflicting.

---

# Current schema — v0.17.1
Actual 58 PHP migrations in backend/database/migrations authoritative. After v0.14, API token/grant/operation tables, separate public QR consent/results flags, field_operations migration introduces tenant_field_settings, safety_patrols, safety_patrol_checks, mobile_push_devices, mobile_push_deliveries; offline_field_reports adds offline_field_reports and offline_field_photo_hashes. Mobile photo retention metadata. v0.17.1 profile reads existing attributes and tenant-scoped latest approved submissions/reviews, no schema change. Never reset existing DB; use isolated staging.

---

# Historical reference — earlier snapshots; superseded where conflicting

## Current checkpoint — v0.14.0 REST API & Authentication Foundation candidate (14 December 2026 WIB)

Product Owner reported v0.13.0 + hotfix.1 acceptance: **604 automated tests / 3018 assertions PASS** (212.23 s), 1104 app localization keys and 69 vendor files / 1107 keys zero errors/warnings, UI/SaaS/catalog/subscriptions/outbox/invitations/billing audits clean (4 plans/4 versions; mapped 1/unmapped 2; billing/invitation/outbox counts zero), scheduler and Blade cache PASS. This is user-reported; MariaDB concurrency, UAT coverage and Git tags not independently verified. One v0.14.0 candidate upgrade ZIP adds tenant-bound opaque hashed bearer authentication, device revoke/logout, fresh role/tenant/credential/commercial checks, API-specific checklist grants, assigned online task start/draft/evidence/submit reusing existing validation and evidence services, operation UUID idempotency + state revision, read-only assets/QR/findings/work-orders, audit and emergency revoke CLI. API OFF by default; explicit mapped tenant with api.external, no implicit activation, API quota/feature checks even when web enforcement OFF. Three additive tables, no dependency updates, no localization key changes. 30 new MobileApiTest methods; target 634 not a PASS claim. Local runtime/SQLite/MariaDB/concurrent/browser and security acceptance required. Read docs/releases/v0.14.0.md (32 UAT), docs/api/v1.md, v1.openapi.json and Postman collection. Next after acceptance v0.15.0 Flutter online MVP, v0.16 pilot/hardening, conditional v1.0; no production certification. Previous historical instructions below superseded where conflicting.

---

## Current checkpoint — v0.13.0 Billing & Payment Management candidate (14 December 2026 WIB)

Owner-reported v0.12.0 acceptance: **577 automated tests / 2936 assertions PASS** (212.88 s), app 1061/vendor 1107 localization keys zero errors/warnings, UI and SaaS audits zero anomalies; 4 plans/4 versions, mapped 1/unmapped 2/errors 0; notification and invitation status zero anomalies, scheduler and Blade cache PASS. Baseline is user-reported, MariaDB concurrency scope not independently verified. This cumulative v0.13.0 candidate implements owner invoice/history, private optional transfer proof, Super Admin independent verified reference/amount/currency approval or rejection, atomic idempotent paid activation/renewal and after-expiry plan change, new billing audit and paid-event subscription audit. One additive migration (billing_invoices, billing_submissions, billing_verified_payments, billing_invoice_events); no dependency or historical data changes. 27 new tests, **target total 604**, 43 extra paired UI translation keys (check actual strict audit). Billing creation OFF by default; explicit one-payee configuration, no automatic mapping, no gateway, no proration/refunds, no production certification. IDR catalog values are minor units, verify price display before launch. Actual PHP lint, tests, migration, browser and MariaDB concurrency remain pending. See docs/releases/v0.13.0.md for all install/test/30 UAT/commit instructions and commercial limitations. Next after acceptance: v0.14.0 REST/auth/revocation, then Flutter v0.15, pilot/hardening v0.16, conditional v1.0; prioritize web P0 if deadlines slip. Historical material below superseded where conflicting.

---

## v0.12.0 additions (candidate)
tenant_member_invitations: ULID PK, tenant_id/issued_by/accepted_by restricted FKs, normalized email, allowed role, unique SHA-256 token_hash, state pending/accepted/cancelled, created_at/last_attempt_at/expires_at and accepted/cancelled times UTC, mail_state pending/sent/failed. Live pending expires_at > now counts as reserved without persisted state change. Tenant lock + service check serializes duplicate live email/reservation; accepted membership inserted atomically and audited in tenant_member_events. Historical invitations retained. Raw token is not stored in this table. tenant_notifications: nullable mail_requeued_at (one explicit recovery), tn_inbox_cursor index tenant/user/id. Existing stored rows untouched. No destructive changes; migration acceptance on MariaDB required.

---

## v0.12.0-alpha.1 addition (candidate)
tenant_notifications: ULID PK, tenant_id and user_id restricted foreign keys, allowlisted kind, subject_id (inspection task, work order item or subscription ID as string), UTC due/created/read times, SHA-256 dedupe_key unique per tenant+user, mail_state (disabled/pending/sent/failed/cancelled), attempts, next/sent times. Inbox and delivery indexes. Polymorphic reference is checked against tenant-scoped current subject rows and recipient on generation/access/delivery, not an arbitrary URL. No raw email, body, transport exception or credential persisted. In-app acknowledgment is metadata only; no workflow writes. No retention deletion or automatic remapping. See release notes for exact semantics and MariaDB tests; do not blindly roll back history.

---

# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

## Actual additive alpha.2 schema
- tenant_subscriptions: bigint id, tenant_id ULID unique FK restrict, plan_version_id bigint FK restrict, state/base_state/source, UTC DATETIME starts_at/ends_at/grace_ends_at/updated_at, unsigned revision; unique tenant_id,id composite parent.
- tenant_subscription_events: tenant_id + subscription_id composite FK restrict, actor_id FK users, action, revision unique per subscription, reason, JSON before/after, UTC DATETIME created_at.
- tenant_commercial_grants: id, tenant_id+subscription_id composite FK restrict, kind/registry_key/mode, nullable unsigned bigint amount, UTC start/end/revoked_at, unique tenant_id,id, indexed tenant/kind/key/start.
- tenant_commercial_grant_events: tenant_id+grant_id composite FK restrict, actor FK, action, revision 0 create/1 revoke, unique grant/revision, reason+JSON before/after+UTC created_at. No seeds; archived/subscription/grant history retained.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Additive alpha.1 schema (runtime verification pending)

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

subscription_plans: bigint PK, unique slug, timestamps. subscription_plan_versions: bigint PK, FK plan_id restrict, unique(plan_id,version_number), unique(plan_id,draft_slot) one slot 1 for draft, null for published, unique(plan_id,id) composite parent for events; registry_version, edit_revision, status, typed name/description/currency/billing_interval/nullable unsigned price_minor, feature_flags JSON and quota_limits JSON, published_at, timestamps. subscription_plan_events: bigint PK, composite plan_id/version_id FK, plan_id FK, actor_id users FK restrict, unique(version_id,edit_revision), action/reason and before/after JSON/timestamp. Version revision starts at 0, save/publish increments; clone new revision zero with source snapshot. No tenant FK or subscription rows. MariaDB and SQLite nullable unique semantics tested independently in equivalent SQL fixture, real Laravel migration pending. Future versioned entitlement/usage rows are proposals; do not treat them as implemented or rewrite existing snapshots.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Stable schema unchanged; SaaS proposal remains planned

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

No new v0.9 schema migrations. All planned commercial table names below remain unimplemented; inspect keys/FK and real DB before additive migrations. No arbitrary legacy paid plan or hidden unlimited default.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Current schema facts and proposed commercial schema
## Existing (migration declarations; not live database)
- Tenants ULID, unique slug, administrative status active/suspended/inactive, timezone. Users numeric ID, email_verified_at and is_super_admin. Membership unique (tenant_id,user_id). Separate future subscription status.
- Sites → buildings → floors → areas; assets area_id/asset_type_id/is_active; no generic locations or parent_asset_id in implemented assets.
- KPI actual chains: inspection_tasks(asset_id,due_at,status,assigned_user_id) → inspection_executions(task_id,status) → inspection_submissions(execution_id,revision,submitted_at) → inspection_reviews(submission_id,decision,reviewed_at). Approval decision approve with completed task; do not use submitted_at for approved completion. corrective_findings(submission_id,question_id,status,severity,opened_at); work_order_items(finding_id,work_order_id,status,original_due_at,due_at,remediated_at,sla_breached_at,attempt); work_order_reviews(item_id,attempt,decision,created_at). Join on tenant_id plus key.
- Migrations 140000–140003: platform_ui_settings/platform_ui_setting_events; tenant_ui_settings/tenant_branding/tenant_branding_events; tenant_branding_assets/tenant_branding_asset_events; user_ui_preferences, tenant_user_ui_preferences, tenant_user_ui_policies and corresponding _events (dynamic names omitted by old inventory).

## Proposed only — names/DDL to validate when implemented
| Logical table | Fields / invariant |
|---|---|
| subscription_plans | code unique, label, active/publish state |
| subscription_plan_versions | plan_id + revision unique, currency, integer minor-unit price, interval; immutable published version |
| plan_feature_entitlements / plan_usage_quotas | plan_version_id + registry key unique; enabled or nonnegative limit, explicit unlimited |
| tenant_subscriptions | tenant_id, version_id, lifecycle state, starts_at, ends_at, grace_ends_at, revision; one current subscription enforced, history retained |
| tenant_feature_overrides / tenant_quota_overrides | tenant_id + registry key, explicit allow/deny/limit, reason, effective interval, revision; no conflicting active override |
| subscription_add_ons / tenant_subscription_add_ons | versioned grants/capacity, valid interval, tenant linkage |
| tenant_usage_counters / usage_reservations | tenant_id/key/period where metered, used/reserved, unique operation ID, reconciliation; atomic capacity |
| subscription_events | tenant + subscription, actor/system, reason, previous/new state/version, UTC append-only |
| registration_requests | unique idempotency key, verified user ref, payload hash (no password), slug intent, status/result, expiry |
| terms_acceptances | user, tenant when provisioned, terms/privacy version, accepted_at, separate consent |
| trial_records | tenant, trial version/time boundaries, abuse signals hashed/retained minimally, conversion history |
| subscription_orders / invoices / invoice_lines | tenant, plan version, status, unique invoice number, immutable currency/quantity/price/total/time snapshot |
| payment_submissions / payment_events | tenant+invoice composite ref, private proof/hash, amount/currency, transfer ref, review actor/status/reason/time; unique accepted activation |
| onboarding_progress / notification_outbox | tenant/user or event dedup key, steps/times/result/retries, no secrets |

Tenant-owned tables require tenant_id, composite (tenant_id,id) FK where applicable and tenant+status/date indexes; restrict history deletion. Global catalogs platform-authorized. UTC, integer money, immutable snapshots, locks and revisions, transactional idempotency. Backfill existing tenant subscriptions explicitly before fail-closed enforcement. Validate MySQL EXPLAIN; no speculative migrations. Historical conceptual names below are not actual tables.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Conceptual schema (not migrations)
Business IDs ULID; tenant-owned rows tenant_id NOT NULL; unique (tenant_id,id) for composite references. Global users and tenants; tenant_users membership unique (tenant_id,user_id). Tenant-scoped roles/permissions and site access. Platform roles separate.
- sites -> locations (parent_id, site_id; prohibit cycles)
- asset_types -> asset_type_fields; assets (site_id, location_id, asset_type_id, parent_asset_id, qr_token, status); asset_field_values
- inspection_templates -> inspection_template_versions -> inspection_template_items; inspection_schedules -> inspection_tasks -> inspections -> inspection_answers
- findings (asset/location and source references) -> finding_histories; work_orders -> work_order_actions -> work_order_verifications
- patrol_routes -> patrol_checkpoints; patrol_schedules -> patrol_sessions -> patrol_visits
- attachments, audit_logs, notifications, sync_operations
- plans, modules, plan_modules, subscriptions, tenant_modules
- maintenance_schedules, maintenance_records, incidents, incident_investigations (later)
Use composite tenant FKs, indexes for tenant/status/date, explicit delete restrictions for historical data. Exact types and constraints defined per phase; no migration yet.


## Actual migration inventory through v0.8.0
Migration source is authoritative; starter schema above is conceptual.
- `2026_12_10_040000_add_is_super_admin_to_users_table.php`: users, users
- `2026_12_10_050000_create_tenants_table.php`: tenants
- `2026_12_10_050001_create_tenant_memberships_table.php`: tenant_memberships
- `2026_12_10_070000_create_sites_table.php`: sites
- `2026_12_10_070001_create_buildings_table.php`: buildings
- `2026_12_10_070002_create_floors_table.php`: floors
- `2026_12_10_070003_create_areas_table.php`: areas
- `2026_12_10_080000_create_asset_categories_table.php`: asset_categories
- `2026_12_10_080001_create_asset_types_table.php`: asset_types
- `2026_12_10_080002_create_assets_table.php`: assets
- `2026_12_10_090000_create_asset_qr_identities_table.php`: asset_qr_identities
- `2026_12_10_090001_add_qr_lifecycle.php`: asset_qr_identities, asset_qr_events, asset_qr_identities
- `2026_12_10_100000_create_inspection_templates_table.php`: inspection_templates
- `2026_12_10_100001_create_inspection_template_versions_table.php`: inspection_template_versions
- `2026_12_10_100002_create_inspection_questions_table.php`: inspection_questions
- `2026_12_10_100003_create_inspection_assignments_table.php`: inspection_assignments
- `2026_12_10_110000_create_inspection_schedules_table.php`: inspection_schedules
- `2026_12_10_110001_create_schedule_assets_table.php`: schedule_assets
- `2026_12_10_110002_create_inspection_tasks_table.php`: inspection_tasks
- `2026_12_10_110003_add_generation_completed_at.php`: inspection_schedules, inspection_schedules
- `2026_12_10_110004_add_task_inspector.php`: inspection_tasks, inspection_tasks
- `2026_12_10_110005_add_manual_task_fields.php`: inspection_tasks
- `2026_12_10_110006_add_default_inspector.php`: inspection_schedules, inspection_schedules
- `2026_12_10_120000_create_inspection_executions_table.php`: inspection_executions
- `2026_12_10_120001_create_inspection_answers_table.php`: inspection_questions, inspection_answers, inspection_questions
- `2026_12_10_120002_create_location_geofences_table.php`: location_geofences
- `2026_12_10_120003_create_inspection_location_events_table.php`: inspection_location_events
- `2026_12_10_120004_add_inspection_qr_policy.php`: tenants, inspection_qr_events, tenants
- `2026_12_10_120005_create_inspection_submissions_table.php`: inspection_submissions, inspection_findings, inspection_reviews
- `2026_12_10_130000_create_corrective_findings_table.php`: corrective_findings
- `2026_12_10_130001_create_finding_risk_assessments_table.php`: finding_risk_assessments
- `2026_12_10_130002_create_finding_action_plans_table.php`: finding_action_plans, finding_action_plan_approvals
- `2026_12_10_130003_create_finding_action_templates_table.php`: finding_action_templates
- `2026_12_10_130004_create_work_orders_table.php`: finding_action_plans, work_orders, work_order_items, work_order_events, finding_action_plans
- `2026_12_10_130005_create_work_order_item_events_table.php`: work_order_items, work_order_item_events, work_order_items
- `2026_12_10_130006_add_work_order_sla.php`: work_order_sla_policies, work_order_items, work_order_sla_extensions, work_order_items
- `2026_12_10_130007_create_work_order_evidence_table.php`: work_order_evidence
- `2026_12_10_130008_create_work_order_reviews_table.php`: work_order_items, work_order_evidence, work_order_reviews, work_order_evidence, work_order_items

## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.


## v0.8.1-alpha.5.1 — Tenant Branding Foundation
Baseline Alpha.4.4: user-reported 78/78 UAT, 313/313 automated tests. New migration creates three tenant-scoped tables. TenantBrandingSettings reads active membership and writes only for owner; locks tenant then membership, checks revision, replaces complete override set, audits atomically. Config inspectra-branding defines platform policy; hidden attribution disabled by default. Reset removes overrides, preserving revision history. Primary color is strict six-digit hex with white foreground contrast >=4.5. Brand name max 80, tagline max 160; reject markup delimiters and control characters. Resolve only allowed values, platform fallback; no panel integration until 5.4. No logo upload until 5.2, no GUI until 5.3. No API/business changes. Target 321 tests. Runtime verification pending. Never run migrate:fresh on development DB.

## v0.8.1-alpha.5.2 — Secure Branding Assets
Baseline Alpha.5.1: user-reported 71/71 UAT and 321/321 tests. New migration creates tenant_branding_assets and tenant_branding_asset_events. Owner-only upload/remove, member-only authenticated delivery, policy allowed_assets, PNG re-encoding, per-kind revision and audit. Upload accepts bounded raw bytes; no HTTP upload endpoint yet. Logo max 2 MiB / 2048px, favicon 512 KiB / 512px; output logo 800x400 max, favicon 64x64. Private local disk; never expose through storage link. Files are staged under generated final paths inside tenant lock; old and failed files retained until reconciliation. Cleanup dry-run default, --apply explicitly deletes aged unreferenced files; tenant lock prevents racing writes. No immediate compensation on ambiguous transaction outcome. Default delivery is code-owned I icon. UI and visual integration deferred. Runtime and MySQL concurrency pending. Target 330 tests.

## v0.8.1-alpha.6.1 — User Preference Foundation
Baseline Alpha.5.4: user-reported 341 tests and 109 UAT passed. Adds three preference tables and three append-only audit tables. Global locale is account-scoped; tenant preferences are account+tenant scoped. Owner policy intersects code-owned platform allowlist; defaults allow appearance and density only. Empty preference map inherits; policy empty allowed list denies all. Writes are revision-checked, transactional, and audited; user/tenant/membership locks serialize writes. Corporate primary color is preserved in effectiveTheme. No panel, session or locale integration yet; Alpha.6.2 will implement UI and actual rendering. Admin remains unchanged. Platform policy is config-based. No new dependencies.


## Stable checkpoint amendment
See PROJECT_HANDOFF.md and SOURCE_INVENTORY.md for current source baseline; historical descriptions of deferred UI features are superseded by Alpha.7. Existing business contracts remain unchanged. Production debt is tracked in TECHNICAL_DEBT.md. No schema or code change in this release.
