<?php

namespace App\Domain\Identity\Services;

use App\Models\Settings;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    public function getOrCreateForUser(User $user): Settings
    {
        return Settings::firstOrCreate(
            ['user_id' => $user->id],
            [
                'currency_code' => 'BDT',
                'theme' => 'system',
                'week_starts_on' => 'saturday',
                'timezone' => 'Asia/Dhaka',
                'show_zero_decimals' => false,
            ]
        );
    }

    public function updateSettings(User $user, array $validated): Settings
    {
        return DB::transaction(function () use ($user, $validated): Settings {
            $settings = $this->getOrCreateForUser($user);
            $settings->fill([
                'theme' => $validated['theme'],
                'week_starts_on' => $validated['week_starts_on'],
                'timezone' => $validated['timezone'],
                'show_zero_decimals' => (bool) $validated['show_zero_decimals'],
            ]);
            $settings->save();

            return $settings->refresh();
        });
    }
}
