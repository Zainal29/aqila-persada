## config/fortify.php  
<?php

use Laravel\Fortify\Features;

return [

    /*
    |--------------------------------------------------------------------------
    | Fortify Guard
    |--------------------------------------------------------------------------
    |
    | Here you may specify which authentication guard Fortify will use while
    | authenticating users. This value should correspond with one of your
    | guards that is already present in your "auth" configuration file.
    |
    */

    'guard' => 'web',

    /*
    |--------------------------------------------------------------------------
    | Fortify Password Broker
    |--------------------------------------------------------------------------
    |
    | Here you may specify which password broker Fortify can use when a user
    | is resetting their password. This configured value should match one
    | of your password brokers setup in your "auth" configuration file.
    |
    */

    'passwords' => 'users',

    /*
    |--------------------------------------------------------------------------
    | Username / Email
    |--------------------------------------------------------------------------
    |
    | This value defines which model attribute should be considered as your
    | application's "username" field. Typically, this might be the email
    | address of the users but you are free to change this value here.
    |
    | Out of the box, Fortify expects forgot password and reset password
    | requests to have a field named 'email'. If the application uses
    | another name for the field you may define it below as needed.
    |
    */

    'username' => 'email',

    'email' => 'email',

    /*
    |--------------------------------------------------------------------------
    | Lowercase Usernames
    |--------------------------------------------------------------------------
    |
    | This value defines whether usernames should be lowercased before saving
    | them in the database, as some database system string fields are case
    | sensitive. You may disable this for your application if necessary.
    |
    */

    'lowercase_usernames' => true,

    /*
    |--------------------------------------------------------------------------
    | Home Path
    |--------------------------------------------------------------------------
    |
    | Here you may configure the path where users will get redirected during
    | authentication or password reset when the operations are successful
    | and the user is authenticated. You are free to change this value.
    |
    */

    'home' => '/dashboard',

    /*
    |--------------------------------------------------------------------------
    | Fortify Routes Prefix / Subdomain
    |--------------------------------------------------------------------------
    |
    | Here you may specify which prefix Fortify will assign to all the routes
    | that it registers with the application. If necessary, you may change
    | subdomain under which all of the Fortify routes will be available.
    |
    */

    'prefix' => '',

    'domain' => null,

    /*
    |--------------------------------------------------------------------------
    | Fortify Routes Middleware
    |--------------------------------------------------------------------------
    |
    | Here you may specify which middleware Fortify will assign to the routes
    | that it registers with the application. If necessary, you may change
    | these middleware but typically this provided default is preferred.
    |
    */

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | By default, Fortify will throttle logins to five requests per minute for
    | every email and IP address combination. However, if you would like to
    | specify a custom rate limiter to call then you may specify it here.
    |
    */

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
        'passkeys' => 'passkeys',
    ],

    /*
    |--------------------------------------------------------------------------
    | Register View Routes
    |--------------------------------------------------------------------------
    |
    | Here you may specify if the routes returning views should be disabled as
    | you may not need them when building your own application. This may be
    | especially true if you're writing a custom single-page application.
    |
    */

    'views' => true,

    /*
    |--------------------------------------------------------------------------
    | Passkeys
    |--------------------------------------------------------------------------
    |
    | These settings configure Fortify's passkey (WebAuthn) support.
    |
    */

    'passkeys' => [
        'relying_party_id' => parse_url(config('app.url'), PHP_URL_HOST),
        'allowed_origins' => [config('app.url')],
        'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
        'timeout' => 60000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Some of the Fortify features are optional. You may disable the features
    | by removing them from this array. You're free to only remove some of
    | these features, or you can even remove all of these if you need to.
    |
    */

    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
            // 'window' => 0
        ]),
        Features::passkeys([
            'confirmPassword' => true,
        ]),
    ],

];
  
## CreateNewUser.php  
<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }
}
  
