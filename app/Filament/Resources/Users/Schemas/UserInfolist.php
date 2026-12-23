<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Pengguna')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->copyable(),
                        TextEntry::make('phone_wa')
                            ->label('Nomor WhatsApp')
                            ->placeholder('-'),
                        TextEntry::make('roles.name')
                            ->label('Peran')
                            ->badge()
                            ->placeholder('Tanpa peran'),
                        TextEntry::make('email_verified_at')
                            ->label('Email Terverifikasi')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('Belum terverifikasi'),
                        IconEntry::make('is_legacy_data')
                            ->label('Data Lama')
                            ->boolean()
                            ->trueIcon(Heroicon::OutlinedArchiveBox)
                            ->falseIcon(Heroicon::OutlinedCheck),
                    ]),
                Section::make('Status Keamanan & Pembayaran')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('unpaid_fail_count')
                            ->label('Gagal Bayar Berturut'),
                        TextEntry::make('blocked_at')
                            ->label('Diblokir Pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('Aktif'),
                        TextEntry::make('blocked_reason')
                            ->label('Alasan Blokir')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
