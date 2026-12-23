<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $data['author_id'] = $user->id;
        }

        $title = isset($data['title']) && is_string($data['title']) ? $data['title'] : 'artikel';
        $slug = isset($data['slug']) && is_string($data['slug']) ? $data['slug'] : null;

        $data['slug'] = Post::resolveUniqueSlug($slug, $title);

        if (($data['status'] ?? null) === 'published' && blank($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
