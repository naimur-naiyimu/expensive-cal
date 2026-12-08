# Software Requirements Specification (SRS)
**Project:** Personal Finance Management Platform (Bangladesh / `BDT` MVP)  
**AI-DLC Phase:** Phase 1 — Inception (Mob Elaboration)  
**Author Roles:** `product-analyst` + `domain-architect`  
**Status:** Draft for Gate 1 Review

---

## 1. Product Vision & Scope

### 1.1 Purpose
A simple, trustworthy, web-first personal finance management platform for individuals in Bangladesh using **BDT (`৳`)**, enabling low-friction daily expense/income tracking, accurate multi-wallet balances (cash, bank, mobile financial services like bKash/Nagad/Rocket tracked manually), customizable categories, weekly/monthly budgets, recurring schedules, clear dashboards, local guest usage, and secure cloud accounts.

### 1.2 Confirmed Technical & Operational Context
- **Backend / App Shell:** Laravel (Modular Monolith with Domain Services, Policies, FormRequests)
- **Frontend:** Blade + Inertia.js + React (Responsive mobile/desktop web, Light & Dark themes)
- **Database:** MySQL (XAMPP local development; `utf8mb4_unicode_ci`; ACID transactions)
- **Guest Mode:** Browser `IndexedDB` local persistence with explicit, idempotent upgrade/import into cloud MySQL
- **Team & Cadence:** Solo founder (`10–20 hrs/week`), short AI-DLC Bolt cycles
- **Pilot Cohort:** `15–30` invited users

### 1.3 Confirmed Product & Financial Decisions (Inception Clarification)
1. **BDT Precision & Display:** All monetary amounts are stored as `DECIMAL(15,2)` in MySQL. UI displays whole Taka when fractional paisa is `.00` (`৳1,250`) and 2 decimals when non-zero (`৳18.50`).
2. **Negative Wallet Balances:** Allowed with a gentle non-blocking warning banner/badge so quick entry never blocks the `<= 15s` target.
3. **Budget Rollover & Week Start:** Positive unspent surplus rollover only (opt-in per budget via `BudgetRule`). Default week start is **Saturday** (Bangladesh convention), configurable per user in `Settings`.
4. **Guest Migration & Recurring Catch-Up:** Guest migration merges matching default categories by slug/name and imports guest wallets/transactions atomically via an idempotent `GuestImportBatch`. Missed recurring occurrences backfill safely up to `today` in the user's timezone (`Asia/Dhaka` default) using unique `(recurrence_rule_id, occurrence_date)` enforcement.

### 1.4 Explicit MVP Exclusions (Out of Scope for v1)
- Direct bank, bKash, Nagad, or Rocket API/SMS synchronization
- Investment portfolios and full net-worth/asset valuation accounting
- Shared family/group wallets or multi-user permissions on one ledger
- Debt/loan/EMI tracking and dedicated savings-goal jars
- AI coaching, automated insights, or voice entry
- Native iOS/Android mobile apps
- Registered-user offline transaction queueing/sync

---

## 2. Functional Requirements & User Stories

### FR-1: Accounts, Authentication & Settings (`Identity & Guest`)
- **FR-1.1 Registration & Login:** Users can sign up and log in with email/password (bcrypt/argon2id hashing) and password reset recovery.
- **FR-1.2 Google OAuth:** Users can sign in or register via Google OAuth (`Laravel Socialite`) and link/authenticate securely.
- **FR-1.3 Guest Mode:** Visitors can immediately click **"Continue as Guest"** without signing up; all records persist locally in browser `IndexedDB` with a clear non-intrusive indicator that data is stored locally on the device.
- **FR-1.4 User Settings:** Users can configure theme (`light` / `dark` / `system`), week start day (`saturday` default, `sunday`, `monday`), timezone (`Asia/Dhaka` default), and display preferences.
- **FR-1.5 Account Deletion:** Users can permanently delete their cloud account with explicit confirmation; all private financial entities are deleted/purged per retention rules.

**Acceptance Criteria (AC-1):**
- Unauthenticated cloud API/page requests redirect or return `401`.
- Guest users can create wallets and log expenses immediately in `IndexedDB` with zero backend account required.

### FR-2: Wallets, Opening Balances, Adjustments & Transfers (`Wallets & Ledger`)
- **FR-2.1 Wallet Types:** Users can create, edit, and archive wallets typed as `cash`, `bank`, or `mfs` (e.g., Cash, DBBL, bKash, Nagad), with optional color/icon and opening balance (`>= 0` or signed if specified, default `0.00`).
- **FR-2.2 Tracked Balance Transparency:** UI displays the live calculated balance alongside a clear notice that balances are user-recorded (not bank-verified) and shows the balance breakdown (`opening + income - expenses + transfers_in - transfers_out + adjustments`).
- **FR-2.3 Balance Adjustments:** Users can record explicit `BalanceAdjustment` entries (e.g., reconciliation to actual cash in pocket) with reason/note and signed delta.
- **FR-2.4 Wallet-to-Wallet Transfers:** Users can move funds between two of their own active wallets (`from_wallet_id` -> `to_wallet_id`, `amount > 0`, optional fee tracked separately as an expense if desired or recorded clearly).

**Acceptance Criteria (AC-2):**
- Moving `BDT 3,000` from Bank to Cash and spending `BDT 500` reduces total owned funds by `BDT 500` (not `3,500`) and reports `BDT 500` expense.
- Opening balances, transfers, and adjustments NEVER appear in income or expense report totals.
- Transfers between a wallet owned by User A and a wallet owned by User B are strictly forbidden (`403`).

