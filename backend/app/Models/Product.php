<?php

namespace App\Models;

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

    protected $fillable = ['name', 'code', 'category', 'price', 'sale_price', 'image', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price' => 'integer', 'sale_price' => 'integer'];
    }

    protected static function booted(): void
    {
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

    public function sellingPrice(): int
    {
        return $this->sale_price ?: $this->price;
    }
}
