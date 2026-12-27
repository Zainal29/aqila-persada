
=== 1. DATABASE SEEDERS ===

--- \database\seeders\BimbelContentSeeder.php ---
<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\FaqTestimonial;
use App\Models\Package;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use Illuminate\Database\Seeder;

class BimbelContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAnnouncements();
        $this->seedSitePages();
        $this->seedFaqs();
        $this->seedPackages();
        $this->seedPosts();
    }

    private function seedAnnouncements(): void
    {
        Announcement::query()->firstOrCreate(
            ['message' => 'Bimbel Aqila Persada — Belajar jadi mudah, prestasi jadi nyata. Tersedia kelas privat dan reguler untuk jenjang TK, SD, SMP, dan SMA.'],
            [
                'style' => 'info',
                'starts_at' => null,
                'ends_at' => null,
                'is_active' => true,
            ],
        );
    }

    private function seedSitePages(): void
    {
        $pages = [
            [
                'slug' => 'tentang-kami',
                'title' => 'Tentang Bimbel Aqila Persada',
                'is_published' => true,
                'meta_json' => [
                    'description' => 'Mengenal Bimbel Aqila Persada, pilihan les privat dan reguler untuk jenjang TK, SD, SMP, dan SMA beserta daftar mata pelajaran dan alur pendaftaran.',
                ],
                'content' => <<<'HTML'
                <h2>Tentang Bimbel Aqila Persada</h2>
                <p><strong>Aqila</strong> berarti cerdas dan bijak. <strong>Persada</strong> berarti bangunan atau tempat yang tinggi. Bimbel Aqila Persada membantu anak belajar dengan nyaman, memahami materi, dan naik ke level berikutnya.</p>
                <blockquote><p><strong>Belajar jadi mudah, prestasi jadi nyata.</strong></p></blockquote>

                <h3>Keunggulan Kami</h3>
                <ul>
                    <li>Mentor terdekat dari lokasi siswa, sehingga belajar lebih praktis.</li>
                    <li>Pilihan metode belajar: privat atau reguler.</li>
                    <li>Layanan untuk jenjang TK, SD, SMP, dan SMA.</li>
                    <li>Mata pelajaran lengkap, dari calistung sampai persiapan UTBK dan TKA.</li>
                    <li>Pendekatan hangat: anak dipahami dulu, baru diajar.</li>
                </ul>

                <h3>Daftar Mata Pelajaran</h3>
                <ul>
                    <li>Calistung untuk TK dan SD kelas awal</li>
                    <li>Bahasa Inggris</li>
                    <li>Matematika</li>
                    <li>IPA</li>
                    <li>IPS</li>
                    <li>UTBK</li>
                    <li>TKA</li>
                </ul>

                <h3>Alur Pendaftaran</h3>
                <ol>
                    <li>Orang tua menghubungi admin dan menyampaikan jenjang, mata pelajaran, serta kebutuhan anak.</li>
                    <li>Admin menjelaskan pilihan metode privat atau reguler.</li>
                    <li>Dipilihkan mentor atau kelas yang sesuai.</li>
                    <li>Pertemuan pertama berjalan dan mentor mengenali kemampuan anak.</li>
                    <li>Orang tua menerima kabar perkembangan secara berkala.</li>
                </ol>
                HTML,
            ],
            [
                'slug' => 'metode-belajar',
                'title' => 'Metode Belajar Privat dan Reguler',
                'is_published' => true,
                'meta_json' => [
                    'description' => 'Perbandingan lengkap les privat dan les reguler di Bimbel Aqila Persada: perhatian mentor, fleksibilitas jadwal, suasana kelas, dan durasi belajar.',
                ],
                'content' => <<<'HTML'
                <h2>Metode Belajar di Bimbel Aqila Persada</h2>

                <h3>A. Les Privat</h3>
                <p>Satu mentor mendampingi satu siswa atau satu keluarga secara khusus.</p>
                <p><strong>Cocok untuk:</strong></p>
                <ul>
                    <li>Anak yang butuh perhatian penuh atau tertinggal di pelajaran tertentu.</li>
                    <li>Anak yang lebih nyaman belajar sendiri.</li>
                    <li>Siswa dengan target khusus seperti UTBK atau ujian sekolah.</li>
                    <li>Orang tua yang membutuhkan jadwal fleksibel.</li>
                </ul>
                <p><strong>Kelebihan:</strong></p>
                <ul>
                    <li>Materi disesuaikan dengan kemampuan dan kecepatan anak.</li>
                    <li>Jadwal dapat diatur bersama mentor.</li>
                    <li>Anak bebas bertanya tanpa malu.</li>
                    <li>Perkembangan mudah dipantau.</li>
                </ul>
                <p>Informasi teknis: durasi belajar 90 menit per pertemuan dengan frekuensi fleksibel 2–3x per minggu. Lokasi pelaksanaan belajar disesuaikan saat pendaftaran bersama admin.</p>

                <hr>

                <h3>B. Les Reguler</h3>
                <p>Belajar bersama dalam kelas kecil dengan jadwal tetap.</p>
                <p><strong>Cocok untuk:</strong></p>
                <ul>
                    <li>Anak yang senang belajar bersama teman.</li>
                    <li>Siswa yang membutuhkan rutinitas belajar teratur.</li>
                    <li>Orang tua yang mencari biaya lebih terjangkau.</li>
                </ul>
                <p><strong>Kelebihan:</strong></p>
                <ul>
                    <li>Suasana belajar lebih seru dan saling menyemangati.</li>
                    <li>Jadwal tetap membantu anak disiplin.</li>
                    <li>Biaya per anak lebih ringan dibanding privat.</li>
                </ul>
                <p>Informasi teknis: maksimal 8 siswa per kelas untuk jenjang TK, SMP, dan SMA, serta maksimal 10 siswa untuk jenjang SD dengan durasi 90 menit per pertemuan. Jadwal dan lokasi kelas mengikuti cabang aktif yang tersedia.</p>

                <hr>

                <h3>Perbandingan Singkat</h3>
                <ul>
                    <li><strong>Perhatian mentor:</strong> privat penuh untuk satu anak; reguler dibagi dalam kelompok kecil.</li>
                    <li><strong>Jadwal:</strong> privat fleksibel; reguler tetap.</li>
                    <li><strong>Suasana:</strong> privat tenang dan fokus; reguler interaktif.</li>
                    <li><strong>Biaya:</strong> privat umumnya lebih tinggi; reguler lebih terjangkau. Rincian tarif terbaru mengikuti daftar paket aktif atau dapat ditanyakan langsung ke admin.</li>
                </ul>
                HTML,
            ],
            [
                'slug' => 'program-dan-kurikulum',
                'title' => 'Program dan Kurikulum TK–SMA',
                'is_published' => true,
                'meta_json' => [
                    'description' => 'Rincian program dan kurikulum TK–SMA di Bimbel Aqila Persada yang mengikuti Kurikulum Merdeka, pola 3 tahap belajar, hingga persiapan UTBK-SNBT.',
                ],
                'content' => <<<'HTML'
                <h2>Program dan Kurikulum TK–SMA</h2>
                <p>Materi les disusun mengikuti Kurikulum Merdeka agar selaras dengan sekolah, lalu diperdalam sesuai kebutuhan siswa. Satu semester terdiri atas 16 pertemuan efektif untuk frekuensi 1x per minggu selama 4 bulan, atau 32 pertemuan untuk frekuensi 2x per minggu.</p>

                <h3>Prinsip Pembelajaran</h3>
                <ul>
                    <li>Dimulai dari asesmen awal, bukan langsung dari bab pertama.</li>
                    <li>Satu pertemuan memiliki satu tujuan yang jelas.</li>
                    <li>Pola 3 tahap: penjelasan konsep, latihan terbimbing, dan latihan mandiri.</li>
                    <li>Evaluasi singkat di akhir setiap pertemuan dan laporan progres berkala untuk orang tua.</li>
                </ul>

                <h3>Jenjang TK (Usia 4–6 Tahun)</h3>
                <p>Fokus pada kesiapan masuk SD melalui bermain tanpa target nilai angka. Materi mencakup calistung dasar 40%, motorik halus dan kasar 20%, Bahasa Inggris dasar 15%, nilai agama dan karakter 15%, serta sains sederhana dan kreativitas 10%. Evaluasi memakai catatan perkembangan bulanan dengan status belum, mulai, atau sudah mampu. Kelas reguler maksimal 8 anak, 2–3x seminggu selama 90 menit.</p>

                <h3>Jenjang SD (Kelas 1–6)</h3>
                <p>Fase A untuk kelas 1–2 berfokus pada membaca lancar, menulis kalimat, dan operasi hitung dasar. Fase B untuk kelas 3–4 menekankan perkalian-pembagian, pemahaman bacaan, dan dasar IPAS. Fase C untuk kelas 5–6 mencakup pecahan, bangun ruang, soal cerita, serta persiapan ujian dan seleksi masuk SMP. Evaluasi meliputi kuis mingguan, ulangan per bab, laporan bulanan, dan try out kelas 6. Kelas reguler maksimal 10 siswa, 3x seminggu selama 90 menit.</p>

                <h3>Jenjang SMP (Kelas 7–9)</h3>
                <p>Fokus pada penguasaan konsep abstrak dan berpikir logis untuk Matematika, IPA terpadu, Bahasa Indonesia, Bahasa Inggris, dan IPS. Kelas 9 dilengkapi intensif ujian akhir serta seleksi masuk SMA/SMK. Evaluasi berupa kuis per bab, ulangan tengah dan akhir semester, try out semester, dan laporan bulanan berisi analisis kelemahan topik. Kelas reguler maksimal 8 siswa, 3x seminggu selama 90 menit.</p>

                <h3>Jenjang SMA (Kelas 10–12)</h3>
                <p>Kelas 10 menguatkan fondasi lintas mata pelajaran dan menentukan arah minat. Kelas 11–12 mendalami kelompok sains atau sosial serta Bahasa Inggris. Kelas 12 dilengkapi program intensif persiapan UTBK-SNBT sebanyak 16–24 pertemuan meliputi Penalaran Umum, Pengetahuan Kuantitatif, Literasi Bahasa Indonesia, Literasi Bahasa Inggris, Penalaran Matematika, serta try out penuh minimal 4 kali. Kelas reguler maksimal 8 siswa, 3–4x seminggu selama 90 menit.</p>
                HTML,
            ],
        ];

        foreach ($pages as $page) {
            SitePage::query()->firstOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'meta_json' => $page['meta_json'],
                    'is_published' => $page['is_published'],
                    'updated_by' => null,
                ],
            );
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            [
                'sort_order' => 1,
                'title_or_author' => 'Anak saya pemalu, lebih cocok yang mana?',
                'content' => 'Privat biasanya lebih nyaman di awal. Setelah percaya diri, anak bisa mencoba kelas reguler.',
                'is_published' => true,
            ],
            [
                'sort_order' => 2,
                'title_or_author' => 'Jenjang apa saja yang dilayani Bimbel Aqila Persada?',
                'content' => 'Bimbel Aqila Persada melayani jenjang TK usia 4–6 tahun, SD kelas 1–6, SMP kelas 7–9, dan SMA kelas 10–12 dengan pilihan kelas privat maupun reguler.',
                'is_published' => true,
            ],
            [
                'sort_order' => 3,
                'title_or_author' => 'Mata pelajaran apa saja yang tersedia?',
                'content' => 'Mata pelajaran mencakup calistung untuk TK dan SD kelas awal, Bahasa Inggris, Matematika, IPA, IPS, serta persiapan UTBK-SNBT dan TKA.',
                'is_published' => true,
            ],
            [
                'sort_order' => 4,
                'title_or_author' => 'Apa perbedaan les privat dan les reguler?',
                'content' => 'Pada les privat, satu mentor mendampingi satu siswa atau satu keluarga dengan jadwal fleksibel. Pada les reguler, siswa belajar bersama dalam kelompok kecil berisi maksimal 8 anak untuk TK, SMP, dan SMA atau 10 siswa untuk SD dengan jadwal tetap.',
                'is_published' => true,
            ],
            [
                'sort_order' => 5,
                'title_or_author' => 'Berapa durasi dan jumlah pertemuan dalam satu semester?',
                'content' => 'Durasi standar setiap pertemuan adalah 90 menit. Satu semester terdiri atas 16 pertemuan efektif untuk frekuensi 1x per minggu selama 4 bulan, atau 32 pertemuan untuk frekuensi 2x per minggu.',
                'is_published' => true,
            ],
            [
                'sort_order' => 6,
                'title_or_author' => 'Bagaimana alur pendaftaran les?',
                'content' => 'Orang tua cukup menghubungi admin dan menyampaikan jenjang, mata pelajaran, serta kebutuhan anak. Setelah itu admin menjelaskan pilihan kelas privat atau reguler, mencarikan mentor atau kelas yang sesuai, menjadwalkan pertemuan pertama, lalu mengirimkan laporan perkembangan secara berkala.',
                'is_published' => true,
            ],
            [
                'sort_order' => 7,
                'title_or_author' => 'Bisa ganti metode di tengah jalan?',
                'content' => 'Bisa. Detail kebijakan perpindahan metode dapat diperbarui melalui dashboard admin sebelum dipublikasikan.',
                'is_published' => false,
            ],
            [
                'sort_order' => 8,
                'title_or_author' => 'Bagaimana kalau tidak cocok dengan mentornya?',
                'content' => 'Orang tua dapat menyampaikan ke admin untuk dicarikan mentor yang lebih sesuai. Detail kebijakan pergantian mentor dapat diperbarui melalui dashboard admin sebelum dipublikasikan.',
                'is_published' => false,
            ],
            [
                'sort_order' => 9,
                'title_or_author' => 'Berapa biayanya?',
                'content' => 'Rincian biaya kelas privat dan reguler per jenjang dapat diperbarui melalui dashboard admin sebelum dipublikasikan.',
                'is_published' => false,
            ],
            [
                'sort_order' => 10,
                'title_or_author' => 'Apakah ada kelas percobaan?',
                'content' => 'Informasi ketersediaan dan ketentuan kelas percobaan dapat diperbarui melalui dashboard admin sebelum dipublikasikan.',
                'is_published' => false,
            ],
        ];

        foreach ($faqs as $faq) {
            FaqTestimonial::query()->firstOrCreate(
                [
                    'type' => 'faq',
                    'title_or_author' => $faq['title_or_author'],
                ],
                [
                    'role_label' => null,
                    'content' => $faq['content'],
                    'rating' => null,
                    'sort_order' => $faq['sort_order'],
                    'is_published' => $faq['is_published'],
                ],
            );
        }
    }

    private function seedPackages(): void
    {
        $packages = [
            ['name' => 'Privat TK', 'slug' => 'privat-tk', 'class_type' => 'privat', 'grade_level' => 'TK', 'quota_per_class' => 1, 'description' => '2–3x seminggu; kesiapan masuk SD lewat bermain, calistung, motorik halus, doa harian, dan catatan perkembangan bulanan.'],
            ['name' => 'Privat SD', 'slug' => 'privat-sd', 'class_type' => 'privat', 'grade_level' => 'SD', 'quota_per_class' => 1, 'description' => '2–3x seminggu; kelas 1–3 calistung lanjutan dan operasi dasar, kelas 4–6 pendalaman mapel serta persiapan SMP.'],
            ['name' => 'Privat SMP', 'slug' => 'privat-smp', 'class_type' => 'privat', 'grade_level' => 'SMP', 'quota_per_class' => 1, 'description' => '2–3x seminggu; penguasaan konsep, pendampingan tugas dan ulangan, serta intensif seleksi SMA/SMK kelas 9.'],
            ['name' => 'Privat SMA', 'slug' => 'privat-sma', 'class_type' => 'privat', 'grade_level' => 'SMA', 'quota_per_class' => 1, 'description' => '2–3x seminggu; pendalaman mapel pilihan dan persiapan UTBK-SNBT kelas 12.'],
            ['name' => 'Reguler TK', 'slug' => 'reguler-tk', 'class_type' => 'reguler', 'grade_level' => 'TK', 'quota_per_class' => 8, 'description' => '2–3x seminggu; kelas kelompok kecil dengan permainan, lagu, dan cerita tanpa tekanan akademik.'],
            ['name' => 'Reguler SD', 'slug' => 'reguler-sd', 'class_type' => 'reguler', 'grade_level' => 'SD', 'quota_per_class' => 10, 'description' => '3x seminggu; kelas 1–3 dasar dan kelas 4–6 penguatan serta persiapan ujian sekolah dan masuk SMP.'],
            ['name' => 'Reguler SMP', 'slug' => 'reguler-smp', 'class_type' => 'reguler', 'grade_level' => 'SMP', 'quota_per_class' => 8, 'description' => '3x seminggu; pendalaman materi sekolah, pembahasan PR, PTS/PAS, dan try out kelas 9.'],
            ['name' => 'Reguler SMA', 'slug' => 'reguler-sma', 'class_type' => 'reguler', 'grade_level' => 'SMA', 'quota_per_class' => 8, 'description' => '3–4x seminggu; penyesuaian Kurikulum Merdeka, peminatan IPA/IPS, serta intensif UTBK-SNBT kelas 12.'],
        ];

        foreach ($packages as $package) {
            Package::query()->firstOrCreate(
                ['slug' => $package['slug']],
                [
                    'name' => $package['name'],
                    'class_type' => $package['class_type'],
                    'grade_level' => $package['grade_level'],
                    'session_count' => 16,
                    'duration_minutes' => 90,
                    'quota_per_class' => $package['quota_per_class'],
                    'price' => '0.00',
                    'image_path' => null,
                    'description' => $package['description'],
                    'is_active' => false,
                ],
            );
        }
    }

    private function seedPosts(): void
    {
        $author = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'pemilik'))
            ->orderBy('id')
            ->first()
            ?? User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', 'staf_konten'))
                ->orderBy('id')
                ->first();

        if (! $author instanceof User) {
            $this->command?->warn('BimbelContentSeeder: artikel blog dilewati karena belum ada akun ber-role pemilik atau staf_konten.');

            return;
        }

        $posts = [
            [
                'slug' => 'cara-memilih-les-privat-atau-reguler',
                'category' => 'Tips Belajar',
                'title' => 'Cara Memilih Les Privat atau Reguler untuk Anak',
                'excerpt' => 'Bingung memilih les privat atau kelas reguler? Kenali perbedaan jadwal, perhatian mentor, dan suasana belajar untuk jenjang TK hingga SMA.',
                'seo_title' => 'Cara Memilih Les Privat atau Reguler | Bimbel Aqila Persada',
                'seo_description' => 'Panduan memilih les privat atau reguler untuk TK, SD, SMP, dan SMA berdasarkan kebutuhan, jadwal, dan gaya belajar anak.',
                'body' => <<<'HTML'
                <p>Setiap anak punya ritme dan kenyamanan belajar yang berbeda. Di Bimbel Aqila Persada, orang tua bisa memilih kelas privat maupun reguler untuk jenjang TK, SD, SMP, dan SMA dengan durasi standar 90 menit per pertemuan.</p>

                <h2>Kapan Les Privat Lebih Cocok?</h2>
                <p>Pada kelas privat, satu mentor mendampingi satu siswa atau satu keluarga secara khusus. Pilihan ini tepat saat anak:</p>
                <ul>
                    <li>Membutuhkan perhatian penuh atau sedang mengejar materi yang tertinggal.</li>
                    <li>Masih pemalu sehingga lebih nyaman bertanya tanpa rasa canggung.</li>
                    <li>Memiliki target khusus seperti ujian sekolah atau persiapan UTBK-SNBT.</li>
                    <li>Memerlukan jadwal belajar yang fleksibel bersama mentor.</li>
                </ul>

                <h2>Kapan Les Reguler Lebih Pas?</h2>
                <p>Pada kelas reguler, siswa belajar bersama dalam kelompok kecil berisi maksimal 8 anak untuk TK, SMP, dan SMA atau maksimal 10 siswa untuk SD. Pilihan ini cocok bila anak:</p>
                <ul>
                    <li>Bersemangat ketika belajar dan berdiskusi bersama teman sebaya.</li>
                    <li>Membutuhkan rutinitas jadwal tetap agar lebih disiplin.</li>
                    <li>Sudah cukup percaya diri mengikuti arahan di kelas kelompok.</li>
                    <li>Orang tua mengutamakan biaya per anak yang lebih terjangkau.</li>
                </ul>

                <h2>Durasi dan Alur Pendaftaran</h2>
                <p>Satu semester mencakup 16 pertemuan efektif untuk frekuensi 1x per minggu selama 4 bulan, atau 32 pertemuan untuk frekuensi 2x per minggu.</p>
                <ol>
                    <li>Sampaikan jenjang, mata pelajaran, dan kebutuhan belajar anak ke admin.</li>
                    <li>Diskusikan pilihan metode privat atau reguler sesuai kenyamanan anak.</li>
                    <li>Admin memilihkan mentor atau kelas yang cocok untuk pertemuan pertama.</li>
                    <li>Pantau perkembangan anak lewat laporan berkala dari mentor.</li>
                </ol>
                HTML,
            ],
            [
                'slug' => 'panduan-kurikulum-les-tk-sampai-sma',
                'category' => 'Program Belajar',
                'title' => 'Gambaran Program dan Pola Belajar TK–SMA',
                'excerpt' => 'Ringkasan fokus materi, pola 3 tahap belajar, dan evaluasi jenjang TK hingga SMA yang selaras dengan Kurikulum Merdeka.',
                'seo_title' => 'Program dan Pola Belajar TK–SMA | Bimbel Aqila Persada',
                'seo_description' => 'Ringkasan fokus materi, pola 3 tahap belajar, dan evaluasi jenjang TK, SD, SMP, hingga persiapan UTBK-SNBT SMA di Bimbel Aqila Persada.',
                'body' => <<<'HTML'
                <p>Seluruh program di Bimbel Aqila Persada disusun mengikuti Kurikulum Merdeka agar materi les nyambung dengan pelajaran sekolah, lalu disesuaikan kembali dengan kemampuan masing-masing siswa.</p>

                <h2>Pola Belajar di Setiap Pertemuan</h2>
                <p>Pembelajaran tidak langsung dimulai dari bab pertama, melainkan lewat asesmen awal agar mentor mengenali titik berangkat anak. Setiap sesi berfokus pada satu tujuan jelas dengan pola 3 tahap:</p>
                <ol>
                    <li><strong>Penjelasan konsep:</strong> memahami inti materi dengan bahasa yang mudah diikuti.</li>
                    <li><strong>Latihan terbimbing:</strong> mengerjakan soal bersama mentor sambil meluruskan kekeliruan.</li>
                    <li><strong>Latihan mandiri:</strong> menguji pemahaman anak sebelum evaluasi singkat di akhir sesi.</li>
                </ol>

                <h2>Fokus Materi per Jenjang</h2>
                <ul>
                    <li><strong>TK (usia 4–6 tahun):</strong> kesiapan masuk SD lewat bermain tanpa target nilai angka, mencakup calistung dasar 40%, motorik 20%, Bahasa Inggris dasar 15%, nilai agama dan karakter 15%, serta sains sederhana dan kreativitas 10%. Evaluasi memakai catatan perkembangan bulanan dengan status belum, mulai, atau sudah mampu.</li>
                    <li><strong>SD (kelas 1–6):</strong> penguatan membaca lancar dan operasi hitung di Fase A, perkalian-pembagian serta dasar IPAS di Fase B, hingga pecahan, bangun ruang, soal cerita, dan try out kelas 6 di Fase C.</li>
                    <li><strong>SMP (kelas 7–9):</strong> pendalaman konsep Matematika, IPA terpadu, Bahasa Indonesia, Bahasa Inggris, dan IPS, dilengkapi program intensif ujian akhir dan seleksi SMA/SMK untuk kelas 9.</li>
                    <li><strong>SMA (kelas 10–12):</strong> penguatan fondasi kelas 10, pendalaman sains atau sosial di kelas 11–12, serta persiapan UTBK-SNBT sebanyak 16–24 pertemuan dengan try out penuh minimal 4 kali.</li>
                </ul>

                <p>Dengan alur yang terukur dan laporan progres berkala, orang tua dapat mengikuti perkembangan belajar anak secara jelas dari waktu ke waktu.</p>
                HTML,
            ],
        ];

        $publishedAt = now();

        foreach ($posts as $post) {
            Post::query()->firstOrCreate(
                ['slug' => $post['slug']],
                [
                    'author_id' => $author->id,
                    'category' => $post['category'],
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'body' => $post['body'],
                    'thumbnail_path' => null,
                    'seo_title' => $post['seo_title'],
... [dipotong, total 408 baris]

--- \database\seeders\BimbelFoundationSeeder.php ---
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BimbelFoundationSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['pemilik', 'staf_jaga', 'staf_konten', 'siswa', 'mentor', 'afiliator'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $now = now();
        $settings = [
            ['key' => 'distance_correction_factor', 'group' => 'distance', 'value' => '1.3', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'distance_rate_per_km', 'group' => 'distance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'distance_free_radius_km', 'group' => 'distance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'payment_deadline_hours', 'group' => 'payment', 'value' => '2', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'max_open_invoices_per_account', 'group' => 'payment', 'value' => '3', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'duration_warning_percent', 'group' => 'session', 'value' => '75', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'central_bank_account', 'group' => 'payment', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => true],
            ['key' => 'tax_percent', 'group' => 'finance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'affiliate_commission_percent', 'group' => 'commission', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'branch_commission_percent', 'group' => 'commission', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'contact_whatsapp', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'contact_address', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'contact_hours', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'service_areas', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
        ];

        // insertOrIgnore mencegah nilai yang sudah diubah Admin Pusat tertimpa saat seeder dijalankan ulang
        DB::table('settings')->insertOrIgnore(
            array_map(fn (array $row): array => [
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ], $settings)
        );
    }
}

--- \database\seeders\DatabaseSeeder.php ---
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(BimbelFoundationSeeder::class);

        if (! app()->isProduction() && ! User::query()->where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }
    }
}

--- \database\seeders\NotificationTemplateSeeder.php ---
<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use App\Services\NotificationTemplateService;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    /**
     * Isi 10 template notifikasi default (idempoten dan tidak menimpa template yang sudah diubah admin).
     */
    public function run(): void
    {
        foreach ($this->templates() as $template) {
            NotificationTemplate::query()->firstOrCreate(
                ['code' => $template['code']],
                $template,
            );
        }
    }

    /**
     * @return list<array{code: string, channel: string, subject: string|null, body: string, is_active: bool}>
     */
    private function templates(): array
    {
        return [
            [
                'code' => NotificationTemplateService::INVOICE_CREATED_EMAIL,
                'channel' => 'email',
                'subject' => 'Tagihan {invoice_number} - {package_name}',
                'body' => "Halo {nama},\n\nPesanan Anda ({order_code}) untuk paket {package_name} telah dibuat.\nNomor Tagihan: {invoice_number}\nTotal Tagihan: {nominal}\nBatas Pembayaran: {deadline}\n\nSilakan selesaikan pembayaran melalui tautan berikut:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_CREATED_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, tagihan {invoice_number} untuk {package_name} ({order_code}) sebesar {nominal} telah dibuat. Batas bayar: {deadline}. Bayar di: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_PAID_EMAIL,
                'channel' => 'email',
                'subject' => 'Pembayaran Lunas {invoice_number} - {package_name}',
                'body' => "Halo {nama},\n\nPembayaran tagihan {invoice_number} untuk pesanan {order_code} ({package_name}) sebesar {nominal} telah kami terima dan berstatus lunas.\n\nDetail tagihan dan pesanan dapat dilihat di:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_PAID_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, pembayaran tagihan {invoice_number} untuk {package_name} ({order_code}) sebesar {nominal} sudah lunas. Detail: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_EXPIRED_EMAIL,
                'channel' => 'email',
                'subject' => 'Tagihan Kedaluwarsa {invoice_number}',
                'body' => "Halo {nama},\n\nTagihan {invoice_number} untuk pesanan {order_code} ({package_name}) sebesar {nominal} telah melewati batas pembayaran ({deadline}) dan berstatus kedaluwarsa.\n\nJika Anda masih ingin mendaftar, silakan buat pesanan baru melalui website Aqila Persada. Detail tagihan lama:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_EXPIRED_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, tagihan {invoice_number} untuk {package_name} ({order_code}) sebesar {nominal} sudah melewati batas waktu ({deadline}) dan kedaluwarsa. Info: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL,
                'channel' => 'email',
                'subject' => 'Bukti Transfer Kurang Bayar - {invoice_number}',
                'body' => "Halo {nama},\n\nBukti transfer untuk tagihan {invoice_number} ({order_code} - {package_name}) telah diperiksa dengan status kurang bayar.\nNominal Klaim: {claimed_amount}\nNominal Diterima: {verified_amount}\nSisa Tagihan: {remaining_amount}\nCatatan Admin: {admin_note}\nBatas Pembayaran Terbaru: {deadline}\n\nSilakan unggah bukti pelunasan sisa melalui tautan berikut:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, bukti transfer tagihan {invoice_number} berstatus kurang bayar. Diterima: {verified_amount}, sisa: {remaining_amount}. Catatan: {admin_note}. Batas baru: {deadline}. Lanjutkan di: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
                'channel' => 'email',
                'subject' => 'Bukti Transfer Ditolak - {invoice_number}',
                'body' => "Halo {nama},\n\nBukti transfer untuk tagihan {invoice_number} ({order_code} - {package_name}) belum dapat kami verifikasi dan berstatus ditolak.\nNominal Klaim: {claimed_amount}\nCatatan Admin: {admin_note}\nBatas Pembayaran Terbaru: {deadline}\n\nSilakan unggah ulang bukti transfer yang jelas melalui tautan berikut:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, bukti transfer tagihan {invoice_number} ditolak. Catatan: {admin_note}. Batas baru: {deadline}. Unggah ulang di: {payment_url}',
                'is_active' => true,
            ],
        ];
    }
}

