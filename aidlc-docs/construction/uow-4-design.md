# Bolt Design Specification — UoW-4: Budgets & Threshold Warnings

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-4` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Financial Integrity Rules

### 1.1 In-Scope Deliverables for `UoW-4`
1. **MySQL Migrations & Models:** `budgets`, `budget_rules`, and `notifications` matching `aidlc-docs/inception/erd-schema.md`.
2. **Domain Services (`App\Domain\Planning\Services\`):**
   - `BudgetService`: create, update, pause/activate, and delete budgets + associated `BudgetRule` inside `DB::transaction(...)` with `AuditEvent` logging.
   - `BudgetEvaluationService`:
     - Computes active period windows (`weekly` anchored to user's `Settings.week_starts_on`, default `saturday`; `monthly` calendar month in `Settings.timezone`, default `Asia/Dhaka`).
     - Sums **only** `transactions` (`type = 'expense'`, `deleted_at IS NULL`) within `[period_start, period_end]` (matching `category_id`, or all expenses when `category_id IS NULL` for Overall Budget). Transfers, opening balances, and adjustments are **strictly excluded**.
     - Computes **positive surplus rollover only** when `BudgetRule.rollover_enabled = true`:
       - Walks prior period(s) from `budget.start_date` forward up to the current period: `carry = max(0, prev_effective_limit - prev_spent)`, optionally capped by `BudgetRule.rollover_cap`.
       - Overspending (`prev_spent > prev_effective_limit`) resets carryover to `0.00` (never carries negative debt into next period).
     - Evaluates utilization percentage `spent / effective_limit * 100` using BCMath (`bcdiv`/`bcmul`) and creates deduplicated in-app `Notification` records (`80%` warning and `100%` exceeded, or custom thresholds) using unique `(user_id, dedup_key)` (`budget:{id}:{periodKey}:{threshold}`).
3. **Transaction Hook:** `TransactionService::createTransaction` and `updateTransaction` invoke `BudgetEvaluationService::evaluateForUser($user, $occurredAt)` so expense saves immediately trigger threshold alerts when crossed.
4. **Authorization & Validation:**
   - `BudgetPolicy` (`view`, `update`, `delete` -> `$authUser->id === $budget->user_id`) and `NotificationPolicy` (`update` -> `$authUser->id === $notification->user_id`).
   - `StoreBudgetRequest`, `UpdateBudgetRequest` (rejects `income` categories—budgets apply to `expense` categories or `null` for Overall Budget).
5. **Inertia React UI (`resources/js/`):**
   - `Pages/Budgets/Index.jsx` (`/budgets`): Overall & category budget cards with progress bars, base limit + rollover surplus breakdown, remaining BDT amount, create/edit/toggle/delete modals.
   - In-app notifications indicator & dropdown/panel in `AppShellLayout.jsx` (shared unread notifications + "Mark read" / "Mark all read" actions, calm non-intrusive styling).
   - `Dashboard.jsx` top budget utilization strip.

---

## 2. MySQL Migrations, Columns & Constraints

### 2.1 `budgets`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`)
- `category_id` (`FK -> categories.id cascade`, NULLABLE — `NULL` = Overall Budget)
- `name` (`VARCHAR(120)`), `period_type` (`ENUM('weekly','monthly')`)
- `amount_limit` (`DECIMAL(15,2)` > `0.00`), `start_date` (`DATE`), `is_active` (`BOOLEAN` default `true`), timestamps
- Index: `(user_id, is_active, period_type)`

### 2.2 `budget_rules`
- `id` (`PK`), `budget_id` (`FK -> budgets.id cascade`, UNIQUE)
- `rollover_enabled` (`BOOLEAN` default `false`), `rollover_cap` (`DECIMAL(15,2)` nullable)
- `warning_threshold_pct` (`TINYINT UNSIGNED` default `80`), `exceeded_threshold_pct` (`TINYINT UNSIGNED` default `100`), timestamps

### 2.3 `notifications`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`), `budget_id` (`FK -> budgets.id cascade`, nullable)
- `type` (`VARCHAR(64)`), `dedup_key` (`VARCHAR(128)`), `title` (`VARCHAR(160)`), `message` (`VARCHAR(500)`), `read_at` (`TIMESTAMP` nullable), timestamps
- Unique: `(user_id, dedup_key)`

---

## 3. Policies, Validation & Routes

- **Routes (`auth`, `verified`):**
  - `GET /budgets` -> `BudgetController@index`
  - `POST /budgets` -> `BudgetController@store`
  - `PATCH /budgets/{budget}` -> `BudgetController@update` (`$this->authorize('update', $budget)`)
  - `DELETE /budgets/{budget}` -> `BudgetController@destroy` (`$this->authorize('delete', $budget)`)
  - `POST /notifications/{notification}/read` -> `NotificationController@markRead` (`$this->authorize('update', $notification)`)
  - `POST /notifications/read-all` -> `NotificationController@markAllRead`

---

## 4. Planned Pest Test Cases (Gate 2B Verification)

1. **Overall & Category Budget Utilization Test:** Expense transactions within the active period increment spent BDT; transfers, opening balances, adjustments, and soft-deleted/other-category expenses do NOT count.
2. **Bangladesh Saturday Week Boundary Test:** With `week_starts_on = 'saturday'`, an expense on Saturday counts in the new week while Friday belongs to the previous week.
3. **Positive-Surplus-Only Rollover & Cap Test:**
   - Unspent surplus (`5,000` limit - `3,500` spent = `1,500` surplus) rolls into next period (`6,500` effective limit, respecting `rollover_cap` when set).
   - Overspending (`5,000` limit - `6,000` spent) carries `0.00` forward (never reduces next period's base limit).
4. **Threshold Alert & Deduplication Test:** Crossing `80%` and `100%` creates deduplicated `Notification` rows; adding another expense in the same period does NOT duplicate the `80%` or `100%` alert.
5. **Validation & Cross-User IDOR Test:** Assigning an `income` category to a budget fails (`422`); User B cannot target User A's category (`403`) or update/delete User A's budgets or mark User A's notifications read (`403`).
6. **UI & Vite Build Check:** `/budgets` and `/dashboard` render cleanly and `npm run build` succeeds.
