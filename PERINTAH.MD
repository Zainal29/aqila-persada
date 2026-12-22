Baca `AGENTS.md` dan `.agents/rules/filament.md`, lalu periksa file terkait di `D:\aqila-persada` terlebih dahulu (`bootstrap/app.php`, `config/services.php`, `config/filesystems.php`, `routes/web.php`, `routes/console.php`, `app/Services/BookingService.php`, `app/Models/Invoice.php`, `app/Models/Payment.php`, `app/Models/ManualTransferProof.php`, `app/Models/Order.php`, `app/Policies/InvoicePolicy.php`, `app/Policies/OrderPolicy.php`, `app/Filament/Concerns/HasPanelRoleAccess.php`, dan `resources/views/pages/payment/⚡show.blade.php`).

Tampilkan daftar file yang akan dibuat/diubah dulu sebelum menulis file. Jangan pasang paket Composer/NPM baru (gunakan Laravel `Http` facade untuk REST API Xendit), jangan ubah `app/Models/User.php` atau migrasi yang sudah ada, dan jangan jalankan `migrate:fresh`.

Tugas: Implementasikan **Alur 1B (2 Metode Bayar Terpisah: Xendit & Transfer Manual, Verifikasi Admin Pusat, Aktivasi Setelah Lunas, dan Penjadwal Batal Otomatis)** tanpa fitur uang kembali/saldo simpanan di dalam sistem.

1. Konfigurasi & Pengecualian CSRF Laravel 13:
   - Tambahkan konfigurasi `'xendit'` di `config/services.php` (`secret_key`, `callback_token`, `base_url` default `https://api.xendit.co`) dan placeholder kosongnya di `.env.example` (tanpa secret asli): `XENDIT_SECRET_KEY=`, `XENDIT_CALLBACK_TOKEN=`, `XENDIT_BASE_URL=https://api.xendit.co`.
   - Di `bootstrap/app.php`, kecualikan route webhook Xendit dari CSRF melalui `$middleware->preventRequestForgery(except: ['webhooks/xendit'])`.

2. Model pendamping bila belum ada:
   - Cek `app/Models/`: buat `AffiliateCommission` (sesuai tabel `affiliate_commissions`) dan pastikan relasi yang diperlukan di `Invoice`, `Payment`, `ManualTransferProof`, dan `Order` tersedia dengan anotasi PHPDoc yang lolos PHPStan level 7.

