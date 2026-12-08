<?php

use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Transactions\Services\CategoryService;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;

test('default Bangladesh categories seed idempotently and custom categories enforce unique slug per type', function () {
    $user = User::factory()->create();
    $catService = app(CategoryService::class);

    $catService->ensureDefaults($user);
    $initialCount = Category::where('user_id', $user->id)->count();
    $catService->ensureDefaults($user);

    expect($initialCount)->toBe(count(CategoryService::defaultDefinitions()))
        ->and(Category::where('user_id', $user->id)->count())->toBe($initialCount);

    $this->actingAs($user)->post(route('categories.store'), [
        'name' => 'Tea & Snacks',
        'type' => 'expense',
        'color' => '#f97316',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('categories.store'), [
        'name' => 'Tea & Snacks',
        'type' => 'expense',
        'color' => '#f97316',
    ])->assertRedirect();

    $slugs = Category::where('user_id', $user->id)
        ->where('name', 'Tea & Snacks')
        ->pluck('slug')
        ->all();

    expect($slugs)->toBe(['tea-snacks', 'tea-snacks-2']);
});

test('proposal section 7 zero report inflation example holds across opening balance, transfer, and expense', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);
    app(CategoryService::class)->ensureDefaults($user);

    $bank = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '10000.00']);
    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '0.00']);
    $food = Category::where('user_id', $user->id)->where('slug', 'food-dining')->firstOrFail();

    // Transfer BDT 3,000 Bank -> Cash
    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $bank->id,
        'to_wallet_id' => $cash->id,
        'amount' => '3000.00',
        'idempotency_key' => 'prop-txf-1',
    ])->assertRedirect();

    // Spend BDT 500 from Cash
    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => '500.00',
        'note' => 'Lunch',
        'idempotency_key' => 'prop-exp-1',
    ])->assertRedirect();

    $bank->refresh();
    $cash->refresh();

    $reportedExpenses = Money::normalize((string) Transaction::where('user_id', $user->id)->where('type', 'expense')->sum('amount'));
    $reportedIncome = Money::normalize((string) Transaction::where('user_id', $user->id)->where('type', 'income')->sum('amount'));
    $totalOwned = Money::add((string) $bank->current_balance, (string) $cash->current_balance);

    expect($reportedExpenses)->toBe('500.00')
        ->and($reportedIncome)->toBe('0.00')
        ->and((string) $bank->current_balance)->toBe('7000.00')
        ->and((string) $cash->current_balance)->toBe('2500.00')
        ->and($totalOwned)->toBe('9500.00')
        ->and($ledger->recomputeBalance($bank))->toBe('7000.00')
        ->and($ledger->recomputeBalance($cash))->toBe('2500.00');
});

test('editing and soft-deleting transactions reconciles single and cross-wallet balances accurately', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);
    app(CategoryService::class)->ensureDefaults($user);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '2000.00']);
    $bkash = $ledger->createWallet($user, ['name' => 'bKash', 'type' => 'mfs', 'opening_balance' => '1000.00']);
    $expenseCat = Category::where('user_id', $user->id)->where('type', 'expense')->firstOrFail();
    $incomeCat = Category::where('user_id', $user->id)->where('type', 'income')->firstOrFail();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $expenseCat->id,
        'type' => 'expense',
        'amount' => '400.00',
        'idempotency_key' => 'edit-tx-1',
    ])->assertRedirect();

    $tx = Transaction::where('user_id', $user->id)->firstOrFail();
    expect((string) $cash->fresh()->current_balance)->toBe('1600.00');

    // Move to bKash and flip to income of 750.00
    $this->actingAs($user)->patch(route('transactions.update', $tx), [
        'wallet_id' => $bkash->id,
        'category_id' => $incomeCat->id,
        'type' => 'income',
        'amount' => '750.00',
        'note' => 'Refund / Freelance correction',
    ])->assertRedirect();

    expect((string) $cash->fresh()->current_balance)->toBe('2000.00')
        ->and((string) $bkash->fresh()->current_balance)->toBe('1750.00')
        ->and($ledger->recomputeBalance($cash->fresh()))->toBe('2000.00')
        ->and($ledger->recomputeBalance($bkash->fresh()))->toBe('1750.00');

    // Soft delete reconciles bKash back to 1000.00
    $this->actingAs($user)->delete(route('transactions.destroy', $tx))->assertRedirect();

    expect(Transaction::find($tx->id))->toBeNull()
        ->and((string) $bkash->fresh()->current_balance)->toBe('1000.00')
        ->and($ledger->recomputeBalance($bkash->fresh()))->toBe('1000.00');
});

