<?php

namespace App\Filament\Resources\ManualTransferProofs\Pages;

use App\Filament\Resources\ManualTransferProofs\ManualTransferProofResource;
use Filament\Resources\Pages\ListRecords;

class ListManualTransferProofs extends ListRecords
{
    protected static string $resource = ManualTransferProofResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
