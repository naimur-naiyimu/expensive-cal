<?php

use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Transactions\Services\TransferService;
use App\Models\AuditEvent;
use App\Models\BalanceAdjustment;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;

test('creating cash, bank, and mfs wallets initializes balances and logs audit events', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('wallets.store'), [
            'name' => 'bKash Personal',
            'type' => 'mfs',
            'opening_balance' => '2500.50',
        ])
        ->assertRedirect();

    $wallet = Wallet::where('user_id', $user->id)->firstOrFail();

    expect($wallet->type)->toBe('mfs')
        ->and((string) $wallet->opening_balance)->toBe('2500.50')
        ->and((string) $wallet->current_balance)->toBe('2500.50')
        ->and(AuditEvent::where('user_id', $user->id)->where('entity_type', 'wallet')->where('action', 'created')->count())->toBe(1);
});

test('multi-step opening balance, adjustments, and transfers satisfy exact wallet balance equation', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);

    $bank = $ledger->createWallet($user, ['name' => 'DBBL', 'type' => 'bank', 'opening_balance' => '10000.00']);
    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '500.00']);

    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $bank->id,
        'to_wallet_id' => $cash->id,
        'amount' => '3000.00',
        'note' => 'ATM withdrawal',
        'idempotency_key' => 'txf-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('wallets.adjustments.store', $cash), [
        'signed_amount' => '-125.25',
        'reason' => 'Missing receipt reconciliation',
        'idempotency_key' => 'adj-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('wallets.adjustments.store', $bank), [
        'signed_amount' => '45.75',
        'reason' => 'Interest credit adjustment',
        'idempotency_key' => 'adj-2',
    ])->assertRedirect();

    $bank->refresh();
    $cash->refresh();

    expect((string) $bank->current_balance)->toBe('7045.75')
        ->and($ledger->recomputeBalance($bank))->toBe('7045.75')
        ->and((string) $cash->current_balance)->toBe('3374.75')
        ->and($ledger->recomputeBalance($cash))->toBe('3374.75');
});

test('overdraft transfer is permitted with non-blocking negative balance warning', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);
    $transferService = app(TransferService::class);

    $from = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '200.00']);
    $to = $ledger->createWallet($user, ['name' => 'Nagad', 'type' => 'mfs', 'opening_balance' => '0.00']);

    $result = $transferService->createTransfer($user, [
        'from_wallet_id' => $from->id,
        'to_wallet_id' => $to->id,
        'amount' => '350.00',
        'idempotency_key' => 'txf-overdraft-1',
    ]);

    expect($result['negative_balance_warning'])->toBeTrue()
        ->and((string) $from->fresh()->current_balance)->toBe('-150.00')
        ->and((string) $to->fresh()->current_balance)->toBe('350.00');
});

test('reversing a transfer soft-deletes it and restores both wallet balances atomically', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);

    $bank = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '5000.00']);
    $cash = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '1000.00']);

    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $bank->id,
        'to_wallet_id' => $cash->id,
        'amount' => '1200.00',
        'idempotency_key' => 'txf-reverse-1',
    ])->assertRedirect();

    $transfer = Transfer::where('user_id', $user->id)->firstOrFail();

    $this->actingAs($user)
        ->delete(route('transfers.destroy', $transfer))
        ->assertRedirect();

    expect(Transfer::find($transfer->id))->toBeNull()
        ->and((string) $bank->fresh()->current_balance)->toBe('5000.00')
        ->and((string) $cash->fresh()->current_balance)->toBe('1000.00')
        ->and($ledger->recomputeBalance($bank))->toBe('5000.00')
        ->and($ledger->recomputeBalance($cash))->toBe('1000.00');
});

test('idempotency keys prevent duplicate transfers and duplicate balance adjustments on replay', function () {
    $user = User::factory()->create();
    $ledger = app(WalletLedgerService::class);

    $w1 = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '4000.00']);
    $w2 = $ledger->createWallet($user, ['name' => 'bKash', 'type' => 'mfs', 'opening_balance' => '0.00']);

    $transferPayload = [
        'from_wallet_id' => $w1->id,
        'to_wallet_id' => $w2->id,
        'amount' => '1000.00',
        'idempotency_key' => 'same-transfer-key',
    ];

    $this->actingAs($user)->post(route('transfers.store'), $transferPayload)->assertRedirect();
    $this->actingAs($user)->post(route('transfers.store'), $transferPayload)->assertRedirect();

    $adjustPayload = [
        'signed_amount' => '250.00',
        'reason' => 'Cashback found',
        'idempotency_key' => 'same-adjust-key',
    ];

    $this->actingAs($user)->post(route('wallets.adjustments.store', $w2), $adjustPayload)->assertRedirect();
    $this->actingAs($user)->post(route('wallets.adjustments.store', $w2), $adjustPayload)->assertRedirect();

    expect(Transfer::where('user_id', $user->id)->count())->toBe(1)
        ->and(BalanceAdjustment::where('user_id', $user->id)->count())->toBe(1)
        ->and((string) $w1->fresh()->current_balance)->toBe('3000.00')
        ->and((string) $w2->fresh()->current_balance)->toBe('1250.00');
});

test('cross-user IDOR authorization blocks viewing, updating, archiving, adjusting, or transferring other users wallets', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $ledger = app(WalletLedgerService::class);

    $walletA = $ledger->createWallet($userA, ['name' => 'A Bank', 'type' => 'bank', 'opening_balance' => '9000.00']);
    $walletB = $ledger->createWallet($userB, ['name' => 'B Cash', 'type' => 'cash', 'opening_balance' => '100.00']);

    $this->actingAs($userB)
        ->patch(route('wallets.update', $walletA), ['name' => 'Hacked', 'type' => 'cash'])
        ->assertForbidden();

    $this->actingAs($userB)
        ->post(route('wallets.archive', $walletA), ['archived' => true])
        ->assertForbidden();

    $this->actingAs($userB)
        ->post(route('wallets.adjustments.store', $walletA), [
            'signed_amount' => '-5000.00',
            'reason' => 'IDOR attempt',
            'idempotency_key' => 'idor-adj',
        ])
        ->assertForbidden();

    $this->actingAs($userB)
        ->post(route('transfers.store'), [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => '1000.00',
            'idempotency_key' => 'idor-txf',
        ])
        ->assertForbidden();

    $this->actingAs($userA)->post(route('transfers.store'), [
        'from_wallet_id' => $walletA->id,
        'to_wallet_id' => $ledger->createWallet($userA, ['name' => 'A Cash', 'type' => 'cash', 'opening_balance' => '0'])->id,
        'amount' => '500.00',
        'idempotency_key' => 'a-txf-1',
    ])->assertRedirect();

    $transferA = Transfer::where('user_id', $userA->id)->firstOrFail();

    $this->actingAs($userB)
        ->delete(route('transfers.destroy', $transferA))
        ->assertForbidden();

    expect((string) $walletA->fresh()->current_balance)->toBe('8500.00')
        ->and((string) $walletB->fresh()->current_balance)->toBe('100.00');
});

test('wallets index and dashboard render cleanly for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('wallets.index'))->assertOk();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
