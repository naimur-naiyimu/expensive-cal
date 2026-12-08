---
name: ledger-qa-security
description: >-
  Use this skill when writing or running Pest/PHPUnit tests, financial invariant
  checks, cross-user IDOR authorization tests, E2E browser tests, or security
  audits for the Laravel + MySQL Personal Finance Management Platform.
---

# Ledger QA & Security Verification (`/ledger-qa-security`)

Verify financial accuracy, authorization isolation, and end-to-end reliability before every AI-DLC Gate 2B and Gate 3 review.

## Roles Activated
- Read `.agents/roles/qa-ledger-verifier.md`
- Read `.agents/roles/security-ops-governor.md`

## Verification Checklist & Test Matrix

1. **Financial Invariant Tests (Must Pass 100%)**:
   - Wallet balance equals `opening_balance + income - expenses + incoming_transfers - outgoing_transfers + adjustments` across multi-step sequences.
   - Opening balance of `BDT 10,000` + transfer of `BDT 3,000` (Bank -> Cash) + expense of `BDT 500` reports `BDT 500` total expense (NOT `BDT 3,500`) and `BDT 9,500` net owned funds.
   - Editing or soft-deleting a transaction or transfer reconciles wallet balance accurately.
2. **Idempotency & Concurrency Tests**:
   - Replaying the exact `POST /transactions`, `POST /transfers`, or `POST /guest-import` payload with the same `idempotency_key` returns the original result without creating duplicate rows or altering balances twice.
   - Re-running the recurring schedule command for the same `occurrence_date` creates zero duplicates.
3. **Cross-User Authorization (IDOR) Tests**:
   - Authenticated User B attempting `GET/PATCH/DELETE` on User A's wallets, transactions, transfers, adjustments, budgets, recurrence rules, or CSV exports MUST receive `403 Forbidden` (or `404` scoped query).
   - User B attempting a transfer from User A's wallet to User B's wallet MUST be rejected.
4. **Budget & CSV Edge-Case Tests**:
   - Weekly/monthly period boundaries, rollover carry-forward math, and threshold alerts (80% / 100%) calculate accurately.
   - CSV export escapes cells beginning with `=`, `+`, `-`, `@`, `\t`, or `\r`.
5. **Run Commands**:
   - Backend suite: `php artisan test`
   - Type/build check: `npm run build`
   - Browser E2E (when configured): `php artisan dusk` or `npx playwright test`
6. **Report Rule**:
   - Record exact command outputs, pass/fail counts, and any uncovered paths in `aidlc-docs/construction/uow-<n>-verify.md`. Never claim a test passed without running it after the final edit.
