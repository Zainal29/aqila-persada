<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\StudentOperationsService;
use Carbon\CarbonImmutable;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

/**
 * @return array{
 *     student: User,
 *     otherStudent: User,
 *     order: Order,
 *     invoice: Invoice,
 *     session: ClassSession,
 * }
 */
function makeStudentOpsFixture(
    InvoiceStatus $invoiceStatus = InvoiceStatus::Paid,
    string $orderStatus = 'active',
    string $sessionStatus = 'scheduled',
): array {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    /** @var Package $package */
    $package = Package::query()->create([
        'name' => 'Paket Operasional',
        'slug' => 'paket-ops-'.str()->random(6),
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 2,
        'price' => '200000.00',
        'is_active' => true,
    ]);

    /** @var Branch $branch */
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat Ops',
        'is_central' => true,
        'address' => 'Jl. Pusat Ops',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    /** @var Order $order */
    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-OPS-'.str()->upper(str()->random(6)),
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'base_price' => '200000.00',
        'total_amount' => '200000.00',
        'total_sessions' => 2,
        'remaining_sessions' => 2,
        'status' => $orderStatus,
    ]);

    /** @var Invoice $invoice */
    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-OPS-'.str()->upper(str()->random(6)),
        'order_id' => $order->id,
        'amount' => '200000.00',
        'status' => $invoiceStatus,
        'payment_deadline_at' => now()->addHours(2),
        'paid_at' => $invoiceStatus === InvoiceStatus::Paid ? now() : null,
    ]);

    /** @var ClassSession $session */
    $session = ClassSession::query()->create([
        'order_id' => $order->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDays(2),
        'mentor_response' => 'accepted',
        'status' => $sessionStatus,
    ]);

    return compact('student', 'otherStudent', 'order', 'invoice', 'session');
}

it('reschedules a paid active session and resets mentor response to pending', function () {
    $fixture = makeStudentOpsFixture();
    $newDate = CarbonImmutable::now()->addDays(5)->startOfMinute();

    $updated = app(StudentOperationsService::class)->rescheduleSession(
        $fixture['student'],
        $fixture['session'],
        $newDate,
        'Ada kegiatan sekolah.',
    );

    expect($updated->status)->toBe('rescheduled')
        ->and($updated->mentor_response)->toBe('pending')
        ->and($updated->scheduled_at->toDateTimeString())->toBe($newDate->toDateTimeString())
        ->and($updated->attendance_note)->toBe('Ada kegiatan sekolah.');
});

it('rejects rescheduling for unpaid orders, past dates, completed sessions, and other students', function () {
    $service = app(StudentOperationsService::class);
    $future = CarbonImmutable::now()->addDays(4);

    $unpaid = makeStudentOpsFixture(InvoiceStatus::Pending, 'awaiting_payment');
    expect(fn () => $service->rescheduleSession($unpaid['student'], $unpaid['session'], $future))
        ->toThrow(ValidationException::class);

    $paid = makeStudentOpsFixture();
    expect(fn () => $service->rescheduleSession($paid['student'], $paid['session'], CarbonImmutable::now()->subHour()))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->rescheduleSession($paid['otherStudent'], $paid['session'], $future))
        ->toThrow(ValidationException::class);

    $completed = makeStudentOpsFixture(InvoiceStatus::Paid, 'active', 'completed');
    expect(fn () => $service->rescheduleSession($completed['student'], $completed['session'], $future))
        ->toThrow(ValidationException::class);
});

it('cancels a session without internal refund and validates reason and ownership', function () {
    $service = app(StudentOperationsService::class);
    $fixture = makeStudentOpsFixture();

    expect(fn () => $service->cancelSession($fixture['student'], $fixture['session'], '   '))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->cancelSession($fixture['otherStudent'], $fixture['session'], 'Batal'))
        ->toThrow(ValidationException::class);

    $cancelled = $service->cancelSession($fixture['student'], $fixture['session'], 'Sakit demam');

    expect($cancelled->status)->toBe('cancelled')
        ->and($cancelled->attendance_note)->toContain('tanpa uang kembali di dalam sistem');
});

