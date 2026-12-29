<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('phone_wa')
                    ->label('WhatsApp')
                    ->placeholder('-'),
                TextColumn::make('roles.name')
                    ->label('Peran')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('unpaid_fail_count')
                    ->label('Gagal Bayar')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->state(fn (User $record): bool => ! $record->isBlocked())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->trueColor('success')
                    ->falseIcon(Heroicon::OutlinedNoSymbol)
                    ->falseColor('danger'),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label('Peran')
                    ->relationship('roles', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
