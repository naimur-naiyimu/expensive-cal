<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function view(User $authUser, Budget $budget): bool
    {
        return $authUser->id === $budget->user_id;
    }

    public function update(User $authUser, Budget $budget): bool
    {
        return $authUser->id === $budget->user_id;
    }

    public function delete(User $authUser, Budget $budget): bool
    {
        return $authUser->id === $budget->user_id;
    }
}
