<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $order_code
 * @property string $class_type
 * @property string $grade_level
 * @property string $base_price
 * @property string $discount_amount
 * @property string $total_amount
 * @property string $status
 * @property bool $is_legacy_data
 */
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<BranchClass, $this>
     */
    public function branchClass(): BelongsTo
    {
        return $this->belongsTo(BranchClass::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return HasMany<ClassSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function latestInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    /**
     * @return HasOne<AffiliateCommission, $this>
     */
    public function affiliateCommission(): HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    /**
     * @return HasMany<StudentReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
