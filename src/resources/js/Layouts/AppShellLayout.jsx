import QuickAddTransactionModal from '@/Components/QuickAddTransactionModal';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function resolveThemeClass(themePreference) {
    if (themePreference === 'dark') return true;
    if (themePreference === 'light') return false;
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-color-scheme: dark)').matches
    );
}

export default function AppShellLayout({ title, header, children }) {
    const { auth, notificationsData } = usePage().props;
    const user = auth?.user;
    const notifications = notificationsData?.items || [];
    const unreadCount = notificationsData?.unreadCount || 0;
    const initialTheme =
        auth?.settings?.theme ||
        (typeof window !== 'undefined'
            ? localStorage.getItem('pfm_theme')
            : null) ||
        'system';

    const [theme, setTheme] = useState(initialTheme);
    const [showQuickAdd, setShowQuickAdd] = useState(false);
    const [showNotifications, setShowNotifications] = useState(false);

    useEffect(() => {
        const isDark = resolveThemeClass(theme);
        document.documentElement.classList.toggle('dark', isDark);
        localStorage.setItem('pfm_theme', theme);
    }, [theme]);

    const cycleTheme = () => {
        setTheme((prev) =>
            prev === 'light' ? 'dark' : prev === 'dark' ? 'system' : 'light',
        );
    };

    const navItems = [
        { name: 'Dashboard', href: route('dashboard'), active: route().current('dashboard') },
        { name: 'Transactions', href: route('transactions.index'), active: route().current('transactions.*') },
        { name: 'Wallets', href: route('wallets.index'), active: route().current('wallets.*') },
        { name: 'Budgets', href: route('budgets.index'), active: route().current('budgets.*') },
        { name: 'Recurring', href: route('recurring.index'), active: route().current('recurring.*') },
        { name: 'Reports', href: route('reports.index'), active: route().current('reports.*') },
        { name: 'Categories', href: route('categories.index'), active: route().current('categories.*') },
        { name: 'Exports', href: route('exports.index'), active: route().current('exports.*') },
        { name: 'Guest Import', href: route('guest-import.index'), active: route().current('guest-import.*') },
        { name: 'Preferences', href: route('settings.edit'), active: route().current('settings.*') },
        { name: 'Account', href: route('profile.edit'), active: route().current('profile.*') },
    ];

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <div className="flex min-h-screen">
                {/* Desktop Sidebar */}
                <aside className="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white px-4 py-6 dark:border-slate-800 dark:bg-slate-900 md:flex">
                    <div className="flex items-center justify-between px-2">
                        <Link href={route('dashboard')} className="flex items-center gap-2">
                            <span className="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold text-white">
                                ৳
                            </span>
                            <div>
                                <div className="text-base font-bold tracking-tight">AmarHisab</div>
                                <div className="text-xs text-slate-500 dark:text-slate-400">Personal Finance</div>
                            </div>
                        </Link>
                    </div>

                    <button
                        type="button"
                        onClick={() => setShowQuickAdd(true)}
                        className="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                    >
                        <span className="text-base leading-none">+</span>
                        Add Transaction
                    </button>

                    <nav className="mt-6 flex-1 space-y-1">
                        {navItems.map((item) => (
                            <Link
                                key={item.name}
                                href={item.href}
                                className={`block rounded-lg px-3 py-2 text-sm font-medium transition ${
                                    item.active
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                                }`}
                            >
                                {item.name}
                            </Link>
                        ))}
                    </nav>

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                        <button
                            type="button"
                            onClick={cycleTheme}
                            className="flex w-full items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <span>Theme</span>
                            <span className="capitalize text-emerald-600 dark:text-emerald-400">{theme}</span>
                        </button>

                        {user && (
                            <div className="flex items-center justify-between px-1">
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium">{user.name}</p>
                                    <p className="truncate text-xs text-slate-500 dark:text-slate-400">{user.email}</p>
                                </div>
                                <Link
                                    href={route('logout')}
                                    method="post"
                                    as="button"
                                    className="ms-2 shrink-0 rounded-md px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                >
                                    Log out
                                </Link>
                            </div>
                        )}
                    </div>
                </aside>

                {/* Main Content */}
                <div className="flex min-w-0 flex-1 flex-col pb-20 md:pb-0">
                    {/* Top Header */}
                    <header className="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900 md:px-8 md:py-4">
                        <div className="flex items-center gap-3">
                            <span className="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 font-bold text-white md:hidden">
                                ৳
                            </span>
                            <div>
                                {header || (
                                    <h1 className="text-lg font-semibold tracking-tight">{title || 'Dashboard'}</h1>
                                )}
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <button
                                    type="button"
                                    onClick={() => setShowNotifications((s) => !s)}
                                    className="relative rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Alerts
                                    {unreadCount > 0 && (
                                        <span className="ms-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                            {unreadCount}
                                        </span>
                                    )}
                                </button>

                                {showNotifications && (
                                    <div className="absolute right-0 z-40 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-4 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                                        <div className="flex items-center justify-between">
                                            <span className="text-sm font-semibold">Budget Alerts</span>
                                            {unreadCount > 0 && (
                                                <button
                                                    type="button"
                                                    onClick={() => router.post(route('notifications.read-all'))}
                                                    className="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                                                >
                                                    Mark all read
                                                </button>
                                            )}
                                        </div>
                                        {notifications.length === 0 ? (
                                            <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                                                No budget alerts yet.
                                            </p>
                                        ) : (
                                            <ul className="mt-3 max-h-64 space-y-2 overflow-y-auto text-xs">
                                                {notifications.map((n) => (
                                                    <li
                                                        key={n.id}
                                                        className={`rounded-lg p-2.5 ${
                                                            n.read_at
                                                                ? 'bg-slate-50 text-slate-500 dark:bg-slate-800/40 dark:text-slate-400'
                                                                : 'bg-amber-50 text-slate-800 dark:bg-amber-950/50 dark:text-slate-100'
                                                        }`}
                                                    >
                                                        <div className="flex items-start justify-between gap-2">
                                                            <p className="font-semibold">{n.title}</p>
                                                            {!n.read_at && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        router.post(route('notifications.read', n.id))
                                                                    }
                                                                    className="shrink-0 text-[11px] font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                                                                >
                                                                    Read
                                                                </button>
                                                            )}
                                                        </div>
                                                        <p className="mt-1">{n.message}</p>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                )}
                            </div>

                            <div className="flex items-center gap-2 md:hidden">
                                <button
                                    type="button"
                                    onClick={cycleTheme}
                                    className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium capitalize dark:border-slate-700"
                                >
                                    {theme}
                                </button>
                                {user && (
                                    <Link
                                        href={route('logout')}
                                        method="post"
                                        as="button"
                                        className="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        Log out
                                    </Link>
                                )}
                            </div>
                        </div>
                    </header>

                    <main className="mx-auto w-full max-w-6xl flex-1 p-4 sm:p-6 md:p-8">
                        {children}
                    </main>
                </div>
            </div>

            {/* Mobile Bottom Navigation */}
            <nav className="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around border-t border-slate-200 bg-white px-2 py-2 dark:border-slate-800 dark:bg-slate-900 md:hidden">
                <Link
                    href={route('dashboard')}
                    className={`rounded-lg px-2 py-1.5 text-xs font-medium ${
                        route().current('dashboard')
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-slate-600 dark:text-slate-400'
                    }`}
                >
                    Home
                </Link>
                <Link
                    href={route('transactions.index')}
                    className={`rounded-lg px-2 py-1.5 text-xs font-medium ${
                        route().current('transactions.*')
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-slate-600 dark:text-slate-400'
                    }`}
                >
                    History
                </Link>
                <button
                    type="button"
                    onClick={() => setShowQuickAdd(true)}
                    className="rounded-full bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm"
                >
                    + BDT
                </button>
                <Link
                    href={route('wallets.index')}
                    className={`rounded-lg px-2 py-1.5 text-xs font-medium ${
                        route().current('wallets.*')
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-slate-600 dark:text-slate-400'
                    }`}
                >
                    Wallets
                </Link>
                <Link
                    href={route('budgets.index')}
                    className={`rounded-lg px-2 py-1.5 text-xs font-medium ${
                        route().current('budgets.*')
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-slate-600 dark:text-slate-400'
                    }`}
                >
                    Budgets
                </Link>
            </nav>

            <QuickAddTransactionModal open={showQuickAdd} onClose={() => setShowQuickAdd(false)} />
        </div>
    );
}
