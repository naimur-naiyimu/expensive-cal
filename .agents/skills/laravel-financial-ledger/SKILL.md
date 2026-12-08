---
name: laravel-financial-ledger
description: >-
  Use this skill when building or modifying Laravel backend models, migrations,
  Domain Services, wallets, transactions, transfers, adjustments, budgets, or
  recurring schedules for the Personal Finance Management Platform on MySQL.
---

# Laravel Financial Ledger & Domain Engineering (`/laravel-financial-ledger`)

Implement financial operations in Laravel + MySQL with strict ACID integrity, exact BDT arithmetic, and zero report distortion.

## Role Activated
- Read `.agents/roles/laravel-builder.md`

## Mandatory Rules

1. **Money Representation (MySQL + PHP)**:
   - Use `DECIMAL(15,2)` in MySQL migrations (`$table->decimal('amount', 15, 2)`) or integer minor units (`BIGINT` paisa). Never use `float` or `double`.
   - Use string/BCMath (`bcadd`, `bcsub`, `bccomp`) or a dedicated `Money` value object in PHP Domain Services; never perform native PHP float arithmetic on balances.
2. **Wallet Balance Invariant**:
   - Every wallet's tracked balance MUST satisfy:
     `balance = opening_balance + sum(income) - sum(expenses) + sum(incoming_transfers) - sum(outgoing_transfers) + sum(signed_adjustments)`
   - Transfers (`Transfer`), opening balances, and `BalanceAdjustment` records MUST be stored separately from `Transaction` income/expense totals so reports never inflate income or expenses.
3. **Atomic Transactions & Row Locking**:
   - Wrap all balance mutations in `DB::transaction(function () { ... })`.
   - Lock involved `Wallet` rows in consistent `id` ascending order using `Wallet::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()` to prevent deadlocks during wallet-to-wallet transfers.
4. **Idempotency & Duplicate Prevention**:
   - Require a unique `(user_id, idempotency_key)` constraint on `transactions`, `transfers`, `balance_adjustments`, and `guest_import_batches`.
   - For `RecurrenceRule` scheduled generation, enforce a unique constraint on `(recurrence_rule_id, occurrence_date)` so cron retries never double-post.
5. **Audit Trail & Authorization**:
   - Record an `AuditEvent` (action, entity type/id, actor, metadata without secrets) inside the same DB transaction for every create/update/delete/adjustment/migration.
   - Enforce `$this->authorize(...)` via Laravel `Policy` classes on every endpoint, verifying ownership of both source and destination wallets on transfers.
6. **Budget Period Math**:
   - Calculate budget utilization dynamically from `expense` transactions within the active weekly/monthly window (`Asia/Dhaka` user timezone aware), applying explicit `BudgetRule` rollover logic only when enabled.
