# MySQL Physical Schema & Entity-Relationship Diagram (ERD)

**Project:** Personal Finance Management Platform (Bangladesh / `BDT` MVP)  
**Target Engine:** MySQL 8.0 / MariaDB (XAMPP InnoDB, `utf8mb4_unicode_ci`)  
**Coverage:** All 14 logical entities from Proposal Section 7

---

## 1. Entity-Relationship Diagram

```mermaid
erDiagram
    users ||--|| settings : has
    users ||--o{ wallets : owns
    users ||--o{ categories : owns
    users ||--o{ transactions : records
    users ||--o{ transfers : initiates
    users ||--o{ balance_adjustments : logs
    users ||--o{ budgets : defines
    users ||--o{ recurrence_rules : schedules
    users ||--o{ notifications : receives
    users ||--o{ audit_events : generates
    users ||--o{ guest_import_batches : imports
    users ||--o{ export_jobs : requests

    wallets ||--o{ transactions : holds
    categories ||--o{ transactions : classifies
    recurrence_rules ||--o{ transactions : generates

    wallets ||--o{ transfers : from_wallet
    wallets ||--o{ transfers : to_wallet
    wallets ||--o{ balance_adjustments : adjusts

    categories ||--o{ budgets : scoped_to
    budgets ||--o{ budget_rules : configured_by
    budgets ||--o{ notifications : triggers

    wallets ||--o{ recurrence_rules : targets
    categories ||--o{ recurrence_rules : classifies
```

---

## 2. Table Specifications (All 14 Core Entities)

### 2.1 `users` (Entity: `User`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `name` | `VARCHAR(120)` | NOT NULL |
| `email` | `VARCHAR(191)` | UNIQUE, NOT NULL |
| `email_verified_at` | `TIMESTAMP` | NULL |
| `password` | `VARCHAR(255)` | NULL (nullable for Google OAuth-only accounts) |
| `google_id` | `VARCHAR(191)` | UNIQUE, NULL |
| `avatar_url` | `VARCHAR(500)` | NULL |
| `remember_token` | `VARCHAR(100)` | NULL |
| `created_at` / `updated_at` | `TIMESTAMP` | |

### 2.2 `settings` (Entity: `Settings`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE, UNIQUE |
| `currency_code` | `CHAR(3)` | NOT NULL, DEFAULT `'BDT'` |
| `theme` | `ENUM('light','dark','system')` | NOT NULL, DEFAULT `'system'` |
| `week_starts_on` | `ENUM('saturday','sunday','monday')` | NOT NULL, DEFAULT `'saturday'` |
| `timezone` | `VARCHAR(64)` | NOT NULL, DEFAULT `'Asia/Dhaka'` |
| `show_zero_decimals` | `BOOLEAN` | NOT NULL, DEFAULT `0` |
| `created_at` / `updated_at` | `TIMESTAMP` | |

### 2.3 `wallets` (Entity: `Wallet`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `name` | `VARCHAR(100)` | NOT NULL |
| `type` | `ENUM('cash','bank','mfs')` | NOT NULL (`mfs` = bKash/Nagad/Rocket etc.) |
| `opening_balance` | `DECIMAL(15,2)` | NOT NULL, DEFAULT `0.00` |
| `current_balance` | `DECIMAL(15,2)` | NOT NULL, DEFAULT `0.00` |
| `color` | `VARCHAR(20)` | NULL |
| `icon` | `VARCHAR(50)` | NULL |
| `is_archived` | `BOOLEAN` | NOT NULL, DEFAULT `0` |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Indexes:** `(user_id, is_archived)`

### 2.4 `categories` (Entity: `Category`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `name` | `VARCHAR(80)` | NOT NULL |
| `slug` | `VARCHAR(100)` | NOT NULL (used to merge guest default categories) |
| `type` | `ENUM('income','expense')` | NOT NULL |
| `color` | `VARCHAR(20)` | NULL |
| `icon` | `VARCHAR(50)` | NULL |
| `is_default` | `BOOLEAN` | NOT NULL, DEFAULT `0` |
| `is_archived` | `BOOLEAN` | NOT NULL, DEFAULT `0` |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Unique:** `(user_id, type, slug)`

