@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-persada-green/35 bg-light-mint/75 px-4 py-2.5 text-sm font-semibold text-[#2f6e1f]']) }}>
        {{ $status }}
    </div>
@endif
