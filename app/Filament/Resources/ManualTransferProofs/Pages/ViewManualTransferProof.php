<?php

namespace App\Filament\Resources\ManualTransferProofs\Pages;

use App\Filament\Resources\ManualTransferProofs\Actions\VerificationActions;
use App\Filament\Resources\ManualTransferProofs\ManualTransferProofResource;
use Filament\Resources\Pages\ViewRecord;

class ViewManualTransferProof extends ViewRecord
{
    protected static string $resource = ManualTransferProofResource::class;

    protected function getHeaderActions(): array
    {
        return VerificationActions::all();
    }
}
