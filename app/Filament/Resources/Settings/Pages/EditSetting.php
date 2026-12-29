<?php

namespace App\Filament\Resources\Settings\Pages;

use App\Filament\Resources\Settings\SettingResource;
use App\Models\Setting;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, Setting $record): void {
                    if ($record->is_required_before_launch) {
                        Notification::make()
                            ->danger()
                            ->title('Pengaturan Wajib Tidak Bisa Dihapus')
                            ->body('Pengaturan ini wajib ada sebelum pembukaan layanan. Ubah nilainya saja bila perlu penyesuaian.')
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
