<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function branchClasses(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
