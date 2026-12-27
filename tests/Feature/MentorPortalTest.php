<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\SessionTracking;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\MentorOperationsService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createMentorPortalFakePng(string $name = 'foto.png'): UploadedFile
{
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=', true);

    return UploadedFile::fake()->createWithContent($name, is_string($bytes) ? $bytes : '');
}

function createMentorPortalFakePdf(string $name = 'cv.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n% dummy pdf\n");
}

function createApprovedMentorPortalUser(): array
{
    $user = User::factory()->create();
    $user->assignRole('mentor');

    $profile = MentorProfile::query()->create([
        'user_id' => $user->id,
        'service_type' => 'keduanya',
        'bio' => 'Pengajar berpengalaman.',
        'address' => 'Jl. Mentor Portal No. 1',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    return [$user, $profile];
}

function createMentorPortalPackage(string $classType = 'privat', int $durationMinutes = 90): Package
{
    $uid = uniqid();

    return Package::query()->create([
        'name' => 'Paket '.ucfirst($classType).' '.$uid,
        'slug' => 'paket-'.$classType.'-'.$uid,
        'class_type' => $classType,
        'grade_level' => 'SD',
        'session_count' => 2,
        'duration_minutes' => $durationMinutes,
        'price' => '300000.00',
        'is_active' => true,
    ]);
}

function createMentorPortalOrderWithInvoice(
    User $student,
    Package $package,
    MentorProfile $mentor,
    bool $paid,
    string $address,
    int $totalSessions = 2,
): array {
    $uid = strtoupper(substr(uniqid(), -6));

    $order = Order::query()->create([
        'order_code' => 'ORD-MP-'.$uid,
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentor->id,
        'class_type' => $package->class_type,
        'grade_level' => $package->grade_level,
        'student_address' => $address,
        'student_lat' => '-6.2000000',
        'student_lng' => '106.8166667',
        'distance_km' => '1.00',
        'billable_km' => 1,
        'base_price' => '300000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '300000.00',
        'total_sessions' => $totalSessions,
        'remaining_sessions' => $totalSessions,
        'status' => $paid ? 'active' : 'awaiting_payment',
        'is_legacy_data' => false,
    ]);

    $invoice = Invoice::query()->create([
        'invoice_number' => 'INV-MP-'.$uid,
        'order_id' => $order->id,
        'student_id' => $student->id,
        'amount' => '300000.00',
        'status' => $paid ? InvoiceStatus::Paid : InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addDay(),
        'paid_at' => $paid ? now() : null,
    ]);

    return [$order, $invoice];
}

it('redirects guests to login, limits mentor work routes to mentors, and keeps mentor application open for web users', function () {
    $workRoutes = [
        'mentor.dashboard',
        'mentor.sessions',
        'mentor.branch',
        'mentor.reports',
        'mentor.payouts',
    ];

    foreach ([...$workRoutes, 'mentor.profile'] as $routeName) {
        $this->get(route($routeName))->assertRedirect(route('login'));
    }

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $this->actingAs($student)->get(route('mentor.profile'))->assertOk();
    foreach ($workRoutes as $routeName) {
        $this->actingAs($student)->get(route($routeName))->assertRedirect(route('mentor.profile'));
    }

    $mentor = User::factory()->create();
    $mentor->assignRole('mentor');

    foreach ([...$workRoutes, 'mentor.profile'] as $routeName) {
        $this->actingAs($mentor)->get(route($routeName))->assertOk();
    }
});

it('handles mentor profile submission, private document storage, duplicate prevention, and reapply after rejection', function () {
    $user = User::factory()->create();

    // Privat/keduanya requires coordinates
    Livewire::actingAs($user)
        ->test('pages::mentor.profile')
        ->set('serviceType', 'keduanya')
        ->set('homeLat', '')
        ->set('homeLng', '')
        ->call('submit')
        ->assertHasErrors(['home_lat']);

    // Valid apply stores CV and certificate on local (private) disk only
    Livewire::actingAs($user)
        ->test('pages::mentor.profile')
        ->set('phoneWa', '081234567890')
        ->set('serviceType', 'keduanya')
        ->set('bio', 'Lulusan Pendidikan Matematika')
        ->set('address', 'Jl. Pengajar No. 12')
        ->set('homeLat', '-6.2000000')
        ->set('homeLng', '106.8166667')
        ->set('serviceRadiusKm', 12)
        ->set('cvFile', createMentorPortalFakePdf('cv-mentor.pdf'))
        ->set('certificateFile', createMentorPortalFakePng('sertifikat.png'))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Pengajuan profil mentor berhasil dikirim');

    $profile = MentorProfile::query()->where('user_id', $user->id)->firstOrFail();

    expect($profile->status)->toBe('pending')
        ->and($profile->cv_path)->not->toBeNull()
        ->and($profile->certificate_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $profile->cv_path))->toBeTrue()
        ->and(Storage::disk('local')->exists((string) $profile->certificate_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty()
        ->and($user->fresh()->phone_wa)->not->toBeNull();

    // Duplicate apply while pending is rejected
    expect(fn () => app(MentorOperationsService::class)->applyProfile($user, [
        'service_type' => 'reguler',
        'service_radius_km' => 5,
    ]))->toThrow(ValidationException::class);

    // Reject -> reapply preserves existing private doc path when not replaced
    $originalCvPath = $profile->cv_path;
    $profile->update([
        'status' => 'rejected',
        'rejection_reason' => 'Bio kurang lengkap.',
    ]);

    Livewire::actingAs($user)
        ->test('pages::mentor.profile')
        ->set('bio', 'Lulusan Pendidikan Matematika, 5 tahun mengajar.')
        ->call('submit')
        ->assertHasNoErrors();

    $profile->refresh();
    expect($profile->status)->toBe('pending')
        ->and($profile->rejection_reason)->toBeNull()
        ->and($profile->cv_path)->toBe($originalCvPath);

    // Blocked user cannot apply
    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    expect(fn () => app(MentorOperationsService::class)->applyProfile($blockedUser, [
        'service_type' => 'reguler',
        'service_radius_km' => 5,
    ]))->toThrow(AuthorizationException::class);
});

it('limits each approved mentor to one independent branch and validates regular class proposals', function () {
    $pendingUser = User::factory()->create();
    MentorProfile::query()->create([
        'user_id' => $pendingUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'pending',
    ]);

    expect(fn () => app(MentorOperationsService::class)->applyBranch($pendingUser, [
        'name' => 'Cabang Ditolak',
        'address' => 'Jl. Test',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 5,
        'agreement_accepted' => true,
    ]))->toThrow(AuthorizationException::class);

    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    $regularPackage = createMentorPortalPackage('reguler', 90);
    $privatePackage = createMentorPortalPackage('privat', 90);

    // Missing agreement checkbox
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('name', 'Cabang Mandiri Cakung')
        ->set('address', 'Jl. Cakung Barat No. 5')
        ->set('lat', '-6.1850000')
        ->set('lng', '106.9350000')
        ->set('capacity', 6)
        ->set('agreementAccepted', false)
        ->call('submitBranch')
        ->assertHasErrors(['agreement_accepted']);

    // Valid apply with photo on public disk
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('name', 'Cabang Mandiri Cakung')
        ->set('address', 'Jl. Cakung Barat No. 5')
        ->set('lat', '-6.1850000')
        ->set('lng', '106.9350000')
        ->set('capacity', 6)
        ->set('agreementAccepted', true)
        ->set('photos', [createMentorPortalFakePng('ruang-kelas.png')])
        ->call('submitBranch')
        ->assertHasNoErrors();

    $branch = Branch::query()->where('mentor_id', $mentorProfile->id)->firstOrFail();
    expect($branch->status)->toBe('pending')
        ->and($branch->is_central)->toBeFalse()
        ->and($branch->photos)->toBeArray()->toHaveCount(1)
        ->and(Storage::disk('public')->exists((string) $branch->photos[0]))->toBeTrue();

    // Cannot submit second branch while pending
    expect(fn () => app(MentorOperationsService::class)->applyBranch($mentorUser, [
        'name' => 'Cabang Kedua',
        'address' => 'Jl. Lain',
        'lat' => '-6.1850000',
        'lng' => '106.9350000',
        'capacity' => 5,
        'agreement_accepted' => true,
    ]))->toThrow(ValidationException::class);

    // Reject -> reapply works
    $branch->update(['status' => 'rejected', 'rejection_reason' => 'Foto kurang jelas']);
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('agreementAccepted', true)
        ->call('submitBranch')
        ->assertHasNoErrors();

    expect($branch->fresh()->status)->toBe('pending');

    // Approve branch and validate class proposals
    $branch->update(['status' => 'approved', 'verified_at' => null]);

    // Over capacity rejected
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('packageId', (string) $regularPackage->id)
        ->set('classTitle', 'Kelas Over')
        ->set('daySchedule', 'Sabtu 09:00')
        ->set('seatCapacity', 8)
        ->call('submitBranchClass')
        ->assertHasErrors(['seat_capacity']);

    // Private package rejected
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('packageId', (string) $privatePackage->id)
        ->set('classTitle', 'Kelas Privat Salah')
        ->set('daySchedule', 'Sabtu 09:00')
        ->set('seatCapacity', 4)
        ->call('submitBranchClass')
        ->assertHasErrors(['package_id']);

    // Valid regular class created as pending
    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.branch')
        ->set('packageId', (string) $regularPackage->id)
        ->set('classTitle', 'Kelas Matematika SD Pagi')
        ->set('daySchedule', 'Sabtu 09:00')
        ->set('seatCapacity', 6)
        ->call('submitBranchClass')
        ->assertHasNoErrors()
        ->assertSee('Kelas Matematika SD Pagi');

    $branchClass = BranchClass::query()->where('branch_id', $branch->id)->firstOrFail();
    expect($branchClass->status)->toBe('pending')
        ->and($branchClass->seats_taken)->toBe(0);
});

it('enforces paid-only private address visibility and runs full session execution with GPS radius and duration flagging', function () {
    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    [$otherMentorUser] = createApprovedMentorPortalUser();

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $package = createMentorPortalPackage('privat', 90);

    [$unpaidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, false, 'Jl. Rahasia Belum Lunas No. 11', 1);
    ClassSession::query()->create([
        'order_id' => $unpaidOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDay(),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);

    [$paidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Rahasia Lunas No. 99', 2);
    $session1 = ClassSession::query()->create([
        'order_id' => $paidOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addHours(2),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);
    $session2 = ClassSession::query()->create([
        'order_id' => $paidOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 2,
        'scheduled_at' => now()->addDays(2),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);

    expect($mentorUser->can('viewPrivateAddress', $unpaidOrder))->toBeFalse()
        ->and($mentorUser->can('viewPrivateAddress', $paidOrder))->toBeTrue();

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.sessions')
        ->assertDontSee('Jl. Rahasia Belum Lunas No. 11')
        ->assertSee('Jl. Rahasia Lunas No. 99')
        ->call('selectSession', $session1->id)
        ->call('acceptSession', $session1->id)
        ->set('gpsLat', '-6.2200000')
        ->set('gpsLng', '106.8166667')
        ->call('departSession', $session1->id)
        ->set('gpsLat', '-6.2001000')
        ->set('gpsLng', '106.8167000')
        ->call('saveTracking', $session1->id)
        ->set('gpsLat', '-6.2000500')
        ->set('gpsLng', '106.8166800')
        ->call('arriveSession', $session1->id)
        ->call('beginSession', $session1->id)
        ->assertHasNoErrors();

    $session1->refresh();
    expect($session1->mentor_response)->toBe('accepted')
        ->and($session1->status)->toBe('ongoing')
        ->and($session1->departed_at)->not->toBeNull()
        ->and($session1->arrived_at)->not->toBeNull()
        ->and($session1->started_at)->not->toBeNull();

    $trackings = SessionTracking::query()->where('class_session_id', $session1->id)->orderBy('id')->get();
    expect($trackings)->toHaveCount(3)
        ->and($trackings[0]->is_out_of_radius)->toBeTrue()
        ->and($trackings[1]->is_out_of_radius)->toBeFalse()
        ->and($trackings[2]->is_out_of_radius)->toBeFalse();

    // Short duration without parent approval triggers duration_flagged
    $session1->update(['started_at' => now()->subMinutes(30)]);

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.sessions')
        ->call('selectSession', $session1->id)
        ->set('studentPresent', true)
        ->set('earlyFinishApprovedByParent', false)
        ->set('attendanceNote', 'Materi selesai cepat')
        ->call('finishSession', $session1->id)
        ->assertHasNoErrors();

    $session1->refresh();
    $paidOrder->refresh();
    expect($session1->status)->toBe('completed')
        ->and($session1->student_present)->toBeTrue()
        ->and($session1->duration_flagged)->toBeTrue()
        ->and($session1->actual_minutes)->toBeLessThan(68)
        ->and($paidOrder->remaining_sessions)->toBe(1)
        ->and($paidOrder->status)->toBe('active');

    // Second session short duration WITH parent approval is NOT flagged and completes the order
    $service = app(MentorOperationsService::class);
    $service->respondToSession($mentorUser, $session2, true);
    $service->markArrived($mentorUser, $session2, -6.2000000, 106.8166667);
    $service->startSession($mentorUser, $session2);
    $session2->update(['started_at' => now()->subMinutes(30)]);
    $completed2 = $service->completeSession($mentorUser, $session2, true, true);

    expect($completed2->duration_flagged)->toBeFalse()
        ->and($paidOrder->fresh()->remaining_sessions)->toBe(0)
        ->and($paidOrder->fresh()->status)->toBe('completed');

    // Reject flow and cross-mentor authorization block
    [$anotherOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Lain No. 2', 1);
    $session3 = ClassSession::query()->create([
        'order_id' => $anotherOrder->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDays(3),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
    ]);

    expect(fn () => $service->respondToSession($otherMentorUser, $session3, true))
        ->toThrow(AuthorizationException::class);

    $service->respondToSession($mentorUser, $session3, false, 'Bentrok jadwal.');
    expect($session3->fresh()->mentor_response)->toBe('rejected')
        ->and($session3->fresh()->attendance_note)->toBe('Bentrok jadwal.');
});

it('requires private no-show proof photo when student is absent and restricts photo access', function () {
    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    [$otherMentorUser] = createApprovedMentorPortalUser();

    $student = User::factory()->create();
    $student->assignRole('siswa');
    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');
    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');
    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $package = createMentorPortalPackage('privat', 90);
    [$order] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Tidak Hadir No. 7', 1);
    $session = ClassSession::query()->create([
        'order_id' => $order->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addHour(),
        'mentor_response' => 'accepted',
        'status' => 'arrived',
        'arrived_at' => now(),
    ]);

    // Missing photo throws ValidationException
    expect(fn () => app(MentorOperationsService::class)->completeSession($mentorUser, $session, false, false, 'Siswa tidak di rumah', null))
        ->toThrow(ValidationException::class);

    $url = route('sessions.no-show-photo.show', $session);
    $this->get($url)->assertRedirect(route('login'));

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.sessions')
        ->call('selectSession', $session->id)
        ->set('studentPresent', false)
        ->set('noShowPhoto', createMentorPortalFakePng('bukti-absen.png'))
        ->set('attendanceNote', 'Sudah menunggu 20 menit')
        ->call('finishSession', $session->id)
        ->assertHasNoErrors();

    $session->refresh();
    expect($session->status)->toBe('completed')
        ->and($session->student_present)->toBeFalse()
        ->and($session->duration_flagged)->toBeFalse()
        ->and($session->no_show_photo_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $session->no_show_photo_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();

    $this->actingAs($otherStudent)->get($url)->assertForbidden();
    $this->actingAs($otherMentorUser)->get($url)->assertForbidden();
    $this->actingAs($blockedOwner)->get($url)->assertForbidden();

    $response = $this->actingAs($mentorUser)->get($url);
    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $response->headers->get('Cache-Control'))->toContain('private');

    $this->actingAs($student)->get($url)->assertOk();
    $this->actingAs($staff)->get($url)->assertOk();
    $this->actingAs($owner)->get($url)->assertOk();

    // Path traversal returns 404
    $session->update(['no_show_photo_path' => '../secret.png']);
    $this->actingAs($owner)->get($url)->assertNotFound();
});

it('issues QR reports only for assigned paid orders and displays mentor payouts accurately', function () {
    [$mentorUser, $mentorProfile] = createApprovedMentorPortalUser();
    [$otherMentorUser, $otherMentorProfile] = createApprovedMentorPortalUser();

    $student = User::factory()->create();
    $student->assignRole('siswa');
    $package = createMentorPortalPackage('privat', 90);

    [$paidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, true, 'Jl. Rapor No. 1', 1);
    [$unpaidOrder] = createMentorPortalOrderWithInvoice($student, $package, $mentorProfile, false, 'Jl. Rapor No. 2', 1);
    [$otherOrder] = createMentorPortalOrderWithInvoice($student, $package, $otherMentorProfile, true, 'Jl. Rapor No. 3', 1);

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.reports')
        ->set('orderId', (string) $paidOrder->id)
        ->set('summary', 'Siswa menguasai perkalian dan pembagian pecahan dengan baik.')
        ->call('issue')
        ->assertHasNoErrors()
        ->assertSee('Rapor QR berhasil diterbitkan');

    $report = StudentReport::query()->where('order_id', $paidOrder->id)->firstOrFail();
    expect(strlen($report->qr_token))->toBe(48)
        ->and($report->mentor_id)->toBe($mentorProfile->id)
        ->and($report->student_id)->toBe($student->id);

    $this->get(route('reports.verify', $report->qr_token))->assertOk();

    $service = app(MentorOperationsService::class);
    expect(fn () => $service->issueReport($mentorUser, $unpaidOrder, 'Rapor tidak sah'))
        ->toThrow(ValidationException::class)
        ->and(fn () => $service->issueReport($mentorUser, $otherOrder, 'Rapor mentor lain'))
        ->toThrow(AuthorizationException::class);

    MentorPayout::query()->create([
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'session_honor',
        'amount' => '150000.00',
        'status' => 'pending',
    ]);
    MentorPayout::query()->create([
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'session_honor',
        'amount' => '50000.00',
        'status' => 'held',
        'hold_reason' => 'Verifikasi durasi',
    ]);
    MentorPayout::query()->create([
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'branch_commission',
        'amount' => '300000.00',
        'status' => 'paid',
        'paid_at' => now(),
    ]);
    MentorPayout::query()->create([
        'mentor_id' => $otherMentorProfile->id,
        'payout_type' => 'session_honor',
        'amount' => '999000.00',
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    Livewire::actingAs($mentorUser)
        ->test('pages::mentor.payouts')
        ->assertOk()
        ->assertSee('Rp 150.000')
        ->assertSee('Rp 50.000')
        ->assertSee('Rp 300.000')
        ->assertSee('Verifikasi durasi')
        ->assertDontSee('Rp 999.000');
});
