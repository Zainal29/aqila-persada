=== resources\css\app.css ===
@import 'tailwindcss';
@import '../../vendor/livewire/flux/dist/flux.css';

@source '../views';
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../vendor/livewire/flux-pro/stubs/**/*.blade.php';
@source '../../vendor/livewire/flux/stubs/**/*.blade.php';

@custom-variant dark (&:where(.dark, .dark *));

@theme {
    --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji';
    --font-display: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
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

@layer theme {
    .dark {
        --color-accent: #c98ee0;
        --color-accent-content: #d9aee9;
        --color-accent-foreground: #1e1b24;
        --color-lavender-gray: #110e16;
        --color-surface-subtle: #241c30;
        --color-deep-ink: #190d20;
        --color-muted-border: #3b304a;
        --color-soft-lavender: #2e1e36;
        --color-persada-green-ink: #9ae584;
    }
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
        radial-gradient(circle at 88% 12%, rgb(233 247 228 / 0.20) 0%, transparent 42%),
        radial-gradient(circle at 14% 90%, rgb(163 64 191 / 0.45) 0%, transparent 48%),
        linear-gradient(135deg, #6b2380 0%, #7d2996 50%, #9839b5 100%);
}

/* aqila-bright-theme:start */
.aqila-topbar-bright {
    background: linear-gradient(90deg, #6b2380 0%, #832c9e 55%, #9b3bb8 100%);
}

.aqila-aurora-hero {
    background:
        radial-gradient(circle at 12% 18%, rgb(226 247 219 / 0.95) 0%, transparent 42%),
        radial-gradient(circle at 86% 14%, rgb(239 224 250 / 0.98) 0%, transparent 46%),
        radial-gradient(circle at 72% 88%, rgb(255 248 230 / 0.95) 0%, transparent 44%),
        linear-gradient(180deg, #ffffff 0%, #fbf7ff 60%, #f7f4fc 100%);
}

.dark .aqila-aurora-hero {
    background:
        radial-gradient(circle at 14% 16%, rgb(92 191 64 / 0.14) 0%, transparent 42%),
        radial-gradient(circle at 84% 18%, rgb(163 64 191 / 0.26) 0%, transparent 46%),
        linear-gradient(180deg, #1b1324 0%, #15101d 100%);
}

.aqila-aurora-band {
    background:
        radial-gradient(circle at 10% 10%, rgb(233 247 228 / 0.92) 0%, transparent 45%),
        radial-gradient(circle at 90% 85%, rgb(244 233 247 / 0.95) 0%, transparent 48%),
        linear-gradient(135deg, #f3fbf0 0%, #ffffff 50%, #f8f1fc 100%);
}

.dark .aqila-aurora-band {
    background:
        radial-gradient(circle at 12% 14%, rgb(92 191 64 / 0.10) 0%, transparent 45%),
        radial-gradient(circle at 88% 85%, rgb(163 64 191 / 0.18) 0%, transparent 48%),
        linear-gradient(135deg, #181320 0%, #20172b 100%);
}

.aqila-dot-grid {
    background-image: radial-gradient(rgb(107 35 128 / 0.10) 1px, transparent 1px);
    background-size: 26px 26px;
}

.dark .aqila-dot-grid {
    background-image: radial-gradient(rgb(255 255 255 / 0.08) 1px, transparent 1px);
}

.aqila-bento-card {
    box-shadow: 0 10px 30px -18px rgb(107 35 128 / 0.22);
    transition:
        transform 220ms cubic-bezier(0.22, 1, 0.36, 1),
        border-color 220ms cubic-bezier(0.22, 1, 0.36, 1),
        box-shadow 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.aqila-bento-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 18px 36px -20px rgb(107 35 128 / 0.28);
}

.aqila-magnetic {
    will-change: transform;
    transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

@media (prefers-reduced-motion: reduce) {
    .aqila-bento-card,
    .aqila-magnetic {
        transition: none !important;
        transform: none !important;
    }
}
/* aqila-bright-theme:end */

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

/* aqila-dark-mode:start */
@layer base {
    :root {
        color-scheme: light;
    }

    .dark {
        color-scheme: dark;
    }

    .dark *,
    .dark ::after,
    .dark ::before,
    .dark ::backdrop,
    .dark ::file-selector-button {
        border-color: var(--color-muted-border, currentColor);
    }
}

@layer utilities {
    /* Permukaan putih & sticky bar (kecualikan elemen Flux yang sudah punya dark:bg-*) */
    :where(.dark) .bg-white:where(:not([class*="dark:bg-"])) {
        background-color: #1a1522;
    }

    :where(.dark) .bg-white\/95:where(:not([class*="dark:bg-"])) {
        background-color: rgb(26 21 34 / 0.95);
    }

    :where(.dark) .bg-white\/80:where(:not([class*="dark:bg-"])) {
        background-color: rgb(26 21 34 / 0.8);
    }

    :where(.dark) .bg-white\/70:where(:not([class*="dark:bg-"])) {
        background-color: rgb(26 21 34 / 0.7);
    }

    :where(.dark) .hover\:bg-white:where(:not([class*="dark:hover:bg-"])):hover {
        background-color: #241d2e;
    }

    /* Permukaan mint padat (biarkan text-light-mint & bg-light-mint/15..20 di hero tetap terang) */
    :where(.dark) .bg-light-mint:where(:not([class*="dark:bg-"])) {
        background-color: #1b3118;
    }

    :where(.dark) .bg-light-mint\/70:where(:not([class*="dark:bg-"])) {
        background-color: rgb(27 49 24 / 0.8);
    }

    :where(.dark) .bg-light-mint\/75:where(:not([class*="dark:bg-"])) {
        background-color: rgb(27 49 24 / 0.85);
    }

    :where(.dark) .hover\:bg-light-mint\/30:where(:not([class*="dark:hover:bg-"])):hover {
        background-color: rgb(27 49 24 / 0.55);
    }

    :where(.dark) .hover\:bg-light-mint:where(:not([class*="dark:hover:bg-"])):hover {
        background-color: #243e20;
    }

    :where(.dark) .bg-persada-green.hover\:bg-light-mint:hover {
        background-color: #d8f3cf;
    }

    /* Tipografi utama (bg-ink-slate & tombol bg-persada-green dijaga tetap kontras) */
    :where(.dark) .text-ink-slate:where(:not(.bg-persada-green):not(.bg-amber-300):not([class*="dark:text-"])) {
        color: #f1edf7;
    }

    :where(.dark) .text-ink-slate\/90:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.9);
    }

    :where(.dark) .text-ink-slate\/85:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.85);
    }

    :where(.dark) .text-ink-slate\/80:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.8);
    }

    :where(.dark) .text-ink-slate\/75:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.75);
    }

    :where(.dark) .text-ink-slate\/70:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.7);
    }

    :where(.dark) .text-ink-slate\/65:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.65);
    }

    :where(.dark) .text-ink-slate\/60:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.6);
    }

    :where(.dark) .text-ink-slate\/55:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.55);
    }

    :where(.dark) .text-ink-slate\/35:where(:not([class*="dark:text-"])) {
        color: rgb(241 237 247 / 0.35);
    }

    :where(.dark) .bg-persada-green.text-ink-slate,
    :where(.dark) .bg-persada-green .text-ink-slate,
    :where(.dark) .bg-amber-300.text-ink-slate,
    :where(.dark) .bg-amber-300 .text-ink-slate,
    :where(.dark) .bg-amber-300.text-amber-950,
    :where(.dark) .bg-amber-300 .text-amber-950 {
        color: #1e1b24;
    }

    /* Aksen ungu & hijau brand untuk teks, link, border, dan ring */
    :where(.dark) .text-deep-violet:where(:not([class*="dark:text-"])) {
        color: #d9aee9;
    }

    :where(.dark) .hover\:text-deep-violet:where(:not([class*="dark:hover:text-"])):hover {
        color: #e6c8f2;
    }

    :where(.dark) .selection\:text-deep-violet::selection {
        color: #e6c8f2;
    }

    :where(.dark) .text-aqila-purple:where(:not([class*="dark:text-"])) {
        color: #d492eb;
    }

    :where(.dark) .hover\:text-aqila-purple:where(:not([class*="dark:hover:text-"])):hover {
        color: #e2b1f2;
    }

    :where(.dark) .text-\[\#2f6e1f\]:where(:not([class*="dark:text-"])) {
        color: #89dc6f;
    }

    :where(.dark) .hover\:text-\[\#2f6e1f\]:where(:not([class*="dark:hover:text-"])):hover {
        color: #9ee587;
    }

    :where(.dark) .text-\[\#235417\]:where(:not([class*="dark:text-"])) {
        color: #a3e88e;
    }

    :where(.dark) .border-deep-violet:where(:not([class*="dark:border-"])) {
        border-color: #b678cc;
    }

    :where(.dark) .border-deep-violet\/15:where(:not([class*="dark:border-"])) {
        border-color: rgb(182 120 204 / 0.28);
    }

    :where(.dark) .ring-deep-violet\/15:where(:not([class*="dark:ring-"])) {
        --tw-ring-color: rgb(182 120 204 / 0.3);
    }

    :where(.dark) .ring-deep-violet\/20:where(:not([class*="dark:ring-"])) {
        --tw-ring-color: rgb(182 120 204 / 0.35);
    }

    :where(.dark) [class*="[&_a]:text-deep-violet"] a {
        color: #d9aee9;
    }

    :where(.dark) [class*="[&_a]:text-deep-violet"] a:hover {
        color: #e6c8f2;
    }

    :where(.dark) [class*="file:text-deep-violet"]::file-selector-button {
        color: #d9aee9;
    }

    :where(.dark) [class*="file:text-ink-slate"]::file-selector-button {
        color: #f1edf7;
    }

    /* Warna status: amber, rose, sky */
    :where(.dark) .bg-amber-50:where(:not([class*="dark:bg-"])) {
        background-color: #2b1f0d;
    }

    :where(.dark) .bg-amber-50\/75:where(:not([class*="dark:bg-"])) {
        background-color: rgb(43 31 13 / 0.8);
    }

    :where(.dark) .bg-amber-50\/80:where(:not([class*="dark:bg-"])) {
        background-color: rgb(43 31 13 / 0.85);
    }

    :where(.dark) .bg-amber-100:where(:not([class*="dark:bg-"])) {
        background-color: #3b290f;
    }

    :where(.dark) .border-amber-200:where(:not([class*="dark:border-"])) {
        border-color: rgb(217 119 6 / 0.38);
    }

    :where(.dark) .border-amber-300:where(:not([class*="dark:border-"])) {
        border-color: rgb(245 158 11 / 0.45);
    }

    :where(.dark) .text-amber-700:where(:not([class*="dark:text-"])),
    :where(.dark) .text-amber-800:where(:not([class*="dark:text-"])) {
        color: #fcd34d;
    }

    :where(.dark) .text-amber-800\/80:where(:not([class*="dark:text-"])) {
        color: rgb(252 211 77 / 0.8);
    }

    :where(.dark) .text-amber-900:where(:not([class*="dark:text-"])),
    :where(.dark) .text-amber-950:where(:not(.bg-amber-300):not([class*="dark:text-"])) {
        color: #fde68a;
    }

    :where(.dark) .bg-rose-50:where(:not([class*="dark:bg-"])) {
        background-color: #2e1420;
    }

    :where(.dark) .bg-rose-50\/60:where(:not([class*="dark:bg-"])) {
        background-color: rgb(46 20 32 / 0.72);
    }

    :where(.dark) .bg-rose-100:where(:not([class*="dark:bg-"])) {
        background-color: #3e1929;
    }

    :where(.dark) .border-rose-200:where(:not([class*="dark:border-"])) {
        border-color: rgb(244 63 94 / 0.35);
    }

    :where(.dark) .border-rose-300:where(:not([class*="dark:border-"])) {
        border-color: rgb(251 113 133 / 0.45);
    }

    :where(.dark) .text-rose-600:where(:not([class*="dark:text-"])) {
        color: #fb7185;
    }

    :where(.dark) .text-rose-700:where(:not([class*="dark:text-"])),
    :where(.dark) .text-rose-800:where(:not([class*="dark:text-"])) {
        color: #fda4af;
    }

    :where(.dark) .text-rose-900:where(:not([class*="dark:text-"])),
    :where(.dark) .text-rose-950:where(:not([class*="dark:text-"])) {
        color: #fecdd3;
    }

    :where(.dark) .text-rose-900\/80:where(:not([class*="dark:text-"])) {
        color: rgb(254 205 211 / 0.8);
    }

    :where(.dark) .hover\:bg-rose-50:where(:not([class*="dark:hover:bg-"])):hover {
        background-color: rgb(136 19 55 / 0.34);
    }

    :where(.dark) .hover\:border-rose-200:where(:not([class*="dark:hover:border-"])):hover {
        border-color: rgb(244 63 94 / 0.45);
    }

    :where(.dark) .hover\:text-rose-700:where(:not([class*="dark:hover:text-"])):hover {
        color: #fecdd3;
    }

    :where(.dark) .bg-sky-50:where(:not([class*="dark:bg-"])) {
        background-color: #12293a;
    }

    :where(.dark) .border-sky-200:where(:not([class*="dark:border-"])) {
        border-color: rgb(56 189 248 / 0.35);
    }

    :where(.dark) .text-sky-800:where(:not([class*="dark:text-"])) {
        color: #7dd3fc;
    }
}

