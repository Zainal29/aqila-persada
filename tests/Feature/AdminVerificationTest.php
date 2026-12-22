<?php

use App\Filament\Resources\Affiliates\Pages\ListAffiliates;
use App\Filament\Resources\Affiliates\Pages\ViewAffiliate;
use App\Filament\Resources\BranchClasses\Pages\ListBranchClasses;
use App\Filament\Resources\BranchClasses\Pages\ViewBranchClass;
use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Filament\Resources\Branches\Pages\ViewBranch;
use App\Filament\Resources\MentorProfiles\Pages\ListMentorProfiles;
use App\Filament\Resources\MentorProfiles\Pages\ViewMentorProfile;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\MentorProfile;
use App\Models\Package;
use App\Models\User;
use App\Services\AdminVerificationService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createAdminVerifOwner(): User
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    return $owner;
}

function createAdminVerifPackage(): Package
{
    return Package::query()->create([
        'name' => 'Paket Reguler Verif '.uniqid(),
        'slug' => 'paket-reguler-verif-'.uniqid(),
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'price' => '250000.00',
        'is_active' => true,
    ]);
}

function createAdminVerifMentorProfile(?User $user = null, string $status = 'pending'): MentorProfile
{
    $mentorUser = $user ?? User::factory()->create();

    return MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'keduanya',
        'bio' => 'Pengajar berpengalaman.',
        'address' => 'Jl. Mentor No. 1',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => $status,
    ]);
}

function createAdminVerifBranch(?MentorProfile $mentor = null, string $status = 'pending', bool $isCentral = false, int $capacity = 10): Branch
{
    return Branch::query()->create([
        'mentor_id' => $mentor?->id,
        'name' => 'Cabang '.uniqid(),
        'is_central' => $isCentral,
        'address' => 'Jl. Cabang No. 2',
        'lat' => '-6.2100000',
        'lng' => '106.8200000',
        'capacity' => $capacity,
        'status' => $status,
    ]);
}

function createAdminVerifAffiliate(?User $user = null, string $status = 'pending', bool $duplicateFlag = false): Affiliate
{
    $affiliateUser = $user ?? User::factory()->create();

    return Affiliate::query()->create([
        'user_id' => $affiliateUser->id,
        'referral_code' => 'AQ'.strtoupper(substr(uniqid(), -6)),
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_name' => 'Pemilik Rekening',
        'status' => $status,
        'duplicate_account_flag' => $duplicateFlag,
    ]);
}

it('allows owner to approve and reject pending mentor profiles via Filament actions', function () {
    $owner = createAdminVerifOwner();
    $mentorToApprove = createAdminVerifMentorProfile();
    $mentorToReject = createAdminVerifMentorProfile();

    Livewire::actingAs($owner)
        ->test(ViewMentorProfile::class, ['record' => $mentorToApprove->id])
        ->callAction('approve')
        ->assertNotified('Mentor Disetujui');

    $mentorToApprove->refresh();

    expect($mentorToApprove->status)->toBe('approved')
        ->and($mentorToApprove->verified_by)->toBe($owner->id)
        ->and($mentorToApprove->verified_at)->not->toBeNull()
        ->and($mentorToApprove->rejection_reason)->toBeNull()
        ->and($mentorToApprove->user->fresh()->hasRole('mentor'))->toBeTrue();

    expect(fn () => app(AdminVerificationService::class)->approveMentor($owner, $mentorToApprove))
        ->toThrow(ValidationException::class);

    Livewire::actingAs($owner)
        ->test(ViewMentorProfile::class, ['record' => $mentorToReject->id])
        ->callAction('reject', [
            'rejection_reason' => 'Dokumen CV belum terbaca jelas.',
        ])
        ->assertNotified('Pengajuan Mentor Ditolak');

    $mentorToReject->refresh();

    expect($mentorToReject->status)->toBe('rejected')
        ->and($mentorToReject->rejection_reason)->toBe('Dokumen CV belum terbaca jelas.')
        ->and($mentorToReject->user->fresh()->hasRole('mentor'))->toBeFalse();
});

it('rejects approving a pending mentor whose user account is blocked', function () {
    $owner = createAdminVerifOwner();
    $blockedUser = User::factory()->create(['blocked_at' => now()]);
    $profile = createAdminVerifMentorProfile($blockedUser, 'pending');

    expect(fn () => app(AdminVerificationService::class)->approveMentor($owner, $profile))
        ->toThrow(ValidationException::class);

    expect($profile->fresh()->status)->toBe('pending')
        ->and($blockedUser->fresh()->hasRole('mentor'))->toBeFalse();
});

