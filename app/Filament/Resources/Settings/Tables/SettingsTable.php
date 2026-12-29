<?php

namespace App\Filament\Resources\Settings\Tables;

use App\Models\Setting;
use App\Support\StatusLabel;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label('Kunci')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group')
                    ->label('Grup')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => StatusLabel::settingGroup($state))
                    ->sortable(),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->limit(50)
                    ->placeholder('(kosong)'),
                TextColumn::make('value_type')
                    ->label('Tipe')
                    ->badge(),
                IconColumn::make('is_required_before_launch')
                    ->label('Wajib Buka')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label('Grup')
                    ->options([
                        'distance' => 'Jarak',
                        'payment' => 'Pembayaran',
                        'session' => 'Sesi',
                        'finance' => 'Keuangan',
                        'commission' => 'Komisi',
                        'contact' => 'Kontak',
                    ]),
                TernaryFilter::make('is_required_before_launch')
                    ->label('Wajib Sebelum Buka'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Setting $record): void {
                        if ($record->is_required_before_launch) {
                            Notification::make()
                                ->danger()
                                ->title('Pengaturan Wajib Tidak Bisa Dihapus')
                                ->body('Pengaturan ini wajib ada sebelum pembukaan layanan. Ubah nilainya saja bila perlu penyesuaian.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ]);
    }
}
