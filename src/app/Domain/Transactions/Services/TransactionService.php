<?php

namespace App\Domain\Transactions\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Domain\Planning\Services\BudgetEvaluationService;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly BudgetEvaluationService $budgetEvaluationService,
    ) {}

    public function createTransaction(User $user, array $data): array
    {
        $idempotencyKey = (string) $data['idempotency_key'];

        $existing = Transaction::where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            $wallet = Wallet::find($existing->wallet_id);

            return [
                'transaction' => $existing,
                'replayed' => true,
                'negative_balance_warning' => $wallet ? Money::isNegative($wallet->current_balance) : false,
            ];
        }

        $amount = Money::normalize($data['amount']);
        if (Money::compare($amount, '0') <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Transaction amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $amount, $idempotencyKey): array {
            $wallet = Wallet::whereKey((int) $data['wallet_id'])->lockForUpdate()->firstOrFail();
            if ($wallet->user_id !== $user->id) {
                throw new AuthorizationException('Wallet does not belong to the authenticated user.');
            }
            if ($wallet->is_archived) {
                throw ValidationException::withMessages([
                    'wallet_id' => 'Cannot record a transaction in an archived wallet.',
                ]);
            }

            $category = Category::findOrFail((int) $data['category_id']);
            if ($category->user_id !== $user->id) {
                throw new AuthorizationException('Category does not belong to the authenticated user.');
            }
            if ($category->is_archived) {
                throw ValidationException::withMessages([
                    'category_id' => 'Cannot select an archived category.',
                ]);
            }
            if ($category->type !== $data['type']) {
                throw ValidationException::withMessages([
                    'category_id' => 'Selected category type does not match the transaction type.',
                ]);
            }

            $wallet->current_balance = $data['type'] === 'income'
                ? Money::add($wallet->current_balance, $amount)
                : Money::sub($wallet->current_balance, $amount);
            $wallet->save();

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'category_id' => $category->id,
                'recurrence_rule_id' => $data['recurrence_rule_id'] ?? null,
                'guest_import_batch_id' => $data['guest_import_batch_id'] ?? null,
                'type' => $data['type'],
                'amount' => $amount,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'occurrence_date' => $data['occurrence_date'] ?? null,
                'note' => $data['note'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->auditLogger->log($user, 'transaction', $transaction->id, 'created', [
                'wallet_id' => $wallet->id,
                'category_id' => $category->id,
                'type' => $transaction->type,
                'amount' => $amount,
            ]);

            if ($transaction->type === 'expense') {
                $this->budgetEvaluationService->evaluateForUser($user, $transaction->occurred_at);
            }

            return [
                'transaction' => $transaction,
                'replayed' => false,
                'negative_balance_warning' => Money::isNegative($wallet->current_balance),
            ];
        });
    }

    public function updateTransaction(User $user, Transaction $transaction, array $data): array
    {
        $newAmount = Money::normalize($data['amount']);
        if (Money::compare($newAmount, '0') <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Transaction amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($user, $transaction, $data, $newAmount): array {
            $lockedTx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTx->user_id !== $user->id) {
                throw new AuthorizationException('Transaction does not belong to the authenticated user.');
            }

            $oldWalletId = $lockedTx->wallet_id;
            $newWalletId = (int) $data['wallet_id'];

            $walletIds = array_values(array_unique([$oldWalletId, $newWalletId]));
            sort($walletIds);

            $wallets = Wallet::whereIn('id', $walletIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $oldWallet = $wallets->get($oldWalletId);
            $newWallet = $wallets->get($newWalletId);

            if (! $oldWallet || ! $newWallet || $newWallet->user_id !== $user->id) {
                throw new AuthorizationException('Target wallet does not belong to the authenticated user.');
            }
            if ($newWalletId !== $oldWalletId && $newWallet->is_archived) {
                throw ValidationException::withMessages([
                    'wallet_id' => 'Cannot move a transaction into an archived wallet.',
                ]);
            }

            $category = Category::findOrFail((int) $data['category_id']);
            if ($category->user_id !== $user->id) {
                throw new AuthorizationException('Category does not belong to the authenticated user.');
            }
            if ($category->id !== $lockedTx->category_id && $category->is_archived) {
                throw ValidationException::withMessages([
                    'category_id' => 'Cannot select an archived category.',
                ]);
            }
            if ($category->type !== $data['type']) {
                throw ValidationException::withMessages([
                    'category_id' => 'Selected category type does not match the transaction type.',
                ]);
            }

            // Reverse previous ledger impact on old wallet
            $oldAmount = Money::normalize($lockedTx->amount);
            $oldWallet->current_balance = $lockedTx->type === 'income'
                ? Money::sub($oldWallet->current_balance, $oldAmount)
                : Money::add($oldWallet->current_balance, $oldAmount);
            $oldWallet->save();

            // Apply updated ledger impact on new wallet
            $newWallet->current_balance = $data['type'] === 'income'
                ? Money::add($newWallet->current_balance, $newAmount)
                : Money::sub($newWallet->current_balance, $newAmount);
            $newWallet->save();

            $lockedTx->fill([
                'wallet_id' => $newWallet->id,
                'category_id' => $category->id,
                'type' => $data['type'],
                'amount' => $newAmount,
                'occurred_at' => $data['occurred_at'] ?? $lockedTx->occurred_at,
                'note' => $data['note'] ?? null,
            ]);
            $lockedTx->save();

            $this->auditLogger->log($user, 'transaction', $lockedTx->id, 'updated', [
                'wallet_id' => $newWallet->id,
                'type' => $lockedTx->type,
                'amount' => $newAmount,
            ]);

            if ($lockedTx->type === 'expense') {
                $this->budgetEvaluationService->evaluateForUser($user, $lockedTx->occurred_at);
            }

            return [
                'transaction' => $lockedTx->refresh(),
                'negative_balance_warning' => Money::isNegative($newWallet->current_balance),
            ];
        });
    }

    public function deleteTransaction(User $user, Transaction $transaction): void
    {
        DB::transaction(function () use ($user, $transaction): void {
            $lockedTx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTx->user_id !== $user->id) {
                throw new AuthorizationException('Transaction does not belong to the authenticated user.');
            }

            $wallet = Wallet::whereKey($lockedTx->wallet_id)->lockForUpdate()->firstOrFail();
            $amount = Money::normalize($lockedTx->amount);

            $wallet->current_balance = $lockedTx->type === 'income'
                ? Money::sub($wallet->current_balance, $amount)
                : Money::add($wallet->current_balance, $amount);
            $wallet->save();

            $lockedTx->delete();

            $this->auditLogger->log($user, 'transaction', $lockedTx->id, 'deleted', [
                'wallet_id' => $wallet->id,
                'type' => $lockedTx->type,
                'amount' => $amount,
            ]);
        });
    }
}
