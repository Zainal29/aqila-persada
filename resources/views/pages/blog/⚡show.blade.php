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
    @section('title', filled($this->post->seo_title) ? trim((string) $this->post->seo_title) : $this->post->title)

    @push('meta')
        @php
            $postMetaDescription = filled($this->post->seo_description ?: $this->post->excerpt)
                ? trim((string) ($this->post->seo_description ?: $this->post->excerpt))
                : \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $this->post->body), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''), 155);
            $postCanonicalUrl = route('blog.show', $this->post->slug);
            $postSeoTitle = trim((string) ($this->post->seo_title ?: $this->post->title));
            $postThumbUrl = app(\App\Services\PublicContentService::class)->resolvePublicImageUrl($this->post->thumbnail_path);
            $postSchema = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $this->post->title,
                'description' => $postMetaDescription !== '' ? $postMetaDescription : null,
                'image' => $postThumbUrl,
                'datePublished' => $this->post->published_at?->toAtomString(),
                'dateModified' => $this->post->updated_at?->toAtomString(),
                'mainEntityOfPage' => $postCanonicalUrl,
                'author' => $this->post->author !== null ? [
                    '@type' => 'Person',
                    'name' => $this->post->author->name,
                ] : null,
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'Bimbel Aqila Persada',
                ],
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        @endphp
        @if ($postMetaDescription !== '')
            <meta name="description" content="{{ $postMetaDescription }}">
            <meta property="og:description" content="{{ $postMetaDescription }}">
        @endif
        <link rel="canonical" href="{{ $postCanonicalUrl }}">
        <meta property="og:type" content="article">
        <meta property="og:title" content="{{ $postSeoTitle }}">
        <meta property="og:url" content="{{ $postCanonicalUrl }}">
        @if ($postThumbUrl !== null)
            <meta property="og:image" content="{{ $postThumbUrl }}">
        @endif
        <script type="application/ld+json">{!! json_encode($postSchema, $jsonFlags) !!}</script>
    @endpush

    <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-1.5 rounded-full border border-muted-border bg-white px-4 py-1.5 text-sm font-bold text-deep-violet shadow-xs transition duration-200 hover:border-aqila-purple/40 hover:bg-soft-lavender/40 active:scale-[0.98]" wire:navigate>
        <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:-translate-x-0.5 motion-reduce:transform-none">&larr;</span>
        <span>Kembali ke Blog</span>
    </a>

    <header class="aqila-enter space-y-4 rounded-2xl border border-muted-border bg-white p-6 shadow-xs sm:p-8">
        <div class="flex flex-wrap items-center gap-2.5 text-xs text-ink-slate/65">
            @if (filled($this->post->category))
                <span class="rounded-full bg-soft-lavender px-3 py-1 font-bold text-deep-violet">
                    {{ $this->post->category }}
                </span>
            @endif
            @if ($this->post->published_at !== null)
                <time datetime="{{ $this->post->published_at->toDateString() }}">
                    {{ $this->post->published_at->translatedFormat('d M Y') }}
                </time>
            @endif
            @if ($this->post->author !== null)
                <span class="font-medium text-ink-slate/80">Oleh {{ $this->post->author->name }}</span>
            @endif
        </div>

        <h1 class="text-3xl font-extrabold leading-tight tracking-tight text-ink-slate sm:text-4xl">
            {{ $this->post->title }}
        </h1>

        @if (filled($this->post->excerpt))
            <p class="text-base leading-relaxed text-ink-slate/75 sm:text-lg">
                {{ $this->post->excerpt }}
            </p>
        @endif
    </header>

    @php($thumbUrl = app(\App\Services\PublicContentService::class)->resolvePublicImageUrl($this->post->thumbnail_path))
    @if ($thumbUrl !== null)
        <img src="{{ $thumbUrl }}" alt="{{ $this->post->title }}" style="--enter-i: 1" class="aqila-enter w-full rounded-2xl border border-muted-border object-cover shadow-xs" />
    @endif

    <div style="--enter-i: 2" class="aqila-enter space-y-4 rounded-2xl border border-muted-border bg-white p-6 text-ink-slate/90 shadow-xs sm:p-10 [&_a]:font-semibold [&_a]:text-deep-violet [&_a]:underline [&_a:hover]:text-aqila-purple [&_blockquote]:rounded-r-xl [&_blockquote]:border-l-4 [&_blockquote]:border-aqila-purple/50 [&_blockquote]:bg-soft-lavender/35 [&_blockquote]:px-4 [&_blockquote]:py-2 [&_blockquote]:italic [&_code]:rounded [&_code]:bg-soft-lavender/60 [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:text-deep-violet [&_h2]:mt-7 [&_h2]:text-xl [&_h2]:font-extrabold [&_h2]:text-ink-slate [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-ink-slate [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-6 [&_p]:leading-7 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-ink-slate [&_pre]:p-4 [&_pre]:text-white [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-6">
        {!! \App\Support\SafeHtmlRenderer::render($this->post->body) !!}
    </div>
</article>
