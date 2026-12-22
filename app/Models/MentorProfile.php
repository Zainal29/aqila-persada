<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    protected function casts(): array
    {
        return [
            'home_lat' => 'decimal:7',
            'home_lng' => 'decimal:7',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): HasOne
    {
        return $this->hasOne(Branch::class, 'mentor_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'mentor_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(MentorPayout::class, 'mentor_id');
    }
}
