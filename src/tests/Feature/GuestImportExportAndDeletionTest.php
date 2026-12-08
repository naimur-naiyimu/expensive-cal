<?php

use App\Domain\Identity\Services\SettingsService;
use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Reporting\Services\CsvExportService;
use App\Domain\Transactions\Services\CategoryService;
use App\Models\Category;
use App\Models\ExportJob;
use App\Models\GuestImportBatch;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Storage;

test('guest import migrates wallets, merges default category slugs, creates custom categories, and reconciles balances', function () {
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);

    $payload = [
        'idempotency_key' => 'guest-batch-001',
        'categories' => [
            ['local_id' => 'cat-food', 'name' => 'Food & Dining', 'slug' => 'food-dining', 'type' => 'expense'],
            ['local_id' => 'cat-custom', 'name' => 'Coaching Fees', 'slug' => 'coaching-fees', 'type' => 'expense'],
        ],
        'wallets' => [
            ['local_id' => 'w-bank', 'name' => 'DBBL Guest', 'type' => 'bank', 'opening_balance' => '10000.00'],
            ['local_id' => 'w-cash', 'name' => 'Pocket Guest', 'type' => 'cash', 'opening_balance' => '0.00'],
        ],
        'transactions' => [
            [
                'local_id' => 'tx-1',
                'wallet_local_id' => 'w-cash',
                'category_local_id' => 'cat-food',
                'type' => 'expense',
                'amount' => '350.00',
                'note' => 'Guest lunch',
            ],
            [
                'local_id' => 'tx-2',
                'wallet_local_id' => 'w-bank',
                'category_local_id' => 'cat-custom',
                'type' => 'expense',
                'amount' => '1200.00',
                'note' => 'Monthly coaching',
            ],
        ],
        'transfers' => [
            [
                'local_id' => 'txf-1',
                'from_wallet_local_id' => 'w-bank',
                'to_wallet_local_id' => 'w-cash',
                'amount' => '3000.00',
                'note' => 'ATM pull',
            ],
        ],
    ];

    $this->actingAs($user)->post(route('guest-import.store'), $payload)->assertRedirect();

    $batch = GuestImportBatch::where('user_id', $user->id)->firstOrFail();
    $bank = Wallet::where('user_id', $user->id)->where('name', 'DBBL Guest')->firstOrFail();
    $cash = Wallet::where('user_id', $user->id)->where('name', 'Pocket Guest')->firstOrFail();

    expect($batch->status)->toBe('completed')
        ->and($batch->wallets_imported)->toBe(2)
        ->and($batch->categories_imported)->toBe(1) // food-dining merged, coaching-fees created
        ->and($batch->transactions_imported)->toBe(2)
        ->and($batch->transfers_imported)->toBe(1)
        ->and((string) $bank->current_balance)->toBe('5800.00')
        ->and((string) $cash->current_balance)->toBe('2650.00')
        ->and($ledger->recomputeBalance($bank))->toBe('5800.00')
        ->and($ledger->recomputeBalance($cash))->toBe('2650.00');

    // Replay with same idempotency_key MUST NOT duplicate anything
    $this->actingAs($user)->post(route('guest-import.store'), $payload)->assertRedirect();

    expect(GuestImportBatch::where('user_id', $user->id)->count())->toBe(1)
        ->and(Wallet::where('user_id', $user->id)->count())->toBe(2)
        ->and(Transaction::where('user_id', $user->id)->count())->toBe(2)
        ->and(Transfer::where('user_id', $user->id)->count())->toBe(1);
});