3. Layanan Inti Pembayaran (`app/Services/`):
   - **`PaymentSettlementService.php`** (satu tempat untuk transisi status tagihan yang atomik & idempoten, semua di dalam `DB::transaction()` dengan `lockForUpdate()` pada baris `invoices`):
     * `markPaid(Invoice $invoice, Payment $payment, ?array $providerPayload = null): bool`
       - Bila `$invoice->status === InvoiceStatus::Paid`, return `false` secara idempoten (jangan mencatat komisi dua kali).
       - Bila `$invoice->status === InvoiceStatus::Expired`, **jangan** mengaktifkan ulang kursi/pesanan yang sudah dilepas; simpan status pembayaran/log yang jelas untuk tindak lanjut manual Admin Pusat di luar sistem, lalu return `false`.
       - Ubah `invoices` (`status = InvoiceStatus::Paid`, `paid_at`, `deadline_paused_at = null`), `payments` (`status = 'paid'`, `paid_at`, `provider_payload`), dan `orders` (`status = 'active'`).
       - Jika `$order->affiliate_id !== null && ! $order->is_legacy_data`, catat satu baris `affiliate_commissions` (`firstOrCreate` berdasarkan `order_id` yang unique, `status = 'eligible'`, persentase dari `settings.affiliate_commission_percent`, dasar hitung `max(0, base_price - discount_amount)` dan beri catatan singkat di komentar kode bahwa rumus laba bersih rinci dapat disesuaikan saat modul biaya mentor aktif).
     * `expireOverdueInvoices(): int`
       - Cari tagihan `status = pending`, `deadline_paused_at IS NULL`, dan `payment_deadline_at <= now()`.
       - Per tagihan dalam `DB::transaction()` + `lockForUpdate()`: pastikan ulang masih `pending` & tidak di-pause, ubah `invoices` ke `expired` (`expired_at = now()`), ubah `payments` yang masih `pending` ke `expired`, ubah `orders` ke `expired`, ubah `class_sessions` yang masih `scheduled` ke `cancelled`, kurangi `branch_classes.seats_taken` dengan aman (`max(0, seats_taken - 1)`) untuk kelas `reguler`, dan naikkan `users.unpaid_fail_count` sebesar `1`.
     * `pauseDeadlineForProof(Invoice $invoice): void` dan `resumeDeadlineAfterRejection(Invoice $invoice): void`
       - Saat bukti transfer manual diunggah sebelum batas berakhir, ubah `status = InvoiceStatus::WaitingVerification` dan isi `deadline_paused_at = now()` (hanya jika belum di-pause).
       - Saat Admin Pusat menolak atau menandai kurang bayar, kembalikan `status = InvoiceStatus::Pending`, geser `payment_deadline_at` maju sebesar durasi jeda (`deadline_paused_at->diffInSeconds(now())`) agar sisa waktu siswa tetap utuh, lalu kosongkan `deadline_paused_at = null`.

   - **`XenditService.php`** (REST API langsung via Laravel `Http` facade):
     * `createInvoice(Invoice $invoice): Payment`
       - Hanya boleh dipanggil bila tagihan `pending` dan belum melewati batas bayar.
       - Jika sudah ada `Payment` `xendit` berstatus `pending` yang masih punya `provider_payload['invoice_url']` valid, kembalikan ulang agar tidak membuat invoice ganda di Xendit.
       - Hitung `invoice_duration` (detik) dari sisa waktu `payment_deadline_at` (minimal 60 detik; tolak jika sudah lewat batas).
       - Panggil `POST {base_url}/v2/invoices` dengan `Http::withBasicAuth($secretKey, '')->timeout(15)` dan payload: `external_id` unik (mis. `{$invoice->invoice_number}-{$shortRef}`), `amount` (`(float) $invoice->amount`), `currency: 'IDR'`, `invoice_duration`, `payer_email`, `description`, `success_redirect_url`, `failure_redirect_url` ke `route('payment.show', $invoice)`.
       - Tolak dengan pesan jelas (tanpa fallback palsu) bila `secret_key` kosong atau respons Xendit gagal.
       - Simpan ke `payments` (`method = PaymentMethod::Xendit`, `external_reference`, `status = 'pending'`, `provider_payload`).
     * `expireRemoteInvoice(Payment $payment): void` (opsional/best-effort dengan log error saat tagihan lokal `expired` dan punya Xendit `id` di `provider_payload`; kegagalan jaringan tidak boleh membatalkan expiry lokal).
     * `verifyCallbackToken(?string $headerToken): bool`: wajib pakai `hash_equals()` dan kembalikan `false` jika token konfigurasi kosong.

4. Controller Webhook Xendit & Akses File Bukti Transfer Privat:
   - **`app/Http/Controllers/Webhooks/XenditWebhookController.php`** (`POST /webhooks/xendit`, route name `webhooks.xendit`):
     * Verifikasi header `x-callback-token` dengan `XenditService::verifyCallbackToken()`; kembalikan HTTP `403` bila tidak valid.
     * Validasi field `external_id`, `status`, dan `amount`/`paid_amount` bila ada.
     * Cari `Payment` berdasarkan `external_reference` (HTTP `200` dengan pesan diabaikan bila tidak terkait agar tidak memicu retry tak berujung — atau log warning jelas).
     * Untuk status `PAID` / `SETTLED`: pastikan nominal `paid_amount` (bila ada) atau `amount` >= `(float) $invoice->amount` sebelum memanggil `PaymentSettlementService::markPaid()`; bila nominal kurang, jangan tandai lunas dan catat log peringatan.
     * Untuk status `EXPIRED`: ubah `Payment.status = 'expired'` (jangan otomatis membatalkan `Invoice` jika siswa sedang `waiting_verification` di jalur transfer manual!).
   - **`app/Http/Controllers/PaymentProofController.php`** (`GET /tagihan/bukti/{proof}`, middleware `auth`, route name `payment.proof.show`):
     * Otorisasi ketat via `InvoicePolicy` (`Gate::authorize('view', $proof->invoice)`).
     * Ambil file dari disk `local` (`storage/app/private`) dan kirim dengan `response()->file(...)` + header aman (`X-Content-Type-Options: nosniff`). Tolak 404 jika file tidak ada. Jangan pernah menyimpan bukti transfer di disk `public`.

