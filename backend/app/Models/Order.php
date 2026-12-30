<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A sale from any channel. Create it and move it between steps only through OrderService. */
class Order extends Model
{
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
        ];
    }

    /** What the rider takes from the customer. */
    public function toCollect(): int
    {
        return $this->total - $this->advance;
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
            'to_collect' => $this->toCollect(),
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
