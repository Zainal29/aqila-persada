<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $class_session_id
 * @property int $mentor_id
 * @property string $lat
 * @property string $lng
 * @property bool $is_out_of_radius
 * @property CarbonInterface $recorded_at
 * @property CarbonInterface|null $created_at
 */
class SessionTracking extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'class_session_id',
        'mentor_id',
        'lat',
        'lng',
        'is_out_of_radius',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'is_out_of_radius' => 'boolean',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}