=== 2. DATABASE FACTORIES ===

--- \database\factories\UserFactory.php ---
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

=== 3. APP ENUMS ===

--- \app\Enums\InvoiceStatus.php ---
<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Pending = 'pending';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Expired = 'expired';
}

--- \app\Enums\PaymentMethod.php ---
<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Xendit = 'xendit';
    case ManualTransfer = 'manual_transfer';
}

=== 4. APP MODELS ===

--- \app\Models\ActivityLog.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip_address
 * @property CarbonInterface|null $created_at
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id',
        'action',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'subject_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

--- \app\Models\Affiliate.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $user_id
 * @property string $referral_code
 * @property string $bank_name
 * @property string $bank_account_number
 * @property string $bank_account_name
 * @property string $status
 * @property string|null $rejection_reason
 * @property bool $duplicate_account_flag
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 */
class Affiliate extends Model
{
    protected $fillable = [
        'user_id',
        'referral_code',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'status',
        'rejection_reason',
        'duplicate_account_flag',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'duplicate_account_flag' => 'boolean',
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
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<AffiliateCommission, $this>
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }
}

--- \app\Models\AffiliateCommission.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $affiliate_id
 * @property int $order_id
 * @property string $base_net_profit
 * @property string $commission_amount
 * @property string $status
 * @property string|null $transfer_proof_path
 * @property int|null $processed_by
 * @property CarbonInterface|null $paid_at
 */
