# Source inventory — v0.17.1 checkpoint
Cumulative retained 824-file candidate plus final test-only hotfix and refreshed docs. Current release manifests v0.17.1-checkpoint-files.sha256 and v0.17.1-checkpoint-full.sha256 record exact bytes; former for minimal overlay, latter archive excludes itself. Older candidate checksums historical. Actual local generated native config, Git and secrets omitted; preserve verified local changes. See CHECKPOINT.md.

---

# Historical reference — earlier snapshots; superseded where conflicting

# INSPECTRA — active v0.10.0-alpha.2 checkpoint (13 December 2026 WIB)

**Alpha.1 local acceptance:** Product Owner reported 466 automated tests, 24/24 UAT and all audits PASS. User-reported evidence, no exact assertion count, logs, MariaDB race timings or Git state provided. Prior 437-test v0.9.0 corrected baseline remains required. Verify accepted alpha.1 Git checkpoint before applying alpha.2.

**Alpha.2 implementation prepared; local verification pending:** 34 new TenantSubscriptionTest methods, expected full regression 500 (466+34), not a PASS claim. Two previous alpha.1 tests that asserted absence of tenant_subscriptions now assert zero seeded assignments; all 29 alpha.1 tests retained. 77 new EN/ID labels; target app audit 994 (917+77, if accepted baseline unchanged), vendor 1107. No dependency updates. New additive migration creates tenant_subscriptions, tenant_subscription_events, tenant_commercial_grants, tenant_commercial_grant_events (no seeds or automatic mapping). PHP CLI, Composer/vendor unavailable in patch workspace; lint, actual SQLite migrations/tests, Blade/Livewire, MariaDB migration and dual-session UAT must run locally.

Internal Super Admin page /admin/tenant-subscriptions: search/paged inventory and unmapped-only filter, published version ID reference, per-tenant explicit dry-run with no writes, confirmation requires same assignment fields, mandatory reason, audit. One tenant has one current subscription with version pin, source legacy_assignment (not proof of settled payment), revision, UTC DATETIME start inclusive, end and grace-end exclusive. Manual internal trial mapping only to trial version; active legacy mapping monthly/yearly, does not verify payment. Admin chooses actual start/end/grace, no seeded duration or prices. Transitions suspend/resume, extend (nondecreasing end and grace), explicit switch within same trial/non-trial category, terminal archive only suspended or read_only. Future start pending; trial/active until end; grace_period until grace ends; then read_only. Tenant suspended/inactive blocks independently, unmapped/invalid fail closed in preview. past_due requires invoice/payment facts and is deferred; no auto renewal, deletion, paid activation or automatic trial provisioning. Resume retains original dates; no return from archive. Event chains track before/after, actor, reason and revision, same transaction, composite tenant-subject FK and restrict delete. Service writes lock fresh actor -> tenant -> subscription -> grant; no stale revision changes.

Dated grants use four types: feature_override allow/deny; feature_addon enable; quota_override limited/unlimited; quota_addon increase positive integer. Add-ons stack; absolute override wins, feature dependencies mask downstream false. Explicit unlimited remains unlimited. Nonoverlap per override key (half-open windows including effective revocation), known registry keys only; no cross-tenant grant revocation. Maximum 250 live/future grants/tenant as technical ceiling, validate all current/future boundaries on create, switch, and revoking a quota override; reject overflow above registry max, even in future. Remove excessive add-ons first if removing override would overflow. Grant revocation is irreversible, no deletion; grants persist across explicit switch. Expired grants retained, audit history not pruned. Not a billing order/payment, no add-on pricing or sale. Admin page read-only policy preview; TenantContext-bound resolver checks fresh RBAC/membership and never returns raw plan/pricing to tenant caller. Commercial flags alone never authorize an action. Grace/read-only preview entitled reads/exports, no writes; active/trial writable commercially (RBAC still applies). Unmapped/invalid/suspended/archived/pending deny ordinary operations in resolver; existing operational code has not called it yet.

