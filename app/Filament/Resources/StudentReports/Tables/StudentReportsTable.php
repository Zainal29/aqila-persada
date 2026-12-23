<?php

namespace App\Filament\Resources\StudentReports\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentReportsTable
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
                TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mentor.user.name')
                    ->label('Mentor')
                    ->searchable(),
                TextColumn::make('summary')
                    ->label('Ringkasan')
                    ->limit(60),
                TextColumn::make('issued_at')
                    ->label('Terbit')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
