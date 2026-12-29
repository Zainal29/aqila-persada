<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Resources\Branches\BranchResource;
use App\Models\Branch;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditBranch extends EditRecord
{
    protected static string $resource = BranchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, Branch $record): void {
                    $hasClasses = DB::table('branch_classes')->where('branch_id', $record->id)->exists();
                    $hasOrders = DB::table('orders')->where('branch_id', $record->id)->exists();
                    $hasPayouts = DB::table('mentor_payouts')->where('branch_id', $record->id)->exists();

                    if ($hasClasses || $hasOrders || $hasPayouts) {
                        Notification::make()
                            ->danger()
                            ->title('Cabang Tidak Bisa Dihapus')
                            ->body('Cabang ini masih memiliki kelas, pesanan, atau riwayat pencairan mentor. Gunakan aksi cabut status bila cabang tidak lagi aktif.')
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
