<?php

namespace App\Http\Controllers;

use App\Domain\Transactions\Services\CategoryService;
use App\Domain\Transactions\Services\TransactionService;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request, CategoryService $categoryService): Response
    {
        $user = $request->user();
        $categoryService->ensureDefaults($user);

        $filters = $request->only(['search', 'type', 'wallet_id', 'category_id', 'date_from', 'date_to']);

        $baseQuery = Transaction::query()
            ->where('user_id', $user->id)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['wallet_id'] ?? null, fn ($q, $walletId) => $q->where('wallet_id', (int) $walletId))
            ->when($filters['category_id'] ?? null, fn ($q, $catId) => $q->where('category_id', (int) $catId))
            ->when($filters['date_from'] ?? null, fn ($q, $from) => $q->whereDate('occurred_at', '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($q, $to) => $q->whereDate('occurred_at', '<=', $to))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('note', 'like', "%{$search}%"));

        $incomeSum = (clone $baseQuery)->where('type', 'income')->sum('amount') ?? '0';
        $expenseSum = (clone $baseQuery)->where('type', 'expense')->sum('amount') ?? '0';

        $transactions = $baseQuery
            ->with(['wallet:id,name,type', 'category:id,name,type,color'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'summary' => [
                'income' => Money::normalize((string) $incomeSum),
                'expense' => Money::normalize((string) $expenseSum),
            ],
            'wallets' => $user->wallets()->orderBy('is_archived')->orderBy('name')->get(['id', 'name', 'type', 'is_archived']),
            'categories' => $user->categories()->orderBy('is_archived')->orderBy('name')->get(['id', 'name', 'type', 'color', 'is_archived']),
        ]);
    }

    public function store(StoreTransactionRequest $request, TransactionService $transactionService): RedirectResponse
    {
        $wallet = Wallet::findOrFail($request->integer('wallet_id'));
        $category = Category::findOrFail($request->integer('category_id'));

        $this->authorize('view', $wallet);
        $this->authorize('view', $category);

        $result = $transactionService->createTransaction($request->user(), $request->validated());

        $message = $result['negative_balance_warning']
            ? 'Transaction saved. Note: wallet balance is now negative.'
            : 'Transaction saved.';

        return back()->with('status', $message);
    }

    public function update(
        UpdateTransactionRequest $request,
        Transaction $transaction,
        TransactionService $transactionService,
    ): RedirectResponse {
        $this->authorize('update', $transaction);

        $wallet = Wallet::findOrFail($request->integer('wallet_id'));
        $category = Category::findOrFail($request->integer('category_id'));

        $this->authorize('view', $wallet);
        $this->authorize('view', $category);

        $result = $transactionService->updateTransaction($request->user(), $transaction, $request->validated());

        $message = $result['negative_balance_warning']
            ? 'Transaction updated. Note: wallet balance is now negative.'
            : 'Transaction updated.';

        return back()->with('status', $message);
    }

    public function destroy(Transaction $transaction, TransactionService $transactionService): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $transactionService->deleteTransaction(request()->user(), $transaction);

        return back()->with('status', 'Transaction deleted and balance restored.');
    }
}
