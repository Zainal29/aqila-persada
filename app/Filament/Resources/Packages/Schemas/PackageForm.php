<?php

namespace App\Filament\Resources\Packages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Paket')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Paket')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('class_type')
                            ->label('Jenis Kelas')
                            ->options([
                                'reguler' => 'Reguler',
                                'privat' => 'Privat',
                            ])
                            ->required(),
                        Select::make('grade_level')
                            ->label('Jenjang')
                            ->options([
                                'TK' => 'TK',
                                'SD' => 'SD',
                                'SMP' => 'SMP',
                                'SMA' => 'SMA',
                            ])
                            ->required(),
                        TextInput::make('session_count')
                            ->label('Jumlah Sesi')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('duration_minutes')
                            ->label('Durasi per Sesi (menit)')
                            ->numeric()
                            ->integer()
                            ->default(90)
                            ->minValue(15)
                            ->required(),
                        TextInput::make('quota_per_class')
                            ->label('Kuota per Kelas')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->nullable(),
                        TextInput::make('price')
                            ->label('Harga Paket (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Paket Aktif')
                            ->default(true),
                    ]),
            ]);
    }
}
