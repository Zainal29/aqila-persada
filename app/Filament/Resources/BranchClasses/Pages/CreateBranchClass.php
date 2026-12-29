<?php

namespace App\Filament\Resources\BranchClasses\Pages;

use App\Filament\Resources\BranchClasses\BranchClassResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBranchClass extends CreateRecord
{
    protected static string $resource = BranchClassResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['seats_taken'] = 0;
        $data['status'] = 'pending';

        return $data;
    }
}
