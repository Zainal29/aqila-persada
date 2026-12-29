<?php

namespace App\Filament\Resources\Packages\Tables;

use App\Models\Package;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class PackagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Paket')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('class_type')
                    ->label('Jenis Kelas')
                    ->badge()
                    ->sortable(),
                TextColumn::make('grade_level')
                    ->label('Jenjang')
                    ->badge()
                    ->sortable(),
                TextColumn::make('session_count')
                    ->label('Sesi')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label('Durasi (mnt)')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')
                    ->label('Harga')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('class_type')
                    ->label('Jenis Kelas')
                    ->options([
                        'reguler' => 'Reguler',
                        'privat' => 'Privat',
                    ]),
                SelectFilter::make('grade_level')
                    ->label('Jenjang')
                    ->options([
                        'TK' => 'TK',
                        'SD' => 'SD',
                        'SMP' => 'SMP',
                        'SMA' => 'SMA',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Package $record): void {
                        $hasOrders = DB::table('orders')->where('package_id', $record->id)->exists();
                        $hasClasses = DB::table('branch_classes')->where('package_id', $record->id)->exists();

                        if ($hasOrders || $hasClasses) {
                            Notification::make()
                                ->danger()
                                ->title('Paket Tidak Bisa Dihapus')
                                ->body('Paket ini masih dipakai oleh pesanan atau kelas cabang. Nonaktifkan status aktif saja bila tidak dijual lagi.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ]);
    }
}
