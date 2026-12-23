<?php

namespace App\Filament\Resources\Orders\Tables;

use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order_code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('package.name')
                    ->label('Paket')
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('class_type')
                    ->label('Kelas')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'privat' ? 'Privat' : 'Reguler')
                    ->sortable(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format(is_numeric($state) ? (float) $state : 0.0, 2, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'awaiting_payment' => 'Menunggu Bayar',
                        'active' => 'Aktif',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        'expired' => 'Kedaluwarsa',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'completed' => 'success',
                        'cancelled', 'expired' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('latestInvoice.status')
                    ->label('Tagihan')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => match ($state instanceof BackedEnum ? (string) $state->value : (is_string($state) ? $state : '')) {
                        'paid' => 'Lunas',
                        'unpaid', 'pending' => 'Menunggu',
                        'expired' => 'Kedaluwarsa',
                        'cancelled' => 'Batal',
                        '' => '-',
                        default => $state instanceof BackedEnum ? (string) $state->value : (is_string($state) ? $state : '-'),
                    })
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'awaiting_payment' => 'Menunggu Pembayaran',
                        'active' => 'Aktif',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        'expired' => 'Kedaluwarsa',
                    ]),
                SelectFilter::make('class_type')
                    ->label('Jenis Kelas')
                    ->options([
                        'reguler' => 'Reguler',
                        'privat' => 'Privat',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
