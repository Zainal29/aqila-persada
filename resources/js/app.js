import { animate, scroll } from 'motion';

let revealObserver = null;
let staggerObserver = null;
let counterObserver = null;
let stackDeckCleanup = null;
let pushBackCleanups = [];
let rollCurrencyObserver = null;
const activeRollControls = new Map();
const activeCounterFrames = new Set();
const idNumberFormat = new Intl.NumberFormat('id-ID');

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function cleanupAqilaEffects() {
    if (revealObserver !== null) {
        revealObserver.disconnect();
        revealObserver = null;
    }

    if (staggerObserver !== null) {
        staggerObserver.disconnect();
        staggerObserver = null;
    }

    if (counterObserver !== null) {
        counterObserver.disconnect();
        counterObserver = null;
    }

    activeCounterFrames.forEach((frameId) => cancelAnimationFrame(frameId));
    activeCounterFrames.clear();

    if (stackDeckCleanup !== null) {
        stackDeckCleanup();
        stackDeckCleanup = null;
    }

    pushBackCleanups.forEach((cancel) => cancel());
    pushBackCleanups = [];

    if (rollCurrencyObserver !== null) {
        rollCurrencyObserver.disconnect();
        rollCurrencyObserver = null;
    }

    activeRollControls.forEach((ctrl) => {
        if (typeof ctrl?.stop === 'function') {
            ctrl.stop();
        } else if (typeof ctrl?.cancel === 'function') {
            ctrl.cancel();
        }
    });
    activeRollControls.clear();
}

function initReveal() {
    const elements = Array.from(document.querySelectorAll('[data-reveal]'));
    if (elements.length === 0) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-revealed'));
        return;
    }

    const pending = [];
    const revealThreshold = window.innerHeight * 0.94;

    elements.forEach((element) => {
        if (element.classList.contains('is-revealed')) {
            return;
        }

        if (element.getBoundingClientRect().top <= revealThreshold) {
            element.classList.add('is-revealed');
            return;
        }

        pending.push(element);
    });

    if (pending.length === 0) {
        return;
    }

    revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.08,
            rootMargin: '0px 0px -32px 0px',
        },
    );

    pending.forEach((element) => revealObserver.observe(element));
}

function initStagger() {
    const groups = Array.from(document.querySelectorAll('[data-stagger]'));
    if (groups.length === 0) {
        return;
    }

    groups.forEach((group) => {
        Array.from(group.children).forEach((child, index) => {
            child.style.setProperty('--stagger-i', String(Math.min(index, 8)));
        });
    });

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        groups.forEach((group) => group.classList.add('is-revealed'));
        return;
    }

    const pending = [];
    const revealThreshold = window.innerHeight * 0.94;

    groups.forEach((group) => {
        if (group.classList.contains('is-revealed')) {
            return;
        }

        if (group.getBoundingClientRect().top <= revealThreshold) {
            group.classList.add('is-revealed');
            return;
        }

        pending.push(group);
    });

    if (pending.length === 0) {
        return;
    }

    staggerObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.06,
            rootMargin: '0px 0px -24px 0px',
        },
    );

    pending.forEach((group) => staggerObserver.observe(group));
}

function animateCounter(element) {
    if (element.dataset.counterDone === '1') {
        return;
    }

    const rawTarget = Number(element.dataset.counter);
    if (!Number.isFinite(rawTarget)) {
        return;
    }

    const prefix = element.dataset.counterPrefix ?? '';
    const suffix = element.dataset.counterSuffix ?? '';
    const target = Math.max(0, Math.round(rawTarget));

    if (prefersReducedMotion() || target === 0) {
        element.textContent = `${prefix}${idNumberFormat.format(target)}${suffix}`;
        element.dataset.counterDone = '1';
        return;
    }

    const duration = 680;
    const startedAt = performance.now();
    element.dataset.counterDone = '1';

    let frameId = null;

    const tick = (now) => {
        if (frameId !== null) {
            activeCounterFrames.delete(frameId);
        }

        const elapsed = Math.min((now - startedAt) / duration, 1);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        const current = Math.round(target * eased);
        element.textContent = `${prefix}${idNumberFormat.format(current)}${suffix}`;

        if (elapsed < 1) {
            frameId = requestAnimationFrame(tick);
            activeCounterFrames.add(frameId);
        }
    };

    frameId = requestAnimationFrame(tick);
    activeCounterFrames.add(frameId);
}

