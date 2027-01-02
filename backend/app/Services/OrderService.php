<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockReason;
use App\Exceptions\CheckoutException;
use App\Exceptions\ShopRuleException;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Models\StockMovement;
use App\Support\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates orders and moves them between steps. Confirming takes the stock;
 * cancelling puts it back. Returns are in ReturnService. Each step locks the order and checks
 * where it is now, so a double tap never counts stock twice.
 */
class OrderService
{
    /** Website delivery charge by zone. The website shows the same (frontend/src/lib/delivery.js). */
    public const DELIVERY = ['inside' => 80, 'suburb' => 100, 'outside' => 150];

    public const ZONES = ['inside' => 'Dhaka city', 'suburb' => 'Dhaka suburbs', 'outside' => 'Other districts'];

    /** Thanas in Dhaka district, but outside the city. The website has the same list (frontend/src/lib/thanas.js). */
    public const SUBURBS = ['Savar', 'Ashulia', 'Keraniganj', 'Dhamrai', 'Dohar', 'Nawabganj'];

    /** Above this total we ask for an advance. The website's terms say the same (frontend/src/data/legal.js). */
    public const ADVANCE_OVER = 5000;

    /** The whole address, with area and district. Steadfast takes no more. The website has the same (frontend/src/pages/Checkout.jsx). */
    public const ADDRESS_MAX = 250;

    public function __construct(private StockService $stock) {}

    /**
     * An order typed in by staff. A shop sale is always confirmed at once, and
     * like any other order it is Delivered only when staff say so.
     *
     * A replacement is made for a return: what the customer paid before pays for it first.
     *
     * @param  array{sales_channel_id: int|string, items: array<array{product_variant_id: int|string, quantity: int|string, unit_price: int|string}>, customer_name?: ?string, customer_phone?: ?string, address?: ?string, zone?: ?string, delivery_charge?: int|string|null, discount?: int|string|null, advance?: int|string|null, advance_method?: PaymentMethod|string|null, advance_trx?: ?string, note?: ?string}  $data
     */
    public function createManual(array $data, bool $confirm = true, ?OrderReturn $exchange = null): Order
    {
        return DB::transaction(function () use ($data, $confirm, $exchange): Order {
            $exchange = $exchange ? $this->lockExchange($exchange) : null;
            // A replacement may stay on the channel of its first order, also when that is the website
            $channel = $exchange && $exchange->order->sales_channel_id === (int) $data['sales_channel_id']
                ? $exchange->order->channel
                : SalesChannel::forStaff()->findOrFail($data['sales_channel_id']);
            $isShop = $channel->isShop();
            $address = $isShop ? null : ($data['address'] ?? null);
            $phone = Phone::normalize($data['customer_phone'] ?? null);

            $items = collect($data['items'])->map(function (array $item): OrderItem {
                $variant = ProductVariant::with('product')->findOrFail($item['product_variant_id']);

                if ((int) $item['quantity'] < 1) {
                    throw new ShopRuleException('Quantity must be at least 1.');
                }

                return $this->item($variant, (int) $item['quantity'], max(0, (int) $item['unit_price']));
            });

            if ($items->isEmpty()) {
                throw new ShopRuleException('Add at least one product.');
            }

            $subtotal = $items->sum(fn (OrderItem $item): int => $item->lineTotal());
            $delivery = $isShop ? 0 : max(0, (int) ($data['delivery_charge'] ?? 0));
            $discount = max(0, (int) ($data['discount'] ?? 0));

            if ($discount > $subtotal + $delivery) {
                throw new ShopRuleException('The discount is more than the total.');
            }

            $customer = $phone ? $this->customerFor($phone, $data['customer_name'] ?? null, $address) : null;

            $order = $this->save([
                'sales_channel_id' => $channel->id,
                'customer_id' => $customer?->id,
                'admin_id' => auth('admin')->id(),
                'is_manual' => true,
                'status' => OrderStatus::Pending,
                'customer_name' => ($data['customer_name'] ?? null) ?: $customer?->name,
                'customer_phone' => $phone,
                'address' => $address,
                'zone' => $isShop ? null : ($data['zone'] ?? null),
                'subtotal' => $subtotal,
                'delivery_charge' => $delivery,
                'discount' => $discount,
                'total' => $subtotal + $delivery - $discount,
                'exchange_return_id' => $exchange?->id,
                'exchange_credit' => min($exchange?->creditLeft() ?? 0, $subtotal + $delivery - $discount),
                'note' => $data['note'] ?? null,
            ], $items);

            if (! $isShop && ($advance = (int) ($data['advance'] ?? 0)) !== 0) {
                $method = $data['advance_method'] ?? null;
                $this->recordAdvance($order, $advance, is_string($method) ? PaymentMethod::from($method) : $method, $data['advance_trx'] ?? null);
            }

            if ($isShop || $confirm) {
                $this->confirm($order);
            }

            return $order;
        });
    }

