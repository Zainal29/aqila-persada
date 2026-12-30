<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class XenditService
{
    /**
     * Daftar field Xendit yang diizinkan untuk disimpan (allowlist).
     *
     * @var list<string>
     */
    private const ALLOWED_PAYLOAD_FIELDS = [
        'id',
        'external_id',
        'user_id',
        'status',
        'amount',
        'paid_amount',
        'currency',
        'payment_method',
        'payment_channel',
        'payment_destination',
        'bank_code',
        'ewallet_type',
        'paid_at',
        'adjusted_received_amount',
        'fees_paid_amount',
        'expiry_date',
        'created',
        'updated',
        'merchant_name',
        'description',
        'is_high',
        'invoice_url',
    ];

    /**
     * Buat invoice di Xendit melalui pola 3 fase (tanpa HTTP di dalam DB::transaction)
     * dan simpan catatan Payment lokal.
     */
    public function createInvoice(Invoice $invoice): Payment
    {
        try {
            $payment = Cache::lock("xendit-create-invoice:{$invoice->id}", 30)
                ->block(10, function () use ($invoice): Payment {
                    // Fase 1: transaksi singkat dengan lockForUpdate() sesuai urutan kanonik Order -> Invoice -> Payment.
                    /** @var array{
                     *     reuse?: Payment,
                     *     external_id?: string,
                     *     idempotency_key?: string,
                     *     old_remote_id?: string|null,
                     *     payload?: array<string, mixed>,
                     *     amount_rupiah?: int
                     * } $reserved
                     */
                    $reserved = DB::transaction(function () use ($invoice): array {
                        /** @var Order|null $lockedOrder */
                        $lockedOrder = Order::query()
                            ->lockForUpdate()
                            ->find($invoice->order_id);

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($invoice->id);

                        if ($lockedInvoice->status !== InvoiceStatus::Pending || $lockedInvoice->deadline_paused_at !== null) {
                            throw new RuntimeException('Tagihan tidak sedang dalam status menunggu pembayaran otomatis.');
                        }

                        if ($lockedInvoice->payment_deadline_at->isPast()) {
                            throw new RuntimeException('Batas waktu pembayaran tagihan sudah berakhir.');
                        }

                        $hasBlockingManualHistory = ManualTransferProof::query()
                            ->where('invoice_id', $lockedInvoice->id)
                            ->whereIn('status', ['pending', 'underpaid'])
                            ->exists();

                        if ($hasBlockingManualHistory) {
                            throw new RuntimeException('Tagihan ini sedang atau pernah diproses lewat Transfer Manual. Selesaikan melalui jalur Transfer Manual.');
                        }

                        $existingPending = Payment::query()
                            ->where('invoice_id', $lockedInvoice->id)
                            ->where('method', PaymentMethod::Xendit->value)
                            ->where('status', 'pending')
                            ->lockForUpdate()
                            ->latest('id')
                            ->first();

                        if ($existingPending instanceof Payment) {
                            $existingUrl = $existingPending->provider_payload['invoice_url'] ?? null;

                            if (is_string($existingUrl) && $existingUrl !== '') {
                                return ['reuse' => $existingPending];
                            }
                        }

                        $remainingSeconds = (int) now()->diffInSeconds($lockedInvoice->payment_deadline_at, false);

                        if ($remainingSeconds <= 0) {
                            throw new RuntimeException('Batas waktu pembayaran tagihan sudah berakhir.');
                        }

                        $amountRupiah = (int) round((float) $lockedInvoice->amount);

                        if ($amountRupiah <= 0) {
                            throw new RuntimeException('Nominal tagihan tidak valid untuk pembayaran Xendit.');
                        }

                        $lockedInvoice->loadMissing('student');
                        $student = $lockedInvoice->student;
                        $shortRef = Str::upper(Str::random(6));
                        $externalId = "{$lockedInvoice->invoice_number}-{$shortRef}";
                        $idempotencyKey = $this->normalizeIdempotencyKey("inv-{$lockedInvoice->id}-{$externalId}");
                        $redirectUrl = route('payment.show', $lockedInvoice);
                        $oldRemoteId = $existingPending instanceof Payment
                            && is_string($existingPending->provider_payload['id'] ?? null)
                            && ($existingPending->provider_payload['id'] ?? '') !== ''
                            ? (string) $existingPending->provider_payload['id']
                            : null;

                        $payload = [
                            'external_id' => $externalId,
                            'amount' => $amountRupiah,
                            'currency' => 'IDR',
                            'invoice_duration' => max(60, $remainingSeconds),
                            'payer_email' => $student instanceof User ? $student->email : null,
                            'description' => 'Pembayaran Tagihan '.$lockedInvoice->invoice_number.($lockedOrder instanceof Order ? ' ('.$lockedOrder->order_code.')' : ''),
                            'success_redirect_url' => $redirectUrl,
                            'failure_redirect_url' => $redirectUrl,
                        ];

                        return [
                            'external_id' => $externalId,
                            'idempotency_key' => $idempotencyKey,
                            'old_remote_id' => $oldRemoteId,
                            'payload' => array_filter($payload, fn (mixed $value): bool => $value !== null),
                            'amount_rupiah' => $amountRupiah,
                        ];
                    }, 3);

                    if (isset($reserved['reuse'])) {
                        return $reserved['reuse'];
                    }

                    $secretKey = $this->requireSecretKey('Pembayaran Xendit belum dikonfigurasi. Silakan gunakan Transfer Manual atau hubungi admin.');
                    $externalId = (string) ($reserved['external_id'] ?? '');
                    $idempotencyKey = (string) ($reserved['idempotency_key'] ?? '');
                    $oldRemoteId = $reserved['old_remote_id'] ?? null;
                    /** @var array<string, mixed> $payload */
                    $payload = $reserved['payload'] ?? [];

                    // Fase 2: seluruh panggilan HTTP Xendit dijalankan di LUAR DB::transaction().
                    if (is_string($oldRemoteId) && $oldRemoteId !== '') {
                        try {
                            $expireResult = $this->expireInvoice($oldRemoteId);

                            if (in_array($expireResult['status'], ['PAID', 'SETTLED'], true)) {
                                throw new RuntimeException('Invoice Xendit sebelumnya sudah terbayar. Muat ulang halaman tagihan.');
                            }
                        } catch (RuntimeException $exception) {
                            throw $exception;
                        } catch (Throwable $exception) {
                            Log::warning('Gagal memeriksa/membatalkan invoice Xendit lama sebelum membuat ulang.', [
                                'invoice_id' => $invoice->id,
                                'old_remote_id' => $oldRemoteId,
                                'error' => $exception->getMessage(),
                            ]);
                        }
                    }

                    $response = $this->client($secretKey)
                        ->withHeaders(['idempotency-key' => $idempotencyKey])
                        ->retry(2, 250, throw: false)
                        ->post('/v2/invoices', $payload);

                    if (! $response->successful()) {
                        Log::warning('Gagal membuat invoice Xendit.', [
                            'invoice_id' => $invoice->id,
                            'invoice_number' => $invoice->invoice_number,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);

                        throw new RuntimeException('Gagal membuat tautan pembayaran Xendit. Silakan coba lagi atau pilih Transfer Manual.');
                    }

                    /** @var array<string, mixed> $rawResponse */
                    $rawResponse = is_array($response->json()) ? $response->json() : [];
                    $filteredResponse = self::filterPayload($rawResponse);
                    $invoiceUrl = $filteredResponse['invoice_url'] ?? null;
                    $newRemoteId = isset($filteredResponse['id']) && is_string($filteredResponse['id'])
                        ? $filteredResponse['id']
                        : '';

                    if (! is_string($invoiceUrl) || $invoiceUrl === '') {
                        Log::warning('Respons Xendit tidak menyertakan invoice_url.', [
                            'invoice_id' => $invoice->id,
                            'response' => $filteredResponse,
                        ]);

                        throw new RuntimeException('Respons pembayaran Xendit tidak lengkap. Silakan coba lagi.');
                    }

                    // Fase 3: transaksi singkat untuk memvalidasi ulang status sebelum menyimpan Payment.
                    $savedPayment = DB::transaction(function () use ($invoice, $externalId, $filteredResponse): ?Payment {
                        Order::query()
                            ->lockForUpdate()
                            ->find($invoice->order_id);

                        /** @var Invoice|null $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->find($invoice->id);

                        if (
                            ! $lockedInvoice instanceof Invoice
                            || $lockedInvoice->status !== InvoiceStatus::Pending
                            || $lockedInvoice->deadline_paused_at !== null
                            || $lockedInvoice->payment_deadline_at->isPast()
                        ) {
                            return null;
                        }

                        $hasBlockingManualHistory = ManualTransferProof::query()
                            ->where('invoice_id', $lockedInvoice->id)
                            ->whereIn('status', ['pending', 'underpaid'])
                            ->exists();

                        if ($hasBlockingManualHistory) {
                            return null;
                        }

                        $existingPending = Payment::query()
                            ->where('invoice_id', $lockedInvoice->id)
                            ->where('method', PaymentMethod::Xendit->value)
                            ->where('status', 'pending')
                            ->lockForUpdate()
                            ->latest('id')
                            ->first();

                        if ($existingPending instanceof Payment) {
                            $existingUrl = $existingPending->provider_payload['invoice_url'] ?? null;

                            if (is_string($existingUrl) && $existingUrl !== '') {
                                return $existingPending;
                            }
                        }

                        return Payment::query()->create([
                            'invoice_id' => $lockedInvoice->id,
                            'student_id' => $lockedInvoice->student_id,
                            'method' => PaymentMethod::Xendit,
                            'amount' => $lockedInvoice->amount,
                            'status' => 'pending',
                            'external_reference' => $externalId,
                            'provider_payload' => $filteredResponse,
                        ]);
                    }, 3);

                    if (! $savedPayment instanceof Payment) {
                        // Kompensasi: batalkan invoice orphan di Xendit bila status tagihan keburu berubah.
                        if ($newRemoteId !== '') {
                            try {
                                $this->expireInvoice($newRemoteId);
                            } catch (Throwable $exception) {
                                Log::critical('Gagal membatalkan invoice orphan Xendit setelah race condition.', [
                                    'invoice_id' => $invoice->id,
                                    'remote_invoice_id' => $newRemoteId,
                                    'error' => $exception->getMessage(),
                                ]);
                            }
                        }

                        throw new RuntimeException('Status tagihan berubah saat tautan pembayaran dibuat. Silakan muat ulang halaman.');
                    }

                    return $savedPayment;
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
     * Ambil detail invoice asli dari API Xendit untuk verifikasi ulang webhook/status.
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RequestException
     * @throws RuntimeException
     */
    public function getInvoice(string $invoiceId): array
    {
        $secretKey = $this->requireSecretKey('Konfigurasi Xendit belum diisi.');
        $safeId = $this->validateInvoiceId($invoiceId);

        $response = $this->client($secretKey)
            ->retry(2, 200, throw: false)
            ->get('/v2/invoices/'.rawurlencode($safeId));

        if (! $response->successful()) {
            Log::warning('Gagal mengambil detail invoice Xendit.', [
                'remote_invoice_id' => $safeId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $response->throw();
        }

        /** @var array<string, mixed> $data */
        $data = is_array($response->json()) ? $response->json() : [];

        return self::filterPayload($data);
    }

    /**
     * Batalkan invoice Xendit dan tangani respons 400/404/409 dengan re-fetch status asli.
     *
     * @return array{expired: bool, status: string, invoice: array<string, mixed>}
     *
     * @throws RequestException
     * @throws RuntimeException
     */
    public function expireInvoice(string $invoiceId): array
    {
        $secretKey = $this->requireSecretKey('Konfigurasi Xendit belum diisi.');
        $safeId = $this->validateInvoiceId($invoiceId);

        $response = $this->client($secretKey)
            ->post('/invoices/'.rawurlencode($safeId).'/expire!');

        if ($response->successful()) {
            /** @var array<string, mixed> $raw */
            $raw = is_array($response->json()) ? $response->json() : [];
            $data = self::filterPayload($raw);

            return [
                'expired' => true,
                'status' => strtoupper((string) ($data['status'] ?? 'EXPIRED')),
                'invoice' => $data,
            ];
        }

        if (in_array($response->status(), [400, 404, 409], true)) {
            $current = $this->getInvoice($safeId);
            $status = strtoupper((string) ($current['status'] ?? 'UNKNOWN'));

            return [
                'expired' => $status === 'EXPIRED',
                'status' => $status,
                'invoice' => $current,
            ];
        }

        Log::warning('Gagal membatalkan invoice Xendit.', [
            'remote_invoice_id' => $safeId,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        $response->throw();

        return ['expired' => false, 'status' => 'UNKNOWN', 'invoice' => []];
    }

    /**
     * Best-effort menutup invoice remote Xendit saat tagihan lokal kedaluwarsa.
     * Kegagalan jaringan tidak membatalkan expiry lokal.
     */
    public function expireRemoteInvoice(Payment $payment): void
    {
        $secretKey = trim((string) config('services.xendit.secret_key', ''));
        $remoteInvoiceId = $payment->provider_payload['id'] ?? null;

        if ($secretKey === '' || ! is_string($remoteInvoiceId) || trim($remoteInvoiceId) === '') {
            return;
        }

        try {
            $result = $this->expireInvoice($remoteInvoiceId);

            if (! $result['expired']) {
                Log::warning('Invoice remote Xendit tidak dapat dibatalkan karena status saat ini.', [
                    'payment_id' => $payment->id,
                    'remote_id' => $remoteInvoiceId,
                    'status' => $result['status'],
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('Error saat membatalkan invoice remote Xendit.', [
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

    /**
     * Saring payload Xendit hanya ke field allowlist yang dibutuhkan.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function filterPayload(array $payload): array
    {
        return array_intersect_key($payload, array_flip(self::ALLOWED_PAYLOAD_FIELDS));
    }

    private function client(string $secretKey): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.xendit.base_url', 'https://api.xendit.co'), '/');

        return Http::baseUrl($baseUrl)
            ->withBasicAuth($secretKey, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(10);
    }

    private function requireSecretKey(string $message): string
    {
        $secretKey = trim((string) config('services.xendit.secret_key', ''));

        if ($secretKey === '') {
            throw new RuntimeException($message);
        }

        return $secretKey;
    }

    private function validateInvoiceId(string $invoiceId): string
    {
        $trimmed = trim($invoiceId);

        if ($trimmed === '' || preg_match('/^[A-Za-z0-9._-]{1,128}$/', $trimmed) !== 1) {
            throw new RuntimeException('Format ID invoice Xendit tidak valid.');
        }

        return $trimmed;
    }

    private function normalizeIdempotencyKey(string $rawKey): string
    {
        $prefix = (string) config('app.env', 'local');
        $candidate = "{$prefix}-{$rawKey}";

        if (strlen($candidate) <= 100) {
            return $candidate;
        }

        return substr($prefix, 0, 20).'-'.hash('sha256', $candidate);
    }
}
