<?php

namespace App\Filament\Resources\FaqTestimonials\Pages;

use App\Filament\Resources\FaqTestimonials\FaqTestimonialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFaqTestimonials extends ListRecords
{
    protected static string $resource = FaqTestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
