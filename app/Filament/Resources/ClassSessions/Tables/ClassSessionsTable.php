<?php

namespace App\Filament\Resources\ClassSessions\Tables;

use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ClassSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('scheduled_at', 'desc')
            ->columns([
                TextColumn::make('order.order_code')
                    ->label('Pesanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('session_number')
                    ->label('Sesi')
                    ->formatStateUsing(fn (mixed $state): string => '#'.$state)
                    ->sortable(),
                TextColumn::make('scheduled_at')
                    ->label('Jadwal')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                TextColumn::make('mentor.user.name')
                    ->label('Mentor')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('mentor_response')
                    ->label('Respons')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                        'timeout' => 'Timeout',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'rejected', 'timeout' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'departing' => 'Berangkat',
                        'arrived' => 'Tiba',
                        'ongoing' => 'Berlangsung',
                        'completed' => 'Selesai',
                        'rescheduled' => 'Dijadwal Ulang',
                        'cancelled' => 'Dibatalkan',
                        default => 'Terjadwal',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'ongoing', 'departing', 'arrived' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('actual_minutes')
                    ->label('Durasi')
                    ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? $state.' mnt' : '-')
                    ->placeholder('-'),
                IconColumn::make('duration_flagged')
                    ->label('Flag')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedExclamationTriangle)
                    ->trueColor('danger')
                    ->falseIcon(Heroicon::OutlinedCheck)
                    ->falseColor('success'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'scheduled' => 'Terjadwal',
                        'departing' => 'Berangkat',
                        'arrived' => 'Tiba',
                        'ongoing' => 'Berlangsung',
                        'completed' => 'Selesai',
                        'rescheduled' => 'Dijadwal Ulang',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('mentor_response')
                    ->label('Respons Mentor')
                    ->options([
                        'pending' => 'Menunggu',
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                        'timeout' => 'Lewat Batas',
                    ]),
                TernaryFilter::make('duration_flagged')
                    ->label('Ditandai Durasi'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
