# expensive-cal (AmarHisab — Personal Finance Management Platform)

A Bangladesh-first (`BDT` / `৳`) personal finance management web application built with **Laravel**, **Inertia.js + React**, **Tailwind CSS**, and **MySQL**, engineered end-to-end using the **AI-Driven Development Lifecycle (AI-DLC)** with human approval gates.

## Key Features

- **Accounts & Preferences:** Email/password auth, Google OAuth (`Socialite`), `Asia/Dhaka` timezone, `Saturday` Bangladesh week-start default, and Light/Dark themes.
- **Wallets & Atomic Ledger:** Cash, Bank, and MFS (`bKash`, `Nagad`, `Rocket`) wallets with exact `DECIMAL(15,2)` / BCMath arithmetic, explicit balance adjustments, and deadlock-free wallet-to-wallet transfers.
- **Quick (`<= 15s`) & Detailed Transactions:** Default Bangladesh categories + custom categories, client UUID `idempotency_key` duplicate prevention, search & filtering, and zero report inflation (opening balances, transfers, and adjustments never inflate income/expense totals).
- **Budgets & Alerts:** Weekly/monthly overall and category budgets, positive-surplus-only rollover with optional caps, and deduplicated `80%` / `100%` in-app alerts.
- **Recurring Schedules:** Duplicate-safe scheduled generation (`pfm:process-recurrences`) with deterministic month-end clamping and missed-day catch-up.
- **Analytics & Reports:** Monthly/weekly period-over-period comparisons, category spending breakdowns, and 6-month cashflow trends.
- **Local Guest Mode & Privacy:** Offline-first browser `IndexedDB` guest ledger (`/guest`), atomic cloud migration (`/guest-import`), formula-injection-safe CSV exports (`/exports`), and full account deletion.

## Repository Structure

```text
.
├── AGENTS.md                        # AI-DLC governance & financial invariants
├── AI-DLC_Workflow_and_Commands_Guide.md
├── .agents/                         # AI-DLC roles & slash-command skills
├── aidlc-docs/                      # Inception, Construction UoW-1..7, Operations, Audit & CI template
└── src/                             # Laravel + Inertia React application
```

## Local Setup (XAMPP / MySQL)

1. Start **Apache** and **MySQL** in XAMPP Control Panel and create the local databases:
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS pfm_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS pfm_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
2. Configure environment and install dependencies inside `src/`:
   ```powershell
   cd src
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   php artisan migrate
   npm install
   npm run build
   ```
3. Run locally:
   ```powershell
   php artisan serve
   ```
   *(Optionally run `npm run dev` in a second terminal for Vite hot reload.)*

## Running Tests

```powershell
cd src
php artisan test
```
