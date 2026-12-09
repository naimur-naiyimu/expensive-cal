<?php

namespace App\Domain\Ledger\Services;

use App\Models\BalanceAdjustment;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WalletLedgerService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function createWallet(User $user, array $data): Wallet
    {
        return DB::transaction(function () use ($user, $data): Wallet {
            $opening = Money::normalize($data['opening_balance'] ?? '0');

            $wallet = Wallet::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'type' => $data['type'],
                'opening_balance' => $opening,
                'current_balance' => $opening,
                'color' => $data['color'] ?? null,
                'icon' => $data['icon'] ?? null,
                'is_archived' => false,
            ]);

            $this->auditLogger->log($user, 'wallet', $wallet->id, 'created', [
                'type' => $wallet->type,
                'opening_balance' => $opening,
            ]);

            return $wallet;
        });
    }

    public function updateWallet(User $user, Wallet $wallet, array $data): Wallet
    {
        return DB::transaction(function () use ($user, $wallet, $data): Wallet {
            $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Wallet does not belong to the authenticated user.');
            }

            $oldOpening = Money::normalize($locked->opening_balance);
            $newOpening = array_key_exists('opening_balance', $data)
                ? Money::normalize($data['opening_balance'])
                : $oldOpening;

            $delta = Money::sub($newOpening, $oldOpening);
            $newBalance = Money::add($locked->current_balance, $delta);

            $locked->fill([
                'name' => $data['name'],
                'type' => $data['type'],
                'opening_balance' => $newOpening,
                'current_balance' => $newBalance,
                'color' => $data['color'] ?? $locked->color,
                'icon' => $data['icon'] ?? $locked->icon,
            ]);
            $locked->save();

            $this->auditLogger->log($user, 'wallet', $locked->id, 'updated', [
                'opening_delta' => $delta,
            ]);

            return $locked->refresh();
        });
    }

    public function setArchived(User $user, Wallet $wallet, bool $archived): Wallet
    {
        return DB::transaction(function () use ($user, $wallet, $archived): Wallet {
            $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Wallet does not belong to the authenticated user.');
            }

            $locked->is_archived = $archived;
            $locked->save();

            $this->auditLogger->log($user, 'wallet', $locked->id, $archived ? 'archived' : 'unarchived');

            return $locked->refresh();
        });
    }

    public function getBreakdown(Wallet $wallet): array
    {
        $opening = Money::normalize($wallet->opening_balance);

        $transfersIn = (string) (Transfer::where('to_wallet_id', $wallet->id)->sum('amount') ?? '0');
        $transfersOut = (string) (Transfer::where('from_wallet_id', $wallet->id)->sum('amount') ?? '0');
        $adjustments = (string) (BalanceAdjustment::where('wallet_id', $wallet->id)->sum('signed_amount') ?? '0');

        $income = '0.00';
        $expenses = '0.00';

        if (Schema::hasTable('transactions')) {
            $income = (string) (DB::table('transactions')
                ->where('wallet_id', $wallet->id)
                ->whereNull('deleted_at')
                ->where('type', 'income')
                ->sum('amount') ?? '0');

            $expenses = (string) (DB::table('transactions')
                ->where('wallet_id', $wallet->id)
                ->whereNull('deleted_at')
                ->where('type', 'expense')
                ->sum('amount') ?? '0');
        }

        $computed = Money::add($opening, Money::normalize($income));
        $computed = Money::sub($computed, Money::normalize($expenses));
        $computed = Money::add($computed, Money::normalize($transfersIn));
        $computed = Money::sub($computed, Money::normalize($transfersOut));
        $computed = Money::add($computed, Money::normalize($adjustments));

        return [
            'opening_balance' => $opening,
            'income' => Money::normalize($income),
            'expenses' => Money::normalize($expenses),
            'transfers_in' => Money::normalize($transfersIn),
            'transfers_out' => Money::normalize($transfersOut),
            'adjustments' => Money::normalize($adjustments),
            'computed_balance' => $computed,
        ];
    }

    public function recomputeBalance(Wallet $wallet): string
    {
        return $this->getBreakdown($wallet)['computed_balance'];
    }
}