### 2.5 `transactions` (Entity: `Transaction`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `wallet_id` | `BIGINT UNSIGNED` | FK -> `wallets.id` ON DELETE RESTRICT |
| `category_id` | `BIGINT UNSIGNED` | FK -> `categories.id` ON DELETE RESTRICT |
| `recurrence_rule_id` | `BIGINT UNSIGNED` | FK -> `recurrence_rules.id` ON DELETE SET NULL, NULL |
| `guest_import_batch_id` | `BIGINT UNSIGNED` | FK -> `guest_import_batches.id` ON DELETE SET NULL, NULL |
| `type` | `ENUM('income','expense')` | NOT NULL |
| `amount` | `DECIMAL(15,2)` | NOT NULL (`> 0.00` enforced in app & CHECK if MySQL 8) |
| `occurred_at` | `DATETIME` | NOT NULL |
| `occurrence_date` | `DATE` | NULL (set for recurring-generated rows) |
| `note` | `VARCHAR(500)` | NULL |
| `idempotency_key` | `VARCHAR(64)` | NOT NULL |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | Soft deletes enabled |
- **Unique:** `(user_id, idempotency_key)`
- **Unique:** `(recurrence_rule_id, occurrence_date)` *(NULLs ignored in MySQL, guarantees duplicate-safe recurring generation)*
- **Indexes:** `(user_id, occurred_at)`, `(user_id, wallet_id, occurred_at)`, `(user_id, category_id, occurred_at)`

### 2.6 `transfers` (Entity: `Transfer`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `from_wallet_id` | `BIGINT UNSIGNED` | FK -> `wallets.id` ON DELETE RESTRICT |
| `to_wallet_id` | `BIGINT UNSIGNED` | FK -> `wallets.id` ON DELETE RESTRICT |
| `amount` | `DECIMAL(15,2)` | NOT NULL (`> 0.00`) |
| `occurred_at` | `DATETIME` | NOT NULL |
| `note` | `VARCHAR(500)` | NULL |
| `idempotency_key` | `VARCHAR(64)` | NOT NULL |
| `guest_import_batch_id` | `BIGINT UNSIGNED` | FK -> `guest_import_batches.id` ON DELETE SET NULL, NULL |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | Soft deletes enabled |
- **Unique:** `(user_id, idempotency_key)`
- **Indexes:** `(user_id, occurred_at)`, `(from_wallet_id)`, `(to_wallet_id)`

### 2.7 `balance_adjustments` (Entity: `BalanceAdjustment`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `wallet_id` | `BIGINT UNSIGNED` | FK -> `wallets.id` ON DELETE RESTRICT |
| `signed_amount` | `DECIMAL(15,2)` | NOT NULL (positive or negative delta, non-zero) |
| `reason` | `VARCHAR(255)` | NOT NULL |
| `adjusted_at` | `DATETIME` | NOT NULL |
| `idempotency_key` | `VARCHAR(64)` | NOT NULL |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Unique:** `(user_id, idempotency_key)`
- **Indexes:** `(user_id, wallet_id, adjusted_at)`

