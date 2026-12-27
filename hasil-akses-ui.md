## public.blade.php (225-285)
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
                                    @if ($showAdminLink)
                                        <a
                                            href="{{ url('/admin') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                        >
                                            {{ __('Panel Admin') }}
                                        </a>
                                    @endif
                                    <div class="my-1 border-t border-muted-border/70"></div>
                                    <a
                                        href="{{ route('dashboard') }}"
                                        role="menuitem"
                                        @click="openMenu = null"
                                        @if (request()->routeIs('dashboard')) aria-current="page" @endif
                                        class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                        wire:navigate
                                    >
                                        {{ __('Dashboard') }}
                                    </a>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full px-3 py-1.5 text-sm font-semibold text-white/95 transition duration-200 hover:bg-white/10 hover:text-light-mint" wire:navigate>

## public.blade.php (335-375)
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
                            <a href="{{ route('student.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                {{ __('Area Siswa') }}
                            </a>
                            @if ($showMentorLink)
                                <a href="{{ route('mentor.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                    {{ __('Portal Mentor') }}
                                </a>
                            @endif
                            @if ($showAdminLink)
                                <a href="{{ url('/admin') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10">
                                    {{ __('Panel Admin') }}
                                </a>
                            @endif
                            <a href="{{ route('dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                {{ __('Dashboard') }}
                            </a>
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

## mentor/profile.blade.php (template start)

<div class="space-y-6">
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Profil Mentor & Dokumen') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Ajukan profil mengajar, koordinat domisili untuk layanan privat, serta dokumen CV dan sertifikat privat.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @if ($successMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $successMessage }}</p>
        </div>
    @endif

    @php
        $prof = $this->profile;
    @endphp

    @if ($prof !== null && in_array($prof->status, ['pending', 'approved'], true))
        @if ($prof->status === 'pending')
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Menunggu Verifikasi Admin Pusat') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Pengajuan Anda sedang ditinjau. Anda akan mendapat akses penuh setelah disetujui.') }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-persada-green/35 bg-light-mint/75 p-5 text-[#2f6e1f] shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/80 text-[#2f6e1f]">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                        </svg>

## routes/web.php booking & payment
routes/web.php:24:Route::livewire('/pesan', 'pages::booking.create')->name('booking.create');
routes/web.php:29:Route::livewire('/tagihan/{invoice}', 'pages::payment.show')
routes/web.php:31:    ->name('payment.show');
