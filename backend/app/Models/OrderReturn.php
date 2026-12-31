<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Products the customer gave back to the rider. Write it only through ReturnService. */
class OrderReturn extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reason' => ReturnReason::class, 'wants' => ReturnWish::class, 'goods_value' => 'integer', 'credit' => 'integer'];
    }

    /** The order sent instead, unless it was cancelled. */
    public function replacement(): ?Order
    {
        return $this->exchangeOrders->first(fn (Order $order): bool => $order->status !== OrderStatus::Cancelled);
    }

    /** The customer wants an exchange and it was not made yet. A cancelled replacement makes it wait again. */
    public function waitsForReplacement(): bool
    {
        return $this->wants === ReturnWish::Exchange && ! $this->replacement();
    }

    /** What the customer paid before and did not use yet, such as an advance. */
    public function creditLeft(): int
    {
        return max(0, $this->credit - (int) $this->replacement()?->exchange_credit);
    }

    /** The same as waitsForReplacement(), for lists and counts. */
    public function scopeWaiting(Builder $query): void
    {
        $query->where('wants', ReturnWish::Exchange)->whereDoesntHave('exchangeOrders', self::notCancelled(...));
    }

    public function scopeSettled(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->where('wants', ReturnWish::ReturnOnly)->orWhereHas('exchangeOrders', self::notCancelled(...)));
    }

    private static function notCancelled(Builder $query): void
    {
        $query->where('status', '!=', OrderStatus::Cancelled);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class);
    }

    public function exchangeOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'exchange_return_id')->latest('id');
    }
}
