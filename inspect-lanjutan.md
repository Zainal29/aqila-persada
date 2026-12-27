## resources/views/partials/head.blade.php
```
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
@stack('meta')

@php
    $aqilaAppName = (string) config('app.name', 'Aqila Persada');
    $aqilaSectionTitle = trim((string) $__env->yieldContent('title'));
    $aqilaPageTitle = $aqilaSectionTitle !== ''
        ? html_entity_decode($aqilaSectionTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8')
        : (filled($title ?? null) ? trim((string) $title) : '');
    $aqilaTitleHasBrand = $aqilaPageTitle !== '' && (
        str_contains(mb_strtolower($aqilaPageTitle), mb_strtolower($aqilaAppName))
        || str_contains(mb_strtolower($aqilaPageTitle), 'aqila persada')
    );
@endphp
<title>{{ $aqilaPageTitle === '' ? $aqilaAppName : ($aqilaTitleHasBrand ? $aqilaPageTitle : $aqilaPageTitle.' - '.$aqilaAppName) }}</title>

<link rel="icon" href="/favicon.ico?v=2" sizes="any">
<link rel="icon" href="/favicon.png?v=2" type="image/png" sizes="64x64">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
<script>
    document.documentElement.classList.remove('dark');
    try {
        window.localStorage.removeItem('flux.appearance');
        window.localStorage.removeItem('aqila.appearance.initialized');
    } catch {}
</script>
```

## resources/views/pages/settings/⚡appearance.blade.php
```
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
```

## resources/css/app.css
```
@import 'tailwindcss';
@import '../../vendor/livewire/flux/dist/flux.css';

@source '../views';
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../vendor/livewire/flux-pro/stubs/**/*.blade.php';
@source '../../vendor/livewire/flux/stubs/**/*.blade.php';

@custom-variant dark (&:where(.dark, .dark *));

@theme {
    --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji';
    --font-display: 'Bricolage Grotesque', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    --font-body: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;

    --color-aqila-purple: #a340bf;
    --color-deep-violet: #6b2380;
    --color-deep-ink: #2b1335;
    --color-soft-lavender: #f4e9f7;
    --color-persada-green: #5cbf40;
    --color-persada-green-ink: #276318;
    --color-light-mint: #e9f7e4;
    --color-ink-slate: #1e1b24;
    --color-lavender-gray: #f8f6fb;
    --color-surface-subtle: #f3eff7;
    --color-muted-border: #dfd9e7;

    --color-zinc-50: #fafafa;
    --color-zinc-100: #f5f5f5;
    --color-zinc-200: #e5e5e5;
    --color-zinc-300: #d4d4d4;
    --color-zinc-400: #a3a3a3;
    --color-zinc-500: #737373;
    --color-zinc-600: #525252;
    --color-zinc-700: #404040;
    --color-zinc-800: #262626;
    --color-zinc-900: #171717;
    --color-zinc-950: #0a0a0a;

    --color-accent: var(--color-deep-violet);
    --color-accent-content: var(--color-deep-violet);
    --color-accent-foreground: var(--color-white);
}


@layer base {
    *,
    ::after,
    ::before,
    ::backdrop,
    ::file-selector-button {
        border-color: var(--color-gray-200, currentColor);
    }

    body.aqila-public :is(h1, h2, h3) {
        font-family: var(--font-display);
    }
}

.hero-showcase-gradient {
    background:
        radial-gradient(circle at 88% 18%, rgb(163 64 191 / 0.30) 0%, transparent 46%),
        radial-gradient(circle at 12% 96%, rgb(43 19 53 / 0.65) 0%, transparent 50%),
        linear-gradient(145deg, #2b1335 0%, #4e1960 54%, #6b2380 100%);
}

/* aqila-marquee:start */
@keyframes aqila-marquee-scroll {
    from {
        transform: translateX(0);
    }

    to {
        transform: translateX(-100%);
    }
}

.aqila-marquee {
    display: flex;
    overflow: hidden;
    -webkit-mask-image: linear-gradient(to right, transparent, #000 1.5rem, #000 calc(100% - 1.5rem), transparent);
    mask-image: linear-gradient(to right, transparent, #000 1.5rem, #000 calc(100% - 1.5rem), transparent);
}

.aqila-marquee-group {
    display: flex;
    flex: 0 0 auto;
    min-width: 100%;
    align-items: center;
    justify-content: space-around;
    gap: 3rem;
    padding-inline: 1.5rem;
    white-space: nowrap;
    will-change: transform;
    animation: aqila-marquee-scroll 22s linear infinite;
}

.aqila-marquee:hover .aqila-marquee-group,
.aqila-marquee:focus-within .aqila-marquee-group {
    animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
    .aqila-marquee {
        -webkit-mask-image: none;
        mask-image: none;
    }

    .aqila-marquee-group {
        width: 100%;
        min-width: 0;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.5rem 1.5rem;
        padding-inline: 0;
        white-space: normal;
        will-change: auto;
        animation: none;
    }

    .aqila-marquee-group[aria-hidden='true'] {
        display: none;
    }
}
/* aqila-marquee:end */

/* aqila-motion:start */
@layer base {
    html {
        scroll-padding-top: 6rem;
    }

    @media (prefers-reduced-motion: no-preference) {
        html {
            scroll-behavior: smooth;
        }
    }
}

@keyframes aqila-aurora-drift {
    0% {
        transform: translate3d(-4%, -3%, 0) scale(1);
    }

    50% {
        transform: translate3d(5%, 3%, 0) scale(1.08);
    }

    100% {
        transform: translate3d(-2%, 5%, 0) scale(1.03);
    }
}

@keyframes aqila-rise {
    from {
        opacity: 0;
        translate: 0 16px;
    }

    to {
        opacity: 1;
        translate: 0 0;
    }
}

@keyframes aqila-scroll-progress {
    from {
        transform: scaleX(0);
    }

    to {
        transform: scaleX(1);
    }
}

@keyframes aqila-expand-in {
    from {
        opacity: 0.78;
        transform: scale(0.94);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.hero-aurora {
    position: relative;
    overflow: hidden;
    isolation: isolate;
}

.hero-aurora > div.relative {
    z-index: 1;
}

@media (prefers-reduced-motion: no-preference) {
    .hero-aurora::before {
        content: '';
        position: absolute;
        inset: -25%;
        z-index: 0;
        pointer-events: none;
        background:
            radial-gradient(circle at 24% 26%, rgb(163 64 191 / 0.24) 0%, transparent 48%),
            radial-gradient(circle at 72% 18%, rgb(255 255 255 / 0.10) 0%, transparent 38%);
        will-change: transform;
        animation: aqila-aurora-drift 24s ease-in-out infinite alternate;
    }

    .aqila-hero-in {
        animation: aqila-rise 540ms cubic-bezier(0.22, 1, 0.36, 1) var(--in-delay, 0ms) backwards;
    }

    html.aqila-js [data-reveal] {
        transition:
            opacity 520ms cubic-bezier(0.22, 1, 0.36, 1),
            translate 520ms cubic-bezier(0.22, 1, 0.36, 1);
        transition-delay: var(--reveal-delay, 0ms);
    }

    html.aqila-js [data-reveal]:not(.is-revealed) {
        opacity: 0;
        translate: 0 18px;
    }

    html.aqila-js [data-reveal].is-revealed {
        transition-delay: 0ms;
    }

    html.aqila-js [data-stagger]:not(.is-revealed) > * {
        opacity: 0;
        translate: 0 16px;
    }

    html.aqila-js [data-stagger].is-revealed > * {
        animation: aqila-rise 480ms cubic-bezier(0.22, 1, 0.36, 1) calc(var(--stagger-i, 0) * 40ms) backwards;
    }
}

@supports (animation-timeline: scroll()) {
    @media (prefers-reduced-motion: no-preference) {
        body.aqila-public::before {
            content: '';
            position: fixed;
            inset: 0 0 auto 0;
            z-index: 60;
            height: 3px;
            pointer-events: none;
            transform-origin: left center;
            background: linear-gradient(90deg, var(--color-aqila-purple), var(--color-persada-green));
            animation: aqila-scroll-progress linear both;
            animation-timeline: scroll(root);
        }
    }
}

@keyframes aqila-nav-out {
    to {
        opacity: 0;
        translate: 0 -8px;
    }
}

@keyframes aqila-nav-in {
    from {
        opacity: 0;
        translate: 0 10px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    ::view-transition-old(livewire-navigate) {
        animation: aqila-nav-out 150ms cubic-bezier(0.4, 0, 1, 1) both;
    }

    ::view-transition-new(livewire-navigate) {
        animation: aqila-nav-in 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    html:active-view-transition-type(navigate)::view-transition-old(livewire-navigate) {
        animation: aqila-nav-out 150ms cubic-bezier(0.4, 0, 1, 1) both;
    }

    html:active-view-transition-type(navigate)::view-transition-new(livewire-navigate) {
        animation: aqila-nav-in 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }
}

@keyframes aqila-enter-up {
    from {
        opacity: 0;
        translate: 0 14px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .aqila-enter {
        animation: aqila-enter-up 420ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
        animation-delay: calc(min(var(--enter-i, 0), 8) * 40ms);
    }
}

@media print {
    .aqila-enter {
        animation: none !important;
    }
}

@supports (animation-timeline: view()) {
    @media (prefers-reduced-motion: no-preference) {
        .aqila-expand-panel {
            transform-origin: center bottom;
            animation: aqila-expand-in linear both;
            animation-timeline: view();
            animation-range: entry 0% cover 42%;
        }
    }
}

@media (max-width: 767px) {
    .aqila-stack-deck .aqila-stack-card {
        position: sticky;
        top: calc(5.5rem + var(--stack-i, 0) * 1.15rem);
        z-index: calc(10 + var(--stack-i, 0));
        transform-origin: top center;
        box-shadow: 0 14px 28px -18px rgb(30 27 36 / 0.34);
    }
}

@layer components {
    @media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
        .aqila-card-lift {
            transition:
                translate 280ms cubic-bezier(0.34, 1.56, 0.64, 1),
                box-shadow 240ms ease,
                border-color 220ms ease;
        }

        .aqila-card-lift:hover {
            translate: 0 -4px;
        }
    }
}


.aqila-btn-sheen {
    position: relative;
    overflow: hidden;
}

@media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
    .aqila-btn-sheen::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(115deg, transparent 25%, rgb(255 255 255 / 0.35) 50%, transparent 75%);
        transform: translateX(-125%);
        transition: transform 560ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .aqila-btn-sheen:hover::after {
        transform: translateX(125%);
    }
}

@supports (interpolate-size: allow-keywords) {
    @media (prefers-reduced-motion: no-preference) {
        .aqila-faq-item {
            interpolate-size: allow-keywords;
        }

        .aqila-faq-item::details-content {
            height: 0;
            opacity: 0;
            overflow: clip;
            transition:
                height 280ms cubic-bezier(0.22, 1, 0.36, 1),
                opacity 220ms ease,
                content-visibility 280ms allow-discrete;
        }

        .aqila-faq-item[open]::details-content {
            height: auto;
            opacity: 1;
        }
    }
}

@media print {
    body.aqila-public::before {
        display: none !important;
    }

    html.aqila-js [data-reveal]:not(.is-revealed),
    html.aqila-js [data-stagger]:not(.is-revealed) > *,
    .aqila-hero-in,
    .aqila-expand-panel {
        opacity: 1 !important;
        translate: none !important;
        transform: none !important;
        animation: none !important;
    }
}

.aqila-spotlight {
    position: relative;
    overflow: hidden;
    isolation: isolate;
}

.aqila-spotlight > * {
    position: relative;
    z-index: 1;
}

@media (hover: hover) and (pointer: fine) {
    .aqila-spotlight::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: 0;
        border-radius: inherit;
        pointer-events: none;
        opacity: 0;
        background: radial-gradient(
            300px circle at var(--spot-x, 50%) var(--spot-y, 50%),
            rgb(163 64 191 / 0.09),
            transparent 72%
        );
        transition: opacity 220ms ease;
    }

    .dark .aqila-spotlight::before {
        background: radial-gradient(
            300px circle at var(--spot-x, 50%) var(--spot-y, 50%),
            rgb(201 142 224 / 0.15),
            transparent 72%
        );
    }

    .aqila-spotlight:hover::before {
        opacity: 1;
    }
}

.aqila-hero-grid {
    background-image:
        linear-gradient(to right, rgb(255 255 255 / 0.06) 1px, transparent 1px),
        linear-gradient(to bottom, rgb(255 255 255 / 0.06) 1px, transparent 1px);
    background-size: 40px 40px;
    -webkit-mask-image: radial-gradient(ellipse 80% 75% at 72% 45%, #000 30%, transparent 100%);
    mask-image: radial-gradient(ellipse 80% 75% at 72% 45%, #000 30%, transparent 100%);
}

.aqila-seamless-fade {
    background: linear-gradient(to bottom, transparent 0%, var(--color-lavender-gray) 100%);
}

.aqila-morph-btn {
    display: inline-grid;
    place-items: center;
}

.aqila-morph-btn > .aqila-morph-idle,
.aqila-morph-btn > .aqila-morph-busy {
    grid-area: 1 / 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    white-space: nowrap;
    transition:
        opacity 180ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.aqila-morph-btn > .aqila-morph-busy {
    opacity: 0;
    transform: translateY(6px) scale(0.94);
    pointer-events: none;
}

.aqila-morph-btn[data-loading] > .aqila-morph-idle,
button[data-loading] .aqila-morph-btn > .aqila-morph-idle {
    opacity: 0;
    transform: translateY(-6px) scale(0.94);
    pointer-events: none;
}

.aqila-morph-btn[data-loading] > .aqila-morph-busy,
button[data-loading] .aqila-morph-btn > .aqila-morph-busy {
    opacity: 1;
    transform: translateY(0) scale(1);
}

@media (prefers-reduced-motion: reduce) {
    .aqila-morph-btn > .aqila-morph-idle,
    .aqila-morph-btn > .aqila-morph-busy {
        transition: opacity 120ms ease;
        transform: none !important;
    }
}
/* aqila-motion:end */

[data-flux-field]:not(ui-radio, ui-checkbox) {
    @apply grid gap-2;
}

[data-flux-label] {
    @apply !mb-0 !leading-tight;
}

input:focus[data-flux-control],
textarea:focus[data-flux-control],
select:focus[data-flux-control] {
    @apply outline-hidden ring-2 ring-accent ring-offset-2 ring-offset-accent-foreground;
}

@layer base {
    :root {
        color-scheme: light;
    }
}

/* aqila-autofill:start */
input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus,
textarea:-webkit-autofill,
textarea:-webkit-autofill:hover,
textarea:-webkit-autofill:focus,
select:-webkit-autofill,
select:-webkit-autofill:hover,
select:-webkit-autofill:focus {
    -webkit-text-fill-color: #1e1b24;
    caret-color: #1e1b24;
    -webkit-box-shadow: 0 0 0 1000px #f7f4fa inset;
    box-shadow: 0 0 0 1000px #f7f4fa inset;
}

.dark input:-webkit-autofill,
.dark input:-webkit-autofill:hover,
.dark input:-webkit-autofill:focus,
.dark textarea:-webkit-autofill,
.dark textarea:-webkit-autofill:hover,
.dark textarea:-webkit-autofill:focus,
.dark select:-webkit-autofill,
.dark select:-webkit-autofill:hover,
.dark select:-webkit-autofill:focus {
    -webkit-text-fill-color: #f1edf7;
    caret-color: #f1edf7;
    -webkit-box-shadow: 0 0 0 1000px #241d2e inset;
    box-shadow: 0 0 0 1000px #241d2e inset;
}
/* aqila-autofill:end */

/* solar-icons-duotone-aqila */
:root {
    --solar-secondary-opacity: 0.36;
}

.solar-duo-brand {
    --solar-secondary-color: #5cbf40;
    --solar-secondary-opacity: 0.78;
}

.solar-duo-violet {
    --solar-secondary-color: #6b2380;
    --solar-secondary-opacity: 0.72;
}

```

## resources/js/app.js
```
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

    const tick = (now) => {
        const elapsed = Math.min((now - startedAt) / duration, 1);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        const current = Math.round(target * eased);
        element.textContent = `${prefix}${idNumberFormat.format(current)}${suffix}`;

        if (elapsed < 1) {
            const frameId = requestAnimationFrame(tick);
            activeCounterFrames.add(frameId);
        }
    };

    const frameId = requestAnimationFrame(tick);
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
    const elements = Array.from(document.querySelectorAll('[data-roll-currency]'));
    if (elements.length === 0 || !('MutationObserver' in window)) {
        return;
    }

    const getTargetEl = (el) => el.querySelector('span') ?? el;

    elements.forEach((el) => {
        const nextVal = Number(el.dataset.rollCurrency);
        if (!Number.isFinite(nextVal)) {
            return;
        }
        el.dataset.rollCurrent = String(Math.round(nextVal));
        getTargetEl(el).textContent = formatRupiah(nextVal);
    });

    rollCurrencyObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type !== 'attributes' || mutation.attributeName !== 'data-roll-currency') {
                return;
            }

            const el = mutation.target;
            const targetVal = Number(el.dataset.rollCurrency);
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
        });
    });

    elements.forEach((el) => {
        rollCurrencyObserver.observe(el, {
            attributes: true,
            attributeFilter: ['data-roll-currency'],
        });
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

```

