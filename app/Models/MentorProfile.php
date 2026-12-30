<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $user_id
 * @property string $service_type
 * @property string|null $bio
 * @property string|null $address
 * @property string|null $home_lat
 * @property string|null $home_lng
 * @property int $service_radius_km
 * @property string|null $cv_path
 * @property string|null $certificate_path
 * @property string $status
 * @property string|null $rejection_reason
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 */
class MentorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'service_type',
        'bio',
        'address',
        'home_lat',
        'home_lng',
        'service_radius_km',
        'cv_path',
        'certificate_path',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected $hidden = [
        'home_lat',
        'home_lng',
    ];

    protected function casts(): array
    {
        return [
            'home_lat' => 'decimal:7',
            'home_lng' => 'decimal:7',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<Branch, $this>
     */
    public function branch(): HasOne
    {
        return $this->hasOne(Branch::class, 'mentor_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'mentor_id');
    }

    /**
     * @return HasMany<MentorPayout, $this>
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(MentorPayout::class, 'mentor_id');
    }
}
