<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konten Artikel')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Artikel')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->helperText('Kosongkan agar dibuat otomatis dari judul.')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->nullable(),
                        TextInput::make('category')
                            ->label('Kategori')
                            ->maxLength(80)
                            ->placeholder('Contoh: Tips Belajar, Promo, Berita')
                            ->nullable(),
                        Textarea::make('excerpt')
                            ->label('Ringkasan Singkat')
                            ->rows(3)
                            ->nullable()
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label('Isi Artikel')
                            ->required()
                            ->rows(10)
                            ->columnSpanFull(),
                        FileUpload::make('thumbnail_path')
                            ->label('Gambar Utama')
                            ->disk('public')
                            ->directory('posts')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(4096)
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
                Section::make('Publikasi & SEO')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draf',
                                'scheduled' => 'Terjadwal',
                                'published' => 'Terbit',
                            ])
                            ->default('draft')
                            ->required(),
                        DateTimePicker::make('published_at')
                            ->label('Waktu Terbit')
                            ->seconds(false)
                            ->nullable(),
                        TextInput::make('seo_title')
                            ->label('Judul SEO')
                            ->maxLength(255)
                            ->nullable()
                            ->columnSpanFull(),
                        Textarea::make('seo_description')
                            ->label('Deskripsi SEO')
                            ->maxLength(320)
                            ->rows(3)
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
