<?php

namespace App\Models;

use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of products on the website. Products store its slug, which is also the
 * website address, so the slug never changes when the name does.
 */
class Category extends Model
{
    /** Drawn by the website (frontend/src/lib/categoryIcons.js has the same keys). */
    public const ICONS = [
        'sparkles' => 'Sparkles',
        'lamp' => 'Lamp',
        'pot' => 'Cooking pot',
        'gift' => 'Gift',
        'utensils' => 'Fork and knife',
        'cup' => 'Cup',
        'sofa' => 'Sofa',
        'bed' => 'Bed',
        'bath' => 'Bath',
        'flower' => 'Flower',
        'candle' => 'Flame',
        'picture' => 'Picture frame',
        'clock' => 'Clock',
        'box' => 'Box',
    ];

    protected $fillable = ['name', 'tagline', 'icon', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Category $category): void {
            $category->slug = UniqueSlug::make($category->name, 'category', self::query());
            $category->sort ??= (int) self::max('sort') + 1;
        });

        // Products would be left without their category; it can be hidden instead
        static::deleting(fn (Category $category): ?bool => $category->products()->exists() ? false : null);
    }

    public function subcategories(): HasMany
    {
        return $this->hasMany(Subcategory::class)->orderBy('sort')->orderBy('id');
    }

    /** All of them, also those not for sale. */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category', 'slug');
    }

    /** For the admin's select boxes. Hidden ones too, so their products can still be edited. @return array<string, string> */
    public static function options(): array
    {
        return self::orderBy('sort')->orderBy('id')->get()
            ->mapWithKeys(fn (Category $category): array => [$category->slug => $category->name.($category->is_active ? '' : ' (hidden)')])
            ->all();
    }
}
