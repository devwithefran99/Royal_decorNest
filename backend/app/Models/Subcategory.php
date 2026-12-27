<?php

namespace App\Models;

use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A type inside a category, such as Vases. Called "Type" in the admin. */
class Subcategory extends Model
{
    protected $fillable = ['name', 'sort'];

    protected static function booted(): void
    {
        static::creating(function (Subcategory $type): void {
            $type->slug = UniqueSlug::make($type->name, 'type', self::where('category_id', $type->category_id));
        });

        static::deleting(fn (Subcategory $type): ?bool => $type->isUsed() ? false : null);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function isUsed(): bool
    {
        return Product::where('category', $this->category->slug)->where('subcategory', $this->slug)->exists();
    }

    /** The types of one category. @return array<string, string> */
    public static function options(?string $category): array
    {
        return self::whereRelation('category', 'slug', $category)->orderBy('sort')->orderBy('id')->pluck('name', 'slug')->all();
    }
}
