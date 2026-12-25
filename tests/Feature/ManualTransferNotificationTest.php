<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\ManualTransferProofs\Pages\ViewManualTransferProof;
use App\Mail\TemplateNotificationMail;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\NotificationTemplate;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\LaunchReadinessService;
use App\Services\NotificationTemplateService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    Setting::query()->where('key', 'central_bank_account')->update(['value' => 'BCA 1234567890 a.n. Aqila Persada']);
});

function manualNotifFakePng(string $name = 'bukti-notif.png'): UploadedFile
{
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/x+cAAAAASUVORK5CYII=', true);

    return UploadedFile::fake()->createWithContent($name, $pngBytes !== false ? $pngBytes : '');
}

function manualNotifCreateInvoice(User $student, float $amount = 300000.0): Invoice
{
    $package = Package::query()->create([
        'name' => 'Paket Privat SMP '.uniqid(),
        'slug' => 'paket-privat-smp-'.uniqid(),
        'class_type' => 'privat',
        'grade_level' => 'SMP',
        'session_count' => 4,
        'price' => number_format($amount, 2, '.', ''),
        'is_active' => true,
    ]);

    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat '.uniqid(),
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.9932000',
        'lng' => '110.4203000',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    /** @var Order $order */
    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-MN-'.strtoupper(uniqid()),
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
        'invoice_number' => 'INV-MN-'.strtoupper(uniqid()),
        'order_id' => $order->id,
        'amount' => number_format($amount, 2, '.', ''),
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    return $invoice;
}

it('sends manual_proof_underpaid_email after commit with proof amounts, note, and shifted WIB deadline', function () {
    Mail::fake();

    $student = User::factory()->create([
        'name' => 'Dina Siswa',
        'email' => 'dina@example.com',
    ]);
    $student->assignRole('siswa');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL,
        'channel' => 'email',
        'subject' => 'Kurang Bayar {invoice_number}',
        'body' => 'Halo {nama}, klaim {claimed_amount}, diterima {verified_amount}, sisa {remaining_amount}. Catatan: {admin_note}. Batas: {deadline}. Bayar: {payment_url}',
        'is_active' => true,
    ]);

    $invoice = manualNotifCreateInvoice($student, 300000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '250000')
        ->set('proofFile', manualNotifFakePng('kurang.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();
    $this->travel(30)->minutes();

    Livewire::actingAs($staff)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('underpaid', [
            'verified_amount' => 200000,
            'admin_note' => 'Dana masuk Rp 200.000 saja.',
        ])
        ->assertHasNoActionErrors();

    $shiftedDeadline = $invoice->fresh()->payment_deadline_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB';

    Mail::assertQueued(TemplateNotificationMail::class, function (TemplateNotificationMail $mail) use ($invoice, $shiftedDeadline): bool {
        return $mail->hasTo('dina@example.com')
            && $mail->mailSubject === "Kurang Bayar {$invoice->invoice_number}"
            && str_contains($mail->bodyText, 'Halo Dina Siswa')
            && str_contains($mail->bodyText, 'klaim Rp 250.000,00')
            && str_contains($mail->bodyText, 'diterima Rp 200.000,00')
            && str_contains($mail->bodyText, 'sisa Rp 100.000,00')
            && str_contains($mail->bodyText, 'Dana masuk Rp 200.000 saja.')
            && str_contains($mail->bodyText, $shiftedDeadline)
            && str_contains($mail->bodyText, route('payment.show', $invoice));
    });

    NotificationTemplate::query()
        ->where('code', NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL)
        ->update(['is_active' => false]);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice->fresh()])
        ->set('claimedAmount', '50000')
        ->set('proofFile', manualNotifFakePng('kurang-2.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $secondProof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->latest('id')->firstOrFail();

    Livewire::actingAs($staff)
        ->test(ViewManualTransferProof::class, ['record' => $secondProof->id])
        ->callAction('underpaid', [
            'verified_amount' => 50000,
            'admin_note' => 'Masih kurang Rp 50.000.',
        ])
        ->assertHasNoActionErrors();

    Mail::assertQueuedCount(1);
});

