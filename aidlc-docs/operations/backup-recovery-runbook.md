# MySQL Backup, Recovery & Scheduler Runbook

**Project:** Personal Finance Management Platform (`AmarHisab` — BDT MVP)  
**Target Engine:** MySQL 8.0 / XAMPP MariaDB (`10.4.32-MariaDB`, `utf8mb4_unicode_ci`)  
**Author Role:** `security-ops-governor`

---

## 1. Verified Backup & Restore Drill (Observed 2026-11-29)

1. **Migration Verification on Live MariaDB (`pfm_dev`):**
   - Ran `php artisan migrate --force` against `10.4.32-MariaDB`: all **16 migration files** (22 tables including conditional MySQL foreign keys on `transactions` and `transfers`) succeeded.
2. **Drill Finding (Windows PowerShell Encoding Gotcha):**
   - Using PowerShell `>` redirection (`mysqldump ... > file.sql`) writes UTF-16LE with BOM, which fails on restore (`ERROR: ASCII '\0' appeared in the statement`).
   - **Mandatory Rule on Windows:** Always pass `--result-file="..."` to `mysqldump.exe`.
3. **Verified Clean Drill Output:**
   - Exported `pfm_dev` with `mysqldump.exe --single-transaction --routines --triggers --result-file="..\backups\pfm_dev_drill.sql" pfm_dev`.
   - Restored into fresh `pfm_restore_check` database via `cmd /c "mysql.exe -u root pfm_restore_check < ..\backups\pfm_dev_drill.sql"`.
   - Verified `restored_tables = 22` and cleaned up `pfm_restore_check`.
4. **Full Automated Test Verification on MariaDB (`pfm_test`):**
   - Executed `php artisan test` against `pfm_test` (`10.4.32-MariaDB`): **69/69 tests passed** (`351 assertions`).

---

## 2. Standard Backup & Restore Commands (Windows XAMPP)

```powershell
# Create UTF-8/ASCII safe backup
mkdir -Force backups
C:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --routines --triggers --result-file="backups\pfm_dev_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql" pfm_dev

# Restore into verification database before touching production
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS pfm_restore_check CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root pfm_restore_check < backups\<backup_file>.sql"
```

---

## 3. Scheduled Tasks (`routes/console.php`)

Verified via `php artisan schedule:list`:
- `0 * * * * php artisan pfm:process-recurrences` (`withoutOverlapping()`) — Duplicate-safe hourly recurring transaction generator.
- `0 0 * * * php artisan pfm:cleanup-expired-exports` (`withoutOverlapping()`) — Daily cleanup of expired private CSV export files & records.

In staging/production, register a single system cron entry running every minute:
```cron
* * * * * cd /path/to/src && php artisan schedule:run >> /dev/null 2>&1
```
