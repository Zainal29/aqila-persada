# DESIGN.md: Aqila Persada

Panduan arah desain resmi untuk seluruh antarmuka **Aqila Persada** (halaman publik, portal siswa/afiliator, portal mentor, dan selaras dengan panel admin Filament). Dokumen ini disusun dari token aktual di [app.css](resources/css/app.css), [vite.config.js](vite.config.js), [public.blade.php](resources/views/layouts/public.blade.php), [student-nav.blade.php](resources/views/components/student-nav.blade.php), [mentor-nav.blade.php](resources/views/components/mentor-nav.blade.php), [mobile-bottom-nav.blade.php](resources/views/components/mobile-bottom-nav.blade.php), serta komponen `resources/views/components/portal/*`.

> **Design Read:** Portal bimbingan belajar tatap muka dan pemasaran layanan pendidikan untuk orang tua, siswa (TK, SD, SMP, SMA), mentor, dan afiliator, dalam gaya **editorial akademik modern**, dial **ENERGY 2 / RHYTHM 2 / MOTION 1**.

## 1. Identitas & Arah Desain

Gaya resmi Aqila Persada adalah **editorial akademik modern**: tenang, terpercaya, tegas secara hierarki, dan mudah dipindai oleh orang tua maupun mentor di layar ponsel.

- **Referensi karakter:** buku panduan akademik kontemporer yang rapi dan mudah dibaca, bukan dasbor SaaS neon atau halaman promosi penuh efek.
- **Tiga prinsip utama:**
  1. **Satu titik fokus per layar:** satu judul utama (`h1`) dan satu tindakan utama (CTA) yang paling jelas.
  2. **Kontras struktural, bukan dekorasi:** bedakan hierarki memakai ukuran huruf, bobot, batas tipis (`--color-muted-border`), dan ruang kosong, bukan tumpukan bayangan atau efek kabur.
  3. **Seragam lintas peran:** halaman publik, siswa, dan mentor memakai font, token warna, komponen `x-portal.*`, dan tata letak `layouts::public` yang sama.
- **Tema resmi:** mode terang (`color-scheme: light`) adalah tema utama untuk seluruh halaman publik dan portal, karena konten bersifat editorial dan dibaca panjang oleh orang tua/siswa. Jangan menambahkan latar gelap default atau tombol pengalih tema gelap tanpa izin merek yang eksplisit.

| Dial | Nilai | Arti di Aqila Persada |
| :--- | :---: | :--- |
| **ENERGY** | `2` (Balanced) | Hangat dan berwibawa lewat blok `deep-violet` yang tegas dan aksen `persada-green` yang hemat, tanpa efek mencolok. |
| **RHYTHM** | `2` (Consistent with breaks) | Konsisten pada kerangka portal (header, nav, konten), bervariasi pada halaman publik antara blok teks editorial, daftar jadwal/tabel, dan kartu katalog. |
| **MOTION** | `1` (Calm) | Hanya umpan balik interaksi (hover, focus, buka/tutup menu/sheet, transisi `wire:navigate`, dan FLIP ringan). Hentikan seluruh gerak non-esensial di `prefers-reduced-motion: reduce`. |

## 2. Token & Aturan Pemakaian Warna Merek

Palet aktif dibatasi pada **2 warna inti merek + 1 aksen fungsional + skala netral ungu-abu**. Semua warna berasal dari blok `@theme` di [app.css](resources/css/app.css).

### 2.1 Token Warna Resmi

