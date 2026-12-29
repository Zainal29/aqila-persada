<?php

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Affiliates\AffiliateResource;
use App\Filament\Resources\Affiliates\Pages\EditAffiliate;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\BranchClasses\BranchClassResource;
use App\Filament\Resources\BranchClasses\Pages\CreateBranchClass;
use App\Filament\Resources\BranchClasses\Pages\EditBranchClass;
use App\Filament\Resources\Branches\Pages\EditBranch;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Filament\Resources\MentorProfiles\MentorProfileResource;
use App\Filament\Resources\MentorProfiles\Pages\EditMentorProfile;
use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\AdminOrderRevenueChart;
use App\Filament\Widgets\AdminOrderStatusChart;
use App\Filament\Widgets\AdminQueueOverviewWidget;
use App\Filament\Widgets\AdminSessionTrendChart;
use App\Models\Affiliate;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function t4Actors(): array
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

function t4Package(string $suffix = '1', string $type = 'reguler'): Package
{
    return Package::query()->create([
        'name' => 'Paket Uji '.$suffix,
        'slug' => 'paket-uji-'.strtolower($suffix).'-'.uniqid(),
        'class_type' => $type,
        'grade_level' => 'SD',
        'session_count' => 4,
        'duration_minutes' => 90,
        'price' => '400000.00',
        'is_active' => true,
    ]);
}

function t4Branch(string $status = 'approved', int $capacity = 10): Branch
{
    return Branch::query()->create([
        'name' => 'Cabang Uji '.uniqid(),
        'is_central' => true,
        'address' => 'Jl. Cabang Uji No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => $capacity,
        'status' => $status,
    ]);
}

it('enforces role visibility on analytics dashboard widgets', function () {
    [$owner, $blockedOwner, $opsStaff, $contentStaff, $student, $mentor] = t4Actors();

    $this->actingAs($owner);
    expect(AdminQueueOverviewWidget::canView())->toBeTrue()
        ->and(AdminOrderRevenueChart::canView())->toBeTrue()
        ->and(AdminOrderStatusChart::canView())->toBeTrue()
        ->and(AdminSessionTrendChart::canView())->toBeTrue();

    $this->actingAs($opsStaff);
    expect(AdminQueueOverviewWidget::canView())->toBeTrue()
        ->and(AdminOrderRevenueChart::canView())->toBeFalse()
        ->and(AdminOrderStatusChart::canView())->toBeTrue()
        ->and(AdminSessionTrendChart::canView())->toBeTrue();

    foreach ([$blockedOwner, $contentStaff, $student, $mentor] as $denied) {
        $this->actingAs($denied);
        expect(AdminQueueOverviewWidget::canView())->toBeFalse()
            ->and(AdminOrderRevenueChart::canView())->toBeFalse()
            ->and(AdminOrderStatusChart::canView())->toBeFalse()
            ->and(AdminSessionTrendChart::canView())->toBeFalse();
    }

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk()
        ->assertSeeLivewire(AdminQueueOverviewWidget::class)
        ->assertSeeLivewire(AdminOrderRevenueChart::class)
        ->assertSeeLivewire(AdminOrderStatusChart::class)
        ->assertSeeLivewire(AdminSessionTrendChart::class);

    $this->actingAs($opsStaff)
        ->get('/admin')
        ->assertOk()
        ->assertSeeLivewire(AdminQueueOverviewWidget::class)
        ->assertDontSeeLivewire(AdminOrderRevenueChart::class)
        ->assertSeeLivewire(AdminOrderStatusChart::class)
        ->assertSeeLivewire(AdminSessionTrendChart::class);
});

it('renders analytics metrics and charts cleanly with live records', function () {
    [$owner, , $opsStaff, , $student, $mentorUser] = t4Actors();

    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'keduanya',
        'home_lat' => '-6.2000000',
        'home_lng' => '106.8166667',
        'service_radius_km' => 10,
        'status' => 'approved',
        'verified_at' => now(),
    ]);

    $package = t4Package('AN', 'privat');

    $order = Order::query()->create([
        'order_code' => 'ORD-T4-001',
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SMA',
        'student_address' => 'Jl. Analitik No. 5',
        'distance_km' => '2.00',
        'billable_km' => 0,
        'base_price' => '400000.00',
        'distance_fee' => '0.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '400000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 3,
        'status' => 'active',
        'is_legacy_data' => false,
    ]);

    Invoice::query()->create([
        'invoice_number' => 'INV-T4-001',
        'order_id' => $order->id,
        'student_id' => $student->id,
        'amount' => '400000.00',
        'status' => InvoiceStatus::Paid,
        'payment_deadline_at' => now()->addDay(),
        'paid_at' => now(),
    ]);

    ClassSession::query()->create([
        'order_id' => $order->id,
        'mentor_id' => $mentorProfile->id,
        'session_number' => 1,
        'scheduled_at' => now(),
        'mentor_response' => 'pending',
        'status' => 'scheduled',
        'duration_flagged' => false,
    ]);

    Livewire::actingAs($owner)
        ->test(AdminQueueOverviewWidget::class)
        ->assertOk()
        ->assertSee('Pemasukan 30 Hari')
        ->assertSee('400.000')
        ->assertSee('1 tagihan lunas');

    Livewire::actingAs($opsStaff)
        ->test(AdminQueueOverviewWidget::class)
        ->assertOk()
        ->assertSee('Pesanan 30 Hari')
        ->assertSee('Sesi Perlu Respons')
        ->assertDontSee('Pemasukan 30 Hari');

    Livewire::actingAs($owner)->test(AdminOrderRevenueChart::class)->assertOk();
    Livewire::actingAs($owner)->test(AdminOrderStatusChart::class)->assertOk();
    Livewire::actingAs($owner)->test(AdminSessionTrendChart::class)->assertOk();
});

