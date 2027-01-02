<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Which products sell between two days in Dhaka, counted like the Sales Report, and which do not sell at all. */
class ProductReport
{
    public const SORTS = ['sales' => 'Sales', 'pieces' => 'Pieces', 'profit' => 'Profit'];

    /** @var Collection<int, array{id: int, name: string, image: ?string, category: ?string, pieces: int, sales: int, profit: int, uncosted: int}> */
    private Collection $products;

    public function __construct(CarbonImmutable $from, CarbonImmutable $to, ?int $channelId = null)
    {
        $this->products = (new SalesReport($from, $to, $channelId))->byProduct();
    }

    /** @return array{pieces: int, sales: int, products: int} */
    public function totals(): array
    {
        return [
            'pieces' => (int) $this->products->sum('pieces'),
            'sales' => (int) $this->products->sum('sales'),
            'products' => $this->products->count(),
        ];
    }

    /**
     * Best first. The profit is null when no piece had a buy price, and those come last.
     *
     * @param  key-of<self::SORTS>  $sort
     * @return Collection<int, array{id: int, name: string, image: ?string, category: ?string, pieces: int, sales: int, profit: ?int, uncosted: int}>
     */
    public function top(string $sort = 'sales', int $limit = 20): Collection
    {
        return $this->products
            ->map(fn (array $row): array => $row['uncosted'] === $row['pieces'] ? [...$row, 'profit' => null] : $row)
            ->sort(fn (array $a, array $b): int => [$b[$sort] ?? PHP_INT_MIN, $b['sales'], $a['id']] <=> [$a[$sort] ?? PHP_INT_MIN, $a['sales'], $b['id']])
            ->take($limit)
            ->values();
    }

    /** Most money first. @return Collection<int, array{name: string, pieces: int, sales: int}> */
    public function categories(): Collection
    {
        $names = Category::pluck('name', 'slug');

        return $this->products
            ->groupBy(fn (array $row): string => $names[$row['category']] ?? 'No category')
            ->map(fn (Collection $rows, string $name): array => ['name' => $name, 'pieces' => (int) $rows->sum('pieces'), 'sales' => (int) $rows->sum('sales')])
            ->sortByDesc('sales')
            ->values();
    }

    /**
     * Products in stock that nobody bought in the last days, today included, on any channel. One added
     * in those days had no fair chance yet and is left out. Most money on the shelf first.
     *
     * @return Collection<int, array{id: int, name: string, image: ?string, active: bool, stock: int, last_sold: ?CarbonImmutable, value: int, cost: ?int}> value: at today's selling price; cost: at the buy price, null when not known
     */
    public static function notSelling(int $days): Collection
    {
        $since = CarbonImmutable::now('Asia/Dhaka')->startOfDay()->subDays($days - 1);
        $returned = OrderReturnItem::query()->groupBy('order_item_id')->selectRaw('order_item_id, SUM(quantity) AS quantity');
        $lastSold = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->leftJoinSub($returned, 'returned', 'returned.order_item_id', '=', 'order_items.id')
            ->whereIn('orders.status', OrderStatus::sold())
            ->whereRaw('order_items.quantity > COALESCE(returned.quantity, 0)')
            ->groupBy('product_variants.product_id')
            ->selectRaw('product_variants.product_id, MAX(orders.created_at) AS sold_at')
            ->toBase()
            ->pluck('sold_at', 'product_id')
            ->map(fn (string $at): CarbonImmutable => CarbonImmutable::parse($at, 'UTC')->setTimezone('Asia/Dhaka'));

        return Product::query()
            ->where('created_at', '<', $since->utc())
            ->whereHas('variants', fn ($query) => $query->where('stock', '>', 0))
            ->with('variants')
            ->get()
            ->reject(fn (Product $product): bool => isset($lastSold[$product->id]) && $lastSold[$product->id] >= $since)
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'image' => $product->image,
                'active' => $product->is_active,
                'stock' => $product->variants->sum('stock'),
                'last_sold' => $lastSold[$product->id] ?? null,
                'value' => $product->variants->sum(fn (ProductVariant $variant): int => $variant->stock * $variant->sellingPrice()),
                'cost' => self::cost($product),
            ])
            ->sortByDesc('value')
            ->values();
    }

    /** At the buy price. Null when one in stock has none. */
    private static function cost(Product $product): ?int
    {
        $inStock = $product->variants->where('stock', '>', 0);

        return $inStock->contains(fn (ProductVariant $variant): bool => $variant->cost() === null)
            ? null
            : $inStock->sum(fn (ProductVariant $variant): int => $variant->stock * $variant->cost());
    }
}
