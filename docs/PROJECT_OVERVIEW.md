# Current product — v0.17.1
Multi-tenant safety asset inspection/patrol SaaS with Laravel 13/Filament 5 web and Flutter Android. Includes corrective findings/work order, role dashboards/exports, SaaS plan/trial and quota, user invites, outbox, manual billing, QR public history and mobile signed-in profile, biometrics, patrol, FCM/marquee and offline evidence review. Development accepted, not commercial-certified. See CHECKPOINT.md for verified status and limits.

---

# Historical reference — earlier snapshots; superseded where conflicting

# Product overview — active commercial plan
INSPECTRA: Integrated Safety Inspection & Corrective Action Management; scalable, secure, configurable, modular B2B recurring-revenue SaaS with minimal manual administration. Offices, factories, hotels, hospitals, warehouses. Shared database, separate platform/tenant panels, future one mobile app for authorized memberships. Safety categories APAR, hydrant, sprinkler, fire alarm, patrol; configurable asset templates support safety categories, not a claim that every dedicated module exists. Maintenance/incidents and broader life safety future scope.
Existing: tenancy, locations (site/building/floor/area), assets/dynamic attributes, QR identity, immutable published templates, recurring/manual scheduling, assigned execution, draft/evidence/GPS/QR, independent review, risk/action planning, WO/SLA/verification, limited Finding Analytics/CSV, v0.8.1 themes/branding/preferences/localization.
Planned: dashboard/report engine; code-owned feature registry with versioned configurable plans, overrides/add-ons/quotas; lifecycle; responsive public site, pricing, self-registration/email verification, transactional owner+tenant+trial provisioning, onboarding; manual invoices and verified payments; notifications; API/mobile/offline. No manual approval required for trial after verification.
P0: secure core web, reports, entitlements/quotas, lifecycle, trial, onboarding, manual billing, essential email, hardening. API/mobile P1; offline/gateway, advanced WhatsApp, SSO/custom domains, report designer, AI, marketplace, IoT/ERP P2. Bilingual UI EN/ID, UTC persistence, tenant-local display where verified; initial reports explicit UTC. No automatic safety certification. Release 31 Dec conditional.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Project overview
INSPECTRA targets offices, factories, hotels, hospitals and warehouses. One Android app for multiple customers. Core: tenants, memberships, roles, sites, locations, assets, inspections, findings and work orders. Modules: APAR, hydrant, sprinkler, fire alarm, safety patrol, maintenance, incidents and life safety. Commercial subscriptions and entitlements follow MVP. UI Indonesian; timezone per tenant; timestamps stored UTC. No real customer data during development.


## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.
