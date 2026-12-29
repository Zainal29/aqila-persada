<x-filament-panels::page>
    <div
        class="space-y-6"
        x-data="{
            copyStatus: '',
            init() {
                window.addEventListener('diag-copy-json', (event) => {
                    const text = event.detail?.json ?? '';
                    if (!text) return;

                    const done = () => {
                        this.copyStatus = 'Ringkasan JSON tersalin ke clipboard.';
                        setTimeout(() => { this.copyStatus = ''; }, 3000);
                    };

                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done).catch(() => this.fallbackCopy(text, done));
                    } else {
                        this.fallbackCopy(text, done);
                    }
                });
            },
            fallbackCopy(text, cb) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    cb();
                } catch (e) {}
                document.body.removeChild(ta);
            }
        }"
    >
        @php
            $summary = $report['summary'] ?? ['ok' => 0, 'warning' => 0, 'error' => 0, 'total' => 0];
            $categories = $report['categories'] ?? [];
            $logs = $report['logs'] ?? [];
            $logMeta = $report['log_meta'] ?? ['exists' => false, 'size_bytes' => 0, 'truncated' => false];
            $checkedAt = $report['checked_at'] ?? '-';

            $badgeColor = static fn (string $status): string => match ($status) {
                'ok' => 'success',
                'warning' => 'warning',
                default => 'danger',
            };

            $badgeLabel = static fn (string $status): string => match ($status) {
                'ok' => 'OK',
                'warning' => 'Peringatan',
                default => 'Error',
            };

            $statusWeight = static fn (string $status): int => match ($status) {
                'error' => 0,
                'warning' => 1,
                default => 2,
            };
        @endphp

        <div
            x-show="copyStatus"
            x-cloak
            role="status"
            class="rounded-lg border border-success-300 bg-success-50 px-4 py-2.5 text-sm font-medium text-success-800 dark:border-success-700 dark:bg-success-950/50 dark:text-success-200"
            x-text="copyStatus"
        ></div>

        {{-- Ringkasan Status --}}
        <x-filament::section
            heading="Ringkasan Kesehatan Sistem"
            description="Terakhir diperiksa: {{ $checkedAt }}. Pemeriksaan bersifat read-only (kecuali 1 key cache sementara)."
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Status OK</div>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <span class="text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $summary['ok'] }}</span>
                        <x-filament::badge color="success">OK</x-filament::badge>
                    </div>
                </div>

                <div class="rounded-lg border border-warning-200 bg-warning-50/60 p-4 dark:border-warning-800 dark:bg-warning-950/30">
                    <div class="text-xs font-medium text-warning-800 dark:text-warning-300">Peringatan</div>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <span class="text-2xl font-bold tabular-nums text-warning-900 dark:text-warning-200">{{ $summary['warning'] }}</span>
                        <x-filament::badge color="warning">Perlu Tinjauan</x-filament::badge>
                    </div>
                </div>

                <div class="rounded-lg border {{ $summary['error'] > 0 ? 'border-danger-300 bg-danger-50/70 dark:border-danger-800 dark:bg-danger-950/40' : 'border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900' }} p-4">
                    <div class="text-xs font-medium {{ $summary['error'] > 0 ? 'text-danger-800 dark:text-danger-300' : 'text-gray-500 dark:text-gray-400' }}">Error</div>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <span class="text-2xl font-bold tabular-nums {{ $summary['error'] > 0 ? 'text-danger-900 dark:text-danger-200' : 'text-gray-950 dark:text-white' }}">{{ $summary['error'] }}</span>
                        <x-filament::badge :color="$summary['error'] > 0 ? 'danger' : 'gray'">
                            {{ $summary['error'] > 0 ? 'Perlu Perbaikan' : 'Aman' }}
                        </x-filament::badge>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Filter Tampilan</div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-filament::button
                            size="sm"
                            :color="$filter === 'all' ? 'primary' : 'gray'"
                            wire:click="setFilter('all')"
                        >
                            Semua ({{ $summary['total'] }})
                        </x-filament::button>
                        <x-filament::button
                            size="sm"
                            :color="$filter === 'issues' ? 'danger' : 'gray'"
                            wire:click="setFilter('issues')"
                        >
                            Masalah Saja ({{ $summary['warning'] + $summary['error'] }})
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Hasil Uji Koneksi Eksternal (Manual) --}}
        @if ($externalChecks !== [])
            <x-filament::section
                heading="Hasil Cek Koneksi Eksternal"
                description="Dijalankan manual pada {{ $externalCheckedAt }} dengan batas timeout 3 detik per endpoint."
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5">Endpoint</th>
                                <th class="px-3 py-2.5">Keterangan</th>
                                <th class="px-3 py-2.5">Saran Perbaikan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($externalChecks as $check)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 align-top">
                                        <x-filament::badge :color="$badgeColor($check['status'])">
                                            {{ $badgeLabel($check['status']) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-3 align-top font-medium text-gray-950 dark:text-white">
                                        {{ $check['label'] }}
                                    </td>
                                    <td class="px-3 py-3 align-top text-gray-700 dark:text-gray-300">
                                        {{ $check['detail'] }}
                                    </td>
                                    <td class="px-3 py-3 align-top text-xs text-gray-600 dark:text-gray-400">
                                        {{ $check['suggestion'] ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Daftar Pemeriksaan per Kategori --}}
        @foreach ($categories as $category)
            @php
                $rawItems = $category['items'] ?? [];
                usort($rawItems, static fn (array $a, array $b): int => $statusWeight($a['status']) <=> $statusWeight($b['status']));

                $displayItems = $filter === 'issues'
                    ? array_values(array_filter($rawItems, static fn (array $item): bool => $item['status'] !== 'ok'))
                    : $rawItems;

                $catErrors = count(array_filter($rawItems, static fn (array $i): bool => $i['status'] === 'error'));
                $catWarnings = count(array_filter($rawItems, static fn (array $i): bool => $i['status'] === 'warning'));
            @endphp

            @if ($filter === 'issues' && $displayItems === [])
                @continue
            @endif

            <x-filament::section
                :heading="$category['title']"
                :description="$category['description']"
            >
                <x-slot name="afterHeader">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($catErrors > 0)
                            <x-filament::badge color="danger">{{ $catErrors }} Error</x-filament::badge>
                        @endif
                        @if ($catWarnings > 0)
                            <x-filament::badge color="warning">{{ $catWarnings }} Peringatan</x-filament::badge>
                        @endif
                        @if ($catErrors === 0 && $catWarnings === 0)
                            <x-filament::badge color="success">Semua OK</x-filament::badge>
                        @endif
                    </div>
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="w-28 px-3 py-2.5">Status</th>
                                <th class="w-56 px-3 py-2.5">Pemeriksaan</th>
                                <th class="px-3 py-2.5">Detail</th>
                                <th class="w-72 px-3 py-2.5">Saran / Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($displayItems as $item)
                                <tr class="{{ $item['status'] === 'error' ? 'bg-danger-50/40 dark:bg-danger-950/20' : ($item['status'] === 'warning' ? 'bg-warning-50/30 dark:bg-warning-950/15' : '') }}">
                                    <td class="whitespace-nowrap px-3 py-3 align-top">
                                        <x-filament::badge :color="$badgeColor($item['status'])">
                                            {{ $badgeLabel($item['status']) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-3 align-top font-semibold text-gray-950 dark:text-white">
                                        {{ $item['label'] }}
                                    </td>
                                    <td class="px-3 py-3 align-top text-gray-700 dark:text-gray-300">
                                        <span class="tabular-nums">{{ $item['detail'] }}</span>
                                    </td>
                                    <td class="px-3 py-3 align-top text-xs text-gray-600 dark:text-gray-400">
                                        <div class="space-y-2">
                                            @if (filled($item['suggestion']))
                                                <p>{{ $item['suggestion'] }}</p>
                                            @else
                                                <span>-</span>
                                            @endif

                                            @if (filled($item['link_url']) && filled($item['link_label']))
                                                <div>
                                                    <x-filament::button
                                                        tag="a"
                                                        size="xs"
                                                        color="gray"
                                                        :href="$item['link_url']"
                                                    >
                                                        {{ $item['link_label'] }}
                                                    </x-filament::button>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach

        @if ($filter === 'issues' && $summary['warning'] === 0 && $summary['error'] === 0)
            <x-filament::section>
                <div class="py-6 text-center text-sm text-gray-600 dark:text-gray-300">
                    Tidak ada peringatan atau error yang ditemukan pada pemeriksaan ini.
                </div>
            </x-filament::section>
        @endif

        {{-- Log Error Terbaru --}}
        <x-filament::section
            heading="Log Error Terbaru (Maks 20 Entri)"
            description="Dibaca dari bagian ekor storage/logs/laravel.log (maksimal 512 KB terakhir)."
        >
            <x-slot name="afterHeader">
                @if ($logMeta['exists'])
                    <x-filament::badge :color="count($logs) > 0 ? 'danger' : 'success'">
                        {{ count($logs) }} Entri
                    </x-filament::badge>
                @else
                    <x-filament::badge color="gray">File Log Kosong</x-filament::badge>
                @endif
            </x-slot>

            @if (! $logMeta['exists'])
                <p class="text-sm text-gray-600 dark:text-gray-400">File storage/logs/laravel.log belum ditemukan.</p>
            @elseif ($logs === [])
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Tidak ada entri ERROR, CRITICAL, atau EMERGENCY pada {{ $logMeta['truncated'] ? '512 KB terakhir' : 'seluruh isi' }} log
                    ({{ number_format($logMeta['size_bytes'] / 1024, 1, ',', '.') }} KB).
                </p>
            @else
                <div class="space-y-2.5">
                    @foreach ($logs as $index => $entry)
                        <details class="group rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                            <summary class="flex cursor-pointer list-none flex-wrap items-start justify-between gap-2 px-4 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-filament::badge color="danger">{{ $entry['level'] }}</x-filament::badge>
                                        <span class="font-mono text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $entry['timestamp'] }}</span>
                                        @if (filled($entry['location']))
                                            <span class="font-mono text-xs text-gray-600 dark:text-gray-400">{{ $entry['location'] }}</span>
                                        @endif
                                    </div>
                                    <p class="truncate font-medium text-gray-900 dark:text-gray-100">{{ $entry['message'] }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-primary-600 dark:text-primary-400 group-open:hidden">Lihat detail</span>
                                <span class="hidden shrink-0 text-xs font-semibold text-gray-500 dark:text-gray-400 group-open:inline">Tutup</span>
                            </summary>
                            <div class="border-t border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-950">
                                <pre class="overflow-x-auto whitespace-pre-wrap break-words font-mono text-xs leading-relaxed text-gray-800 dark:text-gray-200">{{ $entry['raw'] }}</pre>
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
