<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\XenditService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);

    config([
        'services.xendit.secret_key' => 'xnd_development_test_key',
        'services.xendit.callback_token' => 'test-callback-token-secret',
        'services.xendit.base_url' => 'https://api.xendit.co',
    ]);
});

function createXenditTestInvoice(User $student, float $amount = 250000.0, ?Affiliate $affiliate = null, InvoiceStatus $status = InvoiceStatus::Pending): Invoice
{
    $package = Package::query()->create([
        'name' => 'Paket Xendit '.uniqid(),
        'slug' => 'paket-xendit-'.uniqid(),
        'class_type' => 'privat',
        'grade_level' => 'SD',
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
        'order_code' => 'ORD-XND-'.strtoupper(uniqid()),
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'affiliate_id' => $affiliate?->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'base_price' => number_format($amount, 2, '.', ''),
        'discount_amount' => '0.00',
        'total_amount' => number_format($amount, 2, '.', ''),
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => $status === InvoiceStatus::Expired ? 'expired' : 'awaiting_payment',
    ]);

    /** @var Invoice $invoice */
    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-XND-'.strtoupper(uniqid()),
        'order_id' => $order->id,
        'amount' => number_format($amount, 2, '.', ''),
        'status' => $status,
        'payment_deadline_at' => $status === InvoiceStatus::Expired ? now()->subHour() : now()->addHours(2),
        'expired_at' => $status === InvoiceStatus::Expired ? now()->subMinutes(10) : null,
    ]);

    return $invoice;
}

it('creates a Xendit invoice via Http::fake with Basic Auth and reuses pending invoice', function () {
    $student = User::factory()->create();
    $invoice = createXenditTestInvoice($student, 250000.0);

    Http::fake([
        'https://api.xendit.co/v2/invoices' => Http::response([
            'id' => 'xnd_inv_123',
            'invoice_url' => 'https://checkout.xendit.co/web/xnd_inv_123',
            'status' => 'PENDING',
        ], 200),
    ]);

    $service = app(XenditService::class);
    $payment = $service->createInvoice($invoice);
    $reused = $service->createInvoice($invoice);

    Http::assertSentCount(1);
    Http::assertSent(function (HttpClientRequest $request) use ($invoice): bool {
        $expectedAuth = 'Basic '.base64_encode('xnd_development_test_key:');

        return $request->url() === 'https://api.xendit.co/v2/invoices'
            && $request->header('Authorization')[0] === $expectedAuth
            && str_starts_with((string) $request['external_id'], $invoice->invoice_number.'-')
            && (float) $request['amount'] === 250000.0
            && (int) $request['invoice_duration'] >= 60;
    });

    expect($payment->method)->toBe(PaymentMethod::Xendit)
        ->and($payment->status)->toBe('pending')
        ->and($payment->provider_payload['invoice_url'])->toBe('https://checkout.xendit.co/web/xnd_inv_123')
        ->and($reused->id)->toBe($payment->id);
});

it('processes Xendit webhook without CSRF token, rejects bad callback token, and settles idempotently with affiliate commission', function () {
    Setting::query()->where('key', 'affiliate_commission_percent')->update(['value' => '10']);

    $affiliateUser = User::factory()->create();
    $affiliate = Affiliate::query()->create([
        'user_id' => $affiliateUser->id,
        'referral_code' => 'AFI-XND-1',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_name' => 'Afiliator',
        'status' => 'approved',
    ]);

    $student = User::factory()->create();
    $invoice = createXenditTestInvoice($student, 200000.0, $affiliate);
    $payment = Payment::query()->create([
        'invoice_id' => $invoice->id,
        'student_id' => $student->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '200000.00',
        'status' => 'pending',
        'external_reference' => $invoice->invoice_number.'-ABC123',
        'provider_payload' => ['id' => 'xnd_inv_456', 'invoice_url' => 'https://checkout.xendit.co/web/xnd_inv_456'],
    ]);

    // Invalid token -> 403 (with CSRF middleware active)
    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'PAID',
            'paid_amount' => 200000,
        ], ['x-callback-token' => 'wrong-token'])
        ->assertForbidden();

    // Valid token without CSRF token -> 200 and settles invoice
    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'PAID',
            'paid_amount' => 200000,
        ], ['x-callback-token' => 'test-callback-token-secret'])
        ->assertOk()
        ->assertJson(['settled' => true]);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->order->fresh()->status)->toBe('active')
        ->and($payment->fresh()->status)->toBe('paid')
        ->and(AffiliateCommission::query()->where('order_id', $invoice->order_id)->count())->toBe(1)
        ->and((float) AffiliateCommission::query()->where('order_id', $invoice->order_id)->first()->commission_amount)->toBe(20000.0);

    // Duplicate webhook -> idempotent, commission NOT duplicated
    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'SETTLED',
            'paid_amount' => 200000,
        ], ['x-callback-token' => 'test-callback-token-secret'])
        ->assertOk()
        ->assertJson(['settled' => false]);

    expect(AffiliateCommission::query()->where('order_id', $invoice->order_id)->count())->toBe(1);
});

