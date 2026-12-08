<?php

namespace App\Domain\Identity\Services;

use App\Domain\Transactions\Services\CategoryService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class AuthAccountService
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly CategoryService $categoryService,
    ) {}

    public function registerWithPassword(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
            ]);

            $this->settingsService->getOrCreateForUser($user);
            $this->categoryService->ensureDefaults($user);

            return $user;
        });
    }

    public function findOrCreateFromGoogle(SocialiteUser $googleUser): User
    {
        return DB::transaction(function () use ($googleUser): User {
            $googleId = (string) $googleUser->getId();
            $email = strtolower((string) $googleUser->getEmail());

            $user = User::where('google_id', $googleId)->first();

            if (! $user && $email !== '') {
                $verified = (bool) ($googleUser->user['email_verified'] ?? true);
                if ($verified) {
                    $user = User::where('email', $email)->first();
                    if ($user) {
                        $user->forceFill([
                            'google_id' => $googleId,
                            'avatar_url' => $googleUser->getAvatar() ?: $user->avatar_url,
                            'email_verified_at' => $user->email_verified_at ?? now(),
                        ])->save();
                    }
                }
            }

            if (! $user) {
                $user = User::create([
                    'name' => $googleUser->getName() ?: 'AmarHisab User',
                    'email' => $email,
                    'google_id' => $googleId,
                    'avatar_url' => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                    'password' => null,
                ]);
            }

            $this->settingsService->getOrCreateForUser($user);
            $this->categoryService->ensureDefaults($user);

            return $user;
        });
    }
}
