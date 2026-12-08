<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBalanceAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'signed_amount' => ['required', 'numeric', 'not_in:0', 'regex:/^-?\d{1,13}(\.\d{1,2})?$/'],
            'reason' => ['required', 'string', 'max:255'],
            'adjusted_at' => ['nullable', 'date'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }
}
