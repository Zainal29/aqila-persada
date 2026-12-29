@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
    'navigate' => true,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-dashed border-muted-border bg-white px-6 py-10 text-center shadow-xs']) }}>
    <span class="mb-3 inline-flex size-12 items-center justify-center rounded-2xl border border-aqila-purple/15 bg-soft-lavender text-deep-violet">
        <x-portal.icon :name="$icon" size="size-6" />
    </span>
    <h3 class="text-sm font-extrabold text-ink-slate sm:text-base">{{ $title }}</h3>
    @if (filled($description))
        <p class="mt-1 max-w-md text-sm text-ink-slate/70">{{ $description }}</p>
    @endif

    @if (filled($actionLabel) && filled($actionHref))
        <a
            href="{{ $actionHref }}"
            @if ($navigate) wire:navigate @endif
            class="mt-4 inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
        >
            {{ $actionLabel }}
            <x-portal.icon name="arrow-right" size="size-4" />
        </a>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>