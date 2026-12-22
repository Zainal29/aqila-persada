<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $mentor_id
 * @property int|null $class_session_id
 * @property int|null $branch_id
 * @property string $payout_type
 * @property string $amount
 * @property string $status
 * @property string|null $hold_reason
 * @property string|null $transfer_proof_path
 * @property int|null $processed_by
 * @property CarbonInterface|null $paid_at
 */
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

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
