<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes stock. Each change locks the variant, so two
 * staff cannot sell the same last piece, and leaves a line in the history.
 */
class StockService
{
    /** @param int $change positive = stock comes in, negative = stock goes out */
    public function change(ProductVariant $variant, int $change, StockReason $reason, ?Order $order = null, ?string $note = null): void
    {
        $this->apply($variant, fn (int $stock): int => $stock + $change, $reason, $order, $note);
    }

    /** After counting by hand: make the number match what is really on the shelf. */
    public function setCount(ProductVariant $variant, int $count, ?string $note = null): void
    {
        $this->apply($variant, fn (): int => $count, StockReason::Adjustment, null, $note);
    }

    private function apply(ProductVariant $variant, callable $newStock, StockReason $reason, ?Order $order, ?string $note): void
    {
        DB::transaction(function () use ($variant, $newStock, $reason, $order, $note): void {
            $locked = ProductVariant::whereKey($variant->getKey())->lockForUpdate()->firstOrFail();
            $before = $locked->stock;
            $after = $newStock($before);

            if ($after < 0) {
                throw new ShopRuleException($before === 0
                    ? "{$locked->fullName()} is out of stock."
                    : "Only {$before} left of {$locked->fullName()}.");
            }

            if ($after !== $before) {
                $locked->forceFill(['stock' => $after])->save();
                $locked->movements()->create([
                    'order_id' => $order?->id,
                    'admin_id' => auth('admin')->id(),
                    'type' => $reason,
                    'change' => $after - $before,
                    'balance_after' => $after,
                    'note' => $note,
                ]);
            }

            $variant->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
