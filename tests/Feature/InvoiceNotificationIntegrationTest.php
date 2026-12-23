<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Mail\TemplateNotificationMail;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\NotificationTemplate;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\NotificationTemplateService;
use App\Services\PaymentSettlementService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

/**
 * @return array{Package, Branch, BranchClass}
 */
function notifCreateRegularCatalog(): array
{
    $package = Package::query()->create([
        'name' => 'Reguler Matematika SD',
        'slug' => 'reguler-matematika-sd',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'duration_minutes' => 90,
        'quota_per_class' => 5,
        'price' => '250000.00',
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
        'seats_taken' => 0,
        'status' => 'approved',
    ]);

    return [$package, $branch, $branchClass];
}

it('sends invoice_created_email after booking commit with invoice variables and skips when template is inactive', function () {
    Mail::fake();

    [$package, , $branchClass] = notifCreateRegularCatalog();
    $student = User::factory()->create([
        'name' => 'Nadia Siswa',
        'email' => 'nadia@example.com',
    ]);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_CREATED_EMAIL,
        'channel' => 'email',
        'subject' => 'Tagihan {invoice_number} - {package_name}',
        'body' => 'Halo {nama}, pesanan {order_code} ({package_name}) sebesar {nominal}. Batas: {deadline}. Bayar: {payment_url}',
        'is_active' => true,
    ]);

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '0812-3456-7890',
        'scheduled_at' => now()->addDays(2)->startOfHour()->toDateTimeString(),
    ]);

    Mail::assertQueued(TemplateNotificationMail::class, function (TemplateNotificationMail $mail) use ($invoice): bool {
        return $mail->hasTo('nadia@example.com')
            && $mail->mailSubject === "Tagihan {$invoice->invoice_number} - Reguler Matematika SD"
            && str_contains($mail->bodyText, 'Halo Nadia Siswa')
            && str_contains($mail->bodyText, $invoice->order->order_code)
            && str_contains($mail->bodyText, 'Rp 250.000,00')
            && str_contains($mail->bodyText, 'WIB')
            && str_contains($mail->bodyText, route('payment.show', $invoice));
    });

    NotificationTemplate::query()
        ->where('code', NotificationTemplateService::INVOICE_CREATED_EMAIL)
        ->update(['is_active' => false]);

    app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '0812-3456-7890',
        'scheduled_at' => now()->addDays(3)->startOfHour()->toDateTimeString(),
    ]);

    Mail::assertQueuedCount(1);
});

it('keeps committed booking intact and logs warning when email delivery throws', function () {
    [$package, , $branchClass] = notifCreateRegularCatalog();
    $student = User::factory()->create([
        'name' => 'Tomi Siswa',
        'email' => 'tomi@example.com',
    ]);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_CREATED_EMAIL,
        'channel' => 'email',
        'subject' => 'Tagihan {invoice_number}',
        'body' => 'Halo {nama}',
        'is_active' => true,
    ]);

    Log::spy();
    Mail::shouldReceive('to')
        ->once()
        ->with('tomi@example.com')
        ->andThrow(new RuntimeException('SMTP connection refused'));

    $invoice = app(BookingService::class)->createBooking($student, [
        'package_id' => $package->id,
        'branch_class_id' => $branchClass->id,
        'phone_wa' => '0812-9999-8888',
        'scheduled_at' => now()->addDays(2)->startOfHour()->toDateTimeString(),
    ]);

    expect($invoice->exists)->toBeTrue()
        ->and(Order::query()->count())->toBe(1)
        ->and($branchClass->fresh()->seats_taken)->toBe(1);

    Log::shouldHaveReceived('warning')->once();
});

it('sends invoice_paid_email once on settlement and skips duplicate or paid-after-expiry calls', function () {
    Mail::fake();

    [$package, $branch, $branchClass] = notifCreateRegularCatalog();
    $student = User::factory()->create([
        'name' => 'Sari Siswa',
        'email' => 'sari@example.com',
    ]);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_PAID_EMAIL,
        'channel' => 'email',
        'subject' => 'Lunas {invoice_number}',
        'body' => 'Terima kasih {nama}, tagihan {invoice_number} ({nominal}) sudah lunas.',
        'is_active' => true,
    ]);

    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-PAID-NOTIF',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'awaiting_payment',
    ]);

    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-PAID-NOTIF',
        'order_id' => $order->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHour(),
    ]);

    $payment = Payment::query()->create([
        'invoice_id' => $invoice->id,
        'student_id' => $student->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '250000.00',
        'status' => 'pending',
        'external_reference' => 'EXT-PAID-1',
    ]);

    $settlement = app(PaymentSettlementService::class);

    expect($settlement->markPaid($invoice, $payment))->toBeTrue()
        ->and($settlement->markPaid($invoice, $payment))->toBeFalse();

    $expiredOrder = $student->studentOrders()->create([
        'order_code' => 'ORD-EXP-LATE',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'expired',
    ]);

    $expiredInvoice = $student->invoices()->create([
        'invoice_number' => 'INV-EXP-LATE',
        'order_id' => $expiredOrder->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::Expired,
        'payment_deadline_at' => now()->subHour(),
        'expired_at' => now()->subMinutes(10),
    ]);

    $latePayment = Payment::query()->create([
        'invoice_id' => $expiredInvoice->id,
        'student_id' => $student->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '250000.00',
        'status' => 'expired',
        'external_reference' => 'EXT-EXP-LATE',
    ]);

    expect($settlement->markPaid($expiredInvoice, $latePayment))->toBeFalse();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplateNotificationMail::class, fn (TemplateNotificationMail $mail): bool => $mail->hasTo('sari@example.com')
        && $mail->mailSubject === 'Lunas INV-PAID-NOTIF');
});

