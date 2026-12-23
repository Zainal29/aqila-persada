<?php

use App\Models\Post;
use App\Services\PublicContentService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Artikel')] #[Layout('layouts::public')] class extends Component
{
    public int $postId;

    public string $slug;

    public function mount(string $slug): void
    {
        $post = app(PublicContentService::class)->findPublishedPostBySlug($slug);

        abort_if(! $post instanceof Post, 404);

        $this->postId = $post->id;
        $this->slug = $post->slug;
    }

    #[Computed]
    public function post(): Post
    {
        return Post::query()
            ->with('author')
            ->published()
            ->findOrFail($this->postId);
    }
};
?>

<article class="mx-auto max-w-3xl space-y-6">
    @section('title', $this->post->title)

    @push('meta')
        @if (filled($this->post->seo_description ?: $this->post->excerpt))
            <meta name="description" content="{{ $this->post->seo_description ?: $this->post->excerpt }}">
        @endif
    @endpush

    <a href="{{ route('blog.index') }}" class="inline-flex text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
        &larr; Kembali ke Blog
    </a>

    <header class="space-y-4">
        <div class="flex flex-wrap items-center gap-3 text-xs text-zinc-500 dark:text-zinc-400">
            @if (filled($this->post->category))
                <span class="rounded bg-zinc-100 px-2.5 py-1 font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    {{ $this->post->category }}
                </span>
            @endif
            @if ($this->post->published_at !== null)
                <time datetime="{{ $this->post->published_at->toDateString() }}">
                    {{ $this->post->published_at->format('d M Y') }}
                </time>
            @endif
            @if ($this->post->author !== null)
                <span>Oleh {{ $this->post->author->name }}</span>
            @endif
        </div>

        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">
            {{ $this->post->title }}
        </h1>

        @if (filled($this->post->excerpt))
            <p class="text-base leading-relaxed text-zinc-600 sm:text-lg dark:text-zinc-300">
                {{ $this->post->excerpt }}
            </p>
        @endif
    </header>

    @php($thumbUrl = app(\App\Services\PublicContentService::class)->resolvePublicImageUrl($this->post->thumbnail_path))
    @if ($thumbUrl !== null)
        <img src="{{ $thumbUrl }}" alt="{{ $this->post->title }}" class="w-full rounded-xl border border-zinc-200 object-cover dark:border-zinc-800" />
    @endif

    <div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-6 text-zinc-800 sm:p-8 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 [&_a]:text-amber-600 [&_a]:underline dark:[&_a]:text-amber-400 [&_blockquote]:border-l-4 [&_blockquote]:border-zinc-300 [&_blockquote]:pl-4 [&_blockquote]:italic dark:[&_blockquote]:border-zinc-700 [&_code]:rounded [&_code]:bg-zinc-100 [&_code]:px-1.5 [&_code]:py-0.5 dark:[&_code]:bg-zinc-800 [&_h2]:mt-6 [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-6 [&_p]:leading-7 [&_pre]:overflow-x-auto [&_pre]:rounded-lg [&_pre]:bg-zinc-100 [&_pre]:p-4 dark:[&_pre]:bg-zinc-950 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6">
        {!! \App\Support\SafeHtmlRenderer::render($this->post->body) !!}
    </div>
</article>
