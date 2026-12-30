<?php

namespace App\Filament\Resources\ManualTransferProofs\Actions;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Services\NotificationTemplateService;
use App\Services\PaymentSettlementService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::approve(),
            self::markUnderpaid(),
            self::reject(),
        ];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui Lunas')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (ManualTransferProof $record): bool => $record->status === 'pending')
            ->schema([
                TextInput::make('verified_amount')
                    ->label('Nominal Terverifikasi (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->default(fn (ManualTransferProof $record): string => number_format((float) $record->claimed_amount, 2, '.', '')),
                Textarea::make('admin_note')
                    ->label('Catatan Admin (Opsional)')
                    ->rows(2),
            ])
            ->action(function (ManualTransferProof $record, array $data): void {
                $settlement = app(PaymentSettlementService::class);
                $verifiedAmount = round((float) $data['verified_amount'], 2);
                $adminNote = filled($data['admin_note'] ?? null) ? trim((string) $data['admin_note']) : null;
                $actorId = Filament::auth()->id();

                try {
                    /** @var Invoice $settledInvoice */
                    $settledInvoice = DB::transaction(function () use ($record, $verifiedAmount, $adminNote, $actorId, $settlement): Invoice {
                        // Urutan lock kanonik: Order -> Invoice -> Payment -> ManualTransferProof.
                        $orderId = Invoice::query()->whereKey($record->invoice_id)->value('order_id');
                        if ($orderId !== null) {
                            Order::query()->lockForUpdate()->find($orderId);
                        }

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($record->invoice_id);

                        /** @var Payment $lockedPayment */
                        $lockedPayment = Payment::query()
                            ->lockForUpdate()
                            ->findOrFail($record->payment_id);

                        /** @var ManualTransferProof $lockedProof */
                        $lockedProof = ManualTransferProof::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        if ($lockedProof->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Bukti transfer ini sudah diproses atau ditutup otomatis.',
                            ]);
                        }

                        if ($lockedPayment->invoice_id !== $lockedInvoice->id || $lockedProof->invoice_id !== $lockedInvoice->id) {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Data pembayaran tidak cocok dengan tagihan bukti transfer.',
                            ]);
                        }

                        if (! in_array($lockedInvoice->status, [InvoiceStatus::Pending, InvoiceStatus::WaitingVerification], true)) {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Tagihan tidak dalam status yang dapat dilunasi.',
                            ]);
                        }

                        $existingVerifiedSen = (int) round($settlement->verifiedAmountSum($lockedInvoice) * 100);
                        $verifiedAmountSen = (int) round($verifiedAmount * 100);
                        $invoiceAmountSen = (int) round(((float) $lockedInvoice->amount) * 100);
                        $totalVerifiedSen = $existingVerifiedSen + $verifiedAmountSen;

                        if ($totalVerifiedSen < $invoiceAmountSen) {
                            $remaining = number_format(($invoiceAmountSen - $existingVerifiedSen) / 100, 0, ',', '.');
                            throw ValidationException::withMessages([
                                'verified_amount' => "Total terverifikasi belum mencukupi tagihan (sisa yang harus dibayar: Rp {$remaining}). Gunakan aksi Tandai Kurang Bayar.",
                            ]);
                        }

                        $lockedProof->status = 'approved';
                        $lockedProof->verified_amount = number_format($verifiedAmountSen / 100, 2, '.', '');
                        $lockedProof->admin_note = $adminNote;
                        $lockedProof->verified_by = is_int($actorId) ? $actorId : null;
                        $lockedProof->verified_at = now();
                        $lockedProof->save();

                        $settledInvoice = $settlement->settleWithinTransaction($lockedInvoice, $lockedPayment);

                        if (! $settledInvoice instanceof Invoice) {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Tagihan tidak dapat ditandai lunas. Periksa kembali status tagihan terbaru.',
                            ]);
                        }

                        return $settledInvoice;
                    }, 3);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal Menyetujui Bukti')
                        ->body(collect($exception->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

                $settlement->sendPaidNotification($settledInvoice);

                Notification::make()
                    ->title('Bukti disetujui dan tagihan ditandai lunas')
                    ->success()
                    ->send();
            });
    }

    public static function markUnderpaid(): Action
    {
        return Action::make('underpaid')
            ->label('Tandai Kurang Bayar')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->color('warning')
            ->visible(fn (ManualTransferProof $record): bool => $record->status === 'pending')
            ->schema([
                TextInput::make('verified_amount')
                    ->label('Nominal Diterima (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(0.01),
                Textarea::make('admin_note')
                    ->label('Catatan Admin (Wajib)')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (ManualTransferProof $record, array $data): void {
                $settlement = app(PaymentSettlementService::class);
                $verifiedAmount = round((float) $data['verified_amount'], 2);
                $adminNote = trim((string) $data['admin_note']);
                $actorId = Filament::auth()->id();
                try {
                    /** @var array{proof: ManualTransferProof, deadline_resumed: bool} $result */
                    $result = DB::transaction(function () use ($record, $verifiedAmount, $adminNote, $actorId, $settlement): array {
                        // Urutan lock kanonik: Order -> Invoice -> Payment -> ManualTransferProof.
                        $orderId = Invoice::query()->whereKey($record->invoice_id)->value('order_id');
                        if ($orderId !== null) {
                            Order::query()->lockForUpdate()->find($orderId);
                        }

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($record->invoice_id);

                        /** @var Payment $lockedPayment */
                        $lockedPayment = Payment::query()
                            ->lockForUpdate()
                            ->findOrFail($record->payment_id);

                        /** @var ManualTransferProof $lockedProof */
                        $lockedProof = ManualTransferProof::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        if ($lockedProof->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Bukti transfer ini sudah diproses atau ditutup otomatis.',
                            ]);
                        }

                        if ($lockedPayment->invoice_id !== $lockedInvoice->id || $lockedProof->invoice_id !== $lockedInvoice->id) {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Data pembayaran tidak cocok dengan tagihan bukti transfer.',
                            ]);
                        }

                        $remainingSen = (int) round($settlement->remainingAmount($lockedInvoice) * 100);
                        $verifiedAmountSen = (int) round($verifiedAmount * 100);

                        if ($verifiedAmountSen >= $remainingSen) {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Nominal yang diterima sudah mencukupi sisa tagihan. Gunakan aksi Setujui Lunas.',
                            ]);
                        }

                        $lockedProof->status = 'underpaid';
                        $lockedProof->verified_amount = number_format($verifiedAmountSen / 100, 2, '.', '');
                        $lockedProof->admin_note = $adminNote;
                        $lockedProof->verified_by = is_int($actorId) ? $actorId : null;
                        $lockedProof->verified_at = now();
                        $lockedProof->save();

                        $lockedPayment->status = 'failed';
                        $lockedPayment->save();

                        $deadlineResumed = false;

                        if (! $settlement->hasPendingManualProof($lockedInvoice)) {
                            $settlement->resumeDeadlineAfterRejection($lockedInvoice);
                            $deadlineResumed = true;
                        }

                        return [
                            'proof' => $lockedProof,
                            'deadline_resumed' => $deadlineResumed,
                        ];
                    }, 3);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal Menandai Kurang Bayar')
                        ->body(collect($exception->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

                app(NotificationTemplateService::class)->sendManualProofEmail(
                    NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL,
                    $result['proof'],
                );

                $title = $result['deadline_resumed']
                    ? 'Bukti ditandai kurang bayar dan batas bayar aktif kembali'
                    : 'Bukti ditandai kurang bayar; masih ada bukti lain yang menunggu verifikasi';

                Notification::make()
                    ->title($title)
                    ->warning()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak Bukti')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (ManualTransferProof $record): bool => $record->status === 'pending')
            ->schema([
                Textarea::make('admin_note')
                    ->label('Alasan Penolakan (Wajib)')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (ManualTransferProof $record, array $data): void {
                $settlement = app(PaymentSettlementService::class);
                $adminNote = trim((string) $data['admin_note']);
                $actorId = Filament::auth()->id();
                try {
                    /** @var array{proof: ManualTransferProof, deadline_resumed: bool} $result */
                    $result = DB::transaction(function () use ($record, $adminNote, $actorId, $settlement): array {
                        // Urutan lock kanonik: Order -> Invoice -> Payment -> ManualTransferProof.
                        $orderId = Invoice::query()->whereKey($record->invoice_id)->value('order_id');
                        if ($orderId !== null) {
                            Order::query()->lockForUpdate()->find($orderId);
                        }

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($record->invoice_id);

                        /** @var Payment $lockedPayment */
                        $lockedPayment = Payment::query()
                            ->lockForUpdate()
                            ->findOrFail($record->payment_id);

                        /** @var ManualTransferProof $lockedProof */
                        $lockedProof = ManualTransferProof::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        if ($lockedProof->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'admin_note' => 'Bukti transfer ini sudah diproses atau ditutup otomatis.',
                            ]);
                        }

                        if ($lockedPayment->invoice_id !== $lockedInvoice->id || $lockedProof->invoice_id !== $lockedInvoice->id) {
                            throw ValidationException::withMessages([
                                'admin_note' => 'Data pembayaran tidak cocok dengan tagihan bukti transfer.',
                            ]);
                        }

                        $lockedProof->status = 'rejected';
                        $lockedProof->verified_amount = null;
                        $lockedProof->admin_note = $adminNote;
                        $lockedProof->verified_by = is_int($actorId) ? $actorId : null;
                        $lockedProof->verified_at = now();
                        $lockedProof->save();

                        $lockedPayment->status = 'failed';
                        $lockedPayment->save();

                        $deadlineResumed = false;

                        if (! $settlement->hasPendingManualProof($lockedInvoice)) {
                            $settlement->resumeDeadlineAfterRejection($lockedInvoice);
                            $deadlineResumed = true;
                        }

                        return [
                            'proof' => $lockedProof,
                            'deadline_resumed' => $deadlineResumed,
                        ];
                    }, 3);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal Menolak Bukti')
                        ->body(collect($exception->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

                app(NotificationTemplateService::class)->sendManualProofEmail(
                    NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
                    $result['proof'],
                );

                $title = $result['deadline_resumed']
                    ? 'Bukti ditolak dan batas bayar aktif kembali'
                    : 'Bukti ditolak; masih ada bukti lain yang menunggu verifikasi';

                Notification::make()
                    ->title($title)
                    ->danger()
                    ->send();
            });
    }
}
