# Deploying AmarHisab to InfinityFree

This guide deploys the production build in this folder to a free
[InfinityFree](https://dash.infinityfree.com/) hosting account.

**Package contents**

| File | Purpose |
| --- | --- |
| `amarhisab-app.zip` | The whole Laravel app (no `node_modules`, no tests, `--no-dev` vendor). |
| `unzip.php` | One-time browser extractor (use when you cannot upload 7,600 files by FTP). |
| `setup.php` | One-time migration + cache builder (replaces `php artisan`). |
| `schema.sql` | Optional phpMyAdmin fallback if migrations cannot run. |
| `DEPLOY_INFINITYFREE.md` | This guide. |

> **Secrets in this package** — keep them private and delete the deploy scripts afterwards:
> - Deploy key (for `unzip.php` / `setup.php`): `509de8b495130aa9a2cb0ba43db42a94d4efbf57df1f8862`
> - Scheduler token (cron URL): `149b4c6af2b753d8afce6e993ca9fd44619fc846f09eac71`
> - `APP_KEY` is already generated inside `app/.env`.

---

## 0. What you need first

- An InfinityFree account with an **active hosting account** (free subdomain such as
  `amarhisab.infinityfreeapp.com`, or your own domain pointed at InfinityFree).
- The hosting account's **FTP password** (set when the account was created).
- About 15–20 minutes.

InfinityFree free hosting provides PHP 8.4, MySQL, `mod_rewrite`, and free SSL.
It does **not** provide SSH, cron, queue workers, Redis/Memcached, or outgoing mail.
This build is configured for that reality (`file` sessions/cache, `sync` queue,
`log` mail, token-protected scheduler route).

---

## 1. Create / open the hosting account

1. Sign in at <https://dash.infinityfree.com/>.
2. If you have no hosting account yet, click **Create Account** and pick a free
   subdomain (e.g. `amarhisab`). Wait until the status is **Active**.
3. Open the account and note:
   - **Website URL** (e.g. `https://amarhisab.infinityfreeapp.com`)
   - **FTP host** (`ftpupload.net`), **FTP username** (`if0_XXXXXXXX`), **FTP password**
   - The **web root is always `htdocs`**.

## 2. Select PHP 8.3 or newer

In the account's control panel open **PHP Configuration** (or **Select PHP Version**)
and choose **PHP 8.3** or **PHP 8.4**. Save. Laravel 13 requires PHP ≥ 8.3.

While you are there, make sure these extensions are enabled (they normally are):
`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `json`, `tokenizer`,
`xml`, `curl`, `zip`.

## 3. Create the MySQL database

1. In the control panel open **MySQL Databases**.
2. Create a database, e.g. `amarhisab`. InfinityFree prefixes it, so the real name
   becomes `if0_XXXXXXXX_amarhisab`.
3. Note the four values shown in the panel:
   - **MySQL host** — looks like `sqlXXX.infinityfree.com` (it is **not** `localhost`)
   - **Database name** — `if0_XXXXXXXX_amarhisab`
   - **Username** — `if0_XXXXXXXX`
   - **Password** — the account password

## 4. Enable free SSL (do this before testing logins)

1. Control panel → **Free SSL Certificates** (or **SSL/TLS**).
2. Request a certificate for your subdomain and follow the wizard.
   DNS is already managed by InfinityFree, so validation is usually automatic.
3. Wait until the certificate status is **Active**.

The app sets `SESSION_SECURE_COOKIE=true` and forces HTTPS in `.htaccess`,
so logins will not persist over plain HTTP. Enable SSL first.

## 5. Upload the files

### Option A — ZIP upload (fastest, recommended)

1. Open the **File Manager** (or connect with FileZilla, see Option B) and go to `htdocs`.
2. Delete any default `index2.html` / placeholder files.
3. Upload these three files into `htdocs`:
   - `amarhisab-app.zip`
   - `unzip.php`
   - `setup.php`
4. In the browser open:

   ```
   https://YOUR-SUBDOMAIN/unzip.php?key=509de8b495130aa9a2cb0ba43db42a94d4efbf57df1f8862
   ```

5. You should see `Extraction complete.` If you see “zip extension is not available”,
   use Option B.

> The ZIP is **9.34 MB**, just under InfinityFree's ~10 MB per-file limit. If the
> browser upload rejects it, use FTP (Option B) — FTP has no per-file limit.

### Option B — FTP upload (reliable for large trees)

1. Install [FileZilla](https://filezilla-project.org/) and connect with
   host `ftpupload.net`, port `21`, your `if0_XXXXXXXX` username and FTP password.
2. Open `htdocs` on the server.
3. Upload **the contents of `deploy/app/`** (not the `app` folder itself) into `htdocs`:
   `.env`, `.htaccess`, `app/`, `artisan`, `bootstrap/`, `composer.json`,
   `composer.lock`, `config/`, `database/`, `public/`, `resources/`, `routes/`,
   `storage/`, `vendor/`.
4. Enable **Server → Force showing hidden files** so `.env` and `.htaccess` are uploaded.

## 6. Edit `.env`

In File Manager, open `htdocs/.env` and replace the placeholders:

```dotenv
APP_URL=https://YOUR-SUBDOMAIN

DB_HOST=sqlXXX.infinityfree.com
DB_DATABASE=if0_XXXXXXXX_amarhisab
DB_USERNAME=if0_XXXXXXXX
DB_PASSWORD=YOUR-REAL-DB-PASSWORD
```

Keep `APP_KEY` and `SCHEDULER_TOKEN` exactly as they are. Save the file.

## 7. Run the setup script

Open:

```
https://YOUR-SUBDOMAIN/setup.php?key=509de8b495130aa9a2cb0ba43db42a94d4efbf57df1f8862
```

It prints the PHP version, checks extensions, runs `migrate --force`, then builds
the config, route and view caches. You want the final line **`SETUP COMPLETE.`**

If it stops with an `.env still contains a placeholder` error, fix `.env` and reload.
If a migration fails, check the MySQL host/name/user/password in `.env`.

**Fallback if migrations cannot run:** open phpMyAdmin, select your database,
import `schema.sql`, then re-run `setup.php` (it will see the migrations table and
skip already-applied migrations).

## 8. Delete the deploy scripts

Once setup succeeds, delete from `htdocs`:

- `unzip.php`
- `setup.php`
- `amarhisab-app.zip`

(`.htaccess` already blocks HTTP access to `*.zip`, `.env`, `composer.json`,
`vendor/`, `storage/logs`, etc., but deleting the scripts is the real protection.)

## 9. First login and smoke test

1. Open `https://YOUR-SUBDOMAIN/` — you should get the landing/login page over HTTPS.
2. Register your own account (registration is open).
3. Create a wallet with an opening balance.
4. Add one income and one expense transaction.
5. Confirm the dashboard balance equals
   `opening + income − expense` and that the opening balance is **not** counted
   as income in reports.
6. Open Reports and export a CSV.

If you get a 500 error, see **Troubleshooting** below.

## 10. Replace cron with an external scheduler

InfinityFree free hosting has no cron. Use a free external cron service
(e.g. [cron-job.org](https://cron-job.org/) or UptimeRobot):

- URL: `https://YOUR-SUBDOMAIN/internal/scheduler/149b4c6af2b753d8afce6e993ca9fd44619fc846f09eac71`
- Method: `GET`
- Schedule: every 5–15 minutes

The route is rate-limited (6 requests/minute) and does nothing when called too often.
It drives recurring transactions and budget evaluation.

## 11. Post-deploy checklist

- [ ] `https://YOUR-SUBDOMAIN/up` returns HTTP 200.
- [ ] HTTPS works and `http://` redirects to `https://`.
- [ ] `/setup.php`, `/unzip.php`, `/.env`, `/composer.json` all return 403/404.
- [ ] Registration, login, logout work and the session survives a page reload.
- [ ] Wallet balance equals the invariant after income, expense, transfer, and adjustment.
- [ ] Reports do not count opening balances or transfers as income/expense.
- [ ] CSV export downloads and formula-like cells are neutralised.
- [ ] A second account cannot read or modify the first account's data (IDOR check).
- [ ] External cron hits the scheduler URL successfully.
- [ ] Download a database backup from phpMyAdmin and store it safely.

---

## Troubleshooting

**500 Internal Server Error**
1. Open `htdocs/storage/logs/laravel.log` and read the last error.
2. Temporarily set `APP_DEBUG=true` in `.env`, reload, then set it back to `false`.
3. Common causes: wrong `DB_*` values, PHP version below 8.3, missing
   `storage/*` write permission, or `.env` not uploaded (hidden file).

**“No application encryption key has been specified”**
`APP_KEY` is missing from `.env`. Restore the line from `deploy/app/.env`.

**Login does not stick / redirects back to login**
SSL is not active while `SESSION_SECURE_COOKIE=true`. Finish step 4, or set
`SESSION_SECURE_COOKIE=false` temporarily for testing only.

**404 on every page except the homepage**
`mod_rewrite` is off or the root `.htaccess` was not uploaded. Re-upload
`deploy/app/.htaccess` to `htdocs/.htaccess` and confirm hidden files are visible in FTP.

**“Class not found” or blank page after upload**
The `vendor/` folder is incomplete. Re-upload `vendor/`, or re-run the ZIP extraction.

**Password reset emails never arrive**
Expected: `MAIL_MAILER=log` because InfinityFree blocks outgoing mail. Configure an
external SMTP provider later by setting `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`,
`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, then re-run the cache step.
Email verification is not required to use the app.

**Account suspended for “too many files”**
Free hosting limits inodes. Do not upload `node_modules`, tests, or `.git`.
This package is already trimmed to ~7,650 files.

---

## Redeploying an update later

1. Build a fresh `amarhisab-app.zip` locally (see `build-zip.php` in the repo's
   `deploy/` folder).
2. Upload the new ZIP and `unzip.php` to `htdocs`.
3. Run `unzip.php?key=...` — it preserves your existing `.env`.
4. Upload `setup.php` and run it to apply new migrations and rebuild caches.
5. Delete `unzip.php`, `setup.php`, and the ZIP again.

Never change `APP_KEY` after real data exists: it invalidates encrypted sessions
and any encrypted columns.

---

## Known free-hosting limits

| Limit | Impact | Mitigation |
| --- | --- | --- |
| No cron | Recurring jobs do not run on their own | External cron → `/internal/scheduler/{token}` |
| No queue workers | `QUEUE_CONNECTION=sync` (jobs run inline) | Fine for this app's workload |
| No outgoing mail | Password reset / notifications do not send | External SMTP later |
| No SSH / Artisan | Cannot run CLI commands | `setup.php` wraps Artisan |
| No symlinks | `storage:link` unsupported | `.htaccess` maps `/storage/*`; exports stream from a controller |
| ~10 MB per file | ZIP must stay small | Package is 9.34 MB; use FTP if rejected |
| MySQL host ≠ localhost | Wrong host breaks DB connection | Copy the host from the panel |
| No Redis/Memcached | Cache/session use files | Already configured |
