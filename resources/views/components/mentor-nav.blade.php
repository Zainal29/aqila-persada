@php
    $user = auth()->user();
    $canAccessMentorWork = $user instanceof \App\Models\User && $user->canAccessMentorPortal();

    $links = [
        ['label' => 'Ringkasan', 'short' => 'Ringkasan', 'route' => 'mentor.dashboard', 'icon' => 'home', 'primary' => true],
        ['label' => 'Profil & Dokumen', 'short' => 'Profil', 'route' => 'mentor.profile', 'icon' => 'user', 'primary' => false],
        ['label' => 'Jadwal & Sesi', 'short' => 'Jadwal', 'route' => 'mentor.sessions', 'icon' => 'calendar', 'primary' => true],
        ['label' => 'Cabang & Kelas', 'short' => 'Cabang', 'route' => 'mentor.branch', 'icon' => 'building', 'primary' => false],
        ['label' => 'Rapor QR', 'short' => 'Rapor QR', 'route' => 'mentor.reports', 'icon' => 'qr-code', 'primary' => true],
        ['label' => 'Pencairan', 'short' => 'Pencairan', 'route' => 'mentor.payouts', 'icon' => 'wallet', 'primary' => true],
    ];
@endphp

@if ($canAccessMentorWork)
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

    <nav
        aria-label="{{ __('Menu Portal Mentor') }}"
        class="hidden rounded-2xl border border-muted-border bg-white p-2.5 shadow-xs lg:grid lg:grid-cols-3 lg:gap-2"
    >
        @foreach ($links as $link)
            @php
                $active = request()->routeIs($link['route']);
            @endphp
            <a
                href="{{ route($link['route']) }}"
                wire:navigate
                @class([
                    'group flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2',
                    'bg-deep-violet text-white shadow-xs' => $active,
                    'border border-muted-border bg-lavender-gray/60 text-ink-slate/85 hover:border-aqila-purple/30 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! $active,
                ])
                @if ($active) aria-current="page" @endif
            >
                <span @class([
                    'inline-flex size-8 shrink-0 items-center justify-center rounded-lg transition',
                    'bg-white/20 text-white' => $active,
                    'bg-soft-lavender text-deep-violet group-hover:bg-aqila-purple/15' => ! $active,
                ])>
                    <x-portal.icon :name="$link['icon']" size="size-4" />
                </span>
                <span class="min-w-0 flex-1 truncate">{{ __($link['label']) }}</span>
            </a>
        @endforeach
    </nav>

    <x-mobile-bottom-nav
        label="Menu Portal Mentor"
        :primary="$primaryLinks"
        :overflow="$overflowLinks"
    />
@endif