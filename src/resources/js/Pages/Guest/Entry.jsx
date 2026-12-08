import PrimaryButton from '@/Components/PrimaryButton';
import {
    computeGuestWalletBalances,
    emptyGuestState,
    loadGuestState,
    sanitizeCsvCell,
    saveGuestState,
} from '@/Utils/guestLedgerDb';
import { formatBdt } from '@/Utils/money';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function makeId(prefix) {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return `${prefix}-${crypto.randomUUID()}`;
    }
    return `${prefix}-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

export default function Entry() {
    const [state, setState] = useState(emptyGuestState);
    const [loaded, setLoaded] = useState(false);

    const [walletName, setWalletName] = useState('');
    const [walletType, setWalletType] = useState('cash');
    const [openingBalance, setOpeningBalance] = useState('0');

    const [txType, setTxType] = useState('expense');
    const [txAmount, setTxAmount] = useState('');
    const [txWalletId, setTxWalletId] = useState('');
    const [txCategoryId, setTxCategoryId] = useState('cat-food');
    const [txNote, setTxNote] = useState('');

    useEffect(() => {
        loadGuestState().then((s) => {
            setState(s);
            if (s.wallets[0]) setTxWalletId(s.wallets[0].local_id);
            setLoaded(true);
        });
    }, []);

    const persist = async (next) => {
        setState(next);
        await saveGuestState(next);
    };

    const addWallet = async (e) => {
        e.preventDefault();
        if (!walletName.trim()) return;
        const w = {
            local_id: makeId('w'),
            name: walletName.trim(),
            type: walletType,
            opening_balance: Number(openingBalance || 0).toFixed(2),
        };
        const next = { ...state, wallets: [...state.wallets, w] };
        await persist(next);
        if (!txWalletId) setTxWalletId(w.local_id);
        setWalletName('');
        setOpeningBalance('0');
    };

    const addTransaction = async (e) => {
        e.preventDefault();
        const amt = Number(txAmount);
        if (!amt || amt <= 0 || !txWalletId || !txCategoryId) return;
        const tx = {
            local_id: makeId('tx'),
            wallet_local_id: txWalletId,
            category_local_id: txCategoryId,
            type: txType,
            amount: amt.toFixed(2),
            occurred_at: new Date().toISOString(),
            note: txNote.trim(),
        };
        await persist({ ...state, transactions: [tx, ...state.transactions] });
        setTxAmount('');
        setTxNote('');
    };

    const downloadJsonBackup = () => {
        const blob = new Blob([JSON.stringify(state, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `amarhisab_guest_backup_${new Date().toISOString().slice(0, 10)}.json`;
        a.click();
        URL.revokeObjectURL(url);
    };

    const downloadCsvBackup = () => {
        const header = ['Date', 'Type', 'Amount (BDT)', 'Wallet', 'Category', 'Note'];
        const rows = state.transactions.map((tx) => {
            const w = state.wallets.find((x) => x.local_id === tx.wallet_local_id)?.name || '';
            const c = state.categories.find((x) => x.local_id === tx.category_local_id)?.name || '';
            return [tx.occurred_at, tx.type, tx.amount, w, c, tx.note || '']
                .map((cell) => `"${sanitizeCsvCell(cell).replace(/"/g, '""')}"`)
                .join(',');
        });
        const csv = [header.join(','), ...rows].join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `amarhisab_guest_transactions_${new Date().toISOString().slice(0, 10)}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    };

    const balances = computeGuestWalletBalances(state);
    const totalOwned = Object.values(balances).reduce((acc, v) => acc + v, 0);
    const matchingCats = state.categories.filter((c) => c.type === txType);

    return (
        <div className="min-h-screen bg-slate-50 px-4 py-8 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title="Guest Mode — Local BDT Ledger" />

            <div className="mx-auto max-w-5xl space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900/60 dark:bg-amber-950/40">
                    <div>
                        <span className="inline-flex rounded-full bg-amber-200/70 px-2.5 py-0.5 text-xs font-semibold text-amber-900 dark:bg-amber-900 dark:text-amber-200">
                            Local Browser Mode (IndexedDB)
                        </span>
                        <h1 className="mt-2 text-2xl font-bold tracking-tight">AmarHisab Guest Ledger</h1>
                        <p className="mt-1 text-xs text-amber-900/80 dark:text-amber-200/80">
                            Your records stay privately in this browser. Back up regularly or sign up to import them into your cloud account.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={downloadJsonBackup}
                            className="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            Backup JSON
                        </button>
                        <button
                            type="button"
                            onClick={downloadCsvBackup}
                            className="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            Export CSV
                        </button>
                        <Link
                            href={route('register')}
                            className="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                        >
                            Upgrade &amp; Sync to Cloud →
                        </Link>
                    </div>
                </div>

                {/* Total Balance */}
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Total Recorded Funds (Local)
                    </p>
                    <p className="mt-1 text-3xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                        {formatBdt(totalOwned.toFixed(2))}
                    </p>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Create Guest Wallet */}
                    <form
                        onSubmit={addWallet}
                        className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-base font-semibold">1. Add Local Wallet</h2>
                        <div className="mt-3 grid gap-3 sm:grid-cols-3">
                            <input
                                type="text"
                                value={walletName}
                                onChange={(e) => setWalletName(e.target.value)}
                                placeholder="Cash / bKash"
                                className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                required
                            />
                            <select
                                value={walletType}
                                onChange={(e) => setWalletType(e.target.value)}
                                className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                            >
                                <option value="cash">Cash</option>
                                <option value="bank">Bank</option>
                                <option value="mfs">MFS</option>
                            </select>
                            <input
                                type="number"
                                step="0.01"
                                value={openingBalance}
                                onChange={(e) => setOpeningBalance(e.target.value)}
                                placeholder="Opening BDT"
                                className="rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                        <PrimaryButton className="mt-3">Add Wallet</PrimaryButton>

                        {loaded && state.wallets.length > 0 && (
                            <ul className="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                                {state.wallets.map((w) => (
                                    <li key={w.local_id} className="flex justify-between py-2">
                                        <span className="font-medium">
                                            {w.name} <span className="text-xs uppercase text-slate-400">({w.type})</span>
                                        </span>
                                        <span className="font-semibold tabular-nums">
                                            {formatBdt((balances[w.local_id] ?? 0).toFixed(2))}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </form>

                    {/* Quick Guest Transaction */}
                    <form
                        onSubmit={addTransaction}
                        className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-base font-semibold">2. Quick Record Transaction</h2>
                        <div className="mt-3 space-y-3">
                            <div className="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTxType('expense');
                                        setTxCategoryId('cat-food');
                                    }}
                                    className={`rounded-lg py-1.5 text-xs font-semibold ${
                                        txType === 'expense'
                                            ? 'bg-rose-600 text-white'
                                            : 'bg-slate-100 dark:bg-slate-800'
                                    }`}
                                >
                                    Expense
                                </button>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTxType('income');
                                        setTxCategoryId('cat-salary');
                                    }}
                                    className={`rounded-lg py-1.5 text-xs font-semibold ${
                                        txType === 'income'
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-slate-100 dark:bg-slate-800'
                                    }`}
                                >
                                    Income
                                </button>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    value={txAmount}
                                    onChange={(e) => setTxAmount(e.target.value)}
                                    placeholder="Amount (BDT)"
                                    className="rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <select
                                    value={txWalletId}
                                    onChange={(e) => setTxWalletId(e.target.value)}
                                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    required
                                >
                                    <option value="">Select wallet...</option>
                                    {state.wallets.map((w) => (
                                        <option key={w.local_id} value={w.local_id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <select
                                    value={txCategoryId}
                                    onChange={(e) => setTxCategoryId(e.target.value)}
                                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {matchingCats.map((c) => (
                                        <option key={c.local_id} value={c.local_id}>{c.name}</option>
                                    ))}
                                </select>
                                <input
                                    type="text"
                                    value={txNote}
                                    onChange={(e) => setTxNote(e.target.value)}
                                    placeholder="Optional note"
                                    className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                />
                            </div>
                            <PrimaryButton disabled={state.wallets.length === 0}>
                                Save Local Transaction
                            </PrimaryButton>
                        </div>

                        {state.transactions.length > 0 && (
                            <ul className="mt-4 divide-y divide-slate-100 text-xs dark:divide-slate-800">
                                {state.transactions.slice(0, 6).map((t) => (
                                    <li key={t.local_id} className="flex justify-between py-2">
                                        <span>
                                            {state.categories.find((c) => c.local_id === t.category_local_id)?.name}
                                            {t.note ? ` · ${t.note}` : ''}
                                        </span>
                                        <span className={t.type === 'income' ? 'font-semibold text-emerald-600' : 'font-semibold text-rose-600'}>
                                            {t.type === 'income' ? '+' : '-'}{formatBdt(t.amount)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </form>
                </div>
            </div>
        </div>
    );
}