class AffiliateCommission extends Model
{
    protected $fillable = [
        'affiliate_id',
        'order_id',
        'base_net_profit',
        'commission_amount',
        'status',
        'transfer_proof_path',
        'processed_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'base_net_profit' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}

--- \app\Models\Announcement.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $message
 * @property string $style
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 * @property bool $is_active
 */
class Announcement extends Model
{
    protected $fillable = [
        'message',
        'style',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeCurrentlyActive(Builder $query): void
    {
        $now = now();

        $query
            ->where('is_active', true)
            ->where(function (Builder $subQuery) use ($now): void {
                $subQuery
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $subQuery) use ($now): void {
                $subQuery
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            });
    }
}

--- \app\Models\Branch.php ---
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

--- \app\Models\BranchClass.php ---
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

--- \app\Models\ClassSession.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $order_id
 * @property int|null $mentor_id
 * @property int|null $branch_class_id
 * @property int $session_number
 * @property CarbonInterface $scheduled_at
 * @property string $mentor_response
 * @property string $status
 * @property bool|null $student_present
 * @property string|null $no_show_photo_path
 * @property bool $early_finish_approved_by_parent
 * @property CarbonInterface|null $departed_at
 * @property CarbonInterface|null $arrived_at
 * @property string|null $arrived_lat
 * @property string|null $arrived_lng
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $ended_at
 * @property int|null $actual_minutes
 * @property bool $duration_flagged
 * @property string|null $attendance_note
 */
class ClassSession extends Model
{
    protected $fillable = [
        'order_id',
        'mentor_id',
        'branch_class_id',
        'session_number',
        'scheduled_at',
        'mentor_response',
        'status',
        'student_present',
        'no_show_photo_path',
        'early_finish_approved_by_parent',
        'departed_at',
        'arrived_at',
        'arrived_lat',
        'arrived_lng',
        'started_at',
        'ended_at',
        'actual_minutes',
        'duration_flagged',
        'attendance_note',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'student_present' => 'boolean',
            'early_finish_approved_by_parent' => 'boolean',
            'departed_at' => 'datetime',
            'arrived_at' => 'datetime',
            'arrived_lat' => 'decimal:7',
            'arrived_lng' => 'decimal:7',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_flagged' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return HasMany<SessionTracking, $this>
     */
    public function trackings(): HasMany
    {
        return $this->hasMany(SessionTracking::class);
    }
}

--- \app\Models\Complaint.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $order_id
 * @property int|null $class_session_id
 * @property int $user_id
 * @property string $subject
 * @property string $description
 * @property string $status
 * @property string|null $resolution_action
 * @property string|null $admin_note
 * @property int|null $handled_by
 * @property CarbonInterface|null $resolved_at
 */
class Complaint extends Model
{
    protected $fillable = [
        'order_id',
        'class_session_id',
        'user_id',
        'subject',
        'description',
        'status',
        'resolution_action',
        'admin_note',
        'handled_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}

--- \app\Models\FaqTestimonial.php ---
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $type
 * @property string $title_or_author
 * @property string|null $role_label
 * @property string $content
 * @property int|null $rating
 * @property int $sort_order
 * @property bool $is_published
 */
class FaqTestimonial extends Model
{
    protected $table = 'faqs_testimonials';

    protected $fillable = [
        'type',
        'title_or_author',
        'role_label',
        'content',
        'rating',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }
}

--- \app\Models\Invoice.php ---
<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property InvoiceStatus $status
 * @property CarbonInterface $payment_deadline_at
 * @property CarbonInterface|null $deadline_paused_at
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $expired_at
 */
class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'order_id',
        'student_id',
        'amount',
        'status',
        'payment_deadline_at',
        'deadline_paused_at',
        'paid_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'payment_deadline_at' => 'datetime',
            'deadline_paused_at' => 'datetime',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<ManualTransferProof, $this>
     */
    public function manualProofs(): HasMany
    {
        return $this->hasMany(ManualTransferProof::class);
    }

    public function isPayable(): bool
    {
        return $this->status === InvoiceStatus::Pending
            && $this->deadline_paused_at === null
            && $this->payment_deadline_at->isFuture();
    }
}

--- \app\Models\ManualTransferProof.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $proof_path
 * @property string $claimed_amount
 * @property string|null $verified_amount
 * @property string $status
 * @property string|null $admin_note
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 */
class ManualTransferProof extends Model
{
    protected $fillable = [
        'invoice_id',
        'payment_id',
        'proof_path',
        'claimed_amount',
        'verified_amount',
        'status',
        'admin_note',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'claimed_amount' => 'decimal:2',
            'verified_amount' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

--- \app\Models\Material.php ---
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $package_id
 * @property string $grade_level
 * @property string $title
 * @property string|null $file_path
 * @property string|null $content
 * @property bool $is_published
 */
class Material extends Model
{
    protected $fillable = [
        'package_id',
        'grade_level',
        'title',
        'file_path',
        'content',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}

--- \app\Models\MentorPayout.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $mentor_id
 * @property int|null $class_session_id
 * @property int|null $branch_id
 * @property string $payout_type
 * @property string $amount
 * @property string $status
 * @property string|null $hold_reason
 * @property string|null $transfer_proof_path
 * @property int|null $processed_by
 * @property CarbonInterface|null $paid_at
 */
class MentorPayout extends Model
{
    protected $fillable = [
        'mentor_id',
        'class_session_id',
        'branch_id',
        'payout_type',
        'amount',
        'status',
        'hold_reason',
        'transfer_proof_path',
        'processed_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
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
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}

--- \app\Models\MentorProfile.php ---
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

--- \app\Models\NotificationTemplate.php ---
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $channel
 * @property string|null $subject
 * @property string $body
 * @property bool $is_active
 */
class NotificationTemplate extends Model
{
    protected $fillable = [
        'code',
        'channel',
        'subject',
        'body',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}

--- \app\Models\Order.php ---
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

--- \app\Models\Package.php ---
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

--- \app\Models\Payment.php ---
<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PaymentMethod $method
 * @property string $amount
 * @property string $status
 * @property string|null $external_reference
 * @property array<string, mixed>|null $provider_payload
 * @property CarbonInterface|null $paid_at
 */
class Payment extends Model
{
    protected $fillable = [
        'invoice_id',
        'student_id',
        'method',
        'amount',
        'status',
        'external_reference',
        'provider_payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'provider_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return HasMany<ManualTransferProof, $this>
     */
    public function manualProofs(): HasMany
    {
        return $this->hasMany(ManualTransferProof::class);
    }
}

--- \app\Models\Post.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $author_id
 * @property string|null $category
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $thumbnail_path
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string $status
 * @property CarbonInterface|null $published_at
 */
class Post extends Model
{
    protected $fillable = [
        'author_id',
        'category',
        'title',
        'slug',
        'excerpt',
        'body',
        'thumbnail_path',
        'seo_title',
        'seo_description',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'author_id' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $now = now();

        $query
            ->where('status', 'published')
            ->where(function (Builder $subQuery) use ($now): void {
                $subQuery
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', $now);
            });
    }

    public static function resolveUniqueSlug(?string $slug, string $fallbackTitle, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $slug) !== '' ? (string) $slug : $fallbackTitle);
        $base = $base !== '' ? $base : 'artikel';
        $candidate = $base;
        $counter = 2;

        while (self::slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private static function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = self::query()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}

--- \app\Models\SessionTracking.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $class_session_id
 * @property int $mentor_id
 * @property string $lat
 * @property string $lng
 * @property bool $is_out_of_radius
 * @property CarbonInterface $recorded_at
 * @property CarbonInterface|null $created_at
 */
class SessionTracking extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'class_session_id',
        'mentor_id',
        'lat',
        'lng',
        'is_out_of_radius',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'is_out_of_radius' => 'boolean',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}

--- \app\Models\Setting.php ---
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'value',
        'value_type',
        'is_required_before_launch',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_required_before_launch' => 'boolean',
        ];
    }

    /**
     * Ambil banyak nilai pengaturan sekaligus dalam satu query.
     *
     * @param  list<string>  $keys
     * @return array<string, ?string>
     */
    public static function valuesFor(array $keys): array
    {
        return static::query()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->map(fn (mixed $value): ?string => is_scalar($value) && filled(trim((string) $value)) ? trim((string) $value) : null)
            ->all();
    }

    /**
     * Rapikan nomor WhatsApp Indonesia ke format 628xxxxxxxxx.
     */
    public static function normalizeWhatsappDigits(?string $raw): ?string
    {
        if (! filled($raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match('/^628\d{7,13}$/', $digits) === 1 ? $digits : null;
    }
}

--- \app\Models\SitePage.php ---
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $content
 * @property array<string, mixed>|null $meta_json
 * @property bool $is_published
 * @property int|null $updated_by
 */
class SitePage extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'content',
        'meta_json',
        'is_published',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'is_published' => 'boolean',
            'updated_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public static function resolveUniqueSlug(?string $slug, string $fallbackTitle, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $slug) !== '' ? (string) $slug : $fallbackTitle);
        $base = $base !== '' ? $base : 'halaman';
        $candidate = $base;
        $counter = 2;

        while (self::slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private static function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = self::query()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}

--- \app\Models\SocialAccount.php ---
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $user_id
 * @property string $provider
 * @property string $provider_user_id
 * @property string|null $avatar_url
 */
class SocialAccount extends Model
{
    protected $fillable = [
        'user_id',
        'provider',
        'provider_user_id',
        'avatar_url',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

--- \app\Models\StudentReport.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $order_id
 * @property int $student_id
 * @property int $mentor_id
 * @property string $qr_token
 * @property string $summary
 * @property CarbonInterface $issued_at
 */
class StudentReport extends Model
{
    protected $fillable = [
        'order_id',
        'student_id',
        'mentor_id',
        'qr_token',
        'summary',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}

--- \app\Models\User.php ---
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone_wa
 * @property int $unpaid_fail_count
 * @property CarbonInterface|null $blocked_at
 * @property string|null $blocked_reason
 * @property bool $is_legacy_data
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone_wa', 'unpaid_fail_count', 'blocked_at', 'blocked_reason', 'is_legacy_data'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->isBlocked()
            && $this->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * @return HasOne<MentorProfile, $this>
     */
    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class);
    }

    /**
     * @return HasOne<Affiliate, $this>
     */
    public function affiliate(): HasOne
    {
        return $this->hasOne(Affiliate::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function studentOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'student_id');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'student_id');
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'unpaid_fail_count' => 'integer',
            'blocked_at' => 'datetime',
            'is_legacy_data' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}

=== 5. DATABASE MIGRATIONS (up aja) ===

--- 0001_01_01_000000_create_users_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }
    public 

--- 0001_01_01_000001_create_cache_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }
    public 

--- 0001_01_01_000002_create_jobs_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedSmallInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('connection');
            $table->string('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
            $table->index(['connection', 'queue', 'failed_at']);
        });
    }
    public 

--- 2024_01_01_000000_create_passkeys_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('credential_id')->unique();
            $table->json('credential');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });
    }
    public 

--- 2025_08_14_170933_add_two_factor_columns_to_users_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->after('password')->nullable();
            $table->text('two_factor_recovery_codes')->after('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->after('two_factor_recovery_codes')->nullable();
        });
    }
    public 

