<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class XenditService
{
    /**
     * Buat invoice di Xendit melalui REST API v2 dan simpan catatan Payment lokal.
     */
    public function createInvoice(Invoice $invoice): Payment
    {
        try {
            $payment = Cache::lock("xendit-create-invoice:{$invoice->id}", 30)
                ->block(10, function () use ($invoice): Payment {
                    $invoice->refresh();
                    $invoice->loadMissing(['order', 'student']);

                    if ($invoice->status !== InvoiceStatus::Pending || $invoice->deadline_paused_at !== null) {
                        throw new RuntimeException('Tagihan tidak sedang dalam status menunggu pembayaran otomatis.');
                    }

                    if ($invoice->payment_deadline_at->isPast()) {
                        throw new RuntimeException('Batas waktu pembayaran tagihan sudah berakhir.');
                    }

                    $hasBlockingManualHistory = ManualTransferProof::query()
                        ->where('invoice_id', $invoice->id)
                        ->whereIn('status', ['pending', 'underpaid'])
                        ->exists();

                    if ($hasBlockingManualHistory) {
                        throw new RuntimeException('Tagihan ini sedang atau pernah diproses lewat Transfer Manual. Selesaikan melalui jalur Transfer Manual.');
                    }

                    $existingPending = Payment::query()
                        ->where('invoice_id', $invoice->id)
                        ->where('method', PaymentMethod::Xendit->value)
                        ->where('status', 'pending')
                        ->latest('id')
                        ->first();

                    if ($existingPending instanceof Payment) {
                        $existingUrl = $existingPending->provider_payload['invoice_url'] ?? null;

                        if (is_string($existingUrl) && $existingUrl !== '') {
                            return $existingPending;
                        }
                    }

                    $secretKey = trim((string) config('services.xendit.secret_key', ''));

                    if ($secretKey === '') {
                        throw new RuntimeException('Pembayaran Xendit belum dikonfigurasi. Silakan gunakan Transfer Manual atau hubungi admin.');
                    }

                    $baseUrl = rtrim((string) config('services.xendit.base_url', 'https://api.xendit.co'), '/');
                    $remainingSeconds = (int) now()->diffInSeconds($invoice->payment_deadline_at, false);

                    if ($remainingSeconds <= 0) {
                        throw new RuntimeException('Batas waktu pembayaran tagihan sudah berakhir.');
                    }

                    $invoiceDuration = max(60, $remainingSeconds);
                    $shortRef = Str::upper(Str::random(6));
                    $externalId = "{$invoice->invoice_number}-{$shortRef}";
                    $redirectUrl = route('payment.show', $invoice);
                    $student = $invoice->student;
                    $order = $invoice->order;

                    $payload = [
                        'external_id' => $externalId,
                        'amount' => (float) $invoice->amount,
                        'currency' => 'IDR',
                        'invoice_duration' => $invoiceDuration,
                        'payer_email' => $student instanceof User ? $student->email : null,
                        'description' => 'Pembayaran Tagihan '.$invoice->invoice_number.($order instanceof Order ? ' ('.$order->order_code.')' : ''),
                        'success_redirect_url' => $redirectUrl,
                        'failure_redirect_url' => $redirectUrl,
                    ];

                    $response = Http::withBasicAuth($secretKey, '')
                        ->timeout(15)
                        ->acceptJson()
                        ->post($baseUrl.'/v2/invoices', array_filter($payload, fn (mixed $value): bool => $value !== null));

                    if (! $response->successful()) {
                        Log::warning('Gagal membuat invoice Xendit.', [
                            'invoice_id' => $invoice->id,
                            'invoice_number' => $invoice->invoice_number,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);

                        throw new RuntimeException('Gagal membuat tautan pembayaran Xendit. Silakan coba lagi atau pilih Transfer Manual.');
                    }

                    /** @var array<string, mixed> $responseData */
                    $responseData = $response->json() ?? [];
                    $invoiceUrl = $responseData['invoice_url'] ?? null;

                    if (! is_string($invoiceUrl) || $invoiceUrl === '') {
                        Log::warning('Respons Xendit tidak menyertakan invoice_url.', [
                            'invoice_id' => $invoice->id,
                            'response' => $responseData,
                        ]);

                        throw new RuntimeException('Respons pembayaran Xendit tidak lengkap. Silakan coba lagi.');
                    }

                    return Payment::query()->create([
                        'invoice_id' => $invoice->id,
                        'student_id' => $invoice->student_id,
                        'method' => PaymentMethod::Xendit,
                        'amount' => $invoice->amount,
                        'status' => 'pending',
                        'external_reference' => $externalId,
                        'provider_payload' => $responseData,
                    ]);
                });
        } catch (LockTimeoutException) {
            throw new RuntimeException('Permintaan pembuatan tautan pembayaran sedang diproses. Silakan coba beberapa saat lagi.');
        }

        if (! $payment instanceof Payment) {
            throw new RuntimeException('Gagal memperoleh data pembayaran Xendit.');
        }

        return $payment;
    }

    /**
     * Best-effort menutup invoice remote Xendit saat tagihan lokal kedaluwarsa.
     * Kegagalan jaringan tidak membatalkan expiry lokal.
     */
    public function expireRemoteInvoice(Payment $payment): void
    {
        $secretKey = trim((string) config('services.xendit.secret_key', ''));
        $remoteInvoiceId = $payment->provider_payload['id'] ?? null;

        if ($secretKey === '' || ! is_string($remoteInvoiceId) || $remoteInvoiceId === '') {
            return;
        }

        $baseUrl = rtrim((string) config('services.xendit.base_url', 'https://api.xendit.co'), '/');

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->timeout(10)
                ->acceptJson()
                ->post("{$baseUrl}/invoices/{$remoteInvoiceId}/expire!");

            if (! $response->successful()) {
                Log::warning('Gagal membatalkan invoice remote Xendit.', [
                    'payment_id' => $payment->id,
                    'remote_id' => $remoteInvoiceId,
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('Error jaringan saat membatalkan invoice remote Xendit.', [
                'payment_id' => $payment->id,
                'remote_id' => $remoteInvoiceId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Verifikasi header x-callback-token menggunakan hash_equals.
     */
    public function verifyCallbackToken(?string $headerToken): bool
    {
        $expectedToken = (string) config('services.xendit.callback_token', '');

        if ($expectedToken === '' || $headerToken === null || $headerToken === '') {
            return false;
        }

        return hash_equals($expectedToken, $headerToken);
    }
}
