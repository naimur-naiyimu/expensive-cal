# AI-DLC Workflow, Roles, Skills & Step-by-Step Command Guide

**Project:** Personal Finance Management Platform (Bangladesh / `BDT` MVP)
**Founder / Governor:** Naimur Rahman (`10–20 hrs/week` solo cadence, `15–30` pilot users)
**Confirmed Stack:** Laravel (Backend + Blade/Inertia.js + React) + MySQL (XAMPP)
**Methodology:** Standard **AI-DLC (AI-Driven Development Lifecycle)** with mandatory **Human Approval Gates**

---

## 1. What Was Added to Your Workspace

Your workspace now contains a complete AI-DLC customization layer so Antigravity operates as a structured engineering team while **you remain the human governor** at every gate:

| Component                             | Path                                                      | Purpose                                                                                                                                   |
| :------------------------------------ | :-------------------------------------------------------- | :---------------------------------------------------------------------------------------------------------------------------------------- |
| **Root Governance Rules**       | [`AGENTS.md`](AGENTS.md)                                 | Always-active project rules: confirmed Laravel + MySQL stack, AI-DLC gate enforcement, and non-negotiable financial integrity invariants. |
| **State Tracker**               | [`aidlc-docs/aidlc-state.md`](aidlc-docs/aidlc-state.md) | Live checklist tracking current AI-DLC phase, active Unit of Work (UoW), active Bolt, and pending gate.                                   |
| **Audit Log**                   | [`aidlc-docs/audit.md`](aidlc-docs/audit.md)             | Permanent chronological log of all architectural decisions and Human Gate approvals.                                                      |
| **Roles (5)**                   | `.agents/roles/*.md`                                    | Specialized AI-DLC personas covering Inception, Architecture, Laravel Construction, Ledger QA, and Security/Ops.                          |
| **Skills / Slash Commands (7)** | `.agents/skills/*/SKILL.md`                             | Reusable AI-DLC workflows and technical runbooks—each folder automatically works as a `/slash-command` in Antigravity chat.            |

---

## 2. How Standard AI-DLC Works Here

Unlike ad-hoc "prompt and code" workflows, **AI-DLC** reverses traditional toil:

1. **AI Proposes**: AI reads your proposal/state, surfaces ambiguities, and generates specs, designs, code, and verification evidence.
2. **Human Governs (Gates)**: Nothing moves forward until **you** explicitly approve the gate (`Gate 1`, `Gate 2A`, `Gate 2B`, `Gate 3`).
3. **Bolt Cycles**: Instead of 2–4 week sprints, Construction runs in short **Bolts** (1–4 hour focused slices) mapped to **Units of Work (`UoW-1` to `UoW-7`)**.

```mermaid
flowchart TD
    P0["Project Proposal + AGENTS.md"] --> I1["Phase 1: Inception (/aidlc-inception)"]
    I1 --> G1{"Gate 1: Human Inception Sign-Off (/aidlc-gate-review)"}
    G1 -- "Changes Requested" --> I1
    G1 -- "APPROVED" --> C1["Phase 2: Construction Bolt (/aidlc-construction)"]
    C1 --> G2A{"Gate 2A: Human Bolt Design Sign-Off (/aidlc-gate-review)"}
    G2A -- "Changes Requested" --> C1
    G2A -- "APPROVED" --> C2["Implement Laravel + Inertia React + Pest Tests"]
    C2 --> G2B{"Gate 2B: Human Bolt Acceptance (/aidlc-gate-review)"}
    G2B -- "Defects Found" --> C2
    G2B -- "Next UoW" --> C1
    G2B -- "All UoWs Done" --> O1["Phase 3: Operations (/aidlc-operations)"]
    O1 --> G3{"Gate 3: Human Pilot Launch Sign-Off (/aidlc-gate-review)"}
    G3 -- "APPROVED" --> LIVE["Invite-Only Pilot (15-30 Users)"]
```

---

## 3. Roles Reference (`.agents/roles/`)

