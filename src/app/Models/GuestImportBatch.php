<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'idempotency_key',
        'status',
        'wallets_imported',
        'categories_imported',
        'transactions_imported',
        'transfers_imported',
        'error_summary',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
