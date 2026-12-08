<?php

namespace App\Http\Controllers;

use App\Domain\Ledger\Services\WalletLedgerService;
use App\Http\Requests\StoreWalletRequest;
use App\Http\Requests\UpdateWalletRequest;
use App\Models\BalanceAdjustment;
use App\Models\Transfer;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function index(Request $request, WalletLedgerService $walletLedgerService): Response
    {
        $user = $request->user();

        $wallets = $user->wallets()
            ->orderBy('is_archived')
            ->orderBy('name')
            ->get()
            ->map(function (Wallet $wallet) use ($walletLedgerService): array {
                return [
                    ...$wallet->toArray(),
                    'breakdown' => $walletLedgerService->getBreakdown($wallet),
                ];
            });

        $totalOwned = '0.00';
        foreach ($wallets as $w) {
            if (! $w['is_archived']) {
                $totalOwned = Money::add($totalOwned, (string) $w['current_balance']);
            }
        }

        $recentTransfers = Transfer::with(['fromWallet:id,name,type', 'toWallet:id,name,type'])
            ->where('user_id', $user->id)
            ->latest('occurred_at')
            ->limit(15)
            ->get();

        $recentAdjustments = BalanceAdjustment::with('wallet:id,name,type')
            ->where('user_id', $user->id)
            ->latest('adjusted_at')
            ->limit(15)
            ->get();

        return Inertia::render('Wallets/Index', [
            'wallets' => $wallets,
            'totalOwned' => $totalOwned,
            'recentTransfers' => $recentTransfers,
            'recentAdjustments' => $recentAdjustments,
        ]);
    }

    public function store(StoreWalletRequest $request, WalletLedgerService $walletLedgerService): RedirectResponse
    {
        $walletLedgerService->createWallet($request->user(), $request->validated());

        return back()->with('status', 'Wallet created.');
    }

    public function update(
        UpdateWalletRequest $request,
        Wallet $wallet,
        WalletLedgerService $walletLedgerService,
    ): RedirectResponse {
        $this->authorize('update', $wallet);

        $walletLedgerService->updateWallet($request->user(), $wallet, $request->validated());

        return back()->with('status', 'Wallet updated.');
    }

    public function archive(Request $request, Wallet $wallet, WalletLedgerService $walletLedgerService): RedirectResponse
    {
        $this->authorize('update', $wallet);

        $archived = $request->boolean('archived', ! $wallet->is_archived);
        $walletLedgerService->setArchived($request->user(), $wallet, $archived);

        return back()->with('status', $archived ? 'Wallet archived.' : 'Wallet restored.');
    }
}
