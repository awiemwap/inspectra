# Conditional release gates — 31 December 2026 target
NOT PRODUCTION READY. v0.8.1 tests/UAT user-reported only; all new commercial gates open. Require artifact/date/environment/owner and evidence for each, plus explicit go-live approval.

- [ ] Full automated regression PASS (SQLite safe test env), final functional UAT across all released scopes, DB integrity audit PASS and no critical/high unresolved findings.
- [ ] Cross-tenant/user, role, Livewire tampering, direct service/export/file/job/API where released security tests PASS; entitlement bypass including Owner PASS.
- [ ] Disposable MySQL concurrent quota, provisioning, billing, task/review, rollback/migration and first-write races PASS; DB integrity and no over-cap commits.
- [ ] Public registration abuse/Turnstile/rate limit/CSRF/unique slug/duplicate and verified email/password reset PASS.
- [ ] Trial expiry independent of scheduler, lifecycle/grace, retention/downgrade/writes and subscription/billing integrity PASS; invoice/payment review, immutable snapshot.
- [ ] Dependency vulnerabilities reviewed and threats remediated; GPS evidence residual risks documented and tested.
- [ ] Production Debian/Nginx/PHP-FPM/database/Tunnel/HTTPS verified, proxy/cookie/TLS/secrets/APP_DEBUG=false, private storage/access and quota; PatroliQR unaffected.
- [ ] Encrypted backup database and private files, actual restore drill/RPO/RTO and rollback rehearsal.
- [ ] Load testing representative data, MySQL EXPLAIN/query profiling/index review, limits, measured capacity/latency.
- [ ] Queue/scheduler/SMTP verification, monitoring/error logging redaction, alert drill, operational runbook/owner.
- [ ] Privacy Policy/Terms, consent versions, retention/deletion, contact, billing/tax/payment/refund rules reviewed; no customer data deleted automatically.
- [ ] Pilot with realistic isolated data, accessibility/browser matrix, final go-live/rollback decision.
P1 REST/mobile can be deferred/disabled explicitly and not advertised as delivered; P0 cannot be waived. If gates unmet, remain Development Stable / staging or controlled pilot and postpone public commercial availability.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Production readiness gates
Development stable only; no production sign-off. User-reported local functional baseline passed. All production-specific gates below remain open.

- [ ] Independent tenant/role and Livewire penetration test; fix critical/high findings.
- [ ] Disposable MySQL concurrency, isolation, rollback and migration rehearsal.
- [ ] Load test representative tenants, evidence and exports; define latency and capacity targets.
- [ ] Debian/Nginx/Tunnel deployment isolation, TLS, firewall, least privilege, APP_DEBUG=false, secret rotation.
- [ ] Backup database and private storage; encrypted offsite copies; restore drill and RPO/RTO agreement.
- [ ] Queue/scheduler supervision, monitoring, alerting, log redaction and incident response.
- [ ] Dependency vulnerability review and patch policy; browser/accessibility matrix.
- [ ] Data retention, privacy, audit integrity and evidence recovery policy.
- [ ] Staging acceptance, rollback plan, operational owner and formal go-live approval.
