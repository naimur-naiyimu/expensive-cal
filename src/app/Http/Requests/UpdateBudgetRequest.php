<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'period_type' => ['required', Rule::in(['weekly', 'monthly'])],
            'amount_limit' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'start_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'rollover_enabled' => ['sometimes', 'boolean'],
            'rollover_cap' => ['nullable', 'numeric', 'gte:0', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'warning_threshold_pct' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'exceeded_threshold_pct' => ['sometimes', 'integer', 'min:1', 'max:200'],
        ];
    }
}