| Token Tailwind / CSS | Hex | Peran & Pemakaian Wajib |
| :--- | :--- | :--- |
| `--color-deep-violet` (`deep-violet`) | `#6b2380` | **Warna merek primer.** Header utama, latar blok hero (`x-portal.hero`), tombol aksi utama di portal, tab navigasi aktif, marker peta, dan `theme_color` di `manifest.webmanifest`. |
| `--color-aqila-purple` (`aqila-purple`) | `#a340bf` | **Turunan primer interaktif.** Hover tombol `deep-violet`, avatar inisial di hero, dan fokus batas kartu interaktif (`hover:border-aqila-purple/40`). Jangan dipakai sebagai latar teks kecil putih karena kontrasnya lebih tipis daripada `deep-violet`. |
| `--color-deep-ink` (`deep-ink`) | `#2b1335` | Tepi gelap halus pada blok `deep-violet` dan aksen kontras tinggi di dalam sistem admin. |
| `--color-soft-lavender` (`soft-lavender`) | `#f4e9f7` | **Latar lembut primer.** Latar ikon kartu (`x-portal.card`), pill aktif pada navigasi bawah ponsel, dan latar hover menu dropdown. |
| `--color-persada-green` (`persada-green`) | `#5cbf40` | **Aksen tunggal (CTA & status selesai).** Tombol utama "Pesan Kelas" di header, penanda langkah selesai di `x-portal.stepper`, dan titik indikator status `success`. Gunakan bersama teks gelap `ink-slate` (`#1e1b24`) atau `persada-green-ink`, **bukan** teks putih. |
| `--color-persada-green-ink` (`persada-green-ink`) | `#276318` | **Teks sukses ber-kontras tinggi.** Wajib dipakai untuk label status `success`, eyebrow di atas `light-mint`, dan teks alert berhasil. |
| `--color-light-mint` (`light-mint`) | `#e9f7e4` | Latar lembut status `success`, badge siswa, dan hover tombol `persada-green`. |
| `--color-ink-slate` (`ink-slate`) | `#1e1b24` | Teks utama (`body`), judul kartu, dan latar footer. |
| `--color-lavender-gray` (`lavender-gray`) | `#f8f6fb` | Kanvas latar utama `body.aqila-public` dan `background_color` di `manifest.webmanifest`. |
| `--color-surface-subtle` (`surface-subtle`) | `#f3eff7` | Permukaan sekunder halus (juga menjadi kanvas panel admin Filament). |
| `--color-muted-border` (`muted-border`) | `#dfd9e7` | Garis batas standar kartu, header bagian, garis pemisah menu, dan border dashed empty state. |

### 2.2 Warna Status Semantik

Gunakan warna status hanya untuk menandai **keadaan data nyata** melalui `<x-portal.status-badge>` dan `<x-portal.alert>`.

| Tone | Latar | Garis Batas | Teks | Titik | Arti |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `success` | `bg-light-mint` | `border-persada-green/30` | `text-persada-green-ink` | `bg-persada-green` | Lunas, disetujui, aktif, selesai |
| `warning` | `bg-amber-50` | `border-amber-200` | `text-amber-800` / `amber-900` | `bg-amber-500` | Menunggu pembayaran/verifikasi, kurang bayar |
| `danger` | `bg-rose-50` | `border-rose-200` | `text-rose-700` / `rose-800` | `bg-rose-500` | Ditolak, kedaluwarsa, diblokir, dibatalkan |
| `info` | `bg-sky-50` | `border-sky-200` | `text-sky-800` / `sky-900` | `bg-sky-500` | Informasi proses berjalan, dijadwalkan ulang |
| `violet` | `bg-soft-lavender` | `border-aqila-purple/25` | `text-deep-violet` | `bg-deep-violet` | Status portal khusus (mis. mentor) |
| `neutral` | `bg-slate-100` | `border-muted-border` | `text-ink-slate/80` | `bg-ink-slate/45` | Belum ada data, terkunci, nonaktif |

### 2.3 Aturan Wajib Pemakaian Warna

- **Jatah aksen:** `persada-green` dipakai hanya untuk satu tindakan konversi utama per layar (mis. tombol "Pesan Kelas") dan status `success`. Jangan menyebarkannya ke ikon dekoratif, garis pinggir seluruh kartu, atau teks tautan biasa.
- **Standar kontras (WCAG AA):** teks normal minimal `4.5:1`, teks besar (`>= 18px`) minimal `3:1`. Di atas `deep-violet` gunakan `text-white` atau `text-white/90`; hindari teks abu-abu tipis di atas `soft-lavender` atau `lavender-gray`.
- **Ganti hex liar dengan token:** hindari kode warna langsung seperti `text-[#2f6e1f]`, navy `#1e3a8a`, atau amber `#f59e0b` (di luar tone status `warning`) pada kode baru; gunakan token resmi dari [app.css](resources/css/app.css).
- **Teks dan status:** jangan mengandalkan warna semata untuk membedakan status atau peran. Selalu sertakan label teks yang jelas.

## 3. Tipografi & Skala Huruf

Proyek memuat dua keluarga huruf dari Bunny Fonts melalui [vite.config.js](vite.config.js):

- **Display (`--font-display`):** `Bricolage Grotesque` (bobot `500`, `600`, `700`, `800`). Dipakai otomatis pada `h1`, `h2`, dan `h3` di dalam `body.aqila-public` untuk memberi karakter editorial akademik yang tegas dan hangat.
- **Body & UI (`--font-sans` / `--font-body`):** `Plus Jakarta Sans` (bobot `400`, `500`, `600`, `700`, `800`). Dipakai untuk paragraf, tabel, label form, navigasi, tombol, angka, serta panel admin Filament (`AdminPanelProvider`).

