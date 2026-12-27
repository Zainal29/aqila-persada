{{-- Solar Icons bold-duotone: chat-round-dots --}}

@props([
    'variant' => 'outline',
])

@php
    $classes = Flux::classes('shrink-0')->add(
        match ($variant) {
            'outline' => '[:where(&)]:size-6',
            'solid' => '[:where(&)]:size-6',
            'mini' => '[:where(&)]:size-5',
            'micro' => '[:where(&)]:size-4',
            default => '[:where(&)]:size-6',
        },
    );

    $bag = $attributes->class((string) $classes)->merge([
        'aria-hidden' => 'true',
        'data-flux-icon' => '',
        'data-slot' => 'icon',
    ]);

    $svgClass = (string) ($bag->get('class') ?? '');
    $svgAttrs = [];

    foreach ($bag->except('class')->getAttributes() as $key => $value) {
        if ($value !== null && $value !== false) {
            $svgAttrs[$key] = $value === true ? $key : (string) $value;
        }
    }
@endphp

{!! svg('solar-bold-duotone-chat-round-dots', $svgClass, $svgAttrs)->toHtml() !!}