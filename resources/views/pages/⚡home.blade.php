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

new #[Title('Beranda')] #[Layout('layouts::public')] class extends Component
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

<div class="space-y-16">
    @push('meta')
        <meta name="description" content="Bimbingan belajar reguler dan privat Aqila Persada dengan pemantauan jadwal, kehadiran mentor, dan rapor digital ber-QR.">
    @endpush

    <section class="rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm sm:p-12 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="max-w-3xl space-y-5">
            <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-medium text-amber-700 dark:text-amber-300">
                Kelas Reguler Cabang &amp; Privat ke Rumah
            </span>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">
                Belajar terarah dengan mentor terverifikasi dan laporan perkembangan transparan.
            </h1>
            <p class="text-base leading-relaxed text-zinc-600 sm:text-lg dark:text-zinc-300">
                Pilih jadwal kelas reguler di cabang resmi terdekat atau pesan sesi privat langsung ke rumah. Seluruh tagihan, kehadiran, dan rapor siswa tercatat rapi dalam satu akun.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 transition hover:bg-amber-400" wire:navigate>
                    Pesan Kelas Sekarang
                </a>
                <a href="{{ route('branches.index') }}" class="inline-flex items-center justify-center rounded-lg border border-zinc-300 px-5 py-2.5 text-sm font-semibold text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>
                    Lihat Cabang &amp; Jadwal
                </a>
            </div>
        </div>
    </section>

    <section id="program" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Program &amp; Paket Belajar</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Daftar paket aktif yang tersedia untuk pemesanan langsung.</p>
            </div>
            <a href="{{ route('booking.create') }}" class="text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                Hitung estimasi &amp; pesan &rarr;
            </a>
        </div>

        @if ($this->packages->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-8 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
                Paket belajar belum dipublikasikan saat ini. Silakan kembali beberapa saat lagi.
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->packages as $package)
                    <article class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                    {{ $package->class_type === 'privat' ? 'Privat' : 'Reguler' }}
                                </span>
                                <span class="rounded-md bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                    {{ $package->grade_level }}
                                </span>
                            </div>
                            <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $package->name }}</h3>
                            @if (filled($package->description))
                                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $package->description }}</p>
                            @endif
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $package->session_count }} sesi &middot; {{ $package->duration_minutes }} menit per sesi
                            </p>
                        </div>

                        <div class="mt-6 flex items-center justify-between border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            <span class="text-lg font-bold text-zinc-900 dark:text-white">
                                Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                            </span>
                            <a href="{{ route('booking.create') }}" class="text-sm font-semibold text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                                Pesan
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @if ($this->testimonials->isNotEmpty())
        <section class="space-y-6">
            <div class="space-y-1">
                <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Kata Orang Tua &amp; Siswa</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Testimoni yang sudah diverifikasi dan ditayangkan tim kami.</p>
            </div>
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->testimonials as $item)
                    <blockquote class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="space-y-3">
                            @if ($item->rating !== null && $item->rating > 0)
                                <p class="text-sm font-medium text-amber-500" aria-label="Rating {{ $item->rating }} dari 5">
                                    {{ str_repeat('★', min(5, $item->rating)) }}{{ str_repeat('☆', max(0, 5 - $item->rating)) }}
                                </p>
                            @endif
                            <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                                &ldquo;{{ $item->content }}&rdquo;
                            </p>
                        </div>
                        <footer class="mt-4 pt-4 text-sm border-t border-zinc-100 dark:border-zinc-800">
                            <p class="font-semibold text-zinc-900 dark:text-white">{{ $item->title_or_author }}</p>
                            @if (filled($item->role_label))
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item->role_label }}</p>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->latestPosts->isNotEmpty())
        <section class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Artikel Terbaru</h2>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Tips belajar, pengumuman program, dan informasi pendidikan.</p>
                </div>
                <a href="{{ route('blog.index') }}" class="text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                    Lihat semua artikel &rarr;
                </a>
            </div>
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($this->latestPosts as $post)
                    <article class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                        @php($thumbUrl = app(\App\Services\PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                        @if ($thumbUrl !== null)
                            <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-video w-full object-cover" loading="lazy" />
                        @endif
                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                    @if (filled($post->category))
                                        <span class="rounded bg-zinc-100 px-2 py-0.5 font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $post->category }}</span>
                                    @endif
                                    @if ($post->published_at !== null)
                                        <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d M Y') }}</time>
                                    @endif
                                </div>
                                <h3 class="text-lg font-semibold leading-snug text-zinc-900 dark:text-white">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-amber-600 dark:hover:text-amber-400" wire:navigate>
                                        {{ $post->title }}
                                    </a>
                                </h3>
                                @if (filled($post->excerpt))
                                    <p class="line-clamp-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $post->excerpt }}</p>
                                @endif
                            </div>
                            <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-flex text-sm font-semibold text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                                Baca selengkapnya &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->faqs->isNotEmpty())
        <section class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Pertanyaan Umum</h2>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran.</p>
                </div>
                <a href="{{ route('faq.index') }}" class="text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                    Lihat semua FAQ &rarr;
                </a>
            </div>
            <div class="space-y-3">
                @foreach ($this->faqs as $faq)
                    <details class="group rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                        <summary class="cursor-pointer list-none font-semibold text-zinc-900 dark:text-white">
                            {{ $faq->title_or_author }}
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                            {{ $faq->content }}
                        </p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    <section class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-8 text-center sm:p-10">
        <div class="mx-auto max-w-2xl space-y-4">
            <h2 class="text-2xl font-bold text-zinc-900 dark:text-white">Siap mulai belajar minggu ini?</h2>
            <p class="text-sm text-zinc-700 sm:text-base dark:text-zinc-200">
                Cek ketersediaan kursi di cabang terdekat atau atur jadwal kelas privat langsung dari formulir pemesanan.
            </p>
            <div class="pt-1">
                <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center rounded-lg bg-amber-500 px-6 py-2.5 text-sm font-semibold text-zinc-950 transition hover:bg-amber-400" wire:navigate>
                    Mulai Pesan Kelas
                </a>
            </div>
        </div>
    </section>
</div>
