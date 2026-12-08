---
name: laravel-inertia-ui
description: >-
  Use this skill when building or updating Blade/Inertia React pages, responsive
  BDT dashboards, quick-add transaction flows, light/dark themes, or IndexedDB
  local guest storage and migration UI for the Personal Finance platform.
---

# Laravel + Inertia React Finance UI (`/laravel-inertia-ui`)

Build a fast, accessible, mobile-first personal finance interface in Laravel + Inertia.js + React tailored for Bangladeshi everyday money tracking (`BDT` / `৳`).

## Role Activated
- Read `.agents/roles/laravel-builder.md`

## UI & UX Standards

1. **Speed-First Transaction Entry (Pilot Target: <= 15s)**:
   - Provide a persistent, prominent **"Add Transaction"** action accessible from any screen.
   - Default to **Quick Entry Mode**: Amount (`BDT`), Type (Expense/Income), Category chips, Wallet selector, and Save.
   - Use **Progressive Disclosure** for Detailed Mode (date/time, notes, tags, recurrence toggle).
   - Disable the submit button while in-flight and attach a client-generated UUID `idempotency_key` per form submission attempt to prevent double taps.
2. **Currency & Transparency**:
   - Format currency consistently for Bangladesh (`৳1,250.00` or `BDT 1,250`), using tabular numerals (`tabular-nums`) in tables and cards.
   - Label balances clearly as user-recorded balances (never bank-verified).
   - Show wallet source and transfer breakdown clearly so users always understand where every balance comes from.
3. **Responsive Layout & Themes**:
   - Mobile-first responsive design (thumb-friendly bottom nav or compact drawer on mobile; clean sidebar + overview-first dashboard on desktop).
   - Support **Light and Dark themes** with WCAG AA contrast ratios and accessible keyboard/focus navigation.
4. **Local Guest Mode (`IndexedDB`) & Upgrade UX**:
   - Guest mode MUST persist wallets, categories, transactions, transfers, and budgets locally in browser `IndexedDB` without requiring registration.
   - Display a non-intrusive reminder that guest data is local to the browser, with one-click JSON/CSV backup and an explicit **"Upgrade / Import to Cloud Account"** flow that submits a single `GuestImportBatch` with an idempotency key.
5. **Avoid Notification Fatigue**:
   - Show calm, actionable in-app budget threshold warnings (e.g., 80% warning, 100% exceeded) without spammy popups.