**No runtime enforcement/cutover:** Existing tenant policies, workflows, roles, scheduler, exports, storage and endpoints unchanged. FK restrictions prevent deleting mapped tenants/versions and audited subjects; no data deletion. No public registration, invoices, gateway, trial activation, quotas enforcement. Backfill deliberately one tenant at a time; no batch auto-assignment and unmapped informational in audit until cutover. All commercial terms/retention remain configurable or deferred. Operator audit inspectra:audit-saas-subscriptions detects anomalous snapshots, event chains, FK links and current/future policy conflicts; read-only, pause commercial writes while running; not tamper-proof against privileged SQL. Schema proposal names elsewhere are historical; actual four table names above authoritative.

Next after 500 expected tests, 28 focused UAT, full audit and MariaDB dual-session checks PASS: alpha.3 commercial enforcement integration with existing tenant/role server boundaries, controlled mapping cutover (do not enable production enforcement against unassigned tenants), observe/deny paths; alpha.4 atomic quota/storage, alpha.5 cutover. v0.11 self-service trial/sign-up, v0.13 manual billing. Target end December conditional, not production certification.

New source files: CommercialRules.php, CommercialLabels.php, SubscriptionPolicy.php, TenantSubscriptionCatalog.php, TenantSubscriptions.php, tenant-subscriptions.blade.php, AuditSaasSubscriptions.php, 2026_12_13_180000_create_tenant_subscriptions.php, TenantSubscriptionTest.php. Updated SaasPlanCatalogTest.php and both inspectra-ui locales.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# v0.10.0-alpha.1 incremental source manifest

Baseline hotfix 437 PASS user-confirmed. Actual local Git tag/source not independently verified. Hashes below computed from delivered source bytes, not local Git; no changes to ReportExportTest or accepted tenant source. New/changed backend paths only; preserve any accepted local changes and document differing hashes. Additive migration must be locally verified.

| Path | SHA-256 |
|---|---|
| backend/app/Console/Commands/AuditSaasCatalog.php | 4414b5398ea4b9e5a097bc03744cd9c377859cb7cc8f341c1d91a98bc8382968 |
| backend/app/Filament/Pages/SubscriptionPlans.php | 163444170613f201d00404b27d2b24203066350aa4dd920369d66044f1f0d7d4 |
| backend/app/Services/Saas/PlanCatalog.php | 25124151579c2772dfa882b3f36e24d3e043c0ac9499caf96387a93c5754d4ad |
| backend/app/Services/Saas/SaasRegistry.php | 91d17535bda6359a32eea9d74c7b3fc433502031b543ff4c1c204051bff588c7 |
| backend/database/migrations/2026_12_13_170000_create_subscription_plan_catalog.php | f9d9b446b388a25cca8c9eef09f318ef1257de7b41db74e8be77ff35cfe03125 |
| backend/lang/en/inspectra-ui.php | a15f08bace8fdfdb1ecd8a76cb1b4bf2fa2dc24cb611de9b19df03ec8ba36c8b |
| backend/lang/id/inspectra-ui.php | 7395c3114fed4b2daf56443e255139c26b9bb3a6d85123177a2717ad0a1a5c9d |
| backend/resources/views/inspectra/subscription-plans.blade.php | 009720873f04632fc3a6f38005734c009a397da2cfe945f435afe00762928177 |
| backend/tests/Feature/SaasPlanCatalogTest.php | 6f3e8425775490d44ec75df25cbd5ce6026fc009bacbf793c13a63adafc99319 |

---

# Previous checkpoint (historical; status superseded where conflicts)

# v0.9.0 incremental source reference manifest

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

Hashes from workspace patch bytes, not PC/Git; changed paths only, not a full source snapshot. Retain any accepted local hotfixes and document differing hashes. Stable modifies no backend file.

