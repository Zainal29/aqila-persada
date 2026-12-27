## routes/web.php  
<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\MaterialFileController;
use App\Http\Controllers\MentorDocumentController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\PayoutProofController;
use App\Http\Controllers\ReportVerificationController;
use App\Http\Controllers\SessionNoShowPhotoController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/blog', 'pages::blog.index')->name('blog.index');
Route::livewire('/blog/{slug}', 'pages::blog.show')->name('blog.show');
Route::livewire('/cabang', 'pages::branches.index')->name('branches.index');
Route::livewire('/faq', 'pages::faq.index')->name('faq.index');
Route::livewire('/halaman/{slug}', 'pages::page.show')->name('page.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::livewire('/pesan', 'pages::booking.create')->name('booking.create');

Route::get('/rapor/verifikasi/{token}', [ReportVerificationController::class, 'verify'])
    ->name('reports.verify');

Route::livewire('/tagihan/{invoice}', 'pages::payment.show')
    ->middleware('auth')
    ->name('payment.show');

Route::get('/tagihan/bukti/{proof}', [PaymentProofController::class, 'show'])
    ->middleware('auth')
    ->name('payment.proof.show');
Route::get('/mentor/{mentorProfile}/dokumen/{type}', [MentorDocumentController::class, 'show'])
    ->middleware('auth')
    ->whereIn('type', ['cv', 'certificate'])
    ->name('mentor.documents.show');

Route::get('/sesi/{classSession}/bukti-tidak-hadir', [SessionNoShowPhotoController::class, 'show'])
    ->middleware('auth')
    ->name('sessions.no-show-photo.show');

Route::get('/pencairan/afiliator/{commission}/bukti', [PayoutProofController::class, 'showAffiliateProof'])
    ->middleware('auth')
    ->name('payouts.affiliate.proof.show');

Route::get('/pencairan/mentor/{payout}/bukti', [PayoutProofController::class, 'showMentorProof'])
    ->middleware('auth')
    ->name('payouts.mentor.proof.show');

Route::get('/afiliator', fn () => redirect()->route('student.affiliate'))
    ->middleware('auth')
    ->name('affiliate.portal');

Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->name('webhooks.xendit');

Route::middleware('auth')->prefix('siswa')->group(function () {
    Route::livewire('/', 'pages::student.index')->name('student.dashboard');
    Route::livewire('/jadwal', 'pages::student.sessions')->name('student.sessions');
    Route::livewire('/lacak', 'pages::student.tracking')->name('student.tracking');
    Route::livewire('/tagihan', 'pages::student.invoices')->name('student.invoices');
    Route::livewire('/materi', 'pages::student.materials')->name('student.materials');
    Route::livewire('/keluhan', 'pages::student.complaints')->name('student.complaints');
    Route::livewire('/afiliator', 'pages::student.affiliate')->name('student.affiliate');

    Route::get('/materi/{material}/unduh', [MaterialFileController::class, 'download'])
        ->name('student.materials.download');
    Route::get('/rapor/{report}/qr', [ReportVerificationController::class, 'downloadQr'])
        ->name('student.reports.qr');
});

Route::middleware('auth')->prefix('mentor')->group(function () {
    Route::livewire('/', 'pages::mentor.index')->name('mentor.dashboard');
    Route::livewire('/profil', 'pages::mentor.profile')->name('mentor.profile');
    Route::livewire('/jadwal', 'pages::mentor.sessions')->name('mentor.sessions');
    Route::livewire('/cabang', 'pages::mentor.branch')->name('mentor.branch');
    Route::livewire('/rapor', 'pages::mentor.reports')->name('mentor.reports');
    Route::livewire('/pencairan', 'pages::mentor.payouts')->name('mentor.payouts');
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
  
## bootstrap/app.php  
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->preventRequestForgery(except: [
            'webhooks/xendit',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
  
## http dirs  
D:\aqila-persada\app\Http\Controllers
D:\aqila-persada\app\Http\Controllers\Auth
D:\aqila-persada\app\Http\Controllers\Controller.php
D:\aqila-persada\app\Http\Controllers\MaterialFileController.php
D:\aqila-persada\app\Http\Controllers\MentorDocumentController.php
D:\aqila-persada\app\Http\Controllers\PaymentProofController.php
D:\aqila-persada\app\Http\Controllers\PayoutProofController.php
D:\aqila-persada\app\Http\Controllers\ReportVerificationController.php
D:\aqila-persada\app\Http\Controllers\SessionNoShowPhotoController.php
D:\aqila-persada\app\Http\Controllers\SitemapController.php
D:\aqila-persada\app\Http\Controllers\Webhooks
D:\aqila-persada\app\Http\Controllers\Auth\GoogleAuthController.php
D:\aqila-persada\app\Http\Controllers\Webhooks\XenditWebhookController.php
  
## User.php  
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone_wa
 * @property int $unpaid_fail_count
 * @property CarbonInterface|null $blocked_at
 * @property string|null $blocked_reason
 * @property bool $is_legacy_data
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone_wa', 'unpaid_fail_count', 'blocked_at', 'blocked_reason', 'is_legacy_data'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->isBlocked()
            && $this->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * @return HasOne<MentorProfile, $this>
     */
    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class);
    }

    /**
     * @return HasOne<Affiliate, $this>
     */
    public function affiliate(): HasOne
    {
        return $this->hasOne(Affiliate::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function studentOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'student_id');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'student_id');
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'unpaid_fail_count' => 'integer',
            'blocked_at' => 'datetime',
            'is_legacy_data' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
  
## AdminPanelProvider.php  
<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Aqila Persada Admin')
            ->brandLogo(fn () => view('components.filament-brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.png?v=2'))
            ->login()
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->simplePageMaxContentWidth(Width::Small)
            ->font('Plus Jakarta Sans')
            ->colors([
                'primary' => '#6B2380',
                'success' => '#2F8A1E',
                'info' => Color::Violet,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'gray' => Color::Slate,
            ])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('components.filament-admin-styles'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => view('components.filament-login-header'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn () => view('components.filament-login-footer'))
            ->navigationGroups([
                NavigationGroup::make('Operasional Harian'),
                NavigationGroup::make('Pengguna, Mentor & Cabang'),
                NavigationGroup::make('Keuangan & Laporan'),
                NavigationGroup::make('Konten Website'),
                NavigationGroup::make('Pengaturan & Cek Sebelum Buka'),
                NavigationGroup::make('Admin & Sistem'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
  
## FortifyServiceProvider.php  
<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordConfirmation();
    }

    /**
     * Require a recent password confirmation for Livewire requests from pages that require one.
     */
    private function configurePasswordConfirmation(): void
    {
        Livewire::addPersistentMiddleware([
            RequirePassword::class,
        ]);
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
  
## dashboard.blade.php  
@php
    $user = auth()->user();
    $mentorProfile = $user->mentorProfile;
    $affiliate = $user->affiliate;
    $isAdmin = ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $isMentor = $user->hasRole('mentor') || $mentorProfile !== null;
    $isAffiliate = $user->hasRole('afiliator') || $affiliate !== null;
    $orderCount = $user->studentOrders()->count();
    $invoiceCount = $user->invoices()->count();
    $mentorStatusLabel = match ($mentorProfile?->status) {
        'approved' => 'Disetujui',
        'pending' => 'Menunggu Verifikasi',
        'rejected' => 'Ditolak',
        default => 'Belum Mengajukan',
    };
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6">
        <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-9">
            <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

            <div class="relative flex flex-wrap items-center justify-between gap-5">
                <div class="max-w-xl space-y-2">
                    <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                        Portal Aqila Persada
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        Halo, {{ $user->name }}
                    </h1>
                    <p class="text-sm leading-relaxed text-white/90">
                        Pilih area kerja yang kamu butuhkan untuk mengelola kelas, jadwal, tagihan, atau operasional.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <a
                        href="{{ route('booking.create') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-4 py-2 text-sm font-bold text-deep-violet shadow-sm transition hover:bg-light-mint hover:text-[#2f6e1f]"
                    >
                        {{ __('Pesan Kelas') }}
                    </a>
                    <a
                        href="{{ route('student.dashboard') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/30 bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/25"
                    >
                        {{ __('Area Siswa') }}
                    </a>
                    @if ($isMentor)
                        <a
                            href="{{ route('mentor.dashboard') }}"
                            wire:navigate
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/30 bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/25"
                        >
                            {{ __('Portal Mentor') }}
                        </a>
                    @endif
                    @if ($isAdmin)
                        <a
                            href="{{ url('/admin') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-light-mint/50 bg-light-mint/20 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-light-mint/30"
                        >
                            {{ __('Panel Admin') }}
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($user->isBlocked())
            <div class="rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 text-sm text-rose-900 shadow-xs">
                <p class="font-bold">Akun ini sedang diblokir.</p>
                @if (filled($user->blocked_reason))
                    <p class="mt-1 text-rose-800">Alasan: {{ $user->blocked_reason }}</p>
                @endif
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Total Pesanan
                </span>
                <p class="mt-3 text-3xl font-extrabold tabular-nums text-ink-slate">{{ $orderCount }}</p>
                <a href="{{ route('student.sessions') }}" class="mt-3 inline-flex text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Lihat jadwal &amp; sesi &rarr;
                </a>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Total Tagihan
                </span>
                <p class="mt-3 text-3xl font-extrabold tabular-nums text-ink-slate">{{ $invoiceCount }}</p>
                <a href="{{ route('student.invoices') }}" class="mt-3 inline-flex text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Kelola tagihan &rarr;
                </a>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
                <span class="inline-flex items-center rounded-full bg-light-mint px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    Status Tambahan
                </span>
                <div class="mt-3 space-y-1.5 text-sm text-ink-slate/80">
                    @if ($isAdmin)
                        <p class="font-bold text-[#2f6e1f]">Akses Admin Pusat Aktif</p>
                    @endif
                    @if ($isMentor)
                        <p>Mentor: <span class="font-bold text-ink-slate">{{ $mentorStatusLabel }}</span></p>
                    @endif
                    @if ($isAffiliate)
                        <p>Program Afiliator: <span class="font-bold text-ink-slate">Terdaftar</span></p>
                    @endif
                    @if (! $isAdmin && ! $isMentor && ! $isAffiliate)
                        <p class="font-bold text-ink-slate">Akun Siswa</p>
                    @endif
                </div>
                <a href="{{ route('student.affiliate') }}" class="mt-3 inline-flex text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Buka program afiliator &rarr;
                </a>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
                <div class="p-6">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">Area Siswa</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">
                        Akses cepat untuk memantau sesi belajar, tagihan, materi, rapor QR, dan bantuan.
                    </p>
                    <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                        <a href="{{ route('student.dashboard') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Ringkasan Siswa</a>
                        <a href="{{ route('student.sessions') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Jadwal &amp; Sesi</a>
                        <a href="{{ route('student.invoices') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Tagihan Saya</a>
                        <a href="{{ route('student.materials') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Materi &amp; Rapor QR</a>
                        <a href="{{ route('student.tracking') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Lacak Mentor</a>
                        <a href="{{ route('student.complaints') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Keluhan &amp; Bantuan</a>
                    </div>
                </div>
            </section>

            @if ($isMentor)
                <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                    <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
                    <div class="p-6">
                        <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">Portal Mentor</h2>
                        <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">
                            Kelola dokumen profil, jadwal mengajar, cabang mandiri, rapor QR, dan pencairan honor.
                        </p>
                        <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            <a href="{{ route('mentor.dashboard') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Ringkasan Mentor</a>
                            <a href="{{ route('mentor.profile') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Profil &amp; Dokumen</a>
                            <a href="{{ route('mentor.sessions') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Jadwal &amp; Sesi</a>
                            <a href="{{ route('mentor.branch') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Cabang Mandiri</a>
                            <a href="{{ route('mentor.reports') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Rapor QR Siswa</a>
                            <a href="{{ route('mentor.payouts') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Pencairan Honor</a>
                        </div>
                    </div>
                </section>
            @else
                <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                    <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
                    <div class="p-6">
                        <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">Akses Cepat Lainnya</h2>
                        <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">
                            Cek jadwal cabang terbaru, baca artikel pendidikan, atau daftar sebagai mitra afiliator.
                        </p>
                        <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            <a href="{{ route('booking.create') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Pesan Kelas Baru</a>
                            <a href="{{ route('branches.index') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Cabang &amp; Jadwal</a>
                            <a href="{{ route('blog.index') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Blog &amp; Artikel</a>
                            <a href="{{ route('student.affiliate') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Program Afiliator</a>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts::app>
  
## roles in seeders  
database/seeders/BimbelFoundationSeeder.php:16:        foreach (['pemilik', 'staf_jaga', 'staf_konten', 'siswa', 'mentor', 'afiliator'] as $role) {
database/seeders/BimbelFoundationSeeder.php:17:            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
  
## access checks in web  
app/Http/Controllers/Auth/GoogleAuthController.php:81:                if ($linkedUser->isBlocked()) {
app/Http/Controllers/Auth/GoogleAuthController.php:100:                if ($existingUser->isBlocked()) {
app/Http/Controllers/Auth/GoogleAuthController.php:155:        if ($result->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
app/Http/Controllers/MaterialFileController.php:14:        Gate::authorize('view', $material);
app/Http/Controllers/MaterialFileController.php:19:            abort(404);
app/Http/Controllers/MentorDocumentController.php:17:        if (! $user instanceof User || $user->isBlocked()) {
app/Http/Controllers/MentorDocumentController.php:18:            abort(403);
app/Http/Controllers/MentorDocumentController.php:21:        $isOwnerOrStaff = $user->hasAnyRole(['pemilik', 'staf_jaga']);
app/Http/Controllers/MentorDocumentController.php:25:            abort(403);
app/Http/Controllers/MentorDocumentController.php:35:            abort(404);
app/Http/Controllers/PaymentProofController.php:18:            abort(404);
app/Http/Controllers/PaymentProofController.php:21:        Gate::authorize('view', $proof->invoice);
app/Http/Controllers/PaymentProofController.php:26:            abort(404);
app/Http/Controllers/PayoutProofController.php:20:        if (! $user instanceof User || $user->isBlocked()) {
app/Http/Controllers/PayoutProofController.php:21:            abort(403);
app/Http/Controllers/PayoutProofController.php:25:        $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
app/Http/Controllers/PayoutProofController.php:29:            abort(403);
app/Http/Controllers/PayoutProofController.php:39:        if (! $user instanceof User || $user->isBlocked()) {
app/Http/Controllers/PayoutProofController.php:40:            abort(403);
app/Http/Controllers/PayoutProofController.php:44:        $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
app/Http/Controllers/PayoutProofController.php:48:            abort(403);
app/Http/Controllers/PayoutProofController.php:57:            abort(404);
app/Http/Controllers/ReportVerificationController.php:23:            abort(404);
app/Http/Controllers/ReportVerificationController.php:40:        Gate::authorize('view', $report);
app/Http/Controllers/SessionNoShowPhotoController.php:19:        if (! $user instanceof User || $user->isBlocked()) {
app/Http/Controllers/SessionNoShowPhotoController.php:20:            abort(403);
app/Http/Controllers/SessionNoShowPhotoController.php:26:        $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
app/Http/Controllers/SessionNoShowPhotoController.php:33:            abort(403);
app/Http/Controllers/SessionNoShowPhotoController.php:39:            abort(404);
resources/views/layouts/app/header.blade.php:3:    $isMentor = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
resources/views/layouts/app/header.blade.php:4:    $isAdmin = $user !== null && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
resources/views/layouts/app/sidebar.blade.php:3:    $isMentor = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
resources/views/layouts/app/sidebar.blade.php:4:    $isAdmin = $user !== null && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
resources/views/layouts/public.blade.php:20:    $showMentorLink = $authUser !== null && ($authUser->hasRole('mentor') || $authUser->mentorProfile()->exists());
resources/views/layouts/public.blade.php:21:    $showAdminLink = $authUser !== null && ! $authUser->isBlocked() && $authUser->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
"resources/views/pages/booking/\342\232\241create.blade.php":840:        return $user instanceof User && $user->isBlocked();
"resources/views/pages/mentor/\342\232\241index.blade.php":128:    @if ($user instanceof User && $user->isBlocked())
"resources/views/pages/payment/\342\232\241show.blade.php":45:        Gate::authorize('view', $invoice);
"resources/views/pages/payment/\342\232\241show.blade.php":141:        Gate::authorize('view', $this->invoice);
"resources/views/pages/payment/\342\232\241show.blade.php":171:        Gate::authorize('view', $this->invoice);
  
## RoleDashboardAndNavigationTest.php  
<?php

use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('redirects guests away from dashboard to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows student hub without starter kit links, mentor portal, or admin panel for regular users', function () {
    $student = User::factory()->create(['name' => 'Rina Siswa']);
    $student->assignRole('siswa');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Halo, Rina Siswa')
        ->assertSee('Area Siswa')
        ->assertSee('Pesan Kelas')
        ->assertDontSee('Portal Mentor')
        ->assertDontSee('Panel Admin')
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('Repository');
});

it('shows mentor portal links for mentor role without exposing admin panel', function () {
    $mentor = User::factory()->create(['name' => 'Dika Mentor']);
    $mentor->assignRole('mentor');

    $this->actingAs($mentor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertSee(route('mentor.sessions'), false)
        ->assertDontSee('Panel Admin');

    $this->actingAs($mentor)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertDontSee('Panel Admin');
});

it('shows admin panel link only for non-blocked admin roles and displays blocked warning', function () {
    $admin = User::factory()->create(['name' => 'Admin Pusat']);
    $admin->assignRole('pemilik');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Panel Admin')
        ->assertSee(url('/admin'), false)
        ->assertSee('Akses Admin Pusat Aktif');

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Panel Admin');

    $blockedAdmin = User::factory()->create([
        'name' => 'Admin Diblokir',
        'blocked_at' => now(),
        'blocked_reason' => 'Audit internal.',
    ]);
    $blockedAdmin->assignRole('pemilik');

    $this->actingAs($blockedAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Akun ini sedang diblokir.')
        ->assertSee('Audit internal.')
        ->assertDontSee('Panel Admin');

    $this->actingAs($blockedAdmin)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('Panel Admin');
});

it('renders dynamic page titles on blog and static pages without leaking to subsequent requests', function () {
    $author = User::factory()->create();
    $appName = config('app.name', 'Laravel');

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips',
        'title' => 'Tips & Trik Matematika',
        'slug' => 'tips-trik-matematika',
        'body' => '<p>Konten artikel.</p>',
        'status' => 'published',
        'published_at' => now()->subMinute(),
    ]);

    SitePage::query()->create([
        'slug' => 'syarat-ketentuan',
        'title' => 'Syarat & Ketentuan',
        'content' => '<p>Isi syarat.</p>',
        'is_published' => true,
    ]);

    $this->get(route('blog.show', 'tips-trik-matematika'))
        ->assertOk()
        ->assertSee('<title>Tips &amp; Trik Matematika - '.e($appName).'</title>', false);

    $this->get(route('page.show', 'syarat-ketentuan'))
        ->assertOk()
        ->assertSee('<title>Syarat &amp; Ketentuan - '.e($appName).'</title>', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>Bimbel Aqila Persada Semarang | Les Privat &amp; Reguler</title>', false);
});
  
## DashboardTest.php  
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }
}