### 3.1 Skala Tipografi

| Peran | Font | Kelas Tailwind Acuan | Line Height & Tracking | Pemakaian |
| :--- | :--- | :--- | :--- | :--- |
| **Judul Hero / Halaman (`h1`)** | Display | `text-2xl sm:text-3xl font-extrabold` | `tracking-tight` | Satu kali per halaman di `x-portal.hero` atau header utama publik. |
| **Judul Seksi (`h2`)** | Display | `text-base sm:text-lg font-extrabold` | `tracking-tight` | Header `x-portal.card` atau judul blok editorial publik. |
| **Subjudul / Empty State (`h3`)** | Display | `text-sm sm:text-base font-extrabold` | normal | Judul `x-portal.empty-state`, judul artikel/cabang di dalam kartu. |
| **Paragraf / Isi** | Sans | `text-sm sm:text-base font-normal` | `leading-relaxed` | Konten blog, deskripsi paket, teks alert, catatan admin. |
| **UI / Tabel / Tombol** | Sans | `text-sm font-medium` atau `font-bold` | normal | Tautan navigasi, sel tabel, tombol aksi utama/sekunder. |
| **Angka KPI / Nominal** | Sans | `text-2xl font-extrabold tabular-nums` | `tracking-tight` | Nilai di `x-portal.kpi`, harga paket, total tagihan, komisi. Wajib `tabular-nums`. |
| **Meta / Label Kecil** | Sans | `text-xs font-medium` (`text-ink-slate/70`) | normal | Tanggal, patokan, hint KPI, keterangan formulir. |
| **Label Status / Badge** | Sans | `text-[11px]` sampai `text-xs font-bold` | `tracking-wide` | Badge status dan label peran di menu profil. |

### 3.2 Disiplin Tipografi

- **Hierarki heading ketat:** satu `h1` per halaman, lalu `h2` untuk bagian, `h3` untuk sub-bagian. Jangan melompat dari `h1` ke `h4`.
- **Angka selalu sejajar:** semua nominal Rupiah, sisa sesi, jarak km, dan waktu hitung mundur wajib memakai `tabular-nums`.
- **Tanpa uppercase berlebihan:** hindari paragraf atau label navigasi huruf kapital semua dengan tracking ekstrem (`tracking-[0.2em]`). Huruf kapital pendek hanya boleh pada badge 1 sampai 2 kata (`uppercase tracking-wide`).
- **Copywriting bersih:** gunakan bahasa Indonesia yang utuh. Jangan memakai karakter em dash dalam teks UI (gunakan koma, titik, titik dua, atau tanda kurung). Jangan memakai emoji sebagai dekorasi di judul, bullet, badge, atau tombol.

## 4. Arsitektur Layout & Navigasi

Seluruh halaman publik, siswa, afiliator, dan mentor menggunakan [public.blade.php](resources/views/layouts/public.blade.php). Jangan membuat layout pengganti tema terpisah (seperti `layouts/home.blade.php`).

### 4.1 Kerangka Halaman

- **Header sticky (`layouts::public`):** latar solid `bg-deep-violet`, tinggi nyaman, tautan utama (`Cabang`, dropdown `Informasi`, menu profil akun dengan inisial dan badge peran), serta 1 tombol utama `Pesan Kelas` (`bg-persada-green text-ink-slate`). Saat di-scroll (`scrolled`), lebarnya mengecil ke `max-w-7xl` dan membulat.
- **Kontainer utama (`main`):**
  - Halaman beranda (`home`): lebar penuh (`w-full flex-1`) dengan setiap seksi mengatur pembatas `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`.
  - Halaman internal publik, booking, pembayaran, siswa, dan mentor: `mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8`.
- **Sub-navigasi portal (desktop `lg:`):**
  - **Siswa & Afiliator:** `<x-student-nav />` berupa bar horizontal `rounded-2xl border-muted-border bg-white p-1.5` dengan item aktif `bg-deep-violet text-white`.
  - **Mentor:** `<x-mentor-nav />` berupa grid 3 kolom `lg:grid-cols-3 lg:gap-2` dengan item aktif `bg-deep-violet text-white`.
  - **Arah penyatuan:** kedua komponen wajib tetap mempertahankan penanda aktif berbasis bentuk dan bobot (`bg-deep-violet text-white font-bold`), `aria-current="page"`, serta target sentuh minimal `44px` (`min-h-11`).