5. Perintah Artisan & Penjadwal Otomatis:
   - Buat `app/Console/Commands/ExpireOverdueInvoicesCommand.php` (`invoices:expire`) yang memanggil `PaymentSettlementService::expireOverdueInvoices()` dan menampilkan jumlah tagihan yang dibatalkan.
   - Daftarkan di `routes/console.php` dengan `Schedule::command('invoices:expire')->everyMinute()->withoutOverlapping();`.

6. Lengkapi Halaman Pembayaran Alur 1B (`resources/views/pages/payment/⚡show.blade.php`):
   - Pertahankan `Gate::authorize('view', $invoice)` dan aturan `OrderPolicy::viewPrivateAddress()`.
   - Tampilkan status tagihan (`InvoiceStatus`), nominal total, sisa tagihan jika pernah ada bukti `underpaid` (hitung dari total `verified_amount` bukti transfer manual sebelumnya agar jalur kurang bayar tetap murni di Transfer Manual dan **tidak** dialihkan ke Xendit), nomor rekening pusat dari `settings.central_bank_account`, serta hitung mundur batas bayar (atau penanda "Batas waktu ditahan — menunggu pemeriksaan Admin Pusat" saat `deadline_paused_at !== null`).
   - Sediakan **hanya 2 metode bayar terpisah**:
     * **Tab/Panel Metode 1 — Xendit (Otomatis):** tombol bayar yang memanggil `XenditService::createInvoice($invoice)` lalu redirect ke `invoice_url` Xendit (tampilkan pesan error yang jelas bila gagal / belum terkonfigurasi). Nonaktifkan bila ada bukti manual `waiting_verification` atau sudah ada histori kurang bayar manual agar kedua metode tidak bercampur.
     * **Tab/Panel Metode 2 — Transfer Manual:** tampilkan nomor rekening pusat, form unggah bukti (`WithFileUploads`, validasi `file|mimes:jpg,jpeg,png,pdf|max:4096`, pratinjau aman hanya jika `isPreviewable()`), input `claimed_amount` tervalidasi, simpan ke disk `local` dengan folder `transfer-proofs` memakai nama hash otomatis (bukan nama asli klien), buat baris `payments` (`manual_transfer`) + `manual_transfer_proofs` (`pending`), lalu panggil `PaymentSettlementService::pauseDeadlineForProof($invoice)`.
   - Tampilkan riwayat unggahan bukti transfer (status `pending`, `underpaid`, `approved`, `rejected`, nominal terverifikasi, catatan admin, dan tautan lihat file via `route('payment.proof.show', $proof)`).
   - Bila status `expired`, tampilkan pesan batal otomatis dan tombol kembali ke `/pesan` untuk pesan ulang. Bila status `paid`, tampilkan status lunas dan info bahwa materi/rapor QR terbuka serta alamat Privat telah dikirim ke mentor.

