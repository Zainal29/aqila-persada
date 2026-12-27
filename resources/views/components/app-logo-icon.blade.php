@props([
    'variant' => 'default',
])

@php
    $src = $variant === 'on-purple'
        ? asset('images/logo-aqila-white.png')
        : asset('images/logo-aqila-mark.png');
@endphp

<img
    src="{{ $src }}"
    alt="{{ config('app.name', 'Aqila Persada') }}"
    decoding="async"
    {{ $attributes->except(['fill', 'stroke'])->class(['object-contain']) }}
/>