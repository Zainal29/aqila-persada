<?php

namespace App\Filament\Resources\MentorPayouts\Pages;

use App\Filament\Resources\MentorPayouts\Actions\MentorPayoutActions;
use App\Filament\Resources\MentorPayouts\MentorPayoutResource;
use Filament\Resources\Pages\ViewRecord;

class ViewMentorPayout extends ViewRecord
{
    protected static string $resource = MentorPayoutResource::class;

    protected function getHeaderActions(): array
    {
        return MentorPayoutActions::all();
    }
}
