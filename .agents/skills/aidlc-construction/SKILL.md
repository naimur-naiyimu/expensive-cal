---
name: aidlc-construction
description: >-
  Use this skill to execute AI-DLC Phase 2 (Construction) in Bolt cycles for a
  Unit of Work (UoW-1 through UoW-7). Enforces Gate 2A (Design Approval) before
  coding and Gate 2B (QA & Acceptance Approval) before closing the Bolt.
---

# AI-DLC Phase 2: Construction Bolt Workflow (`/aidlc-construction`)

Build one approved **Unit of Work (UoW)** at a time using disciplined AI-DLC **Bolt** cycles with mandatory human checkpoints.

## Roles Activated
- Design: `.agents/roles/domain-architect.md`
- Build: `.agents/roles/laravel-builder.md`
- Verify: `.agents/roles/qa-ledger-verifier.md`

## Pre-Check
1. Read `aidlc-docs/aidlc-state.md` and `aidlc-docs/audit.md`.
2. **Hard Stop**: Verify `Gate 1` is marked `APPROVED` in `aidlc-docs/audit.md`. If not, stop and direct the user to complete `/aidlc-inception` and Gate 1 first.

## Bolt Execution Steps

### Stage A — Bolt Design & Gate 2A
1. Identify the next pending Unit of Work from `aidlc-docs/inception/units-of-work.md` (or the UoW requested by the user).
2. Create `aidlc-docs/construction/uow-<n>-design.md` detailing:
   - MySQL migrations, Eloquent models, relationships, and indexes
   - Domain Service methods, `DB::transaction` / `lockForUpdate()` boundaries, and idempotency keys
   - Laravel Policies (object-level authorization) and FormRequest validation rules
   - Inertia/React pages/components and routes
   - Exact test cases to be verified
3. **STOP for Gate 2A**: Present the Bolt Design summary to the founder and wait for explicit approval via `/aidlc-gate-review` before writing code.

### Stage B — Bolt Build & Verification
4. After Gate 2A is logged as `APPROVED` in `aidlc-docs/audit.md`:
   - Apply `/laravel-financial-ledger` for backend ledger, wallet, transaction, budget, and recurring code.
   - Apply `/laravel-inertia-ui` for responsive Blade/Inertia React screens and `IndexedDB` guest features.
   - Apply `/ledger-qa-security` to write and run Pest/PHPUnit invariant + authorization tests and E2E browser checks.
5. Run verification commands:
   - `php artisan migrate --pretend` (or `php artisan test`)
   - `npm run build` (verify frontend compiles cleanly)
6. Write `aidlc-docs/construction/uow-<n>-verify.md` with exact observed test counts and outputs.

### Stage C — Gate 2B Acceptance
7. Update `aidlc-docs/aidlc-state.md` and present `uow-<n>-verify.md` to the founder for **Gate 2B** sign-off via `/aidlc-gate-review`.
