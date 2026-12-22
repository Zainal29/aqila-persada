<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $user_id
 * @property string $referral_code
 * @property string $bank_name
 * @property string $bank_account_number
 * @property string $bank_account_name
 * @property string $status
 * @property string|null $rejection_reason
 * @property bool $duplicate_account_flag
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 */
class Affiliate extends Model
{
    protected $fillable = [
        'user_id',
        'referral_code',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'status',
        'rejection_reason',
        'duplicate_account_flag',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'duplicate_account_flag' => 'boolean',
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
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<AffiliateCommission, $this>
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }
}
