@php
    $publicLinks = [
        [
            'label' => 'Beranda',
            'desc' => 'Halaman utama situs',
            'url' => route('home'),
            'icon' => 'M3 9.75 10 4l7 5.75V16a1 1 0 0 1-1 1h-3.75v-4.25h-4.5V17H4a1 1 0 0 1-1-1V9.75Z',
        ],
        [
            'label' => 'Pesan Kelas',
            'desc' => 'Formulir pendaftaran siswa',
            'url' => route('booking.create'),
            'icon' => 'M4.5 5.5h11l-1 8.5h-9l-1-8.5Zm0 0L4 3.5H2.5m5 13a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm6.5 0a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z',
        ],
        [
            'label' => 'Cabang',
            'desc' => 'Daftar cabang & kelas',
            'url' => route('branches.index'),
            'icon' => 'M10 17s5.25-4.35 5.25-8.25a5.25 5.25 0 1 0-10.5 0C4.75 12.65 10 17 10 17Zm0-6.25a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
        ],
        [
            'label' => 'Blog & Artikel',
            'desc' => 'Berita & tulisan tayang',
            'url' => route('blog.index'),
            'icon' => 'M4.5 4.5h8.25L15.5 7.25V15.5a1 1 0 0 1-1 1h-10a1 1 0 0 1-1-1v-10a1 1 0 0 1 1-1Zm2.25 4.5h5.5m-5.5 3h5.5m-5.5 3h3.25',
        ],
        [
            'label' => 'FAQ',
            'desc' => 'Pertanyaan umum & bantuan',
            'url' => route('faq.index'),
            'icon' => 'M10 17a7 7 0 1 0 0-14 7 7 0 0 0 0 14Zm-1.9-9.15a2.1 2.1 0 0 1 3.95.95c0 1.4-2.05 1.7-2.05 3.1m0 2.35h.01',
        ],
    ];
@endphp

<div
    class="aq-topbar-shortcuts"
    x-data="{ open: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <a
        href="{{ route('home') }}"
        target="_blank"
        rel="noopener noreferrer"
        class="aq-shortcut-direct"
        title="Buka beranda situs publik"
    >
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4h5v5m0-5-7.5 7.5M14.5 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6.5a1 1 0 0 1 1-1h4" />
        </svg>
        <span class="aq-shortcut-label">Lihat Situs</span>
    </a>

    <div class="aq-shortcut-dropdown-wrap">
        <button
            type="button"
            class="aq-shortcut-trigger"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-haspopup="menu"
        >
            <span>Halaman Publik</span>
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" class="aq-chevron" :class="{ 'is-open': open }" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m5.5 7.5 4.5 4.5 4.5-4.5" />
            </svg>
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition.origin.top.right
            class="aq-shortcut-menu"
            role="menu"
        >
            <div class="aq-shortcut-menu-head">
                <span class="aq-shortcut-menu-dot"></span>
                <span>Pintasan Situs Publik</span>
            </div>

            @foreach ($publicLinks as $item)
                <a
                    href="{{ $item['url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="aq-shortcut-item"
                    role="menuitem"
                    @click="open = false"
                >
                    <span class="aq-shortcut-item-icon">
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                    </span>
                    <span class="aq-shortcut-item-copy">
                        <span class="aq-shortcut-item-title">{{ $item['label'] }}</span>
                        <span class="aq-shortcut-item-desc">{{ $item['desc'] }}</span>
                    </span>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" class="aq-shortcut-item-ext" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 4.5h4.5V9m0-4.5-6.5 6.5" />
                    </svg>
                </a>
            @endforeach
        </div>
    </div>
</div>