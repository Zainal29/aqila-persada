@php
    $navUser = auth()->user();
    $isAffiliateOnly = $navUser instanceof \App\Models\User
        && $navUser->hasRole('afiliator')
        && ! $navUser->hasRole('siswa')
        && ! $navUser->studentOrders()->exists();

    $links = [
        ['label' => 'Ringkasan', 'short' => 'Ringkasan', 'route' => 'student.dashboard', 'icon' => 'home', 'primary' => true],
        ['label' => 'Jadwal & Sesi', 'short' => 'Jadwal', 'route' => 'student.sessions', 'icon' => 'calendar', 'primary' => true],
        ['label' => 'Lacak Mentor', 'short' => 'Lacak Mentor', 'route' => 'student.tracking', 'icon' => 'map-pin', 'primary' => false],
        ['label' => 'Tagihan', 'short' => 'Tagihan', 'route' => 'student.invoices', 'icon' => 'receipt', 'primary' => true],
        ['label' => 'Materi & Rapor', 'short' => 'Materi', 'route' => 'student.materials', 'icon' => 'book', 'primary' => true],
        ['label' => 'Keluhan', 'short' => 'Keluhan', 'route' => 'student.complaints', 'icon' => 'message-circle', 'primary' => false],
        ['label' => 'Afiliator', 'short' => 'Afiliator', 'route' => 'student.affiliate', 'icon' => 'users', 'primary' => false],
    ];
@endphp

@unless ($isAffiliateOnly)
    @php
        $buildNavItem = fn (array $link): array => [
            'label' => __($link['primary'] ? $link['short'] : $link['label']),
            'icon' => $link['icon'],
            'href' => route($link['route']),
            'active' => request()->routeIs($link['route']),
        ];

        $primaryLinks = collect($links)->where('primary', true)->map($buildNavItem)->values()->all();
        $overflowLinks = collect($links)->where('primary', false)->map($buildNavItem)->values()->all();
    @endphp

    <nav aria-label="{{ __('Menu Dashboard Siswa') }}" class="hidden rounded-2xl border border-muted-border bg-white p-2 shadow-xs lg:flex lg:flex-wrap lg:gap-2">
        @foreach ($links as $link)
            @php
                $active = request()->routeIs($link['route']);
            @endphp
            <a
                href="{{ route($link['route']) }}"
                wire:navigate
                @class([
                    'inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => $active,
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! $active,
                ])
                @if ($active) aria-current="page" @endif
            >
                {{ __($link['label']) }}
            </a>
        @endforeach
    </nav>

    <x-mobile-bottom-nav
        label="Menu Dashboard Siswa"
        :primary="$primaryLinks"
        :overflow="$overflowLinks"
    />
@endunless