## Archive SHA-256
- INSPECTRA-v0.9.0-Planning-Update.zip: 47e7c2fb37768a45ce306b6482c4afb91c897f6bf86fee0ac344c9930f6167ec
- INSPECTRA-v0.9.0-alpha.1.zip: 120637734cbb4d98ec536bb996ea8803a7c623240413e2e5ec849a889e7112b1
- INSPECTRA-v0.9.0-alpha.2.zip: e10e6a1df19fe3e7838b432c7ffdd6f776bfc5f69325a90c057ef1b30c9c27ac
- INSPECTRA-v0.9.0-alpha.3.zip: 63851643b47da80603d03f8c707fbcd2d6ac6f0681276b4a26eaa9eef0023eed
- INSPECTRA-v0.9.0-alpha.4.zip: 0c4cf04e3ed19790dd2119d5f4bc9c9854ea23d94c821be3e3a6a7603a5e9557

| Changed backend file | Last patch | SHA-256 |
|---|---|---|
| backend/app/Console/Commands/ProfileReports.php | alpha.4 | 5505e8fe35fb8016accc2d25f6d05672e7ce83b8e22f96b52b2439edaf7476e4 |
| backend/app/Filament/Tenant/Pages/KpiDashboard.php | alpha.4 | 64d65b6f58f0ad8d3b45d3debc4cb2df209dbd7a5ddd72db32271d3adc3bdfac |
| backend/app/Http/Controllers/ReportDownloadController.php | alpha.4 | 210d9c7c458be24cf87b8c5205fc54662714aa4e8d2c1bdf302578a10cf0b794 |
| backend/app/Providers/Filament/TenantPanelProvider.php | alpha.1 | 9dd0b78b4b18537fad3f9a07680aa77826e29709497d7805de4addf922f2e24a |
| backend/app/Services/DashboardKpi.php | alpha.3 | 91227add0d4c9bf8106b770d9d2c8ce9ad03976bccfea3b1f4b78d0622155301 |
| backend/app/Services/OperationalDashboard.php | alpha.3 | 78028013a0b28c53cdb7e59ed81cba7afe6dbf46236956af5a574149122d6fe9 |
| backend/app/Services/PerformanceDashboard.php | alpha.3 | 6107794c9a0f3cc27b5aedf19b898aeac9cf16eaf52f8fda880b05af9d1afaba |
| backend/app/Services/ReportExportDocument.php | alpha.4 | 1e8878045764ca1543336bb26c6feb7ccc829a7b24d3a7ed7bf376a092c90572 |
| backend/app/Services/ReportExportService.php | alpha.4 | e375e75f5f842c7a528dec25c1415b3233eaec33623fabea3319a4e3a4ab2f06 |
| backend/app/Services/ReportExportToken.php | alpha.4 | 4e3fda00aa990c70c31828cce5110494afc4f68ff98e44676b8303fe9b6f3384 |
| backend/app/Services/ReportExportWriters.php | alpha.4 | 3af39f3051ce5d10badd5d5d2a8670fbd30a505af4a5a13733a86f9a96fdaade |
| backend/app/Services/ReportFilters.php | alpha.3 | 7a441e1312095a39fa0c75c0c7a02505f00132c86c03a46a3296c15ee7eb7058 |
| backend/app/Services/ReportPdfWriter.php | alpha.4 | a83e53b2c975ea37e0aceddf22b10bac348aff1108a118072a18f72b9395ea47 |
| backend/app/Services/ReportSnapshot.php | alpha.4 | 5cb8727572dd68a4e0d96c32731928976b2e4e68ed3e33f9709513144dcf651d |
| backend/lang/en/inspectra-ui.php | alpha.4 | 5243a036ca3615051855750479f4ec2ee20c98f3abc16d2b131dd0e393ee449c |
| backend/lang/id/inspectra-ui.php | alpha.4 | 1ffeffeee8df8f581743bf13393a1b6ca6dbbcf34e93f96f36d9f98f15fdc6da |
| backend/resources/views/inspectra/kpi-dashboard.blade.php | alpha.4 | 1e7839e384193a44c1c50776066e66155652e5d693119e5fa1d82168da24316b |
| backend/resources/views/inspectra/operational-dashboard.blade.php | alpha.3 | 23ee568e64ca7c55b528ca6c6b163bb70d532e2d5b044e152d29132e03ffd4c4 |
| backend/resources/views/inspectra/performance-executive.blade.php | alpha.3 | 1dcc5d34cf4abed16a365e6e5d2ca30bda4af59636e658bbaa35c16686c44fb4 |
| backend/resources/views/inspectra/performance-rollups.blade.php | alpha.3 | 1307447276414def7f93b0a48cc21d725e132c9720e5196c284d209b7dfdbb9f |
| backend/routes/web.php | alpha.4 | aba376bff3509c147e310003b27356e53e8b070ffafabfff991975d8f6899931 |
| backend/tests/Feature/DashboardKpiTest.php | alpha.1 | 5eeecae95866ae3a912a4c385652d312eae5f128035c0b36f4ae6af08b2203fe |
| backend/tests/Feature/OperationalDashboardTest.php | alpha.2 | 780f3b326bc80f53c026795ffce90502351a5a80bbf2c80e405c0e14a3c4275d |
| backend/tests/Feature/PerformanceDashboardTest.php | alpha.3 | 8c4177c8d1c498f86009c138d70abbd698c79317b1fb6a6d81796721ecb72a48 |
| backend/tests/Feature/ReportExportTest.php | alpha.4 | 04dca1c7396bc1f381c145e7ca89baa933baa88b4b4dfa50ffc57213b599ebdc |

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Source inventory — reconstructed Alpha.7

