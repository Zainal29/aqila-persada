<?php

namespace App\Filament\Resources\Announcements\Schemas;

use Carbon\CarbonInterface;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Throwable;

class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengumuman')
                    ->columns(2)
                    ->schema([
                        Textarea::make('message')
                            ->label('Pesan Pengumuman')
                            ->required()
                            ->maxLength(300)
                            ->rows(3)
                            ->columnSpanFull(),
                        Select::make('style')
                            ->label('Gaya Banner')
                            ->options([
                                'info' => 'Informasi',
                                'warning' => 'Peringatan',
                                'promo' => 'Promo',
                            ])
                            ->default('info')
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        DateTimePicker::make('starts_at')
                            ->label('Mulai Tayang')
                            ->seconds(false)
                            ->live()
                            ->nullable(),
                        DateTimePicker::make('ends_at')
                            ->label('Selesai Tayang')
                            ->seconds(false)
                            ->minDate(fn (Get $get): ?CarbonInterface => self::parseDate($get('starts_at')))
                            ->nullable(),
                    ]),
            ]);
    }

    private static function parseDate(mixed $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
