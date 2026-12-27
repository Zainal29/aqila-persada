@props([
    'label' => 'Navigasi Utama',
    'primary' => [],
    'overflow' => [],
])

@php
    $primaryItems = array_slice($primary, 0, 4);
    $hasOverflow = count($overflow) > 0;
    $overflowActive = collect($overflow)->contains(fn (array $item): bool => (bool) ($item['active'] ?? false));
    $totalSlots = count($primaryItems) + ($hasOverflow ? 1 : 0);
    $gridColsClass = match ($totalSlots) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        4 => 'grid-cols-4',
        default => 'grid-cols-5',
    };
    $sheetId = 'mobile-nav-sheet-' . \Illuminate\Support\Str::slug($label);
@endphp

<div
    x-data="{ open: false }"
    x-on:keydown.escape.window="open = false"
    x-on:livewire:navigated.window="open = false"
    class="lg:hidden"
>
    <nav
        data-mobile-bottom-nav
        aria-label="{{ __($label) }}"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-muted-border bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur"
    >
        <ul class="mx-auto grid max-w-lg {{ $gridColsClass }} items-stretch">
            @foreach ($primaryItems as $item)
                @php $isActive = (bool) ($item['active'] ?? false); @endphp
                <li class="min-w-0">
                    <a
                        href="{{ $item['href'] }}"
                        wire:navigate
                        @if ($isActive) aria-current="page" @endif
                        @class([
                            'flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-[11px] font-bold transition',
                            'text-deep-violet' => $isActive,
                            'text-ink-slate/80 hover:text-deep-violet' => ! $isActive,
                        ])
                    >
                        <span @class([
                            'flex h-7 w-12 items-center justify-center rounded-full transition',
                            'bg-soft-lavender' => $isActive,
                        ])>
                            @switch($item['icon'] ?? 'home')
                                @case('home')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 10.5 12 3l9 7.5" />
                                        <path d="M5 9.5V20a1 1 0 0 0 1 1h4.5v-5.5h3V21H18a1 1 0 0 0 1-1V9.5" />
                                    </svg>
                                    @break
                                @case('calendar')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="17" rx="2" />
                                        <path d="M8 2v4M16 2v4M3 10h18" />
                                    </svg>
                                    @break
                                @case('receipt')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2Z" />
                                        <path d="M9 8h6M9 12h6M9 16h4" />
                                    </svg>
                                    @break
                                @case('book')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22Z" />
                                        <path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20" />
                                    </svg>
                                    @break
                                @case('qr-code')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="3" width="7" height="7" rx="1" />
                                        <rect x="14" y="3" width="7" height="7" rx="1" />
                                        <rect x="3" y="14" width="7" height="7" rx="1" />
                                        <path d="M14 14h3v3h-3zM18 18h3v3h-3zM18 14h3M14 20h3" />
                                    </svg>
                                    @break
                                @case('wallet')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 7a2 2 0 0 1 2-2h13v3" />
                                        <path d="M3 7v11a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1H5a2 2 0 0 1-2-2Z" />
                                        <circle cx="16.5" cy="13.5" r="1" />
                                    </svg>
                                    @break
                                @default
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <circle cx="12" cy="12" r="8" />
                                    </svg>
                            @endswitch
                        </span>
                        <span class="max-w-full truncate">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach

            @if ($hasOverflow)
                <li class="min-w-0">
                    <button
                        type="button"
                        x-on:click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-controls="{{ $sheetId }}"
                        aria-haspopup="dialog"
                        @class([
                            'flex min-h-14 w-full flex-col items-center justify-center gap-1 px-1 py-2 text-[11px] font-bold transition',
                            'text-deep-violet' => $overflowActive,
                            'text-ink-slate/80 hover:text-deep-violet' => ! $overflowActive,
                        ])
                    >
                        <span @class([
                            'flex h-7 w-12 items-center justify-center rounded-full transition',
                            'bg-soft-lavender' => $overflowActive,
                        ])>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="4" width="6" height="6" rx="1" />
                                <rect x="14" y="4" width="6" height="6" rx="1" />
                                <rect x="4" y="14" width="6" height="6" rx="1" />
                                <rect x="14" y="14" width="6" height="6" rx="1" />
                            </svg>
                        </span>
                        <span class="max-w-full truncate">{{ __('Lainnya') }}</span>
                    </button>
                </li>
            @endif
        </ul>
    </nav>

    @if ($hasOverflow)
        <div
            x-cloak
            x-show="open"
            x-transition.opacity
            x-on:click="open = false"
            class="fixed inset-0 z-50 bg-ink-slate/40"
            aria-hidden="true"
        ></div>

        <div
            x-cloak
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            id="{{ $sheetId }}"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Menu lainnya') }}"
            class="fixed inset-x-0 bottom-0 z-50 rounded-t-2xl border-t border-muted-border bg-white px-4 pt-4 pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-xl"
        >
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink-slate">{{ __('Menu lainnya') }}</h2>
                <button
                    type="button"
                    x-on:click="open = false"
                    aria-label="{{ __('Tutup menu') }}"
                    class="flex min-h-11 min-w-11 items-center justify-center rounded-full text-ink-slate/80 transition hover:bg-soft-lavender/60 hover:text-deep-violet"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <ul class="space-y-1">
                @foreach ($overflow as $item)
                    @php $isActive = (bool) ($item['active'] ?? false); @endphp
                    <li>
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            x-on:click="open = false"
                            @if ($isActive) aria-current="page" @endif
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition',
                                'bg-soft-lavender text-deep-violet' => $isActive,
                                'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! $isActive,
                            ])
                        >
                            @switch($item['icon'] ?? 'default')
                                @case('map-pin')
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 5-8 11-8 11s-8-6-8-11a8 8 0 0 1 16 0Z" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                    @break
                                @case('message-circle')
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 20l1-5.5A8.5 8.5 0 1 1 21 11.5Z" />
                                    </svg>
                                    @break
                                @case('users')
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="9" cy="8" r="3.5" />
                                        <path d="M2.5 20a6.5 6.5 0 0 1 13 0" />
                                        <path d="M16 11.5a3 3 0 1 0-1-5.8M21.5 20a5.5 5.5 0 0 0-4.2-5.3" />
                                    </svg>
                                    @break
                                @case('user')
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="8" r="4" />
                                        <path d="M4 21a8 8 0 0 1 16 0" />
                                    </svg>
                                    @break
                                @case('building')
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="4" y="3" width="16" height="18" rx="1" />
                                        <path d="M9 8h1M14 8h1M9 12h1M14 12h1M10 21v-4h4v4" />
                                    </svg>
                                    @break
                                @default
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <circle cx="12" cy="12" r="8" />
                                    </svg>
                            @endswitch
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
