<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\ManualTransferProofs\Pages\ViewManualTransferProof;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    Setting::query()->where('key', 'central_bank_account')->update(['value' => 'BCA 1234567890 a.n. Aqila Persada']);
});

function fakePngUpload(string $name = 'bukti-transfer.png'): UploadedFile
{
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/x+cAAAAASUVORK5CYII=', true);

    return UploadedFile::fake()->createWithContent($name, $pngBytes !== false ? $pngBytes : '');
}

function createManualTestInvoice(User $student, float $amount = 300000.0): Invoice
{
    $package = Package::query()->create([
        'name' => 'Paket Manual '.uniqid(),
        'slug' => 'paket-manual-'.uniqid(),
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => number_format($amount, 2, '.', ''),
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Pusat '.uniqid(),
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    /** @var Order $order */
    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-MAN-'.strtoupper(uniqid()),
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'base_price' => number_format($amount, 2, '.', ''),
        'discount_amount' => '0.00',
        'total_amount' => number_format($amount, 2, '.', ''),
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'awaiting_payment',
    ]);

    /** @var Invoice $invoice */
    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-MAN-'.strtoupper(uniqid()),
        'order_id' => $order->id,
        'amount' => number_format($amount, 2, '.', ''),
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    return $invoice;
}

it('stores manual transfer proof on local private disk, pauses deadline, and enforces proof access authorization', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $admin = User::factory()->create();
    $admin->assignRole('staf_jaga');

    $invoice = createManualTestInvoice($student, 300000.0);
    $file = fakePngUpload('bukti-transfer.png');

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->call('switchMethod', 'manual_transfer')
        ->set('claimedAmount', '300000')
        ->set('proofFile', $file)
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->first();
    $invoice->refresh();

    expect($proof)->not->toBeNull()
        ->and($proof->status)->toBe('pending')
        ->and($invoice->status)->toBe(InvoiceStatus::WaitingVerification)
        ->and($invoice->deadline_paused_at)->not->toBeNull();

    Storage::disk('local')->assertExists($proof->proof_path);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();

    // Authorization checks on /tagihan/bukti/{proof}
    auth()->logout();
    $this->get(route('payment.proof.show', $proof))->assertRedirect(route('login'));
    $this->actingAs($otherStudent)->get(route('payment.proof.show', $proof))->assertForbidden();
    $this->actingAs($student)->get(route('payment.proof.show', $proof))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs($admin)->get(route('payment.proof.show', $proof))->assertOk();
});

it('handles approve action cleanly and activates order', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $invoice = createManualTestInvoice($student, 250000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '250000')
        ->set('proofFile', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('approve', [
            'verified_amount' => 250000,
            'admin_note' => 'Dana masuk sesuai mutasi.',
        ])
        ->assertHasNoActionErrors();

    expect($proof->fresh()->status)->toBe('approved')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->order->fresh()->status)->toBe('active');
});

