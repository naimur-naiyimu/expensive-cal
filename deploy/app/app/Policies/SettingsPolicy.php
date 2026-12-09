<?php

namespace App\Policies;

use App\Models\Settings;
use App\Models\User;

class SettingsPolicy
{
    public function view(User $authUser, Settings $settings): bool
    {
        return $authUser->id === $settings->user_id;
    }

    public function update(User $authUser, Settings $settings): bool
    {
        return $authUser->id === $settings->user_id;
    }
}
