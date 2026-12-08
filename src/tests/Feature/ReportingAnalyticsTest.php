<?php

use App\Domain\Identity\Services\SettingsService;
use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Reporting\Services\ReportingService;
use App\Domain\Transactions\Services\CategoryService;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;

test('reporting service enforces zero report inflation across period comparisons, category breakdown, and trend', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $reporting = app(ReportingService::class);

    $bank = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '10000.00']);
    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '0.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();

    $ref = CarbonImmutable::parse('2026-11-15 12:00:00', 'Asia/Dhaka');

    // Transfer 3000 + Adjustment 500 must NOT inflate expenses or income
    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $bank->id,
        'to_wallet_id' => $cash->id,
        'amount' => '3000.00',
        'occurred_at' => $ref->utc()->toDateTimeString(),
        'idempotency_key' => 'rep-txf-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('wallets.adjustments.store', $cash), [
        'signed_amount' => '-500.00',
        'reason' => 'Reconcile',
        'adjusted_at' => $ref->utc()->toDateTimeString(),
        'idempotency_key' => 'rep-adj-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '500.00',
        'occurred_at' => $ref->utc()->toDateTimeString(),
        'idempotency_key' => 'rep-exp-1',
    ])->assertRedirect();

    $comparison = $reporting->periodComparison($user, 'monthly', null, $ref);
    $breakdown = $reporting->categoryBreakdown($user, $comparison['current_start'], $comparison['current_end'], 'expense');
    $trend = $reporting->monthlyTrend($user, 6, null, $ref);

    expect($comparison['current']['expense'])->toBe('500.00')
        ->and($comparison['current']['income'])->toBe('0.00')
        ->and($breakdown['total'])->toBe('500.00')
        ->and($breakdown['items'])->toHaveCount(1)
        ->and($breakdown['items'][0]['share_pct'])->toBe(100.0)
        ->and(collect($trend)->last()['expense'])->toBe('500.00')
        ->and(collect($trend)->last()['income'])->toBe('0.00');
});

test('monthly and bangladesh saturday weekly period comparisons compute deltas accurately', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user); // saturday week start, Asia/Dhaka
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $reporting = app(ReportingService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '20000.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();
    $salary = Category::where('user_id', $user->id)->where('slug', 'salary')->firstOrFail();

    // Oct 2026: income 10000, expense 2000
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $salary->id,
        'type' => 'income',
        'amount' => '10000.00',
        'occurred_at' => CarbonImmutable::parse('2026-10-10 10:00:00', 'Asia/Dhaka')->utc()->toDateTimeString(),
        'idempotency_key' => 'cmp-oct-inc',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '2000.00',
        'occurred_at' => CarbonImmutable::parse('2026-10-15 10:00:00', 'Asia/Dhaka')->utc()->toDateTimeString(),
        'idempotency_key' => 'cmp-oct-exp',
    ])->assertRedirect();

    // Nov 2026: income 12000 (+20%), expense 1500 (-25%)
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $salary->id,
        'type' => 'income',
        'amount' => '12000.00',
        'occurred_at' => CarbonImmutable::parse('2026-11-22 10:00:00', 'Asia/Dhaka')->utc()->toDateTimeString(),
        'idempotency_key' => 'cmp-nov-inc',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '1500.00',
        'occurred_at' => CarbonImmutable::parse('2026-11-28 10:00:00', 'Asia/Dhaka')->utc()->toDateTimeString(), // Saturday week 2026-11-28
        'idempotency_key' => 'cmp-nov-exp',
    ])->assertRedirect();

    $novRef = CarbonImmutable::parse('2026-11-29 10:00:00', 'Asia/Dhaka');
    $monthly = $reporting->periodComparison($user, 'monthly', null, $novRef);
    $weekly = $reporting->periodComparison($user, 'weekly', null, $novRef);

    expect($monthly['current']['income'])->toBe('12000.00')
        ->and($monthly['previous']['income'])->toBe('10000.00')
        ->and($monthly['income_delta_pct'])->toBe(20.0)
        ->and($monthly['expense_delta_pct'])->toBe(-25.0)
        ->and($weekly['current']['expense'])->toBe('1500.00')
        ->and($weekly['previous']['income'])->toBe('12000.00');
});

test('category breakdown computes accurate percentage shares across multiple categories', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $reporting = app(ReportingService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '5000.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();
    $transport = Category::where('user_id', $user->id)->where('slug', 'transport')->firstOrFail();

    $ref = CarbonImmutable::parse('2026-11-18 12:00:00', 'Asia/Dhaka');

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '750.00',
        'occurred_at' => $ref->utc()->toDateTimeString(),
        'idempotency_key' => 'cat-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $transport->id,
        'type' => 'expense',
        'amount' => '250.00',
        'occurred_at' => $ref->utc()->toDateTimeString(),
        'idempotency_key' => 'cat-2',
    ])->assertRedirect();

    $cmp = $reporting->periodComparison($user, 'monthly', null, $ref);
    $bd = $reporting->categoryBreakdown($user, $cmp['current_start'], $cmp['current_end'], 'expense');

    expect($bd['total'])->toBe('1000.00')
        ->and($bd['items'][0]['name'])->toBe('Food & Dining')
        ->and($bd['items'][0]['share_pct'])->toBe(75.0)
        ->and($bd['items'][1]['name'])->toBe('Transport')
        ->and($bd['items'][1]['share_pct'])->toBe(25.0);
});

test('cross-user IDOR wallet filter on reports is blocked and user data remains isolated', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    app(CategoryService::class)->ensureDefaults($userA);
    $ledger = app(WalletLedgerService::class);

    $walletA = $ledger->createWallet($userA, ['name' => 'A Bank', 'type' => 'bank', 'opening_balance' => '15000.00']);
    $foodA = Category::where('user_id', $userA->id)->where('type', 'expense')->firstOrFail();

    $this->actingAs($userA)->post(route('transactions.store'), [
        'wallet_id' => $walletA->id,
        'category_id' => $foodA->id,
        'type' => 'expense',
        'amount' => '999.00',
        'idempotency_key' => 'iso-a-1',
    ])->assertRedirect();

    $this->actingAs($userB)
        ->get(route('reports.index', ['wallet_id' => $walletA->id]))
        ->assertForbidden();

    $reporting = app(ReportingService::class);
    $bSummary = $reporting->periodComparison($userB, 'monthly');
    expect($bSummary['current']['expense'])->toBe('0.00')
        ->and($bSummary['current']['income'])->toBe('0.00');
});

test('reports and dashboard pages render cleanly for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('reports.index'))->assertOk();
    $this->actingAs($user)->get(route('reports.index', ['period' => 'weekly', 'type' => 'income']))->assertOk();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
