<?php

namespace App\Domain\Planning\Services;

use App\Domain\Identity\Services\SettingsService;
use App\Models\Budget;
use App\Models\BudgetNotification;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class BudgetEvaluationService
{
    public function __construct(private readonly SettingsService $settingsService) {}

    public function evaluateBudget(Budget $budget, ?CarbonInterface $referenceAt = null): array
    {
        $budget->loadMissing(['rule', 'category']);
        $user = $budget->user;
        $settings = $this->settingsService->getOrCreateForUser($user);

        $tz = $settings->timezone ?: 'Asia/Dhaka';
        $weekStartsOn = $this->mapWeekStart($settings->week_starts_on ?: 'saturday');

        $localRef = ($referenceAt ? CarbonImmutable::instance($referenceAt) : CarbonImmutable::now($tz))
            ->setTimezone($tz);

        [$targetStart, $targetEnd, $periodKey] = $this->periodBounds($localRef, $budget->period_type, $weekStartsOn);

        $baseLimit = Money::normalize((string) $budget->amount_limit);
        $rolloverAmount = '0.00';

        $rule = $budget->rule;
        if ($rule && $rule->rollover_enabled) {
            $rolloverAmount = $this->computePositiveRollover(
                $budget,
                $baseLimit,
                $rule->rollover_cap !== null ? Money::normalize((string) $rule->rollover_cap) : null,
                $targetStart,
                $weekStartsOn,
                $tz
            );
        }

        $effectiveLimit = Money::add($baseLimit, $rolloverAmount);
        $spent = $this->sumExpensesForWindow($budget, $targetStart, $targetEnd);
        $remaining = Money::sub($effectiveLimit, $spent);

        $pct = Money::compare($effectiveLimit, '0') > 0
            ? (float) bcmul(bcdiv($spent, $effectiveLimit, 4), '100', 2)
            : 0.0;

        $warningPct = $rule?->warning_threshold_pct ?? 80;
        $exceededPct = $rule?->exceeded_threshold_pct ?? 100;

        $status = 'ok';
        if ($pct >= $exceededPct) {
            $status = 'exceeded';
        } elseif ($pct >= $warningPct) {
            $status = 'warning';
        }

        return [
            'budget' => $budget,
            'period_key' => $periodKey,
            'period_start' => $targetStart->toDateString(),
            'period_end' => $targetEnd->toDateString(),
            'base_limit' => $baseLimit,
            'rollover_amount' => $rolloverAmount,
            'effective_limit' => $effectiveLimit,
            'spent' => $spent,
            'remaining' => $remaining,
            'utilization_pct' => $pct,
            'status' => $status,
        ];
    }

    public function evaluateForUser(User $user, ?CarbonInterface $referenceAt = null): array
    {
        $budgets = $user->budgets()
            ->with(['rule', 'category'])
            ->where('is_active', true)
            ->get();

        $results = [];
        foreach ($budgets as $budget) {
            $eval = $this->evaluateBudget($budget, $referenceAt);
            $results[] = $eval;

            $warningPct = $budget->rule?->warning_threshold_pct ?? 80;
            $exceededPct = $budget->rule?->exceeded_threshold_pct ?? 100;

            if ($eval['utilization_pct'] >= $exceededPct) {
                $this->createNotificationOnce(
                    $user,
                    $budget,
                    $eval['period_key'],
                    $exceededPct,
                    'budget_exceeded',
                    "Budget Exceeded: {$budget->name}",
                    sprintf(
                        'Spending reached %s of %s (%s%%) for %s.',
                        Money::formatBdt($eval['spent']),
                        Money::formatBdt($eval['effective_limit']),
                        number_format($eval['utilization_pct'], 0),
                        $eval['period_key']
                    )
                );
            } elseif ($eval['utilization_pct'] >= $warningPct) {
                $this->createNotificationOnce(
                    $user,
                    $budget,
                    $eval['period_key'],
                    $warningPct,
                    'budget_threshold_warning',
                    "Budget Warning: {$budget->name}",
                    sprintf(
                        'You have used %s%% (%s of %s) for %s.',
                        number_format($eval['utilization_pct'], 0),
                        Money::formatBdt($eval['spent']),
                        Money::formatBdt($eval['effective_limit']),
                        $eval['period_key']
                    )
                );
            }
        }

        return $results;
    }

    private function computePositiveRollover(
        Budget $budget,
        string $baseLimit,
        ?string $rolloverCap,
        CarbonImmutable $targetStart,
        int $weekStartsOn,
        string $tz,
    ): string {
        $startLocal = CarbonImmutable::parse($budget->start_date->toDateString(), $tz);
        [$cursorStart] = $this->periodBounds($startLocal, $budget->period_type, $weekStartsOn);

        $minCursor = $budget->period_type === 'weekly'
            ? $targetStart->subWeeks(104)
            : $targetStart->subMonthsNoOverflow(24);

        if ($cursorStart->lt($minCursor)) {
            $cursorStart = $minCursor;
        }

        $carryOver = '0.00';

        while ($cursorStart->lt($targetStart)) {
            [$pStart, $pEnd] = $this->periodBounds($cursorStart, $budget->period_type, $weekStartsOn);

            $effective = Money::add($baseLimit, $carryOver);
            $spent = $this->sumExpensesForWindow($budget, $pStart, $pEnd);
            $diff = Money::sub($effective, $spent);

            // Positive surplus rollover only; overspending clamps to 0.00
            $surplus = Money::isNegative($diff) ? '0.00' : $diff;

            if ($rolloverCap !== null && Money::compare($rolloverCap, '0') > 0 && Money::compare($surplus, $rolloverCap) > 0) {
                $surplus = $rolloverCap;
            }

            $carryOver = $surplus;
            $cursorStart = $budget->period_type === 'weekly'
                ? $cursorStart->addWeek()
                : $cursorStart->addMonthNoOverflow();
        }

        return $carryOver;
    }

    private function sumExpensesForWindow(Budget $budget, CarbonImmutable $localStart, CarbonImmutable $localEnd): string
    {
        $query = Transaction::where('user_id', $budget->user_id)
            ->where('type', 'expense')
            ->whereBetween('occurred_at', [
                $localStart->utc()->format('Y-m-d H:i:s'),
                $localEnd->utc()->format('Y-m-d H:i:s'),
            ]);

        if ($budget->category_id !== null) {
            $query->where('category_id', $budget->category_id);
        }

        return Money::normalize((string) ($query->sum('amount') ?? '0'));
    }

    private function periodBounds(CarbonImmutable $localRef, string $periodType, int $weekStartsOn): array
    {
        if ($periodType === 'weekly') {
            $start = $localRef->startOfWeek($weekStartsOn)->startOfDay();
            $end = $start->addDays(6)->endOfDay();

            return [$start, $end, $start->format('Y-m-d')];
        }

        $start = $localRef->startOfMonth()->startOfDay();
        $end = $start->endOfMonth()->endOfDay();

        return [$start, $end, $start->format('Y-m')];
    }

    private function mapWeekStart(string $day): int
    {
        return match ($day) {
            'sunday' => CarbonInterface::SUNDAY,
            'monday' => CarbonInterface::MONDAY,
            default => CarbonInterface::SATURDAY,
        };
    }

    private function createNotificationOnce(
        User $user,
        Budget $budget,
        string $periodKey,
        int $thresholdPct,
        string $type,
        string $title,
        string $message,
    ): void {
        $dedupKey = "budget:{$budget->id}:{$periodKey}:{$thresholdPct}";

        BudgetNotification::firstOrCreate(
            [
                'user_id' => $user->id,
                'dedup_key' => $dedupKey,
            ],
            [
                'budget_id' => $budget->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ]
        );
    }
}
