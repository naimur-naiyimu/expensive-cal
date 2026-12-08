import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';

export default function Index({ exports = [], wallets = [] }) {
    const { flash } = usePage().props;

    const form = useForm({
        type: '',
        wallet_id: '',
        date_from: '',
        date_to: '',
    });

    const submit = (e) => {
        e.preventDefault();
        form.post(route('exports.store'));
    };

    return (
        <AppShellLayout
            title="CSV Exports"
            header={<h1 className="text-xl font-bold tracking-tight">Data Export (CSV)</h1>}
        >
            <Head title="CSV Exports" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            <form
                onSubmit={submit}
                className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 className="text-base font-semibold">Generate Transaction CSV</h2>
                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    All user-entered fields are protected against spreadsheet formula injection (`=`, `+`, `-`, `@`).
                </p>

                <div className="mt-4 grid gap-3 sm:grid-cols-4">
                    <select
                        value={form.data.type}
                        onChange={(e) => form.setData('type', e.target.value)}
                        className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                        <option value="">All Types</option>
                        <option value="expense">Expenses Only</option>
                        <option value="income">Income Only</option>
                    </select>

                    <select
                        value={form.data.wallet_id}
                        onChange={(e) => form.setData('wallet_id', e.target.value)}
                        className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                        <option value="">All Wallets</option>
                        {wallets.map((w) => (
                            <option key={w.id} value={w.id}>{w.name}</option>
                        ))}
                    </select>

                    <input
                        type="date"
                        value={form.data.date_from}
                        onChange={(e) => form.setData('date_from', e.target.value)}
                        className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                    />
                    <input
                        type="date"
                        value={form.data.date_to}
                        onChange={(e) => form.setData('date_to', e.target.value)}
                        className="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                    />
                </div>

                <PrimaryButton className="mt-4" disabled={form.processing}>
                    {form.processing ? 'Generating...' : 'Generate CSV Export'}
                </PrimaryButton>
            </form>

            <div className="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 className="text-base font-semibold">Recent Exports</h2>
                {exports.length === 0 ? (
                    <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">
                        No CSV exports generated yet.
                    </p>
                ) : (
                    <ul className="mt-3 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        {exports.map((job) => (
                            <li key={job.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p className="font-medium">
                                        Export #{job.id} ({job.row_count} rows)
                                    </p>
                                    <p className="text-xs text-slate-500 dark:text-slate-400">
                                        Created {new Date(job.created_at).toLocaleString()}
                                    </p>
                                </div>
                                <div className="flex items-center gap-3">
                                    <a
                                        href={route('exports.download', job.id)}
                                        className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                    >
                                        Download CSV
                                    </a>
                                    <button
                                        type="button"
                                        onClick={() => router.delete(route('exports.destroy', job.id))}
                                        className="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppShellLayout>
    );
}
