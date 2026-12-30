<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A code for a discount on the products of a website order, never on the delivery charge. */
class Coupon extends Model
{
    public const PERCENT = 'percent';

    public const AMOUNT = 'amount';

    protected $fillable = [
        'code', 'type', 'value', 'min_subtotal',
        'starts_on', 'ends_on', 'usage_limit', 'once_per_customer', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_subtotal' => 'integer',
            'usage_limit' => 'integer',
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'once_per_customer' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon): void {
            $coupon->code = self::cleanCode($coupon->code);
        });
    }

    /** " eid ২০ " → "EID20", however the customer types it. */
    public static function cleanCode(?string $code): string
    {
        $code = strtr((string) $code, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);

        return mb_strtoupper(preg_replace('/\s+/u', '', $code) ?? '');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Orders that used it up. A cancelled order gives its use back. */
    public function uses(): HasMany
    {
        return $this->orders()->where('status', '!=', OrderStatus::Cancelled);
    }

    /** Taka off. The website works it out the same way (frontend/src/lib/coupon.js). */
    public function discountFor(int $subtotal): int
    {
        if ($subtotal < (int) $this->min_subtotal) {
            return 0;
        }

        $off = $this->type === self::PERCENT ? intdiv($subtotal * $this->value, 100) : $this->value;

        return min($off, $subtotal);
    }

    /** Refuses a code that cannot be used today by anyone. Dates are days in Dhaka, the last day included. */
    public function assertUsable(): void
    {
        $today = now('Asia/Dhaka')->toDateString();

        if (! $this->is_active || $this->starts_on?->toDateString() > $today) {
            throw CheckoutException::coupon('invalid');
        }
        if ($this->hasEnded()) {
            throw CheckoutException::coupon('expired');
        }
        if ($this->isUsedUp()) {
            throw CheckoutException::coupon('used_up');
        }
    }

    /** Refuses an order this coupon is not for: too small, or the customer already used it. */
    public function assertFits(int $subtotal, string $phone, ?Customer $customer): void
    {
        if ($subtotal < (int) $this->min_subtotal) {
            throw CheckoutException::coupon('min');
        }

        $used = $this->once_per_customer && $this->uses()
            ->where(fn (Builder $query) => $query
                ->where('customer_phone', $phone)
                ->when($customer, fn (Builder $q) => $q->orWhere('customer_id', $customer->id)))
            ->exists();

        if ($used) {
            throw CheckoutException::coupon('already_used');
        }
    }

    public function hasEnded(): bool
    {
        return $this->ends_on !== null && $this->ends_on->toDateString() < now('Asia/Dhaka')->toDateString();
    }

    /** The admin list loads `uses_count` for all rows at once; elsewhere it is counted now. */
    public function isUsedUp(): bool
    {
        return $this->usage_limit !== null && ($this->uses_count ?? $this->uses()->count()) >= $this->usage_limit;
    }

    /** "10% off" or "৳150 off". */
    public function label(): string
    {
        return $this->type === self::PERCENT
            ? "{$this->value}% off"
            : '৳'.number_format($this->value).' off';
    }
}
