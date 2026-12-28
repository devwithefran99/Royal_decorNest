<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Exceptions\CheckoutException;
use App\Exceptions\ShopRuleException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Support\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates orders and moves them between steps. Confirming takes the stock;
 * cancelling or returning puts it back. Each step locks the order and checks
 * where it is now, so a double tap never counts stock twice.
 */
class OrderService
{
    /** Website delivery charge by zone. The website shows the same (frontend/src/lib/delivery.js). */
    public const DELIVERY = ['inside' => 80, 'suburb' => 100, 'outside' => 150];

    public const ZONES = ['inside' => 'Dhaka city', 'suburb' => 'Dhaka suburbs', 'outside' => 'Other districts'];

    /** Thanas in Dhaka district, but outside the city. The website has the same list (frontend/src/lib/thanas.js). */
    public const SUBURBS = ['Savar', 'Ashulia', 'Keraniganj', 'Dhamrai', 'Dohar', 'Nawabganj'];

    public function __construct(private StockService $stock) {}

    /**
     * An order typed in by staff. A shop sale is finished at once: the customer
     * pays and leaves with the product.
     *
     * @param  array{sales_channel_id: int|string, items: array<array{product_variant_id: int|string, quantity: int|string, unit_price: int|string}>, customer_name?: ?string, customer_phone?: ?string, address?: ?string, zone?: ?string, delivery_charge?: int|string|null, discount?: int|string|null, note?: ?string}  $data
     */
    public function createManual(array $data, bool $confirm = true): Order
    {
        return DB::transaction(function () use ($data, $confirm): Order {
            $channel = SalesChannel::forStaff()->findOrFail($data['sales_channel_id']);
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
                'note' => $data['note'] ?? null,
            ], $items);

            if ($isShop || $confirm) {
                $this->confirm($order);
            }
            if ($isShop) {
                $this->deliver($order);
            }

            return $order;
        });
    }

    /**
     * A Cash on Delivery order from the website. It waits as Pending until staff
     * confirm it, and only then takes stock. Prices always come from the shop,
     * never from the browser.
     *
     * @param  array{checkout_key: string, items: array<array{variant_id: int|string, quantity: int|string}>, expected_total: int|string, name: string, phone: string, district: string, area: string, address: string, zone: string, note?: ?string}  $data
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
        $total = $subtotal + $delivery;

        if ($total !== (int) $data['expected_total']) {
            throw CheckoutException::total($total);
        }

        // A guest is linked to the customer with this number, but never changes their details:
        // anyone can type someone else's number.
        $customer ??= Customer::where('phone', $data['phone'])->first();

        try {
            return DB::transaction(fn (): Order => $this->save([
                'checkout_key' => $data['checkout_key'],
                'sales_channel_id' => SalesChannel::website()->id,
                'customer_id' => $customer?->id,
                'is_manual' => false,
                'status' => OrderStatus::Pending,
                'customer_name' => $data['name'],
                'customer_phone' => $data['phone'],
                'address' => "{$data['address']}, {$data['area']}, {$data['district']}",
                'zone' => $zone,
                'subtotal' => $subtotal,
                'delivery_charge' => $delivery,
                'discount' => 0,
                'total' => $total,
                'note' => $data['note'] ?? null,
            ], $items));
        } catch (UniqueConstraintViolationException $e) {
            return $sent() ?? throw $e;
        }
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
     * The whole order came back. Damaged lines are written as returned and then
     * damaged, so the history shows both and they are not sold again.
     *
     * @param  array<int|string>  $damagedItemIds
     */
    public function return(Order $order, array $damagedItemIds = []): void
    {
        $this->move($order, [OrderStatus::Shipped, OrderStatus::Delivered], OrderStatus::Returned, function (Order $order) use ($damagedItemIds): void {
            $this->moveStock($order, 1, StockReason::Return);
            $this->moveStock($order, -1, StockReason::Damage, array_map(intval(...), $damagedItemIds));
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

            return $this->item($variant, (int) $line['quantity'], $variant->product->sellingPrice());
        });
    }

    /** Names and prices are copied, so later product changes do not rewrite old orders. */
    private function item(ProductVariant $variant, int $quantity, int $unitPrice): OrderItem
    {
        return new OrderItem([
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_name' => $variant->label(),
            'unit_price' => $unitPrice,
            'buy_price' => $variant->product->buy_price,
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

            if ($work) {
                $work($locked);
            }
            $locked->status = $to;
            $locked->save();

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * @param  int  $direction  1 = back in, -1 = out
     * @param  array<int>|null  $onlyItemIds
     */
    private function moveStock(Order $order, int $direction, StockReason $reason, ?array $onlyItemIds = null): void
    {
        $order->items()
            ->when($onlyItemIds !== null, fn ($query) => $query->whereKey($onlyItemIds))
            ->with('variant')
            ->get()
            // Always lock variants in the same order, so two orders cannot wait on each other
            ->sortBy('product_variant_id')
            ->each(fn (OrderItem $item) => $this->stock->change($item->variant, $direction * $item->quantity, $reason, $order));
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