## GoogleAuthController.php  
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
                ->first();

            if ($socialAccount instanceof SocialAccount) {
                /** @var User $linkedUser */
                $linkedUser = User::query()->findOrFail($socialAccount->user_id);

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

            $existingUser = User::query()->where('email', $email)->first();

            if ($existingUser instanceof User) {
                if ($existingUser->isBlocked()) {
                    return 'Akun Anda sedang diblokir dan tidak dapat masuk.';
                }

                if (! $isEmailVerified) {
                    return 'Alamat email Google Anda belum terverifikasi dan tidak dapat ditautkan ke akun yang sudah ada.';
                }

                if ($existingUser->two_factor_confirmed_at !== null) {
                    return 'Akun ini mengaktifkan verifikasi dua langkah. Silakan masuk menggunakan email dan kata sandi.';
                }

                SocialAccount::query()->create([
                    'user_id' => $existingUser->id,
                    'provider' => 'google',
                    'provider_user_id' => $providerUserId,
                    'avatar_url' => $avatarUrl,
                ]);

                return $existingUser;
            }

            if (! $isEmailVerified) {
                return 'Alamat email Google Anda belum terverifikasi.';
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

        if (is_string($result)) {
            return redirect()
                ->route('login')
                ->withErrors(['google' => $result]);
        }

        Auth::login($result, remember: true);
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
  
## routes/settings.php  
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
  
## composer packages  
composer.json:6:    "keywords": ["laravel", "livewire", "filament", "bimbel", "aqila-persada"],
composer.json:10:        "filament/filament": "~5.0",
composer.json:12:        "laravel/fortify": "^1.45.0",
composer.json:16:        "livewire/blaze": "^1.0",
composer.json:17:        "livewire/flux": "^2.13.1",
composer.json:18:        "livewire/livewire": "^4.4.12",
composer.json:20:        "spatie/laravel-permission": "^8.6"
composer.json:82:            "@php artisan filament:upgrade"
  
## DemoSystemSeeder roles  
database/seeders/DemoSystemSeeder.php:154:                $user->assignRole($row['role']);
  
## role refs  
app/Filament/Concerns/HasPanelRoleAccess.php:22:        return $user->hasAnyRole($roles);
app/Filament/Pages/LaunchChecklist.php:42:        return $user->hasAnyRole(['pemilik']);
app/Filament/Resources/AffiliateCommissions/Actions/AffiliateCommissionActions.php:168:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:23:                        TextEntry::make('affiliate.referral_code')
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:26:                        TextEntry::make('affiliate.user.name')
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:54:                        TextEntry::make('affiliate.bank_name')
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:56:                        TextEntry::make('affiliate.bank_account_number')
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:59:                        TextEntry::make('affiliate.bank_account_name')
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:61:                        TextEntry::make('affiliate.status')
app/Filament/Resources/AffiliateCommissions/Schemas/AffiliateCommissionInfolist.php:92:                            ->url(fn (AffiliateCommission $record): string => route('payouts.affiliate.proof.show', $record), true)
app/Filament/Resources/AffiliateCommissions/Tables/AffiliateCommissionsTable.php:21:                TextColumn::make('affiliate.referral_code')
app/Filament/Resources/AffiliateCommissions/Tables/AffiliateCommissionsTable.php:26:                TextColumn::make('affiliate.user.name')
app/Filament/Resources/Affiliates/Actions/AffiliateVerificationActions.php:218:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/Announcements/AnnouncementResource.php:91:        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
app/Filament/Resources/BranchClasses/Actions/BranchClassVerificationActions.php:158:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/Branches/Actions/BranchVerificationActions.php:250:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/Complaints/Actions/ComplaintActions.php:164:        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga']);
app/Filament/Resources/FaqTestimonials/FaqTestimonialResource.php:93:        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
app/Filament/Resources/Materials/MaterialResource.php:101:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/MentorPayouts/Actions/MentorPayoutActions.php:296:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/MentorProfiles/Actions/MentorVerificationActions.php:121:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Resources/MentorProfiles/Schemas/MentorProfileInfolist.php:78:                                ? route('mentor.documents.show', ['mentorProfile' => $record, 'type' => 'cv'])
app/Filament/Resources/MentorProfiles/Schemas/MentorProfileInfolist.php:86:                                ? route('mentor.documents.show', ['mentorProfile' => $record, 'type' => 'certificate'])
app/Filament/Resources/Orders/Schemas/OrderInfolist.php:60:                        TextEntry::make('affiliate.referral_code')
app/Filament/Resources/Posts/PostResource.php:93:        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
app/Filament/Resources/SitePages/SitePageResource.php:93:        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
app/Filament/Resources/Users/Actions/UserActions.php:176:        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
app/Filament/Widgets/AdminContentOverviewWidget.php:31:            && $user->hasAnyRole(['pemilik', 'staf_konten']);
app/Filament/Widgets/AdminOperationsOverviewWidget.php:27:            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
app/Filament/Widgets/AdminRecentActivityWidget.php:25:            && $user->hasRole('pemilik');
"resources/views/pages/booking/\342\232\241create.blade.php":52:    public string $affiliateCode = '';
"resources/views/pages/booking/\342\232\241create.blade.php":93:            $this->affiliateCode = is_string($draft['affiliate_code'] ?? null)
"resources/views/pages/booking/\342\232\241create.blade.php":94:                ? $draft['affiliate_code']
"resources/views/pages/booking/\342\232\241create.blade.php":107:        if ($this->affiliateCode === '' && is_string($refQuery) && trim($refQuery) !== '') {
"resources/views/pages/booking/\342\232\241create.blade.php":108:            $this->affiliateCode = trim($refQuery);
"resources/views/pages/booking/\342\232\241create.blade.php":749:    public function affiliateFeedback(): ?array
"resources/views/pages/booking/\342\232\241create.blade.php":751:        $code = Str::upper(trim($this->affiliateCode));
"resources/views/pages/booking/\342\232\241create.blade.php":757:        $affiliate = Affiliate::query()
"resources/views/pages/booking/\342\232\241create.blade.php":761:        if (! $affiliate instanceof Affiliate) {
"resources/views/pages/booking/\342\232\241create.blade.php":768:        if ($affiliate->status !== 'approved') {
"resources/views/pages/booking/\342\232\241create.blade.php":775:        if (Auth::check() && $affiliate->user_id === Auth::id()) {
"resources/views/pages/booking/\342\232\241create.blade.php":883:            'affiliate_code' => $this->affiliateCode,
"resources/views/pages/booking/\342\232\241create.blade.php":936:                'affiliate_code' => trim($this->affiliateCode) !== '' ? trim($this->affiliateCode) : null,
"resources/views/pages/booking/\342\232\241create.blade.php":1513:                                wire:model.live.debounce.300ms="affiliateCode"
"resources/views/pages/booking/\342\232\241create.blade.php":1516:                                name="affiliate_code"
"resources/views/pages/booking/\342\232\241create.blade.php":1519:                            @if ($this->affiliateFeedback !== null)
"resources/views/pages/booking/\342\232\241create.blade.php":1522:                                    'text-[#2f6e1f]' => $this->affiliateFeedback['valid'],
"resources/views/pages/booking/\342\232\241create.blade.php":1523:                                    'text-rose-600' => ! $this->affiliateFeedback['valid'],
"resources/views/pages/booking/\342\232\241create.blade.php":1525:                                    {{ $this->affiliateFeedback['message'] }}
"resources/views/pages/booking/\342\232\241create.blade.php":1528:                            @error('affiliate_code')
"resources/views/pages/mentor/\342\232\241profile.blade.php":213:                                <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'cv']) }}" target="_blank" rel="noopener" class="font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
"resources/views/pages/mentor/\342\232\241profile.blade.php":221:                                <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'certificate']) }}" target="_blank" rel="noopener" class="font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
"resources/views/pages/mentor/\342\232\241reports.blade.php":123:        $this->successMessage = 'Rapor QR berhasil diterbitkan dan langsung tersedia di dashboard siswa.';
"resources/views/pages/payment/\342\232\241show.blade.php":826:            href="{{ route('dashboard') }}"
"resources/views/pages/settings/\342\232\241profile.blade.php":59:            $this->redirectIntended(default: route('dashboard', absolute: false));
"resources/views/pages/student/\342\232\241affiliate.blade.php":34:        $affiliate = $this->affiliate;
"resources/views/pages/student/\342\232\241affiliate.blade.php":35:        if ($affiliate instanceof Affiliate && $affiliate->status === 'rejected') {
"resources/views/pages/student/\342\232\241affiliate.blade.php":36:            $this->bankName = $affiliate->bank_name;
"resources/views/pages/student/\342\232\241affiliate.blade.php":37:            $this->bankAccountNumber = $affiliate->bank_account_number;
"resources/views/pages/student/\342\232\241affiliate.blade.php":38:            $this->bankAccountName = $affiliate->bank_account_name;
"resources/views/pages/student/\342\232\241affiliate.blade.php":43:    public function affiliate(): ?Affiliate
"resources/views/pages/student/\342\232\241affiliate.blade.php":59:        $affiliate = $this->affiliate;
"resources/views/pages/student/\342\232\241affiliate.blade.php":60:        if (! $affiliate instanceof Affiliate) {
"resources/views/pages/student/\342\232\241affiliate.blade.php":66:            ->where('affiliate_id', $affiliate->id)
"resources/views/pages/student/\342\232\241affiliate.blade.php":114:        unset($this->affiliate, $this->commissions, $this->commissionTotals);
"resources/views/pages/student/\342\232\241affiliate.blade.php":149:        $aff = $this->affiliate;
"resources/views/pages/student/\342\232\241affiliate.blade.php":321:                    @error('affiliate')
"resources/views/pages/student/\342\232\241index.blade.php":87:    public function affiliate(): ?Affiliate
"resources/views/pages/student/\342\232\241index.blade.php":94:        return $user->affiliate;
"resources/views/pages/student/\342\232\241index.blade.php":185:                    $aff = $this->affiliate;
"resources/views/pages/student/\342\232\241index.blade.php":209:            <a href="{{ route('student.affiliate') }}" wire:navigate class="mt-3 inline-flex text-xs font-bold text-deep-violet transition hover:text-aqila-purple">
  
## header.blade.php  
@php
    $user = auth()->user();
    $isMentor = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
    $isAdmin = $user !== null && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <flux:header container class="border-b border-muted-border bg-white/95 backdrop-blur-md">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:navbar.item>
                <flux:navbar.item icon="plus-circle" :href="route('booking.create')" :current="request()->routeIs('booking.create')" wire:navigate>
                    {{ __('Pesan Kelas') }}
                </flux:navbar.item>
                <flux:navbar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.*')" wire:navigate>
                    {{ __('Area Siswa') }}
                </flux:navbar.item>
                @if ($isMentor)
                    <flux:navbar.item icon="user-circle" :href="route('mentor.dashboard')" :current="request()->routeIs('mentor.*')" wire:navigate>
                        {{ __('Portal Mentor') }}
                    </flux:navbar.item>
                @endif
                @if ($isAdmin)
                    <flux:navbar.item icon="shield-check" :href="url('/admin')">
                        {{ __('Panel Admin') }}
                    </flux:navbar.item>
                @endif
            </flux:navbar>

            <flux:spacer />

            <flux:navbar class="me-1.5 space-x-0.5 rtl:space-x-reverse py-0!">
                <flux:tooltip :content="__('Beranda Publik')" position="bottom">
                    <flux:navbar.item class="!h-10 [&>div>svg]:size-5" icon="globe-alt" :href="route('home')" :label="__('Beranda Publik')" wire:navigate />
                </flux:tooltip>
                <flux:tooltip :content="__('Cabang & Jadwal')" position="bottom">
                    <flux:navbar.item class="h-10 max-lg:hidden [&>div>svg]:size-5" icon="building-office-2" :href="route('branches.index')" :label="__('Cabang & Jadwal')" wire:navigate />
                </flux:tooltip>
            </flux:navbar>

            @if ($user !== null)
                <x-desktop-user-menu :name="$user->name" />
            @endif
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar collapsible="mobile" sticky class="lg:hidden border-e border-muted-border bg-white shadow-xs">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Utama')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="plus-circle" :href="route('booking.create')" :current="request()->routeIs('booking.create')" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.*')" wire:navigate>
                        {{ __('Area Siswa') }}
                    </flux:sidebar.item>
                    @if ($isMentor)
                        <flux:sidebar.item icon="user-circle" :href="route('mentor.dashboard')" :current="request()->routeIs('mentor.*')" wire:navigate>
                            {{ __('Portal Mentor') }}
                        </flux:sidebar.item>
                    @endif
                    @if ($isAdmin)
                        <flux:sidebar.item icon="shield-check" :href="url('/admin')">
                            {{ __('Panel Admin') }}
                        </flux:sidebar.item>
                    @endif
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="globe-alt" :href="route('home')" wire:navigate>
                    {{ __('Beranda Publik') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="building-office-2" :href="route('branches.index')" wire:navigate>
                    {{ __('Cabang & Jadwal') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="newspaper" :href="route('blog.index')" wire:navigate>
                    {{ __('Blog & Artikel') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="question-mark-circle" :href="route('faq.index')" wire:navigate>
                    {{ __('FAQ & Testimoni') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>
        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
  
## sidebar.blade.php  
@php
    $user = auth()->user();
    $isMentor = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
    $isAdmin = $user !== null && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-muted-border bg-white shadow-xs">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Utama')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="plus-circle" :href="route('booking.create')" :current="request()->routeIs('booking.create')" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Area Siswa')" class="grid">
                    <flux:sidebar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.dashboard')" wire:navigate>
                        {{ __('Ringkasan Siswa') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('student.sessions')" :current="request()->routeIs('student.sessions')" wire:navigate>
                        {{ __('Jadwal & Sesi') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="document-text" :href="route('student.invoices')" :current="request()->routeIs('student.invoices')" wire:navigate>
                        {{ __('Tagihan Saya') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="book-open" :href="route('student.materials')" :current="request()->routeIs('student.materials')" wire:navigate>
                        {{ __('Materi & Rapor QR') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="map-pin" :href="route('student.tracking')" :current="request()->routeIs('student.tracking')" wire:navigate>
                        {{ __('Lacak Mentor') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="chat-bubble-left-right" :href="route('student.complaints')" :current="request()->routeIs('student.complaints')" wire:navigate>
                        {{ __('Keluhan & Bantuan') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="users" :href="route('student.affiliate')" :current="request()->routeIs('student.affiliate')" wire:navigate>
                        {{ __('Program Afiliator') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @if ($isMentor)
                    <flux:sidebar.group :heading="__('Portal Mentor')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('mentor.dashboard')" :current="request()->routeIs('mentor.dashboard')" wire:navigate>
                            {{ __('Ringkasan Mentor') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="user-circle" :href="route('mentor.profile')" :current="request()->routeIs('mentor.profile')" wire:navigate>
                            {{ __('Profil & Dokumen') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar-days" :href="route('mentor.sessions')" :current="request()->routeIs('mentor.sessions')" wire:navigate>
                            {{ __('Jadwal & Sesi') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="building-office-2" :href="route('mentor.branch')" :current="request()->routeIs('mentor.branch')" wire:navigate>
                            {{ __('Cabang Mandiri') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="qr-code" :href="route('mentor.reports')" :current="request()->routeIs('mentor.reports')" wire:navigate>
                            {{ __('Rapor QR Siswa') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="banknotes" :href="route('mentor.payouts')" :current="request()->routeIs('mentor.payouts')" wire:navigate>
                            {{ __('Pencairan Honor') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif

                @if ($isAdmin)
                    <flux:sidebar.group :heading="__('Admin Pusat')" class="grid">
                        <flux:sidebar.item icon="shield-check" :href="url('/admin')">
                            {{ __('Panel Admin') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="globe-alt" :href="route('home')" wire:navigate>
                    {{ __('Beranda Publik') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="building-office-2" :href="route('branches.index')" wire:navigate>
                    {{ __('Cabang & Jadwal') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="newspaper" :href="route('blog.index')" wire:navigate>
                    {{ __('Blog & Artikel') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="question-mark-circle" :href="route('faq.index')" wire:navigate>
                    {{ __('FAQ & Testimoni') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-muted-border bg-white/95 backdrop-blur-md lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Pengaturan') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Keluar') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
  
## MentorPortalTest.php  
<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\SessionTracking;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\MentorOperationsService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createMentorPortalFakePng(string $name = 'foto.png'): UploadedFile
{
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=', true);

    return UploadedFile::fake()->createWithContent($name, is_string($bytes) ? $bytes : '');
}

function createMentorPortalFakePdf(string $name = 'cv.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n% dummy pdf\n");
}

function createApprovedMentorPortalUser(): array
{
    $user = User::factory()->create();
    $user->assignRole('mentor');

    $profile = MentorProfile::query()->create([
        'user_id' => $user->id,
        'service_type' => 'keduanya',
        'bio' => 'Pengajar berpengalaman.',
        'address' => 'Jl. Mentor Portal No. 1',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    return [$user, $profile];
}

function createMentorPortalPackage(string $classType = 'privat', int $durationMinutes = 90): Package
{
    $uid = uniqid();

    return Package::query()->create([
        'name' => 'Paket '.ucfirst($classType).' '.$uid,
        'slug' => 'paket-'.$classType.'-'.$uid,
        'class_type' => $classType,
        'grade_level' => 'SD',
        'session_count' => 2,
        'duration_minutes' => $durationMinutes,
        'price' => '300000.00',
        'is_active' => true,
    ]);
}

function createMentorPortalOrderWithInvoice(
    User $student,
    Package $package,
    MentorProfile $mentor,
    bool $paid,
    string $address,
    int $totalSessions = 2,
): array {
    $uid = strtoupper(substr(uniqid(), -6));

    $order = Order::query()->create([
        'order_code' => 'ORD-MP-'.$uid,
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentor->id,
        'class_type' => $package->class_type,
        'grade_level' => $package->grade_level,
        'student_address' => $address,
        'student_lat' => '-6.2000000',
        'student_lng' => '106.8166667',
        'distance_km' => '1.00',
        'billable_km' => 1,
        'base_price' => '300000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '300000.00',
        'total_sessions' => $totalSessions,
        'remaining_sessions' => $totalSessions,
        'status' => $paid ? 'active' : 'awaiting_payment',
        'is_legacy_data' => false,
    ]);

    $invoice = Invoice::query()->create([
        'invoice_number' => 'INV-MP-'.$uid,
        'order_id' => $order->id,
        'student_id' => $student->id,
        'amount' => '300000.00',
        'status' => $paid ? InvoiceStatus::Paid : InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addDay(),
        'paid_at' => $paid ? now() : null,
    ]);

    return [$order, $invoice];
}

it('redirects guests to login and renders all mentor portal routes for authenticated users', function () {
    $routes = [
        'mentor.dashboard',
        'mentor.profile',
        'mentor.sessions',
        'mentor.branch',
        'mentor.reports',
        'mentor.payouts',
    ];

    foreach ($routes as $routeName) {
        $this->get(route($routeName))->assertRedirect(route('login'));
    }

    $user = User::factory()->create();

    foreach ($routes as $routeName) {
        $this->actingAs($user)->get(route($routeName))->assertOk();
    }
});

it('handles mentor profile submission, private document storage, duplicate prevention, and reapply after rejection', function () {
    $user = User::factory()->create();

    // Privat/keduanya requires coordinates
    Livewire::actingAs($user)
        ->test('pages::mentor.profile')
        ->set('serviceType', 'keduanya')
        ->set('homeLat', '')
        ->set('homeLng', '')
        ->call('submit')
        ->assertHasErrors(['home_lat']);

    // Valid apply stores CV and certificate on local (private) disk only
    Livewire::actingAs($user)
        ->test('pages::mentor.profile')
        ->set('phoneWa', '081234567890')
        ->set('serviceType', 'keduanya')
        ->set('bio', 'Lulusan Pendidikan Matematika')
        ->set('address', 'Jl. Pengajar No. 12')
        ->set('homeLat', '-6.2000000')
        ->set('homeLng', '106.8166667')
        ->set('serviceRadiusKm', 12)
        ->set('cvFile', createMentorPortalFakePdf('cv-mentor.pdf'))
        ->set('certificateFile', createMentorPortalFakePng('sertifikat.png'))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Pengajuan profil mentor berhasil dikirim');

    $profile = MentorProfile::query()->where('user_id', $user->id)->firstOrFail();

    expect($profile->status)->toBe('pending')
        ->and($profile->cv_path)->not->toBeNull()
        ->and($profile->certificate_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $profile->cv_path))->toBeTrue()
        ->and(Storage::disk('local')->exists((string) $profile->certificate_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty()
        ->and($user->fresh()->phone_wa)->not->toBeNull();

    // Duplicate apply while pending is rejected
    expect(fn () => app(MentorOperationsService::class)->applyProfile($user, [
        'service_type' => 'reguler',
        'service_radius_km' => 5,
    ]))->toThrow(ValidationException::class);

    // Reject -> reapply preserves existing private doc path when not replaced
    $originalCvPath = $profile->cv_path;
    $profile->update([
        'status' => 'rejected',
        'rejection_reason' => 'Bio kurang lengkap.',
    ]);

    Livewire::actingAs($user)
        ->test('pages::mentor.profile')
        ->set('bio', 'Lulusan Pendidikan Matematika, 5 tahun mengajar.')
        ->call('submit')
        ->assertHasNoErrors();

    $profile->refresh();
    expect($profile->status)->toBe('pending')
        ->and($profile->rejection_reason)->toBeNull()
        ->and($profile->cv_path)->toBe($originalCvPath);

    // Blocked user cannot apply
    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    expect(fn () => app(MentorOperationsService::class)->applyProfile($blockedUser, [
        'service_type' => 'reguler',
        'service_radius_km' => 5,
    ]))->toThrow(AuthorizationException::class);
});

it('limits each approved mentor to one independent branch and validates regular class proposals', function () {
    $pendingUser = User::factory()->create();
    MentorProfile::query()->create([
        'user_id' => $pendingUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'pending',
    ]);

    expect(fn () => app(MentorOperationsService::class)->applyBranch($pendingUser, [
        'name' => 'Cabang Ditolak',
        'address' => 'Jl. Test',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 5,
        'agreement_accepted' => true,
    ]))->toThrow(AuthorizationException::class);

    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    $regularPackage = createMentorPortalPackage('reguler', 90);
    $privatePackage = createMentorPortalPackage('privat', 90);

    // Missing agreement checkbox
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('name', 'Cabang Mandiri Cakung')
        ->set('address', 'Jl. Cakung Barat No. 5')
        ->set('lat', '-6.1850000')
        ->set('lng', '106.9350000')
        ->set('capacity', 6)
        ->set('agreementAccepted', false)
        ->call('submitBranch')
        ->assertHasErrors(['agreement_accepted']);

    // Valid apply with photo on public disk
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('name', 'Cabang Mandiri Cakung')
        ->set('address', 'Jl. Cakung Barat No. 5')
        ->set('lat', '-6.1850000')
        ->set('lng', '106.9350000')
        ->set('capacity', 6)
        ->set('agreementAccepted', true)
        ->set('photos', [createMentorPortalFakePng('ruang-kelas.png')])
        ->call('submitBranch')
        ->assertHasNoErrors();

    $branch = Branch::query()->where('mentor_id', $mentorProfile->id)->firstOrFail();
    expect($branch->status)->toBe('pending')
        ->and($branch->is_central)->toBeFalse()
        ->and($branch->photos)->toBeArray()->toHaveCount(1)
        ->and(Storage::disk('public')->exists((string) $branch->photos[0]))->toBeTrue();

    // Cannot submit second branch while pending
    expect(fn () => app(MentorOperationsService::class)->applyBranch($mentorUser, [
        'name' => 'Cabang Kedua',
        'address' => 'Jl. Lain',
        'lat' => '-6.1850000',
        'lng' => '106.9350000',
        'capacity' => 5,
        'agreement_accepted' => true,
    ]))->toThrow(ValidationException::class);

    // Reject -> reapply works
    $branch->update(['status' => 'rejected', 'rejection_reason' => 'Foto kurang jelas']);
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('agreementAccepted', true)
        ->call('submitBranch')
        ->assertHasNoErrors();

    expect($branch->fresh()->status)->toBe('pending');

    // Approve branch and validate class proposals
    $branch->update(['status' => 'approved', 'verified_at' => null]);

    // Over capacity rejected
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('packageId', (string) $regularPackage->id)
        ->set('classTitle', 'Kelas Over')
        ->set('daySchedule', 'Sabtu 09:00')
        ->set('seatCapacity', 8)
        ->call('submitBranchClass')
        ->assertHasErrors(['seat_capacity']);

    // Private package rejected
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('packageId', (string) $privatePackage->id)
        ->set('classTitle', 'Kelas Privat Salah')
        ->set('daySchedule', 'Sabtu 09:00')
        ->set('seatCapacity', 4)
        ->call('submitBranchClass')
        ->assertHasErrors(['package_id']);

    // Valid regular class created as pending
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('packageId', (string) $regularPackage->id)
        ->set('classTitle', 'Kelas Matematika SD Pagi')
        ->set('daySchedule', 'Sabtu 09:00')
        ->set('seatCapacity', 6)
        ->call('submitBranchClass')
        ->assertHasNoErrors()
        ->assertSee('Kelas Matematika SD Pagi');

    $branchClass = BranchClass::query()->where('branch_id', $branch->id)->firstOrFail();
    expect($branchClass->status)->toBe('pending')
        ->and($branchClass->seats_taken)->toBe(0);
});

it('enforces paid-only private address visibility and runs full session execution with GPS radius and duration flagging', function () {
    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    [$otherMentorUser] = createApprovedMentorPortalUser();

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $package = createMentorPortalPackage('privat', 90);

    [$unpaidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, false, 'Jl. Rahasia Belum Lunas No. 11', 1);
    ClassSession::query()->create([
        'order_id' => $unpaidOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDay(),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);

    [$paidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Rahasia Lunas No. 99', 2);
    $session1 = ClassSession::query()->create([
        'order_id' => $paidOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addHours(2),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);
    $session2 = ClassSession::query()->create([
        'order_id' => $paidOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 2,
        'scheduled_at' => now()->addDays(2),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);

    expect($mentorUser->can('viewPrivateAddress', $unpaidOrder))->toBeFalse()
        ->and($mentorUser->can('viewPrivateAddress', $paidOrder))->toBeTrue();

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.sessions')
        ->assertDontSee('Jl. Rahasia Belum Lunas No. 11')
        ->assertSee('Jl. Rahasia Lunas No. 99')
        ->call('selectSession', $session1->id)
        ->call('acceptSession', $session1->id)
        ->set('gpsLat', '-6.2200000')
        ->set('gpsLng', '106.8166667')
        ->call('departSession', $session1->id)
        ->set('gpsLat', '-6.2001000')
        ->set('gpsLng', '106.8167000')
        ->call('saveTracking', $session1->id)
        ->set('gpsLat', '-6.2000500')
        ->set('gpsLng', '106.8166800')
        ->call('arriveSession', $session1->id)
        ->call('beginSession', $session1->id)
        ->assertHasNoErrors();

    $session1->refresh();
    expect($session1->mentor_response)->toBe('accepted')
        ->and($session1->status)->toBe('ongoing')
        ->and($session1->departed_at)->not->toBeNull()
        ->and($session1->arrived_at)->not->toBeNull()
        ->and($session1->started_at)->not->toBeNull();

    $trackings = SessionTracking::query()->where('class_session_id', $session1->id)->orderBy('id')->get();
    expect($trackings)->toHaveCount(3)
        ->and($trackings[0]->is_out_of_radius)->toBeTrue()
        ->and($trackings[1]->is_out_of_radius)->toBeFalse()
        ->and($trackings[2]->is_out_of_radius)->toBeFalse();

    // Short duration without parent approval triggers duration_flagged
    $session1->update(['started_at' => now()->subMinutes(30)]);

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.sessions')
        ->call('selectSession', $session1->id)
        ->set('studentPresent', true)
        ->set('earlyFinishApprovedByParent', false)
        ->set('attendanceNote', 'Materi selesai cepat')
        ->call('finishSession', $session1->id)
        ->assertHasNoErrors();

    $session1->refresh();
    $paidOrder->refresh();
    expect($session1->status)->toBe('completed')
        ->and($session1->student_present)->toBeTrue()
        ->and($session1->duration_flagged)->toBeTrue()
        ->and($session1->actual_minutes)->toBeLessThan(68)
        ->and($paidOrder->remaining_sessions)->toBe(1)
        ->and($paidOrder->status)->toBe('active');

    // Second session short duration WITH parent approval is NOT flagged and completes the order
    $service = app(MentorOperationsService::class);
    $service->respondToSession($mentorUser, $session2, true);
    $service->markArrived($mentorUser, $session2, -6.2000000, 106.8166667);
    $service->startSession($mentorUser, $session2);
    $session2->update(['started_at' => now()->subMinutes(30)]);
    $completed2 = $service->completeSession($mentorUser, $session2, true, true);

    expect($completed2->duration_flagged)->toBeFalse()
        ->and($paidOrder->fresh()->remaining_sessions)->toBe(0)
        ->and($paidOrder->fresh()->status)->toBe('completed');

    // Reject flow and cross-mentor authorization block
    [$anotherOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Lain No. 2', 1);
    $session3 = ClassSession::query()->create([
        'order_id' => $anotherOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDays(3),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);

    expect(fn () => $service->respondToSession($otherMentorUser, $session3, true))
        ->toThrow(AuthorizationException::class);

    $service->respondToSession($mentorUser, $session3, false, 'Bentrok jadwal.');
    expect($session3->fresh()->mentor_response)->toBe('rejected')
        ->and($session3->fresh()->attendance_note)->toBe('Bentrok jadwal.');
});

it('requires private no-show proof photo when student is absent and restricts photo access', function () {
    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    [$otherMentorUser] = createApprovedMentorPortalUser();

    $student = User::factory()->create();
    $student->assignRole('siswa');
    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');
    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');
    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $package = createMentorPortalPackage('privat', 90);
    [$order] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Tidak Hadir No. 7', 1);
    $session = ClassSession::query()->create([
        'order_id' => $order->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addHour(),
        'mentor_response' => 'accepted',
        'status' => 'arrived',
        'arrived_at' => now(),
    ]);

    // Missing photo throws ValidationException
    expect(fn () => app(MentorOperationsService::class)->completeSession($mentorUser, $session, false, false, 'Siswa tidak di rumah', null))
        ->toThrow(ValidationException::class);

    $url = route('sessions.no-show-photo.show', $session);
    $this->get($url)->assertRedirect(route('login'));

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.sessions')
        ->call('selectSession', $session->id)
        ->set('studentPresent', false)
        ->set('noShowPhoto', createMentorPortalFakePng('bukti-absen.png'))
        ->set('attendanceNote', 'Sudah menunggu 20 menit')
        ->call('finishSession', $session->id)
        ->assertHasNoErrors();

    $session->refresh();
    expect($session->status)->toBe('completed')
        ->and($session->student_present)->toBeFalse()
        ->and($session->duration_flagged)->toBeFalse()
        ->and($session->no_show_photo_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $session->no_show_photo_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();

    $this->actingAs($otherStudent)->get($url)->assertForbidden();
    $this->actingAs($otherMentorUser)->get($url)->assertForbidden();
    $this->actingAs($blockedOwner)->get($url)->assertForbidden();

    $response = $this->actingAs($mentorUser)->get($url);
    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $response->headers->get('Cache-Control'))->toContain('private');

    $this->actingAs($student)->get($url)->assertOk();
    $this->actingAs($staff)->get($url)->assertOk();
    $this->actingAs($owner)->get($url)->assertOk();

    // Path traversal returns 404
    $session->update(['no_show_photo_path' => '../secret.png']);
    $this->actingAs($owner)->get($url)->assertNotFound();
});

it('issues QR reports only for assigned paid orders and displays mentor payouts accurately', function () {
    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    [$otherMentorUser, $otherMentorProfile] = createApprovedMentorPortalUser();

    $student = User::factory()->create();
    $student->assignRole('siswa');
    $package = createMentorPortalPackage('privat', 90);

    [$paidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Rapor No. 1', 1);
    [$unpaidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, false, 'Jl. Rapor No. 2', 1);
    [$otherOrder] = createMentorPortalOrderWithInvoice($student, $package, $otherMentorProfile, true, 'Jl. Rapor No. 3', 1);

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.reports')
        ->set('orderId', (string) $paidOrder->id)
        ->set('summary', 'Siswa menguasai perkalian dan pembagian pecahan dengan baik.')
        ->call('issue')
        ->assertHasNoErrors()
        ->assertSee('Rapor QR berhasil diterbitkan');

    $report = StudentReport::query()->where('order_id', $paidOrder->id)->firstOrFail();
    expect(strlen($report->qr_token))->toBe(48)
        ->and($report->mentor_id)->toBe($mentorProfile->id)
        ->and($report->student_id)->toBe($student->id);

    $this->get(route('reports.verify', $report->qr_token))->assertOk();

    $service = app(MentorOperationsService::class);
    expect(fn () => $service->issueReport($mentorUser, $unpaidOrder, 'Rapor tidak sah'))
        ->toThrow(ValidationException::class)
        ->and(fn () => $service->issueReport($mentorUser, $otherOrder, 'Rapor mentor lain'))
        ->toThrow(AuthorizationException::class);

    MentorPayout::query()->create([
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'session_honor',
        'amount' => '150000.00',
        'status' => 'pending',
    ]);
    MentorPayout::query()->create([
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'session_honor',
        'amount' => '50000.00',
        'status' => 'held',
        'hold_reason' => 'Verifikasi durasi',
    ]);
    MentorPayout::query()->create([
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'branch_commission',
        'amount' => '300000.00',
        'status' => 'paid',
        'paid_at' => now(),
    ]);
    MentorPayout::query()->create([
        'mentor_id' => $otherMentorProfile->id,
        'payout_type' => 'session_honor',
        'amount' => '999000.00',
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.payouts')
        ->assertOk()
        ->assertSee('Rp 150.000')
        ->assertSee('Rp 50.000')
        ->assertSee('Rp 300.000')
        ->assertSee('Verifikasi durasi')
        ->assertDontSee('Rp 999.000');
});