### FR-3: Categories & Transactions (`Transactions & Transfers`)
- **FR-3.1 Default & Custom Categories:** New accounts/guests receive sensible Bangladesh default categories (e.g., Food & Dining, Groceries/Bazar, Transport/Rickshaw/Uber, Mobile/Internet, Utilities, Rent, Shopping, Health, Salary, Freelance, Gift). Users can create custom income/expense categories with color and icon, and archive unused categories without breaking historical transactions.
- **FR-3.2 Quick Entry (`<= 15s` Target):** Prominent global **"Add Transaction"** button opens a minimal form: Amount (`BDT`), Type (`expense`/`income`), Category chip, Wallet selector, Save.
- **FR-3.3 Detailed Entry & Edits:** Expandable/detailed mode supports custom date/time (`occurred_at`), notes, and optional recurrence creation. Users can edit or soft-delete transactions.
- **FR-3.4 History, Search & Filtering:** Users can browse paginated transaction history filtered by date range, wallet, category, type, and keyword search on notes.
- **FR-3.5 Idempotency:** Every create/import mutation includes a client-generated UUID `idempotency_key`; duplicate retries return the original record without duplicating balances.

**Acceptance Criteria (AC-3):**
- Quick entry completes in `<= 15` seconds under normal test conditions.
- Double-clicking Save or retrying a timed-out request with the same `idempotency_key` creates exactly **1** transaction.

### FR-4: Budgets & Threshold Warnings (`Budgets & Recurring`)
- **FR-4.1 Overall & Category Budgets:** Users can define an overall spending budget or category-specific budgets for `weekly` or `monthly` periods.
- **FR-4.2 Rollover Rules:** Each budget has an optional `BudgetRule` enabling **positive surplus rollover** (`rollover_enabled = true`) into the next period. Negative overspending never carries forward as debt.
- **FR-4.3 In-App Threshold Warnings:** System computes utilization `(spent / effective_limit) * 100` and surfaces calm in-app `Notification` warnings when crossing configurable thresholds (default `80%` warning and `100%` exceeded), deduplicated per budget period & threshold level.

**Acceptance Criteria (AC-4):**
- Only `expense` transactions in the active period count toward budget utilization (transfers and adjustments are excluded).
- Threshold alerts fire at most once per `(budget_id, period_key, threshold_percent)`.

### FR-5: Recurring Income & Expense Schedules (`Budgets & Recurring`)
- **FR-5.1 Recurrence Rules:** Users can define recurring `income` or `expense` schedules (`daily`, `weekly`, `monthly`, `yearly`) with start date, optional end date, wallet, category, and amount. Pause/resume/archive supported.
- **FR-5.2 Duplicate-Safe Generation & Catch-Up:** Scheduled Laravel command runs periodically and generates missed occurrences up to the current date in the user's timezone (`Asia/Dhaka` default), handling month-end dates (e.g., 31st -> last day of Feb/April) deterministically.

**Acceptance Criteria (AC-5):**
- Running `php artisan schedule:run` multiple times for the same date creates **0** duplicate transactions.

### FR-6: Dashboard & Analytics (`Reporting & Export`)
- **FR-6.1 Overview-First Dashboard:** Displays total owned BDT balance across active wallets, per-wallet summary cards, current month/week income vs expense, budget utilization bars, and recent transactions.
- **FR-6.2 Category Breakdown & Trends:** Visualizes spending by category and period-over-period comparisons (e.g., this month vs last month, this week vs last week).
- **FR-6.3 Responsive Light/Dark Presentation:** Works cleanly on mobile (`360px+`) and desktop (`1280px+`) viewports with accessible contrast and keyboard navigation.

### FR-7: Guest Migration, Data Export & Backups (`Reporting & Export`)
- **FR-7.1 Guest-to-Account Migration:** Authenticated users with local `IndexedDB` guest data see an explicit **"Import Local Guest Data"** workflow. Submission sends a single `GuestImportBatch` payload with an `idempotency_key`. Matching default categories merge by `slug`; guest wallets and historical transactions/transfers/budgets import atomically in MySQL.
- **FR-7.2 CSV Export:** Users can export filtered or full transaction/transfer history to CSV via `ExportJob` with spreadsheet formula-injection sanitization (prefixing cells starting with `=`, `+`, `-`, `@`, `\t`, `\r` with `'`).
- **FR-7.3 Guest Backup:** Guest users can export local JSON/CSV directly in the browser without an account.

---

## 3. Non-Functional Requirements (NFRs)

| Category | Requirement | Verification Target |
| :--- | :--- | :--- |
| **Financial Accuracy** | Exact `DECIMAL(15,2)` / BCMath arithmetic; zero `float` money math | 100% Pest invariant suite pass |
| **Authorization (IDOR)** | Every private resource checked by Laravel `Policy` (`$this->authorize`) | Cross-user `403/404` tests on all endpoints |
| **Security & Transport** | HTTPS in staging/prod, CSRF protection, rate-limited auth/exports, sanitized logs | Gate 3 security audit checklist |
| **Usability / Speed** | Quick expense entry median `<= 15s`; first-expense completion `>= 90%` | Pilot observation & E2E timing check |
| **Reliability & Recovery** | Automated MySQL `mysqldump` backups + verified restore procedure | Gate 3 backup/restore drill pass |
| **Maintainability** | Modular monolith Domain Services; zero business math in controllers/React | Code review at Gate 2A / 2B |

---

## 4. Pilot KPI Traceability (Proposal Section 11)
- **Activation:** User creates >= 1 wallet and records >= 1 transaction.
- **Usability:** Task completion (`>= 90%`) and median quick-entry duration (`<= 15s`).
- **Engagement & Retention:** Weekly active users, distinct recording days, 7-day & 30-day return rate.
- **Trust:** Zero unresolved financial-integrity defects before public expansion.
