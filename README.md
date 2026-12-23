# Aqila Persada

Aplikasi web manajemen bimbingan belajar **Aqila Persada** yang dibangun menggunakan Laravel 13, Livewire 4, Flux, dan Filament 5.

## Stack Utama

- **PHP** `^8.3`
- **Laravel** `^13.17` (`fortify` `^1.45.0`, `socialite` `^5.33`, `tinker` `^3.0`)
- **Livewire** `^4.4.12` (`flux` `^2.13.1`, `blaze` `^1.0`)
- **Filament** `~5.0`
- **Spatie Laravel Permission** `^8.6`
- **Kualitas & Tes:** Pest `^4.7`, Larastan `^3.9`, Laravel Pint `^1.27`

## Instalasi Lokal

1. Pastikan `.env` siap dan jalankan setup awal:

   ```bash
   composer setup
   ```

2. Isi data fondasi:

   ```bash
   php artisan db:seed --class=BimbelFoundationSeeder
   ```

3. Jalankan server aplikasi, queue listener, dan Vite bersamaan:

   ```bash
   composer dev
   ```

## Konfigurasi Lingkungan (`.env.example`)

- **Umum:** `APP_NAME`, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`
- **Database & Antrean:** `DB_CONNECTION=sqlite` (default lokal), `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`
- **Email:** `MAIL_MAILER=log` (default lokal), `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- **Google OAuth:** `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- **Xendit:** `XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN`, `XENDIT_BASE_URL=https://api.xendit.co`

> Jangan menyimpan kredensial asli di repositori. Seluruh nilai rahasia hanya dikelola melalui `.env` atau secret manager produksi.

## Area & Rute Utama

- **Publik:** `/`, `/blog`, `/blog/{slug}`, `/cabang`, `/faq`, `/halaman/{slug}`, `/pesan`, `/rapor/verifikasi/{token}`
- **Autentikasi & OAuth:** `/auth/google/redirect`, `/auth/google/callback` (serta rute Fortify & pengaturan akun)
- **Area Siswa (`auth`):** `/siswa`, `/siswa/jadwal`, `/siswa/lacak`, `/siswa/tagihan`, `/siswa/materi`, `/siswa/keluhan`, `/siswa/afiliator`, `/siswa/materi/{material}/unduh`, `/siswa/rapor/{report}/qr`
- **Area Mentor (`auth`):** `/mentor`, `/mentor/profil`, `/mentor/jadwal`, `/mentor/cabang`, `/mentor/rapor`, `/mentor/pencairan`
- **Tagihan & Dokumen Privat (`auth`):** `/tagihan/{invoice}`, `/tagihan/bukti/{proof}`, `/mentor/{mentorProfile}/dokumen/{type}`, `/sesi/{classSession}/bukti-tidak-hadir`, `/pencairan/afiliator/{commission}/bukti`, `/pencairan/mentor/{payout}/bukti`, redirect `/afiliator`
- **Webhook Pembayaran:** `POST /webhooks/xendit`
- **Panel Admin Filament:** operasional, verifikasi mentor/cabang/kelas/afiliator/bukti transfer manual, pengaturan sistem, template notifikasi, dan halaman **Cek Sebelum Buka** (khusus peran `pemilik`)

## Antrean Email & Scheduler

- **Email notifikasi** memakai `App\Mail\TemplateNotificationMail` (`ShouldQueue`) dengan default `QUEUE_CONNECTION=database` (`jobs`, `job_batches`, `failed_jobs`). Di produksi, jalankan worker persisten:

  ```bash
  php artisan queue:work --tries=3
  ```

- **Pembatalan tagihan kedaluwarsa** di `routes/console.php`:

  ```php
  Schedule::command('invoices:expire')->everyMinute()->withoutOverlapping();
  ```

  Di produksi, pastikan cron menjalankan `php artisan schedule:run` setiap menit.

## Cek Sebelum Buka (Pra-Rilis)

Peran `pemilik` dapat membuka menu **Cek Sebelum Buka** pada grup `Pengaturan & Cek Sebelum Buka` untuk memvalidasi:

- Parameter `settings` bertanda `is_required_before_launch` (termasuk `central_bank_account`, batas bayar, faktor jarak, komisi/pajak).
- Minimal satu cabang pusat `approved` dan satu paket belajar aktif.
- Ketersediaan `XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN`, dan `XENDIT_BASE_URL` HTTPS (tanpa menampilkan nilai rahasia).
- Zona waktu `Asia/Jakarta`, driver email produksi (bukan `log`/`array`), dan alamat pengirim email resmi.
- Keaktifan 10 template notifikasi: `invoice_created_email`, `invoice_created_wa`, `invoice_paid_email`, `invoice_paid_wa`, `invoice_expired_email`, `invoice_expired_wa`, `manual_proof_underpaid_email`, `manual_proof_underpaid_wa`, `manual_proof_rejected_email`, `manual_proof_rejected_wa`.

Variabel template tagihan: `{nama}`, `{invoice_number}`, `{order_code}`, `{package_name}`, `{nominal}`, `{deadline}`, `{payment_url}`. Tambahan transfer manual: `{claimed_amount}`, `{verified_amount}`, `{remaining_amount}`, `{admin_note}`.

## Rumus Komisi Afiliator

Karena pencairan honor mengajar mentor (`mentor_payouts`) dicatat manual per sesi/cabang dan belum ada kolom tarif honor mentor tetap pada pesanan/paket, `App\Services\PaymentSettlementService` menghitung:

```text
base_net_profit = max(0, base_price - discount_amount)
commission_amount = round(base_net_profit * (affiliate_commission_percent / 100), 2)
```

## Pengujian & Pemeriksaan Kualitas

```bash
composer lint:check   # Pint
composer types:check  # PHPStan
php artisan test      # Pest (SQLite in-memory, QUEUE_CONNECTION=sync, MAIL_MAILER=array)
composer test         # config:clear + lint:check + types:check + php artisan test
```