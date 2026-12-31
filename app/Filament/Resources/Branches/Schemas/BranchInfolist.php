<?php

namespace App\Filament\Resources\Branches\Schemas;

use App\Models\Branch;
use App\Models\User;
use App\Support\StatusLabel;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class BranchInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Cabang')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama Cabang'),
                        IconEntry::make('is_central')
                            ->label('Cabang Pusat')
                            ->boolean(),
                        TextEntry::make('mentor.user.name')
                            ->label('Mentor Pemilik')
                            ->placeholder('Cabang Pusat'),
                        TextEntry::make('capacity')
                            ->label('Kapasitas Maksimal')
                            ->numeric()
                            ->suffix(' siswa'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => StatusLabel::branch($state))
                            ->color(fn (string $state): string => match ($state) {
                                'approved' => 'success',
                                'survey' => 'info',
                                'rejected' => 'danger',
                                'revoked' => 'gray',
                                default => 'warning',
                            }),
                        IconEntry::make('purple_verified_state')
                            ->label('Verifikasi Ungu')
                            ->state(fn (Branch $record): bool => $record->purple_verified_at !== null)
                            ->boolean(),
                        TextEntry::make('address')
                            ->label('Alamat Lengkap')
                            ->columnSpanFull(),
                        TextEntry::make('lat')
                            ->label('Latitude'),
                        TextEntry::make('lng')
                            ->label('Longitude'),
                        View::make('filament.components.coordinate-map-view')
                            ->viewData([
                                'latField' => 'lat',
                                'lngField' => 'lng',
                                'popupField' => 'name',
                                'label' => 'Peta Lokasi Cabang',
                                'heightPx' => 320,
                            ])
                            ->columnSpanFull(),
                        TextEntry::make('schedule_note')
                            ->label('Catatan Jadwal')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('photos')
                            ->label('Foto Cabang')
                            ->state(function (Branch $record): string {
                                $photos = $record->photos;

                                if (! is_array($photos) || $photos === []) {
                                    return 'Belum ada foto';
                                }

                                return count($photos).' foto terlampir';
                            }),
                    ]),
                Section::make('Riwayat Verifikasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('agreement_accepted_at')
                            ->label('Persetujuan Komitmen')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('purple_verified_at')
                            ->label('Waktu Verifikasi Ungu')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('verifier_name')
                            ->label('Diperiksa Oleh')
                            ->state(function (Branch $record): string {
                                if ($record->verified_by === null) {
                                    return '-';
                                }

                                $verifier = User::query()->find($record->verified_by);

                                return $verifier instanceof User ? $verifier->name : '#'.$record->verified_by;
                            }),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan / Pencabutan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
