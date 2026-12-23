<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Exceptions\ShopRuleException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;

/**
 * Creates orders and moves them between steps. Confirming takes the stock;
 * cancelling or returning puts it back. Each step locks the order and checks
 * where it is now, so a double tap never counts stock twice.
 */
class OrderService
{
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

                return new OrderItem([
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->label(),
                    'unit_price' => max(0, (int) $item['unit_price']),
                    'buy_price' => $variant->product->buy_price,
                    'quantity' => (int) $item['quantity'],
                ]);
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

            $order = Order::create([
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
            ]);
            $order->update(['number' => 'RD'.(10000 + $order->id)]);
            $order->items()->saveMany($items);

            if ($isShop || $confirm) {
                $this->confirm($order);
            }
            if ($isShop) {
                $this->deliver($order);
            }

            return $order;
        });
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