it('serves mentor private documents with authorization, nosniff, and path traversal protection', function () {
    $owner = createAdminVerifOwner();

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $mentorUser = User::factory()->create();
    $profile = createAdminVerifMentorProfile($mentorUser);

    Storage::disk('local')->put('mentors/cv-test.pdf', '%PDF-1.4 dummy cv');
    $profile->update([
        'cv_path' => 'mentors/cv-test.pdf',
        'certificate_path' => '../secret.pdf',
    ]);

    $cvUrl = route('mentor.documents.show', ['mentorProfile' => $profile, 'type' => 'cv']);
    $certUrl = route('mentor.documents.show', ['mentorProfile' => $profile, 'type' => 'certificate']);

    $this->get($cvUrl)->assertRedirect(route('login'));
    $this->actingAs($otherStudent)->get($cvUrl)->assertForbidden();
    $this->actingAs($blockedOwner)->get($cvUrl)->assertForbidden();

    $response = $this->actingAs($mentorUser)->get($cvUrl);
    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $response->headers->get('Cache-Control'))->toContain('private');

    $this->actingAs($staff)->get($cvUrl)->assertOk();
    $this->actingAs($owner)->get($cvUrl)->assertOk();
    $this->actingAs($owner)->get($certUrl)->assertNotFound();
    $this->actingAs($owner)->get("/mentor/{$profile->id}/dokumen/ktp")->assertNotFound();

    $profile->update(['certificate_path' => 'mentors/tidak-ada.pdf']);
    $this->actingAs($owner)->get($certUrl)->assertNotFound();

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('manages full branch verification lifecycle and auto-closes classes on revoke', function () {
    $owner = createAdminVerifOwner();
    $mentor = createAdminVerifMentorProfile(null, 'pending');
    $branch = createAdminVerifBranch($mentor, 'pending', false, 10);
    $package = createAdminVerifPackage();

    // Pending -> Survey
    Livewire::actingAs($owner)
        ->test(ViewBranch::class, ['record' => $branch->id])
        ->callAction('survey')
        ->assertNotified('Cabang Masuk Tahap Survei');

    expect($branch->fresh()->status)->toBe('survey');

    // Cannot approve branch while mentor profile is still pending
    Livewire::actingAs($owner)
        ->test(ViewBranch::class, ['record' => $branch->id])
        ->callAction('approve', ['purple_verified' => false])
        ->assertNotified('Gagal Menyetujui Cabang');

    expect($branch->fresh()->status)->toBe('survey');

    // Approve mentor -> Approve branch -> Purple verify
    app(AdminVerificationService::class)->approveMentor($owner, $mentor);

    Livewire::actingAs($owner)
        ->test(ViewBranch::class, ['record' => $branch->id])
        ->callAction('approve', ['purple_verified' => false])
        ->assertNotified('Cabang Disetujui');

    $branch->refresh();
    expect($branch->status)->toBe('approved')
        ->and($branch->purple_verified_at)->toBeNull();

    Livewire::actingAs($owner)
        ->test(ViewBranch::class, ['record' => $branch->id])
        ->callAction('verifyPurple')
        ->assertNotified('Verifikasi Ungu Diberikan');

    expect($branch->fresh()->purple_verified_at)->not->toBeNull();

    $pendingClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Pending',
        'day_schedule' => 'Sabtu 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);
    $approvedClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Aktif',
        'day_schedule' => 'Minggu 10:00',
        'seat_capacity' => 5,
        'seats_taken' => 1,
        'status' => 'approved',
    ]);

    // Revoke non-central branch closes pending & approved classes
    Livewire::actingAs($owner)
        ->test(ViewBranch::class, ['record' => $branch->id])
        ->callAction('revoke', ['rejection_reason' => 'Lokasi tidak lagi memenuhi syarat.'])
        ->assertNotified('Cabang Dicabut');

    $branch->refresh();
    expect($branch->status)->toBe('revoked')
        ->and($branch->purple_verified_at)->toBeNull()
        ->and($pendingClass->fresh()->status)->toBe('closed')
        ->and($pendingClass->fresh()->rejection_reason)->toStartWith('Cabang dicabut: ')
        ->and($approvedClass->fresh()->status)->toBe('closed');

    // Reject pending branch works, and central branch cannot be revoked
    $branchToReject = createAdminVerifBranch(null, 'pending', false, 10);
    Livewire::actingAs($owner)
        ->test(ViewBranch::class, ['record' => $branchToReject->id])
        ->callAction('reject', ['rejection_reason' => 'Alamat belum lengkap.'])
        ->assertNotified('Cabang Ditolak');

    expect($branchToReject->fresh()->status)->toBe('rejected');

    $centralBranch = createAdminVerifBranch(null, 'approved', true, 20);
    expect(fn () => app(AdminVerificationService::class)->revokeBranch($owner, $centralBranch, 'Uji cabut pusat'))
        ->toThrow(ValidationException::class);
    expect($centralBranch->fresh()->status)->toBe('approved');
});

