import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AppShellLayout from '@/Layouts/AppShellLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ categories = [] }) {
    const { flash } = usePage().props;
    const [showModal, setShowModal] = useState(false);
    const [editingCategory, setEditingCategory] = useState(null);

    const form = useForm({
        name: '',
        type: 'expense',
        color: '#10b981',
    });

    const openCreate = () => {
        setEditingCategory(null);
        form.setData({ name: '', type: 'expense', color: '#10b981' });
        form.clearErrors();
        setShowModal(true);
    };

    const openEdit = (cat) => {
        setEditingCategory(cat);
        form.setData({ name: cat.name, type: cat.type, color: cat.color || '#10b981' });
        form.clearErrors();
        setShowModal(true);
    };

    const submit = (e) => {
        e.preventDefault();
        if (editingCategory) {
            form.patch(route('categories.update', editingCategory.id), {
                onSuccess: () => setShowModal(false),
            });
        } else {
            form.post(route('categories.store'), {
                onSuccess: () => setShowModal(false),
            });
        }
    };

    const expenseCategories = categories.filter((c) => c.type === 'expense');
    const incomeCategories = categories.filter((c) => c.type === 'income');

    const renderGroup = (title, items) => (
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 className="text-base font-semibold">{title}</h2>
            <ul className="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                {items.map((cat) => (
                    <li key={cat.id} className="flex items-center justify-between py-2.5">
                        <div className="flex items-center gap-2.5">
                            <span
                                className="h-3 w-3 rounded-full"
                                style={{ backgroundColor: cat.color || '#10b981' }}
                            />
                            <span className={cat.is_archived ? 'line-through opacity-50' : 'font-medium'}>
                                {cat.name}
                            </span>
                            {cat.is_default && (
                                <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    Default
                                </span>
                            )}
                        </div>
                        <div className="flex items-center gap-3 text-xs font-medium">
                            <button
                                type="button"
                                onClick={() => openEdit(cat)}
                                className="text-slate-600 hover:underline dark:text-slate-300"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    router.post(route('categories.archive', cat.id), {
                                        archived: !cat.is_archived,
                                    })
                                }
                                className="text-slate-500 hover:underline dark:text-slate-400"
                            >
                                {cat.is_archived ? 'Restore' : 'Archive'}
                            </button>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );

    return (
        <AppShellLayout
            title="Categories"
            header={<h1 className="text-xl font-bold tracking-tight">Categories</h1>}
        >
            <Head title="Categories" />

            {flash?.status && (
                <div className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {flash.status}
                </div>
            )}

            <div className="mb-6 flex items-center justify-between">
                <p className="text-sm text-slate-600 dark:text-slate-400">
                    Organize spending and income with Bangladesh defaults or custom categories.
                </p>
                <button
                    type="button"
                    onClick={openCreate}
                    className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                >
                    + New Category
                </button>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                {renderGroup('Expense Categories', expenseCategories)}
                {renderGroup('Income Categories', incomeCategories)}
            </div>

            {showModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                    <form
                        onSubmit={submit}
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2 className="text-lg font-semibold">
                            {editingCategory ? 'Edit Category' : 'New Category'}
                        </h2>

                        <div className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="cat_name" value="Category Name" />
                                <input
                                    id="cat_name"
                                    type="text"
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    required
                                />
                                <InputError message={form.errors.name} className="mt-1" />
                            </div>

                            {!editingCategory && (
                                <div>
                                    <InputLabel htmlFor="cat_type" value="Type" />
                                    <select
                                        id="cat_type"
                                        value={form.data.type}
                                        onChange={(e) => form.setData('type', e.target.value)}
                                        className="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <option value="expense">Expense</option>
                                        <option value="income">Income</option>
                                    </select>
                                    <InputError message={form.errors.type} className="mt-1" />
                                </div>
                            )}

                            <div>
                                <InputLabel htmlFor="cat_color" value="Color Tag" />
                                <input
                                    id="cat_color"
                                    type="color"
                                    value={form.data.color}
                                    onChange={(e) => form.setData('color', e.target.value)}
                                    className="mt-1 h-10 w-20 rounded border-slate-300 dark:border-slate-700"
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
                                {editingCategory ? 'Save Changes' : 'Create Category'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            )}
        </AppShellLayout>
    );
}
