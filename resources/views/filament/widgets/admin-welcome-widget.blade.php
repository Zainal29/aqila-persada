<x-filament-widgets::widget>
    <div class="aq-welcome">
        <div class="aq-welcome-inner">
            <div>
                <div class="aq-welcome-eyebrow">
                    <span class="aq-welcome-dot"></span>
                    <span>{{ $roleText }}</span>
                    <span>&bull;</span>
                    <span>{{ $dateLabel }}</span>
                </div>
                <h2 class="aq-welcome-title">{{ $greeting }}, {{ $userName }}</h2>
                <p class="aq-welcome-sub">
                    Pusat kendali operasional, konten website, dan pemantauan Aqila Persada.
                </p>
            </div>

            <div class="aq-welcome-actions">
                <span class="aq-welcome-label">Pintasan Halaman Publik</span>
                <div class="aq-welcome-pills">
                    @foreach ($publicLinks as $link)
                        <a
                            href="{{ $link['url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="aq-pill {{ $link['primary'] ? 'aq-pill-green' : 'aq-pill-glass' }}"
                        >
                            <span>{{ $link['label'] }}</span>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 4.5h4.5V9m0-4.5-6.5 6.5" />
                            </svg>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($adminLinks !== [])
            <div class="aq-welcome-divider">
                <span class="aq-welcome-label">Akses Cepat Panel</span>
                <div class="aq-welcome-quick">
                    @foreach ($adminLinks as $item)
                        <a href="{{ $item['url'] }}" class="aq-quick-link">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>