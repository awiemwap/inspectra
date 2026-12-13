# Alpha.1 internal price metadata only

**Development baseline (13 December 2026 WIB):** Product Owner confirmed 437 automated tests PASS after v0.9.0-alpha.4-hotfix.1 (single test reads Artisan output once). Prior 28/28 alpha.4 UAT, audits and MariaDB profiling PASS were user-reported. This supersedes the subsequent 436/437 retest failure; prior stable documentation and source hotfix are required baseline. Actual Git tag/commit, local smoke and profile measurements not independently verified. Preserve existing tags; do not overwrite hotfix. If v0.9.0 tag predates the correction, use corrected verified checkpoint and new patch tag if needed.

**v0.10.0-alpha.1 implementation prepared, local acceptance pending.** 29 new SaasPlanCatalogTest methods, expected total 466 (437+29), NOT PASS. Added 90 EN/ID keys; expected app localization audit 917 if accepted baseline 827 unchanged, vendor 1107 unchanged. PHP runtime, Composer/vendor unavailable here; actual PHP lint, Laravel tests, UI, MariaDB migration and concurrency and catalog audits must be verified locally. No dependency update. One additive migration creates three global commercial metadata tables; no tenant subscription, assignment, entitlement enforcement, public pricing, registration/trial activation or payments.

Global internal Super Admin catalog: 18 code-owned feature flags and 5 quota keys with dependency graph, explicit finite vs unlimited values; platform-admin page /admin/subscription-plans; create plan draft, edit reason + optimistic revision, explicit publish saved validated snapshot, immutable published version, clone published version to next draft, bounded searchable/paged listing and 25 recent audit events. Price nullable while draft, explicit integer currency minor unit at publication; trial metadata requires zero price; IDR/monthly draft defaults, finite zero quotas/all features disabled; no seeded commercial prices/plans. Currency allowlist IDR/USD/SGD/MYR/EUR/GBP/AUD/JPY (expand deliberately if needed), monthly/yearly/trial configuration, technical max price 10^12 minor units, max finite quota 9*10^15 JS-safe integer. No actual billing or currency conversion. Proposed quota semantics not approved or enforced yet. Plan version stores metadata in typed columns and canonical JSON feature/quota configuration snapshots for atomic immutable revision; no mutable child rows. One draft per plan via unique nullable draft_slot, version number unique per plan, composite audit FK; fresh admin checks and locks actor→plan→version, expected revision, conditional draft-only updates, append-only service audit same DB transaction. Published version immutable through app service, not a tamper-proof database against privileged SQL; read-only catalog integrity audit detects inconsistent version/event chain. No automatic legacy mapping or role changes.

Read docs/releases/v0.10.0-alpha.1.md for safe migrate/install, test, 24 UAT, MariaDB dual-session checks, strict audit and checkpoint. Alpha.2 only after local acceptance. Alpha.2 covers pinned subscription/lifecycle UTC, explicit legacy mapping and dated overrides/add-on grants; alpha.3 enforcement, alpha.4 atomic quotas/storage, alpha.5 cutover. Never expose customer pricing/signup before complete enforcement. 31 Dec target conditional, no production certification.

Typed integer minor-unit price nullable for draft, explicit before internal publication; trial requires zero; currencies allowlist and interval metadata only, no currency conversion, no tenant activation, no invoice/payment. Commercial display/terms/proration/tax still pending and need approval. Lifecycle alpha.2, not current release.

---

# Previous checkpoint (historical; superseded where status or next step conflicts)

# Lifecycle sequencing after stable

**Development Stable acceptance — 13 December 2026 (WIB).** Product Owner reported alpha.4: 437/437 automated tests, 28/28 focused UAT, all audits and MariaDB profiling PASS. Earlier alpha.1 377/377 and 16/16 UAT, alpha.2 393/393 and 20/20 UAT, alpha.3 412/412 and 24/24 UAT accepted. 88 cumulative focused UAT check executions across increments, not an independently repeated 88-case stable suite. v0.8.1 baseline 363 tests and 96 UAT is separate historical evidence. Latest terminal log, assertion counts, exact localization key counts, profile timings, dataset size and EXPLAIN plans not supplied; do not invent them. PASS user-reported, not rerun here. Local alpha.4/stable commit/tag/push not independently verified.

**Stable freeze:** this ZIP modifies Markdown documentation only. Accepted alpha.4 business source, schema, migrations, dependencies, routes, translations and tests unchanged; no PHP runtime/lint performed here. Do not overwrite accepted local hotfixes. No migration, Composer/npm update, build, DB reset or deploy needed for docs. Verify exact accepted release candidate before tag, run final smoke, rerun regression/audits if code differs or latest PASS not on exact candidate. Development Stable is not commercial production certification.

**Next implementation: v0.10.0-alpha.1 — source-owned feature/quota registry, versioned plan catalog and platform-only management.** Lifecycle and legacy mapping alpha.2; service enforcement alpha.3; atomic quotas/storage alpha.4; cutover/audit alpha.5. These are development increments, not public features. Self-service registration and free-trial flow v0.11; manual billing v0.13. Read ROADMAP_v0.10.0.md and four SaaS specs. Conditional 31 December target, never trade correctness for speed.

