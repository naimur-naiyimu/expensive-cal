# Bolt Design Specification — UoW-2: Wallets, Opening Balances, Adjustments & Transfers

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-2` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Financial Integrity Rules

### 1.1 In-Scope Deliverables for `UoW-2`
1. **MySQL Migrations & Models:** `wallets`, `transfers`, `balance_adjustments`, and `audit_events` matching `aidlc-docs/inception/erd-schema.md`.
   *(Note: `transfers.guest_import_batch_id` is added as a nullable indexed `BIGINT UNSIGNED` column now; its FK constraint to `guest_import_batches.id` is added in `UoW-7` when that table is created.)*
2. **Domain Services (`App\Domain\Ledger` & `App\Domain\Transactions`):**
   - `AuditLogger`: writes non-secret `AuditEvent` records inside the active DB transaction.
   - `WalletLedgerService`: create/update/archive wallets, compute balance breakdown, and recompute/verify the wallet balance invariant using `App\Support\Money` (BCMath).
   - `BalanceAdjustmentService`: explicit signed reconciliation deltas with `idempotency_key` and `lockForUpdate()`.
   - `TransferService`: atomic wallet-to-wallet transfers (`from_wallet_id` -> `to_wallet_id`), locking wallets in ascending `id` order to prevent deadlocks, enforcing `idempotency_key`, and returning a non-blocking negative-balance warning when `from_wallet` drops below `0.00`.
3. **Authorization & Validation:**
   - `WalletPolicy`, `TransferPolicy`, `BalanceAdjustmentPolicy` enforcing strict ownership (`$user->id === $model->user_id`) on every read/mutate endpoint.
   - `StoreWalletRequest`, `UpdateWalletRequest`, `StoreBalanceAdjustmentRequest`, `StoreTransferRequest`.
4. **Inertia React UI (`resources/js/`):**
   - Wallets index & management page (`/wallets`) with Cash / Bank / MFS (`bKash`, `Nagad`, `Rocket`) wallet cards, live user-recorded balance clarity notice, and balance breakdown (`opening + income - expenses + transfers_in - transfers_out + adjustments`).
   - Create / Edit / Archive Wallet modal/form, Balance Adjustment modal, and Wallet-to-Wallet Transfer modal (with client UUID `idempotency_key` & in-flight submit lock).
   - Updated `/dashboard` cards showing live total owned BDT balance and per-wallet balances.

---

## 2. MySQL Migrations, Columns & Constraints

### 2.1 `wallets`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`), `name` (`VARCHAR(100)`), `type` (`ENUM('cash','bank','mfs')`)
- `opening_balance` (`DECIMAL(15,2)` default `'0.00'`), `current_balance` (`DECIMAL(15,2)` default `'0.00'`)
- `color` (`VARCHAR(20)` nullable), `icon` (`VARCHAR(50)` nullable), `is_archived` (`BOOLEAN` default `false`), timestamps
- Index: `(user_id, is_archived)`

### 2.2 `transfers`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`)
- `from_wallet_id` (`FK -> wallets.id restrict`), `to_wallet_id` (`FK -> wallets.id restrict`)
- `amount` (`DECIMAL(15,2)` > `0.00`), `occurred_at` (`DATETIME`), `note` (`VARCHAR(500)` nullable)
- `idempotency_key` (`VARCHAR(64)`), `guest_import_batch_id` (`BIGINT UNSIGNED` nullable indexed), timestamps + `softDeletes`
- Unique: `(user_id, idempotency_key)`
- Indexes: `(user_id, occurred_at)`, `(from_wallet_id)`, `(to_wallet_id)`

### 2.3 `balance_adjustments`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`), `wallet_id` (`FK -> wallets.id restrict`)
- `signed_amount` (`DECIMAL(15,2)` non-zero), `reason` (`VARCHAR(255)`), `adjusted_at` (`DATETIME`)
- `idempotency_key` (`VARCHAR(64)`), timestamps
- Unique: `(user_id, idempotency_key)`
- Index: `(user_id, wallet_id, adjusted_at)`

### 2.4 `audit_events`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`)
- `actor_type` (`ENUM('user','system','scheduler')` default `'user'`)
- `entity_type` (`VARCHAR(64)`), `entity_id` (`BIGINT UNSIGNED` nullable), `action` (`VARCHAR(64)`)
- `metadata` (`JSON` nullable — strictly non-secret IDs/amounts/deltas)
- `created_at` (`TIMESTAMP`)
- Indexes: `(user_id, created_at)`, `(entity_type, entity_id)`

