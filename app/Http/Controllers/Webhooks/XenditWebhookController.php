<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentSettlementService;
use App\Services\XenditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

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
            'external_id' => ['required', 'string', 'max:120'],
            'status' => ['required', 'string', 'max:40'],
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
        $status = strtoupper((string) $validated['status']);

        $payment = Payment::query()
            ->with('invoice')
            ->where('external_reference', $externalId)
            ->first();

        if (! $payment instanceof Payment || ! $payment->invoice instanceof Invoice) {
            Log::warning('Webhook Xendit diabaikan: payment tidak ditemukan.', [
                'external_id' => $externalId,
                'status' => $status,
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

        $invoice = $payment->invoice;
        /** @var array<string, mixed> $payload */
        $payload = $request->all();

        if (in_array($status, ['PAID', 'SETTLED'], true)) {
            $receivedAmount = isset($validated['paid_amount'])
                ? (float) $validated['paid_amount']
                : (isset($validated['amount']) ? (float) $validated['amount'] : null);

            if ($receivedAmount === null) {
                Log::warning('Webhook Xendit PAID/SETTLED tanpa nominal pembayaran.', [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'external_id' => $externalId,
                ]);

                $payment->provider_payload = [
                    ...($payment->provider_payload ?? []),
                    'last_webhook' => $payload,
                    'missing_amount_detected' => true,
                ];
                $payment->save();

                return response()->json(['message' => 'Nominal pembayaran tidak ditemukan pada webhook.'], 200);
            }

            if (round($receivedAmount, 2) < round((float) $invoice->amount, 2)) {
                Log::warning('Webhook Xendit PAID/SETTLED dengan nominal kurang bayar.', [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'external_id' => $externalId,
                    'expected_amount' => (float) $invoice->amount,
                    'received_amount' => $receivedAmount,
                ]);

                $payment->provider_payload = [
                    ...($payment->provider_payload ?? []),
                    'last_webhook' => $payload,
                    'underpayment_detected' => true,
                ];
                $payment->save();

                return response()->json(['message' => 'Nominal pembayaran kurang dari tagihan.'], 200);
            }

            $settled = $settlementService->markPaid($invoice, $payment, $payload);

            return response()->json([
                'message' => $settled ? 'Pembayaran berhasil dikonfirmasi.' : 'Webhook diterima tanpa aktivasi ulang.',
                'settled' => $settled,
            ], 200);
        }

        if ($status === 'EXPIRED') {
            if ($payment->status === 'pending') {
                $payment->status = 'expired';
                $payment->provider_payload = [
                    ...($payment->provider_payload ?? []),
                    'last_webhook' => $payload,
                ];
                $payment->save();
            }

            return response()->json(['message' => 'Status payment Xendit diperbarui menjadi expired.'], 200);
        }

        Log::info('Webhook Xendit status lain diterima.', [
            'external_id' => $externalId,
            'status' => $status,
        ]);

        return response()->json(['message' => 'Webhook diterima.'], 200);
    }
}
