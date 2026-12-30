<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse|RedirectResponse
    {
        if (! $this->isGoogleConfigured()) {
            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Login Google belum dikonfigurasi. Silakan masuk menggunakan email atau hubungi admin.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isGoogleConfigured()) {
            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Login Google belum dikonfigurasi. Silakan masuk menggunakan email atau hubungi admin.']);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            Log::warning('Google OAuth invalid state.', ['message' => $exception->getMessage()]);

            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Sesi login Google kedaluwarsa atau tidak valid. Silakan coba lagi.']);
        } catch (Throwable $exception) {
            Log::warning('Google OAuth failed.', ['message' => $exception->getMessage()]);

            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Gagal masuk dengan Google. Silakan coba lagi atau gunakan login email.']);
        }

        $providerUserId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: $email));
        $avatarUrl = $googleUser->getAvatar();
        $rawGoogleUser = $googleUser instanceof SocialiteUser ? $googleUser->getRaw() : [];
        $isEmailVerified = ($rawGoogleUser['email_verified'] ?? $rawGoogleUser['verified_email'] ?? false) === true;

        if ($providerUserId === '' || $email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Akun Google tidak memberikan alamat email yang valid.']);
        }

        $result = DB::transaction(function () use ($providerUserId, $email, $name, $avatarUrl, $isEmailVerified): User|string {
            $socialAccount = SocialAccount::query()
                ->where('provider', 'google')
                ->where('provider_user_id', $providerUserId)
                ->lockForUpdate()
                ->first();

            if ($socialAccount instanceof SocialAccount) {
                /** @var User $linkedUser */
                $linkedUser = User::query()->lockForUpdate()->findOrFail($socialAccount->user_id);

                if ($linkedUser->isBlocked()) {
                    return 'Akun Anda sedang diblokir dan tidak dapat masuk.';
                }

                if ($linkedUser->two_factor_confirmed_at !== null) {
                    return 'Akun ini mengaktifkan verifikasi dua langkah. Silakan masuk menggunakan email dan kata sandi.';
                }

                if ($avatarUrl !== null && $socialAccount->avatar_url !== $avatarUrl) {
                    $socialAccount->avatar_url = $avatarUrl;
                    $socialAccount->save();
                }

                return $linkedUser;
            }

            $existingUser = User::query()->where('email', $email)->lockForUpdate()->first();

            if ($existingUser instanceof User) {
                if ($existingUser->isBlocked()) {
                    return 'Akun Anda sedang diblokir dan tidak dapat masuk.';
                }

                if (! $isEmailVerified) {
                    return 'Alamat email Google Anda belum terverifikasi dan tidak dapat ditautkan ke akun yang sudah ada.';
                }

                if ($existingUser->email_verified_at === null) {
                    return 'Email akun lokal Anda belum terverifikasi. Masuk dengan email dan verifikasi terlebih dahulu sebelum menautkan Google.';
                }

                if ($existingUser->two_factor_confirmed_at !== null) {
                    return 'Akun ini mengaktifkan verifikasi dua langkah. Silakan masuk menggunakan email dan kata sandi.';
                }

                try {
                    SocialAccount::query()->create([
                        'user_id' => $existingUser->id,
                        'provider' => 'google',
                        'provider_user_id' => $providerUserId,
                        'avatar_url' => $avatarUrl,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Race condition callback konkuren: akun sudah ditautkan request lain.
                }

                return $existingUser;
            }

            if (! $isEmailVerified) {
                return 'Alamat email Google Anda belum terverifikasi.';
            }

            try {
                $newUser = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Str::password(32),
                ]);

                Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);
                $newUser->assignRole('siswa');

                SocialAccount::query()->create([
                    'user_id' => $newUser->id,
                    'provider' => 'google',
                    'provider_user_id' => $providerUserId,
                    'avatar_url' => $avatarUrl,
                ]);

                return $newUser;
            } catch (UniqueConstraintViolationException) {
                $existingAfterRace = User::query()->where('email', $email)->first();

                if ($existingAfterRace instanceof User
                    && ! $existingAfterRace->isBlocked()
                    && $existingAfterRace->email_verified_at !== null
                    && $existingAfterRace->two_factor_confirmed_at === null) {
                    return $existingAfterRace;
                }

                return 'Login Google bertabrakan dengan permintaan lain. Silakan coba lagi.';
            }
        }, 3);

        if (is_string($result)) {
            return redirect()
                ->route('login')
                ->withErrors(['google' => $result]);
        }

        Auth::login($result, remember: ! $result->isAdminStaff());
        $request->session()->regenerate();

        if ($result->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
            return redirect()->intended(url('/admin'));
        }

        return redirect()->intended(route('booking.create'));
    }

    private function isGoogleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }
}
