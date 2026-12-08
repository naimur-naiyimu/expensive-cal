<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuestImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:64'],
            'categories' => ['present', 'array'],
            'categories.*.local_id' => ['required', 'string', 'max:64'],
            'categories.*.name' => ['required', 'string', 'max:80'],
            'categories.*.slug' => ['nullable', 'string', 'max:100'],
            'categories.*.type' => ['required', Rule::in(['income', 'expense'])],
            'categories.*.color' => ['nullable', 'string', 'max:20'],
            'wallets' => ['present', 'array'],
            'wallets.*.local_id' => ['required', 'string', 'max:64'],
            'wallets.*.name' => ['required', 'string', 'max:100'],
            'wallets.*.type' => ['required', Rule::in(['cash', 'bank', 'mfs'])],
            'wallets.*.opening_balance' => ['required', 'numeric', 'regex:/^-?\d{1,13}(\.\d{1,2})?$/'],
            'transactions' => ['present', 'array'],
            'transactions.*.local_id' => ['required', 'string', 'max:64'],
            'transactions.*.wallet_local_id' => ['required', 'string', 'max:64'],
            'transactions.*.category_local_id' => ['required', 'string', 'max:64'],
            'transactions.*.type' => ['required', Rule::in(['income', 'expense'])],
            'transactions.*.amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'transactions.*.occurred_at' => ['nullable', 'date'],
            'transactions.*.note' => ['nullable', 'string', 'max:500'],
            'transfers' => ['sometimes', 'array'],
            'transfers.*.local_id' => ['required', 'string', 'max:64'],
            'transfers.*.from_wallet_local_id' => ['required', 'string', 'max:64'],
            'transfers.*.to_wallet_local_id' => ['required', 'string', 'max:64'],
            'transfers.*.amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'transfers.*.occurred_at' => ['nullable', 'date'],
            'transfers.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
