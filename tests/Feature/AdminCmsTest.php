<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\FaqTestimonials\FaqTestimonialResource;
use App\Filament\Resources\FaqTestimonials\Pages\CreateFaqTestimonial;
use App\Filament\Resources\FaqTestimonials\Pages\EditFaqTestimonial;
use App\Filament\Resources\FaqTestimonials\Pages\ListFaqTestimonials;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\SitePages\Pages\CreateSitePage;
use App\Filament\Resources\SitePages\Pages\EditSitePage;
use App\Filament\Resources\SitePages\Pages\ListSitePages;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Announcement;
use App\Models\FaqTestimonial;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('public');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function cmsFakePng(string $name = 'cover.png'): UploadedFile
{
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

    return UploadedFile::fake()->createWithContent($name, (string) $bytes);
}

function cmsCreateActors(): array
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $blockedContentStaff = User::factory()->create(['blocked_at' => now()]);
    $blockedContentStaff->assignRole('staf_konten');

    $opsStaff = User::factory()->create();
    $opsStaff->assignRole('staf_jaga');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentor = User::factory()->create();
    $mentor->assignRole('mentor');

    return [$owner, $contentStaff, $blockedContentStaff, $opsStaff, $student, $mentor];
}

it('restricts website content resources strictly to owner and active content staff', function () {
    [$owner, $contentStaff, $blockedContentStaff, $opsStaff, $student, $mentor] = cmsCreateActors();

    $resources = [
        PostResource::class,
        SitePageResource::class,
        FaqTestimonialResource::class,
        AnnouncementResource::class,
    ];

    foreach ([$blockedContentStaff, $opsStaff, $student, $mentor] as $denied) {
        foreach ($resources as $resource) {
            $this->actingAs($denied)->get($resource::getUrl('index'))->assertForbidden();
        }
    }

    foreach ([$owner, $contentStaff] as $allowed) {
        foreach ($resources as $resource) {
            $this->actingAs($allowed)->get($resource::getUrl('index'))->assertOk();
        }
    }
});

it('allows content staff to create and update posts with auto-slug and public thumbnail', function () {
    [, $contentStaff] = cmsCreateActors();

    Livewire::actingAs($contentStaff)
        ->test(CreatePost::class)
        ->fillForm([
            'title' => 'Tips Fokus UTBK',
            'category' => 'Tips Belajar',
            'body' => 'Atur jadwal belajar harian secara konsisten.',
            'thumbnail_path' => cmsFakePng('utbk.png'),
            'status' => 'published',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::query()->where('title', 'Tips Fokus UTBK')->firstOrFail();

    expect($post->author_id)->toBe($contentStaff->id)
        ->and($post->slug)->toBe('tips-fokus-utbk')
        ->and($post->published_at)->not->toBeNull()
        ->and($post->thumbnail_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists((string) $post->thumbnail_path))->toBeTrue();

    Livewire::actingAs($contentStaff)
        ->test(CreatePost::class)
        ->fillForm([
            'title' => 'Tips Fokus UTBK',
            'body' => 'Artikel kedua dengan judul identik.',
            'status' => 'draft',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Post::query()->where('slug', 'tips-fokus-utbk-2')->exists())->toBeTrue();

    Livewire::actingAs($contentStaff)
        ->test(EditPost::class, ['record' => $post->id])
        ->fillForm([
            'title' => 'Tips Fokus UTBK 2026',
            'slug' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->fresh()->title)->toBe('Tips Fokus UTBK 2026')
        ->and($post->fresh()->slug)->toBe('tips-fokus-utbk');

    Livewire::actingAs($contentStaff)
        ->test(ListPosts::class)
        ->assertCanSeeTableRecords([$post]);
});

it('manages site pages, FAQs/testimonials, and announcements', function () {
    [$owner, $contentStaff] = cmsCreateActors();

    Livewire::actingAs($contentStaff)
        ->test(CreateSitePage::class)
        ->fillForm([
            'title' => 'Tentang Kami',
            'content' => 'Profil lengkap lembaga bimbel Aqila Persada.',
            'is_published' => true,
            'meta_json' => ['description' => 'Bimbel privat dan reguler'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = SitePage::query()->where('slug', 'tentang-kami')->firstOrFail();
    expect($page->updated_by)->toBe($contentStaff->id)
        ->and($page->meta_json)->toBe(['description' => 'Bimbel privat dan reguler']);

    Livewire::actingAs($owner)
        ->test(EditSitePage::class, ['record' => $page->id])
        ->fillForm(['title' => 'Tentang Aqila Persada'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->updated_by)->toBe($owner->id);

    Livewire::actingAs($contentStaff)
        ->test(ListSitePages::class)
        ->assertCanSeeTableRecords([$page]);

    Livewire::actingAs($contentStaff)
        ->test(CreateFaqTestimonial::class)
        ->fillForm([
            'type' => 'testimonial',
            'title_or_author' => 'Budi Santoso',
            'role_label' => 'Orang Tua Siswa SMP',
            'rating' => 5,
            'content' => 'Mentornya sabar dan laporannya rapi.',
            'sort_order' => 1,
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $testimonial = FaqTestimonial::query()->where('title_or_author', 'Budi Santoso')->firstOrFail();
    expect($testimonial->rating)->toBe(5)
        ->and($testimonial->getTable())->toBe('faqs_testimonials');

    Livewire::actingAs($contentStaff)
        ->test(EditFaqTestimonial::class, ['record' => $testimonial->id])
        ->fillForm(['rating' => 4])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($testimonial->fresh()->rating)->toBe(4);

    Livewire::actingAs($contentStaff)
        ->test(ListFaqTestimonials::class)
        ->assertCanSeeTableRecords([$testimonial]);

    $startsAt = now()->addHour()->setSeconds(0);
    $endsAt = now()->addDays(7)->setSeconds(0);

    Livewire::actingAs($contentStaff)
        ->test(CreateAnnouncement::class)
        ->fillForm([
            'message' => 'Pendaftaran semester genap dibuka.',
            'style' => 'promo',
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $announcement = Announcement::query()->where('style', 'promo')->firstOrFail();

    Livewire::actingAs($contentStaff)
        ->test(EditAnnouncement::class, ['record' => $announcement->id])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($announcement->fresh()->is_active)->toBeFalse();

    Livewire::actingAs($contentStaff)
        ->test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([$announcement]);
});
