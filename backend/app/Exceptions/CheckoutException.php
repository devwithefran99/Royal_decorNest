<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/** The website cart no longer matches the shop. The website shows its own Bangla text for each code. */
class CheckoutException extends Exception
{
    /** @param array<string, mixed> $details */
    private function __construct(string $message, private string $reason, private array $details)
    {
        parent::__construct($message);
    }

    /** @param array<array{variant_id: int, available: int}> $items available 0 = finished or not sold any more */
    public static function items(array $items): self
    {
        return new self('Some products are no longer available.', 'items', ['items' => $items]);
    }

    public static function total(int $total): self
    {
        return new self('The price has changed.', 'total', ['total' => $total]);
    }

    /** @param string $why invalid, expired, used_up, min or already_used */
    public static function coupon(string $why): self
    {
        return new self('This coupon cannot be used.', 'coupon', ['why' => $why]);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason, ...$this->details], 422);
    }

    /** Part of normal shopping, nothing to log. */
    public function report(): bool
    {
        return true;
    }
}
