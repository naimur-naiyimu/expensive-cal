<?php

use App\Domain\Identity\Services\SettingsService;
use App\Models\Settings;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

function makeMockSocialiteUser(string $id, string $name, string $email, bool $emailVerified = true): SocialiteUser
{
    $mock = Mockery::mock(SocialiteUser::class);
    $mock->shouldReceive('getId')->andReturn($id);
    $mock->shouldReceive('getName')->andReturn($name);
    $mock->shouldReceive('getEmail')->andReturn($email);
    $mock->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');
    $mock->user = ['email_verified' => $emailVerified];

    return $mock;
}

test('registering a new user automatically provisions default Bangladesh BDT settings', function () {
    $response = $this->post('/register', [
        'name' => 'Naimur Rahman',
        'email' => 'naimur@example.com',
        'password' => 'SecretPass123!',
        'password_confirmation' => 'SecretPass123!',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    $user = User::where('email', 'naimur@example.com')->firstOrFail();
    $settings = $user->settings;

    expect($settings)->not->toBeNull()
        ->and($settings->currency_code)->toBe('BDT')
        ->and($settings->week_starts_on)->toBe('saturday')
        ->and($settings->timezone)->toBe('Asia/Dhaka')
        ->and($settings->theme)->toBe('system')
        ->and($settings->show_zero_decimals)->toBeFalse();
});

test('google oauth creates new user with nullable password and default settings', function () {
    $socialiteUser = makeMockSocialiteUser('google-12345', 'Tasnim Akter', 'tasnim@example.com');

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    $user = User::where('google_id', 'google-12345')->firstOrFail();
    expect($user->password)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->settings)->not->toBeNull()
        ->and($user->settings->currency_code)->toBe('BDT');
});

test('google oauth links verified existing user account without duplicating user', function () {
    $existing = User::factory()->create([
        'email' => 'rahim@example.com',
        'google_id' => null,
    ]);

    $socialiteUser = makeMockSocialiteUser('google-999', 'Rahim', 'rahim@example.com');
    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('dashboard', absolute: false));

    expect(User::where('email', 'rahim@example.com')->count())->toBe(1)
        ->and($existing->fresh()->google_id)->toBe('google-999');
});

test('authenticated user can update their own settings and invalid values are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('settings.update'), [
            'theme' => 'dark',
            'week_starts_on' => 'sunday',
            'timezone' => 'Asia/Dhaka',
            'show_zero_decimals' => true,
        ])
        ->assertRedirect();

    $settings = $user->settings()->firstOrFail();
    expect($settings->theme)->toBe('dark')
        ->and($settings->week_starts_on)->toBe('sunday')
        ->and($settings->show_zero_decimals)->toBeTrue();

    $this->actingAs($user)
        ->patch(route('settings.update'), [
            'theme' => 'invalid-theme',
            'week_starts_on' => 'friday',
            'timezone' => 'Not/ATimezone',
            'show_zero_decimals' => true,
        ])
        ->assertSessionHasErrors(['theme', 'week_starts_on', 'timezone']);
});

test('settings policy enforces strict object-level ownership between users', function () {
    $service = app(SettingsService::class);
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $settingsA = $service->getOrCreateForUser($userA);

    expect(Gate::forUser($userA)->allows('view', $settingsA))->toBeTrue()
        ->and(Gate::forUser($userA)->allows('update', $settingsA))->toBeTrue()
        ->and(Gate::forUser($userB)->allows('view', $settingsA))->toBeFalse()
        ->and(Gate::forUser($userB)->allows('update', $settingsA))->toBeFalse();
});

test('guest landing page is publicly accessible while dashboard and settings require authentication', function () {
    $this->get(route('guest.entry'))->assertOk();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('settings.edit'))->assertRedirect(route('login'));
    $this->patch(route('settings.update'), [])->assertRedirect(route('login'));
});
