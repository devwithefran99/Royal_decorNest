<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sales between two days in Dhaka, both included. An order belongs to the day it was
 * made and counts once it is confirmed, the same as "Sold today" on the Overview.
 *
 * Profit is what customers paid for the products minus their buy price; delivery is
 * left out, it goes to the courier. Lines sold without a buy price are left out too.
 */
class SalesReport
{
    /** @var Collection<int, array{day: string, channel: int, products: int, delivery: int, discount: int, sales: int, pieces: int, profit: int, uncosted: int}> */
    private Collection $sold;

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

    /**
     * One row for each day, or for each week or month when there are too many days to read.
     *
     * @return array<array{label: string, orders: int, sales: int, profit: int}>
     */
    public function timeline(): array
    {
        $days = (int) $this->from->diffInDays($this->to) + 1;
        $byDay = $this->sold->groupBy('day');
        $rows = [];

        for ($start = $this->from; $start <= $this->to; $start = $end->addDay()) {
            $end = match (true) {
                $days <= 31 => $start,
                $days <= 92 => $start->addDays(6),
                default => $start->endOfMonth()->startOfDay(),
            };
            $end = $end->min($this->to);

            $orders = collect();
            for ($day = $start; $day <= $end; $day = $day->addDay()) {
                $orders = $orders->concat($byDay->get($day->toDateString(), []));
            }

            $rows[] = [
                'label' => $days > 92 ? $start->format('M Y') : self::days($start, $end),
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
        return $this->items()
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.id, products.name, SUM(order_items.quantity) AS pieces, SUM(order_items.quantity * order_items.unit_price) AS sales')
            ->orderByDesc('sales')
            ->orderBy('products.id')
            ->limit($limit)
            ->toBase()
            ->get();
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

    private function load(): Collection
    {
        $items = $this->items()
            ->groupBy('order_items.order_id')
            ->selectRaw('order_items.order_id, SUM(order_items.quantity) AS pieces')
            ->selectRaw('SUM(COALESCE(order_items.buy_price, 0) * order_items.quantity) AS cost')
            ->selectRaw('SUM(CASE WHEN order_items.buy_price IS NULL THEN 0 ELSE order_items.unit_price * order_items.quantity END) AS costed_sales')
            ->selectRaw('SUM(CASE WHEN order_items.buy_price IS NULL THEN order_items.quantity ELSE 0 END) AS uncosted')
            ->toBase()
            ->get()
            ->keyBy('order_id');

        return $this->orders()
            ->whereIn('status', OrderStatus::sold())
            ->toBase()
            ->get(['id', 'sales_channel_id', 'subtotal', 'delivery_charge', 'discount', 'total', 'created_at'])
            ->map(function (object $order) use ($items): array {
                $item = $items->get($order->id);
                $costed = (int) ($item->costed_sales ?? 0);
                // Lines without a buy price take their share of the order's discount with them
                $discount = $order->subtotal > 0 ? $order->discount * $costed / $order->subtotal : 0;

                return [
                    'day' => CarbonImmutable::parse($order->created_at, 'UTC')->setTimezone('Asia/Dhaka')->toDateString(),
                    'channel' => (int) $order->sales_channel_id,
                    'products' => (int) $order->subtotal,
                    'delivery' => (int) $order->delivery_charge,
                    'discount' => (int) $order->discount,
                    'sales' => (int) $order->total,
                    'pieces' => (int) ($item->pieces ?? 0),
                    'profit' => (int) round($costed - $discount) - (int) ($item->cost ?? 0),
                    'uncosted' => (int) ($item->uncosted ?? 0),
                ];
            });
    }

    /** @return Builder<Order> */
    private function orders(): Builder
    {
        return Order::query()
            ->where('orders.created_at', '>=', $this->from->startOfDay()->utc())
            ->where('orders.created_at', '<', $this->to->addDay()->startOfDay()->utc())
            ->when($this->channelId, fn (Builder $query) => $query->where('orders.sales_channel_id', $this->channelId));
    }

    /** Lines of the sold orders. @return Builder<OrderItem> */
    private function items(): Builder
    {
        return OrderItem::query()->whereIn('order_items.order_id', $this->orders()->whereIn('orders.status', OrderStatus::sold())->select('orders.id'));
    }
}