7. Resource Filament v5 untuk Pemeriksaan Transfer Manual Admin Pusat:
   - Buat `ManualTransferProofResource` di grup navigasi **Keuangan & Laporan** (pakai `HasPanelRoleAccess`: `pemilik` & `staf_jaga` dapat melihat & memproses verifikasi; `staf_konten` tidak memiliki akses).
   - Ikuti aturan `.agents/rules/filament.md` (Filament v5: `->schema()`, `TextEntry::make()->state()`, enum `Heroicon`).
   - Tampilkan detail tagihan, sisa yang harus dibayar, link buka bukti via `route('payment.proof.show', $record)` di tab baru, nominal klaim, nominal terverifikasi, status, dan catatan admin.
   - Sediakan 3 aksi verifikasi (hanya aktif saat `$record->status === 'pending'`):
     1. **Setujui Lunas** — isi `verified_amount`, pastikan total terverifikasi seluruh bukti `>= invoice.amount`, ubah bukti ke `approved`, dan panggil `PaymentSettlementService::markPaid()`.
     2. **Tandai Kurang Bayar** — wajib isi `verified_amount` (`< sisa`) dan `admin_note`, ubah bukti ke `underpaid`, ubah `payment` ke `failed` (atau tetap catatan nominal kurang), dan panggil `PaymentSettlementService::resumeDeadlineAfterRejection($invoice)`.
     3. **Tolak Bukti** — wajib isi `admin_note`, ubah bukti ke `rejected`, ubah `payment` ke `failed`, dan panggil `PaymentSettlementService::resumeDeadlineAfterRejection($invoice)`.
   - Untuk aksi `pemilik`/`staf_jaga` menolak/kurang bayar/menyetujui, pastikan validasi server berjalan di dalam `DB::transaction()` agar aman dari klik ganda dua admin bersamaan.

8. Pengujian Pest 4 (`tests/Feature/XenditPaymentTest.php`, `tests/Feature/ManualTransferTest.php`, `tests/Feature/ExpireInvoicesCommandTest.php`):
   - `XenditService::createInvoice` memakai `Http::fake()` (memastikan header Basic Auth, payload `external_id`/`amount`/`invoice_duration`, dan mencegah pembuatan invoice ganda saat masih pending).
   - Webhook Xendit dengan `withMiddleware(PreventRequestForgery::class)`: lolos tanpa CSRF token, menolak token `x-callback-token` salah dengan HTTP `403`, menandai `paid` + mengaktifkan order + mencatat komisi afiliator tepat sekali (idempoten saat dikirim ulang), dan **tidak** mengaktifkan ulang invoice yang sudah `expired`.
   - Upload bukti transfer manual (`Storage::fake('local')`): tersimpan di disk `local` (bukan `public`), status tagihan menjadi `waiting_verification`, `deadline_paused_at` terisi, dan akses `/tagihan/bukti/{proof}` mengizinkan pemilik/admin tetapi menolak siswa lain (`403`).
   - Verifikasi manual: skenario **Setujui Lunas**, **Kurang Bayar -> upload sisa -> Lunas** (memastikan tetap di jalur manual dan `resumeDeadlineAfterRejection` menggeser `payment_deadline_at`), serta **Tolak Bukti**.
   - `invoices:expire`: membatalkan tagihan `pending` yang lewat batas, **tidak** membatalkan tagihan `waiting_verification` (`deadline_paused_at !== null`), melepas kursi `branch_classes.seats_taken`, menandai `orders.status = 'expired'` & `class_sessions.status = 'cancelled'`, dan menaikkan `users.unpaid_fail_count`.

9. Verifikasi akhir:
   - Jalankan `php vendor/bin/pint --test` pada file PHP yang dibuat/diubah, `php vendor/bin/phpstan analyse --memory-limit=1G --no-progress`, `php artisan schedule:list`, dan seluruh tes Pest (`XenditPaymentTest`, `ManualTransferTest`, `ExpireInvoicesCommandTest`, `BookingPageTest`, `PaymentShowTest`, `BookingServiceTest`, `GoogleAuthTest`, `tests/Feature/Auth`, dan `DistanceServiceTest`).
   - Laporkan daftar file yang dibuat/diubah, hasil setiap perintah beserta exit code-nya, dan hal yang belum bisa diuji (mis. callback Xendit live & cron server produksi).