## resources/js/booking-map.js
```
import 'maplibre-gl/dist/maplibre-gl.css';
import { FullscreenControl, LngLatBounds, Map, Marker, NavigationControl, Popup, ScaleControl, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const STREET_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

const SATELLITE_STYLE = {
    version: 8,
    glyphs: 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf',
    sources: {
        'esri-imagery': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, Vantor, Earthstar Geographics, and the GIS User Community',
        },
        openmaptiles: {
            type: 'vector',
            url: 'https://tiles.openfreemap.org/planet',
            attribution: 'OpenFreeMap © OpenMapTiles, data from OpenStreetMap',
        },
    },
    layers: [
        {
            id: 'esri-imagery-layer',
            type: 'raster',
            source: 'esri-imagery',
        },
        {
            id: 'sat-road-labels',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'transportation_name',
            minzoom: 13,
            filter: ['has', 'name'],
            layout: {
                'symbol-placement': 'line',
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 13, 10, 17, 13],
                'text-max-angle': 30,
            },
            paint: {
                'text-color': '#ffffff',
                'text-halo-color': 'rgba(15, 23, 42, 0.9)',
                'text-halo-width': 1.5,
            },
        },
        {
            id: 'sat-place-labels',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'place',
            minzoom: 9,
            filter: ['has', 'name'],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Bold'],
                'text-size': [
                    'match',
                    ['get', 'class'],
                    ['city', 'town'], 14,
                    ['suburb', 'village'], 12.5,
                    11.5,
                ],
                'text-max-width': 9,
            },
            paint: {
                'text-color': '#f8fafc',
                'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                'text-halo-width': 1.8,
            },
        },
        {
            id: 'sat-poi-dots-major',
            type: 'circle',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 14,
            filter: ['all', ['has', 'name'], ['<=', ['coalesce', ['get', 'rank'], 99], 10]],
            paint: {
                'circle-radius': 4,
                'circle-color': [
                    'match',
                    ['get', 'class'],
                    ['school', 'college', 'library'], '#a855f7',
                    'hospital', '#ef4444',
                    ['park', 'cemetery'], '#22c55e',
                    ['shop', 'grocery', 'fast_food', 'cafe', 'bar'], '#f97316',
                    ['bus', 'railway', 'lodging', 'fuel'], '#38bdf8',
                    '#facc15',
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 1.5,
            },
        },
        {
            id: 'sat-poi-labels-major',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 14,
            filter: ['all', ['has', 'name'], ['<=', ['coalesce', ['get', 'rank'], 99], 10]],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 14, 10.5, 17, 12],
                'text-offset': [0, 0.65],
                'text-anchor': 'top',
                'text-max-width': 10,
            },
            paint: {
                'text-color': '#fef08a',
                'text-halo-color': 'rgba(15, 23, 42, 0.95)',
                'text-halo-width': 1.6,
            },
        },
        {
            id: 'sat-poi-dots-detail',
            type: 'circle',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 16,
            filter: ['all', ['has', 'name'], ['>', ['coalesce', ['get', 'rank'], 99], 10]],
            paint: {
                'circle-radius': 3.5,
                'circle-color': [
                    'match',
                    ['get', 'class'],
                    ['school', 'college', 'library'], '#a855f7',
                    'hospital', '#ef4444',
                    ['park', 'cemetery'], '#22c55e',
                    ['shop', 'grocery', 'fast_food', 'cafe', 'bar'], '#f97316',
                    ['bus', 'railway', 'lodging', 'fuel'], '#38bdf8',
                    '#facc15',
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 1.2,
            },
        },
        {
            id: 'sat-poi-labels-detail',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 16,
            filter: ['all', ['has', 'name'], ['>', ['coalesce', ['get', 'rank'], 99], 10]],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': 11,
                'text-offset': [0, 0.6],
                'text-anchor': 'top',
                'text-max-width': 10,
            },
            paint: {
                'text-color': '#f1f5f9',
                'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                'text-halo-width': 1.5,
            },
        },
        {
            id: 'sat-housenumber',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'housenumber',
            minzoom: 17,
            filter: ['has', 'housenumber'],
            layout: {
                'text-field': ['get', 'housenumber'],
                'text-font': ['Noto Sans Regular'],
                'text-size': 9.5,
            },
            paint: {
                'text-color': 'rgba(255, 255, 255, 0.85)',
                'text-halo-color': 'rgba(15, 23, 42, 0.85)',
                'text-halo-width': 1.2,
            },
        },
    ],
};

window.bookingDistanceMap = (config = {}) => ({
    map: null,
    mapLoaded: false,
    mapStyle: config.defaultStyle === 'street' ? 'street' : 'satellite',
    originMarker: null,
    studentMarker: null,
    userLocationMarker: null,
    originLat: config.originLat ?? null,
    originLng: config.originLng ?? null,
    originLabel: config.originLabel ?? 'Titik asal',
    originMapsUrl: config.originMapsUrl ?? null,
    distanceBadgeMarker: null,
    isDraggingPin: false,
    _styleReady: false,
    _overlayTopEl: null,
    _overlayBottomEl: null,
    _hudTextEl: null,
    _hudBadgeEl: null,
    _hudCopyBtn: null,
    _fitBtn: null,
    _homeBtn: null,
    _copyTimer: null,
    _hasInitialFitted: false,
    studentLat: config.studentLat ?? null,
    studentLng: config.studentLng ?? null,
    mapError: false,
    hasOrigin: false,
    locating: false,
    locationError: '',
    locationStatus: '',
    _onOriginUpdated: null,
    _onCoordinatesUpdated: null,
    _resizeObserver: null,
    _destroyed: false,

    init() {
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        this._onOriginUpdated = (event) => {
            this.updateOrigin(event.detail ?? {});
        };

        this._onCoordinatesUpdated = (event) => {
            const detail = event.detail ?? {};
            this.updateStudentPin(detail.lat ?? null, detail.lng ?? null, true);
        };

        window.addEventListener('booking-origin-updated', this._onOriginUpdated);
        window.addEventListener('booking-coordinates-updated', this._onCoordinatesUpdated);

        this.$nextTick(() => this.mountMap());
    },

    isValidCoord(lat, lng) {
        if (
            lat === null ||
            lat === undefined ||
            lng === null ||
            lng === undefined ||
            typeof lat === 'boolean' ||
            typeof lng === 'boolean' ||
            String(lat).trim() === '' ||
            String(lng).trim() === ''
        ) {
            return false;
        }

        const numLat = Number(lat);
        const numLng = Number(lng);

        return (
            Number.isFinite(numLat) &&
            Number.isFinite(numLng) &&
            numLat >= -90 &&
            numLat <= 90 &&
            numLng >= -180 &&
            numLng <= 180
        );
    },

    getActiveStyle() {
        return this.mapStyle === 'satellite' ? SATELLITE_STYLE : STREET_STYLE;
    },

    setMapStyle(mode) {
        if (!['satellite', 'street'].includes(mode) || mode === this.mapStyle) {
            return;
        }

        this.mapStyle = mode;
        this.mapError = false;

        if (this.map) {
            this._styleReady = false;
            this.map.setStyle(this.getActiveStyle());
        }
    },

    mountMap() {
        this.ensureMarkerLayerStyles();
        const container = this.$refs.mapContainer;

        if (!container || !this.hasOrigin) {
            return;
        }

        if (this.map) {
            this.map.resize();

            return;
        }

        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);
        const initialCenter = hasStudent
            ? [Number(this.studentLng), Number(this.studentLat)]
            : [Number(this.originLng), Number(this.originLat)];

        try {
            this.mapLoaded = false;
            this.map = new Map({
                container,
                style: this.getActiveStyle(),
                center: initialCenter,
                zoom: hasStudent ? 16 : 15,
                maxZoom: 19,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');
            this.map.addControl(new FullscreenControl({ container }), 'top-right');
            this.map.addControl(new ScaleControl({ maxWidth: 110, unit: 'metric' }), 'bottom-right');
            this.mountMapOverlay(container);

            if (typeof ResizeObserver !== 'undefined') {
                this._resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this._resizeObserver.observe(container);
            }

            this.map.on('style.load', () => {
                this._styleReady = true;
                this.renderRouteLine();
            });

            this.map.on('load', () => {
                this.mapLoaded = true;
                this._styleReady = true;
                this.mapError = false;
                this.renderOriginMarker();

                if (this.isValidCoord(this.studentLat, this.studentLng)) {
                    this.updateStudentPin(Number(this.studentLat), Number(this.studentLng), false);

                    if (!this._hasInitialFitted) {
                        const dist = this.computeStraightDistanceMeters(
                            this.originLat,
                            this.originLng,
                            this.studentLat,
                            this.studentLng,
                        );
                        if (dist > 400) {
                            this.fitAllPoints(false);
                        }
                        this._hasInitialFitted = true;
                    }
                }

                this.renderRouteLine();
                this.updateCoordHud();
            });

            this.map.on('error', (event) => {
                const isSingleTileError = this.mapLoaded && Boolean(event?.tile || event?.sourceId);

                if (isSingleTileError) {
                    console.warn('Map tile error:', event);

                    return;
                }

                this.mapError = true;
            });

            this.map.on('click', (event) => {
                if (event.originalEvent?.target?.closest?.('.maplibregl-marker') || event.originalEvent?.target?.closest?.('.maplibregl-popup') || event.originalEvent?.target?.closest?.('.aqila-map-overlay')) {
                    return;
                }

                const lat = Number(event.lngLat.lat.toFixed(7));
                const lng = Number(event.lngLat.lng.toFixed(7));

                this.locationError = '';
                this.locationStatus = 'Pin rumah ditempatkan. Geser pin oranye jika perlu penyesuaian.';
                this.updateStudentPin(lat, lng, false);
                this.$wire.setCoordinates(lat, lng);
            });
        } catch {
            this.mapError = true;
        }
    },

    useCurrentLocation() {
        this.locationError = '';
        this.locationStatus = '';

        if (!navigator.geolocation) {
            this.locationError = 'Browser ini tidak mendukung deteksi lokasi GPS. Klik peta atau isi koordinat manual.';

            return;
        }

        if (!window.isSecureContext) {
            this.locationError = 'Deteksi lokasi butuh HTTPS atau localhost. Buka lewat HTTPS/localhost atau klik peta manual.';

            return;
        }

        this.locating = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                if (this._destroyed) {
                    return;
                }

                this.locating = false;

                const lat = Number(position.coords.latitude.toFixed(7));
                const lng = Number(position.coords.longitude.toFixed(7));

                if (!this.isValidCoord(lat, lng)) {
                    this.locationError = 'Koordinat dari perangkat tidak valid. Silakan klik peta manual.';

                    return;
                }

                const accuracy = Number.isFinite(position.coords.accuracy)
                    ? Math.round(position.coords.accuracy)
                    : null;

                this.renderUserLocationMarker(lat, lng);
                this.updateStudentPin(lat, lng, true, 16);
                this.$wire.setCoordinates(lat, lng);

                this.locationStatus = accuracy !== null
                    ? `Lokasi terdeteksi (±${accuracy} m). Geser pin oranye jika titik rumah perlu disesuaikan.`
                    : 'Lokasi terdeteksi. Geser pin oranye jika titik rumah perlu disesuaikan.';
            },
            (error) => {
                if (this._destroyed) {
                    return;
                }

                this.locating = false;

                if (error.code === error.PERMISSION_DENIED) {
                    this.locationError = 'Izin lokasi ditolak di browser. Aktifkan izin lokasi lalu coba lagi.';
                } else if (error.code === error.TIMEOUT) {
                    this.locationError = 'Waktu pencarian lokasi habis. Pastikan GPS aktif lalu coba lagi.';
                } else {
                    this.locationError = 'Lokasi saat ini belum bisa dideteksi. Klik peta atau isi koordinat manual.';
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 30000,
            },
        );
    },

    isSafeHttpUrl(url) {
        if (typeof url !== 'string' || url.trim() === '') {
            return false;
        }

        try {
            const parsed = new URL(url, window.location.origin);

            return parsed.protocol === 'https:' || parsed.protocol === 'http:';
        } catch {
            return false;
        }
    },

    buildGoogleMapsUrl(lat, lng, mode = 'search') {
        const coords = `${Number(lat).toFixed(7)},${Number(lng).toFixed(7)}`;
        const encoded = encodeURIComponent(coords);

        if (mode === 'dir') {
            return `https://www.google.com/maps/dir/?api=1&destination=${encoded}&travelmode=two-wheeler`;
        }

        if (mode === 'dir-from-origin' && this.isValidCoord(this.originLat, this.originLng)) {
            const originEncoded = encodeURIComponent(
                `${Number(this.originLat).toFixed(7)},${Number(this.originLng).toFixed(7)}`,
            );

            return `https://www.google.com/maps/dir/?api=1&origin=${originEncoded}&destination=${encoded}&travelmode=two-wheeler`;
        }

        return `https://www.google.com/maps/search/?api=1&query=${encoded}`;
    },

    buildMarkerPopupContent(title, lat, lng, options = {}) {
        const wrap = document.createElement('div');
        wrap.style.fontSize = '12px';
        wrap.style.lineHeight = '1.5';
        wrap.style.minWidth = '155px';

        const label = document.createElement('div');
        label.style.fontWeight = '700';
        label.style.color = '#0f172a';
        label.style.marginBottom = '2px';
        label.textContent = title;

        const coordText = document.createElement('div');
        coordText.style.fontSize = '11px';
        coordText.style.color = '#64748b';
        coordText.style.marginBottom = '6px';
        coordText.textContent = `${Number(lat).toFixed(7)}, ${Number(lng).toFixed(7)}`;

        const links = document.createElement('div');
        links.style.display = 'flex';
        links.style.flexWrap = 'wrap';
        links.style.gap = '10px';

        const primaryUrl = this.isSafeHttpUrl(options.customUrl)
            ? options.customUrl
            : this.buildGoogleMapsUrl(lat, lng, 'search');

        const openLink = document.createElement('a');
        openLink.href = primaryUrl;
        openLink.target = '_blank';
        openLink.rel = 'noopener noreferrer';
        openLink.style.color = '#6d28d9';
        openLink.style.fontWeight = '700';
        openLink.style.textDecoration = 'none';
        openLink.textContent = 'Buka Maps ↗';

        const routeMode = options.routeFromOrigin ? 'dir-from-origin' : 'dir';
        const routeLink = document.createElement('a');
        routeLink.href = this.buildGoogleMapsUrl(lat, lng, routeMode);
        routeLink.target = '_blank';
        routeLink.rel = 'noopener noreferrer';
        routeLink.style.color = '#334155';
        routeLink.style.fontWeight = '600';
        routeLink.style.textDecoration = 'none';
        routeLink.textContent = options.routeFromOrigin ? 'Rute dari asal ↗' : 'Rute ↗';

        links.append(openLink, routeLink);
        wrap.append(label, coordText, links);

        return wrap;
    },

    ensureMarkerLayerStyles() {
        if (document.getElementById('aqila-map-popup-zfix')) {
            return;
        }

        const style = document.createElement('style');
        style.id = 'aqila-map-popup-zfix';
        style.textContent = '.maplibregl-popup { z-index: 50 !important; } .maplibregl-marker:hover { z-index: 40 !important; } .aqila-pin-dragging svg { transform: translateY(-4px) scale(1.07); transition: transform 120ms ease; } .aqila-map-btn:hover:not(:disabled) { background-color: #f8fafc !important; } .aqila-map-btn:disabled { opacity: 0.45; cursor: not-allowed !important; }';
        document.head.appendChild(style);
    },

    parsePinLabel(rawLabel) {
        const text = String(rawLabel || 'Titik asal').trim();
        const colonIdx = text.indexOf(':');

        if (colonIdx > 0 && colonIdx < text.length - 1) {
            return {
                subtitle: text.slice(0, colonIdx).trim(),
                title: text.slice(colonIdx + 1).trim(),
            };
        }

        return {
            subtitle: 'Titik asal',
            title: text,
        };
    },

    createLabeledPinElement({
        color = '#0f172a',
        badgeBg = '#0f172a',
        badgeText = '#ffffff',
        badgeAccent = '#c4b5fd',
        title = '',
        subtitle = '',
        placement = 'top',
        zIndex = '20',
        draggable = false,
    } = {}) {
        const wrapper = document.createElement('div');
        wrapper.style.width = '28px';
        wrapper.style.height = '36px';
        wrapper.style.cursor = draggable ? 'grab' : 'pointer';
        wrapper.style.userSelect = 'none';
        wrapper.style.zIndex = zIndex;
        wrapper.title = subtitle ? `${subtitle}: ${title}` : title;

        const svgNS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNS, 'svg');
        svg.setAttribute('width', '28');
        svg.setAttribute('height', '36');
        svg.setAttribute('viewBox', '0 0 28 36');
        svg.style.display = 'block';
        svg.style.filter = 'drop-shadow(0 2px 5px rgba(15, 23, 42, 0.55))';

        const pinPath = document.createElementNS(svgNS, 'path');
        pinPath.setAttribute('d', 'M14 1.5C7.1 1.5 1.5 7.1 1.5 14c0 9.1 12.5 20.5 12.5 20.5S26.5 23.1 26.5 14C26.5 7.1 20.9 1.5 14 1.5z');
        pinPath.setAttribute('fill', color);
        pinPath.setAttribute('stroke', '#ffffff');
        pinPath.setAttribute('stroke-width', '2.2');
        pinPath.setAttribute('stroke-linejoin', 'round');

        const innerDot = document.createElementNS(svgNS, 'circle');
        innerDot.setAttribute('cx', '14');
        innerDot.setAttribute('cy', '14');
        innerDot.setAttribute('r', '5.2');
        innerDot.setAttribute('fill', '#ffffff');

        svg.append(pinPath, innerDot);

        const badge = document.createElement('div');
        badge.setAttribute('data-pin-badge', '1');
        badge.style.position = 'absolute';
        badge.style.backgroundColor = badgeBg;
        badge.style.color = badgeText;
        badge.style.border = '2px solid #ffffff';
        badge.style.borderRadius = '8px';
        badge.style.padding = subtitle ? '3px 8px' : '2px 7px';
        badge.style.boxShadow = '0 3px 10px rgba(15, 23, 42, 0.4)';
        badge.style.whiteSpace = 'nowrap';
        badge.style.maxWidth = '210px';
        badge.style.overflow = 'hidden';
        badge.style.textOverflow = 'ellipsis';
        badge.style.lineHeight = '1.2';

        if (placement === 'right') {
            badge.style.left = 'calc(100% + 5px)';
            badge.style.top = '38%';
            badge.style.transform = 'translateY(-50%)';
        } else {
            badge.style.bottom = 'calc(100% + 4px)';
            badge.style.left = '50%';
            badge.style.transform = 'translateX(-50%)';
            badge.style.textAlign = 'center';
        }

        const subEl = document.createElement('div');
        subEl.setAttribute('data-pin-subtitle', '1');
        subEl.style.fontSize = '9px';
        subEl.style.fontWeight = '700';
        subEl.style.letterSpacing = '0.04em';
        subEl.style.textTransform = 'uppercase';
        subEl.style.color = badgeAccent;
        subEl.style.display = subtitle ? 'block' : 'none';
        subEl.textContent = subtitle;

        const titleEl = document.createElement('div');
        titleEl.setAttribute('data-pin-title', '1');
        titleEl.style.fontSize = '11px';
        titleEl.style.fontWeight = '700';
        titleEl.style.overflow = 'hidden';
        titleEl.style.textOverflow = 'ellipsis';
        titleEl.textContent = title;

        badge.append(subEl, titleEl);
        wrapper.append(badge, svg);

        return wrapper;
    },

    updateLabeledPinText(marker, title, subtitle = '') {
        const el = marker?.getElement?.();

        if (!el) {
            return;
        }

        el.title = subtitle ? `${subtitle}: ${title}` : title;

        const subEl = el.querySelector('[data-pin-subtitle]');
        const titleEl = el.querySelector('[data-pin-title]');

        if (subEl) {
            subEl.textContent = subtitle;
            subEl.style.display = subtitle ? 'block' : 'none';
        }

        if (titleEl) {
            titleEl.textContent = title;
        }
    },

    findCoordinateInput(axis) {
        const targets = axis === 'lat'
            ? ['studentLat', 'student_lat', 'latitude']
            : ['studentLng', 'student_lng', 'longitude'];
        const inputs = Array.from(document.querySelectorAll('input'));

        const byWire = inputs.find((input) =>
            Array.from(input.attributes).some(
                (attr) => attr.name.startsWith('wire:model') && targets.includes(attr.value.trim()),
            ),
        );

        if (byWire) {
            return byWire;
        }

        const token = axis === 'lat' ? /lat/i : /(lng|lon)/i;

        return inputs.find((input) =>
            (input.type === 'number' || input.type === 'text') &&
            (token.test(input.id || '') || token.test(input.name || '')),
        ) || null;
    },

    syncLiveCoordinateInputs(lat, lng) {
        if (!this.isValidCoord(lat, lng)) {
            return;
        }

        const latStr = Number(lat).toFixed(7);
        const lngStr = Number(lng).toFixed(7);
        const latInput = this.findCoordinateInput('lat');
        const lngInput = this.findCoordinateInput('lng');

        if (latInput && document.activeElement !== latInput) {
            latInput.value = latStr;
        }

        if (lngInput && document.activeElement !== lngInput) {
            lngInput.value = lngStr;
        }
    },

    syncLiveGoogleMapsLinks(lat, lng) {
        if (!this.isValidCoord(lat, lng)) {
            return;
        }

        const studentUrl = this.buildGoogleMapsUrl(lat, lng, 'search');
        const routeUrl = this.isValidCoord(this.originLat, this.originLng)
            ? this.buildGoogleMapsUrl(lat, lng, 'dir-from-origin')
            : null;

        document.querySelectorAll('a[href^="https://www.google.com/maps/"]').forEach((link) => {
            if (link.closest('.maplibregl-popup')) {
                return;
            }

            const text = (link.textContent || '').toLowerCase();

            if (link.href.includes('/maps/search/') && text.includes('rumah')) {
                link.href = studentUrl;
            } else if (routeUrl && link.href.includes('/maps/dir/') && text.includes('rute motor')) {
                link.href = routeUrl;
            }
        });
    },

    computeStraightDistanceMeters(lat1, lng1, lat2, lng2) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const earthRadius = 6371000;
        const dLat = toRad(Number(lat2) - Number(lat1));
        const dLng = toRad(Number(lng2) - Number(lng1));
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(Number(lat1))) *
                Math.cos(toRad(Number(lat2))) *
                Math.sin(dLng / 2) *
                Math.sin(dLng / 2);
        const clamped = Math.min(1, Math.max(0, a));

        return earthRadius * 2 * Math.atan2(Math.sqrt(clamped), Math.sqrt(1 - clamped));
    },

    formatDistanceLabel(meters) {
        if (meters < 1000) {
            return `${Math.round(meters)} m lurus`;
        }

        return `${(meters / 1000).toFixed(2).replace('.', ',')} km lurus`;
    },

    clearRouteLine() {
        if (this.distanceBadgeMarker) {
            this.distanceBadgeMarker.remove();
            this.distanceBadgeMarker = null;
        }

        try {
            const source = this.map?.getSource?.('aqila-route-source');
            if (source) {
                source.setData({ type: 'FeatureCollection', features: [] });
            }
        } catch {
            // Abaikan jika style peta belum siap
        }
    },

    renderRouteLine() {
        if (!this.map || !this._styleReady) {
            return;
        }

        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (!hasOrigin || !hasStudent) {
            this.clearRouteLine();

            return;
        }

        const oLat = Number(this.originLat);
        const oLng = Number(this.originLng);
        const sLat = Number(this.studentLat);
        const sLng = Number(this.studentLng);

        const lineData = {
            type: 'Feature',
            geometry: {
                type: 'LineString',
                coordinates: [
                    [oLng, oLat],
                    [sLng, sLat],
                ],
            },
        };

        try {
            const existingSource = this.map.getSource('aqila-route-source');

            if (existingSource) {
                existingSource.setData(lineData);
            } else {
                this.map.addSource('aqila-route-source', {
                    type: 'geojson',
                    data: lineData,
                });

                this.map.addLayer({
                    id: 'aqila-route-line-casing',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': '#ffffff',
                        'line-width': 6,
                        'line-opacity': 0.88,
                    },
                });

                this.map.addLayer({
                    id: 'aqila-route-line',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': '#6d28d9',
                        'line-width': 3.5,
                        'line-dasharray': [2, 1.5],
                    },
                });
            }
        } catch {
            return;
        }

        const distanceMeters = this.computeStraightDistanceMeters(oLat, oLng, sLat, sLng);

        if (distanceMeters < 30) {
            if (this.distanceBadgeMarker) {
                this.distanceBadgeMarker.remove();
                this.distanceBadgeMarker = null;
            }

            return;
        }

        const midLngLat = [(oLng + sLng) / 2, (oLat + sLat) / 2];
        const distanceText = this.formatDistanceLabel(distanceMeters);

        if (!this.distanceBadgeMarker) {
            const badge = document.createElement('div');
            badge.style.pointerEvents = 'none';
            badge.style.backgroundColor = '#5b21b6';
            badge.style.color = '#ffffff';
            badge.style.fontSize = '10px';
            badge.style.fontWeight = '700';
            badge.style.lineHeight = '1.2';
            badge.style.padding = '3px 8px';
            badge.style.borderRadius = '9999px';
            badge.style.border = '2px solid #ffffff';
            badge.style.boxShadow = '0 2px 8px rgba(15, 23, 42, 0.4)';
            badge.style.whiteSpace = 'nowrap';
            badge.style.zIndex = '15';
            badge.textContent = distanceText;

            this.distanceBadgeMarker = new Marker({ element: badge, anchor: 'center' })
                .setLngLat(midLngLat)
                .addTo(this.map);
        } else {
            this.distanceBadgeMarker.setLngLat(midLngLat);
            this.distanceBadgeMarker.getElement().textContent = distanceText;
        }
    },

    mountMapOverlay(container) {
        if (this._overlayTopEl) {
            return;
        }

        const topWrap = document.createElement('div');
        topWrap.className = 'aqila-map-overlay';
        topWrap.style.position = 'absolute';
        topWrap.style.top = '10px';
        topWrap.style.left = '10px';
        topWrap.style.zIndex = '25';
        topWrap.style.pointerEvents = 'none';
        topWrap.style.maxWidth = 'calc(100% - 64px)';

        const hud = document.createElement('div');
        hud.style.display = 'inline-flex';
        hud.style.flexWrap = 'wrap';
        hud.style.alignItems = 'center';
        hud.style.gap = '6px';
        hud.style.pointerEvents = 'auto';
        hud.style.backgroundColor = 'rgba(15, 23, 42, 0.88)';
        hud.style.color = '#f8fafc';
        hud.style.border = '1px solid rgba(255, 255, 255, 0.22)';
        hud.style.borderRadius = '10px';
        hud.style.padding = '5px 9px';
        hud.style.boxShadow = '0 4px 12px rgba(15, 23, 42, 0.35)';
        hud.style.backdropFilter = 'blur(6px)';
        hud.style.fontSize = '11px';
        hud.style.lineHeight = '1.2';

        const statusBadge = document.createElement('span');
        statusBadge.style.padding = '2px 6px';
        statusBadge.style.borderRadius = '6px';
        statusBadge.style.fontSize = '9.5px';
        statusBadge.style.fontWeight = '700';
        statusBadge.style.textTransform = 'uppercase';
        statusBadge.style.letterSpacing = '0.04em';
        statusBadge.style.backgroundColor = '#6d28d9';
        statusBadge.style.color = '#ffffff';
        statusBadge.textContent = 'Rumah';

        const hudText = document.createElement('span');
        hudText.style.fontFamily = 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace';
        hudText.style.fontVariantNumeric = 'tabular-nums';
        hudText.style.fontWeight = '600';
        hudText.textContent = 'Klik peta untuk taruh pin';

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.textContent = 'Salin';
        copyBtn.style.backgroundColor = 'rgba(255, 255, 255, 0.16)';
        copyBtn.style.color = '#ffffff';
        copyBtn.style.border = 'none';
        copyBtn.style.borderRadius = '6px';
        copyBtn.style.padding = '2px 7px';
        copyBtn.style.fontSize = '10px';
        copyBtn.style.fontWeight = '700';
        copyBtn.style.cursor = 'pointer';
        copyBtn.style.display = 'none';
        copyBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            this.copyStudentCoords();
        });

        hud.append(statusBadge, hudText, copyBtn);
        topWrap.appendChild(hud);

        const bottomWrap = document.createElement('div');
        bottomWrap.className = 'aqila-map-overlay';
        bottomWrap.style.position = 'absolute';
        bottomWrap.style.bottom = '10px';
        bottomWrap.style.left = '10px';
        bottomWrap.style.zIndex = '25';
        bottomWrap.style.display = 'flex';
        bottomWrap.style.flexWrap = 'wrap';
        bottomWrap.style.gap = '6px';
        bottomWrap.style.pointerEvents = 'none';

        const makeActionBtn = (label, onClick) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'aqila-map-btn';
            btn.textContent = label;
            btn.style.pointerEvents = 'auto';
            btn.style.backgroundColor = '#ffffff';
            btn.style.color = '#0f172a';
            btn.style.border = '1px solid #cbd5e1';
            btn.style.borderRadius = '8px';
            btn.style.padding = '5px 9px';
            btn.style.fontSize = '11px';
            btn.style.fontWeight = '700';
            btn.style.lineHeight = '1.15';
            btn.style.cursor = 'pointer';
            btn.style.boxShadow = '0 2px 6px rgba(15, 23, 42, 0.22)';
            btn.addEventListener('click', (event) => {
                event.stopPropagation();
                onClick();
            });

            return btn;
        };

        const fitBtn = makeActionBtn('Pas-kan', () => this.fitAllPoints(true));
        const originBtn = makeActionBtn('Pusat', () => this.focusOrigin());
        const homeBtn = makeActionBtn('Rumah', () => this.focusStudent());

        bottomWrap.append(fitBtn, originBtn, homeBtn);
        container.append(topWrap, bottomWrap);

        this._overlayTopEl = topWrap;
        this._overlayBottomEl = bottomWrap;
        this._hudBadgeEl = statusBadge;
        this._hudTextEl = hudText;
        this._hudCopyBtn = copyBtn;
        this._fitBtn = fitBtn;
        this._homeBtn = homeBtn;

        this.updateCoordHud();
    },

    updateCoordHud() {
        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (this._hudTextEl && this._hudBadgeEl && this._hudCopyBtn) {
            if (hasStudent) {
                this._hudTextEl.textContent = `${Number(this.studentLat).toFixed(7)}, ${Number(this.studentLng).toFixed(7)}`;
                this._hudCopyBtn.style.display = 'inline-block';

                if (this.isDraggingPin) {
                    this._hudBadgeEl.textContent = 'Menggeser';
                    this._hudBadgeEl.style.backgroundColor = '#d97706';
                } else {
                    this._hudBadgeEl.textContent = 'Rumah';
                    this._hudBadgeEl.style.backgroundColor = '#6d28d9';
                }
            } else {
                this._hudBadgeEl.textContent = 'Siap';
                this._hudBadgeEl.style.backgroundColor = '#334155';
                this._hudTextEl.textContent = 'Klik peta untuk taruh pin';
                this._hudCopyBtn.style.display = 'none';
            }
        }

        if (this._fitBtn) {
            this._fitBtn.disabled = !(hasOrigin && hasStudent);
        }

        if (this._homeBtn) {
            this._homeBtn.disabled = !hasStudent;
        }
    },

    copyStudentCoords() {
        if (!this.isValidCoord(this.studentLat, this.studentLng) || !this._hudCopyBtn) {
            return;
        }

        const text = `${Number(this.studentLat).toFixed(7)}, ${Number(this.studentLng).toFixed(7)}`;
        const showDone = (label) => {
            this._hudCopyBtn.textContent = label;
            clearTimeout(this._copyTimer);
            this._copyTimer = setTimeout(() => {
                if (this._hudCopyBtn) {
                    this._hudCopyBtn.textContent = 'Salin';
                }
            }, 1500);
        };

        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(() => showDone('Tersalin')).catch(() => showDone('Gagal'));
        } else {
            showDone('Salin manual');
        }
    },

    focusOrigin() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            return;
        }

        this.map.flyTo({
            center: [Number(this.originLng), Number(this.originLat)],
            zoom: 17,
            duration: 500,
        });
    },

    focusStudent() {
        if (!this.map || !this.isValidCoord(this.studentLat, this.studentLng)) {
            return;
        }

        this.map.flyTo({
            center: [Number(this.studentLng), Number(this.studentLat)],
            zoom: 17,
            duration: 500,
        });
    },

    fitAllPoints(animate = true) {
        if (!this.map) {
            return;
        }

        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (hasOrigin && hasStudent) {
            const bounds = new LngLatBounds()
                .extend([Number(this.originLng), Number(this.originLat)])
                .extend([Number(this.studentLng), Number(this.studentLat)]);

            this.map.fitBounds(bounds, {
                padding: { top: 96, right: 90, bottom: 72, left: 60 },
                maxZoom: 17,
                duration: animate ? 550 : 0,
            });
        } else if (hasStudent) {
            this.focusStudent();
        } else if (hasOrigin) {
            this.focusOrigin();
        }
    },

    renderUserLocationMarker(lat, lng) {
        if (!this.map || !this.isValidCoord(lat, lng)) {
            return;
        }

        const lngLat = [Number(lng), Number(lat)];

        if (!this.userLocationMarker) {
            const el = document.createElement('div');
            el.title = 'Lokasi Anda saat ini';
            el.style.width = '18px';
            el.style.height = '18px';
            el.style.borderRadius = '9999px';
            el.style.backgroundColor = '#2563eb';
            el.style.border = '3px solid #ffffff';
            el.style.boxShadow = '0 0 0 6px rgba(37, 99, 235, 0.25), 0 2px 6px rgba(15, 23, 42, 0.35)';
            el.style.cursor = 'pointer';
            el.style.zIndex = '10';

            const gpsBadge = document.createElement('div');
            gpsBadge.textContent = 'Lokasi Anda';
            gpsBadge.style.position = 'absolute';
            gpsBadge.style.top = 'calc(100% + 7px)';
            gpsBadge.style.left = '50%';
            gpsBadge.style.transform = 'translateX(-50%)';
            gpsBadge.style.backgroundColor = '#1d4ed8';
            gpsBadge.style.color = '#ffffff';
            gpsBadge.style.fontSize = '10px';
            gpsBadge.style.fontWeight = '700';
            gpsBadge.style.lineHeight = '1.15';
            gpsBadge.style.padding = '2px 6px';
            gpsBadge.style.borderRadius = '6px';
            gpsBadge.style.border = '1.5px solid #ffffff';
            gpsBadge.style.whiteSpace = 'nowrap';
            gpsBadge.style.boxShadow = '0 2px 6px rgba(15, 23, 42, 0.38)';
            el.appendChild(gpsBadge);

            this.userLocationMarker = new Marker({ element: el, anchor: 'center' })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -14], top: [0, 38], left: [14, 0], right: [-14, 0] },
                }).setDOMContent(
                    this.buildMarkerPopupContent('Lokasi Anda saat ini', lat, lng),
                ))
                .addTo(this.map);
        } else {
            this.userLocationMarker.setLngLat(lngLat);
            this.userLocationMarker.getPopup()?.setDOMContent(
                this.buildMarkerPopupContent('Lokasi Anda saat ini', lat, lng),
            );
        }
    },

    clearOriginMarker() {
        if (this.originMarker) {
            this.originMarker.remove();
            this.originMarker = null;
        }
    },

    renderOriginMarker() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            this.clearOriginMarker();

            return;
        }

        const lngLat = [Number(this.originLng), Number(this.originLat)];
        const label = this.originLabel || 'Titik asal';
        const parsedLabel = this.parsePinLabel(label);
        const popupContent = this.buildMarkerPopupContent(
            label,
            this.originLat,
            this.originLng,
            { customUrl: this.originMapsUrl },
        );

        if (!this.originMarker) {
            const originEl = this.createLabeledPinElement({
                color: '#0f172a',
                badgeBg: '#0f172a',
                badgeAccent: '#c4b5fd',
                title: parsedLabel.title,
                subtitle: parsedLabel.subtitle,
                placement: 'top',
                zIndex: '20',
            });

            this.originMarker = new Marker({ element: originEl, anchor: 'bottom' })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -78], top: [0, 8], left: [20, -24], right: [-20, -24] },
                }).setDOMContent(popupContent))
                .addTo(this.map);
        } else {
            this.originMarker.setLngLat(lngLat);
            this.updateLabeledPinText(this.originMarker, parsedLabel.title, parsedLabel.subtitle);
            this.originMarker.getPopup()?.setDOMContent(popupContent);
        }
    },

    updateOrigin(detail = {}) {
        this.originLat = detail.lat ?? null;
        this.originLng = detail.lng ?? null;
        this.originLabel = detail.label ?? 'Titik asal';
        this.originMapsUrl = detail.mapsUrl ?? null;
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        if (!this.hasOrigin) {
            this.clearOriginMarker();

            return;
        }

        if (!this.map) {
            this.$nextTick(() => this.mountMap());

            return;
        }

        this.renderOriginMarker();

        if (this.studentMarker && this.isValidCoord(this.studentLat, this.studentLng)) {
            this.studentMarker.getPopup()?.setDOMContent(
                this.buildMarkerPopupContent(
                    'Titik rumah belajar (geser untuk pindah)',
                    this.studentLat,
                    this.studentLng,
                    { routeFromOrigin: true },
                ),
            );
            this.syncLiveGoogleMapsLinks(this.studentLat, this.studentLng);
        }

        this.renderRouteLine();
        this.updateCoordHud();

        if (!this.isValidCoord(this.studentLat, this.studentLng)) {
            this.map.flyTo({
                center: [Number(this.originLng), Number(this.originLat)],
                zoom: 15,
            });
        }
    },

    updateStudentPin(lat, lng, centerMap, zoomLevel = 16) {
        this.studentLat = lat;
        this.studentLng = lng;

        if (!this.map || !this.isValidCoord(lat, lng)) {
            if (this.studentMarker) {
                this.studentMarker.remove();
                this.studentMarker = null;
            }
            this.clearRouteLine();
            this.updateCoordHud();

            return;
        }

        const lngLat = [Number(lng), Number(lat)];
        const studentPopupContent = this.buildMarkerPopupContent(
            'Titik rumah belajar (geser untuk pindah)',
            lat,
            lng,
            { routeFromOrigin: true },
        );

        if (!this.studentMarker) {
            const studentEl = this.createLabeledPinElement({
                color: '#d97706',
                badgeBg: '#b45309',
                badgeText: '#ffffff',
                title: 'Titik Rumah',
                placement: 'right',
                zIndex: '30',
                draggable: true,
            });

            this.studentMarker = new Marker({
                element: studentEl,
                anchor: 'bottom',
                draggable: true,
            })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -40], top: [0, 8], left: [18, -18], right: [-18, -18] },
                }).setDOMContent(studentPopupContent))
                .addTo(this.map);

            const el = this.studentMarker.getElement();
            el.style.cursor = 'grab';
            el.title = 'Geser pin untuk menyesuaikan titik rumah';

            this.studentMarker.on('dragstart', () => {
                el.style.cursor = 'grabbing';
                el.classList.add('aqila-pin-dragging');
                this.isDraggingPin = true;
                if (this.studentMarker.getPopup()?.isOpen()) {
                    this.studentMarker.togglePopup();
                }
                this.updateCoordHud();
            });

            this.studentMarker.on('drag', () => {
                const pos = this.studentMarker.getLngLat();
                const liveLat = Number(pos.lat.toFixed(7));
                const liveLng = Number(pos.lng.toFixed(7));

                this.studentLat = liveLat;
                this.studentLng = liveLng;
                this.syncLiveCoordinateInputs(liveLat, liveLng);
                this.syncLiveGoogleMapsLinks(liveLat, liveLng);
                this.renderRouteLine();
                this.updateCoordHud();
            });

            this.studentMarker.on('dragend', () => {
                el.style.cursor = 'grab';
                el.classList.remove('aqila-pin-dragging');
                this.isDraggingPin = false;
                const pos = this.studentMarker.getLngLat();
                const nextLat = Number(pos.lat.toFixed(7));
                const nextLng = Number(pos.lng.toFixed(7));

                this.studentLat = nextLat;
                this.studentLng = nextLng;
                this.syncLiveCoordinateInputs(nextLat, nextLng);
                this.syncLiveGoogleMapsLinks(nextLat, nextLng);
                this.renderRouteLine();
                this.updateCoordHud();
                this.locationError = '';
                this.locationStatus = `Pin dipindahkan ke ${nextLat}, ${nextLng}.`;
                this.studentMarker.getPopup()?.setDOMContent(
                    this.buildMarkerPopupContent(
                        'Titik rumah belajar (geser untuk pindah)',
                        nextLat,
                        nextLng,
                        { routeFromOrigin: true },
                    ),
                );
                this.$wire.setCoordinates(nextLat, nextLng);
            });
        } else {
            this.studentMarker.setLngLat(lngLat);
            this.studentMarker.getPopup()?.setDOMContent(studentPopupContent);
        }

        this.syncLiveCoordinateInputs(lat, lng);
        this.syncLiveGoogleMapsLinks(lat, lng);
        this.renderRouteLine();
        this.updateCoordHud();

        if (centerMap) {
            this.map.flyTo({ center: lngLat, zoom: zoomLevel });
        }
    },

    destroy() {
        this._destroyed = true;

        if (this._onOriginUpdated) {
            window.removeEventListener('booking-origin-updated', this._onOriginUpdated);
            this._onOriginUpdated = null;
        }

        if (this._onCoordinatesUpdated) {
            window.removeEventListener('booking-coordinates-updated', this._onCoordinatesUpdated);
            this._onCoordinatesUpdated = null;
        }

        if (this._resizeObserver) {
            this._resizeObserver.disconnect();
            this._resizeObserver = null;
        }

        this.clearOriginMarker();

        if (this.studentMarker) {
            this.studentMarker.remove();
            this.studentMarker = null;
        }

        if (this.userLocationMarker) {
            this.userLocationMarker.remove();
            this.userLocationMarker = null;
        }

        this.clearRouteLine();
        clearTimeout(this._copyTimer);
        this._overlayTopEl?.remove();
        this._overlayBottomEl?.remove();
        this._overlayTopEl = null;
        this._overlayBottomEl = null;
        this._hudTextEl = null;
        this._hudBadgeEl = null;
        this._hudCopyBtn = null;
        this._fitBtn = null;
        this._homeBtn = null;
        this._styleReady = false;
        this._hasInitialFitted = false;

        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        this.mapLoaded = false;
    },
});
```

## config/app.php
```
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Aqila Persada'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. Defaults to WIB
    | (Asia/Jakarta) for Aqila Persada operations.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'id'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'id_ID'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];

