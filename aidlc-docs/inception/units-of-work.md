# Prioritized Units of Work (UoW) & Bolt Plan

**Project:** Personal Finance Management Platform (BDT MVP)  
**Cadence:** Solo founder (`10–20 hrs/week`) executing 1–4 hour AI-DLC **Bolts**  
**Total MVP Units of Work:** 7 (`UoW-1` through `UoW-7`)

> [!IMPORTANT]
> Each Unit of Work MUST complete **Gate 2A (Bolt Design Approval)** before implementation and **Gate 2B (QA & Acceptance Approval)** before moving to the next UoW.

---

## Delivery Map (Aligned with Proposal Section 10)

| UoW | Name | Proposal Phase Mapping | Core Deliverables & Entities | Estimated Effort (Solo) | Target Bolt Count |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **UoW-1** | Foundation, Auth & App Shell | Phase 1: Foundation | Laravel + Inertia React + MySQL setup, `User`, `Settings`, email/password auth, Google OAuth, Light/Dark responsive shell, CI/test harness | `15–25 h` | 3–4 Bolts |
| **UoW-2** | Wallets, Adjustments & Transfers | Phase 2: Financial Core (Part A) | `Wallet`, `BalanceAdjustment`, `Transfer`, `AuditEvent`, `WalletLedgerService`, `TransferService`, atomic locking, Policies | `20–30 h` | 4–5 Bolts |
| **UoW-3** | Categories & Transactions | Phase 2: Financial Core (Part B) | `Category` (BD defaults + custom/archive), `Transaction`, Quick `<=15s` & Detailed entry, search/filters, idempotency keys | `25–35 h` | 5–6 Bolts |
| **UoW-4** | Budgets & Threshold Warnings | Phase 3: Budgets / Recurring (Part A) | `Budget`, `BudgetRule` (weekly/monthly, Sat start, positive surplus rollover), `Notification` threshold alerts (`80%`/`100%`) | `20–30 h` | 4–5 Bolts |
| **UoW-5** | Recurring Schedules | Phase 3: Budgets / Recurring (Part B) | `RecurrenceRule`, duplicate-safe scheduled generation command, month-end date rules, backfill catch-up | `15–25 h` | 3–4 Bolts |
| **UoW-6** | Dashboard & Period Comparisons | Phase 4: UX / Reporting | Overview dashboard, wallet breakdown, category spend charts, week/month period comparison, zero-inflation checks | `25–35 h` | 4–5 Bolts |
| **UoW-7** | Guest Mode, Migration, Export & Privacy | Phase 5: Guest / Privacy | `IndexedDB` guest ledger, `GuestImportBatch` idempotent cloud upgrade, `ExportJob` safe CSV export, account deletion | `25–35 h` | 4–5 Bolts |

*Note: Phase 6 (Release Hardening) and Phase 7 (Pilot Iteration) execute under AI-DLC **Phase 3: Operations** (`/aidlc-operations` -> Gate 3) after `UoW-7`.*

---

## Detailed Unit of Work Breakdown

### UoW-1: Foundation, Auth & App Shell
- **Scope:**
  - Initialize Laravel project with Inertia.js + React, Tailwind/CSS theme tokens (Light/Dark), Pest test suite, and MySQL (`pfm_dev` / `pfm_test`).
  - Implement `users` and `settings` tables (`week_starts_on` default `saturday`, `theme`, `timezone` default `Asia/Dhaka`).
  - Email/password registration, login, password reset, and Google OAuth via Laravel Socialite.
  - Responsive navigation shell (mobile bottom nav + desktop sidebar) with persistent **"Add Transaction"** CTA placeholder.
- **Gate 2B Exit Criteria:** Auth tests pass, Google OAuth callback tested (mocked), `pfm_test` migrations clean, Light/Dark toggle works on mobile & desktop.

### UoW-2: Wallets, Opening Balances, Adjustments & Transfers
- **Scope:**
  - `wallets`, `transfers`, `balance_adjustments`, and `audit_events` migrations and Eloquent models.
  - `WalletLedgerService` (calculates/verifies tracked balance invariant) & `TransferService` (`DB::transaction`, `orderBy('id')->lockForUpdate()`).
  - Wallet CRUD + archive, explicit opening balance, adjustment modal, transfer modal, and `WalletPolicy` / `TransferPolicy`.
- **Gate 2B Exit Criteria:** Balance equation invariants pass; cross-user transfer/view returns `403`; idempotent transfer replay creates zero duplicates.

### UoW-3: Categories & Transactions
- **Scope:**
  - `categories` (seeded Bangladesh defaults + user-custom + archival) and `transactions` migrations.
  - `TransactionService` with BCMath/exact `DECIMAL(15,2)` updates, idempotency key uniqueness `(user_id, idempotency_key)`, and negative-balance warning flag.
  - Quick Entry (`<= 15s` goal) + Detailed Entry UI, paginated history with date/wallet/category/type/search filters.
- **Gate 2B Exit Criteria:** Quick entry flow verified end-to-end; duplicate idempotency key tests pass; `BDT 3,000` transfer + `BDT 500` spend test proves zero report inflation.

### UoW-4: Budgets & Threshold Warnings
- **Scope:**
  - `budgets`, `budget_rules`, and `notifications` migrations.
  - `BudgetEvaluationService` computing active weekly (`saturday` default) or monthly spend, optional positive-only surplus rollover, and deduplicated `80%` / `100%` in-app alerts.
  - Budget management UI + in-app notification bell/banner.
- **Gate 2B Exit Criteria:** Weekly/monthly boundary tests, positive-only rollover tests, and alert deduplication tests pass.

### UoW-5: Recurring Income & Expense Schedules
- **Scope:**
  - `recurrence_rules` migration and `RecurringGenerationService` + Artisan command `pfm:process-recurrences`.
  - Unique `(recurrence_rule_id, occurrence_date)` constraint to guarantee duplicate-safe retries and missed-day catch-up.
  - Recurring schedule list, create/pause/resume/archive UI.
- **Gate 2B Exit Criteria:** Month-end (`31st` -> `28th/30th`) tests, backfill catch-up tests, and double-run idempotency tests pass.

### UoW-6: Dashboard, Analytics & Period Comparisons
- **Scope:**
  - `ReportingService` aggregating wallet totals, category breakdowns, cashflow trends, and period-over-period comparisons (`this month vs last month`, `this week vs last week`) strictly from `transactions` (excluding transfers, opening balances, adjustments).
  - Overview-first responsive Dashboard UI with user-recorded balance clarity notice.
- **Gate 2B Exit Criteria:** Report aggregation tests prove transfers/adjustments never inflate income/expense totals; mobile/desktop dashboard renders cleanly in Light/Dark modes.

### UoW-7: Guest Mode (`IndexedDB`), Migration, CSV Export & Account Deletion
- **Scope:**
  - Browser `IndexedDB` local repository implementing guest wallets, categories, transactions, transfers, adjustments, and budgets matching domain rules.
  - `guest_import_batches` + `GuestMigrationService` (atomic, idempotent merge of default categories by slug and import of guest wallets/entries).
  - `export_jobs` + `CsvExportService` (formula-injection safe `=`, `+`, `-`, `@`, `\t`, `\r` escaping) and permanent account deletion service.
- **Gate 2B Exit Criteria:** Guest-to-account migration idempotency tests pass; CSV formula-injection tests pass; account deletion removes all private user data cleanly.
