# Audit Layout Settings & Akses Role

## Struktur Layout & Settings
resources\views\layouts\app.blade.php
resources\views\layouts\auth.blade.php
resources\views\layouts\public.blade.php
resources\views\layouts\app\header.blade.php
resources\views\layouts\app\sidebar.blade.php
resources\views\layouts\auth\card.blade.php
resources\views\layouts\auth\simple.blade.php
resources\views\layouts\auth\split.blade.php
resources\views\pages\settings\layout.blade.php
resources\views\pages\settings\⚡appearance.blade.php
resources\views\pages\settings\⚡delete-user-form.blade.php
resources\views\pages\settings\⚡delete-user-modal.blade.php
resources\views\pages\settings\⚡profile.blade.php
resources\views\pages\settings\⚡security.blade.php
resources\views\pages\settings\⚡two-factor-setup-modal.blade.php
resources\views\pages\settings\two-factor\⚡recovery-codes.blade.php
--- folder pages ---
resources\views\pages\affiliate
resources\views\pages\auth
resources\views\pages\blog
resources\views\pages\booking
resources\views\pages\branches
resources\views\pages\faq
resources\views\pages\mentor
resources\views\pages\page
resources\views\pages\payment
resources\views\pages\settings
resources\views\pages\student

## routes\settings.php
php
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


## routes\web.php
php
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
    ->middleware(['auth', 'portal.web', 'portal.student'])
    ->name('affiliate.portal');

Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->name('webhooks.xendit');

