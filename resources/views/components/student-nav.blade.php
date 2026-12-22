@php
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

<nav aria-label="{{ __('Menu Dashboard Siswa') }}" class="flex flex-wrap gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-800">
    @foreach ($links as $link)
        @php($active = request()->routeIs($link['route']))
        <a
            href="{{ route($link['route']) }}"
            wire:navigate
            @class([
                'inline-flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium transition',
                'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => $active,
                'border border-zinc-200 bg-white text-zinc-700 hover:border-zinc-400 hover:text-zinc-900 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:border-zinc-600 dark:hover:text-white' => ! $active,
            ])
            @if ($active) aria-current="page" @endif
        >
            {{ __($link['label']) }}
        </a>
    @endforeach
</nav>
