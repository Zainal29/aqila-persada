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
                        $isPortalActive = request()->routeIs('student.*', 'mentor.*', 'dashboard', 'profile.edit', 'security.edit', 'appearance.edit');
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
