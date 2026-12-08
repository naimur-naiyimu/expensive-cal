import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ transactions, filters = {}, summary, wallets = [], categories = [] }) {
    const { auth, flash } = usePage().props;
    const showZeroDecimals = Boolean(auth?.settings?.show_zero_decimals);

    const [filterState, setFilterState] = useState({
        search: filters.search || '',
        type: filters.type || '',
        wallet_id: filters.wallet_id || '',
        category_id: filters.category_id || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
    });

    const [editingTx, setEditingTx] = useState(null);
    const editForm = useForm({
        wallet_id: '',
        category_id: '',
        type: 'expense',
        amount: '',
        occurred_at: '',
        note: '',
    });

    const applyFilters = (e) => {
        e.preventDefault();
        router.get(route('transactions.index'), filterState, { preserveState: true });
    };

    const resetFilters = () => {
        const clean = { search: '', type: '', wallet_id: '', category_id: '', date_from: '', date_to: '' };
        setFilterState(clean);
        router.get(route('transactions.index'));
    };

    const openEdit = (tx) => {
        setEditingTx(tx);
        editForm.setData({
            wallet_id: tx.wallet_id,
            category_id: tx.category_id,
            type: tx.type,
            amount: String(tx.amount),
            occurred_at: tx.occurred_at ? tx.occurred_at.slice(0, 16) : '',
            note: tx.note || '',
        });
        editForm.clearErrors();
    };

    const submitEdit = (e) => {
        e.preventDefault();
        if (!editingTx) return;
        editForm.patch(route('transactions.update', editingTx.id), {
            onSuccess: () => setEditingTx(null),
        });
    };

    const matchingEditCategories = categories.filter((c) => c.type === editForm.data.type);

    return (
        <AppShellLayout
            title="Transactions"
            header={<h1 className="text-xl font-bold tracking-tight">Transactions</h1>}
        >
            <Head title="Transactions" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            {/* Summary Strip (Strictly Transactions — Excludes Transfers & Opening Balances) */}
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Filtered Income
                    </p>
                    <p className="mt-1 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                        {formatBdt(summary?.income || '0', showZeroDecimals)}
                    </p>
                </div>
                <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Filtered Expenses
                    </p>
                    <p className="mt-1 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
                        {formatBdt(summary?.expense || '0', showZeroDecimals)}
                    </p>
                </div>
            </div>

            {/* Search & Filter Form */}
            <form
                onSubmit={applyFilters}
                className="mt-5 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-2 lg:grid-cols-6"
            >
                <input
                    type="text"
                    value={filterState.search}
                    onChange={(e) => setFilterState((s) => ({ ...s, search: e.target.value }))}
                    placeholder="Search notes..."
                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                />
                <select
                    value={filterState.type}
                    onChange={(e) => setFilterState((s) => ({ ...s, type: e.target.value }))}
                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                >
                    <option value="">All Types</option>
                    <option value="expense">Expense</option>
                    <option value="income">Income</option>
                </select>
                <select
                    value={filterState.wallet_id}
                    onChange={(e) => setFilterState((s) => ({ ...s, wallet_id: e.target.value }))}
                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                >
                    <option value="">All Wallets</option>
                    {wallets.map((w) => (
                        <option key={w.id} value={w.id}>{w.name}</option>
                    ))}
                </select>
                <select
                    value={filterState.category_id}
                    onChange={(e) => setFilterState((s) => ({ ...s, category_id: e.target.value }))}
                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                >
                    <option value="">All Categories</option>
                    {categories.map((c) => (
                        <option key={c.id} value={c.id}>{c.name} ({c.type})</option>
                    ))}
                </select>
                <input
                    type="date"
                    value={filterState.date_from}
                    onChange={(e) => setFilterState((s) => ({ ...s, date_from: e.target.value }))}
                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                />
                <div className="flex gap-2">
                    <button
                        type="submit"
                        className="flex-1 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                    >
                        Filter
                    </button>
                    <button
                        type="button"
                        onClick={resetFilters}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Reset
                    </button>
                </div>
            </form>

            {/* Transactions List */}
            <div className="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {transactions.data.length === 0 ? (
                    <div className="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        No transactions match your filters yet. Use <strong>+ Add Transaction</strong> to record one in seconds.
                    </div>
                ) : (
                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                        {transactions.data.map((tx) => (
                            <li key={tx.id} className="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="font-semibold">{tx.category?.name}</span>
                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {tx.wallet?.name}
                                        </span>
                                    </div>
                                    <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        {new Date(tx.occurred_at).toLocaleString()}
                                        {tx.note ? ` · ${tx.note}` : ''}
                                    </p>
                                </div>

                                <div className="flex items-center gap-4">
                                    <span
                                        className={`text-base font-bold tabular-nums ${
                                            tx.type === 'income'
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-rose-600 dark:text-rose-400'
                                        }`}
                                    >
                                        {tx.type === 'income' ? '+' : '-'}
                                        {formatBdt(tx.amount, showZeroDecimals)}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => openEdit(tx)}
                                        className="text-xs font-medium text-slate-600 hover:underline dark:text-slate-300"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => router.delete(route('transactions.destroy', tx.id))}
                                        className="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                {transactions.links && transactions.links.length > 3 && (
                    <div className="flex flex-wrap gap-1 border-t border-slate-100 p-4 dark:border-slate-800">
                        {transactions.links.map((link, idx) => (
                            <Link
                                key={idx}
                                href={link.url || '#'}
                                preserveScroll
                                className={`rounded-lg px-3 py-1.5 text-xs font-medium ${
                                    link.active
                                        ? 'bg-emerald-600 text-white'
                                        : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                                } ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </div>

            {/* Edit Modal */}
            {editingTx && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submitEdit}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">Edit Transaction</h2>
                        <div className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="edit_type" value="Type" />
                                <select
                                    id="edit_type"
                                    value={editForm.data.type}
                                    onChange={(e) => {
                                        const t = e.target.value;
                                        const firstCat = categories.find((c) => c.type === t);
                                        editForm.setData((prev) => ({
                                            ...prev,
                                            type: t,
                                            category_id: firstCat?.id || '',
                                        }));
                                    }}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <option value="expense">Expense</option>
                                    <option value="income">Income</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel htmlFor="edit_amount" value="Amount (BDT)" />
                                <input
                                    id="edit_amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    value={editForm.data.amount}
                                    onChange={(e) => editForm.setData('amount', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={editForm.errors.amount} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="edit_category" value="Category" />
                                <select
                                    id="edit_category"
                                    value={editForm.data.category_id}
                                    onChange={(e) => editForm.setData('category_id', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {matchingEditCategories.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                                <InputError message={editForm.errors.category_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="edit_wallet" value="Wallet" />
                                <select
                                    id="edit_wallet"
                                    value={editForm.data.wallet_id}
                                    onChange={(e) => editForm.setData('wallet_id', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {wallets.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                                <InputError message={editForm.errors.wallet_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="edit_note" value="Note" />
                                <input
                                    id="edit_note"
                                    type="text"
                                    value={editForm.data.note}
                                    onChange={(e) => editForm.setData('note', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                />
                            </div>
                        </div>

                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setEditingTx(null)}
                                className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                Cancel
                            </button>
                            <PrimaryButton disabled={editForm.processing}>Update</PrimaryButton>
                        </div>
                    </form>
                </div>
            )}
        </AppShellLayout>
    );
}
