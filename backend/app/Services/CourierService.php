<?php

namespace App\Services;

use App\Enums\CourierStatus;
use App\Enums\OrderStatus;
use App\Exceptions\CourierUnsureException;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sends orders to Steadfast and follows them. An order is claimed before it is sent and stays
 * claimed when the answer is unclear, so the same parcel is never sent twice.
 */
class CourierService
{
    public const LAST_CHECK = 'courier.checked_at';

    private const SEND_AT_ONCE = 25;

    private const CHECK_AT_ONCE = 5;

    /** Steadfast may still be working on a parcel this new, so "not found" says nothing yet. */
    private const SURE_AFTER_MINUTES = 15;

    public function __construct(private Steadfast $steadfast, private OrderService $orders) {}

    /** The live website only: the shop's account is real, and so is every parcel. */
    public function canSend(): bool
    {
        return $this->steadfast->hasKeys() && app()->isProduction();
    }

    /**
     * One refused order does not stop the others.
     *
     * @param  array<int>  $ids
     * @return array{sent: array<string>, failed: array<string, string>, unsure: array<string>} order numbers; failed has the reason
     */
    public function send(array $ids): array
    {
        if (! $this->canSend()) {
            throw new ShopRuleException($this->steadfast->hasKeys()
                ? 'Parcels can be sent only from the live website, so a test never becomes a real parcel.'
                : 'The Steadfast keys are not set.');
        }

        $result = ['sent' => [], 'failed' => [], 'unsure' => []];

        foreach (array_chunk(array_unique($ids), self::SEND_AT_ONCE) as $chunk) {
            set_time_limit(90); // for this group; Steadfast may take its time

            // Claimed one group at a time: if this page is cut off, the later ones were not touched
            $claimed = collect($chunk)->map(function (int|string $id) use (&$result): ?Order {
                return $this->claim((int) $id, $result);
            })->filter()->values();

            if ($claimed->isEmpty()) {
                continue;
            }

            try {
                $answers = $this->steadfast->createMany($claimed->map($this->parcel(...))->all());
            } catch (ShopRuleException $e) {
                $claimed->each(function (Order $order) use ($e, &$result): void {
                    $this->release($order, $e->getMessage());
                    $result['failed'][$order->number] = $e->getMessage();
                });

                break; // the next group would be refused too
            } catch (CourierUnsureException) {
                array_push($result['unsure'], ...$claimed->pluck('number'));

                break;
            }

            foreach ($claimed as $order) {
                $answer = $answers[$order->number] ?? null;

                if (! $answer) {
                    $result['unsure'][] = $order->number;
                } elseif ($answer['error']) {
                    $this->release($order, $answer['error']);
                    $result['failed'][$order->number] = $answer['error'];
                } else {
                    $this->follow($order, $answer['status'], $answer['id'], $answer['code']);
                    $result['sent'][] = $order->number;
                }
            }
        }

        return $result;
    }

    /** Asks Steadfast about one order. */
    public function check(Order $order): void
    {
        $answer = $this->steadfast->statuses(collect([$order]))[$order->id];

        if ($answer === null) {
            throw new ShopRuleException('Steadfast did not answer. Try again in a few minutes.');
        }

        $this->apply($order, $answer);
        $order->refresh();
    }

    /** Asks about every parcel that is not finished. Returns how many got an answer. */
    public function checkAll(): int
    {
        $answered = 0;

        Order::withCourier()
            ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Shipped])
            ->chunkById(self::CHECK_AT_ONCE, function (Collection $orders) use (&$answered): bool {
                $answers = array_filter($this->steadfast->statuses($orders), fn (string|false|null $answer): bool => $answer !== null);

                foreach ($orders->whereIn('id', array_keys($answers)) as $order) {
                    try {
                        $this->apply($order, $answers[$order->id]);
                    } catch (ShopRuleException) {
                        continue; // staff changed the order at this moment
                    }
                }

                $answered += count($answers);

                return $answers !== []; // not one answer: Steadfast is down, try again next hour
            });

        if ($answered || ! Order::withCourier()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Shipped])->exists()) {
            Setting::put(self::LAST_CHECK, now()->toIso8601String());
        }

        return $answered;
    }

    private function apply(Order $order, string|false $answer): void
    {
        if ($answer !== false) {
            // "unknown" about a parcel we are not sure of does not prove that it exists
            if (! $order->isBeingSent() || $answer !== CourierStatus::Unknown->value) {
                $this->follow($order, $answer);
            }
        } elseif ($order->isBeingSent() && $order->courier_claimed_at->lt(now()->subMinutes(self::SURE_AFTER_MINUTES))) {
            $this->release($order, 'It did not reach Steadfast. Send it again.');
        }
    }

    /** @param array{sent: array<string>, failed: array<string, string>, unsure: array<string>} $result */
    private function claim(int $id, array &$result): ?Order
    {
        return DB::transaction(function () use ($id, &$result): ?Order {
            $order = Order::with(['items', 'channel', 'returns'])->whereKey($id)->lockForUpdate()->first();

            if (! $order) {
                return null;
            }

            if ($problem = $this->problem($order)) {
                $result['failed'][$order->number] = $problem;

                return null;
            }

            $order->update(['courier_claimed_at' => now(), 'courier_cod' => $order->toCollect(), 'courier_error' => null]);

            return $order;
        });
    }

    private function problem(Order $order): ?string
    {
        return match (true) {
            $order->courier_claimed_at !== null => 'Already sent to Steadfast.',
            $order->status !== OrderStatus::Confirmed => "The order is {$order->status->getLabel()}. Only confirmed orders can be sent.",
            $order->channel->isShop() => 'A shop sale has no delivery.',
            blank($order->customer_name) || blank($order->customer_phone) || blank($order->address) => 'The name, number or address is missing.',
            mb_strlen($order->address) > OrderService::ADDRESS_MAX => 'The address is too long: Steadfast takes '.OrderService::ADDRESS_MAX.' letters, this one has '.mb_strlen($order->address).'.',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private function parcel(Order $order): array
    {
        return [
            'invoice' => $order->number,
            'recipient_name' => Str::limit($order->customer_name, 100, ''),
            'recipient_phone' => $order->customer_phone,
            'recipient_address' => $order->address,
            'cod_amount' => $order->courier_cod,
            // Only the customer's own note. What staff write on an order stays in the shop.
            'note' => $order->is_manual ? '' : Str::limit((string) $order->note, 250, ''),
            'item_description' => Str::limit($order->items->map(fn (OrderItem $item): string => $item->product_name
                .($item->variant_name === 'Standard' ? '' : " ({$item->variant_name})")." x {$item->quantity}")->implode(', '), 250),
        ];
    }

    /** Steadfast has the parcel: our order follows it. */
    private function follow(Order $order, string $status, ?string $id = null, ?string $code = null): void
    {
        DB::transaction(function () use ($order, $status, $id, $code): void {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'courier_status' => $status,
                'courier_checked_at' => now(),
                'courier_error' => null,
                ...array_filter(['courier_id' => $id, 'courier_code' => $code]),
            ]);

            if ($locked->status === OrderStatus::Confirmed) {
                $this->orders->ship($locked);
            }
            if ($status === CourierStatus::Delivered->value && $locked->status === OrderStatus::Shipped) {
                $this->orders->deliver($locked);
            }
        });
    }

    /** It is not at Steadfast, so it can be sent again. */
    private function release(Order $order, string $why): void
    {
        Order::whereKey($order->id)->whereNull('courier_status')->update(['courier_claimed_at' => null, 'courier_cod' => null, 'courier_error' => $why]);
    }
}
