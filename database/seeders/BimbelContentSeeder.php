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
                    'seo_description' => $post['seo_description'],
                    'status' => 'published',
                    'published_at' => $publishedAt,
                ],
            );
        }
    }
}
