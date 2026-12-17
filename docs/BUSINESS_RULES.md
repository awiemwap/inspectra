# Current checkpoint — v0.18.0 Simplified Inspection Workflow candidate (15 December 2026 WIB)

Owner requests removing analysis/risk/work orders, retaining normal inspection, independent approval and simple repair/reinspection. New candidate built on accepted v0.17.1 checkpoint (owner reported all tests PASS, expected 696). One additive migration, existing records preserved, web/Android follow-up and legacy route/reminder retirement. Manager web approval unchanged; manager follow-up online in Android, Inspector normal recheck task. Advanced KPI and its legacy report export retired; basic dashboard, operations monitor and asset recap CSV retained. No secret/native Android/plan snapshot changes. Mobile 0.18.0+180. Target 702 backend tests (not executed here), 2 new Flutter tests. Static verification only; require local runtime and device UAT before tagging. Read docs/releases/v0.18.0.md and docs/NEXT_TASK.md. Historical guidance below is superseded where conflicting.

---

# Current additions — v0.17.1
Independent latest approved revision is official history, not safety certification. Mobile asset profile role+plan, history needs inspections.execute; public QR separately consented. Offline evidence acceptance not automatic completion or verified KPI; GPS/time unverified. Online patrol ordered duration/challenge checks, no tamper-proof guarantee. New mobile photos max 100,000 bytes, server receipt stamp, plan quota/retention. Manual billing independent external bank verification. Commercial lifecycle and dependency/quotas intact. Any official offline reconciliation requires Owner decision.

---

# Historical reference — earlier snapshots; superseded where conflicting

# Commercial business rules — active planning
Actual source: corrective_findings open/closed; WO items assigned/in_progress/remediated/verified; return reassigns and increments attempt; independent verify closes finding. Inspection approval sets task/execution completed; return resumes in_progress. QR identifies, never authorizes. Do not use historical conceptual state names as implemented codes.
- KPI definitions in ROADMAP_v0.9.0: approve reviewed_at for inspection completion; SLA remediation ≠ verification; preserve original/current deadline, recorded breach. No safety certification.
- Role/permission separate from plan/version, subscription lifecycle, feature and quota. Owner cannot bypass. Overrides/add-ons/limits rules in SAAS_ENTITLEMENTS_SPEC. Downgrade never deletes data; over-quota blocks growth, existing data access per authorization. Disabled feature disposition: limited explicitly authorized completion of qualifying preexisting work only while writable lifecycle; otherwise read-only.
- Verified email+terms/company setup before transactional tenant, owner membership, trial and audit once; no admin approval required. Configurable default 14 days no card, start after successful provisioning; server UTC expiry, never auto delete.
- Grace/read-only block all operational mutations including inspection, corrective actions and branding; authorized viewing, entitled export and billing/upgrade allowed. Suspended admin state always blocks tenant. Archive no ordinary tenant access, retention policy separate.
- Manual payment pending until authorized platform review against invoice/amount/currency/transfer; immutable invoice, exactly-once activation/extension, audited. No card storage; proration/refunds unresolved; define business terms before go-live.
- Essential transactional email scoped, deduplicated after commit, no secrets or other tenant details. Preserve qualified checklist review and evidence retention.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Business rules
Assets may be nested and have typed configurable fields. QR identifies assets but never grants access. Published inspection templates immutable; submissions reference exact version. Draft -> submitted -> reviewed; corrections append audited revisions. Finding open -> assigned -> in_progress -> awaiting_verification -> closed; failed verification reopens. Critical findings remain visible and require authorized escalation; do not infer equipment certification from checklist completion. Work order completion is not verification. Patrol visits retain timestamps and evidence; offline timestamps distinguished from server receipt. All transitions validated server-side. Regulatory checklist content requires qualified review.


## Implemented baseline (v0.8.0)
Laravel 13 / Filament 5 modular monolith, separate platform and tenant panels. Tenant-scoped locations, assets, QR, versioned templates, schedules, inspection execution with GPS/QR, drafts, evidence, submission revisions and independent review. Approved inspection findings create operational corrective findings. Risk 1–5 likelihood × impact, append-only action plans and independent approval; bulk planning/approval and templates. Grouped WO with active PIC, item-level partial completion, UTC SLA, before/after JPEG evidence, independent verification, rework attempts and closure. Risk/plan frozen after assignment. Analytics read-only manager report, UTC opened-date cohort, area filter, CSV and audit history.

## Outstanding production risks
No controlled WO cancellation/replanning or closed finding reopening. Existing stale plans require investigation. No external immutable evidence archive, GPS anti-spoof/replay guarantee, consistent report snapshot, full MySQL concurrency/load/penetration testing or production deployment validation. SLA breach persistence is event-driven, not scheduled; default hours illustrative. REST/mobile/offline/subscription remain planned. Do not run migrate:fresh on inspectra_dev; tests SQLite :memory: only.


## Stable checkpoint amendment
See PROJECT_HANDOFF.md and SOURCE_INVENTORY.md for current source baseline; historical descriptions of deferred UI features are superseded by Alpha.7. Existing business contracts remain unchanged. Production debt is tracked in TECHNICAL_DEBT.md. No schema or code change in this release.