Lifecycle alpha.2 builds on versioned plans; signup v0.11, real payment approval/invoices v0.13. No implicit paid activation, unapproved price or automatic deletion.

---

# Previous checkpoint (historical; superseded where status or next steps conflict)

# Subscription & Manual Billing — planned
Lifecycle minimum v0.10 (needed by v0.11 trial), full billing v0.13 (21 Dec target). Separate administrative tenant status active/suspended/inactive. Actual v0.8.1 no subscription/billing implementation. Names/state codes proposed; schema in DATABASE_SCHEMA. UTC intervals, fresh server policy, immutable plan-version snapshot.

## Lifecycle contract (proposed)
Effective state derived from stored state + server clock, not scheduler/client. Time interval starts_at inclusive, ends_at exclusive; grace_ends_at exclusive. Default trial 14 days; grace default proposal 7 days configurable (Product Owner confirm). Administrative suspension/inactive denies ordinary tenant panel regardless of commercial state. Invalid transition/missing plan fails closed.
| State | Meaning | Read/entitled export | Operational mutation | Billing/upgrade |
|---|---|---|---|---|
| trial | starts_at <= now < ends_at | yes with auth | yes within feature/quota | yes |
| active | paid interval valid | yes with auth | yes within feature/quota | yes |
| past_due | invoice unpaid at paid period end, transitional recorded state | effective grace/read-only restrictions | no | yes |
| grace_period | expired trial/paid; within configured grace | yes with auth & entitled export | no create/update/delete/inspection/WO/branding | yes |
| read_only | grace ended; retention window | yes with auth and entitled export | no incl finishing in-flight operations | yes |
| suspended | deliberate administrative/commercial hold; distinguish reasons | no routine tenant operational access | no | dedicated authorized billing/support only if policy allows |
| archived | retention closure, not automatic deletion | no routine access | no | admin-approved recovery only |

Past_due derives effective grace if within grace interval, otherwise read_only; no writable gap. Subscription transition audit persists independently of effective-state computation; scheduler can reconcile status/remind but can't authorize expired writes. In-flight job rechecks before mutation/delivery. Account-level authentication/reset and necessary billing operations do not implicitly grant operational access. Retention/deletion disclosed, controlled and auditable, no automatic deletion on expiry. Data export during grace/read-only requires role and prior valid entitlement, bounded and protected. Final retention/grace terms and suspension recovery need explicit policy approval.

Transitions: verified provisioning→trial; verified approved payment→active; active renewal before expiry extends from current paid end, expired reactivation starts at approval time (proposal); expiry→past_due for unpaid paid period or grace for trial→read_only; explicit suspension/reinstatement based on valid current interval; archive only admin-approved policy, no data deletion. Audit old/new state, plan_version, reason, actor, effective time, revision; unique current subscription. Extensions admin-authorized, reasoned and time-bounded; no silent state overwrite.

## Customer manual billing journey
Published plan pricing from version; authorized owner chooses plan/billing interval, sees price/currency/terms, confirms order; server snapshots version and calculates integer minor-unit amount (no client-supplied price). Create unique invoice/order idempotently with immutable lines/total/currency/timestamp/payee instructions. Pending until transfer verified; optional proof privately uploaded with size/type/hash and strict tenant authorization. Tenant sees invoice, transfer instructions, payment submission/review status, expiry and upgrade/downgrade request. No card details; never treat upload or client status as confirmed.

## Admin review and activation
Fresh super-admin check and explicit tenant/invoice, status/revision lock; verify transfer reference, amount/currency and external reconciliation independently of proof; reject/return with reason or approve once. Transaction locks tenant/current subscription/order/invoice/payment in documented global order, checks current read and duplicate transfer/activation, records immutable payment event, state/revision, subscription period/plan and invoice paid linkage. Unique activation per invoice/payment prevents duplicate extension. Duplicate identical requests return existing result; conflicting payload 409. Email after commit, dedup outbox, no secrets in audit. Proof never public, no default tenant ops access.
Published plan/price changes don't mutate invoice/version. Upgrades/downgrades explicit effective date, preserve data, enforce quota on growth; no implicit proration. Proposed MVP: admin-approved scheduled change at next renewal or explicit separately invoiced immediate upgrade; confirm price/currency/tax/rounding/refund and effective rules before sale. No automatic payment gateway until after release if schedule tight. Add-ons and capacity use dated grants and audit. Show platform metrics trials/active/past due/conversions, invoiced/verified amount by currency and period (do not sum currencies), never claim pending invoice is revenue.

## Acceptance / tests
UTC instant before/exact expiry, invalid/duplicate transitions, owner billing vs role and tenant isolation, admin fresh checks; no operations after expiry even scheduler offline, grace export auth, no auto delete, downgrade over quota, immutable invoice/published version, amount/currency mismatch, forged proof, private download, simultaneous approval one activation, rollback and idempotent retries, extension audit, notification dedup and reconciliation. SQLite tests + disposable MySQL concurrency. Billing/legal/tax/privacy/retention rules and actual production pilot required. Manual workflow prioritized; gateway P2.