- **Navigasi bawah ponsel (`< lg`):** `<x-mobile-bottom-nav />` menampilkan maksimal 4 tujuan utama + 1 tombol `Lainnya` yang membuka *bottom sheet* (`role="dialog"`, bisa ditutup dengan `Escape`). Pastikan halaman memberi ruang bawah aman (`padding-bottom: calc(5rem + env(safe-area-inset-bottom))`).
- **Panel admin (`/admin`):** tetap memakai Filament v5 dengan palet yang selaras (`--aq-violet`, `--aq-purple`, `--aq-green`, `--aq-canvas: #f3eff7`) dan font `Plus Jakarta Sans` + `Bricolage Grotesque` sebagaimana diatur di [filament-admin-styles.blade.php](resources/views/components/filament-admin-styles.blade.php).

### 4.2 Arah Penyeragaman Navigasi ke Depan

- Setiap tautan navigasi wajib mengarah ke route aktif yang benar-benar ada.
- Kontrol yang belum selesai tidak boleh tampil sebagai tombol mati.
- Tombol WhatsApp mengambang (FAB) hanya muncul pada halaman non-portal agar tidak menutupi tombol aksi atau bottom nav di area siswa/mentor.

## 5. Disiplin Jarak, Radius & Elevasi

### 5.1 Skala Jarak

| Konteks | Kelas Tailwind Standar | Tujuan |
| :--- | :--- | :--- |
| Jarak antar-blok halaman portal | `space-y-6` | Memisahkan hero, nav portal, ringkasan, dan konten utama tanpa terasa longgar berlebihan. |
| Jarak antar-seksi halaman publik | `py-12 sm:py-16` | Memberi jeda baca editorial yang lega antar-topik. |
| Padding dalam kartu/panel | `p-5 sm:p-6` (KPI: `p-4 sm:p-5`) | Menjaga teks tidak menempel ke garis batas pada ponsel. |
| Padding dalam hero portal | `px-5 py-6 sm:px-8 sm:py-7` | Menegaskan pembuka halaman tanpa memakan seluruh layar ponsel. |
| Jarak antar-kartu dalam grid | `gap-4` (daftar besar: `gap-5` atau `gap-6`) | Menjaga ritme sejajar antar kolom. |
| Jarak label dan input formulir | `gap-2` (`[data-flux-field]`) | Mengikat label secara visual dengan field-nya. |
| Target sentuh interaktif minimum | `min-h-11` (`44px`) | Wajib untuk tombol utama, tab navigasi, dan kontrol ponsel. |

### 5.2 Hierarki Border Radius

Jangan membulatkan seluruh elemen menjadi kapsul (`rounded-full`). Pakai radius sesuai peran elemen:

| Elemen | Radius |
| :--- | :--- |
| Blok hero portal (`x-portal.hero`) & bottom sheet atas | `rounded-3xl` / `rounded-t-3xl` |
| Kartu, panel formulir, alert, empty state, kontainer nav | `rounded-2xl` |
| Wadah ikon di dalam kartu, tombol aksi sekunder di form, item nav aktif | `rounded-xl` |
| Input, select, textarea, sub-komponen kecil | `rounded-lg` atau `rounded-xl` (konsisten dalam satu form) |
| Badge status, avatar inisial, tombol CTA header (`Pesan Kelas`), tombol floating | `rounded-full` |

### 5.3 Elevasi & Bayangan

Sebagian besar permukaan duduk datar di atas `lavender-gray` dengan garis batas `border-muted-border`.

- **Datar dengan batas (`shadow-none` / `shadow-xs`):** kartu konten biasa (`x-portal.card`), baris tabel, empty state, input form.
- **Terangkat ringan (`shadow-sm`):** `x-portal.kpi`, `x-portal.hero`, header sticky saat di-scroll.
- **Mengambang (`shadow-lg` / `shadow-xl`):** khusus menu dropdown yang terbuka, *bottom sheet* ponsel, modal Command Palette, toast, dan tombol kembali ke atas.

## 6. Kapan Memakai Tabel vs Kartu

Pemilihan antara tabel dan kartu didasarkan pada **cara pengguna mengambil keputusan**, bukan selera visual.

### 6.1 Matriks Keputusan

