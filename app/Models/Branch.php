<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $mentor_id
 * @property string $name
 * @property bool $is_central
 * @property string $address
 * @property string $lat
 * @property string $lng
 * @property int $capacity
 * @property string|null $schedule_note
 * @property array<int, string>|null $photos
 * @property string $status
 * @property string|null $rejection_reason
 * @property CarbonInterface|null $agreement_accepted_at
 * @property CarbonInterface|null $purple_verified_at
 * @property int|null $verified_by
 */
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

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return HasMany<BranchClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }
}
