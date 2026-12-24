<img
    src="{{ asset('images/logo-aqila.png') }}"
    alt="{{ config('app.name', 'Aqila Persada') }}"
    decoding="async"
    {{ $attributes->except(['fill', 'stroke'])->class(['object-contain']) }}
/>