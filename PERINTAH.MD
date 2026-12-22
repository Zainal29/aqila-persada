Bagian 1, 2, dan GoogleAuthController sudah selesai — jangan diulang dan jangan ubah `app/Models/User.php`, migrasi, atau `resources/views/pages/settings/` lagi. Periksa dulu `app/Services/BookingService.php`, `app/Services/DistanceService.php`, `app/Policies/InvoicePolicy.php`, `app/Providers/FortifyServiceProvider.php`, `routes/web.php`, `package.json`, dan `vite.config.js` (atau konfigurasi Vite yang aktif) sebelum mengedit.

Izin paket baru: Anda **diizinkan** menjalankan `npm install maplibre-gl` untuk peta interaktif Alur 1A. Jangan pasang paket Composer/NPM lain dan jangan jalankan `migrate:fresh`.

Tugas: Selesaikan sisa **Alur 1A** dan placeholder tujuan **Alur 1B**.

1. Pastikan draft tersimpan saat login / daftar Email (Fortify):
   - Pertahankan `session('booking.draft')` selama proses login maupun registrasi email Fortify, dan arahkan pengguna kembali ke `url.intended` (`/pesan`) ketika berasal dari halaman pemesanan tanpa merusak alur auth/settings/2FA bawaan.
   - Cek juga `GoogleAuthController`: pastikan login Google tetap menjaga `session('booking.draft')` dan kembali ke `intended(route('booking.create'))`.

2. Bangun UI Alur 1A di `resources/views/pages/booking/⚡create.blade.php` (Livewire 4 SFC, satu root element, `wire:key` pada loop, gunakan Flux UI / Tailwind starter kit):
   - Tampilkan daftar paket aktif & tarif TK–SMP serta pilihan jenis kelas `reguler` atau `privat`.
   - Jalur `reguler`: pilih paket, jenjang, cabang aktif (`approved` / pusat), jadwal `branch_classes` (`status = 'approved'` dan `seats_taken < seat_capacity`), serta tanggal/jam sesi pertama.
   - Jalur `privat`: pilih paket, jenjang, mentor aktif opsional (`mentor_profiles.status = 'approved'`), tanggal/jam sesi pertama, input alamat lengkap, peta interaktif penentuan titik rumah (`student_lat`, `student_lng`), dan pratinjau jarak + ongkos dari server (`DistanceService`).
   - Integrasi peta **MapLibre GL JS + OpenFreeMap**:
     * Gunakan style `https://tiles.openfreemap.org/styles/liberty`.
     * Cek nama file worker di `node_modules/maplibre-gl/dist/` dan ikuti pola Vite (`setWorkerUrl(workerUrl)` dengan import `?worker&url` serta CSS `maplibre-gl/dist/maplibre-gl.css`).
     * Bungkus container peta dengan `wire:ignore` agar Livewire morphing tidak menghancurkan canvas peta; sinkronkan pin klik/geser ke properti Livewire (`student_lat`, `student_lng`).
     * Biarkan kontrol atribusi bawaan MapLibre tetap tampil dan tidak tertutup.
     * Jangan mengisi `student_lat`/`student_lng` dengan koordinat dummy otomatis sebelum pengguna memilih titik di peta atau mengetik koordinat valid. (Jika pusat peta awal belum memiliki data cabang pusat/mentor, tampilkan pesan referensi lokasi belum tersedia.)
     * Sediakan juga input koordinat manual/fallback bila peta gagal dimuat di browser.
   - Input kode afiliator opsional dengan umpan balik jelas bila kode tidak valid, belum `approved`, atau milik sendiri.
   - State tamu (belum login): tombol lanjut / simpan draft menyimpan seluruh pilihan ke `session('booking.draft')`, menyetel `url.intended` ke `route('booking.create')`, lalu menyediakan tombol **Login Google** (`route('auth.google.redirect')`) dan **Login / Daftar Email**. Pulihkan nilai draft tersebut di `mount()` saat pengguna kembali ke `/pesan`.
   - State sudah login: tampilkan input nomor WA (`phone_wa`, diisi awal dari profil bila ada), cek kelayakan akun/batas tagihan terbuka (tampilkan peringatan tahan sementara + daftar tautan tagihan aktif bila diblokir atau mencapai `max_open_invoices_per_account`), lalu tombol terbitkan tagihan yang memanggil `BookingService::createBooking()`, menghapus `session('booking.draft')` setelah sukses, dan mengarahkan ke `route('payment.show', $invoice)`.

3. Buat placeholder tipis Alur 1B:
   - Buat `resources/views/pages/payment/⚡show.blade.php` dan daftarkan `Route::livewire('/tagihan/{invoice}', 'pages::payment.show')->middleware('auth')->name('payment.show')`.
   - Otorisasi wajib melalui `InvoicePolicy` (`Gate::authorize('view', $invoice)`).
   - Tampilkan nomor tagihan, kode pesanan, status (`InvoiceStatus`), nominal total, batas bayar (`payment_deadline_at`), dan keterangan singkat bahwa pilihan metode bayar Xendit & Transfer Manual akan aktif di tahap berikutnya (Alur 1B).
   - Jangan menampilkan alamat lengkap Privat kepada pihak yang tidak diizinkan oleh `OrderPolicy::viewPrivateAddress()`.

4. Tambahkan pengujian Pest 4 (`tests/Feature/BookingPageTest.php` dan `tests/Feature/PaymentShowTest.php`):
   - Tamu menyimpan pilihan ke `session('booking.draft')` dan draft kembali terisi saat halaman `/pesan` dibuka ulang.
   - Draft tetap utuh dan redirect mengarah ke `/pesan` setelah login email Fortify.
   - Pengguna terautentikasi berhasil memesan paket `reguler` dan `privat` lewat komponen Livewire `pages::booking.create` (nominal/jarak dihitung server, draft terhapus setelah sukses, redirect ke `payment.show`).
   - Status tahan sementara tampil bila pengguna sudah mencapai batas tagihan terbuka atau akun diblokir.
   - Otorisasi `/tagihan/{invoice}`: pemilik melihat HTTP 200, siswa lain mendapat HTTP 403, tamu diarahkan ke halaman login.

5. Sesuaikan `tests/Feature/BookingServiceTest.php` bila ada perubahan kecil agar tidak ada test rusak.

6. Verifikasi akhir:
   - Jalankan `npm run build` (pastikan bundle `maplibre-gl` dan worker-nya sukses tanpa error).
   - Jalankan `php vendor/bin/pint --test` pada file yang dibuat/diubah, PHPStan (`--memory-limit=1G`), dan tes Pest (`BookingPageTest`, `PaymentShowTest`, `BookingServiceTest`, `GoogleAuthTest`, `tests/Feature/Auth`, dan `DistanceServiceTest`).
   - Laporkan daftar file yang dibuat/diubah, hasil perintah beserta exit code-nya, dan hal yang belum bisa diuji (mis. tile OpenFreeMap & OAuth Google asli di browser tanpa koneksi/kredensial).