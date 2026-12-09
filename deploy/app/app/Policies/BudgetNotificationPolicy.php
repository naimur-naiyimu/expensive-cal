<?php

namespace App\Policies;

use App\Models\BudgetNotification;
use App\Models\User;

class BudgetNotificationPolicy
{
    public function update(User $authUser, BudgetNotification $notification): bool
    {
        return $authUser->id === $notification->user_id;
    }
}
