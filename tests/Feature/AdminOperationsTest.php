<?php

use App\Filament\Resources\Complaints\ComplaintResource;
use App\Filament\Resources\Complaints\Pages\ListComplaints;
use App\Filament\Resources\Complaints\Pages\ViewComplaint;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\Materials\Pages\CreateMaterial;
use App\Filament\Resources\Materials\Pages\EditMaterial;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Filament\Resources\Materials\Pages\ViewMaterial;
use App\Filament\Resources\StudentReports\Pages\ListStudentReports;
use App\Filament\Resources\StudentReports\Pages\ViewStudentReport;
use App\Filament\Resources\StudentReports\StudentReportResource;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\Material;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\AdminOperationsService;
use Database\Seeders\BimbelFoundationSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function adminOpsFakePdf(string $name = 'modul-sd.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n",
    );
}

function adminOpsCreateActors(): array
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');

    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    return [$owner, $staff, $student, $mentorUser, $mentorProfile];
}

function adminOpsCreateOrderWithSession(User $student, MentorProfile $mentorProfile, string $sessionStatus = 'scheduled'): array
{
    $uid = strtoupper(substr(uniqid(), -6));

    $package = Package::query()->create([
        'name' => 'Paket Ops '.$uid,
        'slug' => 'paket-ops-'.strtolower($uid),
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 2,
        'duration_minutes' => 90,
        'price' => '350000.00',
        'is_active' => true,
    ]);

    $order = Order::query()->create([
        'order_code' => 'ORD-OPS-'.$uid,
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'base_price' => '350000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '350000.00',
        'total_sessions' => 2,
        'remaining_sessions' => 2,
        'status' => 'active',
        'is_legacy_data' => false,
    ]);

    $session = ClassSession::query()->create([
        'order_id' => $order->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDays(2),
        'mentor_response' => 'accepted',
        'status' => $sessionStatus,
    ]);

    return [$package, $order, $session];
}

it('enforces role-based HTTP access for daily operations resources', function () {
    [$owner, $staff, $student, $mentorUser] = adminOpsCreateActors();

    foreach ([$student, $mentorUser] as $unauthorized) {
        $this->actingAs($unauthorized)->get(ComplaintResource::getUrl('index'))->assertForbidden();
        $this->actingAs($unauthorized)->get(MaterialResource::getUrl('index'))->assertForbidden();
        $this->actingAs($unauthorized)->get(StudentReportResource::getUrl('index'))->assertForbidden();
    }

    foreach ([$staff, $owner] as $allowed) {
        $this->actingAs($allowed)->get(ComplaintResource::getUrl('index'))->assertOk();
        $this->actingAs($allowed)->get(MaterialResource::getUrl('index'))->assertOk();
        $this->actingAs($allowed)->get(StudentReportResource::getUrl('index'))->assertOk();
    }

    $this->actingAs($staff)->get(MaterialResource::getUrl('create'))->assertForbidden();
    $this->actingAs($owner)->get(MaterialResource::getUrl('create'))->assertOk();
});