Route::middleware(['auth', 'portal.web', 'portal.student'])->prefix('siswa')->group(function () {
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
        ->withoutMiddleware('portal.student')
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


## resources\views\layouts\app.blade.php
blade
<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>


## resources\views\layouts\app\sidebar.blade.php
blade
@php
    $user = auth()->user();
    $isBlocked = $user !== null && $user->isBlocked();
    $isAdmin = $user !== null && ! $isBlocked && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $showWebPortal = $user !== null && ! $isBlocked && ! $isAdmin;
    $isMentor = $showWebPortal && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-muted-border bg-white shadow-xs">
            <flux:sidebar.header>
                @if ($isAdmin)
                    <x-app-logo :sidebar="true" href="{{ url('/admin') }}" />
                @else
                    <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                @endif
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @if ($showWebPortal)
                    <flux:sidebar.group :heading="__('Utama')" class="grid">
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


## resources\views\layouts\app\header.blade.php
blade
@php
    $user = auth()->user();
    $isBlocked = $user !== null && $user->isBlocked();
    $isAdmin = $user !== null && ! $isBlocked && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $showWebPortal = $user !== null && ! $isBlocked && ! $isAdmin;
    $isMentor = $showWebPortal && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <flux:header container class="border-b border-muted-border bg-white/95 backdrop-blur-md">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            @if ($isAdmin)
                <x-app-logo href="{{ url('/admin') }}" />
            @else
                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
            @endif

            <flux:navbar class="-mb-px max-lg:hidden">
                @if ($showWebPortal)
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
                @if ($isAdmin)
                    <x-app-logo :sidebar="true" href="{{ url('/admin') }}" />
                @else
                    <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                @endif
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Utama')">
                    @if ($showWebPortal)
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


## resources\views\layouts\public.blade.php
blade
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
    $isMentorRole = $showWebPortalLinks && $authUser->hasRole('mentor');
    $isAffiliateOnly = $showWebPortalLinks
        && ! $isMentorRole
        && $authUser->hasRole('afiliator')
        && ! $authUser->hasRole('siswa')
        && ! $authUser->studentOrders()->exists();
    $isStudentRole = $showWebPortalLinks && ! $isMentorRole && ! $isAffiliateOnly;
    $hasMentorApplication = $isStudentRole && $authUser->mentorProfile()->exists();

    $userRoleLabel = match (true) {
        $authUser === null => '',
        $isBlockedUser => 'Akun Diblokir',
        $showAdminLink && $authUser->hasRole('pemilik') => 'Admin Pusat',
        $showAdminLink && $authUser->hasRole('staf_jaga') => 'Staf Jaga',
        $showAdminLink && $authUser->hasRole('staf_konten') => 'Staf Konten',
        $isMentorRole => 'Mentor',
        $isAffiliateOnly => 'Afiliator',
        default => 'Siswa',
    };

    $userRoleBadgeClasses = match (true) {
        $isBlockedUser => 'bg-rose-100 text-rose-700',
        $showAdminLink => 'bg-deep-violet text-white',
        $isMentorRole => 'bg-aqila-purple/15 text-deep-violet',
        $isAffiliateOnly => 'bg-amber-100 text-amber-800',
        default => 'bg-light-mint text-[#2f6e1f]',
    };

    $userRoleBadgeMobileClasses = match (true) {
        $isBlockedUser => 'bg-rose-200 text-rose-900',
        $showAdminLink => 'bg-white text-deep-violet',
        $isMentorRole => 'bg-soft-lavender text-deep-violet',
        $isAffiliateOnly => 'bg-amber-300 text-ink-slate',
        default => 'bg-light-mint text-ink-slate',
    };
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
                        $isPortalActive = request()->routeIs('student.*', 'mentor.*', 'dashboard', 'profile.edit', 'security.edit');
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
                            <div class="relative ml-1" @click.outside="if (openMenu === 'profile') openMenu = null">
                                <button
                                    type="button"
                                    @click="openMenu = openMenu === 'profile' ? null : 'profile'"
                                    :aria-expanded="(openMenu === 'profile').toString()"
                                    aria-haspopup="menu"
                                    aria-label="{{ __('Menu profil akun') }}"
                                    title="{{ $authUser->name }}"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border p-0.5 pr-2 transition duration-200 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-light-mint {{ $isPortalActive ? 'border-light-mint/70 bg-white/20 text-white' : 'border-white/25 bg-white/10 text-white/90 hover:bg-white/20 hover:text-white' }}"
                                >
                                    <span class="flex size-8 items-center justify-center rounded-full bg-white text-xs font-extrabold text-deep-violet shadow-xs">
                                        {{ $authUser->initials() }}
                                    </span>
                                    <svg
                                        class="size-3.5 transition-transform duration-200"
                                        :class="openMenu === 'profile' ? 'rotate-180' : ''"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                    </svg>
                                </button>

                                <div
                                    x-show="openMenu === 'profile'"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                    role="menu"
                                    class="absolute right-0 top-full z-50 mt-2.5 w-64 origin-top-right rounded-2xl border border-muted-border bg-white p-2 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"
                                >
                                    <div class="mb-1.5 flex items-center gap-3 rounded-xl bg-soft-lavender/65 p-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-deep-violet text-sm font-extrabold text-white shadow-xs">
                                            {{ $authUser->initials() }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-ink-slate">{{ $authUser->name }}</p>
                                            <p class="truncate text-xs text-ink-slate/65">{{ $authUser->email }}</p>
                                            <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $userRoleBadgeClasses }}">
                                                {{ $userRoleLabel }}
                                            </span>
                                        </div>
                                    </div>

                                    @if ($isMentorRole)
                                        <a
                                            href="{{ route('mentor.dashboard') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('mentor.dashboard')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('mentor.dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                            </svg>
                                            {{ __('Portal Mentor') }}
                                        </a>
                                        <a
                                            href="{{ route('mentor.sessions') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('mentor.sessions')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('mentor.sessions') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                            </svg>
                                            {{ __('Jadwal & Sesi') }}
                                        </a>
                                        <a
                                            href="{{ route('mentor.profile') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('mentor.profile')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('mentor.profile') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                                            </svg>
                                            {{ __('Profil & Dokumen') }}
                                        </a>
                                    @elseif ($isAffiliateOnly)
                                        <a
                                            href="{{ route('student.affiliate') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('student.affiliate')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('student.affiliate') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                                            </svg>
                                            {{ __('Portal Afiliator') }}
                                        </a>
                                    @elseif ($isStudentRole)
                                        <a
                                            href="{{ route('student.dashboard') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('student.dashboard')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('student.dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                            </svg>
                                            {{ __('Area Siswa') }}
                                        </a>
                                        <a
                                            href="{{ route('student.sessions') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('student.sessions')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('student.sessions') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                            </svg>
                                            {{ __('Jadwal Belajar') }}
                                        </a>
                                        <a
                                            href="{{ route('student.invoices') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('student.invoices')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('student.invoices') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            {{ __('Tagihan Saya') }}
                                        </a>
                                        @if ($hasMentorApplication)
                                            <a
                                                href="{{ route('mentor.profile') }}"
                                                role="menuitem"
                                                @click="openMenu = null"
                                                @if (request()->routeIs('mentor.profile')) aria-current="page" @endif
                                                class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('mentor.profile') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                                wire:navigate
                                            >
                                                <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                                {{ __('Status Pengajuan Mentor') }}
                                            </a>
                                        @endif
                                    @elseif ($showAdminLink)
                                        <a
                                            href="{{ url('/admin') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                            </svg>
                                            {{ __('Panel Admin') }}
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('dashboard') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('dashboard')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                            </svg>
                                            {{ __('Status Akun') }}
                                        </a>
                                    @endif

                                    @if ($showWebPortalLinks)
                                        <div class="my-1.5 border-t border-muted-border/70"></div>
                                        <a
                                            href="{{ route('profile.edit') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('profile.edit')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('profile.edit') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                            {{ __('Pengaturan Akun') }}
                                        </a>
                                        <a
                                            href="{{ route('security.edit') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('security.edit')) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('security.edit') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                            </svg>
                                            {{ __('Keamanan Akun') }}
                                        </a>
                                    @endif

                                    <div class="my-1.5 border-t border-muted-border/70"></div>
                                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                                        @csrf
                                        <button
                                            type="submit"
                                            role="menuitem"
                                            class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-600 transition duration-150 hover:bg-rose-50 hover:text-rose-700"
                                        >
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                            </svg>
                                            {{ __('Keluar') }}
                                        </button>
                                    </form>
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
                            <div class="mt-2 border-t border-white/15 pt-3">
                                <div class="mb-2 flex items-center gap-3 rounded-xl bg-white/10 p-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-deep-violet">
                                        {{ $authUser->initials() }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold text-white">{{ $authUser->name }}</p>
                                        <p class="truncate text-xs text-white/75">{{ $authUser->email }}</p>
                                        <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $userRoleBadgeMobileClasses }}">
                                            {{ $userRoleLabel }}
                                        </span>
                                    </div>
                                </div>

                                @if ($isMentorRole)
                                    <a href="{{ route('mentor.dashboard') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Portal Mentor') }}
                                    </a>
                                    <a href="{{ route('mentor.sessions') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Jadwal & Sesi') }}
                                    </a>
                                    <a href="{{ route('mentor.profile') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Profil & Dokumen') }}
                                    </a>
                                @elseif ($isAffiliateOnly)
                                    <a href="{{ route('student.affiliate') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Portal Afiliator') }}
                                    </a>
                                @elseif ($isStudentRole)
                                    <a href="{{ route('student.dashboard') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Area Siswa') }}
                                    </a>
                                    <a href="{{ route('student.sessions') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Jadwal Belajar') }}
                                    </a>
                                    <a href="{{ route('student.invoices') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Tagihan Saya') }}
                                    </a>
                                    @if ($hasMentorApplication)
                                        <a href="{{ route('mentor.profile') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                            {{ __('Status Pengajuan Mentor') }}
                                        </a>
                                    @endif
                                @elseif ($showAdminLink)
                                    <a href="{{ url('/admin') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10">
                                        {{ __('Panel Admin') }}
                                    </a>
                                @else
                                    <a href="{{ route('dashboard') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Status Akun') }}
                                    </a>
                                @endif

                                @if ($showWebPortalLinks)
                                    <div class="my-1.5 border-t border-white/15"></div>
                                    <a href="{{ route('profile.edit') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Pengaturan Akun') }}
                                    </a>
                                    <a href="{{ route('security.edit') }}" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                        {{ __('Keamanan Akun') }}
                                    </a>
                                @endif

                                <div class="my-1.5 border-t border-white/15"></div>
                                <form method="POST" action="{{ route('logout') }}" class="w-full">
                                    @csrf
                                    <button type="submit" class="w-full cursor-pointer rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-200 transition hover:bg-rose-500/20 hover:text-white">
                                        {{ __('Keluar') }}
                                    </button>
                                </form>
                            </div>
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


