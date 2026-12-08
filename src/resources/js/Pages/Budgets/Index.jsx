import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ budgets = [], expenseCategories = [] }) {
    const { auth, flash } = usePage().props;
    const showZeroDecimals = Boolean(auth?.settings?.show_zero_decimals);

    const [showModal, setShowModal] = useState(false);
    const [editingBudget, setEditingBudget] = useState(null);

    const form = useForm({
        name: '',
        category_id: '',
        period_type: 'monthly',
        amount_limit: '',
        start_date: new Date().toISOString().slice(0, 10),
        is_active: true,
        rollover_enabled: false,
        rollover_cap: '',
        warning_threshold_pct: 80,
        exceeded_threshold_pct: 100,
    });

    const openCreate = () => {
        setEditingBudget(null);
        form.setData({
            name: '',
            category_id: '',
            period_type: 'monthly',
            amount_limit: '',
            start_date: new Date().toISOString().slice(0, 10),
            is_active: true,
            rollover_enabled: false,
            rollover_cap: '',
            warning_threshold_pct: 80,
            exceeded_threshold_pct: 100,
        });
        form.clearErrors();
        setShowModal(true);
    };

    const openEdit = (item) => {
        const b = item.budget;
        const r = b.rule || {};
        setEditingBudget(b);
        form.setData({
            name: b.name,
            category_id: b.category_id ? String(b.category_id) : '',
            period_type: b.period_type,
            amount_limit: String(b.amount_limit),
            start_date: String(b.start_date).slice(0, 10),
            is_active: Boolean(b.is_active),
            rollover_enabled: Boolean(r.rollover_enabled),
            rollover_cap: r.rollover_cap ? String(r.rollover_cap) : '',
            warning_threshold_pct: r.warning_threshold_pct ?? 80,
            exceeded_threshold_pct: r.exceeded_threshold_pct ?? 100,
        });
        form.clearErrors();
        setShowModal(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const payload = {
            ...form.data,
            category_id: form.data.category_id === '' ? null : Number(form.data.category_id),
            rollover_cap: form.data.rollover_cap === '' ? null : form.data.rollover_cap,
        };

        if (editingBudget) {
            router.patch(route('budgets.update', editingBudget.id), payload, {
                onSuccess: () => setShowModal(false),
            });
        } else {
            router.post(route('budgets.store'), payload, {
                onSuccess: () => setShowModal(false),
            });
        }
    };

    return (
        <AppShellLayout
            title="Budgets"
            header={<h1 className="text-xl font-bold tracking-tight">Budgets</h1>}
        >
            <Head title="Budgets" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-slate-600 dark:text-slate-400">
                    Track weekly (starts {auth?.settings?.week_starts_on || 'saturday'}) or monthly spending limits with optional positive surplus rollover.
                </p>
                <button
                    type="button"
                    onClick={openCreate}
                    className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                >
                    + New Budget
                </button>
            </div>

            {budgets.length === 0 ? (
                <div className="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    No budgets defined yet. Create an overall monthly budget or category spending limit to monitor progress.
                </div>
            ) : (
                <div className="grid gap-5 md:grid-cols-2">
                    {budgets.map((item) => {
                        const b = item.budget;
                        const pct = Math.min(100, Math.max(0, item.utilization_pct));
                        const barColor =
                            item.status === 'exceeded'
                                ? 'bg-rose-600'
                                : item.status === 'warning'
                                  ? 'bg-amber-500'
                                  : 'bg-emerald-600';

                        return (
                            <div
                                key={b.id}
                                className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <h2 className="text-base font-semibold">{b.name}</h2>
                                        <p className="text-xs text-slate-500 dark:text-slate-400">
                                            {b.category ? b.category.name : 'Overall Spending'} ·{' '}
                                            <span className="capitalize">{b.period_type}</span> ({item.period_start} to {item.period_end})
                                        </p>
                                    </div>
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                            item.status === 'exceeded'
                                                ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300'
                                                : item.status === 'warning'
                                                  ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                                  : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                        }`}
                                    >
                                        {Math.round(item.utilization_pct)}%
                                    </span>
                                </div>

                                <div className="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div
                                        className={`h-full rounded-full transition-all ${barColor}`}
                                        style={{ width: `${pct}%` }}
                                    />
                                </div>

                                <div className="mt-3 flex flex-wrap items-baseline justify-between text-sm">
                                    <span className="font-semibold tabular-nums">
                                        {formatBdt(item.spent, showZeroDecimals)} spent
                                    </span>
                                    <span className="text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                        Limit: {formatBdt(item.effective_limit, showZeroDecimals)}
                                        {Number(item.rollover_amount) > 0 &&
                                            ` (includes +${formatBdt(item.rollover_amount, showZeroDecimals)} rollover)`}
                                    </span>
                                </div>

                                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                                    <span className="font-medium tabular-nums text-slate-600 dark:text-slate-300">
                                        {Number(item.remaining) >= 0
                                            ? `${formatBdt(item.remaining, showZeroDecimals)} remaining`
                                            : `${formatBdt(String(Math.abs(Number(item.remaining))), showZeroDecimals)} over limit`}
                                    </span>
                                    <div className="flex gap-3 font-medium">
                                        <button
                                            type="button"
                                            onClick={() => openEdit(item)}
                                            className="text-slate-600 hover:underline dark:text-slate-300"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => router.delete(route('budgets.destroy', b.id))}
                                            className="text-rose-600 hover:underline dark:text-rose-400"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            {showModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submit}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">
                            {editingBudget ? 'Edit Budget' : 'New Budget'}
                        </h2>

                        <div className="mt-4 space-y-3.5">
                            <div>
                                <InputLabel htmlFor="b_name" value="Budget Name" />
                                <input
                                    id="b_name"
                                    type="text"
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="e.g., Monthly Food & Bazar"
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={form.errors.name} className="mt-1" />
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <InputLabel htmlFor="b_period" value="Period" />
                                    <select
                                        id="b_period"
                                        value={form.data.period_type}
                                        onChange={(e) => form.setData('period_type', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <option value="monthly">Monthly</option>
                                        <option value="weekly">Weekly</option>
                                    </select>
                                </div>
                                <div>
                                    <InputLabel htmlFor="b_limit" value="Limit (BDT)" />
                                    <input
                                        id="b_limit"
                                        type="number"
                                        step="0.01"
                                        min="1"
                                        value={form.data.amount_limit}
                                        onChange={(e) => form.setData('amount_limit', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                        required
                                    />
                                </div>
                            </div>

                            <div>
                                <InputLabel htmlFor="b_cat" value="Scope" />
                                <select
                                    id="b_cat"
                                    value={form.data.category_id}
                                    onChange={(e) => form.setData('category_id', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <option value="">Overall Spending (All Expense Categories)</option>
                                    {expenseCategories.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <InputLabel htmlFor="b_start" value="Start Date" />
                                <input
                                    id="b_start"
                                    type="date"
                                    value={form.data.start_date}
                                    onChange={(e) => form.setData('start_date', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                            </div>

                            <label className="flex items-start gap-2.5 rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-800">
                                <input
                                    type="checkbox"
                                    checked={form.data.rollover_enabled}
                                    onChange={(e) => form.setData('rollover_enabled', e.target.checked)}
                                    className="mt-0.5 rounded border-slate-300 text-emerald-600"
                                />
                                <span>
                                    <span className="font-medium">Roll over unspent surplus</span>
                                    <span className="block text-xs text-slate-500 dark:text-slate-400">
                                        Carries positive unspent balance to the next period (overspending resets to ৳0).
                                    </span>
                                </span>
                            </label>

                            {form.data.rollover_enabled && (
                                <div>
                                    <InputLabel htmlFor="b_cap" value="Rollover Cap (Optional BDT)" />
                                    <input
                                        id="b_cap"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={form.data.rollover_cap}
                                        onChange={(e) => form.setData('rollover_cap', e.target.value)}
                                        placeholder="No cap"
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                    />
                                </div>
                            )}
                        </div>

                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowModal(false)}
                                className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                Cancel
                            </button>
                            <PrimaryButton disabled={form.processing}>
                                {editingBudget ? 'Save Changes' : 'Create Budget'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            )}
        </AppShellLayout>
    );
}