| Gunakan **Tabel** (`overflow-x-auto`) jika: | Gunakan **Kartu** (`x-portal.card` / grid) jika: |
| :--- | :--- |
| Pengguna **membandingkan banyak baris** dengan atribut serupa (nominal, tanggal, status). | Setiap item adalah **entitas mandiri** yang perlu dipindai bersama deskripsi, foto, atau beberapa aksi kontekstual. |
| Baris berisi **data numerik sejajar** (`tabular-nums`): tagihan, riwayat komisi afiliator, riwayat pencairan mentor, daftar kelas cabang. | Jumlah item di layar sedikit (1 sampai 6) atau menjadi **titik pilih visual**: katalog paket belajar, daftar cabang, artikel blog, FAQ, ringkasan sesi terdekat. |
| Lebar layar cukup atau tabel berada di dalam pembungkus `overflow-x-auto` dengan kolom pengambil keputusan berada di paling kiri. | Item harus **nyaman diketuk di layar ponsel** tanpa scroll horizontal untuk melakukan aksi langsung (mis. ubah jadwal, batalkan sesi, unggah bukti). |

### 6.2 Penerapan Konkret di Aqila Persada

| Halaman / Konten | Pola Resmi | Alasan |
| :--- | :--- | :--- |
| Daftar paket & tarif (`/pesan`) | Kartu pilihan (grid) | Orang tua memilih satu paket dengan membandingkan jenis, jenjang, sesi, dan harga. |
| Riwayat komisi afiliator (`/siswa/afiliator`) | **Tabel** (`overflow-x-auto`) | Membandingkan kode pesanan, dasar hitung, nominal komisi, dan status pencairan. |
| Riwayat pencairan mentor (`/mentor/payouts`) | **Tabel** (`overflow-x-auto`) | Data finansial berkolom tetap dengan nominal `tabular-nums`. |
| Daftar kelas di cabang (`/mentor/branch`) | **Tabel** (`overflow-x-auto`) | Membandingkan judul kelas, jadwal hari, kuota terisi, dan status persetujuan. |
| Jadwal & sesi siswa/mentor (`/siswa/jadwal`, `/mentor/sessions`) | Kartu daftar vertikal (bukan grid padat) | Setiap sesi memiliki konteks (paket, tanggal, catatan, mentor) dan beberapa tombol aksi langsung. |
| Daftar tagihan (`/siswa/tagihan`) | Kartu baris horizontal responsif | Menampilkan nomor tagihan, badge status, batas bayar/jeda, total, dan tombol bayar yang mudah diketuk di ponsel. |
| Ringkasan metrik portal (`/siswa`, `/mentor`) | `<x-portal.kpi>` (hanya metrik nyata) | Maksimal 4 KPI yang benar-benar terhubung ke query database. |
| Artikel blog & daftar cabang publik | Kartu grid 1/2/3 kolom | Menampilkan thumbnail (`aspect-*` eksplisit), ringkasan singkat, dan tautan baca/pilih. |

### 6.3 Aturan Tabel

- Kolom pertama selalu berisi identitas pengambil keputusan (nomor tagihan, kode pesanan, judul kelas, atau tanggal sesi).
- Nominal uang rata kanan atau sejajar dengan `tabular-nums`.
- Wajib membungkus `<table>` dengan `<div class="overflow-x-auto">`.
- Gunakan kolom status dengan `<x-portal.status-badge>` dan jangan menaruh menu titik tiga tanpa aksi nyata.

## 7. Komponen Inti & Status UI

Gunakan komponen `resources/views/components/portal/*` agar halaman siswa dan mentor tampil seragam:

- `<x-portal.hero>`: pembuka halaman portal dengan `eyebrow`, `roleLabel`, `title` (`h1`), `description`, `initials`, dan slot `actions`.
- `<x-portal.card>`: wadah bagian standar dengan `title`, `description`, `icon`, `accent` opsional (hanya untuk menandai tipe/status penting, bukan hiasan), dan slot `actions`.
- `<x-portal.kpi>`: kartu metrik dengan angka nyata `tabular-nums` dan tautan tujuan nyata (`href`). Dilarang menampilkan angka atau persentase tren rekaan.
- `<x-portal.status-badge>`: satu-satunya komponen badge status lintas portal (mengambil label & tone dari `App\Support\StatusLabel`).
- `<x-portal.alert>`: pemberitahuan semantik (`success`, `warning`, `danger`, `info`, `violet`) dengan `role="alert"` untuk error/peringatan dan `role="status"` untuk info/sukses.
- `<x-portal.empty-state>`: wajib menjelaskan **mengapa kosong** dan **satu tindakan berikutnya** yang mengisi data.
- `<x-portal.stepper>`: alur bertahap nyata (mis. tahapan verifikasi profil/cabang atau pembayaran).
- `<x-portal.icon>`: ikon SVG terkurasi dengan `stroke-width="1.75"` dan `aria-hidden="true"`.

