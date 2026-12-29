@php
    $navUser = auth()->user();
    $isAffiliateOnly = $navUser instanceof \App\Models\User && $navUser->isAffiliateOnly();

    $studentLinks = [
        ['label' => 'Ringkasan', 'short' => 'Ringkasan', 'route' => 'student.dashboard', 'icon' => 'home', 'primary' => true],
        ['label' => 'Jadwal & Sesi', 'short' => 'Jadwal', 'route' => 'student.sessions', 'icon' => 'calendar', 'primary' => true],
        ['label' => 'Lacak Mentor', 'short' => 'Lacak Mentor', 'route' => 'student.tracking', 'icon' => 'map-pin', 'primary' => false],
        ['label' => 'Tagihan', 'short' => 'Tagihan', 'route' => 'student.invoices', 'icon' => 'receipt', 'primary' => true],
        ['label' => 'Materi & Rapor', 'short' => 'Materi', 'route' => 'student.materials', 'icon' => 'book', 'primary' => true],
        ['label' => 'Keluhan', 'short' => 'Keluhan', 'route' => 'student.complaints', 'icon' => 'message-circle', 'primary' => false],
        ['label' => 'Afiliator', 'short' => 'Afiliator', 'route' => 'student.affiliate', 'icon' => 'users', 'primary' => false],
    ];

    $affiliateLinks = [
        ['label' => 'Portal Afiliator', 'short' => 'Afiliator', 'route' => 'student.affiliate', 'icon' => 'users', 'primary' => true],
        ['label' => 'Pengaturan Akun', 'short' => 'Profil', 'route' => 'profile.edit', 'icon' => 'settings', 'primary' => true],
        ['label' => 'Keamanan Akun', 'short' => 'Keamanan', 'route' => 'security.edit', 'icon' => 'shield', 'primary' => true],
        ['label' => 'Tampilan', 'short' => 'Tampilan', 'route' => 'appearance.edit', 'icon' => 'palette', 'primary' => true],
    ];

    $activeLinks = $isAffiliateOnly ? $affiliateLinks : $studentLinks;
    $navLabel = $isAffiliateOnly ? 'Menu Portal Afiliator' : 'Menu Dashboard Siswa';

    $buildNavItem = fn (array $link): array => [
        'label' => __($link['primary'] ? $link['short'] : $link['label']),
        'icon' => $link['icon'],
        'href' => route($link['route']),
        'active' => request()->routeIs($link['route']),
    ];

    $primaryLinks = collect($activeLinks)->where('primary', true)->map($buildNavItem)->values()->all();
    $overflowLinks = collect($activeLinks)->where('primary', false)->map($buildNavItem)->values()->all();
@endphp

<nav aria-label="{{ __($navLabel) }}" class="hidden rounded-2xl border border-muted-border bg-white p-1.5 shadow-xs lg:flex lg:flex-wrap lg:items-center lg:gap-1.5">
    @foreach ($activeLinks as $link)
        @php
            $active = request()->routeIs($link['route']);
        @endphp
        <a
            href="{{ route($link['route']) }}"
            wire:navigate
            @class([
                'inline-flex min-h-11 items-center gap-2 rounded-xl px-3.5 text-sm font-bold transition',
                'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => $active,
                'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! $active,
            ])
            @if ($active) aria-current="page" @endif
        >
            <x-portal.icon :name="$link['icon']" size="size-4" @class(['opacity-95' => $active, 'opacity-70' => ! $active]) />
            <span>{{ __($link['label']) }}</span>
        </a>
    @endforeach
</nav>

<x-mobile-bottom-nav
    :label="$navLabel"
    :primary="$primaryLinks"
    :overflow="$overflowLinks"
/>
