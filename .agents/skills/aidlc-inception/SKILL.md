---
name: aidlc-inception
description: >-
  Use this skill to execute AI-DLC Phase 1 (Inception / Mob Elaboration) for the
  Personal Finance Management Platform. Generates SRS, DDD domain model, MySQL ERD,
  and Units of Work from the project proposal, then stops for Human Gate 1 approval.
---

# AI-DLC Phase 1: Inception Workflow (`/aidlc-inception`)

Execute **Mob Elaboration** to convert `Naimur_Personal_Finance_Management_Project_Proposal.md` into build-ready specifications without writing application code yet.

## Roles Activated
- Read and follow `.agents/roles/product-analyst.md`
- Read and follow `.agents/roles/domain-architect.md`

## Steps

1. **Load Context**:
   - Read `AGENTS.md`, `aidlc-docs/aidlc-state.md`, and `Naimur_Personal_Finance_Management_Project_Proposal.md`.
2. **Surface & Resolve Ambiguities**:
   - Check for unclear business rules before generating specs (e.g., BDT decimal vs whole-taka display, budget rollover cap/reset behavior, recurring rule catch-up after missed cron days, guest-to-account duplicate conflict strategy).
   - Use `ask_question` if any critical product decision is unresolved.
3. **Generate Inception Artifacts** under `aidlc-docs/inception/`:
   - `requirements-srs.md`: Functional & non-functional requirements, user stories, acceptance criteria, and explicit v1 exclusions.
   - `domain-model.md`: Bounded contexts (`Identity & Guest`, `Wallets & Ledger`, `Transactions & Transfers`, `Budgets & Recurring`, `Reporting & Export`), financial invariants, and Laravel Domain Service boundaries.
   - `erd-schema.md`: MySQL 8/MariaDB physical schema for all 14 entities (`User`, `Settings`, `Wallet`, `Category`, `Transaction`, `Transfer`, `BalanceAdjustment`, `Budget`, `BudgetRule`, `RecurrenceRule`, `Notification`, `AuditEvent`, `GuestImportBatch`, `ExportJob`) using `DECIMAL(15,2)`, foreign keys, and indexes.
   - `units-of-work.md`: Break MVP into 7 ordered Units of Work (`UoW-1` to `UoW-7`) sized for 10–20 hrs/week Bolt execution.
4. **Update State & Stop at Gate 1**:
   - Update `aidlc-docs/aidlc-state.md` to mark Inception artifacts complete and `Gate 1` pending.
   - Present a concise summary of the 4 artifacts and ask the human founder to run `/aidlc-gate-review` (or explicitly approve Gate 1) before any Construction begins.

## Validation
- Confirm all 4 files exist in `aidlc-docs/inception/`.
- Verify zero Laravel code or database migrations were created before Gate 1 approval.