## app\Providers\Filament\AdminPanelProvider.php
php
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


## tests\Feature\NotificationTemplateAndConfigTest.php
php
<?php

use App\Mail\TemplateNotificationMail;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Services\NotificationTemplateService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('uses Asia/Jakarta as default application timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

it('renders active notification templates with single and double brace placeholders', function () {
    NotificationTemplate::query()->create([
        'code' => 'invoice_paid_wa',
        'channel' => 'whatsapp',
        'body' => 'Halo {nama}, tagihan {{ invoice_number }} sebesar {nominal} sudah lunas ({tidak_ada}).',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => 'inactive_tpl',
        'channel' => 'whatsapp',
        'body' => 'Tidak boleh tampil.',
        'is_active' => false,
    ]);

    $service = app(NotificationTemplateService::class);

    $rendered = $service->render('invoice_paid_wa', [
        'nama' => 'Siti',
        'invoice_number' => 'INV-2026-001',
        'nominal' => 'Rp 450.000',
    ]);

    expect($rendered)->not->toBeNull()
        ->and($rendered['channel'])->toBe('whatsapp')
        ->and($rendered['body'])->toBe('Halo Siti, tagihan INV-2026-001 sebesar Rp 450.000 sudah lunas ({tidak_ada}).')
        ->and($service->render('inactive_tpl'))->toBeNull()
        ->and($service->render('missing_tpl'))->toBeNull();
});

it('builds normalized WhatsApp URLs only for valid Indonesian numbers and active whatsapp templates', function () {
    NotificationTemplate::query()->create([
        'code' => 'reminder_wa',
        'channel' => 'whatsapp',
        'body' => 'Jadwal les {nama} jam 16:00 WIB.',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => 'reminder_email',
        'channel' => 'email',
        'subject' => 'Pengingat Jadwal',
        'body' => 'Isi email.',
        'is_active' => true,
    ]);

    $service = app(NotificationTemplateService::class);

    $urlFromLocal = $service->buildWhatsAppUrl('0812-3456-7890', 'reminder_wa', ['nama' => 'Budi']);
    $urlFromPlus = $service->buildWhatsAppUrl('+62 812 3456 7890', 'reminder_wa', ['nama' => 'Budi']);

    expect($urlFromLocal)->toBe('https://wa.me/6281234567890?text='.rawurlencode('Jadwal les Budi jam 16:00 WIB.'))
        ->and($urlFromPlus)->toBe($urlFromLocal)
        ->and($service->buildWhatsAppUrl('12345', 'reminder_wa', ['nama' => 'Budi']))->toBeNull()
        ->and($service->buildWhatsAppUrl('081234567890', 'reminder_email'))->toBeNull();
});

it('sends plain-text template emails via Mailable and guards invalid recipients or wrong channels', function () {
    Mail::fake();

    NotificationTemplate::query()->create([
        'code' => 'invoice_created_email',
        'channel' => 'email',
        'subject' => 'Tagihan {invoice_number} Dibuat',
        'body' => 'Halo {nama}, mohon selesaikan tagihan {invoice_number}.',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => 'wa_only',
        'channel' => 'whatsapp',
        'body' => 'Pesan WA.',
        'is_active' => true,
    ]);

    $service = app(NotificationTemplateService::class);

    expect($service->sendEmail('invoice_created_email', 'budi@example.com', [
        'nama' => 'Budi',
        'invoice_number' => 'INV-99',
    ]))->toBeTrue();

    Mail::assertQueued(TemplateNotificationMail::class, function (TemplateNotificationMail $mail): bool {
        return $mail->hasTo('budi@example.com')
            && $mail->mailSubject === 'Tagihan INV-99 Dibuat'
            && $mail->bodyText === 'Halo Budi, mohon selesaikan tagihan INV-99.';
    });

    expect($service->sendEmail('wa_only', 'budi@example.com'))->toBeFalse()
        ->and($service->sendEmail('invoice_created_email', 'bukan-email'))->toBeFalse()
        ->and($service->sendEmail('tidak_ada', 'budi@example.com'))->toBeFalse();

    Mail::assertQueuedCount(1);
});

it('renders app header layout without starter kit links and respects user roles', function () {
    $student = User::factory()->create(['name' => 'Rani Siswa']);
    $student->assignRole('siswa');

    $this->actingAs($student);
    $studentHtml = Blade::render('<x-layouts::app.header><main>Konten</main></x-layouts::app.header>');

    expect($studentHtml)
        ->toContain('Area Siswa')
        ->not->toContain('Portal Mentor')
        ->not->toContain('Panel Admin')
        ->not->toContain('livewire-starter-kit')
        ->not->toContain('laravel.com/docs/starter-kits');

    $admin = User::factory()->create(['name' => 'Owner']);
    $admin->assignRole('pemilik');

    $this->actingAs($admin);
    $adminHtml = Blade::render('<x-layouts::app.header><main>Konten</main></x-layouts::app.header>');

    expect($adminHtml)->toContain('Panel Admin');
});

it('implements ShouldQueue on TemplateNotificationMail and stores a database queue job', function () {
    expect(new TemplateNotificationMail('Subjek', 'Isi'))->toBeInstanceOf(ShouldQueue::class);

    config()->set('queue.default', 'database');

    NotificationTemplate::query()->create([
        'code' => 'queue_check_email',
        'channel' => 'email',
        'subject' => 'Cek Antrean',
        'body' => 'Isi pesan antrean.',
        'is_active' => true,
    ]);

    $queued = app(NotificationTemplateService::class)->sendEmail('queue_check_email', 'antrean@example.com');

    expect($queued)->toBeTrue()
        ->and(DB::table('jobs')->count())->toBe(1);
});


## tests\Feature\Settings\ProfileUpdateTest.php
php
<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($user = User::factory()->create());

        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $user->refresh();

        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_is_stored_in_lowercase_so_the_user_can_still_log_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'Test@Example.com')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertEquals('test@example.com', $user->refresh()->email);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'Test@Example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_be_unique_regardless_of_case(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'Taken@Example.com')
            ->call('updateProfileInformation')
            ->assertHasErrors(['email']);
    }

    public function test_email_verification_status_is_unchanged_when_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser');

        $response
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertFalse(auth()->check());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $response->assertHasErrors(['password']);

        $this->assertNotNull($user->fresh());
    }
}


