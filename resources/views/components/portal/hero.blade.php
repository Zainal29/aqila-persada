@props([
    'eyebrow' => 'Aqila Persada',
    'title',
    'description' => null,
    'roleLabel' => null,
    'initials' => null,
    'actions' => null,
])

@php
    $hasActions = $actions instanceof \Illuminate\View\ComponentSlot
        ? $actions->isNotEmpty()
        : filled($actions);
@endphp

<section {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-3xl border border-deep-ink/15 bg-deep-violet px-5 py-6 text-white shadow-sm sm:px-8 sm:py-7']) }}>
    <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-start gap-4">
            @if (filled($initials))
                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl border border-white/20 bg-aqila-purple text-base font-extrabold text-white sm:size-14 sm:text-lg">
                    {{ $initials }}
                </span>
            @endif

            <div class="min-w-0 max-w-2xl space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-light-mint">
                        {{ $eyebrow }}
                    </span>
                    @if (filled($roleLabel))
                        <span class="inline-flex items-center rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                            {{ $roleLabel }}
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ $title }}
                </h1>
                @if (filled($description))
                    <p class="max-w-prose text-sm leading-relaxed text-white/90">
                        {{ $description }}
                    </p>
                @endif
            </div>
        </div>

        @if ($hasActions)
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>
</section>