<?php

namespace App\Http\Controllers;

use App\Domain\Ledger\Services\BalanceAdjustmentService;
use App\Http\Requests\StoreBalanceAdjustmentRequest;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;

class BalanceAdjustmentController extends Controller
{
    public function store(
        StoreBalanceAdjustmentRequest $request,
        Wallet $wallet,
        BalanceAdjustmentService $adjustmentService,
    ): RedirectResponse {
        $this->authorize('update', $wallet);

        $result = $adjustmentService->createAdjustment($request->user(), $wallet, $request->validated());

        $message = $result['negative_balance_warning']
            ? 'Balance adjusted. Note: this wallet now has a negative balance.'
            : 'Balance adjusted.';

        return back()->with('status', $message);
    }
}
