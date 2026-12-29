<?php

namespace App\Filament\Resources\Affiliates\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AffiliateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Rekening Afiliator')
                    ->description('Kode referral bersifat tetap agar tautan yang sudah dibagikan tidak rusak. Pemeriksaan rekening mirip akan dihitung ulang otomatis saat nomor rekening diubah.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('referral_code')
                            ->label('Kode Referral')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('bank_name')
                            ->label('Nama Bank')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('bank_account_number')
                            ->label('Nomor Rekening')
                            ->required()
                            ->maxLength(60),
                        TextInput::make('bank_account_name')
                            ->label('Nama Pemilik Rekening')
                            ->required()
                            ->maxLength(150),
                    ]),
            ]);
    }
}
