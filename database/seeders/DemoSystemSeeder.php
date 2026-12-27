<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\FaqTestimonial;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Material;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Post;
use App\Models\SessionTracking;
use App\Models\Setting;
use App\Models\StudentReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSystemSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureDemoProofFiles();

        if (app()->isProduction()) {
            $this->command?->warn('DemoSystemSeeder diblokir di environment production.');

            return;
        }

        $now = CarbonImmutable::now();

        $this->call([
            BimbelFoundationSeeder::class,
            NotificationTemplateSeeder::class,
        ]);

        $users = $this->seedUsers($now);
        $owner = $users['pemilik'];
        $staffOps = $users['staf_jaga'];
        $staffContent = $users['staf_konten'];

        $this->seedSettings($owner);

        // Dipanggil setelah akun pemilik & staf_konten ada agar artikel blog bawaan ikut ter-seed
        $this->call(BimbelContentSeeder::class);

        $packages = $this->seedPackages();
        $this->seedCmsAndMaterials($staffContent, $packages, $now);

        $mentors = $this->seedMentors($users, $owner, $now);
        $branches = $this->seedBranches($mentors, $owner, $now);
        $branchClasses = $this->seedBranchClasses($branches, $packages, $owner, $now);
        $affiliates = $this->seedAffiliates($users, $owner, $now);

        $this->seedOrdersAndWorkflows(
            $users,
            $packages,
            $mentors,
            $branches,
            $branchClasses,
            $affiliates,
            $owner,
            $staffOps,
            $now,
        );

        $this->printSummary();
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(CarbonImmutable $now): array
    {
        $passwordHash = Hash::make('password');

        $definitions = [
            'pemilik' => ['name' => 'Raka Pratama (Pemilik)', 'email' => 'pemilik@demo.aqilapersada.test', 'phone_wa' => '6281200000001', 'role' => 'pemilik'],
            'staf_jaga' => ['name' => 'Dina Marlina (Staf Jaga)', 'email' => 'stafjaga@demo.aqilapersada.test', 'phone_wa' => '6281200000002', 'role' => 'staf_jaga'],
            'staf_konten' => ['name' => 'Fajar Nugroho (Staf Konten)', 'email' => 'stafkonten@demo.aqilapersada.test', 'phone_wa' => '6281200000003', 'role' => 'staf_konten'],
            'mentor1' => ['name' => 'Kak Nisa Wijaya', 'email' => 'mentor1@demo.aqilapersada.test', 'phone_wa' => '6281200000011', 'role' => 'mentor'],
            'mentor2' => ['name' => 'Kak Bagas Saputra', 'email' => 'mentor2@demo.aqilapersada.test', 'phone_wa' => '6281200000012', 'role' => 'mentor'],
            'mentor3' => ['name' => 'Kak Sinta Lestari', 'email' => 'mentor3@demo.aqilapersada.test', 'phone_wa' => '6281200000013', 'role' => 'mentor'],
            'mentor4' => ['name' => 'Calon Mentor Dimas', 'email' => 'mentor4@demo.aqilapersada.test', 'phone_wa' => '6281200000014', 'role' => 'siswa'],
            'mentor5' => ['name' => 'Calon Mentor Tio', 'email' => 'mentor5@demo.aqilapersada.test', 'phone_wa' => '6281200000015', 'role' => 'siswa'],
            'siswa1' => ['name' => 'Budi Santoso (Wali Aira)', 'email' => 'siswa1@demo.aqilapersada.test', 'phone_wa' => '6281200000021', 'role' => 'siswa'],
            'siswa2' => ['name' => 'Siti Rahma (Wali Rafi)', 'email' => 'siswa2@demo.aqilapersada.test', 'phone_wa' => '6281200000022', 'role' => 'siswa'],
            'siswa3' => ['name' => 'Hendra Kusuma (Wali Naufal)', 'email' => 'siswa3@demo.aqilapersada.test', 'phone_wa' => '6281200000023', 'role' => 'siswa'],
            'siswa4' => [
                'name' => 'Rina Oktaviani (Akun Diblokir)',
                'email' => 'siswa4@demo.aqilapersada.test',
                'phone_wa' => '6281200000024',
                'role' => 'siswa',
                'unpaid_fail_count' => 3,
                'blocked_at' => $now->subDays(2),
                'blocked_reason' => 'Gagal bayar 3 kali berturut-turut (data demo).',
            ],
            'afiliator1' => ['name' => 'Andi Kurniawan (Afiliator)', 'email' => 'afiliator1@demo.aqilapersada.test', 'phone_wa' => '6281200000031', 'role' => 'afiliator'],
            'afiliator2' => ['name' => 'Maya Puspita (Calon Afiliator)', 'email' => 'afiliator2@demo.aqilapersada.test', 'phone_wa' => '6281200000032', 'role' => 'siswa'],
            'afiliator3' => ['name' => 'Reza Mahendra (Rekening Duplikat)', 'email' => 'afiliator3@demo.aqilapersada.test', 'phone_wa' => '6281200000033', 'role' => 'siswa'],
            'afiliator4' => ['name' => 'Larasati Dewi (Afiliator Ditolak)', 'email' => 'afiliator4@demo.aqilapersada.test', 'phone_wa' => '6281200000034', 'role' => 'siswa'],
        ];

        $result = [];

        foreach ($definitions as $key => $row) {
            $user = User::query()->where('email', $row['email'])->first();

            if (! $user instanceof User) {
                $user = new User;
                $user->forceFill([
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'phone_wa' => $row['phone_wa'],
                    'email_verified_at' => $now,
                    'password' => $passwordHash,
                    'unpaid_fail_count' => $row['unpaid_fail_count'] ?? 0,
                    'blocked_at' => $row['blocked_at'] ?? null,
                    'blocked_reason' => $row['blocked_reason'] ?? null,
                    'is_legacy_data' => false,
                ]);
                $user->save();
            } else {
                $updates = [];
                if ($user->email_verified_at === null) {
                    $updates['email_verified_at'] = $now;
                }
                if (! filled($user->phone_wa)) {
                    $updates['phone_wa'] = $row['phone_wa'];
                }
                if ($updates !== []) {
                    $user->forceFill($updates)->save();
                }
            }

            if (! $user->hasRole($row['role'])) {
                $user->assignRole($row['role']);
            }

            $result[$key] = $user;
        }

        return $result;
    }

    private function seedSettings(User $owner): void
    {
        $defaults = [
            'distance_rate_per_km' => ['value' => '5000', 'only_if_zero' => true],
            'distance_free_radius_km' => ['value' => '2', 'only_if_zero' => true],
            'central_bank_account' => ['value' => 'BCA 1234567890 a.n. Bimbel Aqila Persada', 'only_if_zero' => false],
            'affiliate_commission_percent' => ['value' => '10', 'only_if_zero' => true],
            'branch_commission_percent' => ['value' => '15', 'only_if_zero' => true],
            'contact_whatsapp' => ['value' => '6281200000001', 'only_if_zero' => false],
            'contact_address' => ['value' => 'Jl. Pandanaran No. 42, Simpang Lima, Semarang', 'only_if_zero' => false],
            'contact_hours' => ['value' => 'Senin–Sabtu, 08.00–20.00 WIB', 'only_if_zero' => false],
            'service_areas' => ['value' => 'Semarang Tengah, Banyumanik, Tembalang, Ngaliyan', 'only_if_zero' => false],
        ];

        foreach ($defaults as $key => $meta) {
            $setting = Setting::query()->where('key', $key)->first();
            if (! $setting instanceof Setting) {
                continue;
            }

            $current = trim((string) ($setting->value ?? ''));
            $isEmpty = $current === '';
            $isZero = $meta['only_if_zero'] && is_numeric($current) && (float) $current == 0.0;

            if ($isEmpty || $isZero) {
                $setting->forceFill([
                    'value' => $meta['value'],
                    'updated_by' => $owner->id,
                ])->save();
            }
        }
    }

    /**
     * @return array<string, Package>
     */
    private function seedPackages(): array
    {
        $catalog = [
            'privat-tk' => ['name' => 'Privat TK', 'class_type' => 'privat', 'grade_level' => 'TK', 'quota_per_class' => 1, 'price' => '960000.00', 'description' => '16 sesi privat 90 menit untuk kesiapan masuk SD dan calistung dasar.'],
            'privat-sd' => ['name' => 'Privat SD', 'class_type' => 'privat', 'grade_level' => 'SD', 'quota_per_class' => 1, 'price' => '1120000.00', 'description' => '16 sesi privat 90 menit untuk penguatan materi SD dan persiapan ujian.'],
            'privat-smp' => ['name' => 'Privat SMP', 'class_type' => 'privat', 'grade_level' => 'SMP', 'quota_per_class' => 1, 'price' => '1280000.00', 'description' => '16 sesi privat 90 menit untuk Matematika, IPA, Bahasa Inggris, dan seleksi SMA.'],
            'privat-sma' => ['name' => 'Privat SMA', 'class_type' => 'privat', 'grade_level' => 'SMA', 'quota_per_class' => 1, 'price' => '1440000.00', 'description' => '16 sesi privat 90 menit untuk pendalaman mapel dan persiapan UTBK-SNBT.'],
            'reguler-tk' => ['name' => 'Reguler TK', 'class_type' => 'reguler', 'grade_level' => 'TK', 'quota_per_class' => 8, 'price' => '480000.00', 'description' => '16 sesi kelas kelompok kecil maksimal 8 anak.'],
            'reguler-sd' => ['name' => 'Reguler SD', 'class_type' => 'reguler', 'grade_level' => 'SD', 'quota_per_class' => 10, 'price' => '560000.00', 'description' => '16 sesi kelas kelompok kecil maksimal 10 siswa.'],
            'reguler-smp' => ['name' => 'Reguler SMP', 'class_type' => 'reguler', 'grade_level' => 'SMP', 'quota_per_class' => 8, 'price' => '640000.00', 'description' => '16 sesi kelas kelompok kecil maksimal 8 siswa.'],
            'reguler-sma' => ['name' => 'Reguler SMA', 'class_type' => 'reguler', 'grade_level' => 'SMA', 'quota_per_class' => 8, 'price' => '720000.00', 'description' => '16 sesi kelas kelompok kecil maksimal 8 siswa.'],
        ];

        $packages = [];

        foreach ($catalog as $slug => $data) {
            $package = Package::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'class_type' => $data['class_type'],
                    'grade_level' => $data['grade_level'],
                    'session_count' => 16,
                    'duration_minutes' => 90,
                    'quota_per_class' => $data['quota_per_class'],
                    'price' => $data['price'],
                    'image_path' => null,
                    'description' => $data['description'],
                    'is_active' => true,
                ],
            );

            if ((float) $package->price <= 0.0 || ! $package->is_active) {
                $package->forceFill([
                    'price' => $data['price'],
                    'is_active' => true,
                ])->save();
            }

            $packages[$slug] = $package;
        }

        return $packages;
    }

    /**
     * @param  array<string, Package>  $packages
     */
    private function seedCmsAndMaterials(User $staffContent, array $packages, CarbonImmutable $now): void
    {
        Announcement::query()->firstOrCreate(
            ['message' => 'Promo Data Demo: Daftarkan cabang mitra dan cek simulasi kode referral afiliator AQILA-DEMO1.'],
            [
                'style' => 'promo',
                'starts_at' => $now->subDays(2),
                'ends_at' => $now->addDays(14),
                'is_active' => true,
            ],
        );

        Announcement::query()->firstOrCreate(
            ['message' => 'Jadwal maintenance simulasi (non-aktif, untuk cek variasi style warning).'],
            [
                'style' => 'warning',
                'starts_at' => null,
                'ends_at' => null,
                'is_active' => false,
            ],
        );

        $testimonials = [
            ['title_or_author' => 'Bunda Aira', 'role_label' => 'Orang Tua Siswa SD', 'content' => 'Sejak les privat di Aqila Persada, nilai pecahan Aira naik dan lebih percaya diri saat ulangan.', 'rating' => 5, 'sort_order' => 1],
            ['title_or_author' => 'Pak Hendro', 'role_label' => 'Orang Tua Siswa SMP', 'content' => 'Laporan progres QR sangat membantu memantau perkembangan belajar setiap akhir sesi.', 'rating' => 5, 'sort_order' => 2],
            ['title_or_author' => 'Ibu Ratna', 'role_label' => 'Orang Tua Siswa TK', 'content' => 'Anak jadi senang belajar membaca karena suasananya santai dan mentornya sabar.', 'rating' => 5, 'sort_order' => 3],
            ['title_or_author' => 'Nadia Putri', 'role_label' => 'Siswa Kelas 12 SMA', 'content' => 'Latihan try out dan pembahasan Penalaran Kuantitatif terasa runtut dan mudah diikuti.', 'rating' => 4, 'sort_order' => 4],
        ];

        foreach ($testimonials as $item) {
            FaqTestimonial::query()->firstOrCreate(
                [
                    'type' => 'testimonial',
                    'title_or_author' => $item['title_or_author'],
                ],
                [
                    'role_label' => $item['role_label'],
                    'content' => $item['content'],
                    'rating' => $item['rating'],
                    'sort_order' => $item['sort_order'],
                    'is_published' => true,
                ],
            );
        }

        Post::query()->firstOrCreate(
            ['slug' => 'draft-persiapan-pts-smp'],
            [
                'author_id' => $staffContent->id,
                'category' => 'Tips Belajar',
                'title' => 'Checklist Persiapan PTS Matematika SMP (Draft)',
                'excerpt' => 'Artikel draft untuk uji workflow review dan publikasi di panel admin.',
                'body' => '<p>Ini contoh artikel berstatus <strong>draft</strong> agar staf konten bisa menguji alur sunting dan terbit.</p>',
                'thumbnail_path' => null,
                'seo_title' => 'Checklist PTS SMP',
                'seo_description' => 'Draft artikel demo persiapan PTS Matematika SMP.',
                'status' => 'draft',
                'published_at' => null,
            ],
        );

        Post::query()->firstOrCreate(
            ['slug' => 'jadwal-try-out-utbk-bulan-depan'],
            [
                'author_id' => $staffContent->id,
                'category' => 'Program Belajar',
                'title' => 'Jadwal Try Out UTBK-SNBT Bulan Depan (Terjadwal)',
                'excerpt' => 'Artikel terjadwal untuk uji filter status scheduled.',
                'body' => '<p>Artikel ini dijadwalkan tayang otomatis dalam 3 hari untuk demo CMS.</p>',
                'thumbnail_path' => null,
                'seo_title' => 'Jadwal Try Out UTBK',
                'seo_description' => 'Artikel terjadwal demo program UTBK-SNBT.',
                'status' => 'scheduled',
                'published_at' => $now->addDays(3),
            ],
        );

        $materials = [
            ['package' => $packages['reguler-tk'], 'grade_level' => 'TK', 'title' => 'Modul Calistung Awal: Mengenal Suku Kata', 'content' => 'Latihan membaca suku kata ba-bi-bu-be-bo dengan kartu gambar.', 'is_published' => true],
            ['package' => $packages['privat-sd'], 'grade_level' => 'SD', 'title' => 'Ringkasan Pecahan dan Desimal Kelas 5', 'content' => 'Konsep pecahan senilai, penjumlahan berbeda penyebut, dan soal cerita.', 'is_published' => true],
            ['package' => $packages['privat-smp'], 'grade_level' => 'SMP', 'title' => 'Aljabar Dasar dan Persamaan Linear Satu Variabel', 'content' => 'Contoh soal bertahap beserta latihan mandiri 15 nomor.', 'is_published' => true],
            ['package' => $packages['privat-sma'], 'grade_level' => 'SMA', 'title' => 'Bank Soal Penalaran Kuantitatif UTBK Paket 1', 'content' => 'Kumpulan soal latihan 20 menit dengan pembahasan ringkas.', 'is_published' => true],
            ['package' => null, 'grade_level' => 'SD', 'title' => 'Draf Modul Bangun Ruang Fase C', 'content' => 'Materi masih dalam penyusunan internal.', 'is_published' => false],
        ];

        foreach ($materials as $material) {
            Material::query()->firstOrCreate(
                ['title' => $material['title']],
                [
                    'package_id' => $material['package']?->id,
                    'grade_level' => $material['grade_level'],
                    'file_path' => null,
                    'content' => $material['content'],
                    'is_published' => $material['is_published'],
                ],
            );
        }
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, MentorProfile>
     */
    private function seedMentors(array $users, User $owner, CarbonImmutable $now): array
    {
        $definitions = [
            'm1' => [
                'user' => $users['mentor1'],
                'service_type' => 'keduanya',
                'bio' => 'Pengajar Matematika dan Calistung berpengalaman 5 tahun untuk TK, SD, dan SMP.',
                'address' => 'Jl. Setiabudi No. 88, Banyumanik, Semarang',
                'home_lat' => '-7.0531000',
                'home_lng' => '110.4316000',
                'service_radius_km' => 12,
                'status' => 'approved',
                'rejection_reason' => null,
                'verified_by' => $owner->id,
                'verified_at' => $now->subDays(30),
            ],
            'm2' => [
                'user' => $users['mentor2'],
                'service_type' => 'privat',
                'bio' => 'Lulusan Pendidikan Fisika, fokus pendampingan SMP dan UTBK SMA.',
                'address' => 'Jl. Prof. Soedarto No. 15, Tembalang, Semarang',
                'home_lat' => '-7.0522000',
                'home_lng' => '110.4408000',
                'service_radius_km' => 15,
                'status' => 'approved',
                'rejection_reason' => null,
                'verified_by' => $owner->id,
                'verified_at' => $now->subDays(22),
            ],
            'm3' => [
                'user' => $users['mentor3'],
                'service_type' => 'reguler',
                'bio' => 'Mentor Bahasa Inggris dan Literasi UTBK untuk kelas kelompok kecil.',
                'address' => 'Jl. Prof. Hamka No. 27, Ngaliyan, Semarang',
                'home_lat' => '-6.9967000',
                'home_lng' => '110.3514000',
                'service_radius_km' => 10,
                'status' => 'approved',
                'rejection_reason' => null,
                'verified_by' => $owner->id,
                'verified_at' => $now->subDays(18),
            ],
            'm4' => [
                'user' => $users['mentor4'],
                'service_type' => 'keduanya',
                'bio' => 'Pendaftar mentor baru (data demo untuk uji tombol Approve / Reject).',
                'address' => 'Jl. Pemuda No. 102, Semarang Tengah',
                'home_lat' => '-6.9825000',
                'home_lng' => '110.4150000',
                'service_radius_km' => 10,
                'status' => 'pending',
                'rejection_reason' => null,
                'verified_by' => null,
                'verified_at' => null,
            ],
            'm5' => [
                'user' => $users['mentor5'],
                'service_type' => 'privat',
                'bio' => 'Pendaftar mentor dengan status ditolak (data demo).',
                'address' => 'Jl. Majapahit No. 55, Pedurungan, Semarang',
                'home_lat' => '-7.0011000',
                'home_lng' => '110.4562000',
                'service_radius_km' => 8,
                'status' => 'rejected',
                'rejection_reason' => 'Berkas CV dan ijazah belum terbaca jelas, silakan unggah ulang.',
                'verified_by' => $owner->id,
                'verified_at' => $now->subDays(5),
            ],
        ];

        $mentors = [];

        foreach ($definitions as $key => $row) {
            $user = $row['user'];
            unset($row['user']);

            $mentors[$key] = MentorProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    ...$row,
                    'cv_path' => null,
                    'certificate_path' => null,
                ],
            );
        }

        return $mentors;
    }

    /**
     * @param  array<string, MentorProfile>  $mentors
     * @return array<string, Branch>
     */
    private function seedBranches(array $mentors, User $owner, CarbonImmutable $now): array
    {
        $central = Branch::query()->firstOrCreate(
            ['name' => 'Cabang Pusat Simpang Lima', 'is_central' => true],
            [
                'mentor_id' => null,
                'address' => 'Jl. Pandanaran No. 42, Simpang Lima, Semarang',
                'lat' => '-6.9904000',
                'lng' => '110.4229000',
                'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-6.9904000,110.4229000',
                'capacity' => 30,
                'schedule_note' => 'Buka Senin–Sabtu 08.00–20.00 WIB. Ruang ber-AC dan area tunggu orang tua.',
                'photos' => [],
                'status' => 'approved',
                'rejection_reason' => null,
                'agreement_accepted_at' => $now->subDays(60),
                'purple_verified_at' => $now->subDays(60),
                'verified_by' => $owner->id,
            ],
        );

        $banyumanik = Branch::query()->firstOrCreate(
            ['mentor_id' => $mentors['m1']->id],
            [
                'name' => 'Cabang Mitra Banyumanik',
                'is_central' => false,
                'address' => 'Jl. Setiabudi No. 88, Banyumanik, Semarang',
                'lat' => '-7.0531000',
                'lng' => '110.4316000',
                'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-7.0531000,110.4316000',
                'capacity' => 16,
                'schedule_note' => 'Kelas sore Selasa–Sabtu 15.00–19.30 WIB.',
                'photos' => [],
                'status' => 'approved',
                'rejection_reason' => null,
                'agreement_accepted_at' => $now->subDays(28),
                'purple_verified_at' => $now->subDays(25),
                'verified_by' => $owner->id,
            ],
        );

        $tembalang = Branch::query()->firstOrCreate(
            ['mentor_id' => $mentors['m2']->id],
            [
                'name' => 'Cabang Mitra Tembalang (Tahap Survei)',
                'is_central' => false,
                'address' => 'Jl. Prof. Soedarto No. 15, Tembalang, Semarang',
                'lat' => '-7.0522000',
                'lng' => '110.4408000',
                'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-7.0522000,110.4408000',
                'capacity' => 12,
                'schedule_note' => 'Menunggu survei lapangan admin.',
                'photos' => [],
                'status' => 'survey',
                'rejection_reason' => null,
                'agreement_accepted_at' => $now->subDays(6),
                'purple_verified_at' => null,
                'verified_by' => null,
            ],
        );

        $ngaliyan = Branch::query()->firstOrCreate(
            ['mentor_id' => $mentors['m3']->id],
            [
                'name' => 'Cabang Mitra Ngaliyan (Pending)',
                'is_central' => false,
                'address' => 'Jl. Prof. Hamka No. 27, Ngaliyan, Semarang',
                'lat' => '-6.9967000',
                'lng' => '110.3514000',
                'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-6.9967000,110.3514000',
                'capacity' => 10,
                'schedule_note' => 'Pengajuan cabang mitra baru untuk demo approval.',
                'photos' => [],
                'status' => 'pending',
                'rejection_reason' => null,
                'agreement_accepted_at' => $now->subDays(2),
                'purple_verified_at' => null,
                'verified_by' => null,
            ],
        );

        return [
            'central' => $central,
            'banyumanik' => $banyumanik,
            'tembalang' => $tembalang,
            'ngaliyan' => $ngaliyan,
        ];
    }

    /**
     * @param  array<string, Branch>  $branches
     * @param  array<string, Package>  $packages
     * @return array<string, BranchClass>
     */
    private function seedBranchClasses(array $branches, array $packages, User $owner, CarbonImmutable $now): array
    {
        $definitions = [
            'pusat-sd' => ['branch' => $branches['central'], 'package' => $packages['reguler-sd'], 'title' => 'Reguler SD Kelas 4–6 Sore', 'day_schedule' => 'Senin, Rabu, Jumat 15.30–17.00', 'seat_capacity' => 10, 'seats_taken' => 4, 'status' => 'approved', 'rejection_reason' => null, 'approved_by' => $owner->id, 'approved_at' => $now->subDays(45)],
            'pusat-smp' => ['branch' => $branches['central'], 'package' => $packages['reguler-smp'], 'title' => 'Reguler SMP Matematika & IPA', 'day_schedule' => 'Selasa, Kamis 16.00–17.30', 'seat_capacity' => 8, 'seats_taken' => 3, 'status' => 'approved', 'rejection_reason' => null, 'approved_by' => $owner->id, 'approved_at' => $now->subDays(40)],
            'pusat-sma' => ['branch' => $branches['central'], 'package' => $packages['reguler-sma'], 'title' => 'Reguler SMA Intensif UTBK', 'day_schedule' => 'Rabu, Sabtu 18.00–19.30', 'seat_capacity' => 8, 'seats_taken' => 2, 'status' => 'approved', 'rejection_reason' => null, 'approved_by' => $owner->id, 'approved_at' => $now->subDays(35)],
            'banyumanik-tk' => ['branch' => $branches['banyumanik'], 'package' => $packages['reguler-tk'], 'title' => 'Reguler TK Calistung Ceria', 'day_schedule' => 'Selasa, Kamis 15.00–16.30', 'seat_capacity' => 8, 'seats_taken' => 2, 'status' => 'approved', 'rejection_reason' => null, 'approved_by' => $owner->id, 'approved_at' => $now->subDays(20)],
            'banyumanik-sd-pending' => ['branch' => $branches['banyumanik'], 'package' => $packages['reguler-sd'], 'title' => 'Reguler SD Fase A (Menunggu Approval)', 'day_schedule' => 'Senin, Rabu 15.00–16.30', 'seat_capacity' => 10, 'seats_taken' => 0, 'status' => 'pending', 'rejection_reason' => null, 'approved_by' => null, 'approved_at' => null],
            'banyumanik-smp-closed' => ['branch' => $branches['banyumanik'], 'package' => $packages['reguler-smp'], 'title' => 'Reguler SMP Intensif Ujian (Penuh)', 'day_schedule' => 'Jumat, Sabtu 16.00–17.30', 'seat_capacity' => 8, 'seats_taken' => 8, 'status' => 'closed', 'rejection_reason' => null, 'approved_by' => $owner->id, 'approved_at' => $now->subDays(50)],
            'ngaliyan-sd-rejected' => ['branch' => $branches['ngaliyan'], 'package' => $packages['reguler-sd'], 'title' => 'Reguler SD Kelas 1–3 (Ditolak)', 'day_schedule' => 'Sabtu 09.00–10.30', 'seat_capacity' => 10, 'seats_taken' => 0, 'status' => 'rejected', 'rejection_reason' => 'Cabang belum lolos survei sehingga kelas belum dapat dibuka.', 'approved_by' => $owner->id, 'approved_at' => $now->subDays(1)],
        ];

        $classes = [];

        foreach ($definitions as $key => $row) {
            $classes[$key] = BranchClass::query()->firstOrCreate(
                [
                    'branch_id' => $row['branch']->id,
                    'title' => $row['title'],
                ],
                [
                    'package_id' => $row['package']->id,
                    'day_schedule' => $row['day_schedule'],
                    'seat_capacity' => $row['seat_capacity'],
                    'seats_taken' => $row['seats_taken'],
                    'status' => $row['status'],
                    'rejection_reason' => $row['rejection_reason'],
                    'approved_by' => $row['approved_by'],
                    'approved_at' => $row['approved_at'],
                ],
            );
        }

        return $classes;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, Affiliate>
     */
    private function seedAffiliates(array $users, User $owner, CarbonImmutable $now): array
    {
        $definitions = [
            'a1' => [
                'user' => $users['afiliator1'],
                'referral_code' => 'AQILA-DEMO1',
                'bank_name' => 'BCA',
                'bank_account_number' => '8800112233',
                'bank_account_name' => 'Andi Kurniawan',
                'status' => 'approved',
                'rejection_reason' => null,
                'duplicate_account_flag' => false,
                'verified_by' => $owner->id,
                'verified_at' => $now->subDays(28),
            ],
            'a2' => [
                'user' => $users['afiliator2'],
                'referral_code' => 'AQILA-DEMO2',
                'bank_name' => 'BRI',
                'bank_account_number' => '005511223344',
                'bank_account_name' => 'Maya Puspita',
                'status' => 'pending',
                'rejection_reason' => null,
                'duplicate_account_flag' => false,
                'verified_by' => null,
                'verified_at' => null,
            ],
            'a3' => [
                'user' => $users['afiliator3'],
                'referral_code' => 'AQILA-DEMO3',
                'bank_name' => 'BCA',
                'bank_account_number' => '8800112233',
                'bank_account_name' => 'Reza Mahendra',
                'status' => 'pending',
                'rejection_reason' => null,
                'duplicate_account_flag' => true,
                'verified_by' => null,
                'verified_at' => null,
            ],
            'a4' => [
                'user' => $users['afiliator4'],
                'referral_code' => 'AQILA-DEMO4',
                'bank_name' => 'Mandiri',
                'bank_account_number' => '1350011223344',
                'bank_account_name' => 'Larasati Dewi',
                'status' => 'rejected',
                'rejection_reason' => 'Nama pemilik rekening tidak sesuai data akun.',
                'duplicate_account_flag' => false,
                'verified_by' => $owner->id,
                'verified_at' => $now->subDays(4),
            ],
        ];

        $affiliates = [];

        foreach ($definitions as $key => $row) {
            $user = $row['user'];
            unset($row['user']);

            $affiliates[$key] = Affiliate::query()->firstOrCreate(
                ['user_id' => $user->id],
                $row,
            );
        }

        return $affiliates;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Package>  $packages
     * @param  array<string, MentorProfile>  $mentors
     * @param  array<string, Branch>  $branches
     * @param  array<string, BranchClass>  $branchClasses
     * @param  array<string, Affiliate>  $affiliates
     */
    private function seedOrdersAndWorkflows(
        array $users,
        array $packages,
        array $mentors,
        array $branches,
        array $branchClasses,
        array $affiliates,
        User $owner,
        User $staffOps,
        CarbonImmutable $now,
    ): void {
        // 1. Privat SD aktif (Afiliasi eligible, sesi lengkap: completed, flagged, ongoing, departing + GPS, scheduled accepted, scheduled pending)
        $ord1 = $this->upsertOrder('ORD-DEMO-001', [
            'student_id' => $users['siswa1']->id,
            'package_id' => $packages['privat-sd']->id,
            'branch_id' => $branches['banyumanik']->id,
            'branch_class_id' => null,
            'mentor_id' => $mentors['m1']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'privat',
            'grade_level' => 'SD',
            'student_address' => 'Jl. Tirto Agung No. 19, Banyumanik, Semarang',
            'student_lat' => '-7.0608000',
            'student_lng' => '110.4281000',
            'distance_km' => '4.20',
            'billable_km' => 3,
            'base_price' => '1120000.00',
            'distance_fee' => '15000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1135000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 14,
            'status' => 'active',
        ]);
        $inv1 = $this->upsertInvoice('INV-DEMO-001', $ord1, InvoiceStatus::Paid, $now->subDays(12), $now->subDays(12)->addHours(2));
        $this->upsertPayment($inv1, PaymentMethod::Xendit, 'paid', 'DEMO-XENDIT-ORD-DEMO-001', $now->subDays(12));

        $s1_1 = $this->upsertSession($ord1, 1, [
            'mentor_id' => $mentors['m1']->id,
            'scheduled_at' => $now->subDays(8)->setTime(15, 30),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => true,
            'departed_at' => $now->subDays(8)->setTime(15, 5),
            'arrived_at' => $now->subDays(8)->setTime(15, 25),
            'arrived_lat' => '-7.0608000',
            'arrived_lng' => '110.4281000',
            'started_at' => $now->subDays(8)->setTime(15, 30),
            'ended_at' => $now->subDays(8)->setTime(17, 0),
            'actual_minutes' => 90,
            'duration_flagged' => false,
            'attendance_note' => 'Siswa aktif mengerjakan latihan pecahan.',
        ]);
        $s1_2 = $this->upsertSession($ord1, 2, [
            'mentor_id' => $mentors['m1']->id,
            'scheduled_at' => $now->subDays(5)->setTime(15, 30),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => true,
            'departed_at' => $now->subDays(5)->setTime(15, 10),
            'arrived_at' => $now->subDays(5)->setTime(15, 28),
            'arrived_lat' => '-7.0608000',
            'arrived_lng' => '110.4281000',
            'started_at' => $now->subDays(5)->setTime(15, 30),
            'ended_at' => $now->subDays(5)->setTime(16, 15),
            'actual_minutes' => 45,
            'duration_flagged' => true,
            'attendance_note' => 'Durasi kurang dari standar 75% (demo flag durasi).',
        ]);
        $this->upsertSession($ord1, 3, [
            'mentor_id' => $mentors['m1']->id,
            'scheduled_at' => $now->subMinutes(35),
            'mentor_response' => 'accepted',
            'status' => 'ongoing',
            'student_present' => true,
            'departed_at' => $now->subMinutes(60),
            'arrived_at' => $now->subMinutes(40),
            'arrived_lat' => '-7.0608000',
            'arrived_lng' => '110.4281000',
            'started_at' => $now->subMinutes(35),
            'attendance_note' => 'Sesi lagi berlangsung.',
        ]);
        $s1_4 = $this->upsertSession($ord1, 4, [
            'mentor_id' => $mentors['m1']->id,
            'scheduled_at' => $now->addMinutes(25),
            'mentor_response' => 'accepted',
            'status' => 'departing',
            'departed_at' => $now->subMinutes(12),
            'attendance_note' => 'Mentor dalam perjalanan menuju rumah siswa.',
        ]);
        $this->upsertSession($ord1, 5, [
            'mentor_id' => $mentors['m1']->id,
            'scheduled_at' => $now->addDays(2)->setTime(15, 30),
            'mentor_response' => 'accepted',
            'status' => 'scheduled',
        ]);
        $this->upsertSession($ord1, 6, [
            'mentor_id' => $mentors['m1']->id,
            'scheduled_at' => $now->addDays(4)->setTime(15, 30),
            'mentor_response' => 'pending',
            'status' => 'scheduled',
        ]);

        if (! SessionTracking::query()->where('class_session_id', $s1_4->id)->exists()) {
            $points = [
                ['lat' => '-7.0531000', 'lng' => '110.4316000', 'out' => false, 'min' => 12],
                ['lat' => '-7.0565000', 'lng' => '110.4301000', 'out' => false, 'min' => 8],
                ['lat' => '-7.0592000', 'lng' => '110.4289000', 'out' => false, 'min' => 4],
                ['lat' => '-7.0725000', 'lng' => '110.4150000', 'out' => true, 'min' => 1],
            ];
            foreach ($points as $pt) {
                SessionTracking::query()->create([
                    'class_session_id' => $s1_4->id,
                    'mentor_id' => $mentors['m1']->id,
                    'lat' => $pt['lat'],
                    'lng' => $pt['lng'],
                    'is_out_of_radius' => $pt['out'],
                    'recorded_at' => $now->subMinutes($pt['min']),
                ]);
            }
        }

        AffiliateCommission::query()->firstOrCreate(
            ['order_id' => $ord1->id],
            [
                'affiliate_id' => $affiliates['a1']->id,
                'base_net_profit' => '600000.00',
                'commission_amount' => '60000.00',
                'status' => 'eligible',
                'transfer_proof_path' => null,
                'processed_by' => null,
                'paid_at' => null,
            ],
        );

        MentorPayout::query()->firstOrCreate(
            ['mentor_id' => $mentors['m1']->id, 'class_session_id' => $s1_1->id, 'payout_type' => 'teaching'],
            [
                'branch_id' => null,
                'amount' => '45000.00',
                'status' => 'pending',
                'hold_reason' => null,
                'transfer_proof_path' => null,
                'processed_by' => null,
                'paid_at' => null,
            ],
        );

        MentorPayout::query()->firstOrCreate(
            ['mentor_id' => $mentors['m1']->id, 'class_session_id' => $s1_2->id, 'payout_type' => 'teaching'],
            [
                'branch_id' => null,
                'amount' => '45000.00',
                'status' => 'held',
                'hold_reason' => 'Ditahan otomatis: durasi sesi hanya 45 menit dari standar 90 menit.',
                'transfer_proof_path' => null,
                'processed_by' => $owner->id,
                'paid_at' => null,
            ],
        );

        Complaint::query()->firstOrCreate(
            ['order_id' => $ord1->id, 'subject' => 'Durasi pertemuan ke-2 terasa terlalu singkat'],
            [
                'class_session_id' => $s1_2->id,
                'user_id' => $users['siswa1']->id,
                'description' => 'Pertemuan ke-2 selesai lebih awal sekitar 45 menit karena hujan deras.',
                'status' => 'resolved',
                'resolution_action' => 'reschedule',
                'admin_note' => 'Sudah disepakati tambah 45 menit pada pertemuan berikutnya.',
                'handled_by' => $staffOps->id,
                'resolved_at' => $now->subDays(3),
            ],
        );

        // 2. Reguler SD aktif di Cabang Pusat (pembayaran manual lunas + proof approved)
        $ord2 = $this->upsertOrder('ORD-DEMO-002', [
            'student_id' => $users['siswa1']->id,
            'package_id' => $packages['reguler-sd']->id,
            'branch_id' => $branches['central']->id,
            'branch_class_id' => $branchClasses['pusat-sd']->id,
            'mentor_id' => $mentors['m1']->id,
            'affiliate_id' => null,
            'class_type' => 'reguler',
            'grade_level' => 'SD',
            'student_address' => null,
            'base_price' => '560000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '560000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 15,
            'status' => 'active',
        ]);
        $inv2 = $this->upsertInvoice('INV-DEMO-002', $ord2, InvoiceStatus::Paid, $now->subDays(10), $now->subDays(10)->addHours(2));
        $pay2 = $this->upsertPayment($inv2, PaymentMethod::ManualTransfer, 'paid', null, $now->subDays(10));
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv2->id, 'payment_id' => $pay2->id, 'proof_path' => 'demo/bukti-transfer-approved.png'],
            [
                'claimed_amount' => '560000.00',
                'verified_amount' => '560000.00',
                'status' => 'approved',
                'admin_note' => 'Mutasi BCA cocok penuh (data demo).',
                'verified_by' => $staffOps->id,
                'verified_at' => $now->subDays(10),
            ],
        );

        $this->upsertSession($ord2, 1, [
            'mentor_id' => $mentors['m1']->id,
            'branch_class_id' => $branchClasses['pusat-sd']->id,
            'scheduled_at' => $now->subDays(7)->setTime(15, 30),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => true,
            'started_at' => $now->subDays(7)->setTime(15, 30),
            'ended_at' => $now->subDays(7)->setTime(17, 0),
            'actual_minutes' => 90,
        ]);
        $this->upsertSession($ord2, 2, [
            'mentor_id' => $mentors['m1']->id,
            'branch_class_id' => $branchClasses['pusat-sd']->id,
            'scheduled_at' => $now->addMinutes(10),
            'mentor_response' => 'accepted',
            'status' => 'arrived',
            'arrived_at' => $now->subMinutes(5),
            'arrived_lat' => '-6.9904000',
            'arrived_lng' => '110.4229000',
        ]);
        $this->upsertSession($ord2, 3, [
            'mentor_id' => $mentors['m1']->id,
            'branch_class_id' => $branchClasses['pusat-sd']->id,
            'scheduled_at' => $now->addDays(3)->setTime(15, 30),
            'mentor_response' => 'accepted',
            'status' => 'scheduled',
        ]);

        // 3. Reguler TK aktif di Cabang Mitra Banyumanik (memicu komisi cabang pending & paid)
        $ord3 = $this->upsertOrder('ORD-DEMO-003', [
            'student_id' => $users['siswa2']->id,
            'package_id' => $packages['reguler-tk']->id,
            'branch_id' => $branches['banyumanik']->id,
            'branch_class_id' => $branchClasses['banyumanik-tk']->id,
            'mentor_id' => $mentors['m1']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'reguler',
            'grade_level' => 'TK',
            'base_price' => '480000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '480000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 15,
            'status' => 'active',
        ]);
        $inv3 = $this->upsertInvoice('INV-DEMO-003', $ord3, InvoiceStatus::Paid, $now->subDays(9), $now->subDays(9)->addHours(2));
        $this->upsertPayment($inv3, PaymentMethod::Xendit, 'paid', 'DEMO-XENDIT-ORD-DEMO-003', $now->subDays(9));

        $s3_1 = $this->upsertSession($ord3, 1, [
            'mentor_id' => $mentors['m1']->id,
            'branch_class_id' => $branchClasses['banyumanik-tk']->id,
            'scheduled_at' => $now->subDays(6)->setTime(15, 0),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => true,
            'started_at' => $now->subDays(6)->setTime(15, 0),
            'ended_at' => $now->subDays(6)->setTime(16, 30),
            'actual_minutes' => 90,
        ]);
        $this->upsertSession($ord3, 2, [
            'mentor_id' => $mentors['m1']->id,
            'branch_class_id' => $branchClasses['banyumanik-tk']->id,
            'scheduled_at' => $now->addDays(1)->setTime(15, 0),
            'mentor_response' => 'accepted',
            'status' => 'rescheduled',
            'attendance_note' => 'Dijadwalkan ulang atas permintaan orang tua.',
        ]);
        $this->upsertSession($ord3, 3, [
            'mentor_id' => $mentors['m1']->id,
            'branch_class_id' => $branchClasses['banyumanik-tk']->id,
            'scheduled_at' => $now->addDays(5)->setTime(15, 0),
            'mentor_response' => 'accepted',
            'status' => 'scheduled',
        ]);

        MentorPayout::query()->firstOrCreate(
            ['mentor_id' => $mentors['m1']->id, 'class_session_id' => $s3_1->id, 'payout_type' => 'branch_commission'],
            [
                'branch_id' => $branches['banyumanik']->id,
                'amount' => '72000.00',
                'status' => 'pending',
                'hold_reason' => null,
                'transfer_proof_path' => null,
                'processed_by' => null,
                'paid_at' => null,
            ],
        );

        MentorPayout::query()->firstOrCreate(
            ['mentor_id' => $mentors['m1']->id, 'branch_id' => $branches['banyumanik']->id, 'payout_type' => 'branch_commission', 'status' => 'paid'],
            [
                'class_session_id' => null,
                'amount' => '120000.00',
                'status' => 'paid',
                'hold_reason' => null,
                'transfer_proof_path' => 'demo/payout-cabang-paid.png',
                'processed_by' => $owner->id,
                'paid_at' => $now->subDays(4),
            ],
        );

        // 4. Privat SMP selesai (punya rapor QR, payout paid, komisi afiliasi paid)
        $ord4 = $this->upsertOrder('ORD-DEMO-004', [
            'student_id' => $users['siswa1']->id,
            'package_id' => $packages['privat-smp']->id,
            'branch_id' => $branches['central']->id,
            'mentor_id' => $mentors['m2']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'privat',
            'grade_level' => 'SMP',
            'student_address' => 'Jl. Tirto Agung No. 19, Banyumanik, Semarang',
            'student_lat' => '-7.0608000',
            'student_lng' => '110.4281000',
            'distance_km' => '1.80',
            'billable_km' => 0,
            'base_price' => '1280000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1280000.00',
            'total_sessions' => 2,
            'remaining_sessions' => 0,
            'status' => 'completed',
        ]);
        $inv4 = $this->upsertInvoice('INV-DEMO-004', $ord4, InvoiceStatus::Paid, $now->subDays(25), $now->subDays(25)->addHours(2));
        $this->upsertPayment($inv4, PaymentMethod::Xendit, 'paid', 'DEMO-XENDIT-ORD-DEMO-004', $now->subDays(25));

        $s4_1 = $this->upsertSession($ord4, 1, [
            'mentor_id' => $mentors['m2']->id,
            'scheduled_at' => $now->subDays(20)->setTime(16, 0),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => true,
            'started_at' => $now->subDays(20)->setTime(16, 0),
            'ended_at' => $now->subDays(20)->setTime(17, 30),
            'actual_minutes' => 90,
        ]);
        $this->upsertSession($ord4, 2, [
            'mentor_id' => $mentors['m2']->id,
            'scheduled_at' => $now->subDays(16)->setTime(16, 0),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => true,
            'started_at' => $now->subDays(16)->setTime(16, 0),
            'ended_at' => $now->subDays(16)->setTime(17, 30),
            'actual_minutes' => 90,
        ]);

        StudentReport::query()->firstOrCreate(
            ['qr_token' => hash('sha256', 'aqila-demo-report-001')],
            [
                'order_id' => $ord4->id,
                'student_id' => $users['siswa1']->id,
                'mentor_id' => $mentors['m2']->id,
                'summary' => 'Pemahaman aljabar dasar dan persamaan linear meningkat pesat. Konsisten menyelesaikan latihan mandiri tanpa bantuan.',
                'issued_at' => $now->subDays(15),
            ],
        );

        MentorPayout::query()->firstOrCreate(
            ['mentor_id' => $mentors['m2']->id, 'class_session_id' => $s4_1->id, 'payout_type' => 'teaching'],
            [
                'branch_id' => null,
                'amount' => '55000.00',
                'status' => 'paid',
                'hold_reason' => null,
                'transfer_proof_path' => 'demo/payout-mentor2-paid.png',
                'processed_by' => $owner->id,
                'paid_at' => $now->subDays(14),
            ],
        );

        AffiliateCommission::query()->firstOrCreate(
            ['order_id' => $ord4->id],
            [
                'affiliate_id' => $affiliates['a1']->id,
                'base_net_profit' => '750000.00',
                'commission_amount' => '75000.00',
                'status' => 'paid',
                'transfer_proof_path' => 'demo/komisi-afiliator-paid.png',
                'processed_by' => $owner->id,
                'paid_at' => $now->subDays(13),
            ],
        );

        // 5. Privat SMA menunggu pembayaran Xendit
        $ord5 = $this->upsertOrder('ORD-DEMO-005', [
            'student_id' => $users['siswa2']->id,
            'package_id' => $packages['privat-sma']->id,
            'branch_id' => $branches['central']->id,
            'mentor_id' => $mentors['m3']->id,
            'class_type' => 'privat',
            'grade_level' => 'SMA',
            'student_address' => 'Jl. Gajahmada No. 11, Semarang Tengah',
            'student_lat' => '-6.9852000',
            'student_lng' => '110.4215000',
            'distance_km' => '1.10',
            'billable_km' => 0,
            'base_price' => '1440000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1440000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'awaiting_payment',
        ]);
        $inv5 = $this->upsertInvoice('INV-DEMO-005', $ord5, InvoiceStatus::Pending, null, $now->addHours(2));
        $this->upsertPayment($inv5, PaymentMethod::Xendit, 'pending', 'DEMO-XENDIT-ORD-DEMO-005', null);

        // 6. Privat SD menunggu verifikasi bukti transfer manual + komisi afiliasi pending
        $ord6 = $this->upsertOrder('ORD-DEMO-006', [
            'student_id' => $users['siswa3']->id,
            'package_id' => $packages['privat-sd']->id,
            'branch_id' => $branches['banyumanik']->id,
            'mentor_id' => $mentors['m2']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'privat',
            'grade_level' => 'SD',
            'student_address' => 'Jl. Durian Raya No. 7, Banyumanik, Semarang',
            'student_lat' => '-7.0580000',
            'student_lng' => '110.4240000',
            'distance_km' => '3.40',
            'billable_km' => 2,
            'base_price' => '1120000.00',
            'distance_fee' => '10000.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1130000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'awaiting_payment',
        ]);
        $inv6 = $this->upsertInvoice('INV-DEMO-006', $ord6, InvoiceStatus::WaitingVerification, null, $now->addHours(2), $now->subMinutes(20));
        $pay6 = $this->upsertPayment($inv6, PaymentMethod::ManualTransfer, 'pending', null, null);
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv6->id, 'payment_id' => $pay6->id, 'proof_path' => 'demo/bukti-transfer-pending.png'],
            [
                'claimed_amount' => '1130000.00',
                'verified_amount' => null,
                'status' => 'pending',
                'admin_note' => null,
                'verified_by' => null,
                'verified_at' => null,
            ],
        );
        AffiliateCommission::query()->firstOrCreate(
            ['order_id' => $ord6->id],
            [
                'affiliate_id' => $affiliates['a1']->id,
                'base_net_profit' => '590000.00',
                'commission_amount' => '59000.00',
                'status' => 'pending',
                'transfer_proof_path' => null,
                'processed_by' => null,
                'paid_at' => null,
            ],
        );

        // 7. Reguler SMP kurang bayar + komplain reviewing
        $ord7 = $this->upsertOrder('ORD-DEMO-007', [
            'student_id' => $users['siswa3']->id,
            'package_id' => $packages['reguler-smp']->id,
            'branch_id' => $branches['central']->id,
            'branch_class_id' => $branchClasses['pusat-smp']->id,
            'mentor_id' => $mentors['m1']->id,
            'class_type' => 'reguler',
            'grade_level' => 'SMP',
            'base_price' => '640000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '640000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'awaiting_payment',
        ]);
        $inv7 = $this->upsertInvoice('INV-DEMO-007', $ord7, InvoiceStatus::Pending, null, $now->addHours(4));
        $pay7 = $this->upsertPayment($inv7, PaymentMethod::ManualTransfer, 'failed', null, null);
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv7->id, 'payment_id' => $pay7->id, 'proof_path' => 'demo/bukti-transfer-underpaid.png'],
            [
                'claimed_amount' => '640000.00',
                'verified_amount' => '500000.00',
                'status' => 'underpaid',
                'admin_note' => 'Nominal masuk Rp500.000, masih kurang Rp140.000.',
                'verified_by' => $staffOps->id,
                'verified_at' => $now->subHours(3),
            ],
        );
        Complaint::query()->firstOrCreate(
            ['order_id' => $ord7->id, 'subject' => 'Salah input nominal transfer manual'],
            [
                'class_session_id' => null,
                'user_id' => $users['siswa3']->id,
                'description' => 'Kekurangan Rp140.000 segera saya kirimkan susulannya hari ini.',
                'status' => 'reviewing',
                'resolution_action' => null,
                'admin_note' => 'Menunggu unggahan bukti pelunasan.',
                'handled_by' => $staffOps->id,
                'resolved_at' => null,
            ],
        );

        // 8. Privat SMA expired (siswa4 diblokir + komisi afiliasi cancelled)
        $ord8 = $this->upsertOrder('ORD-DEMO-008', [
            'student_id' => $users['siswa4']->id,
            'package_id' => $packages['privat-sma']->id,
            'branch_id' => $branches['central']->id,
            'mentor_id' => $mentors['m2']->id,
            'affiliate_id' => $affiliates['a1']->id,
            'class_type' => 'privat',
            'grade_level' => 'SMA',
            'base_price' => '1440000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1440000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'expired',
        ]);
        $inv8 = $this->upsertInvoice('INV-DEMO-008', $ord8, InvoiceStatus::Expired, null, $now->subDays(3), null, $now->subDays(3));
        $this->upsertPayment($inv8, PaymentMethod::Xendit, 'expired', 'DEMO-XENDIT-ORD-DEMO-008', null);
        AffiliateCommission::query()->firstOrCreate(
            ['order_id' => $ord8->id],
            [
                'affiliate_id' => $affiliates['a1']->id,
                'base_net_profit' => '0.00',
                'commission_amount' => '0.00',
                'status' => 'cancelled',
                'transfer_proof_path' => null,
                'processed_by' => $owner->id,
                'paid_at' => null,
            ],
        );

        // 9. Reguler SMA cancelled (bukti transfer rejected)
        $ord9 = $this->upsertOrder('ORD-DEMO-009', [
            'student_id' => $users['siswa4']->id,
            'package_id' => $packages['reguler-sma']->id,
            'branch_id' => $branches['central']->id,
            'branch_class_id' => $branchClasses['pusat-sma']->id,
            'mentor_id' => $mentors['m3']->id,
            'class_type' => 'reguler',
            'grade_level' => 'SMA',
            'base_price' => '720000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '720000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 16,
            'status' => 'cancelled',
        ]);
        $inv9 = $this->upsertInvoice('INV-DEMO-009', $ord9, InvoiceStatus::Expired, null, $now->subDays(4), null, $now->subDays(4));
        $pay9 = $this->upsertPayment($inv9, PaymentMethod::ManualTransfer, 'failed', null, null);
        ManualTransferProof::query()->firstOrCreate(
            ['invoice_id' => $inv9->id, 'payment_id' => $pay9->id, 'proof_path' => 'demo/bukti-transfer-rejected.png'],
            [
                'claimed_amount' => '720000.00',
                'verified_amount' => '0.00',
                'status' => 'rejected',
                'admin_note' => 'Gambar buram dan tidak menampilkan nomor referensi bank.',
                'verified_by' => $staffOps->id,
                'verified_at' => $now->subDays(4),
            ],
        );

        // 10. Privat SMP aktif (no-show siswa, komplain open, peringatan disiplin mentor2)
        $ord10 = $this->upsertOrder('ORD-DEMO-010', [
            'student_id' => $users['siswa2']->id,
            'package_id' => $packages['privat-smp']->id,
            'branch_id' => $branches['central']->id,
            'mentor_id' => $mentors['m2']->id,
            'class_type' => 'privat',
            'grade_level' => 'SMP',
            'student_address' => 'Jl. Ahmad Yani No. 23, Semarang Selatan',
            'student_lat' => '-6.9922000',
            'student_lng' => '110.4277000',
            'distance_km' => '1.50',
            'billable_km' => 0,
            'base_price' => '1280000.00',
            'distance_fee' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '1280000.00',
            'total_sessions' => 16,
            'remaining_sessions' => 15,
            'status' => 'active',
        ]);
        $inv10 = $this->upsertInvoice('INV-DEMO-010', $ord10, InvoiceStatus::Paid, $now->subDays(6), $now->subDays(6)->addHours(2));
        $this->upsertPayment($inv10, PaymentMethod::Xendit, 'paid', 'DEMO-XENDIT-ORD-DEMO-010', $now->subDays(6));

        $s10_1 = $this->upsertSession($ord10, 1, [
            'mentor_id' => $mentors['m2']->id,
            'scheduled_at' => $now->subDays(2)->setTime(16, 0),
            'mentor_response' => 'accepted',
            'status' => 'completed',
            'student_present' => false,
            'started_at' => $now->subDays(2)->setTime(16, 0),
            'ended_at' => $now->subDays(2)->setTime(16, 30),
            'actual_minutes' => 30,
            'attendance_note' => 'Siswa tidak berada di rumah saat mentor tiba (no-show).',
        ]);
        $this->upsertSession($ord10, 2, [
            'mentor_id' => $mentors['m2']->id,
            'scheduled_at' => $now->addDays(1)->setTime(16, 0),
            'mentor_response' => 'pending',
            'status' => 'scheduled',
        ]);

        Complaint::query()->firstOrCreate(
            ['order_id' => $ord10->id, 'subject' => 'Permintaan jadwal pengganti sesi no-show'],
            [
                'class_session_id' => $s10_1->id,
                'user_id' => $users['siswa2']->id,
                'description' => 'Anak masih perjalanan pulang dari lomba, mohon pertimbangan jadwal pengganti.',
                'status' => 'open',
                'resolution_action' => null,
                'admin_note' => null,
                'handled_by' => null,
                'resolved_at' => null,
            ],
        );

        // Sanksi disiplin (tabel tanpa model Eloquent)
        $disciplinaryRows = [
            [
                'user_id' => $users['mentor2']->id,
                'class_session_id' => $s10_1->id,
                'action_type' => 'warning',
                'reason' => 'Pengingat prosedur konfirmasi telepon 15 menit sebelum kedatangan (data demo).',
                'ends_at' => null,
                'issued_by' => $owner->id,
            ],
            [
                'user_id' => $users['siswa4']->id,
                'class_session_id' => null,
                'action_type' => 'temp_block',
                'reason' => 'Pembatasan akun sementara karena 3 tagihan kedaluwarsa (data demo).',
                'ends_at' => $now->addDays(5),
                'issued_by' => $owner->id,
            ],
        ];
        foreach ($disciplinaryRows as $d) {
            $exists = DB::table('disciplinary_actions')
                ->where('user_id', $d['user_id'])
                ->where('action_type', $d['action_type'])
                ->where('reason', $d['reason'])
                ->exists();
            if (! $exists) {
                DB::table('disciplinary_actions')->insert([
                    ...$d,
                    'created_at' => $now->subDays(1),
                    'updated_at' => $now->subDays(1),
                ]);
            }
        }

        // Log aktivitas admin
        $logs = [
            ['actor_id' => $owner->id, 'action' => 'mentor.approved', 'subject_type' => MentorProfile::class, 'subject_id' => $mentors['m1']->id, 'old_values' => ['status' => 'pending'], 'new_values' => ['status' => 'approved'], 'created_at' => $now->subDays(30)],
            ['actor_id' => $owner->id, 'action' => 'branch.purple_verified', 'subject_type' => Branch::class, 'subject_id' => $branches['banyumanik']->id, 'old_values' => ['status' => 'survey'], 'new_values' => ['status' => 'approved'], 'created_at' => $now->subDays(25)],
            ['actor_id' => $owner->id, 'action' => 'affiliate.approved', 'subject_type' => Affiliate::class, 'subject_id' => $affiliates['a1']->id, 'old_values' => ['status' => 'pending'], 'new_values' => ['status' => 'approved'], 'created_at' => $now->subDays(28)],
            ['actor_id' => $staffOps->id, 'action' => 'manual_proof.approved', 'subject_type' => Invoice::class, 'subject_id' => $inv2->id, 'old_values' => ['status' => 'waiting_verification'], 'new_values' => ['status' => 'paid'], 'created_at' => $now->subDays(10)],
        ];
        foreach ($logs as $log) {
            ActivityLog::query()->firstOrCreate(
                [
                    'action' => $log['action'],
                    'subject_type' => $log['subject_type'],
                    'subject_id' => $log['subject_id'],
                ],
                [
                    'actor_id' => $log['actor_id'],
                    'old_values' => $log['old_values'],
                    'new_values' => $log['new_values'],
                    'ip_address' => '127.0.0.1',
                    'created_at' => $log['created_at'],
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertOrder(string $orderCode, array $attributes): Order
    {
        return Order::query()->firstOrCreate(
            ['order_code' => $orderCode],
            [
                ...$attributes,
                'is_legacy_data' => false,
            ],
        );
    }

    private function upsertInvoice(
        string $invoiceNumber,
        Order $order,
        InvoiceStatus $status,
        ?CarbonImmutable $paidAt,
        CarbonImmutable $deadlineAt,
        ?CarbonImmutable $pausedAt = null,
        ?CarbonImmutable $expiredAt = null,
    ): Invoice {
        return Invoice::query()->firstOrCreate(
            ['invoice_number' => $invoiceNumber],
            [
                'order_id' => $order->id,
                'student_id' => $order->student_id,
                'amount' => $order->total_amount,
                'status' => $status,
                'payment_deadline_at' => $deadlineAt,
                'deadline_paused_at' => $pausedAt,
                'paid_at' => $paidAt,
                'expired_at' => $expiredAt,
            ],
        );
    }

    private function upsertPayment(
        Invoice $invoice,
        PaymentMethod $method,
        string $status,
        ?string $externalReference,
        ?CarbonImmutable $paidAt,
    ): Payment {
        return Payment::query()->firstOrCreate(
            [
                'invoice_id' => $invoice->id,
                'method' => $method,
            ],
            [
                'student_id' => $invoice->student_id,
                'amount' => $invoice->amount,
                'status' => $status,
                'external_reference' => $externalReference,
                'provider_payload' => $method === PaymentMethod::Xendit ? ['demo' => true, 'channel' => 'QRIS'] : null,
                'paid_at' => $paidAt,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertSession(Order $order, int $sessionNumber, array $attributes): ClassSession
    {
        return ClassSession::query()->firstOrCreate(
            [
                'order_id' => $order->id,
                'session_number' => $sessionNumber,
            ],
            $attributes,
        );
    }

    private function printSummary(): void
    {
        if ($this->command === null) {
            return;
        }

        $tables = [
            'users', 'packages', 'mentor_profiles', 'branches', 'branch_classes',
            'affiliates', 'orders', 'class_sessions', 'session_trackings',
            'invoices', 'payments', 'manual_transfer_proofs', 'materials',
            'student_reports', 'complaints', 'affiliate_commissions',
            'mentor_payouts', 'disciplinary_actions', 'posts',
            'faqs_testimonials', 'announcements', 'site_pages',
            'notification_templates', 'settings', 'activity_logs',
        ];

        $rows = array_map(
            fn (string $table): array => [$table, DB::table($table)->count()],
            $tables,
        );

        $this->command->table(['Tabel', 'Jumlah Baris'], $rows);
    }

    private function ensureDemoProofFiles(): void
    {
        $disk = Storage::disk('local');
        $png = $this->minimalPngBytes();
        $paths = [
            'demo/bukti-transfer-approved.png',
            'demo/bukti-transfer-pending.png',
            'demo/bukti-transfer-underpaid.png',
            'demo/bukti-transfer-rejected.png',
            'demo/payout-cabang-paid.png',
            'demo/payout-mentor2-paid.png',
            'demo/komisi-afiliator-paid.png',
        ];

        foreach ($paths as $path) {
            if (! $disk->exists($path) && ! $disk->put($path, $png)) {
                throw new \RuntimeException("Gagal menulis file demo: {$path}");
            }
        }
    }

    private function minimalPngBytes(): string
    {
        $ihdr = pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0);
        $compressed = gzcompress("\x00\x5b\x21\xb6", 9);

        if ($compressed === false) {
            throw new \RuntimeException('Gagal mengompresi payload PNG demo.');
        }

        return "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', $ihdr)
            .$this->pngChunk('IDAT', $compressed)
            .$this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data))
            .$type
            .$data
            .pack('N', crc32($type.$data));
    }
}