```

## bootstrap/app.php
```
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->preventRequestForgery(except: [
            'webhooks/xendit',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

```

## resources/views/components/app-logo-icon.blade.php
```
@props([
    'variant' => 'default',
])

@php
    $src = $variant === 'on-purple'
        ? asset('images/logo-aqila-white.png')
        : asset('images/logo-aqila-mark.png');
@endphp

<img
    src="{{ $src }}"
    alt="{{ config('app.name', 'Aqila Persada') }}"
    decoding="async"
    {{ $attributes->except(['fill', 'stroke'])->class(['object-contain']) }}
/>
```

## app/Services/DistanceService.php
```
<?php

namespace App\Services;

use App\Models\Setting;

class DistanceService
{
    public const EARTH_RADIUS_KM = 6371.0;

    public const DEFAULT_CORRECTION_FACTOR = 1.3;

    public const DEFAULT_RATE_PER_KM = 0.0;

    public const DEFAULT_FREE_RADIUS_KM = 0.0;

    /**
     * Hitung jarak garis lurus (Haversine) dalam kilometer.
     */
    public function haversineKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);

        $fromLatRad = deg2rad($fromLat);
        $toLatRad = deg2rad($toLat);

        $haversine = sin($latDelta / 2) ** 2
            + cos($fromLatRad) * cos($toLatRad) * (sin($lngDelta / 2) ** 2);

        $clamped = min(1.0, max(0.0, $haversine));
        $centralAngle = 2 * atan2(sqrt($clamped), sqrt(1 - $clamped));

        return self::EARTH_RADIUS_KM * $centralAngle;
    }

    /**
     * Hitung distance_km (desimal 2 angka), billable_km (kelebihan di atas radius gratis, bulat ke atas),
     * dan distance_fee berdasarkan faktor koreksi, tarif per km, dan radius gratis dari tabel settings.
     *
     * @return array{
     *     distance_km: float,
     *     billable_km: int,
     *     distance_fee: float,
     * }
     */
    public function calculate(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
        ?float $correctionFactor = null,
        ?float $ratePerKm = null,
        ?float $freeRadiusKm = null,
    ): array {
        $defaultsToLoad = [];

        if ($correctionFactor === null) {
            $defaultsToLoad['distance_correction_factor'] = self::DEFAULT_CORRECTION_FACTOR;
        }

        if ($ratePerKm === null) {
            $defaultsToLoad['distance_rate_per_km'] = self::DEFAULT_RATE_PER_KM;
        }

        if ($freeRadiusKm === null) {
            $defaultsToLoad['distance_free_radius_km'] = self::DEFAULT_FREE_RADIUS_KM;
        }

        $settings = $defaultsToLoad === [] ? [] : $this->loadNumericSettings($defaultsToLoad);

        $factor = max(0.0, $correctionFactor ?? $settings['distance_correction_factor']);
        $rate = max(0.0, $ratePerKm ?? $settings['distance_rate_per_km']);
        $freeRadius = max(0.0, $freeRadiusKm ?? $settings['distance_free_radius_km']);

        $straightLineKm = $this->haversineKm($fromLat, $fromLng, $toLat, $toLng);
        $distanceKm = round($straightLineKm * $factor, 2);
        $billableKm = $this->calculateBillableKm($distanceKm, $freeRadius);
        $distanceFee = $rate <= 0.0 ? 0.0 : round($billableKm * $rate, 2);

        return [
            'distance_km' => $distanceKm,
            'billable_km' => $billableKm,
            'distance_fee' => $distanceFee,
        ];
    }

    /**
     * Hitung ongkos jarak berdasarkan distance_km, tarif per km, dan radius gratis.
     */
    public function calculateFee(
        float $distanceKm,
        ?float $ratePerKm = null,
        ?float $freeRadiusKm = null,
    ): float {
        $defaultsToLoad = [];

        if ($ratePerKm === null) {
            $defaultsToLoad['distance_rate_per_km'] = self::DEFAULT_RATE_PER_KM;
        }

        if ($freeRadiusKm === null) {
            $defaultsToLoad['distance_free_radius_km'] = self::DEFAULT_FREE_RADIUS_KM;
        }

        $settings = $defaultsToLoad === [] ? [] : $this->loadNumericSettings($defaultsToLoad);

        $rate = max(0.0, $ratePerKm ?? $settings['distance_rate_per_km']);
        $freeRadius = max(0.0, $freeRadiusKm ?? $settings['distance_free_radius_km']);

        if ($rate <= 0.0) {
            return 0.0;
        }

        $billableKm = $this->calculateBillableKm($distanceKm, $freeRadius);

        return round($billableKm * $rate, 2);
    }

    private function calculateBillableKm(float $distanceKm, float $freeRadiusKm): int
    {
        $excessKm = round($distanceKm - $freeRadiusKm, 2);

        if ($excessKm <= 0.0) {
            return 0;
        }

        return (int) ceil($excessKm);
    }

    /**
     * @param  array<string, float>  $defaults
     * @return array<string, float>
     */
    private function loadNumericSettings(array $defaults): array
    {
        $values = Setting::query()
            ->whereIn('key', array_keys($defaults))
            ->pluck('value', 'key');

        $resolved = [];

        foreach ($defaults as $key => $default) {
            $raw = $values->get($key);
            $resolved[$key] = ($raw === null || $raw === '' || ! is_numeric($raw))
                ? $default
                : (float) $raw;
        }

        return $resolved;
    }
}

