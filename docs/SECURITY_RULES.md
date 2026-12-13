# Security — active commercial additions (planned)
- Fresh active membership/tenant/admin checks then role+permission+subscription+feature+quota; fail closed for invalid/missing/unknown state, no Owner bypass, no platform implicit operational access.
- Every resource/page/widget, Livewire hydration/actions, policy/service, API/mobile, job, import/export and download rechecks server authority. Never trust request tenant_id/user_id/role/feature/quota/subscription/price. Scope joins, jobs/cache, storage and artifact delivery; async establishes explicit tenant/actor/system, rechecks and clears context.
- Public registration: CSRF, secure session rotation, password validation/hash, signed expiring verification, password reset throttling, generic anti-enumeration, server-side Cloudflare Turnstile with hostname/action and replay/expiry verification, fail closed for invalid/unavailable verification. Rate limit normalized identifier/IP privacy-aware; CAPTCHA not sole control. Terms version/timestamp, privacy consent; never log passwords/verification tokens/secret; guard is_super_admin/role fields.
- Verified provisioning: unique slug/idempotency keys, payload conflict, transactional owner/tenant/trial/audit; no cross-tenant linkage/partial data. Trial abuse control auditable, shared IP alone not identity.
- Quotas: consistent tenant/subscription locking/current read before mutation+usage/audit, bounded bulk/import, idempotent retry. Private evidence/branding/payment uploads content validation and quota reservation; no symlink/user-controlled path, safe cleanup/reconciliation. MySQL parallel tests mandatory.
- Payments: fresh admin approval, invoice/amount/currency/revision match, immutable snapshot, unique activation transaction, no card data, private proof authorization.
- HTTPS/trusted proxy, secure/HttpOnly/SameSite cookies, APP_DEBUG=false, SMTP TLS, restricted queue/db/fs, encrypted backups/restore, log redaction, vulnerability/penetration testing and no unresolved critical/high. Existing GPS spoof/replay residual risk requires validation; no false protection claim. Follow PRODUCTION_READINESS.

---

# Historical reference — preserved from v0.8.1 documentation

This section is retained for traceability (line endings normalized). Historical status, proposed names, milestone numbers and pending tasks are superseded by the active planning revision above; actual source determines implemented behavior. Existing security and business constraints remain binding unless explicitly superseded.

# Security
Private uploads with authorized download, size/type validation and safe filenames. Sanctum tokens revocable; TLS production; rate limits and CSRF for web. Password hashing via framework. No secrets in Git or chat. APP_DEBUG=false production. Separate dev/test databases and least privilege accounts. Never run destructive migration on production. Audit sensitive changes; avoid logging credentials. Backup and restore verification. Offline data minimized and protected. Test IDOR, privilege escalation, upload abuse, mass assignment and tenant leakage before release.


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


## v0.8.1-alpha.5.1 — Tenant Branding Foundation
Baseline Alpha.4.4: user-reported 78/78 UAT, 313/313 automated tests. New migration creates three tenant-scoped tables. TenantBrandingSettings reads active membership and writes only for owner; locks tenant then membership, checks revision, replaces complete override set, audits atomically. Config inspectra-branding defines platform policy; hidden attribution disabled by default. Reset removes overrides, preserving revision history. Primary color is strict six-digit hex with white foreground contrast >=4.5. Brand name max 80, tagline max 160; reject markup delimiters and control characters. Resolve only allowed values, platform fallback; no panel integration until 5.4. No logo upload until 5.2, no GUI until 5.3. No API/business changes. Target 321 tests. Runtime verification pending. Never run migrate:fresh on development DB.

## v0.8.1-alpha.5.2 — Secure Branding Assets
Baseline Alpha.5.1: user-reported 71/71 UAT and 321/321 tests. New migration creates tenant_branding_assets and tenant_branding_asset_events. Owner-only upload/remove, member-only authenticated delivery, policy allowed_assets, PNG re-encoding, per-kind revision and audit. Upload accepts bounded raw bytes; no HTTP upload endpoint yet. Logo max 2 MiB / 2048px, favicon 512 KiB / 512px; output logo 800x400 max, favicon 64x64. Private local disk; never expose through storage link. Files are staged under generated final paths inside tenant lock; old and failed files retained until reconciliation. Cleanup dry-run default, --apply explicitly deletes aged unreferenced files; tenant lock prevents racing writes. No immediate compensation on ambiguous transaction outcome. Default delivery is code-owned I icon. UI and visual integration deferred. Runtime and MySQL concurrency pending. Target 330 tests.


