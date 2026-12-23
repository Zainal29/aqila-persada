<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use BackedEnum;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Pesanan')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('order_code')
                            ->label('Kode Pesanan')
                            ->copyable(),
                        TextEntry::make('status')
                            ->label('Status Pesanan')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'awaiting_payment' => 'Menunggu Pembayaran',
                                'active' => 'Aktif',
                                'completed' => 'Selesai',
                                'cancelled' => 'Dibatalkan',
                                'expired' => 'Kedaluwarsa',
                                default => $state,
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'active', 'completed' => 'success',
                                'cancelled', 'expired' => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('student.name')
                            ->label('Siswa'),
                        TextEntry::make('package.name')
                            ->label('Paket Belajar'),
                        TextEntry::make('class_type')
                            ->label('Jenis Kelas')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => $state === 'privat' ? 'Privat' : 'Reguler'),
                        TextEntry::make('grade_level')
                            ->label('Jenjang'),
                        TextEntry::make('branch.name')
                            ->label('Cabang')
                            ->placeholder('-'),
                        TextEntry::make('branchClass.title')
                            ->label('Kelas Cabang')
                            ->placeholder('-'),
                        TextEntry::make('mentor.user.name')
                            ->label('Mentor')
                            ->placeholder('-'),
                        TextEntry::make('affiliate.referral_code')
                            ->label('Kode Afiliator')
                            ->placeholder('-'),
                        TextEntry::make('sessions_summary')
                            ->label('Sisa / Total Sesi')
                            ->state(fn (Order $record): string => $record->getAttribute('remaining_sessions').' / '.$record->getAttribute('total_sessions').' sesi'),
                        IconEntry::make('is_legacy_data')
                            ->label('Data Lama')
                            ->boolean()
                            ->trueIcon(Heroicon::OutlinedArchiveBox)
                            ->falseIcon(Heroicon::OutlinedCheck),
                    ]),
                Section::make('Alamat & Jarak Kelas Privat')
                    ->columns(2)
                    ->visible(fn (Order $record): bool => $record->class_type === 'privat')
                    ->schema([
                        TextEntry::make('student_address')
                            ->label('Alamat Siswa')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('distance_km')
                            ->label('Jarak Terukur')
                            ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? number_format((float) $state, 2, ',', '.').' km' : '-')
                            ->placeholder('-'),
                        TextEntry::make('billable_km')
                            ->label('Jarak Ditagih')
                            ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? $state.' km' : '-')
                            ->placeholder('-'),
                    ]),
                Section::make('Rincian Biaya & Tagihan Terakhir')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('base_price')
                            ->label('Harga Dasar')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),
                        TextEntry::make('distance_fee')
                            ->label('Biaya Jarak')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),
                        TextEntry::make('discount_amount')
                            ->label('Diskon')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),
                        TextEntry::make('tax_amount')
                            ->label('Pajak')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state)),
                        TextEntry::make('total_amount')
                            ->label('Total Tagihan')
                            ->formatStateUsing(fn (mixed $state): string => self::formatRupiah($state))
                            ->weight('bold'),
                        TextEntry::make('latestInvoice.status')
                            ->label('Status Tagihan Terakhir')
                            ->badge()
                            ->formatStateUsing(fn (mixed $state): string => self::formatInvoiceStatus($state))
                            ->color(fn (mixed $state): string => match (self::rawEnumOrString($state)) {
                                'paid' => 'success',
                                'expired', 'cancelled' => 'danger',
                                '' => 'gray',
                                default => 'warning',
                            })
                            ->placeholder('-'),
                    ]),
            ]);
    }

    private static function formatRupiah(mixed $state): string
    {
        $amount = is_numeric($state) ? (float) $state : 0.0;

        return 'Rp '.number_format($amount, 2, ',', '.');
    }

    private static function rawEnumOrString(mixed $state): string
    {
        if ($state instanceof BackedEnum) {
            return (string) $state->value;
        }

        return is_string($state) ? $state : '';
    }

    private static function formatInvoiceStatus(mixed $state): string
    {
        $raw = self::rawEnumOrString($state);

        return match ($raw) {
            'paid' => 'Lunas',
            'unpaid', 'pending' => 'Menunggu Bayar',
            'waiting_verification', 'under_review' => 'Menunggu Verifikasi',
            'expired' => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            '' => '-',
            default => $raw,
        };
    }
}