| Role ID                   | File                                                                                | AI-DLC Phase            | Responsibility                                                                                                         |
| :------------------------ | :---------------------------------------------------------------------------------- | :---------------------- | :--------------------------------------------------------------------------------------------------------------------- |
| `product-analyst`       | [`.agents/roles/product-analyst.md`](.agents/roles/product-analyst.md)             | Inception & Pilot       | Converts the proposal into SRS user stories, resolves ambiguities, guards MVP exclusions, slices `UoW-1`–`UoW-7`. |
| `domain-architect`      | [`.agents/roles/domain-architect.md`](.agents/roles/domain-architect.md)           | Inception & Bolt Design | Designs DDD bounded contexts, 14-entity MySQL ERD (`DECIMAL(15,2)`), idempotency contracts, and Bolt designs.        |
| `laravel-builder`       | [`.agents/roles/laravel-builder.md`](.agents/roles/laravel-builder.md)             | Construction            | Writes Laravel migrations, Models, Domain Services, Policies, FormRequests, Controllers, and Inertia React UI.         |
| `qa-ledger-verifier`    | [`.agents/roles/qa-ledger-verifier.md`](.agents/roles/qa-ledger-verifier.md)       | Construction            | Writes/runs Pest/PHPUnit financial invariant tests, IDOR auth tests, idempotency tests, and browser E2E checks.        |
| `security-ops-governor` | [`.agents/roles/security-ops-governor.md`](.agents/roles/security-ops-governor.md) | Operations              | Runs security/privacy audits, `mysqldump` backup/restore drills, scheduler setup, and pilot readiness checks.        |

> **Tip:** You can mention a role explicitly in Antigravity chat using `@.agents/roles/domain-architect.md` or let the `/aidlc-*` workflow skills load the right roles automatically.

---

## 4. Antigravity Skills & Slash Commands Reference

### Workspace AI-DLC & Technical Slash Commands (Created for You)

| Slash Command                 | Skill Path                                                                                              | When to Run                                                                                                                        |
| :---------------------------- | :------------------------------------------------------------------------------------------------------ | :--------------------------------------------------------------------------------------------------------------------------------- |
| `/aidlc-inception`          | [`.agents/skills/aidlc-inception/SKILL.md`](.agents/skills/aidlc-inception/SKILL.md)                   | **Start here.** Generates SRS, DDD Domain Model, MySQL ERD, and Units of Work from your proposal.                            |
| `/aidlc-construction`       | [`.agents/skills/aidlc-construction/SKILL.md`](.agents/skills/aidlc-construction/SKILL.md)             | Runs one Bolt cycle (`Design -> Gate 2A -> Build + Test -> Gate 2B`) for a Unit of Work.                                         |
| `/aidlc-operations`         | [`.agents/skills/aidlc-operations/SKILL.md`](.agents/skills/aidlc-operations/SKILL.md)                 | Runs security/IDOR audit, MySQL backup/restore drill, and pilot launch checklist before Gate 3.                                    |
| `/aidlc-gate-review`        | [`.agents/skills/aidlc-gate-review/SKILL.md`](.agents/skills/aidlc-gate-review/SKILL.md)               | Reviews the active gate checklist, records your `APPROVED` / `CHANGES_REQUESTED` decision in `audit.md`, and advances state. |
| `/laravel-financial-ledger` | [`.agents/skills/laravel-financial-ledger/SKILL.md`](.agents/skills/laravel-financial-ledger/SKILL.md) | Enforces `DECIMAL(15,2)`/BCMath, `DB::transaction`, `lockForUpdate()`, idempotency keys, and `AuditEvent` rules.           |
| `/laravel-inertia-ui`       | [`.agents/skills/laravel-inertia-ui/SKILL.md`](.agents/skills/laravel-inertia-ui/SKILL.md)             | Enforces `৳` BDT formatting, <=15s quick-add flow, light/dark themes, and `IndexedDB` guest mode UX.                          |
| `/ledger-qa-security`       | [`.agents/skills/ledger-qa-security/SKILL.md`](.agents/skills/ledger-qa-security/SKILL.md)             | Runs Pest/PHPUnit financial invariant tests, IDOR authorization checks, CSV injection checks, and E2E tests.                       |

### Useful Built-in Antigravity Slash Commands

| Command       | Purpose in This Project                                                                                |
| :------------ | :----------------------------------------------------------------------------------------------------- |
| `/grill-me` | Have the AI interview you on ambiguous financial/UX edge cases during Inception before locking Gate 1. |
| `/plan`     | Inspect or refine a multi-step implementation plan before touching files.                              |
| `/boost`    | Use deeper analysis and multi-perspective verification on complex ledger/budget math.                  |
| `/teamwork` | Coordinate multiple specialized agents in parallel (e.g., Builder + QA Verifier on a larger Bolt).     |
| `/compact`  | Summarize and free up context window between Bolts.                                                    |
| `/learn`    | Persist any new project-specific preference or fix you teach the agent across future sessions.         |

---

## 5. Step-by-Step Execution Playbook & Commands

Follow these steps in order from Day 0 to your 15–30 user pilot launch.

---

### Step 0: Local Environment & XAMPP Prerequisites (Terminal)

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open PowerShell in `C:\xampp\htdocs\Naimur Rahman` and verify PHP, Composer, Node.js, and MySQL CLI are available:

```powershell
cd "C:\xampp\htdocs\Naimur Rahman"
php -v
composer -V
node -v
npm -v
mysql --version
```

