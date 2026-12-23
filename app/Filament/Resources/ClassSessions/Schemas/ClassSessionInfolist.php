<?php

namespace App\Filament\Resources\ClassSessions\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ClassSessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Sesi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('order.order_code')
                            ->label('Kode Pesanan')
                            ->copyable(),
                        TextEntry::make('session_number')
                            ->label('Nomor Sesi')
                            ->formatStateUsing(fn (mixed $state): string => 'Sesi #'.$state),
                        TextEntry::make('scheduled_at')
                            ->label('Jadwal')
                            ->dateTime('d M Y, H:i'),
                        TextEntry::make('mentor.user.name')
                            ->label('Mentor')
                            ->placeholder('-'),
                        TextEntry::make('mentor_response')
                            ->label('Respons Mentor')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'accepted' => 'Diterima',
                                'rejected' => 'Ditolak',
                                'timeout' => 'Lewat Batas',
                                default => 'Menunggu',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'accepted' => 'success',
                                'rejected', 'timeout' => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('status')
                            ->label('Status Sesi')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'departing' => 'Berangkat',
                                'arrived' => 'Tiba',
                                'ongoing' => 'Berlangsung',
                                'completed' => 'Selesai',
                                'rescheduled' => 'Dijadwal Ulang',
                                'cancelled' => 'Dibatalkan',
                                default => 'Terjadwal',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'completed' => 'success',
                                'ongoing', 'departing', 'arrived' => 'info',
                                'cancelled' => 'danger',
                                default => 'warning',
                            }),
                        IconEntry::make('student_present')
                            ->label('Kehadiran Siswa')
                            ->boolean()
                            ->placeholder('-'),
                        IconEntry::make('early_finish_approved_by_parent')
                            ->label('Izin Selesai Awal Orang Tua')
                            ->boolean(),
                    ]),
                Section::make('Pelaksanaan & Durasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('departed_at')
                            ->label('Waktu Berangkat')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('arrived_at')
                            ->label('Waktu Tiba')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('started_at')
                            ->label('Mulai Kelas')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('ended_at')
                            ->label('Selesai Kelas')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('actual_minutes')
                            ->label('Durasi Aktual')
                            ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? $state.' menit' : '-')
                            ->placeholder('-'),
                        IconEntry::make('duration_flagged')
                            ->label('Ditandai Durasi')
                            ->boolean()
                            ->trueIcon(Heroicon::OutlinedExclamationTriangle)
                            ->trueColor('danger')
                            ->falseIcon(Heroicon::OutlinedCheck)
                            ->falseColor('success'),
                        TextEntry::make('attendance_note')
                            ->label('Catatan Kehadiran')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
