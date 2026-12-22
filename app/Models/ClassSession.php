<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}
