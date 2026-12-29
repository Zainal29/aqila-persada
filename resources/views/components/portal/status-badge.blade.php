@props([
    'domain' => null,
    'status' => null,
    'label' => null,
    'tone' => null,
    'dot' => true,
])

@php
    $resolvedLabel = $label ?? ($domain !== null ? \App\Support\StatusLabel::for($domain, $status) : '-');
    $resolvedTone = $tone ?? ($domain !== null ? \App\Support\StatusLabel::tone($domain, $status) : 'neutral');

    $badgeClasses = match ($resolvedTone) {
        'success' => 'border-persada-green/30 bg-light-mint text-persada-green-ink',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border-rose-200 bg-rose-50 text-rose-700',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        'violet' => 'border-aqila-purple/25 bg-soft-lavender text-deep-violet',
        default => 'border-muted-border bg-slate-100 text-ink-slate/80',
    };

    $dotClasses = match ($resolvedTone) {
        'success' => 'bg-persada-green',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-sky-500',
        'violet' => 'bg-deep-violet',
        default => 'bg-ink-slate/45',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap '.$badgeClasses]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotClasses }}" aria-hidden="true"></span>
    @endif
    {{ $resolvedLabel }}
</span>
