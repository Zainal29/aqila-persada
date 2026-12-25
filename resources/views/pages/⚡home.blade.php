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

<div class="space-y-16 sm:space-y-24">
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

    <section data-pushback class="relative z-0">
        <div data-pushback-surface class="hero-showcase-gradient hero-aurora relative origin-top overflow-hidden rounded-[2rem] border border-white/15 px-6 py-10 text-white shadow-2xl shadow-deep-ink/20 sm:px-10 sm:py-14 lg:px-14 lg:py-16">
            <div aria-hidden="true" class="aqila-hero-grid pointer-events-none absolute inset-0 z-0"></div>
            <div data-pushback-scrim aria-hidden="true" class="pointer-events-none absolute inset-0 z-20 bg-deep-ink opacity-0"></div>

            <div class="relative z-10 grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="space-y-6 lg:col-span-7">
                    <span class="aqila-hero-in inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold tracking-wide text-light-mint backdrop-blur-sm" style="--in-delay: 0ms;">
                        <span class="size-2 rounded-full bg-persada-green"></span>
                        Belajar Jadi Mudah, Prestasi Jadi Nyata
                    </span>

                    <h1 class="aqila-hero-in font-display text-3xl font-extrabold leading-[1.08] tracking-[-0.03em] text-white sm:text-5xl lg:text-[3.25rem]" style="--in-delay: 70ms;">
                        Bimbel Aqila Persada di Semarang: Les Privat dan Reguler untuk TK, SD, SMP, SMA
                    </h1>

                    <p class="aqila-hero-in max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg" style="--in-delay: 140ms;">
                        Bimbel Aqila Persada menyediakan les privat dan les reguler bersama mentor terdekat di Semarang. Mata pelajaran mencakup calistung, Bahasa Indonesia, Bahasa Inggris, Matematika, IPA, IPS, serta persiapan UTBK-SNBT (Ujian Tulis Berbasis Komputer - Seleksi Nasional Berdasarkan Tes) dan TKA (Tes Kemampuan Akademik).
                    </p>

                    <div class="aqila-hero-in flex flex-wrap gap-3 pt-2" style="--in-delay: 200ms;">
                        <a href="{{ route('booking.create') }}" class="aqila-btn-sheen group inline-flex items-center justify-center gap-2 rounded-full bg-persada-green px-6 py-3 text-sm font-bold text-ink-slate shadow-md transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                            Daftar Sekarang
                            <svg class="size-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>

                        @if ($whatsappUrl !== null)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/25 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition duration-200 hover:bg-white/20">
                                <flux:icon.message-circle class="size-4 text-light-mint" />
                                Konsultasi via WhatsApp
                            </a>
                        @else
                            <a href="{{ route('branches.index') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/25 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition duration-200 hover:bg-white/20" wire:navigate>
                                <flux:icon.map-pin class="size-4 text-light-mint" />
                                Lihat Cabang &amp; Jadwal
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="aqila-hero-in rounded-3xl border border-white/15 bg-deep-ink/55 p-5 shadow-xl backdrop-blur-md sm:p-6" style="--in-delay: 180ms;">
                        <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-4">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-light-mint">Sistem Pendampingan</p>
                                <p class="mt-1 font-display text-lg font-bold leading-snug text-white">Satu Portal untuk Orang Tua, Siswa &amp; Mentor</p>
                            </div>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-light-mint ring-1 ring-white/15">
                                <flux:icon.shield-check class="size-5" />
                            </span>
                        </div>

                        <div class="divide-y divide-white/10">
                            <div class="flex items-start gap-3.5 py-4">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-light-mint">
                                    <flux:icon.users class="size-4" />
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-white">Reguler Cabang &amp; Privat 1-on-1</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-white/75">Belajar tatap muka sesuai jadwal cabang resmi atau mentor terdekat datang ke rumah.</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3.5 py-4">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-light-mint">
                                    <flux:icon.calendar-clock class="size-4" />
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-white">Jadwal &amp; Pelacakan Sesi Real-Time</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-white/75">Pantau status kehadiran mentor, sisa kuota pertemuan, dan riwayat tagihan.</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3.5 py-4">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-persada-green text-ink-slate">
                                    <flux:icon.qr-code class="size-4" />
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-white">Rapor Digital Ber-QR</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-white/75">Laporan perkembangan bulanan resmi dengan kode verifikasi QR yang dapat dicek kapan saja.</p>
                                </div>
                            </div>
                        </div>

                        @if ($this->packages->isNotEmpty())
                            <div class="mt-1 flex items-center justify-between border-t border-white/15 pt-4 text-xs">
                                <span class="text-white/75">Paket aktif tersedia saat ini</span>
                                <span class="rounded-full bg-light-mint px-2.5 py-1 font-bold text-[#276318]"><span class="tabular-nums" data-counter="{{ $this->packages->count() }}">{{ $this->packages->count() }}</span> Program</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div aria-hidden="true" class="aqila-seamless-fade pointer-events-none absolute inset-x-0 -bottom-10 h-14"></div>
    </section>

    <section id="tentang" class="relative z-10 space-y-10">
        <div data-stagger class="grid gap-5 lg:grid-cols-12">
            <article data-spotlight class="aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/40 hover:shadow-md sm:p-8 lg:col-span-7">
                <div class="space-y-4">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Tentang Kami
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">
                        Apa itu Bimbel Aqila Persada?
                    </h2>
                    <p class="text-sm leading-relaxed text-ink-slate/80 sm:text-base">
                        Bimbel Aqila Persada adalah bimbingan belajar di Semarang yang membantu siswa memahami pelajaran sekolah dengan pendekatan hangat dan sesuai kemampuan anak. Nama Aqila berarti cerdas dan bijak, sedangkan Persada berarti bangunan atau tempat yang tinggi.
                    </p>
                </div>

                <div class="mt-6 grid gap-3 border-t border-muted-border pt-5 sm:grid-cols-2">
                    <div class="rounded-2xl bg-surface-subtle p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-deep-violet">Asesmen Awal</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-slate/75">Mentor mengenali kemampuan awal siswa terlebih dulu sebelum menyusun target belajar.</p>
                    </div>
                    <div class="rounded-2xl bg-surface-subtle p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-persada-green-ink">Trik Mudah Dipahami</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-slate/75">Pendekatan praktis seperti trik perkalian 9 dengan jari plus laporan bulanan ke orang tua.</p>
                    </div>
                </div>
            </article>

            <article data-spotlight class="aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/40 hover:shadow-md sm:p-8 lg:col-span-5">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#276318]">
                        Metode Belajar
                    </span>
                    <h2 class="pt-2 text-2xl font-extrabold tracking-tight text-ink-slate">
                        Privat vs Reguler
                    </h2>
                </div>

                <div class="mt-5 divide-y divide-muted-border">
                    <div class="pb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-light-mint text-[#276318]">
                                <flux:icon.users class="size-4" />
                            </span>
                            <h3 class="text-base font-extrabold text-ink-slate">Les Privat</h3>
                        </div>
                        <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-ink-slate/80 sm:text-sm">
                            <li>Satu mentor untuk satu siswa</li>
                            <li>Jadwal fleksibel di rumah atau cabang</li>
                            <li>Materi mengikuti kecepatan anak</li>
                            <li>Durasi 90 menit, 2–3 kali seminggu</li>
                        </ul>
                    </div>

                    <div class="pt-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                <flux:icon.building-complex class="size-4" />
                            </span>
                            <h3 class="text-base font-extrabold text-ink-slate">Les Reguler</h3>
                        </div>
                        <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-ink-slate/80 sm:text-sm">
                            <li>Maksimal 8 siswa (TK, SMP, SMA) atau 10 siswa (SD)</li>
                            <li>Jadwal tetap di cabang resmi</li>
                            <li>Biaya per siswa lebih terjangkau</li>
                            <li>Durasi 90 menit, 2–4 kali seminggu sesuai jenjang</li>
                        </ul>
                    </div>
                </div>
            </article>
        </div>

        <div class="space-y-5">
            <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Jenjang Pendidikan
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">
                        Layanan Bimbel Aqila Persada per Jenjang
                    </h2>
                </div>
                <a href="{{ route('branches.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    <span>Cek cabang &amp; jadwal kelas</span>
                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div data-stagger class="grid gap-4 lg:grid-cols-12">
                <article data-spotlight class="aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-soft-lavender/65 p-6 shadow-xs hover:border-aqila-purple/40 hover:shadow-md lg:col-span-5">
                    <div>
                        <span class="inline-flex rounded-full border border-aqila-purple/20 bg-white px-3 py-0.5 text-xs font-bold text-deep-violet">TK (4–6 Tahun)</span>
                        <h3 class="mt-4 text-xl font-extrabold text-ink-slate">Bimbel TK</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-slate/80">
                            Pengenalan huruf, angka, membaca awal, dan motorik halus lewat permainan. Evaluasi memakai catatan perkembangan tanpa nilai.
                        </p>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-wider text-deep-violet">Calistung &amp; Motorik Awal</p>
                </article>

                <article data-spotlight class="aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/40 hover:shadow-md lg:col-span-7">
                    <div>
                        <span class="inline-flex rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold text-[#276318]">Kelas 1–6</span>
                        <h3 class="mt-4 text-xl font-extrabold text-ink-slate">Bimbel SD</h3>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-slate/80">
                            Calistung lanjutan, Matematika, Bahasa Indonesia, IPAS, Bahasa Inggris, pendampingan PR, dan persiapan seleksi masuk SMP.
                        </p>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-wider text-persada-green-ink">Fondasi Literasi, Numerasi &amp; Seleksi SMP</p>
                </article>

                <article data-spotlight class="aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/40 hover:shadow-md lg:col-span-7">
                    <div>
                        <span class="inline-flex rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold text-deep-violet">Kelas 7–9</span>
                        <h3 class="mt-4 text-xl font-extrabold text-ink-slate">Bimbel SMP</h3>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-slate/80">
                            Pemahaman konsep Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, ulangan sekolah, serta persiapan ujian akhir kelas 9.
                        </p>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-wider text-deep-violet">Penguatan Konsep &amp; Ujian Akhir Kelas 9</p>
                </article>

                <article class="aqila-card-lift flex flex-col justify-between rounded-3xl border border-white/10 bg-deep-ink p-6 text-white shadow-md hover:border-persada-green/50 lg:col-span-5">
                    <div>
                        <span class="inline-flex rounded-full bg-persada-green px-3 py-0.5 text-xs font-bold text-ink-slate">Kelas 10–12</span>
                        <h3 class="mt-4 text-xl font-extrabold text-white">Bimbel SMA</h3>
                        <p class="mt-2 text-sm leading-relaxed text-white/80">
                            Pendalaman mata pelajaran sains dan sosial, Bahasa Inggris, serta persiapan UTBK-SNBT dan TKA untuk kelas 12.
                        </p>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-wider text-light-mint">Fokus UTBK-SNBT &amp; TKA</p>
                </article>
            </div>

            <div data-stagger class="flex flex-wrap items-center gap-2 rounded-2xl border border-muted-border bg-surface-subtle px-4 py-3 text-xs font-bold">
                <span class="mr-1 inline-flex items-center gap-1.5 text-ink-slate/70">
                    <flux:icon.book-open class="size-3.5 text-deep-violet" />
                    Mata pelajaran:
                </span>
                @foreach (['Calistung', 'Bahasa Indonesia', 'Bahasa Inggris', 'Matematika', 'IPA / IPAS', 'IPS', 'UTBK-SNBT', 'TKA'] as $subject)
                    <span class="rounded-full border border-muted-border bg-white px-3 py-1 text-deep-violet">{{ $subject }}</span>
                @endforeach
            </div>
        </div>
    </section>

    <section id="formula-3t" class="rounded-[2rem] border border-muted-border/80 bg-surface-subtle px-5 py-10 sm:px-8 sm:py-12 lg:px-10">
        <div class="space-y-8">
            <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Formula Belajar Aqila Persada
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">
                        Bukan sekadar hafalan, tapi sistem pendampingan utuh
                    </h2>
                    <p class="text-sm text-ink-slate/75 sm:text-base">
                        Tiga tahap pendampingan agar orang tua dan siswa melihat perkembangan belajar secara jelas dari setiap sesi.
                    </p>
                </div>
            </div>

            <div class="aqila-stack-deck grid gap-5 pb-2 md:grid-cols-3 md:pb-0">
                <article data-spotlight style="--stack-i: 0;" class="aqila-stack-card aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/45 hover:shadow-md">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-display text-3xl font-extrabold tabular-nums text-deep-violet">01</span>
                            <span class="flex size-10 items-center justify-center rounded-2xl bg-soft-lavender text-deep-violet">
                                <flux:icon.locate-fixed class="size-5" />
                            </span>
                        </div>
                        <h3 class="mt-5 text-xl font-bold text-ink-slate">Terarah</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                            Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
                        </p>
                    </div>
                </article>

                <article data-spotlight style="--stack-i: 1;" class="aqila-stack-card aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/45 hover:shadow-md">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-display text-3xl font-extrabold tabular-nums text-persada-green-ink">02</span>
                            <span class="flex size-10 items-center justify-center rounded-2xl bg-light-mint text-[#276318]">
                                <flux:icon.graduation-cap class="size-5" />
                            </span>
                        </div>
                        <h3 class="mt-5 text-xl font-bold text-ink-slate">Terlatih</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                            Sesi tatap muka terstruktur bersama mentor terverifikasi untuk memperkuat pemahaman konsep, latihan bertahap, dan kesiapan evaluasi sekolah.
                        </p>
                    </div>
                </article>

                <article data-spotlight style="--stack-i: 2;" class="aqila-stack-card aqila-spotlight aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/45 hover:shadow-md">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-display text-3xl font-extrabold tabular-nums text-deep-violet">03</span>
                            <span class="flex size-10 items-center justify-center rounded-2xl bg-deep-violet text-light-mint">
                                <flux:icon.qr-code class="size-5" />
                            </span>
                        </div>
                        <h3 class="mt-5 text-xl font-bold text-ink-slate">Terukur</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                            Kehadiran, progres sesi, materi, hingga rapor digital ber-QR terdokumentasi rapi di akun siswa agar mudah dipantau orang tua.
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="program" class="space-y-6" x-data="{ filter: 'semua', pillLeft: 0, pillWidth: 0, movePill() { const btn = this.$refs['tab_' + this.filter]; if (!btn) return; this.pillLeft = btn.offsetLeft; this.pillWidth = btn.offsetWidth; } }" x-init="$nextTick(() => movePill()); if (document.fonts) { document.fonts.ready.then(() => movePill()); }" @resize.window="movePill()">
        <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#276318]">
                    Katalog Program
                </span>
                <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Program &amp; Paket Belajar</h2>
                <p class="text-sm text-ink-slate/70">Daftar paket aktif Bimbel Aqila Persada yang tersedia untuk pemesanan langsung.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($hasReguler && $hasPrivat)
                    <div class="relative inline-flex rounded-full border border-muted-border bg-white p-1 text-xs font-bold" role="tablist" aria-label="Filter metode belajar">
                        <span
                            aria-hidden="true"
                            class="pointer-events-none absolute top-1 bottom-1 left-0 rounded-full bg-deep-violet shadow-xs transition-[transform,width] duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
                            :style="`width: ${pillWidth}px; transform: translateX(${pillLeft}px)`"
                            x-show="pillWidth > 0"
                        ></span>
                        <button
                            type="button"
                            role="tab"
                            x-ref="tab_semua"
                            :aria-selected="filter === 'semua'"
                            @click="filter = 'semua'; movePill()"
                            :class="filter === 'semua' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white shadow-xs') : 'text-ink-slate/75 hover:text-deep-violet'"
                            class="relative z-10 cursor-pointer rounded-full px-3.5 py-1.5 transition-colors duration-200"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            role="tab"
                            x-ref="tab_reguler"
                            :aria-selected="filter === 'reguler'"
                            @click="filter = 'reguler'; movePill()"
                            :class="filter === 'reguler' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white shadow-xs') : 'text-ink-slate/75 hover:text-deep-violet'"
                            class="relative z-10 cursor-pointer rounded-full px-3.5 py-1.5 transition-colors duration-200"
                        >
                            Reguler
                        </button>
                        <button
                            type="button"
                            role="tab"
                            x-ref="tab_privat"
                            :aria-selected="filter === 'privat'"
                            @click="filter = 'privat'; movePill()"
                            :class="filter === 'privat' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white shadow-xs') : 'text-ink-slate/75 hover:text-deep-violet'"
                            class="relative z-10 cursor-pointer rounded-full px-3.5 py-1.5 transition-colors duration-200"
                        >
                            Privat
                        </button>
                    </div>
                @endif

                <a href="{{ route('booking.create') }}" class="group inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    <span>Hitung estimasi &amp; pesan</span>
                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>

        @if ($this->packages->isEmpty())
            <div class="rounded-3xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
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
                        data-spotlight
                        x-show="filter === 'semua' || filter === '{{ $isPrivate ? 'privat' : 'reguler' }}'"
                        x-transition:enter="transition ease-out duration-[250ms]"
                        x-transition:enter-start="opacity-0 scale-[0.97] translate-y-2"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-[150ms]"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-[0.97]"
                        class="aqila-spotlight aqila-card-lift flex flex-col justify-between overflow-hidden rounded-3xl border border-muted-border bg-white shadow-xs hover:border-aqila-purple/50 hover:shadow-md"
                    >
                        <div class="h-1 w-full {{ $isPrivate ? 'bg-persada-green' : 'bg-deep-violet' }}"></div>

                        <div class="flex flex-1 flex-col justify-between p-6">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $isPrivate ? 'bg-light-mint text-[#276318]' : 'bg-soft-lavender text-deep-violet' }}">
                                        {{ $isPrivate ? 'Privat' : 'Reguler' }}
                                    </span>
                                    <span class="rounded-full border border-muted-border bg-surface-subtle px-2.5 py-0.5 text-xs font-semibold text-ink-slate/80">
                                        {{ $package->grade_level }}
                                    </span>
                                </div>

                                <h3 class="text-lg font-extrabold text-ink-slate">{{ $package->name }}</h3>

                                @if (filled($package->description))
                                    <p class="text-sm leading-relaxed text-ink-slate/75">{{ $package->description }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs font-medium text-ink-slate/75">
                                    <span class="inline-flex items-center rounded-lg bg-surface-subtle px-2.5 py-1 tabular-nums">
                                        {{ $package->session_count }} sesi
                                    </span>
                                    <span class="inline-flex items-center rounded-lg bg-surface-subtle px-2.5 py-1 tabular-nums">
                                        {{ $package->duration_minutes }} menit / sesi
                                    </span>
                                </div>
                            </div>

                            <div class="mt-6 flex items-center justify-between gap-3 border-t border-muted-border pt-4">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-slate/55">Biaya Paket</p>
                                    <span class="font-display text-xl font-extrabold tabular-nums text-deep-violet">
                                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                    </span>
                                </div>
                                <a href="{{ route('booking.create', ['paket' => $package->id]) }}" class="aqila-btn-sheen inline-flex items-center rounded-full bg-deep-violet px-4 py-2 text-xs font-bold text-white transition hover:bg-aqila-purple active:scale-[0.98]" wire:navigate>
                                    Pesan
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @if ($this->testimonials->isNotEmpty())
        <section class="space-y-6">
            <div data-reveal class="space-y-1">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Cerita Mereka
                </span>
                <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Kata Orang Tua &amp; Siswa</h2>
                <p class="text-sm text-ink-slate/70">Testimoni yang sudah diverifikasi dan ditayangkan oleh Bimbel Aqila Persada.</p>
            </div>

            <div data-stagger class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->testimonials as $item)
                    <blockquote wire:key="testimonial-{{ $item->id }}" class="aqila-card-lift flex flex-col justify-between rounded-3xl border border-muted-border bg-white p-6 shadow-xs hover:border-aqila-purple/35 hover:shadow-md">
                        <div class="space-y-3">
                            @if ($item->rating !== null && $item->rating > 0)
                                @php($starCount = min(5, max(0, (int) $item->rating)))
                                <div class="flex items-center gap-0.5" aria-label="Rating {{ $item->rating }} dari 5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg class="size-4 {{ $i <= $starCount ? 'text-persada-green' : 'text-muted-border' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                        </svg>
                                    @endfor
                                </div>
                            @endif

                            <p class="text-sm leading-relaxed text-ink-slate/85">
                                &ldquo;{{ $item->content }}&rdquo;
                            </p>
                        </div>

                        <footer class="mt-5 border-t border-muted-border pt-4 text-sm">
                            <p class="font-bold text-ink-slate">{{ $item->title_or_author }}</p>
                            @if (filled($item->role_label))
                                <p class="text-xs font-medium text-deep-violet">{{ $item->role_label }}</p>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->latestPosts->isNotEmpty())
        <section class="space-y-6">
            <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#276318]">
                        Pustaka Edukasi
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Artikel Terbaru</h2>
                    <p class="text-sm text-ink-slate/70">Tips belajar, pengumuman program, dan informasi pendidikan.</p>
                </div>
                <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    <span>Lihat semua artikel</span>
                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            @if ($this->latestPosts->count() === 3)
                @php($leadPost = $this->latestPosts->first())
                @php($sidePosts = $this->latestPosts->slice(1))
                @php($leadThumb = app(PublicContentService::class)->resolvePublicImageUrl($leadPost->thumbnail_path))
                <div data-stagger class="grid gap-5 lg:grid-cols-12">
                    <article wire:key="post-{{ $leadPost->id }}" class="group aqila-card-lift flex flex-col overflow-hidden rounded-3xl border border-muted-border bg-white shadow-xs hover:border-aqila-purple/45 hover:shadow-md lg:col-span-7">
                        <div class="overflow-hidden">
                            @if ($leadThumb !== null)
                                <img src="{{ $leadThumb }}" alt="{{ $leadPost->title }}" class="aspect-video w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" loading="lazy" />
                            @else
                                <div class="hero-showcase-gradient flex aspect-video w-full items-end justify-between p-6 text-white transition-transform duration-500 ease-out group-hover:scale-105">
                                    <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold backdrop-blur-sm">
                                        {{ filled($leadPost->category) ? $leadPost->category : 'Artikel Edukasi' }}
                                    </span>
                                    <flux:icon.file-text class="size-7 text-white/40" />
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-6">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/65">
                                    @if (filled($leadPost->category))
                                        <span class="rounded-full bg-soft-lavender px-2.5 py-0.5 font-bold text-deep-violet">{{ $leadPost->category }}</span>
                                    @endif
                                    @if ($leadPost->published_at !== null)
                                        <time datetime="{{ $leadPost->published_at->toDateString() }}">{{ $leadPost->published_at->translatedFormat('d M Y') }}</time>
                                    @endif
                                </div>
                                <h3 class="text-xl font-extrabold leading-snug text-ink-slate sm:text-2xl">
                                    <a href="{{ route('blog.show', $leadPost->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                        {{ $leadPost->title }}
                                    </a>
                                </h3>
                                @if (filled($leadPost->excerpt))
                                    <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/75">{{ $leadPost->excerpt }}</p>
                                @endif
                            </div>

                            <a href="{{ route('blog.show', $leadPost->slug) }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                                <span>Baca selengkapnya</span>
                                <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </article>

                    <div class="flex flex-col gap-5 lg:col-span-5">
                        @foreach ($sidePosts as $post)
                            @php($thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                            <article wire:key="post-{{ $post->id }}" class="group aqila-card-lift flex flex-1 flex-col justify-between overflow-hidden rounded-3xl border border-muted-border bg-white p-5 shadow-xs hover:border-aqila-purple/45 hover:shadow-md">
                                <div class="space-y-3">
                                    @if ($thumbUrl !== null)
                                        <div class="overflow-hidden rounded-2xl">
                                            <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-[16/7] w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" loading="lazy" />
                                        </div>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/65">
                                        @if (filled($post->category))
                                            <span class="rounded-full bg-soft-lavender px-2.5 py-0.5 font-bold text-deep-violet">{{ $post->category }}</span>
                                        @endif
                                        @if ($post->published_at !== null)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                        @endif
                                    </div>
                                    <h3 class="text-lg font-extrabold leading-snug text-ink-slate">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                    @if (filled($post->excerpt))
                                        <p class="line-clamp-2 text-sm leading-relaxed text-ink-slate/75">{{ $post->excerpt }}</p>
                                    @endif
                                </div>

                                <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                                    <span>Baca selengkapnya</span>
                                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            @else
                <div data-stagger class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->latestPosts as $post)
                        @php($thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                        <article wire:key="post-{{ $post->id }}" class="group aqila-card-lift flex flex-col overflow-hidden rounded-3xl border border-muted-border bg-white shadow-xs hover:border-aqila-purple/45 hover:shadow-md">
                            <div class="overflow-hidden">
                                @if ($thumbUrl !== null)
                                    <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-video w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" loading="lazy" />
                                @else
                                    <div class="hero-showcase-gradient flex aspect-video w-full items-end p-5 text-white transition-transform duration-500 ease-out group-hover:scale-105">
                                        <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold backdrop-blur-sm">
                                            {{ filled($post->category) ? $post->category : 'Artikel Edukasi' }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div class="space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/65">
                                        @if (filled($post->category))
                                            <span class="rounded-full bg-soft-lavender px-2.5 py-0.5 font-bold text-deep-violet">{{ $post->category }}</span>
                                        @endif
                                        @if ($post->published_at !== null)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                        @endif
                                    </div>
                                    <h3 class="text-lg font-extrabold leading-snug text-ink-slate">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                    @if (filled($post->excerpt))
                                        <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/75">{{ $post->excerpt }}</p>
                                    @endif
                                </div>

                                <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                                    <span>Baca selengkapnya</span>
                                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($this->faqs->isNotEmpty() || $serviceAreas !== [])
        <section class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <div data-reveal class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Bantuan &amp; Area
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Pertanyaan Umum</h2>
                    <p class="text-sm leading-relaxed text-ink-slate/70">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran di Bimbel Aqila Persada.</p>
                </div>

                @if ($this->faqs->isNotEmpty())
                    <a href="{{ route('faq.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                        <span>Lihat semua FAQ</span>
                        <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                @endif

                @if ($serviceAreas !== [])
                    <div class="rounded-3xl border border-muted-border bg-white p-5 shadow-xs">
                        <h3 class="flex items-center gap-2 text-sm font-extrabold text-ink-slate">
                            <flux:icon.map-pin class="size-4 text-deep-violet" />
                            Wilayah Layanan di Semarang
                        </h3>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($serviceAreas as $area)
                                <span class="rounded-full bg-soft-lavender px-2.5 py-1 text-[11px] font-bold text-deep-violet">{{ $area }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if ($this->faqs->isNotEmpty())
                <div data-stagger class="space-y-3 lg:col-span-8">
                    @foreach ($this->faqs as $faq)
                        <details wire:key="faq-{{ $faq->id }}" class="aqila-faq-item group rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition-colors duration-200 open:border-aqila-purple/40 open:bg-soft-lavender/25">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-ink-slate">
                                <span>{{ $faq->title_or_author }}</span>
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-deep-violet transition duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] group-open:rotate-180 group-open:bg-deep-violet group-open:text-white">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </summary>
                            <p class="mt-3 text-sm leading-relaxed text-ink-slate/80">
                                {{ $faq->content }}
                            </p>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="hero-showcase-gradient hero-aurora aqila-expand-panel relative overflow-hidden rounded-[2rem] border border-white/15 px-6 py-12 text-center text-white shadow-xl shadow-deep-ink/20 sm:px-10 sm:py-14">
        <div aria-hidden="true" class="aqila-hero-grid pointer-events-none absolute inset-0 z-0 opacity-75"></div>
        <div class="relative z-10 mx-auto max-w-2xl space-y-4">
            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl lg:text-4xl">Siap mulai belajar di Bimbel Aqila Persada?</h2>
            <p class="text-sm leading-relaxed text-white/85 sm:text-base">
                Cek ketersediaan kursi kelas reguler di cabang Semarang atau atur jadwal les privat langsung ke rumah lewat formulir pemesanan.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <a href="{{ route('booking.create') }}" class="aqila-btn-sheen inline-flex items-center justify-center rounded-full bg-persada-green px-6 py-3 text-sm font-bold text-ink-slate shadow-sm transition hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                    Daftar Sekarang
                </a>
                @if ($whatsappUrl !== null)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/30 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                        <flux:icon.message-circle class="size-4 text-light-mint" />
                        Chat WhatsApp
                    </a>
                @else
                    <a href="{{ route('branches.index') }}" class="inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20" wire:navigate>
                        Lihat Cabang &amp; Jadwal
                    </a>
                @endif
            </div>
        </div>
    </section>
</div>
