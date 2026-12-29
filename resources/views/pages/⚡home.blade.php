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
            ->orderByRaw("CASE grade_level WHEN 'TK' THEN 1 WHEN 'SD' THEN 2 WHEN 'SMP' THEN 3 WHEN 'SMA' THEN 4 ELSE 5 END")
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

<div
    class="w-full"
    x-data="{
        revealObs: null,
        initReveals() {
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const targets = this.$el.querySelectorAll('[data-ap-reveal], [data-ap-stagger], .ap-stepper-grid');
            if (reduced || !('IntersectionObserver' in window)) {
                targets.forEach((el) => el.classList.add('is-in'));
                return;
            }
            this.$el.classList.add('ap-anim-ready');
            this.revealObs = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-in');
                        this.revealObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1, rootMargin: '0px 0px -32px 0px' });

            targets.forEach((el) => {
                if (el.getBoundingClientRect().top < window.innerHeight * 0.94) {
                    el.classList.add('is-in');
                } else {
                    this.revealObs.observe(el);
                }
            });
        },
        init() {
            this.$nextTick(() => this.initReveals());
        },
        destroy() {
            if (this.revealObs) {
                this.revealObs.disconnect();
                this.revealObs = null;
            }
        }
    }"
>
    <style>
        :root {
            --ap-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --ap-ease-out: cubic-bezier(0.16, 1, 0.3, 1);
            --ap-spring: cubic-bezier(0.34, 1.38, 0.64, 1);
        }

        /* Hero menyatu dari navbar bg-deep-violet + ambient orb halus */
        .ap-hero {
            background: linear-gradient(155deg, var(--color-deep-violet) 0%, #4b185c 48%, var(--color-deep-ink) 100%);
        }

        .ap-orb {
            position: absolute;
            border-radius: 9999px;
            pointer-events: none;
            will-change: transform;
        }

        .ap-orb-1 {
            top: -18%;
            right: -8%;
            width: 34rem;
            height: 34rem;
            background: radial-gradient(circle, rgba(163, 64, 191, 0.42) 0%, rgba(163, 64, 191, 0) 68%);
            animation: ap-orb-drift-1 15s ease-in-out infinite alternate;
        }

        .ap-orb-2 {
            bottom: -26%;
            left: -10%;
            width: 30rem;
            height: 30rem;
            background: radial-gradient(circle, rgba(92, 191, 64, 0.22) 0%, rgba(92, 191, 64, 0) 68%);
            animation: ap-orb-drift-2 19s ease-in-out infinite alternate;
        }

        @keyframes ap-orb-drift-1 {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to { transform: translate3d(-44px, 32px, 0) scale(1.1); }
        }

        @keyframes ap-orb-drift-2 {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to { transform: translate3d(48px, -28px, 0) scale(1.12); }
        }

        /* Entrance hero yang lembut dan bertahap */
        @keyframes ap-hero-rise {
            from {
                opacity: 0;
                transform: translate3d(0, 24px, 0) scale(0.985);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0) scale(1);
            }
        }

        .ap-hero-in {
            animation: ap-hero-rise 780ms var(--ap-ease-out) var(--in-delay, 0ms) both;
        }

        /* Scroll reveal & stagger yang lebih mengalir */
        .ap-anim-ready [data-ap-reveal] {
            opacity: 0;
            transform: translate3d(0, 22px, 0) scale(0.985);
            transition:
                opacity 680ms var(--ap-ease-out),
                transform 760ms var(--ap-ease-out);
            will-change: opacity, transform;
        }

        .ap-anim-ready [data-ap-reveal].is-in {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        .ap-anim-ready [data-ap-stagger] > * {
            opacity: 0;
            transform: translate3d(0, 24px, 0) scale(0.975);
            transition:
                opacity 640ms var(--ap-ease-out),
                transform 720ms var(--ap-ease-out);
            will-change: opacity, transform;
        }

        .ap-anim-ready [data-ap-stagger].is-in > * {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        .ap-anim-ready [data-ap-stagger].is-in > *:nth-child(2) { transition-delay: 85ms; }
        .ap-anim-ready [data-ap-stagger].is-in > *:nth-child(3) { transition-delay: 170ms; }
        .ap-anim-ready [data-ap-stagger].is-in > *:nth-child(4) { transition-delay: 255ms; }
        .ap-anim-ready [data-ap-stagger].is-in > *:nth-child(5) { transition-delay: 340ms; }
        .ap-anim-ready [data-ap-stagger].is-in > *:nth-child(6) { transition-delay: 425ms; }

        /* Hero pill & tombol */
        .ap-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            backdrop-filter: blur(8px);
        }

        .ap-hero-mint {
            color: #b9f0a8;
        }

        .ap-btn-primary {
            position: relative;
            overflow: hidden;
            background-color: var(--color-persada-green);
            color: #11220c;
            box-shadow: 0 12px 26px -12px rgba(92, 191, 64, 0.6);
            transition:
                transform 320ms var(--ap-spring),
                background-color 220ms var(--ap-ease),
                box-shadow 260ms var(--ap-ease);
        }

        .ap-btn-primary:hover {
            background-color: #70cf54;
            transform: translate3d(0, -2px, 0);
            box-shadow: 0 16px 32px -12px rgba(92, 191, 64, 0.68);
        }

        .ap-btn-primary:active {
            transform: translate3d(0, 0, 0) scale(0.97);
        }

        .ap-btn-glass {
            border: 1px solid rgba(255, 255, 255, 0.28);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            backdrop-filter: blur(8px);
            transition:
                transform 320ms var(--ap-spring),
                background-color 220ms var(--ap-ease),
                border-color 220ms var(--ap-ease);
        }

        .ap-btn-glass:hover {
            background: rgba(255, 255, 255, 0.18);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translate3d(0, -2px, 0);
        }

        .ap-btn-glass:active {
            transform: translate3d(0, 0, 0) scale(0.97);
        }

        .ap-btn-arrow {
            transition: transform 320ms var(--ap-spring);
        }

        a:hover .ap-btn-arrow {
            transform: translate3d(4px, 0, 0);
        }

        /* Pulse dot halus */
        @keyframes ap-pulse-dot {
            0%, 100% { box-shadow: 0 0 0 0 rgba(140, 227, 111, 0.6); }
            70% { box-shadow: 0 0 0 8px rgba(140, 227, 111, 0); }
        }

        .ap-pulse-dot {
            background-color: #8ce36f;
            animation: ap-pulse-dot 2.4s ease-out infinite;
        }

        /* Kartu hero melayang pelan + 3D tilt tipis */
        @keyframes ap-float {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0, -8px, 0); }
        }

        .ap-float-inner {
            animation: ap-float 6.2s ease-in-out infinite;
            will-change: transform;
        }

        .ap-tilt-wrap:hover .ap-float-inner {
            animation-play-state: paused;
        }

        .ap-preview-shell {
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.28);
            box-shadow:
                0 28px 64px -20px rgba(18, 6, 24, 0.55),
                0 2px 8px rgba(18, 6, 24, 0.12);
            transition: transform 420ms var(--ap-spring), box-shadow 360ms var(--ap-ease);
            will-change: transform;
        }

        .ap-preview-shell.is-tilting {
            transition: transform 110ms ease-out, box-shadow 260ms var(--ap-ease);
            box-shadow:
                0 34px 72px -18px rgba(18, 6, 24, 0.62),
                0 4px 12px rgba(18, 6, 24, 0.14);
        }

        /* Segmented tabs hero dengan pill putih geser ber-spring */
        .ap-preview-tabs {
            position: relative;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.25rem;
            padding: 0.25rem;
            border-radius: 0.8rem;
            background: var(--color-surface-subtle);
        }

        .ap-preview-pill {
            position: absolute;
            top: 0.25rem;
            bottom: 0.25rem;
            left: 0;
            border-radius: 0.58rem;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(43, 19, 53, 0.1);
            transition:
                transform 380ms var(--ap-spring),
                width 380ms var(--ap-spring);
            pointer-events: none;
        }

        .ap-preview-tab {
            position: relative;
            z-index: 1;
            padding: 0.48rem 0.5rem;
            border-radius: 0.58rem;
            font-size: 0.75rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.62);
            transition: color 240ms var(--ap-ease);
            cursor: pointer;
        }

        .ap-preview-tab:hover {
            color: var(--color-deep-violet);
        }

        .ap-preview-tab.is-active {
            color: var(--color-deep-violet);
        }

        /* Tumpukan panel CSS Grid: crossfade + slide tanpa loncat tinggi */
        .ap-stack-panels {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }

        .ap-stack-panel {
            grid-area: 1 / 1;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transform: translate3d(0, 14px, 0) scale(0.98);
            transition:
                opacity 280ms var(--ap-ease),
                transform 380ms var(--ap-ease),
                visibility 280ms step-end;
        }

        .ap-stack-panel.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transform: translate3d(0, 0, 0) scale(1);
            transition:
                opacity 360ms var(--ap-ease-out) 40ms,
                transform 480ms var(--ap-ease-out) 20ms,
                visibility 0ms step-start;
        }

        .ap-stack-panel .ap-check-row {
            opacity: 0;
            transform: translate3d(-10px, 0, 0);
            transition:
                opacity 220ms var(--ap-ease),
                transform 320ms var(--ap-ease);
        }

        .ap-stack-panel.is-active .ap-check-row {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }

        .ap-stack-panel.is-active .ap-check-row:nth-child(1) { transition-delay: 80ms; }
        .ap-stack-panel.is-active .ap-check-row:nth-child(2) { transition-delay: 150ms; }
        .ap-stack-panel.is-active .ap-check-row:nth-child(3) { transition-delay: 220ms; }

        /* Hero stats */
        .ap-hero-trust {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            padding-top: 1.25rem;
        }

        @media (min-width: 640px) {
            .ap-hero-trust {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .ap-hero-stat {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
        }

        .ap-hero-stat-val {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 800;
            color: #ffffff;
            font-variant-numeric: tabular-nums;
        }

        .ap-hero-stat-lbl {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.72);
        }

        /* Marquee strip mapel lebih kalem & halus */
        .ap-subject-marquee .aqila-marquee-group {
            gap: 0.75rem;
            padding-inline: 0.375rem;
            justify-content: space-around;
            animation-duration: 34s;
        }

        .ap-subject-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.85rem;
            border-radius: 9999px;
            border: 1px solid var(--color-muted-border);
            background: var(--color-lavender-gray);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--color-ink-slate);
            white-space: nowrap;
            transition: transform 280ms var(--ap-spring), border-color 220ms var(--ap-ease), background-color 220ms var(--ap-ease);
        }

        .ap-subject-chip:hover {
            transform: translate3d(0, -2px, 0);
            border-color: rgba(107, 35, 128, 0.35);
            background: var(--color-soft-lavender);
        }

        /* Surface helpers */
        .ap-surface-subtle {
            background-color: var(--color-surface-subtle);
        }

        .ap-surface-plum {
            background:
                radial-gradient(circle at 85% 15%, rgba(163, 64, 191, 0.24), transparent 46%),
                radial-gradient(circle at 12% 90%, rgba(92, 191, 64, 0.12), transparent 42%),
                var(--color-deep-ink);
        }

        .ap-border-top-green {
            border-top: 3px solid var(--color-persada-green);
        }

        .ap-border-top-violet {
            border-top: 3px solid var(--color-deep-violet);
        }

        /* Card spotlight + lift halus */
        .ap-card {
            position: relative;
            isolation: isolate;
            transition:
                transform 360ms var(--ap-ease),
                box-shadow 360ms var(--ap-ease),
                border-color 260ms var(--ap-ease);
        }

        .ap-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            z-index: 0;
            transition: opacity 280ms var(--ap-ease);
            background: radial-gradient(
                280px circle at var(--mx, 50%) var(--my, 50%),
                rgba(107, 35, 128, 0.08),
                transparent 70%
            );
        }

        .ap-card-green::before {
            background: radial-gradient(
                280px circle at var(--mx, 50%) var(--my, 50%),
                rgba(92, 191, 64, 0.14),
                transparent 70%
            );
        }

        .ap-card > * {
            position: relative;
            z-index: 1;
        }

        @media (hover: hover) and (pointer: fine) {
            .ap-card:hover {
                transform: translate3d(0, -5px, 0);
                box-shadow: 0 18px 36px -18px rgba(43, 19, 53, 0.22);
                border-color: rgba(107, 35, 128, 0.28);
            }
            .ap-card:hover::before {
                opacity: 1;
            }
            .ap-card-green:hover {
                border-color: rgba(92, 191, 64, 0.45);
            }
        }

        /* Perbandingan Privat vs Reguler */
        .ap-spec-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.75rem;
            padding-block: 0.65rem;
            border-bottom: 1px dashed var(--color-muted-border);
            font-size: 0.8125rem;
        }

        .ap-spec-row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        /* Explorer jenjang dengan accent bar animasi */
        .ap-level-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.625rem;
        }

        @media (min-width: 1024px) {
            .ap-level-list {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }
        }

        .ap-level-btn {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.25rem;
            width: 100%;
            text-align: left;
            padding: 1rem 1.125rem 1rem 1.25rem;
            border-radius: 1rem;
            border: 1px solid var(--color-muted-border);
            background: var(--color-lavender-gray);
            cursor: pointer;
            transition:
                border-color 240ms var(--ap-ease),
                background-color 240ms var(--ap-ease),
                box-shadow 320ms var(--ap-ease),
                transform 320ms var(--ap-spring);
        }

        .ap-level-btn::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0.75rem;
            bottom: 0.75rem;
            width: 3.5px;
            border-radius: 9999px;
            background: var(--color-deep-violet);
            transform: scaleY(0);
            transform-origin: center;
            transition: transform 360ms var(--ap-spring);
        }

        .ap-level-btn.is-green-btn::before {
            background: var(--color-persada-green);
        }

        .ap-level-btn:hover {
            border-color: rgba(107, 35, 128, 0.35);
            background: #ffffff;
            transform: translate3d(2px, 0, 0);
        }

        .ap-level-btn:active {
            transform: scale(0.985);
        }

        .ap-level-btn.is-active {
            border-color: var(--color-deep-violet);
            background: #ffffff;
            box-shadow: 0 12px 28px -16px rgba(107, 35, 128, 0.32);
        }

        .ap-level-btn.is-active-green {
            border-color: var(--color-persada-green);
            background: #ffffff;
            box-shadow: 0 12px 28px -16px rgba(92, 191, 64, 0.36);
        }

        .ap-level-btn.is-active::before,
        .ap-level-btn.is-active-green::before {
            transform: scaleY(1);
        }

        .ap-level-panel {
            border-radius: 1.25rem;
            border: 1px solid var(--color-muted-border);
            background:
                radial-gradient(circle at 95% 8%, rgba(244, 233, 247, 0.85), transparent 46%),
                #ffffff;
            box-shadow: 0 14px 36px -22px rgba(43, 19, 53, 0.22);
        }

        .ap-level-panel.is-green {
            background:
                radial-gradient(circle at 95% 8%, rgba(233, 247, 228, 0.92), transparent 48%),
                #ffffff;
        }

        /* Stepper Formula 3T dengan garis ngegambar otomatis */
        .ap-stepper-grid {
            position: relative;
        }

        .ap-stepper-line {
            position: absolute;
            top: 1.125rem;
            left: 2.5rem;
            right: 12%;
            height: 1.5px;
            background: linear-gradient(90deg, rgba(185, 240, 168, 0.65), rgba(255, 255, 255, 0.22));
            transform-origin: left center;
            pointer-events: none;
        }

        .ap-anim-ready .ap-stepper-grid .ap-stepper-line {
            transform: scaleX(0);
            transition: transform 900ms var(--ap-ease-out) 140ms;
        }

        .ap-anim-ready .ap-stepper-grid.is-in .ap-stepper-line {
            transform: scaleX(1);
        }

        .ap-anim-ready .ap-stepper-grid .ap-stepper-item {
            opacity: 0;
            transform: translate3d(0, 22px, 0);
            transition:
                opacity 640ms var(--ap-ease-out),
                transform 700ms var(--ap-ease-out);
        }

        .ap-anim-ready .ap-stepper-grid.is-in .ap-stepper-item {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }

        .ap-anim-ready .ap-stepper-grid.is-in .ap-stepper-item:nth-child(2) { transition-delay: 80ms; }
        .ap-anim-ready .ap-stepper-grid.is-in .ap-stepper-item:nth-child(3) { transition-delay: 220ms; }
        .ap-anim-ready .ap-stepper-grid.is-in .ap-stepper-item:nth-child(4) { transition-delay: 360ms; }

        .ap-stepper-item {
            position: relative;
            border-top: 1px solid rgba(255, 255, 255, 0.18);
            padding-top: 1.5rem;
        }

        .ap-step-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 9999px;
            border: 1px solid rgba(185, 240, 168, 0.5);
            background: rgba(92, 191, 64, 0.16);
            color: #b9f0a8;
            font-size: 0.75rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            transition: transform 340ms var(--ap-spring), background-color 240ms var(--ap-ease), color 240ms var(--ap-ease);
        }

        .ap-stepper-item:hover .ap-step-num {
            transform: scale(1.12);
            background: #b9f0a8;
            color: var(--color-deep-ink);
        }

        @media (min-width: 768px) {
            .ap-stepper-item {
                border-top: 0;
                padding-top: 0;
            }
        }

        /* Sliding filter bar & grade chips */
        .ap-pill-bar {
            position: relative;
            display: inline-flex;
            border-radius: 0.875rem;
            border: 1px solid var(--color-muted-border);
            background: #ffffff;
            padding: 0.25rem;
        }

        .ap-pill-indicator {
            position: absolute;
            top: 0.25rem;
            bottom: 0.25rem;
            left: 0;
            border-radius: 0.625rem;
            background: var(--color-deep-violet);
            box-shadow: 0 6px 14px -8px rgba(107, 35, 128, 0.6);
            transition:
                transform 380ms var(--ap-spring),
                width 380ms var(--ap-spring);
            pointer-events: none;
        }

        .ap-grade-chip {
            padding: 0.35rem 0.85rem;
            border-radius: 9999px;
            border: 1px solid var(--color-muted-border);
            background: #ffffff;
            font-size: 0.75rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.72);
            cursor: pointer;
            transition:
                background-color 220ms var(--ap-ease),
                color 220ms var(--ap-ease),
                border-color 220ms var(--ap-ease),
                transform 280ms var(--ap-spring);
        }

        .ap-grade-chip:hover {
            border-color: rgba(107, 35, 128, 0.4);
            color: var(--color-deep-violet);
            transform: translate3d(0, -1px, 0);
        }

        .ap-grade-chip:active {
            transform: scale(0.95);
        }

        .ap-grade-chip.is-active {
            border-color: var(--color-deep-violet);
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
        }

        /* Transisi filter kartu paket */
        .ap-pkg-enter {
            transition: opacity 380ms var(--ap-ease-out), transform 440ms var(--ap-ease-out);
        }

        .ap-pkg-leave {
            transition: opacity 180ms ease-in, transform 180ms ease-in;
        }

        .ap-pkg-from {
            opacity: 0;
            transform: translate3d(0, 12px, 0) scale(0.96);
        }

        .ap-pkg-to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        /* Blur-up & zoom gambar artikel/paket */
        .ap-blur-up {
            filter: blur(8px);
            transform: scale(1.03);
            transition:
                filter 480ms var(--ap-ease),
                transform 620ms var(--ap-ease-out);
        }

        .ap-blur-up.is-loaded {
            filter: blur(0);
            transform: scale(1);
        }

        @media (hover: hover) and (pointer: fine) {
            .ap-card:hover .ap-blur-up.is-loaded {
                transform: scale(1.045);
            }
        }

        /* FAQ grid accordion mulus di semua browser */
        .ap-faq-panel {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition:
                grid-template-rows 380ms var(--ap-ease-out),
                opacity 280ms var(--ap-ease);
        }

        .ap-faq-panel-inner {
            overflow: hidden;
            transform: translate3d(0, -8px, 0);
            transition: transform 380ms var(--ap-ease-out);
        }

        .ap-faq-item.is-open .ap-faq-panel {
            grid-template-rows: 1fr;
            opacity: 1;
        }

        .ap-faq-item.is-open .ap-faq-panel-inner {
            transform: translate3d(0, 0, 0);
        }

        .ap-faq-plus {
            transition:
                transform 360ms var(--ap-spring),
                background-color 240ms var(--ap-ease),
                color 240ms var(--ap-ease);
        }

        .ap-faq-item.is-open .ap-faq-plus {
            transform: rotate(45deg);
            background-color: var(--color-deep-violet);
            color: #ffffff;
        }

        /* CTA banner + magnetic button */
        .ap-cta-banner {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: var(--color-deep-ink);
        }

        .ap-cta-orb {
            position: absolute;
            top: -40%;
            right: -8%;
            width: 26rem;
            height: 26rem;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(92, 191, 64, 0.25) 0%, rgba(92, 191, 64, 0) 68%);
            animation: ap-orb-drift-1 14s ease-in-out infinite alternate;
            pointer-events: none;
        }

        .ap-cta-orb-2 {
            position: absolute;
            bottom: -45%;
            left: -8%;
            width: 24rem;
            height: 24rem;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(163, 64, 191, 0.34) 0%, rgba(163, 64, 191, 0) 68%);
            animation: ap-orb-drift-2 18s ease-in-out infinite alternate;
            pointer-events: none;
        }

        .ap-cta-mark {
            position: absolute;
            right: -1.5rem;
            bottom: -2rem;
            width: 14rem;
            height: 14rem;
            opacity: 0.08;
            pointer-events: none;
        }

        .ap-mag {
            transition: transform 420ms var(--ap-spring), background-color 220ms var(--ap-ease), border-color 220ms var(--ap-ease);
            will-change: transform;
        }

        .ap-mag.is-tracking {
            transition: transform 110ms ease-out, background-color 220ms var(--ap-ease), border-color 220ms var(--ap-ease);
        }

        @media (prefers-reduced-motion: reduce) {
            .ap-orb-1, .ap-orb-2, .ap-cta-orb, .ap-cta-orb-2,
            .ap-hero-in, .ap-float-inner, .ap-pulse-dot {
                animation: none !important;
            }
            .ap-anim-ready [data-ap-reveal],
            .ap-anim-ready [data-ap-stagger] > *,
            .ap-anim-ready .ap-stepper-grid .ap-stepper-item,
            .ap-anim-ready .ap-stepper-grid .ap-stepper-line {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            .ap-stack-panel,
            .ap-stack-panel .ap-check-row,
            .ap-faq-panel,
            .ap-faq-panel-inner,
            .ap-faq-plus,
            .ap-preview-pill,
            .ap-pill-indicator,
            .ap-card,
            .ap-blur-up,
            .ap-mag {
                transition: none !important;
            }
            .ap-blur-up {
                filter: none !important;
                transform: none !important;
            }
        }
    </style>

    @php
        $publicContent = app(PublicContentService::class);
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
        $gradeOrder = ['TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
        $availableGrades = $this->packages
            ->pluck('grade_level')
            ->filter(fn ($g): bool => is_string($g) && trim($g) !== '')
            ->map(fn (string $g): string => strtoupper(trim($g)))
            ->unique()
            ->sortBy(fn (string $g): int => $gradeOrder[$g] ?? 99)
            ->values()
            ->all();

        $packageMeta = $this->packages
            ->map(fn (Package $p): array => [
                't' => $p->class_type === 'privat' ? 'privat' : 'reguler',
                'g' => strtoupper(trim((string) $p->grade_level)),
            ])
            ->values()
            ->all();

        $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $subjectList = ['Calistung', 'Bahasa Indonesia', 'Bahasa Inggris', 'Matematika', 'IPA / IPAS', 'IPS', 'UTBK-SNBT', 'TKA'];

        $levels = [
            [
                'key' => 'tk',
                'num' => '01',
                'title' => 'Bimbel TK',
                'short' => 'TK',
                'age' => '4–6 Tahun',
                'desc' => 'Pengenalan huruf, angka, membaca awal, dan motorik halus lewat permainan. Evaluasi memakai catatan perkembangan tanpa nilai.',
                'focus' => 'Calistung & Motorik',
                'points' => ['Huruf, angka, dan membaca awal', 'Latihan motorik halus lewat aktivitas bermain', 'Catatan perkembangan tanpa angka nilai'],
                'accent' => 'green',
            ],
            [
                'key' => 'sd',
                'num' => '02',
                'title' => 'Bimbel SD',
                'short' => 'SD',
                'age' => 'Kelas 1–6',
                'desc' => 'Calistung lanjutan, Matematika, Bahasa Indonesia, IPAS, Bahasa Inggris, pendampingan PR, dan persiapan seleksi masuk SMP.',
                'focus' => 'Literasi & Numerasi',
                'points' => ['Calistung lanjutan & penguatan numerasi', 'Pendampingan PR dan mata pelajaran sekolah', 'Persiapan seleksi masuk jenjang SMP'],
                'accent' => 'violet',
            ],
            [
                'key' => 'smp',
                'num' => '03',
                'title' => 'Bimbel SMP',
                'short' => 'SMP',
                'age' => 'Kelas 7–9',
                'desc' => 'Pemahaman konsep Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, ulangan sekolah, serta persiapan ujian akhir kelas 9.',
                'focus' => 'Konsep & Ujian Akhir',
                'points' => ['Pemahaman konsep Matematika, IPA, & IPS', 'Bahasa Indonesia & Bahasa Inggris terstruktur', 'Persiapan ulangan serta ujian akhir kelas 9'],
                'accent' => 'violet',
            ],
            [
                'key' => 'sma',
                'num' => '04',
                'title' => 'Bimbel SMA',
                'short' => 'SMA',
                'age' => 'Kelas 10–12',
                'desc' => 'Pendalaman mata pelajaran sains dan sosial, Bahasa Inggris, serta persiapan UTBK-SNBT dan TKA untuk kelas 12.',
                'focus' => 'UTBK-SNBT & TKA',
                'points' => ['Pendalaman sains, sosial, & Bahasa Inggris', 'Latihan bertahap untuk evaluasi semester', 'Persiapan UTBK-SNBT & TKA kelas 12'],
                'accent' => 'green',
            ],
        ];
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

    {{-- 1. HERO (Deep Violet + Floating Orbs + Tilt Preview Card + Sliding Tabs) --}}
    <section class="ap-hero relative w-full overflow-hidden">
        <div class="ap-orb ap-orb-1" aria-hidden="true"></div>
        <div class="ap-orb ap-orb-2" aria-hidden="true"></div>
        <div class="aqila-hero-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-12 lg:gap-12 lg:px-10">
            <div class="space-y-6 lg:col-span-7">
                <div class="ap-hero-pill ap-hero-in rounded-full px-3.5 py-1.5 text-xs font-semibold" style="--in-delay: 0ms;">
                    <span class="ap-pulse-dot size-1.5 rounded-full" aria-hidden="true"></span>
                    <span>Bimbingan Belajar Resmi &middot; Semarang</span>
                </div>

                <h1 class="ap-hero-in font-display text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl" style="--in-delay: 90ms;">
                    Belajar terarah, <span class="ap-hero-mint">progres terpantau</span> di setiap sesi.
                </h1>

                <p class="ap-hero-in max-w-xl text-base leading-relaxed text-white/80 sm:text-lg" style="--in-delay: 180ms;">
                    Pendampingan tatap muka untuk siswa TK, SD, SMP, dan SMA lewat kelas reguler di cabang Semarang atau les privat ke rumah bersama mentor terverifikasi.
                </p>

                <div class="ap-hero-in flex flex-wrap items-center gap-3 pt-1" style="--in-delay: 270ms;">
                    <a
                        href="{{ route('booking.create') }}"
                        class="ap-btn-primary aqila-btn-sheen inline-flex h-12 items-center justify-center gap-2 rounded-xl px-6 text-sm font-bold"
                        wire:navigate
                    >
                        <span>Daftar Sekarang</span>
                        <svg class="ap-btn-arrow size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                        </svg>
                    </a>
                    <a
                        href="{{ route('branches.index') }}"
                        class="ap-btn-glass inline-flex h-12 items-center justify-center rounded-xl px-6 text-sm font-semibold"
                        wire:navigate
                    >
                        Cek Cabang &amp; Jadwal
                    </a>
                </div>

                <div class="ap-hero-in ap-hero-trust" style="--in-delay: 360ms;">
                    <div class="ap-hero-stat">
                        <span class="ap-hero-stat-val">TK &ndash; SMA</span>
                        <span class="ap-hero-stat-lbl">Semua jenjang sekolah</span>
                    </div>
                    <div class="ap-hero-stat">
                        <span class="ap-hero-stat-val">90 Menit</span>
                        <span class="ap-hero-stat-lbl">Durasi per pertemuan</span>
                    </div>
                    <div class="ap-hero-stat">
                        <span class="ap-hero-stat-val">8&ndash;10 Siswa</span>
                        <span class="ap-hero-stat-lbl">Maks. kelas reguler</span>
                    </div>
                    @if ($this->packages->isNotEmpty())
                        <div class="ap-hero-stat">
                            <span class="ap-hero-stat-val" data-counter="{{ $this->packages->count() }}" data-counter-suffix=" Paket">{{ $this->packages->count() }} Paket</span>
                            <span class="ap-hero-stat-lbl">Tersedia untuk dipesan</span>
                        </div>
                    @else
                        <div class="ap-hero-stat">
                            <span class="ap-hero-stat-val">Rapor QR</span>
                            <span class="ap-hero-stat-lbl">Pantau progres digital</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="ap-hero-in ap-tilt-wrap lg:col-span-5" style="--in-delay: 220ms;">
                <div class="ap-float-inner">
                    <div
                        x-data="{
                            preview: 'privat',
                            tabLeft: 0,
                            tabWidth: 0,
                            fine: false,
                            tilting: false,
                            tiltStyle: '',
                            setPreview(key) {
                                this.preview = key;
                                this.$nextTick(() => this.moveTabPill());
                            },
                            moveTabPill() {
                                const el = this.$refs['pv_' + this.preview];
                                if (!el) return;
                                this.tabLeft = el.offsetLeft;
                                this.tabWidth = el.offsetWidth;
                            },
                            onTilt(e) {
                                if (!this.fine) return;
                                this.tilting = true;
                                const r = this.$el.getBoundingClientRect();
                                const px = (e.clientX - r.left) / Math.max(r.width, 1) - 0.5;
                                const py = (e.clientY - r.top) / Math.max(r.height, 1) - 0.5;
                                const rx = (-py * 4.5).toFixed(2);
                                const ry = (px * 4.5).toFixed(2);
                                this.tiltStyle = 'transform: perspective(1000px) rotateX(' + rx + 'deg) rotateY(' + ry + 'deg) translate3d(0, -3px, 0);';
                            },
                            resetTilt() {
                                this.tilting = false;
                                this.tiltStyle = '';
                            },
                            init() {
                                this.fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
                                this.$nextTick(() => this.moveTabPill());
                                if (document.fonts && document.fonts.ready) {
                                    document.fonts.ready.then(() => this.moveTabPill());
                                }
                            }
                        }"
                        @resize.window.passive="moveTabPill()"
                        @pointermove="onTilt($event)"
                        @pointerleave="resetTilt()"
                        :class="tilting ? 'is-tilting' : ''"
                        :style="tiltStyle"
                        class="ap-preview-shell overflow-hidden rounded-2xl p-5 sm:p-6"
                    >
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                    <x-app-logo-icon class="size-7 object-contain" />
                                </span>
                                <div class="leading-tight">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-slate/55">Ringkasan Layanan</p>
                                    <p class="font-display text-base font-bold text-ink-slate">Mode Belajar Aqila</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-light-mint px-2.5 py-1 text-[11px] font-bold text-persada-green-ink">
                                Semarang
                            </span>
                        </div>

                        <div class="ap-preview-tabs mb-4" role="tablist" aria-label="Pratinjau layanan">
                            <span
                                aria-hidden="true"
                                class="ap-preview-pill"
                                :style="'width:' + tabWidth + 'px;transform:translateX(' + tabLeft + 'px)'"
                                x-show="tabWidth > 0"
                            ></span>
                            <button
                                type="button"
                                role="tab"
                                x-ref="pv_privat"
                                :aria-selected="(preview === 'privat').toString()"
                                @click="setPreview('privat')"
                                :class="preview === 'privat' ? 'is-active' : ''"
                                class="ap-preview-tab"
                            >
                                Privat
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="pv_reguler"
                                :aria-selected="(preview === 'reguler').toString()"
                                @click="setPreview('reguler')"
                                :class="preview === 'reguler' ? 'is-active' : ''"
                                class="ap-preview-tab"
                            >
                                Reguler
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="pv_rapor"
                                :aria-selected="(preview === 'rapor').toString()"
                                @click="setPreview('rapor')"
                                :class="preview === 'rapor' ? 'is-active' : ''"
                                class="ap-preview-tab"
                            >
                                Rapor QR
                            </button>
                        </div>

                        <div class="ap-stack-panels">
                            <div :class="preview === 'privat' ? 'is-active' : ''" class="ap-stack-panel space-y-4">
                                <div class="flex items-start gap-3.5 rounded-xl border border-muted-border bg-lavender-gray p-4">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-light-mint text-persada-green-ink">
                                        <flux:icon.users class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-display text-base font-bold text-ink-slate">Les Privat (1-on-1)</p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-ink-slate/70">Mentor datang ke rumah atau sesi di cabang dengan jadwal fleksibel sesuai ritme anak.</p>
                                    </div>
                                </div>
                                <div class="px-1">
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Rasio kelas</span>
                                        <span class="font-bold text-ink-slate">1 mentor &middot; 1 siswa</span>
                                    </div>
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Durasi sesi</span>
                                        <span class="font-bold tabular-nums text-ink-slate">90 menit</span>
                                    </div>
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Frekuensi</span>
                                        <span class="font-bold text-ink-slate">2&ndash;3 kali / minggu</span>
                                    </div>
                                </div>
                            </div>

                            <div :class="preview === 'reguler' ? 'is-active' : ''" class="ap-stack-panel space-y-4">
                                <div class="flex items-start gap-3.5 rounded-xl border border-muted-border bg-lavender-gray p-4">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                        <flux:icon.building-complex class="solar-duo-brand size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-display text-base font-bold text-ink-slate">Les Reguler Cabang</p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-ink-slate/70">Kelas kecil di cabang resmi Semarang dengan biaya per siswa lebih terjangkau.</p>
                                    </div>
                                </div>
                                <div class="px-1">
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Kapasitas TK/SMP/SMA</span>
                                        <span class="font-bold tabular-nums text-ink-slate">Maks. 8 siswa</span>
                                    </div>
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Kapasitas SD</span>
                                        <span class="font-bold tabular-nums text-ink-slate">Maks. 10 siswa</span>
                                    </div>
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Frekuensi</span>
                                        <span class="font-bold text-ink-slate">2&ndash;4 kali / minggu</span>
                                    </div>
                                </div>
                            </div>

                            <div :class="preview === 'rapor' ? 'is-active' : ''" class="ap-stack-panel space-y-4">
                                <div class="flex items-start gap-3.5 rounded-xl border border-muted-border bg-lavender-gray p-4">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                        <flux:icon.qr-code class="solar-duo-brand size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-display text-base font-bold text-ink-slate">Presensi &amp; Rapor Ber-QR</p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-ink-slate/70">Orang tua memantau kehadiran mentor, catatan materi, dan evaluasi belajar langsung dari akun siswa.</p>
                                    </div>
                                </div>
                                <div class="px-1">
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Evaluasi TK</span>
                                        <span class="font-bold text-ink-slate">Catatan perkembangan</span>
                                    </div>
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Akses orang tua</span>
                                        <span class="font-bold text-ink-slate">Portal siswa online</span>
                                    </div>
                                    <div class="ap-spec-row">
                                        <span class="text-ink-slate/65">Verifikasi rapor</span>
                                        <span class="font-bold text-ink-slate">Kode QR digital</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-3 border-t border-muted-border pt-4">
                            <span class="text-xs font-medium text-ink-slate/60">Mulai dari asesmen awal</span>
                            <a href="{{ route('booking.create') }}" class="inline-flex items-center gap-1 text-xs font-bold text-deep-violet transition hover:underline" wire:navigate>
                                <span>Pesan sesi</span>
                                <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. MATA PELAJARAN (Marquee kalem & halus) --}}
    <div class="border-b border-muted-border bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:gap-5 sm:px-8 lg:px-10">
            <span class="shrink-0 text-[11px] font-bold uppercase tracking-wider text-ink-slate/55">Mata Pelajaran</span>
            <div class="aqila-marquee ap-subject-marquee min-w-0 flex-1">
                @for ($track = 0; $track < 2; $track++)
                    <div class="aqila-marquee-group" @if ($track === 1) aria-hidden="true" @endif>
                        @foreach ($subjectList as $subject)
                            <span class="ap-subject-chip">
                                <span class="size-1.5 rounded-full {{ $track === 0 ? 'bg-deep-violet' : 'bg-persada-green' }}" aria-hidden="true"></span>
                                {{ $subject }}
                            </span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- 3. TENTANG & PERBANDINGAN FORMAT BELAJAR --}}
    <section id="tentang" class="w-full bg-lavender-gray">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ap-reveal class="mb-10 flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl space-y-2.5">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-deep-violet">
                        Tentang &amp; Format Belajar
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-ink-slate sm:text-3xl">
                        Apa itu Bimbel Aqila Persada?
                    </h2>
                    <p class="text-sm leading-relaxed text-ink-slate/75 sm:text-base">
                        Bimbingan belajar di Semarang yang mendampingi siswa memahami pelajaran sekolah dalam suasana hangat dan sesuai ritme anak. <strong class="font-semibold text-ink-slate">Aqila</strong> berarti cerdas dan bijak; <strong class="font-semibold text-ink-slate">Persada</strong> berarti tempat yang tinggi.
                    </p>
                </div>
                <p class="max-w-xs text-xs leading-relaxed text-ink-slate/65">
                    Dimulai dari asesmen awal, trik praktis seperti perkalian 9 dengan jari, hingga persiapan UTBK-SNBT dan TKA untuk jenjang SMA.
                </p>
            </div>

            <div data-ap-stagger class="grid gap-6 md:grid-cols-2">
                <article
                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                    class="ap-card ap-card-green ap-border-top-green flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 sm:p-8"
                >
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-light-mint text-persada-green-ink">
                                    <flux:icon.users class="size-5" />
                                </span>
                                <div>
                                    <h3 class="font-display text-xl font-bold text-ink-slate">Les Privat</h3>
                                    <p class="text-xs font-semibold text-persada-green-ink">Pendampingan 1-on-1</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-light-mint px-3 py-1 text-[11px] font-bold text-persada-green-ink">Fleksibel</span>
                        </div>

                        <div class="mt-6">
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Lokasi</span>
                                <span class="font-semibold text-ink-slate">Rumah siswa atau cabang</span>
                            </div>
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Rasio</span>
                                <span class="font-semibold text-ink-slate">1 mentor &middot; 1 siswa</span>
                            </div>
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Fokus materi</span>
                                <span class="font-semibold text-ink-slate">Ikut kecepatan belajar anak</span>
                            </div>
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Durasi &amp; jadwal</span>
                                <span class="font-semibold tabular-nums text-ink-slate">90 menit, 2&ndash;3x / minggu</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-2">
                        <a href="#program" class="inline-flex items-center gap-1.5 text-sm font-bold text-persada-green-ink transition hover:underline">
                            <span>Lihat paket privat</span>
                            <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </article>

                <article
                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                    class="ap-card ap-border-top-violet flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 sm:p-8"
                >
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                    <flux:icon.building-complex class="solar-duo-brand size-5" />
                                </span>
                                <div>
                                    <h3 class="font-display text-xl font-bold text-ink-slate">Les Reguler</h3>
                                    <p class="text-xs font-semibold text-deep-violet">Kelas kecil di cabang</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold text-deep-violet">Terjangkau</span>
                        </div>

                        <div class="mt-6">
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Lokasi</span>
                                <span class="font-semibold text-ink-slate">Cabang resmi Semarang</span>
                            </div>
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Kapasitas</span>
                                <span class="font-semibold tabular-nums text-ink-slate">Maks. 8 (TK/SMP/SMA) &middot; 10 (SD)</span>
                            </div>
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Keunggulan</span>
                                <span class="font-semibold text-ink-slate">Biaya per siswa lebih hemat</span>
                            </div>
                            <div class="ap-spec-row">
                                <span class="text-ink-slate/65">Durasi &amp; jadwal</span>
                                <span class="font-semibold tabular-nums text-ink-slate">90 menit, 2&ndash;4x / minggu</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-2">
                        <a href="{{ route('branches.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:underline" wire:navigate>
                            <span>Cek cabang &amp; jadwal</span>
                            <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- 4. JENJANG PENDIDIKAN (Grid Stack Crossfade + Accent Bar + Stagger Checklist) --}}
    <section class="w-full border-y border-muted-border bg-white" x-data="{ activeLevel: 'tk' }">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ap-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-persada-green-ink">
                        Jenjang Pendidikan
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-ink-slate sm:text-3xl">
                        Layanan per Jenjang
                    </h2>
                    <p class="text-sm text-ink-slate/70">Pilih jenjang anak untuk melihat fokus materi dan bentuk pendampingannya.</p>
                </div>
                <a href="{{ route('branches.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:underline" wire:navigate>
                    <span>Cek cabang &amp; jadwal</span>
                    <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
                <div data-ap-stagger class="ap-level-list lg:col-span-5" role="tablist" aria-label="Pilih jenjang pendidikan">
                    @foreach ($levels as $level)
                        @php $isGreen = $level['accent'] === 'green'; @endphp
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="(activeLevel === '{{ $level['key'] }}').toString()"
                            @click="activeLevel = '{{ $level['key'] }}'"
                            :class="activeLevel === '{{ $level['key'] }}' ? '{{ $isGreen ? 'is-active-green' : 'is-active' }}' : ''"
                            class="ap-level-btn {{ $isGreen ? 'is-green-btn' : '' }}"
                        >
                            <div class="flex w-full items-center justify-between gap-2">
                                <span class="text-xs font-bold tabular-nums {{ $isGreen ? 'text-persada-green-ink' : 'text-deep-violet' }}">{{ $level['num'] }}</span>
                                <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-ink-slate/65">{{ $level['age'] }}</span>
                            </div>
                            <span class="font-display text-lg font-bold text-ink-slate">{{ $level['title'] }}</span>
                            <span class="text-xs font-medium text-ink-slate/65">{{ $level['focus'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div data-ap-reveal class="ap-stack-panels lg:col-span-7">
                    @foreach ($levels as $level)
                        @php $isGreen = $level['accent'] === 'green'; @endphp
                        <article
                            :class="activeLevel === '{{ $level['key'] }}' ? 'is-active' : ''"
                            role="tabpanel"
                            class="ap-stack-panel ap-level-panel {{ $isGreen ? 'is-green' : '' }} p-6 sm:p-8"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span class="rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wider {{ $isGreen ? 'bg-light-mint text-persada-green-ink' : 'bg-soft-lavender text-deep-violet' }}">
                                    {{ $level['focus'] }}
                                </span>
                                <span class="text-xs font-semibold tabular-nums text-ink-slate/60">{{ $level['num'] }} &middot; {{ $level['age'] }}</span>
                            </div>

                            <h3 class="font-display mt-5 text-2xl font-bold tracking-tight text-ink-slate sm:text-3xl">
                                {{ $level['title'] }}
                            </h3>

                            <p class="mt-3 text-sm leading-relaxed text-ink-slate/75 sm:text-base">
                                {{ $level['desc'] }}
                            </p>

                            <ul class="mt-6 space-y-2.5 border-t border-muted-border pt-6">
                                @foreach ($level['points'] as $point)
                                    <li class="ap-check-row flex items-start gap-2.5 text-sm font-medium text-ink-slate">
                                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full {{ $isGreen ? 'bg-light-mint text-persada-green-ink' : 'bg-soft-lavender text-deep-violet' }}" aria-hidden="true">
                                            <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                            </svg>
                                        </span>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-8 flex flex-wrap items-center gap-3">
                                <a
                                    href="{{ route('booking.create') }}"
                                    class="aqila-btn-sheen inline-flex h-11 items-center justify-center rounded-xl px-5 text-sm font-bold transition {{ $isGreen ? 'bg-persada-green text-ink-slate hover:bg-light-mint' : 'bg-deep-violet text-white hover:opacity-90' }}"
                                    wire:navigate
                                >
                                    Daftar {{ $level['short'] }}
                                </a>
                                <a
                                    href="#program"
                                    class="inline-flex h-11 items-center justify-center rounded-xl border border-muted-border bg-white px-5 text-sm font-semibold text-ink-slate transition hover:border-deep-violet hover:text-deep-violet"
                                >
                                    Lihat paket {{ $level['short'] }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 5. FORMULA 3T (Garis Stepper Ngegambar Otomatis + Stagger Halus) --}}
    <section id="formula-3t" class="ap-surface-plum w-full text-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ap-reveal class="max-w-2xl space-y-3 pb-12">
                <p class="ap-hero-mint text-xs font-bold uppercase tracking-wider">Formula Belajar 3T</p>
                <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl">
                    Bukan sekadar hafalan, tapi pendampingan utuh.
                </h2>
                <p class="text-sm leading-relaxed text-white/75 sm:text-base">
                    Tiga tahap agar orang tua dan siswa bisa memantau kemajuan dari setiap pertemuan.
                </p>
            </div>

            <div class="ap-stepper-grid grid gap-8 md:grid-cols-3 lg:gap-10">
                <div class="ap-stepper-line hidden md:block" aria-hidden="true"></div>

                <article class="ap-stepper-item space-y-3">
                    <span class="ap-step-num relative z-10">01</span>
                    <h3 class="font-display pt-2 text-xl font-bold text-white">Terarah</h3>
                    <p class="text-sm leading-relaxed text-white/75">
                        Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
                    </p>
                </article>

                <article class="ap-stepper-item space-y-3">
                    <span class="ap-step-num relative z-10">02</span>
                    <h3 class="font-display pt-2 text-xl font-bold text-white">Terlatih</h3>
                    <p class="text-sm leading-relaxed text-white/75">
                        Sesi tatap muka terstruktur bersama mentor terverifikasi untuk menguatkan konsep, latihan bertahap, dan kesiapan evaluasi sekolah.
                    </p>
                </article>

                <article class="ap-stepper-item space-y-3">
                    <span class="ap-step-num relative z-10">03</span>
                    <h3 class="font-display pt-2 text-xl font-bold text-white">Terukur</h3>
                    <p class="text-sm leading-relaxed text-white/75">
                        Kehadiran, progres sesi, materi, sampai rapor digital ber-QR terdokumentasi rapi di akun siswa agar mudah dicek orang tua.
                    </p>
                </article>
            </div>
        </div>
    </section>

    {{-- 6. PROGRAM & PAKET (Sliding Pill Spring + Filter Jenjang) --}}
    <section
        id="program"
        class="ap-surface-subtle w-full border-b border-muted-border"
        data-packages="{{ json_encode($packageMeta) }}"
        x-data="{
            filter: 'semua',
            grade: 'semua',
            items: [],
            pillLeft: 0,
            pillWidth: 0,
            movePill() {
                const btn = this.$refs['tab_' + this.filter];
                if (!btn) return;
                this.pillLeft = btn.offsetLeft;
                this.pillWidth = btn.offsetWidth;
            },
            hasMatch() {
                if (!this.items.length) return true;
                return this.items.some((i) =>
                    (this.filter === 'semua' || i.t === this.filter) &&
                    (this.grade === 'semua' || i.g === this.grade)
                );
            },
            init() {
                try {
                    this.items = JSON.parse(this.$el.dataset.packages || '[]');
                } catch (e) {
                    this.items = [];
                }
                this.$nextTick(() => this.movePill());
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(() => this.movePill());
                }
            }
        }"
        @resize.window.passive="movePill()"
    >
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ap-reveal class="flex flex-wrap items-end justify-between gap-6 pb-6">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-deep-violet">
                        Katalog Program
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-ink-slate sm:text-3xl">
                        Program &amp; Paket Belajar
                    </h2>
                    <p class="text-sm text-ink-slate/70">Paket aktif yang tersedia untuk pemesanan langsung.</p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    @if ($hasReguler && $hasPrivat)
                        <div class="ap-pill-bar text-xs font-bold" role="tablist" aria-label="Filter metode belajar">
                            <span
                                aria-hidden="true"
                                class="ap-pill-indicator"
                                :style="'width:' + pillWidth + 'px;transform:translateX(' + pillLeft + 'px)'"
                                x-show="pillWidth > 0"
                            ></span>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_semua"
                                :aria-selected="(filter === 'semua').toString()"
                                @click="filter = 'semua'; movePill()"
                                :class="filter === 'semua' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/70 hover:text-ink-slate'"
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_reguler"
                                :aria-selected="(filter === 'reguler').toString()"
                                @click="filter = 'reguler'; movePill()"
                                :class="filter === 'reguler' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/70 hover:text-ink-slate'"
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition"
                            >
                                Reguler
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_privat"
                                :aria-selected="(filter === 'privat').toString()"
                                @click="filter = 'privat'; movePill()"
                                :class="filter === 'privat' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/70 hover:text-ink-slate'"
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition"
                            >
                                Privat
                            </button>
                        </div>
                    @endif

                    <a href="{{ route('booking.create') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:underline" wire:navigate>
                        <span>Hitung estimasi</span>
                        <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            @if (count($availableGrades) >= 2)
                <div class="mb-8 flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenjang paket">
                    <span class="mr-1 text-xs font-semibold text-ink-slate/60">Jenjang:</span>
                    <button type="button" @click="grade = 'semua'" :class="grade === 'semua' ? 'is-active' : ''" class="ap-grade-chip">Semua</button>
                    @foreach ($availableGrades as $g)
                        <button type="button" @click="grade = '{{ $g }}'" :class="grade === '{{ $g }}' ? 'is-active' : ''" class="ap-grade-chip">{{ $g }}</button>
                    @endforeach
                </div>
            @endif

            @if ($this->packages->isEmpty())
                <div class="rounded-2xl border border-dashed border-muted-border bg-white py-12 text-center text-sm text-ink-slate/65">
                    Paket belajar belum dipublikasikan saat ini. Silakan kembali beberapa saat lagi.
                </div>
            @else
                <div data-ap-stagger class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->packages as $package)
                        @php
                            $isPrivate = $package->class_type === 'privat';
                            $gradeKey = strtoupper(trim((string) $package->grade_level));
                            $packageCoverUrl = $publicContent->resolvePublicImageUrl($package->image_path);
                        @endphp
                        <article
                            wire:key="package-{{ $package->id }}"
                            x-show="(filter === 'semua' || filter === '{{ $isPrivate ? 'privat' : 'reguler' }}') && (grade === 'semua' || grade === '{{ $gradeKey }}')"
                            x-transition:enter="ap-pkg-enter"
                            x-transition:enter-start="ap-pkg-from"
                            x-transition:enter-end="ap-pkg-to"
                            x-transition:leave="ap-pkg-leave"
                            x-transition:leave-start="ap-pkg-to"
                            x-transition:leave-end="ap-pkg-from"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ap-card {{ $isPrivate ? 'ap-card-green' : '' }} flex flex-col overflow-hidden rounded-2xl border border-muted-border bg-white"
                        >
                            @if ($packageCoverUrl !== null)
                                <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="aspect-[16/9] w-full overflow-hidden border-b border-muted-border bg-lavender-gray">
                                    <img
                                        src="{{ $packageCoverUrl }}"
                                        alt="Sampul paket {{ $package->name }}"
                                        x-on:load="loaded = true"
                                        x-on:error="loaded = true"
                                        :class="loaded ? 'is-loaded' : ''"
                                        class="ap-blur-up h-full w-full object-cover"
                                        loading="lazy"
                                    />
                                </div>
                            @endif

                            <div class="flex flex-1 flex-col justify-between p-6">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider {{ $isPrivate ? 'bg-light-mint text-persada-green-ink' : 'bg-soft-lavender text-deep-violet' }}">
                                            {{ $isPrivate ? 'Privat' : 'Reguler' }}
                                        </span>
                                        <span class="rounded-full border border-muted-border bg-lavender-gray px-2.5 py-0.5 text-xs font-semibold text-ink-slate/70">
                                            {{ $package->grade_level }}
                                        </span>
                                    </div>

                                    <h3 class="font-display text-lg font-bold leading-snug tracking-tight text-ink-slate">{{ $package->name }}</h3>

                                    @if (filled($package->description))
                                        <p class="text-sm leading-relaxed text-ink-slate/70">{{ $package->description }}</p>
                                    @endif

                                    <p class="inline-flex items-center gap-1.5 text-xs font-medium tabular-nums text-ink-slate/65">
                                        <flux:icon.calendar-clock class="size-3.5" />
                                        {{ $package->session_count }} sesi &middot; {{ $package->duration_minutes }} menit / sesi
                                    </p>
                                </div>

                                <div class="mt-6 flex items-end justify-between gap-3 border-t border-muted-border pt-5">
                                    <div>
                                        <p class="text-[11px] font-medium text-ink-slate/60">Biaya paket</p>
                                        <span class="font-display text-xl font-extrabold tabular-nums text-ink-slate">
                                            Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <a
                                        href="{{ route('booking.create', ['paket' => $package->id]) }}"
                                        class="aqila-btn-sheen inline-flex h-9 items-center rounded-xl px-4 text-xs font-bold transition {{ $isPrivate ? 'bg-persada-green text-ink-slate hover:bg-light-mint' : 'bg-deep-violet text-white hover:opacity-90' }}"
                                        wire:navigate
                                    >
                                        Pesan
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div
                    x-cloak
                    x-show="!hasMatch()"
                    x-transition:enter="ap-pkg-enter"
                    x-transition:enter-start="ap-pkg-from"
                    x-transition:enter-end="ap-pkg-to"
                    class="mt-4 rounded-2xl border border-dashed border-muted-border bg-white p-8 text-center text-sm text-ink-slate/70"
                >
                    Belum ada paket yang cocok dengan kombinasi filter ini.
                    <button
                        type="button"
                        @click="filter = 'semua'; grade = 'semua'; movePill()"
                        class="ml-1 cursor-pointer font-bold text-deep-violet underline"
                    >
                        Reset filter
                    </button>
                </div>
            @endif
        </div>
    </section>

    {{-- 7. TESTIMONI --}}
    @if ($this->testimonials->isNotEmpty())
        <section class="w-full border-b border-muted-border bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                <div data-ap-reveal class="mb-10 flex flex-wrap items-end justify-between gap-4">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-deep-violet">
                            Cerita Mereka
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-ink-slate sm:text-3xl">
                            Kata Orang Tua &amp; Siswa
                        </h2>
                    </div>
                </div>

                <div data-ap-stagger class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->testimonials as $idx => $item)
                        @php
                            $isFeatured = $idx === 0 && $this->testimonials->count() >= 4;
                        @endphp
                        <blockquote
                            wire:key="testimonial-{{ $item->id }}"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ap-card flex flex-col justify-between rounded-2xl border border-muted-border p-6 {{ $isFeatured ? 'ap-border-top-violet bg-lavender-gray md:col-span-2 lg:col-span-2' : 'bg-white' }}"
                        >
                            <div class="space-y-4">
                                <div class="flex items-center justify-between gap-3">
                                    @if ($item->rating !== null && $item->rating > 0)
                                        @php
                                            $starCount = min(5, max(0, (int) $item->rating));
                                        @endphp
                                        <div class="flex items-center gap-0.5" aria-label="Rating {{ $item->rating }} dari 5">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <svg class="size-4 {{ $i <= $starCount ? 'text-amber-500' : 'text-muted-border' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                                </svg>
                                            @endfor
                                        </div>
                                    @else
                                        <span></span>
                                    @endif
                                    <span class="font-display text-2xl font-extrabold leading-none text-deep-violet/20" aria-hidden="true">&ldquo;</span>
                                </div>

                                <p class="{{ $isFeatured ? 'text-base sm:text-lg' : 'text-sm' }} leading-relaxed text-ink-slate">
                                    &ldquo;{{ $item->content }}&rdquo;
                                </p>
                            </div>

                            <footer class="mt-6 flex items-center gap-3 border-t border-muted-border pt-4 text-sm">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-xs font-bold text-deep-violet" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($item->title_or_author, 0, 1)) }}
                                </span>
                                <div>
                                    <p class="font-bold text-ink-slate">{{ $item->title_or_author }}</p>
                                    @if (filled($item->role_label))
                                        <p class="text-xs text-ink-slate/65">{{ $item->role_label }}</p>
                                    @endif
                                </div>
                            </footer>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 8. ARTIKEL TERBARU --}}
    @if ($this->latestPosts->isNotEmpty())
        <section class="w-full border-b border-muted-border bg-lavender-gray">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                <div data-ap-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-persada-green-ink">
                            Pustaka Edukasi
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-ink-slate sm:text-3xl">
                            Artikel Terbaru
                        </h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:underline" wire:navigate>
                        <span>Lihat semua artikel</span>
                        <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if ($this->latestPosts->count() === 3)
                    @php
                        $leadPost = $this->latestPosts->first();
                        $sidePosts = $this->latestPosts->slice(1);
                        $leadThumb = $publicContent->resolvePublicImageUrl($leadPost->thumbnail_path);
                    @endphp
                    <div data-ap-stagger class="grid gap-6 lg:grid-cols-12">
                        <article
                            wire:key="post-{{ $leadPost->id }}"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ap-card overflow-hidden rounded-2xl border border-muted-border bg-white lg:col-span-7"
                        >
                            <a href="{{ route('blog.show', $leadPost->slug) }}" class="block overflow-hidden" wire:navigate>
                                @if ($leadThumb !== null)
                                    <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="overflow-hidden">
                                        <img
                                            src="{{ $leadThumb }}"
                                            alt="{{ $leadPost->title }}"
                                            x-on:load="loaded = true"
                                            x-on:error="loaded = true"
                                            :class="loaded ? 'is-loaded' : ''"
                                            class="ap-blur-up aspect-[16/9] w-full object-cover"
                                            loading="lazy"
                                        />
                                    </div>
                                @else
                                    <div class="ap-surface-plum flex aspect-[16/9] w-full flex-col justify-between p-7 text-white">
                                        <span class="w-fit rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wider">
                                            {{ filled($leadPost->category) ? $leadPost->category : 'Artikel Edukasi' }}
                                        </span>
                                        <p class="font-display max-w-md text-xl font-bold leading-snug sm:text-2xl">{{ $leadPost->title }}</p>
                                    </div>
                                @endif
                            </a>
                            <div class="space-y-2.5 p-6">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/60">
                                    @if (filled($leadPost->category))
                                        <span class="font-bold uppercase tracking-wider text-deep-violet">{{ $leadPost->category }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                    @endif
                                    @if ($leadPost->published_at !== null)
                                        <time datetime="{{ $leadPost->published_at->toDateString() }}">{{ $leadPost->published_at->translatedFormat('d M Y') }}</time>
                                    @endif
                                </div>
                                <h3 class="font-display text-xl font-bold leading-snug text-ink-slate sm:text-2xl">
                                    <a href="{{ route('blog.show', $leadPost->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                        {{ $leadPost->title }}
                                    </a>
                                </h3>
                                @if (filled($leadPost->excerpt))
                                    <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/70">{{ $leadPost->excerpt }}</p>
                                @endif
                            </div>
                        </article>

                        <div class="grid gap-6 lg:col-span-5">
                            @foreach ($sidePosts as $post)
                                @php
                                    $thumbUrl = $publicContent->resolvePublicImageUrl($post->thumbnail_path);
                                @endphp
                                <article
                                    wire:key="post-{{ $post->id }}"
                                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                                    class="ap-card flex flex-col justify-between overflow-hidden rounded-2xl border border-muted-border bg-white"
                                >
                                    @if ($thumbUrl !== null)
                                        <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden" wire:navigate>
                                            <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="overflow-hidden">
                                                <img
                                                    src="{{ $thumbUrl }}"
                                                    alt="{{ $post->title }}"
                                                    x-on:load="loaded = true"
                                                    x-on:error="loaded = true"
                                                    :class="loaded ? 'is-loaded' : ''"
                                                    class="ap-blur-up aspect-[16/7] w-full object-cover"
                                                    loading="lazy"
                                                />
                                            </div>
                                        </a>
                                    @endif
                                    <div class="space-y-2 p-6">
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/60">
                                            @if (filled($post->category))
                                                <span class="font-bold uppercase tracking-wider text-deep-violet">{{ $post->category }}</span>
                                                <span aria-hidden="true">&middot;</span>
                                            @endif
                                            @if ($post->published_at !== null)
                                                <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                            @endif
                                        </div>
                                        <h3 class="font-display text-lg font-bold leading-snug text-ink-slate">
                                            <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                                {{ $post->title }}
                                            </a>
                                        </h3>
                                        @if (filled($post->excerpt))
                                            <p class="line-clamp-2 text-sm leading-relaxed text-ink-slate/70">{{ $post->excerpt }}</p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div data-ap-stagger class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->latestPosts as $post)
                            @php
                                $thumbUrl = $publicContent->resolvePublicImageUrl($post->thumbnail_path);
                            @endphp
                            <article
                                wire:key="post-{{ $post->id }}"
                                @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                                class="ap-card overflow-hidden rounded-2xl border border-muted-border bg-white"
                            >
                                <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden" wire:navigate>
                                    @if ($thumbUrl !== null)
                                        <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="overflow-hidden">
                                            <img
                                                src="{{ $thumbUrl }}"
                                                alt="{{ $post->title }}"
                                                x-on:load="loaded = true"
                                                x-on:error="loaded = true"
                                                :class="loaded ? 'is-loaded' : ''"
                                                class="ap-blur-up aspect-video w-full object-cover"
                                                loading="lazy"
                                            />
                                        </div>
                                    @else
                                        <div class="ap-surface-plum flex aspect-video w-full items-end p-5 text-white">
                                            <span class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wider">
                                                {{ filled($post->category) ? $post->category : 'Artikel Edukasi' }}
                                            </span>
                                        </div>
                                    @endif
                                </a>
                                <div class="space-y-2 p-6">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/60">
                                        @if (filled($post->category))
                                            <span class="font-bold uppercase tracking-wider text-deep-violet">{{ $post->category }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        @if ($post->published_at !== null)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                        @endif
                                    </div>
                                    <h3 class="font-display text-lg font-bold leading-snug text-ink-slate">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                    @if (filled($post->excerpt))
                                        <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/70">{{ $post->excerpt }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 9. FAQ & WILAYAH LAYANAN (Smooth Grid Accordion semua browser) --}}
    @if ($this->faqs->isNotEmpty() || $serviceAreas !== [])
        <section class="w-full bg-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 pt-16 sm:px-8 sm:pt-20 lg:grid-cols-12 lg:items-start lg:gap-12 lg:px-10">
                <div data-ap-reveal class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-persada-green-ink">
                            Bantuan &amp; Wilayah
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-ink-slate sm:text-3xl">
                            Pertanyaan Umum
                        </h2>
                        <p class="text-sm leading-relaxed text-ink-slate/70">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran.</p>
                    </div>

                    @if ($this->faqs->isNotEmpty())
                        <a href="{{ route('faq.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:underline" wire:navigate>
                            <span>Lihat semua FAQ</span>
                            <span class="ap-btn-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    @endif

                    @if ($serviceAreas !== [])
                        <div class="rounded-2xl border border-muted-border bg-lavender-gray p-5">
                            <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-ink-slate/60">
                                <flux:icon.map-pin class="size-3.5 text-persada-green-ink" />
                                Wilayah Layanan Semarang
                            </h3>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($serviceAreas as $area)
                                    <span class="rounded-full border border-muted-border bg-white px-2.5 py-1 text-xs font-medium text-ink-slate">{{ $area }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                @if ($this->faqs->isNotEmpty())
                    <div
                        data-ap-stagger
                        x-data="{ openFaq: null }"
                        class="divide-y divide-muted-border border-y border-muted-border lg:col-span-8"
                    >
                        @foreach ($this->faqs as $faq)
                            @php $faqId = 'faq-panel-'.$faq->id; @endphp
                            <div
                                wire:key="faq-{{ $faq->id }}"
                                class="ap-faq-item py-5"
                                :class="openFaq === {{ $faq->id }} ? 'is-open' : ''"
                            >
                                <button
                                    type="button"
                                    @click="openFaq = openFaq === {{ $faq->id }} ? null : {{ $faq->id }}"
                                    :aria-expanded="(openFaq === {{ $faq->id }}).toString()"
                                    aria-controls="{{ $faqId }}"
                                    class="flex w-full cursor-pointer items-center justify-between gap-4 text-left font-semibold text-ink-slate transition hover:text-deep-violet"
                                >
                                    <span class="text-base leading-snug">{{ $faq->title_or_author }}</span>
                                    <span class="ap-faq-plus flex size-7 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-deep-violet" aria-hidden="true">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                            <path d="M12 5v14M5 12h14" />
                                        </svg>
                                    </span>
                                </button>
                                <div id="{{ $faqId }}" role="region" class="ap-faq-panel">
                                    <div class="ap-faq-panel-inner">
                                        <p class="pt-3 pr-10 text-sm leading-relaxed text-ink-slate/75">
                                            {{ $faq->content }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 10. CTA PENDAFTARAN (Ambient Orb + Magnetic Spring Buttons) --}}
    <section class="w-full bg-white py-14 sm:py-20">
        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
            <div data-ap-reveal class="ap-cta-banner flex flex-col items-start justify-between gap-8 rounded-2xl px-7 py-10 text-white sm:px-10 sm:py-12 lg:flex-row lg:items-center">
                <div class="ap-cta-orb" aria-hidden="true"></div>
                <div class="ap-cta-orb-2" aria-hidden="true"></div>
                <div class="ap-cta-mark" aria-hidden="true">
                    <x-app-logo-icon variant="on-purple" class="size-full object-contain" />
                </div>

                <div class="relative z-10 max-w-xl space-y-3">
                    <p class="ap-hero-mint text-xs font-bold uppercase tracking-wider">Pendaftaran Online</p>
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight sm:text-3xl">
                        Siap mulai belajar di Bimbel Aqila Persada?
                    </h2>
                    <p class="text-sm leading-relaxed text-white/80 sm:text-base">
                        Cek ketersediaan kursi reguler di cabang Semarang atau atur jadwal les privat ke rumah lewat formulir pemesanan.
                    </p>

                    @if ($whatsappDigits !== null)
                        <div
                            class="inline-flex items-center gap-2 pt-1 text-xs text-white/85"
                            x-data="{
                                copied: false, timer: null,
                                copy() {
                                    const val = this.$el.dataset.copy;
                                    if (navigator.clipboard && window.isSecureContext) {
                                        navigator.clipboard.writeText(val).catch(() => {});
                                    } else {
                                        const ta = document.createElement('textarea');
                                        ta.value = val;
                                        document.body.appendChild(ta);
                                        ta.select();
                                        try { document.execCommand('copy'); } catch (e) {}
                                        document.body.removeChild(ta);
                                    }
                                    this.copied = true;
                                    clearTimeout(this.timer);
                                    this.timer = setTimeout(() => { this.copied = false; }, 1800);
                                },
                                destroy() { clearTimeout(this.timer); }
                            }"
                            data-copy="+{{ $whatsappDigits }}"
                        >
                            <span class="tabular-nums">WhatsApp: +{{ $whatsappDigits }}</span>
                            <button
                                type="button"
                                @click="copy()"
                                :aria-label="copied ? 'Nomor WhatsApp tersalin' : 'Salin nomor WhatsApp'"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-white/25 bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-white/20"
                            >
                                <svg x-show="!copied" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="14" height="14" x="8" y="8" rx="2" />
                                    <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
                                </svg>
                                <svg x-show="copied" x-cloak class="size-3.5" style="color: #8ce36f;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="relative z-10 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('booking.create') }}"
                        x-data="{
                            fine: false, tracking: false,
                            move(e) {
                                if (!this.fine) return;
                                this.tracking = true;
                                const r = this.$el.getBoundingClientRect();
                                const x = Math.max(-8, Math.min(8, (e.clientX - (r.left + r.width / 2)) * 0.2));
                                const y = Math.max(-5, Math.min(5, (e.clientY - (r.top + r.height / 2)) * 0.2));
                                this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                            },
                            reset() { this.tracking = false; this.$el.style.transform = ''; }
                        }"
                        x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                        @pointermove="move($event)"
                        @pointerleave="reset()"
                        :class="tracking ? 'is-tracking' : ''"
                        class="ap-btn-primary ap-mag aqila-btn-sheen inline-flex h-12 items-center justify-center rounded-xl px-6 text-sm font-bold"
                        wire:navigate
                    >
                        Daftar Sekarang
                    </a>
                    @if ($whatsappUrl !== null)
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            x-data="{
                                fine: false, tracking: false,
                                move(e) {
                                    if (!this.fine) return;
                                    this.tracking = true;
                                    const r = this.$el.getBoundingClientRect();
                                    const x = Math.max(-6, Math.min(6, (e.clientX - (r.left + r.width / 2)) * 0.16));
                                    const y = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * 0.16));
                                    this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                                },
                                reset() { this.tracking = false; this.$el.style.transform = ''; }
                            }"
                            x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                            @pointermove="move($event)"
                            @pointerleave="reset()"
                            :class="tracking ? 'is-tracking' : ''"
                            class="ap-btn-glass ap-mag inline-flex h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold"
                        >
                            <flux:icon.message-circle class="size-4" />
                            Chat WhatsApp
                        </a>
                    @else
                        <a
                            href="{{ route('branches.index') }}"
                            x-data="{
                                fine: false, tracking: false,
                                move(e) {
                                    if (!this.fine) return;
                                    this.tracking = true;
                                    const r = this.$el.getBoundingClientRect();
                                    const x = Math.max(-6, Math.min(6, (e.clientX - (r.left + r.width / 2)) * 0.16));
                                    const y = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * 0.16));
                                    this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                                },
                                reset() { this.tracking = false; this.$el.style.transform = ''; }
                            }"
                            x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                            @pointermove="move($event)"
                            @pointerleave="reset()"
                            :class="tracking ? 'is-tracking' : ''"
                            class="ap-btn-glass ap-mag inline-flex h-12 items-center justify-center rounded-xl px-5 text-sm font-semibold"
                            wire:navigate
                        >
                            Lihat Cabang &amp; Jadwal
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>