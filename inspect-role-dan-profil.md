## bootstrap\app.php
<?php

use App\Http\Middleware\EnsureMentorPortalAccess;
use App\Http\Middleware\EnsureWebPortalAccess;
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
        $middleware->alias([
            'portal.web' => EnsureWebPortalAccess::class,
            'portal.mentor' => EnsureMentorPortalAccess::class,
        ]);
        $middleware->preventRequestForgery(except: [
            'webhooks/xendit',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();


## app\Models\User.php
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


## app\Http\Middleware\EnsureMentorPortalAccess.php
<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMentorPortalAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->hasRole('mentor') || $user->mentorProfile()->exists()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
            abort(403, 'Hanya akun mentor yang dapat mengakses halaman ini.');
        }

        return redirect()
            ->route('mentor.profile')
            ->with('warning', 'Ajukan profil mentor terlebih dahulu untuk mengakses Portal Mentor.');
    }
}


## app\Http\Middleware\EnsureWebPortalAccess.php
<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebPortalAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
            if ($request->expectsJson() || $request->hasHeader('X-Livewire') || $request->routeIs('student.materials.download', 'student.reports.qr')) {
                abort(403, 'Akun admin hanya dapat mengakses panel Filament.');
            }

            if ($user->isBlocked()) {
                return redirect()->route('dashboard');
            }

            return redirect()->to('/admin');
        }

        return $next($request);
    }
}


## routes\web.php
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
use App\Models\User;
use Illuminate\Http\Request;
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
    ->middleware(['auth', 'portal.web'])
    ->name('affiliate.portal');

Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->name('webhooks.xendit');

