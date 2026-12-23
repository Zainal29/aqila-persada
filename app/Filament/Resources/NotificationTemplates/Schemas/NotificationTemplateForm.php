<?php

namespace App\Filament\Resources\NotificationTemplates\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class NotificationTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Template')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Template')
                            ->required()
                            ->maxLength(80)
                            ->unique(ignoreRecord: true)
                            ->placeholder('Contoh: invoice_paid_wa')
                            ->helperText('Kode otomatis tagihan: invoice_created_email, invoice_created_wa, invoice_paid_email, invoice_paid_wa, invoice_expired_email, invoice_expired_wa.'),
                        Select::make('channel')
                            ->label('Kanal')
                            ->options([
                                'whatsapp' => 'WhatsApp',
                                'email' => 'Email',
                            ])
                            ->default('whatsapp')
                            ->live()
                            ->required(),
                        TextInput::make('subject')
                            ->label('Subjek Email')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('channel') === 'email')
                            ->required(fn (Get $get): bool => $get('channel') === 'email')
                            ->nullable()
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label('Isi Pesan')
                            ->required()
                            ->rows(8)
                            ->helperText('Variabel tagihan: {nama}, {invoice_number}, {order_code}, {package_name}, {nominal}, {deadline}, {payment_url}.')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
