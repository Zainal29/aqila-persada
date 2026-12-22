<?php

namespace App\Filament\Resources\Branches\Schemas;

use App\Models\MentorProfile;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Cabang')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Cabang')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('is_central')
                            ->label('Cabang Pusat')
                            ->default(false),
                        Select::make('mentor_id')
                            ->label('Mentor Pemilik Cabang Mandiri')
                            ->helperText('Kosongkan untuk cabang pusat. 1 mentor maksimal 1 cabang mandiri.')
                            ->relationship('mentor', 'id')
                            ->getOptionLabelFromRecordUsing(function (MentorProfile $record): string {
                                $user = $record->user;

                                return $user instanceof User ? $user->name : 'Mentor #'.$record->id;
                            })
                            ->searchable()
                            ->preload()
                            ->unique(ignoreRecord: true)
                            ->nullable(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'pending' => 'Menunggu',
                                'survey' => 'Survei',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                'revoked' => 'Dicabut',
                            ])
                            ->default('pending')
                            ->required(),
                        TextInput::make('capacity')
                            ->label('Kapasitas Siswa')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required(),
                        TextInput::make('address')
                            ->label('Alamat Lengkap')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('lat')
                            ->label('Latitude')
                            ->numeric()
                            ->required(),
                        TextInput::make('lng')
                            ->label('Longitude')
                            ->numeric()
                            ->required(),
                        Textarea::make('schedule_note')
                            ->label('Catatan Jadwal')
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
