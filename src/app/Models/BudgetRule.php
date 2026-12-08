<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetRule extends Model
{
    protected $fillable = [
        'budget_id',
        'rollover_enabled',
        'rollover_cap',
        'warning_threshold_pct',
        'exceeded_threshold_pct',
    ];

    protected function casts(): array
    {
        return [
            'rollover_enabled' => 'boolean',
            'rollover_cap' => 'decimal:2',
            'warning_threshold_pct' => 'integer',
            'exceeded_threshold_pct' => 'integer',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }
}
