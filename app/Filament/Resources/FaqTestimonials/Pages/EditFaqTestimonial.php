<?php

namespace App\Filament\Resources\FaqTestimonials\Pages;

use App\Filament\Resources\FaqTestimonials\FaqTestimonialResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFaqTestimonial extends EditRecord
{
    protected static string $resource = FaqTestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