test('csv export neutralizes spreadsheet formula injection prefixes and enforces download ownership', function () {
    Storage::fake('local');

    $userA = User::factory()->create();
    $userB = User::factory()->create();
    app(CategoryService::class)->ensureDefaults($userA);
    $ledger = app(WalletLedgerService::class);

    $walletA = $ledger->createWallet($userA, ['name' => '=HYPERLINK("http://evil")', 'type' => 'cash', 'opening_balance' => '5000.00']);
    $catA = Category::where('user_id', $userA->id)->where('type', 'expense')->firstOrFail();

    foreach (['=CMD|calc', '+1+1', '-2+3', '@SUM(A1:A2)', "\t=1", "\r+2"] as $idx => $payloadNote) {
        $this->actingAs($userA)->post(route('transactions.store'), [
            'wallet_id' => $walletA->id,
            'category_id' => $catA->id,
            'type' => 'expense',
            'amount' => '100.00',
            'note' => $payloadNote,
            'idempotency_key' => "csv-inj-{$idx}",
        ])->assertRedirect();
    }

    $this->actingAs($userA)->post(route('exports.store'), [])->assertRedirect();

    $job = ExportJob::where('user_id', $userA->id)->firstOrFail();
    expect($job->row_count)->toBe(6);

    $csv = Storage::disk('local')->get($job->file_path);

    expect($csv)->toContain("'=CMD|calc")
        ->and($csv)->toContain("'+1+1")
        ->and($csv)->toContain("'-2+3")
        ->and($csv)->toContain("'@SUM(A1:A2)")
        ->and($csv)->toContain("'=HYPERLINK(");

    expect(CsvExportService::sanitizeCell("\t=1"))->toBe("'\t=1")
        ->and(CsvExportService::sanitizeCell("\r+2"))->toBe("'\r+2");

    // Cross-user IDOR blocked on download & delete
    $this->actingAs($userB)->get(route('exports.download', $job))->assertForbidden();
    $this->actingAs($userB)->delete(route('exports.destroy', $job))->assertForbidden();

    // Owner can download
    $this->actingAs($userA)->get(route('exports.download', $job))->assertOk();
});

test('account deletion cleanly removes RESTRICT-linked financial records and stored export files for password and oauth users', function () {
    Storage::fake('local');

    // 1. Password user with wallet, transaction, transfer, and export file
    $user = User::factory()->create();
    app(SettingsService::class)->getOrCreateForUser($user);
    app(CategoryService::class)->ensureDefaults($user);
    $ledger = app(WalletLedgerService::class);

    $w1 = $ledger->createWallet($user, ['name' => 'Bank', 'type' => 'bank', 'opening_balance' => '5000.00']);
    $w2 = $ledger->createWallet($user, ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => '0.00']);
    $cat = Category::where('user_id', $user->id)->where('type', 'expense')->firstOrFail();

    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $w1->id,
        'to_wallet_id' => $w2->id,
        'amount' => '1000.00',
        'idempotency_key' => 'del-txf-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('transactions.store'), [
        'wallet_id' => $w2->id,
        'category_id' => $cat->id,
        'type' => 'expense',
        'amount' => '200.00',
        'idempotency_key' => 'del-tx-1',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('exports.store'), [])->assertRedirect();
    $exportPath = ExportJob::where('user_id', $user->id)->firstOrFail()->file_path;
    expect(Storage::disk('local')->exists($exportPath))->toBeTrue();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($user->id))->toBeNull()
        ->and(Wallet::where('user_id', $user->id)->count())->toBe(0)
        ->and(Transaction::withTrashed()->where('user_id', $user->id)->count())->toBe(0)
        ->and(Transfer::withTrashed()->where('user_id', $user->id)->count())->toBe(0)
        ->and(Storage::disk('local')->exists($exportPath))->toBeFalse();

    // 2. Google OAuth passwordless user deleting with DELETE confirmation
    $oauthUser = User::factory()->create(['password' => null, 'google_id' => 'g-del-1']);
    app(SettingsService::class)->getOrCreateForUser($oauthUser);

    $this->actingAs($oauthUser)
        ->delete(route('profile.destroy'), ['confirmation' => 'DELETE'])
        ->assertRedirect('/');

    expect(User::find($oauthUser->id))->toBeNull();
});

test('guest mode, guest import, and exports pages render cleanly', function () {
    $this->get(route('guest.entry'))->assertOk();

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('guest-import.index'))->assertOk();
    $this->actingAs($user)->get(route('exports.index'))->assertOk();
});
