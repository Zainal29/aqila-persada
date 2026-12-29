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
                    @if ($isStudent)
                        <flux:navbar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.*')" wire:navigate>
                            {{ __('Area Siswa') }}
                        </flux:navbar.item>
                    @endif
                    @if ($isAffiliateOnly)
                        <flux:navbar.item icon="users" :href="route('student.affiliate')" :current="request()->routeIs('student.affiliate')" wire:navigate>
                            {{ __('Portal Afiliator') }}
                        </flux:navbar.item>
                    @endif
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
                        @if ($isStudent)
                            <flux:sidebar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.*')" wire:navigate>
                                {{ __('Area Siswa') }}
                            </flux:sidebar.item>
                        @endif
                        @if ($isAffiliateOnly)
                            <flux:sidebar.item icon="users" :href="route('student.affiliate')" :current="request()->routeIs('student.affiliate')" wire:navigate>
                                {{ __('Portal Afiliator') }}
                            </flux:sidebar.item>
                        @endif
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