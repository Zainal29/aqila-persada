<?php

namespace App\Filament\Resources\BranchClasses\Schemas;

use App\Models\BranchClass;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchClassInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Kelas Reguler')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul Kelas'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending' => 'Menunggu',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                'closed' => 'Ditutup',
                                default => ucfirst($state),
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'approved' => 'success',
                                'rejected' => 'danger',
                                'closed' => 'gray',
                                default => 'warning',
                            }),
                        TextEntry::make('branch.name')
                            ->label('Cabang'),
                        TextEntry::make('branch_capacity')
                            ->label('Kapasitas Maksimal Cabang')
                            ->state(fn (BranchClass $record): string => $record->branch !== null
                                ? $record->branch->capacity.' siswa'
                                : '-'),
                        TextEntry::make('package.name')
                            ->label('Paket'),
                        TextEntry::make('package.grade_level')
                            ->label('Jenjang'),
                        TextEntry::make('day_schedule')
                            ->label('Jadwal'),
                        TextEntry::make('seat_summary')
                            ->label('Kursi Terisi / Kapasitas')
                            ->state(fn (BranchClass $record): string => $record->seats_taken.' / '.$record->seat_capacity.' kursi'),
                        TextEntry::make('available_seats')
                            ->label('Sisa Kursi')
                            ->state(fn (BranchClass $record): string => max(0, $record->seat_capacity - $record->seats_taken).' kursi'),
                    ]),
                Section::make('Riwayat Verifikasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('approver_name')
                            ->label('Diperiksa Oleh')
                            ->state(function (BranchClass $record): string {
                                if ($record->approved_by === null) {
                                    return '-';
                                }

                                $approver = User::query()->find($record->approved_by);

                                return $approver instanceof User ? $approver->name : '#'.$record->approved_by;
                            }),
                        TextEntry::make('approved_at')
                            ->label('Waktu Persetujuan')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan / Penutupan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
