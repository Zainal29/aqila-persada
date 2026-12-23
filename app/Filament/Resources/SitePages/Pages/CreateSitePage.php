<?php

namespace App\Filament\Resources\SitePages\Pages;

use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\SitePage;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateSitePage extends CreateRecord
{
    protected static string $resource = SitePageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $data['updated_by'] = $user->id;
        }

        $title = isset($data['title']) && is_string($data['title']) ? $data['title'] : 'halaman';
        $slug = isset($data['slug']) && is_string($data['slug']) ? $data['slug'] : null;

        $data['slug'] = SitePage::resolveUniqueSlug($slug, $title);

        return $data;
    }
}
