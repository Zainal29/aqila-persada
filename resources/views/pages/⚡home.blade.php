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
            const targets = this.$el.querySelectorAll('[data-ah-reveal], [data-ah-stagger] > *, .ah-expand-panel > *');
            if (reduced || !('IntersectionObserver' in window)) {
                targets.forEach((el) => el.classList.add('is-in'));
                return;
            }
            this.$el.classList.add('ah-ready');
            this.revealObs = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-in');
                        this.revealObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });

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
        .ah-hero-grid {
            background-color: #faf8fc;
            background-image:
                linear-gradient(to right, rgba(107, 35, 128, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(107, 35, 128, 0.045) 1px, transparent 1px);
            background-size: 36px 36px;
        }

        .ah-hero-card {
            box-shadow:
                0 1px 2px rgba(30, 27, 36, 0.04),
                0 14px 34px -14px rgba(43, 19, 53, 0.14);
        }

        .ah-ready [data-ah-reveal],
        .ah-ready [data-ah-stagger] > *,
        .ah-ready .ah-expand-panel > * {
            opacity: 0;
            transform: translate3d(0, 18px, 0);
            transition:
                opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1),
                transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }

        .ah-ready .ah-expand-panel > * {
            transform: translate3d(0, 14px, 0) scale(0.975);
        }

        .ah-ready [data-ah-reveal].is-in,
        .ah-ready [data-ah-stagger] > .is-in,
        .ah-ready .ah-expand-panel > .is-in {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        .ah-ready [data-ah-stagger] > *:nth-child(2),
        .ah-ready .ah-expand-panel > *:nth-child(2) { transition-delay: 70ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(3),
        .ah-ready .ah-expand-panel > *:nth-child(3) { transition-delay: 140ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(4) { transition-delay: 190ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(5) { transition-delay: 240ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(6) { transition-delay: 290ms; }

        .ah-spotlight {
            position: relative;
            isolation: isolate;
        }

        .ah-spotlight::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            transition: opacity 220ms ease;
            background: radial-gradient(
                280px circle at var(--mx, 50%) var(--my, 50%),
                rgba(107, 35, 128, 0.08),
                transparent 70%
            );
            z-index: 0;
        }

        .ah-spotlight-green::before {
            background: radial-gradient(
                280px circle at var(--mx, 50%) var(--my, 50%),
                rgba(92, 191, 64, 0.13),
                transparent 70%
            );
        }

        .ah-spotlight > * {
            position: relative;
            z-index: 1;
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-spotlight:hover::before {
                opacity: 1;
            }
        }

        .ah-card-lift {
            transition:
                transform 220ms cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 220ms cubic-bezier(0.22, 1, 0.36, 1),
                border-color 220ms ease;
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-card-lift:hover {
                transform: translate3d(0, -3px, 0);
                box-shadow: 0 14px 28px -16px rgba(43, 19, 53, 0.18);
            }
        }

        .ah-btn-sheen {
            position: relative;
            overflow: hidden;
        }

        .ah-btn-sheen::after {
            content: '';
            position: absolute;
            top: 0;
            left: -80%;
            width: 55%;
            height: 100%;
            transform: skewX(-22deg);
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
            pointer-events: none;
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-btn-sheen:hover::after {
                animation: ah-sheen 0.65s ease;
            }
        }

        @keyframes ah-sheen {
            from { left: -80%; }
            to { left: 135%; }
        }

        @keyframes ah-float {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0, -6px, 0); }
        }

        .ah-float {
            animation: ah-float 4.8s ease-in-out infinite;
        }

        @keyframes ah-pulse-dot {
            0%, 100% { box-shadow: 0 0 0 0 rgba(47, 138, 30, 0.45); }
            60% { box-shadow: 0 0 0 6px rgba(47, 138, 30, 0); }
        }

        .ah-pulse-dot {
            animation: ah-pulse-dot 2.4s ease-out infinite;
        }

        .ah-marquee-mask {
            mask-image: linear-gradient(to right, transparent, black 6%, black 94%, transparent);
            -webkit-mask-image: linear-gradient(to right, transparent, black 6%, black 94%, transparent);
        }

        .ah-marquee-track {
            display: flex;
            width: max-content;
            gap: 0.625rem;
            animation: ah-marquee 26s linear infinite;
        }

        .ah-marquee-mask:hover .ah-marquee-track {
            animation-play-state: paused;
        }

        @keyframes ah-marquee {
            from { transform: translate3d(0, 0, 0); }
            to { transform: translate3d(-50%, 0, 0); }
        }

        .ah-blur-up {
            filter: blur(10px);
            transform: scale(1.03);
            transition: filter 480ms ease, transform 480ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .ah-blur-up.is-loaded {
            filter: blur(0);
            transform: scale(1);
        }

        @media (hover: hover) and (pointer: fine) {
            .group:hover .ah-blur-up.is-loaded {
                transform: scale(1.025);
            }
        }

        .ah-faq-item[open] .ah-faq-body {
            animation: ah-faq-in 260ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @keyframes ah-faq-in {
            from { opacity: 0; transform: translate3d(0, -6px, 0); }
            to { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        .ah-expand-item {
            transition: border-color 220ms ease, background-color 220ms ease, transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-expand-item:hover {
                border-color: rgba(185, 240, 168, 0.65);
                transform: translate3d(0, -2px, 0);
            }
        }

        .ah-magnetic {
            transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), background-color 180ms ease, border-color 180ms ease;
            will-change: transform;
        }

        @media (prefers-reduced-motion: reduce) {
            .ah-ready [data-ah-reveal],
            .ah-ready [data-ah-stagger] > *,
            .ah-ready .ah-expand-panel > * {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            .ah-float,
            .ah-pulse-dot,
            .ah-marquee-track {
                animation: none !important;
            }
            .ah-marquee-mask {
                mask-image: none;
                -webkit-mask-image: none;
            }
            .ah-marquee-track {
                width: auto;
                flex-wrap: wrap;
            }
            .ah-marquee-clone {
                display: none !important;
            }
            .ah-blur-up {
                filter: none !important;
                transform: none !important;
            }
        }
    </style>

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
        $subjectList = ['Calistung', 'Bahasa Indonesia', 'Bahasa Inggris', 'Matematika', 'IPA / IPAS', 'IPS', 'UTBK-SNBT', 'TKA'];

        $levels = [
            [
                'num' => '01',
                'title' => 'Bimbel TK',
                'age' => '4–6 Tahun',
                'desc' => 'Pengenalan huruf, angka, membaca awal, dan motorik halus lewat permainan. Evaluasi memakai catatan perkembangan tanpa nilai.',
                'focus' => 'Calistung & Motorik',
                'accent' => 'green',
            ],
            [
                'num' => '02',
                'title' => 'Bimbel SD',
                'age' => 'Kelas 1–6',
                'desc' => 'Calistung lanjutan, Matematika, Bahasa Indonesia, IPAS, Bahasa Inggris, pendampingan PR, dan persiapan seleksi masuk SMP.',
                'focus' => 'Literasi & Numerasi',
                'accent' => 'violet',
            ],
            [
                'num' => '03',
                'title' => 'Bimbel SMP',
                'age' => 'Kelas 7–9',
                'desc' => 'Pemahaman konsep Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, ulangan sekolah, serta persiapan ujian akhir kelas 9.',
                'focus' => 'Konsep & Ujian Akhir',
                'accent' => 'violet',
            ],
            [
                'num' => '04',
                'title' => 'Bimbel SMA',
                'age' => 'Kelas 10–12',
                'desc' => 'Pendalaman mata pelajaran sains dan sosial, Bahasa Inggris, serta persiapan UTBK-SNBT dan TKA untuk kelas 12.',
                'focus' => 'UTBK-SNBT & TKA',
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

    {{-- 1. HERO --}}
    <section class="ah-hero-grid w-full overflow-x-clip">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 sm:py-22 lg:grid-cols-12 lg:gap-14 lg:px-10 lg:py-24">
            <div data-ah-stagger class="space-y-7 lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-[#e6d1ee] bg-white px-3.5 py-1.5 text-xs font-semibold text-deep-violet shadow-2xs">
                    <span class="ah-pulse-dot size-1.5 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                    <span>Bimbingan Belajar Resmi &middot; Semarang</span>
                </div>

                <h1 class="font-display text-4xl font-bold leading-[1.08] tracking-[-0.03em] text-ink-slate sm:text-5xl lg:text-[3.5rem]">
                    Belajar terarah, progres terpantau di setiap sesi.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-ink-slate/75 sm:text-lg">
                    Pendampingan tatap muka untuk siswa TK, SD, SMP, dan SMA lewat kelas reguler di cabang Semarang atau les privat ke rumah bersama mentor terverifikasi.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('booking.create') }}"
                        class="ah-btn-sheen inline-flex h-12 items-center justify-center rounded-xl bg-deep-violet px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#571b69] active:scale-[0.98]"
                        wire:navigate
                    >
                        Daftar Sekarang
                    </a>
                    <a
                        href="{{ route('branches.index') }}"
                        class="inline-flex h-12 items-center justify-center rounded-xl border border-muted-border bg-white px-6 text-sm font-semibold text-ink-slate transition hover:border-deep-violet/35 hover:text-deep-violet"
                        wire:navigate
                    >
                        Cek Cabang &amp; Jadwal
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-muted-border/80 pt-5 text-xs font-medium text-ink-slate/70">
                    <span>TK &ndash; SMA</span>
                    <span class="text-muted-border" aria-hidden="true">&bull;</span>
                    <span>Calistung hingga UTBK-SNBT &amp; TKA</span>
                    <span class="text-muted-border" aria-hidden="true">&bull;</span>
                    <span>Durasi 90 menit / sesi</span>
                </div>
            </div>

            <div class="relative lg:col-span-5">
                <div
                    data-ah-reveal
                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                    class="ah-hero-card ah-spotlight overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-muted-border px-6 py-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-ink-slate/55">Ringkasan Layanan</p>
                            <p class="font-display text-lg font-bold text-ink-slate">Pilihan Belajar</p>
                        </div>
                        @if ($this->packages->isNotEmpty())
                            <span
                                data-target="{{ $this->packages->count() }}"
                                x-data="{
                                    val: Number($el.dataset.target) || 0,
                                    raf: null,
                                    init() {
                                        const t = Number(this.$el.dataset.target) || 0;
                                        if (t <= 1 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                        const t0 = performance.now();
                                        const step = (now) => {
                                            const p = Math.min(1, (now - t0) / 560);
                                            this.val = Math.max(1, Math.round(t * (1 - Math.pow(1 - p, 3))));
                                            if (p < 1) { this.raf = requestAnimationFrame(step); } else { this.val = t; }
                                        };
                                        this.raf = requestAnimationFrame(step);
                                    },
                                    destroy() { cancelAnimationFrame(this.raf); }
                                }"
                                class="rounded-full border border-[#e6d1ee] bg-soft-lavender px-3 py-1 text-xs font-bold tabular-nums text-deep-violet"
                            >
                                <span x-text="val">{{ $this->packages->count() }}</span> paket aktif
                            </span>
                        @endif
                    </div>

                    <div class="divide-y divide-muted-border">
                        <div class="flex items-start gap-4 px-6 py-5 transition hover:bg-[#fcfbfe]">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f6e3] text-[#246d16]">
                                <flux:icon.users class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-base font-bold text-ink-slate">Les Privat (1-on-1)</p>
                                <p class="mt-0.5 text-sm leading-snug text-ink-slate/70">Mentor datang ke rumah atau di cabang dengan jadwal fleksibel.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4 px-6 py-5 transition hover:bg-[#fcfbfe]">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                <flux:icon.building-complex class="solar-duo-brand size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-base font-bold text-ink-slate">Les Reguler Cabang</p>
                                <p class="mt-0.5 text-sm leading-snug text-ink-slate/70">Kelas kecil maks. 8 siswa (TK, SMP, SMA) atau 10 siswa (SD).</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4 bg-[#faf8fc] px-6 py-4">
                            <span class="ah-float flex size-9 shrink-0 items-center justify-center rounded-lg border border-muted-border bg-white text-deep-violet shadow-2xs">
                                <flux:icon.qr-code class="solar-duo-brand size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink-slate">Presensi &amp; Rapor Digital Ber-QR</p>
                                <p class="text-xs leading-snug text-ink-slate/65">Orang tua bisa memantau kehadiran mentor dan catatan belajar dari akun siswa.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. MATA PELAJARAN (Smooth Marquee) --}}
    <div class="border-y border-muted-border bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:gap-5 sm:px-8 lg:px-10">
            <span class="shrink-0 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/55">Mata Pelajaran</span>
            <div class="ah-marquee-mask min-w-0 flex-1 overflow-hidden">
                <div class="ah-marquee-track">
                    @foreach ($subjectList as $subject)
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-muted-border bg-[#faf8fc] px-3 py-1 text-xs font-semibold text-ink-slate">
                            <span class="size-1.5 rounded-full bg-deep-violet" aria-hidden="true"></span>
                            {{ $subject }}
                        </span>
                    @endforeach
                    @foreach ($subjectList as $subject)
                        <span class="ah-marquee-clone inline-flex shrink-0 items-center gap-1.5 rounded-full border border-muted-border bg-[#faf8fc] px-3 py-1 text-xs font-semibold text-ink-slate" aria-hidden="true">
                            <span class="size-1.5 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                            {{ $subject }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- 3. TENTANG & FORMAT BELAJAR --}}
    <section id="tentang" class="w-full bg-[#f6f4f8]">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-stagger class="grid gap-5 lg:grid-cols-12">
                <article
                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                    class="ah-spotlight flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.03)] sm:p-8 lg:col-span-5"
                >
                    <div class="space-y-4">
                        <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-deep-violet">
                            Tentang Kami
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                            Apa itu Bimbel Aqila Persada?
                        </h2>
                        <p class="text-sm leading-relaxed text-ink-slate/75 sm:text-[15px]">
                            Bimbingan belajar di Semarang yang mendampingi siswa memahami pelajaran sekolah dalam suasana hangat dan sesuai ritme anak. <strong class="font-semibold text-ink-slate">Aqila</strong> berarti cerdas dan bijak; <strong class="font-semibold text-ink-slate">Persada</strong> berarti tempat yang tinggi.
                        </p>
                    </div>
                    <p class="mt-6 border-t border-muted-border pt-4 text-xs leading-relaxed text-ink-slate/65">
                        Dimulai dari asesmen awal, trik praktis seperti perkalian 9 dengan jari, hingga persiapan UTBK-SNBT dan TKA untuk jenjang SMA.
                    </p>
                </article>

                <div class="grid gap-5 sm:grid-cols-2 lg:col-span-7">
                    <article
                        @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                        class="ah-spotlight ah-spotlight-green ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border border-t-2 border-t-[#2f8a1e] bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-[#e8f6e3] text-[#246d16]">
                                    <flux:icon.users class="size-5" />
                                </span>
                                <span class="rounded-full bg-[#e8f6e3] px-2.5 py-1 text-[11px] font-bold text-[#246d16]">1-on-1</span>
                            </div>
                            <h3 class="font-display mt-5 text-xl font-bold text-ink-slate">Les Privat</h3>
                            <p class="text-xs font-semibold text-[#246d16]">1 mentor &middot; 1 siswa</p>
                            <ul class="mt-4 space-y-2.5 text-sm text-ink-slate/75">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                                    <span>Jadwal fleksibel di rumah siswa atau cabang</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                                    <span>Materi mengikuti kecepatan belajar anak</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                                    <span>Durasi 90 menit, 2&ndash;3 kali seminggu</span>
                                </li>
                            </ul>
                        </div>
                    </article>

                    <article
                        @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                        class="ah-spotlight ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                    <flux:icon.building-complex class="solar-duo-brand size-5" />
                                </span>
                                <span class="rounded-full bg-soft-lavender px-2.5 py-1 text-[11px] font-bold text-deep-violet">Cabang</span>
                            </div>
                            <h3 class="font-display mt-5 text-xl font-bold text-ink-slate">Les Reguler</h3>
                            <p class="text-xs font-semibold text-deep-violet">Kelas kecil di cabang</p>
                            <ul class="mt-4 space-y-2.5 text-sm text-ink-slate/75">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-deep-violet" aria-hidden="true"></span>
                                    <span>Maks. 8 siswa (TK, SMP, SMA) atau 10 (SD)</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-deep-violet" aria-hidden="true"></span>
                                    <span>Biaya per siswa lebih terjangkau</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-deep-violet" aria-hidden="true"></span>
                                    <span>Durasi 90 menit, 2&ndash;4 kali seminggu</span>
                                </li>
                            </ul>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. JENJANG PENDIDIKAN (Hairline Bento Grid) --}}
    <section class="w-full border-y border-muted-border bg-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-[#e8f6e3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#246d16]">
                        Jenjang Pendidikan
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                        Layanan per Jenjang
                    </h2>
                </div>
                <a href="{{ route('branches.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                    <span>Cek cabang &amp; jadwal</span>
                    <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div data-ah-stagger class="grid gap-px overflow-hidden rounded-2xl border border-muted-border bg-muted-border md:grid-cols-2">
                @foreach ($levels as $level)
                    @php
                        $isGreen = $level['accent'] === 'green';
                    @endphp
                    <article
                        @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                        class="ah-spotlight {{ $isGreen ? 'ah-spotlight-green' : '' }} flex flex-col justify-between bg-white p-6 transition hover:bg-[#fcfbfe] sm:p-8"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold tabular-nums {{ $isGreen ? 'text-[#246d16]' : 'text-deep-violet' }}">{{ $level['num'] }}</p>
                                    <h3 class="font-display mt-1 text-xl font-bold tracking-tight text-ink-slate">{{ $level['title'] }}</h3>
                                </div>
                                <span class="rounded-full border border-muted-border bg-[#faf8fc] px-3 py-1 text-xs font-semibold text-ink-slate/70">
                                    {{ $level['age'] }}
                                </span>
                            </div>

                            <p class="mt-4 text-sm leading-relaxed text-ink-slate/75">{{ $level['desc'] }}</p>
                        </div>

                        <div class="mt-6 flex items-center justify-between gap-3 border-t border-muted-border/80 pt-4">
                            <span class="text-xs font-bold uppercase tracking-[0.1em] {{ $isGreen ? 'text-[#246d16]' : 'text-deep-violet' }}">
                                {{ $level['focus'] }}
                            </span>
                            <a href="{{ route('booking.create') }}" class="text-xs font-semibold text-ink-slate underline decoration-muted-border underline-offset-4 transition hover:text-deep-violet hover:decoration-deep-violet" wire:navigate>
                                Pilih paket
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. FORMULA 3T (Editorial Plum Contrast Band + Expand Panel) --}}
    <section id="formula-3t" class="w-full bg-[#2b1335] text-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-reveal class="max-w-2xl space-y-3 pb-12">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#b9f0a8]">Formula Belajar 3T</p>
                <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-white sm:text-3xl">
                    Bukan sekadar hafalan, tapi pendampingan utuh.
                </h2>
                <p class="text-sm leading-relaxed text-white/75 sm:text-base">
                    Tiga tahap agar orang tua dan siswa bisa memantau kemajuan dari setiap pertemuan.
                </p>
            </div>

            <div class="ah-expand-panel grid gap-8 md:grid-cols-3 md:gap-10">
                <article class="ah-expand-item border-t border-white/20 pt-6">
                    <p class="text-xs font-bold tabular-nums text-[#b9f0a8]">01</p>
                    <h3 class="font-display mt-2 text-xl font-bold text-white">Terarah</h3>
                    <p class="mt-3 text-sm leading-relaxed text-white/75">
                        Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
                    </p>
                </article>

                <article class="ah-expand-item border-t border-white/20 pt-6">
                    <p class="text-xs font-bold tabular-nums text-[#b9f0a8]">02</p>
                    <h3 class="font-display mt-2 text-xl font-bold text-white">Terlatih</h3>
                    <p class="mt-3 text-sm leading-relaxed text-white/75">
                        Sesi tatap muka terstruktur bersama mentor terverifikasi untuk menguatkan konsep, latihan bertahap, dan kesiapan evaluasi sekolah.
                    </p>
                </article>

                <article class="ah-expand-item border-t border-white/20 pt-6">
                    <p class="text-xs font-bold tabular-nums text-[#b9f0a8]">03</p>
                    <h3 class="font-display mt-2 text-xl font-bold text-white">Terukur</h3>
                    <p class="mt-3 text-sm leading-relaxed text-white/75">
                        Kehadiran, progres sesi, materi, sampai rapor digital ber-QR terdokumentasi rapi di akun siswa agar mudah dicek orang tua.
                    </p>
                </article>
            </div>
        </div>
    </section>

    {{-- 6. PROGRAM & PAKET (Sliding Pill + Number Roll Currency + Spotlight + Lift) --}}
    <section
        id="program"
        class="w-full border-b border-muted-border bg-[#f6f4f8]"
        x-data="{
            filter: 'semua',
            pillLeft: 0,
            pillWidth: 0,
            movePill() {
                const btn = this.$refs['tab_' + this.filter];
                if (!btn) return;
                this.pillLeft = btn.offsetLeft;
                this.pillWidth = btn.offsetWidth;
            }
        }"
        x-init="$nextTick(() => movePill()); if (document.fonts) { document.fonts.ready.then(() => movePill()); }"
        @resize.window.passive="movePill()"
    >
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-deep-violet">
                        Katalog Program
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                        Program &amp; Paket Belajar
                    </h2>
                    <p class="text-sm text-ink-slate/70">Paket aktif yang tersedia untuk pemesanan langsung.</p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    @if ($hasReguler && $hasPrivat)
                        <div class="relative inline-flex rounded-xl border border-muted-border bg-white p-1 text-xs font-bold shadow-2xs" role="tablist" aria-label="Filter metode belajar">
                            <span
                                aria-hidden="true"
                                class="pointer-events-none absolute top-1 bottom-1 left-0 rounded-lg bg-deep-violet shadow-2xs transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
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
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition-colors duration-200"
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
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition-colors duration-200"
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
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Privat
                            </button>
                        </div>
                    @endif

                    <a href="{{ route('booking.create') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                        <span>Hitung estimasi</span>
                        <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            @if ($this->packages->isEmpty())
                <div class="rounded-2xl border border-dashed border-muted-border bg-white py-12 text-center text-sm text-ink-slate/65">
                    Paket belajar belum dipublikasikan saat ini. Silakan kembali beberapa saat lagi.
                </div>
            @else
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->packages as $package)
                        @php
                            $isPrivate = $package->class_type === 'privat';
                            $priceInt = (int) round((float) $package->price);
                        @endphp
                        <article
                            wire:key="package-{{ $package->id }}"
                            x-show="filter === 'semua' || filter === '{{ $isPrivate ? 'privat' : 'reguler' }}'"
                            x-transition.opacity.duration.220ms
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ah-spotlight {{ $isPrivate ? 'ah-spotlight-green' : '' }} ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 shadow-[0_1px_2px_rgba(30,27,36,0.03)] hover:border-deep-violet/30"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.08em] {{ $isPrivate ? 'bg-[#e8f6e3] text-[#246d16]' : 'bg-soft-lavender text-deep-violet' }}">
                                        {{ $isPrivate ? 'Privat' : 'Reguler' }}
                                    </span>
                                    <span class="text-xs font-semibold text-ink-slate/60">{{ $package->grade_level }}</span>
                                </div>

                                <h3 class="font-display text-lg font-bold leading-snug tracking-tight text-ink-slate">{{ $package->name }}</h3>

                                @if (filled($package->description))
                                    <p class="text-sm leading-relaxed text-ink-slate/70">{{ $package->description }}</p>
                                @endif

                                <p class="inline-flex items-center gap-1.5 text-xs font-medium tabular-nums text-ink-slate/65">
                                    <flux:icon.calendar-clock class="size-3.5 opacity-75" />
                                    {{ $package->session_count }} sesi &middot; {{ $package->duration_minutes }} menit / sesi
                                </p>
                            </div>

                            <div class="mt-6 flex items-end justify-between gap-3 border-t border-muted-border pt-5">
                                <div>
                                    <p class="text-[11px] font-medium text-ink-slate/60">Biaya paket</p>
                                    <span
                                        data-target="{{ $priceInt }}"
                                        x-data="{
                                            val: Number($el.dataset.target) || 0, obs: null, raf: null,
                                            fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); },
                                            start() {
                                                const t = Number(this.$el.dataset.target) || 0;
                                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.val = t; return; }
                                                const from = Math.round(t * 0.72);
                                                const t0 = performance.now();
                                                const step = (now) => {
                                                    const p = Math.min(1, (now - t0) / 520);
                                                    this.val = from + (t - from) * (1 - Math.pow(1 - p, 3));
                                                    if (p < 1) { this.raf = requestAnimationFrame(step); } else { this.val = t; }
                                                };
                                                this.raf = requestAnimationFrame(step);
                                            },
                                            init() {
                                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
                                                this.obs = new IntersectionObserver((es) => { if (es[0].isIntersecting) { this.start(); this.obs.disconnect(); } }, { threshold: 0.25 });
                                                this.obs.observe(this.$el);
                                            },
                                            destroy() { if (this.obs) this.obs.disconnect(); cancelAnimationFrame(this.raf); }
                                        }"
                                        x-text="fmt(val)"
                                        class="font-display text-xl font-extrabold tabular-nums text-ink-slate"
                                    >
                                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                    </span>
                                </div>
                                <a
                                    href="{{ route('booking.create', ['paket' => $package->id]) }}"
                                    class="ah-btn-sheen inline-flex h-9 items-center rounded-xl px-4 text-xs font-bold transition active:scale-[0.98] {{ $isPrivate ? 'bg-[#5cbf40] text-[#11220c] hover:bg-[#4da834]' : 'bg-deep-violet text-white hover:bg-[#571b69]' }}"
                                    wire:navigate
                                >
                                    Pesan
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- 7. TESTIMONI --}}
    @if ($this->testimonials->isNotEmpty())
        <section class="w-full border-b border-muted-border bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                <div data-ah-reveal class="mb-10 space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-deep-violet">
                        Cerita Mereka
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                        Kata Orang Tua &amp; Siswa
                    </h2>
                </div>

                <div data-ah-stagger class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->testimonials as $idx => $item)
                        <blockquote
                            wire:key="testimonial-{{ $item->id }}"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ah-spotlight ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border p-6 {{ $idx === 0 && $this->testimonials->count() >= 4 ? 'bg-[#faf8fc] md:col-span-2 lg:col-span-2' : 'bg-white' }}"
                        >
                            <div class="space-y-4">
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
                                @endif

                                <p class="{{ $idx === 0 && $this->testimonials->count() >= 4 ? 'text-base sm:text-lg' : 'text-sm' }} leading-relaxed text-ink-slate">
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

    {{-- 8. ARTIKEL TERBARU (Blur-Up Images + Spotlight + Lift) --}}
    @if ($this->latestPosts->isNotEmpty())
        <section class="w-full border-b border-muted-border bg-[#f6f4f8]">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                <div data-ah-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[#e8f6e3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#246d16]">
                            Pustaka Edukasi
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                            Artikel Terbaru
                        </h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                        <span>Lihat semua artikel</span>
                        <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if ($this->latestPosts->count() === 3)
                    @php
                        $leadPost = $this->latestPosts->first();
                        $sidePosts = $this->latestPosts->slice(1);
                        $leadThumb = app(PublicContentService::class)->resolvePublicImageUrl($leadPost->thumbnail_path);
                    @endphp
                    <div data-ah-stagger class="grid gap-6 lg:grid-cols-12">
                        <article
                            wire:key="post-{{ $leadPost->id }}"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ah-spotlight ah-card-lift group overflow-hidden rounded-2xl border border-muted-border bg-white shadow-[0_1px_2px_rgba(30,27,36,0.03)] lg:col-span-7"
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
                                            class="ah-blur-up aspect-[16/9] w-full object-cover"
                                            loading="lazy"
                                        />
                                    </div>
                                @else
                                    <div class="flex aspect-[16/9] w-full flex-col justify-between bg-[#2b1335] p-7 text-white">
                                        <span class="w-fit rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em]">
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
                                    $thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path);
                                @endphp
                                <article
                                    wire:key="post-{{ $post->id }}"
                                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                                    class="ah-spotlight ah-card-lift group flex flex-col justify-between overflow-hidden rounded-2xl border border-muted-border bg-white shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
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
                                                    class="ah-blur-up aspect-[16/7] w-full object-cover"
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
                    <div data-ah-stagger class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->latestPosts as $post)
                            @php
                                $thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path);
                            @endphp
                            <article
                                wire:key="post-{{ $post->id }}"
                                @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                                class="ah-spotlight ah-card-lift group overflow-hidden rounded-2xl border border-muted-border bg-white shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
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
                                                class="ah-blur-up aspect-video w-full object-cover"
                                                loading="lazy"
                                            />
                                        </div>
                                    @else
                                        <div class="flex aspect-video w-full items-end bg-[#2b1335] p-5 text-white">
                                            <span class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em]">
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

    {{-- 9. FAQ & WILAYAH LAYANAN --}}
    @if ($this->faqs->isNotEmpty() || $serviceAreas !== [])
        <section class="w-full bg-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 pt-16 sm:px-8 sm:pt-20 lg:grid-cols-12 lg:items-start lg:gap-12 lg:px-10">
                <div data-ah-reveal class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[#e8f6e3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#246d16]">
                            Bantuan &amp; Wilayah
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                            Pertanyaan Umum
                        </h2>
                        <p class="text-sm leading-relaxed text-ink-slate/70">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran.</p>
                    </div>

                    @if ($this->faqs->isNotEmpty())
                        <a href="{{ route('faq.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                            <span>Lihat semua FAQ</span>
                            <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                        </a>
                    @endif

                    @if ($serviceAreas !== [])
                        <div class="rounded-2xl border border-muted-border bg-[#faf8fc] p-5">
                            <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/60">
                                <flux:icon.map-pin class="size-3.5 text-[#246d16]" />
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
                    <div data-ah-stagger class="divide-y divide-muted-border border-y border-muted-border lg:col-span-8">
                        @foreach ($this->faqs as $faq)
                            <details wire:key="faq-{{ $faq->id }}" class="ah-faq-item group py-5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink-slate transition hover:text-deep-violet">
                                    <span class="text-base leading-snug">{{ $faq->title_or_author }}</span>
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-deep-violet transition-transform duration-200 group-open:rotate-45" aria-hidden="true">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                            <path d="M12 5v14M5 12h14" />
                                        </svg>
                                    </span>
                                </summary>
                                <p class="ah-faq-body mt-3 pr-10 text-sm leading-relaxed text-ink-slate/75">
                                    {{ $faq->content }}
                                </p>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 10. CTA BANNER (Magnetic Buttons + Sheen + Copy Check) --}}
    <section class="w-full bg-white py-14 sm:py-20">
        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
            <div data-ah-reveal class="flex flex-col items-start justify-between gap-8 rounded-2xl border border-[#3d1c4c] bg-[#2b1335] px-7 py-10 text-white sm:px-10 sm:py-12 lg:flex-row lg:items-center">
                <div class="max-w-xl space-y-3">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#b9f0a8]">Pendaftaran Online</p>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] sm:text-3xl">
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
                                class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-white/25 bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-white/20 active:scale-95"
                            >
                                <svg x-show="!copied" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="14" height="14" x="8" y="8" rx="2" />
                                    <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
                                </svg>
                                <svg x-show="copied" x-cloak class="size-3.5 text-[#72d155]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('booking.create') }}"
                        data-mag="0.18"
                        x-data="{
                            fine: false,
                            move(e) {
                                if (!this.fine) return;
                                const r = this.$el.getBoundingClientRect();
                                const s = Number(this.$el.dataset.mag) || 0.18;
                                const x = Math.max(-8, Math.min(8, (e.clientX - (r.left + r.width / 2)) * s));
                                const y = Math.max(-5, Math.min(5, (e.clientY - (r.top + r.height / 2)) * s));
                                this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                            },
                            reset() { this.$el.style.transform = ''; }
                        }"
                        x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                        @pointermove="move($event)"
                        @pointerleave="reset()"
                        class="ah-btn-sheen ah-magnetic inline-flex h-12 items-center justify-center rounded-xl bg-[#5cbf40] px-6 text-sm font-bold text-[#11220c] hover:bg-[#70cf54] active:scale-[0.98]"
                        wire:navigate
                    >
                        Daftar Sekarang
                    </a>
                    @if ($whatsappUrl !== null)
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-mag="0.14"
                            x-data="{
                                fine: false,
                                move(e) {
                                    if (!this.fine) return;
                                    const r = this.$el.getBoundingClientRect();
                                    const s = Number(this.$el.dataset.mag) || 0.14;
                                    const x = Math.max(-6, Math.min(6, (e.clientX - (r.left + r.width / 2)) * s));
                                    const y = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * s));
                                    this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                                },
                                reset() { this.$el.style.transform = ''; }
                            }"
                            x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                            @pointermove="move($event)"
                            @pointerleave="reset()"
                            class="ah-magnetic inline-flex h-12 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 text-sm font-semibold text-white hover:bg-white/20"
                        >
                            <flux:icon.message-circle class="size-4" />
                            Chat WhatsApp
                        </a>
                    @else
                        <a
                            href="{{ route('branches.index') }}"
                            data-mag="0.14"
                            x-data="{
                                fine: false,
                                move(e) {
                                    if (!this.fine) return;
                                    const r = this.$el.getBoundingClientRect();
                                    const s = Number(this.$el.dataset.mag) || 0.14;
                                    const x = Math.max(-6, Math.min(6, (e.clientX - (r.left + r.width / 2)) * s));
                                    const y = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * s));
                                    this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                                },
                                reset() { this.$el.style.transform = ''; }
                            }"
                            x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                            @pointermove="move($event)"
                            @pointerleave="reset()"
                            class="ah-magnetic inline-flex h-12 items-center justify-center rounded-xl border border-white/25 bg-white/10 px-5 text-sm font-semibold text-white hover:bg-white/20"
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