<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Budget extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'period_type',
        'amount_limit',
        'start_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount_limit' => 'decimal:2',
            'start_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rule(): HasOne
    {
        return $this->hasOne(BudgetRule::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(BudgetNotification::class, 'budget_id');
    }
}
