<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Enums\StockReason;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use Illuminate\Support\Facades\DB;

/**
 * Takes back what a customer gave to the rider. Only a shipped order can be returned: once it
 * is delivered the rider has left, and nothing is taken back. There are no refunds; a customer
 * pays the rider only for what they keep, and an exchange is sent as a new order.
 */
class ReturnService
{
    public function __construct(private StockService $stock) {}

    /**
     * Everything came back: the order is Returned. Otherwise the customer kept the rest, so it
     * is Delivered. Good pieces go back into stock. Damaged ones are written as returned and
     * then damaged, so the history shows both and they are not sold again.
     *
     * @param  array<int, array{quantity?: int|string|null, damaged?: int|string|null}>  $lines  keyed by order item id
     */
    public function create(Order $order, array $lines, ReturnReason $reason, ReturnWish $wants, ?string $note = null): OrderReturn
    {
        return DB::transaction(function () use ($order, $lines, $reason, $wants, $note): OrderReturn {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Shipped) {
                throw new ShopRuleException("Order {$locked->number} is {$locked->status->getLabel()}. Returns are taken only while the rider is with the customer.");
            }

            $locked->load(['items.variant', 'items.returnItems', 'channel']);
            $lines = $this->checkedLines($locked, $lines);
            $everything = $locked->items->sum('quantity') === array_sum(array_column($lines, 'quantity'));
            $goodsValue = $this->goodsValue($locked, $lines);
            // A shop sale is paid in the shop; everyone else pays the rider for what they keep
            $paid = $locked->channel->isShop() ? $locked->total : $locked->advance + $locked->exchange_credit;

            $return = $locked->returns()->create([
                'admin_id' => auth('admin')->id(),
                'reason' => $reason,
                'wants' => $wants,
                'goods_value' => $goodsValue,
                'credit' => $everything ? $paid : max(0, $paid - ($locked->total - $goodsValue)),
                'note' => filled($note) ? trim($note) : null,
            ]);

            // Always lock variants in the same order, so two orders cannot wait on each other
            foreach ($locked->items->whereIn('id', array_keys($lines))->sortBy('product_variant_id') as $item) {
                $line = $lines[$item->id];
                $return->items()->create(['order_item_id' => $item->id, ...$line]);
                $this->stock->change($item->variant, $line['quantity'], StockReason::Return, $locked);

                if ($line['damaged'] > 0) {
                    $this->stock->change($item->variant, -$line['damaged'], StockReason::Damage, $locked);
                }
            }

            $locked->update($everything
                ? ['status' => OrderStatus::Returned]
                : ['status' => OrderStatus::Delivered, 'delivered_at' => now()]);

            $order->setRawAttributes($locked->getAttributes(), true);
            $order->unsetRelations();

            return $return;
        });
    }

    /** The customer no longer wants another product. */
    public function withoutExchange(OrderReturn $return): void
    {
        DB::transaction(function () use ($return): void {
            // The order first, like when a replacement is made
            Order::whereKey($return->order_id)->lockForUpdate()->firstOrFail();
            $fresh = OrderReturn::findOrFail($return->getKey());

            if ($replacement = $fresh->replacement()) {
                throw new ShopRuleException("A replacement was already made: {$replacement->number}.");
            }

            $fresh->update(['wants' => ReturnWish::ReturnOnly]);
        });

        $return->refresh();
    }

    /**
     * @param  array<int, array{quantity?: int|string|null, damaged?: int|string|null}>  $lines
     * @return array<int, array{quantity: int, damaged: int}>
     */
    private function checkedLines(Order $order, array $lines): array
    {
        $checked = [];

        foreach ($order->items as $item) {
            $quantity = (int) ($lines[$item->id]['quantity'] ?? 0);
            $damaged = (int) ($lines[$item->id]['damaged'] ?? 0);

            if ($quantity < 0 || $quantity > $item->quantity) {
                throw new ShopRuleException("Only {$item->quantity} of {$item->product_name} can come back.");
            }
            if ($damaged < 0 || $damaged > $quantity) {
                throw new ShopRuleException("More of {$item->product_name} is damaged than came back.");
            }
            if ($quantity > 0) {
                $checked[$item->id] = ['quantity' => $quantity, 'damaged' => $damaged];
            }
        }

        return $checked ?: throw new ShopRuleException('Choose what came back.');
    }

    /**
     * What the returned pieces were sold for, after their share of the order's discount.
     *
     * @param  array<int, array{quantity: int, damaged: int}>  $lines
     */
    private function goodsValue(Order $order, array $lines): int
    {
        $price = $order->items->sum(fn (OrderItem $item): int => $item->unit_price * ($lines[$item->id]['quantity'] ?? 0));

        return $order->subtotal > 0
            ? $price - (int) round(min($order->discount, $order->subtotal) * $price / $order->subtotal)
            : 0;
    }
}
