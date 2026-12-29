@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'accent' => null,
    'padding' => 'p-5 sm:p-6',
    'actions' => null,
])

@php
    $hasActions = $actions instanceof \Illuminate\View\ComponentSlot
        ? $actions->isNotEmpty()
        : filled($actions);
    $hasHeader = filled($title) || filled($description) || $hasActions;
    $accentClass = match ($accent) {
        'violet' => 'border-t-4 border-t-deep-violet',
        'purple' => 'border-t-4 border-t-aqila-purple',
        'green', 'success' => 'border-t-4 border-t-persada-green',
        'amber', 'warning' => 'border-t-4 border-t-amber-500',
        'rose', 'danger' => 'border-t-4 border-t-rose-500',
        default => '',
    };
@endphp

<section {{ $attributes->merge(['class' => trim('rounded-2xl border border-muted-border bg-white shadow-sm '.$accentClass.' '.$padding)]) }}>
    @if ($hasHeader)
        <div class="mb-4 flex flex-col gap-3 border-b border-muted-border/60 pb-3.5 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                @if (filled($icon))
                    <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-xl border border-aqila-purple/15 bg-soft-lavender text-deep-violet">
                        <x-portal.icon :name="$icon" size="size-5" />
                    </span>
                @endif
                <div class="min-w-0 space-y-0.5">
                    @if (filled($title))
                        <h2 class="text-base font-extrabold tracking-tight text-ink-slate sm:text-lg">{{ $title }}</h2>
                    @endif
                    @if (filled($description))
                        <p class="text-sm text-ink-slate/70">{{ $description }}</p>
                    @endif
                </div>
            </div>

            @if ($hasActions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>