## Input archives (SHA-256)
- `INSPECTRA-current-source.zip`: `ce29444ea33babd00eb0d6c54a07c97f86e50f7aaa61770d2559ad591582b9f9`
- `INSPECTRA-v0.8.1-alpha.3.5.1.zip`: `b648b1d57020ebf7b5947f645dd21599d43d3258e7c1ea09e2db4d18ed942b47`
- `INSPECTRA-v0.8.1-alpha.3.5.1-hotfix.1.zip`: `9eaaa4e87d2c52fac8965df1c9265f1cd2b798fe3314bfb1cb71931ff91b52c8`
- `INSPECTRA-v0.8.1-alpha.3.5.2.zip`: `969d9cea2e98dd4059d42a49ccd7cba93bf913e4894e3d70d7075eebd9cb6991`
- `INSPECTRA-v0.8.1-alpha.3.5.3.zip`: `54cde8e5bb01ca24c9c065d1d2fffbe6b589cf3db7f0a0309d2328504feb11bf`
- `INSPECTRA-v0.8.1-alpha.4.1.zip`: `c05d4c39d6aa64f7c31686aa78b84f6f9a25a150b0620cda0fc5189c798d25b8`
- `INSPECTRA-v0.8.1-alpha.4.2.zip`: `efdf1f7bdfaa020e98d45f64a81df9c232a34a2e5f0fec8847acd82ad494430b`
- `INSPECTRA-v0.8.1-alpha.4.3.zip`: `5dce9a75af7f5d3b4bd094ba8e984b08fe123267e3203d4328204d88b2b9bcae`
- `INSPECTRA-v0.8.1-alpha.4.4.zip`: `01178cad11150ba75cbfe266677f0e1cfdeb6684353f2b2b05bae7787e013b68`
- `INSPECTRA-v0.8.1-alpha.5.1.zip`: `fc19a022bbaeb86cbb2681ae6cfab238550171c9978edbd36a0976f1d3d02945`
- `INSPECTRA-v0.8.1-alpha.5.2.zip`: `f57305efdc82336a9bbe0f3b1af66f113031c5e69829c4a2cbb9ab14f01126a5`
- `INSPECTRA-v0.8.1-alpha.5.3.zip`: `a9e9f8f46c14231a8e326294420cd53aed880b91f7f005cbefd062e575d54b23`
- `INSPECTRA-v0.8.1-alpha.5.4.zip`: `ed586fb9569e5c26dcd0fa2c4102acd419323856b124b977db6dfebb65e13f45`
- `INSPECTRA-v0.8.1-alpha.6.1.zip`: `6c13291163083625492aa794070eba13c44c913caadb6045f76ea7e1b53f4339`
- `INSPECTRA-v0.8.1-alpha.6.2.zip`: `8e1ba7125b0f24d9cb83b4e20f759ac75da72a4ee95af304e21afacfe764933b`
- `INSPECTRA-v0.8.1-alpha.6.3.zip`: `d9b315fcdcdc7160256ebd983b1a536e68f0019c2751fb9520bff39d665158bc`
- `INSPECTRA-v0.8.1-alpha.6.3-hotfix.1.zip`: `8ee348d0ad04a23067785c6c8c5aac95c5ded27f2fb4d017330ed2e5fb42b95c`
- `INSPECTRA-v0.8.1-alpha.7.zip`: `ebc3d128049963527d02fd82a83f0e628d2bcd774be57d74bfb267ba280c1bad`

