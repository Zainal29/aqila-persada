<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $fillable = [
        'mentor_id',
        'name',
        'is_central',
        'address',
        'lat',
        'lng',
        'capacity',
        'schedule_note',
        'photos',
        'status',
        'rejection_reason',
        'agreement_accepted_at',
        'purple_verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'is_central' => 'boolean',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'photos' => 'array',
            'agreement_accepted_at' => 'datetime',
            'purple_verified_at' => 'datetime',
        ];
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }
}
