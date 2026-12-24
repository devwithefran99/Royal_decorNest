<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Stock lives on the variants (colour/size), not here. Old products are switched off, never deleted. */
class Product extends Model
{
    /** Same slugs as the website (frontend/src/data/catalog.js). */
    public const CATEGORIES = [
        'home-decor' => 'Home Decor',
        'kitchen' => 'Kitchen Delights',
        'gifts' => 'Gifts',
    ];

    /** Also the same slugs as the website. */
    public const SUBCATEGORIES = [
        'home-decor' => [
            'table-lamp' => 'Table Lamp',
            'candle-stand' => 'Candle Stand',
            'vase' => 'Vases',
            'wall-decor' => 'Wall Decor',
            'showpiece' => 'Showpieces',
        ],
        'kitchen' => [
            'cooker' => 'Cooker',
            'spoon' => 'Spoon & Cutlery',
            'blender' => 'Blender',
            'masala-jar' => 'Masala Jar',
            'serveware' => 'Dinner & Serveware',
        ],
        'gifts' => [
            'gift-hamper' => 'Gift Hamper',
            'scented-candle' => 'Scented Candles',
            'couple-gift' => 'Couple Gifts',
            'home-gift' => 'Home Gifts',
            'corporate-gift' => 'Corporate Gifts',
        ],
    ];

    public const BEST_SELLER = 'best_seller';

    public const NEW_ARRIVAL = 'new_arrival';

    public const PERCENT = 'percent';

    public const AMOUNT = 'amount';

    protected $fillable = [
        'name', 'code', 'category', 'subcategory', 'description', 'buy_price', 'price',
        'image', 'gallery', 'is_active', 'home_section',
        'discount_type', 'discount_value', 'discount_starts_on', 'discount_ends_on',
    ];

    /** Only the super admin may see it, so it never goes out with the other data. */
    protected $hidden = ['buy_price'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'gallery' => 'array',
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

        // No code given: P0001, P0002… The slug is the website address; it stays when the name changes.
        static::created(function (Product $product): void {
            $product->code = $product->code ?: 'P'.str_pad((string) $product->id, 4, '0', STR_PAD_LEFT);
            $product->slug = $product->newSlug();
            $product->saveQuietly();
        });
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** From the name, with the code added when the name gives nothing or is already used. */
    private function newSlug(): string
    {
        $slug = Str::slug($this->name);

        return $slug === '' || self::where('slug', $slug)->exists() ? Str::slug("{$slug} {$this->code}") : $slug;
    }

    /** Main photo first. @return array<string> */
    public function photoUrls(): array
    {
        return array_map(
            fn (string $path): string => "/storage/{$path}",
            array_values(array_filter([$this->image, ...($this->gallery ?? [])])),
        );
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
