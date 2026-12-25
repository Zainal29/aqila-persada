<?php

use App\Models\SitePage;
use App\Services\PublicContentService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Halaman Informasi')] #[Layout('layouts::public')] class extends Component
{
    public int $pageId;

    public string $slug;

    public function mount(string $slug): void
    {
        $sitePage = app(PublicContentService::class)->findPublishedPageBySlug($slug);

        abort_if(! $sitePage instanceof SitePage, 404);

        $this->pageId = $sitePage->id;
        $this->slug = $sitePage->slug;
    }

    #[Computed]
    public function sitePage(): SitePage
    {
        return SitePage::query()
            ->published()
            ->findOrFail($this->pageId);
    }
};
?>

<article class="mx-auto max-w-3xl space-y-6">
    @section('title', $this->sitePage->title)

    @push('meta')
        @php
            $rawMetaDescription = $this->sitePage->meta_json['description'] ?? null;
            $pageMetaDescription = is_string($rawMetaDescription) && trim($rawMetaDescription) !== ''
                ? trim($rawMetaDescription)
                : \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $this->sitePage->content), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''), 155);
            $pageCanonicalUrl = route('page.show', $this->sitePage->slug);
            $pageOgTitle = $this->sitePage->title.' - Bimbel Aqila Persada';
            $pageBreadcrumb = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->sitePage->title, 'item' => $pageCanonicalUrl],
                ],
            ];
            $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        @endphp
        @if ($pageMetaDescription !== '')
            <meta name="description" content="{{ $pageMetaDescription }}">
            <meta property="og:description" content="{{ $pageMetaDescription }}">
        @endif
        <link rel="canonical" href="{{ $pageCanonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $pageOgTitle }}">
        <meta property="og:url" content="{{ $pageCanonicalUrl }}">
        <script type="application/ld+json">{!! json_encode($pageBreadcrumb, $jsonFlags) !!}</script>
    @endpush

    <a href="{{ route('home') }}" class="group inline-flex items-center gap-1.5 rounded-full border border-muted-border bg-white px-4 py-1.5 text-sm font-bold text-deep-violet shadow-xs transition duration-200 hover:border-aqila-purple/40 hover:bg-soft-lavender/40 active:scale-[0.98]" wire:navigate>
        <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:-translate-x-0.5 motion-reduce:transform-none">&larr;</span>
        <span>Kembali ke Beranda</span>
    </a>

    <header class="aqila-enter rounded-2xl border border-muted-border bg-white p-6 shadow-xs sm:p-8">
        <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-xs font-bold uppercase tracking-wider text-deep-violet">
            Informasi Resmi
        </span>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-ink-slate sm:text-4xl">
            {{ $this->sitePage->title }}
        </h1>
    </header>

    <div style="--enter-i: 1" class="aqila-enter space-y-4 rounded-2xl border border-muted-border bg-white p-6 text-ink-slate/90 shadow-xs sm:p-10 [&_a]:font-semibold [&_a]:text-deep-violet [&_a]:underline [&_a:hover]:text-aqila-purple [&_blockquote]:rounded-r-xl [&_blockquote]:border-l-4 [&_blockquote]:border-aqila-purple/50 [&_blockquote]:bg-soft-lavender/35 [&_blockquote]:px-4 [&_blockquote]:py-2 [&_blockquote]:italic [&_code]:rounded [&_code]:bg-soft-lavender/60 [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:text-deep-violet [&_h2]:mt-7 [&_h2]:text-xl [&_h2]:font-extrabold [&_h2]:text-ink-slate [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-ink-slate [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-6 [&_p]:leading-7 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-ink-slate [&_pre]:p-4 [&_pre]:text-white [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-6">
        {!! \App\Support\SafeHtmlRenderer::render($this->sitePage->content) !!}
    </div>
</article>
