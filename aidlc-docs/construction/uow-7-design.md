# Bolt Design Specification — UoW-7: Guest Mode (`IndexedDB`), Migration, CSV Export & Account Deletion

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-7` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Integrity Rules

### 1.1 In-Scope Deliverables for `UoW-7`
1. **MySQL Migrations & Models:** `guest_import_batches` and `export_jobs` matching `aidlc-docs/inception/erd-schema.md` (+ conditional MySQL FKs on `transactions.guest_import_batch_id` and `transfers.guest_import_batch_id` when not running on SQLite test driver).
2. **Guest Mode (`IndexedDB`) & Cloud Migration (`GuestMigrationService`):**
   - Browser `IndexedDB` store (`resources/js/Utils/guestLedgerDb.js`) powering `/guest` (`Pages/Guest/Entry.jsx`) with local Cash/Bank/MFS wallets, Bangladesh default categories, quick transactions, transfers, and one-click local JSON/CSV backup.
   - Explicit **"Import Local Guest Data"** page (`/guest-import`) + Dashboard prompt when local `IndexedDB` holds unmigrated guest records.
   - `GuestMigrationService::importBatch(User $user, array $payload)`:
     - Idempotent via unique `(user_id, idempotency_key)` on `guest_import_batches`.
     - Merges matching default categories by normalized `(slug, type)` and creates missing custom categories.
     - Imports guest wallets (preserving opening balances), transactions (`idempotency_key = "guest:{batch_id}:{local_id}"`), and transfers (`idempotency_key = "guest-txf:{batch_id}:{local_id}"`) inside a single `DB::transaction(...)`.
     - Verifies `WalletLedgerService::recomputeBalance()` equals `current_balance` on every imported wallet and writes an `AuditEvent` (`entity_type = 'guest_import'`).
3. **Formula-Safe CSV Export (`CsvExportService` & `ExportJob`):**
   - Generates CSV files stored privately on `Storage::disk('local')` (`exports/{user_id}/...`) with `24h` expiry (`expires_at`).
   - **CSV Formula Injection Neutralization:** Any cell value starting with `=`, `+`, `-`, `@`, `\t`, or `\r` is prefixed with `'` before CSV serialization.
   - `ExportJobPolicy` enforces strict ownership on download and deletion; `/exports` POST route is rate-limited (`throttle:10,1`).
4. **Clean Account Deletion (`AccountDeletionService`):**
   - Deletes private `ExportJob` files from private storage and deletes child records in FK-safe order (`transactions` forceDelete -> `transfers` forceDelete -> `balance_adjustments` -> `recurrence_rules` -> `budgets` -> `notifications` -> `wallets` -> `categories` -> `guest_import_batches` -> `export_jobs` -> `audit_events` -> `settings` -> `user`) inside `DB::transaction(...)` so `ON DELETE RESTRICT` wallet/category constraints never block user deletion.
   - Supports password confirmation for password accounts and explicit `"DELETE"` phrase confirmation for Google OAuth passwordless accounts.

---

## 2. MySQL Migrations

### 2.1 `guest_import_batches`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`), `idempotency_key` (`VARCHAR(64)`)
- `status` (`ENUM('pending','completed','failed')`), `wallets_imported`, `categories_imported`, `transactions_imported`, `transfers_imported` (`INT UNSIGNED`)
- `error_summary` (`VARCHAR(500)` nullable), `completed_at` (`TIMESTAMP` nullable), timestamps
- Unique: `(user_id, idempotency_key)`

### 2.2 `export_jobs`
- `id` (`PK`), `user_id` (`FK -> users.id cascade`), `format` (`ENUM('csv')` default `'csv'`)
- `filters` (`JSON` nullable), `status` (`ENUM('pending','completed','failed')`), `file_path` (`VARCHAR(255)` nullable)
- `row_count` (`INT UNSIGNED` default `0`), `expires_at` (`TIMESTAMP` nullable), timestamps
- Indexes: `(user_id, created_at)`, `(expires_at)`

---

## 3. Policies & Routes (`auth`, `verified`)

- `GET /guest-import` -> `GuestImportController@index`
- `POST /guest-import` -> `GuestImportController@store`
- `GET /exports` -> `ExportController@index`
- `POST /exports` -> `ExportController@store` (`throttle:10,1`)
- `GET /exports/{exportJob}/download` -> `ExportController@download` (`$this->authorize('view', $exportJob)`)
- `DELETE /exports/{exportJob}` -> `ExportController@destroy` (`$this->authorize('delete', $exportJob)`)

---

## 4. Planned Pest Test Cases (Gate 2B Verification)

1. **Guest Migration & Category Merge Test:** Imports guest wallets, merges matching default category slugs, creates custom categories, imports transactions & transfers, and reconciles `WalletLedgerService::recomputeBalance()`.
2. **Idempotent Guest Import Replay Test:** Re-submitting identical `idempotency_key` returns existing `GuestImportBatch` with zero duplicate wallets, transactions, or transfers.
3. **CSV Formula-Injection Neutralization Test:** Notes/names starting with `=`, `+`, `-`, `@`, `\t`, `\r` are escaped with leading `'` in generated CSV output.
4. **Cross-User IDOR Test on Exports:** User B attempting to download or delete User A's `ExportJob` receives `403 Forbidden`.
5. **Account Deletion Cascade Test:** `AccountDeletionService` cleanly removes user + all `RESTRICT`-linked financial rows + stored CSV export files, both for password and Google OAuth passwordless users.
6. **UI & Vite Build Check:** `/guest`, `/guest-import`, `/exports` render cleanly (`200 OK`) and `npm run build` succeeds.
