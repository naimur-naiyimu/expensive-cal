<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Services\AuthAccountService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(AuthAccountService $authAccountService): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', ['exception' => $e::class]);

            return redirect()->route('login')->with('status', 'Google sign-in could not be completed. Please try again.');
        }

        if (! $googleUser->getEmail()) {
            return redirect()->route('login')->with('status', 'Google account did not provide an email address.');
        }

        $user = $authAccountService->findOrCreateFromGoogle($googleUser);

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
