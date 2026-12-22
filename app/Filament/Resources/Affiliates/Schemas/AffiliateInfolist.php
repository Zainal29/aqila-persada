<?php

namespace App\Filament\Resources\Affiliates\Schemas;

use App\Models\Affiliate;
use App\Models\User;
use App\Services\StudentOperationsService;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AffiliateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Afiliator')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Nama Pengguna'),
                        TextEntry::make('user.email')
                            ->label('Email'),
                        TextEntry::make('user.phone_wa')
                            ->label('Nomor WhatsApp')
                            ->placeholder('-'),
                        TextEntry::make('referral_code')
                            ->label('Kode Referral')
                            ->copyable(),
                        TextEntry::make('status')
                            ->label('Status')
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
                        TextEntry::make('referral_link')
                            ->label('Tautan Referral')
                            ->state(fn (Affiliate $record): string => route('booking.create', ['ref' => $record->referral_code]))
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (Affiliate $record): string => route('booking.create', ['ref' => $record->referral_code]), true)
                            ->visible(fn (Affiliate $record): bool => $record->status === 'approved'),
                    ]),
                Section::make('Rekening & Pemeriksaan Duplikasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('bank_name')
                            ->label('Nama Bank'),
                        TextEntry::make('bank_account_number')
                            ->label('Nomor Rekening'),
                        TextEntry::make('bank_account_name')
                            ->label('Nama Pemilik Rekening'),
                        IconEntry::make('duplicate_account_flag')
                            ->label('Indikasi Rekening Mirip')
                            ->boolean()
                            ->trueIcon(Heroicon::OutlinedExclamationTriangle)
                            ->trueColor('danger')
                            ->falseIcon(Heroicon::OutlinedCheck)
                            ->falseColor('gray'),
                        TextEntry::make('duplicate_matches')
                            ->label('Kecocokan Rekening Lain')
                            ->state(function (Affiliate $record): string {
                                if (! $record->duplicate_account_flag) {
                                    return '-';
                                }

                                $digits = StudentOperationsService::normalizeAccountDigits($record->bank_account_number);

                                if ($digits === '') {
                                    return '-';
                                }

                                $matches = Affiliate::query()
                                    ->with('user')
                                    ->where('id', '!=', $record->id)
                                    ->get()
                                    ->filter(fn (Affiliate $other): bool => StudentOperationsService::normalizeAccountDigits($other->bank_account_number) === $digits)
                                    ->map(function (Affiliate $other): string {
                                        $name = $other->user instanceof User ? $other->user->name : 'User #'.$other->user_id;

                                        return $name.' ('.$other->referral_code.')';
                                    })
                                    ->values()
                                    ->all();

                                return $matches !== [] ? implode(', ', $matches) : 'Ditandai mirip, namun tidak ada kecocokan aktif saat ini.';
                            })
                            ->columnSpanFull(),
                    ]),
                Section::make('Ringkasan Referral & Verifikasi')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('total_orders')
                            ->label('Jumlah Pesanan Referral')
                            ->state(fn (Affiliate $record): string => (string) $record->orders()->count()),
                        TextEntry::make('eligible_commission')
                            ->label('Komisi Siap Cair')
                            ->state(fn (Affiliate $record): string => 'Rp '.number_format((float) $record->commissions()->where('status', 'eligible')->sum('commission_amount'), 0, ',', '.')),
                        TextEntry::make('paid_commission')
                            ->label('Komisi Sudah Dibayar')
                            ->state(fn (Affiliate $record): string => 'Rp '.number_format((float) $record->commissions()->where('status', 'paid')->sum('commission_amount'), 0, ',', '.')),
                        TextEntry::make('verifier_name')
                            ->label('Diperiksa Oleh')
                            ->state(function (Affiliate $record): string {
                                if ($record->verified_by === null) {
                                    return '-';
                                }

                                $verifier = User::query()->find($record->verified_by);

                                return $verifier instanceof User ? $verifier->name : '#'.$record->verified_by;
                            }),
                        TextEntry::make('verified_at')
                            ->label('Waktu Verifikasi')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan / Pemblokiran')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
