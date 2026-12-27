# Inspect Jenjang, Paket & Cabang

## git status --short

```text
M app/Providers/Filament/AdminPanelProvider.php
 M composer.json
 M composer.lock
 M package-lock.json
 M package.json
 D public/favicon.svg
 M resources/css/app.css
 M resources/views/components/app-logo-icon.blade.php
 M resources/views/components/app-logo.blade.php
 M resources/views/components/filament-brand-logo.blade.php
 D resources/views/components/theme-toggle.blade.php
 M resources/views/flux/icon/book-open-text.blade.php
 M resources/views/flux/icon/book-open.blade.php
 M resources/views/flux/icon/building-complex.blade.php
 M resources/views/flux/icon/calendar-clock.blade.php
 M resources/views/flux/icon/chevrons-up-down.blade.php
 M resources/views/flux/icon/file-text.blade.php
 M resources/views/flux/icon/folder-git-2.blade.php
 M resources/views/flux/icon/graduation-cap.blade.php
 M resources/views/flux/icon/layout-grid.blade.php
 M resources/views/flux/icon/locate-fixed.blade.php
 M resources/views/flux/icon/map-pin.blade.php
 M resources/views/flux/icon/message-circle.blade.php
 M resources/views/flux/icon/qr-code.blade.php
 M resources/views/flux/icon/shield-check.blade.php
 M resources/views/flux/icon/users.blade.php
 M resources/views/layouts/auth/card.blade.php
 M resources/views/layouts/auth/simple.blade.php
 M resources/views/layouts/auth/split.blade.php
 M resources/views/layouts/public.blade.php
 M resources/views/pages/auth/login.blade.php
 M resources/views/pages/settings/layout.blade.php
 M "resources/views/pages/settings/\342\232\241appearance.blade.php"
 M "resources/views/pages/\342\232\241home.blade.php"
 M resources/views/partials/head.blade.php
?? audit-ui.md
?? database/seeders/DemoSystemSeeder.php
?? hay.md
?? public/images/logo-aqila-mark.png
?? public/images/logo-aqila-white.png
?? resources/views/components/filament-admin-styles.blade.php
?? resources/views/components/filament-login-footer.blade.php
?? resources/views/components/filament-login-header.blade.php
?? seed-inspect.md
?? timpa.md
?? tmp-inspect.php
```

### FILE: AGENTS.md

md
# AGENTS.md — Aqila Persada Bimbel Platform

Panduan proyek untuk AI coding agent. Ikuti seluruh aturan stack, arsitektur, bisnis, dan keamanan di dokumen ini.

## 1. Stack Proyek

- **Backend**: Laravel 13.48 (PHP 8.3), MySQL (SQLite `:memory:` untuk Pest testing)
- **Admin Panel**: Filament v5 (`filament/filament` ~5.0) di `/admin`
- **Frontend**: Livewire 4.4 (single-file components `⚡*.blade.php`), Flux UI (`livewire/flux`), Tailwind CSS
- **Auth & RBAC**: Laravel Fortify (email verification, 2FA, passkeys), Laravel Socialite, Spatie Laravel Permission v8 (`spatie/laravel-permission` ^8.6)
- **Kualitas Kode**: Pest 4 (`pestphp/pest` ^4.7), Laravel Pint (`pint.json` preset `laravel`), Larastan / PHPStan level 7 (`phpstan.neon`)

### Peran Spatie (6 role bawaan di `BimbelFoundationSeeder`)
- `pemilik` — akses penuh seluruh sistem & panel `/admin`
- `staf_jaga` — operasional harian & verifikasi transfer manual
- `staf_konten` — khusus grup **Konten Website**
- `siswa` — pemesanan paket, pembayaran, dan pemantauan sesi
- `mentor` — pengelolaan sesi mengajar & cabang mandiri
- `afiliator` — referral dan komisi afiliasi

### Model Inti & Enum
- Enum: `app/Enums/PaymentMethod.php` (`xendit`, `manual_transfer`), `app/Enums/InvoiceStatus.php` (`pending`, `waiting_verification`, `paid`, `expired`)
- Model: `Affiliate`, `Branch`, `BranchClass`, `ClassSession`, `Invoice`, `ManualTransferProof`, `MentorPayout`, `MentorProfile`, `Order`, `Package`, `Payment`, `Setting`, `SocialAccount`, `User`

### Struktur Folder Konvensi
- `app/Services/` — logika domain (mis. `DistanceService`)
- `app/Policies/` — kebijakan otorisasi model
- `app/Console/Commands/` — perintah terjadwal/utilitas Artisan
- `app/Filament/Resources/` — Resource Filament v5 (terbagi per 6 grup navigasi)
- `resources/views/pages/{booking,payment,student,mentor,affiliate,blog}/` — halaman Livewire 4 SFC (`⚡*.blade.php`)

## 2. Aturan Bisnis & Keamanan Wajib

1. **Cabang Mandiri Mentor**: 1 mentor maksimal memiliki 1 cabang mandiri (`branches.mentor_id` bersifat `UNIQUE`; `NULL` khusus cabang pusat).
2. **Metode Pembayaran**: Hanya 2 metode pembayaran yang didukung: `xendit` dan `manual_transfer`. Tidak ada fitur refund (uang kembali) atau saldo simpanan di dalam sistem.
3. **Transfer Manual & Batas Bayar**: Unggah bukti transfer manual sebelum batas bayar berakhir wajib mengisi `deadline_paused_at` dan mengubah status tagihan ke `waiting_verification`. Jika kurang bayar atau ditolak, batas bayar aktif kembali.
4. **Privasi Alamat Siswa Privat**: Alamat lengkap siswa kelas Privat hanya boleh ditampilkan kepada mentor setelah status tagihan `paid`.
5. **Integritas Uang & Transaksi**:
   - Semua nominal uang wajib memakai `DECIMAL(12,2)`.
   - Penguncian kursi (`branch_classes.seats_taken`) dan pembuatan tagihan wajib berada di dalam `DB::transaction()` dengan `lockForUpdate()`.
6. **Webhook Xendit**: Route webhook Xendit wajib dikecualikan dari middleware `PreventRequestForgery`.
7. **Perhitungan Jarak (`DistanceService`)**:
   - Gunakan rumus Haversine (km) × `settings.distance_correction_factor` (default `1.3`).
   - `orders.distance_km` disimpan desimal 2 angka; `orders.billable_km` dibulatkan ke atas (`ceil`) sebagai bilangan bulat.
   - Ongkos jarak dihitung memakai `settings.distance_rate_per_km` dan `settings.distance_free_radius_km`.

## 3. Pengelompokan Navigasi Admin (`/admin`)

Semua Resource dan Page Filament v5 wajib masuk ke salah satu dari 6 kategori berikut:
1. `Operasional Harian`
2. `Pengguna, Mentor & Cabang`
3. `Keuangan & Laporan`
4. `Konten Website`
5. `Pengaturan & Cek Sebelum Buka`
6. `Admin & Sistem`

## 4. Konvensi Kode & Batasan Pengerjaan

- Gunakan `php artisan make:... --no-interaction` untuk membuat file baru (Resource Filament, Livewire SFC, Service, Test, dll.).
- **Jangan** menimpa `app/Models/User.php`, file migrasi yang sudah ada, maupun komponen bawaan di `resources/views/pages/settings/`.
- **Jangan** menjalankan `migrate:fresh` atau memasang paket Composer/NPM baru tanpa izin eksplisit.
- Ikuti aturan Filament v5 di `.agents/rules/filament.md` (gunakan `->schema()`, `TextEntry::make()->state()`, enum `Heroicon`, dan `$view` non-static).
- Halaman Livewire 4 SFC wajib memiliki **satu root element** dan didaftarkan menggunakan `Route::livewire('/path', 'pages::folder.nama')`.
- Sebelum selesai, jalankan `vendor/bin/pint` (atau `--dirty` bila dalam repo Git), PHPStan (`composer types:check`), dan tes Pest terkait (`php artisan test`).


### FILE: composer.json

json
{
    "$schema": "https://getcomposer.org/schema.json",
    "name": "zainal29/aqila-persada",
    "type": "project",
    "description": "Aplikasi web manajemen bimbingan belajar Aqila Persada berbasis Laravel, Livewire, dan Filament.",
    "keywords": ["laravel", "livewire", "filament", "bimbel", "aqila-persada"],
    "license": "MIT",
    "require": {
        "php": "^8.3",
        "filament/filament": "~5.0",
        "laravel/chisel": "^0.1.0",
        "laravel/fortify": "^1.45.0",
        "laravel/framework": "^13.17",
        "laravel/socialite": "^5.33",
        "laravel/tinker": "^3.0",
        "livewire/blaze": "^1.0",
        "livewire/flux": "^2.13.1",
        "livewire/livewire": "^4.4.12",
        "solar-icons/blade": "^2.3",
        "spatie/laravel-permission": "^8.6"
    },
    "require-dev": {
        "fakerphp/faker": "^1.24",
        "larastan/larastan": "^3.9",
        "laravel/pail": "^1.2.5",
        "laravel/pao": "^1.0.6",
        "laravel/pint": "^1.27",
        "laravel/sail": "^1.53",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.9.3",
        "pestphp/pest": "^4.7",
        "pestphp/pest-plugin-drift": "^4.1",
        "pestphp/pest-plugin-laravel": "^4.1"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "setup": [
            "composer install",
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
            "@php artisan key:generate",
            "@php artisan migrate --force",
            "npm install",
            "npm run build"
        ],
        "dev": [
            "Composer\\Config::disableProcessTimeout",
            "npx concurrently -c \"#93c5fd,#c4b5fd,#fdba74\" \"php artisan serve\" \"php artisan queue:listen --tries=1\" \"npm run dev\" --names='server,queue,vite'"
        ],
        "lint": [
            "pint --parallel"
        ],
        "lint:check": [
            "pint --parallel --test"
        ],
        "ci:check": [
            "Composer\\Config::disableProcessTimeout",
            "@test"
        ],
        "types:check": [
            "phpstan analyse"
        ],
        "test": [
            "@php artisan config:clear --ansi",
            "@lint:check",
            "@types:check",
            "@php artisan test"
        ],
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi",
            "@php artisan filament:upgrade"
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
        ],
        "post-root-package-install": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "post-create-project-cmd": [
            "@php artisan key:generate --ansi",
            "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",
            "@php artisan migrate --graceful --ansi"
        ],
        "pre-package-uninstall": [
            "Illuminate\\Foundation\\ComposerScripts::prePackageUninstall"
        ]
    },
    "extra": {
        "laravel": {
            "dont-discover": [],
            "installer": {
                "post-create-project": []
            }
        }
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}


### FILE: package.json

json
{
    "$schema": "https://www.schemastore.org/package.json",
    "private": true,
    "type": "module",
    "scripts": {
        "build": "vp build",
        "dev": "vp dev"
    },
    "dependencies": {
        "@laravel/passkeys": "^0.2.0",
        "@tailwindcss/vite": "^4.1.11",
        "concurrently": "^10.0.3",
        "gsap": "^3.15.1",
        "laravel-vite-plugin": "^3.1",
        "lenis": "^1.3.32",
        "maplibre-gl": "^6.23.1",
        "motion": "^15.0.3",
        "tailwindcss": "^4.0.7",
        "vite": "npm:@voidzero-dev/vite-plus-core@8.3.8001",
        "vite-plus": "1.8.0"
    },
    "optionalDependencies": {
        "@laravel/multiplex": "^0.4.1",
        "@rollup/rollup-linux-x64-gnu": "4.9.5",
        "@tailwindcss/oxide-linux-x64-gnu": "^4.0.1",
        "lightningcss-linux-x64-gnu": "^1.29.1"
    },
    "overrides": {
        "vite": "npm:@voidzero-dev/vite-plus-core@8.3.8001"
    }
}


### FILE: config/filesystems.php

php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];


### FILE: routes/web.php

php
<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\MaterialFileController;
use App\Http\Controllers\MentorDocumentController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\PayoutProofController;
use App\Http\Controllers\ReportVerificationController;
use App\Http\Controllers\SessionNoShowPhotoController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/blog', 'pages::blog.index')->name('blog.index');
Route::livewire('/blog/{slug}', 'pages::blog.show')->name('blog.show');
Route::livewire('/cabang', 'pages::branches.index')->name('branches.index');
Route::livewire('/faq', 'pages::faq.index')->name('faq.index');
Route::livewire('/halaman/{slug}', 'pages::page.show')->name('page.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::livewire('/pesan', 'pages::booking.create')->name('booking.create');

Route::get('/rapor/verifikasi/{token}', [ReportVerificationController::class, 'verify'])
    ->name('reports.verify');

Route::livewire('/tagihan/{invoice}', 'pages::payment.show')
    ->middleware('auth')
    ->name('payment.show');

Route::get('/tagihan/bukti/{proof}', [PaymentProofController::class, 'show'])
    ->middleware('auth')
    ->name('payment.proof.show');
Route::get('/mentor/{mentorProfile}/dokumen/{type}', [MentorDocumentController::class, 'show'])
    ->middleware('auth')
    ->whereIn('type', ['cv', 'certificate'])
    ->name('mentor.documents.show');

Route::get('/sesi/{classSession}/bukti-tidak-hadir', [SessionNoShowPhotoController::class, 'show'])
    ->middleware('auth')
    ->name('sessions.no-show-photo.show');

Route::get('/pencairan/afiliator/{commission}/bukti', [PayoutProofController::class, 'showAffiliateProof'])
    ->middleware('auth')
    ->name('payouts.affiliate.proof.show');

Route::get('/pencairan/mentor/{payout}/bukti', [PayoutProofController::class, 'showMentorProof'])
    ->middleware('auth')
    ->name('payouts.mentor.proof.show');

Route::get('/afiliator', fn () => redirect()->route('student.affiliate'))
    ->middleware('auth')
    ->name('affiliate.portal');

Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->name('webhooks.xendit');

Route::middleware('auth')->prefix('siswa')->group(function () {
    Route::livewire('/', 'pages::student.index')->name('student.dashboard');
    Route::livewire('/jadwal', 'pages::student.sessions')->name('student.sessions');
    Route::livewire('/lacak', 'pages::student.tracking')->name('student.tracking');
    Route::livewire('/tagihan', 'pages::student.invoices')->name('student.invoices');
    Route::livewire('/materi', 'pages::student.materials')->name('student.materials');
    Route::livewire('/keluhan', 'pages::student.complaints')->name('student.complaints');
    Route::livewire('/afiliator', 'pages::student.affiliate')->name('student.affiliate');

    Route::get('/materi/{material}/unduh', [MaterialFileController::class, 'download'])
        ->name('student.materials.download');
    Route::get('/rapor/{report}/qr', [ReportVerificationController::class, 'downloadQr'])
        ->name('student.reports.qr');
});

Route::middleware('auth')->prefix('mentor')->group(function () {
    Route::livewire('/', 'pages::mentor.index')->name('mentor.dashboard');
    Route::livewire('/profil', 'pages::mentor.profile')->name('mentor.profile');
    Route::livewire('/jadwal', 'pages::mentor.sessions')->name('mentor.sessions');
    Route::livewire('/cabang', 'pages::mentor.branch')->name('mentor.branch');
    Route::livewire('/rapor', 'pages::mentor.reports')->name('mentor.reports');
    Route::livewire('/pencairan', 'pages::mentor.payouts')->name('mentor.payouts');
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';


## TREE: routes

```text
routes/console.php
routes/settings.php
routes/web.php
```

## TREE: app/Http/Controllers

```text
app/Http/Controllers/Auth/GoogleAuthController.php
app/Http/Controllers/Controller.php
app/Http/Controllers/MaterialFileController.php
app/Http/Controllers/MentorDocumentController.php
app/Http/Controllers/PaymentProofController.php
app/Http/Controllers/PayoutProofController.php
app/Http/Controllers/ReportVerificationController.php
app/Http/Controllers/SessionNoShowPhotoController.php
app/Http/Controllers/SitemapController.php
app/Http/Controllers/Webhooks/XenditWebhookController.php
```

## TREE: app/Livewire

```text
app/Livewire/Actions/Logout.php
```

## TREE: app/Services

```text
app/Services/AdminOperationsService.php
app/Services/AdminSystemService.php
app/Services/AdminVerificationService.php
app/Services/BookingService.php
app/Services/DistanceService.php
app/Services/FinancePayoutService.php
app/Services/LaunchReadinessService.php
app/Services/MentorOperationsService.php
app/Services/NotificationTemplateService.php
app/Services/PaymentSettlementService.php
app/Services/PublicContentService.php
app/Services/ReportQrService.php
app/Services/StudentOperationsService.php
app/Services/XenditService.php
```

## TREE: app/Models

```text
app/Models/ActivityLog.php
app/Models/Affiliate.php
app/Models/AffiliateCommission.php
app/Models/Announcement.php
app/Models/Branch.php
app/Models/BranchClass.php
app/Models/ClassSession.php
app/Models/Complaint.php
app/Models/FaqTestimonial.php
app/Models/Invoice.php
app/Models/ManualTransferProof.php
app/Models/Material.php
app/Models/MentorPayout.php
app/Models/MentorProfile.php
app/Models/NotificationTemplate.php
app/Models/Order.php
app/Models/Package.php
app/Models/Payment.php
app/Models/Post.php
app/Models/SessionTracking.php
app/Models/Setting.php
app/Models/SitePage.php
app/Models/SocialAccount.php
app/Models/StudentReport.php
app/Models/User.php
```

## TREE: resources/views

```text
resources/views/components/app-logo-icon.blade.php
resources/views/components/app-logo.blade.php
resources/views/components/auth-header.blade.php
resources/views/components/auth-session-status.blade.php
resources/views/components/desktop-user-menu.blade.php
resources/views/components/filament-admin-styles.blade.php
resources/views/components/filament-brand-logo.blade.php
resources/views/components/filament-login-footer.blade.php
resources/views/components/filament-login-header.blade.php
resources/views/components/mentor-nav.blade.php
resources/views/components/passkey-registration.blade.php
resources/views/components/passkey-verify.blade.php
resources/views/components/placeholder-pattern.blade.php
resources/views/components/student-nav.blade.php
resources/views/dashboard.blade.php
resources/views/emails/template-notification.blade.php
resources/views/filament/pages/launch-checklist.blade.php
resources/views/flux/icon/book-open-text.blade.php
resources/views/flux/icon/book-open.blade.php
resources/views/flux/icon/building-complex.blade.php
resources/views/flux/icon/calendar-clock.blade.php
resources/views/flux/icon/chevrons-up-down.blade.php
resources/views/flux/icon/file-text.blade.php
resources/views/flux/icon/folder-git-2.blade.php
resources/views/flux/icon/graduation-cap.blade.php
resources/views/flux/icon/layout-grid.blade.php
resources/views/flux/icon/locate-fixed.blade.php
resources/views/flux/icon/map-pin.blade.php
resources/views/flux/icon/message-circle.blade.php
resources/views/flux/icon/qr-code.blade.php
resources/views/flux/icon/shield-check.blade.php
resources/views/flux/icon/users.blade.php
resources/views/flux/navlist/group.blade.php
resources/views/layouts/app.blade.php
resources/views/layouts/app/header.blade.php
resources/views/layouts/app/sidebar.blade.php
resources/views/layouts/auth.blade.php
resources/views/layouts/auth/card.blade.php
resources/views/layouts/auth/simple.blade.php
resources/views/layouts/auth/split.blade.php
resources/views/layouts/public.blade.php
resources/views/pages/affiliate/.gitkeep
resources/views/pages/auth/confirm-password.blade.php
resources/views/pages/auth/forgot-password.blade.php
resources/views/pages/auth/login.blade.php
resources/views/pages/auth/register.blade.php
resources/views/pages/auth/reset-password.blade.php
resources/views/pages/auth/two-factor-challenge.blade.php
resources/views/pages/auth/verify-email.blade.php
resources/views/pages/blog/.gitkeep
resources/views/pages/blog/⚡index.blade.php
resources/views/pages/blog/⚡show.blade.php
resources/views/pages/booking/⚡create.blade.php
resources/views/pages/branches/⚡index.blade.php
resources/views/pages/faq/⚡index.blade.php
resources/views/pages/mentor/.gitkeep
resources/views/pages/mentor/⚡branch.blade.php
resources/views/pages/mentor/⚡index.blade.php
resources/views/pages/mentor/⚡payouts.blade.php
resources/views/pages/mentor/⚡profile.blade.php
resources/views/pages/mentor/⚡reports.blade.php
resources/views/pages/mentor/⚡sessions.blade.php
resources/views/pages/page/⚡show.blade.php
resources/views/pages/payment/.gitkeep
resources/views/pages/payment/⚡show.blade.php
resources/views/pages/settings/layout.blade.php
resources/views/pages/settings/two-factor/⚡recovery-codes.blade.php
resources/views/pages/settings/⚡appearance.blade.php
resources/views/pages/settings/⚡delete-user-form.blade.php
resources/views/pages/settings/⚡delete-user-modal.blade.php
resources/views/pages/settings/⚡profile.blade.php
resources/views/pages/settings/⚡security.blade.php
resources/views/pages/settings/⚡two-factor-setup-modal.blade.php
resources/views/pages/student/.gitkeep
resources/views/pages/student/⚡affiliate.blade.php
resources/views/pages/student/⚡complaints.blade.php
resources/views/pages/student/⚡index.blade.php
resources/views/pages/student/⚡invoices.blade.php
resources/views/pages/student/⚡materials.blade.php
resources/views/pages/student/⚡sessions.blade.php
resources/views/pages/student/⚡tracking.blade.php
resources/views/pages/⚡home.blade.php
resources/views/partials/head.blade.php
resources/views/partials/settings-heading.blade.php
resources/views/reports/verify.blade.php
resources/views/welcome.blade.php
```

## TREE: resources/js

```text
resources/js/app.js
resources/js/booking-map.js
resources/js/passkeys.js
resources/js/tracking-map.js
```

## TREE: resources/css

```text
resources/css/app.css
```

## TREE: tests/Feature

```text
tests/Feature/AdminCmsTest.php
tests/Feature/AdminDashboardAndPublicContentTest.php
tests/Feature/AdminOperationsTest.php
tests/Feature/AdminSystemTest.php
tests/Feature/AdminVerificationTest.php
tests/Feature/Auth/AuthenticationTest.php
tests/Feature/Auth/EmailVerificationTest.php
tests/Feature/Auth/PasswordConfirmationTest.php
tests/Feature/Auth/PasswordResetTest.php
tests/Feature/Auth/RegistrationTest.php
tests/Feature/Auth/TwoFactorChallengeTest.php
tests/Feature/BookingPageTest.php
tests/Feature/BookingServiceTest.php
tests/Feature/DashboardTest.php
tests/Feature/ExampleTest.php
tests/Feature/ExpireInvoicesCommandTest.php
tests/Feature/FinancePayoutTest.php
tests/Feature/GoogleAuthTest.php
tests/Feature/InvoiceNotificationIntegrationTest.php
tests/Feature/LaunchChecklistPageTest.php
tests/Feature/ManualTransferNotificationTest.php
tests/Feature/ManualTransferTest.php
tests/Feature/MentorPortalTest.php
tests/Feature/NotificationTemplateAndConfigTest.php
tests/Feature/NotificationTemplateSeederTest.php
tests/Feature/PaymentShowTest.php
tests/Feature/PublicSiteTest.php
tests/Feature/ReportQrTest.php
tests/Feature/RoleDashboardAndNavigationTest.php
tests/Feature/Settings/ProfileUpdateTest.php
tests/Feature/Settings/SecurityTest.php
tests/Feature/StudentDashboardTest.php
tests/Feature/StudentOperationsTest.php
tests/Feature/XenditPaymentTest.php
```

## Storage Public Check

public/storage exists: false

```text
.gitignore
logo-aqila.png
```

## GREP HITS

```text
app/Http/Controllers/ReportVerificationController.php:32: 'gradeLevel' => $order instanceof Order ? $order->grade_level : '-',
app/Services/AdminVerificationService.php:162: if ($purpleVerified && $locked->purple_verified_at === null) {
app/Services/AdminVerificationService.php:163: $locked->purple_verified_at = now();
app/Services/AdminVerificationService.php:192: if ($locked->purple_verified_at !== null) {
app/Services/AdminVerificationService.php:194: 'purple_verified_at' => 'Cabang ini sudah memiliki verifikasi ungu.',
app/Services/AdminVerificationService.php:198: $locked->purple_verified_at = now();
app/Services/AdminVerificationService.php:229: $locked->purple_verified_at = null;
app/Services/AdminVerificationService.php:252: if ($locked->is_central) {
app/Services/AdminVerificationService.php:266: $locked->purple_verified_at = null;
app/Services/BookingService.php:108: if ($package->class_type === 'reguler') {
app/Services/BookingService.php:109: $branchClass = $this->reserveRegularSeat($package, $validated['branch_class_id'] ?? null);
app/Services/BookingService.php:112: } elseif ($package->class_type === 'privat') {
app/Services/BookingService.php:148: 'branch_class_id' => $branchClassId,
app/Services/BookingService.php:151: 'class_type' => $package->class_type,
app/Services/BookingService.php:152: 'grade_level' => $package->grade_level,
app/Services/BookingService.php:173: 'branch_class_id' => $branchClassId,
app/Services/BookingService.php:241: 'branch_class_id' => $input['branch_class_id'] ?? null,
app/Services/BookingService.php:253: 'branch_class_id' => ['nullable', 'integer', 'min:1'],
app/Services/BookingService.php:278: 'branch_class_id' => 'Pilih jadwal kelas reguler terlebih dahulu.',
app/Services/BookingService.php:288: 'branch_class_id' => 'Kelas reguler tidak ditemukan atau belum disetujui.',
app/Services/BookingService.php:294: 'branch_class_id' => 'Kelas reguler tidak sesuai dengan paket yang dipilih.',
app/Services/BookingService.php:305: 'branch_class_id' => 'Cabang untuk kelas reguler ini belum aktif.',
app/Services/BookingService.php:311: 'branch_class_id' => 'Kuota kelas reguler sudah penuh.',
app/Services/BookingService.php:376: ->where('is_central', true)
app/Services/LaunchReadinessService.php:168: ->where('is_central', true)
app/Services/MentorOperationsService.php:171: * @param  list<UploadedFile>  $photos
app/Services/MentorOperationsService.php:176: public function applyBranch(User $user, array $data, array $photos = []): Branch
app/Services/MentorOperationsService.php:188: 'photos' => $photos,
app/Services/MentorOperationsService.php:197: 'photos' => ['array', 'max:5'],
app/Services/MentorOperationsService.php:198: 'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
app/Services/MentorOperationsService.php:206: 'photos.max' => 'Maksimal 5 foto cabang.',
app/Services/MentorOperationsService.php:225: $storedPhotos = [];
app/Services/MentorOperationsService.php:226: foreach ($photos as $photo) {
app/Services/MentorOperationsService.php:227: $stored = $photo->store('branches/photos', 'public');
app/Services/MentorOperationsService.php:230: 'photos' => 'Gagal menyimpan foto cabang.',
app/Services/MentorOperationsService.php:233: $storedPhotos[] = $stored;
app/Services/MentorOperationsService.php:236: return DB::transaction(function () use ($profile, $validated, $storedPhotos): Branch {
app/Services/MentorOperationsService.php:250: 'is_central' => false,
app/Services/MentorOperationsService.php:256: 'photos' => $storedPhotos !== [] ? $storedPhotos : ($existing instanceof Branch ? $existing->photos : null),
app/Services/MentorOperationsService.php:260: 'purple_verified_at' => null,
app/Services/MentorOperationsService.php:321: if (! $package instanceof Package || ! $package->is_active || $package->class_type !== 'reguler') {
app/Services/MentorOperationsService.php:763: if ($order->class_type === 'privat') {
app/Services/PaymentSettlementService.php:213: if ($lockedOrder->class_type === 'reguler' && $lockedOrder->branch_class_id !== null) {
app/Services/PaymentSettlementService.php:216: ->find($lockedOrder->branch_class_id);
app/Models/Branch.php:13: * @property bool $is_central
app/Models/Branch.php:17: * @property string|null $google_maps_url
app/Models/Branch.php:20: * @property array<int, string>|null $photos
app/Models/Branch.php:24: * @property CarbonInterface|null $purple_verified_at
app/Models/Branch.php:32: 'is_central',
app/Models/Branch.php:36: 'google_maps_url',
app/Models/Branch.php:39: 'photos',
app/Models/Branch.php:43: 'purple_verified_at',
app/Models/Branch.php:50: 'is_central' => 'boolean',
app/Models/Branch.php:53: 'photos' => 'array',
app/Models/Branch.php:55: 'purple_verified_at' => 'datetime',
app/Models/Branch.php:86: $customUrl = $this->getAttribute('google_maps_url');
app/Models/ClassSession.php:13: * @property int|null $branch_class_id
app/Models/ClassSession.php:36: 'branch_class_id',
app/Models/Material.php:10: * @property string $grade_level
app/Models/Material.php:20: 'grade_level',
app/Models/Order.php:12: * @property string $class_type
app/Models/Order.php:13: * @property string $grade_level
app/Models/Order.php:27: 'branch_class_id',
app/Models/Order.php:30: 'class_type',
app/Models/Order.php:31: 'grade_level',
app/Models/Package.php:11: * @property string $class_type
app/Models/Package.php:12: * @property string $grade_level
app/Models/Package.php:26: 'class_type',
app/Models/Package.php:27: 'grade_level',
resources/views/pages/booking/⚡create.blade.php:63: $this->classType = in_array($draft['class_type'] ?? null, ['reguler', 'privat'], true)
resources/views/pages/booking/⚡create.blade.php:64: ? (string) $draft['class_type']
resources/views/pages/booking/⚡create.blade.php:66: $this->gradeLevel = in_array($draft['grade_level'] ?? null, ['TK', 'SD', 'SMP', 'SMA'], true)
resources/views/pages/booking/⚡create.blade.php:67: ? (string) $draft['grade_level']
resources/views/pages/booking/⚡create.blade.php:75: $this->branchClassId = isset($draft['branch_class_id']) && is_numeric($draft['branch_class_id'])
resources/views/pages/booking/⚡create.blade.php:76: ? (int) $draft['branch_class_id']
resources/views/pages/booking/⚡create.blade.php:120: $this->classType = $queriedPackage->class_type;
resources/views/pages/booking/⚡create.blade.php:121: $this->gradeLevel = $queriedPackage->grade_level;
resources/views/pages/booking/⚡create.blade.php:133: $this->classType = $selected->class_type;
resources/views/pages/booking/⚡create.blade.php:134: $this->gradeLevel = $selected->grade_level;
resources/views/pages/booking/⚡create.blade.php:197: $this->classType = $package->class_type;
resources/views/pages/booking/⚡create.blade.php:198: $this->gradeLevel = $package->grade_level;
resources/views/pages/booking/⚡create.blade.php:212: $this->resetErrorBag(['package_id', 'branch_class_id']);
resources/views/pages/booking/⚡create.blade.php:220: $this->resetErrorBag('branch_class_id');
resources/views/pages/booking/⚡create.blade.php:253: $this->classType = $package->class_type;
resources/views/pages/booking/⚡create.blade.php:254: $this->gradeLevel = $package->grade_level;
resources/views/pages/booking/⚡create.blade.php:267: $this->resetErrorBag(['package_id', 'branch_class_id']);
resources/views/pages/booking/⚡create.blade.php:278: $this->resetErrorBag(['package_id', 'branch_class_id']);
resources/views/pages/booking/⚡create.blade.php:588: ->orderBy('class_type')
resources/views/pages/booking/⚡create.blade.php:589: ->orderByRaw("CASE grade_level WHEN 'TK' THEN 1 WHEN 'SD' THEN 2 WHEN 'SMP' THEN 3 WHEN 'SMA' THEN 4 ELSE 5 END")
resources/views/pages/booking/⚡create.blade.php:602: ->where('class_type', $this->classType)
resources/views/pages/booking/⚡create.blade.php:603: ->where('grade_level', $this->gradeLevel)
resources/views/pages/booking/⚡create.blade.php:629: ->orderByDesc('is_central')
resources/views/pages/booking/⚡create.blade.php:698: ->where('is_central', true)
resources/views/pages/booking/⚡create.blade.php:873: 'class_type' => $this->classType,
resources/views/pages/booking/⚡create.blade.php:874: 'grade_level' => $this->gradeLevel,
resources/views/pages/booking/⚡create.blade.php:877: 'branch_class_id' => $this->branchClassId,
resources/views/pages/booking/⚡create.blade.php:928: $this->classType = $selected->class_type;
resources/views/pages/booking/⚡create.blade.php:929: $this->gradeLevel = $selected->grade_level;
resources/views/pages/booking/⚡create.blade.php:934: 'branch_class_id' => $selected->class_type === 'reguler' ? $this->branchClassId : null,
resources/views/pages/booking/⚡create.blade.php:935: 'mentor_id' => $selected->class_type === 'privat' ? $this->mentorId : null,
resources/views/pages/booking/⚡create.blade.php:939: 'student_address' => $selected->class_type === 'privat' ? $this->studentAddress : null,
resources/views/pages/booking/⚡create.blade.php:940: 'student_lat' => $selected->class_type === 'privat' ? $this->studentLat : null,
resources/views/pages/booking/⚡create.blade.php:941: 'student_lng' => $selected->class_type === 'privat' ? $this->studentLng : null,
resources/views/pages/booking/⚡create.blade.php:1007: <meta name="description" content="Daftar dan pesan les privat atau reguler Bimbel Aqila Persada di Semarang. Pilih jenjang TK, SD, SMP, atau SMA dan cek estimasi biaya secara langsung.">
resources/views/pages/booking/⚡create.blade.php:1011: <meta property="og:description" content="Daftar dan pesan les privat atau reguler Bimbel Aqila Persada di Semarang. Pilih jenjang TK, SD, SMP, atau SMA dan cek estimasi biaya secara langsung.">
resources/views/pages/booking/⚡create.blade.php:1076: 'bg-soft-lavender text-deep-violet' => $catalogPackage->class_type === 'privat',
resources/views/pages/booking/⚡create.blade.php:1077: 'bg-light-mint text-[#2f6e1f]' => $catalogPackage->class_type !== 'privat',
resources/views/pages/booking/⚡create.blade.php:1079: {{ ucfirst($catalogPackage->class_type) }}
resources/views/pages/booking/⚡create.blade.php:1084: <span>{{ __('Jenjang :grade', ['grade' => $catalogPackage->grade_level]) }}</span>
resources/views/pages/booking/⚡create.blade.php:1128: 'bg-soft-lavender text-deep-violet' => $lockedPackage->class_type === 'privat',
resources/views/pages/booking/⚡create.blade.php:1129: 'bg-light-mint text-[#2f6e1f]' => $lockedPackage->class_type !== 'privat',
resources/views/pages/booking/⚡create.blade.php:1131: {{ $lockedPackage->class_type === 'privat' ? __('Privat (Mentor ke Rumah)') : __('Reguler (di Cabang)') }}
resources/views/pages/booking/⚡create.blade.php:1134: {{ __('Jenjang :grade', ['grade' => $lockedPackage->grade_level]) }}
resources/views/pages/booking/⚡create.blade.php:1165: <flux:select wire:model.live="classType" label="{{ __('Jenis Kelas') }}" name="class_type">
resources/views/pages/booking/⚡create.blade.php:1170: <flux:select wire:model.live="gradeLevel" label="{{ __('Jenjang') }}" name="grade_level">
resources/views/pages/booking/⚡create.blade.php:1204: {{ $branch->name }}{{ $branch->is_central ? ' (Pusat)' : '' }}
resources/views/pages/booking/⚡create.blade.php:1216: <flux:select wire:model.live="branchClassId" label="{{ __('Jadwal Kelas Tersedia') }}" name="branch_class_id">
resources/views/pages/booking/⚡create.blade.php:1229: @error('branch_class_id')
resources/views/pages/branches/⚡index.blade.php:26: ->orderByDesc('is_central')
resources/views/pages/branches/⚡index.blade.php:27: ->orderByDesc('purple_verified_at')
resources/views/pages/branches/⚡index.blade.php:85: $barClass = $branch->purple_verified_at !== null
resources/views/pages/branches/⚡index.blade.php:87: : ($branch->is_central ? 'bg-deep-violet' : 'bg-aqila-purple/70');
resources/views/pages/branches/⚡index.blade.php:97: @if ($branch->is_central)
resources/views/pages/branches/⚡index.blade.php:102: @if ($branch->purple_verified_at !== null)
resources/views/pages/branches/⚡index.blade.php:131: &middot; {{ $branchClass->package->name }} ({{ $branchClass->package->grade_level }})
resources/views/pages/mentor/⚡branch.blade.php:39: public array $photos = [];
resources/views/pages/mentor/⚡branch.blade.php:115: ->where('class_type', 'reguler')
resources/views/pages/mentor/⚡branch.blade.php:117: ->orderBy('grade_level')
resources/views/pages/mentor/⚡branch.blade.php:132: /** @var list<UploadedFile> $uploadedPhotos */
resources/views/pages/mentor/⚡branch.blade.php:133: $uploadedPhotos = array_values(array_filter(
resources/views/pages/mentor/⚡branch.blade.php:134: $this->photos,
resources/views/pages/mentor/⚡branch.blade.php:150: $uploadedPhotos,
resources/views/pages/mentor/⚡branch.blade.php:166: $this->photos = [];
resources/views/pages/mentor/⚡branch.blade.php:293: @if ($branch->purple_verified_at !== null)
resources/views/pages/mentor/⚡branch.blade.php:322: @if (is_array($branch->photos) && $branch->photos !== [])
resources/views/pages/mentor/⚡branch.blade.php:324: @foreach ($branch->photos as $index => $photoPath)
resources/views/pages/mentor/⚡branch.blade.php:362: {{ $package->name }} ({{ $package->grade_level }})
resources/views/pages/mentor/⚡branch.blade.php:556: <label for="branch-photos" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Foto Lokasi Cabang (Maks 5 foto, JPG/PNG/WEBP)') }}</label>
resources/views/pages/mentor/⚡branch.blade.php:558: id="branch-photos"
resources/views/pages/mentor/⚡branch.blade.php:561: wire:model="photos"
resources/views/pages/mentor/⚡branch.blade.php:565: <p wire:loading wire:target="photos" class="mt-1.5 text-xs font-medium text-deep-violet">{{ __('Mengunggah foto...') }}</p>
resources/views/pages/mentor/⚡branch.blade.php:566: @error('photos') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
resources/views/pages/mentor/⚡branch.blade.php:567: @error('photos.*') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
resources/views/pages/mentor/⚡index.blade.php:257: @if ($branch->purple_verified_at !== null)
resources/views/pages/mentor/⚡index.blade.php:329: @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
resources/views/pages/mentor/⚡reports.blade.php:211: {{ $order->order_code }} — {{ $order->student?->name ?? 'Siswa' }} ({{ $order->package?->name ?? $order->grade_level }})
resources/views/pages/mentor/⚡sessions.blade.php:507: &bull; {{ ucfirst($order->class_type) }} ({{ $order->grade_level }})
resources/views/pages/mentor/⚡sessions.blade.php:511: @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
resources/views/pages/payment/⚡show.blade.php:375: <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Jenis & Jenjang') }}</dt>
resources/views/pages/payment/⚡show.blade.php:377: {{ $invoice->order?->class_type ?? '-' }} ({{ $invoice->order?->grade_level ?? '-' }})
resources/views/pages/payment/⚡show.blade.php:444: @if ($invoice->order?->class_type === 'privat' && $canViewPrivateAddress && filled($invoice->order->student_address))
resources/views/pages/student/⚡materials.blade.php:47: $gradeLevels = $paidOrders->pluck('grade_level')->unique()->values()->all();
resources/views/pages/student/⚡materials.blade.php:56: ->whereIn('grade_level', $gradeLevels);
resources/views/pages/student/⚡materials.blade.php:59: ->orderBy('grade_level')
resources/views/pages/student/⚡materials.blade.php:151: {{ __('Belum ada materi belajar yang dipublikasikan untuk paket/jenjang Anda.') }}
resources/views/pages/student/⚡materials.blade.php:165: {{ $material->grade_level }}
resources/views/pages/student/⚡sessions.blade.php:247: &bull; {{ ucfirst($session->order?->class_type ?? '-') }}
resources/views/pages/student/⚡tracking.blade.php:27: ->where('class_type', 'privat')
resources/views/pages/⚡home.blade.php:23: ->orderBy('class_type')
resources/views/pages/⚡home.blade.php:24: ->orderBy('grade_level')
resources/views/pages/⚡home.blade.php:378: $hasReguler = $this->packages->contains('class_type', 'reguler');
resources/views/pages/⚡home.blade.php:379: $hasPrivat = $this->packages->contains('class_type', 'privat');
resources/views/pages/⚡home.blade.php:591: Dimulai dari asesmen awal, trik praktis seperti perkalian 9 dengan jari, hingga persiapan UTBK-SNBT dan TKA untuk jenjang SMA.
resources/views/pages/⚡home.blade.php:660: {{-- 4. JENJANG PENDIDIKAN (Hairline Bento Grid) --}}
resources/views/pages/⚡home.blade.php:666: Jenjang Pendidikan
resources/views/pages/⚡home.blade.php:669: Layanan per Jenjang
resources/views/pages/⚡home.blade.php:733: Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
resources/views/pages/⚡home.blade.php:846: $isPrivate = $package->class_type === 'privat';
resources/views/pages/⚡home.blade.php:861: <span class="text-xs font-semibold text-ink-slate/60">{{ $package->grade_level }}</span>
resources/views/reports/verify.blade.php:32: <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/60">{{ __('Jenjang') }}</dt>
resources/js/booking-map.js:25: attribution: 'OpenFreeMap © OpenMapTiles, data from OpenStreetMap',
resources/js/booking-map.js:1233: this.originMapsUrl = detail.mapsUrl ?? null;
resources/js/tracking-map.js:28: attribution: 'Esri, HERE, Garmin, © OpenStreetMap contributors',
resources/js/tracking-map.js:37: attribution: 'Esri, HERE, Garmin, © OpenStreetMap contributors, and the GIS User Community',
```

### FILE: app/Models/Branch.php

php
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $mentor_id
 * @property string $name
 * @property bool $is_central
 * @property string $address
 * @property string $lat
 * @property string $lng
 * @property string|null $google_maps_url
 * @property int $capacity
 * @property string|null $schedule_note
 * @property array<int, string>|null $photos
 * @property string $status
 * @property string|null $rejection_reason
 * @property CarbonInterface|null $agreement_accepted_at
 * @property CarbonInterface|null $purple_verified_at
 * @property int|null $verified_by
 */
class Branch extends Model
{
    protected $fillable = [
        'mentor_id',
        'name',
        'is_central',
        'address',
        'lat',
        'lng',
        'google_maps_url',
        'capacity',
        'schedule_note',
        'photos',
        'status',
        'rejection_reason',
        'agreement_accepted_at',
        'purple_verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'is_central' => 'boolean',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'photos' => 'array',
            'agreement_accepted_at' => 'datetime',
            'purple_verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return HasMany<BranchClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }

    public function coordinatesString(): ?string
    {
        if (! is_numeric($this->lat) || ! is_numeric($this->lng)) {
            return null;
        }

        return number_format((float) $this->lat, 7, '.', '').','.number_format((float) $this->lng, 7, '.', '');
    }

    public function googleMapsUrl(): ?string
    {
        $customUrl = $this->getAttribute('google_maps_url');

        if (is_string($customUrl) && filled($customUrl)) {
            $trimmed = trim($customUrl);
            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true)) {
                return $trimmed;
            }
        }

        $coords = $this->coordinatesString();

        if ($coords === null) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($coords);
    }

    public function googleMapsDirectionsUrl(string $travelMode = 'two-wheeler'): ?string
    {
        $coords = $this->coordinatesString();

        if ($coords === null) {
            return null;
        }

        $allowedModes = ['driving', 'walking', 'bicycling', 'two-wheeler', 'transit'];
        $mode = in_array($travelMode, $allowedModes, true) ? $travelMode : 'two-wheeler';

        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($coords).'&travelmode='.rawurlencode($mode);
    }
}


### FILE: app/Models/BranchClass.php

php
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $branch_id
 * @property int $package_id
 * @property string $title
 * @property string $day_schedule
 * @property int $seat_capacity
 * @property int $seats_taken
 * @property string $status
 * @property string|null $rejection_reason
 * @property int|null $approved_by
 * @property CarbonInterface|null $approved_at
 */
class BranchClass extends Model
{
    protected $fillable = [
        'branch_id',
        'package_id',
        'title',
        'day_schedule',
        'seat_capacity',
        'seats_taken',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}


### FILE: app/Models/Package.php

php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property string $slug
 * @property string $class_type
 * @property string $grade_level
 * @property int $session_count
 * @property int $duration_minutes
 * @property int|null $quota_per_class
 * @property string $price
 * @property string|null $image_path
 * @property string|null $description
 * @property bool $is_active
 */
class Package extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'class_type',
        'grade_level',
        'session_count',
        'duration_minutes',
        'quota_per_class',
        'price',
        'image_path',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<BranchClass, $this>
     */
    public function branchClasses(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}


### FILE: app/Models/Order.php

php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $order_code
 * @property string $class_type
 * @property string $grade_level
 * @property string $base_price
 * @property string $discount_amount
 * @property string $total_amount
 * @property string $status
 * @property bool $is_legacy_data
 */
class Order extends Model
{
    protected $fillable = [
        'order_code',
        'student_id',
        'package_id',
        'branch_id',
        'branch_class_id',
        'mentor_id',
        'affiliate_id',
        'class_type',
        'grade_level',
        'student_address',
        'student_lat',
        'student_lng',
        'distance_km',
        'billable_km',
        'base_price',
        'distance_fee',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'total_sessions',
        'remaining_sessions',
        'status',
        'is_legacy_data',
    ];

    protected function casts(): array
    {
        return [
            'student_lat' => 'decimal:7',
            'student_lng' => 'decimal:7',
            'distance_km' => 'decimal:2',
            'base_price' => 'decimal:2',
            'distance_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'is_legacy_data' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<BranchClass, $this>
     */
    public function branchClass(): BelongsTo
    {
        return $this->belongsTo(BranchClass::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return HasMany<ClassSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function latestInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    /**
     * @return HasOne<AffiliateCommission, $this>
     */
    public function affiliateCommission(): HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    /**
     * @return HasMany<StudentReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}


### FILE: app/Models/MentorProfile.php

php
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $user_id
 * @property string $service_type
 * @property string|null $bio
 * @property string|null $address
 * @property string|null $home_lat
 * @property string|null $home_lng
 * @property int $service_radius_km
 * @property string|null $cv_path
 * @property string|null $certificate_path
 * @property string $status
 * @property string|null $rejection_reason
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 */
class MentorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'service_type',
        'bio',
        'address',
        'home_lat',
        'home_lng',
        'service_radius_km',
        'cv_path',
        'certificate_path',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'home_lat' => 'decimal:7',
            'home_lng' => 'decimal:7',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<Branch, $this>
     */
    public function branch(): HasOne
    {
        return $this->hasOne(Branch::class, 'mentor_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'mentor_id');
    }

    /**
     * @return HasMany<MentorPayout, $this>
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(MentorPayout::class, 'mentor_id');
    }
}


### FILE: app/Services/BookingService.php

php
<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const DEFAULT_MAX_OPEN_INVOICES = 3;

    public const DEFAULT_PAYMENT_DEADLINE_HOURS = 2;

    public function __construct(
        private readonly DistanceService $distanceService,
        private readonly NotificationTemplateService $notificationTemplateService,
    ) {}

    /**
     * Terbitkan pesanan, jadwal sesi mingguan, dan tagihan di dalam transaksi atomik.
     * Seluruh nominal uang, jarak, dan pajak dihitung ulang di server.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function createBooking(User $user, array $input): Invoice
    {
        $validated = $this->validateBaseInput($input);
        $normalizedPhoneWa = self::normalizeIndonesianPhone((string) $validated['phone_wa']);
        $firstSessionAt = CarbonImmutable::parse((string) $validated['scheduled_at']);

        if ($firstSessionAt->lte(now())) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'Jadwal sesi pertama harus di waktu yang akan datang.',
            ]);
        }

        $invoice = DB::transaction(function () use ($user, $validated, $normalizedPhoneWa, $firstSessionAt): Invoice {
            /** @var User $lockedUser */
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ($lockedUser->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun Anda sedang diblokir dan tidak dapat membuat pesanan baru.',
                ]);
            }

            $settings = $this->loadNumericSettings([
                'max_open_invoices_per_account' => self::DEFAULT_MAX_OPEN_INVOICES,
                'tax_percent' => 0.0,
                'payment_deadline_hours' => self::DEFAULT_PAYMENT_DEADLINE_HOURS,
            ]);

            $maxOpenInvoices = max(1, (int) $settings['max_open_invoices_per_account']);

            $openInvoicesCount = Invoice::query()
                ->where('student_id', $lockedUser->id)
                ->whereIn('status', [
                    InvoiceStatus::Pending->value,
                    InvoiceStatus::WaitingVerification->value,
                ])
                ->count();

            if ($openInvoicesCount >= $maxOpenInvoices) {
                throw ValidationException::withMessages([
                    'invoice_limit' => "Batas tagihan aktif tercapai ({$maxOpenInvoices} tagihan). Selesaikan pembayaran sebelumnya terlebih dahulu.",
                ]);
            }

            $package = Package::query()
                ->whereKey((int) $validated['package_id'])
                ->where('is_active', true)
                ->first();

            if (! $package instanceof Package) {
                throw ValidationException::withMessages([
                    'package_id' => 'Paket belajar tidak ditemukan atau sudah tidak aktif.',
                ]);
            }

            $branchId = null;
            $branchClassId = null;
            $mentorId = null;
            $studentAddress = null;
            $studentLat = null;
            $studentLng = null;
            $distanceKm = null;
            $billableKm = null;
            $distanceFee = 0.0;

            if ($package->class_type === 'reguler') {
                $branchClass = $this->reserveRegularSeat($package, $validated['branch_class_id'] ?? null);
                $branchId = $branchClass->branch_id;
                $branchClassId = $branchClass->id;
            } elseif ($package->class_type === 'privat') {
                $privateData = $this->resolvePrivateDistance($validated);
                $branchId = $privateData['branch_id'];
                $mentorId = $privateData['mentor_id'];
                $studentAddress = $privateData['student_address'];
                $studentLat = $privateData['student_lat'];
                $studentLng = $privateData['student_lng'];
                $distanceKm = $privateData['distance_km'];
                $billableKm = $privateData['billable_km'];
                $distanceFee = $privateData['distance_fee'];
            } else {
                throw ValidationException::withMessages([
                    'package_id' => 'Jenis kelas pada paket ini tidak valid.',
                ]);
            }

            $affiliateId = $this->resolveAffiliateId($lockedUser, $validated['affiliate_code'] ?? null);

            $basePrice = round((float) $package->price, 2);
            $discountAmount = 0.0;
            $subtotal = max(0.0, round($basePrice + $distanceFee - $discountAmount, 2));
            $taxPercent = max(0.0, $settings['tax_percent']);
            $taxAmount = round($subtotal * ($taxPercent / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $sessionCount = max(1, (int) $package->session_count);
            $deadlineHours = max(1, (int) $settings['payment_deadline_hours']);

            $lockedUser->phone_wa = $normalizedPhoneWa;
            $lockedUser->save();

            $order = Order::query()->create([
                'order_code' => $this->generateUniqueOrderCode(),
                'student_id' => $lockedUser->id,
                'package_id' => $package->id,
                'branch_id' => $branchId,
                'branch_class_id' => $branchClassId,
                'mentor_id' => $mentorId,
                'affiliate_id' => $affiliateId,
                'class_type' => $package->class_type,
                'grade_level' => $package->grade_level,
                'student_address' => $studentAddress,
                'student_lat' => $studentLat,
                'student_lng' => $studentLng,
                'distance_km' => $distanceKm,
                'billable_km' => $billableKm,
                'base_price' => number_format($basePrice, 2, '.', ''),
                'distance_fee' => number_format($distanceFee, 2, '.', ''),
                'discount_amount' => number_format($discountAmount, 2, '.', ''),
                'tax_amount' => number_format($taxAmount, 2, '.', ''),
                'total_amount' => number_format($totalAmount, 2, '.', ''),
                'total_sessions' => $sessionCount,
                'remaining_sessions' => $sessionCount,
                'status' => 'awaiting_payment',
                'is_legacy_data' => false,
            ]);

            for ($sessionNumber = 1; $sessionNumber <= $sessionCount; $sessionNumber++) {
                ClassSession::query()->create([
                    'order_id' => $order->id,
                    'mentor_id' => $mentorId,
                    'branch_class_id' => $branchClassId,
                    'session_number' => $sessionNumber,
                    'scheduled_at' => $firstSessionAt->addWeeks($sessionNumber - 1),
                    'mentor_response' => 'pending',
                    'status' => 'scheduled',
                ]);
            }

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->generateUniqueInvoiceNumber(),
                'order_id' => $order->id,
                'student_id' => $lockedUser->id,
                'amount' => number_format($totalAmount, 2, '.', ''),
                'status' => InvoiceStatus::Pending,
                'payment_deadline_at' => now()->addHours($deadlineHours),
            ]);

            return $invoice->load(['order.sessions', 'order.package', 'order.branch', 'order.branchClass', 'order.mentor', 'order.affiliate', 'student']);
        });

        try {
            $this->notificationTemplateService->sendInvoiceEmail(
                NotificationTemplateService::INVOICE_CREATED_EMAIL,
                $invoice,
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $invoice;
    }

    /**
     * Validasi dan normalisasi nomor WhatsApp Indonesia ke format 628xxxxxxxxx.
     *
     * @throws ValidationException
     */
    public static function normalizeIndonesianPhone(string $phone): string
    {
        $sanitized = preg_replace('/[\s\-\.\(\)]+/', '', trim($phone)) ?? '';

        if (! preg_match('/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', $sanitized)) {
            throw ValidationException::withMessages([
                'phone_wa' => 'Nomor WhatsApp Indonesia tidak valid. Gunakan format seperti 081234567890 atau +6281234567890.',
            ]);
        }

        if (str_starts_with($sanitized, '+62')) {
            return substr($sanitized, 1);
        }

        if (str_starts_with($sanitized, '0')) {
            return '62'.substr($sanitized, 1);
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateBaseInput(array $input): array
    {
        $allowedInput = [
            'package_id' => $input['package_id'] ?? null,
            'branch_class_id' => $input['branch_class_id'] ?? null,
            'mentor_id' => $input['mentor_id'] ?? null,
            'affiliate_code' => $input['affiliate_code'] ?? null,
            'phone_wa' => $input['phone_wa'] ?? null,
            'scheduled_at' => $input['scheduled_at'] ?? null,
            'student_address' => $input['student_address'] ?? null,
            'student_lat' => $input['student_lat'] ?? null,
            'student_lng' => $input['student_lng'] ?? null,
        ];

        $validator = Validator::make($allowedInput, [
            'package_id' => ['required', 'integer', 'min:1'],
            'branch_class_id' => ['nullable', 'integer', 'min:1'],
            'mentor_id' => ['nullable', 'integer', 'min:1'],
            'affiliate_code' => ['nullable', 'string', 'max:32'],
            'phone_wa' => ['required', 'string', 'max:30'],
            'scheduled_at' => ['required', 'date'],
            'student_address' => ['nullable', 'string', 'max:1000'],
            'student_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'student_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'package_id.required' => 'Pilih paket belajar terlebih dahulu.',
            'phone_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'scheduled_at.required' => 'Jadwal sesi pertama wajib dipilih.',
            'scheduled_at.date' => 'Format jadwal sesi pertama tidak valid.',
        ]);

        return $validator->validate();
    }

    /**
     * @throws ValidationException
     */
    private function reserveRegularSeat(Package $package, mixed $rawBranchClassId): BranchClass
    {
        if (! is_numeric($rawBranchClassId)) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Pilih jadwal kelas reguler terlebih dahulu.',
            ]);
        }

        $branchClass = BranchClass::query()
            ->lockForUpdate()
            ->find((int) $rawBranchClassId);

        if (! $branchClass instanceof BranchClass || $branchClass->status !== 'approved') {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Kelas reguler tidak ditemukan atau belum disetujui.',
            ]);
        }

        if ($branchClass->package_id !== $package->id) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Kelas reguler tidak sesuai dengan paket yang dipilih.',
            ]);
        }

        $branch = Branch::query()
            ->whereKey($branchClass->branch_id)
            ->where('status', 'approved')
            ->first();

        if (! $branch instanceof Branch) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Cabang untuk kelas reguler ini belum aktif.',
            ]);
        }

        if ($branchClass->seats_taken >= $branchClass->seat_capacity) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Kuota kelas reguler sudah penuh.',
            ]);
        }

        $branchClass->seats_taken += 1;
        $branchClass->save();

        return $branchClass;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     branch_id: int|null,
     *     mentor_id: int|null,
     *     student_address: string,
     *     student_lat: string,
     *     student_lng: string,
     *     distance_km: string,
     *     billable_km: int,
     *     distance_fee: float,
     * }
     *
     * @throws ValidationException
     */
    private function resolvePrivateDistance(array $validated): array
    {
        $address = trim((string) ($validated['student_address'] ?? ''));
        $rawLat = $validated['student_lat'] ?? null;
        $rawLng = $validated['student_lng'] ?? null;

        if ($address === '' || ! is_numeric($rawLat) || ! is_numeric($rawLng)) {
            throw ValidationException::withMessages([
                'student_address' => 'Alamat lengkap dan titik lokasi peta wajib diisi untuk kelas Privat.',
            ]);
        }

        $studentLat = (float) $rawLat;
        $studentLng = (float) $rawLng;

        $branchId = null;
        $mentorId = null;
        $originLat = null;
        $originLng = null;
        $maxRadiusKm = null;

        if (isset($validated['mentor_id']) && is_numeric($validated['mentor_id'])) {
            $mentor = MentorProfile::query()
                ->whereKey((int) $validated['mentor_id'])
                ->where('status', 'approved')
                ->whereIn('service_type', ['privat', 'keduanya'])
                ->first();

            if (! $mentor instanceof MentorProfile || $mentor->home_lat === null || $mentor->home_lng === null) {
                throw ValidationException::withMessages([
                    'mentor_id' => 'Koordinat mentor privat yang dipilih belum tersedia atau mentor belum disetujui.',
                ]);
            }

            $mentorId = $mentor->id;
            $originLat = (float) $mentor->home_lat;
            $originLng = (float) $mentor->home_lng;
            $maxRadiusKm = $mentor->service_radius_km;
        } else {
            $centralBranch = Branch::query()
                ->where('is_central', true)
                ->where('status', 'approved')
                ->first();

            if (
                ! $centralBranch instanceof Branch
                || ! is_numeric($centralBranch->lat)
                || ! is_numeric($centralBranch->lng)
            ) {
                throw ValidationException::withMessages([
                    'student_address' => 'Cabang pusat aktif atau koordinatnya belum tersedia sebagai titik asal perhitungan jarak kelas Privat.',
                ]);
            }

            $branchId = $centralBranch->id;
            $originLat = (float) $centralBranch->lat;
            $originLng = (float) $centralBranch->lng;
        }

        $distance = $this->distanceService->calculate($originLat, $originLng, $studentLat, $studentLng);

        if ($maxRadiusKm !== null && $maxRadiusKm > 0 && $distance['distance_km'] > $maxRadiusKm) {
            $formattedDistance = number_format($distance['distance_km'], 2, ',', '.');

            throw ValidationException::withMessages([
                'student_address' => "Lokasi siswa ({$formattedDistance} km) berada di luar radius layanan mentor ({$maxRadiusKm} km).",
            ]);
        }

        return [
            'branch_id' => $branchId,
            'mentor_id' => $mentorId,
            'student_address' => $address,
            'student_lat' => number_format($studentLat, 7, '.', ''),
            'student_lng' => number_format($studentLng, 7, '.', ''),
            'distance_km' => number_format($distance['distance_km'], 2, '.', ''),
            'billable_km' => $distance['billable_km'],
            'distance_fee' => $distance['distance_fee'],
        ];
    }

    /**
     * @throws ValidationException
     */
    private function resolveAffiliateId(User $student, mixed $rawCode): ?int
    {
        $code = Str::upper(trim((string) ($rawCode ?? '')));

        if ($code === '') {
            return null;
        }

        $affiliate = Affiliate::query()
            ->where('referral_code', $code)
            ->first();

        if (! $affiliate instanceof Affiliate || $affiliate->status !== 'approved') {
            throw ValidationException::withMessages([
                'affiliate_code' => 'Kode afiliator tidak valid atau belum disetujui.',
            ]);
        }

        if ($affiliate->user_id === $student->id) {
            throw ValidationException::withMessages([
                'affiliate_code' => 'Tidak dapat menggunakan kode afiliator milik sendiri.',
            ]);
        }

        return $affiliate->id;
    }

    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }

    private function generateUniqueInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Invoice::query()->where('invoice_number', $number)->exists());

        return $number;
    }

    /**
     * @param  array<string, float>  $defaults
     * @return array<string, float>
     */
    private function loadNumericSettings(array $defaults): array
    {
        $values = Setting::query()
            ->whereIn('key', array_keys($defaults))
            ->pluck('value', 'key');

        $resolved = [];

        foreach ($defaults as $key => $default) {
            $raw = $values->get($key);
            $resolved[$key] = ($raw === null || $raw === '' || ! is_numeric($raw))
                ? $default
                : (float) $raw;
        }

        return $resolved;
    }
}


### FILE: app/Services/PublicContentService.php

php
<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\FaqTestimonial;
use App\Models\Post;
use App\Models\SitePage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class PublicContentService
{
    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function publishedPosts(int $perPage = 9, ?string $category = null): LengthAwarePaginator
    {
        $safePerPage = max(1, min($perPage, 50));
        $cleanCategory = is_string($category) ? trim($category) : '';

        $query = Post::query()
            ->with('author')
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($cleanCategory !== '') {
            $query->where('category', $cleanCategory);
        }

        return $query->paginate($safePerPage)->withQueryString();
    }

    /**
     * @return Collection<int, Post>
     */
    public function latestPublishedPosts(int $limit = 3): Collection
    {
        $safeLimit = max(1, min($limit, 24));

        return Post::query()
            ->with('author')
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return list<string>
     */
    public function publishedCategories(): array
    {
        $rows = Post::query()
            ->published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $categories = [];

        foreach ($rows as $category) {
            if (is_string($category) && trim($category) !== '') {
                $categories[] = $category;
            }
        }

        return $categories;
    }

    public function findPublishedPostBySlug(string $slug): ?Post
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return null;
        }

        return Post::query()
            ->with('author')
            ->published()
            ->where('slug', $cleanSlug)
            ->first();
    }

    public function findPublishedPageBySlug(string $slug): ?SitePage
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return null;
        }

        return SitePage::query()
            ->published()
            ->where('slug', $cleanSlug)
            ->first();
    }

    /**
     * @return Collection<int, SitePage>
     */
    public function publishedFooterPages(int $limit = 6): Collection
    {
        $safeLimit = max(1, min($limit, 20));

        return SitePage::query()
            ->published()
            ->orderBy('title')
            ->orderBy('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    public function publishedFaqs(int $limit = 20): Collection
    {
        $safeLimit = max(1, min($limit, 100));

        return FaqTestimonial::query()
            ->published()
            ->ofType('faq')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    public function publishedTestimonials(int $limit = 12): Collection
    {
        $safeLimit = max(1, min($limit, 100));

        return FaqTestimonial::query()
            ->published()
            ->ofType('testimonial')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return Collection<int, Announcement>
     */
    public function activeAnnouncements(int $limit = 3): Collection
    {
        $safeLimit = max(1, min($limit, 10));

        return Announcement::query()
            ->currentlyActive()
            ->orderByDesc('id')
            ->limit($safeLimit)
            ->get();
    }

    public function resolvePublicImageUrl(?string $path): ?string
    {
        $clean = is_string($path) ? trim($path) : '';

        if ($clean === '') {
            return null;
        }

        if (str_starts_with($clean, 'https://') || str_starts_with($clean, 'http://')) {
            return $clean;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($clean)) {
            return null;
        }

        return $disk->url($clean);
    }
}


### FILE: app/Http/Controllers/SitemapController.php

php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SitePage;
use Illuminate\Http\Response;

class SitemapController
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('branches.index'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('booking.create'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('blog.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('faq.index'), 'changefreq' => 'weekly', 'priority' => '0.7'],
        ];

        $posts = Post::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        foreach ($posts as $post) {
            $lastmod = $post->updated_at ?? $post->published_at;
            $urls[] = [
                'loc' => route('blog.show', $post->slug),
                'lastmod' => $lastmod?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        $pages = SitePage::query()
            ->published()
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        foreach ($pages as $page) {
            $urls[] = [
                'loc' => route('page.show', $page->slug),
                'lastmod' => $page->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $item) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.$this->escapeXml((string) $item['loc'])."</loc>\n";

            if (! empty($item['lastmod'])) {
                $xml .= '    <lastmod>'.$this->escapeXml((string) $item['lastmod'])."</lastmod>\n";
            }

            $xml .= '    <changefreq>'.$this->escapeXml((string) $item['changefreq'])."</changefreq>\n";
            $xml .= '    <priority>'.$this->escapeXml((string) $item['priority'])."</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}


### FILE: resources/views/components/auth-header.blade.php

php
@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1.5 text-center">
    <h1 class="text-2xl font-extrabold tracking-tight text-ink-slate">{{ $title }}</h1>
    <p class="text-sm leading-relaxed text-ink-slate/70">{{ $description }}</p>
</div>


### FILE: resources/views/components/filament-login-footer.blade.php

php
<div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid #ebe5f0;text-align:center;font-size:0.8125rem;">
    <a href="{{ route('home') }}" style="color:#6b2380;font-weight:600;text-decoration:none;">
        &larr; Kembali ke situs utama
    </a>
</div>


### FILE: resources/views/components/filament-login-header.blade.php

php
<div style="margin-bottom:1rem;display:flex;align-items:center;justify-content:center;">
    <span style="display:inline-flex;align-items:center;gap:0.4rem;border-radius:9999px;border:1px solid #e6d1ee;background:#f8f2fa;padding:0.25rem 0.7rem;font-size:0.75rem;font-weight:600;color:#6b2380;">
        <span style="width:0.4rem;height:0.4rem;border-radius:9999px;background:#2f8a1e;"></span>
        Area khusus pemilik &amp; staf Aqila Persada
    </span>
</div>


### FILE: resources/views/components/mentor-nav.blade.php

php
@php
    $links = [
        ['label' => 'Ringkasan', 'route' => 'mentor.dashboard'],
        ['label' => 'Profil & Dokumen', 'route' => 'mentor.profile'],
        ['label' => 'Jadwal & Sesi', 'route' => 'mentor.sessions'],
        ['label' => 'Cabang & Kelas', 'route' => 'mentor.branch'],
        ['label' => 'Rapor QR', 'route' => 'mentor.reports'],
        ['label' => 'Pencairan', 'route' => 'mentor.payouts'],
    ];
@endphp

<nav aria-label="{{ __('Menu Portal Mentor') }}" class="flex flex-wrap gap-2 rounded-2xl border border-muted-border bg-white p-2 shadow-xs">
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


### FILE: resources/views/components/student-nav.blade.php

php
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


### FILE: resources/views/flux/icon/layout-grid.blade.php

php
{{-- Solar Icons bold-duotone: widget-2 --}}

@props([
    'variant' => 'outline',
])

@php
    $classes = Flux::classes('shrink-0')->add(
        match ($variant) {
            'outline' => '[:where(&)]:size-6',
            'solid' => '[:where(&)]:size-6',
            'mini' => '[:where(&)]:size-5',
            'micro' => '[:where(&)]:size-4',
            default => '[:where(&)]:size-6',
        },
    );

    $bag = $attributes->class((string) $classes)->merge([
        'aria-hidden' => 'true',
        'data-flux-icon' => '',
        'data-slot' => 'icon',
    ]);

    $svgClass = (string) ($bag->get('class') ?? '');
    $svgAttrs = [];

    foreach ($bag->except('class')->getAttributes() as $key => $value) {
        if ($value !== null && $value !== false) {
            $svgAttrs[$key] = $value === true ? $key : (string) $value;
        }
    }
@endphp

{!! svg('solar-bold-duotone-widget-2', $svgClass, $svgAttrs)->toHtml() !!}


### FILE: resources/views/flux/icon/map-pin.blade.php

php
{{-- Solar Icons bold-duotone: map-point --}}

@props([
    'variant' => 'outline',
])

@php
    $classes = Flux::classes('shrink-0')->add(
        match ($variant) {
            'outline' => '[:where(&)]:size-6',
            'solid' => '[:where(&)]:size-6',
            'mini' => '[:where(&)]:size-5',
            'micro' => '[:where(&)]:size-4',
            default => '[:where(&)]:size-6',
        },
    );

    $bag = $attributes->class((string) $classes)->merge([
        'aria-hidden' => 'true',
        'data-flux-icon' => '',
        'data-slot' => 'icon',
    ]);

    $svgClass = (string) ($bag->get('class') ?? '');
    $svgAttrs = [];

    foreach ($bag->except('class')->getAttributes() as $key => $value) {
        if ($value !== null && $value !== false) {
            $svgAttrs[$key] = $value === true ? $key : (string) $value;
        }
    }
@endphp

{!! svg('solar-bold-duotone-map-point', $svgClass, $svgAttrs)->toHtml() !!}


### FILE: resources/views/flux/navlist/group.blade.php

php
@props([
    'expandable' => false,
    'expanded' => true,
    'heading' => null,
])

<?php if ($expandable && $heading): ?>

<ui-disclosure
    {{ $attributes->class('group/disclosure') }}
    @if ($expanded === true) open @endif
    data-flux-navlist-group
>
    <button
        type="button"
        class="group/disclosure-button mb-[2px] flex h-10 w-full items-center rounded-lg text-zinc-500 hover:bg-zinc-800/5 hover:text-zinc-800 lg:h-8 dark:text-white/80 dark:hover:bg-white/[7%] dark:hover:text-white"
    >
        <div class="ps-3 pe-4">
            <flux:icon.chevron-down class="hidden size-3! group-data-open/disclosure-button:block" />
            <flux:icon.chevron-right class="block size-3! group-data-open/disclosure-button:hidden" />
        </div>

        <span class="text-sm font-medium leading-none">{{ $heading }}</span>
    </button>

    <div class="relative hidden space-y-[2px] ps-7 data-open:block" @if ($expanded === true) data-open @endif>
        <div class="absolute inset-y-[3px] start-0 ms-4 w-px bg-zinc-200 dark:bg-white/30"></div>

        {{ $slot }}
    </div>
</ui-disclosure>

<?php elseif ($heading): ?>

<div {{ $attributes->class('block space-y-[2px]') }}>
    <div class="px-1 py-2">
        <div class="text-xs leading-none text-zinc-400">{{ $heading }}</div>
    </div>

    <div>
        {{ $slot }}
    </div>
</div>

<?php else: ?>

<div {{ $attributes->class('block space-y-[2px]') }}>
    {{ $slot }}
</div>

<?php endif; ?>


### FILE: resources/views/layouts/app.blade.php

php
<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>


### FILE: resources/views/layouts/app/header.blade.php

php
@php
    $user = auth()->user();
    $isMentor = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
    $isAdmin = $user !== null && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <flux:header container class="border-b border-muted-border bg-white/95 backdrop-blur-md">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:navbar.item>
                <flux:navbar.item icon="plus-circle" :href="route('booking.create')" :current="request()->routeIs('booking.create')" wire:navigate>
                    {{ __('Pesan Kelas') }}
                </flux:navbar.item>
                <flux:navbar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.*')" wire:navigate>
                    {{ __('Area Siswa') }}
                </flux:navbar.item>
                @if ($isMentor)
                    <flux:navbar.item icon="user-circle" :href="route('mentor.dashboard')" :current="request()->routeIs('mentor.*')" wire:navigate>
                        {{ __('Portal Mentor') }}
                    </flux:navbar.item>
                @endif
                @if ($isAdmin)
                    <flux:navbar.item icon="shield-check" :href="url('/admin')">
                        {{ __('Panel Admin') }}
                    </flux:navbar.item>
                @endif
            </flux:navbar>

            <flux:spacer />

            <flux:navbar class="me-1.5 space-x-0.5 rtl:space-x-reverse py-0!">
                <flux:tooltip :content="__('Beranda Publik')" position="bottom">
                    <flux:navbar.item class="!h-10 [&>div>svg]:size-5" icon="globe-alt" :href="route('home')" :label="__('Beranda Publik')" wire:navigate />
                </flux:tooltip>
                <flux:tooltip :content="__('Cabang & Jadwal')" position="bottom">
                    <flux:navbar.item class="h-10 max-lg:hidden [&>div>svg]:size-5" icon="building-office-2" :href="route('branches.index')" :label="__('Cabang & Jadwal')" wire:navigate />
                </flux:tooltip>
            </flux:navbar>

            @if ($user !== null)
                <x-desktop-user-menu :name="$user->name" />
            @endif
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar collapsible="mobile" sticky class="lg:hidden border-e border-muted-border bg-white shadow-xs">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Utama')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="plus-circle" :href="route('booking.create')" :current="request()->routeIs('booking.create')" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.*')" wire:navigate>
                        {{ __('Area Siswa') }}
                    </flux:sidebar.item>
                    @if ($isMentor)
                        <flux:sidebar.item icon="user-circle" :href="route('mentor.dashboard')" :current="request()->routeIs('mentor.*')" wire:navigate>
                            {{ __('Portal Mentor') }}
                        </flux:sidebar.item>
                    @endif
                    @if ($isAdmin)
                        <flux:sidebar.item icon="shield-check" :href="url('/admin')">
                            {{ __('Panel Admin') }}
                        </flux:sidebar.item>
                    @endif
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="globe-alt" :href="route('home')" wire:navigate>
                    {{ __('Beranda Publik') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="building-office-2" :href="route('branches.index')" wire:navigate>
                    {{ __('Cabang & Jadwal') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="newspaper" :href="route('blog.index')" wire:navigate>
                    {{ __('Blog & Artikel') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="question-mark-circle" :href="route('faq.index')" wire:navigate>
                    {{ __('FAQ & Testimoni') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>
        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


### FILE: resources/views/layouts/app/sidebar.blade.php

php
@php
    $user = auth()->user();
    $isMentor = $user !== null && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
    $isAdmin = $user !== null && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-muted-border bg-white shadow-xs">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Utama')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="plus-circle" :href="route('booking.create')" :current="request()->routeIs('booking.create')" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Area Siswa')" class="grid">
                    <flux:sidebar.item icon="academic-cap" :href="route('student.dashboard')" :current="request()->routeIs('student.dashboard')" wire:navigate>
                        {{ __('Ringkasan Siswa') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('student.sessions')" :current="request()->routeIs('student.sessions')" wire:navigate>
                        {{ __('Jadwal & Sesi') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="document-text" :href="route('student.invoices')" :current="request()->routeIs('student.invoices')" wire:navigate>
                        {{ __('Tagihan Saya') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="book-open" :href="route('student.materials')" :current="request()->routeIs('student.materials')" wire:navigate>
                        {{ __('Materi & Rapor QR') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="map-pin" :href="route('student.tracking')" :current="request()->routeIs('student.tracking')" wire:navigate>
                        {{ __('Lacak Mentor') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="chat-bubble-left-right" :href="route('student.complaints')" :current="request()->routeIs('student.complaints')" wire:navigate>
                        {{ __('Keluhan & Bantuan') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="users" :href="route('student.affiliate')" :current="request()->routeIs('student.affiliate')" wire:navigate>
                        {{ __('Program Afiliator') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @if ($isMentor)
                    <flux:sidebar.group :heading="__('Portal Mentor')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('mentor.dashboard')" :current="request()->routeIs('mentor.dashboard')" wire:navigate>
                            {{ __('Ringkasan Mentor') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="user-circle" :href="route('mentor.profile')" :current="request()->routeIs('mentor.profile')" wire:navigate>
                            {{ __('Profil & Dokumen') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar-days" :href="route('mentor.sessions')" :current="request()->routeIs('mentor.sessions')" wire:navigate>
                            {{ __('Jadwal & Sesi') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="building-office-2" :href="route('mentor.branch')" :current="request()->routeIs('mentor.branch')" wire:navigate>
                            {{ __('Cabang Mandiri') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="qr-code" :href="route('mentor.reports')" :current="request()->routeIs('mentor.reports')" wire:navigate>
                            {{ __('Rapor QR Siswa') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="banknotes" :href="route('mentor.payouts')" :current="request()->routeIs('mentor.payouts')" wire:navigate>
                            {{ __('Pencairan Honor') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif

                @if ($isAdmin)
                    <flux:sidebar.group :heading="__('Admin Pusat')" class="grid">
                        <flux:sidebar.item icon="shield-check" :href="url('/admin')">
                            {{ __('Panel Admin') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="globe-alt" :href="route('home')" wire:navigate>
                    {{ __('Beranda Publik') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="building-office-2" :href="route('branches.index')" wire:navigate>
                    {{ __('Cabang & Jadwal') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="newspaper" :href="route('blog.index')" wire:navigate>
                    {{ __('Blog & Artikel') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="question-mark-circle" :href="route('faq.index')" wire:navigate>
                    {{ __('FAQ & Testimoni') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-muted-border bg-white/95 backdrop-blur-md lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Pengaturan') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Keluar') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


### FILE: resources/views/layouts/auth.blade.php

php
<x-layouts::auth.simple :title="$title ?? null">
    {{ $slot }}
</x-layouts::auth.simple>


### FILE: resources/views/layouts/auth/card.blade.php

php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f6f4f8] font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        <div
            class="relative flex min-h-svh flex-col items-center justify-center px-5 py-10 sm:px-8"
            style="background-image: linear-gradient(to right, rgba(107,35,128,0.04) 1px, transparent 1px), linear-gradient(to bottom, rgba(107,35,128,0.04) 1px, transparent 1px); background-size: 36px 36px;"
        >
            <div class="relative flex w-full max-w-[440px] flex-col gap-6">
                <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 text-ink-slate transition hover:opacity-85" wire:navigate>
                    <span class="flex size-11 shrink-0 items-center justify-center">
                        <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                    </span>
                    <span class="font-display text-lg font-bold tracking-tight text-ink-slate">{{ config('app.name', 'Aqila Persada') }}</span>
                </a>

                <div class="overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white shadow-[0_1px_2px_rgba(30,27,36,0.04),0_14px_34px_-14px_rgba(43,19,53,0.14)]">
                    <div class="px-7 py-8 sm:px-9">{{ $slot }}</div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


### FILE: resources/views/layouts/auth/simple.blade.php

php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f6f4f8] font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        <div
            class="relative flex min-h-svh flex-col items-center justify-center px-5 py-10 sm:px-8"
            style="background-image: linear-gradient(to right, rgba(107,35,128,0.04) 1px, transparent 1px), linear-gradient(to bottom, rgba(107,35,128,0.04) 1px, transparent 1px); background-size: 36px 36px;"
        >
            <div class="relative flex w-full max-w-[440px] flex-col gap-6">
                <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 text-ink-slate transition hover:opacity-85" wire:navigate>
                    <span class="flex size-11 shrink-0 items-center justify-center">
                        <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="font-display text-lg font-bold tracking-tight text-ink-slate">{{ config('app.name', 'Aqila Persada') }}</span>
                        <span class="text-xs font-medium text-ink-slate/60">Bimbingan Belajar TK, SD, SMP &amp; SMA</span>
                    </span>
                </a>

                <div class="overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white shadow-[0_1px_2px_rgba(30,27,36,0.04),0_14px_34px_-14px_rgba(43,19,53,0.14)]">
                    <div class="flex flex-col gap-6 p-7 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>

                <div class="text-center">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-slate/65 transition hover:text-deep-violet" wire:navigate>
                        <span aria-hidden="true">&larr;</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


### FILE: resources/views/layouts/auth/split.blade.php

php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f6f4f8] font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        <div class="relative grid min-h-dvh flex-col items-center justify-center lg:max-w-none lg:grid-cols-2">
            <div class="relative hidden h-full flex-col justify-between border-r border-white/10 bg-[#2b1335] p-12 text-white lg:flex">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-white transition hover:opacity-90" wire:navigate>
                    <span class="flex size-10 shrink-0 items-center justify-center">
                        <x-app-logo-icon variant="on-purple" class="size-full scale-[1.1] object-contain" />
                    </span>
                    <span class="font-display text-lg font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                </a>

                <div class="max-w-md space-y-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b9f0a8]">Portal Belajar Resmi</p>
                    <p class="font-display text-3xl font-bold leading-[1.18] tracking-tight text-white">
                        Pendampingan belajar terarah untuk TK, SD, SMP, dan SMA bersama mentor terverifikasi.
                    </p>
                    <div class="h-px w-16 bg-white/25"></div>
                    <p class="text-sm leading-relaxed text-white/75">
                        Atur jadwal les privat atau kelas reguler, pantau sesi dan rapor digital dalam satu akun.
                    </p>
                </div>

                <p class="text-xs text-white/55">&copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }} &middot; Semarang</p>
            </div>

            <div class="w-full px-5 py-10 sm:px-8 lg:p-12">
                <div class="mx-auto flex w-full max-w-[420px] flex-col justify-center gap-6">
                    <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 text-ink-slate lg:hidden" wire:navigate>
                        <span class="flex size-10 shrink-0 items-center justify-center">
                            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="font-display text-lg font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                    </a>

                    <div class="overflow-hidden rounded-2xl border border-muted-border bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.04),0_14px_34px_-14px_rgba(43,19,53,0.12)] sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


### FILE: resources/views/layouts/public.blade.php

php
@php
    $publicContent = app(\App\Services\PublicContentService::class);
    $activeAnnouncements = $publicContent->activeAnnouncements(2);
    $footerPages = $publicContent->publishedFooterPages(6);

    // Contoh key — sesuaikan dengan key asli di tabel settings.
    $siteSettings = \App\Models\Setting::valuesFor([
        'contact_whatsapp',
        'contact_address',
        'contact_hours',
    ]);
    $footerWhatsappDigits = \App\Models\Setting::normalizeWhatsappDigits($siteSettings['contact_whatsapp'] ?? null);
    $footerWhatsappUrl = $footerWhatsappDigits !== null
        ? 'https://wa.me/'.$footerWhatsappDigits.'?text='.rawurlencode('Halo Bimbel Aqila Persada, saya ingin bertanya tentang les privat atau reguler.')
        : null;
    $footerAddress = $siteSettings['contact_address'] ?? null;
    $footerHours = $siteSettings['contact_hours'] ?? null;

    $authUser = auth()->user();
    $showMentorLink = $authUser !== null && ($authUser->hasRole('mentor') || $authUser->mentorProfile()->exists());
    $showAdminLink = $authUser !== null && ! $authUser->isBlocked() && $authUser->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="aqila-public flex min-h-screen flex-col bg-lavender-gray font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        @php
            $marqueeItems = $activeAnnouncements->isNotEmpty()
                ? $activeAnnouncements->map(fn ($announcement): array => [
                    'badgeLabel' => match ($announcement->style) {
                        'promo' => 'Promo',
                        'warning' => 'Info Penting',
                        default => 'Pengumuman',
                    },
                    'badgeClasses' => match ($announcement->style) {
                        'promo' => 'bg-persada-green text-ink-slate',
                        'warning' => 'bg-amber-300 text-ink-slate',
                        default => 'bg-light-mint text-ink-slate',
                    },
                    'dotClasses' => 'bg-deep-violet',
                    'message' => $announcement->message,
                ])->all()
                : [[
                    'badgeLabel' => 'Bimbel Aqila Persada',
                    'badgeClasses' => 'bg-light-mint text-ink-slate',
                    'dotClasses' => 'bg-persada-green',
                    'message' => 'Kelas Reguler di Cabang Resmi & Privat ke Rumah',
                ]];
        @endphp
        <div class="border-b border-white/10 bg-deep-violet text-xs text-white sm:text-sm">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2 sm:px-6 lg:px-8">
                <div class="aqila-marquee min-w-0 flex-1 overflow-hidden">
                    @for ($track = 0; $track < 2; $track++)
                        <div class="aqila-marquee-group" @if ($track === 1) aria-hidden="true" @endif>
                            @foreach ($marqueeItems as $item)
                                <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide {{ $item['badgeClasses'] }}">
                                        <span class="size-1.5 rounded-full {{ $item['dotClasses'] }}"></span>
                                        {{ $item['badgeLabel'] }}
                                    </span>
                                    <span class="font-medium text-white/95">{{ $item['message'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        <header
            x-data="{ scrolled: false, mobileMenuOpen: false, openMenu: null }"
            x-init="scrolled = window.scrollY > 40"
            @scroll.window.passive="scrolled = window.scrollY > 40"
            @keydown.escape.window="openMenu = null; mobileMenuOpen = false"
            x-on:livewire:navigated.window="scrolled = window.scrollY > 40; openMenu = null; mobileMenuOpen = false"
            class="sticky top-0 z-50 w-full transition-all duration-300"
            :class="scrolled ? 'px-3 pt-2 sm:px-6' : ''"
        >
            <div
                class="transition-all duration-300"
                :class="scrolled
                    ? 'mx-auto max-w-7xl rounded-2xl border border-white/20 bg-deep-violet/95 shadow-lg shadow-deep-violet/20 backdrop-blur-lg md:rounded-full'
                    : 'w-full border-b border-white/15 bg-deep-violet/90 backdrop-blur-lg'"
            >
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-white" wire:navigate>
                        <span class="flex size-9 shrink-0 items-center justify-center">
                            <x-app-logo-icon variant="on-purple" class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="leading-tight">
                            <span class="block text-sm font-extrabold tracking-tight sm:text-base">{{ config('app.name', 'Aqila Persada') }}</span>
                            <span class="hidden text-[11px] font-medium text-white/75 sm:block">Terarah &middot; Terlatih &middot; Terukur</span>
                        </span>
                    </a>

                    @php
                        $onHomePage = request()->routeIs('home');
                        $isInfoActive = request()->routeIs('blog.*', 'faq.*', 'page.*');
                        $isPortalActive = request()->routeIs('student.*', 'mentor.*', 'dashboard');
                    @endphp
                    <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                        <a
                            href="{{ route('branches.index') }}"
                            @if (request()->routeIs('branches.*')) aria-current="page" @endif
                            class="rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 {{ request()->routeIs('branches.*') ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                            wire:navigate
                        >
                            {{ __('Cabang') }}
                        </a>

                        <div class="relative" @click.outside="if (openMenu === 'info') openMenu = null">
                            <button
                                type="button"
                                @click="openMenu = openMenu === 'info' ? null : 'info'"
                                :aria-expanded="(openMenu === 'info').toString()"
                                aria-haspopup="menu"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 {{ $isInfoActive ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                            >
                                {{ __('Informasi') }}
                                <svg
                                    class="size-4 transition-transform duration-200"
                                    :class="openMenu === 'info' ? 'rotate-180' : ''"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div
                                x-show="openMenu === 'info'"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                role="menu"
                                class="absolute left-0 top-full z-50 mt-2.5 w-56 origin-top-left rounded-2xl border border-muted-border bg-white p-1.5 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"
                            >
                                <a
                                    href="{{ $onHomePage ? '#program' : route('home').'#program' }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (! $onHomePage) wire:navigate @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                >
                                    {{ __('Program & Paket') }}
                                </a>
                                <a
                                    href="{{ $onHomePage ? '#formula-3t' : route('home').'#formula-3t' }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (! $onHomePage) wire:navigate @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                >
                                    {{ __('Formula 3T') }}
                                </a>
                                <div class="my-1 border-t border-muted-border/70"></div>
                                <a
                                    href="{{ route('blog.index') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('blog.*')) aria-current="page" @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('blog.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                    wire:navigate
                                >
                                    {{ __('Blog & Artikel') }}
                                </a>
                                <a
                                    href="{{ route('faq.index') }}"
                                    role="menuitem"
                                    @click="openMenu = null"
                                    @if (request()->routeIs('faq.*')) aria-current="page" @endif
                                    class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('faq.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                    wire:navigate
                                >
                                    {{ __('FAQ & Testimoni') }}
                                </a>
                                @if ($footerPages->isNotEmpty())
                                    <div class="my-1 border-t border-muted-border/70"></div>
                                    @foreach ($footerPages as $footerPage)
                                        @php
                                            $isCurrentPage = request()->routeIs('page.show') && request()->route('slug') === $footerPage->slug;
                                        @endphp
                                        <a
                                            href="{{ route('page.show', $footerPage->slug) }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if ($isCurrentPage) aria-current="page" @endif
                                            class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ $isCurrentPage ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            {{ $footerPage->title }}
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                        </div>

                        @auth
                            <div class="relative" @click.outside="if (openMenu === 'portal') openMenu = null">
                                <button
                                    type="button"
                                    @click="openMenu = openMenu === 'portal' ? null : 'portal'"
                                    :aria-expanded="(openMenu === 'portal').toString()"
                                    aria-haspopup="menu"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 {{ $isPortalActive ? 'bg-white/15 text-white' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                                >
                                    {{ __('Portal') }}
                                    <svg
                                        class="size-4 transition-transform duration-200"
                                        :class="openMenu === 'portal' ? 'rotate-180' : ''"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                    </svg>
                                </button>

                                <div
                                    x-show="openMenu === 'portal'"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                    role="menu"
                                    class="absolute right-0 top-full z-50 mt-2.5 w-52 origin-top-right rounded-2xl border border-muted-border bg-white p-1.5 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"
                                >
                                    <a
                                        href="{{ route('student.dashboard') }}"
                                        role="menuitem"
                                        @click="openMenu = null"
                                        @if (request()->routeIs('student.*')) aria-current="page" @endif
                                        class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('student.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                        wire:navigate
                                    >
                                        {{ __('Area Siswa') }}
                                    </a>
                                    @if ($showMentorLink)
                                        <a
                                            href="{{ route('mentor.dashboard') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            @if (request()->routeIs('mentor.*')) aria-current="page" @endif
                                            class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('mentor.*') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                            wire:navigate
                                        >
                                            {{ __('Portal Mentor') }}
                                        </a>
                                    @endif
                                    @if ($showAdminLink)
                                        <a
                                            href="{{ url('/admin') }}"
                                            role="menuitem"
                                            @click="openMenu = null"
                                            class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"
                                        >
                                            {{ __('Panel Admin') }}
                                        </a>
                                    @endif
                                    <div class="my-1 border-t border-muted-border/70"></div>
                                    <a
                                        href="{{ route('dashboard') }}"
                                        role="menuitem"
                                        @click="openMenu = null"
                                        @if (request()->routeIs('dashboard')) aria-current="page" @endif
                                        class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 {{ request()->routeIs('dashboard') ? 'bg-soft-lavender font-semibold text-deep-violet' : 'font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet' }}"
                                        wire:navigate
                                    >
                                        {{ __('Dashboard') }}
                                    </a>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full px-3 py-1.5 text-sm font-semibold text-white/95 transition duration-200 hover:bg-white/10 hover:text-light-mint" wire:navigate>
                                {{ __('Masuk') }}
                            </a>
                        @endauth


                        <a href="{{ route('booking.create') }}" class="group ml-2 inline-flex items-center gap-1.5 rounded-full bg-persada-green px-4 py-2 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                            {{ __('Pesan Kelas') }}
                            <svg class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    </nav>

                    <div class="flex items-center gap-2 lg:hidden">
                        <a href="{{ route('booking.create') }}" class="inline-flex items-center rounded-full bg-persada-green px-3.5 py-1.5 text-xs font-bold text-ink-slate transition duration-200 hover:bg-light-mint active:scale-[0.98] sm:text-sm" wire:navigate>
                            {{ __('Pesan Kelas') }}
                        </a>
                        <button
                            type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            :aria-expanded="mobileMenuOpen.toString()"
                            aria-label="Buka menu navigasi"
                            class="inline-flex size-9 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                        >
                            <svg x-show="!mobileMenuOpen" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                            <svg x-show="mobileMenuOpen" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div
                    x-show="mobileMenuOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 -translate-y-1"
                    class="border-t border-white/15 px-4 py-3 lg:hidden"
                >
                    <nav class="flex flex-col gap-1" aria-label="Navigasi seluler">
                        <a href="{{ route('branches.index') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                            {{ __('Cabang') }}
                        </a>
                        <a href="{{ route('blog.index') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                            {{ __('Blog') }}
                        </a>
                        <a href="{{ route('faq.index') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                            {{ __('FAQ') }}
                        </a>
                        @foreach ($footerPages as $footerPage)
                            <a href="{{ route('page.show', $footerPage->slug) }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                {{ $footerPage->title }}
                            </a>
                        @endforeach
                        @auth
                            <a href="{{ route('student.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                {{ __('Area Siswa') }}
                            </a>
                            @if ($showMentorLink)
                                <a href="{{ route('mentor.dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                    {{ __('Portal Mentor') }}
                                </a>
                            @endif
                            @if ($showAdminLink)
                                <a href="{{ url('/admin') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10">
                                    {{ __('Panel Admin') }}
                                </a>
                            @endif
                            <a href="{{ route('dashboard') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>
                                {{ __('Dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-light-mint transition hover:bg-white/10" wire:navigate>
                                {{ __('Masuk') }}
                            </a>
                        @endauth
                    </nav>
                </div>
            </div>
        </header>

        <main wire:transition.navigate class="{{ request()->routeIs('home') ? 'w-full flex-1' : 'mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8' }}">
            {{ $slot }}
        </main>

        <footer class="{{ request()->routeIs('home') ? '' : 'mt-8 ' }}border-t border-deep-violet/15 bg-ink-slate text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                <div class="space-y-3 sm:col-span-2">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white" wire:navigate>
                        <span class="flex size-9 shrink-0 items-center justify-center">
                            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="leading-tight">
                            <span class="block text-base font-extrabold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                            <span class="block text-xs font-medium text-light-mint">Terarah &middot; Terlatih &middot; Terukur</span>
                        </span>
                    </a>
                    <p class="max-w-md text-sm leading-relaxed text-white/75">
                        Layanan bimbingan belajar tatap muka kelas reguler di cabang resmi dan privat ke rumah, dilengkapi pemantauan jadwal, kehadiran mentor, serta rapor digital ber-QR.
                    </p>

                    @if ($footerAddress !== null || $footerWhatsappUrl !== null || $footerHours !== null)
                        <div class="space-y-1.5 pt-2 text-sm text-white/80">
                            @if ($footerAddress !== null)
                                <p><span class="font-semibold text-light-mint">Alamat:</span> {{ $footerAddress }}</p>
                            @endif
                            @if ($footerHours !== null)
                                <p><span class="font-semibold text-light-mint">Jam layanan:</span> {{ $footerHours }}</p>
                            @endif
                            @if ($footerWhatsappUrl !== null)
                                <p>
                                    <span class="font-semibold text-light-mint">WhatsApp:</span>
                                    <a href="{{ $footerWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="underline decoration-light-mint/60 underline-offset-4 transition hover:text-light-mint">
                                        +{{ $footerWhatsappDigits }}
                                    </a>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Navigasi</p>
                    <ul class="space-y-2 text-sm text-white/80">
                        <li><a href="{{ route('home') }}" class="transition hover:text-light-mint" wire:navigate>Beranda</a></li>
                        <li><a href="{{ route('booking.create') }}" class="transition hover:text-light-mint" wire:navigate>Pesan Kelas</a></li>
                        <li><a href="{{ route('branches.index') }}" class="transition hover:text-light-mint" wire:navigate>Cabang &amp; Jadwal</a></li>
                        <li><a href="{{ route('blog.index') }}" class="transition hover:text-light-mint" wire:navigate>Blog &amp; Artikel</a></li>
                        <li><a href="{{ route('faq.index') }}" class="transition hover:text-light-mint" wire:navigate>FAQ &amp; Testimoni</a></li>
                    </ul>
                </div>

                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Informasi</p>
                    @if ($footerPages->isNotEmpty())
                        <ul class="space-y-2 text-sm text-white/80">
                            @foreach ($footerPages as $footerPage)
                                <li>
                                    <a href="{{ route('page.show', $footerPage->slug) }}" class="transition hover:text-light-mint" wire:navigate>
                                        {{ $footerPage->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm leading-relaxed text-white/65">
                            Informasi resmi tambahan akan ditampilkan di sini setelah diterbitkan.
                        </p>
                    @endif
                </div>
            </div>
            <div class="border-t border-white/10 px-4 py-4 text-center text-xs text-white/65">
                &copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }}. Seluruh hak cipta dilindungi.
            </div>
        </footer>

        <div
            x-data="{ visible: false }"
            x-init="visible = window.scrollY > 420"
            @scroll.window.passive="visible = window.scrollY > 420"
            x-on:livewire:navigated.window="visible = window.scrollY > 420"
            class="pointer-events-none fixed right-4 bottom-4 z-40 flex flex-col items-end gap-2.5 sm:right-6 sm:bottom-6"
        >
            @if ($footerWhatsappUrl !== null)
                <a
                    href="{{ $footerWhatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Chat WhatsApp Bimbel Aqila Persada"
                    title="Chat WhatsApp"
                    class="pointer-events-auto inline-flex size-11 items-center justify-center rounded-full border border-white/25 bg-persada-green text-ink-slate shadow-lg shadow-deep-violet/20 transition duration-200 hover:-translate-y-0.5 hover:bg-light-mint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet focus-visible:ring-offset-2 active:scale-95"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12.04 2a9.94 9.94 0 0 0-8.48 15.14L2 22l5.02-1.52A9.94 9.94 0 1 0 12.04 2Zm5.8 14.12c-.24.67-1.4 1.28-1.93 1.36-.5.08-1.13.11-1.82-.11a16.4 16.4 0 0 1-1.65-.61c-2.9-1.25-4.8-4.18-4.95-4.38-.14-.2-1.18-1.57-1.18-3 0-1.42.74-2.12 1.01-2.41.26-.29.58-.36.77-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.3-.13.59.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.41.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.2-.29.39-.24.65-.14.27.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.69-.17 1.36Z" />
                    </svg>
                </a>
            @endif
            <button
                type="button"
                x-show="visible"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                aria-label="Kembali ke atas"
                title="Kembali ke atas"
                class="pointer-events-auto inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-deep-violet text-white shadow-lg shadow-deep-violet/25 transition duration-200 hover:-translate-y-0.5 hover:bg-aqila-purple focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green focus-visible:ring-offset-2 active:scale-95"
            >
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 17a.75.75 0 0 1-.75-.75V5.612L5.29 9.77a.75.75 0 0 1-1.08-1.04l5.25-5.5a.75.75 0 0 1 1.08 0l5.25 5.5a.75.75 0 1 1-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0 1 10 17Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>
        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>


### FILE: resources/views/pages/booking/⚡create.blade.php

php
<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DistanceService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pesan Kelas')] #[Layout('layouts::public')] class extends Component
{
    public string $classType = 'reguler';

    public string $gradeLevel = 'SD';

    public ?int $packageId = null;

    public ?int $branchId = null;

    public ?int $branchClassId = null;

    public ?int $mentorId = null;

    public string $scheduledAt = '';

    public string $studentAddress = '';

    public ?string $studentLat = null;

    public ?string $studentLng = null;

    public string $googleMapsLink = '';

    public string $googleMapsStatus = '';

    public string $googleMapsError = '';

    public string $affiliateCode = '';

    public string $phoneWa = '';

    public bool $draftSaved = false;

    public function mount(): void
    {
        $draft = session('booking.draft');

        if (is_array($draft)) {
            $this->classType = in_array($draft['class_type'] ?? null, ['reguler', 'privat'], true)
                ? (string) $draft['class_type']
                : 'reguler';
            $this->gradeLevel = in_array($draft['grade_level'] ?? null, ['TK', 'SD', 'SMP', 'SMA'], true)
                ? (string) $draft['grade_level']
                : 'SD';
            $this->packageId = isset($draft['package_id']) && is_numeric($draft['package_id'])
                ? (int) $draft['package_id']
                : null;
            $this->branchId = isset($draft['branch_id']) && is_numeric($draft['branch_id'])
                ? (int) $draft['branch_id']
                : null;
            $this->branchClassId = isset($draft['branch_class_id']) && is_numeric($draft['branch_class_id'])
                ? (int) $draft['branch_class_id']
                : null;
            $this->mentorId = isset($draft['mentor_id']) && is_numeric($draft['mentor_id'])
                ? (int) $draft['mentor_id']
                : null;
            $this->scheduledAt = is_string($draft['scheduled_at'] ?? null)
                ? $draft['scheduled_at']
                : '';
            $this->studentAddress = is_string($draft['student_address'] ?? null)
                ? $draft['student_address']
                : '';
            $this->studentLat = isset($draft['student_lat']) && $draft['student_lat'] !== ''
                ? (string) $draft['student_lat']
                : null;
            $this->studentLng = isset($draft['student_lng']) && $draft['student_lng'] !== ''
                ? (string) $draft['student_lng']
                : null;
            $this->affiliateCode = is_string($draft['affiliate_code'] ?? null)
                ? $draft['affiliate_code']
                : '';
            $this->phoneWa = is_string($draft['phone_wa'] ?? null)
                ? $draft['phone_wa']
                : '';
            $this->draftSaved = true;
        }

        if ($this->phoneWa === '' && Auth::user() instanceof User && filled(Auth::user()->phone_wa)) {
            $this->phoneWa = (string) Auth::user()->phone_wa;
        }

        $refQuery = request()->query('ref');
        if ($this->affiliateCode === '' && is_string($refQuery) && trim($refQuery) !== '') {
            $this->affiliateCode = trim($refQuery);
        }

        $paketQuery = request()->query('paket');
        if ($paketQuery !== null && is_numeric($paketQuery) && (int) $paketQuery > 0) {
            $queriedPackage = Package::query()
                ->whereKey((int) $paketQuery)
                ->where('is_active', true)
                ->first();

            if ($queriedPackage instanceof Package) {
                $this->packageId = $queriedPackage->id;
                $this->classType = $queriedPackage->class_type;
                $this->gradeLevel = $queriedPackage->grade_level;
                $this->branchClassId = null;
            }
        }

        if ($this->packageId !== null) {
            $selected = Package::query()
                ->whereKey($this->packageId)
                ->where('is_active', true)
                ->first();

            if ($selected instanceof Package) {
                $this->classType = $selected->class_type;
                $this->gradeLevel = $selected->grade_level;
            } else {
                $this->packageId = null;
                $this->branchClassId = null;
            }
        }

        if ($this->classType === 'reguler') {
            if ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId)) {
                $firstBranch = $this->activeBranches->first();
                $this->branchId = $firstBranch instanceof Branch ? $firstBranch->id : null;
                $this->branchClassId = null;
            }

            if ($this->branchClassId !== null && ! $this->availableBranchClasses->contains('id', $this->branchClassId)) {
                $this->branchClassId = null;
            }
        } elseif ($this->mentorId !== null && ! $this->activeMentors->contains('id', $this->mentorId)) {
            $this->mentorId = null;
        }
    }

    public function updated(string $property): void
    {
        if ($property !== 'draftSaved') {
            $this->draftSaved = false;
        }
    }

    public function updatedClassType(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;

        if ($this->classType === 'reguler' && ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId))) {
            $this->branchId = $this->activeBranches->first()?->id;
        }

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag();
        $this->dispatchOriginUpdate();
    }

    public function updatedGradeLevel(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag();
    }

    public function updatedPackageId(): void
    {
        $this->branchClassId = null;

        if ($this->packageId !== null) {
            $package = Package::query()
                ->whereKey($this->packageId)
                ->where('is_active', true)
                ->first();

            if ($package instanceof Package) {
                $this->classType = $package->class_type;
                $this->gradeLevel = $package->grade_level;

                if ($this->classType === 'reguler') {
                    $this->mentorId = null;
                    if ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId)) {
                        $this->branchId = $this->activeBranches->first()?->id;
                    }
                }
            } else {
                $this->packageId = null;
            }
        }

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['package_id', 'branch_class_id']);
        $this->dispatchOriginUpdate();
    }

    public function updatedBranchId(): void
    {
        $this->branchClassId = null;
        unset($this->availableBranchClasses);
        $this->resetErrorBag('branch_class_id');
    }

    public function updatedMentorId(): void
    {
        unset($this->originPoint, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['mentor_id', 'student_address']);
        $this->dispatchOriginUpdate();
    }

    public function updatedStudentLat(): void
    {
        unset($this->distancePreview, $this->pricePreview);
        $this->dispatchCoordinateUpdate();
    }

    public function updatedStudentLng(): void
    {
        unset($this->distancePreview, $this->pricePreview);
        $this->dispatchCoordinateUpdate();
    }

    public function selectPackage(int $packageId): void
    {
        $package = Package::query()
            ->whereKey($packageId)
            ->where('is_active', true)
            ->first();

        if (! $package instanceof Package) {
            return;
        }

        $this->classType = $package->class_type;
        $this->gradeLevel = $package->grade_level;
        $this->packageId = $package->id;
        $this->branchClassId = null;
        $this->draftSaved = false;

        if ($this->classType === 'reguler') {
            $this->mentorId = null;
            if ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId)) {
                $this->branchId = $this->activeBranches->first()?->id;
            }
        }

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['package_id', 'branch_class_id']);
        $this->dispatchOriginUpdate();
    }

    public function clearSelectedPackage(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;
        $this->draftSaved = false;

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['package_id', 'branch_class_id']);
    }

    public function setCoordinates(float $lat, float $lng): void
    
    {
        if (! is_finite($lat) || ! is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return;
        }

        $this->studentLat = number_format($lat, 7, '.', '');
        $this->studentLng = number_format($lng, 7, '.', '');
        $this->draftSaved = false;
        unset($this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['student_address', 'student_lat', 'student_lng']);
    }

    public function updatedGoogleMapsLink(): void
{
    $this->googleMapsStatus = '';
    $this->googleMapsError = '';
}

public function applyGoogleMapsLink(): void
{
    $this->googleMapsStatus = '';
    $this->googleMapsError = '';

    $raw = trim($this->googleMapsLink);

    if ($raw === '') {
        $this->googleMapsError = 'Tempel link Google Maps atau koordinat dulu ya.';

        return;
    }

    $coords = $this->extractCoordinatesFromText($raw);

    if ($coords === null) {
        $url = $this->extractFirstUrl($raw);

        if ($url === null) {
            $this->googleMapsError = 'Format belum kebaca. Tempel link Google Maps atau koordinat seperti -6.2088, 106.8456.';

            return;
        }

        if (! $this->isAllowedGoogleMapsUrl($url)) {
            $this->googleMapsError = 'Pakai link resmi Google Maps ya, misalnya maps.app.goo.gl atau google.com/maps.';

            return;
        }

        $coords = $this->resolveGoogleMapsShortLink($url);
    }

    if ($coords === null) {
        $this->googleMapsError = 'Titik koordinat nggak ketemu di link itu. Coba tekan lama titik rumah di Google Maps, salin koordinatnya, lalu tempel di sini.';

        return;
    }

    $this->studentLat = number_format($coords['lat'], 7, '.', '');
    $this->studentLng = number_format($coords['lng'], 7, '.', '');
    $this->draftSaved = false;

    unset($this->distancePreview, $this->pricePreview);
    $this->resetErrorBag(['student_address', 'student_lat', 'student_lng']);
    $this->dispatchCoordinateUpdate();

    $this->googleMapsStatus = "Titik ditemukan ({$this->studentLat}, {$this->studentLng}). Geser pin oranye kalau masih kurang pas.";
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function extractCoordinatesFromText(string $input): ?array
{
    if (preg_match('/^\s*([+-]?\d{1,2}\.\d+)\s*[, ]\s*([+-]?\d{1,3}\.\d+)\s*$/', $input, $match) === 1) {
        return $this->normalizeCoordinatePair($match[1], $match[2]);
    }

    $url = $this->extractFirstUrl($input);

    if ($url !== null) {
        return $this->extractCoordinatesFromUrl($url);
    }

    return null;
}

private function extractFirstUrl(string $input): ?string
{
    if (preg_match('/https?:\/\/[^\s<>"\']+/i', $input, $match) !== 1) {
        return null;
    }

    return rtrim($match[0], '.,);]');
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function extractCoordinatesFromUrl(string $url, int $depth = 0): ?array
{
    if ($depth > 1) {
        return null;
    }

    $decoded = rawurldecode($url);

    // Prioritasin !3d...!4d... karena itu koordinat pin asli, bukan titik tengah layar
    if (preg_match_all('/!3d([+-]?\d+(?:\.\d+)?)!4d([+-]?\d+(?:\.\d+)?)/i', $decoded, $matches, PREG_SET_ORDER) !== false && $matches !== []) {
        $last = end($matches);
        $pair = $this->normalizeCoordinatePair($last[1], $last[2]);

        if ($pair !== null) {
            return $pair;
        }
    }

    $parts = parse_url($url);

    if (is_array($parts) && isset($parts['query'])) {
        parse_str($parts['query'], $query);

        foreach (['q', 'query', 'll', 'destination', 'center', 'daddr'] as $param) {
            if (! isset($query[$param]) || ! is_string($query[$param])) {
                continue;
            }

            if (preg_match('/^(?:loc:)?\s*([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)/i', trim($query[$param]), $qMatch) === 1) {
                $pair = $this->normalizeCoordinatePair($qMatch[1], $qMatch[2]);

                if ($pair !== null) {
                    return $pair;
                }
            }
        }

        foreach (['continue', 'url'] as $redirectParam) {
            if (isset($query[$redirectParam]) && is_string($query[$redirectParam])) {
                $pair = $this->extractCoordinatesFromUrl($query[$redirectParam], $depth + 1);

                if ($pair !== null) {
                    return $pair;
                }
            }
        }
    }

    if (preg_match('/\/(?:search|place)\/([+-]?\d+\.\d+)\s*,\s*([+-]?\d+\.\d+)/i', $decoded, $pathMatch) === 1) {
        $pair = $this->normalizeCoordinatePair($pathMatch[1], $pathMatch[2]);

        if ($pair !== null) {
            return $pair;
        }
    }

    if (preg_match('/@([+-]?\d+\.\d+),([+-]?\d+\.\d+)/', $decoded, $atMatch) === 1) {
        return $this->normalizeCoordinatePair($atMatch[1], $atMatch[2]);
    }

    return null;
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function resolveGoogleMapsShortLink(string $startUrl): ?array
{
    $currentUrl = $startUrl;

    for ($hop = 0; $hop < 5; $hop++) {
        if (! $this->isAllowedGoogleMapsUrl($currentUrl) || ! $this->isPublicHost($currentUrl)) {
            return null;
        }

        try {
            $response = Http::withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(5)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->get($currentUrl);
        } catch (\Throwable) {
            return null;
        }

        if (! in_array($response->status(), [301, 302, 303, 307, 308], true)) {
            break;
        }

        $location = trim((string) $response->header('Location'));

        if ($location === '') {
            break;
        }

        if (str_starts_with($location, '/')) {
            $parsed = parse_url($currentUrl);
            $scheme = is_array($parsed) ? ($parsed['scheme'] ?? 'https') : 'https';
            $host = is_array($parsed) ? ($parsed['host'] ?? '') : '';
            $location = $scheme.'://'.$host.$location;
        }

        $coords = $this->extractCoordinatesFromUrl($location);

        if ($coords !== null) {
            return $coords;
        }

        $currentUrl = $location;
    }

    return null;
}

private function isAllowedGoogleMapsUrl(string $url): bool
{
    $parts = parse_url($url);

    if (! is_array($parts)) {
        return false;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
    $path = (string) ($parts['path'] ?? '');

    if (! in_array($scheme, ['http', 'https'], true)) {
        return false;
    }

    $allowedHosts = [
        'maps.app.goo.gl',
        'goo.gl',
        'google.com',
        'www.google.com',
        'maps.google.com',
        'google.co.id',
        'www.google.co.id',
        'maps.google.co.id',
        'consent.google.com',
        'consent.google.co.id',
    ];

    if (! in_array($host, $allowedHosts, true)) {
        return false;
    }

    if ($host === 'goo.gl' && ! str_starts_with($path, '/maps')) {
        return false;
    }

    return true;
}

private function isPublicHost(string $url): bool
{
    $host = parse_url($url, PHP_URL_HOST);

    if (! is_string($host) || $host === '') {
        return false;
    }

    $ips = gethostbynamel($host);

    if (! is_array($ips) || $ips === []) {
        return false;
    }

    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
    }

    return true;
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function normalizeCoordinatePair(string|float $latRaw, string|float $lngRaw): ?array
{
    if (! is_numeric($latRaw) || ! is_numeric($lngRaw)) {
        return null;
    }

    $lat = (float) $latRaw;
    $lng = (float) $lngRaw;

    if (! is_finite($lat) || ! is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }

    return [
        'lat' => $lat,
        'lng' => $lng,
    ];
}

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function catalogPackages(): Collection
    {
        return Package::query()
            ->where('is_active', true)
            ->orderBy('class_type')
            ->orderByRaw("CASE grade_level WHEN 'TK' THEN 1 WHEN 'SD' THEN 2 WHEN 'SMP' THEN 3 WHEN 'SMA' THEN 4 ELSE 5 END")
            ->orderBy('price')
            ->get();
    }

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function packages(): Collection
    {
        return Package::query()
            ->where('is_active', true)
            ->where('class_type', $this->classType)
            ->where('grade_level', $this->gradeLevel)
            ->orderBy('price')
            ->get();
    }

    #[Computed]
    public function selectedPackage(): ?Package
    {
        if ($this->packageId === null) {
            return null;
        }

        return Package::query()
            ->whereKey($this->packageId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * @return Collection<int, Branch>
     */
    #[Computed]
    public function activeBranches(): Collection
    {
        return Branch::query()
            ->where('status', 'approved')
            ->orderByDesc('is_central')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, BranchClass>
     */
    #[Computed]
    public function availableBranchClasses(): Collection
    {
        if ($this->packageId === null || $this->branchId === null) {
            return new Collection;
        }

        return BranchClass::query()
            ->where('branch_id', $this->branchId)
            ->where('package_id', $this->packageId)
            ->where('status', 'approved')
            ->whereColumn('seats_taken', '<', 'seat_capacity')
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, MentorProfile>
     */
    #[Computed]
    public function activeMentors(): Collection
    {
        return MentorProfile::query()
            ->with('user')
            ->where('status', 'approved')
            ->whereIn('service_type', ['privat', 'keduanya'])
            ->whereNotNull('home_lat')
            ->whereNotNull('home_lng')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{lat: float, lng: float, label: string}|null
     */
    #[Computed]
    public function originPoint(): ?array
    {
        if ($this->mentorId !== null) {
            $mentor = MentorProfile::query()
                ->with('user')
                ->whereKey($this->mentorId)
                ->where('status', 'approved')
                ->whereIn('service_type', ['privat', 'keduanya'])
                ->first();

            if ($mentor instanceof MentorProfile && $mentor->home_lat !== null && $mentor->home_lng !== null) {
                $mentorUser = $mentor->user;

                return [
                    'lat' => (float) $mentor->home_lat,
                    'lng' => (float) $mentor->home_lng,
                    'label' => $mentorUser instanceof User ? 'Mentor: '.$mentorUser->name : 'Mentor #'.$mentor->id,
                    'maps_url' => null,
                ];
            }

            return null;
        }

        $centralBranch = Branch::query()
            ->where('is_central', true)
            ->where('status', 'approved')
            ->first();

        if (! $centralBranch instanceof Branch || $centralBranch->lat === null || $centralBranch->lng === null) {
            return null;
        }

        return [
            'lat' => (float) $centralBranch->lat,
            'lng' => (float) $centralBranch->lng,
            'label' => 'Cabang Pusat: '.$centralBranch->name,
                    'maps_url' => $centralBranch->googleMapsUrl(),
        ];
    }

    /**
     * @return array{distance_km: float, billable_km: int, distance_fee: float}|null
     */
    #[Computed]
    public function distancePreview(): ?array
    {
        if ($this->classType !== 'privat') {
            return null;
        }

        $origin = $this->originPoint;

        if ($origin === null || ! is_numeric($this->studentLat) || ! is_numeric($this->studentLng)) {
            return null;
        }

        $lat = (float) $this->studentLat;
        $lng = (float) $this->studentLng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return app(DistanceService::class)->calculate(
            $origin['lat'],
            $origin['lng'],
            $lat,
            $lng,
        );
    }

    /**
     * @return array{valid: bool, message: string}|null
     */
    #[Computed]
    public function affiliateFeedback(): ?array
    {
        $code = Str::upper(trim($this->affiliateCode));

        if ($code === '') {
            return null;
        }

        $affiliate = Affiliate::query()
            ->where('referral_code', $code)
            ->first();

        if (! $affiliate instanceof Affiliate) {
            return [
                'valid' => false,
                'message' => 'Kode afiliator tidak ditemukan.',
            ];
        }

        if ($affiliate->status !== 'approved') {
            return [
                'valid' => false,
                'message' => 'Kode afiliator belum disetujui atau sedang tidak aktif.',
            ];
        }

        if (Auth::check() && $affiliate->user_id === Auth::id()) {
            return [
                'valid' => false,
                'message' => 'Anda tidak dapat menggunakan kode afiliator milik sendiri.',
            ];
        }

        return [
            'valid' => true,
            'message' => 'Kode afiliator valid dan siap digunakan.',
        ];
    }

    #[Computed]
    public function maxOpenInvoices(): int
    {
        $raw = Setting::query()->where('key', 'max_open_invoices_per_account')->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return BookingService::DEFAULT_MAX_OPEN_INVOICES;
        }

        return max(1, (int) $raw);
    }

    #[Computed]
    public function taxPercent(): float
    {
        $raw = Setting::query()->where('key', 'tax_percent')->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return 0.0;
        }

        return max(0.0, (float) $raw);
    }

    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function openInvoices(): Collection
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return Invoice::query()
            ->with('order.package')
            ->where('student_id', $user->id)
            ->whereIn('status', [
                InvoiceStatus::Pending->value,
                InvoiceStatus::WaitingVerification->value,
            ])
            ->latest('id')
            ->get();
    }

    #[Computed]
    public function isAccountBlocked(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isBlocked();
    }

    #[Computed]
    public function isOnInvoiceLimitHold(): bool
    {
        return Auth::check() && $this->openInvoices->count() >= $this->maxOpenInvoices;
    }

    /**
     * @return array{base_price: float, distance_fee: float, tax_amount: float, total_amount: float}
     */
    #[Computed]
    public function pricePreview(): array
    {
        $basePrice = $this->selectedPackage instanceof Package
            ? round((float) $this->selectedPackage->price, 2)
            : 0.0;
        $distanceFee = $this->distancePreview['distance_fee'] ?? 0.0;
        $subtotal = round($basePrice + $distanceFee, 2);
        $taxAmount = round($subtotal * ($this->taxPercent / 100), 2);

        return [
            'base_price' => $basePrice,
            'distance_fee' => $distanceFee,
            'tax_amount' => $taxAmount,
            'total_amount' => round($subtotal + $taxAmount, 2),
        ];
    }

    public function saveDraft(): void
    {
        session()->put('booking.draft', [
            'class_type' => $this->classType,
            'grade_level' => $this->gradeLevel,
            'package_id' => $this->packageId,
            'branch_id' => $this->branchId,
            'branch_class_id' => $this->branchClassId,
            'mentor_id' => $this->mentorId,
            'scheduled_at' => $this->scheduledAt,
            'student_address' => $this->studentAddress,
            'student_lat' => $this->studentLat,
            'student_lng' => $this->studentLng,
            'affiliate_code' => $this->affiliateCode,
            'phone_wa' => $this->phoneWa,
        ]);

        session()->put('url.intended', route('booking.create'));
        $this->draftSaved = true;
    }

    public function redirectToGoogle(): void
    {
        $this->saveDraft();
        $this->redirectRoute('auth.google.redirect');
    }

    public function redirectToLogin(): void
    {
        $this->saveDraft();
        $this->redirectRoute('login', navigate: true);
    }

    public function redirectToRegister(): void
    {
        $this->saveDraft();
        $this->redirectRoute('register', navigate: true);
    }

    public function submitBooking(BookingService $bookingService): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            $this->saveDraft();

            return;
        }

        $this->resetErrorBag();

        $selected = $this->selectedPackage;
        if (! $selected instanceof Package) {
            $this->addError('package_id', 'Pilih paket belajar terlebih dahulu.');

            return;
        }

        $this->classType = $selected->class_type;
        $this->gradeLevel = $selected->grade_level;

        try {
            $invoice = $bookingService->createBooking($user, [
                'package_id' => $selected->id,
                'branch_class_id' => $selected->class_type === 'reguler' ? $this->branchClassId : null,
                'mentor_id' => $selected->class_type === 'privat' ? $this->mentorId : null,
                'affiliate_code' => trim($this->affiliateCode) !== '' ? trim($this->affiliateCode) : null,
                'phone_wa' => $this->phoneWa,
                'scheduled_at' => $this->scheduledAt,
                'student_address' => $selected->class_type === 'privat' ? $this->studentAddress : null,
                'student_lat' => $selected->class_type === 'privat' ? $this->studentLat : null,
                'student_lng' => $selected->class_type === 'privat' ? $this->studentLng : null,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        session()->forget(['booking.draft', 'url.intended']);

        $this->redirectRoute('payment.show', ['invoice' => $invoice->id], navigate: true);
    }

    private function dispatchOriginUpdate(): void
    {
        if ($this->classType !== 'privat') {
            return;
        }

        $origin = $this->originPoint;

        $this->dispatch(
            'booking-origin-updated',
            lat: $origin['lat'] ?? null,
            lng: $origin['lng'] ?? null,
            label: $origin['label'] ?? 'Titik asal belum tersedia',
            mapsUrl: $origin['maps_url'] ?? null,
        );
    }

    private function dispatchCoordinateUpdate(): void
    {
        if ($this->classType !== 'privat') {
            return;
        }

        if (! is_numeric($this->studentLat) || ! is_numeric($this->studentLng)) {
            $this->dispatch('booking-coordinates-updated', lat: null, lng: null);

            return;
        }

        $lat = (float) $this->studentLat;
        $lng = (float) $this->studentLng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $this->dispatch('booking-coordinates-updated', lat: null, lng: null);

            return;
        }

        $this->dispatch(
            'booking-coordinates-updated',
            lat: $lat,
            lng: $lng,
        );
    }
};
?>

<div class="space-y-8">
    @push('meta')
        <meta name="description" content="Daftar dan pesan les privat atau reguler Bimbel Aqila Persada di Semarang. Pilih jenjang TK, SD, SMP, atau SMA dan cek estimasi biaya secara langsung.">
        <link rel="canonical" href="{{ route('booking.create') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Pesan Kelas - Bimbel Aqila Persada Semarang">
        <meta property="og:description" content="Daftar dan pesan les privat atau reguler Bimbel Aqila Persada di Semarang. Pilih jenjang TK, SD, SMP, atau SMA dan cek estimasi biaya secara langsung.">
        <meta property="og:url" content="{{ route('booking.create') }}">
    @endpush
    @push('head')
        @vite('resources/js/booking-map.js')
    @endpush

    @php
        $lockedPackage = $this->selectedPackage;
    @endphp

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative max-w-2xl space-y-3">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Pendaftaran Kelas
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                {{ __('Pemesanan Kelas Aqila Persada') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90 sm:text-base">
                {{ __('Pilih paket TK, SD, SMP, atau SMA untuk kelas Reguler maupun Privat. Untuk kelas Privat, tentukan titik rumah pada peta agar jarak dan ongkos dihitung otomatis oleh server.') }}
            </p>
        </div>
    </section>

    @if ($this->catalogPackages->isNotEmpty())
        <section aria-labelledby="daftar-paket-heading" class="space-y-4">
            <div style="--enter-i: 1" class="aqila-enter flex flex-wrap items-end justify-between gap-2">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Katalog Program
                    </span>
                    <h2 id="daftar-paket-heading" class="text-2xl font-extrabold tracking-tight text-ink-slate">
                        {{ __('Daftar Paket & Tarif Aktif') }}
                    </h2>
                </div>
                <p class="text-sm text-ink-slate/70">
                    {{ __('Klik paket untuk langsung memilihnya.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->catalogPackages as $catalogPackage)
                    <button
                        type="button"
                        wire:key="catalog-package-{{ $catalogPackage->id }}"
                        wire:click="selectPackage({{ $catalogPackage->id }})"
                        style="--enter-i: {{ $loop->index + 1 }}"
                        @class([
                            'aqila-enter cursor-pointer rounded-2xl border p-5 text-left transition duration-200 active:scale-[0.99] focus:outline-hidden focus:ring-2 focus:ring-deep-violet/40',
                            'border-deep-violet bg-soft-lavender/45 shadow-sm ring-2 ring-deep-violet/15' => $packageId === $catalogPackage->id,
                            'aqila-card-lift border-muted-border bg-white shadow-xs hover:border-aqila-purple/45 hover:shadow-md' => $packageId !== $catalogPackage->id,
                        ])
                    >
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-extrabold text-ink-slate">{{ $catalogPackage->name }}</span>
                            <div class="flex shrink-0 items-center gap-1.5">
                                @if ($packageId === $catalogPackage->id)
                                    <span class="rounded-full bg-deep-violet px-2.5 py-0.5 text-xs font-bold text-white">
                                        {{ __('Dipilih') }}
                                    </span>
                                @endif
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-xs font-bold',
                                    'bg-soft-lavender text-deep-violet' => $catalogPackage->class_type === 'privat',
                                    'bg-light-mint text-[#2f6e1f]' => $catalogPackage->class_type !== 'privat',
                                ])>
                                    {{ ucfirst($catalogPackage->class_type) }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs font-medium text-ink-slate/70">
                            <span>{{ __('Jenjang :grade', ['grade' => $catalogPackage->grade_level]) }}</span>
                            <span>&bull;</span>
                            <span>{{ __(':count sesi', ['count' => $catalogPackage->session_count]) }}</span>
                            <span>&bull;</span>
                            <span>{{ __(':minutes mnt/sesi', ['minutes' => $catalogPackage->duration_minutes]) }}</span>
                        </div>
                        <div class="mt-4 text-xl font-extrabold tabular-nums text-deep-violet">
                            Rp {{ number_format((float) $catalogPackage->price, 0, ',', '.') }}
                        </div>
                    </button>
                @endforeach
            </div>
        </section>
    @else
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Belum ada paket aktif') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Paket belajar belum tersedia saat ini. Silakan hubungi admin atau kembali beberapa saat lagi.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
        <div class="space-y-6 lg:col-span-2">
            <section style="--enter-i: 2" class="aqila-enter overflow-hidden rounded-2xl border border-deep-violet/25 bg-white shadow-md shadow-deep-violet/10 dark:border-muted-border dark:shadow-black/30">
                <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
                <div class="space-y-5 p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold text-ink-slate">{{ __('Detail Pemesanan') }}</h2>

                    @if ($lockedPackage !== null)
                        <div
                            wire:key="locked-package-{{ $lockedPackage->id }}"
                            class="aqila-enter flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-aqila-purple/30 bg-soft-lavender/35 p-4 sm:p-5"
                        >
                            <div class="space-y-2">
                                <div class="text-xs font-bold uppercase tracking-wider text-deep-violet">
                                    {{ __('Paket Terpilih') }}
                                </div>
                                <div class="text-lg font-extrabold text-ink-slate">
                                    {{ $lockedPackage->name }}
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                    <span @class([
                                        'rounded-full px-2.5 py-0.5',
                                        'bg-soft-lavender text-deep-violet' => $lockedPackage->class_type === 'privat',
                                        'bg-light-mint text-[#2f6e1f]' => $lockedPackage->class_type !== 'privat',
                                    ])>
                                        {{ $lockedPackage->class_type === 'privat' ? __('Privat (Mentor ke Rumah)') : __('Reguler (di Cabang)') }}
                                    </span>
                                    <span class="rounded-full border border-muted-border bg-white px-2.5 py-0.5 text-ink-slate">
                                        {{ __('Jenjang :grade', ['grade' => $lockedPackage->grade_level]) }}
                                    </span>
                                    <span class="text-ink-slate/70">
                                        {{ __(':count sesi', ['count' => $lockedPackage->session_count]) }} &bull; {{ __(':minutes mnt/sesi', ['minutes' => $lockedPackage->duration_minutes]) }}
                                    </span>
                                </div>
                                <div class="text-base font-extrabold tabular-nums text-deep-violet">
                                    Rp {{ number_format((float) $lockedPackage->price, 0, ',', '.') }}
                                </div>
                            </div>

                            <flux:button
                                type="button"
                                wire:click="clearSelectedPackage"
                                variant="outline"
                                size="sm"
                                class="min-h-10 cursor-pointer"
                            >
                                {{ __('Ganti Paket') }}
                            </flux:button>
                        </div>
                        @error('package_id')
                            <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    @else
                        <div wire:key="package-filter-controls" class="aqila-enter space-y-5">
                            <p class="text-sm text-ink-slate/70">
                                {{ __('Pilih salah satu kartu paket di atas, atau gunakan filter di bawah untuk memilih paket.') }}
                            </p>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <flux:select wire:model.live="classType" label="{{ __('Jenis Kelas') }}" name="class_type">
                                    <option value="reguler">{{ __('Reguler (di Cabang)') }}</option>
                                    <option value="privat">{{ __('Privat (Mentor ke Rumah)') }}</option>
                                </flux:select>

                                <flux:select wire:model.live="gradeLevel" label="{{ __('Jenjang') }}" name="grade_level">
                                    <option value="TK">TK</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="SMA">SMA</option>
                                </flux:select>
                            </div>

                            <div>
                                <flux:select wire:model.live="packageId" label="{{ __('Paket Belajar') }}" name="package_id">
                                    <option value="">{{ __('Pilih paket...') }}</option>
                                    @foreach ($this->packages as $pkg)
                                        <option value="{{ $pkg->id }}" wire:key="package-opt-{{ $pkg->id }}">
                                            {{ $pkg->name }} - Rp {{ number_format((float) $pkg->price, 0, ',', '.') }} ({{ $pkg->session_count }} sesi)
                                        </option>
                                    @endforeach
                                </flux:select>
                                @error('package_id')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    @if ($lockedPackage === null)
                        <div class="rounded-xl border border-muted-border bg-lavender-gray px-4 py-3 text-sm text-ink-slate/75">
                            {{ __('Pilih paket belajar terlebih dahulu untuk mengatur jadwal kelas reguler atau lokasi kelas privat.') }}
                        </div>
                    @elseif ($classType === 'reguler')
                        <div wire:key="reguler-section" class="aqila-enter space-y-4 border-t border-muted-border pt-5">
                            <flux:select wire:model.live="branchId" label="{{ __('Cabang Aktif') }}" name="branch_id">
                                <option value="">{{ __('Pilih cabang...') }}</option>
                                @foreach ($this->activeBranches as $branch)
                                    <option value="{{ $branch->id }}" wire:key="branch-opt-{{ $branch->id }}">
                                        {{ $branch->name }}{{ $branch->is_central ? ' (Pusat)' : '' }}
                                    </option>
                                @endforeach
                            </flux:select>

                            @if ($this->activeBranches->isEmpty())
                                <p class="text-sm font-medium text-amber-700">
                                    {{ __('Belum ada cabang aktif yang disetujui.') }}
                                </p>
                            @endif

                            <div>
                                <flux:select wire:model.live="branchClassId" label="{{ __('Jadwal Kelas Tersedia') }}" name="branch_class_id">
                                    <option value="">{{ __('Pilih jadwal kelas...') }}</option>
                                    @foreach ($this->availableBranchClasses as $branchClass)
                                        <option value="{{ $branchClass->id }}" wire:key="branch-class-opt-{{ $branchClass->id }}">
                                            {{ $branchClass->title }} ({{ $branchClass->day_schedule }}) - sisa {{ $branchClass->seat_capacity - $branchClass->seats_taken }} kursi
                                        </option>
                                    @endforeach
                                </flux:select>
                                @if ($branchId !== null && $packageId !== null && $this->availableBranchClasses->isEmpty())
                                    <p class="mt-1 text-sm text-ink-slate/65">
                                        {{ __('Belum ada jadwal kelas reguler yang tersedia atau semua kuota telah penuh.') }}
                                    </p>
                                @endif
                                @error('branch_class_id')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @else
                        <div wire:key="private-section" class="aqila-enter space-y-4 border-t border-muted-border pt-5">
                            <div>
                                <flux:select wire:model.live="mentorId" label="{{ __('Mentor Privat (Opsional)') }}" name="mentor_id">
                                    <option value="">{{ __('Otomatis (hitung jarak dari Cabang Pusat)') }}</option>
                                    @foreach ($this->activeMentors as $mentor)
                                        <option value="{{ $mentor->id }}" wire:key="mentor-opt-{{ $mentor->id }}">
                                            {{ $mentor->user?->name ?? 'Mentor #'.$mentor->id }} (radius {{ $mentor->service_radius_km }} km)
                                        </option>
                                    @endforeach
                                </flux:select>
                                @error('mentor_id')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <flux:textarea
                                    wire:model.blur="studentAddress"
                                    label="{{ __('Alamat Lengkap Lokasi Belajar') }}"
                                    name="student_address"
                                    rows="3"
                                    placeholder="{{ __('Nama jalan, nomor rumah, RT/RW, kelurahan, patokan...') }}"
                                />
                                @error('student_address')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-ink-slate">
                                        {{ __('Tentukan Titik Rumah di Peta') }}
                                    </span>
                                    @if ($this->originPoint !== null)
                                        @php
                                            $originCoordsHeader = number_format((float) $this->originPoint['lat'], 7, '.', '').','.number_format((float) $this->originPoint['lng'], 7, '.', '');
                                            $originMapsUrlHeader = $this->originPoint['maps_url']
                                                ?? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($originCoordsHeader);
                                        @endphp
                                        <a
                                            href="{{ $originMapsUrlHeader }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            title="{{ __('Buka titik asal di Google Maps') }}"
                                            class="inline-flex items-center gap-1 rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-semibold text-deep-violet transition hover:underline"
                                        >
                                            <span>{{ __('Titik asal: :label', ['label' => $this->originPoint['label']]) }}</span>
                                            <span aria-hidden="true">↗</span>
                                        </a>
                                    @endif
                                </div>
                                
                                <div class="space-y-2 rounded-xl border border-muted-border bg-lavender-gray/60 p-3.5">
                                    <label for="google_maps_link" class="block text-xs font-bold text-ink-slate">
                                        {{ __('Punya titik dari Google Maps? Tempel link atau koordinatnya di sini') }}
                                    </label>
                                    <div class="flex flex-col gap-2 sm:flex-row">
                                        <input
                                            id="google_maps_link"
                                            type="text"
                                            wire:model.live.debounce.200ms="googleMapsLink"
                                            wire:keydown.enter.prevent="applyGoogleMapsLink"
                                            placeholder="https://maps.app.goo.gl/... atau -6.2088, 106.8456"
                                            class="min-h-10 flex-1 rounded-xl border border-muted-border bg-white px-3 text-sm text-ink-slate placeholder:text-ink-slate/45 focus:border-deep-violet focus:ring-2 focus:ring-deep-violet/20 focus:outline-hidden"
                                        />
                                        <button
                                            type="button"
                                            wire:click="applyGoogleMapsLink"
                                            wire:loading.attr="disabled"
                                            wire:target="applyGoogleMapsLink"
                                            class="aqila-morph-btn min-h-10 shrink-0 cursor-pointer rounded-xl bg-deep-violet px-4 text-xs font-bold text-white transition duration-200 hover:bg-aqila-purple active:scale-[0.98] disabled:cursor-wait disabled:opacity-80"
                                        >
                                            <span class="aqila-morph-idle">
                                                <flux:icon.map-pin class="size-3.5" />
                                                <span>{{ __('Ambil Titik') }}</span>
                                            </span>
                                            <span class="aqila-morph-busy" aria-hidden="true">
                                                <svg class="size-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                                </svg>
                                                <span>{{ __('Mencari...') }}</span>
                                            </span>
                                        </button>
                                    </div>
                                    <p class="text-[11px] leading-relaxed text-ink-slate/65">
                                        {{ __('Di aplikasi Google Maps, cari rumah/warung patokan → tekan Bagikan → Salin link, lalu tempel di sini. Pin bakal pindah otomatis.') }}
                                    </p>
                                    @if ($googleMapsStatus !== '')
                                        <p class="aqila-enter rounded-lg border border-persada-green/35 bg-light-mint/70 px-3 py-1.5 text-xs font-semibold text-[#2f6e1f]">
                                            {{ $googleMapsStatus }}
                                        </p>
                                    @endif
                                    @if ($googleMapsError !== '')
                                        <p class="aqila-enter rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900">
                                            {{ $googleMapsError }}
                                        </p>
                                    @endif
                                </div>

                                @if ($this->originPoint === null)
                                    <flux:callout variant="warning" icon="map-pin">
                                        <flux:callout.heading>{{ __('Referensi lokasi belum tersedia') }}</flux:callout.heading>
                                        <flux:callout.text>
                                            {{ __('Cabang pusat aktif atau koordinat mentor belum tersedia di sistem. Peta dan perhitungan jarak tidak dapat dijalankan sebelum referensi lokasi ditambahkan.') }}
                                        </flux:callout.text>
                                    </flux:callout>
                                @else
                                   <div
                                        wire:ignore
                                        wire:key="private-map-wrapper"
                                        x-data="bookingDistanceMap({ defaultStyle: 'street',
                                            originLat: @js($this->originPoint['lat']),
                                            originLng: @js($this->originPoint['lng']),
                                            originLabel: @js($this->originPoint['label']),
                                            originMapsUrl: @js($this->originPoint['maps_url'] ?? null),
                                            studentLat: @js($studentLat),
                                            studentLng: @js($studentLng),
                                        })"
                                        class="space-y-2.5"
                                    >
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="inline-flex rounded-xl border border-muted-border bg-lavender-gray p-0.5">
                                                <button
                                                    type="button"
                                                    @click="setMapStyle('satellite')"
                                                    :class="mapStyle === 'satellite'
                                                        ? 'bg-deep-violet text-white shadow-xs'
                                                        : 'text-ink-slate/75 hover:text-ink-slate'"
                                                    class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-bold transition duration-200 active:scale-[0.97]"
                                                >
                                                    {{ __('Satelit') }}
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="setMapStyle('street')"
                                                    :class="mapStyle === 'street'
                                                        ? 'bg-deep-violet text-white shadow-xs'
                                                        : 'text-ink-slate/75 hover:text-ink-slate'"
                                                    class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-bold transition duration-200 active:scale-[0.97]"
                                                >
                                                    {{ __('Peta Jalan') }}
                                                </button>
                                            </div>

                                            <button
                                                type="button"
                                                @click="useCurrentLocation()"
                                                :disabled="locating"
                                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-aqila-purple/35 bg-soft-lavender px-3 py-1.5 text-xs font-bold text-deep-violet transition duration-200 hover:bg-deep-violet hover:text-white active:scale-[0.98] disabled:cursor-wait disabled:opacity-60"
                                            >
                                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.364 0a6.364 6.364 0 1 1-12.728 0 6.364 6.364 0 0 1 12.728 0Z" />
                                                    <circle cx="12" cy="12" r="2.2" fill="currentColor" stroke="none" />
                                                </svg>
                                                <span x-text="locating ? 'Mencari lokasi...' : 'Gunakan Lokasi Saya'"></span>
                                            </button>
                                        </div>

                                        <div
                                            x-ref="mapContainer"
                                            class="h-80 w-full overflow-hidden rounded-xl border border-muted-border bg-lavender-gray"
                                            role="region"
                                            aria-label="{{ __('Peta pemilihan titik lokasi belajar privat') }}"
                                        ></div>

                                        <p class="text-xs leading-relaxed text-ink-slate/70">
                                            {{ __('Klik peta atau tekan Gunakan Lokasi Saya untuk menaruh pin rumah (oranye), lalu geser pin oranye agar pas di titik rumah. Titik biru menandakan lokasi perangkat saat ini dan pin gelap adalah titik asal.') }}
                                        </p>

                                        <div
                                            x-show="locationStatus && !locationError"
                                            x-cloak
                                            x-text="locationStatus"
                                            class="rounded-xl border border-persada-green/35 bg-light-mint/70 px-3 py-2 text-xs font-semibold text-[#2f6e1f]"
                                        ></div>

                                        <div
                                            x-show="locationError"
                                            x-cloak
                                            x-text="locationError"
                                            class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
                                        ></div>

                                        <div
                                            x-show="mapError"
                                            x-cloak
                                            class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
                                        >
                                            {{ __('Peta tidak dapat dimuat di browser ini. Anda tetap dapat memasukkan koordinat Latitude dan Longitude secara manual di bawah.') }}
                                        </div>
                                    </div>

                                    @php
                                        $syncOriginCoords = number_format((float) $this->originPoint['lat'], 7, '.', '').','.number_format((float) $this->originPoint['lng'], 7, '.', '');
                                        $syncOriginMapsUrl = $this->originPoint['maps_url']
                                            ?? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($syncOriginCoords);
                                        $syncStudentCoords = (is_numeric($studentLat) && is_numeric($studentLng))
                                            ? number_format((float) $studentLat, 7, '.', '').','.number_format((float) $studentLng, 7, '.', '')
                                            : null;
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-muted-border bg-lavender-gray/50 px-3.5 py-2.5 text-xs font-semibold">
                                        <a
                                            href="{{ $syncOriginMapsUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-deep-violet hover:underline"
                                        >
                                            {{ __('Buka :label di Google Maps ↗', ['label' => $this->originPoint['label']]) }}
                                        </a>
                                        @if ($syncStudentCoords !== null)
                                            <a
                                                href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($syncStudentCoords) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-deep-violet hover:underline"
                                            >
                                                {{ __('Lihat titik rumah di Google Maps ↗') }}
                                            </a>
                                            <a
                                                href="https://www.google.com/maps/dir/?api=1&origin={{ rawurlencode($syncOriginCoords) }}&destination={{ rawurlencode($syncStudentCoords) }}&travelmode=two-wheeler"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-ink-slate/75 hover:text-deep-violet hover:underline"
                                            >
                                                {{ __('Cek rute motor di Google Maps ↗') }}
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 gap-4 pt-1 sm:grid-cols-2">
                                    <flux:input
                                        wire:model.live.debounce.400ms="studentLat"
                                        type="number"
                                        step="0.0000001"
                                        min="-90"
                                        max="90"
                                        label="{{ __('Latitude Rumah (Fallback Manual)') }}"
                                        name="student_lat"
                                        placeholder="-6.2000000"
                                    />
                                    <flux:input
                                        wire:model.live.debounce.400ms="studentLng"
                                        type="number"
                                        step="0.0000001"
                                        min="-180"
                                        max="180"
                                        label="{{ __('Longitude Rumah (Fallback Manual)') }}"
                                        name="student_lng"
                                        placeholder="106.8166667"
                                    />
                                </div>
                                @error('student_lat')
                                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                                @error('student_lng')
                                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-4 border-t border-muted-border pt-5 sm:grid-cols-2">
                        <div>
                            <flux:input
                                wire:model.blur="scheduledAt"
                                type="datetime-local"
                                label="{{ __('Jadwal Sesi Pertama') }}"
                                name="scheduled_at"
                            />
                            @error('scheduled_at')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <flux:input
                                wire:model.live.debounce.300ms="affiliateCode"
                                type="text"
                                label="{{ __('Kode Afiliator (Opsional)') }}"
                                name="affiliate_code"
                                placeholder="{{ __('Contoh: AQILA01') }}"
                            />
                            @if ($this->affiliateFeedback !== null)
                                <p @class([
                                    'mt-1 text-sm font-medium',
                                    'text-[#2f6e1f]' => $this->affiliateFeedback['valid'],
                                    'text-rose-600' => ! $this->affiliateFeedback['valid'],
                                ])>
                                    {{ $this->affiliateFeedback['message'] }}
                                </p>
                            @endif
                            @error('affiliate_code')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @auth
                        <div class="border-t border-muted-border pt-5">
                            <flux:input
                                wire:model.blur="phoneWa"
                                type="tel"
                                label="{{ __('Nomor WhatsApp Aktif') }}"
                                name="phone_wa"
                                placeholder="081234567890"
                            />
                            @error('phone_wa')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endauth
                </div>
            </section>
        </div>

        <aside style="--enter-i: 3" class="aqila-enter space-y-4 lg:sticky lg:top-24">
            <div class="overflow-hidden rounded-2xl border border-deep-violet/25 bg-white shadow-md shadow-deep-violet/10 dark:border-muted-border dark:shadow-black/30">
                <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet to-persada-green"></div>
                <div class="space-y-4 p-6">
                    <h2 class="text-lg font-extrabold text-ink-slate">{{ __('Ringkasan Biaya') }}</h2>

                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-ink-slate/70">{{ __('Harga Paket') }}</dt>
                            <dd class="font-bold tabular-nums text-ink-slate">Rp {{ number_format($this->pricePreview['base_price'], 0, ',', '.') }}</dd>
                        </div>

                        @if ($classType === 'privat')
                            <div class="flex justify-between gap-2">
                                <dt class="text-ink-slate/70">{{ __('Jarak Terhitung') }}</dt>
                                <dd class="font-bold tabular-nums text-ink-slate">
                                    @if ($this->distancePreview !== null)
                                        {{ number_format($this->distancePreview['distance_km'], 2, ',', '.') }} km ({{ $this->distancePreview['billable_km'] }} km ditagih)
                                    @else
                                        <span class="text-ink-slate/55">{{ __('Pilih titik peta') }}</span>
                                    @endif
                                </dd>
                            </div>

                            <div class="flex justify-between gap-2">
                                <dt class="text-ink-slate/70">{{ __('Ongkos Jarak') }}</dt>
                                <dd class="font-bold tabular-nums text-ink-slate">Rp {{ number_format($this->pricePreview['distance_fee'], 0, ',', '.') }}</dd>
                            </div>
                        @endif

                        @if ($this->taxPercent > 0)
                            <div class="flex justify-between gap-2">
                                <dt class="text-ink-slate/70">{{ __('Pajak (:percent%)', ['percent' => $this->taxPercent]) }}</dt>
                                <dd class="font-bold tabular-nums text-ink-slate">Rp {{ number_format($this->pricePreview['tax_amount'], 0, ',', '.') }}</dd>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-2 rounded-xl border border-aqila-purple/25 bg-soft-lavender/40 px-4 py-3">
                            <dt class="text-sm font-bold text-deep-violet">{{ __('Estimasi Total') }}</dt>
                            <dd
                                data-roll-currency="{{ (int) round($this->pricePreview['total_amount']) }}"
                                wire:loading.class="opacity-50"
                                wire:target="selectPackage,clearSelectedPackage,classType,gradeLevel,packageId,mentorId,studentLat,studentLng,setCoordinates,applyGoogleMapsLink"
                                class="font-display text-xl font-extrabold tabular-nums text-deep-violet transition-opacity duration-150"
                            >
                                <span wire:ignore>Rp {{ number_format($this->pricePreview['total_amount'], 0, ',', '.') }}</span>
                            </dd>
                        </div>
                    </dl>

                    <p class="text-xs leading-relaxed text-ink-slate/65">
                        {{ __('Nominal final dihitung ulang di server saat tagihan diterbitkan.') }}
                    </p>

                    @guest
                        <div class="space-y-3 border-t border-muted-border pt-4">
                            @if ($draftSaved)
                                <flux:callout variant="success" icon="check-circle">
                                    <flux:callout.text>
                                        {{ __('Draft pemesanan tersimpan. Masuk atau daftar untuk menerbitkan tagihan.') }}
                                    </flux:callout.text>
                                </flux:callout>
                            @endif

                            <flux:button
                                wire:click="saveDraft"
                                variant="primary"
                                class="min-h-11 w-full cursor-pointer data-loading:cursor-wait data-loading:opacity-90"
                                :loading="false"
                                wire:loading.attr="disabled"
                                wire:target="saveDraft"
                            >
                                <span class="aqila-morph-btn">
                                    <span class="aqila-morph-idle">{{ __('Simpan Draft & Lanjutkan') }}</span>
                                    <span class="aqila-morph-busy" aria-hidden="true">
                                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                        </svg>
                                        <span>{{ __('Menyimpan Draft...') }}</span>
                                    </span>
                                </span>
                            </flux:button>

                            <flux:button
                                wire:click="redirectToGoogle"
                                variant="outline"
                                class="min-h-11 w-full cursor-pointer"
                            >
                                {{ __('Login Google') }}
                            </flux:button>

                            <div class="grid grid-cols-2 gap-2">
                                <flux:button
                                    wire:click="redirectToLogin"
                                    variant="ghost"
                                    class="min-h-11 w-full cursor-pointer"
                                >
                                    {{ __('Login Email') }}
                                </flux:button>
                                <flux:button
                                    wire:click="redirectToRegister"
                                    variant="ghost"
                                    class="min-h-11 w-full cursor-pointer"
                                >
                                    {{ __('Daftar Email') }}
                                </flux:button>
                            </div>
                        </div>
                    @else
                        <div class="space-y-3 border-t border-muted-border pt-4">
                            @if ($this->isAccountBlocked)
                                <flux:callout variant="danger" icon="no-symbol">
                                    <flux:callout.heading>{{ __('Akun Ditahan Sementara') }}</flux:callout.heading>
                                    <flux:callout.text>
                                        {{ __('Akun Anda sedang diblokir sehingga tidak dapat menerbitkan tagihan baru. Hubungi admin untuk bantuan.') }}
                                    </flux:callout.text>
                                </flux:callout>
                            @elseif ($this->isOnInvoiceLimitHold)
                                <flux:callout variant="warning" icon="clock">
                                    <flux:callout.heading>{{ __('Tahan Sementara: Batas Tagihan Tercapai') }}</flux:callout.heading>
                                    <flux:callout.text>
                                        {{ __('Anda memiliki :count tagihan aktif (maksimal :max). Selesaikan tagihan berikut terlebih dahulu.', ['count' => $this->openInvoices->count(), 'max' => $this->maxOpenInvoices]) }}
                                    </flux:callout.text>
                                </flux:callout>
                            @endif

                            @if ($this->openInvoices->isNotEmpty())
                                <div class="space-y-1.5 rounded-xl border border-amber-200 bg-amber-50/75 p-3.5">
                                    <div class="text-xs font-bold uppercase tracking-wider text-amber-800">
                                        {{ __('Tagihan Aktif Anda') }}
                                    </div>
                                    <ul class="space-y-1.5">
                                        @foreach ($this->openInvoices as $openInvoice)
                                            <li wire:key="open-invoice-{{ $openInvoice->id }}">
                                                <a
                                                    href="{{ route('payment.show', $openInvoice) }}"
                                                    wire:navigate
                                                    class="flex items-center justify-between gap-2 text-xs font-semibold text-amber-800 underline-offset-2 transition-colors duration-150 hover:text-deep-violet hover:underline"
                                                >
                                                    <span class="font-mono">{{ $openInvoice->invoice_number }}</span>
                                                    <span class="tabular-nums">Rp {{ number_format((float) $openInvoice->amount, 0, ',', '.') }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @error('user')
                                <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('invoice_limit')
                                <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror

                            <flux:button
                                wire:click="submitBooking"
                                variant="primary"
                                class="min-h-11 w-full cursor-pointer data-loading:cursor-wait data-loading:opacity-90"
                                :loading="false"
                                :disabled="$this->isAccountBlocked || $this->isOnInvoiceLimitHold"
                                wire:loading.attr="disabled"
                                wire:target="submitBooking"
                            >
                                <span class="aqila-morph-btn">
                                    <span class="aqila-morph-idle">{{ __('Terbitkan Tagihan') }}</span>
                                    <span class="aqila-morph-busy" aria-hidden="true">
                                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                        </svg>
                                        <span>{{ __('Menerbitkan Tagihan...') }}</span>
                                    </span>
                                </span>
                            </flux:button>
                        </div>
                    @endguest
                </div>
            </div>
        </aside>
    </div>
</div>


### FILE: resources/views/pages/branches/⚡index.blade.php

php
<?php

use App\Models\Branch;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Cabang & Jadwal')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Branch>
     */
    #[Computed]
    public function branches(): Collection
    {
        return Branch::query()
            ->where('status', 'approved')
            ->with([
                'classes' => fn ($query) => $query
                    ->where('status', 'approved')
                    ->with('package')
                    ->orderBy('title'),
            ])
            ->orderByDesc('is_central')
            ->orderByDesc('purple_verified_at')
            ->orderBy('name')
            ->get();
    }
};
?>

<div class="space-y-8">
    @push('meta')
        @php
            $branchesMetaDescription = 'Daftar cabang resmi Bimbel Aqila Persada beserta jadwal kelas reguler yang sudah disetujui dan sisa kursi tersedia.';
            $branchesCanonicalUrl = route('branches.index');
            $branchesBreadcrumb = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Cabang & Jadwal Kelas', 'item' => $branchesCanonicalUrl],
                ],
            ];
            $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        @endphp
        <meta name="description" content="{{ $branchesMetaDescription }}">
        <link rel="canonical" href="{{ $branchesCanonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Cabang &amp; Jadwal Kelas - Bimbel Aqila Persada">
        <meta property="og:description" content="{{ $branchesMetaDescription }}">
        <meta property="og:url" content="{{ $branchesCanonicalUrl }}">
        <script type="application/ld+json">{!! json_encode($branchesBreadcrumb, $jsonFlags) !!}</script>
    @endpush

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl space-y-3">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Lokasi Resmi
                </span>
                <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Cabang &amp; Jadwal Kelas</h1>
                <p class="text-sm leading-relaxed text-white/90 sm:text-base">Hanya menampilkan cabang dan jadwal kelas reguler yang telah disetujui pusat.</p>
            </div>
            <a href="{{ route('booking.create') }}" class="group inline-flex items-center justify-center gap-1.5 rounded-full bg-persada-green px-5 py-2.5 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                Pesan Kelas
                <svg class="size-4 transition-transform duration-200 group-hover:translate-x-0.5 motion-reduce:transform-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                </svg>
            </a>
        </div>
    </section>

    @if ($this->branches->isEmpty())
        <div class="rounded-2xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
            Belum ada cabang aktif yang tersedia saat ini.
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($this->branches as $branch)
                @php
                    $barClass = $branch->purple_verified_at !== null
                        ? 'bg-gradient-to-r from-aqila-purple to-persada-green'
                        : ($branch->is_central ? 'bg-deep-violet' : 'bg-aqila-purple/70');
                @endphp
                <article wire:key="branch-{{ $branch->id }}" style="--enter-i: {{ $loop->index }}" class="aqila-card-lift aqila-enter flex flex-col justify-between overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs transition duration-200 hover:border-aqila-purple/45 hover:shadow-md">
                    <div class="h-1.5 w-full {{ $barClass }}"></div>

                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-extrabold text-ink-slate">{{ $branch->name }}</h2>
                                    @if ($branch->is_central)
                                        <span class="rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                                            Cabang Pusat
                                        </span>
                                    @endif
                                    @if ($branch->purple_verified_at !== null)
                                        <span class="rounded-full bg-deep-violet px-2.5 py-0.5 text-xs font-bold text-light-mint">
                                            Terverifikasi Ungu
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm leading-relaxed text-ink-slate/80">{{ $branch->address }}</p>
                                <p class="text-xs font-medium text-ink-slate/65">
                                    Kapasitas ruangan: {{ $branch->capacity }} siswa
                                    @if (filled($branch->schedule_note))
                                        &middot; {{ $branch->schedule_note }}
                                    @endif
                                </p>
                            </div>

                            <div class="space-y-2.5 border-t border-muted-border pt-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-deep-violet">Jadwal Kelas Aktif</p>
                                @if ($branch->classes->isEmpty())
                                    <p class="text-sm text-ink-slate/65">Belum ada kelas reguler yang dibuka pada cabang ini.</p>
                                @else
                                    <ul class="space-y-2">
                                        @foreach ($branch->classes as $branchClass)
                                            @php($remainingSeats = max(0, $branchClass->seat_capacity - $branchClass->seats_taken))
                                            <li wire:key="branch-class-{{ $branchClass->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-muted-border/80 bg-lavender-gray px-3.5 py-2.5 text-sm transition duration-200 hover:border-aqila-purple/35 hover:bg-soft-lavender/35">
                                                <div>
                                                    <p class="font-bold text-ink-slate">{{ $branchClass->title }}</p>
                                                    <p class="text-xs text-ink-slate/65">
                                                        {{ $branchClass->day_schedule }}
                                                        @if ($branchClass->package !== null)
                                                            &middot; {{ $branchClass->package->name }} ({{ $branchClass->package->grade_level }})
                                                        @endif
                                                    </p>
                                                </div>
                                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $remainingSeats > 0 ? 'bg-light-mint text-[#2f6e1f]' : 'border border-rose-200 bg-rose-50 text-rose-700' }}">
                                                    {{ $remainingSeats > 0 ? 'Sisa '.$remainingSeats.' kursi' : 'Penuh' }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="mt-5 border-t border-muted-border pt-4">
                            <a href="{{ route('booking.create') }}" class="group inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                                <span>Daftar di cabang ini</span>
                                <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:translate-x-1 motion-reduce:transform-none">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>


### FILE: resources/views/pages/mentor/⚡branch.blade.php

php
<?php

use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\MentorProfile;
use App\Models\Package;
use App\Models\User;
use App\Services\MentorOperationsService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Cabang Mandiri & Kelas')] #[Layout('layouts::public')] class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $address = '';

    public string $lat = '';

    public string $lng = '';

    public int $capacity = 5;

    public string $scheduleNote = '';

    public bool $agreementAccepted = false;

    /** @var array<int, mixed> */
    public array $photos = [];

    public string $packageId = '';

    public string $classTitle = '';

    public string $daySchedule = '';

    public int $seatCapacity = 1;

    public ?string $branchSuccessMessage = null;

    public ?string $classSuccessMessage = null;

    public function mount(): void
    {
        $branch = $this->branch;
        if ($branch instanceof Branch && $branch->status === 'rejected') {
            $this->name = $branch->name;
            $this->address = $branch->address;
            $this->lat = (string) $branch->lat;
            $this->lng = (string) $branch->lng;
            $this->capacity = (int) $branch->capacity;
            $this->scheduleNote = (string) ($branch->schedule_note ?? '');
        } elseif ($branch instanceof Branch && $branch->status === 'approved') {
            $this->seatCapacity = min(5, max(1, (int) $branch->capacity));
        }
    }

    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->where('user_id', $user->id)->first();
    }

    #[Computed]
    public function branch(): ?Branch
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile) {
            return null;
        }

        return Branch::query()->where('mentor_id', $profile->id)->first();
    }

    /**
     * @return Collection<int, BranchClass>
     */
    #[Computed]
    public function branchClasses(): Collection
    {
        $branch = $this->branch;
        if (! $branch instanceof Branch) {
            return new Collection;
        }

        return BranchClass::query()
            ->with('package')
            ->where('branch_id', $branch->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function regularPackages(): Collection
    {
        return Package::query()
            ->where('class_type', 'reguler')
            ->where('is_active', true)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    public function submitBranch(MentorOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->branchSuccessMessage = null;

        /** @var list<UploadedFile> $uploadedPhotos */
        $uploadedPhotos = array_values(array_filter(
            $this->photos,
            fn (mixed $item): bool => $item instanceof UploadedFile,
        ));

        try {
            $service->applyBranch(
                $user,
                [
                    'name' => $this->name,
                    'address' => $this->address,
                    'lat' => $this->lat !== '' ? $this->lat : null,
                    'lng' => $this->lng !== '' ? $this->lng : null,
                    'capacity' => $this->capacity,
                    'schedule_note' => $this->scheduleNote,
                    'agreement_accepted' => $this->agreementAccepted,
                ],
                $uploadedPhotos,
            );
        } catch (AuthorizationException $exception) {
            $this->addError('branch', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->photos = [];
        $this->agreementAccepted = false;
        $this->branchSuccessMessage = 'Pengajuan cabang mandiri berhasil dikirim dan menunggu pemeriksaan Admin Pusat.';
        unset($this->branch, $this->branchClasses);
    }

    public function submitBranchClass(MentorOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->classSuccessMessage = null;

        try {
            $service->createBranchClass($user, [
                'package_id' => $this->packageId !== '' ? (int) $this->packageId : null,
                'title' => $this->classTitle,
                'day_schedule' => $this->daySchedule,
                'seat_capacity' => $this->seatCapacity,
            ]);
        } catch (AuthorizationException $exception) {
            $this->addError('class', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->packageId = '';
        $this->classTitle = '';
        $this->daySchedule = '';
        $branch = $this->branch;
        $this->seatCapacity = $branch instanceof Branch ? min(5, max(1, (int) $branch->capacity)) : 1;
        $this->classSuccessMessage = 'Pengajuan kelas reguler berhasil dikirim dan menunggu persetujuan Admin Pusat.';
        unset($this->branchClasses);
    }
};
?>

<div class="space-y-6">
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Cabang Mandiri & Kelas') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Satu mentor dapat mengelola maksimal satu cabang mandiri dan membuka kelas reguler setelah cabang disetujui.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @php
        $prof = $this->profile;
        $branch = $this->branch;
    @endphp

    @if ($branchSuccessMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $branchSuccessMessage }}</p>
        </div>
    @endif

    @if ($classSuccessMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $classSuccessMessage }}</p>
        </div>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Akses Terkunci') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Pengajuan cabang mandiri hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</p>
                    </div>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @elseif ($branch !== null && $branch->status === 'approved')
        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $branch->name }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-3 py-1 text-xs font-bold text-[#2f6e1f]">
                            {{ __('Disetujui') }}
                        </span>
                        @if ($branch->purple_verified_at !== null)
                            <span class="inline-flex items-center rounded-full border border-aqila-purple/30 bg-soft-lavender px-3 py-1 text-xs font-bold text-deep-violet">
                                {{ __('Verifikasi Ungu') }}
                            </span>
                        @endif
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Alamat') }}</dt>
                        <dd class="mt-1 font-semibold text-ink-slate">{{ $branch->address }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Kapasitas Maksimal') }}</dt>
                        <dd class="mt-1 font-extrabold text-ink-slate">{{ $branch->capacity }} {{ __('siswa') }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Koordinat') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-ink-slate">{{ $branch->lat }}, {{ $branch->lng }}</dd>
                    </div>
                    @if (filled($branch->schedule_note))
                        <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:col-span-2">
                            <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Catatan Jadwal') }}</dt>
                            <dd class="mt-1 text-ink-slate/85">{{ $branch->schedule_note }}</dd>
                        </div>
                    @endif
                </dl>

                @if (is_array($branch->photos) && $branch->photos !== [])
                    <div class="flex flex-wrap gap-2.5 border-t border-muted-border pt-4">
                        @foreach ($branch->photos as $index => $photoPath)
                            <a
                                wire:key="branch-photo-{{ $index }}"
                                href="{{ asset('storage/'.$photoPath) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-9 items-center rounded-xl border border-aqila-purple/25 bg-soft-lavender/50 px-3.5 py-1.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                            >
                                {{ __('Foto #:num', ['num' => $index + 1]) }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="max-w-2xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Ajukan Kelas Reguler Baru') }}</h2>

                @if ($this->regularPackages->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada paket kelas reguler aktif yang tersedia saat ini.') }}
                    </p>
                @else
                    <form wire:submit="submitBranchClass" class="space-y-4">
                        <div>
                            <label for="class-package" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Paket Reguler') }}</label>
                            <select
                                id="class-package"
                                wire:model="packageId"
                                name="package_id"
                                class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                            >
                                <option value="">{{ __('Pilih paket reguler') }}</option>
                                @foreach ($this->regularPackages as $package)
                                    <option wire:key="reg-pkg-{{ $package->id }}" value="{{ $package->id }}">
                                        {{ $package->name }} ({{ $package->grade_level }})
                                    </option>
                                @endforeach
                            </select>
                            @error('package_id') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <flux:input wire:model="classTitle" label="{{ __('Judul Kelas') }}" name="title" placeholder="{{ __('Contoh: Kelas Matematika SD Pagi') }}" />
                            @error('title') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <flux:input wire:model="daySchedule" label="{{ __('Jadwal Hari & Jam') }}" name="day_schedule" placeholder="{{ __('Sabtu 09:00') }}" />
                                @error('day_schedule') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <flux:input wire:model="seatCapacity" type="number" min="1" :max="$branch->capacity" label="{{ __('Kapasitas Kursi (maks :max)', ['max' => $branch->capacity]) }}" name="seat_capacity" />
                                @error('seat_capacity') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @error('class') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        @error('branch') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                            {{ __('Ajukan Kelas Reguler') }}
                        </flux:button>
                    </form>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Daftar Kelas Cabang') }}</h2>

                @if ($this->branchClasses->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada kelas reguler yang diajukan.') }}
                    </p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-muted-border">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-bold uppercase tracking-wider text-ink-slate/70">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Judul Kelas') }}</th>
                                    <th class="px-4 py-3">{{ __('Paket') }}</th>
                                    <th class="px-4 py-3">{{ __('Jadwal') }}</th>
                                    <th class="px-4 py-3">{{ __('Kursi') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Catatan') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-muted-border bg-white">
                                @foreach ($this->branchClasses as $branchClass)
                                    @php
                                        $classBadgeClasses = match ($branchClass->status) {
                                            'approved' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                            'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
                                            'closed' => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                                            default => 'border-amber-200 bg-amber-50 text-amber-800',
                                        };
                                    @endphp
                                    <tr wire:key="mentor-branch-class-{{ $branchClass->id }}" class="transition hover:bg-lavender-gray/35">
                                        <td class="px-4 py-3 font-bold text-ink-slate">{{ $branchClass->title }}</td>
                                        <td class="px-4 py-3 text-ink-slate/80">{{ $branchClass->package?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-ink-slate/80">{{ $branchClass->day_schedule }}</td>
                                        <td class="px-4 py-3 font-semibold tabular-nums text-ink-slate">{{ $branchClass->seats_taken }} / {{ $branchClass->seat_capacity }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $classBadgeClasses }}">
                                                {{ match ($branchClass->status) {
                                                    'pending' => 'Menunggu',
                                                    'approved' => 'Disetujui',
                                                    'rejected' => 'Ditolak',
                                                    'closed' => 'Ditutup',
                                                    default => ucfirst($branchClass->status),
                                                } }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-ink-slate/65">
                                            {{ $branchClass->rejection_reason ?: '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @elseif ($branch !== null && in_array($branch->status, ['pending', 'survey', 'revoked'], true))
        @if ($branch->status === 'revoked')
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Cabang Mandiri Dicabut') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $branch->rejection_reason ?: __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
                        </p>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">
                            {{ $branch->status === 'survey' ? __('Cabang Dalam Tahap Survei') : __('Pengajuan Cabang Menunggu Pemeriksaan') }}
                        </h2>
                        <p class="text-sm leading-relaxed text-amber-900">
                            {{ __('Cabang ":name" di :address sedang diproses Admin Pusat.', ['name' => $branch->name, 'address' => $branch->address]) }}
                        </p>
                    </div>
                </div>
            </div>
        @endif
    @else
        @if ($branch !== null && $branch->status === 'rejected')
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Pengajuan Cabang Ditolak') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $branch->rejection_reason ?: __('Silakan perbarui data cabang dan ajukan ulang.') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <section class="max-w-2xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                    {{ $branch !== null && $branch->status === 'rejected' ? __('Ajukan Ulang Cabang Mandiri') : __('Formulir Pengajuan Cabang Mandiri') }}
                </h2>

                <form wire:submit="submitBranch" class="space-y-4">
                    <div>
                        <flux:input wire:model="name" label="{{ __('Nama Cabang') }}" name="name" placeholder="{{ __('Contoh: Cabang Mandiri Cakung') }}" />
                        @error('name') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="address" label="{{ __('Alamat Lengkap Cabang') }}" name="address" />
                        @error('address') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <flux:input wire:model="lat" type="text" label="{{ __('Latitude') }}" name="lat" placeholder="-6.2000000" />
                            @error('lat') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="lng" type="text" label="{{ __('Longitude') }}" name="lng" placeholder="106.8166667" />
                            @error('lng') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="capacity" type="number" min="1" max="100" label="{{ __('Kapasitas Maksimal') }}" name="capacity" />
                            @error('capacity') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="branch-schedule-note" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Jadwal Operasional (Opsional)') }}</label>
                        <textarea
                            id="branch-schedule-note"
                            wire:model="scheduleNote"
                            rows="3"
                            name="schedule_note"
                            class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                        ></textarea>
                        @error('schedule_note') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                        <label for="branch-photos" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Foto Lokasi Cabang (Maks 5 foto, JPG/PNG/WEBP)') }}</label>
                        <input
                            id="branch-photos"
                            type="file"
                            multiple
                            wire:model="photos"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="block w-full text-sm text-ink-slate/80 file:me-3 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15"
                        />
                        <p wire:loading wire:target="photos" class="mt-1.5 text-xs font-medium text-deep-violet">{{ __('Mengunggah foto...') }}</p>
                        @error('photos') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        @error('photos.*') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-muted-border bg-lavender-gray/40 p-3.5 text-sm text-ink-slate/85">
                        <input
                            type="checkbox"
                            wire:model="agreementAccepted"
                            name="agreement_accepted"
                            class="mt-0.5 size-4 shrink-0 rounded border-muted-border text-deep-violet focus:ring-aqila-purple/30"
                        />
                        <span>{{ __('Saya menyetujui komitmen operasional cabang mandiri dan bersedia mengikuti proses survei Admin Pusat.') }}</span>
                    </label>
                    @error('agreement_accepted') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                    @error('branch') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                        {{ $branch !== null && $branch->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Ajukan Cabang Mandiri') }}
                    </flux:button>
                </form>
            </div>
        </section>
    @endif
</div>


### FILE: resources/views/pages/settings/layout.blade.php

php
<div class="flex flex-col gap-6 md:flex-row md:items-start">
    <nav
        aria-label="{{ __('Settings') }}"
        class="w-full shrink-0 rounded-2xl border border-muted-border bg-white p-2.5 shadow-2xs md:w-[232px]"
    >
        <div class="flex flex-col gap-1">
            <a
                href="{{ route('profile.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('profile.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('profile.edit'),
                ])
            >
                {{ __('Profile') }}
            </a>
            <a
                href="{{ route('security.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('security.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('security.edit'),
                ])
            >
                {{ __('Security') }}
            </a>
        </div>
    </nav>

    <div class="min-w-0 flex-1 overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white shadow-2xs">
        <div class="p-6 sm:p-7">
            <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $heading ?? '' }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">{{ $subheading ?? '' }}</p>

            <div class="mt-6 w-full max-w-xl border-t border-muted-border/80 pt-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>


### FILE: resources/views/pages/⚡home.blade.php

php
<?php

use App\Models\FaqTestimonial;
use App\Models\Package;
use App\Models\Post;
use App\Services\PublicContentService;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Bimbel Aqila Persada Semarang | Les Privat & Reguler')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function packages(): Collection
    {
        return Package::query()
            ->where('is_active', true)
            ->orderBy('class_type')
            ->orderBy('grade_level')
            ->orderBy('price')
            ->get();
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    #[Computed]
    public function testimonials(): Collection
    {
        return app(PublicContentService::class)->publishedTestimonials(6);
    }

    /**
     * @return Collection<int, Post>
     */
    #[Computed]
    public function latestPosts(): Collection
    {
        return app(PublicContentService::class)->latestPublishedPosts(3);
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    #[Computed]
    public function faqs(): Collection
    {
        return app(PublicContentService::class)->publishedFaqs(5);
    }
};
?>

<div
    class="w-full"
    x-data="{
        revealObs: null,
        initReveals() {
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const targets = this.$el.querySelectorAll('[data-ah-reveal], [data-ah-stagger] > *, .ah-expand-panel > *');
            if (reduced || !('IntersectionObserver' in window)) {
                targets.forEach((el) => el.classList.add('is-in'));
                return;
            }
            this.$el.classList.add('ah-ready');
            this.revealObs = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-in');
                        this.revealObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });

            targets.forEach((el) => {
                if (el.getBoundingClientRect().top < window.innerHeight * 0.94) {
                    el.classList.add('is-in');
                } else {
                    this.revealObs.observe(el);
                }
            });
        },
        init() {
            this.$nextTick(() => this.initReveals());
        },
        destroy() {
            if (this.revealObs) {
                this.revealObs.disconnect();
                this.revealObs = null;
            }
        }
    }"
>
    <style>
        .ah-hero-grid {
            background-color: #faf8fc;
            background-image:
                linear-gradient(to right, rgba(107, 35, 128, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(107, 35, 128, 0.045) 1px, transparent 1px);
            background-size: 36px 36px;
        }

        .ah-hero-card {
            box-shadow:
                0 1px 2px rgba(30, 27, 36, 0.04),
                0 14px 34px -14px rgba(43, 19, 53, 0.14);
        }

        .ah-ready [data-ah-reveal],
        .ah-ready [data-ah-stagger] > *,
        .ah-ready .ah-expand-panel > * {
            opacity: 0;
            transform: translate3d(0, 18px, 0);
            transition:
                opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1),
                transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }

        .ah-ready .ah-expand-panel > * {
            transform: translate3d(0, 14px, 0) scale(0.975);
        }

        .ah-ready [data-ah-reveal].is-in,
        .ah-ready [data-ah-stagger] > .is-in,
        .ah-ready .ah-expand-panel > .is-in {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        .ah-ready [data-ah-stagger] > *:nth-child(2),
        .ah-ready .ah-expand-panel > *:nth-child(2) { transition-delay: 70ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(3),
        .ah-ready .ah-expand-panel > *:nth-child(3) { transition-delay: 140ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(4) { transition-delay: 190ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(5) { transition-delay: 240ms; }
        .ah-ready [data-ah-stagger] > *:nth-child(6) { transition-delay: 290ms; }

        .ah-spotlight {
            position: relative;
            isolation: isolate;
        }

        .ah-spotlight::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            transition: opacity 220ms ease;
            background: radial-gradient(
                280px circle at var(--mx, 50%) var(--my, 50%),
                rgba(107, 35, 128, 0.08),
                transparent 70%
            );
            z-index: 0;
        }

        .ah-spotlight-green::before {
            background: radial-gradient(
                280px circle at var(--mx, 50%) var(--my, 50%),
                rgba(92, 191, 64, 0.13),
                transparent 70%
            );
        }

        .ah-spotlight > * {
            position: relative;
            z-index: 1;
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-spotlight:hover::before {
                opacity: 1;
            }
        }

        .ah-card-lift {
            transition:
                transform 220ms cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 220ms cubic-bezier(0.22, 1, 0.36, 1),
                border-color 220ms ease;
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-card-lift:hover {
                transform: translate3d(0, -3px, 0);
                box-shadow: 0 14px 28px -16px rgba(43, 19, 53, 0.18);
            }
        }

        .ah-btn-sheen {
            position: relative;
            overflow: hidden;
        }

        .ah-btn-sheen::after {
            content: '';
            position: absolute;
            top: 0;
            left: -80%;
            width: 55%;
            height: 100%;
            transform: skewX(-22deg);
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
            pointer-events: none;
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-btn-sheen:hover::after {
                animation: ah-sheen 0.65s ease;
            }
        }

        @keyframes ah-sheen {
            from { left: -80%; }
            to { left: 135%; }
        }

        @keyframes ah-float {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0, -6px, 0); }
        }

        .ah-float {
            animation: ah-float 4.8s ease-in-out infinite;
        }

        @keyframes ah-pulse-dot {
            0%, 100% { box-shadow: 0 0 0 0 rgba(47, 138, 30, 0.45); }
            60% { box-shadow: 0 0 0 6px rgba(47, 138, 30, 0); }
        }

        .ah-pulse-dot {
            animation: ah-pulse-dot 2.4s ease-out infinite;
        }

        .ah-marquee-mask {
            mask-image: linear-gradient(to right, transparent, black 6%, black 94%, transparent);
            -webkit-mask-image: linear-gradient(to right, transparent, black 6%, black 94%, transparent);
        }

        .ah-marquee-track {
            display: flex;
            width: max-content;
            gap: 0.625rem;
            animation: ah-marquee 26s linear infinite;
        }

        .ah-marquee-mask:hover .ah-marquee-track {
            animation-play-state: paused;
        }

        @keyframes ah-marquee {
            from { transform: translate3d(0, 0, 0); }
            to { transform: translate3d(-50%, 0, 0); }
        }

        .ah-blur-up {
            filter: blur(10px);
            transform: scale(1.03);
            transition: filter 480ms ease, transform 480ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .ah-blur-up.is-loaded {
            filter: blur(0);
            transform: scale(1);
        }

        @media (hover: hover) and (pointer: fine) {
            .group:hover .ah-blur-up.is-loaded {
                transform: scale(1.025);
            }
        }

        .ah-faq-item[open] .ah-faq-body {
            animation: ah-faq-in 260ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @keyframes ah-faq-in {
            from { opacity: 0; transform: translate3d(0, -6px, 0); }
            to { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        .ah-expand-item {
            transition: border-color 220ms ease, background-color 220ms ease, transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @media (hover: hover) and (pointer: fine) {
            .ah-expand-item:hover {
                border-color: rgba(185, 240, 168, 0.65);
                transform: translate3d(0, -2px, 0);
            }
        }

        .ah-magnetic {
            transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), background-color 180ms ease, border-color 180ms ease;
            will-change: transform;
        }

        @media (prefers-reduced-motion: reduce) {
            .ah-ready [data-ah-reveal],
            .ah-ready [data-ah-stagger] > *,
            .ah-ready .ah-expand-panel > * {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            .ah-float,
            .ah-pulse-dot,
            .ah-marquee-track {
                animation: none !important;
            }
            .ah-marquee-mask {
                mask-image: none;
                -webkit-mask-image: none;
            }
            .ah-marquee-track {
                width: auto;
                flex-wrap: wrap;
            }
            .ah-marquee-clone {
                display: none !important;
            }
            .ah-blur-up {
                filter: none !important;
                transform: none !important;
            }
        }
    </style>

    @php
        $metaDescription = 'Bimbel Aqila Persada di Semarang: les privat dan reguler TK, SD, SMP, SMA bersama mentor terdekat. Calistung, Matematika, UTBK-SNBT, TKA. Daftar sekarang.';

        $homeSettings = \App\Models\Setting::valuesFor(['contact_whatsapp', 'service_areas']);
        $whatsappDigits = \App\Models\Setting::normalizeWhatsappDigits($homeSettings['contact_whatsapp'] ?? null);
        $whatsappUrl = $whatsappDigits !== null
            ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode('Halo Bimbel Aqila Persada, saya ingin konsultasi les privat atau reguler di Semarang.')
            : null;
        $serviceAreas = filled($homeSettings['service_areas'] ?? null)
            ? array_values(array_filter(array_map('trim', explode(',', $homeSettings['service_areas']))))
            : [];

        $organizationSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => 'Bimbel Aqila Persada',
            'description' => $metaDescription,
            'url' => route('home'),
            'areaServed' => [
                '@type' => 'City',
                'name' => 'Semarang',
            ],
            'telephone' => $whatsappDigits !== null ? '+'.$whatsappDigits : null,
        ]);

        $faqSchema = null;
        if ($this->faqs->isNotEmpty()) {
            $faqSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $this->faqs->map(fn (FaqTestimonial $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq->title_or_author,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq->content,
                    ],
                ])->values()->all(),
            ];
        }

        $hasReguler = $this->packages->contains('class_type', 'reguler');
        $hasPrivat = $this->packages->contains('class_type', 'privat');
        $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $subjectList = ['Calistung', 'Bahasa Indonesia', 'Bahasa Inggris', 'Matematika', 'IPA / IPAS', 'IPS', 'UTBK-SNBT', 'TKA'];

        $levels = [
            [
                'num' => '01',
                'title' => 'Bimbel TK',
                'age' => '4–6 Tahun',
                'desc' => 'Pengenalan huruf, angka, membaca awal, dan motorik halus lewat permainan. Evaluasi memakai catatan perkembangan tanpa nilai.',
                'focus' => 'Calistung & Motorik',
                'accent' => 'green',
            ],
            [
                'num' => '02',
                'title' => 'Bimbel SD',
                'age' => 'Kelas 1–6',
                'desc' => 'Calistung lanjutan, Matematika, Bahasa Indonesia, IPAS, Bahasa Inggris, pendampingan PR, dan persiapan seleksi masuk SMP.',
                'focus' => 'Literasi & Numerasi',
                'accent' => 'violet',
            ],
            [
                'num' => '03',
                'title' => 'Bimbel SMP',
                'age' => 'Kelas 7–9',
                'desc' => 'Pemahaman konsep Matematika, IPA, IPS, Bahasa Indonesia, Bahasa Inggris, ulangan sekolah, serta persiapan ujian akhir kelas 9.',
                'focus' => 'Konsep & Ujian Akhir',
                'accent' => 'violet',
            ],
            [
                'num' => '04',
                'title' => 'Bimbel SMA',
                'age' => 'Kelas 10–12',
                'desc' => 'Pendalaman mata pelajaran sains dan sosial, Bahasa Inggris, serta persiapan UTBK-SNBT dan TKA untuk kelas 12.',
                'focus' => 'UTBK-SNBT & TKA',
                'accent' => 'green',
            ],
        ];
    @endphp

    @push('meta')
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ route('home') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Bimbel Aqila Persada Semarang | Les Privat &amp; Reguler">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ route('home') }}">
        <script type="application/ld+json">{!! json_encode($organizationSchema, $jsonFlags) !!}</script>
        @if ($faqSchema !== null)
            <script type="application/ld+json">{!! json_encode($faqSchema, $jsonFlags) !!}</script>
        @endif
    @endpush

    {{-- 1. HERO --}}
    <section class="ah-hero-grid w-full overflow-x-clip">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 sm:py-22 lg:grid-cols-12 lg:gap-14 lg:px-10 lg:py-24">
            <div data-ah-stagger class="space-y-7 lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-[#e6d1ee] bg-white px-3.5 py-1.5 text-xs font-semibold text-deep-violet shadow-2xs">
                    <span class="ah-pulse-dot size-1.5 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                    <span>Bimbingan Belajar Resmi &middot; Semarang</span>
                </div>

                <h1 class="font-display text-4xl font-bold leading-[1.08] tracking-[-0.03em] text-ink-slate sm:text-5xl lg:text-[3.5rem]">
                    Belajar terarah, progres terpantau di setiap sesi.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-ink-slate/75 sm:text-lg">
                    Pendampingan tatap muka untuk siswa TK, SD, SMP, dan SMA lewat kelas reguler di cabang Semarang atau les privat ke rumah bersama mentor terverifikasi.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('booking.create') }}"
                        class="ah-btn-sheen inline-flex h-12 items-center justify-center rounded-xl bg-deep-violet px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#571b69] active:scale-[0.98]"
                        wire:navigate
                    >
                        Daftar Sekarang
                    </a>
                    <a
                        href="{{ route('branches.index') }}"
                        class="inline-flex h-12 items-center justify-center rounded-xl border border-muted-border bg-white px-6 text-sm font-semibold text-ink-slate transition hover:border-deep-violet/35 hover:text-deep-violet"
                        wire:navigate
                    >
                        Cek Cabang &amp; Jadwal
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-muted-border/80 pt-5 text-xs font-medium text-ink-slate/70">
                    <span>TK &ndash; SMA</span>
                    <span class="text-muted-border" aria-hidden="true">&bull;</span>
                    <span>Calistung hingga UTBK-SNBT &amp; TKA</span>
                    <span class="text-muted-border" aria-hidden="true">&bull;</span>
                    <span>Durasi 90 menit / sesi</span>
                </div>
            </div>

            <div class="relative lg:col-span-5">
                <div
                    data-ah-reveal
                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                    class="ah-hero-card ah-spotlight overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-muted-border px-6 py-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-ink-slate/55">Ringkasan Layanan</p>
                            <p class="font-display text-lg font-bold text-ink-slate">Pilihan Belajar</p>
                        </div>
                        @if ($this->packages->isNotEmpty())
                            <span
                                data-target="{{ $this->packages->count() }}"
                                x-data="{
                                    val: Number($el.dataset.target) || 0,
                                    raf: null,
                                    init() {
                                        const t = Number(this.$el.dataset.target) || 0;
                                        if (t <= 1 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                        const t0 = performance.now();
                                        const step = (now) => {
                                            const p = Math.min(1, (now - t0) / 560);
                                            this.val = Math.max(1, Math.round(t * (1 - Math.pow(1 - p, 3))));
                                            if (p < 1) { this.raf = requestAnimationFrame(step); } else { this.val = t; }
                                        };
                                        this.raf = requestAnimationFrame(step);
                                    },
                                    destroy() { cancelAnimationFrame(this.raf); }
                                }"
                                class="rounded-full border border-[#e6d1ee] bg-soft-lavender px-3 py-1 text-xs font-bold tabular-nums text-deep-violet"
                            >
                                <span x-text="val">{{ $this->packages->count() }}</span> paket aktif
                            </span>
                        @endif
                    </div>

                    <div class="divide-y divide-muted-border">
                        <div class="flex items-start gap-4 px-6 py-5 transition hover:bg-[#fcfbfe]">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f6e3] text-[#246d16]">
                                <flux:icon.users class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-base font-bold text-ink-slate">Les Privat (1-on-1)</p>
                                <p class="mt-0.5 text-sm leading-snug text-ink-slate/70">Mentor datang ke rumah atau di cabang dengan jadwal fleksibel.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4 px-6 py-5 transition hover:bg-[#fcfbfe]">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                <flux:icon.building-complex class="solar-duo-brand size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-base font-bold text-ink-slate">Les Reguler Cabang</p>
                                <p class="mt-0.5 text-sm leading-snug text-ink-slate/70">Kelas kecil maks. 8 siswa (TK, SMP, SMA) atau 10 siswa (SD).</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4 bg-[#faf8fc] px-6 py-4">
                            <span class="ah-float flex size-9 shrink-0 items-center justify-center rounded-lg border border-muted-border bg-white text-deep-violet shadow-2xs">
                                <flux:icon.qr-code class="solar-duo-brand size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink-slate">Presensi &amp; Rapor Digital Ber-QR</p>
                                <p class="text-xs leading-snug text-ink-slate/65">Orang tua bisa memantau kehadiran mentor dan catatan belajar dari akun siswa.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. MATA PELAJARAN (Smooth Marquee) --}}
    <div class="border-y border-muted-border bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:gap-5 sm:px-8 lg:px-10">
            <span class="shrink-0 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/55">Mata Pelajaran</span>
            <div class="ah-marquee-mask min-w-0 flex-1 overflow-hidden">
                <div class="ah-marquee-track">
                    @foreach ($subjectList as $subject)
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-muted-border bg-[#faf8fc] px-3 py-1 text-xs font-semibold text-ink-slate">
                            <span class="size-1.5 rounded-full bg-deep-violet" aria-hidden="true"></span>
                            {{ $subject }}
                        </span>
                    @endforeach
                    @foreach ($subjectList as $subject)
                        <span class="ah-marquee-clone inline-flex shrink-0 items-center gap-1.5 rounded-full border border-muted-border bg-[#faf8fc] px-3 py-1 text-xs font-semibold text-ink-slate" aria-hidden="true">
                            <span class="size-1.5 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                            {{ $subject }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- 3. TENTANG & FORMAT BELAJAR --}}
    <section id="tentang" class="w-full bg-[#f6f4f8]">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-stagger class="grid gap-5 lg:grid-cols-12">
                <article
                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                    class="ah-spotlight flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.03)] sm:p-8 lg:col-span-5"
                >
                    <div class="space-y-4">
                        <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-deep-violet">
                            Tentang Kami
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                            Apa itu Bimbel Aqila Persada?
                        </h2>
                        <p class="text-sm leading-relaxed text-ink-slate/75 sm:text-[15px]">
                            Bimbingan belajar di Semarang yang mendampingi siswa memahami pelajaran sekolah dalam suasana hangat dan sesuai ritme anak. <strong class="font-semibold text-ink-slate">Aqila</strong> berarti cerdas dan bijak; <strong class="font-semibold text-ink-slate">Persada</strong> berarti tempat yang tinggi.
                        </p>
                    </div>
                    <p class="mt-6 border-t border-muted-border pt-4 text-xs leading-relaxed text-ink-slate/65">
                        Dimulai dari asesmen awal, trik praktis seperti perkalian 9 dengan jari, hingga persiapan UTBK-SNBT dan TKA untuk jenjang SMA.
                    </p>
                </article>

                <div class="grid gap-5 sm:grid-cols-2 lg:col-span-7">
                    <article
                        @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                        class="ah-spotlight ah-spotlight-green ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border border-t-2 border-t-[#2f8a1e] bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-[#e8f6e3] text-[#246d16]">
                                    <flux:icon.users class="size-5" />
                                </span>
                                <span class="rounded-full bg-[#e8f6e3] px-2.5 py-1 text-[11px] font-bold text-[#246d16]">1-on-1</span>
                            </div>
                            <h3 class="font-display mt-5 text-xl font-bold text-ink-slate">Les Privat</h3>
                            <p class="text-xs font-semibold text-[#246d16]">1 mentor &middot; 1 siswa</p>
                            <ul class="mt-4 space-y-2.5 text-sm text-ink-slate/75">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                                    <span>Jadwal fleksibel di rumah siswa atau cabang</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                                    <span>Materi mengikuti kecepatan belajar anak</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#2f8a1e]" aria-hidden="true"></span>
                                    <span>Durasi 90 menit, 2&ndash;3 kali seminggu</span>
                                </li>
                            </ul>
                        </div>
                    </article>

                    <article
                        @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                        class="ah-spotlight ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white p-7 shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="flex size-10 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                                    <flux:icon.building-complex class="solar-duo-brand size-5" />
                                </span>
                                <span class="rounded-full bg-soft-lavender px-2.5 py-1 text-[11px] font-bold text-deep-violet">Cabang</span>
                            </div>
                            <h3 class="font-display mt-5 text-xl font-bold text-ink-slate">Les Reguler</h3>
                            <p class="text-xs font-semibold text-deep-violet">Kelas kecil di cabang</p>
                            <ul class="mt-4 space-y-2.5 text-sm text-ink-slate/75">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-deep-violet" aria-hidden="true"></span>
                                    <span>Maks. 8 siswa (TK, SMP, SMA) atau 10 (SD)</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-deep-violet" aria-hidden="true"></span>
                                    <span>Biaya per siswa lebih terjangkau</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-deep-violet" aria-hidden="true"></span>
                                    <span>Durasi 90 menit, 2&ndash;4 kali seminggu</span>
                                </li>
                            </ul>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. JENJANG PENDIDIKAN (Hairline Bento Grid) --}}
    <section class="w-full border-y border-muted-border bg-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-[#e8f6e3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#246d16]">
                        Jenjang Pendidikan
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                        Layanan per Jenjang
                    </h2>
                </div>
                <a href="{{ route('branches.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                    <span>Cek cabang &amp; jadwal</span>
                    <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div data-ah-stagger class="grid gap-px overflow-hidden rounded-2xl border border-muted-border bg-muted-border md:grid-cols-2">
                @foreach ($levels as $level)
                    @php
                        $isGreen = $level['accent'] === 'green';
                    @endphp
                    <article
                        @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                        class="ah-spotlight {{ $isGreen ? 'ah-spotlight-green' : '' }} flex flex-col justify-between bg-white p-6 transition hover:bg-[#fcfbfe] sm:p-8"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold tabular-nums {{ $isGreen ? 'text-[#246d16]' : 'text-deep-violet' }}">{{ $level['num'] }}</p>
                                    <h3 class="font-display mt-1 text-xl font-bold tracking-tight text-ink-slate">{{ $level['title'] }}</h3>
                                </div>
                                <span class="rounded-full border border-muted-border bg-[#faf8fc] px-3 py-1 text-xs font-semibold text-ink-slate/70">
                                    {{ $level['age'] }}
                                </span>
                            </div>

                            <p class="mt-4 text-sm leading-relaxed text-ink-slate/75">{{ $level['desc'] }}</p>
                        </div>

                        <div class="mt-6 flex items-center justify-between gap-3 border-t border-muted-border/80 pt-4">
                            <span class="text-xs font-bold uppercase tracking-[0.1em] {{ $isGreen ? 'text-[#246d16]' : 'text-deep-violet' }}">
                                {{ $level['focus'] }}
                            </span>
                            <a href="{{ route('booking.create') }}" class="text-xs font-semibold text-ink-slate underline decoration-muted-border underline-offset-4 transition hover:text-deep-violet hover:decoration-deep-violet" wire:navigate>
                                Pilih paket
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. FORMULA 3T (Editorial Plum Contrast Band + Expand Panel) --}}
    <section id="formula-3t" class="w-full bg-[#2b1335] text-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-reveal class="max-w-2xl space-y-3 pb-12">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#b9f0a8]">Formula Belajar 3T</p>
                <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-white sm:text-3xl">
                    Bukan sekadar hafalan, tapi pendampingan utuh.
                </h2>
                <p class="text-sm leading-relaxed text-white/75 sm:text-base">
                    Tiga tahap agar orang tua dan siswa bisa memantau kemajuan dari setiap pertemuan.
                </p>
            </div>

            <div class="ah-expand-panel grid gap-8 md:grid-cols-3 md:gap-10">
                <article class="ah-expand-item border-t border-white/20 pt-6">
                    <p class="text-xs font-bold tabular-nums text-[#b9f0a8]">01</p>
                    <h3 class="font-display mt-2 text-xl font-bold text-white">Terarah</h3>
                    <p class="mt-3 text-sm leading-relaxed text-white/75">
                        Target belajar disusun sesuai asesmen awal, jenjang, dan kebutuhan siswa dengan pilihan Reguler di cabang atau Privat ke rumah.
                    </p>
                </article>

                <article class="ah-expand-item border-t border-white/20 pt-6">
                    <p class="text-xs font-bold tabular-nums text-[#b9f0a8]">02</p>
                    <h3 class="font-display mt-2 text-xl font-bold text-white">Terlatih</h3>
                    <p class="mt-3 text-sm leading-relaxed text-white/75">
                        Sesi tatap muka terstruktur bersama mentor terverifikasi untuk menguatkan konsep, latihan bertahap, dan kesiapan evaluasi sekolah.
                    </p>
                </article>

                <article class="ah-expand-item border-t border-white/20 pt-6">
                    <p class="text-xs font-bold tabular-nums text-[#b9f0a8]">03</p>
                    <h3 class="font-display mt-2 text-xl font-bold text-white">Terukur</h3>
                    <p class="mt-3 text-sm leading-relaxed text-white/75">
                        Kehadiran, progres sesi, materi, sampai rapor digital ber-QR terdokumentasi rapi di akun siswa agar mudah dicek orang tua.
                    </p>
                </article>
            </div>
        </div>
    </section>

    {{-- 6. PROGRAM & PAKET (Sliding Pill + Number Roll Currency + Spotlight + Lift) --}}
    <section
        id="program"
        class="w-full border-b border-muted-border bg-[#f6f4f8]"
        x-data="{
            filter: 'semua',
            pillLeft: 0,
            pillWidth: 0,
            movePill() {
                const btn = this.$refs['tab_' + this.filter];
                if (!btn) return;
                this.pillLeft = btn.offsetLeft;
                this.pillWidth = btn.offsetWidth;
            }
        }"
        x-init="$nextTick(() => movePill()); if (document.fonts) { document.fonts.ready.then(() => movePill()); }"
        @resize.window.passive="movePill()"
    >
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div data-ah-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                <div class="space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-deep-violet">
                        Katalog Program
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                        Program &amp; Paket Belajar
                    </h2>
                    <p class="text-sm text-ink-slate/70">Paket aktif yang tersedia untuk pemesanan langsung.</p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    @if ($hasReguler && $hasPrivat)
                        <div class="relative inline-flex rounded-xl border border-muted-border bg-white p-1 text-xs font-bold shadow-2xs" role="tablist" aria-label="Filter metode belajar">
                            <span
                                aria-hidden="true"
                                class="pointer-events-none absolute top-1 bottom-1 left-0 rounded-lg bg-deep-violet shadow-2xs transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                :style="'width:' + pillWidth + 'px;transform:translateX(' + pillLeft + 'px)'"
                                x-show="pillWidth > 0"
                            ></span>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_semua"
                                :aria-selected="(filter === 'semua').toString()"
                                @click="filter = 'semua'; movePill()"
                                :class="filter === 'semua' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/70 hover:text-ink-slate'"
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_reguler"
                                :aria-selected="(filter === 'reguler').toString()"
                                @click="filter = 'reguler'; movePill()"
                                :class="filter === 'reguler' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/70 hover:text-ink-slate'"
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Reguler
                            </button>
                            <button
                                type="button"
                                role="tab"
                                x-ref="tab_privat"
                                :aria-selected="(filter === 'privat').toString()"
                                @click="filter = 'privat'; movePill()"
                                :class="filter === 'privat' ? (pillWidth > 0 ? 'text-white' : 'bg-deep-violet text-white') : 'text-ink-slate/70 hover:text-ink-slate'"
                                class="relative z-10 cursor-pointer rounded-lg px-3.5 py-1.5 transition-colors duration-200"
                            >
                                Privat
                            </button>
                        </div>
                    @endif

                    <a href="{{ route('booking.create') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                        <span>Hitung estimasi</span>
                        <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            @if ($this->packages->isEmpty())
                <div class="rounded-2xl border border-dashed border-muted-border bg-white py-12 text-center text-sm text-ink-slate/65">
                    Paket belajar belum dipublikasikan saat ini. Silakan kembali beberapa saat lagi.
                </div>
            @else
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->packages as $package)
                        @php
                            $isPrivate = $package->class_type === 'privat';
                            $priceInt = (int) round((float) $package->price);
                        @endphp
                        <article
                            wire:key="package-{{ $package->id }}"
                            x-show="filter === 'semua' || filter === '{{ $isPrivate ? 'privat' : 'reguler' }}'"
                            x-transition.opacity.duration.220ms
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ah-spotlight {{ $isPrivate ? 'ah-spotlight-green' : '' }} ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border bg-white p-6 shadow-[0_1px_2px_rgba(30,27,36,0.03)] hover:border-deep-violet/30"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.08em] {{ $isPrivate ? 'bg-[#e8f6e3] text-[#246d16]' : 'bg-soft-lavender text-deep-violet' }}">
                                        {{ $isPrivate ? 'Privat' : 'Reguler' }}
                                    </span>
                                    <span class="text-xs font-semibold text-ink-slate/60">{{ $package->grade_level }}</span>
                                </div>

                                <h3 class="font-display text-lg font-bold leading-snug tracking-tight text-ink-slate">{{ $package->name }}</h3>

                                @if (filled($package->description))
                                    <p class="text-sm leading-relaxed text-ink-slate/70">{{ $package->description }}</p>
                                @endif

                                <p class="inline-flex items-center gap-1.5 text-xs font-medium tabular-nums text-ink-slate/65">
                                    <flux:icon.calendar-clock class="size-3.5 opacity-75" />
                                    {{ $package->session_count }} sesi &middot; {{ $package->duration_minutes }} menit / sesi
                                </p>
                            </div>

                            <div class="mt-6 flex items-end justify-between gap-3 border-t border-muted-border pt-5">
                                <div>
                                    <p class="text-[11px] font-medium text-ink-slate/60">Biaya paket</p>
                                    <span
                                        data-target="{{ $priceInt }}"
                                        x-data="{
                                            val: Number($el.dataset.target) || 0, obs: null, raf: null,
                                            fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); },
                                            start() {
                                                const t = Number(this.$el.dataset.target) || 0;
                                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.val = t; return; }
                                                const from = Math.round(t * 0.72);
                                                const t0 = performance.now();
                                                const step = (now) => {
                                                    const p = Math.min(1, (now - t0) / 520);
                                                    this.val = from + (t - from) * (1 - Math.pow(1 - p, 3));
                                                    if (p < 1) { this.raf = requestAnimationFrame(step); } else { this.val = t; }
                                                };
                                                this.raf = requestAnimationFrame(step);
                                            },
                                            init() {
                                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
                                                this.obs = new IntersectionObserver((es) => { if (es[0].isIntersecting) { this.start(); this.obs.disconnect(); } }, { threshold: 0.25 });
                                                this.obs.observe(this.$el);
                                            },
                                            destroy() { if (this.obs) this.obs.disconnect(); cancelAnimationFrame(this.raf); }
                                        }"
                                        x-text="fmt(val)"
                                        class="font-display text-xl font-extrabold tabular-nums text-ink-slate"
                                    >
                                        Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                    </span>
                                </div>
                                <a
                                    href="{{ route('booking.create', ['paket' => $package->id]) }}"
                                    class="ah-btn-sheen inline-flex h-9 items-center rounded-xl px-4 text-xs font-bold transition active:scale-[0.98] {{ $isPrivate ? 'bg-[#5cbf40] text-[#11220c] hover:bg-[#4da834]' : 'bg-deep-violet text-white hover:bg-[#571b69]' }}"
                                    wire:navigate
                                >
                                    Pesan
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- 7. TESTIMONI --}}
    @if ($this->testimonials->isNotEmpty())
        <section class="w-full border-b border-muted-border bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                <div data-ah-reveal class="mb-10 space-y-2">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-deep-violet">
                        Cerita Mereka
                    </span>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                        Kata Orang Tua &amp; Siswa
                    </h2>
                </div>

                <div data-ah-stagger class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->testimonials as $idx => $item)
                        <blockquote
                            wire:key="testimonial-{{ $item->id }}"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ah-spotlight ah-card-lift flex flex-col justify-between rounded-2xl border border-muted-border p-6 {{ $idx === 0 && $this->testimonials->count() >= 4 ? 'bg-[#faf8fc] md:col-span-2 lg:col-span-2' : 'bg-white' }}"
                        >
                            <div class="space-y-4">
                                @if ($item->rating !== null && $item->rating > 0)
                                    @php
                                        $starCount = min(5, max(0, (int) $item->rating));
                                    @endphp
                                    <div class="flex items-center gap-0.5" aria-label="Rating {{ $item->rating }} dari 5">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="size-4 {{ $i <= $starCount ? 'text-amber-500' : 'text-muted-border' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                                            </svg>
                                        @endfor
                                    </div>
                                @endif

                                <p class="{{ $idx === 0 && $this->testimonials->count() >= 4 ? 'text-base sm:text-lg' : 'text-sm' }} leading-relaxed text-ink-slate">
                                    &ldquo;{{ $item->content }}&rdquo;
                                </p>
                            </div>

                            <footer class="mt-6 flex items-center gap-3 border-t border-muted-border pt-4 text-sm">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-xs font-bold text-deep-violet" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($item->title_or_author, 0, 1)) }}
                                </span>
                                <div>
                                    <p class="font-bold text-ink-slate">{{ $item->title_or_author }}</p>
                                    @if (filled($item->role_label))
                                        <p class="text-xs text-ink-slate/65">{{ $item->role_label }}</p>
                                    @endif
                                </div>
                            </footer>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 8. ARTIKEL TERBARU (Blur-Up Images + Spotlight + Lift) --}}
    @if ($this->latestPosts->isNotEmpty())
        <section class="w-full border-b border-muted-border bg-[#f6f4f8]">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                <div data-ah-reveal class="flex flex-wrap items-end justify-between gap-6 pb-10">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[#e8f6e3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#246d16]">
                            Pustaka Edukasi
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                            Artikel Terbaru
                        </h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                        <span>Lihat semua artikel</span>
                        <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if ($this->latestPosts->count() === 3)
                    @php
                        $leadPost = $this->latestPosts->first();
                        $sidePosts = $this->latestPosts->slice(1);
                        $leadThumb = app(PublicContentService::class)->resolvePublicImageUrl($leadPost->thumbnail_path);
                    @endphp
                    <div data-ah-stagger class="grid gap-6 lg:grid-cols-12">
                        <article
                            wire:key="post-{{ $leadPost->id }}"
                            @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                            class="ah-spotlight ah-card-lift group overflow-hidden rounded-2xl border border-muted-border bg-white shadow-[0_1px_2px_rgba(30,27,36,0.03)] lg:col-span-7"
                        >
                            <a href="{{ route('blog.show', $leadPost->slug) }}" class="block overflow-hidden" wire:navigate>
                                @if ($leadThumb !== null)
                                    <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="overflow-hidden">
                                        <img
                                            src="{{ $leadThumb }}"
                                            alt="{{ $leadPost->title }}"
                                            x-on:load="loaded = true"
                                            x-on:error="loaded = true"
                                            :class="loaded ? 'is-loaded' : ''"
                                            class="ah-blur-up aspect-[16/9] w-full object-cover"
                                            loading="lazy"
                                        />
                                    </div>
                                @else
                                    <div class="flex aspect-[16/9] w-full flex-col justify-between bg-[#2b1335] p-7 text-white">
                                        <span class="w-fit rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em]">
                                            {{ filled($leadPost->category) ? $leadPost->category : 'Artikel Edukasi' }}
                                        </span>
                                        <p class="font-display max-w-md text-xl font-bold leading-snug sm:text-2xl">{{ $leadPost->title }}</p>
                                    </div>
                                @endif
                            </a>
                            <div class="space-y-2.5 p-6">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/60">
                                    @if (filled($leadPost->category))
                                        <span class="font-bold uppercase tracking-wider text-deep-violet">{{ $leadPost->category }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                    @endif
                                    @if ($leadPost->published_at !== null)
                                        <time datetime="{{ $leadPost->published_at->toDateString() }}">{{ $leadPost->published_at->translatedFormat('d M Y') }}</time>
                                    @endif
                                </div>
                                <h3 class="font-display text-xl font-bold leading-snug text-ink-slate sm:text-2xl">
                                    <a href="{{ route('blog.show', $leadPost->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                        {{ $leadPost->title }}
                                    </a>
                                </h3>
                                @if (filled($leadPost->excerpt))
                                    <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/70">{{ $leadPost->excerpt }}</p>
                                @endif
                            </div>
                        </article>

                        <div class="grid gap-6 lg:col-span-5">
                            @foreach ($sidePosts as $post)
                                @php
                                    $thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path);
                                @endphp
                                <article
                                    wire:key="post-{{ $post->id }}"
                                    @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                                    class="ah-spotlight ah-card-lift group flex flex-col justify-between overflow-hidden rounded-2xl border border-muted-border bg-white shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
                                >
                                    @if ($thumbUrl !== null)
                                        <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden" wire:navigate>
                                            <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="overflow-hidden">
                                                <img
                                                    src="{{ $thumbUrl }}"
                                                    alt="{{ $post->title }}"
                                                    x-on:load="loaded = true"
                                                    x-on:error="loaded = true"
                                                    :class="loaded ? 'is-loaded' : ''"
                                                    class="ah-blur-up aspect-[16/7] w-full object-cover"
                                                    loading="lazy"
                                                />
                                            </div>
                                        </a>
                                    @endif
                                    <div class="space-y-2 p-6">
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/60">
                                            @if (filled($post->category))
                                                <span class="font-bold uppercase tracking-wider text-deep-violet">{{ $post->category }}</span>
                                                <span aria-hidden="true">&middot;</span>
                                            @endif
                                            @if ($post->published_at !== null)
                                                <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                            @endif
                                        </div>
                                        <h3 class="font-display text-lg font-bold leading-snug text-ink-slate">
                                            <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                                {{ $post->title }}
                                            </a>
                                        </h3>
                                        @if (filled($post->excerpt))
                                            <p class="line-clamp-2 text-sm leading-relaxed text-ink-slate/70">{{ $post->excerpt }}</p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div data-ah-stagger class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->latestPosts as $post)
                            @php
                                $thumbUrl = app(PublicContentService::class)->resolvePublicImageUrl($post->thumbnail_path);
                            @endphp
                            <article
                                wire:key="post-{{ $post->id }}"
                                @pointermove="const r = $el.getBoundingClientRect(); $el.style.setProperty('--mx', ($event.clientX - r.left) + 'px'); $el.style.setProperty('--my', ($event.clientY - r.top) + 'px');"
                                class="ah-spotlight ah-card-lift group overflow-hidden rounded-2xl border border-muted-border bg-white shadow-[0_1px_2px_rgba(30,27,36,0.03)]"
                            >
                                <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden" wire:navigate>
                                    @if ($thumbUrl !== null)
                                        <div x-data="{ loaded: false }" x-init="const i = $el.querySelector('img'); if (i && i.complete) loaded = true;" class="overflow-hidden">
                                            <img
                                                src="{{ $thumbUrl }}"
                                                alt="{{ $post->title }}"
                                                x-on:load="loaded = true"
                                                x-on:error="loaded = true"
                                                :class="loaded ? 'is-loaded' : ''"
                                                class="ah-blur-up aspect-video w-full object-cover"
                                                loading="lazy"
                                            />
                                        </div>
                                    @else
                                        <div class="flex aspect-video w-full items-end bg-[#2b1335] p-5 text-white">
                                            <span class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em]">
                                                {{ filled($post->category) ? $post->category : 'Artikel Edukasi' }}
                                            </span>
                                        </div>
                                    @endif
                                </a>
                                <div class="space-y-2 p-6">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-slate/60">
                                        @if (filled($post->category))
                                            <span class="font-bold uppercase tracking-wider text-deep-violet">{{ $post->category }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        @if ($post->published_at !== null)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                        @endif
                                    </div>
                                    <h3 class="font-display text-lg font-bold leading-snug text-ink-slate">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-deep-violet" wire:navigate>
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                    @if (filled($post->excerpt))
                                        <p class="line-clamp-3 text-sm leading-relaxed text-ink-slate/70">{{ $post->excerpt }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 9. FAQ & WILAYAH LAYANAN --}}
    @if ($this->faqs->isNotEmpty() || $serviceAreas !== [])
        <section class="w-full bg-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 pt-16 sm:px-8 sm:pt-20 lg:grid-cols-12 lg:items-start lg:gap-12 lg:px-10">
                <div data-ah-reveal class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[#e8f6e3] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#246d16]">
                            Bantuan &amp; Wilayah
                        </span>
                        <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] text-ink-slate sm:text-3xl">
                            Pertanyaan Umum
                        </h2>
                        <p class="text-sm leading-relaxed text-ink-slate/70">Jawaban singkat seputar pendaftaran, jadwal, dan pembayaran.</p>
                    </div>

                    @if ($this->faqs->isNotEmpty())
                        <a href="{{ route('faq.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-deep-violet transition hover:opacity-80" wire:navigate>
                            <span>Lihat semua FAQ</span>
                            <span class="inline-block transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                        </a>
                    @endif

                    @if ($serviceAreas !== [])
                        <div class="rounded-2xl border border-muted-border bg-[#faf8fc] p-5">
                            <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-slate/60">
                                <flux:icon.map-pin class="size-3.5 text-[#246d16]" />
                                Wilayah Layanan Semarang
                            </h3>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($serviceAreas as $area)
                                    <span class="rounded-full border border-muted-border bg-white px-2.5 py-1 text-xs font-medium text-ink-slate">{{ $area }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                @if ($this->faqs->isNotEmpty())
                    <div data-ah-stagger class="divide-y divide-muted-border border-y border-muted-border lg:col-span-8">
                        @foreach ($this->faqs as $faq)
                            <details wire:key="faq-{{ $faq->id }}" class="ah-faq-item group py-5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink-slate transition hover:text-deep-violet">
                                    <span class="text-base leading-snug">{{ $faq->title_or_author }}</span>
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-soft-lavender text-deep-violet transition-transform duration-200 group-open:rotate-45" aria-hidden="true">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                            <path d="M12 5v14M5 12h14" />
                                        </svg>
                                    </span>
                                </summary>
                                <p class="ah-faq-body mt-3 pr-10 text-sm leading-relaxed text-ink-slate/75">
                                    {{ $faq->content }}
                                </p>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 10. CTA BANNER (Magnetic Buttons + Sheen + Copy Check) --}}
    <section class="w-full bg-white py-14 sm:py-20">
        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
            <div data-ah-reveal class="flex flex-col items-start justify-between gap-8 rounded-2xl border border-[#3d1c4c] bg-[#2b1335] px-7 py-10 text-white sm:px-10 sm:py-12 lg:flex-row lg:items-center">
                <div class="max-w-xl space-y-3">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#b9f0a8]">Pendaftaran Online</p>
                    <h2 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.025em] sm:text-3xl">
                        Siap mulai belajar di Bimbel Aqila Persada?
                    </h2>
                    <p class="text-sm leading-relaxed text-white/80 sm:text-base">
                        Cek ketersediaan kursi reguler di cabang Semarang atau atur jadwal les privat ke rumah lewat formulir pemesanan.
                    </p>

                    @if ($whatsappDigits !== null)
                        <div
                            class="inline-flex items-center gap-2 pt-1 text-xs text-white/85"
                            x-data="{
                                copied: false, timer: null,
                                copy() {
                                    const val = this.$el.dataset.copy;
                                    if (navigator.clipboard && window.isSecureContext) {
                                        navigator.clipboard.writeText(val).catch(() => {});
                                    } else {
                                        const ta = document.createElement('textarea');
                                        ta.value = val;
                                        document.body.appendChild(ta);
                                        ta.select();
                                        try { document.execCommand('copy'); } catch (e) {}
                                        document.body.removeChild(ta);
                                    }
                                    this.copied = true;
                                    clearTimeout(this.timer);
                                    this.timer = setTimeout(() => { this.copied = false; }, 1800);
                                },
                                destroy() { clearTimeout(this.timer); }
                            }"
                            data-copy="+{{ $whatsappDigits }}"
                        >
                            <span class="tabular-nums">WhatsApp: +{{ $whatsappDigits }}</span>
                            <button
                                type="button"
                                @click="copy()"
                                :aria-label="copied ? 'Nomor WhatsApp tersalin' : 'Salin nomor WhatsApp'"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-white/25 bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-white/20 active:scale-95"
                            >
                                <svg x-show="!copied" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="14" height="14" x="8" y="8" rx="2" />
                                    <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
                                </svg>
                                <svg x-show="copied" x-cloak class="size-3.5 text-[#72d155]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('booking.create') }}"
                        data-mag="0.18"
                        x-data="{
                            fine: false,
                            move(e) {
                                if (!this.fine) return;
                                const r = this.$el.getBoundingClientRect();
                                const s = Number(this.$el.dataset.mag) || 0.18;
                                const x = Math.max(-8, Math.min(8, (e.clientX - (r.left + r.width / 2)) * s));
                                const y = Math.max(-5, Math.min(5, (e.clientY - (r.top + r.height / 2)) * s));
                                this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                            },
                            reset() { this.$el.style.transform = ''; }
                        }"
                        x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                        @pointermove="move($event)"
                        @pointerleave="reset()"
                        class="ah-btn-sheen ah-magnetic inline-flex h-12 items-center justify-center rounded-xl bg-[#5cbf40] px-6 text-sm font-bold text-[#11220c] hover:bg-[#70cf54] active:scale-[0.98]"
                        wire:navigate
                    >
                        Daftar Sekarang
                    </a>
                    @if ($whatsappUrl !== null)
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-mag="0.14"
                            x-data="{
                                fine: false,
                                move(e) {
                                    if (!this.fine) return;
                                    const r = this.$el.getBoundingClientRect();
                                    const s = Number(this.$el.dataset.mag) || 0.14;
                                    const x = Math.max(-6, Math.min(6, (e.clientX - (r.left + r.width / 2)) * s));
                                    const y = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * s));
                                    this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                                },
                                reset() { this.$el.style.transform = ''; }
                            }"
                            x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                            @pointermove="move($event)"
                            @pointerleave="reset()"
                            class="ah-magnetic inline-flex h-12 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 text-sm font-semibold text-white hover:bg-white/20"
                        >
                            <flux:icon.message-circle class="size-4" />
                            Chat WhatsApp
                        </a>
                    @else
                        <a
                            href="{{ route('branches.index') }}"
                            data-mag="0.14"
                            x-data="{
                                fine: false,
                                move(e) {
                                    if (!this.fine) return;
                                    const r = this.$el.getBoundingClientRect();
                                    const s = Number(this.$el.dataset.mag) || 0.14;
                                    const x = Math.max(-6, Math.min(6, (e.clientX - (r.left + r.width / 2)) * s));
                                    const y = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * s));
                                    this.$el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
                                },
                                reset() { this.$el.style.transform = ''; }
                            }"
                            x-init="fine = !window.matchMedia('(prefers-reduced-motion: reduce)').matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches"
                            @pointermove="move($event)"
                            @pointerleave="reset()"
                            class="ah-magnetic inline-flex h-12 items-center justify-center rounded-xl border border-white/25 bg-white/10 px-5 text-sm font-semibold text-white hover:bg-white/20"
                            wire:navigate
                        >
                            Lihat Cabang &amp; Jadwal
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>


### FILE: resources/views/welcome.blade.php

php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ __('Welcome') }} - {{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico?v=2" sizes="any">
<link rel="icon" href="/favicon.png?v=2" type="image/png" sizes="64x64">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

        @fonts

        <!-- Styles -->
        <style>
            @layer properties{@supports (((-webkit-hyphens:none)) and (not (margin-trim:inline))) or ((-moz-orient:inline) and (not (color:rgb(from red r g b)))){*,:before,:after,::backdrop{--tw-translate-x:0;--tw-translate-y:0;--tw-translate-z:0;--tw-rotate-x:initial;--tw-rotate-y:initial;--tw-rotate-z:initial;--tw-skew-x:initial;--tw-skew-y:initial;--tw-space-x-reverse:0;--tw-border-style:solid;--tw-leading:initial;--tw-font-weight:initial;--tw-shadow:0 0 #0000;--tw-shadow-color:initial;--tw-shadow-alpha:100%;--tw-inset-shadow:0 0 #0000;--tw-inset-shadow-color:initial;--tw-inset-shadow-alpha:100%;--tw-ring-color:initial;--tw-ring-shadow:0 0 #0000;--tw-inset-ring-color:initial;--tw-inset-ring-shadow:0 0 #0000;--tw-ring-inset:initial;--tw-ring-offset-width:0px;--tw-ring-offset-color:#fff;--tw-ring-offset-shadow:0 0 #0000;--tw-blur:initial;--tw-brightness:initial;--tw-contrast:initial;--tw-grayscale:initial;--tw-hue-rotate:initial;--tw-invert:initial;--tw-opacity:initial;--tw-saturate:initial;--tw-sepia:initial;--tw-drop-shadow:initial;--tw-drop-shadow-color:initial;--tw-drop-shadow-alpha:100%;--tw-drop-shadow-size:initial;--tw-duration:initial;--tw-content:""}}}@layer theme{:root,:host{--font-sans:"Instrument Sans", ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";--font-serif:ui-serif, Georgia, Cambria, "Times New Roman", Times, serif;--font-mono:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;--color-red-50:oklch(97.1% .013 17.38);--color-red-100:oklch(93.6% .032 17.717);--color-red-200:oklch(88.5% .062 18.334);--color-red-300:oklch(80.8% .114 19.571);--color-red-400:oklch(70.4% .191 22.216);--color-red-500:oklch(63.7% .237 25.331);--color-red-600:oklch(57.7% .245 27.325);--color-red-700:oklch(50.5% .213 27.518);--color-red-800:oklch(44.4% .177 26.899);--color-red-900:oklch(39.6% .141 25.723);--color-red-950:oklch(25.8% .092 26.042);--color-orange-50:oklch(98% .016 73.684);--color-orange-100:oklch(95.4% .038 75.164);--color-orange-200:oklch(90.1% .076 70.697);--color-orange-300:oklch(83.7% .128 66.29);--color-orange-400:oklch(75% .183 55.934);--color-orange-500:oklch(70.5% .213 47.604);--color-orange-600:oklch(64.6% .222 41.116);--color-orange-700:oklch(55.3% .195 38.402);--color-orange-800:oklch(47% .157 37.304);--color-orange-900:oklch(40.8% .123 38.172);--color-orange-950:oklch(26.6% .079 36.259);--color-amber-50:oklch(98.7% .022 95.277);--color-amber-100:oklch(96.2% .059 95.617);--color-amber-200:oklch(92.4% .12 95.746);--color-amber-300:oklch(87.9% .169 91.605);--color-amber-400:oklch(82.8% .189 84.429);--color-amber-500:oklch(76.9% .188 70.08);--color-amber-600:oklch(66.6% .179 58.318);--color-amber-700:oklch(55.5% .163 48.998);--color-amber-800:oklch(47.3% .137 46.201);--color-amber-900:oklch(41.4% .112 45.904);--color-amber-950:oklch(27.9% .077 45.635);--color-yellow-50:oklch(98.7% .026 102.212);--color-yellow-100:oklch(97.3% .071 103.193);--color-yellow-200:oklch(94.5% .129 101.54);--color-yellow-300:oklch(90.5% .182 98.111);--color-yellow-400:oklch(85.2% .199 91.936);--color-yellow-500:oklch(79.5% .184 86.047);--color-yellow-600:oklch(68.1% .162 75.834);--color-yellow-700:oklch(55.4% .135 66.442);--color-yellow-800:oklch(47.6% .114 61.907);--color-yellow-900:oklch(42.1% .095 57.708);--color-yellow-950:oklch(28.6% .066 53.813);--color-lime-50:oklch(98.6% .031 120.757);--color-lime-100:oklch(96.7% .067 122.328);--color-lime-200:oklch(93.8% .127 124.321);--color-lime-300:oklch(89.7% .196 126.665);--color-lime-400:oklch(84.1% .238 128.85);--color-lime-500:oklch(76.8% .233 130.85);--color-lime-600:oklch(64.8% .2 131.684);--color-lime-700:oklch(53.2% .157 131.589);--color-lime-800:oklch(45.3% .124 130.933);--color-lime-900:oklch(40.5% .101 131.063);--color-lime-950:oklch(27.4% .072 132.109);--color-green-50:oklch(98.2% .018 155.826);--color-green-100:oklch(96.2% .044 156.743);--color-green-200:oklch(92.5% .084 155.995);--color-green-300:oklch(87.1% .15 154.449);--color-green-400:oklch(79.2% .209 151.711);--color-green-500:oklch(72.3% .219 149.579);--color-green-600:oklch(62.7% .194 149.214);--color-green-700:oklch(52.7% .154 150.069);--color-green-800:oklch(44.8% .119 151.328);--color-green-900:oklch(39.3% .095 152.535);--color-green-950:oklch(26.6% .065 152.934);--color-emerald-50:oklch(97.9% .021 166.113);--color-emerald-100:oklch(95% .052 163.051);--color-emerald-200:oklch(90.5% .093 164.15);--color-emerald-300:oklch(84.5% .143 164.978);--color-emerald-400:oklch(76.5% .177 163.223);--color-emerald-500:oklch(69.6% .17 162.48);--color-emerald-600:oklch(59.6% .145 163.225);--color-emerald-700:oklch(50.8% .118 165.612);--color-emerald-800:oklch(43.2% .095 166.913);--color-emerald-900:oklch(37.8% .077 168.94);--color-emerald-950:oklch(26.2% .051 172.552);--color-teal-50:oklch(98.4% .014 180.72);--color-teal-100:oklch(95.3% .051 180.801);--color-teal-200:oklch(91% .096 180.426);--color-teal-300:oklch(85.5% .138 181.071);--color-teal-400:oklch(77.7% .152 181.912);--color-teal-500:oklch(70.4% .14 182.503);--color-teal-600:oklch(60% .118 184.704);--color-teal-700:oklch(51.1% .096 186.391);--color-teal-800:oklch(43.7% .078 188.216);--color-teal-900:oklch(38.6% .063 188.416);--color-teal-950:oklch(27.7% .046 192.524);--color-cyan-50:oklch(98.4% .019 200.873);--color-cyan-100:oklch(95.6% .045 203.388);--color-cyan-200:oklch(91.7% .08 205.041);--color-cyan-300:oklch(86.5% .127 207.078);--color-cyan-400:oklch(78.9% .154 211.53);--color-cyan-500:oklch(71.5% .143 215.221);--color-cyan-600:oklch(60.9% .126 221.723);--color-cyan-700:oklch(52% .105 223.128);--color-cyan-800:oklch(45% .085 224.283);--color-cyan-900:oklch(39.8% .07 227.392);--color-cyan-950:oklch(30.2% .056 229.695);--color-sky-50:oklch(97.7% .013 236.62);--color-sky-100:oklch(95.1% .026 236.824);--color-sky-200:oklch(90.1% .058 230.902);--color-sky-300:oklch(82.8% .111 230.318);--color-sky-400:oklch(74.6% .16 232.661);--color-sky-500:oklch(68.5% .169 237.323);--color-sky-600:oklch(58.8% .158 241.966);--color-sky-700:oklch(50% .134 242.749);--color-sky-800:oklch(44.3% .11 240.79);--color-sky-900:oklch(39.1% .09 240.876);--color-sky-950:oklch(29.3% .066 243.157);--color-blue-50:oklch(97% .014 254.604);--color-blue-100:oklch(93.2% .032 255.585);--color-blue-200:oklch(88.2% .059 254.128);--color-blue-300:oklch(80.9% .105 251.813);--color-blue-400:oklch(70.7% .165 254.624);--color-blue-500:oklch(62.3% .214 259.815);--color-blue-600:oklch(54.6% .245 262.881);--color-blue-700:oklch(48.8% .243 264.376);--color-blue-800:oklch(42.4% .199 265.638);--color-blue-900:oklch(37.9% .146 265.522);--color-blue-950:oklch(28.2% .091 267.935);--color-indigo-50:oklch(96.2% .018 272.314);--color-indigo-100:oklch(93% .034 272.788);--color-indigo-200:oklch(87% .065 274.039);--color-indigo-300:oklch(78.5% .115 274.713);--color-indigo-400:oklch(67.3% .182 276.935);--color-indigo-500:oklch(58.5% .233 277.117);--color-indigo-600:oklch(51.1% .262 276.966);--color-indigo-700:oklch(45.7% .24 277.023);--color-indigo-800:oklch(39.8% .195 277.366);--color-indigo-900:oklch(35.9% .144 278.697);--color-indigo-950:oklch(25.7% .09 281.288);--color-violet-50:oklch(96.9% .016 293.756);--color-violet-100:oklch(94.3% .029 294.588);--color-violet-200:oklch(89.4% .057 293.283);--color-violet-300:oklch(81.1% .111 293.571);--color-violet-400:oklch(70.2% .183 293.541);--color-violet-500:oklch(60.6% .25 292.717);--color-violet-600:oklch(54.1% .281 293.009);--color-violet-700:oklch(49.1% .27 292.581);--color-violet-800:oklch(43.2% .232 292.759);--color-violet-900:oklch(38% .189 293.745);--color-violet-950:oklch(28.3% .141 291.089);--color-purple-50:oklch(97.7% .014 308.299);--color-purple-100:oklch(94.6% .033 307.174);--color-purple-200:oklch(90.2% .063 306.703);--color-purple-300:oklch(82.7% .119 306.383);--color-purple-400:oklch(71.4% .203 305.504);--color-purple-500:oklch(62.7% .265 303.9);--color-purple-600:oklch(55.8% .288 302.321);--color-purple-700:oklch(49.6% .265 301.924);--color-purple-800:oklch(43.8% .218 303.724);--color-purple-900:oklch(38.1% .176 304.987);--color-purple-950:oklch(29.1% .149 302.717);--color-fuchsia-50:oklch(97.7% .017 320.058);--color-fuchsia-100:oklch(95.2% .037 318.852);--color-fuchsia-200:oklch(90.3% .076 319.62);--color-fuchsia-300:oklch(83.3% .145 321.434);--color-fuchsia-400:oklch(74% .238 322.16);--color-fuchsia-500:oklch(66.7% .295 322.15);--color-fuchsia-600:oklch(59.1% .293 322.896);--color-fuchsia-700:oklch(51.8% .253 323.949);--color-fuchsia-800:oklch(45.2% .211 324.591);--color-fuchsia-900:oklch(40.1% .17 325.612);--color-fuchsia-950:oklch(29.3% .136 325.661);--color-pink-50:oklch(97.1% .014 343.198);--color-pink-100:oklch(94.8% .028 342.258);--color-pink-200:oklch(89.9% .061 343.231);--color-pink-300:oklch(82.3% .12 346.018);--color-pink-400:oklch(71.8% .202 349.761);--color-pink-500:oklch(65.6% .241 354.308);--color-pink-600:oklch(59.2% .249 .584);--color-pink-700:oklch(52.5% .223 3.958);--color-pink-800:oklch(45.9% .187 3.815);--color-pink-900:oklch(40.8% .153 2.432);--color-pink-950:oklch(28.4% .109 3.907);--color-rose-50:oklch(96.9% .015 12.422);--color-rose-100:oklch(94.1% .03 12.58);--color-rose-200:oklch(89.2% .058 10.001);--color-rose-300:oklch(81% .117 11.638);--color-rose-400:oklch(71.2% .194 13.428);--color-rose-500:oklch(64.5% .246 16.439);--color-rose-600:oklch(58.6% .253 17.585);--color-rose-700:oklch(51.4% .222 16.935);--color-rose-800:oklch(45.5% .188 13.697);--color-rose-900:oklch(41% .159 10.272);--color-rose-950:oklch(27.1% .105 12.094);--color-slate-50:oklch(98.4% .003 247.858);--color-slate-100:oklch(96.8% .007 247.896);--color-slate-200:oklch(92.9% .013 255.508);--color-slate-300:oklch(86.9% .022 252.894);--color-slate-400:oklch(70.4% .04 256.788);--color-slate-500:oklch(55.4% .046 257.417);--color-slate-600:oklch(44.6% .043 257.281);--color-slate-700:oklch(37.2% .044 257.287);--color-slate-800:oklch(27.9% .041 260.031);--color-slate-900:oklch(20.8% .042 265.755);--color-slate-950:oklch(12.9% .042 264.695);--color-gray-50:oklch(98.5% .002 247.839);--color-gray-100:oklch(96.7% .003 264.542);--color-gray-200:oklch(92.8% .006 264.531);--color-gray-300:oklch(87.2% .01 258.338);--color-gray-400:oklch(70.7% .022 261.325);--color-gray-500:oklch(55.1% .027 264.364);--color-gray-600:oklch(44.6% .03 256.802);--color-gray-700:oklch(37.3% .034 259.733);--color-gray-800:oklch(27.8% .033 256.848);--color-gray-900:oklch(21% .034 264.665);--color-gray-950:oklch(13% .028 261.692);--color-zinc-50:oklch(98.5% 0 0);--color-zinc-100:oklch(96.7% .001 286.375);--color-zinc-200:oklch(92% .004 286.32);--color-zinc-300:oklch(87.1% .006 286.286);--color-zinc-400:oklch(70.5% .015 286.067);--color-zinc-500:oklch(55.2% .016 285.938);--color-zinc-600:oklch(44.2% .017 285.786);--color-zinc-700:oklch(37% .013 285.805);--color-zinc-800:oklch(27.4% .006 286.033);--color-zinc-900:oklch(21% .006 285.885);--color-zinc-950:oklch(14.1% .005 285.823);--color-neutral-50:oklch(98.5% 0 0);--color-neutral-100:oklch(97% 0 0);--color-neutral-200:oklch(92.2% 0 0);--color-neutral-300:oklch(87% 0 0);--color-neutral-400:oklch(70.8% 0 0);--color-neutral-500:oklch(55.6% 0 0);--color-neutral-600:oklch(43.9% 0 0);--color-neutral-700:oklch(37.1% 0 0);--color-neutral-800:oklch(26.9% 0 0);--color-neutral-900:oklch(20.5% 0 0);--color-neutral-950:oklch(14.5% 0 0);--color-stone-50:oklch(98.5% .001 106.423);--color-stone-100:oklch(97% .001 106.424);--color-stone-200:oklch(92.3% .003 48.717);--color-stone-300:oklch(86.9% .005 56.366);--color-stone-400:oklch(70.9% .01 56.259);--color-stone-500:oklch(55.3% .013 58.071);--color-stone-600:oklch(44.4% .011 73.639);--color-stone-700:oklch(37.4% .01 67.558);--color-stone-800:oklch(26.8% .007 34.298);--color-stone-900:oklch(21.6% .006 56.043);--color-stone-950:oklch(14.7% .004 49.25);--color-black:#000;--color-white:#fff;--spacing:.25rem;--breakpoint-sm:40rem;--breakpoint-md:48rem;--breakpoint-lg:64rem;--breakpoint-xl:80rem;--breakpoint-2xl:96rem;--container-3xs:16rem;--container-2xs:18rem;--container-xs:20rem;--container-sm:24rem;--container-md:28rem;--container-lg:32rem;--container-xl:36rem;--container-2xl:42rem;--container-3xl:48rem;--container-4xl:56rem;--container-5xl:64rem;--container-6xl:72rem;--container-7xl:80rem;--text-xs:.75rem;--text-xs--line-height:calc(1 / .75);--text-sm:.875rem;--text-sm--line-height:calc(1.25 / .875);--text-base:1rem;--text-base--line-height: 1.5 ;--text-lg:1.125rem;--text-lg--line-height:calc(1.75 / 1.125);--text-xl:1.25rem;--text-xl--line-height:calc(1.75 / 1.25);--text-2xl:1.5rem;--text-2xl--line-height:calc(2 / 1.5);--text-3xl:1.875rem;--text-3xl--line-height: 1.2 ;--text-4xl:2.25rem;--text-4xl--line-height:calc(2.5 / 2.25);--text-5xl:3rem;--text-5xl--line-height:1;--text-6xl:3.75rem;--text-6xl--line-height:1;--text-7xl:4.5rem;--text-7xl--line-height:1;--text-8xl:6rem;--text-8xl--line-height:1;--text-9xl:8rem;--text-9xl--line-height:1;--font-weight-thin:100;--font-weight-extralight:200;--font-weight-light:300;--font-weight-normal:400;--font-weight-medium:500;--font-weight-semibold:600;--font-weight-bold:700;--font-weight-extrabold:800;--font-weight-black:900;--tracking-tighter:-.05em;--tracking-tight:-.025em;--tracking-normal:0em;--tracking-wide:.025em;--tracking-wider:.05em;--tracking-widest:.1em;--leading-tight:1.25;--leading-snug:1.375;--leading-normal:1.5;--leading-relaxed:1.625;--leading-loose:2;--radius-xs:.125rem;--radius-sm:.25rem;--radius-md:.375rem;--radius-lg:.5rem;--radius-xl:.75rem;--radius-2xl:1rem;--radius-3xl:1.5rem;--radius-4xl:2rem;--shadow-2xs:0 1px #0000000d;--shadow-xs:0 1px 2px 0 #0000000d;--shadow-sm:0 1px 3px 0 #0000001a, 0 1px 2px -1px #0000001a;--shadow-md:0 4px 6px -1px #0000001a, 0 2px 4px -2px #0000001a;--shadow-lg:0 10px 15px -3px #0000001a, 0 4px 6px -4px #0000001a;--shadow-xl:0 20px 25px -5px #0000001a, 0 8px 10px -6px #0000001a;--shadow-2xl:0 25px 50px -12px #00000040;--inset-shadow-2xs:inset 0 1px #0000000d;--inset-shadow-xs:inset 0 1px 1px #0000000d;--inset-shadow-sm:inset 0 2px 4px #0000000d;--drop-shadow-xs:0 1px 1px #0000000d;--drop-shadow-sm:0 1px 2px #00000026;--drop-shadow-md:0 3px 3px #0000001f;--drop-shadow-lg:0 4px 4px #00000026;--drop-shadow-xl:0 9px 7px #0000001a;--drop-shadow-2xl:0 25px 25px #00000026;--ease-in:cubic-bezier(.4, 0, 1, 1);--ease-out:cubic-bezier(0, 0, .2, 1);--ease-in-out:cubic-bezier(.4, 0, .2, 1);--animate-spin:spin 1s linear infinite;--animate-ping:ping 1s cubic-bezier(0, 0, .2, 1) infinite;--animate-pulse:pulse 2s cubic-bezier(.4, 0, .6, 1) infinite;--animate-bounce:bounce 1s infinite;--blur-xs:4px;--blur-sm:8px;--blur-md:12px;--blur-lg:16px;--blur-xl:24px;--blur-2xl:40px;--blur-3xl:64px;--perspective-dramatic:100px;--perspective-near:300px;--perspective-normal:500px;--perspective-midrange:800px;--perspective-distant:1200px;--aspect-video:16 / 9;--default-transition-duration:.15s;--default-transition-timing-function:cubic-bezier(.4, 0, .2, 1);--default-font-family:var(--font-sans);--default-mono-font-family:var(--font-mono)}}@layer base{*,:after,:before,::backdrop{box-sizing:border-box;border:0 solid;margin:0;padding:0}::file-selector-button{box-sizing:border-box;border:0 solid;margin:0;padding:0}html,:host{-webkit-text-size-adjust:100%;tab-size:4;line-height:1.5;font-family:var(--default-font-family,ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji");font-feature-settings:var(--default-font-feature-settings,normal);font-variation-settings:var(--default-font-variation-settings,normal);-webkit-tap-highlight-color:transparent}hr{height:0;color:inherit;border-top-width:1px}abbr:where([title]){-webkit-text-decoration:underline dotted;text-decoration:underline dotted}h1,h2,h3,h4,h5,h6{font-size:inherit;font-weight:inherit}a{color:inherit;-webkit-text-decoration:inherit;text-decoration:inherit}b,strong{font-weight:bolder}code,kbd,samp,pre{font-family:var(--default-mono-font-family,ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace);font-feature-settings:var(--default-mono-font-feature-settings,normal);font-variation-settings:var(--default-mono-font-variation-settings,normal);font-size:1em}small{font-size:80%}sub,sup{vertical-align:baseline;font-size:75%;line-height:0;position:relative}sub{bottom:-.25em}sup{top:-.5em}table{text-indent:0;border-color:inherit;border-collapse:collapse}:-moz-focusring{outline:auto}progress{vertical-align:baseline}summary{display:list-item}ol,ul,menu{list-style:none}img,svg,video,canvas,audio,iframe,embed,object{vertical-align:middle;display:block}img,video{max-width:100%;height:auto}button,input,select,optgroup,textarea{font:inherit;font-feature-settings:inherit;font-variation-settings:inherit;letter-spacing:inherit;color:inherit;opacity:1;background-color:#0000;border-radius:0}::file-selector-button{font:inherit;font-feature-settings:inherit;font-variation-settings:inherit;letter-spacing:inherit;color:inherit;opacity:1;background-color:#0000;border-radius:0}:where(select:is([multiple],[size])) optgroup{font-weight:bolder}:where(select:is([multiple],[size])) optgroup option{padding-inline-start:20px}::file-selector-button{margin-inline-end:4px}::placeholder{opacity:1}@supports (not ((-webkit-appearance:-apple-pay-button))) or (contain-intrinsic-size:1px){::placeholder{color:currentColor}@supports (color:color-mix(in lab,red,red)){::placeholder{color:color-mix(in oklab,currentcolor 50%,transparent)}}}textarea{resize:vertical}::-webkit-search-decoration{-webkit-appearance:none}::-webkit-date-and-time-value{min-height:1lh;text-align:inherit}::-webkit-datetime-edit{display:inline-flex}::-webkit-datetime-edit-fields-wrapper{padding:0}::-webkit-datetime-edit{padding-block:0}::-webkit-datetime-edit-year-field{padding-block:0}::-webkit-datetime-edit-month-field{padding-block:0}::-webkit-datetime-edit-day-field{padding-block:0}::-webkit-datetime-edit-hour-field{padding-block:0}::-webkit-datetime-edit-minute-field{padding-block:0}::-webkit-datetime-edit-second-field{padding-block:0}::-webkit-datetime-edit-millisecond-field{padding-block:0}::-webkit-datetime-edit-meridiem-field{padding-block:0}::-webkit-calendar-picker-indicator{line-height:1}:-moz-ui-invalid{box-shadow:none}button,input:where([type=button],[type=reset],[type=submit]){appearance:button}::file-selector-button{appearance:button}::-webkit-inner-spin-button{height:auto}::-webkit-outer-spin-button{height:auto}[hidden]:where(:not([hidden=until-found])){display:none!important}}@layer components;@layer utilities{.absolute{position:absolute}.relative{position:relative}.static{position:static}.inset-0{inset:calc(var(--spacing) * 0)}.start{inset-inline-start:var(--spacing)}.ms-1{margin-inline-start:calc(var(--spacing) * 1)}.-mt-\[6\.6rem\]{margin-top:-6.6rem}.-mb-px{margin-bottom:-1px}.mb-1{margin-bottom:calc(var(--spacing) * 1)}.mb-2{margin-bottom:calc(var(--spacing) * 2)}.mb-4{margin-bottom:calc(var(--spacing) * 4)}.mb-6{margin-bottom:calc(var(--spacing) * 6)}.-ml-8{margin-left:calc(var(--spacing) * -8)}.contents{display:contents}.flex{display:flex}.hidden{display:none}.inline-block{display:inline-block}.inline-flex{display:inline-flex}.table{display:table}.aspect-\[335\/364\]{aspect-ratio:335/364}.h-1{height:calc(var(--spacing) * 1)}.h-1\.5{height:calc(var(--spacing) * 1.5)}.h-2{height:calc(var(--spacing) * 2)}.h-2\.5{height:calc(var(--spacing) * 2.5)}.h-3{height:calc(var(--spacing) * 3)}.h-3\.5{height:calc(var(--spacing) * 3.5)}.h-14{height:calc(var(--spacing) * 14)}.h-14\.5{height:calc(var(--spacing) * 14.5)}.min-h-screen{min-height:100vh}.w-1{width:calc(var(--spacing) * 1)}.w-1\.5{width:calc(var(--spacing) * 1.5)}.w-2{width:calc(var(--spacing) * 2)}.w-2\.5{width:calc(var(--spacing) * 2.5)}.w-3{width:calc(var(--spacing) * 3)}.w-3\.5{width:calc(var(--spacing) * 3.5)}.w-\[438px\]{width:438px}.w-full{width:100%}.max-w-\[335px\]{max-width:335px}.max-w-none{max-width:none}.flex-1{flex:1}.shrink-0{flex-shrink:0}.translate-y-0{--tw-translate-y:calc(var(--spacing) * 0);translate:var(--tw-translate-x) var(--tw-translate-y)}.transform{transform:var(--tw-rotate-x,) var(--tw-rotate-y,) var(--tw-rotate-z,) var(--tw-skew-x,) var(--tw-skew-y,)}.flex-col{flex-direction:column}.flex-col-reverse{flex-direction:column-reverse}.items-center{align-items:center}.justify-center{justify-content:center}.justify-end{justify-content:flex-end}.gap-3{gap:calc(var(--spacing) * 3)}.gap-4{gap:calc(var(--spacing) * 4)}:where(.space-x-1>:not(:last-child)){--tw-space-x-reverse:0;margin-inline-start:calc(calc(var(--spacing) * 1) * var(--tw-space-x-reverse));margin-inline-end:calc(calc(var(--spacing) * 1) * calc(1 - var(--tw-space-x-reverse)))}.overflow-hidden{overflow:hidden}.rounded-full{border-radius:3.40282e38px}.rounded-sm{border-radius:var(--radius-sm)}.rounded-ee-lg{border-end-end-radius:var(--radius-lg)}.rounded-es-lg{border-end-start-radius:var(--radius-lg)}.rounded-t-lg{border-top-left-radius:var(--radius-lg);border-top-right-radius:var(--radius-lg)}.rounded-br-lg{border-bottom-right-radius:var(--radius-lg)}.rounded-bl-lg{border-bottom-left-radius:var(--radius-lg)}.border{border-style:var(--tw-border-style);border-width:1px}.border-\[\#19140035\]{border-color:#19140035}.border-\[\#e3e3e0\]{border-color:#e3e3e0}.border-black{border-color:var(--color-black)}.border-transparent{border-color:#0000}.bg-\[\#1b1b18\]{background-color:#1b1b18}.bg-\[\#FDFDFC\]{background-color:#fdfdfc}.bg-\[\#dbdbd7\]{background-color:#dbdbd7}.bg-\[\#fff2f2\]{background-color:#fff2f2}.bg-white{background-color:var(--color-white)}.p-6{padding:calc(var(--spacing) * 6)}.px-5{padding-inline:calc(var(--spacing) * 5)}.py-1{padding-block:calc(var(--spacing) * 1)}.py-1\.5{padding-block:calc(var(--spacing) * 1.5)}.py-2{padding-block:calc(var(--spacing) * 2)}.pb-12{padding-bottom:calc(var(--spacing) * 12)}.text-sm{font-size:var(--text-sm);line-height:var(--tw-leading,var(--text-sm--line-height))}.text-\[13px\]{font-size:13px}.leading-\[20px\]{--tw-leading:20px;line-height:20px}.leading-normal{--tw-leading:var(--leading-normal);line-height:var(--leading-normal)}.font-medium{--tw-font-weight:var(--font-weight-medium);font-weight:var(--font-weight-medium)}.text-\[\#1B1B18\],.text-\[\#1b1b18\]{color:#1b1b18}.text-\[\#706f6c\]{color:#706f6c}.text-\[\#F3BEC7\]{color:#f3bec7}.text-\[\#F8B803\]{color:#f8b803}.text-\[\#F53003\],.text-\[\#f53003\]{color:#f53003}.text-white{color:var(--color-white)}.underline{text-decoration-line:underline}.underline-offset-4{text-underline-offset:4px}.opacity-100{opacity:1}.mix-blend-color{mix-blend-mode:color}.mix-blend-darken{mix-blend-mode:darken}.mix-blend-hard-light{mix-blend-mode:hard-light}.mix-blend-multiply{mix-blend-mode:multiply}.shadow-\[0px_0px_1px_0px_rgba\(0\,0\,0\,0\.03\)\,0px_1px_2px_0px_rgba\(0\,0\,0\,0\.06\)\]{--tw-shadow:0px 0px 1px 0px var(--tw-shadow-color,#00000008), 0px 1px 2px 0px var(--tw-shadow-color,#0000000f);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.shadow-\[inset_0px_0px_0px_1px_rgba\(26\,26\,0\,0\.16\)\]{--tw-shadow:inset 0px 0px 0px 1px var(--tw-shadow-color,#1a1a0029);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.filter{filter:var(--tw-blur,) var(--tw-brightness,) var(--tw-contrast,) var(--tw-grayscale,) var(--tw-hue-rotate,) var(--tw-invert,) var(--tw-saturate,) var(--tw-sepia,) var(--tw-drop-shadow,)}.transition-all{transition-property:all;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-opacity{transition-property:opacity;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.delay-300{transition-delay:.3s}.delay-400{transition-delay:.4s}.duration-750{--tw-duration:.75s;transition-duration:.75s}.\[--stroke-color\:\#1B1B18\]{--stroke-color:#1b1b18}.not-has-\[nav\]\:hidden:not(:has(:is(nav))){display:none}.before\:absolute:before{content:var(--tw-content);position:absolute}.before\:start-\[0\.4rem\]:before{content:var(--tw-content);inset-inline-start:.4rem}.before\:top-0:before{content:var(--tw-content);top:calc(var(--spacing) * 0)}.before\:top-1\/2:before{content:var(--tw-content);top:50%}.before\:bottom-0:before{content:var(--tw-content);bottom:calc(var(--spacing) * 0)}.before\:bottom-1\/2:before{content:var(--tw-content);bottom:50%}.before\:left-\[0\.4rem\]:before{content:var(--tw-content);left:.4rem}.before\:border-l:before{content:var(--tw-content);border-left-style:var(--tw-border-style);border-left-width:1px}.before\:border-\[\#e3e3e0\]:before{content:var(--tw-content);border-color:#e3e3e0}@media(hover:hover){.hover\:border-\[\#1915014a\]:hover{border-color:#1915014a}.hover\:border-\[\#19140035\]:hover{border-color:#19140035}.hover\:border-black:hover{border-color:var(--color-black)}.hover\:bg-black:hover{background-color:var(--color-black)}}@media(min-width:64rem){.lg\:mb-0{margin-bottom:calc(var(--spacing) * 0)}.lg\:mb-6{margin-bottom:calc(var(--spacing) * 6)}.lg\:-ml-px{margin-left:-1px}.lg\:ml-0{margin-left:calc(var(--spacing) * 0)}.lg\:block{display:block}.lg\:aspect-auto{aspect-ratio:auto}.lg\:w-\[438px\]{width:438px}.lg\:max-w-4xl{max-width:var(--container-4xl)}.lg\:grow{flex-grow:1}.lg\:flex-row{flex-direction:row}.lg\:justify-center{justify-content:center}.lg\:rounded-ss-lg{border-start-start-radius:var(--radius-lg)}.lg\:rounded-ee-none{border-end-end-radius:0}.lg\:rounded-t-none{border-top-left-radius:0;border-top-right-radius:0}.lg\:rounded-r-lg{border-top-right-radius:var(--radius-lg);border-bottom-right-radius:var(--radius-lg)}.lg\:p-8{padding:calc(var(--spacing) * 8)}.lg\:p-20{padding:calc(var(--spacing) * 20)}}@media(prefers-color-scheme:dark){.dark\:border-\[\#3E3E3A\]{border-color:#3e3e3a}.dark\:border-\[\#eeeeec\]{border-color:#eeeeec}.dark\:bg-\[\#0a0a0a\]{background-color:#0a0a0a}.dark\:bg-\[\#1D0002\]{background-color:#1d0002}.dark\:bg-\[\#3E3E3A\]{background-color:#3e3e3a}.dark\:bg-\[\#161615\]{background-color:#161615}.dark\:bg-\[\#eeeeec\]{background-color:#eeeeec}.dark\:text-\[\#1C1C1A\]{color:#1c1c1a}.dark\:text-\[\#4B0600\]{color:#4b0600}.dark\:text-\[\#391800\]{color:#391800}.dark\:text-\[\#733000\]{color:#733000}.dark\:text-\[\#A1A09A\]{color:#a1a09a}.dark\:text-\[\#EDEDEC\]{color:#ededec}.dark\:text-\[\#F61500\]{color:#f61500}.dark\:text-\[\#FF4433\]{color:#f43}.dark\:text-black{color:var(--color-black)}.dark\:mix-blend-hard-light{mix-blend-mode:hard-light}.dark\:mix-blend-normal{mix-blend-mode:normal}.dark\:shadow-\[inset_0px_0px_0px_1px_\#fffaed2d\]{--tw-shadow:inset 0px 0px 0px 1px var(--tw-shadow-color,#fffaed2d);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.dark\:\[--stroke-color\:\#FF750F\]{--stroke-color:#ff750f}.dark\:before\:border-\[\#3E3E3A\]:before{content:var(--tw-content);border-color:#3e3e3a}@media(hover:hover){.dark\:hover\:border-\[\#3E3E3A\]:hover{border-color:#3e3e3a}.dark\:hover\:border-\[\#62605b\]:hover{border-color:#62605b}.dark\:hover\:border-white:hover{border-color:var(--color-white)}.dark\:hover\:bg-white:hover{background-color:var(--color-white)}}}@starting-style{.starting\:opacity-0{opacity:0}}@media(prefers-reduced-motion:no-preference){@starting-style{.motion-safe\:starting\:-translate-x-\[26px\]{--tw-translate-x: -26px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:-translate-x-\[51px\]{--tw-translate-x: -51px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:-translate-x-\[78px\]{--tw-translate-x: -78px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:-translate-x-\[102px\]{--tw-translate-x: -102px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:translate-y-6{--tw-translate-y:calc(var(--spacing) * 6);translate:var(--tw-translate-x) var(--tw-translate-y)}}}}@property --tw-translate-x{syntax:"*";inherits:false;initial-value:0}@property --tw-translate-y{syntax:"*";inherits:false;initial-value:0}@property --tw-translate-z{syntax:"*";inherits:false;initial-value:0}@property --tw-rotate-x{syntax:"*";inherits:false}@property --tw-rotate-y{syntax:"*";inherits:false}@property --tw-rotate-z{syntax:"*";inherits:false}@property --tw-skew-x{syntax:"*";inherits:false}@property --tw-skew-y{syntax:"*";inherits:false}@property --tw-space-x-reverse{syntax:"*";inherits:false;initial-value:0}@property --tw-border-style{syntax:"*";inherits:false;initial-value:solid}@property --tw-leading{syntax:"*";inherits:false}@property --tw-font-weight{syntax:"*";inherits:false}@property --tw-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-shadow-color{syntax:"*";inherits:false}@property --tw-shadow-alpha{syntax:"<percentage>";inherits:false;initial-value:100%}@property --tw-inset-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-inset-shadow-color{syntax:"*";inherits:false}@property --tw-inset-shadow-alpha{syntax:"<percentage>";inherits:false;initial-value:100%}@property --tw-ring-color{syntax:"*";inherits:false}@property --tw-ring-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-inset-ring-color{syntax:"*";inherits:false}@property --tw-inset-ring-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-ring-inset{syntax:"*";inherits:false}@property --tw-ring-offset-width{syntax:"<length>";inherits:false;initial-value:0}@property --tw-ring-offset-color{syntax:"*";inherits:false;initial-value:#fff}@property --tw-ring-offset-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-blur{syntax:"*";inherits:false}@property --tw-brightness{syntax:"*";inherits:false}@property --tw-contrast{syntax:"*";inherits:false}@property --tw-grayscale{syntax:"*";inherits:false}@property --tw-hue-rotate{syntax:"*";inherits:false}@property --tw-invert{syntax:"*";inherits:false}@property --tw-opacity{syntax:"*";inherits:false}@property --tw-saturate{syntax:"*";inherits:false}@property --tw-sepia{syntax:"*";inherits:false}@property --tw-drop-shadow{syntax:"*";inherits:false}@property --tw-drop-shadow-color{syntax:"*";inherits:false}@property --tw-drop-shadow-alpha{syntax:"<percentage>";inherits:false;initial-value:100%}@property --tw-drop-shadow-size{syntax:"*";inherits:false}@property --tw-duration{syntax:"*";inherits:false}@property --tw-content{syntax:"*";inherits:false;initial-value:""}@keyframes spin{to{transform:rotate(360deg)}}@keyframes ping{75%,to{opacity:0;transform:scale(2)}}@keyframes pulse{50%{opacity:.5}}@keyframes bounce{0%,to{animation-timing-function:cubic-bezier(.8,0,1,1);transform:translateY(-25%)}50%{animation-timing-function:cubic-bezier(0,0,.2,1);transform:none}}
        </style>
    </head>
    <body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] flex p-6 lg:p-8 items-center lg:justify-center min-h-screen flex-col">
        <header class="w-full lg:max-w-4xl max-w-[335px] text-sm mb-6 not-has-[nav]:hidden">
            @if (Route::has('login'))
                <nav class="flex items-center justify-end gap-4">
                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-block px-5 py-1.5 dark:text-[#EDEDEC] border-[#19140035] hover:border-[#1915014a] border text-[#1b1b18] dark:border-[#3E3E3A] dark:hover:border-[#62605b] rounded-sm text-sm leading-normal"
                        >
                            Dashboard
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-block px-5 py-1.5 dark:text-[#EDEDEC] text-[#1b1b18] border border-transparent hover:border-[#19140035] dark:hover:border-[#3E3E3A] rounded-sm text-sm leading-normal"
                        >
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a
                                href="{{ route('register') }}"
                                class="inline-block px-5 py-1.5 dark:text-[#EDEDEC] border-[#19140035] hover:border-[#1915014a] border text-[#1b1b18] dark:border-[#3E3E3A] dark:hover:border-[#62605b] rounded-sm text-sm leading-normal">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </header>
        <div class="flex items-center justify-center w-full transition-opacity opacity-100 duration-750 lg:grow starting:opacity-0">
            <main class="flex max-w-[335px] w-full flex-col-reverse lg:max-w-4xl lg:flex-row">
                <div class="text-[13px] leading-[20px] flex-1 p-6 pb-12 lg:p-20 bg-white dark:bg-[#161615] dark:text-[#EDEDEC] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] rounded-es-lg rounded-ee-lg lg:rounded-ss-lg lg:rounded-ee-none">
                    <h1 class="mb-1 font-medium">Let's get started</h1>
                    <p class="mb-2 text-[#706f6c] dark:text-[#A1A09A]">Laravel has an incredibly rich ecosystem. <br>We suggest starting with the following.</p>
                    <ul class="flex flex-col mb-4 lg:mb-6">
                        <li class="flex items-center gap-4 py-2 relative before:border-l before:border-[#e3e3e0] dark:before:border-[#3E3E3A] before:top-1/2 before:bottom-0 before:left-[0.4rem] before:absolute">
                            <span class="relative py-1 bg-white dark:bg-[#161615]">
                                <span class="flex items-center justify-center rounded-full bg-[#FDFDFC] dark:bg-[#161615] shadow-[0px_0px_1px_0px_rgba(0,0,0,0.03),0px_1px_2px_0px_rgba(0,0,0,0.06)] w-3.5 h-3.5 border dark:border-[#3E3E3A] border-[#e3e3e0]">
                                    <span class="rounded-full bg-[#dbdbd7] dark:bg-[#3E3E3A] w-1.5 h-1.5"></span>
                                </span>
                            </span>
                            <span>
                                Read the
                                <a href="https://laravel.com/docs" target="_blank" class="inline-flex items-center space-x-1 font-medium underline underline-offset-4 text-[#f53003] dark:text-[#FF4433] ms-1">
                                    <span>Documentation</span>
                                    <svg
                                        width="10"
                                        height="11"
                                        viewBox="0 0 10 11"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="w-2.5 h-2.5"
                                    >
                                        <path
                                            d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001"
                                            stroke="currentColor"
                                            stroke-linecap="square"
                                        />
                                    </svg>
                                </a>
                            </span>
                        </li>
                        <li class="flex items-center gap-4 py-2 relative before:border-l before:border-[#e3e3e0] dark:before:border-[#3E3E3A] before:bottom-1/2 before:top-0 before:start-[0.4rem] before:absolute">
                            <span class="relative py-1 bg-white dark:bg-[#161615]">
                                <span class="flex items-center justify-center rounded-full bg-[#FDFDFC] dark:bg-[#161615] shadow-[0px_0px_1px_0px_rgba(0,0,0,0.03),0px_1px_2px_0px_rgba(0,0,0,0.06)] w-3.5 h-3.5 border dark:border-[#3E3E3A] border-[#e3e3e0]">
                                    <span class="rounded-full bg-[#dbdbd7] dark:bg-[#3E3E3A] w-1.5 h-1.5"></span>
                                </span>
                            </span>
                            <span>
                                Watch video tutorials at
                                <a href="https://laracasts.com" target="_blank" class="inline-flex items-center space-x-1 font-medium underline underline-offset-4 text-[#f53003] dark:text-[#FF4433] ms-1">
                                    <span>Laracasts</span>
                                    <svg
                                        width="10"
                                        height="11"
                                        viewBox="0 0 10 11"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="w-2.5 h-2.5"
                                    >
                                        <path
                                            d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001"
                                            stroke="currentColor"
                                            stroke-linecap="square"
                                        />
                                    </svg>
                                </a>
                            </span>
                        </li>
                    </ul>
                    <ul class="flex gap-3 text-sm leading-normal">
                        <li>
                            <a href="https://cloud.laravel.com" target="_blank" class="inline-block dark:bg-[#eeeeec] dark:border-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white dark:hover:border-white hover:bg-black hover:border-black px-5 py-1.5 bg-[#1b1b18] rounded-sm border border-black text-white text-sm leading-normal">
                                Deploy now
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="bg-[#fff2f2] dark:bg-[#1D0002] relative lg:-ml-px -mb-px lg:mb-0 rounded-t-lg lg:rounded-t-none lg:rounded-r-lg aspect-[335/364] lg:aspect-auto w-full lg:w-[438px] shrink-0 overflow-hidden">
                    {{-- Laravel Logo --}}
                    <svg class="w-full text-[#F53003] dark:text-[#F61500] transition-all translate-y-0 opacity-100 max-w-none duration-750 starting:opacity-0 motion-safe:starting:translate-y-6" viewBox="0 0 438 104" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17.2036 -3H0V102.197H49.5189V86.7187H17.2036V-3Z" fill="currentColor" />
                        <path d="M110.256 41.6337C108.061 38.1275 104.945 35.3731 100.905 33.3681C96.8667 31.3647 92.8016 30.3618 88.7131 30.3618C83.4247 30.3618 78.5885 31.3389 74.201 33.2923C69.8111 35.2456 66.0474 37.928 62.9059 41.3333C59.7643 44.7401 57.3198 48.6726 55.5754 53.1293C53.8287 57.589 52.9572 62.274 52.9572 67.1813C52.9572 72.1925 53.8287 76.8995 55.5754 81.3069C57.3191 85.7173 59.7636 89.6241 62.9059 93.0293C66.0474 96.4361 69.8119 99.1155 74.201 101.069C78.5885 103.022 83.4247 103.999 88.7131 103.999C92.8016 103.999 96.8667 102.997 100.905 100.994C104.945 98.9911 108.061 96.2359 110.256 92.7282V102.195H126.563V32.1642H110.256V41.6337ZM108.76 75.7472C107.762 78.4531 106.366 80.8078 104.572 82.8112C102.776 84.8161 100.606 86.4183 98.0637 87.6206C95.5202 88.823 92.7004 89.4238 89.6103 89.4238C86.5178 89.4238 83.7252 88.823 81.2324 87.6206C78.7388 86.4183 76.5949 84.8161 74.7998 82.8112C73.004 80.8078 71.6319 78.4531 70.6856 75.7472C69.7356 73.0421 69.2644 70.1868 69.2644 67.1821C69.2644 64.1758 69.7356 61.3205 70.6856 58.6154C71.6319 55.9102 73.004 53.5571 74.7998 51.5522C76.5949 49.5495 78.738 47.9451 81.2324 46.7427C83.7252 45.5404 86.5178 44.9396 89.6103 44.9396C92.7012 44.9396 95.5202 45.5404 98.0637 46.7427C100.606 47.9451 102.776 49.5487 104.572 51.5522C106.367 53.5571 107.762 55.9102 108.76 58.6154C109.756 61.3205 110.256 64.1758 110.256 67.1821C110.256 70.1868 109.756 73.0421 108.76 75.7472Z" fill="currentColor" />
                        <path d="M242.805 41.6337C240.611 38.1275 237.494 35.3731 233.455 33.3681C229.416 31.3647 225.351 30.3618 221.262 30.3618C215.974 30.3618 211.138 31.3389 206.75 33.2923C202.36 35.2456 198.597 37.928 195.455 41.3333C192.314 44.7401 189.869 48.6726 188.125 53.1293C186.378 57.589 185.507 62.274 185.507 67.1813C185.507 72.1925 186.378 76.8995 188.125 81.3069C189.868 85.7173 192.313 89.6241 195.455 93.0293C198.597 96.4361 202.361 99.1155 206.75 101.069C211.138 103.022 215.974 103.999 221.262 103.999C225.351 103.999 229.416 102.997 233.455 100.994C237.494 98.9911 240.611 96.2359 242.805 92.7282V102.195H259.112V32.1642H242.805V41.6337ZM241.31 75.7472C240.312 78.4531 238.916 80.8078 237.122 82.8112C235.326 84.8161 233.156 86.4183 230.614 87.6206C228.07 88.823 225.251 89.4238 222.16 89.4238C219.068 89.4238 216.275 88.823 213.782 87.6206C211.289 86.4183 209.145 84.8161 207.35 82.8112C205.554 80.8078 204.182 78.4531 203.236 75.7472C202.286 73.0421 201.814 70.1868 201.814 67.1821C201.814 64.1758 202.286 61.3205 203.236 58.6154C204.182 55.9102 205.554 53.5571 207.35 51.5522C209.145 49.5495 211.288 47.9451 213.782 46.7427C216.275 45.5404 219.068 44.9396 222.16 44.9396C225.251 44.9396 228.07 45.5404 230.614 46.7427C233.156 47.9451 235.326 49.5487 237.122 51.5522C238.917 53.5571 240.312 55.9102 241.31 58.6154C242.306 61.3205 242.806 64.1758 242.806 67.1821C242.805 70.1868 242.305 73.0421 241.31 75.7472Z" fill="currentColor" />
                        <path d="M438 -3H421.694V102.197H438V-3Z" fill="currentColor" />
                        <path d="M139.43 102.197H155.735V48.2834H183.712V32.1665H139.43V102.197Z" fill="currentColor" />
                        <path d="M324.49 32.1665L303.995 85.794L283.498 32.1665H266.983L293.748 102.197H314.242L341.006 32.1665H324.49Z" fill="currentColor" />
                        <path d="M376.571 30.3656C356.603 30.3656 340.797 46.8497 340.797 67.1828C340.797 89.6597 356.094 104 378.661 104C391.29 104 399.354 99.1488 409.206 88.5848L398.189 80.0226C398.183 80.031 389.874 90.9895 377.468 90.9895C363.048 90.9895 356.977 79.3111 356.977 73.269H411.075C413.917 50.1328 398.775 30.3656 376.571 30.3656ZM357.02 61.0967C357.145 59.7487 359.023 43.3761 376.442 43.3761C393.861 43.3761 395.978 59.7464 396.099 61.0967H357.02Z" fill="currentColor" />
                    </svg>

                    {{-- 13 --}}
                    <svg class="w-[438px] max-w-none relative -mt-[6.6rem] -ml-8 lg:ml-0 [--stroke-color:#1B1B18] dark:[--stroke-color:#FF750F]" viewBox="0 0 440 392" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <g class="mix-blend-darken dark:mix-blend-normal transition-all delay-300 opacity-100 duration-750 starting:opacity-0 text-[#1B1B18] dark:text-black">
                            <mask id="path-1-mask" maskUnits="userSpaceOnUse" x="-0.328613" y="103" width="338" height="299" fill="black">
                                <rect fill="white" x="-0.328613" y="103" width="338" height="299"/>
                                <path d="M234.936 400.8C204.136 400.8 178.936 392.4 159.336 375.6C140.136 358.8 130.536 337 130.536 310.2H200.736C200.736 318.2 203.736 324.8 209.736 330C215.736 335.2 223.736 337.8 233.736 337.8C243.336 337.8 251.136 335 257.136 329.4C263.536 323.8 266.736 316.6 266.736 307.8C266.736 299.8 263.936 293.2 258.336 288C252.736 282.8 245.536 280.2 236.736 280.2H199.536V218.4H236.736C243.536 218.4 249.336 216 254.136 211.2C258.936 206.4 261.336 200.4 261.336 193.2C261.336 184.8 258.736 178.2 253.536 173.4C248.336 168.6 241.736 166.2 233.736 166.2C226.536 166.2 220.336 168.4 215.136 172.8C210.336 177.2 207.936 182.8 207.936 189.6H141.336C141.336 164.8 150.136 144.6 167.736 129C185.336 113 207.936 105 235.536 105C263.136 105 285.536 112.2 302.736 126.6C320.336 141 329.136 160 329.136 183.6C329.136 200.8 324.536 214.8 315.336 225.6C306.136 236 294.336 243.2 279.936 247.2C297.136 252 310.736 260.2 320.736 271.8C331.136 283.4 336.336 298 336.336 315.6C336.336 340.4 326.936 360.8 308.136 376.8C289.336 392.8 264.936 400.8 234.936 400.8Z"/>
                                <path d="M26.8714 167.6H1.67139V105.2H94.6714V400.2H26.8714V167.6Z"/>
                            </mask>
                            <path d="M234.936 400.8C204.136 400.8 178.936 392.4 159.336 375.6C140.136 358.8 130.536 337 130.536 310.2H200.736C200.736 318.2 203.736 324.8 209.736 330C215.736 335.2 223.736 337.8 233.736 337.8C243.336 337.8 251.136 335 257.136 329.4C263.536 323.8 266.736 316.6 266.736 307.8C266.736 299.8 263.936 293.2 258.336 288C252.736 282.8 245.536 280.2 236.736 280.2H199.536V218.4H236.736C243.536 218.4 249.336 216 254.136 211.2C258.936 206.4 261.336 200.4 261.336 193.2C261.336 184.8 258.736 178.2 253.536 173.4C248.336 168.6 241.736 166.2 233.736 166.2C226.536 166.2 220.336 168.4 215.136 172.8C210.336 177.2 207.936 182.8 207.936 189.6H141.336C141.336 164.8 150.136 144.6 167.736 129C185.336 113 207.936 105 235.536 105C263.136 105 285.536 112.2 302.736 126.6C320.336 141 329.136 160 329.136 183.6C329.136 200.8 324.536 214.8 315.336 225.6C306.136 236 294.336 243.2 279.936 247.2C297.136 252 310.736 260.2 320.736 271.8C331.136 283.4 336.336 298 336.336 315.6C336.336 340.4 326.936 360.8 308.136 376.8C289.336 392.8 264.936 400.8 234.936 400.8Z" fill="currentColor"/>
                            <path d="M26.8714 167.6H1.67139V105.2H94.6714V400.2H26.8714V167.6Z" fill="currentColor"/>
                            <path d="M234.936 400.8C204.136 400.8 178.936 392.4 159.336 375.6C140.136 358.8 130.536 337 130.536 310.2H200.736C200.736 318.2 203.736 324.8 209.736 330C215.736 335.2 223.736 337.8 233.736 337.8C243.336 337.8 251.136 335 257.136 329.4C263.536 323.8 266.736 316.6 266.736 307.8C266.736 299.8 263.936 293.2 258.336 288C252.736 282.8 245.536 280.2 236.736 280.2H199.536V218.4H236.736C243.536 218.4 249.336 216 254.136 211.2C258.936 206.4 261.336 200.4 261.336 193.2C261.336 184.8 258.736 178.2 253.536 173.4C248.336 168.6 241.736 166.2 233.736 166.2C226.536 166.2 220.336 168.4 215.136 172.8C210.336 177.2 207.936 182.8 207.936 189.6H141.336C141.336 164.8 150.136 144.6 167.736 129C185.336 113 207.936 105 235.536 105C263.136 105 285.536 112.2 302.736 126.6C320.336 141 329.136 160 329.136 183.6C329.136 200.8 324.536 214.8 315.336 225.6C306.136 236 294.336 243.2 279.936 247.2C297.136 252 310.736 260.2 320.736 271.8C331.136 283.4 336.336 298 336.336 315.6C336.336 340.4 326.936 360.8 308.136 376.8C289.336 392.8 264.936 400.8 234.936 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-1-mask)"/>
                            <path d="M26.8714 167.6H1.67139V105.2H94.6714V400.2H26.8714V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-1-mask)"/>
                        </g>

                        <g class="transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[26px] text-[#F3BEC7] dark:text-[#4B0600]">
                            <mask id="path-2-mask" maskUnits="userSpaceOnUse" x="25.3357" y="103" width="338" height="299" fill="black">
                                <rect fill="white" x="25.3357" y="103" width="338" height="299"/>
                                <path d="M260.6 400.8C229.8 400.8 204.6 392.4 185 375.6C165.8 358.8 156.2 337 156.2 310.2H226.4C226.4 318.2 229.4 324.8 235.4 330C241.4 335.2 249.4 337.8 259.4 337.8C269 337.8 276.8 335 282.8 329.4C289.2 323.8 292.4 316.6 292.4 307.8C292.4 299.8 289.6 293.2 284 288C278.4 282.8 271.2 280.2 262.4 280.2H225.2V218.4H262.4C269.2 218.4 275 216 279.8 211.2C284.6 206.4 287 200.4 287 193.2C287 184.8 284.4 178.2 279.2 173.4C274 168.6 267.4 166.2 259.4 166.2C252.2 166.2 246 168.4 240.8 172.8C236 177.2 233.6 182.8 233.6 189.6H167C167 164.8 175.8 144.6 193.4 129C211 113 233.6 105 261.2 105C288.8 105 311.2 112.2 328.4 126.6C346 141 354.8 160 354.8 183.6C354.8 200.8 350.2 214.8 341 225.6C331.8 236 320 243.2 305.6 247.2C322.8 252 336.4 260.2 346.4 271.8C356.8 283.4 362 298 362 315.6C362 340.4 352.6 360.8 333.8 376.8C315 392.8 290.6 400.8 260.6 400.8Z"/>
                                <path d="M52.5357 167.6H27.3357V105.2H120.336V400.2H52.5357V167.6Z"/>
                            </mask>
                            <path d="M260.6 400.8C229.8 400.8 204.6 392.4 185 375.6C165.8 358.8 156.2 337 156.2 310.2H226.4C226.4 318.2 229.4 324.8 235.4 330C241.4 335.2 249.4 337.8 259.4 337.8C269 337.8 276.8 335 282.8 329.4C289.2 323.8 292.4 316.6 292.4 307.8C292.4 299.8 289.6 293.2 284 288C278.4 282.8 271.2 280.2 262.4 280.2H225.2V218.4H262.4C269.2 218.4 275 216 279.8 211.2C284.6 206.4 287 200.4 287 193.2C287 184.8 284.4 178.2 279.2 173.4C274 168.6 267.4 166.2 259.4 166.2C252.2 166.2 246 168.4 240.8 172.8C236 177.2 233.6 182.8 233.6 189.6H167C167 164.8 175.8 144.6 193.4 129C211 113 233.6 105 261.2 105C288.8 105 311.2 112.2 328.4 126.6C346 141 354.8 160 354.8 183.6C354.8 200.8 350.2 214.8 341 225.6C331.8 236 320 243.2 305.6 247.2C322.8 252 336.4 260.2 346.4 271.8C356.8 283.4 362 298 362 315.6C362 340.4 352.6 360.8 333.8 376.8C315 392.8 290.6 400.8 260.6 400.8Z" fill="currentColor"/>
                            <path d="M52.5357 167.6H27.3357V105.2H120.336V400.2H52.5357V167.6Z" fill="currentColor"/>
                            <path d="M260.6 400.8C229.8 400.8 204.6 392.4 185 375.6C165.8 358.8 156.2 337 156.2 310.2H226.4C226.4 318.2 229.4 324.8 235.4 330C241.4 335.2 249.4 337.8 259.4 337.8C269 337.8 276.8 335 282.8 329.4C289.2 323.8 292.4 316.6 292.4 307.8C292.4 299.8 289.6 293.2 284 288C278.4 282.8 271.2 280.2 262.4 280.2H225.2V218.4H262.4C269.2 218.4 275 216 279.8 211.2C284.6 206.4 287 200.4 287 193.2C287 184.8 284.4 178.2 279.2 173.4C274 168.6 267.4 166.2 259.4 166.2C252.2 166.2 246 168.4 240.8 172.8C236 177.2 233.6 182.8 233.6 189.6H167C167 164.8 175.8 144.6 193.4 129C211 113 233.6 105 261.2 105C288.8 105 311.2 112.2 328.4 126.6C346 141 354.8 160 354.8 183.6C354.8 200.8 350.2 214.8 341 225.6C331.8 236 320 243.2 305.6 247.2C322.8 252 336.4 260.2 346.4 271.8C356.8 283.4 362 298 362 315.6C362 340.4 352.6 360.8 333.8 376.8C315 392.8 290.6 400.8 260.6 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-2-mask)"/>
                            <path d="M52.5357 167.6H27.3357V105.2H120.336V400.2H52.5357V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-2-mask)"/>
                        </g>

                        <g class="mix-blend-color dark:mix-blend-hard-light transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[51px] text-[#F8B803] dark:text-[#391800]">
                            <mask id="path-3-mask" maskUnits="userSpaceOnUse" x="51" y="103" width="338" height="299" fill="black">
                                <rect fill="white" x="51" y="103" width="338" height="299"/>
                                <path d="M286.264 400.8C255.464 400.8 230.264 392.4 210.664 375.6C191.464 358.8 181.864 337 181.864 310.2H252.064C252.064 318.2 255.064 324.8 261.064 330C267.064 335.2 275.064 337.8 285.064 337.8C294.664 337.8 302.464 335 308.464 329.4C314.864 323.8 318.064 316.6 318.064 307.8C318.064 299.8 315.264 293.2 309.664 288C304.064 282.8 296.864 280.2 288.064 280.2H250.864V218.4H288.064C294.864 218.4 300.664 216 305.464 211.2C310.264 206.4 312.664 200.4 312.664 193.2C312.664 184.8 310.064 178.2 304.864 173.4C299.664 168.6 293.064 166.2 285.064 166.2C277.864 166.2 271.664 168.4 266.464 172.8C261.664 177.2 259.264 182.8 259.264 189.6H192.664C192.664 164.8 201.464 144.6 219.064 129C236.664 113 259.264 105 286.864 105C314.464 105 336.864 112.2 354.064 126.6C371.664 141 380.464 160 380.464 183.6C380.464 200.8 375.864 214.8 366.664 225.6C357.464 236 345.664 243.2 331.264 247.2C348.464 252 362.064 260.2 372.064 271.8C382.464 283.4 387.664 298 387.664 315.6C387.664 340.4 378.264 360.8 359.464 376.8C340.664 392.8 316.264 400.8 286.264 400.8Z"/>
                                <path d="M78.2 167.6H53V105.2H146V400.2H78.2V167.6Z"/>
                            </mask>
                            <path d="M286.264 400.8C255.464 400.8 230.264 392.4 210.664 375.6C191.464 358.8 181.864 337 181.864 310.2H252.064C252.064 318.2 255.064 324.8 261.064 330C267.064 335.2 275.064 337.8 285.064 337.8C294.664 337.8 302.464 335 308.464 329.4C314.864 323.8 318.064 316.6 318.064 307.8C318.064 299.8 315.264 293.2 309.664 288C304.064 282.8 296.864 280.2 288.064 280.2H250.864V218.4H288.064C294.864 218.4 300.664 216 305.464 211.2C310.264 206.4 312.664 200.4 312.664 193.2C312.664 184.8 310.064 178.2 304.864 173.4C299.664 168.6 293.064 166.2 285.064 166.2C277.864 166.2 271.664 168.4 266.464 172.8C261.664 177.2 259.264 182.8 259.264 189.6H192.664C192.664 164.8 201.464 144.6 219.064 129C236.664 113 259.264 105 286.864 105C314.464 105 336.864 112.2 354.064 126.6C371.664 141 380.464 160 380.464 183.6C380.464 200.8 375.864 214.8 366.664 225.6C357.464 236 345.664 243.2 331.264 247.2C348.464 252 362.064 260.2 372.064 271.8C382.464 283.4 387.664 298 387.664 315.6C387.664 340.4 378.264 360.8 359.464 376.8C340.664 392.8 316.264 400.8 286.264 400.8Z" fill="currentColor"/>
                            <path d="M78.2 167.6H53V105.2H146V400.2H78.2V167.6Z" fill="currentColor"/>
                            <path d="M286.264 400.8C255.464 400.8 230.264 392.4 210.664 375.6C191.464 358.8 181.864 337 181.864 310.2H252.064C252.064 318.2 255.064 324.8 261.064 330C267.064 335.2 275.064 337.8 285.064 337.8C294.664 337.8 302.464 335 308.464 329.4C314.864 323.8 318.064 316.6 318.064 307.8C318.064 299.8 315.264 293.2 309.664 288C304.064 282.8 296.864 280.2 288.064 280.2H250.864V218.4H288.064C294.864 218.4 300.664 216 305.464 211.2C310.264 206.4 312.664 200.4 312.664 193.2C312.664 184.8 310.064 178.2 304.864 173.4C299.664 168.6 293.064 166.2 285.064 166.2C277.864 166.2 271.664 168.4 266.464 172.8C261.664 177.2 259.264 182.8 259.264 189.6H192.664C192.664 164.8 201.464 144.6 219.064 129C236.664 113 259.264 105 286.864 105C314.464 105 336.864 112.2 354.064 126.6C371.664 141 380.464 160 380.464 183.6C380.464 200.8 375.864 214.8 366.664 225.6C357.464 236 345.664 243.2 331.264 247.2C348.464 252 362.064 260.2 372.064 271.8C382.464 283.4 387.664 298 387.664 315.6C387.664 340.4 378.264 360.8 359.464 376.8C340.664 392.8 316.264 400.8 286.264 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-3-mask)"/>
                            <path d="M78.2 167.6H53V105.2H146V400.2H78.2V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-3-mask)"/>
                        </g>

                        <g class="mix-blend-multiply dark:mix-blend-normal transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[78px] text-[#F3BEC7] dark:text-[#733000]">
                            <mask id="path-4-mask" maskUnits="userSpaceOnUse" x="76.6643" y="103" width="338" height="299" fill="black">
                                <rect fill="white" x="76.6643" y="103" width="338" height="299"/>
                                <path d="M311.929 400.8C281.129 400.8 255.929 392.4 236.329 375.6C217.129 358.8 207.529 337 207.529 310.2H277.729C277.729 318.2 280.729 324.8 286.729 330C292.729 335.2 300.729 337.8 310.729 337.8C320.329 337.8 328.129 335 334.129 329.4C340.529 323.8 343.729 316.6 343.729 307.8C343.729 299.8 340.929 293.2 335.329 288C329.729 282.8 322.529 280.2 313.729 280.2H276.529V218.4H313.729C320.529 218.4 326.329 216 331.129 211.2C335.929 206.4 338.329 200.4 338.329 193.2C338.329 184.8 335.729 178.2 330.529 173.4C325.329 168.6 318.729 166.2 310.729 166.2C303.529 166.2 297.329 168.4 292.129 172.8C287.329 177.2 284.929 182.8 284.929 189.6H218.329C218.329 164.8 227.129 144.6 244.729 129C262.329 113 284.929 105 312.529 105C340.129 105 362.529 112.2 379.729 126.6C397.329 141 406.129 160 406.129 183.6C406.129 200.8 401.529 214.8 392.329 225.6C383.129 236 371.329 243.2 356.929 247.2C374.129 252 387.729 260.2 397.729 271.8C408.129 283.4 413.329 298 413.329 315.6C413.329 340.4 403.929 360.8 385.129 376.8C366.329 392.8 341.929 400.8 311.929 400.8Z"/>
                                <path d="M103.864 167.6H78.6643V105.2H171.664V400.2H103.864V167.6Z"/>
                            </mask>
                            <path d="M311.929 400.8C281.129 400.8 255.929 392.4 236.329 375.6C217.129 358.8 207.529 337 207.529 310.2H277.729C277.729 318.2 280.729 324.8 286.729 330C292.729 335.2 300.729 337.8 310.729 337.8C320.329 337.8 328.129 335 334.129 329.4C340.529 323.8 343.729 316.6 343.729 307.8C343.729 299.8 340.929 293.2 335.329 288C329.729 282.8 322.529 280.2 313.729 280.2H276.529V218.4H313.729C320.529 218.4 326.329 216 331.129 211.2C335.929 206.4 338.329 200.4 338.329 193.2C338.329 184.8 335.729 178.2 330.529 173.4C325.329 168.6 318.729 166.2 310.729 166.2C303.529 166.2 297.329 168.4 292.129 172.8C287.329 177.2 284.929 182.8 284.929 189.6H218.329C218.329 164.8 227.129 144.6 244.729 129C262.329 113 284.929 105 312.529 105C340.129 105 362.529 112.2 379.729 126.6C397.329 141 406.129 160 406.129 183.6C406.129 200.8 401.529 214.8 392.329 225.6C383.129 236 371.329 243.2 356.929 247.2C374.129 252 387.729 260.2 397.729 271.8C408.129 283.4 413.329 298 413.329 315.6C413.329 340.4 403.929 360.8 385.129 376.8C366.329 392.8 341.929 400.8 311.929 400.8Z" fill="currentColor"/>
                            <path d="M103.864 167.6H78.6643V105.2H171.664V400.2H103.864V167.6Z" fill="currentColor"/>
                            <path d="M311.929 400.8C281.129 400.8 255.929 392.4 236.329 375.6C217.129 358.8 207.529 337 207.529 310.2H277.729C277.729 318.2 280.729 324.8 286.729 330C292.729 335.2 300.729 337.8 310.729 337.8C320.329 337.8 328.129 335 334.129 329.4C340.529 323.8 343.729 316.6 343.729 307.8C343.729 299.8 340.929 293.2 335.329 288C329.729 282.8 322.529 280.2 313.729 280.2H276.529V218.4H313.729C320.529 218.4 326.329 216 331.129 211.2C335.929 206.4 338.329 200.4 338.329 193.2C338.329 184.8 335.729 178.2 330.529 173.4C325.329 168.6 318.729 166.2 310.729 166.2C303.529 166.2 297.329 168.4 292.129 172.8C287.329 177.2 284.929 182.8 284.929 189.6H218.329C218.329 164.8 227.129 144.6 244.729 129C262.329 113 284.929 105 312.529 105C340.129 105 362.529 112.2 379.729 126.6C397.329 141 406.129 160 406.129 183.6C406.129 200.8 401.529 214.8 392.329 225.6C383.129 236 371.329 243.2 356.929 247.2C374.129 252 387.729 260.2 397.729 271.8C408.129 283.4 413.329 298 413.329 315.6C413.329 340.4 403.929 360.8 385.129 376.8C366.329 392.8 341.929 400.8 311.929 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-4-mask)"/>
                            <path d="M103.864 167.6H78.6643V105.2H171.664V400.2H103.864V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-4-mask)"/>
                        </g>

                        <g class="mix-blend-hard-light transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[102px] text-[#F3BEC7] dark:text-[#4B0600]">
                            <mask id="path-5-mask" maskUnits="userSpaceOnUse" x="102.329" y="103" width="338" height="299" fill="black">
                                <rect fill="white" x="102.329" y="103" width="338" height="299"/>
                                <path d="M337.593 400.8C306.793 400.8 281.593 392.4 261.993 375.6C242.793 358.8 233.193 337 233.193 310.2H303.393C303.393 318.2 306.393 324.8 312.393 330C318.393 335.2 326.393 337.8 336.393 337.8C345.993 337.8 353.793 335 359.793 329.4C366.193 323.8 369.393 316.6 369.393 307.8C369.393 299.8 366.593 293.2 360.993 288C355.393 282.8 348.193 280.2 339.393 280.2H302.193V218.4H339.393C346.193 218.4 351.993 216 356.793 211.2C361.593 206.4 363.993 200.4 363.993 193.2C363.993 184.8 361.393 178.2 356.193 173.4C350.993 168.6 344.393 166.2 336.393 166.2C329.193 166.2 322.993 168.4 317.793 172.8C312.993 177.2 310.593 182.8 310.593 189.6H243.993C243.993 164.8 252.793 144.6 270.393 129C287.993 113 310.593 105 338.193 105C365.793 105 388.193 112.2 405.393 126.6C422.993 141 431.793 160 431.793 183.6C431.793 200.8 427.193 214.8 417.993 225.6C408.793 236 396.993 243.2 382.593 247.2C399.793 252 413.393 260.2 423.393 271.8C433.793 283.4 438.993 298 438.993 315.6C438.993 340.4 429.593 360.8 410.793 376.8C391.993 392.8 367.593 400.8 337.593 400.8Z"/>
                                <path d="M129.529 167.6H104.329V105.2H197.329V400.2H129.529V167.6Z"/>
                            </mask>
                            <path d="M337.593 400.8C306.793 400.8 281.593 392.4 261.993 375.6C242.793 358.8 233.193 337 233.193 310.2H303.393C303.393 318.2 306.393 324.8 312.393 330C318.393 335.2 326.393 337.8 336.393 337.8C345.993 337.8 353.793 335 359.793 329.4C366.193 323.8 369.393 316.6 369.393 307.8C369.393 299.8 366.593 293.2 360.993 288C355.393 282.8 348.193 280.2 339.393 280.2H302.193V218.4H339.393C346.193 218.4 351.993 216 356.793 211.2C361.593 206.4 363.993 200.4 363.993 193.2C363.993 184.8 361.393 178.2 356.193 173.4C350.993 168.6 344.393 166.2 336.393 166.2C329.193 166.2 322.993 168.4 317.793 172.8C312.993 177.2 310.593 182.8 310.593 189.6H243.993C243.993 164.8 252.793 144.6 270.393 129C287.993 113 310.593 105 338.193 105C365.793 105 388.193 112.2 405.393 126.6C422.993 141 431.793 160 431.793 183.6C431.793 200.8 427.193 214.8 417.993 225.6C408.793 236 396.993 243.2 382.593 247.2C399.793 252 413.393 260.2 423.393 271.8C433.793 283.4 438.993 298 438.993 315.6C438.993 340.4 429.593 360.8 410.793 376.8C391.993 392.8 367.593 400.8 337.593 400.8Z" fill="currentColor"/>
                            <path d="M129.529 167.6H104.329V105.2H197.329V400.2H129.529V167.6Z" fill="currentColor"/>
                            <path d="M337.593 400.8C306.793 400.8 281.593 392.4 261.993 375.6C242.793 358.8 233.193 337 233.193 310.2H303.393C303.393 318.2 306.393 324.8 312.393 330C318.393 335.2 326.393 337.8 336.393 337.8C345.993 337.8 353.793 335 359.793 329.4C366.193 323.8 369.393 316.6 369.393 307.8C369.393 299.8 366.593 293.2 360.993 288C355.393 282.8 348.193 280.2 339.393 280.2H302.193V218.4H339.393C346.193 218.4 351.993 216 356.793 211.2C361.593 206.4 363.993 200.4 363.993 193.2C363.993 184.8 361.393 178.2 356.193 173.4C350.993 168.6 344.393 166.2 336.393 166.2C329.193 166.2 322.993 168.4 317.793 172.8C312.993 177.2 310.593 182.8 310.593 189.6H243.993C243.993 164.8 252.793 144.6 270.393 129C287.993 113 310.593 105 338.193 105C365.793 105 388.193 112.2 405.393 126.6C422.993 141 431.793 160 431.793 183.6C431.793 200.8 427.193 214.8 417.993 225.6C408.793 236 396.993 243.2 382.593 247.2C399.793 252 413.393 260.2 423.393 271.8C433.793 283.4 438.993 298 438.993 315.6C438.993 340.4 429.593 360.8 410.793 376.8C391.993 392.8 367.593 400.8 337.593 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-5-mask)"/>
                            <path d="M129.529 167.6H104.329V105.2H197.329V400.2H129.529V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-5-mask)"/>
                        </g>
                    </svg>
                    <div class="absolute inset-0 rounded-t-lg lg:rounded-t-none lg:rounded-r-lg shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"></div>
                </div>
            </main>
        </div>

        @if (Route::has('login'))
            <div class="h-14.5 hidden lg:block"></div>
        @endif
    </body>
</html>


### FILE: tests/Feature/AdminDashboardAndPublicContentTest.php

php
<?php

use App\Filament\Widgets\AdminContentOverviewWidget;
use App\Filament\Widgets\AdminOperationsOverviewWidget;
use App\Filament\Widgets\AdminRecentActivityWidget;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\ClassSession;
use App\Models\FaqTestimonial;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use App\Services\PublicContentService;
use Database\Seeders\BimbelFoundationSeeder;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function dashCreateActors(): array
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $opsStaff = User::factory()->create();
    $opsStaff->assignRole('staf_jaga');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentor = User::factory()->create();
    $mentor->assignRole('mentor');

    return [$owner, $blockedOwner, $opsStaff, $contentStaff, $student, $mentor];
}

it('runs DatabaseSeeder idempotently and seeds roles and foundation settings', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Role::query()->count())->toBe(6)
        ->and(DB::table('settings')->count())->toBe(14)
        ->and(User::query()->where('email', 'test@example.com')->count())->toBe(1);
});

it('enforces role visibility on admin dashboard widgets and removes FilamentInfoWidget', function () {
    $this->seed(BimbelFoundationSeeder::class);
    [$owner, $blockedOwner, $opsStaff, $contentStaff, $student, $mentor] = dashCreateActors();

    $this->actingAs($owner);
    expect(AdminOperationsOverviewWidget::canView())->toBeTrue()
        ->and(AdminContentOverviewWidget::canView())->toBeTrue()
        ->and(AdminRecentActivityWidget::canView())->toBeTrue();

    $this->actingAs($opsStaff);
    expect(AdminOperationsOverviewWidget::canView())->toBeTrue()
        ->and(AdminContentOverviewWidget::canView())->toBeFalse()
        ->and(AdminRecentActivityWidget::canView())->toBeFalse();

    $this->actingAs($contentStaff);
    expect(AdminOperationsOverviewWidget::canView())->toBeFalse()
        ->and(AdminContentOverviewWidget::canView())->toBeTrue()
        ->and(AdminRecentActivityWidget::canView())->toBeFalse();

    foreach ([$blockedOwner, $student, $mentor] as $denied) {
        $this->actingAs($denied);
        expect(AdminOperationsOverviewWidget::canView())->toBeFalse()
            ->and(AdminContentOverviewWidget::canView())->toBeFalse()
            ->and(AdminRecentActivityWidget::canView())->toBeFalse();
    }

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Aqila Persada Admin')
        ->assertSeeLivewire(AdminOperationsOverviewWidget::class)
        ->assertSeeLivewire(AdminContentOverviewWidget::class)
        ->assertSeeLivewire(AdminRecentActivityWidget::class)
        ->assertDontSeeLivewire(FilamentInfoWidget::class);

    $this->actingAs($opsStaff)
        ->get('/admin')
        ->assertOk()
        ->assertSeeLivewire(AdminOperationsOverviewWidget::class)
        ->assertDontSeeLivewire(AdminContentOverviewWidget::class)
        ->assertDontSeeLivewire(AdminRecentActivityWidget::class);

    $this->actingAs($contentStaff)
        ->get('/admin')
        ->assertOk()
        ->assertDontSeeLivewire(AdminOperationsOverviewWidget::class)
        ->assertSeeLivewire(AdminContentOverviewWidget::class)
        ->assertDontSeeLivewire(AdminRecentActivityWidget::class);
});

it('renders accurate metrics and recent activity rows in dashboard widgets', function () {
    $this->seed(BimbelFoundationSeeder::class);
    [$owner, , , $contentStaff, $student, $mentorUser] = dashCreateActors();

    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    $package = Package::query()->create([
        'name' => 'Paket Dashboard',
        'slug' => 'paket-dashboard',
        'class_type' => 'privat',
        'grade_level' => 'SMA',
        'session_count' => 8,
        'duration_minutes' => 90,
        'price' => '800000.00',
        'is_active' => true,
    ]);

    $activeOrder = Order::query()->create([
        'order_code' => 'ORD-DASH-001',
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SMA',
        'base_price' => '800000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '800000.00',
        'total_sessions' => 8,
        'remaining_sessions' => 7,
        'status' => 'active',
        'is_legacy_data' => false,
    ]);

    Order::query()->create([
        'order_code' => 'ORD-DASH-002',
        'student_id' => $student->id,
        'package_id' => $package->id,
        'class_type' => 'reguler',
        'grade_level' => 'SMA',
        'base_price' => '800000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '800000.00',
        'total_sessions' => 8,
        'remaining_sessions' => 8,
        'status' => 'awaiting_payment',
        'is_legacy_data' => false,
    ]);

    ClassSession::query()->create([
        'order_id' => $activeOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => today()->addHours(10),
        'mentor_response' => 'accepted',
        'status' => 'completed',
        'actual_minutes' => 45,
        'duration_flagged' => true,
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'title' => 'Artikel Tayang',
        'slug' => 'artikel-tayang',
        'body' => 'Isi artikel.',
        'status' => 'published',
        'published_at' => now()->subHour(),
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'title' => 'Artikel Draf',
        'slug' => 'artikel-draf',
        'body' => 'Isi draf.',
        'status' => 'draft',
    ]);

    SitePage::query()->create([
        'slug' => 'tentang-kami',
        'title' => 'Tentang Kami',
        'content' => 'Profil.',
        'is_published' => true,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Berapa lama durasi kelas?',
        'content' => '90 menit.',
        'sort_order' => 1,
        'is_published' => true,
    ]);

    Announcement::query()->create([
        'message' => 'Promo semester aktif.',
        'style' => 'promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $log = ActivityLog::query()->create([
        'actor_id' => $owner->id,
        'action' => 'user.blocked',
        'subject_type' => User::class,
        'subject_id' => $student->id,
        'created_at' => now(),
    ]);

    Livewire::actingAs($owner)
        ->test(AdminOperationsOverviewWidget::class)
        ->assertSee('Ringkasan Operasional')
        ->assertSee('Pesanan Aktif')
        ->assertSee('Menunggu Pembayaran')
        ->assertSee('Sesi Hari Ini')
        ->assertSee('Sesi Ditandai Durasi');

    Livewire::actingAs($contentStaff)
        ->test(AdminContentOverviewWidget::class)
        ->assertSee('Ringkasan Konten Website')
        ->assertSee('1 draf menunggu terbit')
        ->assertSee('Halaman Aktif')
        ->assertSee('Pengumuman Aktif');

    Livewire::actingAs($owner)
        ->test(AdminRecentActivityWidget::class)
        ->assertSee('Aktivitas Sistem Terbaru')
        ->assertCanSeeTableRecords([$log])
        ->assertSee('user.blocked');
});

it('filters public CMS content accurately via model scopes and PublicContentService', function () {
    $this->seed(BimbelFoundationSeeder::class);
    [, , , $contentStaff] = dashCreateActors();

    $livePost = Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Tips Belajar',
        'title' => 'Tips UTBK',
        'slug' => 'tips-utbk',
        'body' => 'Konten tayang.',
        'status' => 'published',
        'published_at' => now()->subMinutes(10),
    ]);

    $nullDatePost = Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Berita',
        'title' => 'Info Umum',
        'slug' => 'info-umum',
        'body' => 'Tayang tanpa tanggal.',
        'status' => 'published',
        'published_at' => null,
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Berita',
        'title' => 'Draf Belum Tayang',
        'slug' => 'draf-belum-tayang',
        'body' => 'Masih draf.',
        'status' => 'draft',
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Tips Belajar',
        'title' => 'Artikel Masa Depan',
        'slug' => 'artikel-masa-depan',
        'body' => 'Belum waktunya.',
        'status' => 'published',
        'published_at' => now()->addDay(),
    ]);

    SitePage::query()->create([
        'slug' => 'kontak',
        'title' => 'Kontak',
        'content' => 'Hubungi kami.',
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'rahasia',
        'title' => 'Rahasia',
        'content' => 'Belum tayang.',
        'is_published' => false,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Urutan 2',
        'content' => 'Jawaban 2',
        'sort_order' => 2,
        'is_published' => true,
    ]);
    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Urutan 1',
        'content' => 'Jawaban 1',
        'sort_order' => 1,
        'is_published' => true,
    ]);
    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Disembunyikan',
        'content' => 'Tidak tayang',
        'sort_order' => 0,
        'is_published' => false,
    ]);
    FaqTestimonial::query()->create([
        'type' => 'testimonial',
        'title_or_author' => 'Siti',
        'content' => 'Bagus.',
        'rating' => 5,
        'sort_order' => 1,
        'is_published' => true,
    ]);

    $activeWindow = Announcement::query()->create([
        'message' => 'Aktif sekarang',
        'style' => 'info',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        'is_active' => true,
    ]);
    $activeOpenEnded = Announcement::query()->create([
        'message' => 'Aktif tanpa batas waktu',
        'style' => 'promo',
        'starts_at' => null,
        'ends_at' => null,
        'is_active' => true,
    ]);
    Announcement::query()->create([
        'message' => 'Belum mulai',
        'style' => 'warning',
        'starts_at' => now()->addHour(),
        'is_active' => true,
    ]);
    Announcement::query()->create([
        'message' => 'Sudah lewat',
        'style' => 'info',
        'ends_at' => now()->subMinute(),
        'is_active' => true,
    ]);
    Announcement::query()->create([
        'message' => 'Dimatikan',
        'style' => 'info',
        'is_active' => false,
    ]);

    $service = app(PublicContentService::class);

    expect($service->latestPublishedPosts(5)->pluck('id')->all())
        ->toEqualCanonicalizing([$livePost->id, $nullDatePost->id])
        ->and($service->publishedPosts(10, 'Tips Belajar')->items())->toHaveCount(1)
        ->and($service->publishedCategories())->toBe(['Berita', 'Tips Belajar'])
        ->and($service->findPublishedPostBySlug('tips-utbk')?->id)->toBe($livePost->id)
        ->and($service->findPublishedPostBySlug('draf-belum-tayang'))->toBeNull()
        ->and($service->findPublishedPostBySlug('artikel-masa-depan'))->toBeNull()
        ->and($service->findPublishedPageBySlug('kontak')?->title)->toBe('Kontak')
        ->and($service->findPublishedPageBySlug('rahasia'))->toBeNull()
        ->and($service->publishedFaqs()->pluck('title_or_author')->all())->toBe(['Urutan 1', 'Urutan 2'])
        ->and($service->publishedTestimonials()->pluck('title_or_author')->all())->toBe(['Siti'])
        ->and($service->activeAnnouncements()->pluck('id')->all())
        ->toEqualCanonicalizing([$activeWindow->id, $activeOpenEnded->id]);
});


### FILE: tests/Feature/BookingPageTest.php

php
<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\DistanceService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('saves guest choices to booking draft session and restores them on revisit', function () {
    $package = Package::query()->create([
        'name' => 'Privat SD Draft',
        'slug' => 'privat-sd-draft',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 4,
        'price' => '300000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    Livewire::test('pages::booking.create')
        ->set('classType', 'privat')
        ->set('gradeLevel', 'SD')
        ->set('packageId', $package->id)
        ->set('studentAddress', 'Jl. Draft No. 10')
        ->call('setCoordinates', -6.225, 106.825)
        ->set('scheduledAt', '2026-12-30T09:00')
        ->call('saveDraft')
        ->assertSet('draftSaved', true)
        ->assertSessionHas('url.intended', route('booking.create'))
        ->assertSessionHas('booking.draft', function (array $draft) use ($package): bool {
            return $draft['class_type'] === 'privat'
                && $draft['package_id'] === $package->id
                && $draft['student_address'] === 'Jl. Draft No. 10';
        });

    Livewire::test('pages::booking.create')
        ->assertSet('classType', 'privat')
        ->assertSet('packageId', $package->id)
        ->assertSet('studentAddress', 'Jl. Draft No. 10')
        ->assertSet('studentLat', '-6.2250000')
        ->assertSet('studentLng', '106.8250000')
        ->assertSet('draftSaved', true);
});

it('preserves booking draft and redirects back to booking page after Fortify email login', function () {
    $user = User::factory()->create();
    $package = Package::query()->create([
        'name' => 'Reguler SMP Draft',
        'slug' => 'reguler-smp-draft',
        'class_type' => 'reguler',
        'grade_level' => 'SMP',
        'session_count' => 8,
        'price' => '450000.00',
        'is_active' => true,
    ]);

    $draft = [
        'class_type' => 'reguler',
        'grade_level' => 'SMP',
        'package_id' => $package->id,
        'scheduled_at' => '2026-12-30T10:00',
    ];

    $response = $this->withSession([
        'booking.draft' => $draft,
        'url.intended' => route('booking.create'),
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('booking.create'))
        ->assertSessionHas('booking.draft', $draft);

    $this->assertAuthenticatedAs($user);
});

it('allows authenticated user to book a regular package via Livewire and clears draft', function () {
    $student = User::factory()->create(['phone_wa' => '081234567890']);
    $student->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Reguler SD 4 Sesi',
        'slug' => 'reguler-sd-livewire',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'price' => '200000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    $branchClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Reguler A',
        'day_schedule' => 'Sabtu 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 0,
        'status' => 'approved',
    ]);

    session()->put('booking.draft', ['package_id' => $package->id]);

    $component = Livewire::actingAs($student)
        ->test('pages::booking.create')
        ->set('classType', 'reguler')
        ->set('gradeLevel', 'SD')
        ->set('packageId', $package->id)
        ->set('branchId', $branch->id)
        ->set('branchClassId', $branchClass->id)
        ->set('scheduledAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('phoneWa', '0812-3456-7890')
        ->call('submitBooking')
        ->assertHasNoErrors();

    $invoice = Invoice::query()->where('student_id', $student->id)->first();

    expect($invoice)->not->toBeNull()
        ->and((float) $invoice->amount)->toBe(200000.0)
        ->and($branchClass->fresh()->seats_taken)->toBe(1)
        ->and(session()->has('booking.draft'))->toBeFalse();

    $component->assertRedirect(route('payment.show', ['invoice' => $invoice->id]));
});

it('allows authenticated user to book a private package with server-computed distance fee', function () {
    Setting::query()->where('key', 'distance_correction_factor')->update(['value' => '1.3']);
    Setting::query()->where('key', 'distance_rate_per_km')->update(['value' => '3000']);
    Setting::query()->where('key', 'distance_free_radius_km')->update(['value' => '1']);

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentorUser = User::factory()->create();
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 15,
        'status' => 'approved',
    ]);
    $package = Package::query()->create([
        'name' => 'Privat SMP 4 Sesi',
        'slug' => 'privat-smp-livewire',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => '350000.00',
        'is_active' => true,
    ]);

    $expected = app(DistanceService::class)->calculate(-6.2000000, 106.8166667, -6.245, 106.8166667);

    $component = Livewire::actingAs($student)
        ->test('pages::booking.create')
        ->set('classType', 'privat')
        ->set('gradeLevel', 'SMP')
        ->set('packageId', $package->id)
        ->set('mentorId', $mentorProfile->id)
        ->set('studentAddress', 'Jl. Mawar No. 12')
        ->call('setCoordinates', -6.245, 106.8166667)
        ->set('scheduledAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('phoneWa', '081234567890')
        ->call('submitBooking')
        ->assertHasNoErrors();

    $invoice = Invoice::query()->where('student_id', $student->id)->first();

    expect($invoice)->not->toBeNull()
        ->and((float) $invoice->order->distance_km)->toBe($expected['distance_km'])
        ->and((float) $invoice->order->distance_fee)->toBe($expected['distance_fee'])
        ->and((float) $invoice->amount)->toBe(350000.0 + $expected['distance_fee']);

    $component->assertRedirect(route('payment.show', ['invoice' => $invoice->id]));
});

it('shows temporary hold warning when account is blocked or reaches open invoice limit', function () {
    Setting::query()->where('key', 'max_open_invoices_per_account')->update(['value' => '1']);

    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    $blockedUser->assignRole('siswa');

    Livewire::actingAs($blockedUser)
        ->test('pages::booking.create')
        ->assertSee('Akun Ditahan Sementara');

    $limitedUser = User::factory()->create();
    $limitedUser->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Privat Limit',
        'slug' => 'privat-limit',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '100000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    $order = $limitedUser->studentOrders()->create([
        'order_code' => 'ORD-LIMIT-1',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'base_price' => '100000.00',
        'total_amount' => '100000.00',
        'total_sessions' => 1,
        'remaining_sessions' => 1,
        'status' => 'awaiting_payment',
    ]);
    $limitedUser->invoices()->create([
        'invoice_number' => 'INV-LIMIT-1',
        'order_id' => $order->id,
        'amount' => '100000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    Livewire::actingAs($limitedUser)
        ->test('pages::booking.create')
        ->assertSee('Tahan Sementara: Batas Tagihan Tercapai')
        ->assertSee('INV-LIMIT-1');
});


### FILE: tests/Feature/BookingServiceTest.php

php
<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Policies\InvoicePolicy;
use App\Policies\OrderPolicy;
use App\Policies\StudentReportPolicy;
use App\Services\BookingService;
use App\Services\DistanceService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('creates a regular booking atomically, ignores tampered prices, increments seat, creates weekly sessions, and normalizes phone_wa', function () {
    Setting::query()->where('key', 'tax_percent')->update(['value' => '10']);
    Setting::query()->where('key', 'payment_deadline_hours')->update(['value' => '3']);

    $student = User::factory()->create();
    $package = Package::query()->create([
        'name' => 'Reguler SD 4 Sesi',
        'slug' => 'reguler-sd-4',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'duration_minutes' => 90,
        'quota_per_class' => 5,
        'price' => '200000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    $branchClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Pagi SD',
        'day_schedule' => 'Sabtu 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 1,
        'status' => 'approved',
    ]);

    $service = app(BookingService::class);
    $firstSessionAt = now()->addDays(2)->startOfHour();

    $invoice = $service->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '0812-3456-7890',
        'scheduled_at' => $firstSessionAt->toDateTimeString(),
        // Attempted client tampering — must be ignored
        'base_price' => 1,
        'price' => 1,
        'distance_fee' => 0,
        'total_amount' => 1,
    ]);

    $branchClass->refresh();
    $student->refresh();

    expect($invoice->status)->toBe(InvoiceStatus::Pending)
        ->and((float) $invoice->amount)->toBe(220000.0)
        ->and((float) $invoice->order->base_price)->toBe(200000.0)
        ->and((float) $invoice->order->tax_amount)->toBe(20000.0)
        ->and((float) $invoice->order->total_amount)->toBe(220000.0)
        ->and($invoice->order->status)->toBe('awaiting_payment')
        ->and($invoice->order->total_sessions)->toBe(4)
        ->and($invoice->order->remaining_sessions)->toBe(4)
        ->and($invoice->order->sessions)->toHaveCount(4)
        ->and($invoice->order->sessions->first()->scheduled_at->toDateTimeString())->toBe($firstSessionAt->toDateTimeString())
        ->and($invoice->order->sessions->last()->scheduled_at->toDateTimeString())->toBe($firstSessionAt->copy()->addWeeks(3)->toDateTimeString())
        ->and($branchClass->seats_taken)->toBe(2)
        ->and($student->phone_wa)->toBe('6281234567890')
        ->and($invoice->payment_deadline_at->isFuture())->toBeTrue();
});

it('rejects regular booking when class capacity is full', function () {
    $student = User::factory()->create();
    $package = Package::query()->create([
        'name' => 'Reguler TK Penuh',
        'slug' => 'reguler-tk-penuh',
        'class_type' => 'reguler',
        'grade_level' => 'TK',
        'session_count' => 2,
        'price' => '150000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 5,
        'status' => 'approved',
    ]);
    $branchClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Penuh',
        'day_schedule' => 'Minggu 10:00',
        'seat_capacity' => 2,
        'seats_taken' => 2,
        'status' => 'approved',
    ]);

    expect(fn () => app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '+6281234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
    ]))->toThrow(ValidationException::class);
});

it('calculates private booking distance from selected mentor coordinates and falls back to central branch', function () {
    Setting::query()->where('key', 'distance_correction_factor')->update(['value' => '1.3']);
    Setting::query()->where('key', 'distance_rate_per_km')->update(['value' => '3000']);
    Setting::query()->where('key', 'distance_free_radius_km')->update(['value' => '1']);

    $student = User::factory()->create();
    $mentorUser = User::factory()->create();
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 15,
        'status' => 'approved',
    ]);
    $package = Package::query()->create([
        'name' => 'Privat SMP 4 Sesi',
        'slug' => 'privat-smp-4',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => '400000.00',
        'is_active' => true,
    ]);

    $expected = app(DistanceService::class)->calculate(-6.2000000, 106.8166667, -6.2450000, 106.8166667);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'phone_wa' => '6281234567890',
        'scheduled_at' => now()->addDays(2)->toDateTimeString(),
        'student_address' => 'Jl. Melati No. 12',
        'student_lat' => -6.245,
        'student_lng' => 106.8166667,
        'distance_km' => 0,
        'distance_fee' => 0,
    ]);

    expect((float) $invoice->order->distance_km)->toBe($expected['distance_km'])
        ->and($invoice->order->billable_km)->toBe($expected['billable_km'])
        ->and((float) $invoice->order->distance_fee)->toBe($expected['distance_fee'])
        ->and((float) $invoice->amount)->toBe(400000.0 + $expected['distance_fee'])
        ->and($invoice->order->mentor_id)->toBe($mentorProfile->id);

    // Without mentor or central branch, must fail cleanly without dummy coordinates
    expect(fn () => app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'phone_wa' => '6281234567890',
        'scheduled_at' => now()->addDays(3)->toDateTimeString(),
        'student_address' => 'Jl. Anggrek No. 5',
        'student_lat' => -6.245,
        'student_lng' => 106.8166667,
    ]))->toThrow(ValidationException::class);

    // With approved central branch, succeeds using central branch coordinates
    $central = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $fallbackInvoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'phone_wa' => '6281234567890',
        'scheduled_at' => now()->addDays(3)->toDateTimeString(),
        'student_address' => 'Jl. Anggrek No. 5',
        'student_lat' => -6.245,
        'student_lng' => 106.8166667,
    ]);

    expect($fallbackInvoice->order->branch_id)->toBe($central->id)
        ->and($fallbackInvoice->order->mentor_id)->toBeNull()
        ->and((float) $fallbackInvoice->order->distance_km)->toBe($expected['distance_km']);
});

it('blocks booking for blocked accounts and when open invoice limit is reached', function () {
    Setting::query()->where('key', 'max_open_invoices_per_account')->update(['value' => '2']);

    $package = Package::query()->create([
        'name' => 'Privat SD',
        'slug' => 'privat-sd',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '100000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    expect(fn () => app(BookingService::class)->createBooking($blockedUser, [
        'package_id' => $package->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ]))->toThrow(ValidationException::class);

    $student = User::factory()->create();
    $payload = [
        'package_id' => $package->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ];

    $first = app(BookingService::class)->createBooking($student, $payload);
    $second = app(BookingService::class)->createBooking($student, $payload);
    $second->update(['status' => InvoiceStatus::WaitingVerification]);

    expect($first->status)->toBe(InvoiceStatus::Pending)
        ->and(fn () => app(BookingService::class)->createBooking($student, $payload))
        ->toThrow(ValidationException::class);
});

it('validates affiliate codes and rejects self-referrals or unapproved codes', function () {
    $package = Package::query()->create([
        'name' => 'Privat Afiliasi',
        'slug' => 'privat-afiliasi',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '100000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $student = User::factory()->create();
    $ownAffiliate = Affiliate::query()->create([
        'user_id' => $student->id,
        'referral_code' => 'OWN123',
        'bank_name' => 'BCA',
        'bank_account_number' => '111111',
        'bank_account_name' => 'Student',
        'status' => 'approved',
    ]);

    $otherUser = User::factory()->create();
    $validAffiliate = Affiliate::query()->create([
        'user_id' => $otherUser->id,
        'referral_code' => 'OK123',
        'bank_name' => 'BCA',
        'bank_account_number' => '222222',
        'bank_account_name' => 'Other',
        'status' => 'approved',
    ]);

    $pendingUser = User::factory()->create();
    Affiliate::query()->create([
        'user_id' => $pendingUser->id,
        'referral_code' => 'PEND123',
        'bank_name' => 'BCA',
        'bank_account_number' => '333333',
        'bank_account_name' => 'Pending',
        'status' => 'pending',
    ]);

    $basePayload = [
        'package_id' => $package->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ];

    expect(fn () => app(BookingService::class)->createBooking($student, [...$basePayload, 'affiliate_code' => $ownAffiliate->referral_code]))
        ->toThrow(ValidationException::class)
        ->and(fn () => app(BookingService::class)->createBooking($student, [...$basePayload, 'affiliate_code' => 'PEND123']))
        ->toThrow(ValidationException::class);

    $invoice = app(BookingService::class)->createBooking($student, [...$basePayload, 'affiliate_code' => $validAffiliate->referral_code]);

    expect($invoice->order->affiliate_id)->toBe($validAffiliate->id);
});

it('rejects invalid Indonesian WhatsApp numbers', function () {
    expect(fn () => BookingService::normalizeIndonesianPhone('021-123456'))->toThrow(ValidationException::class)
        ->and(fn () => BookingService::normalizeIndonesianPhone('abc'))->toThrow(ValidationException::class)
        ->and(BookingService::normalizeIndonesianPhone('+62 812-3456-7890'))->toBe('6281234567890');
});

it('enforces InvoicePolicy and OrderPolicy private address visibility rules', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'status' => 'approved',
    ]);

    $package = Package::query()->create([
        'name' => 'Privat Policy',
        'slug' => 'privat-policy',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 1,
        'price' => '250000.00',
        'is_active' => true,
    ]);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Jl. Rahasia No. 9',
        'student_lat' => -6.22,
        'student_lng' => 106.82,
    ]);

    /** @var Order $order */
    $order = $invoice->order;
    $invoicePolicy = new InvoicePolicy;
    $orderPolicy = new OrderPolicy;

    expect($invoicePolicy->view($student, $invoice))->toBeTrue()
        ->and($invoicePolicy->view($staff, $invoice))->toBeTrue()
        ->and($invoicePolicy->view($otherStudent, $invoice))->toBeFalse()
        ->and($invoicePolicy->view($contentStaff, $invoice))->toBeFalse()
        ->and($orderPolicy->viewPrivateAddress($student, $order))->toBeTrue()
        ->and($orderPolicy->viewPrivateAddress($staff, $order))->toBeTrue()
        ->and($orderPolicy->viewPrivateAddress($mentorUser, $order))->toBeFalse();

    $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now()]);
    $order->unsetRelation('latestInvoice');

    expect($orderPolicy->viewPrivateAddress($mentorUser, $order))->toBeTrue()
        ->and($orderPolicy->viewPrivateAddress($otherStudent, $order))->toBeFalse();
});

it('rejects private booking when student location exceeds mentor service radius', function () {
    Setting::query()->where('key', 'distance_correction_factor')->update(['value' => '1.3']);

    $student = User::factory()->create();
    $mentorUser = User::factory()->create();
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 5,
        'status' => 'approved',
    ]);
    $package = Package::query()->create([
        'name' => 'Privat Radius Terbatas',
        'slug' => 'privat-radius-terbatas',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => '350000.00',
        'is_active' => true,
    ]);

    $expected = app(DistanceService::class)->calculate(-6.2000000, 106.8166667, -6.3000000, 106.8166667);

    expect($expected['distance_km'])->toBeGreaterThan(5.0)
        ->and(fn () => app(BookingService::class)->createBooking($student, [
            'package_id' => $package->id,
            'mentor_id' => $mentorProfile->id,
            'phone_wa' => '081234567890',
            'scheduled_at' => now()->addDays(2)->toDateTimeString(),
            'student_address' => 'Jl. Luar Radius No. 1',
            'student_lat' => -6.3000000,
            'student_lng' => 106.8166667,
        ]))->toThrow(ValidationException::class, 'di luar radius layanan mentor')
        ->and(Order::query()->count())->toBe(0);
});

it('matches approved affiliate codes case-insensitively with surrounding whitespace', function () {
    $package = Package::query()->create([
        'name' => 'Privat Referral Kapital',
        'slug' => 'privat-referral-kapital',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '120000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $student = User::factory()->create();
    $affiliateUser = User::factory()->create();
    $affiliate = Affiliate::query()->create([
        'user_id' => $affiliateUser->id,
        'referral_code' => 'KODE99',
        'bank_name' => 'BCA',
        'bank_account_number' => '444444',
        'bank_account_name' => 'Afiliator Kapital',
        'status' => 'approved',
    ]);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'affiliate_code' => '  kode99  ',
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat Siswa',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ]);

    expect($invoice->order->affiliate_id)->toBe($affiliate->id);
});

it('enforces StudentReportPolicy create rules for approved mentors and owner', function () {
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentorWithoutProfile = User::factory()->create();
    $mentorWithoutProfile->assignRole('mentor');

    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'status' => 'pending',
    ]);

    $policy = new StudentReportPolicy;

    expect($policy->create($owner))->toBeTrue()
        ->and($policy->create($blockedOwner))->toBeFalse()
        ->and($policy->create($student))->toBeFalse()
        ->and($policy->create($mentorWithoutProfile))->toBeFalse()
        ->and($policy->create($mentorUser))->toBeFalse();

    $mentorProfile->update(['status' => 'approved']);
    $mentorUser->unsetRelation('mentorProfile');

    expect($policy->create($mentorUser))->toBeTrue();

    $mentorUser->update(['blocked_at' => now()]);

    expect($policy->create($mentorUser))->toBeFalse();
});


### FILE: tests/Feature/PublicSiteTest.php

php
<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\FaqTestimonial;
use App\Models\Package;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use App\Support\SafeHtmlRenderer;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('renders home page with active packages, published CMS items, and active announcements only', function () {
    $author = User::factory()->create();

    Package::query()->create([
        'name' => 'Paket SD Unggulan',
        'slug' => 'paket-sd-unggulan',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 8,
        'duration_minutes' => 90,
        'price' => '450000.00',
        'description' => 'Fokus literasi dan numerasi.',
        'is_active' => true,
    ]);

    Package::query()->create([
        'name' => 'Paket Arsip Nonaktif',
        'slug' => 'paket-arsip-nonaktif',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'duration_minutes' => 90,
        'price' => '600000.00',
        'is_active' => false,
    ]);

    Announcement::query()->create([
        'message' => 'Promo pendaftaran semester baru aktif.',
        'style' => 'promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'is_active' => true,
    ]);

    Announcement::query()->create([
        'message' => 'Pengumuman sudah kedaluwarsa.',
        'style' => 'warning',
        'ends_at' => now()->subMinute(),
        'is_active' => true,
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips',
        'title' => 'Cara Belajar Efektif',
        'slug' => 'cara-belajar-efektif',
        'excerpt' => 'Ringkasan praktis belajar harian.',
        'body' => 'Isi artikel tayang.',
        'status' => 'published',
        'published_at' => now()->subHour(),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips',
        'title' => 'Artikel Masih Draf',
        'slug' => 'artikel-masih-draf',
        'body' => 'Jangan tampil.',
        'status' => 'draft',
    ]);

    FaqTestimonial::query()->create([
        'type' => 'testimonial',
        'title_or_author' => 'Budi Santoso',
        'role_label' => 'Orang Tua Siswa',
        'content' => 'Mentor sangat sabar dan disiplin.',
        'rating' => 5,
        'sort_order' => 1,
        'is_published' => true,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Apakah ada rapor digital?',
        'content' => 'Ya, dilengkapi QR verifikasi.',
        'sort_order' => 1,
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'tentang-kami',
        'title' => 'Tentang Kami',
        'content' => 'Profil Aqila Persada.',
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'halaman-internal',
        'title' => 'Halaman Internal',
        'content' => 'Rahasia.',
        'is_published' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Paket SD Unggulan')
        ->assertSee('Rp 450.000')
        ->assertDontSee('Paket Arsip Nonaktif')
        ->assertSee('Promo pendaftaran semester baru aktif.')
        ->assertDontSee('Pengumuman sudah kedaluwarsa.')
        ->assertSee('Cara Belajar Efektif')
        ->assertDontSee('Artikel Masih Draf')
        ->assertSee('Budi Santoso')
        ->assertSee('Apakah ada rapor digital?')
        ->assertSee('Tentang Kami')
        ->assertDontSee('Halaman Internal');
});

it('filters blog index by category and protects unpublished or future blog posts with 404', function () {
    $author = User::factory()->create();

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips Belajar',
        'title' => 'Strategi Fokus Ujian',
        'slug' => 'strategi-fokus-ujian',
        'excerpt' => 'Ringkasan strategi ujian.',
        'body' => '<p>Paragraf aman.</p><script>alert(1)</script><p><a href="javascript:alert(2)" onclick="evil()">Klik</a> dan <a href="https://example.com">Tautan Sah</a></p>',
        'seo_description' => 'Deskripsi SEO artikel ujian.',
        'status' => 'published',
        'published_at' => now()->subMinutes(15),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Berita',
        'title' => 'Kabar Cabang Baru',
        'slug' => 'kabar-cabang-baru',
        'body' => 'Berita singkat.',
        'status' => 'published',
        'published_at' => now()->subMinutes(5),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Berita',
        'title' => 'Artikel Masa Depan',
        'slug' => 'artikel-masa-depan',
        'body' => 'Belum tayang.',
        'status' => 'published',
        'published_at' => now()->addDay(),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Berita',
        'title' => 'Draf Rahasia',
        'slug' => 'draf-rahasia',
        'body' => 'Rahasia.',
        'status' => 'draft',
    ]);

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSee('Strategi Fokus Ujian')
        ->assertSee('Kabar Cabang Baru')
        ->assertDontSee('Artikel Masa Depan')
        ->assertDontSee('Draf Rahasia');

    $this->get(route('blog.index', ['category' => 'Tips Belajar']))
        ->assertOk()
        ->assertSee('Strategi Fokus Ujian')
        ->assertDontSee('Kabar Cabang Baru');

    $this->get(route('blog.show', 'strategi-fokus-ujian'))
        ->assertOk()
        ->assertSee('Strategi Fokus Ujian')
        ->assertSee('Paragraf aman.')
        ->assertSee('Tautan Sah')
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('<p>Paragraf aman.</p><p><a>Klik</a> dan <a href="https://example.com" rel="noopener noreferrer">Tautan Sah</a></p>', false)
        ->assertSee('name="description" content="Deskripsi SEO artikel ujian."', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('alert(1)', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('onclick=', false);

    $this->get(route('blog.show', 'draf-rahasia'))->assertNotFound();
    $this->get(route('blog.show', 'artikel-masa-depan'))->assertNotFound();
    $this->get(route('blog.show', 'tidak-ada'))->assertNotFound();
});

it('displays only approved branches and approved classes with accurate seat counts', function () {
    $package = Package::query()->create([
        'name' => 'Reguler SD 8 Sesi',
        'slug' => 'reguler-sd-8-sesi',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 8,
        'duration_minutes' => 90,
        'price' => '400000.00',
        'is_active' => true,
    ]);

    $approvedBranch = Branch::query()->create([
        'name' => 'Cabang Cakung Utama',
        'is_central' => true,
        'address' => 'Jl. Raya Cakung No. 12',
        'lat' => '-6.1800000',
        'lng' => '106.9500000',
        'capacity' => 24,
        'status' => 'approved',
        'purple_verified_at' => now(),
    ]);

    BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Matematika A',
        'day_schedule' => 'Senin & Kamis, 16:00',
        'seat_capacity' => 10,
        'seats_taken' => 7,
        'status' => 'approved',
    ]);

    BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Belum Disetujui',
        'day_schedule' => 'Sabtu, 09:00',
        'seat_capacity' => 8,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);

    Branch::query()->create([
        'name' => 'Cabang Masih Survei',
        'is_central' => false,
        'address' => 'Jl. Pending No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.9000000',
        'capacity' => 12,
        'status' => 'survey',
    ]);

    $this->get(route('branches.index'))
        ->assertOk()
        ->assertSee('Cabang Cakung Utama')
        ->assertSee('Cabang Pusat')
        ->assertSee('Terverifikasi Ungu')
        ->assertSee('Kelas Matematika A')
        ->assertSee('Sisa 3 kursi')
        ->assertDontSee('Kelas Belum Disetujui')
        ->assertDontSee('Cabang Masih Survei');
});

it('renders FAQ and static pages while blocking unpublished pages and sanitizing HTML', function () {
    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Berapa biaya jarak kelas privat?',
        'content' => 'Dihitung otomatis di halaman pemesanan.',
        'sort_order' => 1,
        'is_published' => true,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'FAQ Disembunyikan',
        'content' => 'Tidak boleh muncul.',
        'sort_order' => 2,
        'is_published' => false,
    ]);

    SitePage::query()->create([
        'slug' => 'kebijakan-privasi',
        'title' => 'Kebijakan Privasi',
        'content' => '<h2>Privasi Data</h2><p>Kami menjaga data Anda.</p><script>bad()</script>',
        'meta_json' => ['description' => 'Kebijakan privasi resmi.'],
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'draf-halaman',
        'title' => 'Draf Halaman',
        'content' => 'Rahasia.',
        'is_published' => false,
    ]);

    $this->get(route('faq.index'))
        ->assertOk()
        ->assertSee('Berapa biaya jarak kelas privat?')
        ->assertDontSee('FAQ Disembunyikan');

    $this->get(route('page.show', 'kebijakan-privasi'))
        ->assertOk()
        ->assertSee('Kebijakan Privasi')
        ->assertSee('Privasi Data')
        ->assertSee('<h2>Privasi Data</h2><p>Kami menjaga data Anda.</p>', false)
        ->assertSee('name="description" content="Kebijakan privasi resmi."', false)
        ->assertDontSee('<script>bad()</script>', false)
        ->assertDontSee('bad()', false);

    $this->get(route('page.show', 'draf-halaman'))->assertNotFound();

    $plain = SafeHtmlRenderer::render("Baris 1\n<b>raw</b>");
    expect($plain)->toContain('<b>raw</b>')
        ->and($plain)->not->toContain('<script>');

    $unsafe = SafeHtmlRenderer::render('<p>Halo</p><iframe src="https://evil.test"></iframe><a href="data:text/html,hi">Bad</a><a href="//evil.test/x">Proto</a><a href="/blog">Internal</a><a href="mailto:info@example.com">Mail</a>');
    expect($unsafe)->toContain('<p>Halo</p>')
        ->and($unsafe)->not->toContain('<iframe')
        ->and($unsafe)->not->toContain('data:')
        ->and($unsafe)->not->toContain('//evil.test')
        ->and($unsafe)->toContain('href="/blog"')
        ->and($unsafe)->toContain('href="mailto:info@example.com"');
});


### FILE: resources/js/app.js

js
import { animate, scroll } from 'motion';

let revealObserver = null;
let staggerObserver = null;
let counterObserver = null;
let stackDeckCleanup = null;
let pushBackCleanups = [];
let rollCurrencyObserver = null;
const activeRollControls = new Map();
const activeCounterFrames = new Set();
const idNumberFormat = new Intl.NumberFormat('id-ID');

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function cleanupAqilaEffects() {
    if (revealObserver !== null) {
        revealObserver.disconnect();
        revealObserver = null;
    }

    if (staggerObserver !== null) {
        staggerObserver.disconnect();
        staggerObserver = null;
    }

    if (counterObserver !== null) {
        counterObserver.disconnect();
        counterObserver = null;
    }

    activeCounterFrames.forEach((frameId) => cancelAnimationFrame(frameId));
    activeCounterFrames.clear();

    if (stackDeckCleanup !== null) {
        stackDeckCleanup();
        stackDeckCleanup = null;
    }

    pushBackCleanups.forEach((cancel) => cancel());
    pushBackCleanups = [];

    if (rollCurrencyObserver !== null) {
        rollCurrencyObserver.disconnect();
        rollCurrencyObserver = null;
    }

    activeRollControls.forEach((ctrl) => {
        if (typeof ctrl?.stop === 'function') {
            ctrl.stop();
        } else if (typeof ctrl?.cancel === 'function') {
            ctrl.cancel();
        }
    });
    activeRollControls.clear();
}

function initReveal() {
    const elements = Array.from(document.querySelectorAll('[data-reveal]'));
    if (elements.length === 0) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-revealed'));
        return;
    }

    const pending = [];
    const revealThreshold = window.innerHeight * 0.94;

    elements.forEach((element) => {
        if (element.classList.contains('is-revealed')) {
            return;
        }

        if (element.getBoundingClientRect().top <= revealThreshold) {
            element.classList.add('is-revealed');
            return;
        }

        pending.push(element);
    });

    if (pending.length === 0) {
        return;
    }

    revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.08,
            rootMargin: '0px 0px -32px 0px',
        },
    );

    pending.forEach((element) => revealObserver.observe(element));
}

function initStagger() {
    const groups = Array.from(document.querySelectorAll('[data-stagger]'));
    if (groups.length === 0) {
        return;
    }

    groups.forEach((group) => {
        Array.from(group.children).forEach((child, index) => {
            child.style.setProperty('--stagger-i', String(Math.min(index, 8)));
        });
    });

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        groups.forEach((group) => group.classList.add('is-revealed'));
        return;
    }

    const pending = [];
    const revealThreshold = window.innerHeight * 0.94;

    groups.forEach((group) => {
        if (group.classList.contains('is-revealed')) {
            return;
        }

        if (group.getBoundingClientRect().top <= revealThreshold) {
            group.classList.add('is-revealed');
            return;
        }

        pending.push(group);
    });

    if (pending.length === 0) {
        return;
    }

    staggerObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.06,
            rootMargin: '0px 0px -24px 0px',
        },
    );

    pending.forEach((group) => staggerObserver.observe(group));
}

function animateCounter(element) {
    if (element.dataset.counterDone === '1') {
        return;
    }

    const rawTarget = Number(element.dataset.counter);
    if (!Number.isFinite(rawTarget)) {
        return;
    }

    const prefix = element.dataset.counterPrefix ?? '';
    const suffix = element.dataset.counterSuffix ?? '';
    const target = Math.max(0, Math.round(rawTarget));

    if (prefersReducedMotion() || target === 0) {
        element.textContent = `${prefix}${idNumberFormat.format(target)}${suffix}`;
        element.dataset.counterDone = '1';
        return;
    }

    const duration = 680;
    const startedAt = performance.now();
    element.dataset.counterDone = '1';

    const tick = (now) => {
        const elapsed = Math.min((now - startedAt) / duration, 1);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        const current = Math.round(target * eased);
        element.textContent = `${prefix}${idNumberFormat.format(current)}${suffix}`;

        if (elapsed < 1) {
            const frameId = requestAnimationFrame(tick);
            activeCounterFrames.add(frameId);
        }
    };

    const frameId = requestAnimationFrame(tick);
    activeCounterFrames.add(frameId);
}

function initCounters() {
    const counters = Array.from(document.querySelectorAll('[data-counter]'));
    if (counters.length === 0) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        counters.forEach(animateCounter);
        return;
    }

    counterObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                animateCounter(entry.target);
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.4 },
    );

    counters.forEach((counter) => {
        if (counter.dataset.counterDone !== '1') {
            counterObserver.observe(counter);
        }
    });
}

function initSpotlight() {
    const cards = Array.from(document.querySelectorAll('[data-spotlight]'));
    if (cards.length === 0) {
        return;
    }

    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    cards.forEach((card) => {
        if (card.dataset.spotlightBound === '1') {
            return;
        }

        card.dataset.spotlightBound = '1';
        card.addEventListener(
            'pointermove',
            (event) => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
                card.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
            },
            { passive: true },
        );
    });
}

function initPushBack() {
    const heroes = Array.from(document.querySelectorAll('[data-pushback]'));
    if (heroes.length === 0 || prefersReducedMotion()) {
        return;
    }

    heroes.forEach((hero) => {
        const surface = hero.querySelector('[data-pushback-surface]') ?? hero;
        const scrim = hero.querySelector('[data-pushback-scrim]');

        const surfaceAnim = animate(
            surface,
            {
                transform: ['scale(1) translateY(0px)', 'scale(0.96) translateY(28px)'],
            },
            { ease: 'linear' },
        );

        const cancelSurface = scroll(surfaceAnim, {
            target: hero,
            offset: ['start start', 'end start'],
        });

        pushBackCleanups.push(() => {
            cancelSurface();
            surfaceAnim.cancel();
        });

        if (scrim !== null) {
            const scrimAnim = animate(
                scrim,
                { opacity: [0, 0.34] },
                { ease: 'linear' },
            );

            const cancelScrim = scroll(scrimAnim, {
                target: hero,
                offset: ['start start', 'end start'],
            });

            pushBackCleanups.push(() => {
                cancelScrim();
                scrimAnim.cancel();
            });
        }
    });
}

function initStackDeck() {
    const decks = Array.from(document.querySelectorAll('.aqila-stack-deck'));
    if (decks.length === 0 || prefersReducedMotion()) {
        return;
    }

    const mobileQuery = window.matchMedia('(max-width: 767px)');
    let frameId = null;

    const resetDeck = () => {
        decks.forEach((deck) => {
            Array.from(deck.querySelectorAll('.aqila-stack-card')).forEach((card) => {
                card.style.removeProperty('transform');
                card.style.removeProperty('opacity');
            });
        });
    };

    const update = () => {
        frameId = null;
        if (!mobileQuery.matches) {
            resetDeck();
            return;
        }

        decks.forEach((deck) => {
            const cards = Array.from(deck.querySelectorAll('.aqila-stack-card'));
            for (let i = 0; i < cards.length; i += 1) {
                const card = cards[i];
                const nextCard = cards[i + 1];
                if (!nextCard) {
                    card.style.removeProperty('transform');
                    card.style.removeProperty('opacity');
                    continue;
                }

                const stickyTop = parseFloat(window.getComputedStyle(card).top) || 88;
                const cardHeight = Math.max(card.offsetHeight, 1);
                const nextTop = nextCard.getBoundingClientRect().top;
                const overlap = Math.min(Math.max((stickyTop + cardHeight - nextTop) / (cardHeight * 0.9), 0), 1);

                if (overlap <= 0.005) {
                    card.style.removeProperty('transform');
                    card.style.removeProperty('opacity');
                    continue;
                }

                const scale = 1 - overlap * 0.045;
                const opacity = 1 - overlap * 0.14;
                card.style.transform = `scale(${scale.toFixed(4)})`;
                card.style.opacity = opacity.toFixed(3);
            }
        });
    };

    const scheduleUpdate = () => {
        if (frameId === null) {
            frameId = requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
    update();

    stackDeckCleanup = () => {
        window.removeEventListener('scroll', scheduleUpdate);
        window.removeEventListener('resize', scheduleUpdate);
        if (frameId !== null) {
            cancelAnimationFrame(frameId);
            frameId = null;
        }
        resetDeck();
    };
}

function formatRupiah(amount) {
    return `Rp ${idNumberFormat.format(Math.round(amount))}`;
}

function initRollCurrency() {
    const elements = Array.from(document.querySelectorAll('[data-roll-currency]'));
    if (elements.length === 0 || !('MutationObserver' in window)) {
        return;
    }

    const getTargetEl = (el) => el.querySelector('span') ?? el;

    elements.forEach((el) => {
        const nextVal = Number(el.dataset.rollCurrency);
        if (!Number.isFinite(nextVal)) {
            return;
        }
        el.dataset.rollCurrent = String(Math.round(nextVal));
        getTargetEl(el).textContent = formatRupiah(nextVal);
    });

    rollCurrencyObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type !== 'attributes' || mutation.attributeName !== 'data-roll-currency') {
                return;
            }

            const el = mutation.target;
            const targetVal = Number(el.dataset.rollCurrency);
            if (!Number.isFinite(targetVal)) {
                return;
            }

            const target = Math.round(targetVal);
            const prevRaw = Number(el.dataset.rollCurrent);
            const startVal = Number.isFinite(prevRaw) ? prevRaw : target;

            if (startVal === target) {
                return;
            }

            const prevCtrl = activeRollControls.get(el);
            if (prevCtrl) {
                if (typeof prevCtrl.stop === 'function') {
                    prevCtrl.stop();
                } else if (typeof prevCtrl.cancel === 'function') {
                    prevCtrl.cancel();
                }
                activeRollControls.delete(el);
            }

            const displayEl = getTargetEl(el);

            if (prefersReducedMotion()) {
                el.dataset.rollCurrent = String(target);
                displayEl.textContent = formatRupiah(target);
                return;
            }

            const controls = animate(startVal, target, {
                duration: 0.42,
                ease: [0.22, 1, 0.36, 1],
                onUpdate: (latest) => {
                    const rounded = Math.round(latest);
                    el.dataset.rollCurrent = String(rounded);
                    displayEl.textContent = formatRupiah(rounded);
                },
                onComplete: () => {
                    el.dataset.rollCurrent = String(target);
                    displayEl.textContent = formatRupiah(target);
                    activeRollControls.delete(el);
                },
            });

            activeRollControls.set(el, controls);
        });
    });

    elements.forEach((el) => {
        rollCurrencyObserver.observe(el, {
            attributes: true,
            attributeFilter: ['data-roll-currency'],
        });
    });
}

function initAqilaEffects() {
    cleanupAqilaEffects();
    document.documentElement.classList.add('aqila-js');
    initReveal();
    initStagger();
    initCounters();
    initSpotlight();
    initPushBack();
    initRollCurrency();
    initStackDeck();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAqilaEffects, { once: true });
} else {
    initAqilaEffects();
}

document.addEventListener('livewire:navigating', cleanupAqilaEffects);
document.addEventListener('livewire:navigated', initAqilaEffects);


### FILE: resources/js/booking-map.js

js
import 'maplibre-gl/dist/maplibre-gl.css';
import { FullscreenControl, LngLatBounds, Map, Marker, NavigationControl, Popup, ScaleControl, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const STREET_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

const SATELLITE_STYLE = {
    version: 8,
    glyphs: 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf',
    sources: {
        'esri-imagery': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, Vantor, Earthstar Geographics, and the GIS User Community',
        },
        openmaptiles: {
            type: 'vector',
            url: 'https://tiles.openfreemap.org/planet',
            attribution: 'OpenFreeMap © OpenMapTiles, data from OpenStreetMap',
        },
    },
    layers: [
        {
            id: 'esri-imagery-layer',
            type: 'raster',
            source: 'esri-imagery',
        },
        {
            id: 'sat-road-labels',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'transportation_name',
            minzoom: 13,
            filter: ['has', 'name'],
            layout: {
                'symbol-placement': 'line',
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 13, 10, 17, 13],
                'text-max-angle': 30,
            },
            paint: {
                'text-color': '#ffffff',
                'text-halo-color': 'rgba(15, 23, 42, 0.9)',
                'text-halo-width': 1.5,
            },
        },
        {
            id: 'sat-place-labels',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'place',
            minzoom: 9,
            filter: ['has', 'name'],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Bold'],
                'text-size': [
                    'match',
                    ['get', 'class'],
                    ['city', 'town'], 14,
                    ['suburb', 'village'], 12.5,
                    11.5,
                ],
                'text-max-width': 9,
            },
            paint: {
                'text-color': '#f8fafc',
                'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                'text-halo-width': 1.8,
            },
        },
        {
            id: 'sat-poi-dots-major',
            type: 'circle',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 14,
            filter: ['all', ['has', 'name'], ['<=', ['coalesce', ['get', 'rank'], 99], 10]],
            paint: {
                'circle-radius': 4,
                'circle-color': [
                    'match',
                    ['get', 'class'],
                    ['school', 'college', 'library'], '#a855f7',
                    'hospital', '#ef4444',
                    ['park', 'cemetery'], '#22c55e',
                    ['shop', 'grocery', 'fast_food', 'cafe', 'bar'], '#f97316',
                    ['bus', 'railway', 'lodging', 'fuel'], '#38bdf8',
                    '#facc15',
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 1.5,
            },
        },
        {
            id: 'sat-poi-labels-major',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 14,
            filter: ['all', ['has', 'name'], ['<=', ['coalesce', ['get', 'rank'], 99], 10]],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 14, 10.5, 17, 12],
                'text-offset': [0, 0.65],
                'text-anchor': 'top',
                'text-max-width': 10,
            },
            paint: {
                'text-color': '#fef08a',
                'text-halo-color': 'rgba(15, 23, 42, 0.95)',
                'text-halo-width': 1.6,
            },
        },
        {
            id: 'sat-poi-dots-detail',
            type: 'circle',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 16,
            filter: ['all', ['has', 'name'], ['>', ['coalesce', ['get', 'rank'], 99], 10]],
            paint: {
                'circle-radius': 3.5,
                'circle-color': [
                    'match',
                    ['get', 'class'],
                    ['school', 'college', 'library'], '#a855f7',
                    'hospital', '#ef4444',
                    ['park', 'cemetery'], '#22c55e',
                    ['shop', 'grocery', 'fast_food', 'cafe', 'bar'], '#f97316',
                    ['bus', 'railway', 'lodging', 'fuel'], '#38bdf8',
                    '#facc15',
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 1.2,
            },
        },
        {
            id: 'sat-poi-labels-detail',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 16,
            filter: ['all', ['has', 'name'], ['>', ['coalesce', ['get', 'rank'], 99], 10]],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': 11,
                'text-offset': [0, 0.6],
                'text-anchor': 'top',
                'text-max-width': 10,
            },
            paint: {
                'text-color': '#f1f5f9',
                'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                'text-halo-width': 1.5,
            },
        },
        {
            id: 'sat-housenumber',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'housenumber',
            minzoom: 17,
            filter: ['has', 'housenumber'],
            layout: {
                'text-field': ['get', 'housenumber'],
                'text-font': ['Noto Sans Regular'],
                'text-size': 9.5,
            },
            paint: {
                'text-color': 'rgba(255, 255, 255, 0.85)',
                'text-halo-color': 'rgba(15, 23, 42, 0.85)',
                'text-halo-width': 1.2,
            },
        },
    ],
};

window.bookingDistanceMap = (config = {}) => ({
    map: null,
    mapLoaded: false,
    mapStyle: config.defaultStyle === 'street' ? 'street' : 'satellite',
    originMarker: null,
    studentMarker: null,
    userLocationMarker: null,
    originLat: config.originLat ?? null,
    originLng: config.originLng ?? null,
    originLabel: config.originLabel ?? 'Titik asal',
    originMapsUrl: config.originMapsUrl ?? null,
    distanceBadgeMarker: null,
    isDraggingPin: false,
    _styleReady: false,
    _overlayTopEl: null,
    _overlayBottomEl: null,
    _hudTextEl: null,
    _hudBadgeEl: null,
    _hudCopyBtn: null,
    _fitBtn: null,
    _homeBtn: null,
    _copyTimer: null,
    _hasInitialFitted: false,
    studentLat: config.studentLat ?? null,
    studentLng: config.studentLng ?? null,
    mapError: false,
    hasOrigin: false,
    locating: false,
    locationError: '',
    locationStatus: '',
    _onOriginUpdated: null,
    _onCoordinatesUpdated: null,
    _resizeObserver: null,
    _destroyed: false,

    init() {
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        this._onOriginUpdated = (event) => {
            this.updateOrigin(event.detail ?? {});
        };

        this._onCoordinatesUpdated = (event) => {
            const detail = event.detail ?? {};
            this.updateStudentPin(detail.lat ?? null, detail.lng ?? null, true);
        };

        window.addEventListener('booking-origin-updated', this._onOriginUpdated);
        window.addEventListener('booking-coordinates-updated', this._onCoordinatesUpdated);

        this.$nextTick(() => this.mountMap());
    },

    isValidCoord(lat, lng) {
        if (
            lat === null ||
            lat === undefined ||
            lng === null ||
            lng === undefined ||
            typeof lat === 'boolean' ||
            typeof lng === 'boolean' ||
            String(lat).trim() === '' ||
            String(lng).trim() === ''
        ) {
            return false;
        }

        const numLat = Number(lat);
        const numLng = Number(lng);

        return (
            Number.isFinite(numLat) &&
            Number.isFinite(numLng) &&
            numLat >= -90 &&
            numLat <= 90 &&
            numLng >= -180 &&
            numLng <= 180
        );
    },

    getActiveStyle() {
        return this.mapStyle === 'satellite' ? SATELLITE_STYLE : STREET_STYLE;
    },

    setMapStyle(mode) {
        if (!['satellite', 'street'].includes(mode) || mode === this.mapStyle) {
            return;
        }

        this.mapStyle = mode;
        this.mapError = false;

        if (this.map) {
            this._styleReady = false;
            this.map.setStyle(this.getActiveStyle());
        }
    },

    mountMap() {
        this.ensureMarkerLayerStyles();
        const container = this.$refs.mapContainer;

        if (!container || !this.hasOrigin) {
            return;
        }

        if (this.map) {
            this.map.resize();

            return;
        }

        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);
        const initialCenter = hasStudent
            ? [Number(this.studentLng), Number(this.studentLat)]
            : [Number(this.originLng), Number(this.originLat)];

        try {
            this.mapLoaded = false;
            this.map = new Map({
                container,
                style: this.getActiveStyle(),
                center: initialCenter,
                zoom: hasStudent ? 16 : 15,
                maxZoom: 19,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');
            this.map.addControl(new FullscreenControl({ container }), 'top-right');
            this.map.addControl(new ScaleControl({ maxWidth: 110, unit: 'metric' }), 'bottom-right');
            this.mountMapOverlay(container);

            if (typeof ResizeObserver !== 'undefined') {
                this._resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this._resizeObserver.observe(container);
            }

            this.map.on('style.load', () => {
                this._styleReady = true;
                this.renderRouteLine();
            });

            this.map.on('load', () => {
                this.mapLoaded = true;
                this._styleReady = true;
                this.mapError = false;
                this.renderOriginMarker();

                if (this.isValidCoord(this.studentLat, this.studentLng)) {
                    this.updateStudentPin(Number(this.studentLat), Number(this.studentLng), false);

                    if (!this._hasInitialFitted) {
                        const dist = this.computeStraightDistanceMeters(
                            this.originLat,
                            this.originLng,
                            this.studentLat,
                            this.studentLng,
                        );
                        if (dist > 400) {
                            this.fitAllPoints(false);
                        }
                        this._hasInitialFitted = true;
                    }
                }

                this.renderRouteLine();
                this.updateCoordHud();
            });

            this.map.on('error', (event) => {
                const isSingleTileError = this.mapLoaded && Boolean(event?.tile || event?.sourceId);

                if (isSingleTileError) {
                    console.warn('Map tile error:', event);

                    return;
                }

                this.mapError = true;
            });

            this.map.on('click', (event) => {
                if (event.originalEvent?.target?.closest?.('.maplibregl-marker') || event.originalEvent?.target?.closest?.('.maplibregl-popup') || event.originalEvent?.target?.closest?.('.aqila-map-overlay')) {
                    return;
                }

                const lat = Number(event.lngLat.lat.toFixed(7));
                const lng = Number(event.lngLat.lng.toFixed(7));

                this.locationError = '';
                this.locationStatus = 'Pin rumah ditempatkan. Geser pin oranye jika perlu penyesuaian.';
                this.updateStudentPin(lat, lng, false);
                this.$wire.setCoordinates(lat, lng);
            });
        } catch {
            this.mapError = true;
        }
    },

    useCurrentLocation() {
        this.locationError = '';
        this.locationStatus = '';

        if (!navigator.geolocation) {
            this.locationError = 'Browser ini tidak mendukung deteksi lokasi GPS. Klik peta atau isi koordinat manual.';

            return;
        }

        if (!window.isSecureContext) {
            this.locationError = 'Deteksi lokasi butuh HTTPS atau localhost. Buka lewat HTTPS/localhost atau klik peta manual.';

            return;
        }

        this.locating = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                if (this._destroyed) {
                    return;
                }

                this.locating = false;

                const lat = Number(position.coords.latitude.toFixed(7));
                const lng = Number(position.coords.longitude.toFixed(7));

                if (!this.isValidCoord(lat, lng)) {
                    this.locationError = 'Koordinat dari perangkat tidak valid. Silakan klik peta manual.';

                    return;
                }

                const accuracy = Number.isFinite(position.coords.accuracy)
                    ? Math.round(position.coords.accuracy)
                    : null;

                this.renderUserLocationMarker(lat, lng);
                this.updateStudentPin(lat, lng, true, 16);
                this.$wire.setCoordinates(lat, lng);

                this.locationStatus = accuracy !== null
                    ? `Lokasi terdeteksi (±${accuracy} m). Geser pin oranye jika titik rumah perlu disesuaikan.`
                    : 'Lokasi terdeteksi. Geser pin oranye jika titik rumah perlu disesuaikan.';
            },
            (error) => {
                if (this._destroyed) {
                    return;
                }

                this.locating = false;

                if (error.code === error.PERMISSION_DENIED) {
                    this.locationError = 'Izin lokasi ditolak di browser. Aktifkan izin lokasi lalu coba lagi.';
                } else if (error.code === error.TIMEOUT) {
                    this.locationError = 'Waktu pencarian lokasi habis. Pastikan GPS aktif lalu coba lagi.';
                } else {
                    this.locationError = 'Lokasi saat ini belum bisa dideteksi. Klik peta atau isi koordinat manual.';
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 30000,
            },
        );
    },

    isSafeHttpUrl(url) {
        if (typeof url !== 'string' || url.trim() === '') {
            return false;
        }

        try {
            const parsed = new URL(url, window.location.origin);

            return parsed.protocol === 'https:' || parsed.protocol === 'http:';
        } catch {
            return false;
        }
    },

    buildGoogleMapsUrl(lat, lng, mode = 'search') {
        const coords = `${Number(lat).toFixed(7)},${Number(lng).toFixed(7)}`;
        const encoded = encodeURIComponent(coords);

        if (mode === 'dir') {
            return `https://www.google.com/maps/dir/?api=1&destination=${encoded}&travelmode=two-wheeler`;
        }

        if (mode === 'dir-from-origin' && this.isValidCoord(this.originLat, this.originLng)) {
            const originEncoded = encodeURIComponent(
                `${Number(this.originLat).toFixed(7)},${Number(this.originLng).toFixed(7)}`,
            );

            return `https://www.google.com/maps/dir/?api=1&origin=${originEncoded}&destination=${encoded}&travelmode=two-wheeler`;
        }

        return `https://www.google.com/maps/search/?api=1&query=${encoded}`;
    },

    buildMarkerPopupContent(title, lat, lng, options = {}) {
        const wrap = document.createElement('div');
        wrap.style.fontSize = '12px';
        wrap.style.lineHeight = '1.5';
        wrap.style.minWidth = '155px';

        const label = document.createElement('div');
        label.style.fontWeight = '700';
        label.style.color = '#0f172a';
        label.style.marginBottom = '2px';
        label.textContent = title;

        const coordText = document.createElement('div');
        coordText.style.fontSize = '11px';
        coordText.style.color = '#64748b';
        coordText.style.marginBottom = '6px';
        coordText.textContent = `${Number(lat).toFixed(7)}, ${Number(lng).toFixed(7)}`;

        const links = document.createElement('div');
        links.style.display = 'flex';
        links.style.flexWrap = 'wrap';
        links.style.gap = '10px';

        const primaryUrl = this.isSafeHttpUrl(options.customUrl)
            ? options.customUrl
            : this.buildGoogleMapsUrl(lat, lng, 'search');

        const openLink = document.createElement('a');
        openLink.href = primaryUrl;
        openLink.target = '_blank';
        openLink.rel = 'noopener noreferrer';
        openLink.style.color = '#6d28d9';
        openLink.style.fontWeight = '700';
        openLink.style.textDecoration = 'none';
        openLink.textContent = 'Buka Maps ↗';

        const routeMode = options.routeFromOrigin ? 'dir-from-origin' : 'dir';
        const routeLink = document.createElement('a');
        routeLink.href = this.buildGoogleMapsUrl(lat, lng, routeMode);
        routeLink.target = '_blank';
        routeLink.rel = 'noopener noreferrer';
        routeLink.style.color = '#334155';
        routeLink.style.fontWeight = '600';
        routeLink.style.textDecoration = 'none';
        routeLink.textContent = options.routeFromOrigin ? 'Rute dari asal ↗' : 'Rute ↗';

        links.append(openLink, routeLink);
        wrap.append(label, coordText, links);

        return wrap;
    },

    ensureMarkerLayerStyles() {
        if (document.getElementById('aqila-map-popup-zfix')) {
            return;
        }

        const style = document.createElement('style');
        style.id = 'aqila-map-popup-zfix';
        style.textContent = '.maplibregl-popup { z-index: 50 !important; } .maplibregl-marker:hover { z-index: 40 !important; } .aqila-pin-dragging svg { transform: translateY(-4px) scale(1.07); transition: transform 120ms ease; } .aqila-map-btn:hover:not(:disabled) { background-color: #f8fafc !important; } .aqila-map-btn:disabled { opacity: 0.45; cursor: not-allowed !important; }';
        document.head.appendChild(style);
    },

    parsePinLabel(rawLabel) {
        const text = String(rawLabel || 'Titik asal').trim();
        const colonIdx = text.indexOf(':');

        if (colonIdx > 0 && colonIdx < text.length - 1) {
            return {
                subtitle: text.slice(0, colonIdx).trim(),
                title: text.slice(colonIdx + 1).trim(),
            };
        }

        return {
            subtitle: 'Titik asal',
            title: text,
        };
    },

    createLabeledPinElement({
        color = '#0f172a',
        badgeBg = '#0f172a',
        badgeText = '#ffffff',
        badgeAccent = '#c4b5fd',
        title = '',
        subtitle = '',
        placement = 'top',
        zIndex = '20',
        draggable = false,
    } = {}) {
        const wrapper = document.createElement('div');
        wrapper.style.width = '28px';
        wrapper.style.height = '36px';
        wrapper.style.cursor = draggable ? 'grab' : 'pointer';
        wrapper.style.userSelect = 'none';
        wrapper.style.zIndex = zIndex;
        wrapper.title = subtitle ? `${subtitle}: ${title}` : title;

        const svgNS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNS, 'svg');
        svg.setAttribute('width', '28');
        svg.setAttribute('height', '36');
        svg.setAttribute('viewBox', '0 0 28 36');
        svg.style.display = 'block';
        svg.style.filter = 'drop-shadow(0 2px 5px rgba(15, 23, 42, 0.55))';

        const pinPath = document.createElementNS(svgNS, 'path');
        pinPath.setAttribute('d', 'M14 1.5C7.1 1.5 1.5 7.1 1.5 14c0 9.1 12.5 20.5 12.5 20.5S26.5 23.1 26.5 14C26.5 7.1 20.9 1.5 14 1.5z');
        pinPath.setAttribute('fill', color);
        pinPath.setAttribute('stroke', '#ffffff');
        pinPath.setAttribute('stroke-width', '2.2');
        pinPath.setAttribute('stroke-linejoin', 'round');

        const innerDot = document.createElementNS(svgNS, 'circle');
        innerDot.setAttribute('cx', '14');
        innerDot.setAttribute('cy', '14');
        innerDot.setAttribute('r', '5.2');
        innerDot.setAttribute('fill', '#ffffff');

        svg.append(pinPath, innerDot);

        const badge = document.createElement('div');
        badge.setAttribute('data-pin-badge', '1');
        badge.style.position = 'absolute';
        badge.style.backgroundColor = badgeBg;
        badge.style.color = badgeText;
        badge.style.border = '2px solid #ffffff';
        badge.style.borderRadius = '8px';
        badge.style.padding = subtitle ? '3px 8px' : '2px 7px';
        badge.style.boxShadow = '0 3px 10px rgba(15, 23, 42, 0.4)';
        badge.style.whiteSpace = 'nowrap';
        badge.style.maxWidth = '210px';
        badge.style.overflow = 'hidden';
        badge.style.textOverflow = 'ellipsis';
        badge.style.lineHeight = '1.2';

        if (placement === 'right') {
            badge.style.left = 'calc(100% + 5px)';
            badge.style.top = '38%';
            badge.style.transform = 'translateY(-50%)';
        } else {
            badge.style.bottom = 'calc(100% + 4px)';
            badge.style.left = '50%';
            badge.style.transform = 'translateX(-50%)';
            badge.style.textAlign = 'center';
        }

        const subEl = document.createElement('div');
        subEl.setAttribute('data-pin-subtitle', '1');
        subEl.style.fontSize = '9px';
        subEl.style.fontWeight = '700';
        subEl.style.letterSpacing = '0.04em';
        subEl.style.textTransform = 'uppercase';
        subEl.style.color = badgeAccent;
        subEl.style.display = subtitle ? 'block' : 'none';
        subEl.textContent = subtitle;

        const titleEl = document.createElement('div');
        titleEl.setAttribute('data-pin-title', '1');
        titleEl.style.fontSize = '11px';
        titleEl.style.fontWeight = '700';
        titleEl.style.overflow = 'hidden';
        titleEl.style.textOverflow = 'ellipsis';
        titleEl.textContent = title;

        badge.append(subEl, titleEl);
        wrapper.append(badge, svg);

        return wrapper;
    },

    updateLabeledPinText(marker, title, subtitle = '') {
        const el = marker?.getElement?.();

        if (!el) {
            return;
        }

        el.title = subtitle ? `${subtitle}: ${title}` : title;

        const subEl = el.querySelector('[data-pin-subtitle]');
        const titleEl = el.querySelector('[data-pin-title]');

        if (subEl) {
            subEl.textContent = subtitle;
            subEl.style.display = subtitle ? 'block' : 'none';
        }

        if (titleEl) {
            titleEl.textContent = title;
        }
    },

    findCoordinateInput(axis) {
        const targets = axis === 'lat'
            ? ['studentLat', 'student_lat', 'latitude']
            : ['studentLng', 'student_lng', 'longitude'];
        const inputs = Array.from(document.querySelectorAll('input'));

        const byWire = inputs.find((input) =>
            Array.from(input.attributes).some(
                (attr) => attr.name.startsWith('wire:model') && targets.includes(attr.value.trim()),
            ),
        );

        if (byWire) {
            return byWire;
        }

        const token = axis === 'lat' ? /lat/i : /(lng|lon)/i;

        return inputs.find((input) =>
            (input.type === 'number' || input.type === 'text') &&
            (token.test(input.id || '') || token.test(input.name || '')),
        ) || null;
    },

    syncLiveCoordinateInputs(lat, lng) {
        if (!this.isValidCoord(lat, lng)) {
            return;
        }

        const latStr = Number(lat).toFixed(7);
        const lngStr = Number(lng).toFixed(7);
        const latInput = this.findCoordinateInput('lat');
        const lngInput = this.findCoordinateInput('lng');

        if (latInput && document.activeElement !== latInput) {
            latInput.value = latStr;
        }

        if (lngInput && document.activeElement !== lngInput) {
            lngInput.value = lngStr;
        }
    },

    syncLiveGoogleMapsLinks(lat, lng) {
        if (!this.isValidCoord(lat, lng)) {
            return;
        }

        const studentUrl = this.buildGoogleMapsUrl(lat, lng, 'search');
        const routeUrl = this.isValidCoord(this.originLat, this.originLng)
            ? this.buildGoogleMapsUrl(lat, lng, 'dir-from-origin')
            : null;

        document.querySelectorAll('a[href^="https://www.google.com/maps/"]').forEach((link) => {
            if (link.closest('.maplibregl-popup')) {
                return;
            }

            const text = (link.textContent || '').toLowerCase();

            if (link.href.includes('/maps/search/') && text.includes('rumah')) {
                link.href = studentUrl;
            } else if (routeUrl && link.href.includes('/maps/dir/') && text.includes('rute motor')) {
                link.href = routeUrl;
            }
        });
    },

    computeStraightDistanceMeters(lat1, lng1, lat2, lng2) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const earthRadius = 6371000;
        const dLat = toRad(Number(lat2) - Number(lat1));
        const dLng = toRad(Number(lng2) - Number(lng1));
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(Number(lat1))) *
                Math.cos(toRad(Number(lat2))) *
                Math.sin(dLng / 2) *
                Math.sin(dLng / 2);
        const clamped = Math.min(1, Math.max(0, a));

        return earthRadius * 2 * Math.atan2(Math.sqrt(clamped), Math.sqrt(1 - clamped));
    },

    formatDistanceLabel(meters) {
        if (meters < 1000) {
            return `${Math.round(meters)} m lurus`;
        }

        return `${(meters / 1000).toFixed(2).replace('.', ',')} km lurus`;
    },

    clearRouteLine() {
        if (this.distanceBadgeMarker) {
            this.distanceBadgeMarker.remove();
            this.distanceBadgeMarker = null;
        }

        try {
            const source = this.map?.getSource?.('aqila-route-source');
            if (source) {
                source.setData({ type: 'FeatureCollection', features: [] });
            }
        } catch {
            // Abaikan jika style peta belum siap
        }
    },

    renderRouteLine() {
        if (!this.map || !this._styleReady) {
            return;
        }

        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (!hasOrigin || !hasStudent) {
            this.clearRouteLine();

            return;
        }

        const oLat = Number(this.originLat);
        const oLng = Number(this.originLng);
        const sLat = Number(this.studentLat);
        const sLng = Number(this.studentLng);

        const lineData = {
            type: 'Feature',
            geometry: {
                type: 'LineString',
                coordinates: [
                    [oLng, oLat],
                    [sLng, sLat],
                ],
            },
        };

        try {
            const existingSource = this.map.getSource('aqila-route-source');

            if (existingSource) {
                existingSource.setData(lineData);
            } else {
                this.map.addSource('aqila-route-source', {
                    type: 'geojson',
                    data: lineData,
                });

                this.map.addLayer({
                    id: 'aqila-route-line-casing',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': '#ffffff',
                        'line-width': 6,
                        'line-opacity': 0.88,
                    },
                });

                this.map.addLayer({
                    id: 'aqila-route-line',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': '#6d28d9',
                        'line-width': 3.5,
                        'line-dasharray': [2, 1.5],
                    },
                });
            }
        } catch {
            return;
        }

        const distanceMeters = this.computeStraightDistanceMeters(oLat, oLng, sLat, sLng);

        if (distanceMeters < 30) {
            if (this.distanceBadgeMarker) {
                this.distanceBadgeMarker.remove();
                this.distanceBadgeMarker = null;
            }

            return;
        }

        const midLngLat = [(oLng + sLng) / 2, (oLat + sLat) / 2];
        const distanceText = this.formatDistanceLabel(distanceMeters);

        if (!this.distanceBadgeMarker) {
            const badge = document.createElement('div');
            badge.style.pointerEvents = 'none';
            badge.style.backgroundColor = '#5b21b6';
            badge.style.color = '#ffffff';
            badge.style.fontSize = '10px';
            badge.style.fontWeight = '700';
            badge.style.lineHeight = '1.2';
            badge.style.padding = '3px 8px';
            badge.style.borderRadius = '9999px';
            badge.style.border = '2px solid #ffffff';
            badge.style.boxShadow = '0 2px 8px rgba(15, 23, 42, 0.4)';
            badge.style.whiteSpace = 'nowrap';
            badge.style.zIndex = '15';
            badge.textContent = distanceText;

            this.distanceBadgeMarker = new Marker({ element: badge, anchor: 'center' })
                .setLngLat(midLngLat)
                .addTo(this.map);
        } else {
            this.distanceBadgeMarker.setLngLat(midLngLat);
            this.distanceBadgeMarker.getElement().textContent = distanceText;
        }
    },

    mountMapOverlay(container) {
        if (this._overlayTopEl) {
            return;
        }

        const topWrap = document.createElement('div');
        topWrap.className = 'aqila-map-overlay';
        topWrap.style.position = 'absolute';
        topWrap.style.top = '10px';
        topWrap.style.left = '10px';
        topWrap.style.zIndex = '25';
        topWrap.style.pointerEvents = 'none';
        topWrap.style.maxWidth = 'calc(100% - 64px)';

        const hud = document.createElement('div');
        hud.style.display = 'inline-flex';
        hud.style.flexWrap = 'wrap';
        hud.style.alignItems = 'center';
        hud.style.gap = '6px';
        hud.style.pointerEvents = 'auto';
        hud.style.backgroundColor = 'rgba(15, 23, 42, 0.88)';
        hud.style.color = '#f8fafc';
        hud.style.border = '1px solid rgba(255, 255, 255, 0.22)';
        hud.style.borderRadius = '10px';
        hud.style.padding = '5px 9px';
        hud.style.boxShadow = '0 4px 12px rgba(15, 23, 42, 0.35)';
        hud.style.backdropFilter = 'blur(6px)';
        hud.style.fontSize = '11px';
        hud.style.lineHeight = '1.2';

        const statusBadge = document.createElement('span');
        statusBadge.style.padding = '2px 6px';
        statusBadge.style.borderRadius = '6px';
        statusBadge.style.fontSize = '9.5px';
        statusBadge.style.fontWeight = '700';
        statusBadge.style.textTransform = 'uppercase';
        statusBadge.style.letterSpacing = '0.04em';
        statusBadge.style.backgroundColor = '#6d28d9';
        statusBadge.style.color = '#ffffff';
        statusBadge.textContent = 'Rumah';

        const hudText = document.createElement('span');
        hudText.style.fontFamily = 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace';
        hudText.style.fontVariantNumeric = 'tabular-nums';
        hudText.style.fontWeight = '600';
        hudText.textContent = 'Klik peta untuk taruh pin';

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.textContent = 'Salin';
        copyBtn.style.backgroundColor = 'rgba(255, 255, 255, 0.16)';
        copyBtn.style.color = '#ffffff';
        copyBtn.style.border = 'none';
        copyBtn.style.borderRadius = '6px';
        copyBtn.style.padding = '2px 7px';
        copyBtn.style.fontSize = '10px';
        copyBtn.style.fontWeight = '700';
        copyBtn.style.cursor = 'pointer';
        copyBtn.style.display = 'none';
        copyBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            this.copyStudentCoords();
        });

        hud.append(statusBadge, hudText, copyBtn);
        topWrap.appendChild(hud);

        const bottomWrap = document.createElement('div');
        bottomWrap.className = 'aqila-map-overlay';
        bottomWrap.style.position = 'absolute';
        bottomWrap.style.bottom = '10px';
        bottomWrap.style.left = '10px';
        bottomWrap.style.zIndex = '25';
        bottomWrap.style.display = 'flex';
        bottomWrap.style.flexWrap = 'wrap';
        bottomWrap.style.gap = '6px';
        bottomWrap.style.pointerEvents = 'none';

        const makeActionBtn = (label, onClick) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'aqila-map-btn';
            btn.textContent = label;
            btn.style.pointerEvents = 'auto';
            btn.style.backgroundColor = '#ffffff';
            btn.style.color = '#0f172a';
            btn.style.border = '1px solid #cbd5e1';
            btn.style.borderRadius = '8px';
            btn.style.padding = '5px 9px';
            btn.style.fontSize = '11px';
            btn.style.fontWeight = '700';
            btn.style.lineHeight = '1.15';
            btn.style.cursor = 'pointer';
            btn.style.boxShadow = '0 2px 6px rgba(15, 23, 42, 0.22)';
            btn.addEventListener('click', (event) => {
                event.stopPropagation();
                onClick();
            });

            return btn;
        };

        const fitBtn = makeActionBtn('Pas-kan', () => this.fitAllPoints(true));
        const originBtn = makeActionBtn('Pusat', () => this.focusOrigin());
        const homeBtn = makeActionBtn('Rumah', () => this.focusStudent());

        bottomWrap.append(fitBtn, originBtn, homeBtn);
        container.append(topWrap, bottomWrap);

        this._overlayTopEl = topWrap;
        this._overlayBottomEl = bottomWrap;
        this._hudBadgeEl = statusBadge;
        this._hudTextEl = hudText;
        this._hudCopyBtn = copyBtn;
        this._fitBtn = fitBtn;
        this._homeBtn = homeBtn;

        this.updateCoordHud();
    },

    updateCoordHud() {
        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (this._hudTextEl && this._hudBadgeEl && this._hudCopyBtn) {
            if (hasStudent) {
                this._hudTextEl.textContent = `${Number(this.studentLat).toFixed(7)}, ${Number(this.studentLng).toFixed(7)}`;
                this._hudCopyBtn.style.display = 'inline-block';

                if (this.isDraggingPin) {
                    this._hudBadgeEl.textContent = 'Menggeser';
                    this._hudBadgeEl.style.backgroundColor = '#d97706';
                } else {
                    this._hudBadgeEl.textContent = 'Rumah';
                    this._hudBadgeEl.style.backgroundColor = '#6d28d9';
                }
            } else {
                this._hudBadgeEl.textContent = 'Siap';
                this._hudBadgeEl.style.backgroundColor = '#334155';
                this._hudTextEl.textContent = 'Klik peta untuk taruh pin';
                this._hudCopyBtn.style.display = 'none';
            }
        }

        if (this._fitBtn) {
            this._fitBtn.disabled = !(hasOrigin && hasStudent);
        }

        if (this._homeBtn) {
            this._homeBtn.disabled = !hasStudent;
        }
    },

    copyStudentCoords() {
        if (!this.isValidCoord(this.studentLat, this.studentLng) || !this._hudCopyBtn) {
            return;
        }

        const text = `${Number(this.studentLat).toFixed(7)}, ${Number(this.studentLng).toFixed(7)}`;
        const showDone = (label) => {
            this._hudCopyBtn.textContent = label;
            clearTimeout(this._copyTimer);
            this._copyTimer = setTimeout(() => {
                if (this._hudCopyBtn) {
                    this._hudCopyBtn.textContent = 'Salin';
                }
            }, 1500);
        };

        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(() => showDone('Tersalin')).catch(() => showDone('Gagal'));
        } else {
            showDone('Salin manual');
        }
    },

    focusOrigin() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            return;
        }

        this.map.flyTo({
            center: [Number(this.originLng), Number(this.originLat)],
            zoom: 17,
            duration: 500,
        });
    },

    focusStudent() {
        if (!this.map || !this.isValidCoord(this.studentLat, this.studentLng)) {
            return;
        }

        this.map.flyTo({
            center: [Number(this.studentLng), Number(this.studentLat)],
            zoom: 17,
            duration: 500,
        });
    },

    fitAllPoints(animate = true) {
        if (!this.map) {
            return;
        }

        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (hasOrigin && hasStudent) {
            const bounds = new LngLatBounds()
                .extend([Number(this.originLng), Number(this.originLat)])
                .extend([Number(this.studentLng), Number(this.studentLat)]);

            this.map.fitBounds(bounds, {
                padding: { top: 96, right: 90, bottom: 72, left: 60 },
                maxZoom: 17,
                duration: animate ? 550 : 0,
            });
        } else if (hasStudent) {
            this.focusStudent();
        } else if (hasOrigin) {
            this.focusOrigin();
        }
    },

    renderUserLocationMarker(lat, lng) {
        if (!this.map || !this.isValidCoord(lat, lng)) {
            return;
        }

        const lngLat = [Number(lng), Number(lat)];

        if (!this.userLocationMarker) {
            const el = document.createElement('div');
            el.title = 'Lokasi Anda saat ini';
            el.style.width = '18px';
            el.style.height = '18px';
            el.style.borderRadius = '9999px';
            el.style.backgroundColor = '#2563eb';
            el.style.border = '3px solid #ffffff';
            el.style.boxShadow = '0 0 0 6px rgba(37, 99, 235, 0.25), 0 2px 6px rgba(15, 23, 42, 0.35)';
            el.style.cursor = 'pointer';
            el.style.zIndex = '10';

            const gpsBadge = document.createElement('div');
            gpsBadge.textContent = 'Lokasi Anda';
            gpsBadge.style.position = 'absolute';
            gpsBadge.style.top = 'calc(100% + 7px)';
            gpsBadge.style.left = '50%';
            gpsBadge.style.transform = 'translateX(-50%)';
            gpsBadge.style.backgroundColor = '#1d4ed8';
            gpsBadge.style.color = '#ffffff';
            gpsBadge.style.fontSize = '10px';
            gpsBadge.style.fontWeight = '700';
            gpsBadge.style.lineHeight = '1.15';
            gpsBadge.style.padding = '2px 6px';
            gpsBadge.style.borderRadius = '6px';
            gpsBadge.style.border = '1.5px solid #ffffff';
            gpsBadge.style.whiteSpace = 'nowrap';
            gpsBadge.style.boxShadow = '0 2px 6px rgba(15, 23, 42, 0.38)';
            el.appendChild(gpsBadge);

            this.userLocationMarker = new Marker({ element: el, anchor: 'center' })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -14], top: [0, 38], left: [14, 0], right: [-14, 0] },
                }).setDOMContent(
                    this.buildMarkerPopupContent('Lokasi Anda saat ini', lat, lng),
                ))
                .addTo(this.map);
        } else {
            this.userLocationMarker.setLngLat(lngLat);
            this.userLocationMarker.getPopup()?.setDOMContent(
                this.buildMarkerPopupContent('Lokasi Anda saat ini', lat, lng),
            );
        }
    },

    clearOriginMarker() {
        if (this.originMarker) {
            this.originMarker.remove();
            this.originMarker = null;
        }
    },

    renderOriginMarker() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            this.clearOriginMarker();

            return;
        }

        const lngLat = [Number(this.originLng), Number(this.originLat)];
        const label = this.originLabel || 'Titik asal';
        const parsedLabel = this.parsePinLabel(label);
        const popupContent = this.buildMarkerPopupContent(
            label,
            this.originLat,
            this.originLng,
            { customUrl: this.originMapsUrl },
        );

        if (!this.originMarker) {
            const originEl = this.createLabeledPinElement({
                color: '#0f172a',
                badgeBg: '#0f172a',
                badgeAccent: '#c4b5fd',
                title: parsedLabel.title,
                subtitle: parsedLabel.subtitle,
                placement: 'top',
                zIndex: '20',
            });

            this.originMarker = new Marker({ element: originEl, anchor: 'bottom' })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -78], top: [0, 8], left: [20, -24], right: [-20, -24] },
                }).setDOMContent(popupContent))
                .addTo(this.map);
        } else {
            this.originMarker.setLngLat(lngLat);
            this.updateLabeledPinText(this.originMarker, parsedLabel.title, parsedLabel.subtitle);
            this.originMarker.getPopup()?.setDOMContent(popupContent);
        }
    },

    updateOrigin(detail = {}) {
        this.originLat = detail.lat ?? null;
        this.originLng = detail.lng ?? null;
        this.originLabel = detail.label ?? 'Titik asal';
        this.originMapsUrl = detail.mapsUrl ?? null;
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        if (!this.hasOrigin) {
            this.clearOriginMarker();

            return;
        }

        if (!this.map) {
            this.$nextTick(() => this.mountMap());

            return;
        }

        this.renderOriginMarker();

        if (this.studentMarker && this.isValidCoord(this.studentLat, this.studentLng)) {
            this.studentMarker.getPopup()?.setDOMContent(
                this.buildMarkerPopupContent(
                    'Titik rumah belajar (geser untuk pindah)',
                    this.studentLat,
                    this.studentLng,
                    { routeFromOrigin: true },
                ),
            );
            this.syncLiveGoogleMapsLinks(this.studentLat, this.studentLng);
        }

        this.renderRouteLine();
        this.updateCoordHud();

        if (!this.isValidCoord(this.studentLat, this.studentLng)) {
            this.map.flyTo({
                center: [Number(this.originLng), Number(this.originLat)],
                zoom: 15,
            });
        }
    },

    updateStudentPin(lat, lng, centerMap, zoomLevel = 16) {
        this.studentLat = lat;
        this.studentLng = lng;

        if (!this.map || !this.isValidCoord(lat, lng)) {
            if (this.studentMarker) {
                this.studentMarker.remove();
                this.studentMarker = null;
            }
            this.clearRouteLine();
            this.updateCoordHud();

            return;
        }

        const lngLat = [Number(lng), Number(lat)];
        const studentPopupContent = this.buildMarkerPopupContent(
            'Titik rumah belajar (geser untuk pindah)',
            lat,
            lng,
            { routeFromOrigin: true },
        );

        if (!this.studentMarker) {
            const studentEl = this.createLabeledPinElement({
                color: '#d97706',
                badgeBg: '#b45309',
                badgeText: '#ffffff',
                title: 'Titik Rumah',
                placement: 'right',
                zIndex: '30',
                draggable: true,
            });

            this.studentMarker = new Marker({
                element: studentEl,
                anchor: 'bottom',
                draggable: true,
            })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -40], top: [0, 8], left: [18, -18], right: [-18, -18] },
                }).setDOMContent(studentPopupContent))
                .addTo(this.map);

            const el = this.studentMarker.getElement();
            el.style.cursor = 'grab';
            el.title = 'Geser pin untuk menyesuaikan titik rumah';

            this.studentMarker.on('dragstart', () => {
                el.style.cursor = 'grabbing';
                el.classList.add('aqila-pin-dragging');
                this.isDraggingPin = true;
                if (this.studentMarker.getPopup()?.isOpen()) {
                    this.studentMarker.togglePopup();
                }
                this.updateCoordHud();
            });

            this.studentMarker.on('drag', () => {
                const pos = this.studentMarker.getLngLat();
                const liveLat = Number(pos.lat.toFixed(7));
                const liveLng = Number(pos.lng.toFixed(7));

                this.studentLat = liveLat;
                this.studentLng = liveLng;
                this.syncLiveCoordinateInputs(liveLat, liveLng);
                this.syncLiveGoogleMapsLinks(liveLat, liveLng);
                this.renderRouteLine();
                this.updateCoordHud();
            });

            this.studentMarker.on('dragend', () => {
                el.style.cursor = 'grab';
                el.classList.remove('aqila-pin-dragging');
                this.isDraggingPin = false;
                const pos = this.studentMarker.getLngLat();
                const nextLat = Number(pos.lat.toFixed(7));
                const nextLng = Number(pos.lng.toFixed(7));

                this.studentLat = nextLat;
                this.studentLng = nextLng;
                this.syncLiveCoordinateInputs(nextLat, nextLng);
                this.syncLiveGoogleMapsLinks(nextLat, nextLng);
                this.renderRouteLine();
                this.updateCoordHud();
                this.locationError = '';
                this.locationStatus = `Pin dipindahkan ke ${nextLat}, ${nextLng}.`;
                this.studentMarker.getPopup()?.setDOMContent(
                    this.buildMarkerPopupContent(
                        'Titik rumah belajar (geser untuk pindah)',
                        nextLat,
                        nextLng,
                        { routeFromOrigin: true },
                    ),
                );
                this.$wire.setCoordinates(nextLat, nextLng);
            });
        } else {
            this.studentMarker.setLngLat(lngLat);
            this.studentMarker.getPopup()?.setDOMContent(studentPopupContent);
        }

        this.syncLiveCoordinateInputs(lat, lng);
        this.syncLiveGoogleMapsLinks(lat, lng);
        this.renderRouteLine();
        this.updateCoordHud();

        if (centerMap) {
            this.map.flyTo({ center: lngLat, zoom: zoomLevel });
        }
    },

    destroy() {
        this._destroyed = true;

        if (this._onOriginUpdated) {
            window.removeEventListener('booking-origin-updated', this._onOriginUpdated);
            this._onOriginUpdated = null;
        }

        if (this._onCoordinatesUpdated) {
            window.removeEventListener('booking-coordinates-updated', this._onCoordinatesUpdated);
            this._onCoordinatesUpdated = null;
        }

        if (this._resizeObserver) {
            this._resizeObserver.disconnect();
            this._resizeObserver = null;
        }

        this.clearOriginMarker();

        if (this.studentMarker) {
            this.studentMarker.remove();
            this.studentMarker = null;
        }

        if (this.userLocationMarker) {
            this.userLocationMarker.remove();
            this.userLocationMarker = null;
        }

        this.clearRouteLine();
        clearTimeout(this._copyTimer);
        this._overlayTopEl?.remove();
        this._overlayBottomEl?.remove();
        this._overlayTopEl = null;
        this._overlayBottomEl = null;
        this._hudTextEl = null;
        this._hudBadgeEl = null;
        this._hudCopyBtn = null;
        this._fitBtn = null;
        this._homeBtn = null;
        this._styleReady = false;
        this._hasInitialFitted = false;

        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        this.mapLoaded = false;
    },
});


### FILE: resources/js/passkeys.js

js
import { Passkeys } from '@laravel/passkeys';

window.Passkeys = Passkeys;
window.dispatchEvent(new CustomEvent('passkeys:ready'));


### FILE: resources/js/tracking-map.js

js
import 'maplibre-gl/dist/maplibre-gl.css';
import { LngLatBounds, Map, Marker, NavigationControl, Popup, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const STREET_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

const SATELLITE_STYLE = {
    version: 8,
    sources: {
        'esri-imagery': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, Vantor, Earthstar Geographics, and the GIS User Community',
        },
        'esri-roads': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, HERE, Garmin, © OpenStreetMap contributors',
        },
        'esri-labels': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, HERE, Garmin, © OpenStreetMap contributors, and the GIS User Community',
        },
    },
    layers: [
        {
            id: 'esri-imagery-layer',
            type: 'raster',
            source: 'esri-imagery',
        },
        {
            id: 'esri-roads-layer',
            type: 'raster',
            source: 'esri-roads',
        },
        {
            id: 'esri-labels-layer',
            type: 'raster',
            source: 'esri-labels',
        },
    ],
};

window.studentTrackingMap = (config = {}) => ({
    map: null,
    mapLoaded: false,
    mapStyle: config.defaultStyle === 'street' ? 'street' : 'satellite',
    mentorMarker: null,
    studentMarker: null,
    mentorLat: config.mentorLat ?? null,
    mentorLng: config.mentorLng ?? null,
    studentLat: config.studentLat ?? null,
    studentLng: config.studentLng ?? null,
    mapError: false,
    _onPositionUpdated: null,
    _resizeObserver: null,
    _hasFitted: false,

    init() {
        this._onPositionUpdated = (event) => {
            const detail = event.detail ?? {};
            this.mentorLat = detail.mentorLat ?? null;
            this.mentorLng = detail.mentorLng ?? null;
            this.studentLat = detail.studentLat ?? null;
            this.studentLng = detail.studentLng ?? null;

            if (!this.map) {
                this.$nextTick(() => this.mountMap());

                return;
            }

            this.renderMarkers();
        };

        window.addEventListener('tracking-position-updated', this._onPositionUpdated);

        this.$nextTick(() => this.mountMap());
    },

    isValidCoord(lat, lng) {
        if (
            lat === null ||
            lat === undefined ||
            lng === null ||
            lng === undefined ||
            typeof lat === 'boolean' ||
            typeof lng === 'boolean' ||
            String(lat).trim() === '' ||
            String(lng).trim() === ''
        ) {
            return false;
        }

        const numLat = Number(lat);
        const numLng = Number(lng);

        return (
            Number.isFinite(numLat) &&
            Number.isFinite(numLng) &&
            numLat >= -90 &&
            numLat <= 90 &&
            numLng >= -180 &&
            numLng <= 180
        );
    },

    getActiveStyle() {
        return this.mapStyle === 'satellite' ? SATELLITE_STYLE : STREET_STYLE;
    },

    setMapStyle(mode) {
        if (!['satellite', 'street'].includes(mode) || mode === this.mapStyle) {
            return;
        }

        this.mapStyle = mode;
        this.mapError = false;

        if (this.map) {
            this.map.setStyle(this.getActiveStyle());
        }
    },

    mountMap() {
        const container = this.$refs.mapContainer;
        const hasMentor = this.isValidCoord(this.mentorLat, this.mentorLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (!container || (!hasMentor && !hasStudent)) {
            return;
        }

        if (this.map) {
            this.map.resize();
            this.renderMarkers();

            return;
        }

        const center = hasMentor
            ? [Number(this.mentorLng), Number(this.mentorLat)]
            : [Number(this.studentLng), Number(this.studentLat)];

        try {
            this.mapLoaded = false;
            this.map = new Map({
                container,
                style: this.getActiveStyle(),
                center,
                zoom: 15,
                maxZoom: 19,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');

            if (typeof ResizeObserver !== 'undefined') {
                this._resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this._resizeObserver.observe(container);
            }

            this.map.on('load', () => {
                this.mapLoaded = true;
                this.mapError = false;
                this.renderMarkers();
            });

            this.map.on('error', (event) => {
                const isSingleTileError = this.mapLoaded && Boolean(event?.tile || event?.sourceId);

                if (isSingleTileError) {
                    console.warn('Tracking map tile error:', event);

                    return;
                }

                this.mapError = true;
            });
        } catch {
            this.mapError = true;
        }
    },

    buildGoogleMapsUrl(lat, lng, mode = 'search', originLat = null, originLng = null) {
        const coords = `${Number(lat).toFixed(7)},${Number(lng).toFixed(7)}`;
        const encoded = encodeURIComponent(coords);

        if (mode === 'dir') {
            if (this.isValidCoord(originLat, originLng)) {
                const originEncoded = encodeURIComponent(
                    `${Number(originLat).toFixed(7)},${Number(originLng).toFixed(7)}`,
                );

                return `https://www.google.com/maps/dir/?api=1&origin=${originEncoded}&destination=${encoded}&travelmode=two-wheeler`;
            }

            return `https://www.google.com/maps/dir/?api=1&destination=${encoded}&travelmode=two-wheeler`;
        }

        return `https://www.google.com/maps/search/?api=1&query=${encoded}`;
    },

    buildMarkerPopupContent(title, lat, lng, options = {}) {
        const wrap = document.createElement('div');
        wrap.style.fontSize = '12px';
        wrap.style.lineHeight = '1.5';
        wrap.style.minWidth = '155px';

        const label = document.createElement('div');
        label.style.fontWeight = '700';
        label.style.color = '#0f172a';
        label.style.marginBottom = '2px';
        label.textContent = title;

        const coordText = document.createElement('div');
        coordText.style.fontSize = '11px';
        coordText.style.color = '#64748b';
        coordText.style.marginBottom = '6px';
        coordText.textContent = `${Number(lat).toFixed(7)}, ${Number(lng).toFixed(7)}`;

        const links = document.createElement('div');
        links.style.display = 'flex';
        links.style.flexWrap = 'wrap';
        links.style.gap = '10px';

        const openLink = document.createElement('a');
        openLink.href = this.buildGoogleMapsUrl(lat, lng, 'search');
        openLink.target = '_blank';
        openLink.rel = 'noopener noreferrer';
        openLink.style.color = '#6d28d9';
        openLink.style.fontWeight = '700';
        openLink.style.textDecoration = 'none';
        openLink.textContent = 'Buka Maps ↗';

        const routeLink = document.createElement('a');
        routeLink.href = this.buildGoogleMapsUrl(
            lat,
            lng,
            'dir',
            options.originLat ?? null,
            options.originLng ?? null,
        );
        routeLink.target = '_blank';
        routeLink.rel = 'noopener noreferrer';
        routeLink.style.color = '#334155';
        routeLink.style.fontWeight = '600';
        routeLink.style.textDecoration = 'none';
        routeLink.textContent = options.routeLabel || 'Rute ↗';

        links.append(openLink, routeLink);
        wrap.append(label, coordText, links);

        return wrap;
    },

    renderMarkers() {
        if (!this.map) {
            return;
        }

        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);
        const hasMentor = this.isValidCoord(this.mentorLat, this.mentorLng);

        if (hasStudent) {
            const studentLngLat = [Number(this.studentLng), Number(this.studentLat)];
            const studentContent = this.buildMarkerPopupContent(
                'Lokasi belajar',
                this.studentLat,
                this.studentLng,
                hasMentor
                    ? {
                        originLat: this.mentorLat,
                        originLng: this.mentorLng,
                        routeLabel: 'Rute dari mentor ↗',
                    }
                    : {},
            );

            if (!this.studentMarker) {
                this.studentMarker = new Marker({ color: '#0f172a' })
                    .setLngLat(studentLngLat)
                    .setPopup(new Popup({ offset: 25 }).setDOMContent(studentContent))
                    .addTo(this.map);
            } else {
                this.studentMarker.setLngLat(studentLngLat);
                this.studentMarker.getPopup()?.setDOMContent(studentContent);
            }
        }

        if (hasMentor) {
            const mentorLngLat = [Number(this.mentorLng), Number(this.mentorLat)];
            const mentorContent = this.buildMarkerPopupContent(
                'Posisi mentor',
                this.mentorLat,
                this.mentorLng,
            );

            if (!this.mentorMarker) {
                this.mentorMarker = new Marker({ color: '#d97706' })
                    .setLngLat(mentorLngLat)
                    .setPopup(new Popup({ offset: 25 }).setDOMContent(mentorContent))
                    .addTo(this.map);
            } else {
                this.mentorMarker.setLngLat(mentorLngLat);
                this.mentorMarker.getPopup()?.setDOMContent(mentorContent);
            }
        }

        if (hasMentor && hasStudent && !this._hasFitted) {
            const bounds = new LngLatBounds()
                .extend([Number(this.studentLng), Number(this.studentLat)])
                .extend([Number(this.mentorLng), Number(this.mentorLat)]);
            this.map.fitBounds(bounds, { padding: 60, maxZoom: 16 });
            this._hasFitted = true;
        } else if (hasMentor) {
            this.map.panTo([Number(this.mentorLng), Number(this.mentorLat)]);
        }
    },

    destroy() {
        if (this._onPositionUpdated) {
            window.removeEventListener('tracking-position-updated', this._onPositionUpdated);
            this._onPositionUpdated = null;
        }

        if (this._resizeObserver) {
            this._resizeObserver.disconnect();
            this._resizeObserver = null;
        }

        if (this.mentorMarker) {
            this.mentorMarker.remove();
            this.mentorMarker = null;
        }

        if (this.studentMarker) {
            this.studentMarker.remove();
            this.studentMarker = null;
        }

        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        this.mapLoaded = false;
        this._hasFitted = false;
    },
});


### FILE: resources/css/app.css

css
@import 'tailwindcss';
@import '../../vendor/livewire/flux/dist/flux.css';

@source '../views';
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../vendor/livewire/flux-pro/stubs/**/*.blade.php';
@source '../../vendor/livewire/flux/stubs/**/*.blade.php';

@custom-variant dark (&:where(.dark, .dark *));

@theme {
    --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji';
    --font-display: 'Bricolage Grotesque', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    --font-body: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;

    --color-aqila-purple: #a340bf;
    --color-deep-violet: #6b2380;
    --color-deep-ink: #2b1335;
    --color-soft-lavender: #f4e9f7;
    --color-persada-green: #5cbf40;
    --color-persada-green-ink: #276318;
    --color-light-mint: #e9f7e4;
    --color-ink-slate: #1e1b24;
    --color-lavender-gray: #f8f6fb;
    --color-surface-subtle: #f3eff7;
    --color-muted-border: #dfd9e7;

    --color-zinc-50: #fafafa;
    --color-zinc-100: #f5f5f5;
    --color-zinc-200: #e5e5e5;
    --color-zinc-300: #d4d4d4;
    --color-zinc-400: #a3a3a3;
    --color-zinc-500: #737373;
    --color-zinc-600: #525252;
    --color-zinc-700: #404040;
    --color-zinc-800: #262626;
    --color-zinc-900: #171717;
    --color-zinc-950: #0a0a0a;

    --color-accent: var(--color-deep-violet);
    --color-accent-content: var(--color-deep-violet);
    --color-accent-foreground: var(--color-white);
}


@layer base {
    *,
    ::after,
    ::before,
    ::backdrop,
    ::file-selector-button {
        border-color: var(--color-gray-200, currentColor);
    }

    body.aqila-public :is(h1, h2, h3) {
        font-family: var(--font-display);
    }
}

.hero-showcase-gradient {
    background:
        radial-gradient(circle at 88% 18%, rgb(163 64 191 / 0.30) 0%, transparent 46%),
        radial-gradient(circle at 12% 96%, rgb(43 19 53 / 0.65) 0%, transparent 50%),
        linear-gradient(145deg, #2b1335 0%, #4e1960 54%, #6b2380 100%);
}

/* aqila-marquee:start */
@keyframes aqila-marquee-scroll {
    from {
        transform: translateX(0);
    }

    to {
        transform: translateX(-100%);
    }
}

.aqila-marquee {
    display: flex;
    overflow: hidden;
    -webkit-mask-image: linear-gradient(to right, transparent, #000 1.5rem, #000 calc(100% - 1.5rem), transparent);
    mask-image: linear-gradient(to right, transparent, #000 1.5rem, #000 calc(100% - 1.5rem), transparent);
}

.aqila-marquee-group {
    display: flex;
    flex: 0 0 auto;
    min-width: 100%;
    align-items: center;
    justify-content: space-around;
    gap: 3rem;
    padding-inline: 1.5rem;
    white-space: nowrap;
    will-change: transform;
    animation: aqila-marquee-scroll 22s linear infinite;
}

.aqila-marquee:hover .aqila-marquee-group,
.aqila-marquee:focus-within .aqila-marquee-group {
    animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
    .aqila-marquee {
        -webkit-mask-image: none;
        mask-image: none;
    }

    .aqila-marquee-group {
        width: 100%;
        min-width: 0;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.5rem 1.5rem;
        padding-inline: 0;
        white-space: normal;
        will-change: auto;
        animation: none;
    }

    .aqila-marquee-group[aria-hidden='true'] {
        display: none;
    }
}
/* aqila-marquee:end */

/* aqila-motion:start */
@layer base {
    html {
        scroll-padding-top: 6rem;
    }

    @media (prefers-reduced-motion: no-preference) {
        html {
            scroll-behavior: smooth;
        }
    }
}

@keyframes aqila-aurora-drift {
    0% {
        transform: translate3d(-4%, -3%, 0) scale(1);
    }

    50% {
        transform: translate3d(5%, 3%, 0) scale(1.08);
    }

    100% {
        transform: translate3d(-2%, 5%, 0) scale(1.03);
    }
}

@keyframes aqila-rise {
    from {
        opacity: 0;
        translate: 0 16px;
    }

    to {
        opacity: 1;
        translate: 0 0;
    }
}

@keyframes aqila-scroll-progress {
    from {
        transform: scaleX(0);
    }

    to {
        transform: scaleX(1);
    }
}

@keyframes aqila-expand-in {
    from {
        opacity: 0.78;
        transform: scale(0.94);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.hero-aurora {
    position: relative;
    overflow: hidden;
    isolation: isolate;
}

.hero-aurora > div.relative {
    z-index: 1;
}

@media (prefers-reduced-motion: no-preference) {
    .hero-aurora::before {
        content: '';
        position: absolute;
        inset: -25%;
        z-index: 0;
        pointer-events: none;
        background:
            radial-gradient(circle at 24% 26%, rgb(163 64 191 / 0.24) 0%, transparent 48%),
            radial-gradient(circle at 72% 18%, rgb(255 255 255 / 0.10) 0%, transparent 38%);
        will-change: transform;
        animation: aqila-aurora-drift 24s ease-in-out infinite alternate;
    }

    .aqila-hero-in {
        animation: aqila-rise 540ms cubic-bezier(0.22, 1, 0.36, 1) var(--in-delay, 0ms) backwards;
    }

    html.aqila-js [data-reveal] {
        transition:
            opacity 520ms cubic-bezier(0.22, 1, 0.36, 1),
            translate 520ms cubic-bezier(0.22, 1, 0.36, 1);
        transition-delay: var(--reveal-delay, 0ms);
    }

    html.aqila-js [data-reveal]:not(.is-revealed) {
        opacity: 0;
        translate: 0 18px;
    }

    html.aqila-js [data-reveal].is-revealed {
        transition-delay: 0ms;
    }

    html.aqila-js [data-stagger]:not(.is-revealed) > * {
        opacity: 0;
        translate: 0 16px;
    }

    html.aqila-js [data-stagger].is-revealed > * {
        animation: aqila-rise 480ms cubic-bezier(0.22, 1, 0.36, 1) calc(var(--stagger-i, 0) * 40ms) backwards;
    }
}

@supports (animation-timeline: scroll()) {
    @media (prefers-reduced-motion: no-preference) {
        body.aqila-public::before {
            content: '';
            position: fixed;
            inset: 0 0 auto 0;
            z-index: 60;
            height: 3px;
            pointer-events: none;
            transform-origin: left center;
            background: linear-gradient(90deg, var(--color-aqila-purple), var(--color-persada-green));
            animation: aqila-scroll-progress linear both;
            animation-timeline: scroll(root);
        }
    }
}

@keyframes aqila-nav-out {
    to {
        opacity: 0;
        translate: 0 -8px;
    }
}

@keyframes aqila-nav-in {
    from {
        opacity: 0;
        translate: 0 10px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    ::view-transition-old(livewire-navigate) {
        animation: aqila-nav-out 150ms cubic-bezier(0.4, 0, 1, 1) both;
    }

    ::view-transition-new(livewire-navigate) {
        animation: aqila-nav-in 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    html:active-view-transition-type(navigate)::view-transition-old(livewire-navigate) {
        animation: aqila-nav-out 150ms cubic-bezier(0.4, 0, 1, 1) both;
    }

    html:active-view-transition-type(navigate)::view-transition-new(livewire-navigate) {
        animation: aqila-nav-in 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }
}

@keyframes aqila-enter-up {
    from {
        opacity: 0;
        translate: 0 14px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .aqila-enter {
        animation: aqila-enter-up 420ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
        animation-delay: calc(min(var(--enter-i, 0), 8) * 40ms);
    }
}

@media print {
    .aqila-enter {
        animation: none !important;
    }
}

@supports (animation-timeline: view()) {
    @media (prefers-reduced-motion: no-preference) {
        .aqila-expand-panel {
            transform-origin: center bottom;
            animation: aqila-expand-in linear both;
            animation-timeline: view();
            animation-range: entry 0% cover 42%;
        }
    }
}

@media (max-width: 767px) {
    .aqila-stack-deck .aqila-stack-card {
        position: sticky;
        top: calc(5.5rem + var(--stack-i, 0) * 1.15rem);
        z-index: calc(10 + var(--stack-i, 0));
        transform-origin: top center;
        box-shadow: 0 14px 28px -18px rgb(30 27 36 / 0.34);
    }
}

@layer components {
    @media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
        .aqila-card-lift {
            transition:
                translate 280ms cubic-bezier(0.34, 1.56, 0.64, 1),
                box-shadow 240ms ease,
                border-color 220ms ease;
        }

        .aqila-card-lift:hover {
            translate: 0 -4px;
        }
    }
}


.aqila-btn-sheen {
    position: relative;
    overflow: hidden;
}

@media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
    .aqila-btn-sheen::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(115deg, transparent 25%, rgb(255 255 255 / 0.35) 50%, transparent 75%);
        transform: translateX(-125%);
        transition: transform 560ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .aqila-btn-sheen:hover::after {
        transform: translateX(125%);
    }
}

@supports (interpolate-size: allow-keywords) {
    @media (prefers-reduced-motion: no-preference) {
        .aqila-faq-item {
            interpolate-size: allow-keywords;
        }

        .aqila-faq-item::details-content {
            height: 0;
            opacity: 0;
            overflow: clip;
            transition:
                height 280ms cubic-bezier(0.22, 1, 0.36, 1),
                opacity 220ms ease,
                content-visibility 280ms allow-discrete;
        }

        .aqila-faq-item[open]::details-content {
            height: auto;
            opacity: 1;
        }
    }
}

@media print {
    body.aqila-public::before {
        display: none !important;
    }

    html.aqila-js [data-reveal]:not(.is-revealed),
    html.aqila-js [data-stagger]:not(.is-revealed) > *,
    .aqila-hero-in,
    .aqila-expand-panel {
        opacity: 1 !important;
        translate: none !important;
        transform: none !important;
        animation: none !important;
    }
}

.aqila-spotlight {
    position: relative;
    overflow: hidden;
    isolation: isolate;
}

.aqila-spotlight > * {
    position: relative;
    z-index: 1;
}

@media (hover: hover) and (pointer: fine) {
    .aqila-spotlight::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: 0;
        border-radius: inherit;
        pointer-events: none;
        opacity: 0;
        background: radial-gradient(
            300px circle at var(--spot-x, 50%) var(--spot-y, 50%),
            rgb(163 64 191 / 0.09),
            transparent 72%
        );
        transition: opacity 220ms ease;
    }

    .dark .aqila-spotlight::before {
        background: radial-gradient(
            300px circle at var(--spot-x, 50%) var(--spot-y, 50%),
            rgb(201 142 224 / 0.15),
            transparent 72%
        );
    }

    .aqila-spotlight:hover::before {
        opacity: 1;
    }
}

.aqila-hero-grid {
    background-image:
        linear-gradient(to right, rgb(255 255 255 / 0.06) 1px, transparent 1px),
        linear-gradient(to bottom, rgb(255 255 255 / 0.06) 1px, transparent 1px);
    background-size: 40px 40px;
    -webkit-mask-image: radial-gradient(ellipse 80% 75% at 72% 45%, #000 30%, transparent 100%);
    mask-image: radial-gradient(ellipse 80% 75% at 72% 45%, #000 30%, transparent 100%);
}

.aqila-seamless-fade {
    background: linear-gradient(to bottom, transparent 0%, var(--color-lavender-gray) 100%);
}

.aqila-morph-btn {
    display: inline-grid;
    place-items: center;
}

.aqila-morph-btn > .aqila-morph-idle,
.aqila-morph-btn > .aqila-morph-busy {
    grid-area: 1 / 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    white-space: nowrap;
    transition:
        opacity 180ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.aqila-morph-btn > .aqila-morph-busy {
    opacity: 0;
    transform: translateY(6px) scale(0.94);
    pointer-events: none;
}

.aqila-morph-btn[data-loading] > .aqila-morph-idle,
button[data-loading] .aqila-morph-btn > .aqila-morph-idle {
    opacity: 0;
    transform: translateY(-6px) scale(0.94);
    pointer-events: none;
}

.aqila-morph-btn[data-loading] > .aqila-morph-busy,
button[data-loading] .aqila-morph-btn > .aqila-morph-busy {
    opacity: 1;
    transform: translateY(0) scale(1);
}

@media (prefers-reduced-motion: reduce) {
    .aqila-morph-btn > .aqila-morph-idle,
    .aqila-morph-btn > .aqila-morph-busy {
        transition: opacity 120ms ease;
        transform: none !important;
    }
}
/* aqila-motion:end */

[data-flux-field]:not(ui-radio, ui-checkbox) {
    @apply grid gap-2;
}

[data-flux-label] {
    @apply !mb-0 !leading-tight;
}

input:focus[data-flux-control],
textarea:focus[data-flux-control],
select:focus[data-flux-control] {
    @apply outline-hidden ring-2 ring-accent ring-offset-2 ring-offset-accent-foreground;
}

@layer base {
    :root {
        color-scheme: light;
    }
}

/* aqila-autofill:start */
input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus,
textarea:-webkit-autofill,
textarea:-webkit-autofill:hover,
textarea:-webkit-autofill:focus,
select:-webkit-autofill,
select:-webkit-autofill:hover,
select:-webkit-autofill:focus {
    -webkit-text-fill-color: #1e1b24;
    caret-color: #1e1b24;
    -webkit-box-shadow: 0 0 0 1000px #f7f4fa inset;
    box-shadow: 0 0 0 1000px #f7f4fa inset;
}

.dark input:-webkit-autofill,
.dark input:-webkit-autofill:hover,
.dark input:-webkit-autofill:focus,
.dark textarea:-webkit-autofill,
.dark textarea:-webkit-autofill:hover,
.dark textarea:-webkit-autofill:focus,
.dark select:-webkit-autofill,
.dark select:-webkit-autofill:hover,
.dark select:-webkit-autofill:focus {
    -webkit-text-fill-color: #f1edf7;
    caret-color: #f1edf7;
    -webkit-box-shadow: 0 0 0 1000px #241d2e inset;
    box-shadow: 0 0 0 1000px #241d2e inset;
}
/* aqila-autofill:end */

/* solar-icons-duotone-aqila */
:root {
    --solar-secondary-opacity: 0.36;
}

.solar-duo-brand {
    --solar-secondary-color: #5cbf40;
    --solar-secondary-opacity: 0.78;
}

.solar-duo-violet {
    --solar-secondary-color: #6b2380;
    --solar-secondary-opacity: 0.72;
}


## DB SNAPSHOT

```json
{
    "branches": [
        {
            "id": 1,
            "name": "LPK Aulia Persada",
            "is_central": 1,
            "status": "approved",
            "lat": "-6.9993472",
            "lng": "110.4774067",
            "capacity": 10,
            "address": "Taman Tlogomulyo Slt I Gg. Melati No. V, RT.04/RW.06, Pedurungan Tengah, Kec. Pedurungan, Kota Semarang, Jawa Tengah 50192",
            "google_maps_url": "https://maps.app.goo.gl/di2r9PP1bNPhnosP8",
            "photos": null,
            "schedule_note": null,
            "purple_verified_at": "2026-12-24 08:42:16"
        },
        {
            "id": 3,
            "name": "Cabang Pusat Simpang Lima",
            "is_central": 1,
            "status": "approved",
            "lat": "-6.9904000",
            "lng": "110.4229000",
            "capacity": 30,
            "address": "Jl. Pandanaran No. 42, Simpang Lima, Semarang",
            "google_maps_url": "https://www.google.com/maps/search/?api=1&query=-6.9904000,110.4229000",
            "photos": "[]",
            "schedule_note": "Buka Senin–Sabtu 08.00–20.00 WIB. Ruang ber-AC dan area tunggu orang tua.",
            "purple_verified_at": "2026-10-27 17:30:28"
        },
        {
            "id": 4,
            "name": "Cabang Mitra Banyumanik",
            "is_central": 0,
            "status": "approved",
            "lat": "-7.0531000",
            "lng": "110.4316000",
            "capacity": 16,
            "address": "Jl. Setiabudi No. 88, Banyumanik, Semarang",
            "google_maps_url": "https://www.google.com/maps/search/?api=1&query=-7.0531000,110.4316000",
            "photos": "[]",
            "schedule_note": "Kelas sore Selasa–Sabtu 15.00–19.30 WIB.",
            "purple_verified_at": "2026-12-01 17:30:28"
        },
        {
            "id": 5,
            "name": "Cabang Mitra Tembalang (Tahap Survei)",
            "is_central": 0,
            "status": "survey",
            "lat": "-7.0522000",
            "lng": "110.4408000",
            "capacity": 12,
            "address": "Jl. Prof. Soedarto No. 15, Tembalang, Semarang",
            "google_maps_url": "https://www.google.com/maps/search/?api=1&query=-7.0522000,110.4408000",
            "photos": "[]",
            "schedule_note": "Menunggu survei lapangan admin.",
            "purple_verified_at": null
        },
        {
            "id": 6,
            "name": "Cabang Mitra Ngaliyan (Pending)",
            "is_central": 0,
            "status": "pending",
            "lat": "-6.9967000",
            "lng": "110.3514000",
            "capacity": 10,
            "address": "Jl. Prof. Hamka No. 27, Ngaliyan, Semarang",
            "google_maps_url": "https://www.google.com/maps/search/?api=1&query=-6.9967000,110.3514000",
            "photos": "[]",
            "schedule_note": "Pengajuan cabang mitra baru untuk demo approval.",
            "purple_verified_at": null
        }
    ],
    "packages": [
        {
            "id": 4,
            "name": "Privat SD",
            "slug": "privat-sd",
            "class_type": "privat",
            "grade_level": "SD",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 1,
            "price": "1120000.00",
            "is_active": 1
        },
        {
            "id": 6,
            "name": "Privat SMA",
            "slug": "privat-sma",
            "class_type": "privat",
            "grade_level": "SMA",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 1,
            "price": "1440000.00",
            "is_active": 1
        },
        {
            "id": 5,
            "name": "Privat SMP",
            "slug": "privat-smp",
            "class_type": "privat",
            "grade_level": "SMP",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 1,
            "price": "1280000.00",
            "is_active": 1
        },
        {
            "id": 1,
            "name": "Privat TK",
            "slug": "metode-privat",
            "class_type": "privat",
            "grade_level": "TK",
            "session_count": 2,
            "duration_minutes": 90,
            "quota_per_class": 5,
            "price": "50000.00",
            "is_active": 1
        },
        {
            "id": 3,
            "name": "Privat TK",
            "slug": "privat-tk",
            "class_type": "privat",
            "grade_level": "TK",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 1,
            "price": "960000.00",
            "is_active": 1
        },
        {
            "id": 8,
            "name": "Reguler SD",
            "slug": "reguler-sd",
            "class_type": "reguler",
            "grade_level": "SD",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 10,
            "price": "560000.00",
            "is_active": 1
        },
        {
            "id": 10,
            "name": "Reguler SMA",
            "slug": "reguler-sma",
            "class_type": "reguler",
            "grade_level": "SMA",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 8,
            "price": "720000.00",
            "is_active": 1
        },
        {
            "id": 9,
            "name": "Reguler SMP",
            "slug": "reguler-smp",
            "class_type": "reguler",
            "grade_level": "SMP",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 8,
            "price": "640000.00",
            "is_active": 1
        },
        {
            "id": 7,
            "name": "Reguler TK",
            "slug": "reguler-tk",
            "class_type": "reguler",
            "grade_level": "TK",
            "session_count": 16,
            "duration_minutes": 90,
            "quota_per_class": 8,
            "price": "480000.00",
            "is_active": 1
        }
    ],
    "branch_classes": [
        {
            "id": 2,
            "branch_id": 3,
            "package_id": 8,
            "title": "Reguler SD Kelas 4–6 Sore",
            "day_schedule": "Senin, Rabu, Jumat 15.30–17.00",
            "status": "approved",
            "seat_capacity": 10,
            "seats_taken": 4
        },
        {
            "id": 3,
            "branch_id": 3,
            "package_id": 9,
            "title": "Reguler SMP Matematika & IPA",
            "day_schedule": "Selasa, Kamis 16.00–17.30",
            "status": "approved",
            "seat_capacity": 8,
            "seats_taken": 3
        },
        {
            "id": 4,
            "branch_id": 3,
            "package_id": 10,
            "title": "Reguler SMA Intensif UTBK",
            "day_schedule": "Rabu, Sabtu 18.00–19.30",
            "status": "approved",
            "seat_capacity": 8,
            "seats_taken": 2
        },
        {
            "id": 5,
            "branch_id": 4,
            "package_id": 7,
            "title": "Reguler TK Calistung Ceria",
            "day_schedule": "Selasa, Kamis 15.00–16.30",
            "status": "approved",
            "seat_capacity": 8,
            "seats_taken": 2
        },
        {
            "id": 6,
            "branch_id": 4,
            "package_id": 8,
            "title": "Reguler SD Fase A (Menunggu Approval)",
            "day_schedule": "Senin, Rabu 15.00–16.30",
            "status": "pending",
            "seat_capacity": 10,
            "seats_taken": 0
        },
        {
            "id": 7,
            "branch_id": 4,
            "package_id": 9,
            "title": "Reguler SMP Intensif Ujian (Penuh)",
            "day_schedule": "Jumat, Sabtu 16.00–17.30",
            "status": "closed",
            "seat_capacity": 8,
            "seats_taken": 8
        },
        {
            "id": 8,
            "branch_id": 6,
            "package_id": 8,
            "title": "Reguler SD Kelas 1–3 (Ditolak)",
            "day_schedule": "Sabtu 09.00–10.30",
            "status": "rejected",
            "seat_capacity": 10,
            "seats_taken": 0
        }
    ]
}
```