## Migrations and table declarations
- `0001_01_01_000000_create_users_table.php`: users, password_reset_tokens, sessions
- `0001_01_01_000001_create_cache_table.php`: cache, cache_locks
- `0001_01_01_000002_create_jobs_table.php`: jobs, job_batches, failed_jobs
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
- `2026_12_10_140000_create_platform_ui_settings.php`: platform_ui_settings, platform_ui_setting_events
- `2026_12_10_140001_create_tenant_branding.php`: tenant_ui_settings, tenant_branding, tenant_branding_events
- `2026_12_10_140002_create_tenant_branding_assets.php`: tenant_branding_assets, tenant_branding_asset_events
- `2026_12_10_140003_create_user_ui_preferences.php`: 

## backend/app/Support/Ui
- `backend/app/Support/Ui/BrandingImage.php`
- `backend/app/Support/Ui/CoreLabels.php`
- `backend/app/Support/Ui/FindingLabels.php`
- `backend/app/Support/Ui/InspectionExecutionLabels.php`
- `backend/app/Support/Ui/InspectionManagementLabels.php`
- `backend/app/Support/Ui/LocaleFormat.php`
- `backend/app/Support/Ui/LocaleMenu.php`
- `backend/app/Support/Ui/LocaleRegistry.php`
- `backend/app/Support/Ui/LocalizationAudit.php`
- `backend/app/Support/Ui/PanelTheme.php`
- `backend/app/Support/Ui/PlatformThemeSettings.php`
- `backend/app/Support/Ui/TenantBrandingAssets.php`
- `backend/app/Support/Ui/TenantBrandingSettings.php`
- `backend/app/Support/Ui/TenantPresentation.php`
- `backend/app/Support/Ui/ThemeAttributes.php`
- `backend/app/Support/Ui/ThemeRegistry.php`
- `backend/app/Support/Ui/ThemeResolver.php`
- `backend/app/Support/Ui/TranslationMonitor.php`
- `backend/app/Support/Ui/UiStringAudit.php`
- `backend/app/Support/Ui/UserPreferences.php`
- `backend/app/Support/Ui/VendorLocalizationAudit.php`

## backend/app/Filament/Tenant/Pages
- `backend/app/Filament/Tenant/Pages/BrandingAppearance.php`
- `backend/app/Filament/Tenant/Pages/LanguagePreferences.php`
- `backend/app/Filament/Tenant/Pages/MyPreferences.php`
- `backend/app/Filament/Tenant/Pages/PreferencePolicy.php`

## backend/app/Console/Commands
- `backend/app/Console/Commands/AuditLocalization.php`
- `backend/app/Console/Commands/AuditUiIntegrity.php`
- `backend/app/Console/Commands/AuditVendorLocalization.php`
- `backend/app/Console/Commands/CleanupBrandingAssets.php`
- `backend/app/Console/Commands/GenerateInspectionTasks.php`
- `backend/app/Console/Commands/SetSuperAdmin.php`
- `backend/app/Console/Commands/SyncCorrectiveFindings.php`

