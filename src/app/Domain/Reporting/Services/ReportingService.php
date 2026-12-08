<?php

namespace App\Domain\Reporting\Services;

use App\Domain\Identity\Services\SettingsService;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    public function __construct(private readonly SettingsService $settingsService) {}

    public function walletOverview(User $user): array
    {
        $wallets = $user->wallets()
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'current_balance', 'opening_balance', 'color']);

        $totalOwned = '0.00';
        foreach ($wallets as $wallet) {
            $totalOwned = Money::add($totalOwned, (string) $wallet->current_balance);
        }

        return [
            'wallets' => $wallets,
            'total_owned' => $totalOwned,
        ];
    }

    public function periodComparison(
        User $user,
        string $period = 'monthly',
        ?int $walletId = null,
        ?CarbonInterface $referenceAt = null,
    ): array {
        $settings = $this->settingsService->getOrCreateForUser($user);
        $tz = $settings->timezone ?: 'Asia/Dhaka';
        $weekStart = $this->mapWeekStart($settings->week_starts_on ?: 'saturday');

        $localNow = ($referenceAt ? CarbonImmutable::instance($referenceAt) : CarbonImmutable::now($tz))
            ->setTimezone($tz);

        if ($period === 'weekly') {
            $currStart = $localNow->startOfWeek($weekStart)->startOfDay();
            $currEnd = $currStart->addDays(6)->endOfDay();
            $prevStart = $currStart->subWeek();
            $prevEnd = $prevStart->addDays(6)->endOfDay();
            $currLabel = 'This Week (' . $currStart->format('M j') . '–' . $currEnd->format('M j') . ')';
            $prevLabel = 'Last Week (' . $prevStart->format('M j') . '–' . $prevEnd->format('M j') . ')';
        } else {
            $currStart = $localNow->startOfMonth()->startOfDay();
            $currEnd = $localNow->endOfMonth()->endOfDay();
            $prevStart = $currStart->subMonthNoOverflow()->startOfMonth()->startOfDay();
            $prevEnd = $prevStart->endOfMonth()->endOfDay();
            $currLabel = $currStart->format('F Y');
            $prevLabel = $prevStart->format('F Y');
        }

        $currTotals = $this->sumTransactions($user->id, $currStart, $currEnd, $walletId);
        $prevTotals = $this->sumTransactions($user->id, $prevStart, $prevEnd, $walletId);

        return [
            'period' => $period === 'weekly' ? 'weekly' : 'monthly',
            'current_label' => $currLabel,
            'previous_label' => $prevLabel,
            'current_start' => $currStart,
            'current_end' => $currEnd,
            'current' => $currTotals,
            'previous' => $prevTotals,
            'income_delta_pct' => $this->percentDelta($currTotals['income'], $prevTotals['income']),
            'expense_delta_pct' => $this->percentDelta($currTotals['expense'], $prevTotals['expense']),
        ];
    }

    public function categoryBreakdown(
        User $user,
        CarbonImmutable $localStart,
        CarbonImmutable $localEnd,
        string $type = 'expense',
        ?int $walletId = null,
    ): array {
        $txType = $type === 'income' ? 'income' : 'expense';

        $rows = DB::table('transactions')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.user_id', $user->id)
            ->whereNull('transactions.deleted_at')
            ->where('transactions.type', $txType)
            ->when($walletId !== null, fn ($q) => $q->where('transactions.wallet_id', $walletId))
            ->whereBetween('transactions.occurred_at', [
                $localStart->utc()->format('Y-m-d H:i:s'),
                $localEnd->utc()->format('Y-m-d H:i:s'),
            ])
            ->groupBy('categories.id', 'categories.name', 'categories.color')
            ->selectRaw('categories.id as category_id, categories.name, categories.color, SUM(transactions.amount) as total')
            ->orderByDesc('total')
            ->get();

        $grandTotal = '0.00';
        foreach ($rows as $row) {
            $grandTotal = Money::add($grandTotal, Money::normalize((string) $row->total));
        }

        $items = [];
        foreach ($rows as $row) {
            $total = Money::normalize((string) $row->total);
            $sharePct = Money::compare($grandTotal, '0') > 0
                ? (float) bcmul(bcdiv($total, $grandTotal, 4), '100', 1)
                : 0.0;

            $items[] = [
                'category_id' => (int) $row->category_id,
                'name' => $row->name,
                'color' => $row->color ?: '#10b981',
                'total' => $total,
                'share_pct' => $sharePct,
            ];
        }

        return [
            'type' => $txType,
            'total' => $grandTotal,
            'items' => $items,
        ];
    }

    public function monthlyTrend(
        User $user,
        int $months = 6,
        ?int $walletId = null,
        ?CarbonInterface $referenceAt = null,
    ): array {
        $settings = $this->settingsService->getOrCreateForUser($user);
        $tz = $settings->timezone ?: 'Asia/Dhaka';
        $localNow = ($referenceAt ? CarbonImmutable::instance($referenceAt) : CarbonImmutable::now($tz))
            ->setTimezone($tz);

        $count = max(1, min(12, $months));
        $trend = [];

        for ($i = $count - 1; $i >= 0; $i--) {
            $monthStart = $localNow->startOfMonth()->subMonthsNoOverflow($i)->startOfDay();
            $monthEnd = $monthStart->endOfMonth()->endOfDay();
            $totals = $this->sumTransactions($user->id, $monthStart, $monthEnd, $walletId);

            $trend[] = [
                'month_key' => $monthStart->format('Y-m'),
                'label' => $monthStart->format('M Y'),
                'income' => $totals['income'],
                'expense' => $totals['expense'],
                'net' => $totals['net'],
            ];
        }

        return $trend;
    }

    private function sumTransactions(
        int $userId,
        CarbonImmutable $localStart,
        CarbonImmutable $localEnd,
        ?int $walletId,
    ): array {
        $base = Transaction::where('user_id', $userId)
            ->when($walletId !== null, fn ($q) => $q->where('wallet_id', $walletId))
            ->whereBetween('occurred_at', [
                $localStart->utc()->format('Y-m-d H:i:s'),
                $localEnd->utc()->format('Y-m-d H:i:s'),
            ]);

        $income = Money::normalize((string) ((clone $base)->where('type', 'income')->sum('amount') ?? '0'));
        $expense = Money::normalize((string) ((clone $base)->where('type', 'expense')->sum('amount') ?? '0'));

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => Money::sub($income, $expense),
        ];
    }

    private function percentDelta(string $current, string $previous): ?float
    {
        if (Money::compare($previous, '0') === 0) {
            return Money::compare($current, '0') === 0 ? 0.0 : null;
        }

        $diff = Money::sub($current, $previous);

        return (float) bcmul(bcdiv($diff, $previous, 4), '100', 1);
    }

    private function mapWeekStart(string $day): int
    {
        return match ($day) {
            'sunday' => CarbonInterface::SUNDAY,
            'monday' => CarbonInterface::MONDAY,
            default => CarbonInterface::SATURDAY,
        };
    }
}
