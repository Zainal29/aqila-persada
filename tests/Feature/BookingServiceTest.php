<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Policies\InvoicePolicy;
use App\Policies\OrderPolicy;
use App\Policies\StudentReportPolicy;
use App\Services\BookingService;
use App\Services\DistanceService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('creates a regular booking atomically, ignores tampered prices, increments seat, creates weekly sessions, and normalizes phone_wa', function () {
    Setting::query()->where('key', 'tax_percent')->update(['value' => '10']);
    Setting::query()->where('key', 'payment_deadline_hours')->update(['value' => '3']);

    $student = User::factory()->create();
    $package = Package::query()->create([
        'name' => 'Reguler SD 4 Sesi',
        'slug' => 'reguler-sd-4',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'duration_minutes' => 90,
        'quota_per_class' => 5,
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
        'title' => 'Kelas Pagi SD',
        'day_schedule' => 'Sabtu 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 1,
        'status' => 'approved',
    ]);

    $service = app(BookingService::class);
    $firstSessionAt = now()->addDays(2)->startOfHour();

    $invoice = $service->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '0812-3456-7890',
        'scheduled_at' => $firstSessionAt->toDateTimeString(),
        // Attempted client tampering — must be ignored
        'base_price' => 1,
        'price' => 1,
        'distance_fee' => 0,
        'total_amount' => 1,
    ]);

    $branchClass->refresh();
    $student->refresh();

    expect($invoice->status)->toBe(InvoiceStatus::Pending)
        ->and((float) $invoice->amount)->toBe(220000.0)
        ->and((float) $invoice->order->base_price)->toBe(200000.0)
        ->and((float) $invoice->order->tax_amount)->toBe(20000.0)
        ->and((float) $invoice->order->total_amount)->toBe(220000.0)
        ->and($invoice->order->status)->toBe('awaiting_payment')
        ->and($invoice->order->total_sessions)->toBe(4)
        ->and($invoice->order->remaining_sessions)->toBe(4)
        ->and($invoice->order->sessions)->toHaveCount(4)
        ->and($invoice->order->sessions->first()->scheduled_at->toDateTimeString())->toBe($firstSessionAt->toDateTimeString())
        ->and($invoice->order->sessions->last()->scheduled_at->toDateTimeString())->toBe($firstSessionAt->copy()->addWeeks(3)->toDateTimeString())
        ->and($branchClass->seats_taken)->toBe(2)
        ->and($student->phone_wa)->toBe('6281234567890')
        ->and($invoice->payment_deadline_at->isFuture())->toBeTrue();
});

it('rejects regular booking when class capacity is full', function () {
    $student = User::factory()->create();
    $package = Package::query()->create([
        'name' => 'Reguler TK Penuh',
        'slug' => 'reguler-tk-penuh',
        'class_type' => 'reguler',
        'grade_level' => 'TK',
        'session_count' => 2,
        'price' => '150000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 5,
        'status' => 'approved',
    ]);
    $branchClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Penuh',
        'day_schedule' => 'Minggu 10:00',
        'seat_capacity' => 2,
        'seats_taken' => 2,
        'status' => 'approved',
    ]);

    expect(fn () => app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '+6281234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
    ]))->toThrow(ValidationException::class);
});

it('calculates private booking distance from selected mentor coordinates and falls back to central branch', function () {
    Setting::query()->where('key', 'distance_correction_factor')->update(['value' => '1.3']);
    Setting::query()->where('key', 'distance_rate_per_km')->update(['value' => '3000']);
    Setting::query()->where('key', 'distance_free_radius_km')->update(['value' => '1']);

    $student = User::factory()->create();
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
        'slug' => 'privat-smp-4',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => '400000.00',
        'is_active' => true,
    ]);

    $expected = app(DistanceService::class)->calculate(-6.2000000, 106.8166667, -6.2450000, 106.8166667);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'phone_wa' => '6281234567890',
        'scheduled_at' => now()->addDays(2)->toDateTimeString(),
        'student_address' => 'Jl. Melati No. 12',
        'student_lat' => -6.245,
        'student_lng' => 106.8166667,
        'distance_km' => 0,
        'distance_fee' => 0,
    ]);

    expect((float) $invoice->order->distance_km)->toBe($expected['distance_km'])
        ->and($invoice->order->billable_km)->toBe($expected['billable_km'])
        ->and((float) $invoice->order->distance_fee)->toBe($expected['distance_fee'])
        ->and((float) $invoice->amount)->toBe(400000.0 + $expected['distance_fee'])
        ->and($invoice->order->mentor_id)->toBe($mentorProfile->id);

    // Without mentor or central branch, must fail cleanly without dummy coordinates
    expect(fn () => app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'phone_wa' => '6281234567890',
        'scheduled_at' => now()->addDays(3)->toDateTimeString(),
        'student_address' => 'Jl. Anggrek No. 5',
        'student_lat' => -6.245,
        'student_lng' => 106.8166667,
    ]))->toThrow(ValidationException::class);

    // With approved central branch, succeeds using central branch coordinates
    $central = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $fallbackInvoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'phone_wa' => '6281234567890',
        'scheduled_at' => now()->addDays(3)->toDateTimeString(),
        'student_address' => 'Jl. Anggrek No. 5',
        'student_lat' => -6.245,
        'student_lng' => 106.8166667,
    ]);

    expect($fallbackInvoice->order->branch_id)->toBe($central->id)
        ->and($fallbackInvoice->order->mentor_id)->toBeNull()
        ->and((float) $fallbackInvoice->order->distance_km)->toBe($expected['distance_km']);
});