Route::middleware(['auth', 'portal.web'])->prefix('siswa')->group(function () {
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

Route::middleware(['auth', 'portal.web'])->prefix('mentor')->group(function () {
    Route::livewire('/profil', 'pages::mentor.profile')->name('mentor.profile');

    Route::middleware('portal.mentor')->group(function () {
        Route::livewire('/', 'pages::mentor.index')->name('mentor.dashboard');
        Route::livewire('/jadwal', 'pages::mentor.sessions')->name('mentor.sessions');
        Route::livewire('/cabang', 'pages::mentor.branch')->name('mentor.branch');
        Route::livewire('/rapor', 'pages::mentor.reports')->name('mentor.reports');
        Route::livewire('/pencairan', 'pages::mentor.payouts')->name('mentor.payouts');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->get('dashboard', function (Request $request) {
    $user = $request->user();

    if (! $user instanceof User) {
        return redirect()->route('login');
    }

    if ($user->isBlocked()) {
        return view('dashboard');
    }

    if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
        return redirect()->to('/admin');
    }

    if ($user->hasRole('mentor') || $user->mentorProfile()->exists()) {
        return redirect()->route('mentor.dashboard');
    }

    if ($user->hasRole('afiliator') && ! $user->hasRole('siswa') && ! $user->studentOrders()->exists()) {
        return redirect()->route('student.affiliate');
    }

    return redirect()->route('student.dashboard');
})->name('dashboard');

require __DIR__.'/settings.php';


## routes\settings.php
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


## resources\views\layouts\public.blade.php
@php
    $publicContent = app(\App\Services\PublicContentService::class);
    $activeAnnouncements = $publicContent->activeAnnouncements(2);
    $footerPages = $publicContent->publishedFooterPages(6);

    // Contoh key — sesuaikan dengan key asli di tabel settings.
    $siteSettings = \App\Models\Setting::valuesFor([
        'contact_whatsapp',
        'contact_address',
        'contact_hours',
    ]);
    $footerWhatsappDigits = \App\Models\Setting::normalizeWhatsappDigits($siteSettings['contact_whatsapp'] ?? null);
    $footerWhatsappUrl = $footerWhatsappDigits !== null
        ? 'https://wa.me/'.$footerWhatsappDigits.'?text='.rawurlencode('Halo Bimbel Aqila Persada, saya ingin bertanya tentang les privat atau reguler.')
        : null;
    $footerAddress = $siteSettings['contact_address'] ?? null;
    $footerHours = $siteSettings['contact_hours'] ?? null;

    $authUser = auth()->user();
    $isBlockedUser = $authUser !== null && $authUser->isBlocked();
    $showAdminLink = $authUser !== null && ! $isBlockedUser && $authUser->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $showWebPortalLinks = $authUser !== null && ! $isBlockedUser && ! $showAdminLink;
    $showMentorLink = $showWebPortalLinks && ($authUser->hasRole('mentor') || $authUser->mentorProfile()->exists());
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="aqila-public flex min-h-screen flex-col bg-lavender-gray font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        @php
            $marqueeItems = $activeAnnouncements->isNotEmpty()
                ? $activeAnnouncements->map(fn ($announcement): array => [
                    'badgeLabel' => match ($announcement->style) {
                        'promo' => 'Promo',
                        'warning' => 'Info Penting',
                        default => 'Pengumuman',
                    },
                    'badgeClasses' => match ($announcement->style) {
                        'promo' => 'bg-persada-green text-ink-slate',
                        'warning' => 'bg-amber-300 text-ink-slate',
                        default => 'bg-light-mint text-ink-slate',
                    },
                    'dotClasses' => 'bg-deep-violet',
                    'message' => $announcement->message,
                ])->all()
                : [[
                    'badgeLabel' => 'Bimbel Aqila Persada',
                    'badgeClasses' => 'bg-light-mint text-ink-slate',
                    'dotClasses' => 'bg-persada-green',
                    'message' => 'Kelas Reguler di Cabang Resmi & Privat ke Rumah',
                ]];
        @endphp
        <div class="border-b border-white/10 bg-deep-violet text-xs text-white sm:text-sm">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2 sm:px-6 lg:px-8">
                <div class="aqila-marquee min-w-0 flex-1 overflow-hidden">
                    @for ($track = 0; $track < 2; $track++)
                        <div class="aqila-marquee-group" @if ($track === 1) aria-hidden="true" @endif>
                            @foreach ($marqueeItems as $item)
                                <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide {{ $item['badgeClasses'] }}">
                                        <span class="size-1.5 rounded-full {{ $item['dotClasses'] }}"></span>
                                        {{ $item['badgeLabel'] }}
                                    </span>
                                    <span class="font-medium text-white/95">{{ $item['message'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        <header
            x-data="{ scrolled: false, mobileMenuOpen: false, openMenu: null }"
            x-init="scrolled = window.scrollY > 40"
            @scroll.window.passive="scrolled = window.scrollY > 40"
            @keydown.escape.window="openMenu = null; mobileMenuOpen = false"
            x-on:livewire:navigated.window="scrolled = window.scrollY > 40; openMenu = null; mobileMenuOpen = false"
            class="sticky top-0 z-50 w-full transition-all duration-300"
            :class="scrolled ? 'px-3 pt-2 sm:px-6' : ''"
        >
            <div
                class="transition-all duration-300"
                :class="scrolled
                    ? 'mx-auto max-w-7xl rounded-2xl border border-white/20 bg-deep-violet/95 shadow-lg shadow-deep-violet/20 backdrop-blur-lg md:rounded-full'
                    : 'w-full border-b border-white/15 bg-deep-violet/90 backdrop-blur-lg'"
            >
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-white" wire:navigate>
                        <span class="flex size-9 shrink-0 items-center justify-center">
                            <x-app-logo-icon variant="on-purple" class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="leading-tight">
                            <span class="block text-sm font-extrabold tracking-tight sm:text-base">{{ config('app.name', 'Aqila Persada') }}</span>
                            <span class="hidden text-[11px] font-medium text-white/75 sm:block">Terarah &middot; Terlatih &middot; Terukur</span>
                        </span>
                    </a>

                    @php
                        $onHomePage = request()->routeIs('home');
                        $isInfoActive = request()->routeIs('blog.*', 'faq.*', 'page.*');
                        $isPortalActive = request()->routeIs('student.*', 'mentor.*', 'dashboard');
                    @endphp
                    <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                        <a
                            href="{{ route('branches.index') }}"
                            @if (request()->routeIs('branches.*')) aria-current="page" @endif
                            class="rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 {{ request()->routeIs('branches.*') ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                            wire:navigate
                        >
                            {{ __('Cabang') }}
                        </a>

                        <div class="relative" @click.outside="if (openMenu === 'info') openMenu = null">
                            <button
                                type="button"
                                @click="openMenu = openMenu === 'info' ? null : 'info'"
                                :aria-expanded="(openMenu === 'info').toString()"
                                aria-haspopup="menu"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 {{ $isInfoActive ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                            >
                                {{ __('Informasi') }}
                                <svg
                                    class="size-4 transition-transform duration-200"
                                    :class="openMenu === 'info' ? 'rotate-180' : ''"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div
                                x-show="openMenu === 'info'"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                role="menu"
                                class="absolute left-0 top-full z-50 mt-2.5 w-56 origin-top-left rounded-2xl border border-muted-border bg-white p-1.5 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"
                            >
                                <a
                                    href="{{ $onHomePage ? '#program' : route('home').'#program' }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (! $onHomePage) wire:navigate @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                >
                                    {{ __('Program & Paket') }}
                                </a>
                                <a
                                    href="{{ $onHomePage ? '#formula-3t' : route('home').'#formula-3t' }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (! $onHomePage) wire:navigate @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                >
                                    {{ __('Formula 3T') }}
                                </a>
                                <div class="my-1 border-t border-muted-border/70"></div>
                                <a
                                    href="{{ route('blog.index') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('blog.*')) aria-current="page" @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('blog.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                    wire:navigate
                                >
                                    {{ __('Blog & Artikel') }}
                                </a>
                                <a
                                    href="{{ route('faq.index') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('faq.*')) aria-current="page" @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('faq.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                    wire:navigate
                                >
                                    {{ __('FAQ & Testimoni') }}
                                </a>
                                @if ($footerPages->isNotEmpty())
                                    <div class="my-1 border-t border-muted-border/70"></div>
                                    @foreach ($footerPages as $footerPage)
                                        @php
                                            $isCurrentPage = request()->routeIs('page.show') && request()->route('slug') === $footerPage->slug;
                                        @endphp
                                        <a
                                            href="{{ route('page.show', $footerPage->slug) }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if ($isCurrentPage) aria-current="page" @endif
                                            class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ $isCurrentPage ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            {{ $footerPage->title }}
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                        </div>

                        @auth
                            <div class="relative" @click.outside="if (openMenu === 'portal') openMenu = null">
                                <button
                                    type="button"
                                    @click="openMenu = openMenu === 'portal' ? null : 'portal'"
                                    :aria-expanded="(openMenu === 'portal').toString()"
                                    aria-haspopup="menu"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 {{ $isPortalActive ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                                >
                                    {{ __('Portal') }}
                                    <svg
                                        class="size-4 transition-transform duration-200"
                                        :class="openMenu === 'portal' ? 'rotate-180' : ''"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                    </svg>
                                </button>

                                <div
                                    x-show="openMenu === 'portal'"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                    role="menu"
                                    class="absolute right-0 top-full z-50 mt-2.5 w-52 origin-top-right rounded-2xl border border-muted-border bg-white p-1.5 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"
                                >
                                    @if ($showWebPortalLinks)
                                        <a
                                            href="{{ route('student.dashboard') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('student.*')) aria-current="page" @endif
                                            class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('student.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            {{ __('Area Siswa') }}
                                        </a>
                                        @if ($showMentorLink)
                                            <a
                                                href="{{ route('mentor.dashboard') }}"
                                                role="menuitem"
                                                @click="openMenu = null"
                                                @if (request()->routeIs('mentor.*')) aria-current="page" @endif
                                                class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('mentor.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                                wire:navigate
                                            >
                                                {{ __('Portal Mentor') }}
                                            </a>
                                        @endif
                                    @elseif ($showAdminLink)
                                        <a
                                            href="{{ url('/admin') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                        >
                                            {{ __('Panel Admin') }}
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('dashboard') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('dashboard')) aria-current="page" @endif
                                            class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            {{ __('Status Akun') }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full px-3 py-1.5 text-sm font-semibold text-white/95 transition duration-200 hover:bg-white/10 hover:text-light-mint" wire:navigate>
                                {{ __('Masuk') }}
                            </a>
                        @endauth


                        <a href="{{ route('booking.create') }}" class="group ml-2 inline-flex items-center gap-1.5 rounded-full bg-persada-green px-4 py-2 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                            {{ __('Pesan Kelas') }}
                            <svg class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    </nav>

                    <div class="flex items-center gap-2 lg:hidden">
                        <a href="{{ route('booking.create') }}" class="inline-flex items-center rounded-full bg-persada-green px-3.5 py-1.5 text-xs font-bold text-ink-slate transition duration-200 hover:bg-light-mint active:scale-[0.98] sm:text-sm" wire:navigate>
                            {{ __('Pesan Kelas') }}
                        </a>
                        <button
                            type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            :aria-expanded="mobileMenuOpen.toString()"
                            aria-label="Buka menu navigasi"
                            class="inline-flex size-9 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                        >
                            <svg x-show="!mobileMenuOpen" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                            <svg x-show="mobileMenuOpen" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div
                    x-show="mobileMenuOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 -translate-y-1"
                    class="border-t border-white/15 px-4 py-3 lg:hidden"
                >
                    <nav class="flex flex-col gap-1" aria-label="Navigasi seluler">
                        <a href="{{ route('branches.index') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                            {{ __('Cabang') }}
                        </a>
                        <a href="{{ route('blog.index') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                            {{ __('Blog') }}
                        </a>
                        <a href="{{ route('faq.index') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                            {{ __('FAQ') }}
                        </a>
                        @foreach ($footerPages as $footerPage)
                            <a href="{{ route('page.show', $footerPage->slug) }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                {{ $footerPage->title }}
                            </a>
                        @endforeach
                        @auth
                            @if ($showWebPortalLinks)
                                <a href="{{ route('student.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                    {{ __('Area Siswa') }}
                                </a>
                                @if ($showMentorLink)
                                    <a href="{{ route('mentor.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Portal Mentor') }}
                                    </a>
                                @endif
                            @elseif ($showAdminLink)
                                <a href="{{ url('/admin') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10">
                                    {{ __('Panel Admin') }}
                                </a>
                            @else
                                <a href="{{ route('dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                    {{ __('Status Akun') }}
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-light-mint transition hover:bg-white/10" wire:navigate>
                                {{ __('Masuk') }}
                            </a>
                        @endauth
                    </nav>
                </div>
            </div>
        </header>

        <main wire:transition.navigate class="{{ request()->routeIs('home') ? 'w-full flex-1' : 'mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8' }}">
            {{ $slot }}
        </main>

        <footer class="{{ request()->routeIs('home') ? '' : 'mt-8 ' }}border-t border-deep-violet/15 bg-ink-slate text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                <div class="space-y-3 sm:col-span-2">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white" wire:navigate>
                        <span class="flex size-9 shrink-0 items-center justify-center">
                            <x-app-logo-icon variant="on-purple" class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="leading-tight">
                            <span class="block text-base font-extrabold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                            <span class="block text-xs font-medium text-light-mint">Terarah &middot; Terlatih &middot; Terukur</span>
                        </span>
                    </a>
                    <p class="max-w-md text-sm leading-relaxed text-white/75">
                        Layanan bimbingan belajar tatap muka kelas reguler di cabang resmi dan privat ke rumah, dilengkapi pemantauan jadwal, kehadiran mentor, serta rapor digital ber-QR.
                    </p>

                    @if ($footerAddress !== null || $footerWhatsappUrl !== null || $footerHours !== null)
                        <div class="space-y-1.5 pt-2 text-sm text-white/80">
                            @if ($footerAddress !== null)
                                <p><span class="font-semibold text-light-mint">Alamat:</span> {{ $footerAddress }}</p>
                            @endif
                            @if ($footerHours !== null)
                                <p><span class="font-semibold text-light-mint">Jam layanan:</span> {{ $footerHours }}</p>
                            @endif
                            @if ($footerWhatsappUrl !== null)
                                <p>
                                    <span class="font-semibold text-light-mint">WhatsApp:</span>
                                    <a href="{{ $footerWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="underline decoration-light-mint/60 underline-offset-4 transition hover:text-light-mint">
                                        +{{ $footerWhatsappDigits }}
                                    </a>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Navigasi</p>
                    <ul class="space-y-2 text-sm text-white/80">
                        <li><a href="{{ route('home') }}" class="transition hover:text-light-mint" wire:navigate>Beranda</a></li>
                        <li><a href="{{ route('booking.create') }}" class="transition hover:text-light-mint" wire:navigate>Pesan Kelas</a></li>
                        <li><a href="{{ route('branches.index') }}" class="transition hover:text-light-mint" wire:navigate>Cabang &amp; Jadwal</a></li>
                        <li><a href="{{ route('blog.index') }}" class="transition hover:text-light-mint" wire:navigate>Blog &amp; Artikel</a></li>
                        <li><a href="{{ route('faq.index') }}" class="transition hover:text-light-mint" wire:navigate>FAQ &amp; Testimoni</a></li>
                    </ul>
                </div>

                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Informasi</p>
                    @if ($footerPages->isNotEmpty())
                        <ul class="space-y-2 text-sm text-white/80">
                            @foreach ($footerPages as $footerPage)
                                <li>
                                    <a href="{{ route('page.show', $footerPage->slug) }}" class="transition hover:text-light-mint" wire:navigate>
                                        {{ $footerPage->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm leading-relaxed text-white/65">
                            Informasi resmi tambahan akan ditampilkan di sini setelah diterbitkan.
                        </p>
                    @endif
                </div>
            </div>
            <div class="border-t border-white/10 px-4 py-4 text-center text-xs text-white/65">
                &copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }}. Seluruh hak cipta dilindungi.
            </div>
        </footer>

        <div
            x-data="{ visible: false }"
            x-init="visible = window.scrollY > 420"
            @scroll.window.passive="visible = window.scrollY > 420"
            x-on:livewire:navigated.window="visible = window.scrollY > 420"
            class="pointer-events-none fixed right-4 bottom-4 z-40 flex flex-col items-end gap-2.5 sm:right-6 sm:bottom-6"
        >
            @if ($footerWhatsappUrl !== null)
                <a
                    href="{{ $footerWhatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Chat WhatsApp Bimbel Aqila Persada"
                    title="Chat WhatsApp"
                    class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-full border border-white/25 bg-persada-green text-ink-slate shadow-lg shadow-deep-violet/20 transition duration-200 hover:-translate-y-0.5 hover:bg-light-mint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet focus-visible:ring-offset-2 active:scale-95"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12.04 2a9.94 9.94 0 0 0-8.48 15.14L2 22l5.02-1.52A9.94 9.94 0 1 0 12.04 2Zm5.8 14.12c-.24.67-1.4 1.28-1.93 1.36-.5.08-1.13.11-1.82-.11a16.4 16.4 0 0 1-1.65-.61c-2.9-1.25-4.8-4.18-4.95-4.38-.14-.2-1.18-1.57-1.18-3 0-1.42.74-2.12 1.01-2.41.26-.29.58-.36.77-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.3-.13.59.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.41.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.2-.29.39-.24.65-.14.27.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.69-.17 1.36Z" />
                    </svg>
                </a>
            @endif
            <button
                type="button"
                x-show="visible"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                aria-label="Kembali ke atas"
                title="Kembali ke atas"
                class="pointer-events-auto inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-deep-violet text-white shadow-lg shadow-deep-violet/25 transition duration-200 hover:-translate-y-0.5 hover:bg-aqila-purple focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green focus-visible:ring-offset-2 active:scale-95"
            >
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 17a.75.75 0 0 1-.75-.75V5.612L5.29 9.77a.75.75 0 0 1-1.08-1.04l5.25-5.5a.75.75 0 0 1 1.08 0l5.25 5.5a.75.75 0 1 1-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0 1 10 17Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>
        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


## tests\Feature\RoleDashboardAndNavigationTest.php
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

it('routes students strictly to student area and blocks Filament admin panel', function () {
    $student = User::factory()->create(['name' => 'Rina Siswa']);
    $student->assignRole('siswa');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertRedirect(route('student.dashboard'));

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Area Siswa')
        ->assertDontSee('Portal Mentor')
        ->assertDontSee('Panel Admin')
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('Repository');

    $this->actingAs($student)
        ->get(route('mentor.dashboard'))
        ->assertRedirect(route('mentor.profile'));

    $this->actingAs($student)
        ->followingRedirects()
        ->get(route('mentor.dashboard'))
        ->assertOk()
        ->assertSee('Ajukan profil mentor terlebih dahulu untuk mengakses Portal Mentor.');

    $this->actingAs($student)
        ->get(route('mentor.profile'))
        ->assertOk()
        ->assertDontSee('Menu Portal Mentor', false);

    $this->actingAs($student)
        ->get('/admin')
        ->assertForbidden();
});

it('routes mentors to mentor portal and blocks Filament admin panel', function () {
    $mentor = User::factory()->create(['name' => 'Dika Mentor']);
    $mentor->assignRole('mentor');

    $this->actingAs($mentor)
        ->get(route('dashboard'))
        ->assertRedirect(route('mentor.dashboard'));

    $this->actingAs($mentor)
        ->get(route('mentor.dashboard'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertSee(route('mentor.sessions'), false)
        ->assertDontSee('Panel Admin');

    $this->actingAs($mentor)
        ->get(route('mentor.profile'))
        ->assertOk()
        ->assertSee('Menu Portal Mentor', false);

    $this->actingAs($mentor)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertDontSee('Panel Admin');

    $this->actingAs($mentor)
        ->get('/admin')
        ->assertForbidden();
});

it('routes affiliate-only users to affiliate portal and blocks Filament admin panel', function () {
    $affiliate = User::factory()->create(['name' => 'Budi Afiliator']);
    $affiliate->assignRole('afiliator');

    $this->actingAs($affiliate)
        ->get(route('dashboard'))
        ->assertRedirect(route('student.affiliate'));

    $this->actingAs($affiliate)
        ->get(route('affiliate.portal'))
        ->assertRedirect(route('student.affiliate'));

    $this->actingAs($affiliate)
        ->get(route('student.affiliate'))
        ->assertOk();

    $this->actingAs($affiliate)
        ->get('/admin')
        ->assertForbidden();
});

it('keeps admin roles strictly inside Filament and shows blocked notice cleanly', function () {
    foreach (['pemilik', 'staf_jaga', 'staf_konten'] as $role) {
        $admin = User::factory()->create(['name' => 'Admin '.$role]);
        $admin->assignRole($role);

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('student.dashboard'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('affiliate.portal'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('mentor.dashboard'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('mentor.profile'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    $owner = User::factory()->create(['name' => 'Admin Pusat']);
    $owner->assignRole('pemilik');

    $this->actingAs($owner)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Panel Admin')
        ->assertDontSee('href="'.route('student.dashboard').'"', false)
        ->assertDontSee('href="'.route('mentor.dashboard').'"', false);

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
        ->assertDontSee('Panel Admin')
        ->assertDontSee('Area Siswa')
        ->assertDontSee('Portal Mentor');

    $this->actingAs($blockedAdmin)
        ->get(route('student.dashboard'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($blockedAdmin)
        ->get(route('mentor.dashboard'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($blockedAdmin)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($blockedAdmin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Status Akun')
        ->assertDontSee('href="'.url('/admin').'"', false)
        ->assertDontSee('href="'.route('student.dashboard').'"', false)
        ->assertDontSee('href="'.route('mentor.dashboard').'"', false);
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


## php artisan route:list --except-vendor

  GET|HEAD   .well-known/passkey-endpoints ...................................................................................................................... well-known.passkeys ΓÇ║ routes/settings.php:21
  GET|HEAD   admin/activity-logs ................................................................... filament.admin.resources.activity-logs.index ΓÇ║ App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs
  GET|HEAD   admin/activity-logs/{record} ............................................................ filament.admin.resources.activity-logs.view ΓÇ║ App\Filament\Resources\ActivityLogs\Pages\ViewActivityLog
  GET|HEAD   admin/affiliate-commissions ................................... filament.admin.resources.affiliate-commissions.index ΓÇ║ App\Filament\Resources\AffiliateCommissions\Pages\ListAffiliateCommissions
  GET|HEAD   admin/affiliate-commissions/{record} ............................ filament.admin.resources.affiliate-commissions.view ΓÇ║ App\Filament\Resources\AffiliateCommissions\Pages\ViewAffiliateCommission
  GET|HEAD   admin/affiliates ............................................................................. filament.admin.resources.affiliates.index ΓÇ║ App\Filament\Resources\Affiliates\Pages\ListAffiliates
  GET|HEAD   admin/affiliates/{record} ...................................................................... filament.admin.resources.affiliates.view ΓÇ║ App\Filament\Resources\Affiliates\Pages\ViewAffiliate
  GET|HEAD   admin/announcements ................................................................. filament.admin.resources.announcements.index ΓÇ║ App\Filament\Resources\Announcements\Pages\ListAnnouncements
  GET|HEAD   admin/announcements/create ........................................................ filament.admin.resources.announcements.create ΓÇ║ App\Filament\Resources\Announcements\Pages\CreateAnnouncement
  GET|HEAD   admin/announcements/{record}/edit ..................................................... filament.admin.resources.announcements.edit ΓÇ║ App\Filament\Resources\Announcements\Pages\EditAnnouncement
  GET|HEAD   admin/branch-classes ............................................................... filament.admin.resources.branch-classes.index ΓÇ║ App\Filament\Resources\BranchClasses\Pages\ListBranchClasses
  GET|HEAD   admin/branch-classes/{record} ......................................................... filament.admin.resources.branch-classes.view ΓÇ║ App\Filament\Resources\BranchClasses\Pages\ViewBranchClass
  GET|HEAD   admin/branches ..................................................................................... filament.admin.resources.branches.index ΓÇ║ App\Filament\Resources\Branches\Pages\ListBranches
  GET|HEAD   admin/branches/create ............................................................................. filament.admin.resources.branches.create ΓÇ║ App\Filament\Resources\Branches\Pages\CreateBranch
  GET|HEAD   admin/branches/{record} ............................................................................... filament.admin.resources.branches.view ΓÇ║ App\Filament\Resources\Branches\Pages\ViewBranch
  GET|HEAD   admin/branches/{record}/edit .......................................................................... filament.admin.resources.branches.edit ΓÇ║ App\Filament\Resources\Branches\Pages\EditBranch
  GET|HEAD   admin/class-sessions ............................................................... filament.admin.resources.class-sessions.index ΓÇ║ App\Filament\Resources\ClassSessions\Pages\ListClassSessions
  GET|HEAD   admin/class-sessions/{record} ........................................................ filament.admin.resources.class-sessions.view ΓÇ║ App\Filament\Resources\ClassSessions\Pages\ViewClassSession
  GET|HEAD   admin/complaints ............................................................................. filament.admin.resources.complaints.index ΓÇ║ App\Filament\Resources\Complaints\Pages\ListComplaints
  GET|HEAD   admin/complaints/{record} ...................................................................... filament.admin.resources.complaints.view ΓÇ║ App\Filament\Resources\Complaints\Pages\ViewComplaint
  GET|HEAD   admin/faq-testimonials ....................................................... filament.admin.resources.faq-testimonials.index ΓÇ║ App\Filament\Resources\FaqTestimonials\Pages\ListFaqTestimonials
  GET|HEAD   admin/faq-testimonials/create .............................................. filament.admin.resources.faq-testimonials.create ΓÇ║ App\Filament\Resources\FaqTestimonials\Pages\CreateFaqTestimonial
  GET|HEAD   admin/faq-testimonials/{record}/edit ........................................... filament.admin.resources.faq-testimonials.edit ΓÇ║ App\Filament\Resources\FaqTestimonials\Pages\EditFaqTestimonial
  GET|HEAD   admin/launch-checklist ............................................................................................... filament.admin.pages.launch-checklist ΓÇ║ App\Filament\Pages\LaunchChecklist
  GET|HEAD   admin/manual-transfer-proofs ................................. filament.admin.resources.manual-transfer-proofs.index ΓÇ║ App\Filament\Resources\ManualTransferProofs\Pages\ListManualTransferProofs
  GET|HEAD   admin/manual-transfer-proofs/{record} .......................... filament.admin.resources.manual-transfer-proofs.view ΓÇ║ App\Filament\Resources\ManualTransferProofs\Pages\ViewManualTransferProof
  GET|HEAD   admin/materials ................................................................................. filament.admin.resources.materials.index ΓÇ║ App\Filament\Resources\Materials\Pages\ListMaterials
  GET|HEAD   admin/materials/create ........................................................................ filament.admin.resources.materials.create ΓÇ║ App\Filament\Resources\Materials\Pages\CreateMaterial
  GET|HEAD   admin/materials/{record} .......................................................................... filament.admin.resources.materials.view ΓÇ║ App\Filament\Resources\Materials\Pages\ViewMaterial
  GET|HEAD   admin/materials/{record}/edit ..................................................................... filament.admin.resources.materials.edit ΓÇ║ App\Filament\Resources\Materials\Pages\EditMaterial
  GET|HEAD   admin/mentor-payouts ............................................................... filament.admin.resources.mentor-payouts.index ΓÇ║ App\Filament\Resources\MentorPayouts\Pages\ListMentorPayouts
  GET|HEAD   admin/mentor-payouts/{record} ........................................................ filament.admin.resources.mentor-payouts.view ΓÇ║ App\Filament\Resources\MentorPayouts\Pages\ViewMentorPayout
  GET|HEAD   admin/mentor-profiles ........................................................... filament.admin.resources.mentor-profiles.index ΓÇ║ App\Filament\Resources\MentorProfiles\Pages\ListMentorProfiles
  GET|HEAD   admin/mentor-profiles/{record} .................................................... filament.admin.resources.mentor-profiles.view ΓÇ║ App\Filament\Resources\MentorProfiles\Pages\ViewMentorProfile
  GET|HEAD   admin/notification-templates ............................... filament.admin.resources.notification-templates.index ΓÇ║ App\Filament\Resources\NotificationTemplates\Pages\ListNotificationTemplates
  GET|HEAD   admin/notification-templates/create ...................... filament.admin.resources.notification-templates.create ΓÇ║ App\Filament\Resources\NotificationTemplates\Pages\CreateNotificationTemplate
  GET|HEAD   admin/notification-templates/{record}/edit ................... filament.admin.resources.notification-templates.edit ΓÇ║ App\Filament\Resources\NotificationTemplates\Pages\EditNotificationTemplate
  GET|HEAD   admin/orders ............................................................................................. filament.admin.resources.orders.index ΓÇ║ App\Filament\Resources\Orders\Pages\ListOrders
  GET|HEAD   admin/orders/{record} ...................................................................................... filament.admin.resources.orders.view ΓÇ║ App\Filament\Resources\Orders\Pages\ViewOrder
  GET|HEAD   admin/packages ..................................................................................... filament.admin.resources.packages.index ΓÇ║ App\Filament\Resources\Packages\Pages\ListPackages
  GET|HEAD   admin/packages/create ............................................................................ filament.admin.resources.packages.create ΓÇ║ App\Filament\Resources\Packages\Pages\CreatePackage
  GET|HEAD   admin/packages/{record}/edit ......................................................................... filament.admin.resources.packages.edit ΓÇ║ App\Filament\Resources\Packages\Pages\EditPackage
  GET|HEAD   admin/posts ................................................................................................. filament.admin.resources.posts.index ΓÇ║ App\Filament\Resources\Posts\Pages\ListPosts
  GET|HEAD   admin/posts/create ........................................................................................ filament.admin.resources.posts.create ΓÇ║ App\Filament\Resources\Posts\Pages\CreatePost
  GET|HEAD   admin/posts/{record}/edit ..................................................................................... filament.admin.resources.posts.edit ΓÇ║ App\Filament\Resources\Posts\Pages\EditPost
  GET|HEAD   admin/settings ..................................................................................... filament.admin.resources.settings.index ΓÇ║ App\Filament\Resources\Settings\Pages\ListSettings
  GET|HEAD   admin/settings/create ............................................................................ filament.admin.resources.settings.create ΓÇ║ App\Filament\Resources\Settings\Pages\CreateSetting
  GET|HEAD   admin/settings/{record}/edit ......................................................................... filament.admin.resources.settings.edit ΓÇ║ App\Filament\Resources\Settings\Pages\EditSetting
  GET|HEAD   admin/site-pages ............................................................................... filament.admin.resources.site-pages.index ΓÇ║ App\Filament\Resources\SitePages\Pages\ListSitePages
  GET|HEAD   admin/site-pages/create ...................................................................... filament.admin.resources.site-pages.create ΓÇ║ App\Filament\Resources\SitePages\Pages\CreateSitePage
  GET|HEAD   admin/site-pages/{record}/edit ................................................................... filament.admin.resources.site-pages.edit ΓÇ║ App\Filament\Resources\SitePages\Pages\EditSitePage
  GET|HEAD   admin/student-reports ........................................................... filament.admin.resources.student-reports.index ΓÇ║ App\Filament\Resources\StudentReports\Pages\ListStudentReports
  GET|HEAD   admin/student-reports/{record} .................................................... filament.admin.resources.student-reports.view ΓÇ║ App\Filament\Resources\StudentReports\Pages\ViewStudentReport
  GET|HEAD   admin/users ................................................................................................. filament.admin.resources.users.index ΓÇ║ App\Filament\Resources\Users\Pages\ListUsers
  GET|HEAD   admin/users/{record} .......................................................................................... filament.admin.resources.users.view ΓÇ║ App\Filament\Resources\Users\Pages\ViewUser
  GET|HEAD   afiliator .................................................................................................................................................. affiliate.portal ΓÇ║ routes/web.php:53
  GET|HEAD   auth/google/callback .................................................................................................................. auth.google.callback ΓÇ║ Auth\GoogleAuthController@callback
  GET|HEAD   auth/google/redirect .................................................................................................................. auth.google.redirect ΓÇ║ Auth\GoogleAuthController@redirect
  GET|HEAD   dashboard ......................................................................................................................................................... dashboard ΓÇ║ routes/web.php:92
  GET|HEAD   mentor/{mentorProfile}/dokumen/{type} ..................................................................................................... mentor.documents.show ΓÇ║ MentorDocumentController@show
  GET|HEAD   pencairan/afiliator/{commission}/bukti .................................................................................. payouts.affiliate.proof.show ΓÇ║ PayoutProofController@showAffiliateProof
  GET|HEAD   pencairan/mentor/{payout}/bukti ............................................................................................... payouts.mentor.proof.show ΓÇ║ PayoutProofController@showMentorProof
  GET|HEAD   rapor/verifikasi/{token} ................................................................................................................... reports.verify ΓÇ║ ReportVerificationController@verify
  GET|HEAD   sesi/{classSession}/bukti-tidak-hadir ........................................................................................... sessions.no-show-photo.show ΓÇ║ SessionNoShowPhotoController@show
  ANY        settings ................................................................................................................................................ Illuminate\Routing ΓÇ║ RedirectController
  GET|HEAD   siswa/materi/{material}/unduh ...................................................................................................... student.materials.download ΓÇ║ MaterialFileController@download
  GET|HEAD   siswa/rapor/{report}/qr ............................................................................................................ student.reports.qr ΓÇ║ ReportVerificationController@downloadQr
  GET|HEAD   sitemap.xml ......................................................................................................................................................... sitemap ΓÇ║ SitemapController
  GET|HEAD   tagihan/bukti/{proof} .......................................................................................................................... payment.proof.show ΓÇ║ PaymentProofController@show
  POST       webhooks/xendit .............................................................................................................................. webhooks.xendit ΓÇ║ Webhooks\XenditWebhookController

                                                                                                                                                                                           Showing [70] routes


## git grep refs
tests/Feature/DashboardTest.php:25:        $response->assertRedirect(route('student.dashboard'));
tests/Feature/FinancePayoutTest.php:154:        ->assertRedirect(route('student.affiliate'));
tests/Feature/MentorPortalTest.php:128:        'mentor.dashboard',
tests/Feature/MentorPortalTest.php:135:    foreach ([...$workRoutes, 'mentor.profile'] as $routeName) {
tests/Feature/MentorPortalTest.php:142:    $this->actingAs($student)->get(route('mentor.profile'))->assertOk();
tests/Feature/MentorPortalTest.php:144:        $this->actingAs($student)->get(route($routeName))->assertRedirect(route('mentor.profile'));
tests/Feature/MentorPortalTest.php:150:    foreach ([...$workRoutes, 'mentor.profile'] as $routeName) {
tests/Feature/MentorPortalTest.php:160:        ->test('pages::mentor.profile')
tests/Feature/MentorPortalTest.php:169:        ->test('pages::mentor.profile')
tests/Feature/MentorPortalTest.php:207:        ->test('pages::mentor.profile')

