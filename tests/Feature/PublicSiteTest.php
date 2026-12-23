<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\FaqTestimonial;
use App\Models\Package;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use App\Support\SafeHtmlRenderer;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('renders home page with active packages, published CMS items, and active announcements only', function () {
    $author = User::factory()->create();

    Package::query()->create([
        'name' => 'Paket SD Unggulan',
        'slug' => 'paket-sd-unggulan',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 8,
        'duration_minutes' => 90,
        'price' => '450000.00',
        'description' => 'Fokus literasi dan numerasi.',
        'is_active' => true,
    ]);

    Package::query()->create([
        'name' => 'Paket Arsip Nonaktif',
        'slug' => 'paket-arsip-nonaktif',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'duration_minutes' => 90,
        'price' => '600000.00',
        'is_active' => false,
    ]);

    Announcement::query()->create([
        'message' => 'Promo pendaftaran semester baru aktif.',
        'style' => 'promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'is_active' => true,
    ]);

    Announcement::query()->create([
        'message' => 'Pengumuman sudah kedaluwarsa.',
        'style' => 'warning',
        'ends_at' => now()->subMinute(),
        'is_active' => true,
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips',
        'title' => 'Cara Belajar Efektif',
        'slug' => 'cara-belajar-efektif',
        'excerpt' => 'Ringkasan praktis belajar harian.',
        'body' => 'Isi artikel tayang.',
        'status' => 'published',
        'published_at' => now()->subHour(),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips',
        'title' => 'Artikel Masih Draf',
        'slug' => 'artikel-masih-draf',
        'body' => 'Jangan tampil.',
        'status' => 'draft',
    ]);

    FaqTestimonial::query()->create([
        'type' => 'testimonial',
        'title_or_author' => 'Budi Santoso',
        'role_label' => 'Orang Tua Siswa',
        'content' => 'Mentor sangat sabar dan disiplin.',
        'rating' => 5,
        'sort_order' => 1,
        'is_published' => true,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Apakah ada rapor digital?',
        'content' => 'Ya, dilengkapi QR verifikasi.',
        'sort_order' => 1,
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'tentang-kami',
        'title' => 'Tentang Kami',
        'content' => 'Profil Aqila Persada.',
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'halaman-internal',
        'title' => 'Halaman Internal',
        'content' => 'Rahasia.',
        'is_published' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Paket SD Unggulan')
        ->assertSee('Rp 450.000')
        ->assertDontSee('Paket Arsip Nonaktif')
        ->assertSee('Promo pendaftaran semester baru aktif.')
        ->assertDontSee('Pengumuman sudah kedaluwarsa.')
        ->assertSee('Cara Belajar Efektif')
        ->assertDontSee('Artikel Masih Draf')
        ->assertSee('Budi Santoso')
        ->assertSee('Apakah ada rapor digital?')
        ->assertSee('Tentang Kami')
        ->assertDontSee('Halaman Internal');
});

it('filters blog index by category and protects unpublished or future blog posts with 404', function () {
    $author = User::factory()->create();

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips Belajar',
        'title' => 'Strategi Fokus Ujian',
        'slug' => 'strategi-fokus-ujian',
        'excerpt' => 'Ringkasan strategi ujian.',
        'body' => '<p>Paragraf aman.</p><script>alert(1)</script><p><a href="javascript:alert(2)" onclick="evil()">Klik</a> dan <a href="https://example.com">Tautan Sah</a></p>',
        'seo_description' => 'Deskripsi SEO artikel ujian.',
        'status' => 'published',
        'published_at' => now()->subMinutes(15),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Berita',
        'title' => 'Kabar Cabang Baru',
        'slug' => 'kabar-cabang-baru',
        'body' => 'Berita singkat.',
        'status' => 'published',
        'published_at' => now()->subMinutes(5),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Berita',
        'title' => 'Artikel Masa Depan',
        'slug' => 'artikel-masa-depan',
        'body' => 'Belum tayang.',
        'status' => 'published',
        'published_at' => now()->addDay(),
    ]);

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Berita',
        'title' => 'Draf Rahasia',
        'slug' => 'draf-rahasia',
        'body' => 'Rahasia.',
        'status' => 'draft',
    ]);

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSee('Strategi Fokus Ujian')
        ->assertSee('Kabar Cabang Baru')
        ->assertDontSee('Artikel Masa Depan')
        ->assertDontSee('Draf Rahasia');

    $this->get(route('blog.index', ['category' => 'Tips Belajar']))
        ->assertOk()
        ->assertSee('Strategi Fokus Ujian')
        ->assertDontSee('Kabar Cabang Baru');

    $this->get(route('blog.show', 'strategi-fokus-ujian'))
        ->assertOk()
        ->assertSee('Strategi Fokus Ujian')
        ->assertSee('Paragraf aman.')
        ->assertSee('Tautan Sah')
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('<p>Paragraf aman.</p><p><a>Klik</a> dan <a href="https://example.com" rel="noopener noreferrer">Tautan Sah</a></p>', false)
        ->assertSee('name="description" content="Deskripsi SEO artikel ujian."', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('alert(1)', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('onclick=', false);

    $this->get(route('blog.show', 'draf-rahasia'))->assertNotFound();
    $this->get(route('blog.show', 'artikel-masa-depan'))->assertNotFound();
    $this->get(route('blog.show', 'tidak-ada'))->assertNotFound();
});

