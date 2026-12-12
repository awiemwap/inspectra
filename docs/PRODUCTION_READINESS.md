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
