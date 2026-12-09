# AI-DLC Governance & Decision Audit Log

All phase transitions, architectural decisions, scope changes, and Human Approval Gate sign-offs MUST be appended here in chronological order.

---

## Log Entries

### [2026-11-29] Workspace Initialization & Stack Confirmation
- **Actor**: Human (Naimur Rahman) + AI Coordinator
- **Event**: Initialized AI-DLC workspace rules (`AGENTS.md`), roles (`.agents/roles/`), skills (`.agents/skills/`), and state tracking (`aidlc-docs/`).
- **Decisions Confirmed**:
  1. **Tech Stack**: Laravel (Backend + Blade/Inertia React) + MySQL (XAMPP), resolving the proposal's Next.js/Django/PostgreSQL vs Laravel/MySQL discrepancy.
  2. **Methodology**: Standard AI-DLC (`Inception -> Construction -> Operations`) with mandatory Human Approval Gates.
  3. **Next Action**: Run `/aidlc-inception` to produce Inception deliverables and request Gate 1 sign-off.

### [2026-11-29] Phase 1: Inception Deliverables Generated (Pending Gate 1)
- **Actor**: `product-analyst` + `domain-architect` + Human (Naimur Rahman)
- **Event**: Completed `/aidlc-inception` Mob Elaboration and ambiguity resolution.
- **Confirmed Domain Rules**:
  1. BDT stored as `DECIMAL(15,2)` in MySQL; UI hides `.00` whole-Taka decimals and shows 2 decimals when non-zero.
  2. Negative wallet balances allowed with a gentle non-blocking warning (preserves `<= 15s` quick entry).
  3. Budget rollover carries forward positive unspent surplus only (configurable per budget); default week starts `saturday` (Bangladesh).
  4. Guest migration merges default categories by slug and imports guest wallets/entries via idempotent `GuestImportBatch`; recurring schedules safely backfill missed occurrences via `(recurrence_rule_id, occurrence_date)` uniqueness.
- **Artifacts Created**:
  - `aidlc-docs/inception/requirements-srs.md`
  - `aidlc-docs/inception/domain-model.md`
  - `aidlc-docs/inception/erd-schema.md`
  - `aidlc-docs/inception/units-of-work.md`
- **Next Gate**: **Gate 1 (Inception Sign-Off)** — run `/aidlc-gate-review` to approve before starting Construction (`UoW-1`).

### [2026-11-29] Gate 1: Inception Sign-Off — APPROVED
- **Gate ID**: `Gate 1`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Inception deliverables (`requirements-srs.md`, `domain-model.md`, `erd-schema.md`, `units-of-work.md`) approved. Cleared to enter Phase 2 (Construction) starting with `UoW-1` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-1 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-1)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-1-design.md` (`src/` Laravel + Inertia React + MySQL layout, `users`/`settings` schema, `AuthAccountService` + Google OAuth, `SettingsService`/`SettingsPolicy`, `Money` BCMath helper, responsive Light/Dark `AppShellLayout`). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-1 QA & Acceptance Sign-Off — APPROVED
- **Gate ID**: `Gate 2B (UoW-1)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-1-verify.md` (`33/33` Pest tests passed, `111` assertions, `npm run build` passed).
- **Notes**: `UoW-1: Foundation, Auth & App Shell` closed. Cleared to proceed to `UoW-2: Wallets, Opening Balances, Adjustments & Transfers` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-2 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-2)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-2-design.md` (`wallets`, `transfers`, `balance_adjustments`, `audit_events` schema, BCMath `WalletLedgerService`, deadlock-free `TransferService`, Policies, and `/wallets` + `/dashboard` UI). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-2 QA & Acceptance Sign-Off — APPROVED
- **Gate ID**: `Gate 2B (UoW-2)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-2-verify.md` (`40/40` Pest tests passed, `151` assertions, `npm run build` passed).
- **Notes**: `UoW-2: Wallets, Opening Balances, Adjustments & Transfers` closed. Cleared to proceed to `UoW-3: Categories & Transactions` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-3 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-3)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-3-design.md` (`categories` + `transactions` schema, BD default category seeding, `TransactionService` atomic ledger + idempotency, Policies, global Quick Add `<= 15s` modal, `/transactions`, `/categories`). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-3 QA & Acceptance Sign-Off — APPROVED
- **Gate ID**: `Gate 2B (UoW-3)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-3-verify.md` (`46/46` Pest tests passed, `193` assertions, `npm run build` passed).
- **Notes**: `UoW-3: Categories & Transactions` closed. Cleared to proceed to `UoW-4: Budgets (Weekly/Monthly, Rollover, Threshold Warnings)` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-4 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-4)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-4-design.md` (`budgets`, `budget_rules`, `notifications` schema, Bangladesh Saturday week & Asia/Dhaka period math, positive-only surplus rollover, deduplicated `80%`/`100%` alerts, Policies, `/budgets` UI). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-4 QA & Acceptance Sign-Off — APPROVED
- **Gate ID**: `Gate 2B (UoW-4)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-4-verify.md` (`52/52` Pest tests passed, `231` assertions, `npm run build` passed).
- **Notes**: `UoW-4: Budgets & Threshold Warnings` closed. Cleared to proceed to `UoW-5: Recurring Schedules` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-5 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-5)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-5-design.md` (`recurrence_rules` schema, deterministic month-end clamping, catch-up backfill, duplicate-safe `idempotency_key` + `(recurrence_rule_id, occurrence_date)` uniqueness, `pfm:process-recurrences` command, Policy, `/recurring` UI). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-5 QA & Acceptance Sign-Off — APPROVED
- **Gate ID**: `Gate 2B (UoW-5)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-5-verify.md` (`58/58` Pest tests passed, `255` assertions, `npm run build` passed).
- **Notes**: `UoW-5: Recurring Schedules` closed. Cleared to proceed to `UoW-6: Dashboard, Analytics & Period Comparisons` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-6 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-6)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-6-design.md` (`ReportingService` zero-inflation analytics, period comparison, category breakdown, 6-month trend, `ReportsController` + `/reports`, enhanced `/dashboard`). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-6 QA & Acceptance Sign-Off — APPROVED
- **Gate ID**: `Gate 2B (UoW-6)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-6-verify.md` (`63/63` Pest tests passed, `289` assertions, `npm run build` passed).
- **Notes**: `UoW-6: Dashboard, Analytics & Period Comparisons` closed. Cleared to proceed to `UoW-7: Guest Mode (IndexedDB), Migration, CSV Export & Account Deletion` Bolt Design (`Gate 2A`).