it('displays only approved branches and approved classes with accurate seat counts', function () {
    $package = Package::query()->create([
        'name' => 'Reguler SD 8 Sesi',
        'slug' => 'reguler-sd-8-sesi',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 8,
        'duration_minutes' => 90,
        'price' => '400000.00',
        'is_active' => true,
    ]);

    $approvedBranch = Branch::query()->create([
        'name' => 'Cabang Cakung Utama',
        'is_central' => true,
        'address' => 'Jl. Raya Cakung No. 12',
        'lat' => '-6.1800000',
        'lng' => '106.9500000',
        'capacity' => 24,
        'status' => 'approved',
        'purple_verified_at' => now(),
    ]);

    BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Matematika A',
        'day_schedule' => 'Senin & Kamis, 16:00',
        'seat_capacity' => 10,
        'seats_taken' => 7,
        'status' => 'approved',
    ]);

    BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Belum Disetujui',
        'day_schedule' => 'Sabtu, 09:00',
        'seat_capacity' => 8,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);

    Branch::query()->create([
        'name' => 'Cabang Masih Survei',
        'is_central' => false,
        'address' => 'Jl. Pending No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.9000000',
        'capacity' => 12,
        'status' => 'survey',
    ]);

    $this->get(route('branches.index'))
        ->assertOk()
        ->assertSee('Cabang Cakung Utama')
        ->assertSee('Cabang Pusat')
        ->assertSee('Terverifikasi Ungu')
        ->assertSee('Kelas Matematika A')
        ->assertSee('Sisa 3 kursi')
        ->assertDontSee('Kelas Belum Disetujui')
        ->assertDontSee('Cabang Masih Survei');
});

it('renders FAQ and static pages while blocking unpublished pages and sanitizing HTML', function () {
    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Berapa biaya jarak kelas privat?',
        'content' => 'Dihitung otomatis di halaman pemesanan.',
        'sort_order' => 1,
        'is_published' => true,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'FAQ Disembunyikan',
        'content' => 'Tidak boleh muncul.',
        'sort_order' => 2,
        'is_published' => false,
    ]);

    SitePage::query()->create([
        'slug' => 'kebijakan-privasi',
        'title' => 'Kebijakan Privasi',
        'content' => '<h2>Privasi Data</h2><p>Kami menjaga data Anda.</p><script>bad()</script>',
        'meta_json' => ['description' => 'Kebijakan privasi resmi.'],
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'draf-halaman',
        'title' => 'Draf Halaman',
        'content' => 'Rahasia.',
        'is_published' => false,
    ]);

    $this->get(route('faq.index'))
        ->assertOk()
        ->assertSee('Berapa biaya jarak kelas privat?')
        ->assertDontSee('FAQ Disembunyikan');

    $this->get(route('page.show', 'kebijakan-privasi'))
        ->assertOk()
        ->assertSee('Kebijakan Privasi')
        ->assertSee('Privasi Data')
        ->assertSee('<h2>Privasi Data</h2><p>Kami menjaga data Anda.</p>', false)
        ->assertSee('name="description" content="Kebijakan privasi resmi."', false)
        ->assertDontSee('<script>bad()</script>', false)
        ->assertDontSee('bad()', false);

    $this->get(route('page.show', 'draf-halaman'))->assertNotFound();

    $plain = SafeHtmlRenderer::render("Baris 1\n<b>raw</b>");
    expect($plain)->toContain('<b>raw</b>')
        ->and($plain)->not->toContain('<script>');

    $unsafe = SafeHtmlRenderer::render('<p>Halo</p><iframe src="https://evil.test"></iframe><a href="data:text/html,hi">Bad</a><a href="//evil.test/x">Proto</a><a href="/blog">Internal</a><a href="mailto:info@example.com">Mail</a>');
    expect($unsafe)->toContain('<p>Halo</p>')
        ->and($unsafe)->not->toContain('<iframe')
        ->and($unsafe)->not->toContain('data:')
        ->and($unsafe)->not->toContain('//evil.test')
        ->and($unsafe)->toContain('href="/blog"')
        ->and($unsafe)->toContain('href="mailto:info@example.com"');
});
