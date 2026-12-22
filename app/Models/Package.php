<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property string $slug
 * @property string $class_type
 * @property string $grade_level
 * @property int $session_count
 * @property int $duration_minutes
 * @property int|null $quota_per_class
 * @property string $price
 * @property string|null $image_path
 * @property string|null $description
 * @property bool $is_active
 */
class Package extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'class_type',
        'grade_level',
        'session_count',
        'duration_minutes',
        'quota_per_class',
        'price',
        'image_path',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<BranchClass, $this>
     */
    public function branchClasses(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
