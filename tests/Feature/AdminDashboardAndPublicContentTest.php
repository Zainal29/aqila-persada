<?php

use App\Filament\Widgets\AdminContentOverviewWidget;
use App\Filament\Widgets\AdminOperationsOverviewWidget;
use App\Filament\Widgets\AdminRecentActivityWidget;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\ClassSession;
use App\Models\FaqTestimonial;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use App\Services\PublicContentService;
use Database\Seeders\BimbelFoundationSeeder;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function dashCreateActors(): array
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $opsStaff = User::factory()->create();
    $opsStaff->assignRole('staf_jaga');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentor = User::factory()->create();
    $mentor->assignRole('mentor');

    return [$owner, $blockedOwner, $opsStaff, $contentStaff, $student, $mentor];
}

it('runs DatabaseSeeder idempotently and seeds roles and foundation settings', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Role::query()->count())->toBe(6)
        ->and(DB::table('settings')->count())->toBe(10)
        ->and(User::query()->where('email', 'test@example.com')->count())->toBe(1);
});

it('enforces role visibility on admin dashboard widgets and removes FilamentInfoWidget', function () {
    $this->seed(BimbelFoundationSeeder::class);
    [$owner, $blockedOwner, $opsStaff, $contentStaff, $student, $mentor] = dashCreateActors();

    $this->actingAs($owner);
    expect(AdminOperationsOverviewWidget::canView())->toBeTrue()
        ->and(AdminContentOverviewWidget::canView())->toBeTrue()
        ->and(AdminRecentActivityWidget::canView())->toBeTrue();

    $this->actingAs($opsStaff);
    expect(AdminOperationsOverviewWidget::canView())->toBeTrue()
        ->and(AdminContentOverviewWidget::canView())->toBeFalse()
        ->and(AdminRecentActivityWidget::canView())->toBeFalse();

    $this->actingAs($contentStaff);
    expect(AdminOperationsOverviewWidget::canView())->toBeFalse()
        ->and(AdminContentOverviewWidget::canView())->toBeTrue()
        ->and(AdminRecentActivityWidget::canView())->toBeFalse();

    foreach ([$blockedOwner, $student, $mentor] as $denied) {
        $this->actingAs($denied);
        expect(AdminOperationsOverviewWidget::canView())->toBeFalse()
            ->and(AdminContentOverviewWidget::canView())->toBeFalse()
            ->and(AdminRecentActivityWidget::canView())->toBeFalse();
    }

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Aqila Persada Admin')
        ->assertSeeLivewire(AdminOperationsOverviewWidget::class)
        ->assertSeeLivewire(AdminContentOverviewWidget::class)
        ->assertSeeLivewire(AdminRecentActivityWidget::class)
        ->assertDontSeeLivewire(FilamentInfoWidget::class);

    $this->actingAs($opsStaff)
        ->get('/admin')
        ->assertOk()
        ->assertSeeLivewire(AdminOperationsOverviewWidget::class)
        ->assertDontSeeLivewire(AdminContentOverviewWidget::class)
        ->assertDontSeeLivewire(AdminRecentActivityWidget::class);

    $this->actingAs($contentStaff)
        ->get('/admin')
        ->assertOk()
        ->assertDontSeeLivewire(AdminOperationsOverviewWidget::class)
        ->assertSeeLivewire(AdminContentOverviewWidget::class)
        ->assertDontSeeLivewire(AdminRecentActivityWidget::class);
});

it('renders accurate metrics and recent activity rows in dashboard widgets', function () {
    $this->seed(BimbelFoundationSeeder::class);
    [$owner, , , $contentStaff, $student, $mentorUser] = dashCreateActors();

    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    $package = Package::query()->create([
        'name' => 'Paket Dashboard',
        'slug' => 'paket-dashboard',
        'class_type' => 'privat',
        'grade_level' => 'SMA',
        'session_count' => 8,
        'duration_minutes' => 90,
        'price' => '800000.00',
        'is_active' => true,
    ]);

    $activeOrder = Order::query()->create([
        'order_code' => 'ORD-DASH-001',
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SMA',
        'base_price' => '800000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '800000.00',
        'total_sessions' => 8,
        'remaining_sessions' => 7,
        'status' => 'active',
        'is_legacy_data' => false,
    ]);

    Order::query()->create([
        'order_code' => 'ORD-DASH-002',
        'student_id' => $student->id,
        'package_id' => $package->id,
        'class_type' => 'reguler',
        'grade_level' => 'SMA',
        'base_price' => '800000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '800000.00',
        'total_sessions' => 8,
        'remaining_sessions' => 8,
        'status' => 'awaiting_payment',
        'is_legacy_data' => false,
    ]);

    ClassSession::query()->create([
        'order_id' => $activeOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => today()->addHours(10),
        'mentor_response' => 'accepted',
        'status' => 'completed',
        'actual_minutes' => 45,
        'duration_flagged' => true,
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'title' => 'Artikel Tayang',
        'slug' => 'artikel-tayang',
        'body' => 'Isi artikel.',
        'status' => 'published',
        'published_at' => now()->subHour(),
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'title' => 'Artikel Draf',
        'slug' => 'artikel-draf',
        'body' => 'Isi draf.',
        'status' => 'draft',
    ]);

    SitePage::query()->create([
        'slug' => 'tentang-kami',
        'title' => 'Tentang Kami',
        'content' => 'Profil.',
        'is_published' => true,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Berapa lama durasi kelas?',
        'content' => '90 menit.',
        'sort_order' => 1,
        'is_published' => true,
    ]);

    Announcement::query()->create([
        'message' => 'Promo semester aktif.',
        'style' => 'promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $log = ActivityLog::query()->create([
        'actor_id' => $owner->id,
        'action' => 'user.blocked',
        'subject_type' => User::class,
        'subject_id' => $student->id,
        'created_at' => now(),
    ]);

    Livewire::actingAs($owner)
        ->test(AdminOperationsOverviewWidget::class)
        ->assertSee('Ringkasan Operasional')
        ->assertSee('Pesanan Aktif')
        ->assertSee('Menunggu Pembayaran')
        ->assertSee('Sesi Hari Ini')
        ->assertSee('Sesi Ditandai Durasi');

    Livewire::actingAs($contentStaff)
        ->test(AdminContentOverviewWidget::class)
        ->assertSee('Ringkasan Konten Website')
        ->assertSee('1 draf menunggu terbit')
        ->assertSee('Halaman Aktif')
        ->assertSee('Pengumuman Aktif');

    Livewire::actingAs($owner)
        ->test(AdminRecentActivityWidget::class)
        ->assertSee('Aktivitas Sistem Terbaru')
        ->assertCanSeeTableRecords([$log])
        ->assertSee('user.blocked');
});

