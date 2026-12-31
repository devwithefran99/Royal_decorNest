<?php

namespace App\Models;

use App\Enums\CourierStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReturnReason;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A sale from any channel. Create it and move it between steps only through OrderService. */
class Order extends Model
{
    /** What toCustomerArray() reads. */
    public const FOR_CUSTOMER = ['items', 'returns'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'is_manual' => 'boolean',
            'placed_signed_in' => 'boolean',
            'confirmed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'advance' => 'integer',
            'advance_method' => PaymentMethod::class,
            'advance_at' => 'datetime',
            'exchange_credit' => 'integer',
            'courier_claimed_at' => 'datetime',
            'courier_checked_at' => 'datetime',
            'courier_cod' => 'integer',
            'courier_paid' => 'integer',
        ];
    }

    /** What the rider takes from the customer. Nobody pays for what they gave back at the door. */
    public function toCollect(): int
    {
        return max(0, $this->total - $this->returnedValue() - $this->advance - $this->exchange_credit);
    }

    public function returnedValue(): int
    {
        return (int) $this->returns->sum('goods_value');
    }

    public function isPartReturned(): bool
    {
        return $this->status === OrderStatus::Delivered && $this->returns->isNotEmpty();
    }

    /** Sent, but Steadfast has not said yet that it has the parcel. */
    public function isBeingSent(): bool
    {
        return $this->courier_claimed_at !== null && $this->courier_status === null;
    }

    /** Steadfast brings it, so Steadfast says when it is delivered. */
    public function isWithCourier(): bool
    {
        return $this->courier_status !== null;
    }

    /** Null also for a word Steadfast added later; courierLabel() still shows that one. */
    public function courierState(): ?CourierStatus
    {
        return CourierStatus::tryFrom((string) $this->courier_status);
    }

    public function courierLabel(): string
    {
        return $this->courierState()?->getLabel() ?? Str::headline((string) $this->courier_status);
    }

    public function scopeWithCourier(Builder $query): void
    {
        $query->whereNotNull('courier_claimed_at');
    }

    /** Steadfast is bringing products back, and staff did not write down yet what came. */
    public function scopeComingBack(Builder $query): void
    {
        $query->where('status', OrderStatus::Shipped)->whereIn('courier_status', CourierStatus::comingBack());
    }

    /** Delivered by Steadfast, and the money has not reached the shop. */
    public function scopeWaitingForMoney(Builder $query): void
    {
        $query->where('status', OrderStatus::Delivered)->whereNotNull('courier_id')->where('courier_cod', '>', 0)
            ->whereDoesntHave('courierPayment', fn (Builder $query) => $query->whereNotNull('paid_at'));
    }

    /** Steadfast paid something else than the order says. The sum is the same as in toCollect(). */
    public function scopePaidDifferently(Builder $query): void
    {
        $query->where('status', OrderStatus::Delivered)->whereNotNull('courier_paid')
            ->whereRaw('courier_paid <> total - advance - exchange_credit - (SELECT COALESCE(SUM(goods_value), 0) FROM order_returns WHERE order_returns.order_id = orders.id)');
    }

    /** The customer refused it or was not reached. A broken or wrong product is our own fault. */
    public function scopeNotTaken(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where('status', OrderStatus::Returned)
                ->whereDoesntHave('returns', fn (Builder $query) => $query->whereIn('reason', [ReturnReason::Damaged, ReturnReason::WrongItem])))
            ->orWhere(fn (Builder $query) => $query->where('status', OrderStatus::Shipped)->where('courier_status', CourierStatus::Cancelled)));
    }

    /** For pastDeliveries() in a list, so not every row asks the database. */
    public function scopeWithPastDeliveries(Builder $query): void
    {
        $query->withCount([
            'sameNumber as past_taken' => fn (Builder $query) => $query->where('status', OrderStatus::Delivered),
            'sameNumber as past_not_taken' => fn (Builder $query) => $query->notTaken(),
        ]);
    }

    /**
     * What this mobile number did with its other parcels, for staff only. Null when there were none.
     *
     * @return array{text: string, risky: bool}|null
     */
    public function pastDeliveries(): ?array
    {
        if (! array_key_exists('past_taken', $this->attributes)) {
            $others = fn (): HasMany => $this->sameNumber()->whereKeyNot($this->id);
            $this->attributes['past_taken'] = $this->customer_phone ? $others()->where('status', OrderStatus::Delivered)->count() : 0;
            $this->attributes['past_not_taken'] = $this->customer_phone ? $others()->notTaken()->count() : 0;
            $this->syncOriginalAttributes(['past_taken', 'past_not_taken']);
        }

        $taken = (int) $this->attributes['past_taken'];
        $not = (int) $this->attributes['past_not_taken'];

        return $taken + $not === 0 ? null : [
            'text' => "Before: {$taken} taken, {$not} not taken",
            'risky' => $not >= 2 || ($not === 1 && $taken === 0),
        ];
    }

    /** What the website may show about an order. Never a name, address, phone, note or transaction number. */
    public function toCustomerArray(): array
    {
        return [
            'number' => $this->number,
            'status' => $this->status->value,
            'placed_at' => $this->created_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'items' => $this->items->map(fn (OrderItem $item): array => [
                'name' => $item->product_name,
                'option' => $item->variant_name,
                'quantity' => $item->quantity,
                'total' => $item->lineTotal(),
            ]),
            'subtotal' => $this->subtotal,
            'delivery_charge' => $this->delivery_charge,
            'discount' => $this->discount,
            'total' => $this->total,
            'advance' => $this->advance,
            'exchange_credit' => $this->exchange_credit,
            'returned' => $this->returnedValue(),
            'to_collect' => $this->toCollect(),
            'courier' => $this->status === OrderStatus::Shipped && $this->isWithCourier()
                ? ['state' => $this->courierState()?->forCustomer() ?? 'moving', 'code' => $this->courier_code]
                : null,
        ];
    }

    /** For a visitor: both the order number and the mobile number must be right. */
    public static function findForCustomer(string $number, string $phone): ?self
    {
        $number = self::cleanNumber($number);
        $phone = Phone::normalize($phone);

        return $number && $phone ? self::where('number', $number)->where('customer_phone', $phone)->first() : null;
    }

    /** "#rd ১০০০১" or "10001" → "RD10001", or null when it cannot be an order number. */
    private static function cleanNumber(string $value): ?string
    {
        $value = strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);

        return preg_match('/^(?:RD)?(\d+)$/', strtoupper(preg_replace('/[\s#\-]/', '', $value)), $found) ? "RD{$found[1]}" : null;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest('id');
    }

    public function courierPayment(): BelongsTo
    {
        return $this->belongsTo(CourierPayment::class);
    }

    /** Every order with this mobile number, also this one. */
    public function sameNumber(): HasMany
    {
        return $this->hasMany(self::class, 'customer_phone', 'customer_phone');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    /** On a replacement: the return it was sent for. */
    public function exchangeReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'exchange_return_id');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(SalesChannel::class, 'sales_channel_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** Who wrote down the advance. */
    public function advanceAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'advance_admin_id');
    }
}
