# Bolt Verification Report — UoW-1: Foundation, Auth & App Shell

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-1` (Phase 2 — Construction, Stage B/C)  
**Verifier Role:** `qa-ledger-verifier`  
**Gate:** **Gate 2B (Pending Human Acceptance Approval)**

---

## 1. Implemented Artifacts (`src/`)

- **Migrations & Models:**
  - `src/database/migrations/0001_01_01_000000_create_users_table.php` (nullable `password`, unique `google_id`, `avatar_url`)
  - `src/database/migrations/2026_11_29_000001_create_settings_table.php` (`currency_code = 'BDT'`, `week_starts_on = 'saturday'`, `timezone = 'Asia/Dhaka'`, `theme`, `show_zero_decimals`)
  - `src/app/Models/User.php`, `src/app/Models/Settings.php`
- **Domain Services, Policies & Support:**
  - `src/app/Domain/Identity/Services/AuthAccountService.php` (transactional registration + verified-email Google OAuth linking)
  - `src/app/Domain/Identity/Services/SettingsService.php`
  - `src/app/Policies/SettingsPolicy.php` (`view`, `update` ownership check)
  - `src/app/Http/Requests/UpdateSettingsRequest.php`
  - `src/app/Support/Money.php` (BCMath exact arithmetic + `formatBdt`)
- **Controllers & Routes:**
  - `src/app/Http/Controllers/Auth/RegisteredUserController.php`
  - `src/app/Http/Controllers/Auth/GoogleAuthController.php`
  - `src/app/Http/Controllers/SettingsController.php`
  - `src/app/Http/Controllers/DashboardController.php`
  - `src/app/Http/Controllers/GuestLandingController.php`
  - `src/app/Http/Middleware/HandleInertiaRequests.php`
  - `src/routes/web.php`, `src/routes/auth.php`, `src/config/services.php`
- **Frontend (`resources/js/`):**
  - `src/resources/js/Utils/money.js` (`formatBdt`)
  - `src/resources/js/Layouts/AppShellLayout.jsx` (responsive sidebar + mobile bottom nav, Light/Dark/System theme toggle, prominent `+ Add Transaction` CTA placeholder)
  - `src/resources/js/Pages/Welcome.jsx`, `Pages/Dashboard.jsx`, `Pages/Settings/Edit.jsx`, `Pages/Guest/Entry.jsx`, `Pages/Auth/Login.jsx`, `Pages/Auth/Register.jsx`

---

## 2. Verification Results (Observed After Final Edit)

| Check | Command | Scope / Environment | Outcome |
| :--- | :--- | :--- | :--- |
| **Frontend Vite Build** | `npm run build` (in `src/`) | `vite v8.4.0`, `1004 modules transformed` | **PASSED** (`5.90s`, `public/build/manifest.json` generated) |
| **Pest Test Suite** | `php artisan test` (in `src/`) | `tests/Unit` + `tests/Feature` (`phpunit.xml` SQLite `:memory:`) | **PASSED** (`33 tests`, `33 passed`, `111 assertions`, `5829ms`) |

### UoW-1 Covered Test Cases
- `tests/Unit/MoneyTest.php`: Exact BCMath `add`/`sub`/`isNegative` without float drift; BDT formatting hiding `.00` (`৳1,250`, `-৳3,000`) and keeping non-zero paisa (`৳18.50`).
- `tests/Feature/IdentityAndSettingsTest.php`:
  - User registration automatically provisions default Bangladesh BDT `Settings` (`BDT`, `saturday`, `Asia/Dhaka`).
  - Mocked Google OAuth creates passwordless account with default `Settings`, and links verified existing user email without duplicating accounts.
  - Authenticated user settings update + validation rejection on invalid `theme`/`week_starts_on`/`timezone`.
  - `SettingsPolicy` enforces strict cross-user isolation (`User B` cannot view or update `User A`'s `Settings`).
  - `/guest` accessible without auth; `/dashboard` and `/settings` redirect unauthenticated users to `/login`.
- Plus Breeze's 25 auth & profile tests (`AuthenticationTest`, `EmailVerificationTest`, `PasswordConfirmationTest`, `PasswordResetTest`, `PasswordUpdateTest`, `RegistrationTest`, `ProfileTest`).

---

## 3. Environment Note (XAMPP MySQL)

- `.env` and `.env.example` are configured for XAMPP MySQL (`DB_DATABASE=pfm_dev`, `DB_USERNAME=root`).
- During environment check before scaffolding, local `mysqld` was not running (`ERROR 2002 (HY000)` on `localhost:3306`), so automated tests ran on `phpunit.xml`'s SQLite `:memory:` configuration.
- Before running the live app in browser (`php artisan serve`), start **MySQL** in **XAMPP Control Panel**, create `pfm_dev`, and run `php artisan migrate` inside `src/`.

---

## 4. Gate 2B Recommendation

All `UoW-1` unit, feature, authorization, and Vite build checks pass with zero failures or skipped tests. Ready for **Gate 2B (UoW-1 Acceptance Sign-Off)** via `/aidlc-gate-review`.
