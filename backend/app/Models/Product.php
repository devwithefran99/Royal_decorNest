<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Stock lives on the variants (colour/size), not here. Old products are switched off, never deleted. */
class Product extends Model
{
    /** Same slugs as the website (frontend/src/data/catalog.js). */
    public const CATEGORIES = [
        'home-decor' => 'Home Decor',
        'kitchen' => 'Kitchen Delights',
        'gifts' => 'Gifts',
    ];

    public const PERCENT = 'percent';

    public const AMOUNT = 'amount';

    protected $fillable = [
        'name', 'code', 'category', 'buy_price', 'price', 'image', 'is_active',
        'discount_type', 'discount_value', 'discount_starts_on', 'discount_ends_on',
    ];

    /** Only the super admin may see it, so it never goes out with the other data. */
    protected $hidden = ['buy_price'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'buy_price' => 'integer',
            'price' => 'integer',
            'discount_value' => 'integer',
            'discount_starts_on' => 'date:Y-m-d',
            'discount_ends_on' => 'date:Y-m-d',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (! $product->discount_type) {
                $product->fill(['discount_type' => null, 'discount_value' => null, 'discount_starts_on' => null, 'discount_ends_on' => null]);
            }
        });

        // No code given: P0001, P0002…
        static::created(function (Product $product): void {
            if (blank($product->code)) {
                $product->updateQuietly(['code' => 'P'.str_pad((string) $product->id, 4, '0', STR_PAD_LEFT)]);
            }
        });
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** What the customer pays today. */
    public function sellingPrice(): int
    {
        return $this->hasActiveDiscount() ? $this->discountedPrice() : (int) $this->price;
    }

    /** The price during the offer, whether or not it is running today. */
    public function discountedPrice(): int
    {
        $price = (int) $this->price;
        $off = (int) $this->discount_value;

        return match ($this->discount_type) {
            self::PERCENT => max(1, (int) round($price * (100 - $off) / 100)),
            self::AMOUNT => max(1, $price - $off),
            default => $price,
        };
    }

    /** Dates are days in Dhaka. The offer still runs on its last day. */
    public function hasActiveDiscount(): bool
    {
        $today = now('Asia/Dhaka')->toDateString();

        return $this->discount_type
            && $this->discount_value > 0
            && (! $this->discount_starts_on || $this->discount_starts_on->toDateString() <= $today)
            && (! $this->discount_ends_on || $this->discount_ends_on->toDateString() >= $today);
    }

    /** For sale with a discount today: the same rule as hasActiveDiscount(). */
    public function scopeOnOffer(Builder $query): void
    {
        $today = now('Asia/Dhaka')->toDateString();

        $query->where('is_active', true)
            ->whereNotNull('discount_type')
            ->where('discount_value', '>', 0)
            ->where(fn (Builder $q) => $q->whereNull('discount_starts_on')->orWhereDate('discount_starts_on', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('discount_ends_on')->orWhereDate('discount_ends_on', '>=', $today));
    }

    /** For sale, but a colour or size is finished or running low. */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereHas('variants', fn (Builder $q) => $q->whereColumn('stock', '<=', 'low_stock_at'));
    }

    /** "10% off" or "৳150 off". */
    public function discountLabel(): ?string
    {
        return match ($this->discount_type) {
            self::PERCENT => "{$this->discount_value}% off",
            self::AMOUNT => '৳'.number_format($this->discount_value).' off',
            default => null,
        };
    }
}
