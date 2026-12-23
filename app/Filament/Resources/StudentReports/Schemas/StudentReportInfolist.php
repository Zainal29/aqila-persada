<?php

namespace App\Filament\Resources\StudentReports\Schemas;

use App\Models\StudentReport;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Route;

class StudentReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Rapor QR')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('order.order_code')
                            ->label('Kode Pesanan')
                            ->copyable(),
                        TextEntry::make('student.name')
                            ->label('Nama Siswa'),
                        TextEntry::make('mentor.user.name')
                            ->label('Mentor Penerbit'),
                        TextEntry::make('issued_at')
                            ->label('Tanggal Terbit')
                            ->dateTime('d M Y, H:i'),
                        TextEntry::make('qr_token')
                            ->label('Token QR')
                            ->copyable()
                            ->columnSpanFull(),
                        TextEntry::make('summary')
                            ->label('Ringkasan Evaluasi')
                            ->columnSpanFull(),
                    ]),
                Section::make('Tautan Verifikasi & Berkas QR')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('verify_link')
                            ->label('Halaman Verifikasi Publik')
                            ->state('Buka Verifikasi QR')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (StudentReport $record): string => route('reports.verify', $record->qr_token), true),
                        TextEntry::make('qr_download_link')
                            ->label('Unduh SVG QR')
                            ->state('Unduh Berkas QR')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->url(fn (StudentReport $record): string => route('student.reports.qr', $record), true)
                            ->visible(fn (): bool => Route::has('student.reports.qr')),
                    ]),
            ]);
    }
}
