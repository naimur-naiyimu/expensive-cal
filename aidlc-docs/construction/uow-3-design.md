# Bolt Design Specification — UoW-3: Categories & Transactions

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-3` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Financial Integrity Rules

### 1.1 In-Scope Deliverables for `UoW-3`
1. **MySQL Migrations & Models:** `categories` and `transactions` matching `aidlc-docs/inception/erd-schema.md`.
   *(Note: `transactions.recurrence_rule_id` and `transactions.guest_import_batch_id` are created as nullable indexed `BIGINT UNSIGNED` columns now; their FK constraints are added in `UoW-5` and `UoW-7` when those tables are created.)*
2. **Bangladesh Default Category Seeding (`CategoryService`):**
   - Automatically provisions sensible Bangladesh income & expense categories (`Food & Dining`, `Groceries / Bazar`, `Transport`, `Mobile & Internet`, `Utilities`, `Rent & Housing`, `Health`, `Shopping`, `Salary`, `Freelance`, `Business`, `Gift`, etc.) idempotently per user.
3. **Atomic Transaction Domain Service (`TransactionService`):**
   - Create, edit (including cross-wallet and `income <-> expense` changes), and soft-delete transactions inside `DB::transaction(...)` with `lockForUpdate()` on affected wallet(s) ordered by ascending `id`.
   - Enforces `(user_id, idempotency_key)` uniqueness so retries or double-clicks never double-post.
   - Enforces category-type matching (`$category->type === $transaction->type`) and non-archived status on active creation.
   - Emits `AuditEvent` inside every mutating DB transaction and returns `negative_balance_warning` without blocking `<= 15s` quick entry.
   - **Zero Report Inflation:** `transactions` remains strictly separate from `wallets.opening_balance`, `transfers`, and `balance_adjustments`.
4. **Authorization & Validation:**
   - `CategoryPolicy` and `TransactionPolicy` (`$authUser->id === $model->user_id`).
   - `StoreCategoryRequest`, `UpdateCategoryRequest`, `StoreTransactionRequest`, `UpdateTransactionRequest`.
5. **Inertia React UI (`resources/js/`):**
   - **Global `QuickAddTransactionModal.jsx`** wired to the persistent **"+ Add Transaction"** CTA in `AppShellLayout.jsx` (Quick Mode default: Amount, Expense/Income, Category chips, Wallet selector, Save with UUID `idempotency_key`; Detailed Mode toggle for date/time and notes).
   - **`Pages/Transactions/Index.jsx`** (`/transactions`): Paginated list, keyword search on notes, filters (date range, wallet, category, type), edit modal, and soft-delete.
   - **`Pages/Categories/Index.jsx`** (`/categories`): Manage default/custom income & expense categories + archive/restore.
   - Updated **`DashboardController` & `Pages/Dashboard.jsx`** showing current-month recorded income/expense totals (strictly from `transactions`) and recent transactions.

---

## 2. MySQL Migrations, Columns & Constraints

### 2.1 `categories`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`)
- `name` (`VARCHAR(80)`), `slug` (`VARCHAR(100)`), `type` (`ENUM('income','expense')`)
- `color` (`VARCHAR(20)` nullable), `icon` (`VARCHAR(50)` nullable)
- `is_default` (`BOOLEAN` default `false`), `is_archived` (`BOOLEAN` default `false`), timestamps
- Unique: `(user_id, type, slug)`

### 2.2 `transactions`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`)
- `wallet_id` (`FK -> wallets.id restrict`), `category_id` (`FK -> categories.id restrict`)
- `recurrence_rule_id` (`BIGINT UNSIGNED` nullable), `guest_import_batch_id` (`BIGINT UNSIGNED` nullable indexed)
- `type` (`ENUM('income','expense')`), `amount` (`DECIMAL(15,2)` > `0.00`)
- `occurred_at` (`DATETIME`), `occurrence_date` (`DATE` nullable), `note` (`VARCHAR(500)` nullable)
- `idempotency_key` (`VARCHAR(64)`), timestamps + `softDeletes`
- Unique: `(user_id, idempotency_key)`
- Unique: `(recurrence_rule_id, occurrence_date)`
- Indexes: `(user_id, occurred_at)`, `(user_id, wallet_id, occurred_at)`, `(user_id, category_id, occurred_at)`

---

## 3. Policies, Validation & Routes

- **Policies:** `CategoryPolicy`, `TransactionPolicy` (`view`, `update`, `delete`).
- **Routes (`auth`, `verified`):**
  - `GET /transactions` -> `TransactionController@index`
  - `POST /transactions` -> `TransactionController@store`
  - `PATCH /transactions/{transaction}` -> `TransactionController@update`
  - `DELETE /transactions/{transaction}` -> `TransactionController@destroy`
  - `GET /categories` -> `CategoryController@index`
  - `POST /categories` -> `CategoryController@store`
  - `PATCH /categories/{category}` -> `CategoryController@update`
  - `POST /categories/{category}/archive` -> `CategoryController@archive`
- **Shared Inertia Props (`HandleInertiaRequests`):** Share active `wallets` (`id, name, type, current_balance`) and active `categories` (`id, name, type, color`) for authenticated users so the global **"+ Add Transaction"** modal works from any page in `< 15` seconds with zero extra fetch delay.

---

## 4. Planned Pest Test Cases (Gate 2B Verification)

1. **Default Category Seeding & Custom Category Test:** Seeding creates Bangladesh default income/expense categories idempotently; custom categories enforce unique `(user_id, type, slug)` and support archival.
2. **Transaction Creation & Balance Equation Test:** Recording income and expenses updates `wallets.current_balance` atomically and matches `WalletLedgerService::recomputeBalance()` (including `negative_balance_warning` on overdraft).
3. **Zero Report Inflation Test (Proposal Section 7 Example):** Opening balance `BDT 10,000` + transfer `BDT 3,000` (Bank -> Cash) + expense `BDT 500` reports `500.00` total expense (NOT `3,500.00`) and `9,500.00` total owned funds.
4. **Transaction Update & Soft-Delete Reconciliation Test:** Editing amount, changing wallet, flipping `expense <-> income`, and soft-deleting a transaction accurately reconcile all affected wallet balances.
5. **Idempotency Replay Test:** Repeating `POST /transactions` with the same `idempotency_key` creates 1 row and applies the wallet delta once.
6. **Validation & Cross-User IDOR Test:** Type mismatch (`expense` with `income` category) fails (`422`); User B cannot create a transaction using User A's wallet or category (`403`) nor view/update/delete User A's transactions or categories (`403`).
7. **Search/Filter & Build Check:** `/transactions`, `/categories`, `/dashboard` render cleanly with search/type/wallet/category filters, and `npm run build` succeeds.
