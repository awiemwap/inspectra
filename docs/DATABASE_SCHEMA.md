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
