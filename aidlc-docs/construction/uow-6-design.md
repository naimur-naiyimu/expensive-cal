# Bolt Design Specification — UoW-6: Dashboard, Analytics & Period Comparisons

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-6` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Reporting Integrity Rules

### 1.1 In-Scope Deliverables for `UoW-6`
1. **Reporting Domain Service (`App\Domain\Reporting\Services\ReportingService`):**
   - Computes all analytics strictly from `transactions` (`deleted_at IS NULL`, `type IN ('income', 'expense')`) in the user's `Settings.timezone` (`Asia/Dhaka` default) and `Settings.week_starts_on` (`saturday` default).
   - **Zero Report Inflation:** `wallets.opening_balance`, `transfers`, and `balance_adjustments` are **never** included in income, expense, category breakdown, or cashflow trend totals.
   - Provides:
     - `periodComparison(User $user, string $period = 'monthly', ?int $walletId = null, ?CarbonInterface $ref = null)`: current vs previous period (`income`, `expense`, `net_cashflow`, percentage deltas).
     - `categoryBreakdown(User $user, CarbonImmutable $start, CarbonImmutable $end, string $type = 'expense', ?int $walletId = null)`: per-category totals + `%` share using BCMath.
     - `monthlyTrend(User $user, int $months = 6, ?int $walletId = null, ?CarbonInterface $ref = null)`: 6-month income vs expense trend series.
     - `walletOverview(User $user)`: active wallet balances + total owned BDT (`Money::add`).
2. **Controllers, Authorization & Routes (`auth`, `verified`):**
   - `GET /reports` -> `ReportsController@index` (supports `period=monthly|weekly`, `type=expense|income`, optional `wallet_id` verified via `$this->authorize('view', $wallet)`).
   - Updated `GET /dashboard` -> `DashboardController@index` powered by `ReportingService` + `BudgetEvaluationService`.
3. **Inertia React UI (`resources/js/`):**
   - `Pages/Reports/Index.jsx` (`/reports`): Period comparison cards (`This Month vs Last Month` / `This Week vs Last Week`), wallet filter, category spending/income breakdown bars, and 6-month cashflow trend bars (clean accessible Tailwind/SVG visuals, Light/Dark themes, `tabular-nums`).
   - Updated `Pages/Dashboard.jsx`: Overview-first dashboard with period-over-period delta indicators, top spending categories, active wallets, active budgets, and recent transactions.
   - Add **Reports** link to `AppShellLayout.jsx`.

*No new database migrations are needed for `UoW-6` — it aggregates across the indexed tables delivered in `UoW-1` through `UoW-5`.*

---

## 2. Planned Pest Test Cases (Gate 2B Verification)

1. **Zero Report Inflation Test:** Opening balance + wallet-to-wallet transfer + balance adjustment + `BDT 500` expense yields `500.00` expense in `periodComparison`, `categoryBreakdown`, and `monthlyTrend`.
2. **Period-Over-Period Comparison Test:** Compares current month vs previous month and Bangladesh Saturday-start current week vs previous week accurately (including zero-baseline percentage delta handling).
3. **Category Breakdown & 6-Month Trend Test:** Verifies category grouping sums, percentage shares totaling `100%`, and 6-month trend buckets in `Asia/Dhaka`.
4. **Cross-User Isolation & Wallet Filter IDOR Test:** Filtering `/reports?wallet_id={userA_wallet}` as `User B` returns `403 Forbidden`; `User A`'s transactions never leak into `User B`'s reports or dashboard.
5. **UI & Vite Build Check:** `/reports` and `/dashboard` render cleanly (`200 OK`) and `npm run build` succeeds.
