<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sales between two days in Dhaka, both included. An order belongs to the day it was
 * made and counts once it is confirmed, the same as "Sold today" on the Overview.
 *
 * Profit is what customers paid for the products minus their buy price; delivery is
 * left out, it goes to the courier. Lines sold without a buy price are left out too.
 *
 * Pieces that came back leave the day their order was made, like a whole returned order.
 */
class SalesReport
{
    /** @var Collection<int, array{day: string, channel: int, products: int, delivery: int, discount: int, sales: int, pieces: int, profit: int, cost: int, uncosted: int}> */
    private Collection $sold; // keyed by order id

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        private readonly ?int $channelId = null,
    ) {
        $this->sold = $this->load();
    }

    /** @return array{orders: int, products: int, delivery: int, discount: int, sales: int, pieces: int, profit: int, uncosted: int, average: int} */
    public function totals(): array
    {
        $orders = $this->sold->count();
        $sums = collect(['products', 'delivery', 'discount', 'sales', 'pieces', 'profit', 'uncosted'])
            ->mapWithKeys(fn (string $key): array => [$key => (int) $this->sold->sum($key)])
            ->all();

        return ['orders' => $orders, ...$sums, 'average' => $orders ? (int) round($sums['sales'] / $orders) : 0];
    }

    /** What the sold pieces cost to buy, for the super admin only. Not in totals(): that goes to a page all staff see. */
    public function cost(): int
    {
        return (int) $this->sold->sum('cost');
    }

    /**
     * One row for each day, or for each week or month when there are too many days to read.
     *
     * @return array<array{label: string, orders: int, sales: int, profit: int}>
     */
    public function timeline(): array
    {
        $byDay = $this->sold->groupBy('day');
        $rows = [];

        foreach (self::spans($this->from, $this->to) as [$label, $start, $end]) {
            $orders = collect();
            for ($day = $start; $day <= $end; $day = $day->addDay()) {
                $orders = $orders->concat($byDay->get($day->toDateString(), []));
            }

            $rows[] = [
                'label' => $label,
                'orders' => $orders->count(),
                'sales' => (int) $orders->sum('sales'),
                'profit' => (int) $orders->sum('profit'),
            ];
        }

        return $rows;
    }

    /** Best first. @return Collection<int, array{orders: int, sales: int}> keyed by channel id */
    public function channels(): Collection
    {
        return $this->sold->groupBy('channel')
            ->map(fn (Collection $orders): array => ['orders' => $orders->count(), 'sales' => (int) $orders->sum('sales')])
            ->sortByDesc('sales');
    }

    /** By money taken, before order discounts. @return Collection<int, object{id: int, name: string, pieces: int, sales: int}> */
    public function topProducts(int $limit = 10): Collection
    {
        $returned = OrderReturnItem::query()->groupBy('order_item_id')->selectRaw('order_item_id, SUM(quantity) AS quantity');

        return $this->items()
            ->leftJoinSub($returned, 'returned', 'returned.order_item_id', '=', 'order_items.id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.id, products.name, SUM(order_items.quantity - COALESCE(returned.quantity, 0)) AS pieces, SUM((order_items.quantity - COALESCE(returned.quantity, 0)) * order_items.unit_price) AS sales')
            ->having('pieces', '>', 0)
            ->orderByDesc('sales')
            ->orderBy('products.id')
            ->limit($limit)
            ->toBase()
            ->get();
    }

    /**
     * Every product sold, in no order. Sales are before order discounts and add up to `products` in
     * totals(). In the profit each line carries its share of the discount, so that adds up too.
     *
     * @return Collection<int, array{id: int, name: string, image: ?string, category: ?string, pieces: int, sales: int, profit: int, uncosted: int}>
     */
    public function byProduct(): Collection
    {
        $returned = OrderReturnItem::query()->groupBy('order_item_id')->selectRaw('order_item_id, SUM(quantity) AS quantity');

        return $this->items()
            ->leftJoinSub($returned, 'returned', 'returned.order_item_id', '=', 'order_items.id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->selectRaw('products.id, products.name, products.image, products.category, order_items.order_id, order_items.unit_price, order_items.buy_price')
            ->selectRaw('order_items.quantity - COALESCE(returned.quantity, 0) AS pieces')
            ->toBase()
            ->get()
            ->where('pieces', '>', 0)
            ->groupBy('id')
            ->map(function (Collection $lines): array {
                $costed = $lines->whereNotNull('buy_price');

                return [
                    'id' => (int) $lines[0]->id,
                    'name' => $lines[0]->name,
                    'image' => $lines[0]->image,
                    'category' => $lines[0]->category,
                    'pieces' => (int) $lines->sum('pieces'),
                    'sales' => (int) $lines->sum(fn (object $line): int => $line->unit_price * $line->pieces),
                    'profit' => (int) round($costed->sum(function (object $line): float {
                        $order = $this->sold[$line->order_id];
                        $sales = $line->unit_price * $line->pieces;
                        $discount = $order['products'] > 0 ? $order['discount'] * $sales / $order['products'] : 0;

                        return $sales - $discount - $line->buy_price * $line->pieces;
                    })),
                    'uncosted' => (int) $lines->whereNull('buy_price')->sum('pieces'),
                ];
            })
            ->values();
    }

    /** Orders that are not in the sales. @return array<string, array{orders: int, total: int}> keyed by status */
    public function notCounted(): array
    {
        $rows = $this->orders()
            ->whereNotIn('status', OrderStatus::sold())
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) AS orders, SUM(total) AS total')
            ->toBase()
            ->get()
            ->keyBy('status');

        return collect([OrderStatus::Pending, OrderStatus::Cancelled, OrderStatus::Returned])
            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => [
                'orders' => (int) ($rows[$status->value]->orders ?? 0),
                'total' => (int) ($rows[$status->value]->total ?? 0),
            ]])
            ->all();
    }

    /**
     * The bars of a graph: a day each, or a week or month when there are too many days to read.
     *
     * @return array<array{0: string, 1: CarbonImmutable, 2: CarbonImmutable}> label, first day, last day
     */
    public static function spans(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        $spans = [];

        for ($start = $from; $start <= $to; $start = $end->addDay()) {
            $end = match (true) {
                $days <= 31 => $start,
                $days <= 92 => $start->addDays(6),
                default => $start->endOfMonth()->startOfDay(),
            };
            $end = $end->min($to);
            $spans[] = [$days > 92 ? $start->format('M Y') : self::days($start, $end), $start, $end];
        }

        return $spans;
    }

    /** "5 Dec", "1–7 Dec" or "28 Nov – 4 Dec", with the year when it is not this one. */
    public static function days(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $year = $to->isSameYear(now('Asia/Dhaka')) ? '' : ' Y';

        return match (true) {
            $from->isSameDay($to) => $to->format("j M{$year}"),
            $from->isSameMonth($to) => $from->format('j').'–'.$to->format("j M{$year}"),
            $from->isSameYear($to) => $from->format('j M').' – '.$to->format("j M{$year}"),
            default => $from->format('j M Y').' – '.$to->format('j M Y'),
        };
    }

    /** Orders of any status made on these days in Dhaka. @return Builder<Order> */
    public static function ordersBetween(CarbonImmutable $from, CarbonImmutable $to, ?int $channelId = null): Builder
    {
        return Order::query()
            ->where('orders.created_at', '>=', $from->startOfDay()->utc())
            ->where('orders.created_at', '<', $to->addDay()->startOfDay()->utc())
            ->when($channelId, fn (Builder $query) => $query->where('orders.sales_channel_id', $channelId));
    }

    private function load(): Collection
    {
        $items = $this->sums($this->items(), 'order_items.quantity');
        $returnedItems = $this->sums($this->items()->join('order_return_items', 'order_return_items.order_item_id', '=', 'order_items.id'), 'order_return_items.quantity');
        $returnedValues = OrderReturn::query()
            ->whereIn('order_id', $this->orders()->whereIn('orders.status', OrderStatus::sold())->select('orders.id'))
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(goods_value) AS value')
            ->toBase()
            ->pluck('value', 'order_id');

        return $this->orders()
            ->whereIn('status', OrderStatus::sold())
            ->toBase()
            ->get(['id', 'sales_channel_id', 'subtotal', 'delivery_charge', 'discount', 'total', 'created_at'])
            ->keyBy('id')
            ->map(function (object $order) use ($items, $returnedItems, $returnedValues): array {
                $kept = fn (string $key): int => (int) ($items->get($order->id)->{$key} ?? 0) - (int) ($returnedItems->get($order->id)->{$key} ?? 0);
                $returnedValue = (int) ($returnedValues[$order->id] ?? 0);
                $products = (int) $order->subtotal - (int) ($returnedItems->get($order->id)->sales ?? 0);
                $sales = (int) $order->total - $returnedValue;
                $orderDiscount = $products + (int) $order->delivery_charge - $sales;
                $costed = $kept('costed_sales');
                // Lines without a buy price take their share of the order's discount with them
                $discount = $products > 0 ? $orderDiscount * $costed / $products : 0;

                return [
                    'day' => CarbonImmutable::parse($order->created_at, 'UTC')->setTimezone('Asia/Dhaka')->toDateString(),
                    'channel' => (int) $order->sales_channel_id,
                    'products' => $products,
                    'delivery' => (int) $order->delivery_charge,
                    'discount' => $orderDiscount,
                    'sales' => $sales,
                    'pieces' => $kept('pieces'),
                    'profit' => (int) round($costed - $discount) - $kept('cost'),
                    'cost' => $kept('cost'),
                    'uncosted' => $kept('uncosted'),
                ];
            });
    }

    /**
     * Adds up order lines, for the pieces in the given column.
     *
     * @param  Builder<OrderItem>  $lines
     * @return Collection<int, object{order_id: int, pieces: int, sales: int, cost: int, costed_sales: int, uncosted: int}>
     */
    private function sums(Builder $lines, string $quantity): Collection
    {
        return $lines
            ->groupBy('order_items.order_id')
            ->selectRaw("order_items.order_id, SUM({$quantity}) AS pieces")
            ->selectRaw("SUM(order_items.unit_price * {$quantity}) AS sales")
            ->selectRaw("SUM(COALESCE(order_items.buy_price, 0) * {$quantity}) AS cost")
            ->selectRaw("SUM(CASE WHEN order_items.buy_price IS NULL THEN 0 ELSE order_items.unit_price * {$quantity} END) AS costed_sales")
            ->selectRaw("SUM(CASE WHEN order_items.buy_price IS NULL THEN {$quantity} ELSE 0 END) AS uncosted")
            ->toBase()
            ->get()
            ->keyBy('order_id');
    }

    /** @return Builder<Order> */
    private function orders(): Builder
    {
        return self::ordersBetween($this->from, $this->to, $this->channelId);
    }

    /** Lines of the sold orders. @return Builder<OrderItem> */
    private function items(): Builder
    {
        return OrderItem::query()->whereIn('order_items.order_id', $this->orders()->whereIn('orders.status', OrderStatus::sold())->select('orders.id'));
    }
}
