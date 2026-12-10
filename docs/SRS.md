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
