<?php

namespace App\Filament\Resources\Complaints\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ComplaintInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Keluhan')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('order.order_code')
                            ->label('Kode Pesanan')
                            ->copyable(),
                        TextEntry::make('user.name')
                            ->label('Pelapor'),
                        TextEntry::make('subject')
                            ->label('Judul Keluhan')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->columnSpanFull(),
                        TextEntry::make('classSession.session_number')
                            ->label('Nomor Sesi')
                            ->formatStateUsing(fn (mixed $state): string => $state !== null ? 'Sesi #'.$state : '-')
                            ->placeholder('-'),
                        TextEntry::make('classSession.status')
                            ->label('Status Sesi')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('classSession.scheduled_at')
                            ->label('Jadwal Sesi Saat Ini')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Dilaporkan Pada')
                            ->dateTime('d M Y, H:i'),
                    ]),
                Section::make('Tindak Lanjut Admin Pusat')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Status Keluhan')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'reviewing' => 'Ditinjau',
                                'resolved' => 'Selesai',
                                default => 'Baru',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'reviewing' => 'info',
                                'resolved' => 'success',
                                default => 'warning',
                            }),
                        TextEntry::make('resolution_action')
                            ->label('Tindakan Penyelesaian')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'reschedule' => 'Jadwal Ulang Sesi',
                                'manual_admin_support' => 'Bantuan Manual Admin',
                                'dismissed' => 'Ditolak / Tanpa Tindakan',
                                default => '-',
                            })
                            ->placeholder('-'),
                        TextEntry::make('handler.name')
                            ->label('Ditangani Oleh')
                            ->placeholder('-'),
                        TextEntry::make('resolved_at')
                            ->label('Waktu Selesai')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('admin_note')
                            ->label('Catatan Admin Pusat')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
