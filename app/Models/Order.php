<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'student_id',
        'package_id',
        'branch_id',
        'branch_class_id',
        'mentor_id',
        'affiliate_id',
        'class_type',
        'grade_level',
        'student_address',
        'student_lat',
        'student_lng',
        'distance_km',
        'billable_km',
        'base_price',
        'distance_fee',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'total_sessions',
        'remaining_sessions',
        'status',
        'is_legacy_data',
    ];

    protected function casts(): array
    {
        return [
            'student_lat' => 'decimal:7',
            'student_lng' => 'decimal:7',
            'distance_km' => 'decimal:2',
            'base_price' => 'decimal:2',
            'distance_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'is_legacy_data' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function branchClass(): BelongsTo
    {
        return $this->belongsTo(BranchClass::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function latestInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }
}
