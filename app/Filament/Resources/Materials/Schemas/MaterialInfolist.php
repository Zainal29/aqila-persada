<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Models\Material;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class MaterialInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Materi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul Materi')
                            ->columnSpanFull(),
                        TextEntry::make('grade_level')
                            ->label('Jenjang')
                            ->badge(),
                        TextEntry::make('package.name')
                            ->label('Paket Terkait')
                            ->placeholder('Semua paket sesuai jenjang'),
                        TextEntry::make('package.price')
                            ->label('Harga Paket')
                            ->money('IDR', decimalPlaces: 0, locale: 'id')
                            ->placeholder('-'),
                        IconEntry::make('is_published')
                            ->label('Status Terbit')
                            ->boolean()
                            ->trueIcon(Heroicon::OutlinedCheck)
                            ->trueColor('success')
                            ->falseIcon(Heroicon::OutlinedXMark)
                            ->falseColor('gray'),
                        TextEntry::make('file_link')
                            ->label('Unduh Berkas Privat')
                            ->state('Unduh Berkas')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->url(fn (Material $record): string => route('student.materials.download', $record), true)
                            ->visible(fn (Material $record): bool => filled($record->file_path)),
                        TextEntry::make('content')
                            ->label('Ringkasan / Isi Materi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