3. Create the local MySQL databases (one for development, one isolated database for automated tests):

```powershell
mysql -u root -e "CREATE DATABASE IF NOT EXISTS pfm_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS pfm_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

*(If your XAMPP MySQL `root` user has a password, add `-p` to the `mysql` commands.)*

---

### Step 1: AI-DLC Phase 1 — Inception (Before Writing Any Code)

**Goal:** Turn `Naimur_Personal_Finance_Management_Project_Proposal.md` into approved SRS, Domain Model, MySQL ERD, and `UoW-1`–`UoW-7`.

1. **Run Inception in Antigravity chat:**

   ```text
   /aidlc-inception
   ```

   *(Optional)* If you want an interactive deep-dive on edge cases (like BDT decimal formatting, budget rollover math, or guest merge rules), run:
   ```text
   /grill-me on the financial rules and edge cases in Naimur_Personal_Finance_Management_Project_Proposal.md
   ```
2. **Inspect the generated Inception files:**

   - `aidlc-docs/inception/requirements-srs.md`
   - `aidlc-docs/inception/domain-model.md`
   - `aidlc-docs/inception/erd-schema.md`
   - `aidlc-docs/inception/units-of-work.md`
3. **Clear Gate 1 (Human Approval):**

   ```text
   /aidlc-gate-review
   ```

   Confirm `APPROVED` for **Gate 1**. Nothing in Construction starts until `Gate 1` is logged as `APPROVED` in `aidlc-docs/audit.md`.

---

### Step 2: AI-DLC Phase 2 — Construction (Bolt-by-Bolt)

Each Unit of Work (`UoW-1` to `UoW-7`) follows the **exact same 4-step Bolt loop**:

1. **Start Bolt & Request Design:** `/aidlc-construction` (specify the UoW, e.g. `/aidlc-construction UoW-1`)
2. **Approve Bolt Design (Gate 2A):** `/aidlc-gate-review` -> approve `uow-<n>-design.md`
3. **Build + Verify:** Agent implements with `/laravel-financial-ledger` + `/laravel-inertia-ui` and verifies with `/ledger-qa-security`
4. **Accept Bolt (Gate 2B):** `/aidlc-gate-review` -> approve `uow-<n>-verify.md`

Below are the exact **Units of Work** and the **Laravel / MySQL / NPM commands** you will run across Construction:

#### Bolt 1 (`UoW-1`): Foundation, Auth (Email + Google OAuth) & App Shell

- **Antigravity command:**

  ```text
  /aidlc-construction Start UoW-1: Laravel + Inertia React + MySQL foundation, auth, Google OAuth, and app shell
  ```
- **Gate 2A approval:** `/aidlc-gate-review`
- **Terminal commands (executed during UoW-1 build — example scaffold into a `src/` or project root as agreed in Gate 2A):**

  ```powershell
  # Create Laravel project (example in temp folder or app directory per Gate 2A design)
  composer create-project laravel/laravel app
  cd app

  # Install Inertia + React + Breeze/Auth + Socialite (Google OAuth) + Pest
  composer require inertiajs/inertia-laravel laravel/socialite
  composer require --dev laravel/breeze pestphp/pest pestphp/pest-plugin-laravel
  php artisan breeze:install react --pest

  # Configure .env for XAMPP MySQL (pfm_dev) and phpunit.xml for pfm_test
  php artisan key:generate
  php artisan migrate

  # Install frontend packages & build
  npm install
  npm run build
  ```
- **Run local dev servers (two terminals) to preview:**

  ```powershell
  php artisan serve
  ```

  ```powershell
  npm run dev
  ```
- **Verify & Gate 2B:**

  ```powershell
  php artisan test
  ```

  Then in chat:
  ```text
  /aidlc-gate-review
  ```

#### Bolt 2 (`UoW-2`): Wallets, Opening Balances, Adjustments & Transfers

- **Antigravity command:**
  ```text
  /aidlc-construction Start UoW-2: Wallets (cash, bank, MFS), opening balance, balance adjustments, and atomic wallet transfers
  ```
- **Skills applied:** `/laravel-financial-ledger`, `/laravel-inertia-ui`, `/ledger-qa-security`
- **Gate 2A -> Implement -> Test -> Gate 2B:**
  ```powershell
  php artisan migrate
  php artisan test --filter=Wallet
  php artisan test --filter=Transfer
  ```

  Then run `/aidlc-gate-review`.

#### Bolt 3 (`UoW-3`): Categories & Transactions (Quick <=15s & Detailed Entry)

- **Antigravity command:**
  ```text
  /aidlc-construction Start UoW-3: Income/expense categories and quick + detailed transactions with idempotency and search/filtering
  ```
- **Verify:**
  ```powershell
  php artisan migrate
  php artisan test --filter=Transaction
  npm run build
  ```

  Then run `/aidlc-gate-review`.

#### Bolt 4 (`UoW-4`): Budgets (Weekly/Monthly, Rollover & Threshold Warnings)

- **Antigravity command:**
  ```text
  /aidlc-construction Start UoW-4: Overall and category budgets, weekly/monthly periods, rollover rules, and threshold warnings
  ```
- **Verify:**
  ```powershell
  php artisan migrate
  php artisan test --filter=Budget
  ```

  Then run `/aidlc-gate-review`.

#### Bolt 5 (`UoW-5`): Recurring Income & Expense Schedules

- **Antigravity command:**
  ```text
  /aidlc-construction Start UoW-5: Recurring rules and duplicate-safe scheduled transaction generation
  ```
- **Verify & test scheduler locally:**
  ```powershell
  php artisan migrate
  php artisan test --filter=Recurrence
  php artisan schedule:list
  php artisan schedule:run
  ```

  Then run `/aidlc-gate-review`.

#### Bolt 6 (`UoW-6`): Dashboard, Reports & Period Comparisons

- **Antigravity command:**
  ```text
  /aidlc-construction Start UoW-6: Overview-first dashboard, category breakdowns, budget utilization, and period comparison charts
  ```
- **Verify:**
  ```powershell
  php artisan test --filter=Dashboard
  npm run build
  ```

  Then run `/aidlc-gate-review`.

#### Bolt 7 (`UoW-7`): Local Guest Mode (`IndexedDB`), Migration, CSV Export & Account Deletion

- **Antigravity command:**
  ```text
  /aidlc-construction Start UoW-7: IndexedDB guest mode, idempotent guest-to-account migration, safe CSV export, and account deletion
  ```
- **Verify:**
  ```powershell
  php artisan migrate
  php artisan test --filter=GuestImport
  php artisan test --filter=Export
  php artisan test
  npm run build
  ```

  Then run `/aidlc-gate-review`.

> **Tip between Bolts:** Run `/compact` in Antigravity chat after closing a Bolt so your next Bolt starts with a clean, focused context window while preserving `aidlc-docs/aidlc-state.md`.

---

### Step 3: AI-DLC Phase 3 — Operations & Pilot Release Hardening

**Goal:** Verify security, backups, recovery, and pilot readiness before inviting your 15–30 pilot users.

1. **Run Operations workflow in Antigravity chat:**
   ```text
   /aidlc-operations
   ```
2. **Run full test suite & production build checks:**
   ```powershell
   php artisan test
   npm run build
   php artisan route:list
   ```
3. **Run MySQL Backup & Restore Drill (XAMPP):**
   ```powershell
   # 1. Create a timestamped backup
   mkdir backups -Force
   mysqldump -u root --single-transaction --routines --triggers pfm_dev > "backups\pfm_dev_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"

   # 2. Test restoring into a clean verification database
   mysql -u root -e "DROP DATABASE IF EXISTS pfm_restore_check; CREATE DATABASE pfm_restore_check CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   Get-Content (Get-ChildItem backups\*.sql | Sort-Object LastWriteTime -Descending | Select-Object -First 1) | mysql -u root pfm_restore_check
   ```
4. **Prepare production/staging caches (on staging/server, NOT needed during local dev):**
   ```powershell
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

   *(To clear local caches during development: `php artisan optimize:clear`)*
