@props([
    'variant' => 'surface',
])

@php
    $classes = match ($variant) {
        'header' => 'inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition duration-200 hover:bg-white/20 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green focus-visible:ring-offset-2 focus-visible:ring-offset-deep-violet active:scale-95',
        default => 'inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-full border border-muted-border bg-white text-deep-violet shadow-sm transition duration-200 hover:border-aqila-purple/50 hover:bg-soft-lavender focus:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 active:scale-95',
    };
@endphp

<button
    type="button"
    x-data
    x-on:click="$flux.dark = ! $flux.dark"
    x-bind:aria-pressed="Boolean($flux.dark).toString()"
    x-bind:aria-label="$flux.dark ? '{{ __('Aktifkan mode terang') }}' : '{{ __('Aktifkan mode gelap') }}'"
    x-bind:title="$flux.dark ? '{{ __('Aktifkan mode terang') }}' : '{{ __('Aktifkan mode gelap') }}'"
    aria-label="{{ __('Ganti mode terang atau gelap') }}"
    title="{{ __('Ganti mode terang atau gelap') }}"
    {{ $attributes->merge(['class' => $classes]) }}
>
    <svg class="block size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
    </svg>

    <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
    </svg>
</button>
