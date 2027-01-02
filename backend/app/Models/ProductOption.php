<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A colour or size staff can choose for a product. Products store its name, so a
 * new name is copied to them. Orders keep the name they were made with.
 */
class ProductOption extends Model
{
    /** The types are also the column names on product_variants. */
    public const COLOR = 'color';

    public const SIZE = 'size';

    protected $fillable = ['type', 'name', 'is_active', 'sort'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (ProductOption $option): void {
            $option->sort ??= (int) self::where('type', $option->type)->max('sort') + 1;
        });

        static::updated(function (ProductOption $option): void {
            if ($option->wasChanged('name')) {
                ProductVariant::where($option->type, $option->getOriginal('name'))->update([$option->type => $option->name]);
            }
        });

        // Products would be left with a name that is not in the list; it can be switched off instead
        static::deleting(fn (ProductOption $option): ?bool => $option->isUsed() ? false : null);
    }

    /** The new name and the products that use it change together, or not at all. */
    public function save(array $options = []): bool
    {
        return DB::transaction(fn (): bool => parent::save($options));
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = trim((string) $value);
    }

    /** Also by products that are not for sale. */
    public function isUsed(): bool
    {
        return ProductVariant::where($this->type, $this->name)->exists();
    }

    /** "gold" and "Gold" are the same name. */
    public function scopeNamed(Builder $query, string $type, string $name): void
    {
        $query->where('type', $type)->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))]);
    }

    /**
     * For the select boxes on a product. One that is switched off is only there when the product already has it.
     *
     * @param  array<string>  $current  what the product has
     * @return array<string, string>
     */
    public static function options(string $type, array $current = []): array
    {
        return self::where('type', $type)
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('name', $current))
            ->orderBy('sort')->orderBy('id')
            ->pluck('name', 'name')
            ->all();
    }
}
