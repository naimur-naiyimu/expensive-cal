<?php

namespace App\Policies;

use App\Models\RecurrenceRule;
use App\Models\User;

class RecurrenceRulePolicy
{
    public function view(User $authUser, RecurrenceRule $rule): bool
    {
        return $authUser->id === $rule->user_id;
    }

    public function update(User $authUser, RecurrenceRule $rule): bool
    {
        return $authUser->id === $rule->user_id;
    }

    public function delete(User $authUser, RecurrenceRule $rule): bool
    {
        return $authUser->id === $rule->user_id;
    }
}
