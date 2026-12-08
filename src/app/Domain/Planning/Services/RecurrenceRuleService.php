<?php

namespace App\Domain\Planning\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Models\Category;
use App\Models\RecurrenceRule;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurrenceRuleService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function createRule(User $user, array $data): RecurrenceRule
    {
        return DB::transaction(function () use ($user, $data): RecurrenceRule {
            $wallet = Wallet::findOrFail((int) $data['wallet_id']);
            if ($wallet->user_id !== $user->id) {
                throw new AuthorizationException('Wallet does not belong to the authenticated user.');
            }
            if ($wallet->is_archived) {
                throw ValidationException::withMessages([
                    'wallet_id' => 'Cannot schedule recurrences on an archived wallet.',
                ]);
            }

            $category = Category::findOrFail((int) $data['category_id']);
            if ($category->user_id !== $user->id) {
                throw new AuthorizationException('Category does not belong to the authenticated user.');
            }
            if ($category->type !== $data['type']) {
                throw ValidationException::withMessages([
                    'category_id' => 'Selected category type does not match the recurrence type.',
                ]);
            }

            $amount = Money::normalize($data['amount']);
            if (Money::compare($amount, '0') <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount must be greater than zero.',
                ]);
            }

            $startDate = CarbonImmutable::parse($data['start_date'])->toDateString();
            $dayOfMonth = $data['frequency'] === 'monthly'
                ? (int) ($data['day_of_month'] ?? CarbonImmutable::parse($startDate)->day)
                : null;

            $rule = RecurrenceRule::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'category_id' => $category->id,
                'type' => $data['type'],
                'amount' => $amount,
                'frequency' => $data['frequency'],
                'interval_value' => (int) ($data['interval_value'] ?? 1),
                'day_of_month' => $dayOfMonth,
                'start_date' => $startDate,
                'end_date' => $data['end_date'] ?? null,
                'next_run_date' => $startDate,
                'note' => $data['note'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->auditLogger->log($user, 'recurrence_rule', $rule->id, 'created', [
                'frequency' => $rule->frequency,
                'amount' => $amount,
            ]);

            return $rule->load(['wallet:id,name,type', 'category:id,name,type,color']);
        });
    }

    public function updateRule(User $user, RecurrenceRule $rule, array $data): RecurrenceRule
    {
        return DB::transaction(function () use ($user, $rule, $data): RecurrenceRule {
            $locked = RecurrenceRule::whereKey($rule->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Recurrence rule does not belong to the authenticated user.');
            }

            $wallet = Wallet::findOrFail((int) $data['wallet_id']);
            if ($wallet->user_id !== $user->id) {
                throw new AuthorizationException('Wallet does not belong to the authenticated user.');
            }

            $category = Category::findOrFail((int) $data['category_id']);
            if ($category->user_id !== $user->id) {
                throw new AuthorizationException('Category does not belong to the authenticated user.');
            }
            if ($category->type !== $data['type']) {
                throw ValidationException::withMessages([
                    'category_id' => 'Selected category type does not match the recurrence type.',
                ]);
            }

            $amount = Money::normalize($data['amount']);
            $dayOfMonth = $data['frequency'] === 'monthly'
                ? (int) ($data['day_of_month'] ?? $locked->day_of_month ?? $locked->next_run_date->day)
                : null;

            $locked->fill([
                'wallet_id' => $wallet->id,
                'category_id' => $category->id,
                'type' => $data['type'],
                'amount' => $amount,
                'frequency' => $data['frequency'],
                'interval_value' => (int) ($data['interval_value'] ?? 1),
                'day_of_month' => $dayOfMonth,
                'end_date' => $data['end_date'] ?? null,
                'next_run_date' => $data['next_run_date'] ?? $locked->next_run_date->toDateString(),
                'note' => $data['note'] ?? null,
            ]);
            $locked->save();

            $this->auditLogger->log($user, 'recurrence_rule', $locked->id, 'updated');

            return $locked->refresh()->load(['wallet:id,name,type', 'category:id,name,type,color']);
        });
    }

    public function toggleActive(User $user, RecurrenceRule $rule, bool $active): RecurrenceRule
    {
        return DB::transaction(function () use ($user, $rule, $active): RecurrenceRule {
            $locked = RecurrenceRule::whereKey($rule->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Recurrence rule does not belong to the authenticated user.');
            }

            $locked->is_active = $active;
            $locked->save();

            $this->auditLogger->log($user, 'recurrence_rule', $locked->id, $active ? 'resumed' : 'paused');

            return $locked->refresh();
        });
    }

    public function deleteRule(User $user, RecurrenceRule $rule): void
    {
        DB::transaction(function () use ($user, $rule): void {
            $locked = RecurrenceRule::whereKey($rule->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Recurrence rule does not belong to the authenticated user.');
            }

            $id = $locked->id;
            $locked->delete();

            $this->auditLogger->log($user, 'recurrence_rule', $id, 'deleted');
        });
    }
}