it('blocks booking for blocked accounts and when open invoice limit is reached', function () {
    Setting::query()->where('key', 'max_open_invoices_per_account')->update(['value' => '2']);

    $package = Package::query()->create([
        'name' => 'Privat SD',
        'slug' => 'privat-sd',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '100000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    expect(fn () => app(BookingService::class)->createBooking($blockedUser, [
        'package_id' => $package->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ]))->toThrow(ValidationException::class);

    $student = User::factory()->create();
    $payload = [
        'package_id' => $package->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ];

    $first = app(BookingService::class)->createBooking($student, $payload);
    $second = app(BookingService::class)->createBooking($student, $payload);
    $second->update(['status' => InvoiceStatus::WaitingVerification]);

    expect($first->status)->toBe(InvoiceStatus::Pending)
        ->and(fn () => app(BookingService::class)->createBooking($student, $payload))
        ->toThrow(ValidationException::class);
});

it('validates affiliate codes and rejects self-referrals or unapproved codes', function () {
    $package = Package::query()->create([
        'name' => 'Privat Afiliasi',
        'slug' => 'privat-afiliasi',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '100000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $student = User::factory()->create();
    $ownAffiliate = Affiliate::query()->create([
        'user_id' => $student->id,
        'referral_code' => 'OWN123',
        'bank_name' => 'BCA',
        'bank_account_number' => '111111',
        'bank_account_name' => 'Student',
        'status' => 'approved',
    ]);

    $otherUser = User::factory()->create();
    $validAffiliate = Affiliate::query()->create([
        'user_id' => $otherUser->id,
        'referral_code' => 'OK123',
        'bank_name' => 'BCA',
        'bank_account_number' => '222222',
        'bank_account_name' => 'Other',
        'status' => 'approved',
    ]);

    $pendingUser = User::factory()->create();
    Affiliate::query()->create([
        'user_id' => $pendingUser->id,
        'referral_code' => 'PEND123',
        'bank_name' => 'BCA',
        'bank_account_number' => '333333',
        'bank_account_name' => 'Pending',
        'status' => 'pending',
    ]);

    $basePayload = [
        'package_id' => $package->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ];

    expect(fn () => app(BookingService::class)->createBooking($student, [...$basePayload, 'affiliate_code' => $ownAffiliate->referral_code]))
        ->toThrow(ValidationException::class)
        ->and(fn () => app(BookingService::class)->createBooking($student, [...$basePayload, 'affiliate_code' => 'PEND123']))
        ->toThrow(ValidationException::class);

    $invoice = app(BookingService::class)->createBooking($student, [...$basePayload, 'affiliate_code' => $validAffiliate->referral_code]);

    expect($invoice->order->affiliate_id)->toBe($validAffiliate->id);
});

it('rejects invalid Indonesian WhatsApp numbers', function () {
    expect(fn () => BookingService::normalizeIndonesianPhone('021-123456'))->toThrow(ValidationException::class)
        ->and(fn () => BookingService::normalizeIndonesianPhone('abc'))->toThrow(ValidationException::class)
        ->and(BookingService::normalizeIndonesianPhone('+62 812-3456-7890'))->toBe('6281234567890');
});

it('enforces InvoicePolicy and OrderPolicy private address visibility rules', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'status' => 'approved',
    ]);

    $package = Package::query()->create([
        'name' => 'Privat Policy',
        'slug' => 'privat-policy',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 1,
        'price' => '250000.00',
        'is_active' => true,
    ]);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Jl. Rahasia No. 9',
        'student_lat' => -6.22,
        'student_lng' => 106.82,
    ]);

    /** @var Order $order */
    $order = $invoice->order;
    $invoicePolicy = new InvoicePolicy;
    $orderPolicy = new OrderPolicy;

    expect($invoicePolicy->view($student, $invoice))->toBeTrue()
        ->and($invoicePolicy->view($staff, $invoice))->toBeTrue()
        ->and($invoicePolicy->view($otherStudent, $invoice))->toBeFalse()
        ->and($invoicePolicy->view($contentStaff, $invoice))->toBeFalse()
        ->and($orderPolicy->viewPrivateAddress($student, $order))->toBeTrue()
        ->and($orderPolicy->viewPrivateAddress($staff, $order))->toBeTrue()
        ->and($orderPolicy->viewPrivateAddress($mentorUser, $order))->toBeFalse();

    $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now()]);
    $order->unsetRelation('latestInvoice');

    expect($orderPolicy->viewPrivateAddress($mentorUser, $order))->toBeTrue()
        ->and($orderPolicy->viewPrivateAddress($otherStudent, $order))->toBeFalse();
});