/* Komponen peta MapLibre GL di luar layer agar menimpa CSS vendor */
.dark .maplibregl-popup-content {
    background-color: #1a1522;
    color: #f1edf7;
}

.dark .maplibregl-popup-anchor-top .maplibregl-popup-tip,
.dark .maplibregl-popup-anchor-top-left .maplibregl-popup-tip,
.dark .maplibregl-popup-anchor-top-right .maplibregl-popup-tip {
    border-bottom-color: #1a1522;
}

.dark .maplibregl-popup-anchor-bottom .maplibregl-popup-tip,
.dark .maplibregl-popup-anchor-bottom-left .maplibregl-popup-tip,
.dark .maplibregl-popup-anchor-bottom-right .maplibregl-popup-tip {
    border-top-color: #1a1522;
}

.dark .maplibregl-popup-anchor-left .maplibregl-popup-tip {
    border-right-color: #1a1522;
}

.dark .maplibregl-popup-anchor-right .maplibregl-popup-tip {
    border-left-color: #1a1522;
}

.dark .maplibregl-ctrl-group {
    background-color: #1a1522;
    border: 1px solid #3b304a;
}

.dark .maplibregl-ctrl-group button + button {
    border-top-color: #3b304a;
}

.dark .maplibregl-ctrl-group button .maplibregl-ctrl-icon {
    filter: invert(0.9);
}

.dark .maplibregl-ctrl-group button:hover {
    background-color: #261f31;
}
/* aqila-dark-mode:end */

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
/* aqila-navbar-motion:start */
.aqila-navbar {
    width: 100%;
    max-width: 100%;
    border: 1px solid transparent;
    border-bottom-color: rgb(226 220 236 / 0.85);
    border-radius: 0;
    background-color: rgb(255 255 255 / 0.82);
    -webkit-backdrop-filter: blur(12px);
    backdrop-filter: blur(12px);
    box-shadow: 0 0 0 0 rgb(107 35 128 / 0);
    transform: translate3d(0, 0, 0);
    transition:
        transform 360ms cubic-bezier(0.22, 1, 0.36, 1),
        width 360ms cubic-bezier(0.22, 1, 0.36, 1),
        max-width 360ms cubic-bezier(0.22, 1, 0.36, 1),
        border-radius 360ms cubic-bezier(0.22, 1, 0.36, 1),
        background-color 280ms cubic-bezier(0.22, 1, 0.36, 1),
        border-color 280ms cubic-bezier(0.22, 1, 0.36, 1),
        box-shadow 360ms cubic-bezier(0.22, 1, 0.36, 1),
        opacity 240ms ease;
}

.dark .aqila-navbar {
    border-bottom-color: rgb(255 255 255 / 0.10);
    background-color: rgb(27 19 36 / 0.86);
}

.aqila-navbar.is-scrolled {
    width: calc(100% - 1rem);
    border-color: rgb(107 35 128 / 0.16);
    border-radius: 1.125rem;
    background-color: rgb(255 255 255 / 0.93);
    -webkit-backdrop-filter: blur(18px) saturate(145%);
    backdrop-filter: blur(18px) saturate(145%);
    box-shadow:
        0 14px 34px -18px rgb(107 35 128 / 0.28),
        0 2px 8px -4px rgb(43 19 53 / 0.08);
    transform: translate3d(0, 0.625rem, 0);
}

.dark .aqila-navbar.is-scrolled {
    border-color: rgb(255 255 255 / 0.16);
    background-color: rgb(27 19 36 / 0.93);
    box-shadow: 0 18px 38px -18px rgb(0 0 0 / 0.60);
}

@media (min-width: 1024px) {
    .aqila-navbar {
        max-width: 120rem;
    }

    .aqila-navbar.is-scrolled {
        width: calc(100% - 2rem);
        max-width: 72rem;
    }
}

.aqila-navbar.is-hidden {
    transform: translate3d(0, -125%, 0);
    opacity: 0;
    pointer-events: none;
}

.aqila-navbar.is-menu-open,
.aqila-navbar.is-scrolled.is-menu-open {
    width: 100%;
    max-width: 100%;
    border-radius: 0;
    border-color: transparent;
    border-bottom-color: rgb(226 220 236 / 0.9);
    transform: translate3d(0, 0, 0);
    opacity: 1;
    pointer-events: auto;
}

.dark .aqila-navbar.is-menu-open,
.dark .aqila-navbar.is-scrolled.is-menu-open {
    border-bottom-color: rgb(255 255 255 / 0.12);
}

.aqila-navbar-inner {
    height: 4rem;
    transition: height 320ms cubic-bezier(0.22, 1, 0.36, 1);
}

.aqila-navbar.is-scrolled .aqila-navbar-inner {
    height: 3.375rem;
}

.aqila-navbar-logo {
    transition: transform 320ms cubic-bezier(0.22, 1, 0.36, 1);
}

.aqila-navbar.is-scrolled .aqila-navbar-logo {
    transform: scale(0.9);
}