Setiap halaman yang memuat data wajib menyiapkan tiga kondisi: **kosong** (sebab + aksi), **memuat** (`wire:loading` / indikator yang menjelaskan apa yang sedang diproses), dan **error** (pesan jelas + langkah perbaikan).

## 8. Disiplin Gerak & Performa

- **Motion dial `1` (Calm):** utamakan transisi pendek `150ms` sampai `220ms` pada interaksi langsung (hover, focus, dropdown, bottom sheet, `wire:navigate`).
- **Hormat `prefers-reduced-motion`:** seluruh animasi tambahan wajib dibungkus `@media (prefers-reduced-motion: no-preference)` atau dimatikan pada `reduce`.
- **Performa media:** setiap `<img>`, `<video>`, dan `<iframe>` wajib memiliki dimensi atau `aspect-ratio` agar tata letak tidak melompat saat dimuat. Gambar hero publik wajib berupa `<img>` di HTML tanpa `loading="lazy"` dan memakai `fetchpriority="high"`.
- **Peta MapLibre:** bungkus kanvas peta dengan `wire:ignore`, pertahankan kontrol atribusi bawaan MapLibre, dan selalu sediakan fallback teks/input manual bila tile peta gagal dimuat.

### 8.1 Pola Layout, Interaksi & Peta yang Diizinkan

Seluruh pola berikut boleh diterapkan pada halaman publik **selama tetap memakai token warna (`deep-violet`, `persada-green`, netral ungu-abu), font (`Bricolage Grotesque` + `Plus Jakarta Sans`), radius, elevasi, dan mode terang resmi**:

- **Layout & Navigasi:**
  - **Hero Split (2 kolom):** mempertahankan konten, CTA utama, dan gambar hero `<img>` asli tanpa `loading="lazy"` (`fetchpriority="high"`, rasio/dimensi eksplisit).
  - **Info jadwal interaktif (gaya Dynamic Island):** opsional di hero memakai warna token merek, **tanpa** titik `pulse`/`glow` dan tidak mengulang kalimat pada `h1`.
  - **Grid asimetris (bento) berbasis konten:** `lg:col-span-2` hanya boleh dipakai bila kartu tersebut memang memuat isi lebih panjang daripada kartu di sebelahnya.
  - **Editorial 2 kolom + Drawer / Bottom Sheet:** boleh untuk pratinjau format laporan bulanan (kartu datar `border-muted-border`, wajib diberi label **Contoh Format**, tanpa skor atau persen siswa rekaan, `aria-expanded`) serta menu `Lainnya` di ponsel (`role="dialog"`, tutup dengan `Escape`).
  - **Segmented Control + Quick View:** filter mode belajar (`Semua`, `Offline`, `Online`), sakelar `Grid ↔ List`, dan drawer/popup detail singkat program tanpa pindah halaman.
  - **Command Palette (`Ctrl+K` / `Cmd+K`):** pintasan overlay tambahan untuk lompat seksi, cari program/cabang, dan buka WhatsApp, **tanpa** menghapus menu header asli.
  - **FAB WhatsApp:** hanya tampil di halaman non-portal agar tidak menutupi tombol aksi atau `mobile-bottom-nav`.
  - **Status & Utilitas:** Empty State (sebab + 1 tindakan reset), Skeleton hanya untuk proses async nyata (mis. pemuatan tile peta), Toast untuk konfirmasi salin WA/email atau status form, Scroll Snap khusus strip horizontal ponsel, Swipe to Dismiss untuk sheet/toast, dan Stepper hanya jika alurnya memang bertahap.
  - **Form Pendaftaran Cepat:** `Select` jenjang (`TK, SD, SMP, SMA`), `Multi-Select` chips mata pelajaran, dan `Combobox` kecamatan/mode kelas.
- **Elevasi, Blur & Data:**
  - `backdrop-blur` tetap maksimal 1 sampai 2 lapis fungsional (mis. `mobile-bottom-nav`); header tetap solid `bg-deep-violet`.
  - Elevasi halus (`shadow-lg` / `shadow-xl`) khusus elemen mengambang (dropdown, sheet/drawer, toast, modal Command Palette).
  - **Number Ticker:** hanya untuk angka faktual nyata dari query database (`tabular-nums`), tanpa delta persen rekaan.
  - **Marquee:** hanya untuk teks pengumuman aktif dari database (berhenti saat hover, fokus, dan `prefers-reduced-motion`). Testimoni memakai grid editorial statis, carousel manual, atau `scroll-snap` ponsel.