--- 2026_12_22_000001_add_bimbel_fields_to_users_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_wa', 30)->nullable()->index()->after('email');
            $table->unsignedTinyInteger('unpaid_fail_count')->default(0)->after('phone_wa');
            $table->timestamp('blocked_at')->nullable()->after('unpaid_fail_count');
            $table->string('blocked_reason')->nullable()->after('blocked_at');
            $table->boolean('is_legacy_data')->default(false)->after('blocked_reason');
        });
    }
    public 

--- 2026_12_22_000002_create_social_accounts_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('provider_user_id');
            $table->string('avatar_url')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_user_id']);
        });
    }
    public 

--- 2026_12_22_000003_create_packages_and_branches_tables.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('class_type', 20); // reguler | privat
            $table->string('grade_level', 30); // TK | SD | SMP
            $table->unsignedSmallInteger('session_count');
            $table->unsignedSmallInteger('duration_minutes')->default(90);
            $table->unsignedSmallInteger('quota_per_class')->nullable();
            $table->decimal('price', 12, 2);
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['class_type', 'grade_level', 'is_active']);
        });
        Schema::create('mentor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('service_type', 20)->default('keduanya'); // reguler | privat | keduanya
            $table->text('bio')->nullable();
            $table->string('address')->nullable();
            $table->decimal('home_lat', 10, 7)->nullable();
            $table->decimal('home_lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('service_radius_km')->default(10);
            $table->string('cv_path')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'service_type']);
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mentor_id')->nullable()->unique()->constrained('mentor_profiles')->nullOnDelete();
            $table->string('name');
            $table->boolean('is_central')->default(false);
            $table->string('address');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->text('schedule_note')->nullable();
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('pending'); // pending | survey | approved | rejected | revoked
            $table->text('rejection_reason')->nullable();
            $table->timestamp('agreement_accepted_at')->nullable();
            $table->timestamp('purple_verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_central', 'status']);
        });
        Schema::create('branch_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('day_schedule', 100);
            $table->unsignedSmallInteger('seat_capacity');
            $table->unsignedSmallInteger('seats_taken')->default(0);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | closed
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'status']);
        });
    }
    public 

