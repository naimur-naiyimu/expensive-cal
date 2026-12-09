# AI-DLC Project State Tracker

| Field                         | Value                                                              |
| :---------------------------- | :----------------------------------------------------------------- |
| **Project**             | Personal Finance Management Platform (BDT / Bangladesh MVP)        |
| **Founder / Governor**  | Naimur Rahman                                                      |
| **Stack**               | Laravel + Blade/Inertia React + MySQL (XAMPP)                      |
| **Rigor Level**         | Standard AI-DLC (Inception -> Construction -> Operations)          |
| **Current Phase**       | Invite-Only Pilot Ready (All AI-DLC Phases Complete)               |
| **Active Gate**         | Gate 3: Pilot Release Sign-Off (APPROVED 2026-11-29)               |
| **Active Unit of Work** | All 7 Construction Units Complete (`UoW-1`–`UoW-7`)                 |
| **Active Bolt**         | Pilot Launch (`15–30` invited users)                               |
| **Deployment**          | InfinityFree package ready in `deploy/` (upload pending credentials) |

---

## Phase Progress

- [x] **Phase 1: Inception** (`aidlc-docs/inception/`)
  - [x] Requirements & SRS (`requirements-srs.md`)
  - [x] Financial Domain Model & Bounded Contexts (`domain-model.md`)
  - [x] MySQL ERD & Schema Contract (`erd-schema.md`)
  - [x] Prioritized Units of Work & Bolt Plan (`units-of-work.md`)
  - [x] **Gate 1 Human Approval** (APPROVED 2026-11-29)
- [x] **Phase 2: Construction** (`aidlc-docs/construction/`)
  - [x] UoW-1: Foundation, Auth (Email/Google OAuth), & App Shell (Gate 2B APPROVED 2026-11-29)
  - [x] UoW-2: Wallets, Opening Balances, Adjustments & Transfers (Gate 2B APPROVED 2026-11-29)
  - [x] UoW-3: Categories & Transactions (Quick/Detailed Entry, Idempotency) (Gate 2B APPROVED 2026-11-29)
  - [x] UoW-4: Budgets (Weekly/Monthly, Rollover, Threshold Warnings) (Gate 2B APPROVED 2026-11-29)
  - [x] UoW-5: Recurring Schedules (Duplicate-Safe Generation) (Gate 2B APPROVED 2026-11-29)
  - [x] UoW-6: Dashboard, Analytics & Period Comparisons (Gate 2B APPROVED 2026-11-29)
  - [x] UoW-7: Guest Mode (IndexedDB), Migration, CSV Export & Account Deletion (Gate 2B APPROVED 2026-11-29)
- [x] **Phase 3: Operations** (`aidlc-docs/operations/`)
  - [x] Security, Policy/IDOR & Privacy Audit (`security-audit.md`)
  - [x] MySQL Backup & Restore Drill (`backup-recovery-runbook.md`)
  - [x] Staging Deployment & Monitoring Setup (`pilot-release-checklist.md`)
  - [x] **Gate 3 Pilot Launch Sign-Off** (APPROVED 2026-11-29 — 15–30 invited users)

## Deployment Status

- [x] Production build staged in `deploy/app` (`composer install --no-dev`, compiled Vite assets)
- [x] `bcmath` removed; exact integer-paisa `Money` helper (69/69 Pest tests pass)
- [x] Cron replacement: `GET /internal/scheduler/{token}`
- [x] `deploy/amarhisab-app.zip` (9.34 MB), `deploy/setup.php`, `deploy/unzip.php`, `deploy/schema.sql`
- [x] Step-by-step guide: `deploy/DEPLOY_INFINITYFREE.md`
- [ ] Live upload / `.env` configuration / smoke test on InfinityFree (blocked: account + FTP + MySQL credentials not provided)
