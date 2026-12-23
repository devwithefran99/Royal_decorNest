<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['product_variant_id', 'product_name', 'variant_name', 'unit_price', 'buy_price', 'quantity'];

    /** Like on the product: for the super admin only. */
    protected $hidden = ['buy_price'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function lineTotal(): int
    {
        return $this->unit_price * $this->quantity;
    }
}
