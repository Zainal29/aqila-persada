<?php

use App\Models\FaqTestimonial;
use App\Services\PublicContentService;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('FAQ & Testimoni')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, FaqTestimonial>
     */
    #[Computed]
    public function faqs(): Collection
    {
        return app(PublicContentService::class)->publishedFaqs(100);
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    #[Computed]
    public function testimonials(): Collection
    {
        return app(PublicContentService::class)->publishedTestimonials(24);
    }
};
?>

<div class="space-y-12">
    @push('meta')
        @php
            $faqMetaDescription = 'Pertanyaan umum dan testimoni orang tua maupun siswa mengenai layanan bimbingan belajar Aqila Persada di Semarang.';
            $faqCanonicalUrl = route('faq.index');
            $faqSchema = null;
            if ($this->faqs->isNotEmpty()) {
                $faqSchema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $this->faqs->map(fn ($faq): array => [
                        '@type' => 'Question',
                        'name' => $faq->title_or_author,
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq->content,
                        ],
                    ])->values()->all(),
                ];
            }
            $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        @endphp
        <meta name="description" content="{{ $faqMetaDescription }}">
        <link rel="canonical" href="{{ $faqCanonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="FAQ &amp; Testimoni - Bimbel Aqila Persada">
        <meta property="og:description" content="{{ $faqMetaDescription }}">
        <meta property="og:url" content="{{ $faqCanonicalUrl }}">
        @if ($faqSchema !== null)
            <script type="application/ld+json">{!! json_encode($faqSchema, $jsonFlags) !!}</script>
        @endif
    @endpush

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl space-y-3">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Pusat Bantuan &amp; Cerita
                </span>
                <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Pertanyaan yang Sering Diajukan</h1>
                <p class="text-sm leading-relaxed text-white/90 sm:text-base">Informasi penting seputar kelas reguler, privat, pembayaran, dan laporan belajar.</p>
            </div>
            <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center rounded-full bg-persada-green px-5 py-2.5 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                Pesan Kelas
            </a>
        </div>
    </section>

    <section class="space-y-5">
        @if ($this->faqs->isEmpty())
            <div class="rounded-2xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
                Daftar FAQ belum dipublikasikan saat ini.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($this->faqs as $faq)
                    <details wire:key="faq-{{ $faq->id }}" style="--enter-i: {{ $loop->index }}" class="aqila-faq-item aqila-enter group rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition-colors duration-200 hover:border-aqila-purple/35 open:border-aqila-purple/40 open:bg-soft-lavender/25">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-ink-slate">
                            <span>{{ $faq->title_or_author }}</span>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-deep-violet transition duration-300 ease-out group-open:rotate-180 group-open:bg-deep-violet group-open:text-white motion-reduce:transition-none">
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

    <section class="space-y-6">
        <div class="space-y-1">
            <span class="inline-flex items-center rounded-full bg-light-mint px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                Cerita Mereka
            </span>
            <h2 class="text-2xl font-extrabold tracking-tight text-ink-slate sm:text-3xl">Testimoni</h2>
            <p class="text-sm text-ink-slate/70">Cerita pengalaman dari siswa dan orang tua yang telah bergabung.</p>
        </div>

        @if ($this->testimonials->isEmpty())
            <div class="rounded-2xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
                Belum ada testimoni yang ditayangkan saat ini.
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->testimonials as $testimonial)
                    <blockquote wire:key="testimonial-{{ $testimonial->id }}" style="--enter-i: {{ $loop->index }}" class="aqila-card-lift aqila-enter flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 shadow-xs transition duration-200 hover:border-aqila-purple/40 hover:shadow-md">
                        <div class="space-y-3">
                            @if ($testimonial->rating !== null && $testimonial->rating > 0)
                                @php($starCount = min(5, max(0, (int) $testimonial->rating)))
                                <div class="flex items-center gap-0.5" aria-label="Rating {{ $testimonial->rating }} dari 5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg class="size-4 {{ $i <= $starCount ? 'text-persada-green' : 'text-muted-border' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                        </svg>
                                    @endfor
                                </div>
                            @endif
                            <p class="text-sm leading-relaxed text-ink-slate/85">
                                &ldquo;{{ $testimonial->content }}&rdquo;
                            </p>
                        </div>
                        <footer class="mt-5 border-t border-muted-border pt-4 text-sm">
                            <p class="font-bold text-ink-slate">{{ $testimonial->title_or_author }}</p>
                            @if (filled($testimonial->role_label))
                                <p class="text-xs font-medium text-deep-violet">{{ $testimonial->role_label }}</p>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        @endif
    </section>
</div>
