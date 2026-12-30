@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'violet',
    'href' => null,
])

@php
    $iconClasses = match ($tone) {
        'success' => 'border border-persada-green/25 bg-light-mint text-persada-green-ink',
        'warning' => 'border border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border border-rose-200 bg-rose-50 text-rose-700',
        'info' => 'border border-sky-200 bg-sky-50 text-sky-800',
        default => 'border border-aqila-purple/15 bg-soft-lavender text-deep-violet',
    };
    $topBorderClass = match ($tone) {
        'success' => 'border-t-persada-green',
        'warning' => 'border-t-amber-500',
        'danger' => 'border-t-rose-500',
        'info' => 'border-t-sky-500',
        default => 'border-t-deep-violet',
    };
    $baseClasses = 'group flex flex-col justify-between gap-3 rounded-2xl border border-muted-border border-t-[3px] '.$topBorderClass.' bg-white p-4 shadow-sm sm:p-5';
@endphp

@if (filled($href))
    <a
        href="{{ $href }}"
        wire:navigate
        {{ $attributes->merge(['class' => $baseClasses.' transition duration-200 motion-safe:hover:-translate-y-0.5 hover:border-aqila-purple/40 hover:shadow-md']) }}
    >
        <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-bold uppercase tracking-wide text-ink-slate/65">{{ $label }}</p>
            @if (filled($icon))
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl {{ $iconClasses }}">
                    <x-portal.icon :name="$icon" size="size-5" />
                </span>
            @endif
        </div>
        <div class="space-y-1">
            <p class="text-2xl font-extrabold tracking-tight text-ink-slate tabular-nums">{{ $value }}</p>
            @if (filled($hint))
                <p class="text-xs font-medium text-ink-slate/70 group-hover:text-deep-violet">{{ $hint }}</p>
            @endif
        </div>
    </a>
@else
    <div {{ $attributes->merge(['class' => $baseClasses]) }}>
        <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-bold uppercase tracking-wide text-ink-slate/65">{{ $label }}</p>
            @if (filled($icon))
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl {{ $iconClasses }}">
                    <x-portal.icon :name="$icon" size="size-5" />
                </span>
            @endif
        </div>
        <div class="space-y-1">
            <p class="text-2xl font-extrabold tracking-tight text-ink-slate tabular-nums">{{ $value }}</p>
            @if (filled($hint))
                <p class="text-xs font-medium text-ink-slate/70">{{ $hint }}</p>
            @endif
        </div>
    </div>
@endif