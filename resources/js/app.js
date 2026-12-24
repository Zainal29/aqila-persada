let revealObserver = null;

function initReveal() {
    if (revealObserver !== null) {
        revealObserver.disconnect();
        revealObserver = null;
    }

    const elements = Array.from(document.querySelectorAll('[data-reveal]'));
    if (elements.length === 0) {
        return;
    }

    document.documentElement.classList.add('aqila-js');

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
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

function initAqilaEffects() {
    initReveal();
    initSpotlight();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAqilaEffects, { once: true });
} else {
    initAqilaEffects();
}

document.addEventListener('livewire:navigated', initAqilaEffects);
