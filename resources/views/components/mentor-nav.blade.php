@php
    $user = auth()->user();
    $canAccessMentorWork = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());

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

    <nav aria-label="{{ __('Menu Portal Mentor') }}" class="hidden rounded-2xl border border-muted-border bg-white p-2 shadow-xs lg:flex lg:flex-wrap lg:gap-2">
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
        label="Menu Portal Mentor"
        :primary="$primaryLinks"
        :overflow="$overflowLinks"
    />
@endif
