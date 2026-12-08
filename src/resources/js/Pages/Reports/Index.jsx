import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, router, usePage } from '@inertiajs/react';

function DeltaBadge({ pct, invertColors = false }) {
    if (pct === null || pct === undefined) {
        return <span className="text-xs text-slate-400">No prior baseline</span>;
    }
    const positive = pct > 0;
    const isGood = invertColors ? !positive : positive;
    const cls =
        pct === 0
            ? 'text-slate-500 dark:text-slate-400'
            : isGood
              ? 'text-emerald-600 dark:text-emerald-400'
              : 'text-rose-600 dark:text-rose-400';

    return (
        <span className={`text-xs font-semibold tabular-nums ${cls}`}>
            {positive ? '+' : ''}
            {pct}% vs previous
        </span>
    );
}

export default function Index({ comparison, breakdown, trend = [], filters, wallets = [] }) {
    const { auth } = usePage().props;
    const showZeroDecimals = Boolean(auth?.settings?.show_zero_decimals);

    const updateFilter = (patch) => {
        router.get(
            route('reports.index'),
            {
                ...filters,
                ...patch,
            },
            { preserveState: true },
        );
    };

    const maxTrend = Math.max(
        1,
        ...trend.flatMap((m) => [Number(m.income), Number(m.expense)]),
    );

    return (
        <AppShellLayout
            title="Reports"
            header={<h1 className="text-xl font-bold tracking-tight">Reports &amp; Trends</h1>}
        >
            <Head title="Reports & Trends" />

            {/* Filter Bar */}
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => updateFilter({ period: 'monthly' })}
                        className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                            filters.period === 'monthly'
                                ? 'bg-emerald-600 text-white'
                                : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                        }`}
                    >
                        Monthly Comparison
                    </button>
                    <button
                        type="button"
                        onClick={() => updateFilter({ period: 'weekly' })}
                        className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                            filters.period === 'weekly'
                                ? 'bg-emerald-600 text-white'
                                : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                        }`}
                    >
                        Weekly Comparison
                    </button>

                    <select
                        value={filters.wallet_id}
                        onChange={(e) => updateFilter({ wallet_id: e.target.value })}
                        className="rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-800"
                    >
                        <option value="">All Wallets</option>
                        {wallets.map((w) => (
                            <option key={w.id} value={w.id}>{w.name}</option>
                        ))}
                    </select>
                </div>

                <p className="text-xs text-slate-500 dark:text-slate-400">
                    Transfers &amp; opening balances are excluded from income/expense totals.
                </p>
            </div>

            {/* Period Comparison Cards */}
            <div className="grid gap-5 md:grid-cols-3">
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Income ({comparison.current_label})
                    </p>
                    <p className="mt-2 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                        {formatBdt(comparison.current.income, showZeroDecimals)}
                    </p>
                    <div className="mt-1 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Prev: {formatBdt(comparison.previous.income, showZeroDecimals)}</span>
                        <DeltaBadge pct={comparison.income_delta_pct} />
                    </div>
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Expenses ({comparison.current_label})
                    </p>
                    <p className="mt-2 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
                        {formatBdt(comparison.current.expense, showZeroDecimals)}
                    </p>
                    <div className="mt-1 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Prev: {formatBdt(comparison.previous.expense, showZeroDecimals)}</span>
                        <DeltaBadge pct={comparison.expense_delta_pct} invertColors />
                    </div>
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Net Cashflow ({comparison.current_label})
                    </p>
                    <p className="mt-2 text-2xl font-bold tabular-nums">
                        {formatBdt(comparison.current.net, showZeroDecimals)}
                    </p>
                    <p className="mt-1 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                        Prev ({comparison.previous_label}): {formatBdt(comparison.previous.net, showZeroDecimals)}
                    </p>
                </div>
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                {/* Category Breakdown */}
                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Category Breakdown</h2>
                        <div className="flex gap-1.5">
                            <button
                                type="button"
                                onClick={() => updateFilter({ type: 'expense' })}
                                className={`rounded-md px-2.5 py-1 text-xs font-medium ${
                                    filters.type === 'expense'
                                        ? 'bg-rose-600 text-white'
                                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                }`}
                            >
                                Expenses
                            </button>
                            <button
                                type="button"
                                onClick={() => updateFilter({ type: 'income' })}
                                className={`rounded-md px-2.5 py-1 text-xs font-medium ${
                                    filters.type === 'income'
                                        ? 'bg-emerald-600 text-white'
                                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                }`}
                            >
                                Income
                            </button>
                        </div>
                    </div>

                    {breakdown.items.length === 0 ? (
                        <p className="mt-4 text-sm text-slate-500 dark:text-slate-400">
                            No {breakdown.type} transactions recorded for {comparison.current_label}.
                        </p>
                    ) : (
                        <ul className="mt-4 space-y-3">
                            {breakdown.items.map((item) => (
                                <li key={item.category_id}>
                                    <div className="flex items-center justify-between text-sm">
                                        <span className="font-medium">{item.name}</span>
                                        <span className="tabular-nums text-slate-700 dark:text-slate-200">
                                            {formatBdt(item.total, showZeroDecimals)} ({item.share_pct}%)
                                        </span>
                                    </div>
                                    <div className="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div
                                            className="h-full rounded-full"
                                            style={{
                                                width: `${Math.min(100, item.share_pct)}%`,
                                                backgroundColor: item.color || '#10b981',
                                            }}
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {/* 6-Month Cashflow Trend */}
                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-base font-semibold">6-Month Income vs Expense Trend</h2>
                    <div className="mt-5 space-y-4">
                        {trend.map((m) => {
                            const incW = Math.round((Number(m.income) / maxTrend) * 100);
                            const expW = Math.round((Number(m.expense) / maxTrend) * 100);
                            return (
                                <div key={m.month_key}>
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="font-semibold">{m.label}</span>
                                        <span className="tabular-nums text-slate-500 dark:text-slate-400">
                                            +{formatBdt(m.income, showZeroDecimals)} / -
                                            {formatBdt(m.expense, showZeroDecimals)}
                                        </span>
                                    </div>
                                    <div className="mt-1.5 space-y-1">
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div
                                                className="h-full rounded-full bg-emerald-500"
                                                style={{ width: `${incW}%` }}
                                            />
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div
                                                className="h-full rounded-full bg-rose-500"
                                                style={{ width: `${expW}%` }}
                                            />
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </AppShellLayout>
    );
}