### 2.8 `budgets` (Entity: `Budget`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `category_id` | `BIGINT UNSIGNED` | FK -> `categories.id` ON DELETE CASCADE, NULL (`NULL` = Overall Budget) |
| `name` | `VARCHAR(120)` | NOT NULL |
| `period_type` | `ENUM('weekly','monthly')` | NOT NULL |
| `amount_limit` | `DECIMAL(15,2)` | NOT NULL (`> 0.00`) |
| `start_date` | `DATE` | NOT NULL |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1` |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Indexes:** `(user_id, is_active, period_type)`

### 2.9 `budget_rules` (Entity: `BudgetRule`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `budget_id` | `BIGINT UNSIGNED` | FK -> `budgets.id` ON DELETE CASCADE |
| `rollover_enabled` | `BOOLEAN` | NOT NULL, DEFAULT `0` |
| `rollover_cap` | `DECIMAL(15,2)` | NULL (optional max carryover cap) |
| `warning_threshold_pct` | `TINYINT UNSIGNED` | NOT NULL, DEFAULT `80` |
| `exceeded_threshold_pct` | `TINYINT UNSIGNED` | NOT NULL, DEFAULT `100` |
| `created_at` / `updated_at` | `TIMESTAMP` | |

### 2.10 `recurrence_rules` (Entity: `RecurrenceRule`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `wallet_id` | `BIGINT UNSIGNED` | FK -> `wallets.id` ON DELETE RESTRICT |
| `category_id` | `BIGINT UNSIGNED` | FK -> `categories.id` ON DELETE RESTRICT |
| `type` | `ENUM('income','expense')` | NOT NULL |
| `amount` | `DECIMAL(15,2)` | NOT NULL (`> 0.00`) |
| `frequency` | `ENUM('daily','weekly','monthly','yearly')` | NOT NULL |
| `interval_value` | `SMALLINT UNSIGNED` | NOT NULL, DEFAULT `1` |
| `day_of_month` | `TINYINT UNSIGNED` | NULL (`1–31` for monthly) |
| `start_date` | `DATE` | NOT NULL |
| `end_date` | `DATE` | NULL |
| `next_run_date` | `DATE` | NOT NULL |
| `last_run_at` | `TIMESTAMP` | NULL |
| `note` | `VARCHAR(500)` | NULL |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1` |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Indexes:** `(is_active, next_run_date)`, `(user_id, is_active)`

### 2.11 `notifications` (Entity: `Notification`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `budget_id` | `BIGINT UNSIGNED` | FK -> `budgets.id` ON DELETE CASCADE, NULL |
| `type` | `VARCHAR(64)` | NOT NULL (e.g., `budget_threshold_warning`, `budget_exceeded`) |
| `dedup_key` | `VARCHAR(128)` | NOT NULL (e.g., `budget:12:2026-11:80`) |
| `title` | `VARCHAR(160)` | NOT NULL |
| `message` | `VARCHAR(500)` | NOT NULL |
| `read_at` | `TIMESTAMP` | NULL |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Unique:** `(user_id, dedup_key)`

### 2.12 `audit_events` (Entity: `AuditEvent`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `actor_type` | `ENUM('user','system','scheduler')` | NOT NULL |
| `entity_type` | `VARCHAR(64)` | NOT NULL (`wallet`, `transaction`, `transfer`, `adjustment`, `guest_import`, `export`) |
| `entity_id` | `BIGINT UNSIGNED` | NULL |
| `action` | `VARCHAR(64)` | NOT NULL (`created`, `updated`, `deleted`, `transferred`, `adjusted`, `imported`) |
| `metadata` | `JSON` | NULL (strictly non-secret IDs/amounts/deltas; no raw credentials) |
| `created_at` | `TIMESTAMP` | NOT NULL |
- **Indexes:** `(user_id, created_at)`, `(entity_type, entity_id)`

### 2.13 `guest_import_batches` (Entity: `GuestImportBatch`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `idempotency_key` | `VARCHAR(64)` | NOT NULL |
| `status` | `ENUM('pending','completed','failed')` | NOT NULL |
| `wallets_imported` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `categories_imported` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `transactions_imported` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `transfers_imported` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `error_summary` | `VARCHAR(500)` | NULL |
| `completed_at` | `TIMESTAMP` | NULL |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Unique:** `(user_id, idempotency_key)`

### 2.14 `export_jobs` (Entity: `ExportJob`)
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` ON DELETE CASCADE |
| `format` | `ENUM('csv')` | NOT NULL, DEFAULT `'csv'` |
| `filters` | `JSON` | NULL |
| `status` | `ENUM('pending','completed','failed')` | NOT NULL |
| `file_path` | `VARCHAR(255)` | NULL (private storage disk, never public) |
| `row_count` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `expires_at` | `TIMESTAMP` | NULL |
| `created_at` / `updated_at` | `TIMESTAMP` | |
- **Indexes:** `(user_id, created_at)`, `(expires_at)`
