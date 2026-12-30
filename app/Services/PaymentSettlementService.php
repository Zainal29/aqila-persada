<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\AffiliateCommission;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class PaymentSettlementService
{
    public function __construct(
        private readonly XenditService $xenditService,
        private readonly NotificationTemplateService $notificationTemplateService,
    ) {}

    /**
     * Tandai tagihan lunas secara atomik dan idempoten.
     *
     * @param  array<string, mixed>|null  $providerPayload
     */
    public function markPaid(Invoice $invoice, Payment $payment, ?array $providerPayload = null): bool
    {
        /** @var Invoice|null $settledInvoice */
        $settledInvoice = DB::transaction(
            fn (): ?Invoice => $this->settleWithinTransaction($invoice, $payment, $providerPayload),
            3,
        );

        if (! $settledInvoice instanceof Invoice) {
            return false;
        }

        DB::afterCommit(function () use ($settledInvoice): void {
            try {
                $this->sendPaidNotification($settledInvoice);
            } catch (\Throwable $exception) {
                report($exception);
            }
        });

        return true;
    }

    /**
     * Eksekusi pelunasan di dalam transaksi database yang sudah dibuka pemanggil.
     * Pemanggil wajib memanggil sendPaidNotification() setelah transaksi luar selesai commit.
     * Urutan lock kanonik: Order -> Invoice -> Payment -> ManualTransferProof.
     *
     * @param  array<string, mixed>|null  $providerPayload
     */
    public function settleWithinTransaction(Invoice $invoice, Payment $payment, ?array $providerPayload = null): ?Invoice
    {
        /** @var Order $lockedOrder */
        $lockedOrder = Order::query()
            ->lockForUpdate()
            ->findOrFail($invoice->order_id);

        /** @var Invoice $lockedInvoice */
        $lockedInvoice = Invoice::query()
            ->lockForUpdate()
            ->findOrFail($invoice->id);

        /** @var Payment $lockedPayment */
        $lockedPayment = Payment::query()
            ->lockForUpdate()
            ->findOrFail($payment->id);

        if ($lockedPayment->invoice_id !== $lockedInvoice->id) {
            throw new InvalidArgumentException('Data pembayaran tidak cocok dengan tagihan yang dituju.');
        }

        if ($lockedInvoice->status === InvoiceStatus::Paid) {
            return null;
        }

        $now = now();
        $mergedPayload = $providerPayload !== null
            ? [...($lockedPayment->provider_payload ?? []), 'webhook' => XenditService::filterPayload($providerPayload)]
            : $lockedPayment->provider_payload;

        if ($lockedInvoice->status === InvoiceStatus::Expired) {
            if ($lockedPayment->paid_at === null) {
                $lockedPayment->paid_at = $now;
            }
            $lockedPayment->status = 'paid';
            $lockedPayment->provider_payload = [
                ...($mergedPayload ?? []),
                'paid_after_expiry' => true,
            ];
            $lockedPayment->save();

            Log::warning('Pembayaran diterima untuk tagihan yang sudah expired; pesanan tidak diaktifkan ulang dan butuh tindak lanjut manual Admin Pusat di luar sistem.', [
                'invoice_id' => $lockedInvoice->id,
                'invoice_number' => $lockedInvoice->invoice_number,
                'payment_id' => $lockedPayment->id,
                'method' => $lockedPayment->method->value,
                'amount' => (float) $lockedPayment->amount,
            ]);

            return null;
        }

        $lockedInvoice->status = InvoiceStatus::Paid;
        $lockedInvoice->paid_at = $lockedInvoice->paid_at ?? $now;
        $lockedInvoice->deadline_paused_at = null;
        $lockedInvoice->save();

        $lockedPayment->status = 'paid';
        $lockedPayment->paid_at = $lockedPayment->paid_at ?? $now;
        $lockedPayment->provider_payload = $mergedPayload;
        $lockedPayment->save();

        // Tutup otomatis bukti transfer manual yang masih pending saat tagihan sudah lunas lewat Xendit
        // agar tidak terjadi verifikasi ganda oleh admin.
        if ($lockedPayment->method === PaymentMethod::Xendit) {
            ManualTransferProof::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->update([
                    'status' => 'superseded',
                    'admin_note' => 'Otomatis ditutup karena tagihan sudah lunas melalui Xendit.',
                    'verified_at' => $now,
                    'updated_at' => $now,
                ]);
        }

        $lockedOrder->status = 'active';
        $lockedOrder->save();

        if ($lockedOrder->affiliate_id !== null && ! $lockedOrder->is_legacy_data) {
            $commissionPercent = max(0.0, $this->getNumericSetting('affiliate_commission_percent', 0.0));

            // Belum ada kolom tarif honor mentor tetap pada pesanan/paket (pencairan di mentor_payouts dicatat manual).
            // Dasar komisi afiliator saat ini menggunakan base_price dikurangi discount_amount; sesuaikan jika aturan biaya tetap ditambahkan.
            $baseNetProfit = max(0.0, round((float) $lockedOrder->base_price - (float) $lockedOrder->discount_amount, 2));
            $commissionAmount = round($baseNetProfit * ($commissionPercent / 100), 2);

            AffiliateCommission::query()->firstOrCreate(
                ['order_id' => $lockedOrder->id],
                [
                    'affiliate_id' => $lockedOrder->affiliate_id,
                    'base_net_profit' => number_format($baseNetProfit, 2, '.', ''),
                    'commission_amount' => number_format($commissionAmount, 2, '.', ''),
                    'status' => 'eligible',
                ],
            );
        }

        return $lockedInvoice;
    }

    public function sendPaidNotification(Invoice $invoice): bool
    {
        return $this->notificationTemplateService->sendInvoiceEmail(
            NotificationTemplateService::INVOICE_PAID_EMAIL,
            $invoice,
        );
    }

    /**
     * Batalkan semua tagihan pending yang sudah melewati batas bayar dan tidak sedang di-pause.
     * Setiap item diisolasi dengan try/catch agar satu kegagalan tidak menghentikan sisa batch.
     * Urutan lock kanonik: User -> Order -> Invoice -> Payment -> BranchClass -> ClassSession.
     */
    public function expireOverdueInvoices(): int
    {
        $overdueInvoices = Invoice::query()
            ->select(['id', 'order_id', 'student_id'])
            ->where('status', InvoiceStatus::Pending->value)
            ->whereNull('deadline_paused_at')
            ->where('payment_deadline_at', '<=', now())
            ->orderBy('id')
            ->get();

        $expiredCount = 0;

        foreach ($overdueInvoices as $overdueMeta) {
            try {
                /** @var list<Payment> $pendingXenditPayments */
                $pendingXenditPayments = [];

                /** @var Invoice|null $expiredInvoice */
                $expiredInvoice = DB::transaction(function () use ($overdueMeta, &$pendingXenditPayments): ?Invoice {
                    $student = User::query()
                        ->lockForUpdate()
                        ->find($overdueMeta->student_id);

                    /** @var Order|null $lockedOrder */
                    $lockedOrder = Order::query()
                        ->lockForUpdate()
                        ->find($overdueMeta->order_id);

                    $lockedInvoice = Invoice::query()
                        ->lockForUpdate()
                        ->find($overdueMeta->id);

                    if (
                        ! $lockedInvoice instanceof Invoice
                        || $lockedInvoice->status !== InvoiceStatus::Pending
                        || $lockedInvoice->deadline_paused_at !== null
                        || $lockedInvoice->payment_deadline_at->isFuture()
                    ) {
                        return null;
                    }

                    $now = now();

                    $lockedInvoice->status = InvoiceStatus::Expired;
                    $lockedInvoice->expired_at = $now;
                    $lockedInvoice->save();

                    $pendingPayments = Payment::query()
                        ->where('invoice_id', $lockedInvoice->id)
                        ->where('status', 'pending')
                        ->lockForUpdate()
                        ->get();

                    foreach ($pendingPayments as $pendingPayment) {
                        if ($pendingPayment->method === PaymentMethod::Xendit) {
                            $pendingXenditPayments[] = $pendingPayment;
                        }

                        $pendingPayment->status = 'expired';
                        $pendingPayment->save();
                    }

                    if ($lockedOrder instanceof Order) {
                        $lockedOrder->status = 'expired';
                        $lockedOrder->save();

                        if ($lockedOrder->class_type === 'reguler' && $lockedOrder->branch_class_id !== null) {
                            $branchClass = BranchClass::query()
                                ->lockForUpdate()
                                ->find($lockedOrder->branch_class_id);

                            if ($branchClass instanceof BranchClass) {
                                $branchClass->seats_taken = max(0, $branchClass->seats_taken - 1);
                                $branchClass->save();
                            }
                        }

                        ClassSession::query()
                            ->where('order_id', $lockedOrder->id)
                            ->where('status', 'scheduled')
                            ->update(['status' => 'cancelled']);
                    }

                    if ($student instanceof User) {
                        $student->unpaid_fail_count = (int) $student->unpaid_fail_count + 1;
                        $student->save();
                    }

                    return $lockedInvoice;
                }, 3);

                if (! $expiredInvoice instanceof Invoice) {
                    continue;
                }

                $expiredCount++;

                // Panggilan HTTP Xendit dan email SMTP dilakukan di LUAR DB::transaction().
                foreach ($pendingXenditPayments as $xenditPayment) {
                    try {
                        $this->xenditService->expireRemoteInvoice($xenditPayment);
                    } catch (\Throwable $exception) {
                        Log::error('Gagal membatalkan invoice remote Xendit saat batch expired.', [
                            'invoice_id' => $expiredInvoice->id,
                            'payment_id' => $xenditPayment->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }

                try {
                    $this->notificationTemplateService->sendInvoiceEmail(
                        NotificationTemplateService::INVOICE_EXPIRED_EMAIL,
                        $expiredInvoice,
                    );
                } catch (\Throwable $exception) {
                    Log::error('Gagal mengirim email kedaluwarsa tagihan saat batch expired.', [
                        'invoice_id' => $expiredInvoice->id,
                        'error' => $exception->getMessage(),
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::error('Gagal memproses kedaluwarsa tagihan dalam batch.', [
                    'invoice_id' => $overdueMeta->id,
                    'order_id' => $overdueMeta->order_id,
                    'error' => $exception->getMessage(),
                ]);
                report($exception);
            }
        }

        return $expiredCount;
    }

    /**
     * Hentikan sementara hitung mundur batas bayar saat bukti transfer manual diunggah.
     */
    public function pauseDeadlineForProof(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (! in_array($lockedInvoice->status, [InvoiceStatus::Pending, InvoiceStatus::WaitingVerification], true)) {
                return;
            }

            $lockedInvoice->status = InvoiceStatus::WaitingVerification;

            if ($lockedInvoice->deadline_paused_at === null) {
                $lockedInvoice->deadline_paused_at = now();
            }

            $lockedInvoice->save();
        });
    }

    /**
     * Aktifkan kembali batas bayar setelah Admin Pusat menolak bukti atau menandai kurang bayar.
     * Batas bayar digeser maju sebesar durasi jeda agar sisa waktu siswa tetap utuh.
     */
    public function resumeDeadlineAfterRejection(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status !== InvoiceStatus::WaitingVerification) {
                return;
            }

            if ($this->hasPendingManualProof($lockedInvoice)) {
                return;
            }

            if ($lockedInvoice->deadline_paused_at !== null) {
                $now = now();
                $pausedSeconds = $now->greaterThan($lockedInvoice->deadline_paused_at)
                    ? (int) $lockedInvoice->deadline_paused_at->diffInSeconds($now)
                    : 0;

                $lockedInvoice->payment_deadline_at = $lockedInvoice->payment_deadline_at
                    ->copy()
                    ->addSeconds($pausedSeconds);
            }

            $lockedInvoice->status = InvoiceStatus::Pending;
            $lockedInvoice->deadline_paused_at = null;
            $lockedInvoice->save();
        });
    }

    public function verifiedAmountSum(Invoice $invoice): float
    {
        $sum = ManualTransferProof::query()
            ->where('invoice_id', $invoice->id)
            ->whereIn('status', ['approved', 'underpaid'])
            ->sum('verified_amount');

        return round((float) $sum, 2);
    }

    public function remainingAmount(Invoice $invoice): float
    {
        return max(0.0, round((float) $invoice->amount - $this->verifiedAmountSum($invoice), 2));
    }

    public function hasUnderpaidManualHistory(Invoice $invoice): bool
    {
        return ManualTransferProof::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', 'underpaid')
            ->exists();
    }

    public function hasPendingManualProof(Invoice $invoice): bool
    {
        return ManualTransferProof::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', 'pending')
            ->exists();
    }

    private function getNumericSetting(string $key, float $default): float
    {
        $raw = Setting::query()->where('key', $key)->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return $default;
        }

        return (float) $raw;
    }
}