function initCounters() {
    const counters = Array.from(document.querySelectorAll('[data-counter]'));
    if (counters.length === 0) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        counters.forEach(animateCounter);
        return;
    }

    counterObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                animateCounter(entry.target);
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.4 },
    );

    counters.forEach((counter) => {
        if (counter.dataset.counterDone !== '1') {
            counterObserver.observe(counter);
        }
    });
}

function initSpotlight() {
    const cards = Array.from(document.querySelectorAll('[data-spotlight]'));
    if (cards.length === 0) {
        return;
    }

    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    cards.forEach((card) => {
        if (card.dataset.spotlightBound === '1') {
            return;
        }

        card.dataset.spotlightBound = '1';
        card.addEventListener(
            'pointermove',
            (event) => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
                card.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
            },
            { passive: true },
        );
    });
}

function initPushBack() {
    const heroes = Array.from(document.querySelectorAll('[data-pushback]'));
    if (heroes.length === 0 || prefersReducedMotion()) {
        return;
    }

    heroes.forEach((hero) => {
        const surface = hero.querySelector('[data-pushback-surface]') ?? hero;
        const scrim = hero.querySelector('[data-pushback-scrim]');

        const surfaceAnim = animate(
            surface,
            {
                transform: ['scale(1) translateY(0px)', 'scale(0.96) translateY(28px)'],
            },
            { ease: 'linear' },
        );

        const cancelSurface = scroll(surfaceAnim, {
            target: hero,
            offset: ['start start', 'end start'],
        });

        pushBackCleanups.push(() => {
            cancelSurface();
            surfaceAnim.cancel();
        });

        if (scrim !== null) {
            const scrimAnim = animate(
                scrim,
                { opacity: [0, 0.34] },
                { ease: 'linear' },
            );

            const cancelScrim = scroll(scrimAnim, {
                target: hero,
                offset: ['start start', 'end start'],
            });

            pushBackCleanups.push(() => {
                cancelScrim();
                scrimAnim.cancel();
            });
        }
    });
}