it('validates branch class capacity and parent branch approval before approving, rejecting, or closing', function () {
    $owner = createAdminVerifOwner();
    $package = createAdminVerifPackage();

    $pendingBranch = createAdminVerifBranch(null, 'pending', false, 10);
    $classOnPendingBranch = BranchClass::query()->create([
        'branch_id' => $pendingBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Cabang Pending',
        'day_schedule' => 'Senin 15:00',
        'seat_capacity' => 5,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);

    Livewire::actingAs($owner)
        ->test(ViewBranchClass::class, ['record' => $classOnPendingBranch->id])
        ->callAction('approve')
        ->assertNotified('Gagal Menyetujui Kelas');

    expect($classOnPendingBranch->fresh()->status)->toBe('pending');

    $approvedBranch = createAdminVerifBranch(null, 'approved', true, 6);
    $oversizedClass = BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Over Kapasitas',
        'day_schedule' => 'Selasa 15:00',
        'seat_capacity' => 8,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);

    Livewire::actingAs($owner)
        ->test(ViewBranchClass::class, ['record' => $oversizedClass->id])
        ->callAction('approve')
        ->assertNotified('Gagal Menyetujui Kelas');

    expect($oversizedClass->fresh()->status)->toBe('pending');

    Livewire::actingAs($owner)
        ->test(ViewBranchClass::class, ['record' => $oversizedClass->id])
        ->callAction('reject', ['rejection_reason' => 'Kapasitas melebihi daya tampung cabang.'])
        ->assertNotified('Kelas Ditolak');

    expect($oversizedClass->fresh()->status)->toBe('rejected');

    $validClass = BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Valid',
        'day_schedule' => 'Rabu 15:00',
        'seat_capacity' => 6,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);

    Livewire::actingAs($owner)
        ->test(ViewBranchClass::class, ['record' => $validClass->id])
        ->callAction('approve')
        ->assertNotified('Kelas Disetujui');

    $validClass->refresh();
    expect($validClass->status)->toBe('approved')
        ->and($validClass->approved_by)->toBe($owner->id)
        ->and($validClass->approved_at)->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(ViewBranchClass::class, ['record' => $validClass->id])
        ->callAction('close')
        ->assertNotified('Kelas Ditutup');

    expect($validClass->fresh()->status)->toBe('closed');
});

it('requires manual confirmation for duplicate affiliate accounts and handles reject, block, and unblock', function () {
    $owner = createAdminVerifOwner();
    $duplicateAffiliate = createAdminVerifAffiliate(null, 'pending', true);
    $rejectAffiliate = createAdminVerifAffiliate(null, 'pending', false);

    // Without confirm_duplicate -> rejected cleanly
    Livewire::actingAs($owner)
        ->test(ViewAffiliate::class, ['record' => $duplicateAffiliate->id])
        ->callAction('approve', ['confirm_duplicate' => false])
        ->assertNotified('Gagal Menyetujui Afiliator');

    expect($duplicateAffiliate->fresh()->status)->toBe('pending')
        ->and($duplicateAffiliate->user->fresh()->hasRole('afiliator'))->toBeFalse();

    // With confirm_duplicate -> approved and role assigned
    Livewire::actingAs($owner)
        ->test(ViewAffiliate::class, ['record' => $duplicateAffiliate->id])
        ->callAction('approve', ['confirm_duplicate' => true])
        ->assertNotified('Afiliator Disetujui');

    expect($duplicateAffiliate->fresh()->status)->toBe('approved')
        ->and($duplicateAffiliate->user->fresh()->hasRole('afiliator'))->toBeTrue();

    // Block -> Unblock
    Livewire::actingAs($owner)
        ->test(ViewAffiliate::class, ['record' => $duplicateAffiliate->id])
        ->callAction('block', ['rejection_reason' => 'Aktivitas referral mencurigakan.'])
        ->assertNotified('Afiliator Diblokir');

    expect($duplicateAffiliate->fresh()->status)->toBe('blocked');

    Livewire::actingAs($owner)
        ->test(ViewAffiliate::class, ['record' => $duplicateAffiliate->id])
        ->callAction('unblock')
        ->assertNotified('Afiliator Diaktifkan');

    $duplicateAffiliate->refresh();
    expect($duplicateAffiliate->status)->toBe('approved')
        ->and($duplicateAffiliate->rejection_reason)->toBeNull();

    // Reject pending
    Livewire::actingAs($owner)
        ->test(ViewAffiliate::class, ['record' => $rejectAffiliate->id])
        ->callAction('reject', ['rejection_reason' => 'Nama pemilik rekening tidak cocok.'])
        ->assertNotified('Pengajuan Afiliator Ditolak');

    expect($rejectAffiliate->fresh()->status)->toBe('rejected')
        ->and($rejectAffiliate->user->fresh()->hasRole('afiliator'))->toBeFalse();
});

