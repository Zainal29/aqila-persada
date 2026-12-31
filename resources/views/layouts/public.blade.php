@php
    $publicContent = app(\App\Services\PublicContentService::class);
    $activeAnnouncements = $publicContent->activeAnnouncements(2);
    $footerPages = $publicContent->publishedFooterPages(6);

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
    $authAvatarUrl = $authUser?->avatarUrl();
    $isBlockedUser = $authUser !== null && $authUser->isBlocked();
    $showAdminLink = $authUser !== null && ! $isBlockedUser && $authUser->isAdminStaff();
    $showWebPortalLinks = $authUser !== null && ! $isBlockedUser && ! $showAdminLink;
    $isMentorRole = $showWebPortalLinks && $authUser->hasRole('mentor');
    $isAffiliateOnly = $showWebPortalLinks && $authUser->isAffiliateOnly();
    $isStudentRole = $showWebPortalLinks && ! $isMentorRole && ! $isAffiliateOnly;
    $hasMentorApplication = $isStudentRole && $authUser->mentorProfile()->exists();
    $isPortalRoute = request()->routeIs('student.*', 'mentor.*', 'affiliate.*');
    $hasMobileBottomNav = ! $isPortalRoute || ($showWebPortalLinks && request()->routeIs('student.*', 'mentor.*', 'affiliate.*'));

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
        $isBlockedUser => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200',
        $showAdminLink => 'bg-deep-violet text-white',
        $isMentorRole => 'bg-aqila-purple/15 text-deep-violet',
        $isAffiliateOnly => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200',
        default => 'bg-light-mint text-persada-green-ink',
    };

    $accountPortalLinks = [];
    if ($authUser !== null) {
        if ($isMentorRole) {
            $accountPortalLinks = [
                ['label' => 'Portal Mentor', 'href' => route('mentor.dashboard'), 'active' => request()->routeIs('mentor.dashboard'), 'icon' => 'dashboard', 'navigate' => true],
                ['label' => 'Jadwal & Sesi', 'href' => route('mentor.sessions'), 'active' => request()->routeIs('mentor.sessions'), 'icon' => 'calendar', 'navigate' => true],
                ['label' => 'Profil & Dokumen', 'href' => route('mentor.profile'), 'active' => request()->routeIs('mentor.profile'), 'icon' => 'id-card', 'navigate' => true],
            ];
        } elseif ($isAffiliateOnly) {
            $accountPortalLinks = [
                ['label' => 'Portal Afiliator', 'href' => route('student.affiliate'), 'active' => request()->routeIs('student.affiliate'), 'icon' => 'users', 'navigate' => true],
            ];
        } elseif ($isStudentRole) {
            $accountPortalLinks = [
                ['label' => 'Area Siswa', 'href' => route('student.dashboard'), 'active' => request()->routeIs('student.dashboard'), 'icon' => 'dashboard', 'navigate' => true],
                ['label' => 'Jadwal Belajar', 'href' => route('student.sessions'), 'active' => request()->routeIs('student.sessions'), 'icon' => 'calendar', 'navigate' => true],
                ['label' => 'Tagihan Saya', 'href' => route('student.invoices'), 'active' => request()->routeIs('student.invoices'), 'icon' => 'file-text', 'navigate' => true],
            ];
            if ($hasMentorApplication) {
                $accountPortalLinks[] = ['label' => 'Status Pengajuan Mentor', 'href' => route('mentor.profile'), 'active' => request()->routeIs('mentor.profile'), 'icon' => 'clock', 'navigate' => true];
            }
        } elseif ($showAdminLink) {
            $accountPortalLinks = [
                ['label' => 'Panel Admin', 'href' => url('/admin'), 'active' => false, 'icon' => 'shield-check', 'navigate' => false],
            ];
        } else {
            $accountPortalLinks = [
                ['label' => 'Status Akun', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'alert-circle', 'navigate' => true],
            ];
        }
    }

    $accountSettingsLinks = match (true) {
        $showWebPortalLinks => [
            ['label' => 'Pengaturan Akun', 'href' => route('profile.edit'), 'active' => request()->routeIs('profile.edit'), 'icon' => 'settings', 'navigate' => true],
            ['label' => 'Keamanan Akun', 'href' => route('security.edit'), 'active' => request()->routeIs('security.edit'), 'icon' => 'shield', 'navigate' => true],
            ['label' => 'Tampilan', 'href' => route('appearance.edit'), 'active' => request()->routeIs('appearance.edit'), 'icon' => 'palette', 'navigate' => true],
        ],
        $showAdminLink => [
            ['label' => 'Pengaturan & Foto Profil', 'href' => route('profile.edit'), 'active' => request()->routeIs('profile.edit'), 'icon' => 'settings', 'navigate' => true],
        ],
        default => [],
    };

    $publicBottomPrimary = [];
    $publicBottomOverflow = [];
    if (! $isPortalRoute) {
        if ($showAdminLink) {
            $publicBottomPrimary = [
                ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home'), 'icon' => 'home', 'navigate' => true],
                ['label' => 'Cabang', 'href' => route('branches.index'), 'active' => request()->routeIs('branches.*'), 'icon' => 'building', 'navigate' => true],
                ['label' => 'Blog', 'href' => route('blog.index'), 'active' => request()->routeIs('blog.*'), 'icon' => 'book', 'navigate' => true],
                ['label' => 'FAQ', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'message-circle', 'navigate' => true],
            ];
            $publicBottomOverflow[] = ['label' => 'Panel Admin', 'href' => url('/admin'), 'active' => false, 'icon' => 'shield-check', 'navigate' => false];
            $publicBottomOverflow[] = ['label' => 'Pesan Kelas', 'href' => route('booking.create'), 'active' => request()->routeIs('booking.*'), 'icon' => 'calendar', 'navigate' => true];
        } elseif ($isBlockedUser) {
            $publicBottomPrimary = [
                ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home'), 'icon' => 'home', 'navigate' => true],
                ['label' => 'Cabang', 'href' => route('branches.index'), 'active' => request()->routeIs('branches.*'), 'icon' => 'building', 'navigate' => true],
                ['label' => 'Blog', 'href' => route('blog.index'), 'active' => request()->routeIs('blog.*'), 'icon' => 'book', 'navigate' => true],
                ['label' => 'FAQ', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'message-circle', 'navigate' => true],
            ];
            $publicBottomOverflow[] = ['label' => 'Status Akun', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'alert-circle', 'navigate' => true];
        } else {
            $accountTab = match (true) {
                $isMentorRole => ['label' => 'Portal', 'href' => route('mentor.dashboard'), 'active' => request()->routeIs('mentor.*'), 'icon' => 'dashboard', 'navigate' => true],
                $isAffiliateOnly => ['label' => 'Afiliator', 'href' => route('student.affiliate'), 'active' => request()->routeIs('student.affiliate'), 'icon' => 'users', 'navigate' => true],
                $isStudentRole => ['label' => 'Portal', 'href' => route('student.dashboard'), 'active' => request()->routeIs('student.*'), 'icon' => 'dashboard', 'navigate' => true],
                default => ['label' => 'Masuk', 'href' => route('login'), 'active' => request()->routeIs('login'), 'icon' => 'user', 'navigate' => true],
            };

            $publicBottomPrimary = [
                ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home'), 'icon' => 'home', 'navigate' => true],
                ['label' => 'Cabang', 'href' => route('branches.index'), 'active' => request()->routeIs('branches.*'), 'icon' => 'building', 'navigate' => true],
                ['label' => 'Pesan', 'href' => route('booking.create'), 'active' => request()->routeIs('booking.*'), 'icon' => 'calendar', 'navigate' => true],
                $accountTab,
            ];

            $publicBottomOverflow[] = ['label' => 'Blog & Artikel', 'href' => route('blog.index'), 'active' => request()->routeIs('blog.*'), 'icon' => 'book', 'navigate' => true];
            $publicBottomOverflow[] = ['label' => 'FAQ & Testimoni', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'message-circle', 'navigate' => true];
        }

        foreach ($footerPages as $footerPage) {
            $publicBottomOverflow[] = [
                'label' => $footerPage->title,
                'href' => route('page.show', $footerPage->slug),
                'active' => request()->routeIs('page.show') && request()->route('slug') === $footerPage->slug,
                'icon' => 'file-text',
                'navigate' => true,
            ];
        }

        if ($hasMentorApplication) {
            $publicBottomOverflow[] = ['label' => 'Status Pengajuan Mentor', 'href' => route('mentor.profile'), 'active' => request()->routeIs('mentor.profile'), 'icon' => 'clock', 'navigate' => true];
        }

        foreach ($accountSettingsLinks as $settingLink) {
            $publicBottomOverflow[] = $settingLink;
        }
    }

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

    $onHomePage = request()->routeIs('home');
    $isInfoActive = request()->routeIs('blog.*', 'faq.*', 'page.*');
    $isPortalActive = request()->routeIs('student.*', 'mentor.*', 'affiliate.*', 'dashboard', 'profile.edit', 'security.edit', 'appearance.edit');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <style>
            .aqila-header-wrap {
                padding: 0;
                transition: padding 300ms ease;
            }
            .aqila-header-shell {
                width: 100%;
                border-bottom: 1px solid rgba(255, 255, 255, 0.15);
                border-radius: 0;
                transition:
                    border-radius 300ms ease,
                    box-shadow 300ms ease,
                    border-color 300ms ease;
            }
            @media (min-width: 1024px) {
                .aqila-header-wrap.is-scrolled {
                    padding: 0.5rem 1.5rem 0;
                }
                .aqila-header-shell.is-scrolled {
                    margin-left: auto;
                    margin-right: auto;
                    max-width: 80rem;
                    border: 1px solid rgba(255, 255, 255, 0.2);
                    border-radius: 9999px;
                    box-shadow: 0 10px 15px -3px rgba(107, 35, 128, 0.15), 0 4px 6px -4px rgba(107, 35, 128, 0.15);
                }
            }
            @media (prefers-reduced-motion: reduce) {
                .aqila-header-wrap,
                .aqila-header-shell {
                    transition: none;
                }
            }
        </style>
    <!-- ap-scroll-guard-css -->