it('sends invoice_expired_email only for expired pending invoices and skips paused waiting_verification invoices', function () {
    Mail::fake();

    [$package, $branch, $branchClass] = notifCreateRegularCatalog();
    $studentOverdue = User::factory()->create(['email' => 'overdue@example.com']);
    $studentPaused = User::factory()->create(['email' => 'paused@example.com']);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_EXPIRED_EMAIL,
        'channel' => 'email',
        'subject' => 'Kedaluwarsa {invoice_number}',
        'body' => 'Halo {nama}, tagihan {invoice_number} sudah kedaluwarsa.',
        'is_active' => true,
    ]);

    $overdueOrder = $studentOverdue->studentOrders()->create([
        'order_code' => 'ORD-EXP-MAIL',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'awaiting_payment',
    ]);

    $studentOverdue->invoices()->create([
        'invoice_number' => 'INV-EXP-MAIL',
        'order_id' => $overdueOrder->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->subMinutes(5),
    ]);

    $pausedOrder = $studentPaused->studentOrders()->create([
        'order_code' => 'ORD-PAUSE-MAIL',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'awaiting_payment',
    ]);

    $studentPaused->invoices()->create([
        'invoice_number' => 'INV-PAUSE-MAIL',
        'order_id' => $pausedOrder->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::WaitingVerification,
        'payment_deadline_at' => now()->subMinutes(10),
        'deadline_paused_at' => now()->subMinutes(15),
    ]);

    $this->artisan('invoices:expire')
        ->expectsOutput('Tagihan dibatalkan: 1')
        ->assertSuccessful();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TemplateNotificationMail::class, fn (TemplateNotificationMail $mail): bool => $mail->hasTo('overdue@example.com')
        && $mail->mailSubject === 'Kedaluwarsa INV-EXP-MAIL');
});

it('shows status-aware WhatsApp invoice action and branchClass title on admin ViewOrder page', function () {
    [$package, $branch, $branchClass] = notifCreateRegularCatalog();
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $student = User::factory()->create([
        'name' => 'Raka Siswa',
        'phone_wa' => '0812-3456-7890',
    ]);

    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-WA-1',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => 'awaiting_payment',
    ]);

    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-WA-1',
        'order_id' => $order->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    Livewire::actingAs($owner)
        ->test(ViewOrder::class, ['record' => $order->id])
        ->assertOk()
        ->assertSee('Kelas Pagi SD')
        ->assertDontSee('Kirim WA Tagihan');

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_CREATED_WA,
        'channel' => 'whatsapp',
        'body' => 'Halo {nama}, mohon bayar {invoice_number}.',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_PAID_WA,
        'channel' => 'whatsapp',
        'body' => 'Terima kasih {nama}, {invoice_number} lunas.',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_EXPIRED_WA,
        'channel' => 'whatsapp',
        'body' => 'Tagihan {invoice_number} kedaluwarsa.',
        'is_active' => true,
    ]);

    $expectedPending = 'https://wa.me/6281234567890?text='.rawurlencode('Halo Raka Siswa, mohon bayar INV-WA-1.');

    Livewire::actingAs($owner)
        ->test(ViewOrder::class, ['record' => $order->id])
        ->assertOk()
        ->assertSee('Kirim WA Tagihan')
        ->assertSee($expectedPending, false);

    $service = app(NotificationTemplateService::class);

    $invoice->update(['status' => InvoiceStatus::WaitingVerification]);
    expect($service->buildInvoiceWhatsAppUrlForStatus($invoice->fresh()))->toBe($expectedPending);

    $invoice->update(['status' => InvoiceStatus::Paid]);
    expect($service->buildInvoiceWhatsAppUrlForStatus($invoice->fresh()))
        ->toBe('https://wa.me/6281234567890?text='.rawurlencode('Terima kasih Raka Siswa, INV-WA-1 lunas.'));

    $invoice->update(['status' => InvoiceStatus::Expired]);
    expect($service->buildInvoiceWhatsAppUrlForStatus($invoice->fresh()))
        ->toBe('https://wa.me/6281234567890?text='.rawurlencode('Tagihan INV-WA-1 kedaluwarsa.'));
});
