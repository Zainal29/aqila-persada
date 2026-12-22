<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PaymentMethod $method
 * @property string $amount
 * @property string $status
 * @property string|null $external_reference
 * @property array<string, mixed>|null $provider_payload
 * @property CarbonInterface|null $paid_at
 */
class Payment extends Model
{
    protected $fillable = [
        'invoice_id',
        'student_id',
        'method',
        'amount',
        'status',
        'external_reference',
        'provider_payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'provider_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return HasMany<ManualTransferProof, $this>
     */
    public function manualProofs(): HasMany
    {
        return $this->hasMany(ManualTransferProof::class);
    }
}