--- 2026_12_22_000004_create_orders_and_sessions_tables.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('referral_code', 32)->unique();
            $table->string('bank_name', 60);
            $table->string('bank_account_number', 50);
            $table->string('bank_account_name');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | blocked
            $table->text('rejection_reason')->nullable();
            $table->boolean('duplicate_account_flag')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index('bank_account_number');
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 40)->unique();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->nullOnDelete();
            $table->foreignId('affiliate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('class_type', 20); // reguler | privat
            $table->string('grade_level', 30);
            $table->text('student_address')->nullable();
            $table->decimal('student_lat', 10, 7)->nullable();
            $table->decimal('student_lng', 10, 7)->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedSmallInteger('billable_km')->nullable();
            $table->decimal('base_price', 12, 2);
            $table->decimal('distance_fee', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->unsignedSmallInteger('total_sessions');
            $table->unsignedSmallInteger('remaining_sessions');
            $table->string('status', 30)->default('awaiting_payment'); // awaiting_payment | active | completed | cancelled | expired
            $table->boolean('is_legacy_data')->default(false);
            $table->timestamps();
            $table->index(['student_id', 'status']);
            $table->index(['mentor_id', 'status']);
        });
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->nullOnDelete();
            $table->foreignId('branch_class_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('session_number');
            $table->dateTime('scheduled_at');
            $table->string('mentor_response', 20)->default('pending'); // pending | accepted | rejected | timeout
            $table->string('status', 20)->default('scheduled'); // scheduled | departing | arrived | ongoing | completed | rescheduled | cancelled
            $table->boolean('student_present')->nullable();
            $table->string('no_show_photo_path')->nullable();
            $table->boolean('early_finish_approved_by_parent')->default(false);
            $table->dateTime('departed_at')->nullable();
            $table->dateTime('arrived_at')->nullable();
            $table->decimal('arrived_lat', 10, 7)->nullable();
            $table->decimal('arrived_lng', 10, 7)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->unsignedSmallInteger('actual_minutes')->nullable();
            $table->boolean('duration_flagged')->default(false);
            $table->text('attendance_note')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'session_number']);
            $table->index(['mentor_id', 'scheduled_at']);
            $table->index(['status', 'duration_flagged']);
        });
        Schema::create('session_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('is_out_of_radius')->default(false);
            $table->dateTime('recorded_at');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['class_session_id', 'recorded_at']);
        });
    }
    public 

