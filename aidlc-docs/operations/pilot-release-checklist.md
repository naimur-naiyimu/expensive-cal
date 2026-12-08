# Invite-Only Pilot Launch & Release Checklist (15–30 Users)

**Project:** Personal Finance Management Platform (`AmarHisab` — BDT MVP)  
**AI-DLC Gate:** **Gate 3: Pilot Release Sign-Off (Pending Human Approval)**

---

## 1. Pre-Launch Technical Verification

- [x] **All 7 Construction Units (`UoW-1`–`UoW-7`) Approved at Gate 2B**
- [x] **Production Frontend Build Verified:** `npm run build` (`vite v8.4.0`, `1014 modules`, `0` errors)
- [x] **Full Pest Suite on MariaDB Verified:** `69 passed / 69 tests`, `351 assertions`, `0` failures/skips on `pfm_test` (`10.4.32-MariaDB`)
- [x] **Route & Config Cache Verified:** `php artisan config:cache` and `php artisan route:cache` succeed
- [x] **Security & IDOR Audit Passed:** Zero critical/high findings ([security-audit.md](security-audit.md))
- [x] **MySQL Backup & Restore Drill Passed:** `22/22` tables restored cleanly ([backup-recovery-runbook.md](backup-recovery-runbook.md))
- [x] **Scheduler Verified:** `pfm:process-recurrences` (hourly) + `pfm:cleanup-expired-exports` (daily)

---

## 2. Staging / Production Environment Checklist (Before Inviting Users)

- [ ] Provision HTTPS domain + TLS certificate and set `APP_URL=https://...`, `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`
- [ ] Configure Google OAuth credentials (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`)
- [ ] Configure transactional email (`MAIL_MAILER=smtp`) for password resets & verification
- [ ] Configure automated daily `mysqldump` backups + server cron for `php artisan schedule:run`

---

## 3. Pilot KPIs & Observation Targets (Proposal Section 11)

| Indicator | Pilot Target / Assessment Method |
| :--- | :--- |
| **Activation** | User creates >= 1 wallet and records >= 1 transaction (`audit_events` + DB counts, no PII leaked) |
| **Usability** | `>= 90%` first-expense task completion; median quick entry `<= 15s` in observed onboarding |
| **Engagement & Retention** | Weekly active users, distinct recording days, 7-day & 30-day return behavior |
| **Trust** | Zero unresolved financial-integrity defects |
| **Commercial Discovery** | Qualitative interviews on willingness to pay for post-MVP features |
