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

<div class="space-y-16 sm:space-y-20">
    @php
        $metaDescription = 'Bimbel Aqila Persada di Semarang: les privat dan reguler TK, SD, SMP, SMA bersama mentor terdekat. Calistung, Matematika, UTBK-SNBT, TKA. Daftar sekarang.';

        // Key sementara — samakan dengan key asli di tabel settings kalau beda.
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

    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-10 text-white shadow-xl shadow-deep-violet/15 sm:px-10 sm:py-14 lg:px-14 lg:py-16">
        <div class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 size-64 rounded-full bg-persada-green/25 blur-3xl"></div>

        <div class="relative grid items-center gap-10 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-7">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-3.5 py-1 text-xs font-bold tracking-wide text-light-mint backdrop-blur-sm">
                    <span class="size-2 rounded-full bg-persada-green"></span>
                    Belajar Jadi Mudah, Prestasi Jadi Nyata
                </span>

                <h1 class="text-3xl font-extrabold leading-[1.15] tracking-tight text-white sm:text-5xl">
                    Bimbel Aqila Persada di Semarang: Les Privat dan Reguler untuk TK, SD, SMP, SMA
                </h1>

                <p class="max-w-2xl text-base leading-relaxed text-white/90 sm:text-lg">
                    Bimbel Aqila Persada adalah bimbingan belajar di Semarang yang menyediakan les privat dan les reguler bersama mentor terdekat. Mata pelajaran mencakup calistung, Bahasa Indonesia, Bahasa Inggris, Matematika, IPA, IPS, serta persiapan UTBK-SNBT (Ujian Tulis Berbasis Komputer - Seleksi Nasional Berdasarkan Tes) dan TKA (Tes Kemampuan Akademik).
                </p>

                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-persada-green px-6 py-3 text-sm font-bold text-ink-slate shadow-md transition hover:bg-light-mint" wire:navigate>
                        Daftar Sekarang
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                        </svg>
                    </a>

                    @if ($whatsappUrl !== null)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-full border border-white/35 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20">
                            Konsultasi via WhatsApp
                        </a>
                    @else
                        <a href="{{ route('branches.index') }}" class="inline-flex items-center justify-center rounded-full border border-white/35 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20" wire:navigate>
                            Lihat Cabang &amp; Jadwal
                        </a>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-white/20 bg-ink-slate/35 p-5 shadow-lg backdrop-blur-md sm:p-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Sistem Pendampingan Aqila Persada</p>
                    <p class="mt-1 text-lg font-bold text-white">Satu Portal untuk Orang Tua, Siswa &amp; Mentor</p>

                    <div class="mt-5 space-y-3">
                        <div class="flex items-start gap-3 rounded-xl bg-white/10 p-3.5 ring-1 ring-white/10">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-light-mint text-ink-slate">
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-white">Reguler Cabang &amp; Privat 1-on-1</p>
                                <p class="text-xs leading-relaxed text-white/80">Belajar tatap muka sesuai jadwal cabang pilihan atau mentor terdekat datang ke rumah.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-xl bg-white/10 p-3.5 ring-1 ring-white/10">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-soft-lavender text-deep-violet">
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-white">Jadwal &amp; Pelacakan Sesi Real-Time</p>
                                <p class="text-xs leading-relaxed text-white/80">Pantau status kehadiran mentor, sisa kuota pertemuan, dan riwayat tagihan.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-xl bg-white/10 p-3.5 ring-1 ring-white/10">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-persada-green text-ink-slate">
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Zm4.75 6.75a.75.75 0 0 1 1.5 0v2.546l.943-1.048a.75.75 0 1 1 1.114 1.004l-2.25 2.5a.75.75 0 0 1-1.114 0l-2.25-2.5a.75.75 0 1 1 1.114-1.004l.943 1.048V8.75Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-white">Rapor Digital Ber-QR</p>
                                <p class="text-xs leading-relaxed text-white/80">Laporan perkembangan bulanan resmi dengan kode verifikasi QR yang dapat dicek kapan saja.</p>
                            </div>
                        </div>
                    </div>

                    @if ($this->packages->isNotEmpty())
                        <div class="mt-4 flex items-center justify-between border-t border-white/15 pt-4 text-xs">
                            <span class="text-white/80">Paket aktif tersedia saat ini</span>
                            <span class="rounded-full bg-light-mint px-2.5 py-0.5 font-bold text-ink-slate">{{ $this->packages->count() }} Program</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section id="tentang" data-reveal class="space-y-8">
        <div class="grid gap-6 lg:grid-cols-2">
            <article class="rounded-2xl border border-muted-border bg-white p-6 shadow-xs sm:p-7">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Tentang Kami
                </span>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-ink-slate">
                    Apa itu Bimbel Aqila Persada?
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-ink-slate/80 sm:text-base">
                    Bimbel Aqila Persada adalah bimbingan belajar di Semarang yang membantu siswa memahami pelajaran sekolah dengan pendekatan hangat dan sesuai kemampuan anak. Nama Aqila berarti cerdas dan bijak, sedangkan Persada berarti bangunan atau tempat yang tinggi.
                </p>
                <p class="mt-3 text-sm leading-relaxed text-ink-slate/75">
                    Mentor mengenali kemampuan awal siswa terlebih dulu, menggunakan trik yang mudah dipahami seperti trik perkalian 9 dengan jari, serta membagikan laporan perkembangan bulanan kepada orang tua.
                </p>
            </article>

            <article class="rounded-2xl border border-muted-border bg-white p-6 shadow-xs sm:p-7">
                <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    Metode Belajar
                </span>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-ink-slate">
                    Perbedaan Les Privat dan Les Reguler
                </h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-light-mint/35 p-4 ring-1 ring-persada-green/30">
                        <h3 class="text-sm font-extrabold text-[#2f6e1f]">Les Privat</h3>
                        <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-ink-slate/80">
                            <li>Satu mentor untuk satu siswa</li>
                            <li>Jadwal fleksibel di rumah atau cabang</li>
                            <li>Materi mengikuti kecepatan anak</li>
                            <li>Durasi 90 menit, 2–3 kali seminggu</li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-soft-lavender/45 p-4 ring-1 ring-aqila-purple/20">
                        <h3 class="text-sm font-extrabold text-deep-violet">Les Reguler</h3>
                        <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-ink-slate/80">
                            <li>Maksimal 8 siswa (TK, SMP, SMA) atau 10 siswa (SD)</li>
                            <li>Jadwal tetap di cabang resmi</li>
                            <li>Biaya per siswa lebih terjangkau</li>
                            <li>Durasi 90 menit, 2–4 kali seminggu sesuai jenjang</li>
                        </ul>
                    </div>
                </div>
            </article>
        </div>

        <div class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">
                    Layanan Bimbel Aqila Persada per Jenjang
                </h2>
                <a href="{{ route('branches.index') }}" class="text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Cek cabang &amp; jadwal kelas &rarr;
                </a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                    <span class="inline-flex rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">TK (4–6 Tahun)</span>
                    <h3 class="mt-3 text-base font-extrabold text-ink-slate">Bimbel TK</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                        Pengenalan huruf, angka, membaca awal, dan motorik halus lewat permainan. Evaluasi memakai catatan perkembangan tanpa nilai.
                    </p>
                </article>

                <article class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                    <span class="inline-flex rounded-full bg-light-mint px-2.5 py-0.5 text-xs font-bold text-[#2f6e1f]">Kelas 1–6</span>
                    <h3 class="mt-3 text-base font-extrabold text-ink-slate">Bimbel SD</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                        Calistung lanjutan, Matematika, Bahasa Indonesia, IPAS, Bahasa Inggris, pendampingan PR, dan persiapan seleksi masuk SMP.
                    </p>
                </article>

                <article class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                    <span class="inline-flex rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">Kelas 7–9</span>
                    <h3 class="mt-3 text-base font-extrabold text-ink-slate">Bimbel SMP</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                        Pemahaman konsep Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, ulangan sekolah, serta persiapan ujian akhir kelas 9.
                    </p>
                </article>

                <article class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                    <span class="inline-flex rounded-full bg-light-mint px-2.5 py-0.5 text-xs font-bold text-[#2f6e1f]">Kelas 10–12</span>
                    <h3 class="mt-3 text-base font-extrabold text-ink-slate">Bimbel SMA</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                        Pendalaman mata pelajaran sains dan sosial, Bahasa Inggris, serta persiapan UTBK-SNBT dan TKA untuk kelas 12.
                    </p>
                </article>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1 text-xs font-bold">
                <span class="mr-1 text-ink-slate/70">Mata pelajaran:</span>
                @foreach (['Calistung', 'Bahasa Indonesia', 'Bahasa Inggris', 'Matematika', 'IPA / IPAS', 'IPS', 'UTBK-SNBT', 'TKA'] as $subject)
                    <span class="rounded-full border border-muted-border bg-white px-3 py-1 text-deep-violet">{{ $subject }}</span>
                @endforeach
            </div>
        </div>
    </section>

    <section id="formula-3t" data-reveal class="space-y-6">
        <div class="mx-auto max-w-2xl space-y-2 text-center">
            <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-xs font-bold uppercase tracking-wider text-deep-violet">
                Formula Belajar Aqila Persada
            </span>
            <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">
                Bukan sekadar hafalan, tapi sistem pendampingan utuh
            </h2>
            <p class="text-sm text-ink-slate/70 sm:text-base">
                Tiga tahap pendampingan agar orang tua dan siswa melihat perkembangan belajar secara jelas dari setiap sesi.
            </p>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            <article data-spotlight class="aqila-spotlight rounded-2xl border border-muted-border bg-white p-6 shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-aqila-purple/45 hover:shadow-md">
                <span class="inline-flex size-11 items-center justify-center rounded-xl bg-soft-lavender text-lg font-extrabold text-deep-violet">
                    01
                </span>
                <h3 class="mt-4 text-lg font-bold text-ink-slate">Terarah</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                    Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
                </p>
            </article>

            <article data-spotlight class="aqila-spotlight rounded-2xl border border-muted-border bg-white p-6 shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-aqila-purple/45 hover:shadow-md">
                <span class="inline-flex size-11 items-center justify-center rounded-xl bg-light-mint text-lg font-extrabold text-[#2f6e1f]">
                    02
                </span>
                <h3 class="mt-4 text-lg font-bold text-ink-slate">Terlatih</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                    Sesi tatap muka terstruktur bersama mentor terverifikasi untuk memperkuat pemahaman konsep, latihan bertahap, dan kesiapan evaluasi sekolah.
                </p>
            </article>

            <article data-spotlight class="aqila-spotlight rounded-2xl border border-muted-border bg-white p-6 shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-aqila-purple/45 hover:shadow-md">
                <span class="inline-flex size-11 items-center justify-center rounded-xl bg-deep-violet text-lg font-extrabold text-light-mint">
                    03
                </span>
                <h3 class="mt-4 text-lg font-bold text-ink-slate">Terukur</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink-slate/75">
                    Kehadiran, progres sesi, materi, hingga rapor digital ber-QR terdokumentasi rapi di akun siswa agar mudah dipantau orang tua.
                </p>
            </article>
        </div>
    </section>

    <section id="program" data-reveal class="space-y-6" x-data="{ filter: 'semua' }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    Katalog Program
                </span>
                <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Program &amp; Paket Belajar</h2>
                <p class="text-sm text-ink-slate/70">Daftar paket aktif Bimbel Aqila Persada yang tersedia untuk pemesanan langsung.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($hasReguler && $hasPrivat)
                    <div class="inline-flex rounded-full border border-muted-border bg-white p-1 text-xs font-bold" role="tablist" aria-label="Filter metode belajar">
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="filter === 'semua'"
                            @click="filter = 'semua'"
                            :class="filter === 'semua' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-deep-violet'"
                            class="rounded-full px-3.5 py-1.5 transition"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="filter === 'reguler'"
                            @click="filter = 'reguler'"
                            :class="filter === 'reguler' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-deep-violet'"
                            class="rounded-full px-3.5 py-1.5 transition"
                        >
                            Reguler
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="filter === 'privat'"
                            @click="filter = 'privat'"
                            :class="filter === 'privat' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-deep-violet'"
                            class="rounded-full px-3.5 py-1.5 transition"
                        >
                            Privat
                        </button>
                    </div>
                @endif

                <a href="{{ route('booking.create') }}" class="text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Hitung estimasi &amp; pesan &rarr;
                </a>
            </div>
        </div>

        @if ($this->packages->isEmpty())
            <div class="rounded-2xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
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
                        class="flex flex-col justify-between overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs transition hover:-translate-y-0.5 hover:border-aqila-purple/50 hover:shadow-md"
                    >
                        <div class="h-1.5 w-full {{ $isPrivate ? 'bg-gradient-to-r from-aqila-purple to-persada-green' : 'bg-deep-violet' }}"></div>

                        <div class="flex flex-1 flex-col justify-between p-6">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $isPrivate ? 'bg-light-mint text-[#2f6e1f]' : 'bg-soft-lavender text-deep-violet' }}">
                                        {{ $isPrivate ? 'Privat' : 'Reguler' }}
                                    </span>
                                    <span class="rounded-full border border-muted-border bg-lavender-gray px-2.5 py-0.5 text-xs font-semibold text-ink-slate/80">
                                        {{ $package->grade_level }}
                                    </span>
                                </div>

                                <h3 class="text-lg font-extrabold text-ink-slate">{{ $package->name }}</h3>

                                @if (filled($package->description))
                                    <p class="text-sm leading-relaxed text-ink-slate/75">{{ $package->description }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs font-medium text-ink-slate/70">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-lavender-gray px-2.5 py-1">
                                        {{ $package->session_count }} sesi
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-lavender-gray px-2.5 py-1">
                                        {{ $package->duration_minutes }} menit per sesi
                                    </span>
                                </div>
                            </div>

                            <div class="mt-6 flex items-center justify-between gap-3 border-t border-muted-border pt-4">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-slate/55">Biaya Paket</p>
                                    <span class="text-lg font-extrabold text-deep-violet">
                                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                    </span>
                                </div>
                                <a href="{{ route('booking.create', ['paket' => $package->id]) }}" class="inline-flex items-center rounded-full bg-deep-violet px-4 py-2 text-xs font-bold text-white transition hover:bg-aqila-purple" wire:navigate>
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
        <section data-reveal class="space-y-6">
            <div class="space-y-1">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Cerita Mereka
                </span>
                <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Kata Orang Tua &amp; Siswa</h2>
                <p class="text-sm text-ink-slate/70">Testimoni yang sudah diverifikasi dan ditayangkan oleh Bimbel Aqila Persada.</p>
            </div>

            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->testimonials as $item)
                    <blockquote wire:key="testimonial-{{ $item->id }}" class="flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 shadow-xs transition duration-200 hover:border-aqila-purple/35 hover:shadow-sm">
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
        <section data-reveal class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                        Pustaka Edukasi
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Artikel Terbaru</h2>
                    <p class="text-sm text-ink-slate/70">Tips belajar, pengumuman program, dan informasi pendidikan.</p>
                </div>
                <a href="{{ route('blog.index') }}" class="text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Lihat semua artikel &rarr;
                </a>
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($this->latestPosts as $post)
                    @php($thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                    <article wire:key="post-{{ $post->id }}" class="flex flex-col overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs transition hover:-translate-y-0.5 hover:border-aqila-purple/45 hover:shadow-md">
                        @if ($thumbUrl !== null)
                            <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-video w-full object-cover" loading="lazy" />
                        @else
                            <div class="hero-showcase-gradient flex aspect-video w-full items-end p-5 text-white">
                                <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-bold backdrop-blur-sm">
                                    {{ filled($post->category) ? $post->category : 'Artikel Edukasi' }}
                                </span>
                            </div>
                        @endif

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

                            <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-flex items-center text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                                Baca selengkapnya &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->faqs->isNotEmpty())
        <section data-reveal class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Bantuan
                    </span>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Pertanyaan Umum</h2>
                    <p class="text-sm text-ink-slate/70">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran di Bimbel Aqila Persada.</p>
                </div>
                <a href="{{ route('faq.index') }}" class="text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Lihat semua FAQ &rarr;
                </a>
            </div>

            <div class="space-y-3">
                @foreach ($this->faqs as $faq)
                    <details wire:key="faq-{{ $faq->id }}" class="group rounded-2xl border border-muted-border bg-white p-5 shadow-xs open:border-aqila-purple/40 open:bg-soft-lavender/25">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-ink-slate">
                            <span>{{ $faq->title_or_author }}</span>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-deep-violet transition group-open:rotate-180 group-open:bg-deep-violet group-open:text-white">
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
        </section>
    @endif

    @if ($serviceAreas !== [])
        <section data-reveal class="rounded-2xl border border-muted-border bg-white p-6 shadow-xs sm:p-7">
            <h2 class="text-xl font-extrabold tracking-tight text-ink-slate sm:text-2xl">Wilayah Layanan Bimbel Aqila Persada di Semarang</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($serviceAreas as $area)
                    <span class="rounded-full bg-soft-lavender px-3 py-1 text-xs font-bold text-deep-violet">{{ $area }}</span>
                @endforeach
            </div>
        </section>
    @endif

    <section data-reveal class="hero-showcase-gradient rounded-3xl px-6 py-10 text-center text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-12">
        <div class="mx-auto max-w-2xl space-y-4">
            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Siap mulai belajar di Bimbel Aqila Persada?</h2>
            <p class="text-sm leading-relaxed text-white/90 sm:text-base">
                Cek ketersediaan kursi kelas reguler di cabang Semarang atau atur jadwal les privat langsung ke rumah lewat formulir pemesanan.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center rounded-full bg-persada-green px-6 py-3 text-sm font-bold text-ink-slate shadow-sm transition hover:bg-light-mint" wire:navigate>
                    Daftar Sekarang
                </a>
                @if ($whatsappUrl !== null)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-full border border-white/35 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                        Chat WhatsApp
                    </a>
                @else
                    <a href="{{ route('branches.index') }}" class="inline-flex items-center justify-center rounded-full border border-white/35 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20" wire:navigate>
                        Lihat Cabang &amp; Jadwal
                    </a>
                @endif
            </div>
        </div>
    </section>
</div>
