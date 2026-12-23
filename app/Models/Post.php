<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $author_id
 * @property string|null $category
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $thumbnail_path
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string $status
 * @property CarbonInterface|null $published_at
 */
class Post extends Model
{
    protected $fillable = [
        'author_id',
        'category',
        'title',
        'slug',
        'excerpt',
        'body',
        'thumbnail_path',
        'seo_title',
        'seo_description',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'author_id' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $now = now();

        $query
            ->where('status', 'published')
            ->where(function (Builder $subQuery) use ($now): void {
                $subQuery
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', $now);
            });
    }

    public static function resolveUniqueSlug(?string $slug, string $fallbackTitle, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $slug) !== '' ? (string) $slug : $fallbackTitle);
        $base = $base !== '' ? $base : 'artikel';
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
