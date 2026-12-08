---
name: aidlc-operations
description: >-
  Use this skill to execute AI-DLC Phase 3 (Operations & Release Hardening) before
  launching the 15-30 user invite-only pilot. Performs security/IDOR audits, MySQL
  backup/restore drills, scheduler setup, and Gate 3 launch sign-off.
---

# AI-DLC Phase 3: Operations & Pilot Hardening (`/aidlc-operations`)

Prepare the Personal Finance Management Platform for safe invite-only pilot deployment (15–30 users) and verify operational resilience.

## Role Activated
- Read and follow `.agents/roles/security-ops-governor.md`
- Also apply `.agents/skills/ledger-qa-security/SKILL.md`

## Pre-Check
1. Read `aidlc-docs/aidlc-state.md` and `aidlc-docs/audit.md`.
2. Confirm all MVP Construction Units of Work (`UoW-1` through `UoW-7`) passed Gate 2B (or note any explicitly deferred items approved by the founder).

## Steps

1. **Security & Privacy Audit** -> `aidlc-docs/operations/security-audit.md`:
   - Verify every financial route uses authentication middleware and Laravel `Policy` ownership checks.
   - Verify HTTPS/secure cookie headers, CSRF protection, rate limiting on auth & export endpoints, and Google OAuth state handling.
   - Verify logs/telemetry strip monetary balances, transaction notes, and credentials.
   - Verify CSV formula-injection neutralization and full user account deletion cascade.
2. **MySQL Backup & Recovery Drill** -> `aidlc-docs/operations/backup-recovery-runbook.md`:
   - Test `mysqldump` export and restore into a clean verification database on XAMPP/staging.
   - Verify zero balance discrepancies post-restore using ledger reconciliation checks.
3. **Production / Staging Readiness & Scheduler**:
   - Verify `php artisan schedule:run` / cron configuration for recurring transactions and export job cleanup.
   - Verify `.env.example`, `php artisan config:cache`, `php artisan route:cache`, and `npm run build`.
4. **Pilot Success Metrics Checklist** -> `aidlc-docs/operations/pilot-release-checklist.md`:
   - Verify instrumentation for activation (first wallet + transaction), quick-entry speed (<=15s target), WAU/retention, and defect reporting.
5. **STOP at Gate 3**:
   - Present all 3 operations reports to the founder and request **Gate 3 (Pilot Launch Sign-Off)** via `/aidlc-gate-review`.