## resources\views\pages\settings\layout.blade.php
blade
<div class="flex flex-col gap-6 md:flex-row md:items-start">
    <nav
        aria-label="{{ __('Settings') }}"
        class="w-full shrink-0 rounded-2xl border border-muted-border bg-white p-2.5 shadow-2xs md:w-[232px]"
    >
        <div class="flex flex-col gap-1">
            <a
                href="{{ route('profile.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('profile.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('profile.edit'),
                ])
            >
                {{ __('Profile') }}
            </a>
            <a
                href="{{ route('security.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('security.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('security.edit'),
                ])
            >
                {{ __('Security') }}
            </a>
        </div>
    </nav>

    <div class="min-w-0 flex-1 overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white shadow-2xs">
        <div class="p-6 sm:p-7">
            <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $heading ?? '' }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">{{ $subheading ?? '' }}</p>

            <div class="mt-6 w-full max-w-xl border-t border-muted-border/80 pt-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>


## resources\views\pages\settings\⚡appearance.blade.php
blade
<?php

use Livewire\Component;

new class extends Component {
    public function render()
    {
        return $this->view()->title(__('Appearance settings'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Tampilan')" :subheading="__('Informasi tema antarmuka akun Anda')">
        <div class="rounded-xl border border-muted-border bg-[#faf8fc] p-4">
            <p class="text-sm font-semibold text-ink-slate">{{ __('Mode terang aktif') }}</p>
            <p class="mt-1 text-xs leading-relaxed text-ink-slate/70">
                {{ __('Seluruh halaman Aqila Persada memakai tampilan terang resmi agar konsisten di semua perangkat.') }}
            </p>
        </div>
    </x-pages::settings.layout>
</section>


## resources\views\pages\settings\⚡delete-user-form.blade.php
blade
<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-10 border-t border-muted-border pt-8">
    <div class="space-y-4 rounded-2xl border border-rose-200 bg-rose-50/60 p-5">
        <div class="space-y-1">
            <h3 class="text-base font-extrabold tracking-tight text-rose-950">{{ __('Delete account') }}</h3>
            <p class="text-sm leading-relaxed text-rose-900/80">{{ __('Delete your account and all of its resources') }}</p>
        </div>

        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button variant="danger" class="min-h-10 cursor-pointer" data-test="delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </flux:modal.trigger>
    </div>

    <livewire:pages::settings.delete-user-modal />
</section>


## resources\views\pages\settings\⚡delete-user-modal.blade.php
blade
<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div class="space-y-2">
            <h3 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Are you sure you want to delete your account?') }}</h3>

            <p class="text-sm leading-relaxed text-ink-slate/75">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>
        </div>

        <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

        <div class="flex justify-end gap-2 border-t border-muted-border pt-4">
            <flux:modal.close>
                <flux:button variant="filled" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" class="cursor-pointer" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>


## resources\views\pages\settings\⚡profile.blade.php
blade
<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }

    public function render()
    {
        return $this->view()->title(__('Profile settings'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="w-full space-y-5">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div class="space-y-3">
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <p>
                            {{ __('Your email address is unverified.') }}

                            <button
                                type="button"
                                class="cursor-pointer font-bold text-deep-violet underline decoration-aqila-purple/50 underline-offset-2 transition hover:text-aqila-purple"
                                wire:click.prevent="resendVerificationNotification"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-3 rounded-xl border border-persada-green/35 bg-light-mint/75 px-4 py-2.5 text-sm font-semibold text-[#2f6e1f]">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4 pt-1">
                <flux:button variant="primary" type="submit" class="min-h-11 cursor-pointer px-6" data-test="update-profile-button">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>


## resources\views\pages\settings\⚡security.blade.php
blade
<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Component;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

new class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    #[Locked]
    public bool $canManagePasskeys;

    #[Locked]
    public array $passkeys = [];

    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $this->canManagePasskeys = Features::canManagePasskeys();

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }

    /**
     * Load the user's passkeys.
     */
    public function loadPasskeys(): void
    {
        $this->passkeys = auth()->user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Show the delete confirmation modal.
     */
    public function confirmDelete(int $passkeyId): void
    {
        $passkey = auth()->user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->showDeleteModal = true;
    }

    /**
     * Delete the passkey.
     */
    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        if (! $this->deletingPasskeyId) {
            return;
        }

        $passkey = auth()->user()->passkeys()->findOrFail($this->deletingPasskeyId);

        $deletePasskey(auth()->user(), $passkey);

        $this->closeDeleteModal();
        $this->loadPasskeys();
    }

    /**
     * Close the delete confirmation modal.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
    }

    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }

    public function render()
    {
        return $this->view()->title(__('Security settings'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Update password')" :subheading="__('Ensure your account is using a long, random password to stay secure')">
        <form method="POST" wire:submit="updatePassword" class="space-y-5">
            <flux:input
                wire:model="current_password"
                :label="__('Current password')"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />
            <flux:input
                wire:model="password"
                :label="__('New password')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
            <flux:input
                wire:model="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center gap-4 pt-1">
                <flux:button variant="primary" type="submit" class="min-h-11 cursor-pointer px-6" data-test="update-password-button">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>

        @if ($canManageTwoFactor)
            <section class="mt-10 border-t border-muted-border pt-8">
                <h3 class="text-base font-extrabold tracking-tight text-ink-slate">{{ __('Two-factor authentication') }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">{{ __('Manage your two-factor authentication settings') }}</p>

                <div class="mt-4 flex w-full flex-col space-y-5 rounded-2xl border border-muted-border bg-lavender-gray/55 p-5 text-sm" wire:cloak>
                    @if ($twoFactorEnabled)
                        <div class="space-y-4">
                            <p class="leading-relaxed text-ink-slate/85">
                                {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                            </p>

                            <div class="flex justify-start">
                                <flux:button
                                    variant="danger"
                                    class="min-h-10 cursor-pointer"
                                    wire:click="disable"
                                >
                                    {{ __('Disable 2FA') }}
                                </flux:button>
                            </div>

                            <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />
                        </div>
                    @else
                        <div class="space-y-4">
                            <p class="leading-relaxed text-ink-slate/75">
                                {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                            </p>

                            <flux:modal.trigger name="two-factor-setup-modal">
                                <flux:button
                                    variant="primary"
                                    class="min-h-10 cursor-pointer"
                                    wire:click="$dispatch('start-two-factor-setup')"
                                >
                                    {{ __('Enable 2FA') }}
                                </flux:button>
                            </flux:modal.trigger>

                            <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($canManagePasskeys)
            <section class="mt-10 border-t border-muted-border pt-8">
                <h3 class="text-base font-extrabold tracking-tight text-ink-slate">{{ __('Passkeys') }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">{{ __('Manage your passkeys for passwordless sign-in') }}</p>

                <div class="mt-5 flex w-full flex-col space-y-5 text-sm" wire:cloak>
                    <div class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                        @forelse ($passkeys as $passkey)
                            <div
                                wire:key="passkey-{{ $passkey['id'] }}"
                                @class([
                                    'flex items-center justify-between gap-4 p-4 transition hover:bg-lavender-gray/40',
                                    'border-b border-muted-border/80' => ! $loop->last,
                                ])
                            >
                                <div class="flex items-center gap-4">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-soft-lavender">
                                        <flux:icon.key class="size-5 text-deep-violet" />
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-bold tracking-tight text-ink-slate">{{ $passkey['name'] }}</p>
                                            @if ($passkey['authenticator'])
                                                <flux:badge size="sm">{{ $passkey['authenticator'] }}</flux:badge>
                                            @endif
                                        </div>
                                        <p class="text-xs text-ink-slate/65">
                                            {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                            @if ($passkey['last_used_at_diff'])
                                                <span class="mx-1 text-ink-slate/35">/</span>
                                                {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    icon="trash"
                                    icon:variant="outline"
                                    wire:click="confirmDelete({{ $passkey['id'] }})"
                                    class="cursor-pointer text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                />
                            </div>
                        @empty
                            <div class="p-8 text-center">
                                <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-soft-lavender/70">
                                    <flux:icon.key class="size-7 text-deep-violet" />
                                </div>
                                <p class="font-bold text-ink-slate">{{ __('No passkeys yet') }}</p>
                                <p class="mt-1 text-sm text-ink-slate/70">{{ __('Add a passkey to sign in without a password') }}</p>
                            </div>
                        @endforelse
                    </div>

                    <x-passkey-registration />
                </div>
            </section>
        @endif
    </x-pages::settings.layout>

    <flux:modal
        name="delete-passkey-modal"
        class="max-w-md md:min-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <div class="space-y-6">
            <div class="space-y-2">
                <h3 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Remove passkey') }}</h3>
                <p class="text-sm leading-relaxed text-ink-slate/75">
                    {{ __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]) }}
                </p>
            </div>

            <div class="flex justify-end gap-3 border-t border-muted-border pt-4">
                <flux:button
                    variant="outline"
                    class="cursor-pointer"
                    wire:click="closeDeleteModal"
                >
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button
                    variant="danger"
                    class="cursor-pointer"
                    wire:click="deletePasskey"
                >
                    {{ __('Remove passkey') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>


## resources\views\pages\settings\⚡two-factor-setup-modal.blade.php
blade
<?php

use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public bool $requiresConfirmation;

    #[Locked]
    public string $qrCodeSvg = '';

    #[Locked]
    public string $manualSetupKey = '';

    public bool $showVerificationStep = false;

    public bool $setupComplete = false;

    #[Validate('required|string|size:6', onUpdate: false)]
    public string $code = '';

    /**
     * Mount the component.
     */
    public function mount(bool $requiresConfirmation): void
    {
        $this->requiresConfirmation = $requiresConfirmation;
    }

    #[On('start-two-factor-setup')]
    public function startTwoFactorSetup(): void
    {
        if (auth()->user()->hasEnabledTwoFactorAuthentication()) {
            $this->dispatch('two-factor-enabled');

            return;
        }

        $enableTwoFactorAuthentication = app(EnableTwoFactorAuthentication::class);
        $enableTwoFactorAuthentication(auth()->user());

        $this->loadSetupData();
    }

    /**
     * Load the two-factor authentication setup data for the user.
     */
    private function loadSetupData(): void
    {
        $user = auth()->user()?->fresh();

        try {
            if (! $user || ! $user->two_factor_secret) {
                throw new Exception('Two-factor setup secret is not available.');
            }

            $this->qrCodeSvg = $user->twoFactorQrCodeSvg();
            $this->manualSetupKey = decrypt($user->two_factor_secret);
        } catch (Exception) {
            $this->addError('setupData', 'Failed to fetch setup data.');

            $this->reset('qrCodeSvg', 'manualSetupKey');
        }
    }

    /**
     * Show the two-factor verification step if necessary.
     */
    public function showVerificationIfNecessary(): void
    {
        if ($this->requiresConfirmation) {
            $this->showVerificationStep = true;

            $this->resetErrorBag();

            return;
        }

        $this->closeModal();
        $this->dispatch('two-factor-enabled');
    }

    /**
     * Confirm two-factor authentication for the user.
     */
    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication): void
    {
        $this->validate();

        $confirmTwoFactorAuthentication(auth()->user(), $this->code);

        $this->setupComplete = true;

        $this->closeModal();

        $this->dispatch('two-factor-enabled');
    }

    /**
     * Reset two-factor verification state.
     */
    public function resetVerification(): void
    {
        $this->reset('code', 'showVerificationStep');

        $this->resetErrorBag();
    }

    /**
     * Close the two-factor authentication modal.
     */
    public function closeModal(): void
    {
        $this->reset(
            'code',
            'manualSetupKey',
            'qrCodeSvg',
            'showVerificationStep',
            'setupComplete',
        );

        $this->resetErrorBag();
    }

    /**
     * Get the current modal configuration state.
     */
    #[Computed]
    public function modalConfig(): array
    {
        if ($this->setupComplete) {
            return [
                'title' => __('Two-factor authentication enabled'),
                'description' => __('Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.'),
                'buttonText' => __('Close'),
            ];
        }

        if ($this->showVerificationStep) {
            return [
                'title' => __('Verify authentication code'),
                'description' => __('Enter the 6-digit code from your authenticator app.'),
                'buttonText' => __('Continue'),
            ];
        }

        return [
            'title' => __('Enable two-factor authentication'),
            'description' => __('To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.'),
            'buttonText' => __('Continue'),
        ];
    }
}; ?>

<flux:modal
    name="two-factor-setup-modal"
    class="max-w-md md:min-w-md"
    @close="closeModal"
>
    <div class="space-y-6">
        <div class="flex flex-col items-center space-y-4">
            <div class="w-auto rounded-full border border-muted-border bg-white p-0.5 shadow-xs">
                <div class="relative overflow-hidden rounded-full border border-aqila-purple/25 bg-soft-lavender/60 p-2.5">
                    <div class="absolute inset-0 flex h-full w-full items-stretch justify-around divide-x divide-aqila-purple/20 opacity-60 [&>div]:flex-1">
                        @for ($i = 1; $i <= 5; $i++)
                            <div></div>
                        @endfor
                    </div>

                    <div class="absolute inset-0 flex h-full w-full flex-col items-stretch justify-around divide-y divide-aqila-purple/20 opacity-60 [&>div]:flex-1">
                        @for ($i = 1; $i <= 5; $i++)
                            <div></div>
                        @endfor
                    </div>

                    <flux:icon.qr-code class="relative z-20 text-deep-violet" />
                </div>
            </div>

            <div class="space-y-1.5 text-center">
                <h3 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $this->modalConfig['title'] }}</h3>
                <p class="text-sm leading-relaxed text-ink-slate/70">{{ $this->modalConfig['description'] }}</p>
            </div>
        </div>

        @if ($showVerificationStep)
            <div class="space-y-6">
                <div
                    class="flex flex-col items-center justify-center space-y-3"
                    x-data
                    x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                >
                    <flux:otp
                        name="code"
                        wire:model="code"
                        length="6"
                        label="OTP Code"
                        label:sr-only
                        class="mx-auto"
                    />
                </div>

                <div class="flex items-center gap-3">
                    <flux:button
                        variant="outline"
                        class="flex-1 cursor-pointer"
                        wire:click="resetVerification"
                    >
                        {{ __('Back') }}
                    </flux:button>

                    <flux:button
                        variant="primary"
                        class="flex-1 cursor-pointer"
                        wire:click="confirmTwoFactor"
                        x-bind:disabled="$wire.code.length < 6"
                    >
                        {{ __('Confirm') }}
                    </flux:button>
                </div>
            </div>
        @else
            @error('setupData')
                <flux:callout variant="danger" icon="x-circle" heading="{{ $message }}" />
            @enderror

            <div class="flex justify-center">
                <div class="relative aspect-square w-64 overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                    @empty($qrCodeSvg)
                        <div class="absolute inset-0 flex animate-pulse items-center justify-center bg-lavender-gray text-deep-violet">
                            <flux:icon.loading />
                        </div>
                    @else
                        <div class="flex h-full items-center justify-center p-4">
                            <div class="rounded-xl border border-muted-border/60 bg-white p-3">
                                {!! $qrCodeSvg !!}
                            </div>
                        </div>
                    @endempty
                </div>
            </div>

            <div>
                <flux:button
                    :disabled="$errors->has('setupData')"
                    variant="primary"
                    class="min-h-11 w-full cursor-pointer"
                    wire:click="showVerificationIfNecessary"
                >
                    {{ $this->modalConfig['buttonText'] }}
                </flux:button>
            </div>

            <div class="space-y-4">
                <div class="relative flex w-full items-center justify-center">
                    <div class="absolute inset-x-0 top-1/2 h-px bg-muted-border"></div>
                    <span class="relative bg-white px-2.5 text-xs font-semibold text-ink-slate/65">
                        {{ __('or, enter the code manually') }}
                    </span>
                </div>

                <div
                    class="flex items-center space-x-2"
                    x-data="{
                        copied: false,
                        async copy() {
                            try {
                                await navigator.clipboard.writeText('{{ $manualSetupKey }}');
                                this.copied = true;
                                setTimeout(() => this.copied = false, 1500);
                            } catch (e) {
                                console.warn('Could not copy to clipboard');
                            }
                        }
                    }"
                >
                    <div class="flex w-full items-stretch overflow-hidden rounded-xl border border-muted-border bg-lavender-gray/55">
                        @empty($manualSetupKey)
                            <div class="flex w-full items-center justify-center bg-lavender-gray p-3 text-deep-violet">
                                <flux:icon.loading variant="mini" />
                            </div>
                        @else
                            <input
                                type="text"
                                readonly
                                value="{{ $manualSetupKey }}"
                                class="w-full bg-transparent p-3 font-mono text-sm font-semibold text-ink-slate outline-none"
                            />

                            <button
                                type="button"
                                @click="copy()"
                                class="cursor-pointer border-l border-muted-border bg-white px-3 text-deep-violet transition hover:bg-soft-lavender/60"
                            >
                                <flux:icon.document-duplicate x-show="!copied" variant="outline"></flux:icon.document-duplicate>
                                <flux:icon.check
                                    x-show="copied"
                                    variant="solid"
                                    class="text-[#2f6e1f]"
                                ></flux:icon.check>
                            </button>
                        @endempty
                    </div>
                </div>
            </div>
        @endif
    </div>
</flux:modal>


## resources\views\pages\settings\two-factor\⚡recovery-codes.blade.php
blade
<?php

use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Load the recovery codes so the user can view them.
     */
    public function viewRecoveryCodes(): void
    {
        $this->loadRecoveryCodes();
    }

    /**
     * Generate new recovery codes for the user.
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    /**
     * Load the recovery codes for the user.
     */
    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            try {
                $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            } catch (Exception) {
                $this->addError('recoveryCodes', 'Failed to load recovery codes');

                $this->recoveryCodes = [];
            }
        }
    }
}; ?>

