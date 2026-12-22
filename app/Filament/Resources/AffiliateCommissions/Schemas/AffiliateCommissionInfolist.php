<?php

namespace App\Filament\Resources\AffiliateCommissions\Schemas;

use App\Models\AffiliateCommission;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AffiliateCommissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Komisi & Pesanan')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('order.order_code')
                            ->label('Kode Pesanan')
                            ->copyable(),
                        TextEntry::make('affiliate.referral_code')
                            ->label('Kode Referral')
                            ->copyable(),
                        TextEntry::make('affiliate.user.name')
                            ->label('Nama Afiliator'),
                        TextEntry::make('status')
                            ->label('Status Komisi')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending' => 'Menunggu',
                                'eligible' => 'Siap Cair',
                                'paid' => 'Dibayar',
                                'cancelled' => 'Dibatalkan',
                                default => ucfirst($state),
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'paid' => 'success',
                                'eligible' => 'info',
                                'cancelled' => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('base_net_profit')
                            ->label('Dasar Hitung (Laba Bersih)')
                            ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 0, ',', '.')),
                        TextEntry::make('commission_amount')
                            ->label('Nominal Komisi')
                            ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 0, ',', '.')),
                    ]),
                Section::make('Rekening Tujuan Afiliator')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('affiliate.bank_name')
                            ->label('Nama Bank'),
                        TextEntry::make('affiliate.bank_account_number')
                            ->label('Nomor Rekening')
                            ->copyable(),
                        TextEntry::make('affiliate.bank_account_name')
                            ->label('Nama Pemilik Rekening'),
                        TextEntry::make('affiliate.status')
                            ->label('Status Afiliator')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending' => 'Menunggu',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                'blocked' => 'Diblokir',
                                default => ucfirst($state),
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'approved' => 'success',
                                'rejected' => 'danger',
                                'blocked' => 'gray',
                                default => 'warning',
                            }),
                    ]),
                Section::make('Pemrosesan & Bukti Transfer')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('processor.name')
                            ->label('Diproses Oleh')
                            ->placeholder('-'),
                        TextEntry::make('paid_at')
                            ->label('Waktu Pembayaran')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('transfer_proof_link')
                            ->label('Bukti Transfer Privat')
                            ->state('Buka Bukti Transfer')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (AffiliateCommission $record): string => route('payouts.affiliate.proof.show', $record), true)
                            ->visible(fn (AffiliateCommission $record): bool => filled($record->transfer_proof_path)),
                    ]),
            ]);
    }
}
