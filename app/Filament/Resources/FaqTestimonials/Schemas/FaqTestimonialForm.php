<?php

namespace App\Filament\Resources\FaqTestimonials\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class FaqTestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Item FAQ atau Testimoni')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('Jenis Konten')
                            ->options([
                                'faq' => 'FAQ',
                                'testimonial' => 'Testimoni',
                            ])
                            ->default('faq')
                            ->live()
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('title_or_author')
                            ->label('Pertanyaan / Nama Pemberi Testimoni')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('role_label')
                            ->label('Label Peran')
                            ->placeholder('Contoh: Orang Tua Siswa Kelas 6 SD')
                            ->maxLength(80)
                            ->visible(fn (Get $get): bool => $get('type') === 'testimonial')
                            ->nullable(),
                        TextInput::make('rating')
                            ->label('Rating (1-5)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(5)
                            ->visible(fn (Get $get): bool => $get('type') === 'testimonial')
                            ->nullable(),
                        Textarea::make('content')
                            ->label('Jawaban / Isi Testimoni')
                            ->required()
                            ->rows(5)
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Tampilkan di situs publik')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
