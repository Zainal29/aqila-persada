<?php

namespace App\Filament\Resources\AffiliateCommissions\Pages;

use App\Filament\Resources\AffiliateCommissions\Actions\AffiliateCommissionActions;
use App\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAffiliateCommission extends ViewRecord
{
    protected static string $resource = AffiliateCommissionResource::class;

    protected function getHeaderActions(): array
    {
        return AffiliateCommissionActions::all();
    }
}