    /**
     * A Cash on Delivery order from the website. It waits as Pending until staff
     * confirm it, and only then takes stock. Prices always come from the shop,
     * never from the browser.
     *
     * @param  array{checkout_key: string, items: array<array{variant_id: int|string, quantity: int|string}>, expected_total: int|string, name: string, phone: string, district: string, area: string, address: string, zone: string, note?: ?string, coupon_code?: ?string}  $data
     */
    public function createFromWebsite(array $data, ?Customer $customer = null): Order
    {
        // The same checkout sent again (double tap, lost connection): give back its order
        $sent = fn (): ?Order => Order::where('checkout_key', $data['checkout_key'])->first();

        if ($order = $sent()) {
            return $order;
        }

        $items = $this->websiteItems($data['items']);
        $subtotal = $items->sum(fn (OrderItem $item): int => $item->lineTotal());
        // Every other district is outside. In Dhaka a known suburb is never the city;
        // for the rest the website says which one it is.
        $zone = match (true) {
            $data['district'] !== 'Dhaka' => 'outside',
            in_array(mb_strtolower(trim($data['area'])), array_map(mb_strtolower(...), self::SUBURBS), true) => 'suburb',
            $data['zone'] === 'inside' => 'inside',
            default => 'suburb',
        };
        $delivery = self::DELIVERY[$zone];

        // Read before the line below links a guest: only orders placed signed in are listed in the account
        $signedIn = $customer !== null;

        // A guest is linked to the customer with this number, but never changes their details:
        // anyone can type someone else's number.
        $customer ??= Customer::where('phone', $data['phone'])->first();

        try {
            return DB::transaction(function () use ($data, $customer, $signedIn, $items, $subtotal, $delivery, $zone, $sent): Order {
                $coupon = null;

                if ($code = Coupon::cleanCode($data['coupon_code'] ?? null)) {
                    // Locked until the order is saved, so two orders cannot both take the last use
                    $coupon = Coupon::where('code', $code)->lockForUpdate()->first() ?? throw CheckoutException::coupon('invalid');

                    // The same checkout may have been saved while this one waited; its own use must not refuse it
                    if ($order = $sent()) {
                        return $order;
                    }

                    $coupon->assertUsable();
                    $coupon->assertFits($subtotal, $data['phone'], $customer);
                }

                $discount = $coupon?->discountFor($subtotal) ?? 0;
                $total = $subtotal + $delivery - $discount;

                if ($total !== (int) $data['expected_total']) {
                    throw CheckoutException::total($total);
                }

                return $this->save([
                    'checkout_key' => $data['checkout_key'],
                    'sales_channel_id' => SalesChannel::website()->id,
                    'customer_id' => $customer?->id,
                    'placed_signed_in' => $signedIn,
                    'is_manual' => false,
                    'status' => OrderStatus::Pending,
                    'customer_name' => $data['name'],
                    'customer_phone' => $data['phone'],
                    'address' => self::fullAddress($data),
                    'zone' => $zone,
                    'subtotal' => $subtotal,
                    'delivery_charge' => $delivery,
                    'discount' => $discount,
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'total' => $total,
                    'note' => $data['note'] ?? null,
                ], $items);
            });
        } catch (UniqueConstraintViolationException $e) {
            return $sent() ?? throw $e;
        }
    }

