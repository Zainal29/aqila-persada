<?php

namespace App\Filament\Resources\Materials\Tables;

use App\Models\Material;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MaterialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('grade_level')
                    ->label('Jenjang')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('package.name')
                    ->label('Paket')
                    ->placeholder('Semua paket')
                    ->searchable(),
                TextColumn::make('package.price')
                    ->label('Harga Paket')
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->placeholder('-'),
                IconColumn::make('has_file')
                    ->label('Berkas')
                    ->state(fn (Material $record): bool => filled($record->file_path))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheck)
                    ->trueColor('success')
                    ->falseIcon(Heroicon::OutlinedXMark)
                    ->falseColor('gray'),
                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Status Terbit'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
