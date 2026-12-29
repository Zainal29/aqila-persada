<?php

namespace App\Services;

use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\ClassSessions\ClassSessionResource;
use App\Filament\Resources\MentorProfiles\MentorProfileResource;
use App\Filament\Resources\NotificationTemplates\NotificationTemplateResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\StudentReports\StudentReportResource;
use App\Models\Setting;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class SystemDiagnosticService
{
    public const STATUS_OK = 'ok';

    public const STATUS_WARNING = 'warning';

    public const STATUS_ERROR = 'error';

    private const MAX_LOG_TAIL_BYTES = 524288; // 512 KB

    private const MAX_LOG_ENTRIES = 20;

    /**
     * @return array{
     *     checked_at: string,
     *     summary: array{ok: int, warning: int, error: int, total: int},
     *     categories: list<array{
     *         key: string,
     *         title: string,
     *         description: string,
     *         items: list<array{
     *             key: string,
     *             label: string,
     *             status: 'ok'|'warning'|'error',
     *             detail: string,
     *             suggestion: string|null,
     *             link_label: string|null,
     *             link_url: string|null
     *         }>
     *     }>,
     *     logs: list<array{
     *         timestamp: string,
     *         level: string,
     *         message: string,
     *         location: string|null,
     *         raw: string
     *     }>,
     *     log_meta: array{exists: bool, size_bytes: int, truncated: bool}
     * }
     */
    public function run(): array
    {
        $categories = [
            [
                'key' => 'environment',
                'title' => 'Lingkungan & Runtime',
                'description' => 'Versi stack, mode debug, batas resource PHP, ekstensi wajib, dan status cache framework.',
                'items' => $this->checkEnvironmentAndRuntime(),
            ],
            [
                'key' => 'database_cache_queue',
                'title' => 'Database, Cache & Queue',
                'description' => 'Konektivitas database, migrasi tertunda, uji tulis-baca-hapus cache, serta antrean job.',
                'items' => $this->checkDatabaseCacheAndQueue(),
            ],
            [
                'key' => 'storage_assets',
                'title' => 'Storage & Build Aset',
                'description' => 'Izin tulis direktori storage, symlink publik, manifest build Vite, dan file CSS/JS.',
                'items' => $this->checkStorageAndAssets(),
            ],
            [
                'key' => 'routes_integrations',
                'title' => 'Rute & Integrasi Sistem',
                'description' => 'Keberadaan rute utama dan kesiapan konfigurasi mail, WhatsApp, Xendit, Google OAuth, dan peta.',
                'items' => $this->checkRoutesAndIntegrations(),
            ],
            [
                'key' => 'data_integrity',
                'title' => 'Integritas Data Relasi',
                'description' => 'Pemeriksaan read-only untuk relasi putus, koordinat kosong, QR hilang, atau template tidak lengkap.',
                'items' => $this->checkDataIntegrity(),
            ],
        ];

        $ok = 0;
        $warning = 0;
        $error = 0;

        foreach ($categories as $category) {
            foreach ($category['items'] as $item) {
                if ($item['status'] === self::STATUS_OK) {
                    $ok++;
                } elseif ($item['status'] === self::STATUS_WARNING) {
                    $warning++;
                } else {
                    $error++;
                }
            }
        }

        $logData = $this->readRecentErrorLogs();

        return [
            'checked_at' => now()->translatedFormat('d M Y, H:i:s').' '.config('app.timezone', 'UTC'),
            'summary' => [
                'ok' => $ok,
                'warning' => $warning,
                'error' => $error,
                'total' => $ok + $warning + $error,
            ],
            'categories' => $categories,
            'logs' => $logData['entries'],
            'log_meta' => [
                'exists' => $logData['exists'],
                'size_bytes' => $logData['size_bytes'],
                'truncated' => $logData['truncated'],
            ],
        ];
    }

    /**
     * Manual external endpoint reachability checks (timeout <= 3s).
     * Never called automatically when opening the diagnostics page.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     status: 'ok'|'warning'|'error',
     *     detail: string,
     *     suggestion: string|null,
     *     link_label: string|null,
     *     link_url: string|null
     * }>
     */
    public function checkExternalEndpoints(): array
    {
        $targets = [
            [
                'key' => 'ext_openfreemap',
                'label' => 'Peta Jalan (OpenFreeMap)',
                'url' => 'https://tiles.openfreemap.org/styles/liberty',
                'accept_4xx' => false,
            ],
            [
                'key' => 'ext_esri',
                'label' => 'Peta Satelit (Esri World Imagery)',
                'url' => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer?f=json',
                'accept_4xx' => false,
            ],
        ];

        $xenditBase = trim((string) config('services.xendit.base_url', ''));
        if ($xenditBase !== '' && filter_var($xenditBase, FILTER_VALIDATE_URL) !== false) {
            $targets[] = [
                'key' => 'ext_xendit',
                'label' => 'Host API Xendit',
                'url' => rtrim($xenditBase, '/'),
                'accept_4xx' => true,
            ];
        }

        if (filled(config('services.google.client_id'))) {
            $targets[] = [
                'key' => 'ext_google_oauth',
                'label' => 'Google OAuth Discovery',
                'url' => 'https://accounts.google.com/.well-known/openid-configuration',
                'accept_4xx' => false,
            ];
        }

        $items = [];

        foreach ($targets as $target) {
            $start = hrtime(true);

            try {
                $response = Http::timeout(3)
                    ->connectTimeout(2)
                    ->withHeaders(['Accept' => 'application/json,*/*'])
                    ->get($target['url']);

                $ms = (int) round((hrtime(true) - $start) / 1_000_000);
                $code = $response->status();

                if ($response->successful() || ($target['accept_4xx'] && $code >= 400 && $code < 500)) {
                    $items[] = $this->item(
                        $target['key'],
                        $target['label'],
                        self::STATUS_OK,
                        "Terjangkau (HTTP {$code}, {$ms} ms).",
                    );
                } else {
                    $items[] = $this->item(
                        $target['key'],
                        $target['label'],
                        self::STATUS_WARNING,
                        "Merespons HTTP {$code} ({$ms} ms).",
                        'Periksa status layanan eksternal atau konfigurasi proxy/firewall server.',
                    );
                }
            } catch (Throwable $exception) {
                $ms = (int) round((hrtime(true) - $start) / 1_000_000);
                $items[] = $this->item(
                    $target['key'],
                    $target['label'],
                    self::STATUS_ERROR,
                    'Gagal terhubung ('.$ms.' ms): '.Str::limit($exception->getMessage(), 140),
                    'Pastikan koneksi keluar HTTPS server aktif dan sertifikat CA (curl.cainfo) valid.',
                );
            }
        }

        return $items;
    }

    /**
     * Build a safe JSON summary with no secrets for copy-to-clipboard debugging.
     *
     * @param  array<string, mixed>  $report
     * @param  list<array<string, mixed>>  $externalChecks
     */
    public function buildJsonSummary(array $report, array $externalChecks = []): string
    {
        $payload = [
            'app' => config('app.name', 'Aqila Persada'),
            'checked_at' => $report['checked_at'] ?? now()->toIso8601String(),
            'summary' => $report['summary'] ?? [],
            'categories' => $report['categories'] ?? [],
            'external_checks' => $externalChecks,
            'log_meta' => $report['log_meta'] ?? [],
            'recent_error_count' => is_array($report['logs'] ?? null) ? count($report['logs']) : 0,
            'recent_errors' => array_map(
                static fn (array $entry): array => [
                    'timestamp' => $entry['timestamp'] ?? '',
                    'level' => $entry['level'] ?? '',
                    'message' => Str::limit((string) ($entry['message'] ?? ''), 240),
                    'location' => $entry['location'] ?? null,
                ],
                is_array($report['logs'] ?? null) ? $report['logs'] : [],
            ),
        ];

        return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return list<array{key: string, label: string, status: 'ok'|'warning'|'error', detail: string, suggestion: string|null, link_label: string|null, link_url: string|null}>
     */
    private function checkEnvironmentAndRuntime(): array
    {
        $items = [];

        $livewireVersion = $this->packageVersion('livewire/livewire');
        $filamentVersion = $this->packageVersion('filament/filament');

        $items[] = $this->item(
            'env_versions',
            'Versi Stack',
            version_compare(PHP_VERSION, '8.3.0', '>=') ? self::STATUS_OK : self::STATUS_WARNING,
            sprintf(
                'PHP %s · Laravel %s · Livewire %s · Filament %s',
                PHP_VERSION,
                app()->version(),
                $livewireVersion,
                $filamentVersion,
            ),
            version_compare(PHP_VERSION, '8.3.0', '>=') ? null : 'Disarankan PHP 8.3 atau lebih baru sesuai composer.json.',
        );

        $appEnv = (string) config('app.env', 'unknown');
        $appDebug = (bool) config('app.debug', false);
        $isNonLocal = ! in_array(strtolower($appEnv), ['local', 'testing'], true);

        $items[] = $this->item(
            'env_app_env',
            'APP_ENV & APP_DEBUG',
            ($isNonLocal && $appDebug) ? self::STATUS_WARNING : self::STATUS_OK,
            "APP_ENV={$appEnv} · APP_DEBUG=".($appDebug ? 'true' : 'false'),
            ($isNonLocal && $appDebug) ? 'Nonaktifkan APP_DEBUG=false di lingkungan non-local agar detail error tidak bocor ke publik.' : null,
        );

        $appUrl = trim((string) config('app.url', ''));
        $validUrl = $appUrl !== '' && filter_var($appUrl, FILTER_VALIDATE_URL) !== false;
        $urlStatus = self::STATUS_OK;
        $urlSuggestion = null;
        if (! $validUrl) {
            $urlStatus = self::STATUS_ERROR;
            $urlSuggestion = 'Isi APP_URL dengan URL valid di file .env (mis. https://domain-anda.id).';
        } elseif ($isNonLocal && ! str_starts_with(strtolower($appUrl), 'https://')) {
            $urlStatus = self::STATUS_WARNING;
            $urlSuggestion = 'Gunakan skema https:// pada APP_URL untuk lingkungan produksi.';
        }

        $items[] = $this->item('env_app_url', 'APP_URL', $urlStatus, $appUrl !== '' ? $appUrl : '(kosong)', $urlSuggestion);

        $appKeyFilled = trim((string) config('app.key', '')) !== '';
        $items[] = $this->item(
            'env_app_key',
            'APP_KEY',
            $appKeyFilled ? self::STATUS_OK : self::STATUS_ERROR,
            $appKeyFilled ? 'Terisi (nilai disembunyikan).' : 'Kosong.',
            $appKeyFilled ? null : 'Jalankan php artisan key:generate.',
        );

        $maxExec = (string) ini_get('max_execution_time');
        $memoryLimit = (string) ini_get('memory_limit');
        $uploadMax = (string) ini_get('upload_max_filesize');
        $postMax = (string) ini_get('post_max_size');

        $items[] = $this->item(
            'env_php_limits',
            'Batas Resource PHP',
            self::STATUS_OK,
            "max_execution_time={$maxExec}s · memory_limit={$memoryLimit} · upload_max_filesize={$uploadMax} · post_max_size={$postMax}",
        );

        $requiredExtensions = ['pdo', 'mbstring', 'openssl', 'curl', 'fileinfo', 'zip', 'intl'];
        $missing = [];
        foreach ($requiredExtensions as $ext) {
            if (! extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }
        $hasImageExt = extension_loaded('gd') || extension_loaded('imagick');
        if (! $hasImageExt) {
            $missing[] = 'gd/imagick';
        }

        $items[] = $this->item(
            'env_extensions',
            'Ekstensi PHP Wajib',
            $missing === [] ? self::STATUS_OK : self::STATUS_ERROR,
            $missing === []
                ? 'Seluruh ekstensi wajib aktif (pdo, mbstring, openssl, curl, fileinfo, gd/imagick, zip, intl).'
                : 'Ekstensi belum aktif: '.implode(', ', $missing),
            $missing === [] ? null : 'Aktifkan ekstensi yang hilang pada php.ini lalu restart PHP/server.',
        );

        $configCached = app()->configurationIsCached();
        $routesCached = app()->routesAreCached();
        $compiledViewsPath = (string) config('view.compiled', storage_path('framework/views'));
        $compiledFiles = is_dir($compiledViewsPath) ? glob($compiledViewsPath.'/*.php') : false;
        $compiledCount = is_array($compiledFiles) ? count($compiledFiles) : 0;

        $cacheDetail = sprintf(
            'Config cache: %s · Route cache: %s · View terkompilasi: %d file',
            $configCached ? 'Aktif' : 'Belum',
            $routesCached ? 'Aktif' : 'Belum',
            $compiledCount,
        );
        $cacheStatus = ($compiledCount === 0 || ($isNonLocal && (! $configCached || ! $routesCached)))
            ? self::STATUS_WARNING
            : self::STATUS_OK;
        $cacheSuggestion = match (true) {
            $compiledCount === 0 => 'Jalankan php artisan view:cache agar tampilan tidak memicu timeout kompilasi saat request pertama.',
            $isNonLocal && (! $configCached || ! $routesCached) => 'Jalankan php artisan config:cache dan php artisan route:cache di lingkungan produksi.',
            default => null,
        };

        $items[] = $this->item('env_caches', 'Status Cache Framework', $cacheStatus, $cacheDetail, $cacheSuggestion);

        return $items;
    }

    /**
     * @return list<array{key: string, label: string, status: 'ok'|'warning'|'error', detail: string, suggestion: string|null, link_label: string|null, link_url: string|null}>
     */
    private function checkDatabaseCacheAndQueue(): array
    {
        $items = [];
        $defaultConnection = (string) config('database.default', 'unknown');
        $dbHost = (string) config("database.connections.{$defaultConnection}.host", '');
        $dbDatabase = (string) config("database.connections.{$defaultConnection}.database", '');

        $dbConnected = false;
        $start = hrtime(true);

        try {
            DB::select('SELECT 1');
            $latencyMs = round((hrtime(true) - $start) / 1_000_000, 2);
            $dbConnected = true;

            $safeDbLabel = $defaultConnection === 'sqlite'
                ? 'sqlite ('.basename($dbDatabase).')'
                : "{$defaultConnection} ({$dbHost})";

            $items[] = $this->item(
                'db_connection',
                'Koneksi Database',
                self::STATUS_OK,
                "SELECT 1 berhasil pada {$safeDbLabel} dalam {$latencyMs} ms.",
            );
        } catch (Throwable $exception) {
            $items[] = $this->item(
                'db_connection',
                'Koneksi Database',
                self::STATUS_ERROR,
                "Gagal terhubung ke koneksi '{$defaultConnection}': ".Str::limit($exception->getMessage(), 160),
                'Periksa layanan database dan konfigurasi DB_* di .env (nilai password tidak ditampilkan).',
            );
        }

        if ($dbConnected) {
            $migrationFiles = glob(database_path('migrations/*.php'));
            $diskMigrations = is_array($migrationFiles)
                ? array_map(static fn (string $path): string => pathinfo($path, PATHINFO_FILENAME), $migrationFiles)
                : [];

            if (Schema::hasTable('migrations') && Schema::hasColumn('migrations', 'migration')) {
                $ranMigrations = DB::table('migrations')->pluck('migration')->map(static fn (mixed $v): string => (string) $v)->all();
                $pending = array_values(array_diff($diskMigrations, $ranMigrations));
                $pendingCount = count($pending);

                $items[] = $this->item(
                    'db_migrations',
                    'Migrasi Database',
                    $pendingCount === 0 ? self::STATUS_OK : self::STATUS_WARNING,
                    $pendingCount === 0
                        ? sprintf('Seluruh %d migrasi sudah dijalankan.', count($diskMigrations))
                        : sprintf('%d migrasi tertunda: %s', $pendingCount, implode(', ', array_slice($pending, 0, 5)).($pendingCount > 5 ? ', ...' : '')),
                    $pendingCount === 0 ? null : 'Jalankan php artisan migrate pada lingkungan yang sesuai setelah backup.',
                );
            } else {
                $items[] = $this->item(
                    'db_migrations',
                    'Migrasi Database',
                    self::STATUS_WARNING,
                    'Tabel migrations tidak ditemukan.',
                    'Pastikan database sudah diinisialisasi dan migrasi telah dijalankan.',
                );
            }
        }

        $cacheStore = (string) config('cache.default', 'unknown');
        $probeKey = 'aqila_diag_probe_'.Str::random(12);
        $probeValue = 'ok_'.now()->timestamp;

        try {
            Cache::put($probeKey, $probeValue, 15);
            $readBack = Cache::get($probeKey);
            $deleted = Cache::forget($probeKey);

            if ($readBack === $probeValue && $deleted) {
                $items[] = $this->item(
                    'cache_probe',
                    'Uji Cache (Write-Read-Delete)',
                    self::STATUS_OK,
                    "Driver '{$cacheStore}' berhasil menyimpan, membaca, dan menghapus key sementara.",
                );
            } else {
                $items[] = $this->item(
                    'cache_probe',
                    'Uji Cache (Write-Read-Delete)',
                    self::STATUS_WARNING,
                    "Driver '{$cacheStore}' memberi hasil tidak konsisten saat uji sementara.",
                    'Periksa izin direktori cache atau konektivitas server Redis/database cache.',
                );
            }
        } catch (Throwable $exception) {
            $items[] = $this->item(
                'cache_probe',
                'Uji Cache (Write-Read-Delete)',
                self::STATUS_ERROR,
                "Driver '{$cacheStore}' gagal: ".Str::limit($exception->getMessage(), 150),
                'Periksa konfigurasi CACHE_STORE dan izin tulis storage/framework/cache.',
            );
        }

        $queueConnection = (string) config('queue.default', 'sync');
        $jobsCount = null;
        $failedCount = null;

        if ($dbConnected && Schema::hasTable('jobs')) {
            $jobsCount = DB::table('jobs')->count();
        }
        if ($dbConnected && Schema::hasTable('failed_jobs')) {
            $failedCount = DB::table('failed_jobs')->count();
        }

        $queueParts = ["Driver={$queueConnection}"];
        $queueParts[] = $jobsCount !== null ? "jobs={$jobsCount}" : 'tabel jobs tidak ada';
        $queueParts[] = $failedCount !== null ? "failed_jobs={$failedCount}" : 'tabel failed_jobs tidak ada';

        $queueStatus = ($failedCount !== null && $failedCount > 0) ? self::STATUS_WARNING : self::STATUS_OK;
        $queueSuggestion = ($failedCount !== null && $failedCount > 0)
            ? 'Periksa job gagal dengan php artisan queue:failed dan jalankan retry setelah penyebab diperbaiki.'
            : null;

        $items[] = $this->item('queue_status', 'Queue & Failed Jobs', $queueStatus, implode(' · ', $queueParts), $queueSuggestion);

        return $items;
    }

    /**
     * @return list<array{key: string, label: string, status: 'ok'|'warning'|'error', detail: string, suggestion: string|null, link_label: string|null, link_url: string|null}>
     */
    private function checkStorageAndAssets(): array
    {
        $items = [];

        foreach ([
            'storage_public' => ['path' => storage_path('app/public'), 'label' => 'Izin Tulis storage/app/public'],
            'storage_logs' => ['path' => storage_path('logs'), 'label' => 'Izin Tulis storage/logs'],
        ] as $key => $target) {
            $exists = is_dir($target['path']);
            $writable = $exists && is_writable($target['path']);

            $items[] = $this->item(
                $key,
                $target['label'],
                $writable ? self::STATUS_OK : self::STATUS_ERROR,
                $writable ? 'Direktori tersedia dan dapat ditulis.' : ($exists ? 'Direktori tidak dapat ditulis.' : 'Direktori tidak ditemukan.'),
                $writable ? null : 'Pastikan direktori ada dan permission tulis diberikan ke user web server.',
            );
        }

        $publicStorage = public_path('storage');
        $storageLinkExists = is_link($publicStorage) || is_dir($publicStorage);
        $items[] = $this->item(
            'storage_symlink',
            'Symlink public/storage',
            $storageLinkExists ? self::STATUS_OK : self::STATUS_ERROR,
            $storageLinkExists
                ? (is_link($publicStorage) ? 'Symlink aktif.' : 'Direktori public/storage tersedia.')
                : 'Symlink public/storage belum tersedia.',
            $storageLinkExists ? null : 'Jalankan php artisan storage:link agar file unggahan publik dapat diakses.',
        );

        $hotFile = public_path('hot');
        if (is_file($hotFile)) {
            $items[] = $this->item(
                'assets_hot',
                'Vite Dev Server (public/hot)',
                self::STATUS_WARNING,
                'File public/hot terdeteksi. Aplikasi akan mencoba memuat aset dari Vite dev server.',
                'Hapus public/hot dan jalankan npm run build jika bukan sedang dalam sesi pengembangan.',
            );
        } else {
            $items[] = $this->item(
                'assets_hot',
                'Vite Dev Server (public/hot)',
                self::STATUS_OK,
                'File public/hot tidak ada (memakai aset hasil build).',
            );
        }

        $manifestPath = public_path('build/manifest.json');
        if (! is_file($manifestPath)) {
            $items[] = $this->item(
                'assets_manifest',
                'Manifest Build Vite',
                self::STATUS_ERROR,
                'public/build/manifest.json tidak ditemukan.',
                'Jalankan npm run build sebelum menjalankan aplikasi.',
            );
        } else {
            $rawManifest = @file_get_contents($manifestPath);
            $decoded = is_string($rawManifest) ? json_decode($rawManifest, true) : null;

            if (! is_array($decoded)) {
                $items[] = $this->item(
                    'assets_manifest',
                    'Manifest Build Vite',
                    self::STATUS_ERROR,
                    'public/build/manifest.json tidak dapat dibaca atau bukan JSON valid.',
                    'Bangun ulang aset dengan npm run build.',
                );
            } else {
                $checkedFiles = 0;
                $missingFiles = [];

                foreach ($decoded as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    $filesToCheck = [];
                    if (isset($entry['file']) && is_string($entry['file'])) {
                        $filesToCheck[] = $entry['file'];
                    }
                    if (isset($entry['css']) && is_array($entry['css'])) {
                        foreach ($entry['css'] as $cssFile) {
                            if (is_string($cssFile)) {
                                $filesToCheck[] = $cssFile;
                            }
                        }
                    }

                    foreach (array_unique($filesToCheck) as $relFile) {
                        $checkedFiles++;
                        if (! is_file(public_path('build/'.$relFile))) {
                            $missingFiles[] = $relFile;
                        }
                    }
                }

                $items[] = $this->item(
                    'assets_manifest',
                    'Manifest Build Vite & Berkas CSS/JS',
                    $missingFiles === [] ? self::STATUS_OK : self::STATUS_ERROR,
                    $missingFiles === []
                        ? "Manifest valid; seluruh {$checkedFiles} berkas CSS/JS yang dirujuk tersedia."
                        : 'Berkas hilang dari public/build: '.implode(', ', array_slice($missingFiles, 0, 5)),
                    $missingFiles === [] ? null : 'Jalankan ulang npm run build untuk melengkapi berkas aset.',
                );
            }
        }

        return $items;
    }

    /**
     * @return list<array{key: string, label: string, status: 'ok'|'warning'|'error', detail: string, suggestion: string|null, link_label: string|null, link_url: string|null}>
     */
    private function checkRoutesAndIntegrations(): array
    {
        $items = [];

        $requiredRoutes = [
            'home',
            'blog.index',
            'blog.show',
            'branches.index',
            'faq.index',
            'page.show',
            'sitemap',
            'booking.create',
            'reports.verify',
            'payment.show',
            'webhooks.xendit',
            'student.dashboard',
            'student.sessions',
            'student.tracking',
            'student.invoices',
            'student.materials',
            'student.complaints',
            'student.affiliate',
            'student.reports.qr',
            'mentor.profile',
            'mentor.dashboard',
            'mentor.sessions',
            'mentor.branch',
            'mentor.reports',
            'mentor.payouts',
        ];

        $missingRoutes = array_values(array_filter(
            $requiredRoutes,
            static fn (string $name): bool => ! Route::has($name),
        ));

        $items[] = $this->item(
            'routes_core',
            'Rute Utama Aplikasi',
            $missingRoutes === [] ? self::STATUS_OK : self::STATUS_ERROR,
            $missingRoutes === []
                ? sprintf('Seluruh %d rute utama (publik, booking, rapor QR, siswa, mentor, webhook) terdaftar.', count($requiredRoutes))
                : 'Rute belum terdaftar: '.implode(', ', $missingRoutes),
            $missingRoutes === [] ? null : 'Periksa routes/web.php dan bersihkan route cache jika pernah diperbarui.',
        );

        $mailer = trim((string) config('mail.default', ''));
        $mailHost = trim((string) config("mail.mailers.{$mailer}.host", ''));
        $mailFrom = trim((string) config('mail.from.address', ''));
        $mailIsDummy = in_array(strtolower($mailer), ['', 'log', 'array'], true);
        $mailFromDummy = $mailFrom === '' || $mailFrom === 'hello@example.com';

        $items[] = $this->item(
            'int_mail',
            'Konfigurasi Email',
            ($mailIsDummy || $mailFromDummy) ? self::STATUS_WARNING : self::STATUS_OK,
            "Driver: ".($mailer !== '' ? $mailer : '(kosong)')
                .($mailHost !== '' ? " · Host: {$mailHost}" : '')
                ." · Pengirim: ".($mailFrom !== '' ? $mailFrom : '(kosong)'),
            ($mailIsDummy || $mailFromDummy) ? 'Gunakan driver SMTP/Resend/Postmark dan alamat pengirim domain resmi sebelum produksi.' : null,
        );

        $waFilled = false;
        $waDetail = 'Tabel settings belum tersedia.';
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'key') && Schema::hasColumn('settings', 'value')) {
            try {
                $waRaw = Setting::query()->where('key', 'contact_whatsapp')->value('value');
                $waDigits = Setting::normalizeWhatsappDigits(is_string($waRaw) ? $waRaw : null);
                $waFilled = $waDigits !== null;
                $waDetail = $waFilled ? 'Terisi (format nomor valid).' : 'Kosong atau belum berformat nomor valid.';
            } catch (Throwable) {
                $waDetail = 'Gagal membaca setting contact_whatsapp.';
            }
        }

        $items[] = $this->item(
            'int_whatsapp',
            'Kontak WhatsApp & Notifikasi',
            $waFilled ? self::STATUS_OK : self::STATUS_WARNING,
            "Setting contact_whatsapp: {$waDetail}",
            $waFilled ? null : 'Isi contact_whatsapp pada Pengaturan Sistem agar tombol konsultasi dan notifikasi WA berfungsi.',
        );

        $xenditSecret = trim((string) config('services.xendit.secret_key', '')) !== '';
        $xenditToken = trim((string) config('services.xendit.callback_token', '')) !== '';
        $xenditBase = trim((string) config('services.xendit.base_url', ''));

        $xenditStatus = ($xenditSecret && $xenditToken && $xenditBase !== '') ? self::STATUS_OK : self::STATUS_WARNING;
        $items[] = $this->item(
            'int_xendit',
            'Pembayaran Xendit',
            $xenditStatus,
            sprintf(
                'Secret Key: %s · Callback Token: %s · Base URL: %s',
                $xenditSecret ? 'Terisi' : 'Kosong',
                $xenditToken ? 'Terisi' : 'Kosong',
                $xenditBase !== '' ? $xenditBase : 'Kosong',
            ),
            $xenditStatus === self::STATUS_OK ? null : 'Lengkapi XENDIT_SECRET_KEY dan XENDIT_CALLBACK_TOKEN di .env untuk pembayaran otomatis.',
        );

        $googleId = trim((string) config('services.google.client_id', '')) !== '';
        $googleSecret = trim((string) config('services.google.client_secret', '')) !== '';
        $googleRedirect = trim((string) config('services.google.redirect', ''));

        $googleStatus = ($googleId && $googleSecret && $googleRedirect !== '') ? self::STATUS_OK : self::STATUS_WARNING;
        $items[] = $this->item(
            'int_google',
            'Login Google (Socialite)',
            $googleStatus,
            sprintf(
                'Client ID: %s · Client Secret: %s · Redirect URI: %s',
                $googleId ? 'Terisi' : 'Kosong',
                $googleSecret ? 'Terisi' : 'Kosong',
                $googleRedirect !== '' ? 'Terisi' : 'Kosong',
            ),
            $googleStatus === self::STATUS_OK ? null : 'Opsional: isi GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI di .env jika login Google diaktifkan.',
        );

        $mapJsExists = is_file(resource_path('js/portal-map-picker.js'));
        $items[] = $this->item(
            'int_maps',
            'Layanan Peta (MapLibre)',
            $mapJsExists ? self::STATUS_OK : self::STATUS_WARNING,
            $mapJsExists
                ? 'Modul portal-map-picker.js tersedia (OpenFreeMap & Esri World Imagery). Tidak ada panggilan HTTP otomatis saat membuka halaman ini.'
                : 'File resources/js/portal-map-picker.js tidak ditemukan.',
            'Gunakan tombol "Cek Koneksi Eksternal" di atas untuk menguji keterjangkauan tile peta secara manual.',
        );

        return $items;
    }

    /**
     * @return list<array{key: string, label: string, status: 'ok'|'warning'|'error', detail: string, suggestion: string|null, link_label: string|null, link_url: string|null}>
     */
    private function checkDataIntegrity(): array
    {
        $items = [];

        if (Schema::hasTable('orders') && Schema::hasTable('users') && Schema::hasColumn('orders', 'student_id')) {
            $orphanOrderStudents = DB::table('orders')
                ->leftJoin('users', 'orders.student_id', '=', 'users.id')
                ->whereNull('users.id')
                ->count();

            $items[] = $this->item(
                'data_orders_student',
                'Pesanan Tanpa Siswa Valid',
                $orphanOrderStudents === 0 ? self::STATUS_OK : self::STATUS_ERROR,
                "{$orphanOrderStudents} pesanan tidak memiliki relasi user siswa yang valid.",
                $orphanOrderStudents === 0 ? null : 'Tinjau pesanan terkait dan perbaiki referensi siswa.',
                $orphanOrderStudents > 0 ? 'Buka Pesanan' : null,
                $orphanOrderStudents > 0 ? $this->safeResourceUrl(OrderResource::class) : null,
            );
        }

        if (Schema::hasTable('orders') && Schema::hasTable('packages') && Schema::hasColumn('orders', 'package_id')) {
            $orphanOrderPackages = DB::table('orders')
                ->leftJoin('packages', 'orders.package_id', '=', 'packages.id')
                ->whereNotNull('orders.package_id')
                ->whereNull('packages.id')
                ->count();

            $items[] = $this->item(
                'data_orders_package',
                'Pesanan Tanpa Paket Valid',
                $orphanOrderPackages === 0 ? self::STATUS_OK : self::STATUS_WARNING,
                "{$orphanOrderPackages} pesanan merujuk ke paket yang tidak ditemukan.",
                $orphanOrderPackages === 0 ? null : 'Pastikan paket terkait tidak terhapus permanen atau sesuaikan referensinya.',
                $orphanOrderPackages > 0 ? 'Buka Pesanan' : null,
                $orphanOrderPackages > 0 ? $this->safeResourceUrl(OrderResource::class) : null,
            );
        }

        if (Schema::hasTable('class_sessions') && Schema::hasTable('orders') && Schema::hasColumn('class_sessions', 'order_id')) {
            $orphanSessions = DB::table('class_sessions')
                ->leftJoin('orders', 'class_sessions.order_id', '=', 'orders.id')
                ->whereNull('orders.id')
                ->count();

            $items[] = $this->item(
                'data_sessions_order',
                'Sesi Kelas Tanpa Pesanan Valid',
                $orphanSessions === 0 ? self::STATUS_OK : self::STATUS_ERROR,
                "{$orphanSessions} sesi tidak memiliki relasi pesanan yang valid.",
                $orphanSessions === 0 ? null : 'Periksa data sesi yatim agar jadwal mentor dan siswa tidak bermasalah.',
                $orphanSessions > 0 ? 'Buka Sesi Kelas' : null,
                $orphanSessions > 0 ? $this->safeResourceUrl(ClassSessionResource::class) : null,
            );
        }

        if (Schema::hasTable('mentor_profiles') && Schema::hasTable('users') && Schema::hasColumn('mentor_profiles', 'user_id')) {
            $orphanMentors = DB::table('mentor_profiles')
                ->leftJoin('users', 'mentor_profiles.user_id', '=', 'users.id')
                ->whereNull('users.id')
                ->count();

            $items[] = $this->item(
                'data_mentors_user',
                'Profil Mentor Tanpa Akun User',
                $orphanMentors === 0 ? self::STATUS_OK : self::STATUS_ERROR,
                "{$orphanMentors} profil mentor tidak memiliki akun user yang valid.",
                $orphanMentors === 0 ? null : 'Periksa relasi user_id pada tabel mentor_profiles.',
                $orphanMentors > 0 ? 'Buka Profil Mentor' : null,
                $orphanMentors > 0 ? $this->safeResourceUrl(MentorProfileResource::class) : null,
            );
        }

        if (Schema::hasTable('branches') && Schema::hasColumn('branches', 'lat') && Schema::hasColumn('branches', 'lng')) {
            $branchesWithoutCoords = DB::table('branches')
                ->where(function ($query): void {
                    $query->whereNull('lat')
                        ->orWhereNull('lng')
                        ->orWhere('lat', '')
                        ->orWhere('lng', '');
                })
                ->count();

            $items[] = $this->item(
                'data_branches_coords',
                'Cabang Tanpa Koordinat',
                $branchesWithoutCoords === 0 ? self::STATUS_OK : self::STATUS_WARNING,
                "{$branchesWithoutCoords} cabang belum memiliki koordinat latitude/longitude lengkap.",
                $branchesWithoutCoords === 0 ? null : 'Lengkapi titik peta cabang agar radius absensi 500 m dan tampilan peta berjalan tepat.',
                $branchesWithoutCoords > 0 ? 'Buka Cabang' : null,
                $branchesWithoutCoords > 0 ? $this->safeResourceUrl(BranchResource::class) : null,
            );
        }

        if (Schema::hasTable('student_reports') && Schema::hasColumn('student_reports', 'qr_token')) {
            $reportsWithoutQr = DB::table('student_reports')
                ->where(function ($query): void {
                    $query->whereNull('qr_token')
                        ->orWhere('qr_token', '');
                })
                ->count();

            $items[] = $this->item(
                'data_reports_qr',
                'Rapor Tanpa Token Verifikasi QR',
                $reportsWithoutQr === 0 ? self::STATUS_OK : self::STATUS_ERROR,
                "{$reportsWithoutQr} rapor siswa tidak memiliki qr_token untuk verifikasi publik.",
                $reportsWithoutQr === 0 ? null : 'Terbitkan ulang token QR agar halaman verifikasi rapor tidak gagal.',
                $reportsWithoutQr > 0 ? 'Buka Rapor QR' : null,
                $reportsWithoutQr > 0 ? $this->safeResourceUrl(StudentReportResource::class) : null,
            );
        }

        if (Schema::hasTable('notification_templates') && Schema::hasColumn('notification_templates', 'body')) {
            $emptyTemplates = DB::table('notification_templates')
                ->where(function ($query): void {
                    $query->whereNull('body')
                        ->orWhereRaw("TRIM(body) = ''");
                    if (Schema::hasColumn('notification_templates', 'channel') && Schema::hasColumn('notification_templates', 'subject')) {
                        $query->orWhere(function ($emailQuery): void {
                            $emailQuery->where('channel', 'email')
                                ->where(function ($subjectQuery): void {
                                    $subjectQuery->whereNull('subject')
                                        ->orWhereRaw("TRIM(subject) = ''");
                                });
                        });
                    }
                })
                ->count();

            $items[] = $this->item(
                'data_notification_templates',
                'Template Notifikasi Kosong',
                $emptyTemplates === 0 ? self::STATUS_OK : self::STATUS_WARNING,
                "{$emptyTemplates} template notifikasi memiliki isi pesan atau subjek email kosong.",
                $emptyTemplates === 0 ? null : 'Lengkapi subjek dan isi template sebelum mengaktifkan pengiriman otomatis.',
                $emptyTemplates > 0 ? 'Buka Template Notifikasi' : null,
                $emptyTemplates > 0 ? $this->safeResourceUrl(NotificationTemplateResource::class) : null,
            );
        }

        return $items;
    }

    /**
     * Efficiently read the tail of storage/logs/laravel.log (max ~512 KB) to prevent timeouts.
     *
     * @return array{
     *     exists: bool,
     *     size_bytes: int,
     *     truncated: bool,
     *     entries: list<array{timestamp: string, level: string, message: string, location: string|null, raw: string}>
     * }
     */
    private function readRecentErrorLogs(): array
    {
        $logPath = storage_path('logs/laravel.log');

        if (! is_file($logPath) || ! is_readable($logPath)) {
            return [
                'exists' => false,
                'size_bytes' => 0,
                'truncated' => false,
                'entries' => [],
            ];
        }

        clearstatcache(true, $logPath);
        $size = (int) (filesize($logPath) ?: 0);

        if ($size === 0) {
            return [
                'exists' => true,
                'size_bytes' => 0,
                'truncated' => false,
                'entries' => [],
            ];
        }

        $truncated = $size > self::MAX_LOG_TAIL_BYTES;
        $readLength = min($size, self::MAX_LOG_TAIL_BYTES);
        $offset = $size - $readLength;

        $handle = @fopen($logPath, 'rb');
        if ($handle === false) {
            return [
                'exists' => true,
                'size_bytes' => $size,
                'truncated' => $truncated,
                'entries' => [],
            ];
        }

        try {
            if ($offset > 0) {
                fseek($handle, $offset, SEEK_SET);
            }
            $chunk = stream_get_contents($handle, $readLength);
        } finally {
            fclose($handle);
        }

        if (! is_string($chunk) || $chunk === '') {
            return [
                'exists' => true,
                'size_bytes' => $size,
                'truncated' => $truncated,
                'entries' => [],
            ];
        }

        if ($truncated) {
            $firstNewline = strpos($chunk, "\n");
            if ($firstNewline !== false) {
                $chunk = substr($chunk, $firstNewline + 1);
            }
        }

        $lines = preg_split("/\r\n|\r|\n/", $chunk) ?: [];
        $headerPattern = '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:\d{2}|Z)?)\]\s+[a-zA-Z0-9_.-]+\.(DEBUG|INFO|NOTICE|WARNING|ERROR|CRITICAL|ALERT|EMERGENCY):\s*(.*)$/';

        $parsed = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match($headerPattern, $line, $matches) === 1) {
                if ($current !== null) {
                    $parsed[] = $current;
                }

                $current = [
                    'timestamp' => $matches[1],
                    'level' => strtoupper($matches[2]),
                    'message' => $matches[3],
                    'lines' => [$line],
                ];
            } elseif ($current !== null && count($current['lines']) < 25) {
                $current['lines'][] = $line;
            }
        }

        if ($current !== null) {
            $parsed[] = $current;
        }

        $filtered = array_values(array_filter(
            $parsed,
            static fn (array $entry): bool => in_array($entry['level'], ['ERROR', 'CRITICAL', 'EMERGENCY'], true),
        ));

        $latest = array_slice(array_reverse($filtered), 0, self::MAX_LOG_ENTRIES);

        $entries = [];
        foreach ($latest as $item) {
            $raw = implode("\n", $item['lines']);
            $location = null;
            if (preg_match('/([A-Za-z]:\\\\[^\s\)]+|\S+\.php)[:\(](\d+)\)?/', $raw, $locMatch) === 1) {
                $location = $locMatch[1].':'.$locMatch[2];
            }

            $entries[] = [
                'timestamp' => $item['timestamp'],
                'level' => $item['level'],
                'message' => Str::limit(trim($item['message']), 220),
                'location' => $location,
                'raw' => Str::limit($raw, 2500),
            ];
        }

        return [
            'exists' => true,
            'size_bytes' => $size,
            'truncated' => $truncated,
            'entries' => $entries,
        ];
    }

    private function packageVersion(string $package): string
    {
        try {
            if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled($package)) {
                return InstalledVersions::getPrettyVersion($package) ?? 'unknown';
            }
        } catch (Throwable) {
            // Ignore lookup failures.
        }

        return 'unknown';
    }

    /**
     * @param  class-string  $resourceClass
     */
    private function safeResourceUrl(string $resourceClass): ?string
    {
        try {
            if (class_exists($resourceClass) && method_exists($resourceClass, 'getUrl')) {
                return $resourceClass::getUrl('index');
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @param  'ok'|'warning'|'error'  $status
     * @return array{key: string, label: string, status: 'ok'|'warning'|'error', detail: string, suggestion: string|null, link_label: string|null, link_url: string|null}
     */
    private function item(
        string $key,
        string $label,
        string $status,
        string $detail,
        ?string $suggestion = null,
        ?string $linkLabel = null,
        ?string $linkUrl = null,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'detail' => $detail,
            'suggestion' => $suggestion,
            'link_label' => $linkLabel,
            'link_url' => $linkUrl,
        ];
    }
}
