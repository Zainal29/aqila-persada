<?php

namespace App\Filament\Resources\ManualTransferProofs\Actions;

use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Payment;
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
                    DB::transaction(function () use ($record, $verifiedAmount, $adminNote, $actorId, $settlement): void {
                        /** @var ManualTransferProof $lockedProof */
                        $lockedProof = ManualTransferProof::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        if ($lockedProof->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Bukti transfer ini sudah diproses oleh admin lain.',
                            ]);
                        }

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($lockedProof->invoice_id);

                        /** @var Payment $lockedPayment */
                        $lockedPayment = Payment::query()
                            ->lockForUpdate()
                            ->findOrFail($lockedProof->payment_id);

                        $existingVerified = $settlement->verifiedAmountSum($lockedInvoice);
                        $totalVerified = round($existingVerified + $verifiedAmount, 2);

                        if ($totalVerified < round((float) $lockedInvoice->amount, 2)) {
                            $remaining = number_format((float) $lockedInvoice->amount - $existingVerified, 0, ',', '.');
                            throw ValidationException::withMessages([
                                'verified_amount' => "Total terverifikasi belum mencukupi tagihan (sisa yang harus dibayar: Rp {$remaining}). Gunakan aksi Tandai Kurang Bayar.",
                            ]);
                        }

                        $lockedProof->status = 'approved';
                        $lockedProof->verified_amount = number_format($verifiedAmount, 2, '.', '');
                        $lockedProof->admin_note = $adminNote;
                        $lockedProof->verified_by = is_int($actorId) ? $actorId : null;
                        $lockedProof->verified_at = now();
                        $lockedProof->save();

                        $settlement->markPaid($lockedInvoice, $lockedPayment);
                    });
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal Menyetujui Bukti')
                        ->body(collect($exception->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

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
                    DB::transaction(function () use ($record, $verifiedAmount, $adminNote, $actorId, $settlement): void {
                        /** @var ManualTransferProof $lockedProof */
                        $lockedProof = ManualTransferProof::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        if ($lockedProof->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Bukti transfer ini sudah diproses oleh admin lain.',
                            ]);
                        }

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($lockedProof->invoice_id);

                        /** @var Payment $lockedPayment */
                        $lockedPayment = Payment::query()
                            ->lockForUpdate()
                            ->findOrFail($lockedProof->payment_id);

                        $remaining = $settlement->remainingAmount($lockedInvoice);

                        if ($verifiedAmount >= $remaining) {
                            throw ValidationException::withMessages([
                                'verified_amount' => 'Nominal yang diterima sudah mencukupi sisa tagihan. Gunakan aksi Setujui Lunas.',
                            ]);
                        }

                        $lockedProof->status = 'underpaid';
                        $lockedProof->verified_amount = number_format($verifiedAmount, 2, '.', '');
                        $lockedProof->admin_note = $adminNote;
                        $lockedProof->verified_by = is_int($actorId) ? $actorId : null;
                        $lockedProof->verified_at = now();
                        $lockedProof->save();

                        $lockedPayment->status = 'failed';
                        $lockedPayment->save();

                        $settlement->resumeDeadlineAfterRejection($lockedInvoice);
                    });
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal Menandai Kurang Bayar')
                        ->body(collect($exception->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Bukti ditandai kurang bayar dan batas bayar aktif kembali')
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
                    DB::transaction(function () use ($record, $adminNote, $actorId, $settlement): void {
                        /** @var ManualTransferProof $lockedProof */
                        $lockedProof = ManualTransferProof::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        if ($lockedProof->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'admin_note' => 'Bukti transfer ini sudah diproses oleh admin lain.',
                            ]);
                        }

                        /** @var Invoice $lockedInvoice */
                        $lockedInvoice = Invoice::query()
                            ->lockForUpdate()
                            ->findOrFail($lockedProof->invoice_id);

                        /** @var Payment $lockedPayment */
                        $lockedPayment = Payment::query()
                            ->lockForUpdate()
                            ->findOrFail($lockedProof->payment_id);

                        $lockedProof->status = 'rejected';
                        $lockedProof->verified_amount = null;
                        $lockedProof->admin_note = $adminNote;
                        $lockedProof->verified_by = is_int($actorId) ? $actorId : null;
                        $lockedProof->verified_at = now();
                        $lockedProof->save();

                        $lockedPayment->status = 'failed';
                        $lockedPayment->save();

                        $settlement->resumeDeadlineAfterRejection($lockedInvoice);
                    });
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal Menolak Bukti')
                        ->body(collect($exception->errors())->flatten()->implode(' '))
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Bukti ditolak dan batas bayar aktif kembali')
                    ->danger()
                    ->send();
            });
    }
}
