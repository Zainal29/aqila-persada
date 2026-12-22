<?php

namespace App\Filament\Resources\MentorProfiles\Pages;

use App\Filament\Resources\MentorProfiles\Actions\MentorVerificationActions;
use App\Filament\Resources\MentorProfiles\MentorProfileResource;
use Filament\Resources\Pages\ViewRecord;

class ViewMentorProfile extends ViewRecord
{
    protected static string $resource = MentorProfileResource::class;

    protected function getHeaderActions(): array
    {
        return MentorVerificationActions::all();
    }
}
