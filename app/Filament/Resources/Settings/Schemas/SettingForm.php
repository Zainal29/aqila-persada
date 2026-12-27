<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konfigurasi Sistem')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('launch_note')
                            ->label('Catatan Penting')
                            ->state('Perubahan pada parameter jarak, pembayaran, pajak, atau komisi langsung memengaruhi kalkulasi baru. Pastikan nilai sudah sesuai sebelum peluncuran.')
                            ->columnSpanFull(),
                        TextInput::make('key')
                            ->label('Kunci')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),
                        TextInput::make('group')
                            ->label('Grup')
                            ->required()
                            ->maxLength(50),
                        Select::make('value_type')
                            ->label('Tipe Nilai')
                            ->options([
                                'string' => 'String',
                                'int' => 'Integer',
                                'float' => 'Float',
                                'bool' => 'Boolean',
                                'json' => 'JSON',
                            ])
                            ->default('string')
                            ->required(),
                        Toggle::make('is_required_before_launch')
                            ->label('Wajib Diisi Sebelum Buka')
                            ->default(false),
                        Textarea::make('value')
                            ->label('Nilai')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
