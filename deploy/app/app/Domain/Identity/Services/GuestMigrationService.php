<?php

namespace App\Domain\Identity\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Domain\Ledger\Services\WalletLedgerService;
use App\Domain\Transactions\Services\CategoryService;
use App\Domain\Transactions\Services\TransactionService;
use App\Domain\Transactions\Services\TransferService;
use App\Models\Category;
use App\Models\GuestImportBatch;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuestMigrationService
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly WalletLedgerService $walletLedgerService,
        private readonly TransactionService $transactionService,
        private readonly TransferService $transferService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function importBatch(User $user, array $payload): array
    {
        $idempotencyKey = (string) $payload['idempotency_key'];

        $existing = GuestImportBatch::where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing && $existing->status === 'completed') {
            return [
                'batch' => $existing,
                'replayed' => true,
            ];
        }

        return DB::transaction(function () use ($user, $payload, $idempotencyKey): array {
            $this->categoryService->ensureDefaults($user);

            $batch = GuestImportBatch::create([
                'user_id' => $user->id,
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending',
            ]);

            $categoryMap = [];
            $categoriesImported = 0;

            foreach ($payload['categories'] ?? [] as $gCat) {
                $localId = (string) $gCat['local_id'];
                $type = $gCat['type'] === 'income' ? 'income' : 'expense';
                $slug = Str::slug((string) ($gCat['slug'] ?? $gCat['name'])) ?: 'category';

                $matched = Category::where('user_id', $user->id)
                    ->where('type', $type)
                    ->where('slug', $slug)
                    ->first();

                if ($matched) {
                    $categoryMap[$localId] = $matched->id;
                } else {
                    $created = $this->categoryService->createCategory($user, [
                        'name' => $gCat['name'],
                        'type' => $type,
                        'color' => $gCat['color'] ?? '#10b981',
                    ]);
                    $categoryMap[$localId] = $created->id;
                    $categoriesImported++;
                }
            }

            $walletMap = [];
            $walletsImported = 0;

            foreach ($payload['wallets'] ?? [] as $gWallet) {
                $localId = (string) $gWallet['local_id'];
                $wallet = $this->walletLedgerService->createWallet($user, [
                    'name' => $gWallet['name'],
                    'type' => $gWallet['type'],
                    'opening_balance' => (string) $gWallet['opening_balance'],
                ]);
                $walletMap[$localId] = $wallet->id;
                $walletsImported++;
            }

            $transactionsImported = 0;
            foreach ($payload['transactions'] ?? [] as $gTx) {
                $localId = (string) $gTx['local_id'];
                $walletId = $walletMap[(string) $gTx['wallet_local_id']] ?? null;
                $categoryId = $categoryMap[(string) $gTx['category_local_id']] ?? null;

                if (! $walletId || ! $categoryId) {
                    throw ValidationException::withMessages([
                        'transactions' => "Guest transaction {$localId} references an unknown wallet or category.",
                    ]);
                }

                $this->transactionService->createTransaction($user, [
                    'wallet_id' => $walletId,
                    'category_id' => $categoryId,
                    'guest_import_batch_id' => $batch->id,
                    'type' => $gTx['type'],
                    'amount' => (string) $gTx['amount'],
                    'occurred_at' => $gTx['occurred_at'] ?? now(),
                    'note' => $gTx['note'] ?? null,
                    'idempotency_key' => "guest:{$batch->id}:{$localId}",
                ]);
                $transactionsImported++;
            }

            $transfersImported = 0;
            foreach ($payload['transfers'] ?? [] as $gTxf) {
                $localId = (string) $gTxf['local_id'];
                $fromId = $walletMap[(string) $gTxf['from_wallet_local_id']] ?? null;
                $toId = $walletMap[(string) $gTxf['to_wallet_local_id']] ?? null;

                if (! $fromId || ! $toId) {
                    throw ValidationException::withMessages([
                        'transfers' => "Guest transfer {$localId} references an unknown wallet.",
                    ]);
                }

                $res = $this->transferService->createTransfer($user, [
                    'from_wallet_id' => $fromId,
                    'to_wallet_id' => $toId,
                    'amount' => (string) $gTxf['amount'],
                    'occurred_at' => $gTxf['occurred_at'] ?? now(),
                    'note' => $gTxf['note'] ?? null,
                    'idempotency_key' => "guest-txf:{$batch->id}:{$localId}",
                ]);

                $res['transfer']->forceFill(['guest_import_batch_id' => $batch->id])->save();
                $transfersImported++;
            }

            // Verify wallet balance invariant on all imported wallets
            foreach ($walletMap as $walletId) {
                $w = Wallet::findOrFail($walletId);
                $recomputed = $this->walletLedgerService->recomputeBalance($w);
                if ($recomputed !== (string) $w->current_balance) {
                    throw new \RuntimeException("Ledger invariant mismatch after guest import on wallet {$w->id}.");
                }
            }

            $batch->forceFill([
                'status' => 'completed',
                'wallets_imported' => $walletsImported,
                'categories_imported' => $categoriesImported,
                'transactions_imported' => $transactionsImported,
                'transfers_imported' => $transfersImported,
                'completed_at' => now(),
            ])->save();

            $this->auditLogger->log($user, 'guest_import', $batch->id, 'imported', [
                'wallets' => $walletsImported,
                'categories' => $categoriesImported,
                'transactions' => $transactionsImported,
                'transfers' => $transfersImported,
            ]);

            return [
                'batch' => $batch->refresh(),
                'replayed' => false,
            ];
        });
    }
}
