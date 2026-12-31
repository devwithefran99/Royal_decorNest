<?php

namespace App\Services;

use App\Exceptions\CourierUnsureException;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Talks to Steadfast's API and nothing else; what the answers mean for an order is in CourierService.
 * The keys never go into an error, a log or a page.
 */
class Steadfast
{
    private const NO_ANSWER = 'Steadfast did not answer. Try again in a few minutes.';

    public function hasKeys(): bool
    {
        return filled(config('services.steadfast.key')) && filled(config('services.steadfast.secret'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $parcels
     * @return array<string, array{id: ?string, code: ?string, status: string, error: ?string}> keyed by invoice; one Steadfast did not mention is missing
     *
     * @throws ShopRuleException when Steadfast clearly refused all of them
     * @throws CourierUnsureException when they may have arrived
     */
    public function createMany(array $parcels): array
    {
        try {
            $response = $this->request(Http::createPendingRequest(), 40)->post('create_order/bulk-order', ['data' => json_encode($parcels, JSON_UNESCAPED_UNICODE)]);
        } catch (ConnectionException) {
            throw new CourierUnsureException;
        }

        if ($response->clientError()) {
            throw new ShopRuleException($this->refusal($response));
        }

        $rows = $response->json('data') ?? $response->json();

        if (! $response->successful() || ! is_array($rows)) {
            throw new CourierUnsureException;
        }

        return collect($rows)
            ->filter(fn (mixed $row): bool => is_array($row) && is_scalar($row['invoice'] ?? null))
            ->mapWithKeys(function (array $row): array {
                $id = $row['consignment_id'] ?? null;

                return [(string) $row['invoice'] => [
                    'id' => $id ? (string) $id : null,
                    'code' => empty($row['tracking_code']) ? null : (string) $row['tracking_code'],
                    'status' => 'in_review',
                    'error' => $id ? null : $this->reason($row),
                ]];
            })->all();
    }

    /**
     * A few at a time, so hundreds of parcels take minutes and Steadfast is not flooded.
     *
     * @param  Collection<int, Order>  $orders
     * @return array<int, string|false|null> by order id: the status, false when there is no such parcel, null when there was no clear answer
     */
    public function statuses(Collection $orders): array
    {
        $answers = Http::pool(fn (Pool $pool): array => $orders->map(fn (Order $order) => $this->request($pool->as((string) $order->id), 15)
            ->get($order->courier_id ? "status_by_cid/{$order->courier_id}" : "status_by_invoice/{$order->number}"))->all());

        return $orders->mapWithKeys(function (Order $order) use ($answers): array {
            $answer = $answers[(string) $order->id] ?? null;

            return [$order->id => $answer instanceof Response ? $this->status($answer) : null];
        })->all();
    }

    /** @throws ShopRuleException */
    public function balance(): int
    {
        $balance = $this->read('get_balance', 'current_balance');

        return is_numeric($balance) ? (int) $balance : throw new ShopRuleException(self::NO_ANSWER);
    }

    /**
     * Oldest first, about ten on a page. A page after the last one is empty.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws ShopRuleException
     */
    public function payments(int $page): array
    {
        $payments = $this->read('payments', 'payments', ['page' => $page]);

        return is_array($payments) ? $payments : throw new ShopRuleException(self::NO_ANSWER);
    }

    /**
     * One payment with its parcels in "consignments".
     *
     * @return array<string, mixed>
     *
     * @throws ShopRuleException
     */
    public function payment(string $id): array
    {
        $payment = $this->read('payments/'.rawurlencode($id), 'payment');

        return is_array($payment) && is_array($payment['consignments'] ?? null) ? $payment : throw new ShopRuleException(self::NO_ANSWER);
    }

    /** @param array<string, mixed> $query */
    private function read(string $path, string $key, array $query = []): mixed
    {
        try {
            $response = $this->request(Http::createPendingRequest(), 20)->get($path, $query);
        } catch (ConnectionException) {
            throw new ShopRuleException(self::NO_ANSWER);
        }

        if ($response->clientError()) {
            throw new ShopRuleException($this->refusal($response));
        }

        return $response->successful() ? $response->json($key) : null;
    }

    private function status(Response $response): string|false|null
    {
        $status = $response->json('delivery_status');

        if ($response->successful() && is_string($status) && $status !== '') {
            return Str::limit($status, 50, '');
        }

        // "Not found" must come from Steadfast itself, not from a broken page on the way
        return is_array($response->json()) && ($response->status() === 404 || (int) $response->json('status') === 404) ? false : null;
    }

    private function request(PendingRequest $request, int $seconds): PendingRequest
    {
        if (! $this->hasKeys()) {
            throw new ShopRuleException('The Steadfast keys are not set.');
        }

        return $request->baseUrl(config('services.steadfast.url'))
            ->withHeaders(['Api-Key' => config('services.steadfast.key'), 'Secret-Key' => config('services.steadfast.secret')])
            ->acceptJson()
            ->withoutRedirecting() // the keys go to Steadfast only
            ->connectTimeout(10)
            ->timeout($seconds);
    }

    private function refusal(Response $response): string
    {
        return match (true) {
            in_array($response->status(), [401, 403], true) => 'Steadfast did not accept the keys.',
            $response->status() === 429 => 'Steadfast is busy. Try again in a few minutes.',
            default => $this->reason($response->json()),
        };
    }

    /** Steadfast's own words when there are any. */
    private function reason(mixed $answer): string
    {
        $answer = is_array($answer) ? $answer : [];
        $words = collect([$answer['errors'] ?? null, $answer['error'] ?? null, $answer['message'] ?? null, $answer['note'] ?? null])
            ->flatten()->first(fn (mixed $text): bool => is_string($text) && filled($text));

        return 'Steadfast refused it'.($words ? ': '.Str::limit(strip_tags($words), 150) : '. Check the name, number and address.');
    }
}