it('supports selective owner CRUD for users and blocks delete and ops staff access', function () {
    [$owner, , $opsStaff] = t4Actors();

    $this->actingAs($opsStaff)->get(UserResource::getUrl('create'))->assertForbidden();

    Livewire::actingAs($owner)
        ->test(CreateUser::class)
        ->fillForm([
            'name' => 'Staf Baru',
            'email' => 'stafbaru@example.test',
            'phone_wa' => '081234567890',
            'password' => 'Rahasia123!',
            'is_legacy_data' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::query()->where('email', 'stafbaru@example.test')->firstOrFail();
    expect(Hash::check('Rahasia123!', $created->password))->toBeTrue();

    $this->actingAs($opsStaff)->get(UserResource::getUrl('edit', ['record' => $created]))->assertForbidden();

    Livewire::actingAs($owner)
        ->test(EditUser::class, ['record' => $created->id])
        ->fillForm([
            'name' => 'Staf Diperbarui',
            'phone_wa' => '081299998888',
            'password' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $created->refresh();
    expect($created->name)->toBe('Staf Diperbarui')
        ->and($created->phone_wa)->toBe('081299998888')
        ->and(Hash::check('Rahasia123!', $created->password))->toBeTrue()
        ->and(UserResource::canDelete($created))->toBeFalse();
});

it('supports owner CRUD for branch classes, mentor profiles, and affiliates with integrity rules', function () {
    [$owner, , $opsStaff, , , $mentorUser] = t4Actors();
    $branch = t4Branch();
    $package = t4Package('BC', 'reguler');

    $this->actingAs($opsStaff)->get(BranchClassResource::getUrl('create'))->assertForbidden();

    Livewire::actingAs($owner)
        ->test(CreateBranchClass::class)
        ->fillForm([
            'branch_id' => $branch->id,
            'package_id' => $package->id,
            'title' => 'Kelas Reguler Sore',
            'day_schedule' => 'Senin & Rabu, 16:00 - 17:30',
            'seat_capacity' => 8,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $branchClass = BranchClass::query()->where('title', 'Kelas Reguler Sore')->firstOrFail();
    expect($branchClass->status)->toBe('pending')
        ->and($branchClass->seats_taken)->toBe(0)
        ->and(BranchClassResource::canDelete($branchClass))->toBeFalse();

    $branchClass->update(['seats_taken' => 3]);

    Livewire::actingAs($owner)
        ->test(EditBranchClass::class, ['record' => $branchClass->id])
        ->fillForm(['seat_capacity' => 2])
        ->call('save')
        ->assertHasFormErrors(['seat_capacity']);

    Livewire::actingAs($owner)
        ->test(EditBranchClass::class, ['record' => $branchClass->id])
        ->fillForm(['title' => 'Kelas Reguler Revisi', 'seat_capacity' => 6])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($branchClass->fresh()->title)->toBe('Kelas Reguler Revisi')
        ->and($branchClass->fresh()->seat_capacity)->toBe(6);

    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'service_type' => 'privat',
        'service_radius_km' => 5,
        'status' => 'pending',
    ]);

    $this->actingAs($opsStaff)->get(MentorProfileResource::getUrl('edit', ['record' => $mentorProfile]))->assertForbidden();
    expect(MentorProfileResource::canCreate())->toBeFalse()
        ->and(MentorProfileResource::canDelete($mentorProfile))->toBeFalse();

    Livewire::actingAs($owner)
        ->test(EditMentorProfile::class, ['record' => $mentorProfile->id])
        ->fillForm([
            'service_type' => 'keduanya',
            'service_radius_km' => 12,
            'bio' => 'Pengajar matematika berpengalaman.',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($mentorProfile->fresh()->service_type)->toBe('keduanya')
        ->and($mentorProfile->fresh()->service_radius_km)->toBe(12);

    $affUserA = User::factory()->create();
    $affUserB = User::factory()->create();

    Affiliate::query()->create([
        'user_id' => $affUserA->id,
        'referral_code' => 'AQFIRST1',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_name' => 'Pemilik A',
        'status' => 'approved',
        'duplicate_account_flag' => false,
    ]);

    $affB = Affiliate::query()->create([
        'user_id' => $affUserB->id,
        'referral_code' => 'AQSECOND',
        'bank_name' => 'BRI',
        'bank_account_number' => '9988776655',
        'bank_account_name' => 'Pemilik B',
        'status' => 'pending',
        'duplicate_account_flag' => false,
    ]);

    $this->actingAs($opsStaff)->get(AffiliateResource::getUrl('edit', ['record' => $affB]))->assertForbidden();
    expect(AffiliateResource::canCreate())->toBeFalse()
        ->and(AffiliateResource::canDelete($affB))->toBeFalse();

    Livewire::actingAs($owner)
        ->test(EditAffiliate::class, ['record' => $affB->id])
        ->fillForm([
            'referral_code' => 'DIUBAH99',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234-5678-90',
            'bank_account_name' => 'Pemilik B Revisi',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $affB->refresh();
    expect($affB->referral_code)->toBe('AQSECOND')
        ->and($affB->duplicate_account_flag)->toBeTrue();

    Livewire::actingAs($owner)
        ->test(EditAffiliate::class, ['record' => $affB->id])
        ->fillForm([
            'bank_account_number' => '5555666677',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($affB->fresh()->duplicate_account_flag)->toBeFalse();
});

it('guards destructive deletes for referenced packages, branches, and required settings', function () {
    [$owner, , $opsStaff] = t4Actors();

    $usedBranch = t4Branch();
    $emptyBranch = t4Branch();
    $usedPackage = t4Package('USED', 'reguler');
    $unusedPackage = t4Package('FREE', 'reguler');

    BranchClass::query()->create([
        'branch_id' => $usedBranch->id,
        'package_id' => $usedPackage->id,
        'title' => 'Kelas Pengunci',
        'day_schedule' => 'Sabtu, 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 0,
        'status' => 'approved',
    ]);

    Livewire::actingAs($owner)
        ->test(EditPackage::class, ['record' => $usedPackage->id])
        ->callAction('delete')
        ->assertNotified('Paket Tidak Bisa Dihapus');
    expect(Package::query()->find($usedPackage->id))->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(EditPackage::class, ['record' => $unusedPackage->id])
        ->callAction('delete');
    expect(Package::query()->find($unusedPackage->id))->toBeNull();

    Livewire::actingAs($owner)
        ->test(EditBranch::class, ['record' => $usedBranch->id])
        ->callAction('delete')
        ->assertNotified('Cabang Tidak Bisa Dihapus');
    expect(Branch::query()->find($usedBranch->id))->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(EditBranch::class, ['record' => $emptyBranch->id])
        ->callAction('delete');
    expect(Branch::query()->find($emptyBranch->id))->toBeNull();

    $requiredSetting = Setting::query()->where('is_required_before_launch', true)->firstOrFail();
    $optionalSetting = Setting::query()->create([
        'group' => 'contact',
        'key' => 'custom_test_key',
        'value' => 'abc',
        'value_type' => 'string',
        'is_required_before_launch' => false,
    ]);

    Livewire::actingAs($owner)
        ->test(EditSetting::class, ['record' => $requiredSetting->id])
        ->callAction('delete')
        ->assertNotified('Pengaturan Wajib Tidak Bisa Dihapus');
    expect(Setting::query()->find($requiredSetting->id))->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(EditSetting::class, ['record' => $optionalSetting->id])
        ->callAction('delete');
    expect(Setting::query()->find($optionalSetting->id))->toBeNull();

    $announcement = Announcement::query()->create([
        'message' => 'Pengumuman Hapus Test',
        'style' => 'info',
        'is_active' => true,
    ]);
    $material = Material::query()->create([
        'title' => 'Materi Hapus Test',
        'grade_level' => 'SD',
        'is_published' => true,
    ]);

    if ($opsStaff->id > 0) {
        Livewire::actingAs($opsStaff)
            ->test(ListMaterials::class)
            ->assertOk();
    }

    Livewire::actingAs($owner)
        ->test(ListAnnouncements::class)
        ->assertOk()
        ->assertSee('Pengumuman Hapus Test');

    expect($announcement->exists)->toBeTrue()
        ->and($material->exists)->toBeTrue();
});
