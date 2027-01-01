<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'reference',
    'provider',
    'transaction_id',
    'method',
    'status',
    'amount',
    'received_amount',
    'fee',
    'issue',
    'approved_at',
    'reconciled_at',
    'reconciled_by',
    'reconciliation_notes',
])]
class Payment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'approved_at' => 'datetime',
            'reconciled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function netAmount(): int
    {
        return ($this->received_amount ?? 0) - ($this->fee ?? 0);
    }
}
