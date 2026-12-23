<?php

namespace App\Filament\Resources\ActivityLogs\Schemas;

use App\Models\ActivityLog;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Aktivitas')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('action')
                            ->label('Aksi')
                            ->badge(),
                        TextEntry::make('actor.name')
                            ->label('Pelaku')
                            ->placeholder('Sistem'),
                        TextEntry::make('subject_type')
                            ->label('Tipe Objek')
                            ->placeholder('-'),
                        TextEntry::make('subject_id')
                            ->label('ID Objek')
                            ->placeholder('-'),
                        TextEntry::make('ip_address')
                            ->label('Alamat IP')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Waktu')
                            ->dateTime('d M Y, H:i:s'),
                    ]),
                Section::make('Perubahan Data')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('old_values_json')
                            ->label('Nilai Lama')
                            ->state(fn (ActivityLog $record): string => self::formatJson($record->old_values)),
                        TextEntry::make('new_values_json')
                            ->label('Nilai Baru')
                            ->state(fn (ActivityLog $record): string => self::formatJson($record->new_values)),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>|null  $values
     */
    private static function formatJson(?array $values): string
    {
        if ($values === null || $values === []) {
            return '-';
        }

        $encoded = json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded !== false ? $encoded : '-';
    }
}
