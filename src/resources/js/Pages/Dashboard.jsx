import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, Link } from '@inertiajs/react';

const TYPE_LABELS = {
    cash: 'Cash',
    bank: 'Bank',
    mfs: 'MFS (bKash/Nagad)',
};

export default function Dashboard({
    settings,
    wallets = [],
    totalOwned = '0.00',
    monthlySummary = { income: '0.00', expense: '0.00', income_delta_pct: null, expense_delta_pct: null, previous_label: '' },
    topCategories = [],
    recentTransactions = [],
    budgetSummaries = [],
}) {
    const showZeroDecimals = Boolean(settings?.show_zero_decimals);

    return (
        <AppShellLayout
            title="Dashboard"
            header={<h1 className="text-xl font-bold tracking-tight">Overview</h1>}
        >
            <Head title="Dashboard" />

            <div className="grid gap-6 md:grid-cols-3">
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Total Recorded Funds
                    </p>
                    <p className="mt-2 text-3xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                        {formatBdt(totalOwned, showZeroDecimals)}
                    </p>
                    <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        User-recorded across {wallets.length} active wallet{wallets.length === 1 ? '' : 's'} (not bank-verified).
                    </p>
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        This Month&apos;s Income
                    </p>
                    <p className="mt-2 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                        {formatBdt(monthlySummary.income, showZeroDecimals)}
                    </p>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Excludes opening balances &amp; transfers
                        {monthlySummary.income_delta_pct !== null && monthlySummary.income_delta_pct !== undefined
                            ? ` · ${monthlySummary.income_delta_pct >= 0 ? '+' : ''}${monthlySummary.income_delta_pct}% vs ${monthlySummary.previous_label}`
                            : ''}
                    </p>
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        This Month&apos;s Expenses
                    </p>
                    <p className="mt-2 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
                        {formatBdt(monthlySummary.expense, showZeroDecimals)}
                    </p>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Excludes wallet-to-wallet transfers
                        {monthlySummary.expense_delta_pct !== null && monthlySummary.expense_delta_pct !== undefined
                            ? ` · ${monthlySummary.expense_delta_pct >= 0 ? '+' : ''}${monthlySummary.expense_delta_pct}% vs ${monthlySummary.previous_label}`
                            : ''}
                    </p>
                </div>
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Your Active Wallets</h2>
                        <Link
                            href={route('wallets.index')}
                            className="text-sm font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                        >
                            {wallets.length === 0 ? 'Create First Wallet →' : 'Manage →'}
                        </Link>
                    </div>

                    {wallets.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-600 dark:text-slate-400">
                            No wallets yet. Create your first Cash, Bank, or bKash/Nagad wallet to start tracking balances.
                        </p>
                    ) : (
                        <div className="mt-4 space-y-3">
                            {wallets.map((wallet) => {
                                const isNeg = Number(wallet.current_balance) < 0;
                                return (
                                    <div
                                        key={wallet.id}
                                        className="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800"
                                    >
                                        <div>
                                            <span className="text-sm font-semibold">{wallet.name}</span>
                                            <span className="ms-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                {TYPE_LABELS[wallet.type] || wallet.type}
                                            </span>
                                        </div>
                                        <span
                                            className={`text-base font-bold tabular-nums ${
                                                isNeg
                                                    ? 'text-rose-600 dark:text-rose-400'
                                                    : 'text-slate-900 dark:text-slate-100'
                                            }`}
                                        >
                                            {formatBdt(wallet.current_balance, showZeroDecimals)}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Recent Transactions</h2>
                        <Link
                            href={route('transactions.index')}
                            className="text-sm font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                        >
                            View All →
                        </Link>
                    </div>

                    {recentTransactions.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-600 dark:text-slate-400">
                            No transactions recorded yet. Click <strong>+ Add Transaction</strong> to log one in under 15 seconds.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {recentTransactions.map((tx) => (
                                <li key={tx.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <p className="font-medium">{tx.category?.name}</p>
                                        <p className="text-xs text-slate-500 dark:text-slate-400">
                                            {tx.wallet?.name}
                                            {tx.note ? ` · ${tx.note}` : ''}
                                        </p>
                                    </div>
                                    <span
                                        className={`font-semibold tabular-nums ${
                                            tx.type === 'income'
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-rose-600 dark:text-rose-400'
                                        }`}
                                    >
                                        {tx.type === 'income' ? '+' : '-'}
                                        {formatBdt(tx.amount, showZeroDecimals)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>

            {budgetSummaries.length > 0 && (
                <div className="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Active Budgets</h2>
                        <Link
                            href={route('budgets.index')}
                            className="text-sm font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                        >
                            Manage Budgets →
                        </Link>
                    </div>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        {budgetSummaries.map((item) => {
                            const pct = Math.min(100, Math.max(0, item.utilization_pct));
                            const color =
                                item.status === 'exceeded'
                                    ? 'bg-rose-600'
                                    : item.status === 'warning'
                                      ? 'bg-amber-500'
                                      : 'bg-emerald-600';
                            return (
                                <div key={item.budget.id} className="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                    <div className="flex items-center justify-between text-sm">
                                        <span className="font-semibold">{item.budget.name}</span>
                                        <span className="tabular-nums text-xs text-slate-500 dark:text-slate-400">
                                            {formatBdt(item.spent, showZeroDecimals)} / {formatBdt(item.effective_limit, showZeroDecimals)}
                                        </span>
                                    </div>
                                    <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div className={`h-full rounded-full ${color}`} style={{ width: `${pct}%` }} />
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {topCategories.length > 0 && (
                <div className="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <h2 className="text-base font-semibold">Top Spending Categories (This Month)</h2>
                        <Link
                            href={route('reports.index')}
                            className="text-sm font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                        >
                            Full Analytics →
                        </Link>
                    </div>
                    <div className="mt-4 space-y-3">
                        {topCategories.map((cat) => (
                            <div key={cat.category_id}>
                                <div className="flex items-center justify-between text-sm">
                                    <span className="font-medium">{cat.name}</span>
                                    <span className="tabular-nums text-slate-600 dark:text-slate-300">
                                        {formatBdt(cat.total, showZeroDecimals)} ({cat.share_pct}%)
                                    </span>
                                </div>
                                <div className="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div
                                        className="h-full rounded-full"
                                        style={{ width: `${Math.min(100, cat.share_pct)}%`, backgroundColor: cat.color || '#10b981' }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </AppShellLayout>
    );
}