## v0.8.1-alpha.5.3 checkpoint
Alpha.5.2 reported 86/86 UAT and 330/330 tests PASS. Alpha.5.3 adds owner-only Branding & Appearance page; settings and asset actions separate, reset retains assets. Locked tenant/revisions and fresh owner checks. No migration or dependency changes. Target 335 tests; runtime UAT pending. Next: Alpha.5.4 actual panel integration.


## v0.8.1-alpha.5.4 — Tenant Branding Integration
Baseline Alpha.5.3 user-reported 107/107 UAT and 335/335 regression PASS. Tenant presentation resolved only after active tenant context; platform boot resets app branding. Authorized logo/favicon URLs include revision; missing/corrupt assets fall back to text/code-owned default icon. Validated primary color, navigation, density, appearance, escaped brand name/tagline and attribution. No migration or dependency changes. Settings save/reset refresh full page; clean asset actions refresh; dirty asset actions retain draft and offer explicit refresh. Browser appearance enforced by tenant marker without writing global localStorage. User preferences deferred to Alpha.6. Six new tests, target 341. Browser, NPM, Livewire and full runtime pending. No production readiness claim.

## v0.8.1-alpha.6.1 — User Preference Foundation
Baseline Alpha.5.4: user-reported 341 tests and 109 UAT passed. Adds three preference tables and three append-only audit tables. Global locale is account-scoped; tenant preferences are account+tenant scoped. Owner policy intersects code-owned platform allowlist; defaults allow appearance and density only. Empty preference map inherits; policy empty allowed list denies all. Writes are revision-checked, transactional, and audited; user/tenant/membership locks serialize writes. Corporate primary color is preserved in effectiveTheme. No panel, session or locale integration yet; Alpha.6.2 will implement UI and actual rendering. Admin remains unchanged. Platform policy is config-based. No new dependencies.

## v0.8.1-alpha.6.2 — Settings UI & Actual Integration
Baseline Alpha.6.1: user-reported 34/34 UAT and 349/349 regression. Adds tenant My Preferences, owner Preference Policy, global Language Preferences in both panels, persistent locale menu, and tenant presentation resolution. Admin retains platform theme; only global language is shared. Platform policy remains config-owned. No migration or dependency changes. Save/reset reload the page; discard restores saved draft. Policy changes take effect on next request. Existing session language is not migrated automatically. Target 354 tests; runtime verification pending. Next: Alpha.6.3 hardening.

## v0.8.1-alpha.6.3 — Preference Security Hardening
Baseline Alpha.6.2: user-reported 82/82 UAT and 354/354 tests. Current-read locks on policy and preference rows during writes, revision-qualified updates, bounded payloads, fresh page hydration authorization, discard reloads current revision, request/auth locale identity check, no new locale session writes. Six new tests; target 360. No migration or dependencies. Existing tests unchanged. MySQL concurrency, actual Livewire tampering, browser theme storage and performance remain runtime verification items; no production readiness claim.


# v0.8.1-alpha.7 — release audit increment
Baseline: Alpha.6.3 + Hotfix.1; user reported 360 tests and 66 UAT passing. This patch adds three tests (target 363), no migration or dependency. Run `php artisan inspectra:audit-ui-integrity` while settings writes are paused; read-only revision count/range, orphan events, paired branding rows and singleton checks. It does not prove audit content authenticity, file integrity or production concurrency. Scalar branding metadata now falls back to null; oversized policy lists rejected early. No runtime execution in build environment. Production gates: MySQL concurrent writes, actual Livewire tampering, browser storage and accessibility tests, query profiling, backup/restore and deployment security. Development stable only after local regression and review; not production certification.


## Stable checkpoint amendment
See PROJECT_HANDOFF.md and SOURCE_INVENTORY.md for current source baseline; historical descriptions of deferred UI features are superseded by Alpha.7. Existing business contracts remain unchanged. Production debt is tracked in TECHNICAL_DEBT.md. No schema or code change in this release.
