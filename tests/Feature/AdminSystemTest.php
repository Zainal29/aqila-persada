<?php

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\ViewActivityLog;
use App\Filament\Resources\ClassSessions\ClassSessionResource;
use App\Filament\Resources\ClassSessions\Pages\ListClassSessions;
use App\Filament\Resources\ClassSessions\Pages\ViewClassSession;
use App\Filament\Resources\NotificationTemplates\NotificationTemplateResource;
use App\Filament\Resources\NotificationTemplates\Pages\CreateNotificationTemplate;
use App\Filament\Resources\NotificationTemplates\Pages\EditNotificationTemplate;
use App\Filament\Resources\NotificationTemplates\Pages\ListNotificationTemplates;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use App\Models\ClassSession;
use App\Models\MentorProfile;
use App\Models\NotificationTemplate;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\AdminSystemService;
use Database\Seeders\BimbelFoundationSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function sysCreateActors(): array
{
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $blockedOwner = User::factory()->create(['blocked_at' => now()]);
    $blockedOwner->assignRole('pemilik');

    $opsStaff = User::factory()->create();
    $opsStaff->assignRole('staf_jaga');

    $blockedOpsStaff = User::factory()->create(['blocked_at' => now()]);
    $blockedOpsStaff->assignRole('staf_jaga');

    $contentStaff = User::factory()->create();
    $contentStaff->assignRole('staf_konten');

    $student = User::factory()->create(['unpaid_fail_count' => 2]);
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

    return [$owner, $blockedOwner, $opsStaff, $blockedOpsStaff, $contentStaff, $student, $mentorUser, $mentorProfile];
}

it('enforces role-based HTTP access for orders, sessions, and admin system resources', function () {
    [$owner, $blockedOwner, $opsStaff, $blockedOpsStaff, $contentStaff, $student, $mentorUser] = sysCreateActors();

    foreach ([$blockedOwner, $blockedOpsStaff, $contentStaff, $student, $mentorUser] as $denied) {
        $this->actingAs($denied)->get(OrderResource::getUrl('index'))->assertForbidden();
        $this->actingAs($denied)->get(ClassSessionResource::getUrl('index'))->assertForbidden();
    }

    foreach ([$owner, $opsStaff] as $allowed) {
        $this->actingAs($allowed)->get(OrderResource::getUrl('index'))->assertOk();
        $this->actingAs($allowed)->get(ClassSessionResource::getUrl('index'))->assertOk();
    }

    foreach ([$blockedOwner, $opsStaff, $contentStaff, $student, $mentorUser] as $denied) {
        $this->actingAs($denied)->get(UserResource::getUrl('index'))->assertForbidden();
        $this->actingAs($denied)->get(NotificationTemplateResource::getUrl('index'))->assertForbidden();
        $this->actingAs($denied)->get(ActivityLogResource::getUrl('index'))->assertForbidden();
    }

    $this->actingAs($owner)->get(UserResource::getUrl('index'))->assertOk();
    $this->actingAs($owner)->get(NotificationTemplateResource::getUrl('index'))->assertOk();
    $this->actingAs($owner)->get(ActivityLogResource::getUrl('index'))->assertOk();
});

it('displays orders and class sessions read-only with formatted currency and duration flags', function () {
    [$owner, , $opsStaff, , , $student, , $mentorProfile] = sysCreateActors();

    $package = Package::query()->create([
        'name' => 'Paket Sistem 1',
        'slug' => 'paket-sistem-1',
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'duration_minutes' => 90,
        'price' => '500000.00',
        'is_active' => true,
    ]);

    $order = Order::query()->create([
        'order_code' => 'ORD-SYS-001',
        'student_id' => $student->id,
        'package_id' => $package->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'student_address' => 'Jl. Melati No. 10 Jakarta',
        'distance_km' => '4.50',
        'billable_km' => 2,
        'base_price' => '500000.00',
        'distance_fee' => '20000.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'total_amount' => '520000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 3,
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
        'actual_minutes' => 45,
        'duration_flagged' => true,
        'attendance_note' => 'Sesi selesai lebih cepat.',
    ]);

    expect(OrderResource::canCreate())->toBeFalse()
        ->and(ClassSessionResource::canCreate())->toBeFalse();

    Livewire::actingAs($opsStaff)
        ->test(ListOrders::class)
        ->assertCanSeeTableRecords([$order]);

    Livewire::actingAs($owner)
        ->test(ViewOrder::class, ['record' => $order->id])
        ->assertSee('ORD-SYS-001')
        ->assertSee('Rp 520.000,00')
        ->assertSee('Jl. Melati No. 10 Jakarta');

    Livewire::actingAs($opsStaff)
        ->test(ListClassSessions::class)
        ->assertCanSeeTableRecords([$session]);

    Livewire::actingAs($owner)
        ->test(ViewClassSession::class, ['record' => $session->id])
        ->assertSee('ORD-SYS-001')
        ->assertSee('45 menit')
        ->assertSee('Sesi selesai lebih cepat.');
});

