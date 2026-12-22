<?php

use App\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource;
use App\Filament\Resources\AffiliateCommissions\Pages\ListAffiliateCommissions;
use App\Filament\Resources\AffiliateCommissions\Pages\ViewAffiliateCommission;
use App\Filament\Resources\MentorPayouts\MentorPayoutResource;
use App\Filament\Resources\MentorPayouts\Pages\ListMentorPayouts;
use App\Filament\Resources\MentorPayouts\Pages\ViewMentorPayout;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\FinancePayoutService;
use Database\Seeders\BimbelFoundationSeeder;
use Filament\Facades\Filament;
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
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function financeTestFakePng(string $name = 'bukti.png'): UploadedFile
{
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=', true);

    return UploadedFile::fake()->createWithContent($name, is_string($bytes) ? $bytes : '');
}

function financeTestCreateOwnerAndStaff(): array
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    return [$owner, $staff];
}

function financeTestCreateMentorWithBranch(): array
{
    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');

    $profile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    $branch = Branch::query()->create([
        'mentor_id' => $profile->id,
        'name' => 'Cabang Test '.uniqid(),
        'address' => 'Jl. Cabang Finance No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 8,
        'is_central' => false,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    return [$mentorUser, $profile, $branch];
}

function financeTestCreateAffiliateWithCommission(string $affiliateStatus = 'approved'): array
{
    $affUser = User::factory()->create();
    $affUser->assignRole('siswa');

    $uid = strtoupper(substr(uniqid(), -6));

    $affiliate = Affiliate::query()->create([
        'user_id' => $affUser->id,
        'referral_code' => 'REF'.$uid,
        'bank_name' => 'BCA',
        'bank_account_number' => '123456'.random_int(100, 999),
        'bank_account_name' => $affUser->name,
        'status' => $affiliateStatus,
        'verified_at' => $affiliateStatus === 'approved' ? now() : null,
    ]);

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Paket Finance '.$uid,
        'slug' => 'paket-finance-'.strtolower($uid),
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 2,
        'duration_minutes' => 90,
        'price' => '400000.00',
        'is_active' => true,
    ]);

    $order = Order::query()->create([
        'order_code' => 'ORD-FIN-'.$uid,
        'student_id' => $student->id,
        'package_id' => $package->id,
        'affiliate_id' => $affiliate->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'student_address' => 'Jl. Finance No. 10',
        'student_lat' => '-6.2000000',
        'student_lng' => '106.8166667',
        'base_price' => '400000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '400000.00',
        'total_sessions' => 2,
        'remaining_sessions' => 2,
        'status' => 'active',
        'is_legacy_data' => false,
    ]);

    $commission = AffiliateCommission::query()->create([
        'affiliate_id' => $affiliate->id,
        'order_id' => $order->id,
        'base_net_profit' => '200000.00',
        'commission_amount' => '20000.00',
        'status' => 'pending',
    ]);

    return [$affUser, $affiliate, $order, $commission];
}

