<?php

namespace App\Services;

use App\Exceptions\ShopRuleException;
use App\Models\CourierPayment;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reads what Steadfast paid and writes it on our orders. The account is older than this admin and
 * is used outside it too: other parcels are only counted, and no name, number or address is kept.
 */
class CourierPayments
{
    public const LAST_READ = 'courier.payments_at';

    public const BALANCE = 'courier.balance';

    public const BALANCE_AT = 'courier.balance_at';

    private const PAGE = 'courier.payments_page';

    public function __construct(private Steadfast $steadfast) {}

    /**
     * New payments, and those Steadfast had not finished last time. Returns how many were saved.
     *
     * @throws ShopRuleException when Steadfast stops answering; what was read before that is kept
     */
    public function read(): int
    {
        // Older payments cannot have a parcel of ours in them
        $first = Order::whereNotNull('courier_id')->min('courier_claimed_at');
        $saved = 0;

        if ($first !== null) {
            $since = Carbon::parse($first)->subDay();
            $page = max(1, (int) self::setting(self::PAGE));
            $again = null; // the first page that must be read again next time

            while ($rows = $this->steadfast->payments($page)) {
                foreach ($rows as $row) {
                    if ($this->time($row['created_at'])->lt($since)) {
                        continue;
                    }
                    if (! CourierPayment::where('payment_id', $row['payment_id'])->whereNotNull('paid_at')->exists()) {
                        $payment = $this->save($this->steadfast->payment((string) $row['payment_id']));
                        $again ??= $payment->paid_at ? null : $page;
                        $saved++;
                    }
                }

                Setting::put(self::PAGE, (string) ($again ?? $page));
                $page++;
            }
        }

        Setting::put(self::LAST_READ, now()->toIso8601String());

        return $saved;
    }

    /** @throws ShopRuleException */
    public function readBalance(): int
    {
        $balance = $this->steadfast->balance();
        Setting::put(self::BALANCE, (string) $balance);
        Setting::put(self::BALANCE_AT, now()->toIso8601String());

        return $balance;
    }

    /** What readBalance() found last. @return array{amount: int, at: Carbon}|null */
    public static function balance(): ?array
    {
        $amount = self::setting(self::BALANCE);
        $at = self::setting(self::BALANCE_AT);

        return $amount !== null && $at !== null ? ['amount' => (int) $amount, 'at' => Carbon::parse($at)] : null;
    }

    public static function setting(string $key): ?string
    {
        return Setting::where('key', $key)->value('value');
    }

    /** @param array<string, mixed> $row */
    private function save(array $row): CourierPayment
    {
        return DB::transaction(function () use ($row): CourierPayment {
            $payment = CourierPayment::updateOrCreate(['payment_id' => (string) $row['payment_id']], [
                'collected' => (int) $row['amount'],
                'charges' => (int) $row['charges'],
                'bills' => (int) $row['due_bills'],
                'received' => (int) $row['total'],
                'parcels' => count($row['consignments']),
                'made_at' => $this->time($row['created_at']),
                'paid_at' => ($row['status_label'] ?? null) === 'paid' ? $this->time($row['paid_at'] ?? $row['created_at']) : null,
            ]);

            // Only by Steadfast's parcel ID: a name or number could belong to another sale
            $paid = array_column($row['consignments'], 'cod_amount', 'consignment_id');
            $payment->orders()->whereNotIn('courier_id', array_map(strval(...), array_keys($paid)))->update(['courier_payment_id' => null, 'courier_paid' => null]);

            foreach (Order::whereIn('courier_id', array_map(strval(...), array_keys($paid)))->get() as $order) {
                $order->update(['courier_payment_id' => $payment->id, 'courier_paid' => (int) $paid[$order->courier_id]]);
            }

            return $payment;
        });
    }

    /** Steadfast's times are in Dhaka unless they say something else. */
    private function time(string $time): Carbon
    {
        return Carbon::parse($time, 'Asia/Dhaka')->utc();
    }
}
