<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function view(User $authUser, Wallet $wallet): bool
    {
        return $authUser->id === $wallet->user_id;
    }

    public function update(User $authUser, Wallet $wallet): bool
    {
        return $authUser->id === $wallet->user_id;
    }

    public function delete(User $authUser, Wallet $wallet): bool
    {
        return $authUser->id === $wallet->user_id;
    }
}
