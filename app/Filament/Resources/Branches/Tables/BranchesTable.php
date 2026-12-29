<?php

namespace App\Filament\Resources\Branches\Tables;

use App\Models\Branch;
use App\Support\StatusLabel;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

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
                    ->formatStateUsing(fn (string $state): string => StatusLabel::branch($state))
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
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Branch $record): void {
                        $hasClasses = DB::table('branch_classes')->where('branch_id', $record->id)->exists();
                        $hasOrders = DB::table('orders')->where('branch_id', $record->id)->exists();
                        $hasPayouts = DB::table('mentor_payouts')->where('branch_id', $record->id)->exists();

                        if ($hasClasses || $hasOrders || $hasPayouts) {
                            Notification::make()
                                ->danger()
                                ->title('Cabang Tidak Bisa Dihapus')
                                ->body('Cabang ini masih memiliki kelas, pesanan, atau riwayat pencairan mentor. Gunakan aksi cabut status bila cabang tidak lagi aktif.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ]);
    }
}