---

## 3. Domain Service Contracts & Financial Invariants

1. **Wallet Creation:** `current_balance` initializes equal to `opening_balance` inside `DB::transaction`, and writes an `AuditEvent` (`entity_type = 'wallet'`, `action = 'created'`).
2. **Wallet Recompute Invariant (`WalletLedgerService::recomputeBalance`):**
   - Queries `opening_balance` + signed `balance_adjustments` + incoming `transfers` - outgoing `transfers` (+ `income`/`expense` transactions when `transactions` table exists in `UoW-3+`) using `Money::add`/`Money::sub`.
3. **Deadlock-Free Atomic Transfers (`TransferService::createTransfer`):**
   - Rejects `from_wallet_id === to_wallet_id` (`422`), `amount <= 0` (`422`), or archived wallets (`422`).
   - Checks `(user_id, idempotency_key)` first; if already exists, returns existing `Transfer` (`replayed: true`) with zero balance change.
   - Inside `DB::transaction(...)`:
     - Locks `Wallet::whereIn('id', [$minId, $maxId])->orderBy('id')->lockForUpdate()->get()`.
     - Verifies BOTH wallets belong to `$user->id` (defense-in-depth `AuthorizationException` if cross-user).
     - Subtracts `amount` from `fromWallet->current_balance` and adds `amount` to `toWallet->current_balance` via `Money::sub` / `Money::add`.
     - Inserts `Transfer` and `AuditEvent` (`entity_type = 'transfer'`, `action = 'transferred'`).
     - Returns `['transfer' => $transfer, 'replayed' => false, 'negative_balance_warning' => Money::isNegative($fromWallet->current_balance)]`.
4. **Zero Report Inflation:** Neither `opening_balance`, `transfers`, nor `balance_adjustments` count as income or expense.

---

## 4. Policies, Validation & Routes

- **Policies:** `WalletPolicy`, `TransferPolicy`, `BalanceAdjustmentPolicy` (`view`, `update`, `delete` verify `$authUser->id === $model->user_id`).
- **Routes (`auth`, `verified`):**
  - `GET /wallets` -> `WalletController@index`
  - `POST /wallets` -> `WalletController@store`
  - `PATCH /wallets/{wallet}` -> `WalletController@update` (`$this->authorize('update', $wallet)`)
  - `POST /wallets/{wallet}/archive` -> `WalletController@archive` (`$this->authorize('update', $wallet)`)
  - `POST /wallets/{wallet}/adjustments` -> `BalanceAdjustmentController@store` (`$this->authorize('update', $wallet)`)
  - `POST /transfers` -> `TransferController@store` (verifies ownership of both wallets)
  - `DELETE /transfers/{transfer}` -> `TransferController@destroy` (`$this->authorize('delete', $transfer)`, reverses balances atomically inside `DB::transaction`)

---

## 5. Planned Pest Test Cases (Gate 2B Verification)

1. **Wallet & Opening Balance Test:** Creating cash/bank/MFS wallets initializes `current_balance === opening_balance` and records `AuditEvent`.
2. **Wallet Balance Equation & Adjustment Test:** Multi-step opening balance + positive/negative `BalanceAdjustment` + incoming/outgoing `Transfer` matches `WalletLedgerService::recomputeBalance()` to exact `DECIMAL(15,2)`.
3. **Atomic Transfer & Negative Balance Warning Test:** `BDT 3,000` transfer from Bank (`10,000`) to Cash (`0`) yields Bank `7,000`, Cash `3,000`, total owned `10,000` (zero net change); overdraft transfer succeeds with `negative_balance_warning = true`.
4. **Transfer Reversal (Soft Delete) Test:** Deleting a transfer atomically restores `from_wallet` and `to_wallet` balances and logs `AuditEvent`.
5. **Idempotency Replay Test:** Re-submitting identical `idempotency_key` on `POST /transfers` and `POST /wallets/{wallet}/adjustments` creates zero duplicate rows and alters balances only once.
6. **Cross-User IDOR Authorization Test:** User B cannot view, update, archive, adjust, or transfer using User A's wallet (`403 Forbidden`), nor delete User A's transfer (`403`).
7. **Navigation & Vite Build Check:** `/wallets` and `/dashboard` render cleanly and `npm run build` succeeds.
