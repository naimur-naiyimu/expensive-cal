<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $authUser, Transaction $transaction): bool
    {
        return $authUser->id === $transaction->user_id;
    }

    public function update(User $authUser, Transaction $transaction): bool
    {
        return $authUser->id === $transaction->user_id;
    }

    public function delete(User $authUser, Transaction $transaction): bool
    {
        return $authUser->id === $transaction->user_id;
    }
}
