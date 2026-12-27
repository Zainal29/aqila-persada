@php
    $navUser = auth()->user();
    $isAffiliateOnly = $navUser instanceof \App\Models\User
        && $navUser->hasRole('afiliator')
        && ! $navUser->hasRole('siswa')
        && ! $navUser->studentOrders()->exists();

    $links = [
        ['label' => 'Ringkasan', 'route' => 'student.dashboard'],
        ['label' => 'Jadwal & Sesi', 'route' => 'student.sessions'],
        ['label' => 'Lacak Mentor', 'route' => 'student.tracking'],
        ['label' => 'Tagihan', 'route' => 'student.invoices'],
        ['label' => 'Materi & Rapor', 'route' => 'student.materials'],
        ['label' => 'Keluhan', 'route' => 'student.complaints'],
        ['label' => 'Afiliator', 'route' => 'student.affiliate'],
    ];
@endphp

@unless ($isAffiliateOnly)
<nav aria-label="{{ __('Menu Dashboard Siswa') }}" class="flex flex-wrap gap-2 rounded-2xl border border-muted-border bg-white p-2 shadow-xs">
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
@endunless
