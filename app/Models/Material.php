<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $package_id
 * @property string $grade_level
 * @property string $title
 * @property string|null $file_path
 * @property string|null $content
 * @property bool $is_published
 */
class Material extends Model
{
    protected $fillable = [
        'package_id',
        'grade_level',
        'title',
        'file_path',
        'content',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
