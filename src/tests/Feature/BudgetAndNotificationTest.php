<?php

use App\Domain\Identity\Services\SettingsService;
use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Planning\Services\BudgetEvaluationService;
use App\Domain\Planning\Services\BudgetService;
use App\Domain\Transactions\Services\CategoryService;
use App\Models\Budget;
use App\Models\BudgetNotification;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;

test('overall and category budgets count only expense transactions and exclude transfers and adjustments', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $budgetService = app(BudgetService::class);
    $evalService = app(BudgetEvaluationService::class);

    $bank = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '20000.00']);
    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '0.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();
    $transport = Category::where('user_id', $user->id)->where('slug', 'transport')->firstOrFail();
    $salary = Category::where('user_id', $user->id)->where('slug', 'salary')->firstOrFail();

    $overallBudget = $budgetService->createBudget($user, [
        'name' => 'Overall Monthly',
        'category_id' => null,
        'period_type' => 'monthly',
        'amount_limit' => '10000.00',
        'start_date' => '2026-11-01',
    ]);

    $foodBudget = $budgetService->createBudget($user, [
        'name' => 'Food Monthly',
        'category_id' => $food->id,
        'period_type' => 'monthly',
        'amount_limit' => '4000.00',
        'start_date' => '2026-11-01',
    ]);

    $ref = CarbonImmutable::parse('2026-11-15 12:00:00', 'Asia/Dhaka');

    // Transfer 5000 + adjustment -500 + income 30000 must NOT inflate budget spending
    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $bank->id,
        'to_wallet_id' => $cash->id,
        'amount' => '5000.00',
        'occurred_at' => $ref->toDateTimeString(),
        'idempotency_key' => 'b-txf-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('wallets.adjustments.store', $cash), [
        'signed_amount' => '-500.00',
        'reason' => 'Reconcile',
        'adjusted_at' => $ref->toDateTimeString(),
        'idempotency_key' => 'b-adj-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $bank->id,
        'category_id' => $salary->id,
        'type' => 'income',
        'amount' => '30000.00',
        'occurred_at' => $ref->toDateTimeString(),
        'idempotency_key' => 'b-inc-1',
    ])->assertRedirect();

    // Expenses: 1200 food + 300 transport
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '1200.00',
        'occurred_at' => $ref->toDateTimeString(),
        'idempotency_key' => 'b-exp-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $transport->id,
        'type' => 'expense',
        'amount' => '300.00',
        'occurred_at' => $ref->toDateTimeString(),
        'idempotency_key' => 'b-exp-2',
    ])->assertRedirect();

    $overallEval = $evalService->evaluateBudget($overallBudget, $ref);
    $foodEval = $evalService->evaluateBudget($foodBudget, $ref);

    expect($overallEval['spent'])->toBe('1500.00')
        ->and($overallEval['remaining'])->toBe('8500.00')
        ->and($foodEval['spent'])->toBe('1200.00')
        ->and($foodEval['remaining'])->toBe('2800.00');
});

test('bangladesh saturday week start separates friday and saturday expenses into consecutive weeks', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user); // week_starts_on = saturday, tz = Asia/Dhaka
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $budgetService = app(BudgetService::class);
    $evalService = app(BudgetEvaluationService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '5000.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();

    $weeklyBudget = $budgetService->createBudget($user, [
        'name' => 'Weekly Spending',
        'category_id' => null,
        'period_type' => 'weekly',
        'amount_limit' => '2000.00',
        'start_date' => '2026-11-21', // Saturday
    ]);

    // Friday 2026-11-27 23:00 Asia/Dhaka (week 2026-11-21..2026-11-27)
    $fridayNight = CarbonImmutable::parse('2026-11-27 23:00:00', 'Asia/Dhaka');
    // Saturday 2026-11-28 00:15 Asia/Dhaka (new week 2026-11-28..2026-12-04; UTC is still Friday 18:15!)
    $saturdayEarly = CarbonImmutable::parse('2026-11-28 00:15:00', 'Asia/Dhaka');

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '600.00',
        'occurred_at' => $fridayNight->utc()->toDateTimeString(),
        'idempotency_key' => 'fri-exp',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '250.00',
        'occurred_at' => $saturdayEarly->utc()->toDateTimeString(),
        'idempotency_key' => 'sat-exp',
    ])->assertRedirect();

    $prevWeekEval = $evalService->evaluateBudget($weeklyBudget, $fridayNight);
    $newWeekEval = $evalService->evaluateBudget($weeklyBudget, $saturdayEarly);

    expect($prevWeekEval['period_key'])->toBe('2026-11-21')
        ->and($prevWeekEval['spent'])->toBe('600.00')
        ->and($newWeekEval['period_key'])->toBe('2026-11-28')
        ->and($newWeekEval['spent'])->toBe('250.00');
});

