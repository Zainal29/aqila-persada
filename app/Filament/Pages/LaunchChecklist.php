<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Settings\SettingResource;
use App\Models\User;
use App\Services\LaunchReadinessService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class LaunchChecklist extends Page
{
    protected string $view = 'filament.pages.launch-checklist';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Cek Sebelum Buka';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?int $navigationSort = 95;

    protected static ?string $navigationLabel = 'Cek Sebelum Buka';

    protected static ?string $title = 'Cek Sebelum Buka';

    protected static ?string $slug = 'launch-checklist';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || $user->isBlocked()) {
            return false;
        }

        return $user->hasAnyRole(['pemilik']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_checklist')
                ->label('Periksa Ulang')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(fn () => null),
            Action::make('open_settings')
                ->label('Buka Pengaturan Sistem')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->url(SettingResource::getUrl('index')),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $report = app(LaunchReadinessService::class)->evaluate();

        return $schema
            ->components([
                Section::make('Ringkasan Kesiapan')
                    ->description('Daftar wajib harus seluruhnya siap sebelum sistem dibuka untuk umum.')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('summary_status')
                            ->label('Status Umum')
                            ->state($report['is_ready'] ? 'Siap Dibuka' : 'Belum Siap')
                            ->badge()
                            ->color($report['is_ready'] ? 'success' : 'danger'),
                        TextEntry::make('summary_passed')
                            ->label('Siap')
                            ->state((string) $report['passed_count'])
                            ->badge()
                            ->color('success'),
                        TextEntry::make('summary_warning')
                            ->label('Perlu Tinjauan')
                            ->state((string) $report['warning_count'])
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('summary_failed')
                            ->label('Wajib Dilengkapi')
                            ->state((string) $report['failed_count'])
                            ->badge()
                            ->color($report['failed_count'] > 0 ? 'danger' : 'gray'),
                    ]),
                $this->buildItemsSection(
                    'Pengaturan Wajib',
                    'Seluruh parameter settings bertanda wajib sebelum buka.',
                    $report['sections']['settings'],
                ),
                $this->buildItemsSection(
                    'Cabang Pusat & Paket Belajar',
                    'Data operasional minimum agar siswa dapat memesan kelas.',
                    $report['sections']['catalog'],
                ),
                $this->buildItemsSection(
                    'Integrasi Pembayaran Xendit',
                    'Nilai kredensial tidak pernah ditampilkan di layar ini.',
                    $report['sections']['integrations'],
                ),
                $this->buildItemsSection(
                    'Email, Zona Waktu & Template Notifikasi',
                    'Pastikan driver email dan template tagihan sudah sesuai sebelum produksi.',
                    $report['sections']['notifications'],
                ),
            ]);
    }

    /**
     * @param  list<array{key: string, label: string, status: string, status_label: string, detail: string}>  $items
     */
    private function buildItemsSection(string $heading, string $description, array $items): Section
    {
        $entries = [];

        foreach ($items as $item) {
            $entries[] = TextEntry::make($item['key'].'_status')
                ->label($item['label'])
                ->state($item['status_label'])
                ->badge()
                ->color(match ($item['status']) {
                    LaunchReadinessService::STATUS_PASSED => 'success',
                    LaunchReadinessService::STATUS_WARNING => 'warning',
                    default => 'danger',
                });

            $entries[] = TextEntry::make($item['key'].'_detail')
                ->label('Keterangan')
                ->state($item['detail']);
        }

        return Section::make($heading)
            ->description($description)
            ->columns(2)
            ->schema($entries);
    }
}
