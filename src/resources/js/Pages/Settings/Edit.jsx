import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { formatBdt } from '@/Utils/money';
import { Head, useForm } from '@inertiajs/react';

export default function Edit({ settings, status }) {
    const { data, setData, patch, processing, errors } = useForm({
        theme: settings.theme || 'system',
        week_starts_on: settings.week_starts_on || 'saturday',
        timezone: settings.timezone || 'Asia/Dhaka',
        show_zero_decimals: Boolean(settings.show_zero_decimals),
    });

    const submit = (e) => {
        e.preventDefault();
        patch(route('settings.update'));
    };

    return (
        <AppShellLayout
            title="Preferences"
            header={<h1 className="text-xl font-bold tracking-tight">Preferences</h1>}
        >
            <Head title="Preferences" />

            <div className="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 className="text-base font-semibold">Bangladesh BDT &amp; Display Settings</h2>
                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    Configure how your budgets, dates, and BDT amounts appear across the app.
                </p>

                {status && (
                    <div className="mt-4 rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        {status}
                    </div>
                )}

                <form onSubmit={submit} className="mt-6 space-y-5">
                    <div>
                        <InputLabel htmlFor="theme" value="Theme Mode" />
                        <select
                            id="theme"
                            value={data.theme}
                            onChange={(e) => setData('theme', e.target.value)}
                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="system">System Default</option>
                            <option value="light">Light</option>
                            <option value="dark">Dark</option>
                        </select>
                        <InputError message={errors.theme} className="mt-1.5" />
                    </div>

                    <div>
                        <InputLabel htmlFor="week_starts_on" value="Budget Week Starts On" />
                        <select
                            id="week_starts_on"
                            value={data.week_starts_on}
                            onChange={(e) => setData('week_starts_on', e.target.value)}
                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="saturday">Saturday (Bangladesh Default)</option>
                            <option value="sunday">Sunday</option>
                            <option value="monday">Monday</option>
                        </select>
                        <InputError message={errors.week_starts_on} className="mt-1.5" />
                    </div>

                    <div>
                        <InputLabel htmlFor="timezone" value="Timezone" />
                        <select
                            id="timezone"
                            value={data.timezone}
                            onChange={(e) => setData('timezone', e.target.value)}
                            className="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="Asia/Dhaka">Asia/Dhaka (BDT +06:00)</option>
                            <option value="UTC">UTC</option>
                        </select>
                        <InputError message={errors.timezone} className="mt-1.5" />
                    </div>

                    <div className="flex items-start gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        <input
                            id="show_zero_decimals"
                            type="checkbox"
                            checked={data.show_zero_decimals}
                            onChange={(e) => setData('show_zero_decimals', e.target.checked)}
                            className="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <label htmlFor="show_zero_decimals" className="text-sm">
                            <span className="font-medium">Always show two decimal places</span>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Preview: {formatBdt('1250.00', data.show_zero_decimals)} and{' '}
                                {formatBdt('18.50', data.show_zero_decimals)}
                            </p>
                        </label>
                    </div>

                    <div className="flex items-center justify-end">
                        <PrimaryButton disabled={processing}>Save Preferences</PrimaryButton>
                    </div>
                </form>
            </div>
        </AppShellLayout>
    );
}
