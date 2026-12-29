<?php

namespace App\Filament\Resources\Announcements\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('message')
                    ->label('Pesan')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('style')
                    ->label('Gaya')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'warning' => 'Peringatan',
                        'promo' => 'Promo',
                        default => 'Informasi',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'warning' => 'warning',
                        'promo' => 'success',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-'),
                TextColumn::make('ends_at')
                    ->label('Selesai')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('style')
                    ->label('Gaya')
                    ->options([
                        'info' => 'Informasi',
                        'warning' => 'Peringatan',
                        'promo' => 'Promo',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
