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

## v0.8.1-alpha.3.5 — Localization coverage
Alpha.3.4 user-reported 131/131 UAT and 279 tests PASS. Alpha.3.5 target 282 tests; runtime pending. Audit command `php artisan inspectra:audit-localization --strict` checks seven custom catalogs, literal references, registered dynamic keys, placeholders and empty translations. Hardcoded candidates are advisory; unknown dynamic references and framework/vendor strings require manual review. Preserve core.location_management. Added selected notifications, GPS/map messages, QR print labels, common Indonesian validation rules and display-only formatting for analytics metrics and calendar. No service, migration, API, CSV or theme changes. Framework built-in translations and remaining validation/notification strings require runtime review; do not claim complete coverage. Next: Alpha.4 theme engine after UAT and any localization follow-up.
