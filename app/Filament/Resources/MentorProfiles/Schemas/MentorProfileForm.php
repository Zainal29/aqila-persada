<?php

namespace App\Filament\Resources\MentorProfiles\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class MentorProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Profil Mentor')
                    ->description('Dokumen CV/sertifikat dan keputusan verifikasi tetap dikelola dari halaman detail mentor.')
                    ->columns(2)
                    ->schema([
                        Select::make('service_type')
                            ->label('Jenis Layanan')
                            ->options([
                                'reguler' => 'Reguler',
                                'privat' => 'Privat',
                                'keduanya' => 'Keduanya',
                            ])
                            ->required(),
                        TextInput::make('service_radius_km')
                            ->label('Radius Layanan Privat (km)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(200)
                            ->required()
                            ->extraInputAttributes(['data-map-picker-input' => 'radius']),
                        Textarea::make('address')
                            ->label('Alamat Domisili')
                            ->rows(2)
                            ->maxLength(500)
                            ->nullable()
                            ->columnSpanFull(),
                        View::make('filament.components.coordinate-map-picker')
                            ->viewData([
                                'latField' => 'home_lat',
                                'lngField' => 'home_lng',
                                'radiusField' => 'service_radius_km',
                                'label' => 'Titik Domisili & Radius Layanan Privat',
                                'fallbackLat' => -6.9932,
                                'fallbackLng' => 110.4203,
                                'heightPx' => 360,
                            ])
                            ->columnSpanFull(),
                        TextInput::make('home_lat')
                            ->label('Latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->nullable()
                            ->extraInputAttributes(['data-map-picker-input' => 'lat']),
                        TextInput::make('home_lng')
                            ->label('Longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->nullable()
                            ->extraInputAttributes(['data-map-picker-input' => 'lng']),
                        Textarea::make('bio')
                            ->label('Biodata Mentor')
                            ->rows(4)
                            ->maxLength(2000)
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
