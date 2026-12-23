<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $ignoreId = $record instanceof Post ? $record->id : null;
        $title = isset($data['title']) && is_string($data['title']) ? $data['title'] : 'artikel';
        $slug = isset($data['slug']) && is_string($data['slug']) ? trim($data['slug']) : '';

        if ($slug === '' && $record instanceof Post) {
            $data['slug'] = $record->slug;
        } else {
            $data['slug'] = Post::resolveUniqueSlug($slug, $title, $ignoreId);
        }

        if (($data['status'] ?? null) === 'published' && blank($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
