<?php

namespace App\Models;

use App\Enums\StockReason;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One colour/size of a product, with its own stock. Change `stock` only through StockService. */
class ProductVariant extends Model
{
    /** The website never says more than this, so the real count stays private. Also the most in one order line. */
    public const MAX_ONLINE = 20;

    protected $fillable = ['product_id', 'color', 'size', 'low_stock_at', 'opening_stock'];

    protected $attributes = ['color' => '', 'size' => '', 'stock' => 0, 'low_stock_at' => 2];

    /** Not a column: the first count, written as an "Opening stock" movement after creating. */
    private int $openingStock = 0;

    protected function casts(): array
    {
        return ['stock' => 'integer', 'low_stock_at' => 'integer'];
    }

    protected static function booted(): void
    {
        static::created(function (ProductVariant $variant): void {
            if ($variant->openingStock > 0) {
                app(StockService::class)->change($variant, $variant->openingStock, StockReason::Opening);
                $variant->openingStock = 0;
            }
        });
    }

    public function setOpeningStockAttribute(mixed $value): void
    {
        $this->openingStock = max(0, (int) $value);
    }

    public function setColorAttribute(?string $value): void
    {
        $this->attributes['color'] = trim((string) $value);
    }

    public function setSizeAttribute(?string $value): void
    {
        $this->attributes['size'] = trim((string) $value);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function availableOnline(): int
    {
        return min($this->stock, self::MAX_ONLINE);
    }

    /** "Gold / Small", or "Standard" when there is only one kind. */
    public function label(): string
    {
        return implode(' / ', array_filter([$this->color, $this->size], filled(...))) ?: 'Standard';
    }

    public function fullName(): string
    {
        return "{$this->product->name} ({$this->label()})";
    }

    public function scopeOutOfStock(Builder $query): void
    {
        $query->where('stock', 0);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_at');
    }

    public function scopeOfActiveProducts(Builder $query): void
    {
        $query->whereHas('product', fn (Builder $q) => $q->where('is_active', true));
    }

    /** Every word must match the product name, code, colour or size: "vase gold small". */
    public function scopeMatching(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('color', 'like', $like)
                ->orWhere('size', 'like', $like)
                ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('code', 'like', $like)));
        }
    }
}
