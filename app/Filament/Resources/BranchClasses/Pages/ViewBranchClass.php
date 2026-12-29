<?php

namespace App\Filament\Resources\BranchClasses\Pages;

use App\Filament\Resources\BranchClasses\Actions\BranchClassVerificationActions;
use App\Filament\Resources\BranchClasses\BranchClassResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBranchClass extends ViewRecord
{
    protected static string $resource = BranchClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ...BranchClassVerificationActions::all(),
        ];
    }
}
