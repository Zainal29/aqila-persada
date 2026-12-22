Baca `AGENTS.md` dan `.agents/rules/filament.md`, lalu periksa file terkait di `D:\aqila-persada` terlebih dahulu (`routes/web.php`, `vite.config.js`, `resources/views/layouts/public.blade.php`, `resources/views/dashboard.blade.php` bila ada, `tests/Feature/DashboardTest.php` bila ada, `app/Filament/Concerns/HasPanelRoleAccess.php`, `app/Models/Order.php`, `app/Models/ClassSession.php`, `app/Models/Affiliate.php`, `app/Models/Invoice.php`, `database/migrations/2026_12_22_000004_create_orders_and_sessions_tables.php`, `database/migrations/2026_12_22_000006_create_operations_and_finance_tables.php`, serta `composer.lock` bagian `bacon/bacon-qr-code`).

Tampilkan daftar file yang akan dibuat/diubah terlebih dahulu sebelum menulis file. Jangan pasang paket Composer/NPM baru (pakai `bacon/bacon-qr-code` yang sudah terpasang via `composer.lock` untuk SVG QR dan `maplibre-gl` yang sudah ada untuk peta), jangan ubah `app/Models/User.php` atau migrasi yang sudah ada, dan jangan jalankan `migrate:fresh`.

Tugas: Bereskan 17 error PHPStan pra-eksis lalu implementasikan **Alur 2 (Dashboard Siswa)** secara utuh (tanpa fitur uang kembali / saldo simpanan di dalam sistem).

1. Rapikan 17 error PHPStan pra-eksis:
   - Perbaiki error di `app/Filament/Concerns/HasPanelRoleAccess.php:22` dan tambahkan anotasi PHPDoc `@property` / tipe generik relasi pada 8 model lama (`Affiliate`, `Branch`, `BranchClass`, `ClassSession`, `MentorPayout`, `MentorProfile`, `Package`, `SocialAccount`) tanpa mengubah perilaku bisnisnya. Target: `phpstan` seluruh proyek `[OK] No errors`.

2. Buat 4 model yang belum ada (sesuai kolom migrasi exact) beserta relasinya:
   - `app/Models/SessionTracking.php` — perhatikan tabel `session_trackings` hanya punya `created_at` (tanpa `updated_at`), jadi wajib set `public const UPDATED_AT = null;`.
   - `app/Models/Material.php` (`package`, `file_path`, `content`, `is_published`).
   - `app/Models/StudentReport.php` (`order`, `student`, `mentor`, `qr_token`, `summary`, `issued_at`).
   - `app/Models/Complaint.php` (`order`, `classSession`, `user`, `handler`, `status`, `resolution_action`, `admin_note`, `resolved_at`).
   - Tambahkan relasi `trackings()` pada `ClassSession`, `reports()` dan `complaints()` pada `Order`, serta `commissions()` pada `Affiliate` (dengan PHPDoc generik).