test('positive surplus rollover carries unspent balance forward with optional cap while overspending resets to zero', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $budgetService = app(BudgetService::class);
    $evalService = app(BudgetEvaluationService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '50000.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();

    $budget = $budgetService->createBudget($user, [
        'name' => 'Rollover Food',
        'category_id' => $food->id,
        'period_type' => 'monthly',
        'amount_limit' => '5000.00',
        'start_date' => '2026-09-01',
        'rollover_enabled' => true,
        'rollover_cap' => '2000.00',
    ]);

    // Sept: spent 2500 -> surplus 2500, capped at 2000 for Oct
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '2500.00',
        'occurred_at' => CarbonImmutable::parse('2026-09-10 10:00:00', 'Asia/Dhaka')->utc()->toDateTimeString(),
        'idempotency_key' => 'sept-exp',
    ])->assertRedirect();

    $octEval = $evalService->evaluateBudget($budget, CarbonImmutable::parse('2026-10-05 10:00:00', 'Asia/Dhaka'));
    expect($octEval['rollover_amount'])->toBe('2000.00')
        ->and($octEval['effective_limit'])->toBe('7000.00');

    // Oct: spend 8000 (overspent by 1000) -> Nov rollover MUST clamp to 0.00 (never -1000)
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '8000.00',
        'occurred_at' => CarbonImmutable::parse('2026-10-12 10:00:00', 'Asia/Dhaka')->utc()->toDateTimeString(),
        'idempotency_key' => 'oct-exp',
    ])->assertRedirect();

    $novEval = $evalService->evaluateBudget($budget, CarbonImmutable::parse('2026-11-05 10:00:00', 'Asia/Dhaka'));
    expect($novEval['rollover_amount'])->toBe('0.00')
        ->and($novEval['effective_limit'])->toBe('5000.00');
});

test('threshold warnings at 80% and 100% fire once per period without duplicates', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $budgetService = app(BudgetService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '10000.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();

    $budget = $budgetService->createBudget($user, [
        'name' => 'Food Limit',
        'category_id' => $food->id,
        'period_type' => 'monthly',
        'amount_limit' => '1000.00',
        'start_date' => '2026-11-01',
    ]);

    $ref = CarbonImmutable::parse('2026-11-10 14:00:00', 'Asia/Dhaka')->utc()->toDateTimeString();

    // 82% -> triggers warning once
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '820.00',
        'occurred_at' => $ref,
        'idempotency_key' => 'th-1',
    ])->assertRedirect();

    // 90% -> still warning tier, MUST NOT duplicate warning
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '80.00',
        'occurred_at' => $ref,
        'idempotency_key' => 'th-2',
    ])->assertRedirect();

    expect(BudgetNotification::where('user_id', $user->id)->where('type', 'budget_threshold_warning')->count())->toBe(1);

    // 105% -> triggers exceeded once
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '150.00',
        'occurred_at' => $ref,
        'idempotency_key' => 'th-3',
    ])->assertRedirect();

    // 115% -> MUST NOT duplicate exceeded
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '100.00',
        'occurred_at' => $ref,
        'idempotency_key' => 'th-4',
    ])->assertRedirect();

    expect(BudgetNotification::where('user_id', $user->id)->where('type', 'budget_exceeded')->count())->toBe(1)
        ->and(BudgetNotification::where('user_id', $user->id)->count())->toBe(2);
});

test('income categories are rejected for budgets and cross-user IDOR is blocked on budgets and notifications', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    app(CategoryService::class)->ensureDefaults($userA);
    app(CategoryService::class)->ensureDefaults($userB);
    $budgetService = app(BudgetService::class);

    $incomeCatB = Category::where('user_id', $userB->id)->where('type', 'income')->firstOrFail();
    $expenseCatA = Category::where('user_id', $userA->id)->where('type', 'expense')->firstOrFail();

    // Income category rejected
    $this->actingAs($userB)->post(route('budgets.store'), [
        'name' => 'Invalid Income Budget',
        'category_id' => $incomeCatB->id,
        'period_type' => 'monthly',
        'amount_limit' => '1000.00',
    ])->assertSessionHasErrors('category_id');

    // User B cannot attach User A's category
    $this->actingAs($userB)->post(route('budgets.store'), [
        'name' => 'IDOR Category',
        'category_id' => $expenseCatA->id,
        'period_type' => 'monthly',
        'amount_limit' => '1000.00',
    ])->assertForbidden();

    $budgetA = $budgetService->createBudget($userA, [
        'name' => 'A Food Budget',
        'category_id' => $expenseCatA->id,
        'period_type' => 'monthly',
        'amount_limit' => '2000.00',
    ]);

    $notifA = BudgetNotification::create([
        'user_id' => $userA->id,
        'budget_id' => $budgetA->id,
        'type' => 'budget_threshold_warning',
        'dedup_key' => 'budget:test:1',
        'title' => 'Warning',
        'message' => 'Test',
    ]);

    // User B cannot update/delete User A's budget or mark User A's notification read
    $this->actingAs($userB)->patch(route('budgets.update', $budgetA), [
        'name' => 'Pwned',
        'period_type' => 'monthly',
        'amount_limit' => '500.00',
    ])->assertForbidden();

    $this->actingAs($userB)->delete(route('budgets.destroy', $budgetA))->assertForbidden();
    $this->actingAs($userB)->post(route('notifications.read', $notifA))->assertForbidden();

    expect(Budget::find($budgetA->id))->not->toBeNull()
        ->and($notifA->fresh()->read_at)->toBeNull();
});

test('budgets page and dashboard render cleanly for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('budgets.index'))->assertOk();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