## backend/tests/Feature
- `backend/tests/Feature/AssetAttributesTest.php`
- `backend/tests/Feature/AssetCrudTest.php`
- `backend/tests/Feature/AssetFoundationTest.php`
- `backend/tests/Feature/AssetQrFoundationTest.php`
- `backend/tests/Feature/AssetQrLabelsTest.php`
- `backend/tests/Feature/AssetQrLifecycleTest.php`
- `backend/tests/Feature/AssetQrRendererTest.php`
- `backend/tests/Feature/AssetSecurityTest.php`
- `backend/tests/Feature/AutomaticInspectionAssignmentTest.php`
- `backend/tests/Feature/BrandingAppearanceTest.php`
- `backend/tests/Feature/BulkInspectionTasksTest.php`
- `backend/tests/Feature/CoreLocalizationTest.php`
- `backend/tests/Feature/ExampleTest.php`
- `backend/tests/Feature/FindingLocalizationTest.php`
- `backend/tests/Feature/FoundationSecurityTest.php`
- `backend/tests/Feature/GeofenceManagementTest.php`
- `backend/tests/Feature/GeofencingFoundationTest.php`
- `backend/tests/Feature/InspectionAssignmentTest.php`
- `backend/tests/Feature/InspectionExecutionFoundationTest.php`
- `backend/tests/Feature/InspectionExecutionLifecycleTest.php`
- `backend/tests/Feature/InspectionExecutionLocalizationTest.php`
- `backend/tests/Feature/InspectionHardeningTest.php`
- `backend/tests/Feature/InspectionManagementLocalizationTest.php`
- `backend/tests/Feature/InspectionQuestionRulesTest.php`
- `backend/tests/Feature/InspectionTaskAssignmentTest.php`
- `backend/tests/Feature/InspectionTaskGeneratorTest.php`
- `backend/tests/Feature/InspectionTemplateFoundationTest.php`
- `backend/tests/Feature/InspectionTemplateLifecycleTest.php`
- `backend/tests/Feature/LocaleDisplayTest.php`
- `backend/tests/Feature/LocalizationFinalizationTest.php`
- `backend/tests/Feature/LocalizationFoundationTest.php`
- `backend/tests/Feature/LocationCrudTest.php`
- `backend/tests/Feature/LocationFoundationTest.php`
- `backend/tests/Feature/LocationSecurityTest.php`
- `backend/tests/Feature/ManualInspectionTasksTest.php`
- `backend/tests/Feature/PlatformThemeSettingsTest.php`
- `backend/tests/Feature/PreferenceIntegrationTest.php`
- `backend/tests/Feature/PreferenceSecurityTest.php`
- `backend/tests/Feature/SchedulingFoundationTest.php`
- `backend/tests/Feature/SchedulingHardeningTest.php`
- `backend/tests/Feature/SuperAdminAccessTest.php`
- `backend/tests/Feature/TenantBrandingAssetsTest.php`
- `backend/tests/Feature/TenantBrandingSettingsTest.php`
- `backend/tests/Feature/TenantIsolationTest.php`
- `backend/tests/Feature/TenantManagementTest.php`
- `backend/tests/Feature/TenantMembershipTest.php`
- `backend/tests/Feature/TenantPanelTest.php`
- `backend/tests/Feature/TenantPresentationTest.php`
- `backend/tests/Feature/ThemeIntegrationTest.php`
- `backend/tests/Feature/ThemeLayoutTest.php`
- `backend/tests/Feature/ThemeResolutionTest.php`
- `backend/tests/Feature/TranslationMonitoringTest.php`
- `backend/tests/Feature/UiFoundationTest.php`
- `backend/tests/Feature/UiReleaseAuditTest.php`
- `backend/tests/Feature/UserPreferencesTest.php`
- `backend/tests/Feature/VendorLocalizationTest.php`
