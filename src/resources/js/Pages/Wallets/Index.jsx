import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

function makeUuid() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    return `idemp-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

const WALLET_TYPE_LABELS = {
    cash: 'Cash',
    bank: 'Bank Account',
    mfs: 'MFS (bKash / Nagad / Rocket)',
};

export default function Index({
    wallets = [],
    totalOwned = '0.00',
    recentTransfers = [],
    recentAdjustments = [],
}) {
    const { auth, flash } = usePage().props;
    const showZeroDecimals = Boolean(auth?.settings?.show_zero_decimals);
    const activeWallets = wallets.filter((w) => !w.is_archived);

    const [showWalletModal, setShowWalletModal] = useState(false);
    const [editingWallet, setEditingWallet] = useState(null);
    const [showTransferModal, setShowTransferModal] = useState(false);
    const [adjustingWallet, setAdjustingWallet] = useState(null);

    const walletForm = useForm({
        name: '',
        type: 'cash',
        opening_balance: '0',
    });

    const transferForm = useForm({
        from_wallet_id: activeWallets[0]?.id || '',
        to_wallet_id: activeWallets[1]?.id || '',
        amount: '',
        note: '',
        idempotency_key: makeUuid(),
    });

    const adjustForm = useForm({
        signed_amount: '',
        reason: '',
        idempotency_key: makeUuid(),
    });

    const openCreateWallet = () => {
        setEditingWallet(null);
        walletForm.setData({ name: '', type: 'cash', opening_balance: '0' });
        walletForm.clearErrors();
        setShowWalletModal(true);
    };

    const openEditWallet = (wallet) => {
        setEditingWallet(wallet);
        walletForm.setData({
            name: wallet.name,
            type: wallet.type,
            opening_balance: String(wallet.opening_balance),
        });
        walletForm.clearErrors();
        setShowWalletModal(true);
    };

    const submitWallet = (e) => {
        e.preventDefault();
        if (editingWallet) {
            walletForm.patch(route('wallets.update', editingWallet.id), {
                onSuccess: () => setShowWalletModal(false),
            });
        } else {
            walletForm.post(route('wallets.store'), {
                onSuccess: () => setShowWalletModal(false),
            });
        }
    };

    const openTransfer = () => {
        transferForm.setData({
            from_wallet_id: activeWallets[0]?.id || '',
            to_wallet_id: activeWallets[1]?.id || '',
            amount: '',
            note: '',
            idempotency_key: makeUuid(),
        });
        transferForm.clearErrors();
        setShowTransferModal(true);
    };

    const submitTransfer = (e) => {
        e.preventDefault();
        transferForm.post(route('transfers.store'), {
            onSuccess: () => {
                transferForm.setData('idempotency_key', makeUuid());
                setShowTransferModal(false);
            },
        });
    };

    const openAdjust = (wallet) => {
        setAdjustingWallet(wallet);
        adjustForm.setData({
            signed_amount: '',
            reason: '',
            idempotency_key: makeUuid(),
        });
        adjustForm.clearErrors();
    };

    const submitAdjust = (e) => {
        e.preventDefault();
        if (!adjustingWallet) return;
        adjustForm.post(route('wallets.adjustments.store', adjustingWallet.id), {
            onSuccess: () => {
                adjustForm.setData('idempotency_key', makeUuid());
                setAdjustingWallet(null);
            },
        });
    };

    return (
        <AppShellLayout
            title="Wallets"
            header={<h1 className="text-xl font-bold tracking-tight">Wallets &amp; Transfers</h1>}
        >
            <Head title="Wallets" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            {/* Header Summary + Actions */}
            <div className="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div>
                    <p className="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Total Recorded Funds (Active Wallets)
                    </p>
                    <p className="mt-1 text-3xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                        {formatBdt(totalOwned, showZeroDecimals)}
                    </p>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Balances are user-recorded from your entries (not bank-verified). Transfers never inflate income or expenses.
                    </p>
                </div>

                <div className="flex flex-wrap gap-2.5">
                    <button
                        type="button"
                        onClick={openCreateWallet}
                        className="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
                    >
                        + New Wallet
                    </button>
                    <button
                        type="button"
                        onClick={openTransfer}
                        disabled={activeWallets.length < 2}
                        className="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                    >
                        Transfer Funds
                    </button>
                </div>
            </div>

            {/* Wallets Grid */}
            <div className="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                {wallets.map((wallet) => {
                    const isNeg = Number(wallet.current_balance) < 0;
                    const bd = wallet.breakdown || {};
                    return (
                        <div
                            key={wallet.id}
                            className={`rounded-2xl border bg-white p-5 shadow-sm dark:bg-slate-900 ${
                                wallet.is_archived
                                    ? 'border-dashed border-slate-300 opacity-65 dark:border-slate-700'
                                    : 'border-slate-200 dark:border-slate-800'
                            }`}
                        >
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <h2 className="text-base font-semibold">{wallet.name}</h2>
                                    <span className="mt-1 inline-block rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        {WALLET_TYPE_LABELS[wallet.type] || wallet.type}
                                    </span>
                                </div>
                                {wallet.is_archived && (
                                    <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                        Archived
                                    </span>
                                )}
                            </div>

                            <p
                                className={`mt-4 text-2xl font-bold tabular-nums ${
                                    isNeg
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-slate-900 dark:text-slate-100'
                                }`}
                            >
                                {formatBdt(wallet.current_balance, showZeroDecimals)}
                            </p>

                            {isNeg && (
                                <p className="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">
                                    Warning: Wallet balance is below ৳0
                                </p>
                            )}

                            {/* Balance Transparency Breakdown */}
                            <dl className="mt-4 space-y-1 border-t border-slate-100 pt-3 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400">
                                <div className="flex justify-between">
                                    <dt>Opening</dt>
                                    <dd className="tabular-nums">{formatBdt(bd.opening_balance, showZeroDecimals)}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt>Transfers In / Out</dt>
                                    <dd className="tabular-nums">
                                        +{formatBdt(bd.transfers_in, showZeroDecimals)} / -
                                        {formatBdt(bd.transfers_out, showZeroDecimals)}
                                    </dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt>Adjustments</dt>
                                    <dd className="tabular-nums">{formatBdt(bd.adjustments, showZeroDecimals)}</dd>
                                </div>
                            </dl>

                            <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3 text-xs font-medium dark:border-slate-800">
                                {!wallet.is_archived && (
                                    <button
                                        type="button"
                                        onClick={() => openAdjust(wallet)}
                                        className="rounded-lg bg-slate-100 px-2.5 py-1.5 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                    >
                                        Adjust
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={() => openEditWallet(wallet)}
                                    className="rounded-lg bg-slate-100 px-2.5 py-1.5 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.post(route('wallets.archive', wallet.id), {
                                            archived: !wallet.is_archived,
                                        })
                                    }
                                    className="rounded-lg px-2.5 py-1.5 text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
                                >
                                    {wallet.is_archived ? 'Restore' : 'Archive'}
                                </button>
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Recent Transfers & Adjustments */}
            <div className="mt-8 grid gap-6 lg:grid-cols-2">
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-base font-semibold">Recent Transfers</h2>
                    {recentTransfers.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">
                            No transfers recorded yet.
                        </p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {recentTransfers.map((t) => (
                                <li key={t.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <p className="font-medium">
                                            {t.from_wallet?.name} → {t.to_wallet?.name}
                                        </p>
                                        {t.note && (
                                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                                {t.note}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="font-semibold tabular-nums">
                                            {formatBdt(t.amount, showZeroDecimals)}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => router.delete(route('transfers.destroy', t.id))}
                                            className="text-xs text-rose-600 hover:underline dark:text-rose-400"
                                        >
                                            Reverse
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-base font-semibold">Recent Balance Adjustments</h2>
                    {recentAdjustments.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">
                            No balance adjustments recorded yet.
                        </p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {recentAdjustments.map((a) => (
                                <li key={a.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <p className="font-medium">{a.wallet?.name}</p>
                                        <p className="text-xs text-slate-500 dark:text-slate-400">
                                            {a.reason}
                                        </p>
                                    </div>
                                    <span className="font-semibold tabular-nums">
                                        {formatBdt(a.signed_amount, showZeroDecimals)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>

            {/* Create / Edit Wallet Modal */}
            {showWalletModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submitWallet}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">
                            {editingWallet ? 'Edit Wallet' : 'New Wallet'}
                        </h2>

                        <div className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="wallet_name" value="Wallet Name" />
                                <input
                                    id="wallet_name"
                                    type="text"
                                    value={walletForm.data.name}
                                    onChange={(e) => walletForm.setData('name', e.target.value)}
                                    placeholder="e.g., Cash in Pocket, bKash, DBBL"
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={walletForm.errors.name} className="mt-1" />
                            </div>

                            <div>
                                <InputLabel htmlFor="wallet_type" value="Wallet Type" />
                                <select
                                    id="wallet_type"
                                    value={walletForm.data.type}
                                    onChange={(e) => walletForm.setData('type', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank Account</option>
                                    <option value="mfs">MFS (bKash / Nagad / Rocket)</option>
                                </select>
                                <InputError message={walletForm.errors.type} className="mt-1" />
                            </div>

                            <div>
                                <InputLabel htmlFor="opening_balance" value="Opening Balance (BDT)" />
                                <input
                                    id="opening_balance"
                                    type="number"
                                    step="0.01"
                                    value={walletForm.data.opening_balance}
                                    onChange={(e) => walletForm.setData('opening_balance', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={walletForm.errors.opening_balance} className="mt-1" />
                            </div>
                        </div>

                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowWalletModal(false)}
                                className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                Cancel
                            </button>
                            <PrimaryButton disabled={walletForm.processing}>
                                {editingWallet ? 'Save Changes' : 'Create Wallet'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            )}

            {/* Transfer Modal */}
            {showTransferModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submitTransfer}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">Transfer Between Wallets</h2>

                        <div className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="from_wallet" value="From Wallet" />
                                <select
                                    id="from_wallet"
                                    value={transferForm.data.from_wallet_id}
                                    onChange={(e) => transferForm.setData('from_wallet_id', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {activeWallets.map((w) => (
                                        <option key={w.id} value={w.id}>
                                            {w.name} ({formatBdt(w.current_balance, showZeroDecimals)})
                                        </option>
                                    ))}
                                </select>
                                <InputError message={transferForm.errors.from_wallet_id} className="mt-1" />
                            </div>

                            <div>
                                <InputLabel htmlFor="to_wallet" value="To Wallet" />
                                <select
                                    id="to_wallet"
                                    value={transferForm.data.to_wallet_id}
                                    onChange={(e) => transferForm.setData('to_wallet_id', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {activeWallets.map((w) => (
                                        <option key={w.id} value={w.id}>
                                            {w.name} ({formatBdt(w.current_balance, showZeroDecimals)})
                                        </option>
                                    ))}
                                </select>
                                <InputError message={transferForm.errors.to_wallet_id} className="mt-1" />
                            </div>

                            <div>
                                <InputLabel htmlFor="transfer_amount" value="Amount (BDT)" />
                                <input
                                    id="transfer_amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    value={transferForm.data.amount}
                                    onChange={(e) => transferForm.setData('amount', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={transferForm.errors.amount} className="mt-1" />
                            </div>

                            <div>
                                <InputLabel htmlFor="transfer_note" value="Note (Optional)" />
                                <input
                                    id="transfer_note"
                                    type="text"
                                    value={transferForm.data.note}
                                    onChange={(e) => transferForm.setData('note', e.target.value)}
                                    placeholder="e.g., ATM withdrawal to Cash"
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                />
                                <InputError message={transferForm.errors.note} className="mt-1" />
                            </div>
                        </div>

                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowTransferModal(false)}
                                className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                Cancel
                            </button>
                            <PrimaryButton disabled={transferForm.processing}>
                                Confirm Transfer
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            )}

            {/* Balance Adjustment Modal */}
            {adjustingWallet && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submitAdjust}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">
                            Adjust Balance — {adjustingWallet.name}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Enter a positive or negative BDT delta (e.g. +200 or -50) to reconcile recorded cash.
                        </p>

                        <div className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="signed_amount" value="Signed Delta (BDT)" />
                                <input
                                    id="signed_amount"
                                    type="number"
                                    step="0.01"
                                    value={adjustForm.data.signed_amount}
                                    onChange={(e) => adjustForm.setData('signed_amount', e.target.value)}
                                    placeholder="-50.00 or 200.00"
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={adjustForm.errors.signed_amount} className="mt-1" />
                            </div>

                            <div>
                                <InputLabel htmlFor="adjust_reason" value="Reason" />
                                <input
                                    id="adjust_reason"
                                    type="text"
                                    value={adjustForm.data.reason}
                                    onChange={(e) => adjustForm.setData('reason', e.target.value)}
                                    placeholder="e.g., Physical cash count reconciliation"
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={adjustForm.errors.reason} className="mt-1" />
                            </div>
                        </div>

                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setAdjustingWallet(null)}
                                className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                Cancel
                            </button>
                            <PrimaryButton disabled={adjustForm.processing}>
                                Apply Adjustment
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            )}
        </AppShellLayout>
    );
}
