# Bolt Design Specification — UoW-1: Foundation, Auth & App Shell

**Project:** Personal Finance Management Platform (`BDT` / Bangladesh MVP)  
**Unit of Work:** `UoW-1` (Phase 2 — Construction, Stage A)  
**Author Role:** `domain-architect`  
**Gate:** **Gate 2A (Pending Human Design Approval)**

---

## 1. Scope & Directory Layout

### 1.1 Repository & Laravel Location
- **Laravel Project Directory:** `src/` inside `c:\xampp\htdocs\Naimur Rahman\src`
  - Keeps root AI-DLC governance (`AGENTS.md`, `.agents/`, `aidlc-docs/`, proposal & guide `.md` files) cleanly separated from Laravel's `app/`, `database/`, `resources/`, and `vendor/` directories.
- **Local Runtime (Verified on Machine):**
  - PHP `8.5.8` (with `bcmath`, `pdo_mysql`, `mbstring`, `openssl` enabled)
  - Composer `2.10.2`, Node `v24.4.1`, npm `11.4.2`
  - XAMPP MySQL (`C:\xampp\mysql\bin\mysql.exe`): databases `pfm_dev` (development) and `pfm_test` (Pest automated test suite)

### 1.2 In-Scope Deliverables for `UoW-1`
1. Fresh Laravel + Inertia.js + React + Tailwind CSS + Pest scaffold (via `laravel/breeze` React + Pest starter, customized for Light/Dark responsive shell).
2. `users` and `settings` MySQL schema matching `aidlc-docs/inception/erd-schema.md`.
3. Email/password registration, login, password reset, email verification support, and **Google OAuth** (`laravel/socialite`) with safe account linking/creation.
4. Automatic `Settings` provisioning (`currency_code = 'BDT'`, `week_starts_on = 'saturday'`, `timezone = 'Asia/Dhaka'`, `theme = 'system'`, `show_zero_decimals = false`) inside a DB transaction on user registration / first OAuth sign-in.
5. `App\Support\Money` BCMath helper + `formatBDT()` JS utility (`৳1,250` when `.00`, `৳18.50` when non-zero).
6. Responsive `AppShellLayout` (mobile bottom navigation + desktop sidebar, Light/Dark theme persistence, guest-mode banner entry point, and prominent **"Add Transaction"** CTA wired to a placeholder modal until `UoW-3`).

*Out of Scope for `UoW-1`:* Wallets/Transfers (`UoW-2`), Transactions/Categories (`UoW-3`), Budgets (`UoW-4`), Recurring (`UoW-5`), Analytics (`UoW-6`), IndexedDB full ledger/CSV (`UoW-7`).

---

## 2. MySQL Migrations, Models & Indexes

### 2.1 `users` Table (Modified from Laravel Default)
- `id`: `BIGINT UNSIGNED` PK
- `name`: `VARCHAR(120)` NOT NULL
- `email`: `VARCHAR(191)` UNIQUE NOT NULL
- `email_verified_at`: `TIMESTAMP` NULL
- `password`: `VARCHAR(255)` NULL *(nullable for Google OAuth-only users)*
- `google_id`: `VARCHAR(191)` UNIQUE NULL
- `avatar_url`: `VARCHAR(500)` NULL
- `remember_token`: `VARCHAR(100)` NULL
- `created_at`, `updated_at`: `TIMESTAMP`

### 2.2 `settings` Table (`create_settings_table`)
- `id`: `BIGINT UNSIGNED` PK
- `user_id`: `BIGINT UNSIGNED` FK -> `users.id` (`ON DELETE CASCADE`), UNIQUE
- `currency_code`: `CHAR(3)` NOT NULL DEFAULT `'BDT'`
- `theme`: `ENUM('light','dark','system')` NOT NULL DEFAULT `'system'`
- `week_starts_on`: `ENUM('saturday','sunday','monday')` NOT NULL DEFAULT `'saturday'`
- `timezone`: `VARCHAR(64)` NOT NULL DEFAULT `'Asia/Dhaka'`
- `show_zero_decimals`: `BOOLEAN` NOT NULL DEFAULT `false`
- `created_at`, `updated_at`: `TIMESTAMP`

### 2.3 Eloquent Models & Relationships
- `App\Models\User`
  - `hasOne(Settings::class)`
  - `$hidden = ['password', 'remember_token']`
- `App\Models\Settings`
  - `belongsTo(User::class)`
  - `$casts = ['show_zero_decimals' => 'boolean']`

---

## 3. Domain Services, Transactions & Money Helper

### 3.1 `App\Domain\Identity\Services\AuthAccountService`
- `registerWithPassword(array $data): User`
  - Runs inside `DB::transaction(...)`: creates `User` (hashed password) and creates default `Settings` (`BDT`, `saturday`, `Asia/Dhaka`, `system`, `show_zero_decimals = false`).
