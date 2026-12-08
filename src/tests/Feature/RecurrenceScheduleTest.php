<?php

use App\Domain\Identity\Services\SettingsService;
use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Planning\Services\RecurrenceRuleService;
use App\Domain\Planning\Services\RecurringGenerationService;
use App\Domain\Transactions\Services\CategoryService;
use App\Models\AuditEvent;
use App\Models\Category;
use App\Models\RecurrenceRule;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;

test('processing due recurrence rules multiple times is strictly duplicate-safe', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $ruleService = app(RecurrenceRuleService::class);
    $genService = app(RecurringGenerationService::class);

    $bank = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '50000.00']);
    $rent = Category::where('user_id', $user->id)->where('slug', 'rent-housing')->firstOrFail();

    $rule = $ruleService->createRule($user, [
        'wallet_id' => $bank->id,
        'category_id' => $rent->id,
        'type' => 'expense',
        'amount' => '15000.00',
        'frequency' => 'monthly',
        'start_date' => '2026-11-01',
        'note' => 'House Rent',
    ]);

    $now = CarbonImmutable::parse('2026-11-01 10:00:00', 'Asia/Dhaka');

    $firstRun = $genService->processDueRules($now);
    $secondRun = $genService->processDueRules($now);

    expect($firstRun['transactions_generated'])->toBe(1)
        ->and($secondRun['transactions_generated'])->toBe(0)
        ->and(Transaction::where('recurrence_rule_id', $rule->id)->count())->toBe(1)
        ->and((string) $bank->fresh()->current_balance)->toBe('35000.00')
        ->and($rule->fresh()->next_run_date->toDateString())->toBe('2026-12-01')
        ->and(AuditEvent::where('user_id', $user->id)->where('actor_type', 'scheduler')->where('action', 'generated')->count())->toBe(1);
});

test('missed recurring days backfill deterministically up to today and stop past end_date', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $ruleService = app(RecurrenceRuleService::class);
    $genService = app(RecurringGenerationService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();

    $rule = $ruleService->createRule($user, [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '100.00',
        'frequency' => 'daily',
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-12',
        'note' => 'Daily tea',
    ]);

    // Run on Nov 15 -> should generate Nov 10, 11, 12 (3 total) and deactivate rule past end_date
    $result = $genService->processDueRules(CarbonImmutable::parse('2026-11-15 12:00:00', 'Asia/Dhaka'));

    expect($result['transactions_generated'])->toBe(3)
        ->and((string) $cash->fresh()->current_balance)->toBe('700.00')
        ->and($rule->fresh()->is_active)->toBeFalse();
});

test('monthly rule anchored on 31st clamps to feb 28 and returns to mar 31 and apr 30', function () {
    $genService = app(RecurringGenerationService::class);

    $feb = $genService->nextOccurrenceDate('2026-01-31', 'monthly', 1, 31);
    $mar = $genService->nextOccurrenceDate($feb, 'monthly', 1, 31);
    $apr = $genService->nextOccurrenceDate($mar, 'monthly', 1, 31);
    $may = $genService->nextOccurrenceDate($apr, 'monthly', 1, 31);

    expect($feb)->toBe('2026-02-28')
        ->and($mar)->toBe('2026-03-31')
        ->and($apr)->toBe('2026-04-30')
        ->and($may)->toBe('2026-05-31');
});

test('paused rules do not generate transactions and artisan command runs cleanly', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);
    $ruleService = app(RecurrenceRuleService::class);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '2000.00']);
    $salary = Category::where('user_id', $user->id)->where('slug', 'salary')->firstOrFail();

    $rule = $ruleService->createRule($user, [
        'wallet_id' => $cash->id,
        'category_id' => $salary->id,
        'type' => 'income',
        'amount' => '10000.00',
        'frequency' => 'monthly',
        'start_date' => '2026-01-01',
    ]);

    $this->actingAs($user)
        ->post(route('recurring.toggle', $rule), ['is_active' => false])
        ->assertRedirect();

    $this->artisan('pfm:process-recurrences')->assertExitCode(0);

    expect(Transaction::where('recurrence_rule_id', $rule->id)->count())->toBe(0)
        ->and((string) $cash->fresh()->current_balance)->toBe('2000.00');
});

test('category type mismatch is rejected and cross-user IDOR is blocked on recurrence rules', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    app(CategoryService::class)->ensureDefaults($userA);
    app(CategoryService::class)->ensureDefaults($userB);
    $ledger = app(WalletLedgerService::class);
    $ruleService = app(RecurrenceRuleService::class);

    $walletA = $ledger->createWallet($userA, ['name' => 'A Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $walletB = $ledger->createWallet($userB, ['name' => 'B Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $expenseCatA = Category::where('user_id', $userA->id)->where('type', 'expense')->firstOrFail();
    $expenseCatB = Category::where('user_id', $userB->id)->where('type', 'expense')->firstOrFail();
    $incomeCatB = Category::where('user_id', $userB->id)->where('type', 'income')->firstOrFail();

    // Type mismatch
    $this->actingAs($userB)->post(route('recurring.store'), [
        'wallet_id' => $walletB->id,
        'category_id' => $incomeCatB->id,
        'type' => 'expense',
        'amount' => '500.00',
        'frequency' => 'monthly',
        'start_date' => '2026-11-01',
    ])->assertSessionHasErrors('category_id');

    // User B tries to attach User A's wallet
    $this->actingAs($userB)->post(route('recurring.store'), [
        'wallet_id' => $walletA->id,
        'category_id' => $expenseCatB->id,
        'type' => 'expense',
        'amount' => '500.00',
        'frequency' => 'monthly',
        'start_date' => '2026-11-01',
    ])->assertForbidden();

    $ruleA = $ruleService->createRule($userA, [
        'wallet_id' => $walletA->id,
        'category_id' => $expenseCatA->id,
        'type' => 'expense',
        'amount' => '500.00',
        'frequency' => 'monthly',
        'start_date' => '2026-11-01',
    ]);

    $this->actingAs($userB)->post(route('recurring.toggle', $ruleA), ['is_active' => false])
        ->assertForbidden();
    $this->actingAs($userB)->delete(route('recurring.destroy', $ruleA))
        ->assertForbidden();

    expect(RecurrenceRule::find($ruleA->id))->not->toBeNull();
});

test('recurring page renders cleanly for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('recurring.index'))->assertOk();
});
