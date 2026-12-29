<?php

namespace App\Filament\Resources\BranchClasses\Schemas;

use App\Models\BranchClass;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Kelas Reguler')
                    ->description('Kelas baru otomatis berstatus menunggu persetujuan. Perubahan status tetap lewat aksi Setujui, Tolak, atau Tutup Kelas.')
                    ->columns(2)
                    ->schema([
                        Select::make('branch_id')
                            ->label('Cabang')
                            ->relationship('branch', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('package_id')
                            ->label('Paket')
                            ->relationship('package', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul Kelas')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('day_schedule')
                            ->label('Jadwal Hari & Jam')
                            ->placeholder('Contoh: Senin & Rabu, 16:00 - 17:30')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('seat_capacity')
                            ->label('Kapasitas Kursi')
                            ->numeric()
                            ->integer()
                            ->minValue(fn (?BranchClass $record): int => $record !== null ? max(1, $record->seats_taken) : 1)
                            ->helperText('Minimal 1 kursi dan tidak boleh kurang dari jumlah kursi terisi. Kapasitas maksimal cabang tetap dicek saat persetujuan.')
                            ->required(),
                    ]),
            ]);
    }
}
