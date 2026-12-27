@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand :name="config('app.name', 'Aqila Persada')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-9 shrink-0 items-center justify-center">
            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="config('app.name', 'Aqila Persada')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-9 shrink-0 items-center justify-center">
            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
        </x-slot>
    </flux:brand>
@endif