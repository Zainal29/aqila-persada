<?php

use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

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

    $socialiteUser = (new SocialiteUser)
        ->setRaw([
            'sub' => 'google-123',
            'email' => 'siswa.baru@example.com',
            'email_verified' => true,
        ])
        ->map([
            'id' => 'google-123',
            'email' => 'siswa.baru@example.com',
            'name' => 'Siswa Baru',
            'nickname' => null,
            'avatar' => 'https://example.com/avatar.png',
        ]);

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

    $socialiteUser = (new SocialiteUser)
        ->setRaw([
            'sub' => 'google-existing',
            'email' => 'lama@example.com',
            'email_verified' => true,
        ])
        ->map([
            'id' => 'google-existing',
            'email' => 'lama@example.com',
            'name' => 'User Lama',
            'nickname' => null,
            'avatar' => null,
        ]);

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

it('rejects unverified Google email for a new user', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $socialiteUser = (new SocialiteUser)
        ->setRaw([
            'sub' => 'google-unverified-new',
            'email' => 'unverified.baru@example.com',
            'email_verified' => false,
        ])
        ->map([
            'id' => 'google-unverified-new',
            'email' => 'unverified.baru@example.com',
            'name' => 'Belum Terverifikasi',
            'nickname' => null,
            'avatar' => null,
        ]);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['google' => 'Alamat email Google Anda belum terverifikasi.']);

    expect(User::query()->where('email', 'unverified.baru@example.com')->exists())->toBeFalse()
        ->and(SocialAccount::query()->where('provider', 'google')->where('provider_user_id', 'google-unverified-new')->exists())->toBeFalse();

    $this->assertGuest();
});

it('rejects linking an unverified Google email to an existing user', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $existingUser = User::factory()->create(['email' => 'lama.unverified@example.com']);

    $socialiteUser = (new SocialiteUser)
        ->setRaw([
            'sub' => 'google-unverified-existing',
            'email' => 'lama.unverified@example.com',
            'email_verified' => false,
        ])
        ->map([
            'id' => 'google-unverified-existing',
            'email' => 'lama.unverified@example.com',
            'name' => 'User Lama',
            'nickname' => null,
            'avatar' => null,
        ]);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['google' => 'Alamat email Google Anda belum terverifikasi dan tidak dapat ditautkan ke akun yang sudah ada.']);

    expect(SocialAccount::query()->where('user_id', $existingUser->id)->exists())->toBeFalse();

    $this->assertGuest();
});

it('rejects Google login and linking for an existing user with two-factor authentication enabled', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $user = User::factory()->create(['email' => 'dua.langkah.baru@example.com']);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    $socialiteUser = (new SocialiteUser)
        ->setRaw([
            'sub' => 'google-2fa-unlinked',
            'email' => 'dua.langkah.baru@example.com',
            'email_verified' => true,
        ])
        ->map([
            'id' => 'google-2fa-unlinked',
            'email' => 'dua.langkah.baru@example.com',
            'name' => 'User 2FA',
            'nickname' => null,
            'avatar' => null,
        ]);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['google' => 'Akun ini mengaktifkan verifikasi dua langkah. Silakan masuk menggunakan email dan kata sandi.']);

    expect(SocialAccount::query()->where('user_id', $user->id)->exists())->toBeFalse();

    $this->assertGuest();
});

it('rejects Google login for an already-linked account with two-factor authentication enabled', function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);

    $user = User::factory()->create(['email' => 'dua.langkah.linked@example.com']);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    SocialAccount::query()->create([
        'user_id' => $user->id,
        'provider' => 'google',
        'provider_user_id' => 'google-2fa-linked',
        'avatar_url' => null,
    ]);

    $socialiteUser = (new SocialiteUser)
        ->setRaw([
            'sub' => 'google-2fa-linked',
            'email' => 'dua.langkah.linked@example.com',
            'email_verified' => true,
        ])
        ->map([
            'id' => 'google-2fa-linked',
            'email' => 'dua.langkah.linked@example.com',
            'name' => 'User 2FA Linked',
            'nickname' => null,
            'avatar' => null,
        ]);

    $driver = Mockery::mock();
    $driver->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['google' => 'Akun ini mengaktifkan verifikasi dua langkah. Silakan masuk menggunakan email dan kata sandi.']);

    $this->assertGuest();
});
