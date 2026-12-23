<?php

namespace App\Models;

use App\Enums\StockReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line in the stock history. Written by StockService, never edited. */
class StockMovement extends Model
{
    protected $fillable = ['product_variant_id', 'order_id', 'admin_id', 'type', 'change', 'balance_after', 'note'];

    protected function casts(): array
    {
        return ['type' => StockReason::class, 'change' => 'integer', 'balance_after' => 'integer'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
