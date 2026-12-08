<?php

namespace App\Http\Controllers;

use App\Domain\Planning\Services\BudgetEvaluationService;
use App\Domain\Planning\Services\BudgetService;
use App\Domain\Transactions\Services\CategoryService;
use App\Http\Requests\StoreBudgetRequest;
use App\Http\Requests\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(
        Request $request,
        BudgetEvaluationService $evaluationService,
        CategoryService $categoryService,
    ): Response {
        $user = $request->user();
        $categoryService->ensureDefaults($user);

        $budgets = $user->budgets()
            ->with(['rule', 'category'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (Budget $budget): array => $evaluationService->evaluateBudget($budget));

        $expenseCategories = $user->categories()
            ->where('type', 'expense')
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name', 'color']);

        return Inertia::render('Budgets/Index', [
            'budgets' => $budgets,
            'expenseCategories' => $expenseCategories,
        ]);
    }

    public function store(StoreBudgetRequest $request, BudgetService $budgetService): RedirectResponse
    {
        if ($request->filled('category_id')) {
            $category = Category::findOrFail($request->integer('category_id'));
            $this->authorize('view', $category);
        }

        $budgetService->createBudget($request->user(), $request->validated());

        return back()->with('status', 'Budget created.');
    }

    public function update(
        UpdateBudgetRequest $request,
        Budget $budget,
        BudgetService $budgetService,
    ): RedirectResponse {
        $this->authorize('update', $budget);

        if ($request->filled('category_id')) {
            $category = Category::findOrFail($request->integer('category_id'));
            $this->authorize('view', $category);
        }

        $budgetService->updateBudget($request->user(), $budget, $request->validated());

        return back()->with('status', 'Budget updated.');
    }

    public function destroy(Budget $budget, BudgetService $budgetService): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $budgetService->deleteBudget(request()->user(), $budget);

        return back()->with('status', 'Budget deleted.');
    }
}
