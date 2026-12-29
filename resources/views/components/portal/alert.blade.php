@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $styles = match ($variant) {
        'success' => [
            'box' => 'border-persada-green/35 bg-light-mint/65 text-persada-green-ink',
            'icon' => 'check-circle',
        ],
        'warning' => [
            'box' => 'border-amber-200 bg-amber-50 text-amber-900',
            'icon' => 'alert-triangle',
        ],
        'danger' => [
            'box' => 'border-rose-200 bg-rose-50 text-rose-800',
            'icon' => 'alert-circle',
        ],
        'violet' => [
            'box' => 'border-aqila-purple/25 bg-soft-lavender/70 text-deep-violet',
            'icon' => 'info',
        ],
        default => [
            'box' => 'border-sky-200 bg-sky-50 text-sky-900',
            'icon' => 'info',
        ],
    };

    $role = in_array($variant, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div
    @if ($dismissible) x-data="{ open: true }" x-show="open" x-transition.opacity @endif
    role="{{ $role }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm '.$styles['box']]) }}
>
    <x-portal.icon :name="$styles['icon']" size="size-5" class="mt-0.5" />
    <div class="min-w-0 flex-1 space-y-0.5">
        @if (filled($title))
            <p class="font-bold">{{ $title }}</p>
        @endif
        <div class="leading-relaxed">
            {{ $slot }}
        </div>
    </div>
    @if ($dismissible)
        <button
            type="button"
            x-on:click="open = false"
            aria-label="Tutup pemberitahuan"
            class="inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-lg opacity-70 transition hover:bg-black/5 hover:opacity-100"
        >
            <x-portal.icon name="x" size="size-4" />
        </button>
    @endif
</div>
