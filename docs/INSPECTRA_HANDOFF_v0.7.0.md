# INSPECTRA v0.7.0 candidate handoff
Baseline alpha.8: user reported 74 UAT PASS, 236 tests. Alpha.9 pending UAT. Laravel 13 / Filament 5, tenant-scoped modular monolith. Inspection tasks -> in_progress -> submitted -> completed; return reopens same execution, new submission revision. GPS + QR start/resume/submit; draft grant 30 minutes. Snapshot-based scoring and findings. Evidence JPEG base64 in private DB JSON; historical manifest retains hash, not original image. Review validates current bytes against manifest. History read-only.
## Release gate
Run lifecycle and full tests using SQLite memory only; composer audit, check-platform-reqs. Browser test all roles, cross-tenant access, revoked membership, stale review, evidence corruption and duplicate submit. Never run destructive migration against development database.
## Remaining production risks
MySQL concurrency not proven; GPS replay/spoofing, static QR copying, multi-component Livewire context, stale grants across sessions, historical evidence archive, storage scaling, audit retention, backup/restore and load tests remain. No production readiness claim.
## Next milestone
v0.8.0 Finding & Corrective Action Management: approved revision findings, severity triage, assignment, SLA, work orders, remediation evidence and independent verification. Preserve historical findings.