it('does not reactivate an expired invoice when a late Xendit PAID webhook arrives', function () {
    $student = User::factory()->create();
    $invoice = createXenditTestInvoice($student, 150000.0, null, InvoiceStatus::Expired);
    $payment = Payment::query()->create([
        'invoice_id' => $invoice->id,
        'student_id' => $student->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '150000.00',
        'status' => 'expired',
        'external_reference' => $invoice->invoice_number.'-LATE1',
        'provider_payload' => ['id' => 'xnd_late_1'],
    ]);

    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'PAID',
            'paid_amount' => 150000,
        ], ['x-callback-token' => 'test-callback-token-secret'])
        ->assertOk()
        ->assertJson(['settled' => false]);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Expired)
        ->and($invoice->order->fresh()->status)->toBe('expired')
        ->and($payment->fresh()->provider_payload['paid_after_expiry'] ?? false)->toBeTrue()
        ->and(AffiliateCommission::query()->count())->toBe(0);
});

it('ignores Xendit webhook when the matched payment method is not Xendit', function () {
    $nonXenditMethod = null;

    foreach (PaymentMethod::cases() as $case) {
        if ($case !== PaymentMethod::Xendit) {
            $nonXenditMethod = $case;
            break;
        }
    }

    if (! $nonXenditMethod instanceof PaymentMethod) {
        throw new RuntimeException('Case PaymentMethod non-Xendit tidak ditemukan.');
    }

    $student = User::factory()->create();
    $invoice = createXenditTestInvoice($student, 180000.0);
    $payment = Payment::query()->create([
        'invoice_id' => $invoice->id,
        'student_id' => $student->id,
        'method' => $nonXenditMethod,
        'amount' => '180000.00',
        'status' => 'pending',
        'external_reference' => $invoice->invoice_number.'-MANUAL1',
        'provider_payload' => [],
    ]);

    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'PAID',
            'paid_amount' => 180000,
        ], ['x-callback-token' => 'test-callback-token-secret'])
        ->assertOk()
        ->assertJson(['message' => 'Pembayaran tidak terkait dengan Xendit, diabaikan.']);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Pending)
        ->and($invoice->order->fresh()->status)->toBe('awaiting_payment')
        ->and($payment->fresh()->status)->toBe('pending');
});

it('does not settle an invoice when Xendit PAID webhook omits payment amount', function () {
    $student = User::factory()->create();
    $invoice = createXenditTestInvoice($student, 200000.0);
    $payment = Payment::query()->create([
        'invoice_id' => $invoice->id,
        'student_id' => $student->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '200000.00',
        'status' => 'pending',
        'external_reference' => $invoice->invoice_number.'-NOAMT1',
        'provider_payload' => ['id' => 'xnd_noamt_1'],
    ]);

    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'PAID',
        ], ['x-callback-token' => 'test-callback-token-secret'])
        ->assertOk()
        ->assertJson(['message' => 'Nominal pembayaran tidak ditemukan pada webhook.']);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Pending)
        ->and($invoice->order->fresh()->status)->toBe('awaiting_payment')
        ->and($payment->fresh()->status)->toBe('pending')
        ->and($payment->fresh()->provider_payload['missing_amount_detected'] ?? false)->toBeTrue();
});

it('does not settle an invoice when Xendit SETTLED webhook reports an underpaid amount', function () {
    $student = User::factory()->create();
    $invoice = createXenditTestInvoice($student, 200000.0);
    $payment = Payment::query()->create([
        'invoice_id' => $invoice->id,
        'student_id' => $student->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '200000.00',
        'status' => 'pending',
        'external_reference' => $invoice->invoice_number.'-UNDER1',
        'provider_payload' => ['id' => 'xnd_under_1'],
    ]);

    $this->withMiddleware(PreventRequestForgery::class)
        ->postJson(route('webhooks.xendit'), [
            'external_id' => $payment->external_reference,
            'status' => 'SETTLED',
            'paid_amount' => 150000,
        ], ['x-callback-token' => 'test-callback-token-secret'])
        ->assertOk()
        ->assertJson(['message' => 'Nominal pembayaran kurang dari tagihan.']);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Pending)
        ->and($invoice->order->fresh()->status)->toBe('awaiting_payment')
        ->and($payment->fresh()->status)->toBe('pending')
        ->and($payment->fresh()->provider_payload['underpayment_detected'] ?? false)->toBeTrue();
});
