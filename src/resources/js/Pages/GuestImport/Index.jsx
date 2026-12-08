import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { clearGuestState, loadGuestState } from '@/Utils/guestLedgerDb';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function Index({ batches = [] }) {
    const { flash } = usePage().props;
    const [guestState, setGuestState] = useState(null);
    const [importing, setImporting] = useState(false);

    useEffect(() => {
        loadGuestState().then(setGuestState);
    }, []);

    const hasGuestData =
        guestState &&
        (guestState.wallets.length > 0 || guestState.transactions.length > 0 || guestState.transfers.length > 0);

    const runImport = () => {
        if (!guestState || !hasGuestData) return;
        setImporting(true);
        router.post(
            route('guest-import.store'),
            {
                idempotency_key: guestState.batch_idempotency_key,
                categories: guestState.categories,
                wallets: guestState.wallets,
                transactions: guestState.transactions,
                transfers: guestState.transfers,
            },
            {
                onSuccess: async () => {
                    const fresh = await clearGuestState();
                    setGuestState(fresh);
                },
                onFinish: () => setImporting(false),
            },
        );
    };

    return (
        <AppShellLayout
            title="Guest Import"
            header={<h1 className="text-xl font-bold tracking-tight">Import Local Guest Data</h1>}
        >
            <Head title="Import Guest Data" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 className="text-base font-semibold">Browser IndexedDB Status</h2>
                {!guestState ? (
                    <p className="mt-2 text-sm text-slate-500">Checking local browser storage...</p>
                ) : hasGuestData ? (
                    <div className="mt-3 space-y-4">
                        <p className="text-sm text-slate-600 dark:text-slate-300">
                            Found local guest records ready to import atomically into your cloud account:
                        </p>
                        <ul className="flex flex-wrap gap-3 text-xs font-semibold">
                            <li className="rounded-lg bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                                {guestState.wallets.length} Wallet(s)
                            </li>
                            <li className="rounded-lg bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                                {guestState.transactions.length} Transaction(s)
                            </li>
                            <li className="rounded-lg bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                                {guestState.transfers.length} Transfer(s)
                            </li>
                        </ul>
                        <PrimaryButton onClick={runImport} disabled={importing}>
                            {importing ? 'Importing...' : 'Import to Cloud Account'}
                        </PrimaryButton>
                    </div>
                ) : (
                    <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        No pending local guest records found in this browser. You can try Guest Mode anytime at{' '}
                        <Link href={route('guest.entry')} className="font-medium text-emerald-600 hover:underline">
                            /guest
                        </Link>
                        .
                    </p>
                )}
            </div>

            {batches.length > 0 && (
                <div className="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-base font-semibold">Completed Import History</h2>
                    <ul className="mt-3 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        {batches.map((b) => (
                            <li key={b.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                <span>
                                    Batch #{b.id} · {b.wallets_imported} wallet(s), {b.transactions_imported} tx(s),{' '}
                                    {b.transfers_imported} transfer(s)
                                </span>
                                <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold uppercase text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                    {b.status}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </AppShellLayout>
    );
}
