<?php

use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('redirects guests away from dashboard to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows student hub without starter kit links, mentor portal, or admin panel for regular users', function () {
    $student = User::factory()->create(['name' => 'Rina Siswa']);
    $student->assignRole('siswa');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Halo, Rina Siswa')
        ->assertSee('Area Siswa')
        ->assertSee('Pesan Kelas')
        ->assertDontSee('Portal Mentor')
        ->assertDontSee('Panel Admin')
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('Repository');
});

it('shows mentor portal links for mentor role without exposing admin panel', function () {
    $mentor = User::factory()->create(['name' => 'Dika Mentor']);
    $mentor->assignRole('mentor');

    $this->actingAs($mentor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertSee(route('mentor.sessions'), false)
        ->assertDontSee('Panel Admin');

    $this->actingAs($mentor)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertDontSee('Panel Admin');
});

it('shows admin panel link only for non-blocked admin roles and displays blocked warning', function () {
    $admin = User::factory()->create(['name' => 'Admin Pusat']);
    $admin->assignRole('pemilik');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Panel Admin')
        ->assertSee(url('/admin'), false)
        ->assertSee('Akses Admin Pusat Aktif');

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Panel Admin');

    $blockedAdmin = User::factory()->create([
        'name' => 'Admin Diblokir',
        'blocked_at' => now(),
        'blocked_reason' => 'Audit internal.',
    ]);
    $blockedAdmin->assignRole('pemilik');

    $this->actingAs($blockedAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Akun ini sedang diblokir.')
        ->assertSee('Audit internal.')
        ->assertDontSee('Panel Admin');

    $this->actingAs($blockedAdmin)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('Panel Admin');
});

it('renders dynamic page titles on blog and static pages without leaking to subsequent requests', function () {
    $author = User::factory()->create();
    $appName = config('app.name', 'Laravel');

    Post::query()->create([
        'author_id' => $author->id,
        'category' => 'Tips',
        'title' => 'Tips & Trik Matematika',
        'slug' => 'tips-trik-matematika',
        'body' => '<p>Konten artikel.</p>',
        'status' => 'published',
        'published_at' => now()->subMinute(),
    ]);

    SitePage::query()->create([
        'slug' => 'syarat-ketentuan',
        'title' => 'Syarat & Ketentuan',
        'content' => '<p>Isi syarat.</p>',
        'is_published' => true,
    ]);

    $this->get(route('blog.show', 'tips-trik-matematika'))
        ->assertOk()
        ->assertSee('<title>Tips &amp; Trik Matematika - '.e($appName).'</title>', false);

    $this->get(route('page.show', 'syarat-ketentuan'))
        ->assertOk()
        ->assertSee('<title>Syarat &amp; Ketentuan - '.e($appName).'</title>', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>Bimbel Aqila Persada Semarang | Les Privat &amp; Reguler</title>', false);
});