it('redirects /afiliator portal appropriately for guests and authenticated users', function () {
    $this->get(route('affiliate.portal'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user)
        ->get(route('affiliate.portal'))
        ->assertRedirect(route('student.affiliate'));
});

it('enforces role-based access for finance payout resources in Filament', function () {
    [$owner, $staff] = financeTestCreateOwnerAndStaff();
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $this->actingAs($student)->get(AffiliateCommissionResource::getUrl('index'))->assertForbidden();
    $this->actingAs($student)->get(MentorPayoutResource::getUrl('index'))->assertForbidden();

    $this->actingAs($staff)->get(AffiliateCommissionResource::getUrl('index'))->assertOk();
    $this->actingAs($staff)->get(MentorPayoutResource::getUrl('index'))->assertOk();

    $this->actingAs($owner)->get(AffiliateCommissionResource::getUrl('index'))->assertOk();
    $this->actingAs($owner)->get(MentorPayoutResource::getUrl('index'))->assertOk();
});

it('handles affiliate commission eligible, pay, cancel, and blocks invalid transitions via Filament and service', function () {
    [$owner, $staff] = financeTestCreateOwnerAndStaff();
    [$affUser, $affiliate, , $commission] = financeTestCreateAffiliateWithCommission('approved');
    $otherUser = User::factory()->create();
    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    // Non-owner cannot run service mutations
    $service = app(FinancePayoutService::class);
    expect(fn () => $service->markCommissionEligible($staff, $commission))->toThrow(AuthorizationException::class)
        ->and(fn () => $service->markCommissionEligible($blockedOwner, $commission))->toThrow(AuthorizationException::class);

    // Staff cannot see owner action buttons
    Livewire::actingAs($staff)
        ->test(ViewAffiliateCommission::class, ['record' => $commission->id])
        ->assertActionHidden('markEligible')
        ->assertActionHidden('pay')
        ->assertActionHidden('cancel');

    // Cannot pay directly from pending
    expect(fn () => $service->payCommission($owner, $commission, financeTestFakePng()))
        ->toThrow(ValidationException::class);

    // Blocked affiliate cannot be marked eligible
    $affiliate->update(['status' => 'blocked']);
    expect(fn () => $service->markCommissionEligible($owner, $commission))
        ->toThrow(ValidationException::class);
    $affiliate->update(['status' => 'approved']);

    // Owner marks eligible via Filament
    Livewire::actingAs($owner)
        ->test(ViewAffiliateCommission::class, ['record' => $commission->id])
        ->assertActionVisible('markEligible')
        ->callAction('markEligible')
        ->assertHasNoActionErrors();

    expect($commission->fresh()->status)->toBe('eligible');

    // Owner pays with private proof via Filament
    $proofFile = financeTestFakePng('komisi-bca.png');
    Livewire::actingAs($owner)
        ->test(ViewAffiliateCommission::class, ['record' => $commission->id])
        ->assertActionVisible('pay')
        ->callAction('pay', data: ['transfer_proof' => $proofFile])
        ->assertHasNoActionErrors();

    $commission->refresh();
    expect($commission->status)->toBe('paid')
        ->and($commission->processed_by)->toBe($owner->id)
        ->and($commission->paid_at)->not->toBeNull()
        ->and($commission->transfer_proof_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $commission->transfer_proof_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();

    // Paid commission cannot be cancelled or double-paid
    expect(fn () => $service->cancelCommission($owner, $commission))->toThrow(ValidationException::class)
        ->and(fn () => $service->payCommission($owner, $commission, financeTestFakePng()))->toThrow(ValidationException::class);

    // Test proof route access
    $proofUrl = route('payouts.affiliate.proof.show', $commission);
    auth()->logout();
    $this->get($proofUrl)->assertRedirect(route('login'));
    $this->actingAs($otherUser)->get($proofUrl)->assertForbidden();
    $this->actingAs($blockedOwner)->get($proofUrl)->assertForbidden();

    $res = $this->actingAs($affUser)->get($proofUrl);
    $res->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $res->headers->get('Cache-Control'))->toContain('private');

    $this->actingAs($staff)->get($proofUrl)->assertOk();
    $this->actingAs($owner)->get($proofUrl)->assertOk();

    // Path traversal blocked
    $commission->update(['transfer_proof_path' => '../secret.png']);
    $this->actingAs($owner)->get($proofUrl)->assertNotFound();

    // Cancel workflow on separate pending commission
    [, , , $cancelCommission] = financeTestCreateAffiliateWithCommission('approved');
    Livewire::actingAs($owner)
        ->test(ViewAffiliateCommission::class, ['record' => $cancelCommission->id])
        ->callAction('cancel')
        ->assertHasNoActionErrors();

    expect($cancelCommission->fresh()->status)->toBe('cancelled')
        ->and($cancelCommission->fresh()->processed_by)->toBe($owner->id);

    // List renders commissions
    Livewire::actingAs($owner)
        ->test(ListAffiliateCommissions::class)
        ->assertCanSeeTableRecords([$commission, $cancelCommission]);
});

it('creates mentor payouts with validation, handles hold/release/pay workflow, and secures private proof', function () {
    [$owner, $staff] = financeTestCreateOwnerAndStaff();
    [$mentorUser, $mentorProfile, $branch] = financeTestCreateMentorWithBranch();
    [$otherMentorUser, $otherMentorProfile, $otherBranch] = financeTestCreateMentorWithBranch();

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Paket Payout '.uniqid(),
        'slug' => 'paket-payout-'.uniqid(),
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 1,
        'duration_minutes' => 90,
        'price' => '300000.00',
        'is_active' => true,
    ]);

    $order = Order::query()->create([
        'order_code' => 'ORD-PAY-'.strtoupper(substr(uniqid(), -6)),
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'base_price' => '300000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '300000.00',
        'total_sessions' => 1,
        'remaining_sessions' => 1,
        'status' => 'active',
        'is_legacy_data' => false,
    ]);

    $session = ClassSession::query()->create([
        'order_id' => $order->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDay(),
        'mentor_response' => 'accepted',
        'status' => 'completed',
    ]);

    $service = app(FinancePayoutService::class);

    // Wrong mentor session / branch rejected
    expect(fn () => $service->createMentorPayout($owner, [
        'mentor_id' => $otherMentorProfile->id,
        'payout_type' => 'teaching',
        'class_session_id' => $session->id,
        'amount' => 100000,
    ]))->toThrow(ValidationException::class);

    expect(fn () => $service->createMentorPayout($owner, [
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'branch_commission',
        'branch_id' => $otherBranch->id,
        'amount' => 250000,
    ]))->toThrow(ValidationException::class);

    // Owner creates teaching payout via Filament header action
    Livewire::actingAs($owner)
        ->test(ListMentorPayouts::class)
        ->assertActionVisible('createPayout')
        ->callAction('createPayout', data: [
            'mentor_id' => $mentorProfile->id,
            'payout_type' => 'teaching',
            'class_session_id' => $session->id,
            'amount' => 150000,
        ])
        ->assertHasNoActionErrors();

    $payout = MentorPayout::query()
        ->where('mentor_id', $mentorProfile->id)
        ->where('class_session_id', $session->id)
        ->firstOrFail();

    expect($payout->status)->toBe('pending')
        ->and($payout->payout_type)->toBe('teaching')
        ->and((float) $payout->amount)->toBe(150000.0);

    // Duplicate session teaching payout rejected
    expect(fn () => $service->createMentorPayout($owner, [
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'teaching',
        'class_session_id' => $session->id,
        'amount' => 150000,
    ]))->toThrow(ValidationException::class);

    // Hold requires non-empty reason
    expect(fn () => $service->holdMentorPayout($owner, $payout, '   '))
        ->toThrow(ValidationException::class);

    // Owner holds payout via Filament
    Livewire::actingAs($owner)
        ->test(ViewMentorPayout::class, ['record' => $payout->id])
        ->callAction('hold', data: ['hold_reason' => 'Menunggu cek durasi sesi'])
        ->assertHasNoActionErrors();

    expect($payout->fresh()->status)->toBe('held')
        ->and($payout->fresh()->hold_reason)->toBe('Menunggu cek durasi sesi');

    // Held payout cannot be paid directly
    expect(fn () => $service->payMentorPayout($owner, $payout->fresh(), financeTestFakePng()))
        ->toThrow(ValidationException::class);

    // Release and pay via Filament
    Livewire::actingAs($owner)
        ->test(ViewMentorPayout::class, ['record' => $payout->id])
        ->callAction('release')
        ->assertHasNoActionErrors();

    expect($payout->fresh()->status)->toBe('pending')
        ->and($payout->fresh()->hold_reason)->toBeNull();

    Livewire::actingAs($owner)
        ->test(ViewMentorPayout::class, ['record' => $payout->id])
        ->callAction('pay', data: ['transfer_proof' => financeTestFakePng('honor-mentor.png')])
        ->assertHasNoActionErrors();

    $payout->refresh();
    expect($payout->status)->toBe('paid')
        ->and($payout->processed_by)->toBe($owner->id)
        ->and($payout->paid_at)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $payout->transfer_proof_path))->toBeTrue();

    // Branch commission creation works
    $branchPayout = $service->createMentorPayout($owner, [
        'mentor_id' => $mentorProfile->id,
        'payout_type' => 'branch_commission',
        'branch_id' => $branch->id,
        'amount' => 300000,
    ]);
    expect($branchPayout->branch_id)->toBe($branch->id)
        ->and($branchPayout->class_session_id)->toBeNull();

    // Proof access check
    $proofUrl = route('payouts.mentor.proof.show', $payout);
    auth()->logout();
    $this->get($proofUrl)->assertRedirect(route('login'));
    $this->actingAs($otherMentorUser)->get($proofUrl)->assertForbidden();
    $this->actingAs($staff)->get($proofUrl)->assertOk();
    $this->actingAs($owner)->get($proofUrl)->assertOk();

    $res = $this->actingAs($mentorUser)->get($proofUrl);
    $res->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $res->headers->get('Cache-Control'))->toContain('private');

    // Path traversal returns 404
    $payout->update(['transfer_proof_path' => '../secret.png']);
    $this->actingAs($owner)->get($proofUrl)->assertNotFound();

    // Staff cannot see create/hold/release/pay
    Livewire::actingAs($staff)
        ->test(ListMentorPayouts::class)
        ->assertActionHidden('createPayout')
        ->assertCanSeeTableRecords([$payout, $branchPayout]);
});
