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
        <meta name="description" content="Kumpulan artikel pendidikan, tips belajar, dan informasi program terbaru dari Aqila Persada.">
    @endpush

    <div class="space-y-2">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Blog &amp; Artikel</h1>
        <p class="text-sm text-zinc-600 sm:text-base dark:text-zinc-400">Tips belajar, panduan orang tua, dan kabar terbaru seputar Aqila Persada.</p>
    </div>

    @if ($this->categories !== [])
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                wire:click="selectCategory('')"
                class="rounded-full border px-4 py-1.5 text-sm font-medium transition {{ $category === '' ? 'border-amber-500 bg-amber-500 text-zinc-950' : 'border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800' }}"
            >
                Semua
            </button>
            @foreach ($this->categories as $itemCategory)
                <button
                    type="button"
                    wire:click="selectCategory(@js($itemCategory))"
                    class="rounded-full border px-4 py-1.5 text-sm font-medium transition {{ $category === $itemCategory ? 'border-amber-500 bg-amber-500 text-zinc-950' : 'border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800' }}"
                >
                    {{ $itemCategory }}
                </button>
            @endforeach
        </div>
    @endif

    @if ($this->posts->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-10 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
            Belum ada artikel yang ditayangkan pada kategori ini.
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->posts as $post)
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
                            <h2 class="text-lg font-semibold leading-snug text-zinc-900 dark:text-white">
                                <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-amber-600 dark:hover:text-amber-400" wire:navigate>
                                    {{ $post->title }}
                                </a>
                            </h2>
                            @if (filled($post->excerpt))
                                <p class="line-clamp-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $post->excerpt }}</p>
                            @endif
                        </div>
                        <a href="{{ route('blog.show', $post->slug) }}" class="mt-4 inline-flex text-sm font-semibold text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                            Baca artikel &rarr;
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
