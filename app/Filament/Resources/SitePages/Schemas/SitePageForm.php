<?php

namespace App\Filament\Resources\SitePages\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SitePageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Halaman')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Halaman')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->helperText('Kosongkan agar dibuat otomatis dari judul.')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->nullable(),
                        Toggle::make('is_published')
                            ->label('Tampilkan halaman di situs publik')
                            ->default(true)
                            ->columnSpanFull(),
                        Textarea::make('content')
                            ->label('Isi Halaman')
                            ->required()
                            ->rows(12)
                            ->columnSpanFull(),
                    ]),
                Section::make('Metadata Tambahan')
                    ->schema([
                        KeyValue::make('meta_json')
                            ->label('Data Meta SEO')
                            ->keyLabel('Kunci')
                            ->valueLabel('Nilai')
                            ->nullable(),
                    ]),
            ]);
    }
}
