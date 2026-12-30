<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentSettlementService;
use App\Services\XenditService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Throwable;

class XenditWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        XenditService $xenditService,
        PaymentSettlementService $settlementService,
    ): JsonResponse {
        if (! $xenditService->verifyCallbackToken($request->header('x-callback-token'))) {
            return response()->json(['message' => 'Token callback tidak valid.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'id' => ['nullable', 'string', 'max:128'],
            'external_id' => ['required', 'string', 'max:120'],
            'status' => ['required', 'string', 'max:40'],
            'currency' => ['nullable', 'string', 'max:10'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Payload webhook tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();
        $externalId = (string) $validated['external_id'];
        $incomingStatus = strtoupper((string) $validated['status']);
        $incomingInvoiceId = isset($validated['id']) && is_string($validated['id']) ? trim($validated['id']) : '';

        $payment = Payment::query()
            ->with('invoice')
            ->where('external_reference', $externalId)
            ->first();

        if (! $payment instanceof Payment || ! $payment->invoice instanceof Invoice) {
            Log::warning('Webhook Xendit diabaikan: payment tidak ditemukan.', [
                'external_id' => $externalId,
                'status' => $incomingStatus,
            ]);

            return response()->json(['message' => 'Pembayaran tidak terkait, diabaikan.'], 200);
        }

        if ($payment->method !== PaymentMethod::Xendit || $payment->invoice_id !== $payment->invoice->id) {
            Log::warning('Webhook Xendit diabaikan: metode pembayaran tidak cocok.', [
                'external_id' => $externalId,
                'payment_id' => $payment->id,
                'method' => $payment->method->value,
            ]);

            return response()->json(['message' => 'Pembayaran tidak terkait dengan Xendit, diabaikan.'], 200);
        }

        $storedInvoiceId = is_string($payment->provider_payload['id'] ?? null)
            ? trim((string) $payment->provider_payload['id'])
            : '';

        if ($incomingInvoiceId !== '' && $storedInvoiceId !== '' && ! hash_equals($storedInvoiceId, $incomingInvoiceId)) {
            Log::warning('Webhook Xendit ditolak: ID invoice tidak cocok.', [
                'external_id' => $externalId,
                'payment_id' => $payment->id,
                'stored_invoice_id' => $storedInvoiceId,
                'incoming_invoice_id' => $incomingInvoiceId,
            ]);

            return response()->json(['message' => 'ID invoice webhook tidak cocok dengan data pembayaran.'], 422);
        }

        $remoteInvoiceId = $storedInvoiceId !== '' ? $storedInvoiceId : $incomingInvoiceId;

        if ($remoteInvoiceId === '') {
            Log::warning('Webhook Xendit ditolak: ID invoice remote tidak tersedia untuk verifikasi ulang.', [
                'external_id' => $externalId,
                'payment_id' => $payment->id,
            ]);

            return response()->json(['message' => 'ID invoice Xendit tidak tersedia untuk verifikasi.'], 422);
        }

        // Verifikasi ulang status asli ke API Xendit di LUAR DB::transaction().
        try {
            $verified = $xenditService->getInvoice($remoteInvoiceId);
        } catch (ConnectionException $exception) {
            Log::error('Gangguan jaringan saat memverifikasi invoice Xendit pada webhook.', [
                'external_id' => $externalId,
                'remote_invoice_id' => $remoteInvoiceId,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Gagal terhubung ke API Xendit untuk verifikasi.'], 500);
        } catch (RequestException $exception) {
            $httpStatus = $exception->response->status();

            Log::error('Gagal re-fetch invoice Xendit saat webhook.', [
                'external_id' => $externalId,
                'remote_invoice_id' => $remoteInvoiceId,
                'http_status' => $httpStatus,
            ]);

            if ($httpStatus >= 500 || $httpStatus === 429) {
                return response()->json(['message' => 'Layanan Xendit sedang bermasalah.'], 500);
            }

            return response()->json(['message' => 'Invoice tidak dapat diverifikasi di Xendit.'], 422);
        }

        $verifiedExternalId = (string) ($verified['external_id'] ?? '');
        if ($verifiedExternalId === '' || ! hash_equals($externalId, $verifiedExternalId)) {
            Log::warning('Webhook Xendit ditolak: external_id hasil verifikasi tidak cocok.', [
                'external_id' => $externalId,
                'verified_external_id' => $verifiedExternalId,
                'remote_invoice_id' => $remoteInvoiceId,
            ]);

            return response()->json(['message' => 'external_id tidak cocok dengan data Xendit.'], 422);
        }

        $status = strtoupper((string) ($verified['status'] ?? $incomingStatus));
        $filteredPayload = XenditService::filterPayload($verified);
        $webhookIdHeader = trim((string) $request->header('webhook-id', ''));
        $eventKey = $webhookIdHeader !== ''
            ? "xendit:{$webhookIdHeader}"
            : "xendit:{$remoteInvoiceId}:{$status}";

        $hasWebhookLogs = Schema::hasTable('webhook_logs');
        $settledInvoice = null;

        /** @var array{code: int, body: array<string, mixed>, settled_invoice: Invoice|null} $outcome */
        $outcome = DB::transaction(function () use (
            $payment,
            $filteredPayload,
            $externalId,
            $status,
            $eventKey,
            $hasWebhookLogs,
            $settlementService,
        ): array {
            if ($hasWebhookLogs) {
                try {
                    DB::table('webhook_logs')->insert([
                        'event_id' => $eventKey,
                        'provider' => 'xendit',
                        'external_id' => $externalId,
                        'event_status' => $status,
                        'payload' => json_encode($filteredPayload, JSON_THROW_ON_ERROR),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (UniqueConstraintViolationException) {
                    return [
                        'code' => 200,
                        'body' => ['message' => 'Webhook sudah pernah diproses.', 'settled' => false, 'duplicate' => true],
                        'settled_invoice' => null,
                    ];
                }
            }

            // Urutan lock kanonik: Order -> Invoice -> Payment.
            $orderId = $payment->invoice?->order_id;
            if ($orderId !== null) {
                Order::query()->lockForUpdate()->find($orderId);
            }

            /** @var Invoice|null $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->lockForUpdate()
                ->find($payment->invoice_id);

            /** @var Payment|null $lockedPayment */
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->find($payment->id);

            if (! $lockedInvoice instanceof Invoice || ! $lockedPayment instanceof Payment) {
                return [
                    'code' => 200,
                    'body' => ['message' => 'Data tagihan atau pembayaran tidak ditemukan.', 'settled' => false],
                    'settled_invoice' => null,
                ];
            }

            if (in_array($status, ['PAID', 'SETTLED'], true)) {
                $currency = isset($filteredPayload['currency']) && is_string($filteredPayload['currency'])
                    ? strtoupper(trim($filteredPayload['currency']))
                    : 'IDR';

                if ($currency !== 'IDR') {
                    Log::warning('Webhook Xendit PAID/SETTLED dengan mata uang bukan IDR.', [
                        'invoice_id' => $lockedInvoice->id,
                        'external_id' => $externalId,
                        'currency' => $currency,
                    ]);

                    $this->updateWebhookLogStatus($hasWebhookLogs, $eventKey, 'CURRENCY_MISMATCH');

                    $lockedPayment->provider_payload = [
                        ...($lockedPayment->provider_payload ?? []),
                        'last_webhook' => $filteredPayload,
                        'currency_mismatch_detected' => true,
                    ];
                    $lockedPayment->save();

                    return [
                        'code' => 200,
                        'body' => ['message' => 'Mata uang pembayaran tidak sesuai (wajib IDR).', 'settled' => false],
                        'settled_invoice' => null,
                    ];
                }

                $rawAmount = array_key_exists('paid_amount', $filteredPayload) && is_numeric($filteredPayload['paid_amount'])
                    ? $filteredPayload['paid_amount']
                    : (array_key_exists('amount', $filteredPayload) && is_numeric($filteredPayload['amount'])
                        ? $filteredPayload['amount']
                        : null);

                if ($rawAmount === null) {
                    Log::warning('Webhook Xendit PAID/SETTLED tanpa nominal pembayaran.', [
                        'invoice_id' => $lockedInvoice->id,
                        'invoice_number' => $lockedInvoice->invoice_number,
                        'external_id' => $externalId,
                    ]);

                    $this->updateWebhookLogStatus($hasWebhookLogs, $eventKey, 'MISSING_AMOUNT');

                    $lockedPayment->provider_payload = [
                        ...($lockedPayment->provider_payload ?? []),
                        'last_webhook' => $filteredPayload,
                        'missing_amount_detected' => true,
                    ];
                    $lockedPayment->save();

                    return [
                        'code' => 200,
                        'body' => ['message' => 'Nominal pembayaran tidak ditemukan pada webhook.', 'settled' => false],
                        'settled_invoice' => null,
                    ];
                }

                $receivedSen = (int) round(((float) $rawAmount) * 100);
                $expectedSen = (int) round(((float) $lockedInvoice->amount) * 100);

                if ($receivedSen < $expectedSen) {
                    Log::warning('Webhook Xendit PAID/SETTLED dengan nominal kurang bayar.', [
                        'invoice_id' => $lockedInvoice->id,
                        'invoice_number' => $lockedInvoice->invoice_number,
                        'external_id' => $externalId,
                        'expected_amount_sen' => $expectedSen,
                        'received_amount_sen' => $receivedSen,
                    ]);

                    $this->updateWebhookLogStatus($hasWebhookLogs, $eventKey, 'AMOUNT_MISMATCH');

                    $lockedPayment->provider_payload = [
                        ...($lockedPayment->provider_payload ?? []),
                        'last_webhook' => $filteredPayload,
                        'underpayment_detected' => true,
                    ];
                    $lockedPayment->save();

                    return [
                        'code' => 200,
                        'body' => ['message' => 'Nominal pembayaran kurang dari tagihan.', 'settled' => false],
                        'settled_invoice' => null,
                    ];
                }

                if ($receivedSen > $expectedSen) {
                    Log::warning('Webhook Xendit PAID/SETTLED dengan kelebihan bayar.', [
                        'invoice_id' => $lockedInvoice->id,
                        'invoice_number' => $lockedInvoice->invoice_number,
                        'external_id' => $externalId,
                        'expected_amount_sen' => $expectedSen,
                        'received_amount_sen' => $receivedSen,
                    ]);
                }

                $settledInvoice = $settlementService->settleWithinTransaction($lockedInvoice, $lockedPayment, $filteredPayload);

                return [
                    'code' => 200,
                    'body' => [
                        'message' => $settledInvoice instanceof Invoice
                            ? 'Pembayaran berhasil dikonfirmasi.'
                            : 'Webhook diterima tanpa aktivasi ulang.',
                        'settled' => $settledInvoice instanceof Invoice,
                    ],
                    'settled_invoice' => $settledInvoice,
                ];
            }

            if ($status === 'EXPIRED') {
                $hasPendingManualProof = ManualTransferProof::query()
                    ->where('invoice_id', $lockedInvoice->id)
                    ->where('status', 'pending')
                    ->exists();

                if (
                    in_array($lockedInvoice->status, [InvoiceStatus::Paid, InvoiceStatus::WaitingVerification], true)
                    || $hasPendingManualProof
                ) {
                    return [
                        'code' => 200,
                        'body' => ['message' => 'Event EXPIRED diabaikan karena tagihan lunas atau sedang menunggu verifikasi manual.', 'settled' => false],
                        'settled_invoice' => null,
                    ];
                }

                if ($lockedPayment->status === 'pending') {
                    $lockedPayment->status = 'expired';
                    $lockedPayment->provider_payload = [
                        ...($lockedPayment->provider_payload ?? []),
                        'last_webhook' => $filteredPayload,
                    ];
                    $lockedPayment->save();
                }

                return [
                    'code' => 200,
                    'body' => ['message' => 'Status payment Xendit diperbarui menjadi expired.', 'settled' => false],
                    'settled_invoice' => null,
                ];
            }

            Log::info('Webhook Xendit status lain diterima.', [
                'external_id' => $externalId,
                'status' => $status,
            ]);

            return [
                'code' => 200,
                'body' => ['message' => 'Webhook diterima.', 'settled' => false],
                'settled_invoice' => null,
            ];
        }, 3);

        $settledInvoice = $outcome['settled_invoice'];
        if ($settledInvoice instanceof Invoice) {
            DB::afterCommit(static function () use ($settlementService, $settledInvoice): void {
                try {
                    $settlementService->sendPaidNotification($settledInvoice);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
        }

        return response()->json($outcome['body'], $outcome['code']);
    }

    private function updateWebhookLogStatus(bool $hasWebhookLogs, string $eventKey, string $status): void
    {
        if (! $hasWebhookLogs) {
            return;
        }

        DB::table('webhook_logs')
            ->where('event_id', $eventKey)
            ->update([
                'event_status' => $status,
                'updated_at' => now(),
            ]);
    }
}
