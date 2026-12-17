# Current requirements status — v0.17.1
Core web, corrective work, reporting, SaaS entitlements/quotas, self-registration/trial/invites, notifications/manual billing, API/mobile APAR/patrol/push/offline evidence and online asset profile implemented. See CHECKPOINT.md. Historical proposed requirements below may now be implemented; actual source authoritative. Official offline reconciliation, automatic payment gateway/recurring debit, iOS and advanced modules not claimed delivered. Release gates PRODUCTION_READINESS.md.

---

# Historical reference — earlier snapshots; superseded where conflicting

# Commercial software requirements — planned additions
Original FR01–FR10 retained historically; additional acceptance contracts below. New functionality planned, not implemented.

| ID | Priority | Requirement | Acceptance |
|---|---|---|---|
| FR11 | P0 | Dashboard/reporting | Tenant KPI definitions, numerators/denominators/cohorts/timezone; readiness, compliance, findings/risk, WO/SLA, location/PIC, executive views, filters and CSV/XLSX/PDF; no fake data |
| FR12 | P0 | Plans and entitlements | Stable registry; versioned configurable pricing/features/quotas, overrides/add-ons; lifecycle+role+permission+feature+capacity enforced on all paths; Owner no bypass |
| FR13 | P0 | Quotas | Users/locations/assets/templates/storage, optional API/notification usage; atomic concurrency, downgrade preserves data; MySQL parallel test |
| FR14 | P0 | Public web | Bilingual responsive product/benefits/features/demo preview/pricing/FAQ/trial/login/register/privacy/terms/contact |
| FR15 | P0 | Registration | Verified email, Turnstile server check, rate limits, secure password/reset, terms version/time/consent, unique slug, transactional idempotent provisioning; owner only, no superadmin |
| FR16 | P0 | Trial | Configurable default 14 days no card; server expiry, remaining days, reminders/upgrade, read-only grace, abuse protection, audit/conversion; no auto deletion |
| FR17 | P0 | Onboarding | Verified email/company → first location → asset → template → schedule → inspection; resumable; optional marked sample data P1 |
| FR18 | P0 | Manual billing | Plan/order, immutable invoice, transfer instructions, private payment proof, verified admin approval, status/expiry/extensions/add-ons/upgrade/downgrade, transactional audit; no card data |
| FR19 | P0 | Notifications | Verification/reset/trial/billing email, tenant-scoped dedup jobs; advanced escalation P1 |
| FR20 | P1 | REST/mobile | Version contract, authentication/revocation, tenant/role/feature checks, QR/task/evidence flows |
| FR21 | P2 | Offline/integrations | Tenant/user storage, idempotency, stale revision/conflict tests; defer if unsafe |
| NFR01 | P0 | Security | TLS/private storage, least privilege, tenant isolation, redacted audit, privacy/retention/terms, no unresolved critical/high |
| NFR02 | P0 | Reliability | Regression/UAT, integrity, concurrency, load/query profile, backup/restore, scheduler/queue, monitored pilot/rollback |
| NFR03 | P0 | UX | Responsive accessible EN/ID with existing themes, stable stored codes, no hardcoded labels |
| NFR04 | P0 | Deployment | Separate INSPECTRA service; no disruption to PatroliQR |

See detailed specs and PRODUCTION_READINESS. Acceptance evidence, not schedule, determines readiness.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Software requirements
| ID | Requirement | Acceptance |
|---|---|---|
| FR01 | Tenant onboarding and membership | Two tenants can log in independently; cross-tenant access denied |
| FR02 | Site/location hierarchy | Nested locations within one site; no cycles or cross-tenant parents |
| FR03 | Universal assets and QR | Unique opaque QR identifier; lookup authorized by tenant |
| FR04 | Versioned inspection templates | Published versions immutable; historical results retain version |
| FR05 | Inspection scheduling and execution | Assigned user submits validated answers and evidence |
| FR06 | Findings and work orders | Assign, repair, verify and close with audit history |
| FR07 | Mobile offline | Drafts persist; retries do not duplicate submissions; tenant/user isolation |
| FR08 | Patrol | Assigned routes/checkpoints, visits and findings |
| FR09 | Reporting | Tenant-scoped dashboard and exports |
| FR10 | SaaS entitlements | Backend enforces module access |
Nonfunctional: least privilege, private evidence, auditability, backups and restore tests, pagination, accessible responsive UI. No automatic safety certification. MVP acceptance requires tenant isolation tests and end-to-end inspection flow.


## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.


## v0.8.1 UI architecture amendment
Approved insertion before v0.9.0. Alpha.1 introduces an opt-in token stylesheet, allowlisted registry, reusable metric and empty-state components and seed en/id catalogs. No global theme or locale switch yet. Preserve service contracts, permission checks, stable codes and Livewire bindings. No executable tenant templates. Baseline 265 user-confirmed tests; Alpha.1 target 268, pending runtime. See docs/ROADMAP_v0.8.1.md.


## Alpha.2 localization update
Alpha.1.1 user-confirmed 34/34 UAT and 268 tests PASS. Alpha.2 introduces en/id allowlist, authenticated user-keyed session preference, persistent panel middleware, user menu actions and pilot analytics labels. Default/fallback English. Preserve stored codes, UTC dates, CSV contract, authorization and theme. No database migration. Full navigation and content translation deferred to Alpha.3; permanent preferences to Alpha.6. Target 271 tests, runtime pending.

## v0.8.1-alpha.3.3
Alpha.3.2 user-reported 109/109 UAT and 275 tests PASS. Preserve manual hotfix core.location_management in both catalogs. Alpha.3.3 localizes execution UI, GPS/QR messages, evidence controls, scoring, findings display, submission, review and history. Stored codes, evidence bytes/hashes, service logic and authorization unchanged. Literal translation reference audit and catalog parity test plus state label test; target 277 tests, runtime pending. Browser-native messages, dynamic service validation and full coverage remain for Alpha.3.5. Next: Alpha.3.4 finding and corrective action localization after UAT.
