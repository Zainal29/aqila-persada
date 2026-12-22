<?php

use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('redirects back to login with error when Google OAuth credentials are not configured', function () {
    config([
        'services.google.client_id' => null,
        'services.google.client_secret' => null,
        'services.google.redirect' => null,
    ]);

    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
});

it('redirects to Google OAuth provider when configured', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $driver = Mockery::mock();
    $driver->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
});

it('creates a new siswa user, links social_accounts, preserves booking draft, and redirects to intended booking route', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $socialiteUser = Mockery::mock(SocialiteUserContract::class);
    $socialiteUser->shouldReceive('getId')->andReturn('google-123');
    $socialiteUser->shouldReceive('getEmail')->andReturn('siswa.baru@example.com');
    $socialiteUser->shouldReceive('getName')->andReturn('Siswa Baru');
    $socialiteUser->shouldReceive('getNickname')->andReturn(null);
    $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $response = $this->withSession([
        'booking.draft' => ['package_id' => 99],
        'url.intended' => route('booking.create'),
    ])->get(route('auth.google.callback'));

    $response->assertRedirect(route('booking.create'))
        ->assertSessionHas('booking.draft', ['package_id' => 99]);

    $user = User::query()->where('email', 'siswa.baru@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('siswa'))->toBeTrue()
        ->and(SocialAccount::query()->where('provider', 'google')->where('provider_user_id', 'google-123')->where('user_id', $user->id)->exists())->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

it('links Google account to existing user by email and blocks login for blocked users', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $existingUser = User::factory()->create(['email' => 'lama@example.com']);

    $socialiteUser = Mockery::mock(SocialiteUserContract::class);
    $socialiteUser->shouldReceive('getId')->andReturn('google-existing');
    $socialiteUser->shouldReceive('getEmail')->andReturn('lama@example.com');
    $socialiteUser->shouldReceive('getName')->andReturn('User Lama');
    $socialiteUser->shouldReceive('getNickname')->andReturn(null);
    $socialiteUser->shouldReceive('getAvatar')->andReturn(null);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('booking.create'));

    expect(User::query()->where('email', 'lama@example.com')->count())->toBe(1)
        ->and(SocialAccount::query()->where('provider', 'google')->where('provider_user_id', 'google-existing')->where('user_id', $existingUser->id)->exists())->toBeTrue();

    $this->post(route('logout'));
    $existingUser->update(['blocked_at' => now()]);

    $driverBlocked = Mockery::mock();
    $driverBlocked->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driverBlocked);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
});

it('handles invalid OAuth state gracefully without returning 500', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andThrow(new InvalidStateException);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
});
