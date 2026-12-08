const DB_NAME = 'pfm_guest_db';
const DB_VERSION = 1;
const STORE_NAME = 'ledger';
const LEDGER_KEY = 'guest_state_v1';

const DEFAULT_CATEGORIES = [
    { local_id: 'cat-food', name: 'Food & Dining', slug: 'food-dining', type: 'expense', color: '#f97316' },
    { local_id: 'cat-bazar', name: 'Groceries / Bazar', slug: 'groceries-bazar', type: 'expense', color: '#22c55e' },
    { local_id: 'cat-transport', name: 'Transport', slug: 'transport', type: 'expense', color: '#3b82f6' },
    { local_id: 'cat-mobile', name: 'Mobile & Internet', slug: 'mobile-internet', type: 'expense', color: '#06b6d4' },
    { local_id: 'cat-utilities', name: 'Utilities', slug: 'utilities', type: 'expense', color: '#eab308' },
    { local_id: 'cat-other-exp', name: 'Other Expense', slug: 'other-expense', type: 'expense', color: '#64748b' },
    { local_id: 'cat-salary', name: 'Salary', slug: 'salary', type: 'income', color: '#10b981' },
    { local_id: 'cat-freelance', name: 'Freelance', slug: 'freelance', type: 'income', color: '#14b8a6' },
    { local_id: 'cat-other-inc', name: 'Other Income', slug: 'other-income', type: 'income', color: '#64748b' },
];

export function emptyGuestState() {
    return {
        batch_idempotency_key:
            typeof crypto !== 'undefined' && crypto.randomUUID
                ? crypto.randomUUID()
                : `guest-${Date.now()}`,
        categories: DEFAULT_CATEGORIES,
        wallets: [],
        transactions: [],
        transfers: [],
        imported_at: null,
    };
}

function openDb() {
    return new Promise((resolve, reject) => {
        if (typeof indexedDB === 'undefined') {
            reject(new Error('IndexedDB unavailable'));
            return;
        }
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains(STORE_NAME)) {
                db.createObjectStore(STORE_NAME);
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

export async function loadGuestState() {
    try {
        const db = await openDb();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const store = tx.objectStore(STORE_NAME);
            const req = store.get(LEDGER_KEY);
            req.onsuccess = () => resolve(req.result || emptyGuestState());
            req.onerror = () => reject(req.error);
        });
    } catch {
        return emptyGuestState();
    }
}

export async function saveGuestState(state) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_NAME, 'readwrite');
        const store = tx.objectStore(STORE_NAME);
        const req = store.put(state, LEDGER_KEY);
        req.onsuccess = () => resolve(state);
        req.onerror = () => reject(req.error);
    });
}

export async function clearGuestState() {
    const fresh = emptyGuestState();
    await saveGuestState(fresh);
    return fresh;
}

export function computeGuestWalletBalances(state) {
    const balances = {};
    for (const w of state.wallets) {
        balances[w.local_id] = Number(w.opening_balance || 0);
    }
    for (const t of state.transactions) {
        if (balances[t.wallet_local_id] !== undefined) {
            const amt = Number(t.amount || 0);
            balances[t.wallet_local_id] += t.type === 'income' ? amt : -amt;
        }
    }
    for (const txf of state.transfers) {
        const amt = Number(txf.amount || 0);
        if (balances[txf.from_wallet_local_id] !== undefined) {
            balances[txf.from_wallet_local_id] -= amt;
        }
        if (balances[txf.to_wallet_local_id] !== undefined) {
            balances[txf.to_wallet_local_id] += amt;
        }
    }
    return balances;
}

export function sanitizeCsvCell(val) {
    const str = String(val ?? '');
    if (/^[\t\r ]*[=+\-@]|^[\t\r]/.test(str)) {
        return `'${str}`;
    }
    return str;
}