5. **Clear Gate 3 (Human Pilot Launch Sign-Off):**
   ```text
   /aidlc-gate-review
   ```

   Once **Gate 3** is `APPROVED` in `aidlc-docs/audit.md`, launch to your 15–30 invited pilot users and track Pilot KPIs (Proposal Section 11).

---

## 6. Daily Solo-Founder Quick Cheat Sheet

| What You Want to Do           | Exact Command                             |
| :---------------------------- | :---------------------------------------- |
| Start Phase 1 (Inception)     | `/aidlc-inception`                      |
| Start next Construction Bolt  | `/aidlc-construction`                   |
| Approve or reject a Gate      | `/aidlc-gate-review`                    |
| Run Security & Ledger Tests   | `/ledger-qa-security`                   |
| Start Phase 3 (Operations)    | `/aidlc-operations`                     |
| Run Laravel backend tests     | `php artisan test`                      |
| Run fresh DB migrations       | `php artisan migrate`                   |
| Rollback last migration       | `php artisan migrate:rollback --step=1` |
| Run recurring scheduler once  | `php artisan schedule:run`              |
| Clear all Laravel caches      | `php artisan optimize:clear`            |
| Start local dev server + Vite | `php artisan serve` and `npm run dev` |
| Build production frontend     | `npm run build`                         |
