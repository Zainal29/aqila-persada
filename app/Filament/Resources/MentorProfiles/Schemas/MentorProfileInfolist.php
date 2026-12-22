<?php

namespace App\Filament\Resources\MentorProfiles\Schemas;

use App\Models\MentorProfile;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class MentorProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Mentor')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Nama Mentor'),
                        TextEntry::make('user.email')
                            ->label('Email'),
                        TextEntry::make('user.phone_wa')
                            ->label('Nomor WhatsApp')
                            ->placeholder('-'),
                        TextEntry::make('service_type')
                            ->label('Jenis Layanan')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'reguler' => 'Reguler',
                                'privat' => 'Privat',
                                'keduanya' => 'Keduanya',
                                default => ucfirst($state),
                            }),
                        TextEntry::make('status')
                            ->label('Status Verifikasi')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending' => 'Menunggu',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                default => ucfirst($state),
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('service_radius_km')
                            ->label('Radius Layanan Privat')
                            ->suffix(' km'),
                        TextEntry::make('address')
                            ->label('Alamat Domisili')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('home_lat')
                            ->label('Latitude')
                            ->placeholder('-'),
                        TextEntry::make('home_lng')
                            ->label('Longitude')
                            ->placeholder('-'),
                        TextEntry::make('bio')
                            ->label('Biodata')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
                Section::make('Dokumen & Riwayat Verifikasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('cv_link')
                            ->label('Dokumen CV')
                            ->state(fn (MentorProfile $record): string => filled($record->cv_path) ? 'Buka File CV' : 'Belum diunggah')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->color(fn (MentorProfile $record): string => filled($record->cv_path) ? 'primary' : 'gray')
                            ->url(fn (MentorProfile $record): ?string => filled($record->cv_path)
                                ? route('mentor.documents.show', ['mentorProfile' => $record, 'type' => 'cv'])
                                : null, true),
                        TextEntry::make('certificate_link')
                            ->label('Dokumen Sertifikat')
                            ->state(fn (MentorProfile $record): string => filled($record->certificate_path) ? 'Buka File Sertifikat' : 'Belum diunggah')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->color(fn (MentorProfile $record): string => filled($record->certificate_path) ? 'primary' : 'gray')
                            ->url(fn (MentorProfile $record): ?string => filled($record->certificate_path)
                                ? route('mentor.documents.show', ['mentorProfile' => $record, 'type' => 'certificate'])
                                : null, true),
                        TextEntry::make('verifier_name')
                            ->label('Diverifikasi Oleh')
                            ->state(function (MentorProfile $record): string {
                                if ($record->verified_by === null) {
                                    return '-';
                                }

                                $verifier = User::query()->find($record->verified_by);

                                return $verifier instanceof User ? $verifier->name : '#'.$record->verified_by;
                            }),
                        TextEntry::make('verified_at')
                            ->label('Waktu Verifikasi')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