it('handles underpaid -> remaining manual upload -> approved flow and keeps deadline shifted forward', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $invoice = createManualTestInvoice($student, 300000.0);
    $originalDeadline = $invoice->payment_deadline_at->copy();

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '200000')
        ->set('proofFile', fakePngUpload('bukti-awal.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $firstProof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();

    // Advance clock 30 minutes while awaiting admin review
    $this->travel(30)->minutes();

    Livewire::actingAs($staff)
        ->test(ViewManualTransferProof::class, ['record' => $firstProof->id])
        ->callAction('underpaid', [
            'verified_amount' => 200000,
            'admin_note' => 'Baru masuk Rp 200.000, kurang Rp 100.000.',
        ])
        ->assertHasNoActionErrors();

    $invoice->refresh();

    expect($firstProof->fresh()->status)->toBe('underpaid')
        ->and($invoice->status)->toBe(InvoiceStatus::Pending)
        ->and($invoice->deadline_paused_at)->toBeNull()
        ->and($invoice->payment_deadline_at->greaterThan($originalDeadline->copy()->addMinutes(25)))->toBeTrue();

    // Student sees remaining Rp 100.000, Xendit disabled, uploads remaining proof
    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->assertSet('isXenditDisabled', true)
        ->assertSee('Rp 100.000')
        ->set('claimedAmount', '100000')
        ->set('proofFile', fakePngUpload('bukti-sisa.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $secondProof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->latest('id')->firstOrFail();

    Livewire::actingAs($staff)
        ->test(ViewManualTransferProof::class, ['record' => $secondProof->id])
        ->callAction('approve', [
            'verified_amount' => 100000,
            'admin_note' => 'Pelunasan sisa diterima.',
        ])
        ->assertHasNoActionErrors();

    expect($secondProof->fresh()->status)->toBe('approved')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->order->fresh()->status)->toBe('active');
});

it('handles reject proof action and restores invoice deadline', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $invoice = createManualTestInvoice($student, 200000.0);
    $originalDeadline = $invoice->payment_deadline_at->copy();

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '200000')
        ->set('proofFile', fakePngUpload('bukti-buram.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();
    $this->travel(15)->minutes();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('reject', [
            'admin_note' => 'Foto buram tidak terbaca.',
        ])
        ->assertHasNoActionErrors();

    $invoice->refresh();

    expect($proof->fresh()->status)->toBe('rejected')
        ->and($proof->fresh()->payment->status)->toBe('failed')
        ->and($invoice->status)->toBe(InvoiceStatus::Pending)
        ->and($invoice->deadline_paused_at)->toBeNull()
        ->and($invoice->payment_deadline_at->greaterThan($originalDeadline->copy()->addMinutes(10)))->toBeTrue();
});

it('rejects approve, underpaid, and reject actions when payment does not match invoice', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $invoice = createManualTestInvoice($student, 250000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '250000')
        ->set('proofFile', fakePngUpload('bukti-mismatch.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();

    /** @var Order $otherOrder */
    $otherOrder = $otherStudent->studentOrders()->create([
        'order_code' => 'ORD-MAN-OTHER-'.strtoupper(uniqid()),
        'package_id' => $invoice->order->package_id,
        'branch_id' => $invoice->order->branch_id,
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'base_price' => '250000.00',
        'discount_amount' => '0.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'awaiting_payment',
    ]);

    /** @var Invoice $otherInvoice */
    $otherInvoice = $otherStudent->invoices()->create([
        'invoice_number' => 'INV-MAN-OTHER-'.strtoupper(uniqid()),
        'order_id' => $otherOrder->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    $otherPayment = Payment::query()->create([
        'invoice_id' => $otherInvoice->id,
        'student_id' => $otherStudent->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '250000.00',
        'status' => 'pending',
        'external_reference' => $otherInvoice->invoice_number.'-MISMATCH',
        'provider_payload' => [],
    ]);

    $proof->forceFill(['payment_id' => $otherPayment->id])->save();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('approve', [
            'verified_amount' => 250000,
            'admin_note' => 'Coba setujui payment beda tagihan.',
        ])
        ->assertNotified('Gagal Menyetujui Bukti');

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('underpaid', [
            'verified_amount' => 100000,
            'admin_note' => 'Coba tandai kurang bayar payment beda tagihan.',
        ])
        ->assertNotified('Gagal Menandai Kurang Bayar');

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('reject', [
            'admin_note' => 'Coba tolak payment beda tagihan.',
        ])
        ->assertNotified('Gagal Menolak Bukti');

    $proof->refresh();

    expect($proof->status)->toBe('pending')
        ->and($proof->verified_at)->toBeNull()
        ->and($proof->verified_by)->toBeNull()
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::WaitingVerification)
        ->and($invoice->order->fresh()->status)->toBe('awaiting_payment')
        ->and($otherPayment->fresh()->status)->toBe('pending');
});
