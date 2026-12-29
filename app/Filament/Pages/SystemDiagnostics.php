<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\SystemDiagnosticService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SystemDiagnostics extends Page
{
    protected string $view = 'filament.pages.system-diagnostics';

    protected static string|UnitEnum|null $navigationGroup = 'Admin & Sistem';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Diagnostik Sistem';

    protected static ?string $title = 'Diagnostik Sistem';

    protected static ?string $slug = 'system-diagnostics';

    /** @var array<string, mixed> */
    public array $report = [];

    /** @var list<array<string, mixed>> */
    public array $externalChecks = [];

    public string $filter = 'all';

    public ?string $externalCheckedAt = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || $user->isBlocked()) {
            return false;
        }

        return $user->hasAnyRole(['pemilik']);
    }

    public function mount(): void
    {
        $this->runDiagnostics();
    }

    public function runDiagnostics(): void
    {
        $this->report = app(SystemDiagnosticService::class)->run();
    }

    public function runExternalChecks(): void
    {
        $this->externalChecks = app(SystemDiagnosticService::class)->checkExternalEndpoints();
        $this->externalCheckedAt = now()->translatedFormat('d M Y, H:i:s').' '.config('app.timezone', 'UTC');

        Notification::make()
            ->title('Pemeriksaan koneksi eksternal selesai')
            ->success()
            ->send();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter === 'issues' ? 'issues' : 'all';
    }

    public function copyJsonSummary(): void
    {
        $json = app(SystemDiagnosticService::class)->buildJsonSummary($this->report, $this->externalChecks);

        $this->dispatch('diag-copy-json', json: $json);

        Notification::make()
            ->title('Ringkasan JSON siap disalin')
            ->body('Nilai rahasia tidak disertakan dalam ringkasan.')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rerun_checks')
                ->label('Jalankan Ulang Cek')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('primary')
                ->action(function (): void {
                    $this->runDiagnostics();

                    Notification::make()
                        ->title('Diagnostik diperbarui')
                        ->success()
                        ->send();
                }),
            Action::make('check_external')
                ->label('Cek Koneksi Eksternal')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->action(fn () => $this->runExternalChecks()),
            Action::make('copy_json')
                ->label('Salin Ringkasan JSON')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->color('gray')
                ->action(fn () => $this->copyJsonSummary()),
        ];
    }
}
