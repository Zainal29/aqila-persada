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
        <meta name="description" content="Pertanyaan umum dan testimoni orang tua maupun siswa mengenai layanan bimbingan belajar Aqila Persada.">
    @endpush

    <section class="space-y-6">
        <div class="space-y-2">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Pertanyaan yang Sering Diajukan</h1>
            <p class="text-sm text-zinc-600 sm:text-base dark:text-zinc-400">Informasi penting seputar kelas reguler, privat, pembayaran, dan laporan belajar.</p>
        </div>

        @if ($this->faqs->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-8 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
                Daftar FAQ belum dipublikasikan saat ini.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($this->faqs as $faq)
                    <details class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                        <summary class="cursor-pointer list-none font-semibold text-zinc-900 dark:text-white">
                            {{ $faq->title_or_author }}
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                            {{ $faq->content }}
                        </p>
                    </details>
                @endforeach
            </div>
        @endif
    </section>

    <section class="space-y-6">
        <div class="space-y-1">
            <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Testimoni</h2>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Cerita pengalaman dari siswa dan orang tua yang telah bergabung.</p>
        </div>

        @if ($this->testimonials->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-8 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
                Belum ada testimoni yang ditayangkan saat ini.
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->testimonials as $testimonial)
                    <blockquote class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="space-y-3">
                            @if ($testimonial->rating !== null && $testimonial->rating > 0)
                                <p class="text-sm font-medium text-amber-500" aria-label="Rating {{ $testimonial->rating }} dari 5">
                                    {{ str_repeat('★', min(5, $testimonial->rating)) }}{{ str_repeat('☆', max(0, 5 - $testimonial->rating)) }}
                                </p>
                            @endif
                            <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                                &ldquo;{{ $testimonial->content }}&rdquo;
                            </p>
                        </div>
                        <footer class="mt-4 border-t border-zinc-100 pt-4 text-sm dark:border-zinc-800">
                            <p class="font-semibold text-zinc-900 dark:text-white">{{ $testimonial->title_or_author }}</p>
                            @if (filled($testimonial->role_label))
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $testimonial->role_label }}</p>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        @endif
    </section>
</div>
