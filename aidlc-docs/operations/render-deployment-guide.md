# Step-by-Step Free Deployment Guide: Render + TiDB Cloud Serverless

Deploy **AmarHisab (`expensive-cal`)** for **\$0/month** with no credit card required using **Render (Free Docker Web Service)** + **TiDB Cloud Serverless (Free MySQL-compatible DB)**.

---

## Step 1: Create a Free MySQL-Compatible Database on TiDB Cloud

1. Go to `https://tidbcloud.com` and sign up (GitHub or Google sign-in, no credit card needed).
2. Click **Create Cluster** → choose **Serverless** (**\$0 / Free**), pick a nearby region (e.g., **Singapore `ap-southeast-1`** for lowest latency in Bangladesh), and click **Create**.
3. Once ready, click **Connect** → copy these values:
   - `Host` (e.g., `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
   - `Port` (`4000`)
   - `Username` (e.g., `xxxx.root`)
   - Click **Generate Password** and save it safely.
4. In TiDB Cloud's **SQL Editor** (or Chat2Query / Web Shell), create your database:
   ```sql
   CREATE DATABASE IF NOT EXISTS amarhisab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

---

## Step 2: Generate a Production `APP_KEY` Locally

Run this once in PowerShell inside `src/` and copy the `base64:...` string:

```powershell
cd "C:\xampp\htdocs\Naimur Rahman\src"
php artisan key:generate --show
```

---

## Step 3: Push the Render Docker Files to GitHub

Your repo includes `src/Dockerfile`, `src/.dockerignore`, and `src/docker/start.sh`. Push them to `origin/main`:

```powershell
cd "C:\xampp\htdocs\Naimur Rahman"
git add .
git commit -m "chore: add Render Dockerfile and HTTPS proxy configuration"
git push origin main
```

---

## Step 4: Create the Render Web Service

1. Go to `https://dashboard.render.com` and sign in with **GitHub**.
2. Click **New + → Web Service**.
3. Select your repository: **`naimur-naiyimu/expensive-cal`**.
4. Configure the service settings:
   - **Name:** `amarhisab` (your URL will be `https://amarhisab.onrender.com`)
   - **Region:** **Singapore**
   - **Branch:** `main`
   - **Root Directory:** `src`
   - **Language / Runtime:** **`Docker`** *(Render auto-detects `src/Dockerfile`)*
   - **Instance Type:** **Free (\$0/month)**
   - **Health Check Path:** `/up`

---

## Step 5: Add Environment Variables in Render

Before clicking **Deploy Web Service** (or under **Environment** tab), add these variables:

| Key | Value |
| :--- | :--- |
| `APP_NAME` | `AmarHisab` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | `base64:...` *(from Step 2)* |
| `APP_URL` | `https://amarhisab.onrender.com` *(match your exact Render URL)* |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `<your-tidb-host>` |
| `DB_PORT` | `4000` |
| `DB_DATABASE` | `amarhisab` |
| `DB_USERNAME` | `<your-tidb-username>` |
| `DB_PASSWORD` | `<your-tidb-password>` |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `FILESYSTEM_DISK` | `local` |

*(Optional — for Google OAuth & Emails later):*
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI=https://amarhisab.onrender.com/auth/google/callback`
- `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`

Click **Deploy Web Service**. On boot, `docker/start.sh` automatically runs `php artisan migrate --force`, caches config/routes/views, and starts Apache!

---

## Step 6: Important Free-Tier Notes (Render)

1. **Cold Starts:** Render's free instance sleeps after **15 minutes of inactivity**; the first request after sleep takes ~30–60 seconds to wake up.
2. **Ephemeral Disk:** Render Free does not include persistent disk across deploys—CSV exports (`ExportJob`) are short-lived (`24h` expiry), and your actual financial ledger lives safely in **TiDB Cloud**.
3. **Recurring Schedules:** Since sleeping free containers don't run a 24/7 cron daemon, run `pfm:process-recurrences` manually from Render Shell or trigger it via an external scheduler if needed.
