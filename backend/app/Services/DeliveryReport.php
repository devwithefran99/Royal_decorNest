<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Parcels sent to Steadfast between two days in Dhaka, both included, and where they are now. */
class DeliveryReport
{
    /** Every parcel is in exactly one of these. */
    public const GROUPS = [
        'taken' => 'Delivered',
        'way' => 'On the way',
        'hold' => 'On hold',
        'part' => 'Part delivered',
        'back' => 'Not taken',
    ];

    private const GROUP_OF = "CASE
        WHEN orders.status = 'returned' THEN 'back'
        WHEN orders.status = 'delivered' AND EXISTS (SELECT 1 FROM order_returns WHERE order_returns.order_id = orders.id) THEN 'part'
        WHEN orders.status = 'delivered' THEN 'taken'
        WHEN orders.courier_status = 'cancelled' THEN 'back'
        WHEN orders.courier_status = 'partial_delivered' THEN 'part'
        WHEN orders.courier_status IN ('hold', 'unknown', 'unknown_approval_pending') THEN 'hold'
        ELSE 'way' END";

    public function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    /** @return array{sent: int, taken: int, way: int, hold: int, part: int, back: int, success: ?int} */
    public function totals(): array
    {
        $rows = $this->orders()->selectRaw(self::GROUP_OF.' AS place, COUNT(*) AS parcels')->groupBy('place')->toBase()->pluck('parcels', 'place');
        $counts = collect(self::GROUPS)->map(fn (string $label, string $group): int => (int) ($rows[$group] ?? 0))->all();
        // Parcels on the way are not a failure, so they are left out
        $finished = $counts['taken'] + $counts['back'];

        return ['sent' => array_sum($counts), ...$counts, 'success' => $finished ? (int) round($counts['taken'] / $finished * 100) : null];
    }

    /**
     * For the graph. One day alone says little, so then it is the two weeks up to that day.
     *
     * @return array<array{label: string, taken: int, way: int, hold: int, part: int, back: int}>
     */
    public function timeline(): array
    {
        $report = $this->from->isSameDay($this->to) ? new self($this->to->subDays(13), $this->to) : $this;
        $byDay = $report->orders()
            ->selectRaw('orders.courier_claimed_at AS sent_at, '.self::GROUP_OF.' AS place, COUNT(*) AS parcels')
            ->groupBy('sent_at', 'place')
            ->toBase()
            ->get()
            ->groupBy(fn (object $row): string => CarbonImmutable::parse($row->sent_at, 'UTC')->setTimezone('Asia/Dhaka')->toDateString());

        return array_map(function (array $span) use ($byDay): array {
            [$label, $start, $end] = $span;
            $rows = $byDay->filter(fn (Collection $rows, string $day): bool => $day >= $start->toDateString() && $day <= $end->toDateString())->flatten(1);

            return ['label' => $label, ...collect(self::GROUPS)->map(fn (string $name, string $group): int => (int) $rows->where('place', $group)->sum('parcels'))->all()];
        }, SalesReport::spans($report->from, $report->to));
    }

    /** All of them, or one group. @return Builder<Order> */
    public function orders(?string $group = null): Builder
    {
        return Order::query()
            ->whereNotNull('orders.courier_status')
            ->where('orders.courier_claimed_at', '>=', $this->from->startOfDay()->utc())
            ->where('orders.courier_claimed_at', '<', $this->to->addDay()->startOfDay()->utc())
            ->when($group, fn (Builder $query) => $query->whereRaw(self::GROUP_OF.' = ?', [$group]));
    }

    /** Whatever day they were sent. @return array{parcels: int, cod: int, today: int} */
    public static function now(): array
    {
        $riding = Order::where('status', OrderStatus::Shipped)->whereNotNull('courier_status')->whereNotIn('id', Order::comingBack()->select('id'));

        return [
            'parcels' => (clone $riding)->count(),
            'cod' => (int) $riding->sum('courier_cod'),
            'today' => Order::whereNotNull('courier_status')->where('delivered_at', '>=', now('Asia/Dhaka')->startOfDay()->utc())->count(),
        ];
    }
}
