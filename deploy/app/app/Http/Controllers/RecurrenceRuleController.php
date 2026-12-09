<?php

namespace App\Http\Controllers;

use App\Domain\Planning\Services\RecurrenceRuleService;
use App\Domain\Transactions\Services\CategoryService;
use App\Http\Requests\StoreRecurrenceRuleRequest;
use App\Http\Requests\UpdateRecurrenceRuleRequest;
use App\Models\Category;
use App\Models\RecurrenceRule;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecurrenceRuleController extends Controller
{
    public function index(Request $request, CategoryService $categoryService): Response
    {
        $user = $request->user();
        $categoryService->ensureDefaults($user);

        $rules = $user->recurrenceRules()
            ->with(['wallet:id,name,type', 'category:id,name,type,color'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->get();

        return Inertia::render('Recurring/Index', [
            'rules' => $rules,
            'wallets' => $user->wallets()->where('is_archived', false)->orderBy('name')->get(['id', 'name', 'type']),
            'categories' => $user->categories()->where('is_archived', false)->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    public function store(StoreRecurrenceRuleRequest $request, RecurrenceRuleService $service): RedirectResponse
    {
        $wallet = Wallet::findOrFail($request->integer('wallet_id'));
        $category = Category::findOrFail($request->integer('category_id'));

        $this->authorize('view', $wallet);
        $this->authorize('view', $category);

        $service->createRule($request->user(), $request->validated());

        return back()->with('status', 'Recurring schedule created.');
    }

    public function update(
        UpdateRecurrenceRuleRequest $request,
        RecurrenceRule $recurrenceRule,
        RecurrenceRuleService $service,
    ): RedirectResponse {
        $this->authorize('update', $recurrenceRule);

        $wallet = Wallet::findOrFail($request->integer('wallet_id'));
        $category = Category::findOrFail($request->integer('category_id'));

        $this->authorize('view', $wallet);
        $this->authorize('view', $category);

        $service->updateRule($request->user(), $recurrenceRule, $request->validated());

        return back()->with('status', 'Recurring schedule updated.');
    }

    public function toggle(
        Request $request,
        RecurrenceRule $recurrenceRule,
        RecurrenceRuleService $service,
    ): RedirectResponse {
        $this->authorize('update', $recurrenceRule);

        $active = $request->boolean('is_active', ! $recurrenceRule->is_active);
        $service->toggleActive($request->user(), $recurrenceRule, $active);

        return back()->with('status', $active ? 'Schedule resumed.' : 'Schedule paused.');
    }

    public function destroy(RecurrenceRule $recurrenceRule, RecurrenceRuleService $service): RedirectResponse
    {
        $this->authorize('delete', $recurrenceRule);

        $service->deleteRule(request()->user(), $recurrenceRule);

        return back()->with('status', 'Recurring schedule deleted.');
    }
}
