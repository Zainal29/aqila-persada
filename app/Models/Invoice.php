<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property InvoiceStatus $status
 * @property CarbonInterface $payment_deadline_at
 * @property CarbonInterface|null $deadline_paused_at
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $expired_at
 */
class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'order_id',
        'student_id',
        'amount',
        'status',
        'payment_deadline_at',
        'deadline_paused_at',
        'paid_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'payment_deadline_at' => 'datetime',
            'deadline_paused_at' => 'datetime',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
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
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<ManualTransferProof, $this>
     */
    public function manualProofs(): HasMany
    {
        return $this->hasMany(ManualTransferProof::class);
    }

    public function isPayable(): bool
    {
        return $this->status === InvoiceStatus::Pending
            && $this->deadline_paused_at === null
            && $this->payment_deadline_at->isFuture();
    }
}