### [2026-11-29] Gate 2A: UoW-7 Bolt Design Sign-Off — APPROVED
- **Gate ID**: `Gate 2A (UoW-7)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Notes**: Approved `aidlc-docs/construction/uow-7-design.md` (`guest_import_batches` & `export_jobs` schema, `IndexedDB` guest ledger, idempotent `GuestMigrationService`, formula-safe `CsvExportService`, FK-safe `AccountDeletionService`, Policies, UI). Cleared for Stage B implementation.

### [2026-11-29] Gate 2B: UoW-7 QA & Acceptance Sign-Off — APPROVED (Phase 2 Construction Complete)
- **Gate ID**: `Gate 2B (UoW-7)`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/construction/uow-7-verify.md` (`67/67` Pest tests passed, `339` assertions, `npm run build` passed).
- **Notes**: `UoW-7` closed and **Phase 2: Construction** (`UoW-1` through `UoW-7`) is 100% complete. Cleared to enter **Phase 3: Operations & Release Hardening** (`/aidlc-operations` -> Gate 3).

### [2026-11-29] Gate 3: Invite-Only Pilot Launch Sign-Off — APPROVED
- **Gate ID**: `Gate 3`
- **Decision**: `APPROVED`
- **Reviewer**: Naimur Rahman (Human Founder)
- **Verification Reference**: `aidlc-docs/operations/security-audit.md`, `aidlc-docs/operations/backup-recovery-runbook.md`, `aidlc-docs/operations/pilot-release-checklist.md` (`69/69` Pest tests passed on MariaDB `pfm_test`, `351` assertions, `22` tables restored in `mysqldump` drill, `npm run build` passed).
- **Notes**: All 3 AI-DLC phases (`Inception`, `Construction UoW-1..7`, `Operations`) signed off. Platform cleared for staging deployment and 15–30 user invite-only pilot.

### [2026-12-08] Operations: InfinityFree Production Package Prepared
- **Gate ID**: `N/A (post-Gate-3 deployment packaging)`
- **Decision**: `PACKAGED - awaiting hosting credentials for live upload`
- **Reviewer**: AI (deployment), human upload pending
- **Scope**: Removed the `bcmath` dependency by rewriting `App\Support\Money` to exact integer-paisa arithmetic (`Money::percentOf` added; `ReportingService` and `BudgetEvaluationService` updated; 69/69 Pest tests still pass). Added token-protected `GET /internal/scheduler/{token}` (`ScheduledTaskController`, `SCHEDULER_TOKEN`) as a cron replacement for hosts without cron. Built `deploy/app` with `composer install --no-dev` and compiled Vite assets. Added `deploy/.htaccess` (HTTPS, internal-path blocking, `/storage` mapping, front controller), `deploy/setup.php` (migrate + config/route/view caches), `deploy/unzip.php`, `deploy/schema.sql`, and `deploy/amarhisab-app.zip` (9.34 MB, 7,649 files, POSIX entry names).
- **Config**: `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log` because InfinityFree free hosting has no cron, queue workers, Redis/Memcached, or outgoing mail.
- **Blocked**: Live deployment requires the user's InfinityFree account/FTP/MySQL credentials (not provided). `deploy/DEPLOY_INFINITYFREE.md` documents the full manual procedure.