- **Gerak & Interaksi (`MOTION 1`):**
  - Kurva *ease-out* responsif `cubic-bezier(0.23, 1, 0.32, 1)`, durasi `150ms` sampai `220ms` untuk interaksi langsung.
  - Hover **Lift** tipis (`translateY(-2px)` + `hover:border-aqila-purple/40`), press **Squish** (`active:scale-[0.97]`), morph **Expand** (drawer/FAQ/jadwal) & **Copy** (ikon salin ke centang), feedback **Progress** tipis untuk proses loading/langkah.
  - *Stagger reveal* ringan (`IntersectionObserver`), animasi **FLIP** singkat untuk filter dan `Grid ↔ List`, serta `document.startViewTransition` native (dengan fallback biasa dan tidak mengganggu `wire:navigate`).
  - Seluruh gerak non-esensial wajib berhenti saat `prefers-reduced-motion: reduce`.
- **Peta Lokasi (`MapLibre GL JS` + OpenFreeMap):**
  - Gunakan **MapLibre GL JS** langsung (bukan `@mapcn/map` karena proyek memakai Laravel + Livewire + Blade).
  - Style wajib mode terang: `https://tiles.openfreemap.org/styles/liberty` (gratis tanpa API key, tanpa toggle style gelap).
  - Bungkus wadah peta dengan `wire:ignore`, tinggi eksplisit minimal `400px`, urutan koordinat `[longitude, latitude]`.
  - Pertahankan kontrol atribusi bawaan (OpenFreeMap & OpenStreetMap), tambahkan kontrol Zoom, Compass, dan Geolocate, marker berwarna `deep-violet` (`#6b2380`) bertepi putih, popup alamat lengkap (`Jl. Taman Tlogomulyo No.2, Pedurungan Tengah, Kec. Pedurungan, Kota Semarang, Jawa Tengah 50192`) dan tombol `Buka Rute Google Maps`.
  - Wajib sediakan fallback alamat teks dan tautan Google Maps jika tile gagal dimuat. Tandai koordinat sementara dengan komentar `TODO` sampai titik gerbang diverifikasi.
- **Elemen dari Referensi Umum yang Di-skip:**
  - Style di luar editorial akademik (`neumorphism`, `claymorphism`, `skeuomorphism`, `brutalist`, `neubrutalism`, `retroOS`, `minimal mono`, `aurora gradient`, dark mode default).
  - Komponen tidak relevan (`masonry`, `sidebar collapse`, `pull to refresh`, `fly to card`, `sticky add to cart`, `speed dial`, `Context Menu` klik kanan, tombol `Like`/`Follow`, hover `Magnetic`/`Hold`).
  - Efek eksperimental yang mengganggu keterbacaan di ponsel (`stair steps`, `golden spiral`, `iso layers`, `zigzag path`, `radial ring`, `page flip`, `ripple grid`, `depth tunnel`, `paper fold`, `window blinds`, `falling blocks`).

## 9. Daftar Elemen Dekoratif yang Dilarang

Untuk menjaga keseragaman gaya editorial akademik modern dan menghindari tampilan generik hasil AI, elemen berikut **dilarang** digunakan pada halaman baru maupun pembaruan halaman lama:

