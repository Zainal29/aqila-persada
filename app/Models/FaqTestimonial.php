<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $type
 * @property string $title_or_author
 * @property string|null $role_label
 * @property string $content
 * @property int|null $rating
 * @property int $sort_order
 * @property bool $is_published
 */
class FaqTestimonial extends Model
{
    protected $table = 'faqs_testimonials';

    protected $fillable = [
        'type',
        'title_or_author',
        'role_label',
        'content',
        'rating',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }
}
