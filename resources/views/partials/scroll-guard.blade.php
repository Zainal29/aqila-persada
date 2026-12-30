<script>
(() => {
    if (window.__apScrollGuardLoaded) return;
    window.__apScrollGuardLoaded = true;

    const storageKey = () => 'ap_scroll:' + location.pathname + location.search;
    const navEntry = performance.getEntriesByType?.('navigation')?.[0];
    const isReload = navEntry?.type === 'reload';

    const restoreScrollRestoration = () => {
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'auto';
        }
    };

    if ('scrollRestoration' in history && isReload) {
        history.scrollRestoration = 'manual';
    }

    const saveScroll = () => {
        try {
            sessionStorage.setItem(storageKey(), String(Math.round(window.scrollY)));
        } catch {
            // Abaikan error kuota atau akses sessionStorage pada mode privat.
        }
    };

    let saveTimer;
    window.addEventListener('scroll', () => {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveScroll, 120);
    }, { passive: true });
    window.addEventListener('beforeunload', saveScroll);
    window.addEventListener('pagehide', saveScroll);

    let restoreTimers = [];
    let restoreActive = false;
    let livewireLockTimer = null;
    let activeLockY = null;
    let activeLockX = null;
    let lockUntil = 0;
    let allowScrollUntil = 0;

    const cancelAllLocks = () => {
        restoreActive = false;
        restoreTimers.forEach((id) => clearTimeout(id));
        restoreTimers = [];
        if (livewireLockTimer !== null) {
            clearTimeout(livewireLockTimer);
            livewireLockTimer = null;
        }
        activeLockY = null;
        activeLockX = null;
        lockUntil = 0;
        restoreScrollRestoration();
    };

    window.addEventListener('ap:allow-scroll', () => {
        allowScrollUntil = Date.now() + 600;
        cancelAllLocks();
    });
    document.addEventListener('livewire:navigating', cancelAllLocks);

    ['wheel', 'touchstart', 'pointerdown'].forEach((ev) => {
        window.addEventListener(ev, cancelAllLocks, { passive: true });
    });
    window.addEventListener('keydown', (e) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(e.key)) {
            cancelAllLocks();
        }
    }, { passive: true });

    const restoreOnReload = () => {
        if (!isReload || location.hash) {
            restoreScrollRestoration();
            return;
        }

        let raw = null;
        try {
            raw = sessionStorage.getItem(storageKey());
        } catch {
            // Abaikan error akses sessionStorage pada mode privat.
        }

        const target = raw !== null ? parseInt(raw, 10) : NaN;
        if (!Number.isFinite(target) || target < 0) {
            restoreScrollRestoration();
            return;
        }

        restoreActive = true;
        const apply = () => {
            if (!restoreActive) return;
            const maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            window.scrollTo({ top: Math.min(target, maxY), left: 0, behavior: 'instant' });
        };

        apply();
        requestAnimationFrame(apply);
        restoreTimers.push(setTimeout(apply, 180));
        restoreTimers.push(setTimeout(() => {
            apply();
            restoreActive = false;
            restoreTimers = [];
            if (document.readyState === 'complete') {
                restoreScrollRestoration();
            }
        }, 450));

        if (document.readyState === 'complete') {
            restoreScrollRestoration();
        } else {
            window.addEventListener('load', () => {
                if (restoreActive) {
                    apply();
                }
                restoreScrollRestoration();
            }, { once: true });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', restoreOnReload, { once: true });
    } else {
        restoreOnReload();
    }

    const applyLivewireLock = () => {
        if (activeLockY === null || activeLockX === null || Date.now() > lockUntil) return;
        if (Date.now() < allowScrollUntil) {
            cancelAllLocks();
            return;
        }
        if (Math.abs(window.scrollY - activeLockY) > 4 || Math.abs(window.scrollX - activeLockX) > 4) {
            const maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            window.scrollTo({
                top: Math.min(activeLockY, maxY),
                left: activeLockX,
                behavior: 'instant',
            });
        }
    };

    const parseSnapshot = (raw) => {
        if (!raw) return null;
        if (typeof raw === 'object') return raw;
        if (typeof raw === 'string') {
            try {
                return JSON.parse(raw);
            } catch {
                return null;
            }
        }
        return null;
    };

    const shouldSkipLock = (effects, rawSnapshot) => {
        if (effects?.redirect) return true;
        if (Date.now() < allowScrollUntil) return true;
        if (Array.isArray(effects?.dispatches) && effects.dispatches.some((d) => typeof d?.name === 'string' && /scroll/i.test(d.name))) {
            return true;
        }
        const snapshot = parseSnapshot(rawSnapshot);
        const errs = snapshot?.memo?.errors;
        if (errs && typeof errs === 'object' && Object.keys(errs).length > 0) {
            return true;
        }
        return false;
    };

    const startLock = () => {
        if (livewireLockTimer !== null) {
            clearTimeout(livewireLockTimer);
            livewireLockTimer = null;
        }
        if (activeLockY === null || activeLockX === null || Date.now() > lockUntil) {
            activeLockY = window.scrollY;
            activeLockX = window.scrollX;
        }
        lockUntil = Date.now() + 120;
    };

    const scheduleLockCheck = (delay = 60) => {
        if (livewireLockTimer !== null) {
            clearTimeout(livewireLockTimer);
        }
        livewireLockTimer = setTimeout(() => {
            livewireLockTimer = null;
            applyLivewireLock();
        }, delay);
    };

    const attachLivewireGuard = () => {
        if (!window.Livewire || window.__apLwGuardAttached || typeof window.Livewire.interceptMessage !== 'function') {
            return;
        }
        window.__apLwGuardAttached = true;

        window.Livewire.interceptMessage(({ onSuccess }) => {
            const startHref = location.href;
            const startHash = location.hash;
            onSuccess(({ payload, onMorphed, onRender }) => {
                if (location.href !== startHref || location.hash !== startHash || shouldSkipLock(payload?.effects, payload?.snapshot)) {
                    return;
                }
                startLock();
                onMorphed(() => {
                    applyLivewireLock();
                });
                onRender(() => {
                    applyLivewireLock();
                    scheduleLockCheck(60);
                });
            });
        });
    };

    document.addEventListener('livewire:init', attachLivewireGuard);
    attachLivewireGuard();
})();
</script>
