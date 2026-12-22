<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $order_id
 * @property int|null $mentor_id
 * @property int|null $branch_class_id
 * @property int $session_number
 * @property CarbonInterface $scheduled_at
 * @property string $mentor_response
 * @property string $status
 * @property bool|null $student_present
 * @property string|null $no_show_photo_path
 * @property bool $early_finish_approved_by_parent
 * @property CarbonInterface|null $departed_at
 * @property CarbonInterface|null $arrived_at
 * @property string|null $arrived_lat
 * @property string|null $arrived_lng
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $ended_at
 * @property int|null $actual_minutes
 * @property bool $duration_flagged
 * @property string|null $attendance_note
 */
class ClassSession extends Model
{
    protected $fillable = [
        'order_id',
        'mentor_id',
        'branch_class_id',
        'session_number',
        'scheduled_at',
        'mentor_response',
        'status',
        'student_present',
        'no_show_photo_path',
        'early_finish_approved_by_parent',
        'departed_at',
        'arrived_at',
        'arrived_lat',
        'arrived_lng',
        'started_at',
        'ended_at',
        'actual_minutes',
        'duration_flagged',
        'attendance_note',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'student_present' => 'boolean',
            'early_finish_approved_by_parent' => 'boolean',
            'departed_at' => 'datetime',
            'arrived_at' => 'datetime',
            'arrived_lat' => 'decimal:7',
            'arrived_lng' => 'decimal:7',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_flagged' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return HasMany<SessionTracking, $this>
     */
    public function trackings(): HasMany
    {
        return $this->hasMany(SessionTracking::class);
    }
}
