<?php

namespace App\Policies;

use App\Models\BalanceAdjustment;
use App\Models\User;

class BalanceAdjustmentPolicy
{
    public function view(User $authUser, BalanceAdjustment $adjustment): bool
    {
        return $authUser->id === $adjustment->user_id;
    }
}