it('manages user blocking, unblocking, and role updates with activity logs and self-lockout protection', function () {
    [$owner, $blockedOwner, $opsStaff, , , $student] = sysCreateActors();
    $service = app(AdminSystemService::class);

    expect(fn () => $service->blockUser($opsStaff, $student, 'Akses ilegal'))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $service->blockUser($blockedOwner, $student, 'Akun diblokir'))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $service->blockUser($owner, $owner, 'Blokir diri'))
        ->toThrow(ValidationException::class)
        ->and(fn () => $service->syncUserRoles($owner, $owner, ['staf_jaga']))
        ->toThrow(ValidationException::class);

    Livewire::actingAs($owner)
        ->test(ViewUser::class, ['record' => $student->id])
        ->assertActionVisible('block')
        ->callAction('block', data: [
            'reason' => 'Pelanggaran aturan pembayaran.',
        ])
        ->assertHasNoActionErrors();

    $student->refresh();
    expect($student->isBlocked())->toBeTrue()
        ->and($student->blocked_reason)->toBe('Pelanggaran aturan pembayaran.');

    Livewire::actingAs($owner)
        ->test(ViewUser::class, ['record' => $student->id])
        ->assertActionVisible('unblock')
        ->callAction('unblock', data: [
            'reset_unpaid_fail_count' => true,
        ])
        ->assertHasNoActionErrors();

    $student->refresh();
    expect($student->isBlocked())->toBeFalse()
        ->and($student->unpaid_fail_count)->toBe(0);

    Livewire::actingAs($owner)
        ->test(ViewUser::class, ['record' => $student->id])
        ->callAction('syncRoles', data: [
            'roles' => ['staf_konten'],
        ])
        ->assertHasNoActionErrors();

    $student->refresh()->unsetRelation('roles');
    expect($student->hasRole('staf_konten'))->toBeTrue()
        ->and($student->hasRole('siswa'))->toBeFalse();

    $logs = ActivityLog::query()->where('subject_id', $student->id)->orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe([
        'user.blocked',
        'user.unblocked',
        'user.roles_synced',
    ]);

    Livewire::actingAs($owner)
        ->test(ListUsers::class)
        ->assertCanSeeTableRecords([$owner, $student]);

    Livewire::actingAs($owner)
        ->test(ListActivityLogs::class)
        ->assertCanSeeTableRecords($logs);

    expect(ActivityLogResource::canCreate())->toBeFalse();

    Livewire::actingAs($owner)
        ->test(ViewActivityLog::class, ['record' => $logs->first()->id])
        ->assertSee('user.blocked')
        ->assertSee('Pelanggaran aturan pembayaran.');
});

it('allows owner to create and update notification templates', function () {
    [$owner] = sysCreateActors();

    Livewire::actingAs($owner)
        ->test(CreateNotificationTemplate::class)
        ->fillForm([
            'code' => 'invoice_paid_wa',
            'channel' => 'whatsapp',
            'body' => 'Halo {{name}}, tagihan {{code}} sudah lunas.',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $template = NotificationTemplate::query()->where('code', 'invoice_paid_wa')->firstOrFail();

    Livewire::actingAs($owner)
        ->test(EditNotificationTemplate::class, ['record' => $template->id])
        ->fillForm([
            'channel' => 'email',
            'subject' => 'Pembayaran Berhasil',
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $template->refresh();
    expect($template->channel)->toBe('email')
        ->and($template->subject)->toBe('Pembayaran Berhasil')
        ->and($template->is_active)->toBeFalse();

    Livewire::actingAs($owner)
        ->test(ListNotificationTemplates::class)
        ->assertCanSeeTableRecords([$template]);
});
