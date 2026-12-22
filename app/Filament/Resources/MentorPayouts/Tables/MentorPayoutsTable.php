<?php

namespace App\Filament\Resources\MentorPayouts\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MentorPayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('mentor.user.name')
                    ->label('Mentor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('payout_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'branch_commission' => 'Komisi Cabang',
                        default => 'Honor Mengajar',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'branch_commission' => 'info',
                        default => 'primary',
                    })
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => 'Dibayar',
                        'held' => 'Ditahan',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'held' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('hold_reason')
                    ->label('Alasan Hold')
                    ->limit(40)
                    ->placeholder('-'),
                TextColumn::make('paid_at')
                    ->label('Dibayar Pada')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('payout_type')
                    ->label('Jenis')
                    ->options([
                        'teaching' => 'Honor Mengajar',
                        'branch_commission' => 'Komisi Cabang',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu',
                        'held' => 'Ditahan',
                        'paid' => 'Dibayar',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
