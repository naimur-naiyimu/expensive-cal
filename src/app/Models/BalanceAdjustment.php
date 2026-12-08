<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceAdjustment extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'signed_amount',
        'reason',
        'adjusted_at',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'signed_amount' => 'decimal:2',
            'adjusted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
