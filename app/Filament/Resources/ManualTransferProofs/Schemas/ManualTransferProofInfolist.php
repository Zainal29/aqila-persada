<?php

namespace App\Filament\Resources\ManualTransferProofs\Schemas;

use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Services\PaymentSettlementService;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManualTransferProofInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Tagihan')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('invoice.invoice_number')
                            ->label('Nomor Tagihan'),
                        TextEntry::make('invoice.order.order_code')
                            ->label('Kode Pesanan'),
                        TextEntry::make('invoice.amount')
                            ->label('Total Tagihan')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('remaining_amount')
                            ->label('Sisa yang Harus Dibayar')
                            ->state(function (ManualTransferProof $record): string {
                                $invoice = $record->invoice;

                                if (! $invoice instanceof Invoice) {
                                    return '-';
                                }

                                $remaining = app(PaymentSettlementService::class)->remainingAmount($invoice);

                                return 'Rp '.number_format($remaining, 0, ',', '.');
                            }),
                    ]),
                Section::make('Detail Bukti Transfer')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Status Bukti')
                            ->badge(),
                        TextEntry::make('proof_link')
                            ->label('File Bukti')
                            ->state('Buka File Bukti Transfer')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (ManualTransferProof $record): string => route('payment.proof.show', $record), true),
                        TextEntry::make('claimed_amount')
                            ->label('Nominal Klaim')
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('verified_amount')
                            ->label('Nominal Terverifikasi')
                            ->money('IDR', locale: 'id')
                            ->placeholder('Belum diverifikasi'),
                        TextEntry::make('admin_note')
                            ->label('Catatan Admin')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('verifier.name')
                            ->label('Diverifikasi Oleh')
                            ->placeholder('-'),
                        TextEntry::make('verified_at')
                            ->label('Waktu Verifikasi')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
