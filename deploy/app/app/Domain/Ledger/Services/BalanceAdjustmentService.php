<?php

namespace App\Domain\Ledger\Services;

use App\Models\BalanceAdjustment;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BalanceAdjustmentService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function createAdjustment(User $user, Wallet $wallet, array $data): array
    {
        $idempotencyKey = (string) $data['idempotency_key'];

        $existing = BalanceAdjustment::where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            $freshWallet = $wallet->fresh();

            return [
                'adjustment' => $existing,
                'replayed' => true,
                'negative_balance_warning' => Money::isNegative($freshWallet->current_balance),
            ];
        }

        $signedAmount = Money::normalize($data['signed_amount']);
        if (Money::compare($signedAmount, '0') === 0) {
            throw ValidationException::withMessages([
                'signed_amount' => 'Adjustment amount cannot be zero.',
            ]);
        }

        return DB::transaction(function () use ($user, $wallet, $data, $signedAmount, $idempotencyKey): array {
            $lockedWallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ($lockedWallet->user_id !== $user->id) {
                throw new AuthorizationException('Wallet does not belong to the authenticated user.');
            }

            if ($lockedWallet->is_archived) {
                throw ValidationException::withMessages([
                    'wallet_id' => 'Cannot adjust an archived wallet.',
                ]);
            }

            $lockedWallet->current_balance = Money::add($lockedWallet->current_balance, $signedAmount);
            $lockedWallet->save();

            $adjustment = BalanceAdjustment::create([
                'user_id' => $user->id,
                'wallet_id' => $lockedWallet->id,
                'signed_amount' => $signedAmount,
                'reason' => $data['reason'],
                'adjusted_at' => $data['adjusted_at'] ?? now(),
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->auditLogger->log($user, 'adjustment', $adjustment->id, 'adjusted', [
                'wallet_id' => $lockedWallet->id,
                'signed_amount' => $signedAmount,
            ]);

            return [
                'adjustment' => $adjustment,
                'replayed' => false,
                'negative_balance_warning' => Money::isNegative($lockedWallet->current_balance),
            ];
        });
    }
}
