<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $fillable = ['product_variant_id', 'product_name', 'variant_name', 'image', 'unit_price', 'buy_price', 'quantity'];

    /** Like on the product: for the super admin only. */
    protected $hidden = ['buy_price'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class);
    }

    /** Pieces the customer still has. */
    public function notReturned(): int
    {
        return $this->quantity - (int) $this->returnItems->sum('quantity');
    }

    /** As it was when ordered. Older orders did not keep it, so they show today's. */
    public function photo(): ?string
    {
        return $this->image ?? $this->variant?->photo();
    }

    public function lineTotal(): int
    {
        return $this->unit_price * $this->quantity;
    }
}