it('filters public CMS content accurately via model scopes and PublicContentService', function () {
    $this->seed(BimbelFoundationSeeder::class);
    [, , , $contentStaff] = dashCreateActors();

    $livePost = Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Tips Belajar',
        'title' => 'Tips UTBK',
        'slug' => 'tips-utbk',
        'body' => 'Konten tayang.',
        'status' => 'published',
        'published_at' => now()->subMinutes(10),
    ]);

    $nullDatePost = Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Berita',
        'title' => 'Info Umum',
        'slug' => 'info-umum',
        'body' => 'Tayang tanpa tanggal.',
        'status' => 'published',
        'published_at' => null,
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Berita',
        'title' => 'Draf Belum Tayang',
        'slug' => 'draf-belum-tayang',
        'body' => 'Masih draf.',
        'status' => 'draft',
    ]);

    Post::query()->create([
        'author_id' => $contentStaff->id,
        'category' => 'Tips Belajar',
        'title' => 'Artikel Masa Depan',
        'slug' => 'artikel-masa-depan',
        'body' => 'Belum waktunya.',
        'status' => 'published',
        'published_at' => now()->addDay(),
    ]);

    SitePage::query()->create([
        'slug' => 'kontak',
        'title' => 'Kontak',
        'content' => 'Hubungi kami.',
        'is_published' => true,
    ]);

    SitePage::query()->create([
        'slug' => 'rahasia',
        'title' => 'Rahasia',
        'content' => 'Belum tayang.',
        'is_published' => false,
    ]);

    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Urutan 2',
        'content' => 'Jawaban 2',
        'sort_order' => 2,
        'is_published' => true,
    ]);
    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Urutan 1',
        'content' => 'Jawaban 1',
        'sort_order' => 1,
        'is_published' => true,
    ]);
    FaqTestimonial::query()->create([
        'type' => 'faq',
        'title_or_author' => 'Disembunyikan',
        'content' => 'Tidak tayang',
        'sort_order' => 0,
        'is_published' => false,
    ]);
    FaqTestimonial::query()->create([
        'type' => 'testimonial',
        'title_or_author' => 'Siti',
        'content' => 'Bagus.',
        'rating' => 5,
        'sort_order' => 1,
        'is_published' => true,
    ]);

    $activeWindow = Announcement::query()->create([
        'message' => 'Aktif sekarang',
        'style' => 'info',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        'is_active' => true,
    ]);
    $activeOpenEnded = Announcement::query()->create([
        'message' => 'Aktif tanpa batas waktu',
        'style' => 'promo',
        'starts_at' => null,
        'ends_at' => null,
        'is_active' => true,
    ]);
    Announcement::query()->create([
        'message' => 'Belum mulai',
        'style' => 'warning',
        'starts_at' => now()->addHour(),
        'is_active' => true,
    ]);
    Announcement::query()->create([
        'message' => 'Sudah lewat',
        'style' => 'info',
        'ends_at' => now()->subMinute(),
        'is_active' => true,
    ]);
    Announcement::query()->create([
        'message' => 'Dimatikan',
        'style' => 'info',
        'is_active' => false,
    ]);

    $service = app(PublicContentService::class);

    expect($service->latestPublishedPosts(5)->pluck('id')->all())
        ->toEqualCanonicalizing([$livePost->id, $nullDatePost->id])
        ->and($service->publishedPosts(10, 'Tips Belajar')->items())->toHaveCount(1)
        ->and($service->publishedCategories())->toBe(['Berita', 'Tips Belajar'])
        ->and($service->findPublishedPostBySlug('tips-utbk')?->id)->toBe($livePost->id)
        ->and($service->findPublishedPostBySlug('draf-belum-tayang'))->toBeNull()
        ->and($service->findPublishedPostBySlug('artikel-masa-depan'))->toBeNull()
        ->and($service->findPublishedPageBySlug('kontak')?->title)->toBe('Kontak')
        ->and($service->findPublishedPageBySlug('rahasia'))->toBeNull()
        ->and($service->publishedFaqs()->pluck('title_or_author')->all())->toBe(['Urutan 1', 'Urutan 2'])
        ->and($service->publishedTestimonials()->pluck('title_or_author')->all())->toBe(['Siti'])
        ->and($service->activeAnnouncements()->pluck('id')->all())
        ->toEqualCanonicalizing([$activeWindow->id, $activeOpenEnded->id]);
});
