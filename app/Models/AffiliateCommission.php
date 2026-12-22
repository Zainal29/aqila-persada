<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $affiliate_id
 * @property int $order_id
 * @property string $base_net_profit
 * @property string $commission_amount
 * @property string $status
 * @property string|null $transfer_proof_path
 * @property int|null $processed_by
 * @property CarbonInterface|null $paid_at
 */
class AffiliateCommission extends Model
{
    protected $fillable = [
        'affiliate_id',
        'order_id',
        'base_net_profit',
        'commission_amount',
        'status',
        'transfer_proof_path',
        'processed_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'base_net_profit' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
