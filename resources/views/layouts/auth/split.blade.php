<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    <!-- ap-scroll-guard-css -->
<style>
    html, body { overflow-anchor: none !important; }
</style>
</head>
    <body class="min-h-screen bg-[#f6f4f8] font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        <div class="relative grid min-h-dvh flex-col items-center justify-center lg:max-w-none lg:grid-cols-2">
            <div class="relative hidden h-full flex-col justify-between border-r border-white/10 bg-[#2b1335] p-12 text-white lg:flex">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-white transition hover:opacity-90" wire:navigate>
                    <span class="flex size-10 shrink-0 items-center justify-center">
                        <x-app-logo-icon variant="on-purple" class="size-full scale-[1.1] object-contain" />
                    </span>
                    <span class="font-display text-lg font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                </a>

                <div class="max-w-md space-y-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b9f0a8]">Portal Belajar Resmi</p>
                    <p class="font-display text-3xl font-bold leading-[1.18] tracking-tight text-white">
                        Pendampingan belajar terarah untuk TK, SD, SMP, dan SMA bersama mentor terverifikasi.
                    </p>
                    <div class="h-px w-16 bg-white/25"></div>
                    <p class="text-sm leading-relaxed text-white/75">
                        Atur jadwal les privat atau kelas reguler, pantau sesi dan rapor digital dalam satu akun.
                    </p>
                </div>

                <p class="text-xs text-white/55">&copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }} &middot; Semarang</p>
            </div>

            <div class="w-full px-5 py-10 sm:px-8 lg:p-12">
                <div class="mx-auto flex w-full max-w-[420px] flex-col justify-center gap-6">
                    <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 text-ink-slate lg:hidden" wire:navigate>
                        <span class="flex size-10 shrink-0 items-center justify-center">
                            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="font-display text-lg font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                    </a>

                    <div class="overflow-hidden rounded-2xl border border-muted-border bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.04),0_14px_34px_-14px_rgba(43,19,53,0.12)] sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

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