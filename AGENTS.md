# Personal Finance Management Platform — AI-DLC Workspace Rules

This workspace follows the **AI-Driven Development Lifecycle (AI-DLC)** with **Human Approval Gates** for Naimur Rahman's Personal Finance Management Platform (Bangladesh first market, `BDT` currency, solo founder 10–20 hrs/week, 15–30 pilot users).

## 1. Confirmed Technology Stack

> [!NOTE]
> The source proposal (`Naimur_Personal_Finance_Management_Project_Proposal.md`) contains a legacy mention of Next.js/Django/PostgreSQL/Pytest in Sections 1, 8 (Quality), and 13. The **confirmed active stack** for implementation is:

- **Backend**: Laravel (Modular Monolith with Domain Services, Policies, FormRequests, Eloquent ORM)
- **Frontend**: Laravel Blade / Inertia.js + React (Responsive Web, Light/Dark Themes)
- **Database**: MySQL (XAMPP local development; ACID transactions, foreign keys, `DECIMAL(15,2)` / integer minor units)
- **Guest Mode**: Browser `IndexedDB` local storage with explicit, idempotent guest-to-account migration
- **Testing & Quality**: Pest / PHPUnit (financial invariants, authorization, API/controller tests) + Laravel Dusk / Playwright (browser E2E)

---

## 2. Mandatory AI-DLC Methodology

All work in this repository MUST follow the three-phase **AI-DLC** cycle:

1. **Phase 1 — Inception** (`/aidlc-inception`):
   - AI analyzes the proposal, surfaces ambiguities, produces SRS, Domain Model, MySQL ERD, and breaks scope into **Units of Work (UoW)**.
   - **GATE 1 (Human Approval Required)**: No database migrations or feature code may be written until Gate 1 is approved in `aidlc-docs/audit.md`.
2. **Phase 2 — Construction** (`/aidlc-construction`):
   - Work executes in short **Bolt cycles** (1–4 hours each for solo-founder cadence), one Unit of Work at a time.
   - Each Bolt follows: `Propose Bolt Design -> [GATE 2A: Human Design Approval] -> Implement + Write Tests -> Verify Invariants -> [GATE 2B: Human Acceptance Approval]`.
3. **Phase 3 — Operations** (`/aidlc-operations`):
   - Security hardening, cross-user authorization audit, MySQL backup/restore drill, staging verification, and pilot metrics instrumentation.
   - **GATE 3 (Human Approval Required)**: Invite-only pilot launch sign-off.

### Governance Rules
- **AI Proposes, Human Decides**: Never skip or auto-approve an AI-DLC gate. Present the gate checklist to the user and wait for explicit approval.
- **Persistent State**: Always read and update `aidlc-docs/aidlc-state.md` (current phase, active UoW/Bolt, blockers) and append every decision/gate approval to `aidlc-docs/audit.md`.
- **MVP Scope Discipline**: Reject or defer out-of-scope features (live bKash/Nagad/bank sync, investments, shared family wallets, debt/savings modules, AI coaching, native mobile apps) unless explicitly approved as a post-pilot change.

---

## 3. Non-Negotiable Financial & Security Invariants

1. **Exact Arithmetic**: Store all monetary amounts in `DECIMAL(15,2)` (or integer minor units `BIGINT` paisa). Never use `float` or `double` for money.
2. **Wallet Balance Equation**:
   `balance = opening_balance + sum(income) - sum(expenses) + sum(incoming_transfers) - sum(outgoing_transfers) + sum(signed_adjustments)`
3. **No Report Inflation**: Opening balances, wallet-to-wallet transfers, and balance adjustments MUST NOT be counted as income or expenses.
4. **Atomic & Idempotent Mutations**: Wrap every balance-affecting operation in `DB::transaction(...)` with row locking (`lockForUpdate()`) where applicable, require an idempotency key on create/import/recurrence endpoints, and write an `AuditEvent` record.
5. **Object-Level Authorization**: Every wallet, category, transaction, transfer, adjustment, budget, recurrence rule, and export MUST enforce ownership via Laravel `Policy` checks (`$this->authorize(...)`). Never trust client-supplied `user_id` or `wallet_id` without ownership verification.
6. **CSV Export Safety**: Neutralize spreadsheet formula injection (`=`, `+`, `-`, `@` prefixes) on user-entered fields during CSV export.

---

## 4. Specialized AI-DLC Roles & Skills

When executing tasks, adopt or delegate to the specialized roles in `.agents/roles/`:
- `product-analyst` — Inception requirements, user stories, Bangladesh BDT/MFS edge cases, pilot KPIs
- `domain-architect` — DDD bounded contexts, MySQL ERD, financial invariants, Laravel architecture
- `laravel-builder` — Migrations, Domain Services, Controllers, Policies, Inertia/React UI
- `qa-ledger-verifier` — Pest/PHPUnit invariant tests, idempotency, concurrency, E2E verification
- `security-ops-governor` — Auth/IDOR audit, privacy/deletion, XAMPP & production ops, backup drills

Invoke project skills via slash commands or automatic discovery:
- `/aidlc-inception`, `/aidlc-construction`, `/aidlc-operations`, `/aidlc-gate-review`
- `/laravel-financial-ledger`, `/laravel-inertia-ui`, `/ledger-qa-security`
