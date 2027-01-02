<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReturn;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who bought between two days in Dhaka, with the same orders and money as the Sales Report.
 *
 * One mobile number is one customer: a guest's order may have no customer record. Shop sales
 * without a number cannot be told apart, so they are only added up.
 *
 * A replacement brings its money, but is not one more purchase while the order it was sent for
 * still counts as sold.
 */
class CustomerReport
{
    public const SORTS = ['spent' => 'Money', 'orders' => 'Times bought'];

    /** @var Collection<int, array{phone: string, name: ?string, orders: int, spent: int, ever: int, is_new: bool}> */
    private Collection $customers;

    /** @var array{orders: int, sales: int} */
    private array $unknown;

    public function __construct(
        private readonly CarbonImmutable $from,
        private readonly CarbonImmutable $to,
        private readonly ?int $channelId = null,
    ) {
        $returned = OrderReturn::query()->groupBy('order_id')->selectRaw('order_id, SUM(goods_value) AS value');

        [$known, $unknown] = $this->withPurchases($this->sold())
            ->leftJoinSub($returned, 'returned', 'returned.order_id', '=', 'orders.id')
            ->selectRaw('orders.customer_phone AS phone, orders.customer_name AS name, orders.total - COALESCE(returned.value, 0) AS spent')
            ->orderByDesc('orders.id')
            ->toBase()
            ->get()
            ->partition(fn (object $order): bool => filled($order->phone));

        $this->unknown = ['orders' => $unknown->count(), 'sales' => (int) $unknown->sum('spent')];
        $history = $this->history();

        $this->customers = $known->groupBy('phone')->map(fn (Collection $orders, string|int $phone): array => [
            'phone' => (string) $phone,
            'name' => $orders->pluck('name')->first(filled(...)), // as on the newest order
            'orders' => (int) $orders->sum('purchase'),
            'spent' => (int) $orders->sum('spent'),
            'ever' => (int) $history[$phone]->purchases,
            'is_new' => CarbonImmutable::parse($history[$phone]->first_at, 'UTC') >= $from->startOfDay(),
        ])->values();
    }

    /** @return array{customers: int, new: int, returning: int, average: int} */
    public function totals(): array
    {
        $customers = $this->customers->count();
        $new = $this->customers->where('is_new', true)->count();

        return [
            'customers' => $customers,
            'new' => $new,
            'returning' => $customers - $new,
            'average' => $customers ? (int) round($this->customers->sum('spent') / $customers) : 0,
        ];
    }

    /** What new customers and those who had bought before spent. @return array{new: int, returning: int} */
    public function money(): array
    {
        [$new, $returning] = $this->customers->partition('is_new', true);

        return ['new' => (int) $new->sum('spent'), 'returning' => (int) $returning->sum('spent')];
    }

    /** Sales without a mobile number. @return array{orders: int, sales: int} */
    public function unknown(): array
    {
        return $this->unknown;
    }

    /**
     * Best first.
     *
     * @param  key-of<self::SORTS>  $sort
     * @return Collection<int, array{phone: string, name: ?string, orders: int, spent: int, ever: int, is_new: bool, customer_id: ?int}> ever: times bought until now, on any channel
     */
    public function top(string $sort = 'spent', int $limit = 20): Collection
    {
        $top = $this->customers
            ->sort(fn (array $a, array $b): int => [$b[$sort], $b['spent'], $a['phone']] <=> [$a[$sort], $a['spent'], $b['phone']])
            ->take($limit)
            ->values();
        $ids = Customer::whereIn('phone', $top->pluck('phone'))->pluck('id', 'phone');

        return $top->map(fn (array $row): array => [...$row, 'customer_id' => $ids[$row['phone']] ?? null]);
    }

    /** @return Builder<Order> */
    private function sold(): Builder
    {
        return SalesReport::ordersBetween($this->from, $this->to, $this->channelId)->whereIn('orders.status', OrderStatus::sold());
    }

    /** All sales ever to the numbers of these days. @return Collection<string, object{phone: string, first_at: string, purchases: int}> */
    private function history(): Collection
    {
        $orders = $this->withPurchases(Order::query()->whereIn('orders.status', OrderStatus::sold()))
            ->whereIn('orders.customer_phone', $this->sold()->select('orders.customer_phone'))
            ->selectRaw('orders.customer_phone AS phone, orders.created_at');

        return Order::query()->toBase()->newQuery()
            ->fromSub($orders, 'sales')
            ->groupBy('phone')
            ->selectRaw('phone, MIN(created_at) AS first_at, SUM(purchase) AS purchases')
            ->get()
            ->keyBy('phone');
    }

    /** Adds `purchase`: 0 for a replacement whose first order is still a sale, otherwise 1. */
    private function withPurchases(Builder $orders): Builder
    {
        $sold = array_column(OrderStatus::sold(), 'value');

        return $orders
            ->leftJoin('order_returns AS exchanged', 'exchanged.id', '=', 'orders.exchange_return_id')
            ->leftJoin('orders AS original', 'original.id', '=', 'exchanged.order_id')
            ->selectRaw('CASE WHEN original.status IN ('.implode(', ', array_fill(0, count($sold), '?')).') THEN 0 ELSE 1 END AS purchase', $sold);
    }
}
