<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'theme' => ['required', Rule::in(['light', 'dark', 'system'])],
            'week_starts_on' => ['required', Rule::in(['saturday', 'sunday', 'monday'])],
            'timezone' => ['required', 'string', 'timezone:all'],
            'show_zero_decimals' => ['required', 'boolean'],
        ];
    }
}
