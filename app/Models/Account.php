<?php

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['lot_number', 'userid', 'password', 'expires_at', 'status'])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    /**
     * Timezone in which admins enter and read expiry times. Values are stored in UTC.
     */
    public const DISPLAY_TIMEZONE = 'Asia/Dhaka';

    /**
     * Hours an account must still be valid for to be delivered to a customer.
     */
    public const MIN_DELIVERY_HOURS = 2;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Limit the query to accounts that can be delivered, oldest lot first.
     */
    public function scopeDeliverable(Builder $query): void
    {
        $query->where('status', 'unused')
            ->where('expires_at', '>=', now()->addHours(self::MIN_DELIVERY_HOURS))
            ->orderBy('lot_number')
            ->orderBy('expires_at')
            ->orderBy('id');
    }

    /**
     * Determine whether the account is still valid long enough to be delivered.
     */
    public function isValidForDelivery(): bool
    {
        return $this->expires_at->gte(now()->addHours(self::MIN_DELIVERY_HOURS));
    }

    /**
     * Get the number for the next lot, one higher than the latest lot.
     */
    public static function nextLotNumber(): int
    {
        return (int) static::max('lot_number') + 1;
    }

    /**
     * Get the expiry time formatted in the admin display timezone.
     */
    public function formattedExpiry(string $format): string
    {
        return $this->expires_at->copy()->timezone(self::DISPLAY_TIMEZONE)->format($format);
    }
}
