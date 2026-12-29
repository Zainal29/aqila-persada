<?php

namespace App\Filament\Resources\BranchClasses\Pages;

use App\Filament\Resources\BranchClasses\BranchClassResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBranchClass extends EditRecord
{
    protected static string $resource = BranchClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
