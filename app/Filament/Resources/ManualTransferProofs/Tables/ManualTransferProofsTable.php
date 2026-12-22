<?php

namespace App\Filament\Resources\ManualTransferProofs\Tables;

use App\Filament\Resources\ManualTransferProofs\Actions\VerificationActions;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Services\PaymentSettlementService;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ManualTransferProofsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice.invoice_number')
                    ->label('No. Tagihan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice.student.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('invoice.amount')
                    ->label('Total Tagihan')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('remaining_amount')
                    ->label('Sisa Tagihan')
                    ->state(function (ManualTransferProof $record): string {
                        $invoice = $record->invoice;

                        if (! $invoice instanceof Invoice) {
                            return '-';
                        }

                        $remaining = app(PaymentSettlementService::class)->remainingAmount($invoice);

                        return 'Rp '.number_format($remaining, 0, ',', '.');
                    }),
                TextColumn::make('claimed_amount')
                    ->label('Nominal Klaim')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('verified_amount')
                    ->label('Terverifikasi')
                    ->money('IDR', locale: 'id')
                    ->placeholder('-'),
                TextColumn::make('proof_file')
                    ->label('Bukti')
                    ->state('Lihat')
                    ->url(fn (ManualTransferProof $record): string => route('payment.proof.show', $record), true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Diunggah')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui Lunas',
                        'underpaid' => 'Kurang Bayar',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                ...VerificationActions::all(),
            ]);
    }
}