it('enforces read-only access for staf_jaga and blocks unauthorized roles across verification resources', function () {
    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $mentor = createAdminVerifMentorProfile();
    $pendingBranch = createAdminVerifBranch(null, 'pending', false, 10);
    $approvedBranch = createAdminVerifBranch(null, 'approved', false, 10);
    $package = createAdminVerifPackage();
    $branchClass = BranchClass::query()->create([
        'branch_id' => $approvedBranch->id,
        'package_id' => $package->id,
        'title' => 'Kelas View Only',
        'day_schedule' => 'Kamis 16:00',
        'seat_capacity' => 5,
        'seats_taken' => 0,
        'status' => 'pending',
    ]);
    $pendingAffiliate = createAdminVerifAffiliate(null, 'pending', false);
    $blockedAffiliate = createAdminVerifAffiliate(null, 'blocked', false);

    // staf_jaga can view lists and detail pages, but verification/edit actions are hidden
    Livewire::actingAs($staff)->test(ListMentorProfiles::class)->assertOk();
    Livewire::actingAs($staff)->test(ViewMentorProfile::class, ['record' => $mentor->id])
        ->assertOk()
        ->assertActionHidden('approve')
        ->assertActionHidden('reject');

    Livewire::actingAs($staff)->test(ListBranches::class)->assertOk();
    Livewire::actingAs($staff)->test(ViewBranch::class, ['record' => $pendingBranch->id])
        ->assertOk()
        ->assertActionHidden('edit')
        ->assertActionHidden('survey')
        ->assertActionHidden('approve')
        ->assertActionHidden('reject');
    Livewire::actingAs($staff)->test(ViewBranch::class, ['record' => $approvedBranch->id])
        ->assertOk()
        ->assertActionHidden('verifyPurple')
        ->assertActionHidden('revoke');

    Livewire::actingAs($staff)->test(ListBranchClasses::class)->assertOk();
    Livewire::actingAs($staff)->test(ViewBranchClass::class, ['record' => $branchClass->id])
        ->assertOk()
        ->assertActionHidden('approve')
        ->assertActionHidden('reject')
        ->assertActionHidden('close');

    Livewire::actingAs($staff)->test(ListAffiliates::class)->assertOk();
    Livewire::actingAs($staff)->test(ViewAffiliate::class, ['record' => $pendingAffiliate->id])
        ->assertOk()
        ->assertActionHidden('approve')
        ->assertActionHidden('reject')
        ->assertActionHidden('block');
    Livewire::actingAs($staff)->test(ViewAffiliate::class, ['record' => $blockedAffiliate->id])
        ->assertOk()
        ->assertActionHidden('unblock');

    // Direct service calls by staf_jaga or blocked owner throw AuthorizationException
    expect(fn () => app(AdminVerificationService::class)->approveMentor($staff, $mentor))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(AdminVerificationService::class)->approveBranch($blockedOwner, $pendingBranch))
        ->toThrow(AuthorizationException::class);

    // Unauthorized roles get 403 on all 4 list pages
    foreach ([$contentStaff, $student, $blockedOwner] as $unauthorized) {
        Livewire::actingAs($unauthorized)->test(ListMentorProfiles::class)->assertForbidden();
        Livewire::actingAs($unauthorized)->test(ListBranches::class)->assertForbidden();
        Livewire::actingAs($unauthorized)->test(ListBranchClasses::class)->assertForbidden();
        Livewire::actingAs($unauthorized)->test(ListAffiliates::class)->assertForbidden();
    }
});
