<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\StatusLabel;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AdminRecentActivityWidget extends TableWidget
{
    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Aktivitas Sistem Terbaru')
            ->query(ActivityLog::query()->with('actor'))
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->recordUrl(fn (ActivityLog $record): string => ActivityLogResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge(),
                TextColumn::make('actor.name')
                    ->label('Pelaku')
                    ->placeholder('Sistem'),
                TextColumn::make('subject_type')
                    ->label('Objek')
                    ->formatStateUsing(fn (mixed $state): string => is_string($state) && $state !== '' ? StatusLabel::subjectType($state) : '-')
                    ->placeholder('-'),
                TextColumn::make('subject_id')
                    ->label('ID')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i'),
            ]);
    }
}