1. **Gradien default biru-ungu, biru-cyan, atau ungu-pink**, maupun bola cahaya kabur (*radial orb*) di latar belakang halaman.
2. **Grid latar dekoratif** (`.aqila-hero-grid`, garis blueprint, kertas grafik, pola titik berulang) di balik konten. *(Catatan: jika kelas warisan seperti `.aqila-hero-grid` dan `.hero-aurora` masih ditemukan di `app.css`, jangan dipakai lagi dan bersihkan saat refactor.)*
3. **Animasi loop tanpa henti** pada latar atau indikator: aura bergerak (`.hero-aurora::before`), *border beam* (`conic-gradient` berputar), *pulse* atau *glow* dekoratif pada titik status, serta *bounce* berulang. *(Titik di dalam badge hanya boleh menandai status nyata, tanpa glow dan tanpa pulse. Pengecualian marquee pengumuman hanya untuk teks pengumuman aktif dari database dan wajib berhenti saat hover/fokus/`prefers-reduced-motion`.)*
4. **Efek sheen/kilau sapuan pada tombol** (`.aqila-btn-sheen`) dan **spotlight mengikuti kursor** (`.aqila-spotlight`) pada kartu.
5. **Glassmorphism berlebihan:** `backdrop-blur` hanya boleh dipakai pada maksimal 1 sampai 2 lapisan fungsional (mis. bar navigasi bawah ponsel di `mobile-bottom-nav`). Dilarang menerapkannya serentak pada navbar, kartu, modal, dan sidebar.
6. **Garis warna vertikal di sisi kiri kartu** (*colored left stripe*) sebagai hiasan tanpa makna status nyata.
7. **Badge kapsul eyebrow di atas `h1`** yang hanya mengulang kata yang sudah ada di judul utama. (Di `x-portal.hero`, `eyebrow` hanya dipakai jika memuat konteks peran/modul yang berbeda dari judul.)
8. **Ikon AI generik & emoji dekoratif:** hindari ikon sparkle, magic, robot, orb, atau emoji (seperti roket, api, centang hijau) di dalam judul, bullet, badge, dan tombol.
9. **Panah kecil (`->` / panah diagonal) pada setiap tombol** secara otomatis. Gunakan panah hanya bila mengarahkan perpindahan alur yang jelas (mis. CTA utama menuju halaman pemesanan).
10. **Bayangan tebal & radius kapsul seragam:** dilarang memberi `shadow-lg`/`shadow-xl` pada setiap kartu di dalam grid, atau membulatkan seluruh kartu/input menjadi `rounded-full`.
11. **Angka, delta persen, testimoni, logo "Trusted By", dan riwayat aktivitas rekaan:** tampilkan hanya data nyata dari database atau placeholder berlabel **Contoh Format**. *(Jika memakai Number Ticker, angka wajib bersumber dari query database dengan `tabular-nums`.)*
12. **Pola layout template AI:** bento-grid tanpa alasan perbedaan ukuran konten, tiga kolom harga dengan badge "Most Popular" tanpa alasan bisnis, jendela terminal palsu, atau langkah "Cara Kerja" yang dipaksakan selalu 3 kolom bulat.
13. **Em dash dalam copy UI** serta **istilah uang kembali / saldo simpanan** (sesuai aturan bisnis Aqila Persada).
14. **Tema pengganti di luar `DESIGN.md`:** dilarang memakai palet navy `#1e3a8a`, amber `#f59e0b` (di luar tone status `warning`), font `Fraunces`, toggle atau latar dark mode default dari brief terpisah (seperti `doit.md`).

## 10. Checklist Cepat Sebelum Rilis Halaman Baru

- [ ] Memakai `layouts::public`, `x-student-nav` / `x-mentor-nav`, dan komponen `x-portal.*`.
- [ ] Hanya menggunakan token warna dari [app.css](resources/css/app.css); tidak ada hex liar untuk warna status atau merek (`#2f6e1f`, `#1e3a8a`, `#f59e0b`).
- [ ] Menggunakan `Bricolage Grotesque` untuk `h1`-`h3`, `Plus Jakarta Sans` untuk body/UI, dan `tabular-nums` untuk seluruh angka.
- [ ] Nama merek seragam **Bimbel Aqila Semarang** / **Aqila Persada**, keempat jenjang **TK, SD, SMP, SMA** tetap tersedia, dan materi SMP menyebut **penguatan nilai rapor dan kesiapan TKA** (bukan `UN & AKM`).
- [ ] Memilih **tabel** (`overflow-x-auto`) untuk perbandingan data numerik sejajar dan **kartu** untuk entitas mandiri beraksi kontekstual.
- [ ] Target sentuh tombol dan tautan ponsel minimal `44px` (`min-h-11`), tidak ada overflow horizontal di lebar `360px`.
- [ ] State kosong, memuat, dan error tersedia dan menyebutkan sebab serta tindakan berikutnya.
- [ ] Bebas seluruh elemen pada **Bagian 9** (tanpa `.aqila-hero-grid`, `.hero-aurora`, `.aqila-btn-sheen`, `.aqila-spotlight`, *border beam*, marquee testimoni, emoji dekoratif, pulse/glow, `Fraunces`, dark mode default, atau data rekaan).
- [ ] Menggunakan **MapLibre GL JS** + **OpenFreeMap** `liberty` (mode terang), `wire:ignore`, atribusi aktif, fallback manual, koordinat `[longitude, latitude]`, dan tanpa library tambahan (seperti `@mapcn/map` atau `GSAP`).
- [ ] Fokus keyboard terlihat jelas (`focus-visible:ring-2`), seluruh animasi berhenti di `prefers-reduced-motion: reduce`, dan seluruh tombol/tautan memiliki fungsi serta tujuan nyata.