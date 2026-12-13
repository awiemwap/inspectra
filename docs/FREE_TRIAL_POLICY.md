# Free Trial Policy — planned configurable defaults
Trial implemented in v0.11 atop v0.10 entitlement/lifecycle. Not implemented baseline. Customer can try without card or contacting admin. Start only when email verified and tenant/owner/subscription provisioned successfully. UTC starts_at inclusive and ends_at exclusive; duration configurable, default 14 days. Trial config published/version-pinned like other plans; changes do not silently alter existing trial, explicit extension audited.

| Metric/feature | Proposed initial default (admin configurable, not hardcoded commercial limits) |
|---|---|
| Users | 5 |
| Locations | 2 (quota definition to confirm, proposed sites) |
| Assets | 50 |
| Inspection templates | 10 |
| Storage | 250 MB (proposal decimal 250,000,000 bytes, confirm unit in UI/spec) |
| Advanced dashboard | enabled |
| QR inspection | enabled |
| Geofencing | enabled |
| Risk assessment | enabled |
| Corrective action | enabled |
| Work order and SLA | enabled |
| PDF/Excel/CSV | enabled |
| Custom branding | enabled subject to platform policy |
| Remove INSPECTRA branding | disabled |
| External API access | disabled |

Base safety workflows enabled as needed; feature dependencies verified, unknown key deny. No quota/feature supplied by client. Super Admin configures duration/features/limits/lifecycle/grace/retention; monitors remaining trials, expiry, conversion, extensions, abuse, usage. Use registry and versioned config, no permanent hardcoded rules. Quota enforcement includes storage and all creation paths, concurrency and downgrade; see SAAS_ENTITLEMENTS_SPEC.

## Expiry and conversion
Remaining days = ceil(max(0, ends_at-now)/86400) for display (label days, show exact expiry); server evaluates exact UTC instant, not client countdown/scheduler. Reminder defaults proposal 7/3/1 days and expiry, configurable/dedup per trial/version/time; only essential verified-recipient transactional email. Upgrade CTA with available plans. At exact expiry block all operational creates/updates/deletes/inspections/WO/branding regardless of role. Grace proposal 7 days read-only, then read_only per subscription spec: authorized reads and previously entitled export only, billing/upgrade permitted; no automatic delete. Suspended administrative status still denies. No writes to existing business work after expiry. Paid conversion only after verified manual payment; retain tenant/data/audit, plan version/limits applied, over quota no net-new additions. No credit card.
Retention: define explicit approved transparent retention period, export window, deletion/legal exceptions and recovery before commercial go-live; configurable, no automatic deletion on expiry. Separate controlled deletion policy with audit/notice; do not promise indefinite hosting. Privacy Policy/Terms must describe actual limits and retention.

## Abuse prevention and audit
Verify email, Turnstile server-side, rate limiting, dedup and normalize identity; proposed one trial per verified account/company subject to review, privacy-conscious hashed signals and limited retention; shared IP alone not sufficient to block unrelated customers. Audit trial provision/extension/expiry/upgrade/abuse decisions (actor/reason/time/version), no password/token/plain sensitive signal. Admin exception explicitly recorded with expiry. Conversion analytics: unique trial cohort by provisioning date; converted = trial tenants with verified active paid subscription in selected window, denominator unique trial tenants in same cohort, show time window/lag and zero denom N/A; no fabricated revenue.

## Acceptance
Test no card/manual activation, verified start only, default and custom version, exact clock boundary before/at/after, scheduler down enforcement, countdown no authority, quota concurrency, reminders dedup, downgrade data preserved, grace/read-only permissions and export, Owner denial, paid conversion exactly once, abuse protections/privacy and tenant isolation. Report approved assumptions before implementing. No production certification.