```

## app/Services/MentorOperationsService.php
```
<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\SessionTracking;
use App\Models\Setting;
use App\Models\StudentReport;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MentorOperationsService
{
    public const GPS_RADIUS_TOLERANCE_KM = 0.5;

    public const DEFAULT_DURATION_WARNING_PERCENT = 75;

    public function __construct(
        private readonly DistanceService $distanceService,
        private readonly ReportQrService $reportQrService,
    ) {}

    /**
     * Daftarkan atau ajukan ulang profil mentor (menghormati UNIQUE mentor_profiles.user_id).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function applyProfile(
        User $user,
        array $data,
        ?UploadedFile $cvFile = null,
        ?UploadedFile $certificateFile = null,
    ): MentorProfile {
        if ($user->isBlocked()) {
            throw new AuthorizationException('Akun Anda sedang diblokir dan tidak dapat mengajukan profil mentor.');
        }

        $validator = Validator::make([
            'phone_wa' => $data['phone_wa'] ?? null,
            'service_type' => (string) ($data['service_type'] ?? 'keduanya'),
            'bio' => trim((string) ($data['bio'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'home_lat' => $data['home_lat'] ?? null,
            'home_lng' => $data['home_lng'] ?? null,
            'service_radius_km' => $data['service_radius_km'] ?? 10,
            'cv' => $cvFile,
            'certificate' => $certificateFile,
        ], [
            'phone_wa' => ['nullable', 'string', 'max:30'],
            'service_type' => ['required', 'in:reguler,privat,keduanya'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:255'],
            'home_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'home_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'service_radius_km' => ['required', 'integer', 'min:1', 'max:100'],
            'cv' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ], [
            'service_type.required' => 'Jenis layanan wajib dipilih.',
            'service_type.in' => 'Jenis layanan tidak valid.',
            'service_radius_km.min' => 'Radius layanan minimal 1 km.',
            'service_radius_km.max' => 'Radius layanan maksimal 100 km.',
            'cv.mimes' => 'File CV harus berformat PDF, JPG, atau PNG.',
            'certificate.mimes' => 'File sertifikat harus berformat PDF, JPG, atau PNG.',
        ]);

        $validated = $validator->validate();
        $serviceType = (string) $validated['service_type'];

        if (in_array($serviceType, ['privat', 'keduanya'], true)) {
            if ($validated['home_lat'] === null || $validated['home_lat'] === '' || $validated['home_lng'] === null || $validated['home_lng'] === '') {
                throw ValidationException::withMessages([
                    'home_lat' => 'Koordinat domisili (latitude dan longitude) wajib diisi untuk layanan privat.',
                ]);
            }
        }

        $normalizedPhone = null;
        if (filled($validated['phone_wa'] ?? null)) {
            $normalizedPhone = BookingService::normalizeIndonesianPhone((string) $validated['phone_wa']);
        }

        $existingBefore = MentorProfile::query()->where('user_id', $user->id)->first();
        if ($existingBefore instanceof MentorProfile && $existingBefore->status !== 'rejected') {
            $message = $existingBefore->status === 'approved'
                ? 'Profil mentor Anda sudah disetujui.'
                : 'Pengajuan mentor Anda masih menunggu verifikasi Admin Pusat.';

            throw ValidationException::withMessages([
                'profile' => $message,
            ]);
        }

        $cvPath = $cvFile instanceof UploadedFile
            ? $this->storePrivateFile($cvFile, 'mentors/cv', 'cv')
            : $existingBefore?->cv_path;

        $certificatePath = $certificateFile instanceof UploadedFile
            ? $this->storePrivateFile($certificateFile, 'mentors/certificates', 'certificate')
            : $existingBefore?->certificate_path;

        return DB::transaction(function () use ($user, $validated, $serviceType, $normalizedPhone, $cvPath, $certificatePath): MentorProfile {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = MentorProfile::query()
                ->where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof MentorProfile && $existing->status !== 'rejected') {
                throw ValidationException::withMessages([
                    'profile' => 'Pengajuan mentor sudah ada dan tidak dapat diajukan ulang saat ini.',
                ]);
            }

            if ($normalizedPhone !== null) {
                $lockedUser->phone_wa = $normalizedPhone;
                $lockedUser->save();
            }

            $payload = [
                'service_type' => $serviceType,
                'bio' => ($validated['bio'] ?? '') !== '' ? (string) $validated['bio'] : null,
                'address' => ($validated['address'] ?? '') !== '' ? (string) $validated['address'] : null,
                'home_lat' => filled($validated['home_lat'] ?? null) ? number_format((float) $validated['home_lat'], 7, '.', '') : null,
                'home_lng' => filled($validated['home_lng'] ?? null) ? number_format((float) $validated['home_lng'], 7, '.', '') : null,
                'service_radius_km' => (int) $validated['service_radius_km'],
                'cv_path' => $cvPath,
                'certificate_path' => $certificatePath,
                'status' => 'pending',
                'rejection_reason' => null,
                'verified_by' => null,
                'verified_at' => null,
            ];

            if ($existing instanceof MentorProfile) {
                $existing->fill($payload)->save();

                return $existing;
            }

            return MentorProfile::query()->create([
                'user_id' => $lockedUser->id,
                ...$payload,
            ]);
        });
    }

    /**
     * Ajukan atau ajukan ulang 1 cabang mandiri milik mentor (UNIQUE branches.mentor_id).
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function applyBranch(User $user, array $data, array $photos = []): Branch
    {
        $profile = $this->requireApprovedMentor($user);

        $validator = Validator::make([
            'name' => trim((string) ($data['name'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'schedule_note' => trim((string) ($data['schedule_note'] ?? '')),
            'agreement_accepted' => (bool) ($data['agreement_accepted'] ?? false),
            'photos' => $photos,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'schedule_note' => ['nullable', 'string', 'max:1000'],
            'agreement_accepted' => ['accepted'],
            'photos' => ['array', 'max:5'],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama cabang wajib diisi.',
            'address.required' => 'Alamat cabang wajib diisi.',
            'lat.required' => 'Koordinat latitude wajib diisi.',
            'lng.required' => 'Koordinat longitude wajib diisi.',
            'capacity.required' => 'Kapasitas maksimal siswa wajib diisi.',
            'agreement_accepted.accepted' => 'Anda wajib menyetujui komitmen cabang mandiri.',
            'photos.max' => 'Maksimal 5 foto cabang.',
        ]);

        $validated = $validator->validate();

        $existingBefore = Branch::query()->where('mentor_id', $profile->id)->first();
        if ($existingBefore instanceof Branch && $existingBefore->status !== 'rejected') {
            $message = match ($existingBefore->status) {
                'approved' => 'Anda sudah memiliki cabang mandiri yang disetujui.',
                'pending', 'survey' => 'Pengajuan cabang mandiri Anda sedang diproses Admin Pusat.',
                'revoked' => 'Cabang mandiri Anda sebelumnya dicabut. Hubungi Admin Pusat untuk penanganan lebih lanjut.',
                default => 'Anda sudah memiliki data cabang mandiri.',
            };

            throw ValidationException::withMessages([
                'branch' => $message,
            ]);
        }

        $storedPhotos = [];
        foreach ($photos as $photo) {
            $stored = $photo->store('branches/photos', 'public');
            if ($stored === false) {
                throw ValidationException::withMessages([
                    'photos' => 'Gagal menyimpan foto cabang.',
                ]);
            }
            $storedPhotos[] = $stored;
        }

        return DB::transaction(function () use ($profile, $validated, $storedPhotos): Branch {
            $existing = Branch::query()
                ->where('mentor_id', $profile->id)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof Branch && $existing->status !== 'rejected') {
                throw ValidationException::withMessages([
                    'branch' => 'Satu mentor maksimal memiliki satu cabang mandiri.',
                ]);
            }

            $payload = [
                'name' => (string) $validated['name'],
                'is_central' => false,
                'address' => (string) $validated['address'],
                'lat' => number_format((float) $validated['lat'], 7, '.', ''),
                'lng' => number_format((float) $validated['lng'], 7, '.', ''),
                'capacity' => (int) $validated['capacity'],
                'schedule_note' => ($validated['schedule_note'] ?? '') !== '' ? (string) $validated['schedule_note'] : null,
                'photos' => $storedPhotos !== [] ? $storedPhotos : ($existing instanceof Branch ? $existing->photos : null),
                'status' => 'pending',
                'rejection_reason' => null,
                'agreement_accepted_at' => now(),
                'purple_verified_at' => null,
                'verified_by' => null,
            ];

            if ($existing instanceof Branch) {
                $existing->fill($payload)->save();

                return $existing;
            }

            return Branch::query()->create([
                'mentor_id' => $profile->id,
                ...$payload,
            ]);
        });
    }

    /**
     * Ajukan kelas reguler baru di cabang mandiri mentor yang sudah disetujui.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createBranchClass(User $user, array $data): BranchClass
    {
        $profile = $this->requireApprovedMentor($user);

        $validator = Validator::make([
            'package_id' => $data['package_id'] ?? null,
            'title' => trim((string) ($data['title'] ?? '')),
            'day_schedule' => trim((string) ($data['day_schedule'] ?? '')),
            'seat_capacity' => $data['seat_capacity'] ?? null,
        ], [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'title' => ['required', 'string', 'max:255'],
            'day_schedule' => ['required', 'string', 'max:100'],
            'seat_capacity' => ['required', 'integer', 'min:1'],
        ], [
            'package_id.required' => 'Paket kelas reguler wajib dipilih.',
            'title.required' => 'Judul kelas wajib diisi.',
            'day_schedule.required' => 'Jadwal hari dan jam wajib diisi.',
            'seat_capacity.required' => 'Kapasitas kursi wajib diisi.',
        ]);

        $validated = $validator->validate();

        return DB::transaction(function () use ($profile, $validated): BranchClass {
            $branch = Branch::query()
                ->where('mentor_id', $profile->id)
                ->lockForUpdate()
                ->first();

            if (! $branch instanceof Branch || $branch->status !== 'approved') {
                throw ValidationException::withMessages([
                    'branch' => 'Cabang mandiri Anda harus berstatus disetujui sebelum mengajukan kelas reguler.',
                ]);
            }

            $package = Package::query()->find($validated['package_id']);
            if (! $package instanceof Package || ! $package->is_active || $package->class_type !== 'reguler') {
                throw ValidationException::withMessages([
                    'package_id' => 'Hanya paket kelas reguler aktif yang dapat dipilih.',
                ]);
            }

            $seatCapacity = (int) $validated['seat_capacity'];
            if ($seatCapacity > $branch->capacity) {
                throw ValidationException::withMessages([
                    'seat_capacity' => 'Kapasitas kursi tidak boleh melebihi kapasitas cabang ('.$branch->capacity.' siswa).',
                ]);
            }

            return BranchClass::query()->create([
                'branch_id' => $branch->id,
                'package_id' => $package->id,
                'title' => (string) $validated['title'],
                'day_schedule' => (string) $validated['day_schedule'],
                'seat_capacity' => $seatCapacity,
                'seats_taken' => 0,
                'status' => 'pending',
            ]);
        });
    }

    /**
     * Terima atau tolak penugasan sesi milik mentor.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function respondToSession(User $user, ClassSession $session, bool $accept, ?string $note = null): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);

        return DB::transaction(function () use ($profile, $session, $accept, $note): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah berjalan, selesai, atau dibatalkan.',
                ]);
            }

            if ($lockedSession->mentor_response !== 'pending') {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah Anda konfirmasi sebelumnya.',
                ]);
            }

            $lockedSession->mentor_response = $accept ? 'accepted' : 'rejected';

            $cleanNote = trim((string) ($note ?? ''));
            if ($cleanNote !== '') {
                $lockedSession->attendance_note = $cleanNote;
            }

            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Tandai mentor mulai berangkat menuju lokasi sesi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markDeparting(User $user, ClassSession $session, ?float $lat = null, ?float $lng = null): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);

        if (($lat === null) !== ($lng === null)) {
            throw ValidationException::withMessages([
                'coordinates' => 'Latitude dan longitude harus diisi keduanya atau dikosongkan.',
            ]);
        }

        if ($lat !== null && $lng !== null) {
            $this->validateCoordinates($lat, $lng);
        }

        return DB::transaction(function () use ($profile, $session, $lat, $lng): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if ($lockedSession->mentor_response !== 'accepted') {
                throw ValidationException::withMessages([
                    'session' => 'Konfirmasi terima sesi terlebih dahulu sebelum berangkat.',
                ]);
            }

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi tidak dalam status siap berangkat.',
                ]);
            }

            $now = now();
            $lockedSession->status = 'departing';
            $lockedSession->departed_at = $now;
            $lockedSession->save();

            if ($lat !== null && $lng !== null) {
                $this->insertTrackingPoint($profile, $order, $lockedSession, $lat, $lng, $now);
            }

            return $lockedSession;
        });
    }

    /**
     * Simpan titik GPS terbaru mentor selama perjalanan atau sesi berlangsung.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function recordTracking(User $user, ClassSession $session, float $lat, float $lng): SessionTracking
    {
        $profile = $this->requireApprovedMentor($user);
        $this->validateCoordinates($lat, $lng);

        return DB::transaction(function () use ($profile, $session, $lat, $lng): SessionTracking {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if (! in_array($lockedSession->status, ['departing', 'arrived', 'ongoing'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Pelacakan GPS hanya aktif saat sesi berstatus berangkat, tiba, atau berlangsung.',
                ]);
            }

            return $this->insertTrackingPoint($profile, $order, $lockedSession, $lat, $lng, now());
        });
    }

    /**
     * Tandai mentor tiba di lokasi dengan koordinat GPS dan evaluasi radius 500 m.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markArrived(User $user, ClassSession $session, float $lat, float $lng): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);
        $this->validateCoordinates($lat, $lng);

        return DB::transaction(function () use ($profile, $session, $lat, $lng): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if ($lockedSession->mentor_response !== 'accepted') {
                throw ValidationException::withMessages([
                    'session' => 'Konfirmasi terima sesi terlebih dahulu sebelum mencatat kedatangan.',
                ]);
            }

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled', 'departing'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Status sesi tidak valid untuk pencatatan kedatangan.',
                ]);
            }

            $now = now();
            $lockedSession->status = 'arrived';
            $lockedSession->arrived_at = $now;
            $lockedSession->arrived_lat = number_format($lat, 7, '.', '');
            $lockedSession->arrived_lng = number_format($lng, 7, '.', '');
            $lockedSession->save();

            $this->insertTrackingPoint($profile, $order, $lockedSession, $lat, $lng, $now);

            return $lockedSession;
        });
    }

    /**
     * Mulai sesi mengajar setelah mentor tiba di lokasi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function startSession(User $user, ClassSession $session): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);

        return DB::transaction(function () use ($profile, $session): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if ($lockedSession->status !== 'arrived') {
                throw ValidationException::withMessages([
                    'session' => 'Catat kedatangan lokasi terlebih dahulu sebelum memulai sesi.',
                ]);
            }

            $lockedSession->status = 'ongoing';
            $lockedSession->started_at = now();
            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Selesaikan sesi, simpan absensi/foto tidak hadir, tandai duration_flagged bila durasi kurang.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function completeSession(
        User $user,
        ClassSession $session,
        bool $studentPresent,
        bool $earlyFinishApprovedByParent = false,
        ?string $attendanceNote = null,
        ?UploadedFile $noShowPhoto = null,
    ): ClassSession {
        $profile = $this->requireApprovedMentor($user);

        $photoPath = null;
        if (! $studentPresent) {
            if (! $noShowPhoto instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'no_show_photo' => 'Foto bukti wajib diunggah saat siswa tidak hadir.',
                ]);
            }

            Validator::make(
                ['no_show_photo' => $noShowPhoto],
                ['no_show_photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096']],
                ['no_show_photo.mimes' => 'Foto bukti tidak hadir harus berformat JPG atau PNG.'],
            )->validate();

            $photoPath = $this->storePrivateFile($noShowPhoto, 'sessions/no-show', 'no_show_photo');
        }

        return DB::transaction(function () use ($profile, $session, $studentPresent, $earlyFinishApprovedByParent, $attendanceNote, $photoPath): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            $allowedStatuses = $studentPresent ? ['ongoing'] : ['arrived', 'ongoing'];
            if (! in_array($lockedSession->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'session' => $studentPresent
                        ? 'Mulai sesi terlebih dahulu sebelum menyelesaikan sesi.'
                        : 'Catat kedatangan terlebih dahulu sebelum menandai siswa tidak hadir.',
                ]);
            }

            $now = now();
            $actualMinutes = $lockedSession->started_at !== null
                ? max(0, (int) round($lockedSession->started_at->diffInMinutes($now)))
                : 0;

            $warningPercent = $this->getDurationWarningPercent();
            $packageDuration = $order->package instanceof Package ? max(1, (int) $order->package->duration_minutes) : 90;
            $minRequiredMinutes = ($packageDuration * $warningPercent) / 100;

            $durationFlagged = $studentPresent
                && ! $earlyFinishApprovedByParent
                && $actualMinutes < $minRequiredMinutes;

            $lockedSession->status = 'completed';
            $lockedSession->student_present = $studentPresent;
            $lockedSession->early_finish_approved_by_parent = $studentPresent && $earlyFinishApprovedByParent;
            $lockedSession->no_show_photo_path = $photoPath;
            $lockedSession->ended_at = $now;
            $lockedSession->actual_minutes = $actualMinutes;
            $lockedSession->duration_flagged = $durationFlagged;

            $cleanNote = trim((string) ($attendanceNote ?? ''));
            if ($cleanNote !== '') {
                $lockedSession->attendance_note = $cleanNote;
            }

            $lockedSession->save();

            $remaining = max(0, (int) $order->remaining_sessions - 1);
            $order->remaining_sessions = $remaining;

            if ($remaining === 0) {
                $order->status = 'completed';
            }

            $order->save();

            return $lockedSession;
        });
    }

    /**
     * Terbitkan rapor QR baru untuk pesanan lunas yang diajarkan mentor ini.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function issueReport(User $user, Order $order, string $summary): StudentReport
    {
        $profile = $this->requireApprovedMentor($user);

        $cleanSummary = trim($summary);
        if ($cleanSummary === '') {
            throw ValidationException::withMessages([
                'summary' => 'Ringkasan perkembangan siswa wajib diisi.',
            ]);
        }

        if (mb_strlen($cleanSummary) > 3000) {
            throw ValidationException::withMessages([
                'summary' => 'Ringkasan rapor maksimal 3.000 karakter.',
            ]);
        }

        return DB::transaction(function () use ($profile, $order, $cleanSummary): StudentReport {
            $lockedOrder = Order::query()
                ->with('latestInvoice')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->mentor_id !== $profile->id) {
                throw new AuthorizationException('Anda tidak berhak menerbitkan rapor untuk pesanan mentor lain.');
            }

            $latestInvoice = $lockedOrder->latestInvoice;
            if (! in_array($lockedOrder->status, ['active', 'completed'], true)
                || ! $latestInvoice instanceof Invoice
                || $latestInvoice->status !== InvoiceStatus::Paid) {
                throw ValidationException::withMessages([
                    'order' => 'Rapor hanya dapat diterbitkan untuk pesanan lunas yang aktif atau selesai.',
                ]);
            }

            do {
                $token = $this->reportQrService->generateToken();
            } while (StudentReport::query()->where('qr_token', $token)->exists());

            return StudentReport::query()->create([
                'order_id' => $lockedOrder->id,
                'student_id' => $lockedOrder->student_id,
                'mentor_id' => $profile->id,
                'qr_token' => $token,
                'summary' => $cleanSummary,
                'issued_at' => now(),
            ]);
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function requireApprovedMentor(User $user): MentorProfile
    {
        if ($user->isBlocked()) {
            throw new AuthorizationException('Akun Anda sedang diblokir.');
        }

        $profile = MentorProfile::query()->where('user_id', $user->id)->first();

        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            throw new AuthorizationException('Fitur ini hanya tersedia untuk mentor yang sudah disetujui.');
        }

        return $profile;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private function assertMentorOwnsPaidSession(MentorProfile $profile, ClassSession $session): Order
    {
        $order = Order::query()
            ->with(['latestInvoice', 'package', 'branch'])
            ->whereKey($session->order_id)
            ->lockForUpdate()
            ->firstOrFail();

        $assignedMentorId = $session->mentor_id ?? $order->mentor_id;
        if ($assignedMentorId !== $profile->id) {
            throw new AuthorizationException('Sesi ini bukan penugasan Anda.');
        }

        $latestInvoice = $order->latestInvoice;
        if ($order->status !== 'active' || ! $latestInvoice instanceof Invoice || $latestInvoice->status !== InvoiceStatus::Paid) {
            throw ValidationException::withMessages([
                'session' => 'Sesi hanya dapat diproses pada pesanan yang sudah lunas dan aktif.',
            ]);
        }

        return $order;
    }

    private function insertTrackingPoint(
        MentorProfile $profile,
        Order $order,
        ClassSession $session,
        float $lat,
        float $lng,
        CarbonInterface $recordedAt,
    ): SessionTracking {
        $isOutOfRadius = $this->evaluateOutOfRadius($order, $lat, $lng);

        return SessionTracking::query()->create([
            'class_session_id' => $session->id,
            'mentor_id' => $profile->id,
            'lat' => number_format($lat, 7, '.', ''),
            'lng' => number_format($lng, 7, '.', ''),
            'is_out_of_radius' => $isOutOfRadius,
            'recorded_at' => $recordedAt,
        ]);
    }

    private function evaluateOutOfRadius(Order $order, float $lat, float $lng): bool
    {
        if ($order->class_type === 'privat') {
            if ($order->student_lat === null || $order->student_lng === null) {
                return false;
            }

            return $this->distanceService->haversineKm(
                $lat,
                $lng,
                (float) $order->student_lat,
                (float) $order->student_lng,
            ) > self::GPS_RADIUS_TOLERANCE_KM;
        }

        if ($order->branch instanceof Branch) {
            return $this->distanceService->haversineKm(
                $lat,
                $lng,
                (float) $order->branch->lat,
                (float) $order->branch->lng,
            ) > self::GPS_RADIUS_TOLERANCE_KM;
        }

        return false;
    }

    /**
     * @throws ValidationException
     */
    private function validateCoordinates(float $lat, float $lng): void
    {
        if (! is_finite($lat) || ! is_finite($lng) || $lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            throw ValidationException::withMessages([
                'coordinates' => 'Koordinat GPS tidak valid.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function storePrivateFile(UploadedFile $file, string $directory, string $errorKey): string
    {
        $path = $file->store($directory, 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Gagal mengunggah file ke penyimpanan privat.',
            ]);
        }

        return $path;
    }

    private function getDurationWarningPercent(): int
    {
        $raw = Setting::query()->where('key', 'duration_warning_percent')->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return self::DEFAULT_DURATION_WARNING_PERCENT;
        }

        return max(1, min(100, (int) $raw));
    }
}

```

## database/seeders/BimbelFoundationSeeder.php
```
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BimbelFoundationSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['pemilik', 'staf_jaga', 'staf_konten', 'siswa', 'mentor', 'afiliator'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $now = now();
        $settings = [
            ['key' => 'distance_correction_factor', 'group' => 'distance', 'value' => '1.3', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'distance_rate_per_km', 'group' => 'distance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'distance_free_radius_km', 'group' => 'distance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'payment_deadline_hours', 'group' => 'payment', 'value' => '2', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'max_open_invoices_per_account', 'group' => 'payment', 'value' => '3', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'duration_warning_percent', 'group' => 'session', 'value' => '75', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'central_bank_account', 'group' => 'payment', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => true],
            ['key' => 'tax_percent', 'group' => 'finance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'affiliate_commission_percent', 'group' => 'commission', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'branch_commission_percent', 'group' => 'commission', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'contact_whatsapp', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'contact_address', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'contact_hours', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'service_areas', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
        ];

        // insertOrIgnore mencegah nilai yang sudah diubah Admin Pusat tertimpa saat seeder dijalankan ulang
        DB::table('settings')->insertOrIgnore(
            array_map(fn (array $row): array => [
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ], $settings)
        );
    }
}

```

## resources/views/pages/payment/⚡show.blade.php
```
<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\PaymentSettlementService;
use App\Services\XenditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Pembayaran Tagihan')] #[Layout('layouts::public')] class extends Component
{
    use WithFileUploads;

    public Invoice $invoice;

    public bool $canViewPrivateAddress = false;

    public string $activeMethod = 'xendit';

    public ?TemporaryUploadedFile $proofFile = null;

    public string $claimedAmount = '';

    public ?string $xenditError = null;

    public ?string $manualSuccess = null;

    public ?string $manualError = null;

    public function mount(Invoice $invoice): void
    {
        Gate::authorize('view', $invoice);

        $this->invoice = $invoice->load([
            'order.package',
            'order.branch',
            'order.branchClass',
            'order.mentor.user',
            'order.latestInvoice',
        ]);

        $this->canViewPrivateAddress = $this->invoice->order !== null
            && Gate::allows('viewPrivateAddress', $this->invoice->order);

        if ($this->hasUnderpaidHistory || $this->hasPendingManualProof) {
            $this->activeMethod = 'manual_transfer';
        }

        $this->claimedAmount = number_format($this->remainingAmount, 2, '.', '');
    }

    #[Computed]
    public function verifiedSum(): float
    {
        return app(PaymentSettlementService::class)->verifiedAmountSum($this->invoice);
    }

    #[Computed]
    public function remainingAmount(): float
    {
        return app(PaymentSettlementService::class)->remainingAmount($this->invoice);
    }

    #[Computed]
    public function hasUnderpaidHistory(): bool
    {
        return app(PaymentSettlementService::class)->hasUnderpaidManualHistory($this->invoice);
    }

    #[Computed]
    public function hasPendingManualProof(): bool
    {
        return app(PaymentSettlementService::class)->hasPendingManualProof($this->invoice);
    }

    #[Computed]
    public function isXenditDisabled(): bool
    {
        return $this->invoice->status !== InvoiceStatus::Pending
            || $this->invoice->deadline_paused_at !== null
            || $this->invoice->payment_deadline_at->isPast()
            || $this->hasUnderpaidHistory
            || $this->hasPendingManualProof;
    }

    #[Computed]
    public function canUploadManualProof(): bool
    {
        return $this->invoice->status === InvoiceStatus::Pending
            && $this->invoice->deadline_paused_at === null
            && $this->invoice->payment_deadline_at->isFuture()
            && $this->remainingAmount > 0;
    }

    #[Computed]
    public function centralBankAccount(): string
    {
        $value = Setting::query()->where('key', 'central_bank_account')->value('value');

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @return Collection<int, ManualTransferProof>
     */
    #[Computed]
    public function proofHistory(): Collection
    {
        return ManualTransferProof::query()
            ->where('invoice_id', $this->invoice->id)
            ->latest('id')
            ->get();
    }

    public function switchMethod(string $method): void
    {
        if (! in_array($method, ['xendit', 'manual_transfer'], true)) {
            return;
        }

        $this->activeMethod = $method;
        $this->xenditError = null;
        $this->manualError = null;
    }

    public function payWithXendit(XenditService $xenditService): void
    {
        Gate::authorize('view', $this->invoice);

        $this->xenditError = null;
        $this->manualSuccess = null;
        $this->refreshInvoiceState();

        if ($this->hasUnderpaidHistory || $this->hasPendingManualProof) {
            $this->xenditError = 'Tagihan ini sedang atau pernah diproses lewat Transfer Manual. Selesaikan melalui jalur Transfer Manual.';

            return;
        }

        try {
            $payment = $xenditService->createInvoice($this->invoice);
            $invoiceUrl = $payment->provider_payload['invoice_url'] ?? null;

            if (! is_string($invoiceUrl) || $invoiceUrl === '') {
                $this->xenditError = 'Tautan pembayaran Xendit tidak tersedia. Silakan coba lagi.';

                return;
            }

            $this->redirect($invoiceUrl, navigate: false);
        } catch (Throwable $exception) {
            $this->xenditError = $exception->getMessage();
        }
    }

    public function uploadManualProof(PaymentSettlementService $settlementService): void
    {
        Gate::authorize('view', $this->invoice);

        $this->manualError = null;
        $this->manualSuccess = null;
        $this->xenditError = null;

        $this->validate([
            'proofFile' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'claimedAmount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ], [
            'proofFile.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'proofFile.mimes' => 'Format bukti transfer harus JPG, PNG, atau PDF.',
            'proofFile.max' => 'Ukuran file bukti transfer maksimal 4 MB.',
            'claimedAmount.required' => 'Nominal yang ditransfer wajib diisi.',
            'claimedAmount.gt' => 'Nominal yang ditransfer harus lebih dari 0.',
        ]);

        $file = $this->proofFile;

        if (! $file instanceof TemporaryUploadedFile) {
            $this->manualError = 'File bukti transfer tidak valid.';

            return;
        }

        $storedPath = $file->store('transfer-proofs', 'local');

        if (! is_string($storedPath) || $storedPath === '') {
            $this->manualError = 'Gagal menyimpan file bukti transfer. Silakan coba lagi.';

            return;
        }

        $claimed = round((float) $this->claimedAmount, 2);

        try {
            DB::transaction(function () use ($storedPath, $claimed, $settlementService): void {
                /** @var Invoice $lockedInvoice */
                $lockedInvoice = Invoice::query()
                    ->lockForUpdate()
                    ->findOrFail($this->invoice->id);

                if ($lockedInvoice->status !== InvoiceStatus::Pending || $lockedInvoice->payment_deadline_at->isPast()) {
                    throw new RuntimeException('Tagihan sudah tidak dapat menerima bukti transfer baru karena status berubah atau batas waktu telah berakhir.');
                }

                $payment = Payment::query()->create([
                    'invoice_id' => $lockedInvoice->id,
                    'student_id' => Auth::id() ?? $lockedInvoice->student_id,
                    'method' => PaymentMethod::ManualTransfer,
                    'amount' => number_format($claimed, 2, '.', ''),
                    'status' => 'pending',
                ]);

                ManualTransferProof::query()->create([
                    'invoice_id' => $lockedInvoice->id,
                    'payment_id' => $payment->id,
                    'proof_path' => $storedPath,
                    'claimed_amount' => number_format($claimed, 2, '.', ''),
                    'status' => 'pending',
                ]);

                $settlementService->pauseDeadlineForProof($lockedInvoice);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            $this->manualError = $exception->getMessage();

            return;
        }

        $this->proofFile = null;
        $this->manualSuccess = 'Bukti transfer berhasil diunggah. Batas waktu ditahan sementara menunggu pemeriksaan Admin Pusat.';
        $this->activeMethod = 'manual_transfer';
        $this->refreshInvoiceState();
        unset($this->proofHistory, $this->verifiedSum, $this->remainingAmount, $this->hasPendingManualProof, $this->hasUnderpaidHistory, $this->canUploadManualProof, $this->isXenditDisabled);
    }

    public function statusLabel(): string
    {
        return match ($this->invoice->status) {
            InvoiceStatus::Pending => 'Menunggu Pembayaran',
            InvoiceStatus::WaitingVerification => 'Menunggu Verifikasi',
            InvoiceStatus::Paid => 'Lunas',
            InvoiceStatus::Expired => 'Kedaluwarsa',
        };
    }

    public function statusColor(): string
    {
        return match ($this->invoice->status) {
            InvoiceStatus::Pending => 'amber',
            InvoiceStatus::WaitingVerification => 'blue',
            InvoiceStatus::Paid => 'green',
            InvoiceStatus::Expired => 'red',
        };
    }

    public function proofStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu Pemeriksaan',
            'approved' => 'Disetujui Lunas',
            'underpaid' => 'Kurang Bayar',
            'rejected' => 'Ditolak',
            default => ucfirst($status),
        };
    }

    public function proofStatusColor(string $status): string
    {
        return match ($status) {
            'pending' => 'amber',
            'approved' => 'green',
            'underpaid' => 'orange',
            'rejected' => 'red',
            default => 'zinc',
        };
    }

    private function refreshInvoiceState(): void
    {
        $this->invoice = $this->invoice->fresh([
            'order.package',
            'order.branch',
            'order.branchClass',
            'order.mentor.user',
            'order.latestInvoice',
        ]) ?? $this->invoice;

        $this->canViewPrivateAddress = $this->invoice->order !== null
            && Gate::allows('viewPrivateAddress', $this->invoice->order);
    }
};
?>
@php
    $statusBadgeClasses = match ($this->statusColor()) {
        'amber' => 'border-amber-300 bg-amber-100 text-amber-950 dark:border-amber-600/70 dark:bg-amber-950/90 dark:text-amber-200',
        'blue' => 'border-sky-300 bg-sky-100 text-sky-950 dark:border-sky-600/70 dark:bg-sky-950/90 dark:text-sky-200',
        'green' => 'border-persada-green/50 bg-light-mint text-[#235417] dark:border-emerald-600/70 dark:bg-emerald-950/90 dark:text-emerald-200',
        'red' => 'border-rose-300 bg-rose-100 text-rose-950 dark:border-rose-600/70 dark:bg-rose-950/90 dark:text-rose-200',
        default => 'border-muted-border bg-white text-deep-violet dark:border-muted-border dark:bg-ink-slate dark:text-white',
    };

    $statusDotClasses = match ($this->statusColor()) {
        'amber' => 'bg-amber-500',
        'blue' => 'bg-sky-500',
        'green' => 'bg-persada-green',
        'red' => 'bg-rose-500',
        default => 'bg-deep-violet dark:bg-aqila-purple',
    };
@endphp

<div class="mx-auto max-w-4xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-ink-slate/65 sm:text-sm">
        <a href="{{ url('/') }}" class="transition hover:text-deep-violet" wire:navigate>{{ __('Beranda') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('booking.create') }}" class="transition hover:text-deep-violet" wire:navigate>{{ __('Pemesanan') }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-ink-slate">{{ __('Pembayaran Tagihan') }}</span>
    </nav>

    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl p-6 text-white shadow-lg shadow-deep-violet/15 sm:p-8">
        <div class="relative flex flex-wrap items-start justify-between gap-6">
            <div class="space-y-2.5">
                <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-bold tracking-wide {{ $statusBadgeClasses }}">
                    <span class="size-2 rounded-full {{ $statusDotClasses }}"></span>
                    {{ $this->statusLabel() }}
                </span>
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/80">{{ __('Pembayaran Tagihan') }}</p>
                    <h1 class="text-2xl font-extrabold tracking-tight tabular-nums text-white sm:text-3xl">
                        {{ $invoice->invoice_number }}
                    </h1>
                </div>
            </div>

            <div class="rounded-2xl border border-white/20 bg-white/10 px-5 py-4 backdrop-blur-sm">
                <p class="text-xs font-medium text-white/80">{{ __('Total Tagihan') }}</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight tabular-nums text-white sm:text-3xl">
                    Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                </p>
                @if ($this->hasUnderpaidHistory || $this->verifiedSum > 0)
                    <p class="mt-1 text-xs font-semibold tabular-nums text-light-mint">
                        {{ __('Sisa: Rp :amount', ['amount' => number_format($this->remainingAmount, 0, ',', '.')]) }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-muted-border bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-ink-slate">{{ __('Ringkasan Pesanan') }}</h2>

        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Kode Pesanan') }}</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink-slate">{{ $invoice->order?->order_code ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Paket') }}</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-slate">{{ $invoice->order?->package?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Jenis & Jenjang') }}</dt>
                <dd class="mt-1 text-sm font-semibold capitalize text-ink-slate">
                    {{ $invoice->order?->class_type ?? '-' }} ({{ $invoice->order?->grade_level ?? '-' }})
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Batas Pembayaran') }}</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-slate">
                    @if ($invoice->deadline_paused_at !== null)
                        <span class="text-sky-800 dark:text-sky-300">
                            {{ __('Batas waktu ditahan — menunggu pemeriksaan Admin Pusat') }}
                        </span>
                    @elseif ($invoice->status === InvoiceStatus::Paid)
                        <span class="text-[#235417] dark:text-emerald-300">
                            {{ __('Sudah dibayar pada :date', ['date' => $invoice->paid_at?->translatedFormat('d M Y, H:i') ?? '-']) }}
                        </span>
                    @elseif ($invoice->status === InvoiceStatus::Expired)
                        <span class="text-rose-700 dark:text-rose-300">
                            {{ __('Kedaluwarsa pada :date', ['date' => $invoice->expired_at?->translatedFormat('d M Y, H:i') ?? $invoice->payment_deadline_at->translatedFormat('d M Y, H:i')]) }}
                        </span>
                    @else
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="tabular-nums">{{ $invoice->payment_deadline_at->translatedFormat('d M Y, H:i') }}</span>
                            <span
                                x-data="{
                                    deadline: @js($invoice->payment_deadline_at->toIso8601String()),
                                    remaining: '',
                                    timer: null,
                                    update() {
                                        const diff = Math.floor((new Date(this.deadline).getTime() - Date.now()) / 1000);
                                        if (diff <= 0) {
                                            this.remaining = 'Waktu habis';
                                            if (this.timer) { clearInterval(this.timer); this.timer = null; }
                                            return;
                                        }
                                        const h = Math.floor(diff / 3600);
                                        const m = Math.floor((diff % 3600) / 60);
                                        const s = diff % 60;
                                        this.remaining = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                                    },
                                    init() {
                                        this.update();
                                        this.timer = setInterval(() => this.update(), 1000);
                                    },
                                    destroy() {
                                        if (this.timer) { clearInterval(this.timer); this.timer = null; }
                                    }
                                }"
                                x-show="remaining !== ''"
                                x-text="remaining"
                                class="inline-flex items-center rounded-full border border-amber-300 bg-amber-100 px-2.5 py-0.5 text-xs font-bold tabular-nums text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/60 dark:text-amber-200"
                            ></span>
                        </div>
                    @endif
                </dd>
            </div>

            @if ($this->hasUnderpaidHistory || $this->verifiedSum > 0)
                <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 sm:col-span-2 dark:border-amber-700/70 dark:bg-amber-950/40">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-amber-900 dark:text-amber-200">{{ __('Sisa yang Harus Dibayar') }}</dt>
                    <dd class="mt-1 text-2xl font-extrabold tabular-nums text-amber-900 dark:text-amber-200">
                        Rp {{ number_format($this->remainingAmount, 0, ',', '.') }}
                    </dd>
                    <p class="mt-0.5 text-xs text-amber-800/80 dark:text-amber-300/90">
                        {{ __('Terverifikasi sebelumnya: Rp :amount', ['amount' => number_format($this->verifiedSum, 0, ',', '.')]) }}
                    </p>
                </div>
            @endif

            @if ($invoice->order?->class_type === 'privat' && $canViewPrivateAddress && filled($invoice->order->student_address))
                <div class="border-t border-muted-border pt-4 sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Alamat Belajar Privat') }}</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-ink-slate">{{ $invoice->order->student_address }}</dd>
                </div>
            @endif
        </dl>
    </section>

    @if ($invoice->status === InvoiceStatus::Paid)
        <div role="status" class="flex items-start gap-3 rounded-2xl border border-persada-green/40 bg-light-mint p-5 text-[#235417] dark:border-emerald-700/60 dark:bg-emerald-950/50 dark:text-emerald-200">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5" />
            </svg>
            <div class="space-y-1">
                <p class="text-sm font-bold">{{ __('Pembayaran Lunas') }}</p>
                <p class="text-sm leading-relaxed opacity-90">
                    {{ __('Pesanan Anda sudah aktif. Materi belajar dan akses rapor QR kini terbuka, serta alamat belajar Privat (jika berlaku) telah diteruskan kepada mentor.') }}
                </p>
            </div>
        </div>
    @elseif ($invoice->status === InvoiceStatus::Expired)
        <div class="space-y-4">
            <div role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/50 dark:text-rose-200">
                <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                </svg>
                <div class="space-y-1">
                    <p class="text-sm font-bold">{{ __('Tagihan Batal Otomatis') }}</p>
                    <p class="text-sm leading-relaxed opacity-90">
                        {{ __('Batas waktu pembayaran telah berakhir sehingga pesanan ini dibatalkan otomatis dan kursi dilepas. Silakan buat pemesanan ulang untuk melanjutkan.') }}
                    </p>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('booking.create') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-aqila-purple focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
                >
                    {{ __('Pesan Ulang Kelas') }}
                </a>
            </div>
        </div>
    @else
        <section class="space-y-5 rounded-2xl border border-muted-border bg-white p-6 shadow-sm">
            <div class="space-y-1">
                <h2 class="text-lg font-bold text-ink-slate">{{ __('Pilih Metode Pembayaran') }}</h2>
                <p class="text-sm leading-relaxed text-ink-slate/70">
                    {{ __('Tersedia 2 metode terpisah: Xendit (otomatis) atau Transfer Manual. Tidak ada saldo simpanan atau uang kembali di dalam sistem.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="tablist" aria-label="{{ __('Metode Pembayaran') }}">
                <button
                    type="button"
                    role="tab"
                    id="tab-xendit"
                    aria-selected="{{ $activeMethod === 'xendit' ? 'true' : 'false' }}"
                    aria-controls="panel-xendit"
                    wire:click="switchMethod('xendit')"
                    @class([
                        'flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl border p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet',
                        'border-deep-violet bg-soft-lavender/70 ring-1 ring-deep-violet/25 dark:border-aqila-purple dark:bg-soft-lavender' => $activeMethod === 'xendit',
                        'border-muted-border bg-white hover:border-deep-violet/50' => $activeMethod !== 'xendit',
                    ])
                >
                    <span
                        @class([
                            'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                            'border-deep-violet bg-deep-violet text-white dark:border-aqila-purple dark:bg-aqila-purple' => $activeMethod === 'xendit',
                            'border-muted-border bg-white' => $activeMethod !== 'xendit',
                        ])
                        aria-hidden="true"
                    >
                        @if ($activeMethod === 'xendit')
                            <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.25a1 1 0 0 1-1.42 0l-3.6-3.625a1 1 0 1 1 1.42-1.409l2.89 2.91 6.49-6.535a1 1 0 0 1 1.414-.005Z" clip-rule="evenodd" />
                            </svg>
                        @endif
                    </span>
                    <span class="space-y-0.5">
                        <span class="block text-sm font-bold text-ink-slate">{{ __('Metode 1: Xendit (Otomatis)') }}</span>
                        <span class="block text-xs leading-relaxed text-ink-slate/70">{{ __('Konfirmasi otomatis lewat Virtual Account / QRIS / e-Wallet Xendit') }}</span>
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    id="tab-manual"
                    aria-selected="{{ $activeMethod === 'manual_transfer' ? 'true' : 'false' }}"
                    aria-controls="panel-manual"
                    wire:click="switchMethod('manual_transfer')"
                    @class([
                        'flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl border p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet',
                        'border-deep-violet bg-soft-lavender/70 ring-1 ring-deep-violet/25 dark:border-aqila-purple dark:bg-soft-lavender' => $activeMethod === 'manual_transfer',
                        'border-muted-border bg-white hover:border-deep-violet/50' => $activeMethod !== 'manual_transfer',
                    ])
                >
                    <span
                        @class([
                            'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                            'border-deep-violet bg-deep-violet text-white dark:border-aqila-purple dark:bg-aqila-purple' => $activeMethod === 'manual_transfer',
                            'border-muted-border bg-white' => $activeMethod !== 'manual_transfer',
                        ])
                        aria-hidden="true"
                    >
                        @if ($activeMethod === 'manual_transfer')
                            <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.25a1 1 0 0 1-1.42 0l-3.6-3.625a1 1 0 1 1 1.42-1.409l2.89 2.91 6.49-6.535a1 1 0 0 1 1.414-.005Z" clip-rule="evenodd" />
                            </svg>
                        @endif
                    </span>
                    <span class="space-y-0.5">
                        <span class="block text-sm font-bold text-ink-slate">{{ __('Metode 2: Transfer Manual') }}</span>
                        <span class="block text-xs leading-relaxed text-ink-slate/70">{{ __('Transfer ke rekening pusat lalu unggah bukti untuk diperiksa Admin Pusat') }}</span>
                    </span>
                </button>
            </div>

            @if ($activeMethod === 'xendit')
                <div id="panel-xendit" role="tabpanel" aria-labelledby="tab-xendit" class="space-y-4 border-t border-muted-border pt-5">
                    @if ($this->hasUnderpaidHistory || $this->hasPendingManualProof)
                        <div role="status" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/40 dark:text-amber-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            </svg>
                            <p>{{ __('Jalur Xendit dinonaktifkan karena tagihan ini sedang diperiksa atau memiliki riwayat kurang bayar pada Transfer Manual. Selesaikan sisa tagihan melalui Transfer Manual.') }}</p>
                        </div>
                    @endif

                    @if ($xenditError !== null)
                        <div role="alert" aria-live="polite" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/50 dark:text-rose-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                            </svg>
                            <p>{{ $xenditError }}</p>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-muted-border bg-soft-lavender/40 p-4 dark:bg-soft-lavender/60">
                        <p class="max-w-xl text-sm leading-relaxed text-ink-slate/80">
                            {{ __('Anda akan diarahkan ke halaman pembayaran aman Xendit sebesar Rp :amount.', ['amount' => number_format((float) $invoice->amount, 0, ',', '.')]) }}
                        </p>
                        <button
                            type="button"
                            wire:click="payWithXendit"
                            wire:loading.attr="disabled"
                            wire:target="payWithXendit"
                            @disabled($this->isXenditDisabled)
                            class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-aqila-purple focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet disabled:cursor-not-allowed disabled:bg-muted-border disabled:text-ink-slate/60"
                        >
                            <span wire:loading.remove wire:target="payWithXendit">{{ __('Bayar via Xendit') }}</span>
                            <span wire:loading wire:target="payWithXendit">{{ __('Memproses...') }}</span>
                        </button>
                    </div>
                </div>
            @else
                <div id="panel-manual" role="tabpanel" aria-labelledby="tab-manual" class="space-y-5 border-t border-muted-border pt-5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-deep-violet/20 bg-soft-lavender/60 p-4 dark:bg-soft-lavender"
                        x-data="{
                            copied: false,
                            account: @js($this->centralBankAccount),
                            copy() {
                                if (!this.account || !navigator.clipboard || !navigator.clipboard.writeText) {
                                    return;
                                }
                                navigator.clipboard.writeText(this.account).then(() => {
                                    this.copied = true;
                                    setTimeout(() => { this.copied = false; }, 2000);
                                }).catch(() => {});
                            }
                        }"
                    >
                        <div class="min-w-0 space-y-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-deep-violet">
                                {{ __('Rekening Pusat Aqila Persada') }}
                            </p>
                            <p class="break-words text-base font-bold text-ink-slate">
                                {{ $this->centralBankAccount !== '' ? $this->centralBankAccount : __('Rekening pusat belum diatur oleh admin.') }}
                            </p>
                        </div>

                        @if ($this->centralBankAccount !== '')
                            <button
                                type="button"
                                @click="copy()"
                                class="inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-deep-violet/25 bg-white px-3.5 py-2 text-xs font-semibold text-deep-violet transition hover:border-deep-violet hover:bg-soft-lavender focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
                            >
                                <span x-show="!copied">{{ __('Salin') }}</span>
                                <span x-show="copied" x-cloak>{{ __('Tersalin') }}</span>
                            </button>
                        @endif
                    </div>

                    @if ($manualSuccess !== null)
                        <div role="status" aria-live="polite" class="flex items-start gap-3 rounded-xl border border-persada-green/40 bg-light-mint p-4 text-sm text-[#235417] dark:border-emerald-700/60 dark:bg-emerald-950/50 dark:text-emerald-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5" />
                            </svg>
                            <p>{{ $manualSuccess }}</p>
                        </div>
                    @endif

                    @if ($manualError !== null)
                        <div role="alert" aria-live="polite" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/50 dark:text-rose-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                            </svg>
                            <p>{{ $manualError }}</p>
                        </div>
                    @endif

                    @if ($invoice->deadline_paused_at !== null)
                        <div role="status" class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-800/70 dark:bg-sky-950/50 dark:text-sky-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                            </svg>
                            <p>{{ __('Bukti transfer terakhir sedang diperiksa Admin Pusat. Batas waktu pembayaran ditahan sementara hingga pemeriksaan selesai.') }}</p>
                        </div>
                    @elseif ($this->canUploadManualProof)
                        <form wire:submit="uploadManualProof" class="space-y-4">
                            <div class="space-y-1.5">
                                <label for="claimed_amount" class="block text-sm font-semibold text-ink-slate">
                                    {{ __('Nominal yang Ditransfer (Rp)') }}
                                </label>
                                <input
                                    id="claimed_amount"
                                    wire:model="claimedAmount"
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    name="claimed_amount"
                                    class="min-h-11 w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-slate transition focus:border-deep-violet focus:outline-none focus:ring-2 focus:ring-deep-violet/20"
                                />
                                @error('claimedAmount')
                                    <p class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label for="proof_file" class="block text-sm font-semibold text-ink-slate">
                                    {{ __('Unggah Bukti Transfer (JPG, PNG, atau PDF maks. 4 MB)') }}
                                </label>
                                <input
                                    id="proof_file"
                                    wire:model="proofFile"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    name="proof_file"
                                    class="block min-h-11 w-full cursor-pointer rounded-xl border border-muted-border bg-white px-3 py-2 text-sm text-ink-slate transition file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-soft-lavender file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-deep-violet hover:border-deep-violet/60 focus:border-deep-violet focus:outline-none focus:ring-2 focus:ring-deep-violet/20"
                                />
                                <p wire:loading wire:target="proofFile" class="text-xs font-medium text-deep-violet">
                                    {{ __('Mengunggah pratinjau file...') }}
                                </p>
                                @error('proofFile')
                                    <p class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror

                                @if ($proofFile && $proofFile->isPreviewable())
                                    <div class="pt-2">
                                        <p class="mb-1.5 text-xs font-medium text-ink-slate/65">{{ __('Pratinjau Bukti Transfer') }}</p>
                                        <img
                                            src="{{ $proofFile->temporaryUrl() }}"
                                            alt="{{ __('Pratinjau bukti transfer') }}"
                                            class="max-h-64 rounded-xl border border-muted-border object-contain"
                                        />
                                    </div>
                                @endif
                            </div>

                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                wire:target="uploadManualProof,proofFile"
                                class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-aqila-purple focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet disabled:cursor-not-allowed disabled:bg-muted-border disabled:text-ink-slate/60"
                            >
                                <span wire:loading.remove wire:target="uploadManualProof">{{ __('Kirim Bukti Transfer') }}</span>
                                <span wire:loading wire:target="uploadManualProof">{{ __('Mengirim...') }}</span>
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </section>
    @endif

    @if ($this->proofHistory->isNotEmpty())
        <section class="space-y-4 rounded-2xl border border-muted-border bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-ink-slate">{{ __('Riwayat Unggahan Bukti Transfer') }}</h2>

            <div class="space-y-3">
                @foreach ($this->proofHistory as $proof)
                    @php
                        $proofBadgeClasses = match ($this->proofStatusColor($proof->status)) {
                            'amber' => 'border-amber-300 bg-amber-100 text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/60 dark:text-amber-200',
                            'green' => 'border-persada-green/40 bg-light-mint text-[#235417] dark:border-emerald-700/60 dark:bg-emerald-950/60 dark:text-emerald-200',
                            'orange' => 'border-orange-300 bg-orange-100 text-orange-900 dark:border-orange-700/70 dark:bg-orange-950/60 dark:text-orange-200',
                            'red' => 'border-rose-300 bg-rose-100 text-rose-900 dark:border-rose-700/70 dark:bg-rose-950/60 dark:text-rose-200',
                            default => 'border-muted-border bg-soft-lavender text-deep-violet',
                        };
                    @endphp
                    <div
                        wire:key="proof-row-{{ $proof->id }}"
                        class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-muted-border p-4"
                    >
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $proofBadgeClasses }}">
                                    {{ $this->proofStatusLabel($proof->status) }}
                                </span>
                                <span class="text-xs text-ink-slate/60">
                                    {{ $proof->created_at?->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                            <div class="text-sm tabular-nums text-ink-slate">
                                {{ __('Klaim: Rp :claimed', ['claimed' => number_format((float) $proof->claimed_amount, 0, ',', '.')]) }}
                                @if ($proof->verified_amount !== null)
                                    <span class="ms-2 font-bold text-ink-slate">
                                        {{ __('Terverifikasi: Rp :verified', ['verified' => number_format((float) $proof->verified_amount, 0, ',', '.')]) }}
                                    </span>
                                @endif
                            </div>
                            @if (filled($proof->admin_note))
                                <p class="text-xs text-ink-slate/70">
                                    {{ __('Catatan Admin: :note', ['note' => $proof->admin_note]) }}
                                </p>
                            @endif
                        </div>

                        <a
                            href="{{ route('payment.proof.show', $proof) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-10 items-center justify-center rounded-xl border border-muted-border bg-white px-3.5 py-2 text-xs font-semibold text-ink-slate transition hover:border-deep-violet hover:text-deep-violet focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
                        >
                            {{ __('Lihat Bukti') }}
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="flex flex-wrap items-center gap-3 pt-1">
        <a
            href="{{ route('booking.create') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-muted-border bg-white px-5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-deep-violet hover:text-deep-violet focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
        >
            {{ __('Kembali ke Pemesanan') }}
        </a>
        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-deep-violet transition hover:bg-soft-lavender focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
        >
            {{ __('Ke Dashboard') }}
        </a>
    </div>
</div>

```

## database/seeders/DemoSystemSeeder.php (mulai ORD-DEMO-006)
```php
        $ord6 = $this->upsertOrder('ORD-DEMO-006', [
            'student_id' => $users['siswa3']->id,
            'package_id' => $packages['privat-sd']->id,
            'branch_id' => $branches['banyumanik']->id,
            'mentor_id' => $mentors['m2']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'privat',
            'grade_level' => 'SD',
            'student_address' => 'Jl. Durian Raya No. 7, Banyumanik, Semarang',
            'student_lat' => '-7.0580000',
            'student_lng' => '110.4240000',
            'distance_km' => '3.40',
            'billable_km' => 2,
            'base_price' => '1120000.00',
            'distance_fee' => '10000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1130000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'awaiting_payment',
        ]);
        $inv6 = $this->upsertInvoice('INV-DEMO-006', $ord6, InvoiceStatus::WaitingVerification, null, $now->addHours(2), $now->subMinutes(20));
        $pay6 = $this->upsertPayment($inv6, PaymentMethod::ManualTransfer, 'pending', null, null);
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv6->id, 'payment_id' => $pay6->id, 'proof_path' => 'demo/bukti-transfer-pending.png'],
            [
                'claimed_amount' => '1130000.00',
                'verified_amount' => null,
                'status' => 'pending',
                'admin_note' => null,
                'verified_by' => null,
                'verified_at' => null,
            ],
        );
        AffiliateCommission::query()->firstOrCreate(
            ['order_id' => $ord6->id],
            [
                'affiliate_id' => $affiliates['a1']->id,
                'base_net_profit' => '590000.00',
                'commission_amount' => '59000.00',
                'status' => 'pending',
                'transfer_proof_path' => null,
                'processed_by' => null,
                'paid_at' => null,
            ],
        );

        // 7. Reguler SMP kurang bayar + komplain reviewing
        $ord7 = $this->upsertOrder('ORD-DEMO-007', [
            'student_id' => $users['siswa3']->id,
            'package_id' => $packages['reguler-smp']->id,
            'branch_id' => $branches['central']->id,
            'branch_class_id' => $branchClasses['pusat-smp']->id,
            'mentor_id' => $mentors['m1']->id,
            'class_type' => 'reguler',
            'grade_level' => 'SMP',
            'base_price' => '640000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '640000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'awaiting_payment',
        ]);
        $inv7 = $this->upsertInvoice('INV-DEMO-007', $ord7, InvoiceStatus::Pending, null, $now->addHours(4));
        $pay7 = $this->upsertPayment($inv7, PaymentMethod::ManualTransfer, 'failed', null, null);
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv7->id, 'payment_id' => $pay7->id, 'proof_path' => 'demo/bukti-transfer-underpaid.png'],
            [
                'claimed_amount' => '640000.00',
                'verified_amount' => '500000.00',
                'status' => 'underpaid',
                'admin_note' => 'Nominal masuk Rp500.000, masih kurang Rp140.000.',
                'verified_by' => $staffOps->id,
                'verified_at' => $now->subHours(3),
            ],
        );
        Complaint::query()->firstOrCreate(
            ['order_id' => $ord7->id, 'subject' => 'Salah input nominal transfer manual'],
            [
                'class_session_id' => null,
                'user_id' => $users['siswa3']->id,
                'description' => 'Kekurangan Rp140.000 segera saya kirimkan susulannya hari ini.',
                'status' => 'reviewing',
                'resolution_action' => null,
                'admin_note' => 'Menunggu unggahan bukti pelunasan.',
                'handled_by' => $staffOps->id,
                'resolved_at' => null,
            ],
        );

        // 8. Privat SMA expired (siswa4 diblokir + komisi afiliasi cancelled)
        $ord8 = $this->upsertOrder('ORD-DEMO-008', [
            'student_id' => $users['siswa4']->id,
            'package_id' => $packages['privat-sma']->id,
            'branch_id' => $branches['central']->id,
            'mentor_id' => $mentors['m2']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'privat',
            'grade_level' => 'SMA',
            'base_price' => '1440000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1440000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'expired',
        ]);
        $inv8 = $this->upsertInvoice('INV-DEMO-008', $ord8, InvoiceStatus::Expired, null, $now->subDays(3), null, $now->subDays(3));
        $this->upsertPayment($inv8, PaymentMethod::Xendit, 'expired', 'DEMO-XENDIT-ORD-DEMO-008', null);
        AffiliateCommission::query()->firstOrCreate(
            ['order_id' => $ord8->id],
            [
                'affiliate_id' => $affiliates['a1']->id,
                'base_net_profit' => '0.00',
                'commission_amount' => '0.00',
                'status' => 'cancelled',
                'transfer_proof_path' => null,
                'processed_by' => $owner->id,
                'paid_at' => null,
            ],
        );

        // 9. Reguler SMA cancelled (bukti transfer rejected)
        $ord9 = $this->upsertOrder('ORD-DEMO-009', [
            'student_id' => $users['siswa4']->id,
            'package_id' => $packages['reguler-sma']->id,
            'branch_id' => $branches['central']->id,
            'branch_class_id' => $branchClasses['pusat-sma']->id,
            'mentor_id' => $mentors['m3']->id,
            'class_type' => 'reguler',
            'grade_level' => 'SMA',
            'base_price' => '720000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '720000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'cancelled',
        ]);
        $inv9 = $this->upsertInvoice('INV-DEMO-009', $ord9, InvoiceStatus::Expired, null, $now->subDays(4), null, $now->subDays(4));
        $pay9 = $this->upsertPayment($inv9, PaymentMethod::ManualTransfer, 'failed', null, null);
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv9->id, 'payment_id' => $pay9->id, 'proof_path' => 'demo/bukti-transfer-rejected.png'],
            [
                'claimed_amount' => '720000.00',
                'verified_amount' => '0.00',
                'status' => 'rejected',
                'admin_note' => 'Gambar buram dan tidak menampilkan nomor referensi bank.',
                'verified_by' => $staffOps->id,
                'verified_at' => $now->subDays(4),
            ],
        );

        // 10. Privat SMP aktif (no-show siswa, komplain open, peringatan disiplin mentor2)
        $ord10 = $this->upsertOrder('ORD-DEMO-010', [
            'student_id' => $users['siswa2']->id,
            'package_id' => $packages['privat-smp']->id,
            'branch_id' => $branches['central']->id,
            'mentor_id' => $mentors['m2']->id,
            'class_type' => 'privat',
            'grade_level' => 'SMP',
            'student_address' => 'Jl. Ahmad Yani No. 23, Semarang Selatan',
            'student_lat' => '-6.9922000',
            'student_lng' => '110.4277000',
            'distance_km' => '1.50',
            'billable_km' => 0,
            'base_price' => '1280000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1280000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 15,
            'status' => 'active',
        ]);
        $inv10 = $this->upsertInvoice('INV-DEMO-010', $ord10, InvoiceStatus::Paid, $now->subDays(6), $now->subDays(6)->addHours(2));
        $this->upsertPayment($inv10, PaymentMethod::Xendit, 'paid', 'DEMO-XENDIT-ORD-DEMO-010', $now->subDays(6));

        $s10_1 = $this->upsertSession($ord10, 1, [
            'mentor_id' => $mentors['m2']->id,
            'scheduled_at' => $now->subDays(2)->setTime(16, 0),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => false,
            'started_at' => $now->subDays(2)->setTime(16, 0),
            'ended_at' => $now->subDays(2)->setTime(16, 30),
            'actual_minutes' => 30,
            'attendance_note' => 'Siswa tidak berada di rumah saat mentor tiba (no-show).',
        ]);
        $this->upsertSession($ord10, 2, [
            'mentor_id' => $mentors['m2']->id,
            'scheduled_at' => $now->addDays(1)->setTime(16, 0),
            'mentor_response' => 'pending',
            'status' => 'scheduled',
        ]);

        Complaint::query()->firstOrCreate(
            ['order_id' => $ord10->id, 'subject' => 'Permintaan jadwal pengganti sesi no-show'],
            [
                'class_session_id' => $s10_1->id,
                'user_id' => $users['siswa2']->id,
                'description' => 'Anak masih perjalanan pulang dari lomba, mohon pertimbangan jadwal pengganti.',
                'status' => 'open',
                'resolution_action' => null,
                'admin_note' => null,
                'handled_by' => null,
                'resolved_at' => null,
            ],
        );

        // Sanksi disiplin (tabel tanpa model Eloquent)
        $disciplinaryRows = [
            [
                'user_id' => $users['mentor2']->id,
                'class_session_id' => $s10_1->id,
                'action_type' => 'warning',
                'reason' => 'Pengingat prosedur konfirmasi telepon 15 menit sebelum kedatangan (data demo).',
                'ends_at' => null,
                'issued_by' => $owner->id,
            ],
            [
                'user_id' => $users['siswa4']->id,
                'class_session_id' => null,
                'action_type' => 'temp_block',
                'reason' => 'Pembatasan akun sementara karena 3 tagihan kedaluwarsa (data demo).',
                'ends_at' => $now->addDays(5),
                'issued_by' => $owner->id,
            ],
        ];
        foreach ($disciplinaryRows as $d) {
            $exists = DB::table('disciplinary_actions')
                ->where('user_id', $d['user_id'])
                ->where('action_type', $d['action_type'])
                ->where('reason', $d['reason'])
                ->exists();
            if (! $exists) {
                DB::table('disciplinary_actions')->insert([
                    ...$d,
                    'created_at' => $now->subDays(1),
                    'updated_at' => $now->subDays(1),
                ]);
            }
        }

        // Log aktivitas admin
        $logs = [
            ['actor_id' => $owner->id, 'action' => 'mentor.approved', 'subject_type' => MentorProfile::class, 'subject_id' => $mentors['m1']->id, 'old_values' => ['status' => 'pending'], 'new_values' => ['status' => 'approved'], 'created_at' => $now->subDays(30)],
            ['actor_id' => $owner->id, 'action' => 'branch.purple_verified', 'subject_type' => Branch::class, 'subject_id' => $branches['banyumanik']->id, 'old_values' => ['status' => 'survey'], 'new_values' => ['status' => 'approved'], 'created_at' => $now->subDays(25)],
            ['actor_id' => $owner->id, 'action' => 'affiliate.approved', 'subject_type' => Affiliate::class, 'subject_id' => $affiliates['a1']->id, 'old_values' => ['status' => 'pending'], 'new_values' => ['status' => 'approved'], 'created_at' => $now->subDays(28)],
            ['actor_id' => $staffOps->id, 'action' => 'manual_proof.approved', 'subject_type' => Invoice::class, 'subject_id' => $inv2->id, 'old_values' => ['status' => 'waiting_verification'], 'new_values' => ['status' => 'paid'], 'created_at' => $now->subDays(10)],
        ];
        foreach ($logs as $log) {
            ActivityLog::query()->firstOrCreate(
                [
                    'action' => $log['action'],
                    'subject_type' => $log['subject_type'],
                    'subject_id' => $log['subject_id'],
                ],
                [
                    'actor_id' => $log['actor_id'],
                    'old_values' => $log['old_values'],
                    'new_values' => $log['new_values'],
                    'ip_address' => '127.0.0.1',
                    'created_at' => $log['created_at'],
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertOrder(string $orderCode, array $attributes): Order
    {
        return Order::query()->firstOrCreate(
            ['order_code' => $orderCode],
            [
                ...$attributes,
                'is_legacy_data' => false,
            ],
        );
    }

    private function upsertInvoice(
        string $invoiceNumber,
        Order $order,
        InvoiceStatus $status,
        ?CarbonImmutable $paidAt,
        CarbonImmutable $deadlineAt,
        ?CarbonImmutable $pausedAt = null,
        ?CarbonImmutable $expiredAt = null,
    ): Invoice {
        return Invoice::query()->firstOrCreate(
            ['invoice_number' => $invoiceNumber],
            [
                'order_id' => $order->id,
                'student_id' => $order->student_id,
                'amount' => $order->total_amount,
                'status' => $status,
                'payment_deadline_at' => $deadlineAt,
                'deadline_paused_at' => $pausedAt,
                'paid_at' => $paidAt,
                'expired_at' => $expiredAt,
            ],
        );
    }

    private function upsertPayment(
        Invoice $invoice,
        PaymentMethod $method,
        string $status,
        ?string $externalReference,
        ?CarbonImmutable $paidAt,
    ): Payment {
        return Payment::query()->firstOrCreate(
            [
                'invoice_id' => $invoice->id,
                'method' => $method,
            ],
            [
                'student_id' => $invoice->student_id,
                'amount' => $invoice->amount,
                'status' => $status,
                'external_reference' => $externalReference,
                'provider_payload' => $method === PaymentMethod::Xendit ? ['demo' => true, 'channel' => 'QRIS'] : null,
                'paid_at' => $paidAt,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertSession(Order $order, int $sessionNumber, array $attributes): ClassSession
    {
        return ClassSession::query()->firstOrCreate(
            [
                'order_id' => $order->id,
                'session_number' => $sessionNumber,
            ],
            $attributes,
        );
    }

    private function printSummary(): void
    {
        if ($this->command === null) {
            return;
        }

        $tables = [
            'users', 'packages', 'mentor_profiles', 'branches', 'branch_classes',
            'affiliates', 'orders', 'class_sessions', 'session_trackings',
            'invoices', 'payments', 'manual_transfer_proofs', 'materials',
            'student_reports', 'complaints', 'affiliate_commissions',
            'mentor_payouts', 'disciplinary_actions', 'posts',
            'faqs_testimonials', 'announcements', 'site_pages',
            'notification_templates', 'settings', 'activity_logs',
        ];

        $rows = array_map(
            fn (string $table): array => [$table, DB::table($table)->count()],
            $tables,
        );

        $this->command->table(['Tabel', 'Jumlah Baris'], $rows);
    }
}
```

## Grep References
```
```

## Storage Check
```
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
```
