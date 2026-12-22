Periksa struktur proyek `D:\aqila-persada` terlebih dahulu (gunakan MCP `laravel-boost` bila tersedia untuk mengecek versi paket, tabel database, dan pedoman sintaks). Jangan menimpa `app/Models/User.php`, file migrasi yang sudah ada, maupun komponen bawaan di `resources/views/pages/settings/`.

Konteks proyek yang sudah terpasang:
- Laravel 13.48 (PHP 8.3), MySQL, Livewire 4.4 (single-file components `⚡*.blade.php`), Flux UI, Tailwind, Fortify, Pest 4, Laravel Pint, `bacon/bacon-qr-code`.
- Filament v5 (`/admin`), Spatie Laravel Permission v8, Laravel Socialite.
- Tabel database dan `BimbelFoundationSeeder` sudah berjalan (6 peran: `pemilik`, `staf_jaga`, `staf_konten`, `siswa`, `mentor`, `afiliator`, serta tabel `settings`).
- Enum `PaymentMethod`, `InvoiceStatus`, dan 13 model inti sudah ada di `app/Enums/` dan `app/Models/`.

Tugas pondasi awal (tampilkan daftar file yang akan dibuat/diubah dulu sebelum menulis file):

1. Buat dokumentasi aturan proyek (jika belum ada):
   - `AGENTS.md` di root proyek (tanpa YAML frontmatter) berisi ringkasan stack, aturan bisnis, dan konvensi kode di bawah.
   - `.agents/rules/filament.md` dengan YAML frontmatter `trigger: glob` (`globs: "app/Filament/**/*.php"`) khusus aturan Filament v5.

2. Rapikan struktur folder:
   - Pastikan tersedia `app/Services/`, `app/Policies/`, `app/Console/Commands/`, dan `resources/views/pages/{booking,payment,student,mentor,affiliate,blog}`.

3. Buat `app/Services/DistanceService.php` beserta unit test Pest:
   - Hitung jarak garis lurus (Haversine) dalam km lalu kalikan faktor koreksi dari tabel `settings` key `distance_correction_factor` (default `1.3`).
   - Kembalikan nilai yang selaras dengan kolom tabel `orders` (`distance_km` desimal 2 angka dan `billable_km` bilangan bulat dibulatkan ke atas).
   - Hitung juga ongkos jarak menggunakan `distance_rate_per_km` dan `distance_free_radius_km` dari `settings`.
   - Buat tes Pest untuk verifikasi jarak, faktor koreksi, radius gratis, dan pembulatan `billable_km`.

4. Buat kerangka awal Resource Filament v5 di `app/Filament/Resources/` untuk `Package`, `Branch`, dan `Setting`:
   - Siapkan struktur pengelompokan navigasi 6 kategori di `/admin`:
     1) Operasional Harian
     2) Pengguna, Mentor & Cabang
     3) Keuangan & Laporan
     4) Konten Website
     5) Pengaturan & Cek Sebelum Buka
     6) Admin & Sistem
   - Terapkan batasan akses berbasis peran Spatie: `pemilik` akses penuh, `staf_jaga` untuk operasional & cek transfer, `staf_konten` khusus Konten Website.
   - Ikuti sintaks Filament v5: `$view` custom page wajib non-static (`protected string $view`), gunakan `->schema()` (bukan `->form()`), `TextEntry::make()->state()` (bukan `Placeholder::make()`), dan enum `Heroicon`.

5. Tambahkan route placeholder tipis di `routes/web.php`:
   - Buat halaman Livewire 4 SFC placeholder `resources/views/pages/booking/⚡create.blade.php` dengan satu root element.
   - Daftarkan dengan `Route::livewire('/pesan', 'pages::booking.create')->name('booking.create')` tanpa mengubah route auth/settings bawaan.

Aturan bisnis dan keamanan wajib (catat juga di `AGENTS.md`):
- 1 mentor maksimal 1 cabang mandiri (`branches.mentor_id` unique; `NULL` untuk cabang pusat).
- Metode bayar hanya 2: `xendit` dan `manual_transfer`. Tidak ada fitur uang kembali atau saldo simpanan di dalam sistem.
- Unggah bukti transfer manual sebelum batas bayar berakhir wajib mengisi `deadline_paused_at` dan mengubah status tagihan ke `waiting_verification`; bila kurang bayar atau ditolak, batas bayar aktif kembali.
- Alamat lengkap siswa Privat hanya boleh ditampilkan kepada mentor setelah status tagihan `paid`.
- Semua nominal uang memakai `DECIMAL(12,2)`; penguncian kursi dan pembuatan tagihan wajib berada di dalam `DB::transaction()` dengan `lockForUpdate()`.
- Route webhook Xendit nantinya wajib dikecualikan dari middleware `PreventRequestForgery`.

Batasan pengerjaan:
- Gunakan `php artisan make:... --no-interaction` untuk membuat file baru.
- Jangan jalankan `migrate:fresh` atau memasang paket Composer/NPM baru tanpa izin.
- Setelah semua perubahan selesai, jalankan `vendor/bin/pint --dirty` dan tes Pest terkait, lalu laporkan hasil beserta file yang diubah.