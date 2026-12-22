<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\DistanceService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('saves guest choices to booking draft session and restores them on revisit', function () {
    $package = Package::query()->create([
        'name' => 'Privat SD Draft',
        'slug' => 'privat-sd-draft',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 4,
        'price' => '300000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    Livewire::test('pages::booking.create')
        ->set('classType', 'privat')
        ->set('gradeLevel', 'SD')
        ->set('packageId', $package->id)
        ->set('studentAddress', 'Jl. Draft No. 10')
        ->call('setCoordinates', -6.225, 106.825)
        ->set('scheduledAt', '2026-12-30T09:00')
        ->call('saveDraft')
        ->assertSet('draftSaved', true)
        ->assertSessionHas('url.intended', route('booking.create'))
        ->assertSessionHas('booking.draft', function (array $draft) use ($package): bool {
            return $draft['class_type'] === 'privat'
                && $draft['package_id'] === $package->id
                && $draft['student_address'] === 'Jl. Draft No. 10';
        });

    Livewire::test('pages::booking.create')
        ->assertSet('classType', 'privat')
        ->assertSet('packageId', $package->id)
        ->assertSet('studentAddress', 'Jl. Draft No. 10')
        ->assertSet('studentLat', '-6.2250000')
        ->assertSet('studentLng', '106.8250000')
        ->assertSet('draftSaved', true);
});

it('preserves booking draft and redirects back to booking page after Fortify email login', function () {
    $user = User::factory()->create();
    $package = Package::query()->create([
        'name' => 'Reguler SMP Draft',
        'slug' => 'reguler-smp-draft',
        'class_type' => 'reguler',
        'grade_level' => 'SMP',
        'session_count' => 8,
        'price' => '450000.00',
        'is_active' => true,
    ]);

    $draft = [
        'class_type' => 'reguler',
        'grade_level' => 'SMP',
        'package_id' => $package->id,
        'scheduled_at' => '2026-12-30T10:00',
    ];

    $response = $this->withSession([
        'booking.draft' => $draft,
        'url.intended' => route('booking.create'),
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('booking.create'))
        ->assertSessionHas('booking.draft', $draft);

    $this->assertAuthenticatedAs($user);
});

it('allows authenticated user to book a regular package via Livewire and clears draft', function () {
    $student = User::factory()->create(['phone_wa' => '081234567890']);
    $student->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Reguler SD 4 Sesi',
        'slug' => 'reguler-sd-livewire',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'price' => '200000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    $branchClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Reguler A',
        'day_schedule' => 'Sabtu 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 0,
        'status' => 'approved',
    ]);

    session()->put('booking.draft', ['package_id' => $package->id]);

    $component = Livewire::actingAs($student)
        ->test('pages::booking.create')
        ->set('classType', 'reguler')
        ->set('gradeLevel', 'SD')
        ->set('packageId', $package->id)
        ->set('branchId', $branch->id)
        ->set('branchClassId', $branchClass->id)
        ->set('scheduledAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('phoneWa', '0812-3456-7890')
        ->call('submitBooking')
        ->assertHasNoErrors();

    $invoice = Invoice::query()->where('student_id', $student->id)->first();

    expect($invoice)->not->toBeNull()
        ->and((float) $invoice->amount)->toBe(200000.0)
        ->and($branchClass->fresh()->seats_taken)->toBe(1)
        ->and(session()->has('booking.draft'))->toBeFalse();

    $component->assertRedirect(route('payment.show', ['invoice' => $invoice->id]));
});

it('allows authenticated user to book a private package with server-computed distance fee', function () {
    Setting::query()->where('key', 'distance_correction_factor')->update(['value' => '1.3']);
    Setting::query()->where('key', 'distance_rate_per_km')->update(['value' => '3000']);
    Setting::query()->where('key', 'distance_free_radius_km')->update(['value' => '1']);

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentorUser = User::factory()->create();
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 15,
        'status' => 'approved',
    ]);
    $package = Package::query()->create([
        'name' => 'Privat SMP 4 Sesi',
        'slug' => 'privat-smp-livewire',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => '350000.00',
        'is_active' => true,
    ]);

    $expected = app(DistanceService::class)->calculate(-6.2000000, 106.8166667, -6.245, 106.8166667);

    $component = Livewire::actingAs($student)
        ->test('pages::booking.create')
        ->set('classType', 'privat')
        ->set('gradeLevel', 'SMP')
        ->set('packageId', $package->id)
        ->set('mentorId', $mentorProfile->id)
        ->set('studentAddress', 'Jl. Mawar No. 12')
        ->call('setCoordinates', -6.245, 106.8166667)
        ->set('scheduledAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('phoneWa', '081234567890')
        ->call('submitBooking')
        ->assertHasNoErrors();

    $invoice = Invoice::query()->where('student_id', $student->id)->first();

    expect($invoice)->not->toBeNull()
        ->and((float) $invoice->order->distance_km)->toBe($expected['distance_km'])
        ->and((float) $invoice->order->distance_fee)->toBe($expected['distance_fee'])
        ->and((float) $invoice->amount)->toBe(350000.0 + $expected['distance_fee']);

    $component->assertRedirect(route('payment.show', ['invoice' => $invoice->id]));
});

it('shows temporary hold warning when account is blocked or reaches open invoice limit', function () {
    Setting::query()->where('key', 'max_open_invoices_per_account')->update(['value' => '1']);

    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    $blockedUser->assignRole('siswa');

    Livewire::actingAs($blockedUser)
        ->test('pages::booking.create')
        ->assertSee('Akun Ditahan Sementara');

    $limitedUser = User::factory()->create();
    $limitedUser->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Privat Limit',
        'slug' => 'privat-limit',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '100000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    $order = $limitedUser->studentOrders()->create([
        'order_code' => 'ORD-LIMIT-1',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'base_price' => '100000.00',
        'total_amount' => '100000.00',
        'total_sessions' => 1,
        'remaining_sessions' => 1,
        'status' => 'awaiting_payment',
    ]);
    $limitedUser->invoices()->create([
        'invoice_number' => 'INV-LIMIT-1',
        'order_id' => $order->id,
        'amount' => '100000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    Livewire::actingAs($limitedUser)
        ->test('pages::booking.create')
        ->assertSee('Tahan Sementara: Batas Tagihan Tercapai')
        ->assertSee('INV-LIMIT-1');
});
