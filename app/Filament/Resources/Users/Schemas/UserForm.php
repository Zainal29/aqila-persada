<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Dasar Pengguna')
                    ->description('Pengaturan peran serta blokir/buka blokir akun tetap dilakukan lewat tombol aksi di halaman detail pengguna.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone_wa')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->maxLength(30)
                            ->nullable(),
                        TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (mixed $state): bool => filled($state))
                            ->helperText('Saat mengubah profil, kosongkan jika tidak ingin mengganti kata sandi.'),
                        Toggle::make('is_legacy_data')
                            ->label('Tandai sebagai Data Lama')
                            ->default(false),
                    ]),
            ]);
    }
}
