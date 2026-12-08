<?php

namespace App\Domain\Transactions\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function createTransfer(User $user, array $data): array
    {
        $idempotencyKey = (string) $data['idempotency_key'];

        $existing = Transfer::where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            $fromWallet = Wallet::find($existing->from_wallet_id);

            return [
                'transfer' => $existing,
                'replayed' => true,
                'negative_balance_warning' => $fromWallet ? Money::isNegative($fromWallet->current_balance) : false,
            ];
        }

        $fromId = (int) $data['from_wallet_id'];
        $toId = (int) $data['to_wallet_id'];

        if ($fromId === $toId) {
            throw ValidationException::withMessages([
                'to_wallet_id' => 'Source and destination wallets must be different.',
            ]);
        }

        $amount = Money::normalize($data['amount']);
        if (Money::compare($amount, '0') <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Transfer amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($user, $fromId, $toId, $amount, $data, $idempotencyKey): array {
            $ids = [$fromId, $toId];
            sort($ids);

            $wallets = Wallet::whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromWallet = $wallets->get($fromId);
            $toWallet = $wallets->get($toId);

            if (! $fromWallet || ! $toWallet) {
                throw ValidationException::withMessages([
                    'from_wallet_id' => 'Selected wallet could not be found.',
                ]);
            }

            if ($fromWallet->user_id !== $user->id || $toWallet->user_id !== $user->id) {
                throw new AuthorizationException('You can only transfer between your own wallets.');
            }

            if ($fromWallet->is_archived || $toWallet->is_archived) {
                throw ValidationException::withMessages([
                    'from_wallet_id' => 'Transfers require active (non-archived) wallets.',
                ]);
            }

            $fromWallet->current_balance = Money::sub($fromWallet->current_balance, $amount);
            $toWallet->current_balance = Money::add($toWallet->current_balance, $amount);

            $fromWallet->save();
            $toWallet->save();

            $transfer = Transfer::create([
                'user_id' => $user->id,
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $amount,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'note' => $data['note'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->auditLogger->log($user, 'transfer', $transfer->id, 'transferred', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $amount,
            ]);

            return [
                'transfer' => $transfer,
                'replayed' => false,
                'negative_balance_warning' => Money::isNegative($fromWallet->current_balance),
            ];
        });
    }

    public function reverseTransfer(User $user, Transfer $transfer): void
    {
        DB::transaction(function () use ($user, $transfer): void {
            $lockedTransfer = Transfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($lockedTransfer->user_id !== $user->id) {
                throw new AuthorizationException('Transfer does not belong to the authenticated user.');
            }

            $ids = [$lockedTransfer->from_wallet_id, $lockedTransfer->to_wallet_id];
            sort($ids);

            $wallets = Wallet::whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromWallet = $wallets->get($lockedTransfer->from_wallet_id);
            $toWallet = $wallets->get($lockedTransfer->to_wallet_id);

            $amount = Money::normalize($lockedTransfer->amount);

            $fromWallet->current_balance = Money::add($fromWallet->current_balance, $amount);
            $toWallet->current_balance = Money::sub($toWallet->current_balance, $amount);

            $fromWallet->save();
            $toWallet->save();

            $lockedTransfer->delete();

            $this->auditLogger->log($user, 'transfer', $lockedTransfer->id, 'deleted', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $amount,
            ]);
        });
    }
}
