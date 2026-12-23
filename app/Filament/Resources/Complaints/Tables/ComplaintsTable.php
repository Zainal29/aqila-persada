<?php

namespace App\Filament\Resources\Complaints\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ComplaintsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order.order_code')
                    ->label('Pesanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pelapor')
                    ->searchable(),
                TextColumn::make('subject')
                    ->label('Judul')
                    ->limit(45)
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'reviewing' => 'Ditinjau',
                        'resolved' => 'Selesai',
                        default => 'Baru',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'reviewing' => 'info',
                        'resolved' => 'success',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('resolution_action')
                    ->label('Tindakan')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'reschedule' => 'Jadwal Ulang',
                        'manual_admin_support' => 'Bantuan Manual',
                        'dismissed' => 'Ditolak',
                        default => '-',
                    })
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'open' => 'Baru',
                        'reviewing' => 'Ditinjau',
                        'resolved' => 'Selesai',
                    ]),
                SelectFilter::make('resolution_action')
                    ->label('Tindakan')
                    ->options([
                        'reschedule' => 'Jadwal Ulang Sesi',
                        'manual_admin_support' => 'Bantuan Manual Admin',
                        'dismissed' => 'Ditolak / Tanpa Tindakan',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
