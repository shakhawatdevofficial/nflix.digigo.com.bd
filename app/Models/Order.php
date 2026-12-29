<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'email',
    'phone',
    'coupon_id',
    'coupon_code',
    'account_id',
    'status',
    'auto_deliver',
    'delivered_at',
    'delivery_failed_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'auto_deliver' => 'boolean',
            'delivered_at' => 'datetime',
            'delivery_failed_at' => 'datetime',
        ];
    }

    /**
     * Get the coupon used for this order.
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Get the account delivered for this order.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Limit the query to orders whose account has not reached the customer yet.
     */
    public function scopeNotDelivered(Builder $query): void
    {
        $query->where('status', 'processing');
    }

    /**
     * Get the reason why the account has not reached the customer yet.
     */
    public function deliveryState(): string
    {
        return match (true) {
            $this->account_id === null => 'No Account Available',
            $this->delivery_failed_at !== null => 'Email Failed',
            default => 'Sending Email',
        };
    }
}
