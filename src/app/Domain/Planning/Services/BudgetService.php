<?php

namespace App\Domain\Planning\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Models\Budget;
use App\Models\BudgetRule;
use App\Models\Category;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function createBudget(User $user, array $data): Budget
    {
        return DB::transaction(function () use ($user, $data): Budget {
            $categoryId = $data['category_id'] ?? null;
            if ($categoryId !== null) {
                $category = Category::findOrFail((int) $categoryId);
                if ($category->user_id !== $user->id) {
                    throw new AuthorizationException('Category does not belong to the authenticated user.');
                }
                if ($category->type !== 'expense') {
                    throw ValidationException::withMessages([
                        'category_id' => 'Budgets can only track expense categories or overall spending.',
                    ]);
                }
            }

            $limit = Money::normalize($data['amount_limit']);
            if (Money::compare($limit, '0') <= 0) {
                throw ValidationException::withMessages([
                    'amount_limit' => 'Budget limit must be greater than zero.',
                ]);
            }

            $budget = Budget::create([
                'user_id' => $user->id,
                'category_id' => $categoryId,
                'name' => $data['name'],
                'period_type' => $data['period_type'],
                'amount_limit' => $limit,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'is_active' => $data['is_active'] ?? true,
            ]);

            BudgetRule::create([
                'budget_id' => $budget->id,
                'rollover_enabled' => (bool) ($data['rollover_enabled'] ?? false),
                'rollover_cap' => isset($data['rollover_cap']) && $data['rollover_cap'] !== ''
                    ? Money::normalize($data['rollover_cap'])
                    : null,
                'warning_threshold_pct' => (int) ($data['warning_threshold_pct'] ?? 80),
                'exceeded_threshold_pct' => (int) ($data['exceeded_threshold_pct'] ?? 100),
            ]);

            $this->auditLogger->log($user, 'budget', $budget->id, 'created', [
                'period_type' => $budget->period_type,
                'amount_limit' => $limit,
            ]);

            return $budget->load(['rule', 'category']);
        });
    }

    public function updateBudget(User $user, Budget $budget, array $data): Budget
    {
        return DB::transaction(function () use ($user, $budget, $data): Budget {
            $locked = Budget::whereKey($budget->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Budget does not belong to the authenticated user.');
            }

            $categoryId = $data['category_id'] ?? null;
            if ($categoryId !== null) {
                $category = Category::findOrFail((int) $categoryId);
                if ($category->user_id !== $user->id) {
                    throw new AuthorizationException('Category does not belong to the authenticated user.');
                }
                if ($category->type !== 'expense') {
                    throw ValidationException::withMessages([
                        'category_id' => 'Budgets can only track expense categories or overall spending.',
                    ]);
                }
            }

            $limit = Money::normalize($data['amount_limit']);

            $locked->fill([
                'category_id' => $categoryId,
                'name' => $data['name'],
                'period_type' => $data['period_type'],
                'amount_limit' => $limit,
                'start_date' => $data['start_date'] ?? $locked->start_date,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $locked->is_active,
            ]);
            $locked->save();

            BudgetRule::updateOrCreate(
                ['budget_id' => $locked->id],
                [
                    'rollover_enabled' => (bool) ($data['rollover_enabled'] ?? false),
                    'rollover_cap' => isset($data['rollover_cap']) && $data['rollover_cap'] !== ''
                        ? Money::normalize($data['rollover_cap'])
                        : null,
                    'warning_threshold_pct' => (int) ($data['warning_threshold_pct'] ?? 80),
                    'exceeded_threshold_pct' => (int) ($data['exceeded_threshold_pct'] ?? 100),
                ]
            );

            $this->auditLogger->log($user, 'budget', $locked->id, 'updated', [
                'amount_limit' => $limit,
            ]);

            return $locked->refresh()->load(['rule', 'category']);
        });
    }

    public function deleteBudget(User $user, Budget $budget): void
    {
        DB::transaction(function () use ($user, $budget): void {
            $locked = Budget::whereKey($budget->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Budget does not belong to the authenticated user.');
            }

            $id = $locked->id;
            $locked->delete();

            $this->auditLogger->log($user, 'budget', $id, 'deleted');
        });
    }
}
