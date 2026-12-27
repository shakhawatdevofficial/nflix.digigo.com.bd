<?php

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
