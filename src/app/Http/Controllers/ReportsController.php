<?php

namespace App\Http\Controllers;

use App\Domain\Reporting\Services\ReportingService;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function index(Request $request, ReportingService $reportingService): Response
    {
        $user = $request->user();

        $period = $request->query('period') === 'weekly' ? 'weekly' : 'monthly';
        $type = $request->query('type') === 'income' ? 'income' : 'expense';
        $walletId = $request->filled('wallet_id') ? (int) $request->query('wallet_id') : null;

        if ($walletId !== null) {
            $wallet = Wallet::findOrFail($walletId);
            $this->authorize('view', $wallet);
        }

        $comparison = $reportingService->periodComparison($user, $period, $walletId);
        $breakdown = $reportingService->categoryBreakdown(
            $user,
            $comparison['current_start'],
            $comparison['current_end'],
            $type,
            $walletId
        );
        $trend = $reportingService->monthlyTrend($user, 6, $walletId);

        return Inertia::render('Reports/Index', [
            'comparison' => [
                'period' => $comparison['period'],
                'current_label' => $comparison['current_label'],
                'previous_label' => $comparison['previous_label'],
                'current' => $comparison['current'],
                'previous' => $comparison['previous'],
                'income_delta_pct' => $comparison['income_delta_pct'],
                'expense_delta_pct' => $comparison['expense_delta_pct'],
            ],
            'breakdown' => $breakdown,
            'trend' => $trend,
            'filters' => [
                'period' => $period,
                'type' => $type,
                'wallet_id' => $walletId ? (string) $walletId : '',
            ],
            'wallets' => $user->wallets()->orderBy('is_archived')->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }
}
