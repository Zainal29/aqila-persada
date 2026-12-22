<?php

namespace App\Filament\Resources\Branches\Tables;

use App\Models\Branch;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Cabang')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_central')
                    ->label('Pusat')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('mentor.user.name')
                    ->label('Mentor')
                    ->placeholder('Cabang Pusat')
                    ->searchable(),
                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'survey' => 'Survei',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'revoked' => 'Dicabut',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'survey' => 'info',
                        'rejected' => 'danger',
                        'revoked' => 'gray',
                        default => 'warning',
                    })
                    ->sortable(),
                IconColumn::make('purple_verified_state')
                    ->label('Ungu')
                    ->state(fn (Branch $record): bool => $record->purple_verified_at !== null)
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckBadge)
                    ->falseIcon(Heroicon::OutlinedXMark),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_central')
                    ->label('Cabang Pusat'),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu',
                        'survey' => 'Survei',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'revoked' => 'Dicabut',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
