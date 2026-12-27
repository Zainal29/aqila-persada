<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Support\StatusLabel;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->label('Pelaku')
                    ->placeholder('Sistem')
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label('Objek')
                    ->formatStateUsing(fn (mixed $state): string => is_string($state) && $state !== '' ? StatusLabel::subjectType($state) : '-')
                    ->placeholder('-'),
                TextColumn::make('subject_id')
                    ->label('ID')
                    ->placeholder('-'),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
