<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Packages\PackageResource;
use App\Models\Package;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditPackage extends EditRecord
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, Package $record): void {
                    $hasOrders = DB::table('orders')->where('package_id', $record->id)->exists();
                    $hasClasses = DB::table('branch_classes')->where('package_id', $record->id)->exists();

                    if ($hasOrders || $hasClasses) {
                        Notification::make()
                            ->danger()
                            ->title('Paket Tidak Bisa Dihapus')
                            ->body('Paket ini masih dipakai oleh pesanan atau kelas cabang. Nonaktifkan status aktif saja bila tidak dijual lagi.')
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
