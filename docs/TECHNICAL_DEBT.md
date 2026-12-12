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