it('sends manual_proof_rejected_email and skips sending when payment validation fails', function () {
    Mail::fake();

    $student = User::factory()->create([
        'name' => 'Rafi Siswa',
        'email' => 'rafi@example.com',
    ]);
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
        'channel' => 'email',
        'subject' => 'Bukti Ditolak {invoice_number}',
        'body' => 'Halo {nama}, verifikasi {verified_amount}, sisa {remaining_amount}, alasan: {admin_note}, batas: {deadline}.',
        'is_active' => true,
    ]);

    $invoice = manualNotifCreateInvoice($student, 200000.0);
    $otherInvoice = manualNotifCreateInvoice($otherStudent, 200000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '200000')
        ->set('proofFile', manualNotifFakePng('buram.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();
    $originalPaymentId = $proof->payment_id;

    $mismatchPayment = Payment::query()->create([
        'invoice_id' => $otherInvoice->id,
        'student_id' => $otherStudent->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '200000.00',
        'status' => 'pending',
        'external_reference' => $otherInvoice->invoice_number.'-MISMATCH',
        'provider_payload' => [],
    ]);

    $proof->forceFill(['payment_id' => $mismatchPayment->id])->save();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('reject', ['admin_note' => 'Harus gagal validasi.'])
        ->assertNotified('Gagal Menolak Bukti');

    Mail::assertNothingQueued();

    $proof->forceFill(['payment_id' => $originalPaymentId])->save();
    $this->travel(15)->minutes();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('reject', ['admin_note' => 'Nominal pada struk terpotong.'])
        ->assertHasNoActionErrors();

    $shiftedDeadline = $invoice->fresh()->payment_deadline_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB';

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplateNotificationMail::class, function (TemplateNotificationMail $mail) use ($invoice, $shiftedDeadline): bool {
        return $mail->hasTo('rafi@example.com')
            && $mail->mailSubject === "Bukti Ditolak {$invoice->invoice_number}"
            && str_contains($mail->bodyText, 'verifikasi -')
            && str_contains($mail->bodyText, 'sisa Rp 200.000,00')
            && str_contains($mail->bodyText, 'Nominal pada struk terpotong.')
            && str_contains($mail->bodyText, $shiftedDeadline);
    });
});

it('keeps committed rejection and logs warning when email sending throws', function () {
    $student = User::factory()->create([
        'name' => 'Bayu Siswa',
        'email' => 'bayu@example.com',
    ]);
    $student->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
        'channel' => 'email',
        'subject' => 'Ditolak {invoice_number}',
        'body' => 'Alasan: {admin_note}',
        'is_active' => true,
    ]);

    $invoice = manualNotifCreateInvoice($student, 200000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '200000')
        ->set('proofFile', manualNotifFakePng('smtp-error.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();

    Log::spy();
    Mail::shouldReceive('to')
        ->once()
        ->with('bayu@example.com')
        ->andThrow(new RuntimeException('SMTP timeout'));

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('reject', ['admin_note' => 'Foto gelap.'])
        ->assertHasNoActionErrors();

    expect($proof->fresh()->status)->toBe('rejected')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Pending)
        ->and($invoice->fresh()->deadline_paused_at)->toBeNull();

    Log::shouldHaveReceived('warning')->once();
});

it('shows status-aware WhatsApp buttons on ViewManualTransferProof without misleading fallback', function () {
    $student = User::factory()->create([
        'name' => 'Siti Siswa',
        'phone_wa' => '0812-3456-7890',
    ]);
    $student->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $invoice = manualNotifCreateInvoice($student, 300000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '200000')
        ->set('proofFile', manualNotifFakePng('wa-test.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_CREATED_WA,
        'channel' => 'whatsapp',
        'body' => 'Halo {nama}, bayar {invoice_number}.',
        'is_active' => true,
    ]);

    $expectedPending = 'https://wa.me/6281234567890?text='.rawurlencode("Halo Siti Siswa, bayar {$invoice->invoice_number}.");

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->assertOk()
        ->assertSee('Kirim WA Tagihan')
        ->assertSee($expectedPending, false);

    $proof->update([
        'status' => 'rejected',
        'admin_note' => 'Gambar terpotong',
    ]);

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->assertOk()
        ->assertDontSee('Kirim WA Bukti Ditolak')
        ->assertDontSee('Kirim WA Tagihan');

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_WA,
        'channel' => 'whatsapp',
        'body' => 'Bukti {invoice_number} ditolak: {admin_note}.',
        'is_active' => true,
    ]);

    $expectedRejected = 'https://wa.me/6281234567890?text='.rawurlencode("Bukti {$invoice->invoice_number} ditolak: Gambar terpotong.");

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->assertOk()
        ->assertSee('Kirim WA Bukti Ditolak')
        ->assertSee($expectedRejected, false);

    $proof->update([
        'status' => 'underpaid',
        'verified_amount' => '200000.00',
        'admin_note' => 'Kurang transfer',
    ]);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA,
        'channel' => 'whatsapp',
        'body' => 'Diterima {verified_amount}, sisa {remaining_amount}. Catatan: {admin_note}.',
        'is_active' => true,
    ]);

    $expectedUnderpaid = 'https://wa.me/6281234567890?text='.rawurlencode('Diterima Rp 200.000,00, sisa Rp 100.000,00. Catatan: Kurang transfer.');

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->assertOk()
        ->assertSee('Kirim WA Kurang Bayar')
        ->assertSee($expectedUnderpaid, false);
});

