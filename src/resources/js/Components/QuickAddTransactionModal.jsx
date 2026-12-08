import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { formatBdt } from '@/Utils/money';
import { Link, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function makeUuid() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    return `idemp-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function nowLocalInput() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

export default function QuickAddTransactionModal({ open, onClose }) {
    const { auth, quickEntryData } = usePage().props;
    const wallets = quickEntryData?.wallets || [];
    const categories = quickEntryData?.categories || [];
    const showZeroDecimals = Boolean(auth?.settings?.show_zero_decimals);

    const [showDetailed, setShowDetailed] = useState(false);

    const defaultCatsFor = (type) => categories.filter((c) => c.type === type);

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        type: 'expense',
        amount: '',
        wallet_id: wallets[0]?.id || '',
        category_id: defaultCatsFor('expense')[0]?.id || '',
        occurred_at: '',
        note: '',
        idempotency_key: makeUuid(),
    });

    useEffect(() => {
        if (open) {
            const matching = defaultCatsFor(data.type);
            setData((prev) => ({
                ...prev,
                wallet_id: prev.wallet_id || wallets[0]?.id || '',
                category_id: matching.some((c) => String(c.id) === String(prev.category_id))
                    ? prev.category_id
                    : matching[0]?.id || '',
                idempotency_key: makeUuid(),
            }));
            clearErrors();
        }
    }, [open]);

    if (!open) return null;

    const visibleCategories = defaultCatsFor(data.type);

    const switchType = (nextType) => {
        const matching = defaultCatsFor(nextType);
        setData((prev) => ({
            ...prev,
            type: nextType,
            category_id: matching[0]?.id || '',
        }));
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('transactions.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setData((prev) => ({
                    ...prev,
                    amount: '',
                    note: '',
                    occurred_at: '',
                    idempotency_key: makeUuid(),
                }));
                setShowDetailed(false);
                onClose();
            },
        });
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 p-0 sm:items-center sm:p-4"
            role="dialog"
            aria-modal="true"
        >
            <div className="w-full max-w-lg rounded-t-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900 sm:rounded-2xl">
                <div className="flex items-center justify-between">
                    <h2 className="text-lg font-bold">Quick Add Transaction</h2>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg px-2 py-1 text-sm text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
                    >
                        ✕
                    </button>
                </div>

                {wallets.length === 0 ? (
                    <div className="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                        <p className="font-medium">Create your first wallet before recording a transaction.</p>
                        <Link
                            href={route('wallets.index')}
                            onClick={onClose}
                            className="mt-2 inline-flex font-semibold underline"
                        >
                            Go to Wallets →
                        </Link>
                    </div>
                ) : (
                    <form onSubmit={submit} className="mt-4 space-y-4">
                        {/* Type Toggle */}
                        <div className="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                            <button
                                type="button"
                                onClick={() => switchType('expense')}
                                className={`rounded-lg py-2 text-sm font-semibold transition ${
                                    data.type === 'expense'
                                        ? 'bg-rose-600 text-white shadow-sm'
                                        : 'text-slate-600 dark:text-slate-300'
                                }`}
                            >
                                Expense
                            </button>
                            <button
                                type="button"
                                onClick={() => switchType('income')}
                                className={`rounded-lg py-2 text-sm font-semibold transition ${
                                    data.type === 'income'
                                        ? 'bg-emerald-600 text-white shadow-sm'
                                        : 'text-slate-600 dark:text-slate-300'
                                }`}
                            >
                                Income
                            </button>
                        </div>

                        {/* Amount */}
                        <div>
                            <InputLabel htmlFor="quick_amount" value="Amount (BDT ৳)" />
                            <input
                                id="quick_amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                autoFocus
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value)}
                                placeholder="0"
                                className="mt-1 block w-full rounded-xl border-slate-300 text-2xl font-bold tabular-nums focus:border-emerald-500 focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-800"
                                required
                            />
                            <InputError message={errors.amount} className="mt-1" />
                        </div>

                        {/* Category Chips */}
                        <div>
                            <InputLabel value="Category" />
                            <div className="mt-1.5 flex flex-wrap gap-1.5">
                                {visibleCategories.map((cat) => {
                                    const selected = String(data.category_id) === String(cat.id);
                                    return (
                                        <button
                                            key={cat.id}
                                            type="button"
                                            onClick={() => setData('category_id', cat.id)}
                                            className={`rounded-full border px-3 py-1 text-xs font-medium transition ${
                                                selected
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'
                                            }`}
                                        >
                                            {cat.name}
                                        </button>
                                    );
                                })}
                            </div>
                            <InputError message={errors.category_id} className="mt-1" />
                        </div>

                        {/* Wallet Selector */}
                        <div>
                            <InputLabel htmlFor="quick_wallet" value="Wallet" />
                            <select
                                id="quick_wallet"
                                value={data.wallet_id}
                                onChange={(e) => setData('wallet_id', e.target.value)}
                                className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                            >
                                {wallets.map((w) => (
                                    <option key={w.id} value={w.id}>
                                        {w.name} ({formatBdt(w.current_balance, showZeroDecimals)})
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.wallet_id} className="mt-1" />
                        </div>

                        {/* Progressive Disclosure: Detailed Mode */}
                        <div>
                            <button
                                type="button"
                                onClick={() => {
                                    setShowDetailed((prev) => !prev);
                                    if (!data.occurred_at) {
                                        setData('occurred_at', nowLocalInput());
                                    }
                                }}
                                className="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                            >
                                {showDetailed ? 'Hide date & notes' : '+ Add date & notes (Detailed mode)'}
                            </button>

                            {showDetailed && (
                                <div className="mt-3 space-y-3 rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                                    <div>
                                        <InputLabel htmlFor="quick_date" value="Date & Time" />
                                        <input
                                            id="quick_date"
                                            type="datetime-local"
                                            value={data.occurred_at}
                                            onChange={(e) => setData('occurred_at', e.target.value)}
                                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                        />
                                        <InputError message={errors.occurred_at} className="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="quick_note" value="Note" />
                                        <input
                                            id="quick_note"
                                            type="text"
                                            maxLength={500}
                                            value={data.note}
                                            onChange={(e) => setData('note', e.target.value)}
                                            placeholder="e.g., Lunch, Rickshaw fare, Bazar"
                                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                        />
                                        <InputError message={errors.note} className="mt-1" />
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                onClick={onClose}
                                className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                Cancel
                            </button>
                            <PrimaryButton disabled={processing}>
                                {processing ? 'Saving...' : 'Save Transaction'}
                            </PrimaryButton>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}
