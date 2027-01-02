<?php

namespace App\Models;

use App\Enums\StockReason;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One design/colour/size of a product, with its own stock and maybe its own price. Change `stock` only through StockService. */
class ProductVariant extends Model
{
    /** The website never says more than this, so the real count stays private. Also the most in one order line. */
    public const MAX_ONLINE = 20;

    protected $fillable = ['product_id', 'design', 'color', 'size', 'image', 'price', 'buy_price', 'low_stock_at', 'opening_stock'];

    /** Only the super admin may see it, so it never goes out with the other data. */
    protected $hidden = ['buy_price'];

    protected $attributes = ['design' => '', 'color' => '', 'size' => '', 'stock' => 0, 'low_stock_at' => 2];

    /** Not a column: the first count, written as an "Opening stock" movement after creating. */
    private int $openingStock = 0;

    protected function casts(): array
    {
        return ['stock' => 'integer', 'low_stock_at' => 'integer', 'price' => 'integer', 'buy_price' => 'integer'];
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

    public function setDesignAttribute(?string $value): void
    {
        $this->attributes['design'] = trim((string) $value);
    }

    public function setColorAttribute(?string $value): void
    {
        $this->attributes['color'] = trim((string) $value);
    }

    public function setSizeAttribute(?string $value): void
    {
        $this->attributes['size'] = trim((string) $value);
    }

    /** Also a deleted one: old orders still show it. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function availableOnline(): int
    {
        return min($this->stock, self::MAX_ONLINE);
    }

    /** Before any discount. */
    public function fullPrice(): int
    {
        return $this->price ?? (int) $this->product->price;
    }

    /** What the customer pays today. */
    public function sellingPrice(): int
    {
        return $this->product->hasActiveDiscount() ? $this->product->afterDiscount($this->fullPrice()) : $this->fullPrice();
    }

    /** What the shop paid. Null when not known. */
    public function cost(): ?int
    {
        return $this->buy_price ?? $this->product->buy_price;
    }

    public function photo(): ?string
    {
        return $this->image ?? $this->product->image;
    }

    /** "Design 1 / Gold / Small", or "Standard" when there is only one kind. */
    public function label(): string
    {
        return implode(' / ', array_filter([$this->design, $this->color, $this->size], filled(...))) ?: 'Standard';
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
        $query->whereHas('product', fn (Builder $q) => $q->where('is_active', true)->whereNull('deleted_at'));
    }

    public function scopeNotDeleted(Builder $query): void
    {
        $query->whereHas('product', fn (Builder $q) => $q->whereNull('deleted_at'));
    }

    /** Every word must match the product name, code, design, colour or size: "vase gold small". */
    public function scopeMatching(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('design', 'like', $like)
                ->orWhere('color', 'like', $like)
                ->orWhere('size', 'like', $like)
                ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('code', 'like', $like)));
        }
    }
}
