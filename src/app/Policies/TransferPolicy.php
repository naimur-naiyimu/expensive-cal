<?php

namespace App\Policies;

use App\Models\Transfer;
use App\Models\User;

class TransferPolicy
{
    public function view(User $authUser, Transfer $transfer): bool
    {
        return $authUser->id === $transfer->user_id;
    }

    public function delete(User $authUser, Transfer $transfer): bool
    {
        return $authUser->id === $transfer->user_id;
    }
}
