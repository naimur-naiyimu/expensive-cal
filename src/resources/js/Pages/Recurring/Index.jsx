import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ rules = [], wallets = [], categories = [] }) {
    const { auth, flash } = usePage().props;
    const showZeroDecimals = Boolean(auth?.settings?.show_zero_decimals);

    const [showModal, setShowModal] = useState(false);
    const [editingRule, setEditingRule] = useState(null);

    const defaultCatsFor = (type) => categories.filter((c) => c.type === type);

    const form = useForm({
        type: 'expense',
        amount: '',
        wallet_id: wallets[0]?.id || '',
        category_id: defaultCatsFor('expense')[0]?.id || '',
        frequency: 'monthly',
        interval_value: 1,
        day_of_month: '',
        start_date: new Date().toISOString().slice(0, 10),
        end_date: '',
        note: '',
    });

    const openCreate = () => {
        setEditingRule(null);
        form.setData({
            type: 'expense',
            amount: '',
            wallet_id: wallets[0]?.id || '',
            category_id: defaultCatsFor('expense')[0]?.id || '',
            frequency: 'monthly',
            interval_value: 1,
            day_of_month: '',
            start_date: new Date().toISOString().slice(0, 10),
            end_date: '',
            note: '',
        });
        form.clearErrors();
        setShowModal(true);
    };

    const openEdit = (rule) => {
        setEditingRule(rule);
        form.setData({
            type: rule.type,
            amount: String(rule.amount),
            wallet_id: rule.wallet_id,
            category_id: rule.category_id,
            frequency: rule.frequency,
            interval_value: rule.interval_value || 1,
            day_of_month: rule.day_of_month ? String(rule.day_of_month) : '',
            start_date: String(rule.start_date).slice(0, 10),
            end_date: rule.end_date ? String(rule.end_date).slice(0, 10) : '',
            note: rule.note || '',
        });
        form.clearErrors();
        setShowModal(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const payload = {
            ...form.data,
            day_of_month: form.data.day_of_month === '' ? null : Number(form.data.day_of_month),
            end_date: form.data.end_date === '' ? null : form.data.end_date,
        };

        if (editingRule) {
            router.patch(route('recurring.update', editingRule.id), payload, {
                onSuccess: () => setShowModal(false),
            });
        } else {
            router.post(route('recurring.store'), payload, {
                onSuccess: () => setShowModal(false),
            });
        }
    };

    const visibleCategories = defaultCatsFor(form.data.type);

    return (
        <AppShellLayout
            title="Recurring"
            header={<h1 className="text-xl font-bold tracking-tight">Recurring Schedules</h1>}
        >
            <Head title="Recurring Schedules" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-slate-600 dark:text-slate-400">
                    Automate rent, salary, bills, or subscriptions with duplicate-safe generation.
                </p>
                <button
                    type="button"
                    onClick={openCreate}
                    disabled={wallets.length === 0}
                    className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                >
                    + New Schedule
                </button>
            </div>

            {rules.length === 0 ? (
                <div className="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    No recurring schedules yet. Add monthly salary, house rent, or internet bills here.
                </div>
            ) : (
                <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                        {rules.map((rule) => (
                            <li
                                key={rule.id}
                                className={`flex flex-wrap items-center justify-between gap-4 px-5 py-4 ${
                                    !rule.is_active ? 'opacity-65' : ''
                                }`}
                            >
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-semibold">{rule.category?.name}</span>
                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs capitalize text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            Every {rule.interval_value > 1 ? `${rule.interval_value} ` : ''}
                                            {rule.frequency}
                                        </span>
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                                rule.is_active
                                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                                    : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                            }`}
                                        >
                                            {rule.is_active ? 'Active' : 'Paused'}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        {rule.wallet?.name} · Next run: {String(rule.next_run_date).slice(0, 10)}
                                        {rule.note ? ` · ${rule.note}` : ''}
                                    </p>
                                </div>

                                <div className="flex items-center gap-4">
                                    <span
                                        className={`text-base font-bold tabular-nums ${
                                            rule.type === 'income'
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-rose-600 dark:text-rose-400'
                                        }`}
                                    >
                                        {rule.type === 'income' ? '+' : '-'}
                                        {formatBdt(rule.amount, showZeroDecimals)}
                                    </span>

                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(route('recurring.toggle', rule.id), {
                                                is_active: !rule.is_active,
                                            })
                                        }
                                        className="text-xs font-medium text-slate-600 hover:underline dark:text-slate-300"
                                    >
                                        {rule.is_active ? 'Pause' : 'Resume'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => openEdit(rule)}
                                        className="text-xs font-medium text-slate-600 hover:underline dark:text-slate-300"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => router.delete(route('recurring.destroy', rule.id))}
                                        className="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {showModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submit}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">
                            {editingRule ? 'Edit Recurring Schedule' : 'New Recurring Schedule'}
                        </h2>

                        <div className="mt-4 space-y-3.5">
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <InputLabel htmlFor="r_type" value="Type" />
                                    <select
                                        id="r_type"
                                        value={form.data.type}
                                        onChange={(e) => {
                                            const t = e.target.value;
                                            form.setData((prev) => ({
                                                ...prev,
                                                type: t,
                                                category_id: defaultCatsFor(t)[0]?.id || '',
                                            }));
                                        }}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <option value="expense">Expense</option>
                                        <option value="income">Income</option>
                                    </select>
                                </div>
                                <div>
                                    <InputLabel htmlFor="r_amount" value="Amount (BDT)" />
                                    <input
                                        id="r_amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        value={form.data.amount}
                                        onChange={(e) => form.setData('amount', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                        required
                                    />
                                    <InputError message={form.errors.amount} className="mt-1" />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <InputLabel htmlFor="r_wallet" value="Wallet" />
                                    <select
                                        id="r_wallet"
                                        value={form.data.wallet_id}
                                        onChange={(e) => form.setData('wallet_id', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        {wallets.map((w) => (
                                            <option key={w.id} value={w.id}>{w.name}</option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <InputLabel htmlFor="r_category" value="Category" />
                                    <select
                                        id="r_category"
                                        value={form.data.category_id}
                                        onChange={(e) => form.setData('category_id', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        {visibleCategories.map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <InputLabel htmlFor="r_freq" value="Frequency" />
                                    <select
                                        id="r_freq"
                                        value={form.data.frequency}
                                        onChange={(e) => form.setData('frequency', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <option value="daily">Daily</option>
                                        <option value="weekly">Weekly</option>
                                        <option value="monthly">Monthly</option>
                                        <option value="yearly">Yearly</option>
                                    </select>
                                </div>
                                <div>
                                    <InputLabel htmlFor="r_interval" value="Every N" />
                                    <input
                                        id="r_interval"
                                        type="number"
                                        min="1"
                                        value={form.data.interval_value}
                                        onChange={(e) => form.setData('interval_value', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                        required
                                    />
                                </div>
                            </div>

                            {!editingRule && (
                                <div className="grid grid-cols-2 gap-3">
                                    <div>
                                        <InputLabel htmlFor="r_start" value="Start Date" />
                                        <input
                                            id="r_start"
                                            type="date"
                                            value={form.data.start_date}
                                            onChange={(e) => form.setData('start_date', e.target.value)}
                                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                            required
                                        />
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="r_end" value="End Date (Optional)" />
                                        <input
                                            id="r_end"
                                            type="date"
                                            value={form.data.end_date}
                                            onChange={(e) => form.setData('end_date', e.target.value)}
                                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                        />
                                    </div>
                                </div>
                            )}

                            <div>
                                <InputLabel htmlFor="r_note" value="Note" />
                                <input
                                    id="r_note"
                                    type="text"
                                    value={form.data.note}
                                    onChange={(e) => form.setData('note', e.target.value)}
                                    placeholder="e.g., Monthly Wi-Fi bill"
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                />
                            </div>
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
                                {editingRule ? 'Save Changes' : 'Create Schedule'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            )}
        </AppShellLayout>
    );
}