it('handles complaint review and reschedule or manual resolution workflows', function () {
    [, $staff, $student, , $mentorProfile] = adminOpsCreateActors();
    $blockedStaff = User::factory()->create(['blocked_at' => now()]);
    $blockedStaff->assignRole('staf_jaga');

    [, $order, $session] = adminOpsCreateOrderWithSession($student, $mentorProfile, 'cancelled');
    $complaint = Complaint::query()->create([
        'order_id' => $order->id,
        'class_session_id' => $session->id,
        'user_id' => $student->id,
        'subject' => 'Minta Jadwal Ulang Sesi #1',
        'description' => 'Siswa sakit dan butuh jadwal pengganti.',
        'status' => 'open',
    ]);

    $service = app(AdminOperationsService::class);
    expect(fn () => $service->startReview($student, $complaint))->toThrow(AuthorizationException::class)
        ->and(fn () => $service->startReview($blockedStaff, $complaint))->toThrow(AuthorizationException::class);

    // Staf jaga mulai tinjau lewat Filament
    Livewire::actingAs($staff)
        ->test(ViewComplaint::class, ['record' => $complaint->id])
        ->assertActionVisible('startReview')
        ->callAction('startReview')
        ->assertHasNoActionErrors();

    expect($complaint->fresh()->status)->toBe('reviewing')
        ->and($complaint->fresh()->handled_by)->toBe($staff->id);

    // Jadwal masa lalu ditolak
    expect(fn () => $service->resolveComplaint($staff, $complaint->fresh(), 'reschedule', 'Tes gagal', now()->subHour()))
        ->toThrow(ValidationException::class);

    // Staf jaga selesaikan dengan jadwal ulang sesi yang sebelumnya dibatalkan
    $newDate = now()->addDays(5)->setSeconds(0);
    Livewire::actingAs($staff)
        ->test(ViewComplaint::class, ['record' => $complaint->id])
        ->assertActionVisible('resolve')
        ->callAction('resolve', data: [
            'resolution_action' => 'reschedule',
            'scheduled_at' => $newDate->format('Y-m-d H:i:s'),
            'admin_note' => 'Sudah dikonfirmasi dengan orang tua siswa.',
        ])
        ->assertHasNoActionErrors();

    $complaint->refresh();
    $session->refresh();

    expect($complaint->status)->toBe('resolved')
        ->and($complaint->resolution_action)->toBe('reschedule')
        ->and($complaint->handled_by)->toBe($staff->id)
        ->and($complaint->resolved_at)->not->toBeNull()
        ->and($session->status)->toBe('rescheduled')
        ->and($session->mentor_response)->toBe('pending');

    // Keluhan yang sudah selesai tidak bisa diproses ulang
    expect(fn () => $service->resolveComplaint($staff, $complaint, 'dismissed', 'Coba ulang'))
        ->toThrow(ValidationException::class);

    // Keluhan tanpa sesi hanya mendukung penyelesaian non-reschedule
    $generalComplaint = Complaint::query()->create([
        'order_id' => $order->id,
        'class_session_id' => null,
        'user_id' => $student->id,
        'subject' => 'Pertanyaan Administrasi',
        'description' => 'Butuh konfirmasi jadwal umum.',
        'status' => 'open',
    ]);

    expect(fn () => $service->resolveComplaint($staff, $generalComplaint, 'reschedule', 'Tidak ada sesi', now()->addDays(2)))
        ->toThrow(ValidationException::class);

    $service->resolveComplaint($staff, $generalComplaint, 'manual_admin_support', 'Sudah ditangani via WhatsApp resmi.');
    expect($generalComplaint->fresh()->status)->toBe('resolved')
        ->and($generalComplaint->fresh()->resolution_action)->toBe('manual_admin_support');

    Livewire::actingAs($staff)
        ->test(ListComplaints::class)
        ->assertCanSeeTableRecords([$complaint, $generalComplaint]);
});

it('allows owner to manage materials with private disk uploads while staff is read-only', function () {
    [$owner, $staff, $student, , $mentorProfile] = adminOpsCreateActors();
    [$package] = adminOpsCreateOrderWithSession($student, $mentorProfile);

    $pdf = adminOpsFakePdf('modul-matematika.pdf');

    Livewire::actingAs($owner)
        ->test(CreateMaterial::class)
        ->fillForm([
            'title' => 'Modul Pecahan SD',
            'grade_level' => 'SD',
            'package_id' => $package->id,
            'is_published' => true,
            'file_path' => $pdf,
            'content' => 'Latihan dasar penjumlahan dan pengurangan pecahan.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $material = Material::query()->where('title', 'Modul Pecahan SD')->firstOrFail();

    expect($material->file_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $material->file_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();

    Livewire::actingAs($owner)
        ->test(EditMaterial::class, ['record' => $material->id])
        ->fillForm([
            'title' => 'Modul Pecahan SD Revisi',
            'is_published' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($material->fresh()->title)->toBe('Modul Pecahan SD Revisi')
        ->and($material->fresh()->is_published)->toBeFalse();

    Livewire::actingAs($staff)
        ->test(ListMaterials::class)
        ->assertCanSeeTableRecords([$material])
        ->assertActionHidden('create');

    Livewire::actingAs($owner)
        ->test(ViewMaterial::class, ['record' => $material->id])
        ->assertSee('Modul Pecahan SD Revisi');
});

it('displays student reports read-only for owner and staff', function () {
    [$owner, $staff, $student, , $mentorProfile] = adminOpsCreateActors();
    [, $order] = adminOpsCreateOrderWithSession($student, $mentorProfile);

    $report = StudentReport::query()->create([
        'order_id' => $order->id,
        'student_id' => $student->id,
        'mentor_id' => $mentorProfile->id,
        'qr_token' => Str::random(48),
        'summary' => 'Perkembangan belajar sangat stabil.',
        'issued_at' => now(),
    ]);

    expect(StudentReportResource::canCreate())->toBeFalse();

    Livewire::actingAs($staff)
        ->test(ListStudentReports::class)
        ->assertCanSeeTableRecords([$report]);

    Livewire::actingAs($owner)
        ->test(ViewStudentReport::class, ['record' => $report->id])
        ->assertSee($report->qr_token)
        ->assertSee('Perkembangan belajar sangat stabil.');
});