it('creates a mentor change complaint and validates complaint ownership and session match', function () {
    $service = app(StudentOperationsService::class);
    $fixture = makeStudentOpsFixture();
    $otherFixture = makeStudentOpsFixture();

    expect(fn () => $service->requestMentorChange($fixture['otherStudent'], $fixture['session'], 'Kurang cocok'))
        ->toThrow(ValidationException::class);

    $changeRequest = $service->requestMentorChange($fixture['student'], $fixture['session'], 'Ingin gaya mengajar lebih pelan');

    expect($changeRequest)->toBeInstanceOf(Complaint::class)
        ->and($changeRequest->status)->toBe('open')
        ->and($changeRequest->class_session_id)->toBe($fixture['session']->id)
        ->and($changeRequest->subject)->toBe('Permintaan Ganti Mentor - Sesi #1');

    expect(fn () => $service->submitComplaint($fixture['otherStudent'], $fixture['order'], null, 'Judul', 'Isi'))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->submitComplaint($fixture['student'], $fixture['order'], $otherFixture['session'], 'Judul', 'Isi'))
        ->toThrow(ValidationException::class);

    $complaint = $service->submitComplaint($fixture['student'], $fixture['order'], $fixture['session'], 'Audio putus', 'Suara mentor sempat hilang.');

    expect($complaint->status)->toBe('open')
        ->and($complaint->order_id)->toBe($fixture['order']->id)
        ->and($complaint->class_session_id)->toBe($fixture['session']->id);
});

it('handles affiliate application, duplicate bank account flagging, and rejected resubmission cleanly', function () {
    $service = app(StudentOperationsService::class);

    $firstUser = User::factory()->create();
    $firstUser->assignRole('siswa');

    $firstAffiliate = $service->applyAffiliate($firstUser, [
        'phone_wa' => '081234567890',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_name' => 'Siswa Pertama',
    ]);

    expect($firstAffiliate->status)->toBe('pending')
        ->and($firstAffiliate->referral_code)->toStartWith('AQ')
        ->and($firstAffiliate->duplicate_account_flag)->toBeFalse()
        ->and($firstUser->fresh()?->phone_wa)->toBe('6281234567890');

    expect(fn () => $service->applyAffiliate($firstUser, [
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_name' => 'Siswa Pertama',
    ]))->toThrow(ValidationException::class);

    // Duplicate account digits with spaces & hyphen
    $secondUser = User::factory()->create();
    $secondUser->assignRole('siswa');

    $duplicateAffiliate = $service->applyAffiliate($secondUser, [
        'bank_name' => 'BCA',
        'bank_account_number' => '1234 5678-90',
        'bank_account_name' => 'Siswa Kedua',
    ]);

    expect($duplicateAffiliate->duplicate_account_flag)->toBeTrue();

    // Resubmission after rejection updates the exact same row
    $firstAffiliate->update([
        'status' => 'rejected',
        'rejection_reason' => 'Nama rekening tidak sesuai.',
        'verified_by' => $secondUser->id,
        'verified_at' => now(),
    ]);

    $resubmitted = $service->applyAffiliate($firstUser, [
        'bank_name' => 'Mandiri',
        'bank_account_number' => '9988776655',
        'bank_account_name' => 'Nama Benar',
    ]);

    expect($resubmitted->id)->toBe($firstAffiliate->id)
        ->and($resubmitted->status)->toBe('pending')
        ->and($resubmitted->rejection_reason)->toBeNull()
        ->and($resubmitted->verified_by)->toBeNull()
        ->and($resubmitted->verified_at)->toBeNull()
        ->and($resubmitted->duplicate_account_flag)->toBeFalse()
        ->and(Affiliate::query()->where('user_id', $firstUser->id)->count())->toBe(1);
});

it('supports session rescheduling, complaint submission, and affiliate ui through livewire pages', function () {
    $fixture = makeStudentOpsFixture();

    Livewire::actingAs($fixture['student'])
        ->test('pages::student.sessions')
        ->call('openAction', $fixture['session']->id, 'reschedule')
        ->set('newScheduledAt', now()->addDays(6)->format('Y-m-d\TH:i'))
        ->set('actionNote', 'Geser jadwal via halaman siswa')
        ->call('submitAction')
        ->assertHasNoErrors();

    expect($fixture['session']->fresh()?->status)->toBe('rescheduled');

    Livewire::actingAs($fixture['student'])
        ->test('pages::student.complaints')
        ->set('orderId', $fixture['order']->id)
        ->set('classSessionId', $fixture['session']->id)
        ->set('subject', 'Kendala link kelas')
        ->set('description', 'Tautan belum muncul di jadwal.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('subject', '')
        ->assertSet('description', '');

    expect(Complaint::query()->where('user_id', $fixture['student']->id)->count())->toBe(1);

    Livewire::actingAs($fixture['student'])
        ->test('pages::student.affiliate')
        ->set('phoneWa', '081298765432')
        ->set('bankName', 'BRI')
        ->set('bankAccountNumber', '5544332211')
        ->set('bankAccountName', 'Budi Afiliator')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Menunggu Pemeriksaan Admin Pusat');

    $affiliate = Affiliate::query()->where('user_id', $fixture['student']->id)->firstOrFail();
    $affiliate->update(['status' => 'approved']);

    $this->actingAs($fixture['student'])
        ->get(route('student.affiliate'))
        ->assertOk()
        ->assertSee($affiliate->referral_code)
        ->assertSee(route('booking.create', ['ref' => $affiliate->referral_code]));
});