    /** @param array{address: string, area: string, district: string} $data */
    public static function fullAddress(array $data): string
    {
        return "{$data['address']}, {$data['area']}, {$data['district']}";
    }

    public function confirm(Order $order): void
    {
        $this->move($order, [OrderStatus::Pending], OrderStatus::Confirmed, function (Order $order): void {
            $this->moveStock($order, -1, StockReason::Sale);
            $order->confirmed_at = now();
        });
    }

    public function ship(Order $order): void
    {
        $this->move($order, [OrderStatus::Confirmed], OrderStatus::Shipped);
    }

    public function deliver(Order $order): void
    {
        $this->move($order, [OrderStatus::Confirmed, OrderStatus::Shipped], OrderStatus::Delivered, function (Order $order): void {
            $order->delivered_at = now();
        });
    }

    /** Writes down the advance, or corrects it. An amount of 0 removes it. */
    public function recordAdvance(Order $order, int $amount, ?PaymentMethod $method = null, ?string $trx = null): void
    {
        DB::transaction(function () use ($order, $amount, $method, $trx): void {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, OrderStatus::open(), true)) {
                throw new ShopRuleException("Order {$locked->number} is already {$locked->status->getLabel()}.");
            }
            $this->notWhileSending($locked);
            if ($amount < 0 || $amount > $locked->total - $locked->exchange_credit) {
                throw new ShopRuleException('The advance cannot be more than '.($locked->exchange_credit ? 'what is left to pay' : 'the total').', ৳'.number_format($locked->total - $locked->exchange_credit).'.');
            }
            if ($amount > 0 && ! $method) {
                throw new ShopRuleException('Choose how the money came.');
            }

            $trx = $amount > 0 ? $method->cleanTrx($trx) : null;

            // One payment cannot pay for two orders. After a cancel or return it may move to a new one,
            // unless a replacement already uses it.
            $used = $trx === null ? null : Order::whereKeyNot($locked->id)
                ->where('advance_trx', $trx)
                ->where(fn ($query) => $query
                    ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])
                    ->orWhereHas('returns.exchangeOrders', fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled)))
                ->value('number');

            if ($used) {
                throw new ShopRuleException("This transaction number is already on order {$used}.");
            }

            $locked->update([
                'advance' => $amount,
                'advance_method' => $amount ? $method : null,
                'advance_trx' => $trx,
                'advance_at' => $amount ? now() : null,
                'advance_admin_id' => $amount ? auth('admin')->id() : null,
            ]);

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** Before it leaves the shop. A shipped parcel that comes back is a return. */
    public function cancel(Order $order): void
    {
        $this->move($order, [OrderStatus::Pending, OrderStatus::Confirmed], OrderStatus::Cancelled, function (Order $order): void {
            if ($order->status === OrderStatus::Confirmed) {
                $this->moveStock($order, 1, StockReason::Cancel);
            }
        });
    }

    /**
     * Removes a false order for good, so no report counts it. Stock it still holds
     * goes back. The stock history stays, with the order number in its note.
     */
    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->first();

            if (! $locked) {
                throw new ShopRuleException("Order {$order->number} is already deleted.");
            }
            $this->notWhileSending($locked);
            foreach ($locked->returns as $return) {
                if ($replacement = $return->replacement()) {
                    throw new ShopRuleException("{$replacement->number} was sent as a replacement for {$locked->number}. Delete that one first.");
                }
            }

            if (in_array($locked->status, OrderStatus::sold(), true)) {
                $this->moveStock($locked, 1, StockReason::Cancel);
            }

            StockMovement::where('order_id', $locked->id)->update(['note' => "{$locked->number} (deleted order)"]);
            $locked->delete();
        });
    }

    /**
     * @param  array<array{variant_id: int|string, quantity: int|string}>  $lines
     * @return Collection<int, OrderItem>
     */
    private function websiteItems(array $lines): Collection
    {
        $variants = ProductVariant::ofActiveProducts()->with('product')->findMany(array_column($lines, 'variant_id'))->keyBy('id');
        $available = fn (array $line): int => $variants->get($line['variant_id'])?->availableOnline() ?? 0;
        $short = collect($lines)->filter(fn (array $line): bool => $line['quantity'] > $available($line));

        if ($short->isNotEmpty()) {
            throw CheckoutException::items($short->map(fn (array $line): array => [
                'variant_id' => (int) $line['variant_id'],
                'available' => $available($line),
            ])->values()->all());
        }

        return collect($lines)->map(function (array $line) use ($variants): OrderItem {
            $variant = $variants->get($line['variant_id']);

            return $this->item($variant, (int) $line['quantity'], $variant->sellingPrice());
        });
    }

    /** Names, photos and prices are copied, so later product changes do not rewrite old orders. */
    private function item(ProductVariant $variant, int $quantity, int $unitPrice): OrderItem
    {
        return new OrderItem([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_name' => $variant->label(),
            'image' => $variant->photo(),
            'unit_price' => $unitPrice,
            'buy_price' => $variant->cost(),
            'quantity' => $quantity,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  Collection<int, OrderItem>  $items
     */
    private function save(array $attributes, Collection $items): Order
    {
        $order = Order::create($attributes);
        $order->update(['number' => 'RD'.(10000 + $order->id)]);
        $order->items()->saveMany($items);

        return $order;
    }

    /** @param array<OrderStatus> $from */
    private function move(Order $order, array $from, OrderStatus $to, ?callable $work = null): void
    {
        DB::transaction(function () use ($order, $from, $to, $work): void {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, $from, true)) {
                throw new ShopRuleException("Order {$locked->number} is already {$locked->status->getLabel()}.");
            }

            $this->notWhileSending($locked);

            if ($work) {
                $work($locked);
            }
            $locked->status = $to;
            $locked->save();

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** Steadfast may have it already with the old amount, so it stays as it is until that is clear. */
    private function notWhileSending(Order $order): void
    {
        if ($order->isBeingSent()) {
            throw new ShopRuleException("{$order->number} is being sent to Steadfast. Wait until that is clear.");
        }
    }

    /** The first order is locked, so two staff cannot send two replacements. */
    private function lockExchange(OrderReturn $return): OrderReturn
    {
        Order::whereKey($return->order_id)->lockForUpdate()->firstOrFail();
        $return = OrderReturn::findOrFail($return->id);

        if ($replacement = $return->replacement()) {
            throw new ShopRuleException("A replacement was already made: {$replacement->number}.");
        }

        return $return;
    }

    /**
     * Pieces that already came back are not moved again.
     *
     * @param  int  $direction  1 = back in, -1 = out
     */
    private function moveStock(Order $order, int $direction, StockReason $reason): void
    {
        $order->items()
            ->with(['variant', 'returnItems'])
            ->get()
            // Always lock variants in the same order, so two orders cannot wait on each other
            ->sortBy('product_variant_id')
            ->each(fn (OrderItem $item) => $this->stock->change($item->variant, $direction * $item->notReturned(), $reason, $order));
    }

    /** Finds the customer by mobile number, or adds them as a "Manual" one. */
    private function customerFor(string $phone, ?string $name, ?string $address): Customer
    {
        $customer = Customer::where('phone', $phone)->first();

        if (! $customer) {
            $customer = new Customer(['name' => $name ?: 'Customer '.substr($phone, -4), 'phone' => $phone, 'address' => $address]);
            $customer->forceFill(['is_manual' => true])->save();
        } elseif ($customer->is_manual) {
            // Staff own this record. People with a website account manage their own details.
            $customer->update(array_filter(['name' => $name, 'address' => $address]));
        }

        return $customer;
    }
}