function initStackDeck() {
    const decks = Array.from(document.querySelectorAll('.aqila-stack-deck'));
    if (decks.length === 0 || prefersReducedMotion()) {
        return;
    }

    const mobileQuery = window.matchMedia('(max-width: 767px)');
    let frameId = null;

    const resetDeck = () => {
        decks.forEach((deck) => {
            Array.from(deck.querySelectorAll('.aqila-stack-card')).forEach((card) => {
                card.style.removeProperty('transform');
                card.style.removeProperty('opacity');
            });
        });
    };

    const update = () => {
        frameId = null;
        if (!mobileQuery.matches) {
            resetDeck();
            return;
        }

        decks.forEach((deck) => {
            const cards = Array.from(deck.querySelectorAll('.aqila-stack-card'));
            for (let i = 0; i < cards.length; i += 1) {
                const card = cards[i];
                const nextCard = cards[i + 1];
                if (!nextCard) {
                    card.style.removeProperty('transform');
                    card.style.removeProperty('opacity');
                    continue;
                }

                const stickyTop = parseFloat(window.getComputedStyle(card).top) || 88;
                const cardHeight = Math.max(card.offsetHeight, 1);
                const nextTop = nextCard.getBoundingClientRect().top;
                const overlap = Math.min(Math.max((stickyTop + cardHeight - nextTop) / (cardHeight * 0.9), 0), 1);

                if (overlap <= 0.005) {
                    card.style.removeProperty('transform');
                    card.style.removeProperty('opacity');
                    continue;
                }

                const scale = 1 - overlap * 0.045;
                const opacity = 1 - overlap * 0.14;
                card.style.transform = `scale(${scale.toFixed(4)})`;
                card.style.opacity = opacity.toFixed(3);
            }
        });
    };

    const scheduleUpdate = () => {
        if (frameId === null) {
            frameId = requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
    update();

    stackDeckCleanup = () => {
        window.removeEventListener('scroll', scheduleUpdate);
        window.removeEventListener('resize', scheduleUpdate);
        if (frameId !== null) {
            cancelAnimationFrame(frameId);
            frameId = null;
        }
        resetDeck();
    };
}

function formatRupiah(amount) {
    return `Rp ${idNumberFormat.format(Math.round(amount))}`;
}

function initRollCurrency() {
    if (!('MutationObserver' in window)) {
        return;
    }

    const getTargetEl = (el) => el.querySelector('span') ?? el;

    const syncInitial = (el) => {
        if (el.dataset.rollCurrent !== undefined) {
            return;
        }
        const raw = el.dataset.rollCurrency;
        if (raw === undefined || raw.trim() === '') {
            return;
        }
        const nextVal = Number(raw);
        if (!Number.isFinite(nextVal)) {
            return;
        }
        el.dataset.rollCurrent = String(Math.round(nextVal));
        getTargetEl(el).textContent = formatRupiah(nextVal);
    };

    const animateTo = (el) => {
        const raw = el.dataset.rollCurrency;
        if (raw === undefined || raw.trim() === '') {
            return;
        }
        const targetVal = Number(raw);
        if (!Number.isFinite(targetVal)) {
            return;
        }

        const target = Math.round(targetVal);
        const prevRaw = Number(el.dataset.rollCurrent);
        const startVal = Number.isFinite(prevRaw) ? prevRaw : target;

        if (startVal === target) {
            return;
        }

        const prevCtrl = activeRollControls.get(el);
        if (prevCtrl) {
            if (typeof prevCtrl.stop === 'function') {
                prevCtrl.stop();
            } else if (typeof prevCtrl.cancel === 'function') {
                prevCtrl.cancel();
            }
            activeRollControls.delete(el);
        }

        const displayEl = getTargetEl(el);

        if (prefersReducedMotion()) {
            el.dataset.rollCurrent = String(target);
            displayEl.textContent = formatRupiah(target);
            return;
        }

        const controls = animate(startVal, target, {
            duration: 0.42,
            ease: [0.22, 1, 0.36, 1],
            onUpdate: (latest) => {
                const rounded = Math.round(latest);
                el.dataset.rollCurrent = String(rounded);
                displayEl.textContent = formatRupiah(rounded);
            },
            onComplete: () => {
                el.dataset.rollCurrent = String(target);
                displayEl.textContent = formatRupiah(target);
                activeRollControls.delete(el);
            },
        });

        activeRollControls.set(el, controls);
    };

    document.querySelectorAll('[data-roll-currency]').forEach(syncInitial);

    rollCurrencyObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach((node) => {
                    if (!(node instanceof Element)) {
                        return;
                    }
                    if (node.hasAttribute('data-roll-currency')) {
                        syncInitial(node);
                    }
                    node.querySelectorAll('[data-roll-currency]').forEach(syncInitial);
                });
                return;
            }

            if (
                mutation.type === 'attributes'
                && mutation.attributeName === 'data-roll-currency'
                && mutation.target instanceof Element
                && mutation.target.hasAttribute('data-roll-currency')
            ) {
                animateTo(mutation.target);
            }
        });
    });

    rollCurrencyObserver.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['data-roll-currency'],
    });
}

function initAqilaEffects() {
    cleanupAqilaEffects();
    document.documentElement.classList.add('aqila-js');
    initReveal();
    initStagger();
    initCounters();
    initSpotlight();
    initPushBack();
    initRollCurrency();
    initStackDeck();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAqilaEffects, { once: true });
} else {
    initAqilaEffects();
}

document.addEventListener('livewire:navigating', cleanupAqilaEffects);
document.addEventListener('livewire:navigated', initAqilaEffects);