test('idempotency key prevents duplicate transactions on replay', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);
    app(CategoryService::class)->ensureDefaults($user);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $expenseCat = Category::where('user_id', $user->id)->where('type', 'expense')->firstOrFail();

    $payload = [
        'wallet_id' => $cash->id,
        'category_id' => $expenseCat->id,
        'type' => 'expense',
        'amount' => '250.00',
        'idempotency_key' => 'same-tx-key',
    ];

    $this->actingAs($user)->post(route('transactions.store'), $payload)->assertRedirect();
    $this->actingAs($user)->post(route('transactions.store'), $payload)->assertRedirect();

    expect(Transaction::where('user_id', $user->id)->count())->toBe(1)
        ->and((string) $cash->fresh()->current_balance)->toBe('750.00');
});

test('category type mismatch is rejected and cross-user IDOR is blocked on categories and transactions', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $ledger = app(WalletLedgerService::class);
    $catService = app(CategoryService::class);

    $catService->ensureDefaults($userA);
    $catService->ensureDefaults($userB);

    $walletA = $ledger->createWallet($userA, ['name' => 'A Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $walletB = $ledger->createWallet($userB, ['name' => 'B Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $incomeCatB = Category::where('user_id', $userB->id)->where('type', 'income')->firstOrFail();
    $expenseCatA = Category::where('user_id', $userA->id)->where('type', 'expense')->firstOrFail();
    $expenseCatB = Category::where('user_id', $userB->id)->where('type', 'expense')->firstOrFail();

    // Type mismatch: expense transaction with income category
    $this->actingAs($userB)->post(route('transactions.store'), [
        'wallet_id' => $walletB->id,
        'category_id' => $incomeCatB->id,
        'type' => 'expense',
        'amount' => '100.00',
        'idempotency_key' => 'mismatch-1',
    ])->assertSessionHasErrors('category_id');

    // IDOR: User B tries to spend from User A's wallet
    $this->actingAs($userB)->post(route('transactions.store'), [
        'wallet_id' => $walletA->id,
        'category_id' => $expenseCatB->id,
        'type' => 'expense',
        'amount' => '100.00',
        'idempotency_key' => 'idor-tx-wallet',
    ])->assertForbidden();

    // IDOR: User B tries to use User A's category
    $this->actingAs($userB)->post(route('transactions.store'), [
        'wallet_id' => $walletB->id,
        'category_id' => $expenseCatA->id,
        'type' => 'expense',
        'amount' => '100.00',
        'idempotency_key' => 'idor-tx-cat',
    ])->assertForbidden();

    // IDOR: User B tries to edit/archive User A's category
    $this->actingAs($userB)->patch(route('categories.update', $expenseCatA), ['name' => 'Pwned'])
        ->assertForbidden();
    $this->actingAs($userB)->post(route('categories.archive', $expenseCatA), ['archived' => true])
        ->assertForbidden();

    // User A creates transaction, User B tries to update/delete it
    $this->actingAs($userA)->post(route('transactions.store'), [
        'wallet_id' => $walletA->id,
        'category_id' => $expenseCatA->id,
        'type' => 'expense',
        'amount' => '150.00',
        'idempotency_key' => 'a-tx-1',
    ])->assertRedirect();

    $txA = Transaction::where('user_id', $userA->id)->firstOrFail();

    $this->actingAs($userB)->patch(route('transactions.update', $txA), [
        'wallet_id' => $walletB->id,
        'category_id' => $expenseCatB->id,
        'type' => 'expense',
        'amount' => '1.00',
    ])->assertForbidden();

    $this->actingAs($userB)->delete(route('transactions.destroy', $txA))
        ->assertForbidden();

    expect((string) $walletA->fresh()->current_balance)->toBe('850.00');
});

test('transactions and categories pages render cleanly with search and filters', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);
    app(CategoryService::class)->ensureDefaults($user);

    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);
    $expenseCat = Category::where('user_id', $user->id)->where('type', 'expense')->firstOrFail();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $cash->id,
        'category_id' => $expenseCat->id,
        'type' => 'expense',
        'amount' => '120.00',
        'note' => 'Rickshaw fare to Dhanmondi',
        'idempotency_key' => 'filter-tx-1',
    ])->assertRedirect();

    $this->actingAs($user)
        ->get(route('transactions.index', ['search' => 'Dhanmondi', 'type' => 'expense']))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertOk();
});