it('tracks manual proof notification templates in launch readiness report', function () {
    $reportBefore = app(LaunchReadinessService::class)->evaluate();
    $notificationsBefore = collect($reportBefore['sections']['notifications'])->keyBy('key');

    foreach ([
        NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL,
        NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA,
        NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
        NotificationTemplateService::MANUAL_PROOF_REJECTED_WA,
    ] as $code) {
        expect($notificationsBefore->get("tpl_{$code}")['status'])->toBe(LaunchReadinessService::STATUS_WARNING);

        NotificationTemplate::query()->create([
            'code' => $code,
            'channel' => str_ends_with($code, '_email') ? 'email' : 'whatsapp',
            'subject' => str_ends_with($code, '_email') ? 'Subjek {invoice_number}' : null,
            'body' => 'Isi {invoice_number}',
            'is_active' => true,
        ]);
    }

    $reportAfter = app(LaunchReadinessService::class)->evaluate();
    $notificationsAfter = collect($reportAfter['sections']['notifications'])->keyBy('key');

    foreach ([
        NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL,
        NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA,
        NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
        NotificationTemplateService::MANUAL_PROOF_REJECTED_WA,
    ] as $code) {
        expect($notificationsAfter->get("tpl_{$code}")['status'])->toBe(LaunchReadinessService::STATUS_PASSED);
    }
});

it('queues invoice_paid_email only after approve succeeds and skips when payment does not match', function () {
    Mail::fake();

    $student = User::factory()->create([
        'name' => 'Laras Siswa',
        'email' => 'laras@example.com',
    ]);
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_PAID_EMAIL,
        'channel' => 'email',
        'subject' => 'Lunas {invoice_number}',
        'body' => 'Halo {nama}, tagihan {invoice_number} ({nominal}) lunas.',
        'is_active' => true,
    ]);

    $invoice = manualNotifCreateInvoice($student, 250000.0);
    $otherInvoice = manualNotifCreateInvoice($otherStudent, 250000.0);

    Livewire::actingAs($student)
        ->test('pages::payment.show', ['invoice' => $invoice])
        ->set('claimedAmount', '250000')
        ->set('proofFile', manualNotifFakePng('approve-queue.png'))
        ->call('uploadManualProof')
        ->assertHasNoErrors();

    $proof = ManualTransferProof::query()->where('invoice_id', $invoice->id)->firstOrFail();
    $originalPaymentId = $proof->payment_id;

    $mismatchPayment = Payment::query()->create([
        'invoice_id' => $otherInvoice->id,
        'student_id' => $otherStudent->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '250000.00',
        'status' => 'pending',
        'external_reference' => $otherInvoice->invoice_number.'-APPROVE-MISMATCH',
        'provider_payload' => [],
    ]);

    $proof->forceFill(['payment_id' => $mismatchPayment->id])->save();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('approve', [
            'verified_amount' => 250000,
            'admin_note' => 'Harus gagal.',
        ])
        ->assertNotified('Gagal Menyetujui Bukti');

    Mail::assertNothingQueued();

    $proof->forceFill(['payment_id' => $originalPaymentId])->save();

    Livewire::actingAs($owner)
        ->test(ViewManualTransferProof::class, ['record' => $proof->id])
        ->callAction('approve', [
            'verified_amount' => 250000,
            'admin_note' => 'Dana sesuai mutasi.',
        ])
        ->assertHasNoActionErrors();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplateNotificationMail::class, fn (TemplateNotificationMail $mail): bool => $mail->hasTo('laras@example.com')
        && $mail->mailSubject === "Lunas {$invoice->invoice_number}"
        && str_contains($mail->bodyText, 'Halo Laras Siswa'));
});