it('rejects private booking when student location exceeds mentor service radius', function () {
    Setting::query()->where('key', 'distance_correction_factor')->update(['value' => '1.3']);

    $student = User::factory()->create();
    $mentorUser = User::factory()->create();
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 5,
        'status' => 'approved',
    ]);
    $package = Package::query()->create([
        'name' => 'Privat Radius Terbatas',
        'slug' => 'privat-radius-terbatas',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => '350000.00',
        'is_active' => true,
    ]);

    $expected = app(DistanceService::class)->calculate(-6.2000000, 106.8166667, -6.3000000, 106.8166667);

    expect($expected['distance_km'])->toBeGreaterThan(5.0)
        ->and(fn () => app(BookingService::class)->createBooking($student, [
            'package_id' => $package->id,
            'mentor_id' => $mentorProfile->id,
            'phone_wa' => '081234567890',
            'scheduled_at' => now()->addDays(2)->toDateTimeString(),
            'student_address' => 'Jl. Luar Radius No. 1',
            'student_lat' => -6.3000000,
            'student_lng' => 106.8166667,
        ]))->toThrow(ValidationException::class, 'di luar radius layanan mentor')
        ->and(Order::query()->count())->toBe(0);
});

it('matches approved affiliate codes case-insensitively with surrounding whitespace', function () {
    $package = Package::query()->create([
        'name' => 'Privat Referral Kapital',
        'slug' => 'privat-referral-kapital',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 1,
        'price' => '120000.00',
        'is_active' => true,
    ]);
    Branch::query()->create([
        'name' => 'Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    $student = User::factory()->create();
    $affiliateUser = User::factory()->create();
    $affiliate = Affiliate::query()->create([
        'user_id' => $affiliateUser->id,
        'referral_code' => 'KODE99',
        'bank_name' => 'BCA',
        'bank_account_number' => '444444',
        'bank_account_name' => 'Afiliator Kapital',
        'status' => 'approved',
    ]);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'affiliate_code' => '  kode99  ',
        'phone_wa' => '081234567890',
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'student_address' => 'Alamat Siswa',
        'student_lat' => -6.21,
        'student_lng' => 106.82,
    ]);

    expect($invoice->order->affiliate_id)->toBe($affiliate->id);
});

it('enforces StudentReportPolicy create rules for approved mentors and owner', function () {
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentorWithoutProfile = User::factory()->create();
    $mentorWithoutProfile->assignRole('mentor');

    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'status' => 'pending',
    ]);

    $policy = new StudentReportPolicy;

    expect($policy->create($owner))->toBeTrue()
        ->and($policy->create($blockedOwner))->toBeFalse()
        ->and($policy->create($student))->toBeFalse()
        ->and($policy->create($mentorWithoutProfile))->toBeFalse()
        ->and($policy->create($mentorUser))->toBeFalse();

    $mentorProfile->update(['status' => 'approved']);
    $mentorUser->unsetRelation('mentorProfile');

    expect($policy->create($mentorUser))->toBeTrue();

    $mentorUser->update(['blocked_at' => now()]);

    expect($policy->create($mentorUser))->toBeFalse();
});
