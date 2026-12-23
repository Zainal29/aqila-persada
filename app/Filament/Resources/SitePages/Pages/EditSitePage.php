<?php

namespace App\Filament\Resources\SitePages\Pages;

use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\SitePage;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

class EditSitePage extends EditRecord
{
    protected static string $resource = SitePageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $data['updated_by'] = $user->id;
        }

        $record = $this->getRecord();
        $ignoreId = $record instanceof SitePage ? $record->id : null;
        $title = isset($data['title']) && is_string($data['title']) ? $data['title'] : 'halaman';
        $slug = isset($data['slug']) && is_string($data['slug']) ? trim($data['slug']) : '';

        if ($slug === '' && $record instanceof SitePage) {
            $data['slug'] = $record->slug;
        } else {
            $data['slug'] = SitePage::resolveUniqueSlug($slug, $title, $ignoreId);
        }

        return $data;
    }
}
