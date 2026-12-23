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
        @php($metaDescription = $this->sitePage->meta_json['description'] ?? null)
        @if (is_string($metaDescription) && trim($metaDescription) !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
    @endpush

    <header class="space-y-2">
        <a href="{{ route('home') }}" class="inline-flex text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
            &larr; Kembali ke Beranda
        </a>
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">
            {{ $this->sitePage->title }}
        </h1>
    </header>

    <div class="space-y-4 rounded-xl border border-zinc-200 bg-white p-6 text-zinc-800 sm:p-8 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 [&_a]:text-amber-600 [&_a]:underline dark:[&_a]:text-amber-400 [&_blockquote]:border-l-4 [&_blockquote]:border-zinc-300 [&_blockquote]:pl-4 [&_blockquote]:italic dark:[&_blockquote]:border-zinc-700 [&_code]:rounded [&_code]:bg-zinc-100 [&_code]:px-1.5 [&_code]:py-0.5 dark:[&_code]:bg-zinc-800 [&_h2]:mt-6 [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-6 [&_p]:leading-7 [&_pre]:overflow-x-auto [&_pre]:rounded-lg [&_pre]:bg-zinc-100 [&_pre]:p-4 dark:[&_pre]:bg-zinc-950 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6">
        {!! \App\Support\SafeHtmlRenderer::render($this->sitePage->content) !!}
    </div>
</article>
