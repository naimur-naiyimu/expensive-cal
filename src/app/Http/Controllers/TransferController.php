<?php

namespace App\Http\Controllers;

use App\Domain\Transactions\Services\TransferService;
use App\Http\Requests\StoreTransferRequest;
use App\Models\Transfer;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;

class TransferController extends Controller
{
    public function store(StoreTransferRequest $request, TransferService $transferService): RedirectResponse
    {
        $fromWallet = Wallet::findOrFail($request->integer('from_wallet_id'));
        $toWallet = Wallet::findOrFail($request->integer('to_wallet_id'));

        $this->authorize('view', $fromWallet);
        $this->authorize('view', $toWallet);

        $result = $transferService->createTransfer($request->user(), $request->validated());

        $message = $result['negative_balance_warning']
            ? 'Transfer recorded. Note: source wallet now has a negative balance.'
            : 'Transfer recorded.';

        return back()->with('status', $message);
    }

    public function destroy(Transfer $transfer, TransferService $transferService): RedirectResponse
    {
        $this->authorize('delete', $transfer);

        $transferService->reverseTransfer(request()->user(), $transfer);

        return back()->with('status', 'Transfer reversed.');
    }
}
