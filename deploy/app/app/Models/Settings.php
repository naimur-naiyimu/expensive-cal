<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Settings extends Model
{
    protected $fillable = [
        'user_id',
        'currency_code',
        'theme',
        'week_starts_on',
        'timezone',
        'show_zero_decimals',
    ];

    protected function casts(): array
    {
        return [
            'show_zero_decimals' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