--- 2026_12_22_000005_create_payments_tables.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('status', 30)->default('pending');
            $table->dateTime('payment_deadline_at');
            $table->dateTime('deadline_paused_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expired_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'payment_deadline_at']);
            $table->index(['student_id', 'status']);
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending | paid | failed | expired
            $table->string('external_reference', 120)->nullable()->unique();
            $table->json('provider_payload')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['invoice_id', 'method', 'status']);
        });
        Schema::create('manual_transfer_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('proof_path');
            $table->decimal('claimed_amount', 12, 2);
            $table->decimal('verified_amount', 12, 2)->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('admin_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }
    public 

--- 2026_12_22_000006_create_operations_and_finance_tables.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('grade_level', 30);
            $table->string('title');
            $table->string('file_path')->nullable();
            $table->longText('content')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
        Schema::create('student_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->restrictOnDelete();
            $table->string('qr_token', 64)->unique();
            $table->text('summary');
            $table->dateTime('issued_at');
            $table->timestamps();
        });
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('subject');
            $table->text('description');
            $table->string('status', 20)->default('open'); // open | reviewing | resolved
            $table->string('resolution_action', 40)->nullable(); // reschedule | manual_admin_support | dismissed
            $table->text('admin_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('base_net_profit', 12, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending | eligible | paid | cancelled
            $table->string('transfer_proof_path')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
        Schema::create('mentor_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->restrictOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payout_type', 30); // teaching | branch_commission
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending | held | paid
            $table->text('hold_reason')->nullable();
            $table->string('transfer_proof_path')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['mentor_id', 'payout_type', 'status']);
        });
        Schema::create('disciplinary_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action_type', 30); // warning | temp_block | close_account
            $table->text('reason');
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }
    public 

--- 2026_12_22_000007_create_cms_and_settings_tables.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('category', 80)->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('thumbnail_path')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('status', 20)->default('draft'); // draft | scheduled | published
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('content');
            $table->json('meta_json')->nullable();
            $table->boolean('is_published')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('faqs_testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // faq | testimonial
            $table->string('title_or_author');
            $table->string('role_label', 80)->nullable();
            $table->text('content');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_published', 'sort_order']);
        });
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_path');
            $table->string('alt_text')->nullable();
            $table->string('disk', 32)->default('public');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('message', 300);
            $table->string('style', 20)->default('info'); // info | warning | promo
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('group', 50)->index();
            $table->text('value')->nullable();
            $table->string('value_type', 20)->default('string'); // string | int | float | bool | json
            $table->boolean('is_required_before_launch')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('channel', 20)->default('whatsapp'); // whatsapp | email
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }
    public 