<style>
    html, body { overflow-anchor: none !important; }
</style>
</head>
    <body class="aqila-public flex min-h-screen flex-col bg-lavender-gray font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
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
            x-data="{ scrolled: false, openMenu: null, cmdOpen: false, cmdQuery: '' }"
            x-init="scrolled = window.scrollY > 40"
            @scroll.window.passive="scrolled = window.scrollY > 40"
            @keydown.escape.window="openMenu = null; cmdOpen = false"
            @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); openMenu = null; cmdOpen = !cmdOpen; if (cmdOpen) $nextTick(() => $refs.cmdInput?.focus()); }"
            x-on:livewire:navigated.window="scrolled = window.scrollY > 40; openMenu = null; cmdOpen = false; cmdQuery = ''"
            class="aqila-header-wrap sticky top-0 z-50 w-full"
            :class="scrolled ? 'is-scrolled' : ''"
        >
            <div
                class="aqila-header-shell bg-deep-violet"
                :class="scrolled ? 'is-scrolled' : ''"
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

                    <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                        <a
                            href="{{ route('branches.index') }}"
                            @if (request()->routeIs('branches.*')) aria-current="page" @endif
                            class="inline-flex min-h-10 items-center rounded-full px-3 py-2 text-sm font-medium transition duration-200 {{ request()->routeIs('branches.*') ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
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
                                class="inline-flex min-h-10 cursor-pointer items-center gap-1 rounded-full px-3 py-2 text-sm font-medium transition duration-200 {{ $isInfoActive ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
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
                                class="absolute left-0 top-full z-50 mt-2.5 w-56 origin-top-left rounded-2xl border border-muted-border bg-white p-1.5 shadow-xl shadow-deep-violet/15"
                            >
                                <a
                                    href="{{ $onHomePage ? '#program' : route('home').'#program' }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (! $onHomePage) wire:navigate @endif
                                    class="flex min-h-10 items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                >
                                    {{ __('Program & Paket') }}
                                </a>
                                <a
                                    href="{{ $onHomePage ? '#formula-3t' : route('home').'#formula-3t' }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (! $onHomePage) wire:navigate @endif
                                    class="flex min-h-10 items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                >
                                    {{ __('Formula 3T') }}
                                </a>
                                <div class="my-1 border-t border-muted-border/70"></div>
                                <a
                                    href="{{ route('blog.index') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('blog.*')) aria-current="page" @endif
                                    class="flex min-h-10 items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('blog.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                    wire:navigate
                                >
                                    {{ __('Blog & Artikel') }}
                                </a>
                                <a
                                    href="{{ route('faq.index') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('faq.*')) aria-current="page" @endif
                                    class="flex min-h-10 items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('faq.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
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
                                            class="flex min-h-10 items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ $isCurrentPage ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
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
                                    class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full border p-0.5 pr-2 transition duration-200 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-light-mint {{ $isPortalActive ? 'border-light-mint/70 bg-white/20 text-white' : 'border-white/25 bg-white/10 text-white/90 hover:bg-white/20 hover:text-white' }}"
                                >
                                    <span class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white text-xs font-extrabold text-deep-violet shadow-xs">
                                        @if ($authAvatarUrl !== null)
                                            <img src="{{ $authAvatarUrl }}" alt="" class="size-full object-cover">
                                        @else
                                            {{ $authUser->initials() }}
                                        @endif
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
                                    class="absolute right-0 top-full z-50 mt-2.5 w-64 origin-top-right rounded-2xl border border-muted-border bg-white p-2 shadow-xl shadow-deep-violet/15"
                                >
                                    <div class="mb-1.5 flex items-center gap-3 rounded-xl bg-soft-lavender/65 p-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-deep-violet text-sm font-extrabold text-white shadow-xs">
                                            @if ($authAvatarUrl !== null)
                                                <img src="{{ $authAvatarUrl }}" alt="{{ $authUser->name }}" class="size-full object-cover">
                                            @else
                                                {{ $authUser->initials() }}
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-ink-slate">{{ $authUser->name }}</p>
                                            <p class="truncate text-xs text-ink-slate/65">{{ $authUser->email }}</p>
                                            <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide {{ $userRoleBadgeClasses }}">
                                                {{ $userRoleLabel }}
                                            </span>
                                        </div>
                                    </div>

                                    @foreach ($accountPortalLinks as $link)
                                        <a
                                            href="{{ $link['href'] }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if ($link['active']) aria-current="page" @endif
                                            @if ($link['navigate']) wire:navigate @endif
                                            class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ $link['active'] ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                        >
                                            <x-portal.icon :name="$link['icon']" size="size-4" class="opacity-75" />
                                            {{ __($link['label']) }}
                                        </a>
                                    @endforeach

                                    @if ($accountSettingsLinks !== [])
                                        <div class="my-1.5 border-t border-muted-border/70"></div>
                                        @foreach ($accountSettingsLinks as $link)
                                            <a
                                                href="{{ $link['href'] }}"
                                                role="menuitem"
                                                @click="openMenu = null"
                                                @if ($link['active']) aria-current="page" @endif
                                                wire:navigate
                                                class="flex min-h-10 items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 {{ $link['active'] ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            >
                                                <x-portal.icon :name="$link['icon']" size="size-4" class="opacity-75" />
                                                {{ __($link['label']) }}
                                            </a>
                                        @endforeach
                                    @endif

                                    <div class="my-1.5 border-t border-muted-border/70"></div>
                                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                                        @csrf
                                        <button
                                            type="submit"
                                            role="menuitem"
                                            class="flex min-h-10 w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-700 transition duration-150 hover:bg-rose-50 hover:text-rose-800"
                                        >
                                            <x-portal.icon name="logout" size="size-4" />
                                            {{ __('Keluar') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center rounded-full px-3 py-2 text-sm font-semibold text-white/95 transition duration-200 hover:bg-white/10 hover:text-light-mint" wire:navigate>
                                {{ __('Masuk') }}
                            </a>
                        @endauth

                        <button
                            type="button"
                            @click="openMenu = null; cmdOpen = true; $nextTick(() => $refs.cmdInput?.focus())"
                            aria-label="Buka pencarian cepat (Ctrl+K)"
                            title="Cari cepat (Ctrl+K)"
                            class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/90 transition duration-200 hover:bg-white/20 hover:text-white focus:outline-hidden focus-visible:ring-2 focus-visible:ring-light-mint"
                        >
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <span class="hidden xl:inline">Cari</span>
                            <kbd class="hidden rounded bg-white/15 px-1.5 py-0.5 font-sans text-[10px] font-bold text-white/85 xl:inline">Ctrl+K</kbd>
                        </button>

                        <a href="{{ route('booking.create') }}" class="group ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-full bg-persada-green px-4 py-2 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.97]" wire:navigate>
                            {{ __('Pesan Kelas') }}
                            <svg class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    </nav>

                    <div class="flex items-center gap-2 lg:hidden">
                        <button
                            type="button"
                            @click="openMenu = null; cmdOpen = true; $nextTick(() => $refs.cmdInput?.focus())"
                            aria-label="Buka pencarian cepat"
                            class="inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-white/10 text-white transition duration-200 hover:bg-white/20 active:scale-[0.97]"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </button>
                        <a href="{{ route('booking.create') }}" class="inline-flex min-h-11 items-center rounded-full bg-persada-green px-4 text-xs font-bold text-ink-slate transition duration-200 hover:bg-light-mint active:scale-[0.97] sm:text-sm" wire:navigate>
                            {{ __('Pesan Kelas') }}
                        </a>
                    </div>
                </div>
            </div>

            <div
                x-cloak
                x-show="cmdOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[70] flex items-start justify-center bg-ink-slate/50 px-4 pt-20 sm:pt-24"
                @click.self="cmdOpen = false"
                role="dialog"
                aria-modal="true"
                aria-label="Navigasi cepat"
            >
                @php
                    $commandItems = [
                        ['label' => 'Beranda', 'desc' => 'Kembali ke halaman utama', 'href' => route('home'), 'keywords' => 'beranda home awal', 'navigate' => true, 'external' => false],
                        ['label' => 'Program & Paket Belajar', 'desc' => 'Lihat paket TK, SD, SMP, dan SMA', 'href' => $onHomePage ? '#program' : route('home').'#program', 'keywords' => 'program paket biaya tarif tk sd smp sma privat reguler', 'navigate' => ! $onHomePage, 'external' => false],
                        ['label' => 'Formula Belajar 3T', 'desc' => 'Terarah, Terlatih, dan Terukur', 'href' => $onHomePage ? '#formula-3t' : route('home').'#formula-3t', 'keywords' => 'formula 3t terarah terlatih terukur metode', 'navigate' => ! $onHomePage, 'external' => false],
                        ['label' => 'Lokasi & Peta Cabang', 'desc' => 'Lihat peta pusat Semarang dan rute', 'href' => $onHomePage ? '#lokasi' : route('home').'#lokasi', 'keywords' => 'lokasi peta alamat semarang pedurungan rute maps', 'navigate' => ! $onHomePage, 'external' => false],
                        ['label' => 'Cabang & Jadwal Kelas', 'desc' => 'Daftar cabang resmi dan sisa kursi', 'href' => route('branches.index'), 'keywords' => 'cabang jadwal kelas kursi', 'navigate' => true, 'external' => false],
                        ['label' => 'Pesan Kelas', 'desc' => 'Mulai pemesanan reguler atau privat', 'href' => route('booking.create'), 'keywords' => 'pesan daftar booking kelas', 'navigate' => true, 'external' => false],
                        ['label' => 'Blog & Artikel', 'desc' => 'Tips belajar dan panduan orang tua', 'href' => route('blog.index'), 'keywords' => 'blog artikel tips edukasi', 'navigate' => true, 'external' => false],
                        ['label' => 'FAQ & Testimoni', 'desc' => 'Jawaban pertanyaan umum', 'href' => route('faq.index'), 'keywords' => 'faq bantuan pertanyaan testimoni', 'navigate' => true, 'external' => false],
                    ];
                    if ($footerWhatsappUrl !== null) {
                        $commandItems[] = ['label' => 'Tanya lewat WhatsApp', 'desc' => 'Konsultasi langsung dengan admin', 'href' => $footerWhatsappUrl, 'keywords' => 'whatsapp wa chat kontak admin konsultasi', 'navigate' => false, 'external' => true];
                    }
                    if ($authUser !== null && $accountPortalLinks !== []) {
                        $commandItems[] = ['label' => $accountPortalLinks[0]['label'], 'desc' => 'Buka area akun Anda', 'href' => $accountPortalLinks[0]['href'], 'keywords' => 'portal akun siswa mentor afiliator admin', 'navigate' => $accountPortalLinks[0]['navigate'], 'external' => false];
                    }
                @endphp
                <div
                    x-data="{ items: @js($commandItems) }"
                    class="w-full max-w-lg overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xl"
                    @click.stop
                >
                    <div class="flex items-center gap-3 border-b border-muted-border px-4 py-3">
                        <svg class="size-4 shrink-0 text-ink-slate/55" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input
                            x-ref="cmdInput"
                            x-model="cmdQuery"
                            type="search"
                            placeholder="Cari halaman, program, cabang, atau kontak..."
                            aria-label="Cari halaman, program, cabang, atau kontak"
                            class="w-full bg-transparent text-sm text-ink-slate placeholder:text-ink-slate/50 focus:outline-hidden"
                        >
                        <button
                            type="button"
                            @click="cmdOpen = false"
                            class="cursor-pointer rounded-lg border border-muted-border px-2 py-1 text-[11px] font-bold text-ink-slate/70 transition hover:bg-soft-lavender hover:text-deep-violet"
                        >
                            Esc
                        </button>
                    </div>

                    <div class="max-h-80 overflow-y-auto p-2">
                        <template x-for="item in items.filter((i) => !cmdQuery.trim() || (i.label + ' ' + i.desc + ' ' + i.keywords).toLowerCase().includes(cmdQuery.trim().toLowerCase()))" :key="item.label">
                            <a
                                :href="item.href"
                                :target="item.external ? '_blank' : null"
                                :rel="item.external ? 'noopener noreferrer' : null"
                                @click="cmdOpen = false; cmdQuery = ''"
                                class="flex min-h-11 items-center justify-between gap-3 rounded-xl px-3 py-2.5 transition duration-150 hover:bg-soft-lavender focus:bg-soft-lavender focus:outline-hidden"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-ink-slate" x-text="item.label"></p>
                                    <p class="truncate text-xs text-ink-slate/65" x-text="item.desc"></p>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-deep-violet" x-text="item.external ? 'Buka' : 'Lihat'"></span>
                            </a>
                        </template>

                        <div
                            x-show="items.filter((i) => !cmdQuery.trim() || (i.label + ' ' + i.desc + ' ' + i.keywords).toLowerCase().includes(cmdQuery.trim().toLowerCase())).length === 0"
                            x-cloak
                            class="px-4 py-8 text-center text-sm text-ink-slate/70"
                        >
                            <p>Tidak ada tujuan yang cocok dengan pencarian.</p>
                            <button
                                type="button"
                                @click="cmdQuery = ''; $nextTick(() => $refs.cmdInput?.focus())"
                                class="mt-2 cursor-pointer font-bold text-deep-violet underline"
                            >
                                Reset pencarian
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main wire:transition.navigate class="{{ $onHomePage ? 'w-full flex-1' : 'mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8' }}">
            {{ $slot }}
        </main>

        <footer class="{{ $onHomePage ? '' : 'mt-8 ' }}{{ $hasMobileBottomNav ? 'pb-[calc(5.25rem+env(safe-area-inset-bottom))] lg:pb-0 ' : '' }}border-t border-deep-violet/15 bg-ink-slate text-white">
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
                    <p class="text-xs font-bold uppercase tracking-wide text-light-mint">Navigasi</p>
                    <ul class="space-y-0.5 text-sm text-white/80 lg:space-y-2">
                        <li><a href="{{ route('home') }}" class="inline-flex min-h-11 items-center transition hover:text-light-mint lg:min-h-0" wire:navigate>Beranda</a></li>
                        <li><a href="{{ route('booking.create') }}" class="inline-flex min-h-11 items-center transition hover:text-light-mint lg:min-h-0" wire:navigate>Pesan Kelas</a></li>
                        <li><a href="{{ route('branches.index') }}" class="inline-flex min-h-11 items-center transition hover:text-light-mint lg:min-h-0" wire:navigate>Cabang &amp; Jadwal</a></li>
                        <li><a href="{{ route('blog.index') }}" class="inline-flex min-h-11 items-center transition hover:text-light-mint lg:min-h-0" wire:navigate>Blog &amp; Artikel</a></li>
                        <li><a href="{{ route('faq.index') }}" class="inline-flex min-h-11 items-center transition hover:text-light-mint lg:min-h-0" wire:navigate>FAQ &amp; Testimoni</a></li>
                    </ul>
                </div>

                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wide text-light-mint">Informasi</p>
                    @if ($footerPages->isNotEmpty())
                        <ul class="space-y-0.5 text-sm text-white/80 lg:space-y-2">
                            @foreach ($footerPages as $footerPage)
                                <li>
                                    <a href="{{ route('page.show', $footerPage->slug) }}" class="inline-flex min-h-11 items-center transition hover:text-light-mint lg:min-h-0" wire:navigate>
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
            x-init="visible = window.scrollY > 300"
            @scroll.window.passive="visible = window.scrollY > 300"
            x-on:livewire:navigated.window="visible = window.scrollY > 300"
            class="pointer-events-none fixed right-4 z-40 flex flex-col items-end gap-2.5 sm:right-6 {{ $hasMobileBottomNav ? 'bottom-[calc(5.75rem+env(safe-area-inset-bottom))] lg:bottom-6' : 'bottom-5 sm:bottom-6' }}"
        >
            @if ($footerWhatsappUrl !== null && ! $isPortalRoute)
                <a
                    href="{{ $footerWhatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Chat WhatsApp Bimbel Aqila Persada"
                    title="Chat WhatsApp"
                    class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-full border border-white/25 bg-persada-green text-ink-slate shadow-lg shadow-deep-violet/20 transition duration-200 motion-safe:hover:-translate-y-0.5 hover:bg-light-mint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet focus-visible:ring-offset-2 active:scale-95"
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
                class="pointer-events-auto inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-deep-violet text-white shadow-md transition duration-200 motion-safe:hover:-translate-y-0.5 hover:bg-aqila-purple focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green focus-visible:ring-offset-2 active:scale-95"
            >
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 17a.75.75 0 0 1-.75-.75V5.612L5.29 9.77a.75.75 0 0 1-1.08-1.04l5.25-5.5a.75.75 0 0 1 1.08 0l5.25 5.5a.75.75 0 1 1-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0 1 10 17Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>

        @unless ($isPortalRoute)
            <x-mobile-bottom-nav
                label="Navigasi Publik"
                :primary="$publicBottomPrimary"
                :overflow="$publicBottomOverflow"
                :show-logout="$authUser !== null"
            />
        @endunless

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    @include('partials.scroll-guard')
</body>
</html>