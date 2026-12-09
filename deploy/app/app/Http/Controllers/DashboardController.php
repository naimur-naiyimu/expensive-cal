<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Services\SettingsService;
use App\Domain\Planning\Services\BudgetEvaluationService;
use App\Domain\Reporting\Services\ReportingService;
use App\Domain\Transactions\Services\CategoryService;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        SettingsService $settingsService,
        CategoryService $categoryService,
        BudgetEvaluationService $budgetEvaluationService,
        ReportingService $reportingService,
    ): Response {
        $user = $request->user();
        $settings = $settingsService->getOrCreateForUser($user);
        $categoryService->ensureDefaults($user);

        $walletOverview = $reportingService->walletOverview($user);
        $comparison = $reportingService->periodComparison($user, 'monthly');
        $topExpenseCategories = $reportingService->categoryBreakdown(
            $user,
            $comparison['current_start'],
            $comparison['current_end'],
            'expense'
        );

        $recentTransactions = Transaction::with(['wallet:id,name,type', 'category:id,name,type,color'])
            ->where('user_id', $user->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $budgetSummaries = collect($budgetEvaluationService->evaluateForUser($user))
            ->take(4)
            ->values();

        return Inertia::render('Dashboard', [
            'settings' => $settings,
            'wallets' => $walletOverview['wallets'],
            'totalOwned' => $walletOverview['total_owned'],
            'monthlySummary' => [
                'income' => $comparison['current']['income'],
                'expense' => $comparison['current']['expense'],
                'income_delta_pct' => $comparison['income_delta_pct'],
                'expense_delta_pct' => $comparison['expense_delta_pct'],
                'previous_label' => $comparison['previous_label'],
            ],
            'topCategories' => array_slice($topExpenseCategories['items'], 0, 5),
            'recentTransactions' => $recentTransactions,
            'budgetSummaries' => $budgetSummaries,
        ]);
    }
}
