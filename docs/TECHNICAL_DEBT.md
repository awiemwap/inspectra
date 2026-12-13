# Alpha.1 verification debt (additional)
- D17 remains open: manager aggregate uses two independent SELECTs and one captured UTC calculation time, not an atomic consistent snapshot or historical time-travel. Validate MySQL EXPLAIN/representative volume and concurrent changes during reporting before release; no index migration yet.
- Alpha.1 runtime gate: execute PHP lint, 14 new PHPUnit methods, full 377 tentative regression, app/vendor locale audit and actual mobile/role/tenant browser UAT before checkpoint. Static raw SQL fixture cannot certify Laravel runtime/Livewire/MySQL behavior.

---

# Open technical debt and commercial dependencies
All original D01–D18 remain open except where future evidence demonstrates closure. D17 report snapshot/export/query work is P0 for v0.9 release quality; D18 subscription now P0, API/mobile P1, offline P2. Promote monitoring, scheduler and query/load hardening to commercial gate. No automatic closure from docs.
| ID | Priority | Risk / closure evidence |
|---|---|---|
| D19 | P0 | Entitlement bypass across policy/service/Livewire/jobs/export/API; unregistered feature and revoked membership matrix PASS |
| D20 | P0 | Atomic users/locations/assets/templates/storage quotas including reservations/bulk/import and current-read locks; disposable MySQL parallel test + reconciliation |
| D21 | P0 | Legacy tenant subscription mapping, downgrade and disabled-feature completion rules; migration rehearsal and actual denial/retention tests |
| D22 | P0 | Public auth and verified provisioning, duplicate requests, slug race, Turnstile outage, abuse, terms/privacy; adversarial UAT + DB rollback tests |
| D23 | P0 | Trial UTC expiry independent of scheduler, grace/read-only/suspend transitions and reminders; clock-boundary tests |
| D24 | P0 | Manual invoice immutable, payment double approval/replay, currency mismatch, private proof; transaction and audit tests |
| D25 | P0 | SMTP TLS/verification/reset/notification delivery, scheduler/worker, failure/retry, monitoring; staging drill |
| D26 | P0 | Privacy terms, retention/deletion, refund/tax and billing operations; approved explicit business/legal policies before customer acceptance |
| D27 | P0 | Public deployment isolation from PatroliQR, backup/restore, load/EXPLAIN, dependency security, actual pilot |
| D28 | P1 | API/mobile token/revocation and safe device evidence; feature parity and mobile UAT or defer |
| D29 | P2 | Offline synchronization, advanced gateway/WhatsApp/integrations after release if not stable |
| D30 | P1 | Two empty tracked-looking source artifacts (backend/1, and backend/2027-01-31,) investigate cleanup in own reviewed patch; no change here |

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Technical debt register
All items open unless independently verified. P0 blocks production; P1 required before broad rollout; P2 improvement. Owner: project maintainer until assigned.

| ID | Priority | Risk / work | Closure evidence |
|---|---|---|---|
| D01 | P0 | MySQL concurrent preference, task, review and WO updates; deadlocks and first-write races | Disposable MySQL parallel tests |
| D02 | P0 | Tenant scope bypass via raw SQL, bulk operations, Livewire hydration and revoked membership | Independent adversarial tests and code review |
| D03 | P0 | GPS spoofing/replay; browser mock flag unavailable | Threat model, replay controls and device validation |
| D04 | P0 | Backup/restore, disaster recovery, secret rotation, TLS, least privilege | Restore drill and deployment evidence |
| D05 | P0 | Private evidence and branding storage, retention, hash verification, historical evidence durability | Access tests, retention policy and recovery drill |
| D06 | P0 | Dependency and penetration testing, rate limits, auth/session hardening | Security report and remediated findings |
| D07 | P1 | UI audit checks counts/min/max not cryptographic history or all file bytes | Stronger integrity verification and tamper tests |
| D08 | P1 | Query profiling, repeated fresh authorization queries, N+1 and report scaling | MySQL EXPLAIN and measured load; no cross-request auth cache |
| D09 | P1 | Scheduler explicit tenant/actor, job isolation and missed occurrence recovery | Scheduler operational tests |
| D10 | P1 | Task/version and event task/execution consistency; raw insert paths | Composite constraint review and negative tests |
| D11 | P1 | Base64 evidence storage and immutable historical archive | Private object storage migration plan and tests |
| D12 | P1 | Locale monitoring not universal, dynamic labels, external log context, tenant timezone | Runtime coverage and privacy audit |
| D13 | P1 | Browser storage and appearance behavior across devices, accessibility | Browser matrix and WCAG review |
| D14 | P1 | Platform customization policy config-only, admin visual preferences intentionally absent | Explicit product decision or separately approved feature |
| D15 | P1 | Stale checklist grants, repeated findings dedup, escalation | Lifecycle tests and notification milestone |
| D16 | P1 | Monitoring, alerting, audit retention and incident response | Operational runbooks and alert drill |
| D17 | P2 | Report snapshot semantics, export size, indexes and timezone presentation | v0.9.0 measured acceptance |
| D18 | P1 | API, mobile, offline idempotency and subscription not implemented | Future milestone acceptance |
