<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Models\Package;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Materi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Materi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        ToggleButtons::make('grade_level')
                            ->label('Jenjang')
                            ->options([
                                'TK' => 'TK',
                                'SD' => 'SD',
                                'SMP' => 'SMP',
                                'SMA' => 'SMA',
                            ])
                            ->inline()
                            ->required(),
                        Select::make('package_id')
                            ->label('Paket Terkait')
                            ->options(fn (): array => Package::query()
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->placeholder('Semua paket sesuai jenjang')
                            ->nullable(),
                        Toggle::make('is_published')
                            ->label('Terbitkan untuk siswa yang sudah lunas')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
                Section::make('Berkas & Isi Materi')
                    ->schema([
                        FileUpload::make('file_path')
                            ->label('Berkas Materi Privat')
                            ->helperText('Format PDF, JPG, atau PNG maks 10 MB. Disimpan di penyimpanan privat.')
                            ->disk('local')
                            ->directory('materials')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(10240)
                            ->nullable(),
                        Textarea::make('content')
                            ->label('Ringkasan / Isi Materi')
                            ->rows(6)
                            ->nullable(),
                    ]),
            ]);
    }
}