--- 2026_12_22_080212_create_permission_tables.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        $teams = config('permission.teams');
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';
        throw_if(empty($tableNames), 'Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.');
        throw_if($teams && empty($columnNames['team_foreign_key'] ?? null), 'Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.');
        Schema::create($tableNames['permissions'], static function (Blueprint $table) {
            $table->id(); // permission id
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
        Schema::create($tableNames['roles'], static function (Blueprint $table) use ($teams, $columnNames) {
            $table->id(); // role id
            if ($teams || config('permission.testing')) { // permission.testing is a fix for sqlite testing
                $table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
                $table->index($columnNames['team_foreign_key'], 'roles_team_foreign_key_index');
            }
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            if ($teams || config('permission.testing')) {
                $table->unique([$columnNames['team_foreign_key'], 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });
        Schema::create($tableNames['model_has_permissions'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotPermission, $teams) {
            $table->unsignedBigInteger($pivotPermission);
            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_model_id_model_type_index');
            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($tableNames['permissions'])
                ->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key']);
                $table->index($columnNames['team_foreign_key'], 'model_has_permissions_team_foreign_key_index');
                $table->primary([$columnNames['team_foreign_key'], $pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            } else {
                $table->primary([$pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            }
        });
        Schema::create($tableNames['model_has_roles'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotRole, $teams) {
            $table->unsignedBigInteger($pivotRole);
            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_roles_model_id_model_type_index');
            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($tableNames['roles'])
                ->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key']);
                $table->index($columnNames['team_foreign_key'], 'model_has_roles_team_foreign_key_index');
                $table->primary([$columnNames['team_foreign_key'], $pivotRole, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_roles_role_model_type_primary');
            } else {
                $table->primary([$pivotRole, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_roles_role_model_type_primary');
            }
        });
        Schema::create($tableNames['role_has_permissions'], static function (Blueprint $table) use ($tableNames, $pivotRole, $pivotPermission) {
            $table->unsignedBigInteger($pivotPermission);
            $table->unsignedBigInteger($pivotRole);
            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($tableNames['permissions'])
                ->cascadeOnDelete();
            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($tableNames['roles'])
                ->cascadeOnDelete();
            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });
        app('cache')
            ->store(config('permission.cache.store') != 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }
    public 

--- 2026_12_24_000001_add_google_maps_url_to_branches_table.php ---
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branches', 'google_maps_url')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('google_maps_url', 500)->nullable()->after('lng');
            });
        }
    }
    public 

=== 6. REFERENSI ROLE, PERMISSION & PANEL ACCESS DI app/ ===
\app\Filament\Concerns\HasPanelRoleAccess.php:L14: protected static function currentUserHasAnyRole(array $roles): bool
\app\Filament\Concerns\HasPanelRoleAccess.php:L22: return $user->hasAnyRole($roles);
\app\Filament\Concerns\HasPanelRoleAccess.php:L43: return static::currentUserHasAnyRole(static::viewRoles());
\app\Filament\Concerns\HasPanelRoleAccess.php:L48: return static::currentUserHasAnyRole(static::viewRoles());
\app\Filament\Concerns\HasPanelRoleAccess.php:L53: return static::currentUserHasAnyRole(static::manageRoles());
\app\Filament\Concerns\HasPanelRoleAccess.php:L58: return static::currentUserHasAnyRole(static::manageRoles());
\app\Filament\Concerns\HasPanelRoleAccess.php:L63: return static::currentUserHasAnyRole(static::manageRoles());
\app\Filament\Concerns\HasPanelRoleAccess.php:L68: return static::currentUserHasAnyRole(static::manageRoles());
\app\Filament\Pages\LaunchChecklist.php:L42: return $user->hasAnyRole(['pemilik']);
\app\Filament\Resources\AffiliateCommissions\Actions\AffiliateCommissionActions.php:L168: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\Affiliates\Actions\AffiliateVerificationActions.php:L218: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\Announcements\AnnouncementResource.php:L91: return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Filament\Resources\BranchClasses\Actions\BranchClassVerificationActions.php:L158: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\Branches\Actions\BranchVerificationActions.php:L250: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\Complaints\Actions\ComplaintActions.php:L164: return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Filament\Resources\FaqTestimonials\FaqTestimonialResource.php:L93: return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Filament\Resources\Materials\MaterialResource.php:L101: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\MentorPayouts\Actions\MentorPayoutActions.php:L296: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\MentorProfiles\Actions\MentorVerificationActions.php:L121: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Resources\Posts\PostResource.php:L93: return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Filament\Resources\SitePages\SitePageResource.php:L93: return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Filament\Resources\Users\Actions\UserActions.php:L26: self::syncRoles(),
\app\Filament\Resources\Users\Actions\UserActions.php:L32: public static function syncRoles(): Action
\app\Filament\Resources\Users\Actions\UserActions.php:L34: return Action::make('syncRoles')
\app\Filament\Resources\Users\Actions\UserActions.php:L45: ->options(fn (): array => Role::query()
\app\Filament\Resources\Users\Actions\UserActions.php:L176: return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
\app\Filament\Widgets\AdminContentOverviewWidget.php:L31: && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Filament\Widgets\AdminOperationsOverviewWidget.php:L27: && $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Filament\Widgets\AdminRecentActivityWidget.php:L25: && $user->hasRole('pemilik');
\app\Http\Controllers\Auth\GoogleAuthController.php:L133: Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);
\app\Http\Controllers\Auth\GoogleAuthController.php:L134: $newUser->assignRole('siswa');
\app\Http\Controllers\Auth\GoogleAuthController.php:L155: if ($result->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
\app\Http\Controllers\MentorDocumentController.php:L21: $isOwnerOrStaff = $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Http\Controllers\PayoutProofController.php:L25: $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Http\Controllers\PayoutProofController.php:L44: $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Http\Controllers\SessionNoShowPhotoController.php:L26: $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Models\User.php:L22: use Spatie\Permission\Traits\HasRoles;
\app\Models\User.php:L47: use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;
\app\Models\User.php:L49: public function canAccessPanel(Panel $panel): bool
\app\Models\User.php:L52: && $this->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
\app\Policies\ComplaintPolicy.php:L13: && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa']);
\app\Policies\ComplaintPolicy.php:L23: || $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Policies\ComplaintPolicy.php:L34: && $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Policies\ComplaintPolicy.php:L40: && $user->hasRole('pemilik');
\app\Policies\InvoicePolicy.php:L13: && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa']);
\app\Policies\InvoicePolicy.php:L23: || $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Policies\InvoicePolicy.php:L34: && $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Policies\InvoicePolicy.php:L40: && $user->hasRole('pemilik');
\app\Policies\InvoicePolicy.php:L46: && $user->hasRole('pemilik');
\app\Policies\MaterialPolicy.php:L23: if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
\app\Policies\MaterialPolicy.php:L45: && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Policies\MaterialPolicy.php:L51: && $user->hasAnyRole(['pemilik', 'staf_konten']);
\app\Policies\MaterialPolicy.php:L57: && $user->hasRole('pemilik');
\app\Policies\OrderPolicy.php:L16: && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa', 'mentor']);
\app\Policies\OrderPolicy.php:L26: || $user->hasAnyRole(['pemilik', 'staf_jaga'])
\app\Policies\OrderPolicy.php:L40: if ($order->student_id === $user->id || $user->hasAnyRole(['pemilik', 'staf_jaga'])) {
\app\Policies\OrderPolicy.php:L63: && $user->hasAnyRole(['pemilik', 'staf_jaga']);
\app\Policies\OrderPolicy.php:L69: && $user->hasRole('pemilik');
\app\Policies\OrderPolicy.php:L75: && $user->hasRole('pemilik');
\app\Policies\StudentReportPolicy.php:L17: && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa', 'mentor']);
\app\Policies\StudentReportPolicy.php:L26: if ($user->hasAnyRole(['pemilik', 'staf_jaga'])) {
\app\Policies\StudentReportPolicy.php:L56: if ($user->hasRole('pemilik')) {
\app\Policies\StudentReportPolicy.php:L60: if (! $user->hasRole('mentor')) {
\app\Policies\StudentReportPolicy.php:L73: && $user->hasRole('pemilik');
\app\Policies\StudentReportPolicy.php:L79: && $user->hasRole('pemilik');
\app\Services\AdminOperationsService.php:L148: if ($actor->isBlocked() || ! $actor->hasAnyRole(['pemilik', 'staf_jaga'])) {
\app\Services\AdminSystemService.php:L155: $validRoles = Role::query()
\app\Services\AdminSystemService.php:L182: $locked->syncRoles($cleanRoles);
\app\Services\AdminSystemService.php:L222: if ($actor->isBlocked() || ! $actor->hasRole('pemilik')) {
\app\Services\AdminVerificationService.php:L52: $user->assignRole('mentor');
\app\Services\AdminVerificationService.php:L430: $user->assignRole('afiliator');
\app\Services\AdminVerificationService.php:L534: $user->assignRole('afiliator');
\app\Services\AdminVerificationService.php:L545: if ($actor->isBlocked() || ! $actor->hasRole('pemilik')) {
\app\Services\FinancePayoutService.php:L361: if ($actor->isBlocked() || ! $actor->hasRole('pemilik')) {

=== 7. DAFTAR FILE SERVICES, ACTIONS, SUPPORT, OBSERVERS & FILAMENT RESOURCES ===
--- app\Services ---
  \app\Services\AdminOperationsService.php
  \app\Services\AdminSystemService.php
  \app\Services\AdminVerificationService.php
  \app\Services\BookingService.php
  \app\Services\DistanceService.php
  \app\Services\FinancePayoutService.php
  \app\Services\LaunchReadinessService.php
  \app\Services\MentorOperationsService.php
  \app\Services\NotificationTemplateService.php
  \app\Services\PaymentSettlementService.php
  \app\Services\PublicContentService.php
  \app\Services\ReportQrService.php
  \app\Services\StudentOperationsService.php
  \app\Services\XenditService.php
--- app\Actions ---
  \app\Actions\Fortify\CreateNewUser.php
  \app\Actions\Fortify\ResetUserPassword.php
--- app\Support ---
  \app\Support\SafeHtmlRenderer.php
--- app\Filament\Resources ---
  \app\Filament\Resources\ActivityLogs\ActivityLogResource.php
  \app\Filament\Resources\ActivityLogs\Pages\ListActivityLogs.php
  \app\Filament\Resources\ActivityLogs\Pages\ViewActivityLog.php
  \app\Filament\Resources\ActivityLogs\Schemas\ActivityLogInfolist.php
  \app\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable.php
  \app\Filament\Resources\AffiliateCommissions\Actions\AffiliateCommissionActions.php
  \app\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource.php
  \app\Filament\Resources\AffiliateCommissions\Pages\ListAffiliateCommissions.php
  \app\Filament\Resources\AffiliateCommissions\Pages\ViewAffiliateCommission.php
  \app\Filament\Resources\AffiliateCommissions\Schemas\AffiliateCommissionInfolist.php
  \app\Filament\Resources\AffiliateCommissions\Tables\AffiliateCommissionsTable.php
  \app\Filament\Resources\Affiliates\Actions\AffiliateVerificationActions.php
  \app\Filament\Resources\Affiliates\AffiliateResource.php
  \app\Filament\Resources\Affiliates\Pages\ListAffiliates.php
  \app\Filament\Resources\Affiliates\Pages\ViewAffiliate.php
  \app\Filament\Resources\Affiliates\Schemas\AffiliateInfolist.php
  \app\Filament\Resources\Affiliates\Tables\AffiliatesTable.php
  \app\Filament\Resources\Announcements\AnnouncementResource.php
  \app\Filament\Resources\Announcements\Pages\CreateAnnouncement.php
  \app\Filament\Resources\Announcements\Pages\EditAnnouncement.php
  \app\Filament\Resources\Announcements\Pages\ListAnnouncements.php
  \app\Filament\Resources\Announcements\Schemas\AnnouncementForm.php
  \app\Filament\Resources\Announcements\Tables\AnnouncementsTable.php
  \app\Filament\Resources\BranchClasses\Actions\BranchClassVerificationActions.php
  \app\Filament\Resources\BranchClasses\BranchClassResource.php
  \app\Filament\Resources\BranchClasses\Pages\ListBranchClasses.php
  \app\Filament\Resources\BranchClasses\Pages\ViewBranchClass.php
  \app\Filament\Resources\BranchClasses\Schemas\BranchClassInfolist.php
  \app\Filament\Resources\BranchClasses\Tables\BranchClassesTable.php
  \app\Filament\Resources\Branches\Actions\BranchVerificationActions.php
  \app\Filament\Resources\Branches\BranchResource.php
  \app\Filament\Resources\Branches\Pages\CreateBranch.php
  \app\Filament\Resources\Branches\Pages\EditBranch.php
  \app\Filament\Resources\Branches\Pages\ListBranches.php
  \app\Filament\Resources\Branches\Pages\ViewBranch.php
  \app\Filament\Resources\Branches\Schemas\BranchForm.php
  \app\Filament\Resources\Branches\Schemas\BranchInfolist.php
  \app\Filament\Resources\Branches\Tables\BranchesTable.php
  \app\Filament\Resources\ClassSessions\ClassSessionResource.php
  \app\Filament\Resources\ClassSessions\Pages\ListClassSessions.php
  \app\Filament\Resources\ClassSessions\Pages\ViewClassSession.php
  \app\Filament\Resources\ClassSessions\Schemas\ClassSessionInfolist.php
  \app\Filament\Resources\ClassSessions\Tables\ClassSessionsTable.php
  \app\Filament\Resources\Complaints\Actions\ComplaintActions.php
  \app\Filament\Resources\Complaints\ComplaintResource.php
  \app\Filament\Resources\Complaints\Pages\ListComplaints.php
  \app\Filament\Resources\Complaints\Pages\ViewComplaint.php
  \app\Filament\Resources\Complaints\Schemas\ComplaintInfolist.php
  \app\Filament\Resources\Complaints\Tables\ComplaintsTable.php
  \app\Filament\Resources\FaqTestimonials\FaqTestimonialResource.php
  \app\Filament\Resources\FaqTestimonials\Pages\CreateFaqTestimonial.php
  \app\Filament\Resources\FaqTestimonials\Pages\EditFaqTestimonial.php
  \app\Filament\Resources\FaqTestimonials\Pages\ListFaqTestimonials.php
  \app\Filament\Resources\FaqTestimonials\Schemas\FaqTestimonialForm.php
  \app\Filament\Resources\FaqTestimonials\Tables\FaqTestimonialsTable.php
  \app\Filament\Resources\ManualTransferProofs\Actions\VerificationActions.php
  \app\Filament\Resources\ManualTransferProofs\ManualTransferProofResource.php
  \app\Filament\Resources\ManualTransferProofs\Pages\ListManualTransferProofs.php
  \app\Filament\Resources\ManualTransferProofs\Pages\ViewManualTransferProof.php
  \app\Filament\Resources\ManualTransferProofs\Schemas\ManualTransferProofInfolist.php
  \app\Filament\Resources\ManualTransferProofs\Tables\ManualTransferProofsTable.php
  \app\Filament\Resources\Materials\MaterialResource.php
  \app\Filament\Resources\Materials\Pages\CreateMaterial.php
  \app\Filament\Resources\Materials\Pages\EditMaterial.php
  \app\Filament\Resources\Materials\Pages\ListMaterials.php
  \app\Filament\Resources\Materials\Pages\ViewMaterial.php
  \app\Filament\Resources\Materials\Schemas\MaterialForm.php
  \app\Filament\Resources\Materials\Schemas\MaterialInfolist.php
  \app\Filament\Resources\Materials\Tables\MaterialsTable.php
  \app\Filament\Resources\MentorPayouts\Actions\MentorPayoutActions.php
  \app\Filament\Resources\MentorPayouts\MentorPayoutResource.php
  \app\Filament\Resources\MentorPayouts\Pages\ListMentorPayouts.php
  \app\Filament\Resources\MentorPayouts\Pages\ViewMentorPayout.php
  \app\Filament\Resources\MentorPayouts\Schemas\MentorPayoutInfolist.php
  \app\Filament\Resources\MentorPayouts\Tables\MentorPayoutsTable.php
  \app\Filament\Resources\MentorProfiles\Actions\MentorVerificationActions.php
  \app\Filament\Resources\MentorProfiles\MentorProfileResource.php
  \app\Filament\Resources\MentorProfiles\Pages\ListMentorProfiles.php
  \app\Filament\Resources\MentorProfiles\Pages\ViewMentorProfile.php
  \app\Filament\Resources\MentorProfiles\Schemas\MentorProfileInfolist.php
  \app\Filament\Resources\MentorProfiles\Tables\MentorProfilesTable.php
  \app\Filament\Resources\NotificationTemplates\NotificationTemplateResource.php
  \app\Filament\Resources\NotificationTemplates\Pages\CreateNotificationTemplate.php
  \app\Filament\Resources\NotificationTemplates\Pages\EditNotificationTemplate.php
  \app\Filament\Resources\NotificationTemplates\Pages\ListNotificationTemplates.php
  \app\Filament\Resources\NotificationTemplates\Schemas\NotificationTemplateForm.php
  \app\Filament\Resources\NotificationTemplates\Tables\NotificationTemplatesTable.php
  \app\Filament\Resources\Orders\OrderResource.php
  \app\Filament\Resources\Orders\Pages\ListOrders.php
  \app\Filament\Resources\Orders\Pages\ViewOrder.php
  \app\Filament\Resources\Orders\Schemas\OrderInfolist.php
  \app\Filament\Resources\Orders\Tables\OrdersTable.php
  \app\Filament\Resources\Packages\PackageResource.php
  \app\Filament\Resources\Packages\Pages\CreatePackage.php
  \app\Filament\Resources\Packages\Pages\EditPackage.php
  \app\Filament\Resources\Packages\Pages\ListPackages.php
  \app\Filament\Resources\Packages\Schemas\PackageForm.php
  \app\Filament\Resources\Packages\Tables\PackagesTable.php
  \app\Filament\Resources\Posts\Pages\CreatePost.php
  \app\Filament\Resources\Posts\Pages\EditPost.php
  \app\Filament\Resources\Posts\Pages\ListPosts.php
  \app\Filament\Resources\Posts\PostResource.php
  \app\Filament\Resources\Posts\Schemas\PostForm.php
  \app\Filament\Resources\Posts\Tables\PostsTable.php
  \app\Filament\Resources\Settings\Pages\CreateSetting.php
  \app\Filament\Resources\Settings\Pages\EditSetting.php
  \app\Filament\Resources\Settings\Pages\ListSettings.php
  \app\Filament\Resources\Settings\Schemas\SettingForm.php
  \app\Filament\Resources\Settings\SettingResource.php
  \app\Filament\Resources\Settings\Tables\SettingsTable.php
  \app\Filament\Resources\SitePages\Pages\CreateSitePage.php
  \app\Filament\Resources\SitePages\Pages\EditSitePage.php
  \app\Filament\Resources\SitePages\Pages\ListSitePages.php
  \app\Filament\Resources\SitePages\Schemas\SitePageForm.php
  \app\Filament\Resources\SitePages\SitePageResource.php
  \app\Filament\Resources\SitePages\Tables\SitePagesTable.php
  \app\Filament\Resources\StudentReports\Pages\ListStudentReports.php
  \app\Filament\Resources\StudentReports\Pages\ViewStudentReport.php
  \app\Filament\Resources\StudentReports\Schemas\StudentReportInfolist.php
  \app\Filament\Resources\StudentReports\StudentReportResource.php
  \app\Filament\Resources\StudentReports\Tables\StudentReportsTable.php
  \app\Filament\Resources\Users\Actions\UserActions.php
  \app\Filament\Resources\Users\Pages\ListUsers.php
  \app\Filament\Resources\Users\Pages\ViewUser.php
  \app\Filament\Resources\Users\Schemas\UserInfolist.php
  \app\Filament\Resources\Users\Tables\UsersTable.php
  \app\Filament\Resources\Users\UserResource.php

=== 8. LOCALE, TIMEZONE & AUTH MODEL ===
--- config\app.php ---
L59: | Application Timezone
L62: | Here you may specify the default timezone for your application, which
L68: 'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),
L72: | Application Locale Configuration
L75: | The application locale determines the default locale that will be used
L77: | set to any locale for which you plan to have translation strings.
L81: 'locale' => env('APP_LOCALE', 'id'),
L83: 'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
L85: 'faker_locale' => env('APP_FAKER_LOCALE', 'id_ID'),
--- config\auth.php ---
L67: 'model' => env('AUTH_MODEL', User::class),
--- config\permission.php ---
L48: 'table_names' => [
