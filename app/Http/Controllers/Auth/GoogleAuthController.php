<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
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

        if ($providerUserId === '' || $email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Akun Google tidak memberikan alamat email yang valid.']);
        }

        $user = DB::transaction(function () use ($providerUserId, $email, $name, $avatarUrl): User {
            $socialAccount = SocialAccount::query()
                ->where('provider', 'google')
                ->where('provider_user_id', $providerUserId)
                ->first();

            if ($socialAccount instanceof SocialAccount) {
                if ($avatarUrl !== null && $socialAccount->avatar_url !== $avatarUrl) {
                    $socialAccount->avatar_url = $avatarUrl;
                    $socialAccount->save();
                }

                /** @var User $linkedUser */
                $linkedUser = User::query()->findOrFail($socialAccount->user_id);

                return $linkedUser;
            }

            $existingUser = User::query()->where('email', $email)->first();

            if ($existingUser instanceof User) {
                SocialAccount::query()->create([
                    'user_id' => $existingUser->id,
                    'provider' => 'google',
                    'provider_user_id' => $providerUserId,
                    'avatar_url' => $avatarUrl,
                ]);

                return $existingUser;
            }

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
        });

        if ($user->isBlocked()) {
            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Akun Anda sedang diblokir dan tidak dapat masuk.']);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('booking.create'));
    }

    private function isGoogleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }
}
