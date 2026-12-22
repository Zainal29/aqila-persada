<?php

namespace App\Filament\Resources\MentorPayouts\Schemas;

use App\Models\ClassSession;
use App\Models\MentorPayout;
use App\Models\Order;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class MentorPayoutInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pencairan Mentor')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('mentor.user.name')
                            ->label('Nama Mentor'),
                        TextEntry::make('payout_type')
                            ->label('Jenis Pencairan')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'branch_commission' => 'Komisi Cabang',
                                default => 'Honor Mengajar',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'branch_commission' => 'info',
                                default => 'primary',
                            }),
                        TextEntry::make('amount')
                            ->label('Nominal')
                            ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 0, ',', '.')),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'paid' => 'Dibayar',
                                'held' => 'Ditahan',
                                default => 'Menunggu',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'paid' => 'success',
                                'held' => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('session_reference')
                            ->label('Referensi Sesi')
                            ->state(function (MentorPayout $record): string {
                                $session = $record->classSession;
                                if (! $session instanceof ClassSession) {
                                    return '-';
                                }

                                $session->loadMissing('order');
                                $orderCode = $session->order instanceof Order ? $session->order->order_code : '-';

                                return $orderCode.' — Sesi #'.$session->session_number;
                            }),
                        TextEntry::make('branch.name')
                            ->label('Referensi Cabang')
                            ->placeholder('-'),
                        TextEntry::make('hold_reason')
                            ->label('Alasan Penahanan')
                            ->placeholder('-')
                            ->columnSpanFull(),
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
                            ->url(fn (MentorPayout $record): string => route('payouts.mentor.proof.show', $record), true)
                            ->visible(fn (MentorPayout $record): bool => filled($record->transfer_proof_path)),
                    ]),
            ]);
    }
}
