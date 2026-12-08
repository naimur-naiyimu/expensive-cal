<?php

namespace App\Domain\Planning\Services;

use App\Domain\Identity\Services\SettingsService;
use App\Domain\Ledger\Services\AuditLogger;
use App\Domain\Transactions\Services\TransactionService;
use App\Models\RecurrenceRule;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RecurringGenerationService
{
    public const MAX_CATCHUP_CYCLES = 90;

    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly SettingsService $settingsService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function processDueRules(?CarbonInterface $referenceNow = null): array
    {
        $now = $referenceNow ? CarbonImmutable::instance($referenceNow) : CarbonImmutable::now('UTC');

        $candidateIds = RecurrenceRule::where('is_active', true)->pluck('id');

        $processedRules = 0;
        $generatedTransactions = 0;

        foreach ($candidateIds as $ruleId) {
            $created = $this->processSingleRule((int) $ruleId, $now);
            $processedRules++;
            $generatedTransactions += $created;
        }

        return [
            'rules_checked' => $processedRules,
            'transactions_generated' => $generatedTransactions,
        ];
    }

    public function processSingleRule(int $ruleId, CarbonImmutable $referenceNow): int
    {
        return DB::transaction(function () use ($ruleId, $referenceNow): int {
            $rule = RecurrenceRule::with('user')->whereKey($ruleId)->lockForUpdate()->first();

            if (! $rule || ! $rule->is_active || ! $rule->user) {
                return 0;
            }

            $settings = $this->settingsService->getOrCreateForUser($rule->user);
            $tz = $settings->timezone ?: 'Asia/Dhaka';
            $todayStr = $referenceNow->setTimezone($tz)->toDateString();

            $cursorStr = $rule->next_run_date->toDateString();
            $endStr = $rule->end_date?->toDateString();

            $generated = 0;
            $cycles = 0;

            while ($cursorStr <= $todayStr && $cycles < self::MAX_CATCHUP_CYCLES) {
                if ($endStr !== null && $cursorStr > $endStr) {
                    $rule->is_active = false;
                    break;
                }

                $alreadyExists = Transaction::withTrashed()
                    ->where('recurrence_rule_id', $rule->id)
                    ->where('occurrence_date', $cursorStr)
                    ->exists();

                if (! $alreadyExists) {
                    $occurredAtUtc = CarbonImmutable::parse("{$cursorStr} 09:00:00", $tz)
                        ->utc()
                        ->format('Y-m-d H:i:s');

                    $this->transactionService->createTransaction($rule->user, [
                        'wallet_id' => $rule->wallet_id,
                        'category_id' => $rule->category_id,
                        'recurrence_rule_id' => $rule->id,
                        'type' => $rule->type,
                        'amount' => (string) $rule->amount,
                        'occurred_at' => $occurredAtUtc,
                        'occurrence_date' => $cursorStr,
                        'note' => $rule->note ?: 'Recurring transaction',
                        'idempotency_key' => "recurrence:{$rule->id}:{$cursorStr}",
                    ]);

                    $this->auditLogger->log(
                        $rule->user,
                        'recurrence_rule',
                        $rule->id,
                        'generated',
                        ['occurrence_date' => $cursorStr],
                        'scheduler'
                    );

                    $generated++;
                }

                $cursorStr = $this->nextOccurrenceDate(
                    $cursorStr,
                    $rule->frequency,
                    $rule->interval_value,
                    $rule->day_of_month
                );
                $cycles++;

                if ($endStr !== null && $cursorStr > $endStr) {
                    $rule->is_active = false;
                    break;
                }
            }

            $rule->next_run_date = $cursorStr;
            if ($generated > 0) {
                $rule->last_run_at = now();
            }
            $rule->save();

            return $generated;
        });
    }

    public function nextOccurrenceDate(
        string $currentDateStr,
        string $frequency,
        int $interval,
        ?int $anchorDayOfMonth = null,
    ): string {
        $d = CarbonImmutable::parse($currentDateStr, 'UTC');
        $step = max(1, $interval);

        return match ($frequency) {
            'daily' => $d->addDays($step)->toDateString(),
            'weekly' => $d->addWeeks($step)->toDateString(),
            'monthly' => (function () use ($d, $step, $anchorDayOfMonth): string {
                $targetMonth = $d->startOfMonth()->addMonthsNoOverflow($step);
                $anchor = $anchorDayOfMonth ?: (int) $d->day;
                $clamped = min($anchor, $targetMonth->daysInMonth);

                return $targetMonth->setDay($clamped)->toDateString();
            })(),
            'yearly' => (function () use ($d, $step): string {
                $targetMonth = $d->startOfMonth()->addYearsNoOverflow($step);
                $clamped = min((int) $d->day, $targetMonth->daysInMonth);

                return $targetMonth->setDay($clamped)->toDateString();
            })(),
        };
    }
}
