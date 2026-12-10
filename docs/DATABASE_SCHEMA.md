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
