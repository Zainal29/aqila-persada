<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $branch_id
 * @property int $package_id
 * @property string $title
 * @property string $day_schedule
 * @property int $seat_capacity
 * @property int $seats_taken
 * @property string $status
 * @property string|null $rejection_reason
 * @property int|null $approved_by
 * @property CarbonInterface|null $approved_at
 */
class BranchClass extends Model
{
    protected $fillable = [
        'branch_id',
        'package_id',
        'title',
        'day_schedule',
        'seat_capacity',
        'seats_taken',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
