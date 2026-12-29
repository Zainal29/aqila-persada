@php
    $user = auth()->user();
    $isBlocked = $user !== null && $user->isBlocked();
    $isAdmin = $user !== null && ! $isBlocked && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $showWebPortal = $user !== null && ! $isBlocked && ! $isAdmin;
    $isMentor = $showWebPortal && $user->hasRole('mentor');
    $isAffiliateOnly = $showWebPortal
        && ! $isMentor
        && $user->hasRole('afiliator')
        && ! $user->hasRole('siswa')
        && ! $user->studentOrders()->exists();
    $isStudent = $showWebPortal && ! $isMentor && ! $isAffiliateOnly;
    $hasMentorApplication = $isStudent && $user->mentorProfile()->exists();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    <!-- ap-scroll-guard-css -->
<style>
    html, body { overflow-anchor: none !important; }
</style>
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

                    @if ($isStudent)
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
                            @if ($hasMentorApplication)
                                <flux:sidebar.item icon="clock" :href="route('mentor.profile')" :current="request()->routeIs('mentor.profile')" wire:navigate>
                                    {{ __('Status Pengajuan Mentor') }}
                                </flux:sidebar.item>
                            @endif
                        </flux:sidebar.group>
                    @endif

                    @if ($isAffiliateOnly)
                        <flux:sidebar.group :heading="__('Program Afiliator')" class="grid">
                            <flux:sidebar.item icon="users" :href="route('student.affiliate')" :current="request()->routeIs('student.affiliate')" wire:navigate>
                                {{ __('Portal Afiliator') }}
                            </flux:sidebar.item>
                        </flux:sidebar.group>
                    @endif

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
                    :avatar="auth()->user()->avatarUrl()" :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :src="auth()->user()->avatarUrl()" :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    @if ($showWebPortal || $isAdmin)
                        <flux:menu.separator />

                        <flux:menu.radio.group>
                            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                {{ __('Pengaturan') }}
                            </flux:menu.item>
                        </flux:menu.radio.group>
                    @endif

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
    <!-- ap-scroll-guard -->
<script>
(() => {
    if (window.__apScrollGuardLoaded) return;
    window.__apScrollGuardLoaded = true;

    const storageKey = () => 'ap_scroll:' + location.pathname + location.search;
    const navEntry = performance.getEntriesByType?.('navigation')?.[0];
    const isReload = navEntry?.type === 'reload';

    if ('scrollRestoration' in history && isReload) {
        history.scrollRestoration = 'manual';
    }

    const saveScroll = () => {
        try {
            sessionStorage.setItem(storageKey(), String(Math.round(window.scrollY)));
        } catch (_) {}
    };

    let saveTimer;
    window.addEventListener('scroll', () => {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveScroll, 120);
    }, { passive: true });
    window.addEventListener('beforeunload', saveScroll);
    window.addEventListener('pagehide', saveScroll);

    let restoreTimers = [];
    let activeLockY = null;
    let activeLockX = null;
    let lockUntil = 0;

    const cancelAllLocks = () => {
        restoreTimers.forEach((id) => clearTimeout(id));
        restoreTimers = [];
        activeLockY = null;
        if ('scrollRestoration' in history) history.scrollRestoration = 'auto';
    };

    ['wheel', 'touchstart', 'pointerdown'].forEach((ev) => {
        window.addEventListener(ev, cancelAllLocks, { passive: true });
    });
    window.addEventListener('keydown', (e) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(e.key)) {
            cancelAllLocks();
        }
    }, { passive: true });

    const restoreOnReload = () => {
        if (!isReload || location.hash) return;
        let raw = null;
        try { raw = sessionStorage.getItem(storageKey()); } catch (_) {}
        const target = raw !== null ? parseInt(raw, 10) : NaN;
        if (!Number.isFinite(target) || target < 0) return;

        const apply = () => {
            const maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            window.scrollTo({ top: Math.min(target, maxY), left: 0, behavior: 'instant' });
        };

        apply();
        requestAnimationFrame(apply);
        restoreTimers.push(setTimeout(apply, 180));
        restoreTimers.push(setTimeout(apply, 450));
        window.addEventListener('load', () => {
            if (restoreTimers.length) apply();
            if ('scrollRestoration' in history) history.scrollRestoration = 'auto';
        }, { once: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', restoreOnReload, { once: true });
    } else {
        restoreOnReload();
    }

    const applyLivewireLock = () => {
        if (activeLockY === null || Date.now() > lockUntil) return;
        if (Math.abs(window.scrollY - activeLockY) > 4 || Math.abs(window.scrollX - activeLockX) > 4) {
            const maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            window.scrollTo({
                top: Math.min(activeLockY, maxY),
                left: activeLockX,
                behavior: 'instant'
            });
        }
    };

    const attachLivewireGuard = () => {
        if (!window.Livewire || window.__apLwGuardAttached) return;
        window.__apLwGuardAttached = true;

        if (typeof window.Livewire.interceptMessage === 'function') {
            window.Livewire.interceptMessage(({ onSuccess }) => {
                const startHref = location.href;
                onSuccess(({ payload, onMorphed, onRender }) => {
                    if (payload?.effects?.redirect || location.href !== startHref) return;
                    activeLockY = window.scrollY;
                    activeLockX = window.scrollX;
                    lockUntil = Date.now() + 350;
                    onMorphed(() => {
                        applyLivewireLock();
                        requestAnimationFrame(applyLivewireLock);
                    });
                    onRender(() => {
                        applyLivewireLock();
                        restoreTimers.push(setTimeout(applyLivewireLock, 90));
                    });
                });
            });
        } else if (typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('commit', ({ succeed }) => {
                const startHref = location.href;
                succeed(() => {
                    if (location.href !== startHref) return;
                    activeLockY = window.scrollY;
                    activeLockX = window.scrollX;
                    lockUntil = Date.now() + 350;
                    queueMicrotask(applyLivewireLock);
                    requestAnimationFrame(applyLivewireLock);
                });
            });
        }
    };

    document.addEventListener('livewire:init', attachLivewireGuard);
    attachLivewireGuard();
})();
</script>
<!-- /ap-scroll-guard -->
</body>
</html>