<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $content
 * @property array<string, mixed>|null $meta_json
 * @property bool $is_published
 * @property int|null $updated_by
 */
class SitePage extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'content',
        'meta_json',
        'is_published',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'is_published' => 'boolean',
            'updated_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public static function resolveUniqueSlug(?string $slug, string $fallbackTitle, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $slug) !== '' ? (string) $slug : $fallbackTitle);
        $base = $base !== '' ? $base : 'halaman';
        $candidate = $base;
        $counter = 2;

        while (self::slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private static function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = self::query()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