3. Policy & Layanan Inti Alur 2:
   - **`app/Services/ReportQrService.php`**:
     * Buat QR code format **SVG** memakai `BaconQrCode\Renderer\Image\SvgImageBackEnd` + `RendererStyle` + `ImageRenderer` + `Writer` (tidak membutuhkan ekstensi PHP `gd`).
     * Isi QR adalah URL verifikasi publik `route('reports.verify', $report->qr_token)`.
     * Sediakan juga helper `generateToken()` memakai `Str::random(48)` yang kriptografis aman.
   - **`app/Services/StudentOperationsService.php`**:
     * `rescheduleSession(User $student, ClassSession $session, CarbonInterface $newScheduledAt, ?string $note = null): ClassSession` — hanya boleh untuk pesanan milik siswa sendiri yang berstatus `active` dan tagihan `paid`, sesi berstatus `scheduled`/`rescheduled` (belum `ongoing`/`completed`/`cancelled`), dan jadwal baru minimal di masa depan; catat waktu baru, ubah status ke `rescheduled`, dan reset `mentor_response = 'pending'` agar mentor konfirmasi ulang.
     * `cancelSession(User $student, ClassSession $session, string $reason): ClassSession` — hanya sesi yang belum selesai/batal; ubah status ke `cancelled` (tanpa uang kembali; tulis catatan bahwa penjadwalan ulang/bantuan darurat ditangani Admin Pusat).
     * `requestMentorChange(User $student, ClassSession $session, string $reason): Complaint` — buat catatan keluhan/permintaan ganti mentor (`complaints`) berstatus `open` untuk ditindaklanjuti Admin Pusat (tidak menimpa mentor sepihak tanpa verifikasi).
     * `submitComplaint(User $student, Order $order, ?ClassSession $session, string $subject, string $description): Complaint` — validasi kepemilikan `order` dan pastikan `session` (jika dipilih) benar-benar milik `order` tersebut.
     * `applyAffiliate(User $student, array $data): Affiliate` — karena `affiliates.user_id` bersifat `UNIQUE`:
       - Jika sudah ada baris berstatus `approved`/`pending`/`blocked`, tolak dengan pesan jelas (jangan buat duplikat).
       - Jika belum ada baris, buat baru; jika sebelumnya berstatus `rejected`, **update** baris yang sama kembali ke `status = 'pending'`, bersihkan `rejection_reason`, simpan `bank_name`, `bank_account_number`, `bank_account_name`, serta perbarui `users.phone_wa` bila diisi dan valid.
       - Deteksi rekening mirip otomatis: normalisasi `bank_account_number` (hanya digit) dan cek apakah ada afiliator lain dengan digit rekening sama; bila ada, set `duplicate_account_flag = true`.
       - Buat `referral_code` unik otomatis (huruf kapital & angka aman dibaca) bila belum ada.
   - **Policy** (`app/Policies/`):
     * `StudentReportPolicy` — `view`: pemilik `student_id` (dan wajib `order.latestInvoice.status === InvoiceStatus::Paid`), mentor pengajar pesanan tersebut, `pemilik`, atau `staf_jaga`.
     * `MaterialPolicy` — `view`: `pemilik`/`staf_jaga`/`staf_konten`, atau siswa yang memiliki minimal satu `orders` dengan `latestInvoice.status === InvoiceStatus::Paid` yang cocok dengan `package_id` materi (atau `grade_level` bila `package_id` null).
     * `ComplaintPolicy` — `view`: pemilik `user_id`, `pemilik`, atau `staf_jaga`.
   - **Controller unduhan file materi privat & halaman verifikasi Rapor QR publik**:
     * `app/Http/Controllers/MaterialFileController.php` (`GET /siswa/materi/{material}/unduh`, middleware `auth`, route name `student.materials.download`): otorisasi `Gate::authorize('view', $material)`, sajikan dari disk `local` dengan `X-Content-Type-Options: nosniff` (`404` bila file belum diunggah/tidak ada).
     * `app/Http/Controllers/ReportVerificationController.php` (`GET /rapor/verifikasi/{token}`, publik, route name `reports.verify`): tampilkan halaman Blade validasi keaslian rapor QR (status valid, inisial/nama singkat yang aman atau nama siswa + jenjang + tanggal terbit + status pesanan; jangan bocorkan nomor WA, alamat rumah, atau koordinat siswa!).