- `findOrCreateFromGoogle(SocialiteUser $googleUser): User`
  - Runs inside `DB::transaction(...)`:
    1. Matches by `google_id`; if not found, checks verified `email` to link `google_id` safely (only when Google confirms verified email).
    2. Otherwise creates `User` (`email_verified_at = now()`, `password = null`) + default `Settings`.
    3. Never logs OAuth access tokens or raw credentials.

### 3.2 `App\Domain\Identity\Services\SettingsService`
- `getOrCreateForUser(User $user): Settings`
- `updateSettings(User $user, array $validated): Settings`
  - Persists `theme`, `week_starts_on`, `timezone`, and `show_zero_decimals` inside `DB::transaction(...)` (`currency_code` locked to `'BDT'` for MVP).

### 3.3 `App\Support\Money` (BCMath Foundation for `UoW-2+`)
- Pure static/value helpers using `bcadd`, `bcsub`, `bccomp` at scale `2`.
- `Money::formatBdt(string $decimalAmount, bool $showZeroDecimals = false): string`
  - Examples: `'1250.00'` -> `'৳1,250'` (when `$showZeroDecimals === false`), `'18.50'` -> `'৳18.50'`.

---

## 4. Policies, Validation & Routes

### 4.1 Authorization & Validation
- `App\Policies\SettingsPolicy`:
  - `view(User $authUser, Settings $settings): bool` -> `$authUser->id === $settings->user_id`
  - `update(User $authUser, Settings $settings): bool` -> `$authUser->id === $settings->user_id`
- `App\Http\Requests\UpdateSettingsRequest`:
  - `theme`: `required|in:light,dark,system`
  - `week_starts_on`: `required|in:saturday,sunday,monday`
  - `timezone`: `required|timezone:all`
  - `show_zero_decimals`: `required|boolean`

### 4.2 HTTP Routes
- Auth routes: `/register`, `/login`, `/logout`, `/forgot-password`, `/reset-password` (rate-limited via Laravel throttle middleware)
- Google OAuth routes:
  - `GET /auth/google/redirect` -> `GoogleAuthController@redirect`
  - `GET /auth/google/callback` -> `GoogleAuthController@callback`
- Authenticated App Shell & Settings:
  - `GET /dashboard` -> `DashboardController@index` (UoW-1 overview shell with onboarding welcome state)
  - `GET /settings` -> `SettingsController@edit`
  - `PATCH /settings` -> `SettingsController@update` (`$this->authorize('update', $settings)`)
- Guest entry placeholder:
  - `GET /guest` -> `GuestLandingController@index` (renders guest shell entry point; full `IndexedDB` ledger arrives in `UoW-7`)

---

## 5. Inertia / React Frontend Components (`resources/js/`)

- `Layouts/AppShellLayout.jsx` (or `.tsx` — using clean JSX matching Breeze React):
  - Desktop collapsible/fixed sidebar + Mobile bottom navigation bar (`360px+` responsive)
  - Prominent **"Add Transaction"** button (shows "Coming in UoW-3" onboarding notice until `UoW-3`)
  - Theme toggle (`light` / `dark` / `system`) synced via Tailwind `dark` class + `localStorage` + user `Settings`
- `Pages/Auth/*`: Login (with **"Continue with Google"** button & **"Continue as Guest"** link), Register, Forgot/Reset Password
- `Pages/Dashboard.jsx`: Empty-state onboarding card guiding user to create their first wallet (`UoW-2`)
- `Pages/Settings/Edit.jsx`: Preferences form (`week_starts_on`, `theme`, `timezone`, `show_zero_decimals`)
- `Utils/money.js`: `formatBdt(amount, showZeroDecimals)` matching `App\Support\Money` formatting rules

---

## 6. Planned Pest / PHPUnit Test Cases (Gate 2B Verification)

1. **Registration & Default Settings Test:** Registering a user creates `users` + `settings` (`currency_code = BDT`, `week_starts_on = saturday`, `timezone = Asia/Dhaka`).
2. **Google OAuth Flow Test (Mocked Socialite):** New Google user creates `User` + `Settings` with `password = null`; existing verified-email user links `google_id` cleanly.
3. **Settings Authorization & Validation Test:** Authenticated user can update their own settings; invalid `week_starts_on` or `theme` fails validation; Policy blocks updating another user's `Settings` (`403`).
4. **Unauthenticated Access Test:** `GET /dashboard` and `PATCH /settings` redirect/reject unauthenticated guests.
5. **Money BCMath Helper Test:** Exact decimal addition/subtraction without float drift and BDT formatting (`৳1,250` vs `৳18.50`).
6. **Frontend Build Check:** `npm run build` compiles with zero errors.