<div
    class="space-y-5 rounded-2xl border border-muted-border bg-white py-5 shadow-xs"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div class="space-y-1.5 px-5">
        <div class="flex items-center gap-2">
            <flux:icon.lock-closed variant="outline" class="size-4 text-deep-violet" />
            <h4 class="text-base font-extrabold tracking-tight text-ink-slate">{{ __('2FA recovery codes') }}</h4>
        </div>
        <p class="text-sm leading-relaxed text-ink-slate/70">
            {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
        </p>
    </div>

    <div class="px-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <flux:button
                x-show="!showRecoveryCodes"
                icon="eye"
                icon:variant="outline"
                variant="primary"
                class="min-h-10 cursor-pointer"
                wire:click="viewRecoveryCodes"
                @click="showRecoveryCodes = true;"
                aria-expanded="false"
                aria-controls="recovery-codes-section"
            >
                {{ __('View recovery codes') }}
            </flux:button>

            <flux:button
                x-show="showRecoveryCodes"
                icon="eye-slash"
                icon:variant="outline"
                variant="primary"
                class="min-h-10 cursor-pointer"
                @click="showRecoveryCodes = false"
                aria-expanded="true"
                aria-controls="recovery-codes-section"
            >
                {{ __('Hide recovery codes') }}
            </flux:button>

            @if (filled($recoveryCodes))
                <flux:button
                    x-show="showRecoveryCodes"
                    icon="arrow-path"
                    variant="filled"
                    class="min-h-10 cursor-pointer"
                    wire:click="regenerateRecoveryCodes"
                >
                    {{ __('Regenerate codes') }}
                </flux:button>
            @endif
        </div>

        <div
            x-show="showRecoveryCodes"
            x-transition
            id="recovery-codes-section"
            class="relative overflow-hidden"
            x-bind:aria-hidden="!showRecoveryCodes"
        >
            <div class="mt-4 space-y-3">
                @error('recoveryCodes')
                    <flux:callout variant="danger" icon="x-circle" heading="{{ $message }}" />
                @enderror

                @if (filled($recoveryCodes))
                    <div
                        class="grid gap-1 rounded-xl border border-muted-border/80 bg-lavender-gray/75 p-4 font-mono text-sm font-semibold text-ink-slate"
                        role="list"
                        aria-label="{{ __('Recovery codes') }}"
                    >
                        @foreach ($recoveryCodes as $code)
                            <div
                                role="listitem"
                                class="select-text"
                                wire:loading.class="opacity-50 animate-pulse"
                            >
                                {{ $code }}
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs leading-relaxed text-ink-slate/65">
                        {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.') }}
                    </p>
                @endif
            </div>
        </div>
    </div>
</div>


## Pemakaian layouts.app / sidebar / header
resources\views\dashboard.blade.php:8: <x-layouts::app :title="__('Dashboard')">
resources\views\dashboard.blade.php:41: </x-layouts::app>
resources\views\layouts\app.blade.php:1: <x-layouts::app.sidebar :title="$title ?? null">
resources\views\layouts\app.blade.php:5: </x-layouts::app.sidebar>

## canAccessPanel di app/
php
app\Models\User.php:49:     public function canAccessPanel(Panel $panel): bool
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


## Daftar Role di Seeders
database\seeders\BimbelContentSeeder.php:26: Announcement::query()->firstOrCreate(
database\seeders\BimbelContentSeeder.php:174: SitePage::query()->firstOrCreate(
database\seeders\BimbelContentSeeder.php:253: FaqTestimonial::query()->firstOrCreate(
database\seeders\BimbelContentSeeder.php:283: Package::query()->firstOrCreate(
database\seeders\BimbelContentSeeder.php:391: Post::query()->firstOrCreate(
database\seeders\BimbelFoundationSeeder.php:17: Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
database\seeders\DemoSystemSeeder.php:154: $user->assignRole($row['role']);
database\seeders\DemoSystemSeeder.php:215: $package = Package::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:249: Announcement::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:259: Announcement::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:277: FaqTestimonial::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:292: Post::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:308: Post::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:333: Material::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:426: $mentors[$key] = MentorProfile::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:445: $central = Branch::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:464: $banyumanik = Branch::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:484: $tembalang = Branch::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:504: $ngaliyan = Branch::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:552: $classes[$key] = BranchClass::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:636: $affiliates[$key] = Affiliate::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:776: AffiliateCommission::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:789: MentorPayout::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:802: MentorPayout::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:815: Complaint::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:851: ManualTransferProof::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:941: MentorPayout::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:954: MentorPayout::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1014: StudentReport::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1025: MentorPayout::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1038: AffiliateCommission::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1101: ManualTransferProof::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1112: AffiliateCommission::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1145: ManualTransferProof::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1156: Complaint::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1190: AffiliateCommission::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1223: ManualTransferProof::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1278: Complaint::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1334: ActivityLog::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1356: return Order::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1374: return Invoice::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1396: return Payment::query()->firstOrCreate(
database\seeders\DemoSystemSeeder.php:1417: return ClassSession::query()->firstOrCreate(
database\seeders\NotificationTemplateSeeder.php:17: NotificationTemplate::query()->firstOrCreate(
