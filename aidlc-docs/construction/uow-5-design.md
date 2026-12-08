# Bolt Design Specification — UoW-5: Recurring Income & Expense Schedules

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-5` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Duplicate-Safety Rules

### 1.1 In-Scope Deliverables for `UoW-5`
1. **MySQL Migration & Model:** `recurrence_rules` matching `aidlc-docs/inception/erd-schema.md`, plus MySQL foreign key constraint on `transactions.recurrence_rule_id -> recurrence_rules.id` (`ON DELETE SET NULL`, skipped safely on SQLite test driver where `ALTER TABLE ADD CONSTRAINT` is unsupported).
2. **Domain Services (`App\Domain\Planning\Services\`):**
   - `RecurrenceRuleService`: create, update, pause/resume (`is_active`), and delete recurring schedules inside `DB::transaction(...)` with wallet/category ownership & type matching validation and `AuditEvent` logging.
   - `RecurringGenerationService`:
     - Processes all active rules where `next_run_date <= today(user.settings.timezone)` (`Asia/Dhaka` default).
     - Backfills missed occurrences deterministically up to `today` (capped at `90` occurrences per rule per run) and stops/deactivates once `end_date` is passed.
     - Deterministic month-end clamping: `day_of_month = 31` runs on `28th/29th` in February, `30th` in April, and returns to `31st` in March/May.
     - **Duplicate-Safe Guarantees:**
       - Locks `RecurrenceRule` row via `lockForUpdate()`.
       - Calls `TransactionService::createTransaction` with `occurrence_date = Y-m-d` and deterministic `idempotency_key = "recurrence:{rule_id}:{occurrence_date}"`.
       - Enforced at the database layer by `transactions`'s unique index `(recurrence_rule_id, occurrence_date)` and `(user_id, idempotency_key)`.
       - Logs `AuditEvent` with `actor_type = 'scheduler'`.
3. **Artisan Command & Scheduler (`routes/console.php`):**
   - `pfm:process-recurrences` (`App\Console\Commands\ProcessRecurrencesCommand`), scheduled hourly via Laravel Scheduler (`withoutOverlapping()`).
4. **Authorization & Validation:**
   - `RecurrenceRulePolicy` (`view`, `update`, `delete` -> `$authUser->id === $rule->user_id`).
   - `StoreRecurrenceRuleRequest`, `UpdateRecurrenceRuleRequest`.
5. **Inertia React UI (`resources/js/`):**
   - `Pages/Recurring/Index.jsx` (`/recurring`): List active/paused schedules with next run date, frequency badge, create/edit modal, pause/resume toggle, and delete action.
   - Add **Recurring** link to `AppShellLayout.jsx`.

---

## 2. MySQL Migration (`recurrence_rules`)

- `id` (`PK`), `user_id` (`FK -> users.id cascade`)
- `wallet_id` (`FK -> wallets.id restrict`), `category_id` (`FK -> categories.id restrict`)
- `type` (`ENUM('income','expense')`), `amount` (`DECIMAL(15,2)` > `0.00`)
- `frequency` (`ENUM('daily','weekly','monthly','yearly')`), `interval_value` (`SMALLINT UNSIGNED` default `1`), `day_of_month` (`TINYINT UNSIGNED` nullable)
- `start_date` (`DATE`), `end_date` (`DATE` nullable), `next_run_date` (`DATE`), `last_run_at` (`TIMESTAMP` nullable)
- `note` (`VARCHAR(500)` nullable), `is_active` (`BOOLEAN` default `true`), timestamps
- Indexes: `(is_active, next_run_date)`, `(user_id, is_active)`

---

## 3. Routes (`auth`, `verified`)

- `GET /recurring` -> `RecurrenceRuleController@index`
- `POST /recurring` -> `RecurrenceRuleController@store`
- `PATCH /recurring/{recurrenceRule}` -> `RecurrenceRuleController@update` (`$this->authorize('update', $recurrenceRule)`)
- `POST /recurring/{recurrenceRule}/toggle` -> `RecurrenceRuleController@toggle` (`$this->authorize('update', $recurrenceRule)`)
- `DELETE /recurring/{recurrenceRule}` -> `RecurrenceRuleController@destroy` (`$this->authorize('delete', $recurrenceRule)`)

---

## 4. Planned Pest Test Cases (Gate 2B Verification)

1. **Duplicate-Safe Execution Test:** Running `pfm:process-recurrences` (and `RecurringGenerationService::processDueRules()`) multiple times for the same date creates exactly **1** transaction and updates wallet balance **once**.
2. **Missed-Day Backfill & `end_date` Stop Test:** A daily/weekly rule with `next_run_date` 3 days in the past catches up all missed occurrences up to `today` (or `end_date`), advances `next_run_date`, and deactivates past `end_date`.
3. **Month-End Clamping Test (`31st` Rule):** A monthly rule anchored on `day_of_month = 31` generates `2026-01-31` -> `2026-02-28` -> `2026-03-31` -> `2026-04-30` accurately without drifting to March 3rd.
4. **Paused Rule & Wallet/Category Validation Test:** Paused (`is_active = false`) rules do not generate transactions; category-type mismatch is rejected (`422`).
5. **Cross-User IDOR Test:** User B cannot attach User A's wallet/category (`403`) or update/toggle/delete User A's `RecurrenceRule` (`403`).
6. **UI & Vite Build Check:** `/recurring` renders cleanly (`200 OK`) and `npm run build` succeeds.