4. Halaman Dashboard Siswa (Livewire 4 SFC di `resources/views/pages/student/`):
   - Pastikan semua halaman memakai middleware `auth`, satu root element, `wire:key` pada loop, dan navigasi antar-menu siswa yang konsisten (gunakan layout `public` atau komponen sub-navigasi siswa di `resources/views/components/` agar ramah semua peran tanpa merusak `layouts::app` / `DashboardTest` bawaan starter kit).
   - Jangan mengubah perilaku `/dashboard` bawaan jika diuji `DashboardTest`; cukup tambahkan tautan menuju Dashboard Siswa (`/siswa`) di sana bila relevan.
   - Buat 7 halaman Livewire 4 SFC berikut (prefix route `/siswa`):
     1. **`⚡index.blade.php`** (`GET /siswa`, `student.dashboard`): ringkasan sisa kuota sesi, jadwal sesi aktif terdekat, status tagihan terbuka (tautan ke `payment.show`), status akses materi/rapor, dan status afiliator.
     2. **`⚡sessions.blade.php`** (`GET /siswa/jadwal`, `student.sessions`): daftar jadwal & sesi dari pesanan siswa; aksi **Ubah Jadwal**, **Batalkan Sesi** (dengan pesan jelas tanpa uang kembali), dan **Ajukan Ganti Mentor** lewat `StudentOperationsService`.
     3. **`⚡tracking.blade.php`** (`GET /siswa/lacak`, `student.tracking`): pantau perjalanan mentor Privat yang sudah **lunas** & status sesi `departing`/`arrived`/`ongoing` (`wire:poll.10s`). Buat entrypoint Vite tipis `resources/js/tracking-map.js` (reuse pola `maplibre-gl` v6 + worker + style OpenFreeMap dari `booking-map.js`, `wire:ignore`, tampilkan marker posisi mentor terbaru dari `session_trackings` dan titik tujuan rumah siswa sendiri). Tampilkan empty state jelas bila belum ada sesi Privat yang sedang berangkat.
     4. **`⚡invoices.blade.php`** (`GET /siswa/tagihan`, `student.invoices`): daftar semua tagihan siswa (status, batas bayar / status jeda, total) dengan tombol **Bayar / Lihat Tagihan** mengarah ke `route('payment.show', $invoice)` (Alur 1B).
     5. **`⚡materials.blade.php`** (`GET /siswa/materi`, `student.materials`):
        - Cek apakah siswa punya pesanan yang sudah `paid`.
        - Bila belum ada pesanan lunas: tampilkan status **Terkunci** dengan tombol menuju `/siswa/tagihan` atau `/pesan`.
        - Bila sudah lunas: tampilkan daftar materi belajar yang cocok (konten + tautan unduh `student.materials.download`) dan daftar rapor QR beserta pratinjau QR SVG inline dari `ReportQrService` dan tombol unduh SVG rapor (route atau `streamDownload`) + tautan verifikasi publik.
     6. **`⚡complaints.blade.php`** (`GET /siswa/keluhan`, `student.complaints`): form kirim keluhan sesi (`StudentOperationsService::submitComplaint()`) dan riwayat status keluhan (`open`, `reviewing`, `resolved`), `resolution_action` (`reschedule` / `manual_admin_support` / `dismissed`), dan catatan Admin Pusat (tanpa teks uang kembali).
     7. **`⚡affiliate.blade.php`** (`GET /siswa/afiliator`, `student.affiliate`):
        - Belum daftar: form daftar (nomor WA, bank, nomor rekening, atas nama) -> `applyAffiliate()`.
        - `pending`: pesan menunggu pemeriksaan Admin Pusat.
        - `rejected`: tampilkan `rejection_reason` dan form daftar ulang (update baris yang sama kembali ke `pending`).
        - `approved`: tampilkan kode referral + link `/pesan?ref=KODE`, total komisi (`pending`, `eligible`, `paid`), dan tabel riwayat `affiliate_commissions`.
        - *(Sekalian pastikan `resources/views/pages/booking/⚡create.blade.php` membaca query string `?ref=` ke input kode afiliator jika belum mendukungnya — hanya tambahkan baris minimal bila memang belum ada.)*
   - Tambahkan route `GET /siswa/rapor/{report}/qr` (`student.reports.qr`, middleware `auth`, otorisasi `StudentReportPolicy`) untuk mengunduh file SVG QR rapor secara aman dengan `X-Content-Type-Options: nosniff`.

5. Pengujian Pest 4 (`tests/Feature/StudentDashboardTest.php`, `tests/Feature/ReportQrTest.php`, `tests/Feature/StudentOperationsTest.php`):
   - Akses tamu ke `/siswa*` diarahkan ke login; siswa lain tidak bisa mengubah jadwal, membatalkan sesi, mengunduh materi, atau melihat rapor milik siswa lain (`403`).
   - Materi & rapor tetap terkunci sebelum tagihan berstatus `paid`, dan otomatis terbuka setelah `paid`.
   - `ReportQrService` menghasilkan SVG valid (`<svg`) dan `/rapor/verifikasi/{token}` menampilkan HTTP `200` tanpa membocorkan WA/alamat/koordinat; token acak tidak dikenal menghasilkan `404`.
   - `rescheduleSession`, `cancelSession`, `requestMentorChange`, dan `submitComplaint` memvalidasi kepemilikan & status pesanan/sesi dengan benar.
   - `applyAffiliate`: pendaftaran baru membuat baris `pending`, rekening duplikat (dengan spasi/tanda hubung berbeda) memicu `duplicate_account_flag = true`, dan pengajuan ulang setelah `rejected` meng-update baris yang sama tanpa error unique constraint.
   - Halaman `/siswa/lacak` menampilkan empty state bila tidak ada sesi berangkat, dan menampilkan koordinat terbaru `session_trackings` untuk sesi Privat yang sudah `paid` & `departing`.

6. Verifikasi akhir:
   - Jalankan `npm run build` (karena ada `resources/js/tracking-map.js` baru).
   - Jalankan `php vendor/bin/pint --test` pada file PHP yang dibuat/diubah.
   - Jalankan `php vendor/bin/phpstan analyse --memory-limit=1G --no-progress` (**seluruh proyek**, target `[OK] No errors`).
   - Jalankan seluruh tes Pest terkait (`StudentDashboardTest`, `ReportQrTest`, `StudentOperationsTest`, `XenditPaymentTest`, `ManualTransferTest`, `ExpireInvoicesCommandTest`, `BookingPageTest`, `PaymentShowTest`, `BookingServiceTest`, `GoogleAuthTest`, `tests/Feature/Auth`, `DistanceServiceTest`, dan `DashboardTest` bila ada).
   - Laporkan daftar file yang dibuat/diubah, hasil perintah beserta exit code-nya, dan hal yang belum bisa diuji otomatis (mis. tile peta pelacakan di browser asli & pemindaian QR dari ponsel).