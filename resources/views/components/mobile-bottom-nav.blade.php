@props([
    'label' => 'Navigasi Utama',
    'primary' => [],
    'overflow' => [],
    'showLogout' => false,
])

@php
    $primaryItems = array_slice($primary, 0, 4);
    $hasOverflow = count($overflow) > 0 || (bool) $showLogout;
    $overflowActive = collect($overflow)->contains(fn (array $item): bool => (bool) ($item['active'] ?? false));
    $totalSlots = count($primaryItems) + ($hasOverflow ? 1 : 0);
    $gridColsClass = match ($totalSlots) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        4 => 'grid-cols-4',
        default => 'grid-cols-5',
    };
    $sheetId = 'mobile-nav-sheet-'.\Illuminate\Support\Str::slug($label);
@endphp

@once
    <style>
        .aqila-bottom-nav {
            left: 0;
            right: 0;
            bottom: 0;
            margin-left: auto;
            margin-right: auto;
            border-top: 1px solid rgba(107, 35, 128, 0.14);
            border-radius: 0;
            padding-bottom: env(safe-area-inset-bottom);
            box-shadow: 0 -2px 12px rgba(43, 19, 53, 0.06);
            transition:
                left 240ms ease,
                right 240ms ease,
                bottom 240ms ease,
                max-width 240ms ease,
                border-radius 240ms ease,
                border-color 240ms ease,
                box-shadow 240ms ease;
        }
        .aqila-bottom-nav.is-scrolled {
            left: 0.75rem;
            right: 0.75rem;
            bottom: calc(0.625rem + env(safe-area-inset-bottom));
            max-width: 32rem;
            border: 1px solid rgba(107, 35, 128, 0.22);
            border-radius: 1.375rem;
            padding-bottom: 0;
            box-shadow: 0 12px 30px rgba(43, 19, 53, 0.18);
        }
        @media (prefers-reduced-motion: reduce) {
            .aqila-bottom-nav {
                transition: none;
            }
        }
    </style>
@endonce

<div
    x-data="{ open: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 40"
    @scroll.window.passive="scrolled = window.scrollY > 40"
    x-on:keydown.escape.window="open = false"
    x-on:livewire:navigated.window="open = false; scrolled = window.scrollY > 40"
    class="lg:hidden"
>
    <nav
        data-mobile-bottom-nav
        aria-label="{{ __($label) }}"
        :class="scrolled ? 'is-scrolled' : ''"
        class="aqila-bottom-nav fixed z-40 bg-white"
    >
        <ul class="mx-auto grid max-w-lg {{ $gridColsClass }} items-stretch">
            @foreach ($primaryItems as $item)
                @php $isActive = (bool) ($item['active'] ?? false); @endphp
                <li class="min-w-0">
                    <a
                        href="{{ $item['href'] }}"
                        @if ($item['navigate'] ?? true) wire:navigate @endif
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
                            <x-portal.icon :name="$item['icon'] ?? 'home'" size="size-5" />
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
                            <x-portal.icon name="grid" size="size-5" />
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
            class="fixed inset-x-0 bottom-0 z-50 max-h-[75vh] overflow-y-auto rounded-t-3xl border-t border-muted-border bg-white px-4 pt-3 pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-xl"
        >
            <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-muted-border" aria-hidden="true"></div>

            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink-slate">{{ __('Menu lainnya') }}</h2>
                <button
                    type="button"
                    x-on:click="open = false"
                    aria-label="{{ __('Tutup menu') }}"
                    class="flex min-h-11 min-w-11 items-center justify-center rounded-full text-ink-slate/80 transition hover:bg-soft-lavender/60 hover:text-deep-violet"
                >
                    <x-portal.icon name="x" size="size-5" />
                </button>
            </div>

            <ul class="space-y-1">
                @foreach ($overflow as $item)
                    @php $isActive = (bool) ($item['active'] ?? false); @endphp
                    <li>
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['navigate'] ?? true) wire:navigate @endif
                            x-on:click="open = false"
                            @if ($isActive) aria-current="page" @endif
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition',
                                'bg-soft-lavender text-deep-violet' => $isActive,
                                'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! $isActive,
                            ])
                        >
                            <x-portal.icon :name="$item['icon'] ?? 'grid'" size="size-5" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($showLogout)
                <div class="mt-3 border-t border-muted-border pt-3">
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-bold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                        >
                            <x-portal.icon name="logout" size="size-5" />
                            <span>{{ __('Keluar') }}</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @endif
</div>