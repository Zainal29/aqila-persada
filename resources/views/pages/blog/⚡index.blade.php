<?php

use App\Models\Post;
use App\Services\PublicContentService;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Blog & Artikel')] #[Layout('layouts::public')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $category = '';

    public function selectCategory(string $category): void
    {
        $this->category = $category;
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function categories(): array
    {
        return app(PublicContentService::class)->publishedCategories();
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    #[Computed]
    public function posts(): LengthAwarePaginator
    {
        return app(PublicContentService::class)->publishedPosts(
            perPage: 9,
            category: $this->category !== '' ? $this->category : null,
        );
    }
};
?>

<div class="space-y-8">
    @push('meta')
        @php
            $blogMetaDescription = 'Kumpulan artikel pendidikan, tips belajar, dan informasi program terbaru dari Bimbel Aqila Persada di Semarang.';
            $blogCanonicalUrl = route('blog.index');
            $blogBreadcrumb = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog & Artikel', 'item' => $blogCanonicalUrl],
                ],
            ];
            $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        @endphp
        <meta name="description" content="{{ $blogMetaDescription }}">
        <link rel="canonical" href="{{ $blogCanonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Blog &amp; Artikel - Bimbel Aqila Persada">
        <meta property="og:description" content="{{ $blogMetaDescription }}">
        <meta property="og:url" content="{{ $blogCanonicalUrl }}">
        <script type="application/ld+json">{!! json_encode($blogBreadcrumb, $jsonFlags) !!}</script>
    @endpush

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Pustaka Edukasi
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Blog &amp; Artikel</h1>
            <p class="text-sm leading-relaxed text-white/90 sm:text-base">Tips belajar, panduan orang tua, dan kabar terbaru seputar Aqila Persada.</p>
        </div>
    </section>

    @if ($this->categories !== [])
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter kategori artikel">
            <button
                type="button"
                wire:click="selectCategory('')"
                aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                class="cursor-pointer rounded-full border px-4 py-1.5 text-sm font-bold transition duration-200 active:scale-[0.97] {{ $category === '' ? 'border-deep-violet bg-deep-violet text-white shadow-xs' : 'border-muted-border bg-white text-ink-slate/80 hover:-translate-y-px hover:border-aqila-purple/40 hover:text-deep-violet' }}"
            >
                Semua
            </button>
            @foreach ($this->categories as $itemCategory)
                <button
                    type="button"
                    wire:click="selectCategory(@js($itemCategory))"
                    aria-pressed="{{ $category === $itemCategory ? 'true' : 'false' }}"
                    class="cursor-pointer rounded-full border px-4 py-1.5 text-sm font-bold transition duration-200 active:scale-[0.97] {{ $category === $itemCategory ? 'border-deep-violet bg-deep-violet text-white shadow-xs' : 'border-muted-border bg-white text-ink-slate/80 hover:-translate-y-px hover:border-aqila-purple/40 hover:text-deep-violet' }}"
                >
                    {{ $itemCategory }}
                </button>
            @endforeach
        </div>
    @endif

    @if ($this->posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
            Belum ada artikel yang ditayangkan pada kategori ini.
        </div>
    @else
        <div wire:key="posts-grid-{{ md5($category.'|'.$this->posts->currentPage()) }}" wire:loading.class="opacity-65" wire:target="selectCategory,gotoPage,nextPage,previousPage,setPage" class="grid gap-6 transition-opacity duration-150 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->posts as $post)
                @php($thumbUrl = app(\App\Services\PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path))
                <article wire:key="post-{{ $post->id }}" style="--enter-i: {{ $loop->index }}" class="group aqila-card-lift aqila-enter flex flex-col overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs transition duration-200 hover:border-aqila-purple/45 hover:shadow-md">
                    @if ($thumbUrl !== null)
                        <div class="overflow-hidden">
                            <img src="{{ $thumbUrl }}" alt="{{ $post->title }}" class="aspect-video w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04] motion-reduce:transform-none" loading="lazy" />
                        </div>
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
                            <h2 class="text-lg font-extrabold leading-snug text-ink-slate">
                                <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                    {{ $post->title }}
                                </a>
                            </h2>
                            @if (filled($post->excerpt))
                                <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/75">{{ $post->excerpt }}</p>
                            @endif
                        </div>

                        <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                            <span>Baca artikel</span>
                            <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:translate-x-1 motion-reduce:transform-none">&rarr;</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $this->posts->links() }}
        </div>
    @endif
</div>
