<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\FaqTestimonial;
use App\Models\Package;
use App\Models\SitePage;
use Illuminate\Database\Seeder;

class BimbelContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAnnouncements();
        $this->seedSitePages();
        $this->seedFaqs();
        $this->seedPackages();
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
                'is_published' => false,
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
                <p>Informasi teknis: [LOKASI: di rumah siswa / online / keduanya], [DURASI per pertemuan], [JUMLAH pertemuan per minggu].</p>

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
                <p>Informasi teknis: [JUMLAH siswa maksimal per kelas], [JADWAL kelas], [LOKASI kelas].</p>

                <hr>

                <h3>Perbandingan Singkat</h3>
                <ul>
                    <li><strong>Perhatian mentor:</strong> privat penuh untuk satu anak; reguler dibagi dalam kelompok kecil.</li>
                    <li><strong>Jadwal:</strong> privat fleksibel; reguler tetap.</li>
                    <li><strong>Suasana:</strong> privat tenang dan fokus; reguler interaktif.</li>
                    <li><strong>Biaya:</strong> privat umumnya lebih tinggi; reguler lebih terjangkau. [ISI HARGA]</li>
                </ul>
                HTML,
            ],
            [
                'slug' => 'program-dan-kurikulum',
                'title' => 'Program dan Kurikulum TK–SMA',
                'is_published' => false,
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
                    'meta_json' => null,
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
                'title_or_author' => 'Bisa ganti metode di tengah jalan?',
                'content' => 'Bisa. [ISI KEBIJAKAN PERPINDAHAN]',
                'is_published' => false,
            ],
            [
                'sort_order' => 3,
                'title_or_author' => 'Bagaimana kalau tidak cocok dengan mentornya?',
                'content' => 'Orang tua bisa menyampaikan ke admin, lalu dicarikan mentor yang lebih sesuai. [ISI KEBIJAKAN]',
                'is_published' => false,
            ],
            [
                'sort_order' => 4,
                'title_or_author' => 'Berapa biayanya?',
                'content' => '[ISI HARGA PRIVAT dan REGULER per jenjang]',
                'is_published' => false,
            ],
            [
                'sort_order' => 5,
                'title_or_author' => 'Apakah ada kelas percobaan?',
                'content' => '[ISI: ada atau tidak]',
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
}
