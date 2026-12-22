<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorPayout extends Model
{
    protected $fillable = [
        'mentor_id',
        'class_session_id',
        'branch_id',
        'payout_type',
        'amount',
        'status',
        'hold_reason',
        'transfer_proof_path',
        'processed_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}