.aqila-navbar-progress {
    position: absolute;
    left: 0;
    right: 0;
    bottom: -1px;
    height: 2px;
    border-radius: 9999px;
    background: linear-gradient(90deg, #6b2380 0%, #a340bf 55%, #5cbf40 100%);
    transform-origin: left center;
    transition:
        left 320ms cubic-bezier(0.22, 1, 0.36, 1),
        right 320ms cubic-bezier(0.22, 1, 0.36, 1),
        opacity 220ms ease;
    pointer-events: none;
}

.aqila-navbar.is-scrolled .aqila-navbar-progress {
    left: 1.125rem;
    right: 1.125rem;
}

.aqila-nav-link {
    position: relative;
    padding-block: 0.25rem;
}

.aqila-nav-link::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: -2px;
    height: 2px;
    border-radius: 9999px;
    background: linear-gradient(90deg, #6b2380 0%, #5cbf40 100%);
    transform: scaleX(0);
    transform-origin: left center;
    transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1);
}

.aqila-nav-link:hover::after,
.aqila-nav-link:focus-visible::after,
.aqila-nav-link[aria-current="page"]::after,
.aqila-nav-link[aria-expanded="true"]::after,
.aqila-nav-link.is-active::after {
    transform: scaleX(1);
}

@media (prefers-reduced-motion: reduce) {
    .aqila-navbar,
    .aqila-navbar-inner,
    .aqila-navbar-logo,
    .aqila-navbar-progress,
    .aqila-nav-link::after {
        transition: none !important;
    }

    .aqila-navbar.is-scrolled,
    .aqila-navbar.is-hidden,
    .aqila-navbar.is-scrolled .aqila-navbar-logo {
        transform: none !important;
        opacity: 1 !important;
        pointer-events: auto !important;
    }
}
/* aqila-navbar-motion:end */
/* aqila-home-motion:start */
.aqila-spring-enter {
    transition:
        opacity 210ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 280ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

.aqila-spring-enter-start {
    opacity: 0;
    transform: translateY(-6px) scale(0.92);
}

.aqila-spring-enter-end {
    opacity: 1;
    transform: translateY(0) scale(1);
}

.aqila-spring-leave {
    transition:
        opacity 130ms ease-in,
        transform 150ms cubic-bezier(0.4, 0, 1, 1);
}

.aqila-spring-leave-start {
    opacity: 1;
    transform: translateY(0) scale(1);
}

.aqila-spring-leave-end {
    opacity: 0;
    transform: translateY(-4px) scale(0.95);
}

.aqila-drawer-enter {
    transition:
        opacity 220ms ease-out,
        transform 300ms cubic-bezier(0.34, 1.32, 0.64, 1);
}

.aqila-drawer-enter-start {
    opacity: 0;
    transform: translateY(-10px) scaleY(0.96);
    transform-origin: top center;
}

.aqila-drawer-enter-end {
    opacity: 1;
    transform: translateY(0) scaleY(1);
    transform-origin: top center;
}

.aqila-drawer-leave {
    transition:
        opacity 150ms ease-in,
        transform 160ms ease-in;
}

.aqila-drawer-leave-start {
    opacity: 1;
    transform: translateY(0) scaleY(1);
    transform-origin: top center;
}

.aqila-drawer-leave-end {
    opacity: 0;
    transform: translateY(-8px) scaleY(0.97);
    transform-origin: top center;
}

@media (prefers-reduced-motion: reduce) {
    .aqila-spring-enter,
    .aqila-spring-leave,
    .aqila-drawer-enter,
    .aqila-drawer-leave {
        transition: none !important;
        transform: none !important;
    }
}
/* aqila-home-motion:end */


=== resources\views\layouts\public.blade.php ===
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
    $showMentorLink = $authUser !== null && ($authUser->hasRole('mentor') || $authUser->mentorProfile()->exists());
    $showAdminLink = $authUser !== null && ! $authUser->isBlocked() && $authUser->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);

    $onHomePage = request()->routeIs('home');
    $isInfoActive = request()->routeIs('blog.*', 'faq.*', 'page.*');
    $isPortalActive = request()->routeIs('student.*', 'mentor.*', 'dashboard');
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
                        default => 'Info',
                    },
                    'dotClasses' => match ($announcement->style) {
                        'promo' => 'bg-persada-green',
                        'warning' => 'bg-amber-300',
                        default => 'bg-light-mint',
                    },
                    'message' => $announcement->message,
                ])->all()
                : [[
                    'badgeLabel' => 'Semarang',
                    'dotClasses' => 'bg-persada-green',
                    'message' => 'Kelas Reguler di Cabang Resmi & Privat ke Rumah',
                ]];
        @endphp

        <div class="border-b border-white/15 bg-deep-violet text-[11px] text-white/95 sm:text-xs">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-1.5 sm:px-6 lg:px-8">
                <div class="aqila-marquee min-w-0 flex-1 overflow-hidden">
                    @for ($track = 0; $track < 2; $track++)
                        <div class="aqila-marquee-group" @if ($track === 1) aria-hidden="true" @endif>
                            @foreach ($marqueeItems as $item)
                                <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap">
                                    <span class="size-1.5 rounded-full {{ $item['dotClasses'] }}"></span>
                                    <span class="font-bold uppercase tracking-[0.12em] text-white">{{ $item['badgeLabel'] }}</span>
                                    <span class="text-white/40" aria-hidden="true">&middot;</span>
                                    <span class="font-medium text-white/85">{{ $item['message'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        <header
            x-data="{
                scrolled: false,
                hiddenBar: false,
                progress: 0,
                lastY: 0,
                mobileMenuOpen: false,
                openMenu: null,
                syncScroll(force = false) {
                    const y = Math.max(0, window.scrollY || 0);
                    const max = document.documentElement.scrollHeight - window.innerHeight;
                    this.progress = max > 0 ? Math.min(1, y / max) : 0;
                    if (force) {
                        this.scrolled = y > 32;
                        this.hiddenBar = false;
                        this.lastY = y;
                        return;
                    }
                    if (!this.scrolled && y > 44) {
                        this.scrolled = true;
                    } else if (this.scrolled && y < 14) {
                        this.scrolled = false;
                    }
                    const canHide = window.innerWidth < 1024 && !this.mobileMenuOpen && this.openMenu === null;
                    if (!canHide || y < 140) {
                        this.hiddenBar = false;
                    } else if (y > this.lastY + 10) {
                        this.hiddenBar = true;
                    } else if (y < this.lastY - 8) {
                        this.hiddenBar = false;
                    }
                    this.lastY = y;
                }
            }"
            x-init="syncScroll(true)"
            @scroll.window.passive="syncScroll()"
            @resize.window.passive="syncScroll()"
            @keydown.escape.window="openMenu = null; mobileMenuOpen = false"
            x-on:livewire:navigated.window="openMenu = null; mobileMenuOpen = false; $nextTick(() => syncScroll(true))"
            class="aqila-navbar sticky top-0 z-50 mx-auto"
            :class="{
                'is-scrolled': scrolled,
                'is-hidden': hiddenBar,
                'is-menu-open': mobileMenuOpen
            }"
        >
            <span
                aria-hidden="true"
                class="aqila-navbar-progress"
                :style="`transform: scaleX(${progress}); opacity: ${scrolled ? 1 : 0}`"
            ></span>
            <div class="aqila-navbar-inner mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 sm:px-8 lg:px-10">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-ink-slate dark:text-white" wire:navigate>
                    <span class="aqila-navbar-logo flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white p-0.5 shadow-xs ring-1 ring-deep-violet/15 dark:ring-white/20">
                        <x-app-logo-icon class="size-full object-contain" />
                    </span>
                    <span class="font-display text-base font-bold tracking-tight text-ink-slate dark:text-white">
                        {{ config('app.name', 'Aqila Persada') }}
                    </span>
                </a>

                <nav class="hidden items-center gap-6 lg:flex" aria-label="Navigasi utama">
                    <a
                        href="{{ route('branches.index') }}"
                        @if (request()->routeIs('branches.*')) aria-current="page" @endif
                        class="aqila-nav-link text-sm font-semibold transition duration-200 {{ request()->routeIs('branches.*') ? 'text-deep-violet dark:text-[#e4c8f0]' : 'text-ink-slate/75 hover:text-deep-violet dark:text-white/80 dark:hover:text-white' }}"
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
                            class="aqila-nav-link inline-flex cursor-pointer items-center gap-1 text-sm font-semibold transition duration-200 {{ $isInfoActive ? 'is-active text-deep-violet dark:text-[#e4c8f0]' : 'text-ink-slate/75 hover:text-deep-violet dark:text-white/80 dark:hover:text-white' }}"
                        >
                            {{ __('Informasi') }}
                            <svg
                                class="size-4 opacity-70 transition-transform duration-200"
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
                            x-transition:enter="aqila-spring-enter"
                            x-transition:enter-start="aqila-spring-enter-start"
                            x-transition:enter-end="aqila-spring-enter-end"
                            x-transition:leave="aqila-spring-leave"
                            x-transition:leave-start="aqila-spring-leave-start"
                            x-transition:leave-end="aqila-spring-leave-end"
                            role="menu"
                            class="absolute left-0 top-full z-50 mt-4 w-56 origin-top-left rounded-xl border border-muted-border bg-white p-1.5 shadow-xl shadow-black/15"
                        >
                            <a
                                href="{{ $onHomePage ? '#program' : route('home').'#program' }}"
                                role="menuitem"
                                @click="openMenu = null"
                                @if (! $onHomePage) wire:navigate @endif
                                class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet"
                            >
                                {{ __('Program & Paket') }}
                            </a>
                            <a
                                href="{{ $onHomePage ? '#formula-3t' : route('home').'#formula-3t' }}"
                                role="menuitem"
                                @click="openMenu = null"
                                @if (! $onHomePage) wire:navigate @endif
                                class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet"
                            >
                                {{ __('Formula 3T') }}
                            </a>
                            <div class="my-1 border-t border-muted-border"></div>
                            <a
                                href="{{ route('blog.index') }}"
                                role="menuitem"
                                @click="openMenu = null"
                                @if (request()->routeIs('blog.*')) aria-current="page" @endif
                                class="flex items-center rounded-lg px-3 py-2 text-sm transition {{ request()->routeIs('blog.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                wire:navigate
                            >
                                {{ __('Blog & Artikel') }}
                            </a>
                            <a
                                href="{{ route('faq.index') }}"
                                role="menuitem"
                                @click="openMenu = null"
                                @if (request()->routeIs('faq.*')) aria-current="page" @endif
                                class="flex items-center rounded-lg px-3 py-2 text-sm transition {{ request()->routeIs('faq.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                wire:navigate
                            >
                                {{ __('FAQ & Testimoni') }}
                            </a>
                            @if ($footerPages->isNotEmpty())
                                <div class="my-1 border-t border-muted-border"></div>
                                @foreach ($footerPages as $footerPage)
                                    @php
                                        $isCurrentPage = request()->routeIs('page.show') && request()->route('slug') === $footerPage->slug;
                                    @endphp
                                    <a
                                        href="{{ route('page.show', $footerPage->slug) }}"
                                        role="menuitem"
                                        @click="openMenu = null"
                                        @if ($isCurrentPage) aria-current="page" @endif
                                        class="flex items-center rounded-lg px-3 py-2 text-sm transition {{ $isCurrentPage ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                        wire:navigate
                                    >
                                        {{ $footerPage->title }}
                                    </a>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    @auth
                        <div class="relative" @click.outside="if (openMenu === 'portal') openMenu = null">
                            <button
                                type="button"
                                @click="openMenu = openMenu === 'portal' ? null : 'portal'"
                                :aria-expanded="(openMenu === 'portal').toString()"
                                aria-haspopup="menu"
                                class="aqila-nav-link inline-flex cursor-pointer items-center gap-1 text-sm font-semibold transition duration-200 {{ $isPortalActive ? 'is-active text-deep-violet dark:text-[#e4c8f0]' : 'text-ink-slate/75 hover:text-deep-violet dark:text-white/80 dark:hover:text-white' }}"
                            >
                                {{ __('Portal') }}
                                <svg
                                    class="size-4 opacity-70 transition-transform duration-200"
                                    :class="openMenu === 'portal' ? 'rotate-180' : ''"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div
                                x-show="openMenu === 'portal'"
                                x-cloak
                                x-transition:enter="aqila-spring-enter"
                                x-transition:enter-start="aqila-spring-enter-start"
                                x-transition:enter-end="aqila-spring-enter-end"
                                x-transition:leave="aqila-spring-leave"
                                x-transition:leave-start="aqila-spring-leave-start"
                                x-transition:leave-end="aqila-spring-leave-end"
                                role="menu"
                                class="absolute right-0 top-full z-50 mt-4 w-52 origin-top-right rounded-xl border border-muted-border bg-white p-1.5 shadow-xl shadow-black/15"
                            >
                                <a
                                    href="{{ route('student.dashboard') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('student.*')) aria-current="page" @endif
                                    class="flex items-center rounded-lg px-3 py-2 text-sm transition {{ request()->routeIs('student.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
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
                                        class="flex items-center rounded-lg px-3 py-2 text-sm transition {{ request()->routeIs('mentor.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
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
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet"
                                    >
                                        {{ __('Panel Admin') }}
                                    </a>
                                @endif
                                <div class="my-1 border-t border-muted-border"></div>
                                <a
                                    href="{{ route('dashboard') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('dashboard')) aria-current="page" @endif
                                    class="flex items-center rounded-lg px-3 py-2 text-sm transition {{ request()->routeIs('dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                    wire:navigate
                                >
                                    {{ __('Dashboard') }}
                                </a>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="aqila-nav-link text-sm font-semibold text-ink-slate/75 transition duration-200 hover:text-deep-violet dark:text-white/80 dark:hover:text-white" wire:navigate>
                            {{ __('Masuk') }}
                        </a>
                    @endauth

                    <span class="h-4 w-px bg-muted-border dark:bg-white/15" aria-hidden="true"></span>

                    <div class="flex items-center gap-3">
                        <x-theme-toggle variant="header-light" />

                        <a href="{{ route('booking.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-persada-green px-4 py-2 text-sm font-bold text-ink-slate transition duration-200 hover:bg-[#4eb233] hover:text-white active:scale-[0.98]" wire:navigate>
                            {{ __('Pesan Kelas') }}
                        </a>
                    </div>
                </nav>

                <div class="flex items-center gap-2 lg:hidden">
                    <x-theme-toggle variant="header-light" />
                    <a href="{{ route('booking.create') }}" class="inline-flex items-center rounded-lg bg-persada-green px-3 py-1.5 text-xs font-bold text-ink-slate transition hover:bg-[#4eb233] hover:text-white active:scale-[0.98] sm:text-sm" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </a>
                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        :aria-expanded="mobileMenuOpen.toString()"
                        aria-label="Buka menu navigasi"
                        class="inline-flex size-9 items-center justify-center rounded-lg border border-muted-border bg-white/80 text-deep-violet transition hover:bg-soft-lavender dark:border-white/20 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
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
                x-transition:enter="aqila-drawer-enter"
                x-transition:enter-start="aqila-drawer-enter-start"
                x-transition:enter-end="aqila-drawer-enter-end"
                x-transition:leave="aqila-drawer-leave"
                x-transition:leave-start="aqila-drawer-leave-start"
                x-transition:leave-end="aqila-drawer-leave-end"
                class="border-t border-muted-border/80 bg-white/95 px-5 py-3 backdrop-blur-md lg:hidden dark:border-white/15 dark:bg-[#1b1324]/95"
            >
                <nav class="flex flex-col gap-0.5" aria-label="Navigasi seluler">
                    <a href="{{ route('branches.index') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                        {{ __('Cabang') }}
                    </a>
                    <a href="{{ route('blog.index') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                        {{ __('Blog') }}
                    </a>
                    <a href="{{ route('faq.index') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                        {{ __('FAQ') }}
                    </a>
                    @foreach ($footerPages as $footerPage)
                        <a href="{{ route('page.show', $footerPage->slug) }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                            {{ $footerPage->title }}
                        </a>
                    @endforeach
                    @auth
                        <div class="my-1.5 border-t border-muted-border dark:border-white/10"></div>
                        <a href="{{ route('student.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                            {{ __('Area Siswa') }}
                        </a>
                        @if ($showMentorLink)
                            <a href="{{ route('mentor.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                                {{ __('Portal Mentor') }}
                            </a>
                        @endif
                        @if ($showAdminLink)
                            <a href="{{ url('/admin') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10">
                                {{ __('Panel Admin') }}
                            </a>
                        @endif
                        <a href="{{ route('dashboard') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet dark:text-white/90 dark:hover:bg-white/10" wire:navigate>
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <div class="my-1.5 border-t border-muted-border dark:border-white/10"></div>
                        <a href="{{ route('login') }}" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 text-sm font-semibold text-deep-violet transition hover:bg-soft-lavender dark:text-light-mint dark:hover:bg-white/10" wire:navigate>
                            {{ __('Masuk') }}
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main wire:transition.navigate class="{{ $onHomePage ? 'w-full flex-1' : 'mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8' }}">
            {{ $slot }}
        </main>

        <footer class="{{ $onHomePage ? '' : 'mt-8' }} border-t border-white/15 bg-deep-violet text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:grid-cols-2 sm:px-8 lg:grid-cols-12 lg:px-10">
                <div class="space-y-4 sm:col-span-2 lg:col-span-6">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white" wire:navigate>
                        <span class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white p-0.5 ring-1 ring-white/25">
                            <x-app-logo-icon class="size-full object-contain" />
                        </span>
                        <span class="leading-tight">
                            <span class="block font-display text-base font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                            <span class="block text-xs text-white/60">Terarah &middot; Terlatih &middot; Terukur</span>
                        </span>
                    </a>
                    <p class="max-w-md text-sm leading-relaxed text-white/70">
                        Layanan bimbingan belajar tatap muka kelas reguler di cabang resmi dan privat ke rumah, dilengkapi pemantauan jadwal, kehadiran mentor, serta rapor digital ber-QR.
                    </p>

                    @if ($footerAddress !== null || $footerWhatsappUrl !== null || $footerHours !== null)
                        <div class="space-y-1.5 pt-1 text-sm text-white/75">
                            @if ($footerAddress !== null)
                                <p><span class="text-white/50">Alamat:</span> {{ $footerAddress }}</p>
                            @endif
                            @if ($footerHours !== null)
                                <p><span class="text-white/50">Jam layanan:</span> {{ $footerHours }}</p>
                            @endif
                            @if ($footerWhatsappUrl !== null)
                                <p>
                                    <span class="text-white/50">WhatsApp:</span>
                                    <a href="{{ $footerWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="underline decoration-persada-green/70 underline-offset-4 transition hover:text-light-mint">
                                        +{{ $footerWhatsappDigits }}
                                    </a>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="space-y-3 lg:col-span-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/50">Navigasi</p>
                    <ul class="space-y-2.5 text-sm text-white/80">
                        <li><a href="{{ route('home') }}" class="transition hover:text-white" wire:navigate>Beranda</a></li>
                        <li><a href="{{ route('booking.create') }}" class="transition hover:text-white" wire:navigate>Pesan Kelas</a></li>
                        <li><a href="{{ route('branches.index') }}" class="transition hover:text-white" wire:navigate>Cabang &amp; Jadwal</a></li>
                        <li><a href="{{ route('blog.index') }}" class="transition hover:text-white" wire:navigate>Blog &amp; Artikel</a></li>
                        <li><a href="{{ route('faq.index') }}" class="transition hover:text-white" wire:navigate>FAQ &amp; Testimoni</a></li>
                    </ul>
                </div>

                <div class="space-y-3 lg:col-span-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/50">Informasi</p>
                    @if ($footerPages->isNotEmpty())
                        <ul class="space-y-2.5 text-sm text-white/80">
                            @foreach ($footerPages as $footerPage)
                                <li>
                                    <a href="{{ route('page.show', $footerPage->slug) }}" class="transition hover:text-white" wire:navigate>
                                        {{ $footerPage->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm leading-relaxed text-white/60">
                            Informasi resmi tambahan akan ditampilkan di sini setelah diterbitkan.
                        </p>
                    @endif
                </div>
            </div>
            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-5 py-4 text-xs text-white/55 sm:px-8 lg:px-10">
                    <span>&copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }}. Seluruh hak cipta dilindungi.</span>
                    <span>Semarang, Jawa Tengah</span>
                </div>
            </div>
        </footer>

        <div
            x-data="{ visible: false }"
            x-init="visible = window.scrollY > 420"
            @scroll.window.passive="visible = window.scrollY > 420"
            x-on:livewire:navigated.window="visible = window.scrollY > 420"
            class="pointer-events-none fixed right-4 bottom-4 z-40 flex flex-col items-end gap-2 sm:right-6 sm:bottom-6"
        >
            @if ($footerWhatsappUrl !== null)
                <a
                    href="{{ $footerWhatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Chat WhatsApp Bimbel Aqila Persada"
                    title="Chat WhatsApp"
                    class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-xl bg-persada-green text-ink-slate shadow-lg shadow-black/20 transition duration-200 hover:-translate-y-0.5 hover:bg-light-mint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 active:scale-95"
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
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                aria-label="Kembali ke atas"
                title="Kembali ke atas"
                class="pointer-events-auto inline-flex size-10 cursor-pointer items-center justify-center rounded-xl border border-white/25 bg-deep-violet text-white shadow-lg shadow-deep-violet/25 transition duration-200 hover:-translate-y-0.5 hover:bg-aqila-purple focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green active:scale-95"
            >
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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


=== resources\views\components\theme-toggle.blade.php ===
@props([
    'variant' => 'surface',
])

@php
    $classes = match ($variant) {
        'header' => 'inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition duration-200 hover:bg-white/20 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green focus-visible:ring-offset-2 focus-visible:ring-offset-deep-violet active:scale-95',
        'header-light' => 'inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-muted-border bg-white/90 text-deep-violet transition duration-200 hover:border-aqila-purple/50 hover:bg-soft-lavender focus:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 active:scale-95 dark:border-white/25 dark:bg-white/10 dark:text-white dark:hover:bg-white/20 dark:focus-visible:ring-persada-green dark:focus-visible:ring-offset-[#1b1324]',
        default => 'inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-full border border-muted-border bg-white text-deep-violet shadow-sm transition duration-200 hover:border-aqila-purple/50 hover:bg-soft-lavender focus:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 active:scale-95 dark:border-[#3b304a] dark:bg-[#241c30] dark:text-[#e4c8f0] dark:hover:bg-[#2f2440]',
    };
@endphp

<button
    type="button"
    x-data
    x-on:click="$flux.dark = ! $flux.dark"
    x-bind:aria-pressed="Boolean($flux.dark).toString()"
    x-bind:aria-label="$flux.dark ? '{{ __('Aktifkan mode terang') }}' : '{{ __('Aktifkan mode gelap') }}'"
    x-bind:title="$flux.dark ? '{{ __('Aktifkan mode terang') }}' : '{{ __('Aktifkan mode gelap') }}'"
    aria-label="{{ __('Ganti mode terang atau gelap') }}"
    title="{{ __('Ganti mode terang atau gelap') }}"
    {{ $attributes->merge(['class' => $classes]) }}
>
    <svg class="block size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
    </svg>

    <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
    </svg>
</button>


=== resources\views\pages\⚡home.blade.php ===
<?php

use App\Models\FaqTestimonial;
use App\Models\Package;
use App\Models\Post;
use App\Services\PublicContentService;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Bimbel Aqila Persada Semarang | Les Privat & Reguler')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function packages(): Collection
    {
        return Package::query()
            ->where('is_active', true)
            ->orderBy('class_type')
            ->orderBy('grade_level')
            ->orderBy('price')
            ->get();
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    #[Computed]
    public function testimonials(): Collection
    {
        return app(PublicContentService::class)->publishedTestimonials(6);
    }

    /**
     * @return Collection<int, Post>
     */
    #[Computed]
    public function latestPosts(): Collection
    {
        return app(PublicContentService::class)->latestPublishedPosts(3);
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    #[Computed]
    public function faqs(): Collection
    {
        return app(PublicContentService::class)->publishedFaqs(5);
    }
};
?>

<div>
    @php
        $metaDescription = 'Bimbel Aqila Persada di Semarang: les privat dan reguler TK, SD, SMP, SMA bersama mentor terdekat. Calistung, Matematika, UTBK-SNBT, TKA. Daftar sekarang.';

        $homeSettings = \App\Models\Setting::valuesFor(['contact_whatsapp', 'service_areas']);
        $whatsappDigits = \App\Models\Setting::normalizeWhatsappDigits($homeSettings['contact_whatsapp'] ?? null);
        $whatsappUrl = $whatsappDigits !== null
            ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode('Halo Bimbel Aqila Persada, saya ingin konsultasi les privat atau reguler di Semarang.')
            : null;
        $serviceAreas = filled($homeSettings['service_areas'] ?? null)
            ? array_values(array_filter(array_map('trim', explode(',', $homeSettings['service_areas']))))
            : [];

        $organizationSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => 'Bimbel Aqila Persada',
            'description' => $metaDescription,
            'url' => route('home'),
            'areaServed' => [
                '@type' => 'City',
                'name' => 'Semarang',
            ],
            'telephone' => $whatsappDigits !== null ? '+'.$whatsappDigits : null,
        ]);

        $faqSchema = null;
        if ($this->faqs->isNotEmpty()) {
            $faqSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $this->faqs->map(fn (FaqTestimonial $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq->title_or_author,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq->content,
                    ],
                ])->values()->all(),
            ];
        }

        $hasReguler = $this->packages->contains('class_type', 'reguler');
        $hasPrivat = $this->packages->contains('class_type', 'privat');
        $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    @endphp

    @push('meta')
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ route('home') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Bimbel Aqila Persada Semarang | Les Privat &amp; Reguler">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ route('home') }}">
        <script type="application/ld+json">{!! json_encode($organizationSchema, $jsonFlags) !!}</script>
        @if ($faqSchema !== null)
            <script type="application/ld+json">{!! json_encode($faqSchema, $jsonFlags) !!}</script>
        @endif
    @endpush

        <section class="w-full border-b border-muted-border/80 bg-white dark:border-[#3b304a] dark:bg-[#17121f]">
        <div class="mx-auto max-w-6xl px-5 pt-14 pb-12 sm:px-8 sm:pt-20 sm:pb-16 lg:px-10 lg:pt-24 lg:pb-20">
            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                <div class="space-y-6 lg:col-span-7">
                    <p class="aqila-hero-in text-xs font-bold uppercase tracking-[0.14em] text-deep-violet dark:text-[#d9aee9]" style="--in-delay: 0ms;">
                        Semarang &middot; Privat ke Rumah &amp; Reguler Cabang
                    </p>

                    <h1 class="aqila-hero-in text-4xl font-extrabold leading-[1.08] tracking-[-0.03em] text-ink-slate sm:text-5xl lg:text-[3.35rem] dark:text-white" style="--in-delay: 60ms;">
                        Les privat &amp; reguler <span class="text-deep-violet dark:text-[#d9aee9]">TK sampai SMA</span> yang rapi &amp; terarah.
                    </h1>

                    <p class="aqila-hero-in max-w-xl text-base leading-relaxed text-ink-slate/75 sm:text-lg dark:text-[#c7bfd4]" style="--in-delay: 120ms;">
                        Bimbel Aqila Persada mendampingi siswa di Semarang mulai dari calistung dan pelajaran sekolah sampai persiapan UTBK-SNBT serta TKA bersama mentor terdekat.
                    </p>

                    <div class="aqila-hero-in flex flex-wrap items-center gap-3 pt-1" style="--in-delay: 180ms;">
                        <a href="{{ route('booking.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-persada-green px-6 py-3 text-sm font-bold text-ink-slate transition duration-200 hover:bg-[#4eb233] hover:text-white active:scale-[0.98]" wire:navigate>
                            Daftar Sekarang
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>

                        @if ($whatsappUrl !== null)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-lg border border-muted-border bg-white px-5 py-3 text-sm font-semibold text-ink-slate transition duration-200 hover:border-deep-violet/45 hover:text-deep-violet dark:border-[#3b304a] dark:bg-[#221a2d] dark:text-[#f2eef7] dark:hover:border-[#d9aee9]/50 dark:hover:text-[#e4c8f0]">
                                <flux:icon.message-circle class="size-4" />
                                Konsultasi WhatsApp
                            </a>
                        @else
                            <a href="{{ route('branches.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-muted-border bg-white px-5 py-3 text-sm font-semibold text-ink-slate transition duration-200 hover:border-deep-violet/45 hover:text-deep-violet dark:border-[#3b304a] dark:bg-[#221a2d] dark:text-[#f2eef7] dark:hover:border-[#d9aee9]/50 dark:hover:text-[#e4c8f0]" wire:navigate>
                                <flux:icon.map-pin class="size-4" />
                                Lihat Cabang &amp; Jadwal
                            </a>
                        @endif
                    </div>
                </div>

                <aside class="aqila-hero-in rounded-2xl border border-muted-border bg-[#f8f7fb] p-6 sm:p-7 lg:col-span-5 dark:border-[#3b304a] dark:bg-[#221a2d]" style="--in-delay: 140ms;" aria-label="Ringkasan layanan">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/55 dark:text-[#b9b0c7]">Ringkasan Belajar</p>
                    <dl class="mt-4 divide-y divide-muted-border/80 text-sm dark:divide-[#3b304a]">
                        <div class="flex items-baseline justify-between gap-4 py-3.5">
                            <dt class="font-medium text-ink-slate/65 dark:text-[#b9b0c7]">Format kelas</dt>
                            <dd class="text-right font-bold text-ink-slate dark:text-white">Privat 1-on-1 &amp; Reguler</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3.5">
                            <dt class="font-medium text-ink-slate/65 dark:text-[#b9b0c7]">Kapasitas reguler</dt>
                            <dd class="text-right font-bold tabular-nums text-ink-slate dark:text-white">Maks. 8&ndash;10 siswa</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3.5">
                            <dt class="font-medium text-ink-slate/65 dark:text-[#b9b0c7]">Durasi pertemuan</dt>
                            <dd class="text-right font-bold tabular-nums text-ink-slate dark:text-white">90 menit / sesi</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 py-3.5">
                            <dt class="font-medium text-ink-slate/65 dark:text-[#b9b0c7]">Pemantauan</dt>
                            <dd class="text-right font-bold text-ink-slate dark:text-white">Presensi &amp; rapor ber-QR</dd>
                        </div>
                        @if ($this->packages->isNotEmpty())
                            <div class="flex items-baseline justify-between gap-4 pt-3.5">
                                <dt class="font-medium text-ink-slate/65 dark:text-[#b9b0c7]">Paket tersedia</dt>
                                <dd class="text-right font-bold tabular-nums text-deep-violet dark:text-[#e4c8f0]">
                                    <span data-counter="{{ $this->packages->count() }}">{{ $this->packages->count() }}</span> paket aktif
                                </dd>
                            </div>
                        @endif
                    </dl>
                </aside>
            </div>

            <div class="mt-14 flex flex-col gap-3 border-t border-muted-border/70 pt-6 sm:flex-row sm:items-center sm:gap-6 dark:border-[#3b304a]">
                <span class="shrink-0 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/55 dark:text-[#b9b0c7]">Mata Pelajaran</span>
                @php
                    $subjectList = ['Calistung', 'Bahasa Indonesia', 'Bahasa Inggris', 'Matematika', 'IPA / IPAS', 'IPS', 'UTBK-SNBT', 'TKA'];
                @endphp
                <ul class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm font-medium text-ink-slate/80 dark:text-[#d6cfe0]">
                    @foreach ($subjectList as $idx => $subject)
                        <li class="inline-flex items-center gap-3">
                            @if ($idx > 0)
                                <span class="text-muted-border dark:text-[#4e4061]" aria-hidden="true">&middot;</span>
                            @endif
                            <span>{{ $subject }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section id="tentang" class="w-full border-b border-muted-border/80 bg-[#f8f7fb] dark:border-[#3b304a] dark:bg-[#14101c]">
        <div class="mx-auto grid max-w-6xl gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-12 lg:items-start lg:gap-16 lg:px-10">
            <div data-reveal class="space-y-4 lg:col-span-5">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-deep-violet dark:text-[#d9aee9]">Tentang Kami</p>
                <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">
                    Apa itu Bimbel Aqila Persada?
                </h2>
                <p class="text-base leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                    Bimbingan belajar di Semarang yang mendampingi siswa memahami pelajaran sekolah dalam suasana hangat dan sesuai ritme anak. <strong class="font-bold text-ink-slate dark:text-white">Aqila</strong> berarti cerdas dan bijak; <strong class="font-bold text-ink-slate dark:text-white">Persada</strong> berarti tempat yang tinggi.
                </p>
                <p class="text-sm leading-relaxed text-ink-slate/65 dark:text-[#b9b0c7]">
                    Dimulai dari asesmen awal, lanjut ke trik praktis yang mudah diingat seperti perkalian 9 dengan jari, hingga persiapan UTBK-SNBT dan TKA untuk jenjang SMA.
                </p>
            </div>

            <div data-stagger class="grid gap-10 sm:grid-cols-2 lg:col-span-7">
                <div class="border-t-2 border-persada-green pt-6">
                    <div class="flex items-center gap-3">
                        <flux:icon.users class="size-5 text-persada-green-ink dark:text-[#9ae584]" />
                        <div>
                            <h3 class="text-lg font-extrabold text-ink-slate dark:text-white">Les Privat</h3>
                            <p class="text-xs font-semibold text-persada-green-ink dark:text-[#9ae584]">1 mentor &middot; 1 siswa</p>
                        </div>
                    </div>
                    <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                        <li>Jadwal fleksibel di rumah siswa atau cabang</li>
                        <li>Materi mengikuti kecepatan belajar anak</li>
                        <li>Durasi 90 menit, 2&ndash;3 kali seminggu</li>
                    </ul>
                </div>

                <div class="border-t-2 border-deep-violet pt-6 dark:border-[#d9aee9]">
                    <div class="flex items-center gap-3">
                        <flux:icon.building-complex class="size-5 text-deep-violet dark:text-[#d9aee9]" />
                        <div>
                            <h3 class="text-lg font-extrabold text-ink-slate dark:text-white">Les Reguler</h3>
                            <p class="text-xs font-semibold text-deep-violet dark:text-[#d9aee9]">Kelas kecil di cabang</p>
                        </div>
                    </div>
                    <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                        <li>Maks. 8 siswa (TK, SMP, SMA) atau 10 (SD)</li>
                        <li>Biaya per siswa lebih terjangkau</li>
                        <li>Durasi 90 menit, 2&ndash;4 kali seminggu</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="w-full border-b border-muted-border/80 bg-white dark:border-[#3b304a] dark:bg-[#17121f]">
        <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24 lg:px-10">
            <div data-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-persada-green-ink dark:text-[#9ae584]">Jenjang Pendidikan</p>
                    <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">
                        Layanan per Jenjang
                    </h2>
                </div>
                <a href="{{ route('branches.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:text-aqila-purple dark:text-[#d9aee9]" wire:navigate>
                    <span>Cek cabang &amp; jadwal</span>
                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            @php
                $levels = [
                    [
                        'num' => '01',
                        'title' => 'Bimbel TK',
                        'age' => '4–6 Tahun',
                        'desc' => 'Pengenalan huruf, angka, membaca awal, dan motorik halus lewat permainan. Evaluasi memakai catatan perkembangan tanpa nilai.',
                        'focus' => 'Calistung & Motorik',
                    ],
                    [
                        'num' => '02',
                        'title' => 'Bimbel SD',
                        'age' => 'Kelas 1–6',
                        'desc' => 'Calistung lanjutan, Matematika, Bahasa Indonesia, IPAS, Bahasa Inggris, pendampingan PR, dan persiapan seleksi masuk SMP.',
                        'focus' => 'Literasi & Numerasi',
                    ],
                    [
                        'num' => '03',
                        'title' => 'Bimbel SMP',
                        'age' => 'Kelas 7–9',
                        'desc' => 'Pemahaman konsep Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, ulangan sekolah, serta persiapan ujian akhir kelas 9.',
                        'focus' => 'Konsep & Ujian Akhir',
                    ],
                    [
                        'num' => '04',
                        'title' => 'Bimbel SMA',
                        'age' => 'Kelas 10–12',
                        'desc' => 'Pendalaman mata pelajaran sains dan sosial, Bahasa Inggris, serta persiapan UTBK-SNBT dan TKA untuk kelas 12.',
                        'focus' => 'UTBK-SNBT & TKA',
                    ],
                ];
            @endphp

            <div data-stagger class="divide-y divide-muted-border/80 border-y border-muted-border/80 dark:divide-[#3b304a] dark:border-[#3b304a]">
                @foreach ($levels as $level)
                    <article class="grid grid-cols-1 gap-3 py-7 md:grid-cols-12 md:items-baseline md:gap-6">
                        <span class="text-xs font-bold tabular-nums text-ink-slate/45 md:col-span-1 dark:text-[#9c91ad]">{{ $level['num'] }}</span>
                        <div class="md:col-span-3">
                            <h3 class="text-xl font-extrabold tracking-tight text-ink-slate dark:text-white">{{ $level['title'] }}</h3>
                            <p class="mt-0.5 text-xs font-semibold text-ink-slate/55 dark:text-[#b9b0c7]">{{ $level['age'] }}</p>
                        </div>
                        <p class="text-sm leading-relaxed text-ink-slate/75 md:col-span-5 dark:text-[#c7bfd4]">{{ $level['desc'] }}</p>
                        <p class="text-xs font-bold uppercase tracking-[0.1em] text-deep-violet md:col-span-3 md:text-right dark:text-[#d9aee9]">{{ $level['focus'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="formula-3t" class="w-full border-b border-muted-border/80 bg-[#f8f7fb] dark:border-[#3b304a] dark:bg-[#14101c]">
        <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24 lg:px-10">
            <div data-reveal class="max-w-2xl space-y-2 pb-12">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-deep-violet dark:text-[#d9aee9]">Formula Belajar 3T</p>
                <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">
                    Bukan sekadar hafalan, tapi pendampingan utuh.
                </h2>
                <p class="text-base leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                    Tiga tahap agar orang tua dan siswa bisa memantau kemajuan dari setiap pertemuan.
                </p>
            </div>

            <div data-stagger class="grid gap-10 md:grid-cols-3">
                <article class="border-t-2 border-deep-violet pt-6 dark:border-[#d9aee9]">
                    <span class="text-xs font-bold tabular-nums text-deep-violet dark:text-[#d9aee9]">01</span>
                    <h3 class="mt-3 text-xl font-extrabold text-ink-slate dark:text-white">Terarah</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                        Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
                    </p>
                </article>

                <article class="border-t-2 border-persada-green pt-6">
                    <span class="text-xs font-bold tabular-nums text-persada-green-ink dark:text-[#9ae584]">02</span>
                    <h3 class="mt-3 text-xl font-extrabold text-ink-slate dark:text-white">Terlatih</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                        Sesi tatap muka terstruktur bersama mentor terverifikasi untuk menguatkan konsep, latihan bertahap, dan kesiapan evaluasi sekolah.
                    </p>
                </article>

                <article class="border-t-2 border-deep-violet pt-6 dark:border-[#d9aee9]">
                    <span class="text-xs font-bold tabular-nums text-deep-violet dark:text-[#d9aee9]">03</span>
                    <h3 class="mt-3 text-xl font-extrabold text-ink-slate dark:text-white">Terukur</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                        Kehadiran, progres sesi, materi, sampai rapor digital ber-QR terdokumentasi rapi di akun siswa agar mudah dicek orang tua.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section id="program" class="w-full border-b border-muted-border/80 bg-white dark:border-[#3b304a] dark:bg-[#17121f]" x-data="{ filter: 'semua', pillLeft: 0, pillWidth: 0, movePill() { const btn = this.$refs['tab_' + this.filter]; if (!btn) return; this.pillLeft = btn.offsetLeft; this.pillWidth = btn.offsetWidth; } }" x-init="$nextTick(() => movePill()); if (document.fonts) { document.fonts.ready.then(() => movePill()); }" @resize.window="movePill()">
        <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24 lg:px-10">
            <div data-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-deep-violet dark:text-[#d9aee9]">Katalog Program</p>
                    <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">Program &amp; Paket Belajar</h2>
                    <p class="text-sm text-ink-slate/70 dark:text-[#c7bfd4]">Paket aktif yang tersedia untuk pemesanan langsung.</p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    @if ($hasReguler && $hasPrivat)
                        <div class="relative inline-flex rounded-lg border border-muted-border bg-[#f8f7fb] p-1 text-xs font-bold dark:border-[#3b304a] dark:bg-[#221a2d]" role="tablist" aria-label="Filter metode belajar">
                            <span
                                aria-hidden="true"
                                class="pointer-events-none absolute top-1 bottom-1 left-0 rounded-md bg-deep-violet transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] dark:bg-aqila-purple"
                                :style="`width: ${pillWidth}px; transform: translateX(${pillLeft}px)`"
                                x-show="pillWidth > 0"
                            ></span>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_semua"
                                :aria-selected="filter === 'semua'"
                                @click="filter = 'semua'; movePill()"
                                :class="filter === 'semua' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/75 hover:text-deep-violet dark:text-[#c7bfd4]'"
                                class="relative z-10 cursor-pointer rounded-md px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_reguler"
                                :aria-selected="filter === 'reguler'"
                                @click="filter = 'reguler'; movePill()"
                                :class="filter === 'reguler' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/75 hover:text-deep-violet dark:text-[#c7bfd4]'"
                                class="relative z-10 cursor-pointer rounded-md px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Reguler
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_privat"
                                :aria-selected="filter === 'privat'"
                                @click="filter = 'privat'; movePill()"
                                :class="filter === 'privat' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/75 hover:text-deep-violet dark:text-[#c7bfd4]'"
                                class="relative z-10 cursor-pointer rounded-md px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Privat
                            </button>
                        </div>
                    @endif

                    <a href="{{ route('booking.create') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:text-aqila-purple dark:text-[#d9aee9]" wire:navigate>
                        <span>Hitung estimasi</span>
                        <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            @if ($this->packages->isEmpty())
                <div class="rounded-2xl border border-dashed border-muted-border bg-[#f8f7fb] py-12 text-center text-sm text-ink-slate/70 dark:border-[#3b304a] dark:bg-[#221a2d] dark:text-[#c7bfd4]">
                    Paket belajar belum dipublikasikan saat ini. Silakan kembali beberapa saat lagi.
                </div>
            @else
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->packages as $package)
                        @php
                            $isPrivate = $package->class_type === 'privat';
                        @endphp
                        <article
                            wire:key="package-{{ $package->id }}"
                            x-show="filter === 'semua' || filter === '{{ $isPrivate ? 'privat' : 'reguler' }}'"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 transition duration-200 hover:border-deep-violet/45 dark:border-[#3b304a] dark:bg-[#221a2d] dark:hover:border-[#d9aee9]/45"
                        >
                            <div class="space-y-3">
                                <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.1em]">
                                    <span class="{{ $isPrivate ? 'text-persada-green-ink dark:text-[#9ae584]' : 'text-deep-violet dark:text-[#d9aee9]' }}">{{ $isPrivate ? 'Privat' : 'Reguler' }}</span>
                                    <span class="text-muted-border dark:text-[#4e4061]" aria-hidden="true">&middot;</span>
                                    <span class="text-ink-slate/55 dark:text-[#b9b0c7]">{{ $package->grade_level }}</span>
                                </p>

                                <h3 class="text-lg font-extrabold leading-snug tracking-tight text-ink-slate dark:text-white">{{ $package->name }}</h3>

                                @if (filled($package->description))
                                    <p class="text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">{{ $package->description }}</p>
                                @endif

                                <p class="inline-flex items-center gap-1.5 text-xs font-medium tabular-nums text-ink-slate/60 dark:text-[#b9b0c7]">
                                    <flux:icon.calendar-clock class="size-3.5 text-ink-slate/45 dark:text-[#9c91ad]" />
                                    {{ $package->session_count }} sesi &middot; {{ $package->duration_minutes }} menit / sesi
                                </p>
                            </div>

                            <div class="mt-7 flex items-end justify-between gap-3 border-t border-muted-border/80 pt-5 dark:border-[#3b304a]">
                                <div>
                                    <p class="text-[11px] font-medium text-ink-slate/55 dark:text-[#b9b0c7]">Biaya paket</p>
                                    <span class="text-xl font-extrabold tabular-nums text-ink-slate dark:text-white">
                                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                    </span>
                                </div>
                                <a href="{{ route('booking.create', ['paket' => $package->id]) }}" class="inline-flex items-center rounded-lg px-4 py-2 text-xs font-bold transition duration-200 active:scale-[0.98] {{ $isPrivate ? 'bg-persada-green text-ink-slate hover:bg-[#4eb233] hover:text-white' : 'bg-deep-violet text-white hover:bg-aqila-purple' }}" wire:navigate>
                                    Pesan
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if ($this->testimonials->isNotEmpty())
        <section class="w-full border-b border-muted-border/80 bg-[#f8f7fb] dark:border-[#3b304a] dark:bg-[#14101c]">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24 lg:px-10">
                <div data-reveal class="mb-10 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-deep-violet dark:text-[#d9aee9]">Cerita Mereka</p>
                    <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">Kata Orang Tua &amp; Siswa</h2>
                </div>

                <div data-stagger class="grid gap-10 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->testimonials as $item)
                        <blockquote wire:key="testimonial-{{ $item->id }}" class="flex flex-col justify-between border-t border-muted-border pt-6 dark:border-[#3b304a]">
                            <div class="space-y-4">
                                @if ($item->rating !== null && $item->rating > 0)
                                    @php($starCount = min(5, max(0, (int) $item->rating)))
                                    <div class="flex items-center gap-0.5" aria-label="Rating {{ $item->rating }} dari 5">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="size-3.5 {{ $i <= $starCount ? 'text-persada-green' : 'text-muted-border dark:text-[#3b304a]' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                            </svg>
                                        @endfor
                                    </div>
                                @endif

                                <p class="text-sm leading-relaxed text-ink-slate/85 dark:text-[#dfd8ea]">
                                    &ldquo;{{ $item->content }}&rdquo;
                                </p>
                            </div>

                            <footer class="mt-6 text-sm">
                                <p class="font-bold text-ink-slate dark:text-white">{{ $item->title_or_author }}</p>
                                @if (filled($item->role_label))
                                    <p class="text-xs text-ink-slate/55 dark:text-[#b9b0c7]">{{ $item->role_label }}</p>
                                @endif
                            </footer>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($this->latestPosts->isNotEmpty())
        <section class="w-full border-b border-muted-border/80 bg-white dark:border-[#3b304a] dark:bg-[#17121f]">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24 lg:px-10">
                <div data-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-persada-green-ink dark:text-[#9ae584]">Pustaka Edukasi</p>
                        <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">Artikel Terbaru</h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:text-aqila-purple dark:text-[#d9aee9]" wire:navigate>
                        <span>Lihat semua artikel</span>
                        <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if ($this->latestPosts->count() === 3)
                    @php($leadPost = $this->latestPosts->first())
                    @php($sidePosts = $this->latestPosts->slice(1))
                    @php($leadThumb = app(PublicContentService::class)->resolvePublicImageUrl($leadPost->thumbnail_path))
                    <div data-stagger class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                        <article wire:key="post-{{ $leadPost->id }}" class="group space-y-4 lg:col-span-7">
                            <a href="{{ route('blog.show', $leadPost->slug) }}" class="block overflow-hidden rounded-xl" wire:navigate>
                                @if ($leadThumb !== null)
                                    <img src="{{ $leadThumb }}" alt="{{ $leadPost->title }}" class="aspect-[16/10] w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.02]" loading="lazy" />
                                @else
                                    <div class="flex aspect-[16/10] w-full items-end justify-between bg-[#f2edf6] p-6 dark:bg-[#221a2d]">
                                        <span class="text-xs font-bold uppercase tracking-[0.12em] text-deep-violet dark:text-[#d9aee9]">
                                            {{ filled($leadPost->category) ? $leadPost->category : 'Artikel Edukasi' }}
                                        </span>
                                        <flux:icon.file-text class="size-7 text-deep-violet/35 dark:text-[#d9aee9]/35" />
                                    </div>
                                @endif
                            </a>

                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/55 dark:text-[#b9b0c7]">
                                    @if (filled($leadPost->category))
                                        <span class="font-bold uppercase tracking-wider text-deep-violet dark:text-[#d9aee9]">{{ $leadPost->category }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                    @endif
                                    @if ($leadPost->published_at !== null)
                                        <time datetime="{{ $leadPost->published_at->toDateString() }}">{{ $leadPost->published_at->translatedFormat('d M Y') }}</time>
                                    @endif
                                </div>
                                <h3 class="text-2xl font-extrabold leading-snug tracking-tight text-ink-slate dark:text-white">
                                    <a href="{{ route('blog.show', $leadPost->slug) }}" class="transition hover:text-deep-violet dark:hover:text-[#e4c8f0]" wire:navigate>
                                        {{ $leadPost->title }}
                                    </a>
                                </h3>
                                @if (filled($leadPost->excerpt))
                                    <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">{{ $leadPost->excerpt }}</p>
                                @endif
                            </div>
                        </article>

                        <div class="divide-y divide-muted-border/80 border-t border-muted-border/80 lg:col-span-5 lg:border-t-0 dark:divide-[#3b304a] dark:border-[#3b304a]">
                            @foreach ($sidePosts as $post)
                                @php($thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                                <article wire:key="post-{{ $post->id }}" class="group space-y-3 py-6 first:lg:pt-0">
                                    @if ($thumbUrl !== null)
                                        <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden rounded-xl" wire:navigate>
                                            <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-[16/8] w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.02]" loading="lazy" />
                                        </a>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/55 dark:text-[#b9b0c7]">
                                        @if (filled($post->category))
                                            <span class="font-bold uppercase tracking-wider text-deep-violet dark:text-[#d9aee9]">{{ $post->category }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        @if ($post->published_at !== null)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                        @endif
                                    </div>
                                    <h3 class="text-lg font-extrabold leading-snug text-ink-slate dark:text-white">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet dark:hover:text-[#e4c8f0]" wire:navigate>
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                    @if (filled($post->excerpt))
                                        <p class="line-clamp-2 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">{{ $post->excerpt }}</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div data-stagger class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->latestPosts as $post)
                            @php($thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                            <article wire:key="post-{{ $post->id }}" class="group space-y-3">
                                <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden rounded-xl" wire:navigate>
                                    @if ($thumbUrl !== null)
                                        <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-video w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.02]" loading="lazy" />
                                    @else
                                        <div class="flex aspect-video w-full items-end bg-[#f2edf6] p-5 dark:bg-[#221a2d]">
                                            <span class="text-xs font-bold uppercase tracking-[0.12em] text-deep-violet dark:text-[#d9aee9]">
                                                {{ filled($post->category) ? $post->category : 'Artikel Edukasi' }}
                                            </span>
                                        </div>
                                    @endif
                                </a>

                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/55 dark:text-[#b9b0c7]">
                                        @if (filled($post->category))
                                            <span class="font-bold uppercase tracking-wider text-deep-violet dark:text-[#d9aee9]">{{ $post->category }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        @if ($post->published_at !== null)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                        @endif
                                    </div>
                                    <h3 class="text-lg font-extrabold leading-snug text-ink-slate dark:text-white">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet dark:hover:text-[#e4c8f0]" wire:navigate>
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                    @if (filled($post->excerpt))
                                        <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">{{ $post->excerpt }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($this->faqs->isNotEmpty() || $serviceAreas !== [])
        <section class="w-full bg-[#f8f7fb] dark:bg-[#14101c]">
            <div class="mx-auto grid max-w-6xl gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-12 lg:items-start lg:gap-16 lg:px-10">
                <div data-reveal class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-persada-green-ink dark:text-[#9ae584]">Bantuan &amp; Wilayah</p>
                        <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl dark:text-white">Pertanyaan Umum</h2>
                        <p class="text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran.</p>
                    </div>

                    @if ($this->faqs->isNotEmpty())
                        <a href="{{ route('faq.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:text-aqila-purple dark:text-[#d9aee9]" wire:navigate>
                            <span>Lihat semua FAQ</span>
                            <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                        </a>
                    @endif

                    @if ($serviceAreas !== [])
                        <div class="border-t border-muted-border/80 pt-5 dark:border-[#3b304a]">
                            <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/60 dark:text-[#b9b0c7]">
                                <flux:icon.map-pin class="size-3.5 text-persada-green-ink dark:text-[#9ae584]" />
                                Wilayah Layanan Semarang
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                                {{ implode(', ', $serviceAreas) }}
                            </p>
                        </div>
                    @endif
                </div>

                @if ($this->faqs->isNotEmpty())
                    <div data-stagger class="divide-y divide-muted-border/80 border-y border-muted-border/80 lg:col-span-8 dark:divide-[#3b304a] dark:border-[#3b304a]">
                        @foreach ($this->faqs as $faq)
                            <details wire:key="faq-{{ $faq->id }}" class="aqila-faq-item group py-5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 font-bold text-ink-slate transition hover:text-deep-violet dark:text-white dark:hover:text-[#e4c8f0]">
                                    <span class="text-base leading-snug">{{ $faq->title_or_author }}</span>
                                    <svg class="size-5 shrink-0 text-ink-slate/45 transition-transform duration-200 group-open:rotate-180 dark:text-[#9c91ad]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                    </svg>
                                </summary>
                                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-ink-slate/75 dark:text-[#c7bfd4]">
                                    {{ $faq->content }}
                                </p>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="w-full bg-deep-violet text-white dark:bg-[#21152e]">
        <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-8 px-5 py-16 sm:px-8 sm:py-20 lg:flex-row lg:items-center lg:px-10">
            <div class="max-w-xl space-y-2.5">
                <h2 class="text-2xl font-extrabold leading-[1.15] tracking-[-0.025em] sm:text-3xl">Siap mulai belajar di Bimbel Aqila Persada?</h2>
                <p class="text-sm leading-relaxed text-white/80 sm:text-base">
                    Cek ketersediaan kursi reguler di cabang Semarang atau atur jadwal les privat ke rumah lewat formulir pemesanan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center rounded-lg bg-persada-green px-6 py-3 text-sm font-bold text-ink-slate transition hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                    Daftar Sekarang
                </a>
                @if ($whatsappUrl !== null)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/30 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                        <flux:icon.message-circle class="size-4" />
                        Chat WhatsApp
                    </a>
                @else
                    <a href="{{ route('branches.index') }}" class="inline-flex items-center justify-center rounded-lg border border-white/30 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10" wire:navigate>
                        Lihat Cabang &amp; Jadwal
                    </a>
                @endif
            </div>
        </div>
    </section>
</div>


