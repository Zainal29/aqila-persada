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

it('routes students strictly to student area and blocks Filament admin panel', function () {
    $student = User::factory()->create(['name' => 'Rina Siswa']);
    $student->assignRole('siswa');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertRedirect(route('student.dashboard'));

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Menu profil akun', false)
        ->assertSee('Area Siswa')
        ->assertSee('Pengaturan Akun')
        ->assertSee('Keluar')
        ->assertDontSee('Portal Mentor')
        ->assertDontSee('Panel Admin')
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('Repository');

    $this->actingAs($student)
        ->get(route('mentor.dashboard'))
        ->assertRedirect(route('mentor.profile'));

    $this->actingAs($student)
        ->followingRedirects()
        ->get(route('mentor.dashboard'))
        ->assertOk()
        ->assertSee('Ajukan profil mentor terlebih dahulu untuk mengakses Portal Mentor.');

    $this->actingAs($student)
        ->get(route('mentor.profile'))
        ->assertOk()
        ->assertDontSee('Menu Portal Mentor', false);

    $this->actingAs($student)
        ->get('/admin')
        ->assertForbidden();
});

it('routes mentors to mentor portal and blocks Filament admin panel', function () {
    $mentor = User::factory()->create(['name' => 'Dika Mentor']);
    $mentor->assignRole('mentor');

    $this->actingAs($mentor)
        ->get(route('dashboard'))
        ->assertRedirect(route('mentor.dashboard'));

    $this->actingAs($mentor)
        ->get(route('mentor.dashboard'))
        ->assertOk()
        ->assertSee('Portal Mentor')
        ->assertSee(route('mentor.sessions'), false)
        ->assertDontSee('Panel Admin');

    $this->actingAs($mentor)
        ->get(route('mentor.profile'))
        ->assertOk()
        ->assertSee('Menu Portal Mentor', false);

    $this->actingAs($mentor)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Menu profil akun', false)
        ->assertSee('Portal Mentor')
        ->assertSee('Pengaturan Akun')
        ->assertSee('Keluar')
        ->assertDontSee('Area Siswa')
        ->assertDontSee('href="'.route('student.dashboard').'"', false)
        ->assertDontSee('Panel Admin');

    $this->actingAs($mentor)
        ->get(route('student.dashboard'))
        ->assertRedirect(route('mentor.dashboard'));

    $this->actingAs($mentor)
        ->get(route('student.invoices'))
        ->assertRedirect(route('mentor.dashboard'));

    $this->actingAs($mentor)
        ->get(route('student.affiliate'))
        ->assertRedirect(route('mentor.dashboard'));

    $this->actingAs($mentor)
        ->get(route('affiliate.portal'))
        ->assertRedirect(route('mentor.dashboard'));

    $this->actingAs($mentor)
        ->get('/admin')
        ->assertForbidden();
});

it('routes affiliate-only users to affiliate portal and blocks Filament admin panel', function () {
    $affiliate = User::factory()->create(['name' => 'Budi Afiliator']);
    $affiliate->assignRole('afiliator');

    $this->actingAs($affiliate)
        ->get(route('dashboard'))
        ->assertRedirect(route('student.affiliate'));

    $this->actingAs($affiliate)
        ->get(route('affiliate.portal'))
        ->assertRedirect(route('student.affiliate'));

    $this->actingAs($affiliate)
        ->get(route('student.affiliate'))
        ->assertOk()
        ->assertSee('Portal Afiliator')
        ->assertDontSee('href="'.route('student.dashboard').'"', false)
        ->assertDontSee('Portal Mentor');

    $this->actingAs($affiliate)
        ->get(route('student.dashboard'))
        ->assertRedirect(route('student.affiliate'));

    $this->actingAs($affiliate)
        ->get('/admin')
        ->assertForbidden();
});

it('keeps admin roles strictly inside Filament and shows blocked notice cleanly', function () {
    foreach (['pemilik', 'staf_jaga', 'staf_konten'] as $role) {
        $admin = User::factory()->create(['name' => 'Admin '.$role]);
        $admin->assignRole($role);

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('student.dashboard'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('affiliate.portal'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('mentor.dashboard'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get(route('mentor.profile'))->assertRedirect(url('/admin'));
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    $owner = User::factory()->create(['name' => 'Admin Pusat']);
    $owner->assignRole('pemilik');

    $this->actingAs($owner)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Panel Admin')
        ->assertDontSee('href="'.route('student.dashboard').'"', false)
        ->assertDontSee('href="'.route('mentor.dashboard').'"', false);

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
        ->assertDontSee('Panel Admin')
        ->assertDontSee('Area Siswa')
        ->assertDontSee('Portal Mentor');

    $this->actingAs($blockedAdmin)
        ->get(route('student.dashboard'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($blockedAdmin)
        ->get(route('mentor.dashboard'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($blockedAdmin)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($blockedAdmin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Status Akun')
        ->assertDontSee('href="'.url('/admin').'"', false)
        ->assertDontSee('href="'.route('student.dashboard').'"', false)
        ->assertDontSee('href="'.route('mentor.dashboard').'"', false);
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
