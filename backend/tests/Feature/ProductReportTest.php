<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Filament\Pages\Reports\ProductsReport;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Services\ProductReport;
use App\Services\ReturnService;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        // Already the 15th in Dhaka, still the 14th in UTC
        $this->travelTo($this->at('2026-12-15 02:00'));
    }

    private function at(string $dhakaTime): CarbonImmutable
    {
        return CarbonImmutable::parse($dhakaTime, 'Asia/Dhaka');
    }

    private function product(string $name, array $data = [], int $stock = 0, string $added = '2026-01-01'): Product
    {
        $product = new Product(['name' => $name, 'price' => 1000, ...$data]);
        $product->created_at = $this->at($added)->utc();
        $product->save();
        $product->variants()->create(['opening_stock' => $stock]);

        return $product;
    }

    /** @param array<array{0: string, 1: int, 2: int, 3: ?int}> $lines name, quantity, sell price, buy price */
    private function order(string $dhakaTime, array $lines, array $data = []): Order
    {
        $subtotal = array_sum(array_map(fn (array $line): int => $line[1] * $line[2], $lines));
        $data = ['status' => OrderStatus::Confirmed, 'delivery_charge' => 0, 'discount' => 0, ...$data];
        $order = Order::create([
            'sales_channel_id' => SalesChannel::website()->id,
            'subtotal' => $subtotal,
            'total' => $subtotal + $data['delivery_charge'] - $data['discount'],
            'created_at' => $this->at($dhakaTime)->utc(),
            ...$data,
        ]);

        foreach ($lines as [$name, $quantity, $price, $buy]) {
            $product = Product::where('name', $name)->first() ?? $this->product($name);
            $order->items()->create(['product_variant_id' => $product->variants()->first()->id, 'product_name' => $name, 'variant_name' => '', 'unit_price' => $price, 'buy_price' => $buy, 'quantity' => $quantity]);
        }

        return $order;
    }

    private function report(string $from = '2026-12-01', string $to = '2026-12-15', ?int $channel = null): ProductReport
    {
        return new ProductReport($this->at($from), $this->at($to), $channel);
    }

    public function test_adds_up_to_the_same_numbers_as_the_sales_report(): void
    {
        $this->order('2026-12-10', [['Vase', 2, 1000, 600], ['Lamp', 1, 500, 300], ['Tray', 2, 250, null]], ['discount' => 300, 'delivery_charge' => 80]);
        $part = $this->order('2026-12-11', [['Vase', 3, 1000, 600], ['Lamp', 1, 500, 300]], ['discount' => 350, 'status' => OrderStatus::Shipped]);
        app(ReturnService::class)->create($part, [$part->items[0]->id => ['quantity' => 1], $part->items[1]->id => ['quantity' => 1]], ReturnReason::cases()[0], ReturnWish::ReturnOnly);
        $this->order('2026-12-11', [['Vase', 9, 1000, 600]], ['status' => OrderStatus::Pending]);

        $sales = (new SalesReport($this->at('2026-12-01'), $this->at('2026-12-15')))->totals();
        $rows = $this->report()->top()->keyBy('name');

        $this->assertSame(['pieces' => $sales['pieces'], 'sales' => $sales['products'], 'products' => 3], $this->report()->totals());
        $this->assertSame([7, 5000], [$sales['pieces'], $sales['products']]);
        // 4000 − 200 and 200 of discount − 4 × 600; the lamp 500 − 50 − 300
        $this->assertSame([4, 4000, 1200], [$rows['Vase']['pieces'], $rows['Vase']['sales'], $rows['Vase']['profit']]);
        $this->assertSame([1, 500, 150], [$rows['Lamp']['pieces'], $rows['Lamp']['sales'], $rows['Lamp']['profit']]);
        $this->assertSame([2, null, 2], [$rows['Tray']['pieces'], $rows['Tray']['profit'], $rows['Tray']['uncosted']]);
        $this->assertSame($sales['profit'], $rows->sum('profit'));
    }

    public function test_sorts_by_sales_pieces_or_profit(): void
    {
        $this->order('2026-12-10', [['Sofa', 1, 9000, 8900], ['Cup', 20, 50, 40], ['Lamp', 2, 1000, 300], ['Old', 30, 100, null]]);
        $names = fn (string $sort): array => $this->report()->top($sort)->pluck('name')->all();

        $this->assertSame(['Sofa', 'Old', 'Lamp', 'Cup'], $names('sales'));
        $this->assertSame(['Old', 'Cup', 'Lamp', 'Sofa'], $names('pieces'));
        $this->assertSame(['Lamp', 'Cup', 'Sofa', 'Old'], $names('profit'));
        $this->assertCount(2, $this->report()->top('sales', 2));
    }

    public function test_days_are_dhaka_days_and_one_channel_can_be_chosen(): void
    {
        $page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
        $this->order('2026-12-09 23:59:59', [['Vase', 1, 1, null]]);
        $this->order('2026-12-10 00:00:00', [['Vase', 1, 10, null]]);
        $this->order('2026-12-10 23:59:59', [['Lamp', 1, 100, null]], ['sales_channel_id' => $page->id]);
        $this->order('2026-12-11 00:00:00', [['Vase', 1, 1000, null]]);

        $this->assertSame(110, $this->report('2026-12-10', '2026-12-10')->totals()['sales']);
        $this->assertSame(['Lamp'], $this->report('2026-12-10', '2026-12-10', $page->id)->top()->pluck('name')->all());
    }

    public function test_groups_by_category(): void
    {
        $category = Category::create(['name' => 'Wall Decor', 'icon' => 'picture']);
        $this->product('Frame', ['category' => $category->slug]);
        $this->product('Mirror', ['category' => $category->slug]);
        $this->order('2026-12-10', [['Frame', 1, 300, null], ['Mirror', 2, 400, null], ['Cup', 1, 50, null]]);

        $this->assertSame([
            ['name' => 'Wall Decor', 'pieces' => 3, 'sales' => 1100],
            ['name' => 'No category', 'pieces' => 1, 'sales' => 50],
        ], $this->report()->categories()->all());
    }

    public function test_lists_what_is_in_stock_and_not_selling(): void
    {
        $this->product('Never sold', ['buy_price' => 700], 3);
        $this->product('Sold long ago', ['price' => 500], 4);
        $this->product('Sold in time', [], 5);
        $this->product('Cancelled only', ['price' => 10], 1);
        $this->product('Came back', ['price' => 20], 1);
        $this->product('Finished', [], 0);
        // The last 30 days are 16 November to 15 December
        $this->product('Added in time', [], 5, '2026-11-16 00:00:00');
        $this->product('Added before', ['price' => 1, 'is_active' => false], 5, '2026-11-15 23:59:59');
        $this->order('2026-11-15 23:59:59', [['Sold long ago', 1, 500, null]]);
        $this->order('2026-11-16 00:00:00', [['Sold in time', 1, 500, null]], ['sales_channel_id' => SalesChannel::where('type', 'shop')->value('id')]);
        $this->order('2026-12-10', [['Cancelled only', 1, 10, null]], ['status' => OrderStatus::Cancelled]);
        $back = $this->order('2026-12-10', [['Came back', 1, 20, null], ['Sold in time', 1, 500, null]], ['status' => OrderStatus::Shipped]);
        app(ReturnService::class)->create($back, [$back->items[0]->id => ['quantity' => 1]], ReturnReason::cases()[0], ReturnWish::ReturnOnly);

        $rows = ProductReport::notSelling(30)->keyBy('name');

        $this->assertSame(['Never sold', 'Sold long ago', 'Came back', 'Cancelled only', 'Added before'], $rows->keys()->all());
        $this->assertSame([3, null, 3000, 2100], [$rows['Never sold']['stock'], $rows['Never sold']['last_sold'], $rows['Never sold']['value'], $rows['Never sold']['cost']]);
        $this->assertSame('2026-11-15', $rows['Sold long ago']['last_sold']->toDateString());
        $this->assertNull($rows['Sold long ago']['cost']);
        $this->assertNull($rows['Cancelled only']['last_sold']);
        $this->assertFalse($rows['Added before']['active']);

        $this->assertFalse(ProductReport::notSelling(60)->contains('name', 'Sold long ago'));
    }

    public function test_page_shows_the_profit_to_the_super_admin_only(): void
    {
        $this->product('Shelf', ['price' => 2000, 'buy_price' => 1357], 1);
        $this->order('2026-12-10', [['Vase', 1, 1000, 387]]);

        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        Livewire::withQueryParams(['sort' => 'profit'])->test(ProductsReport::class)
            ->assertViewHas('selectedSort', 'profit')->assertSee('৳613')->assertSee('৳1,357')->assertSee('Never sold');

        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::withQueryParams(['sort' => 'profit'])->test(ProductsReport::class)
            ->assertViewHas('selectedSort', 'sales')->assertSee('৳1,000')->assertSee('৳2,000')
            ->assertViewHas('products', fn ($rows): bool => $rows->every(fn (array $row): bool => $row['profit'] === null && $row['uncosted'] === null))
            ->assertViewHas('idleProducts', fn ($rows): bool => $rows->every(fn (array $row): bool => $row['cost'] === null))
            ->assertDontSee('Profit')->assertDontSee('buy price')->assertDontSee('613')->assertDontSee('1,357');
    }

    public function test_page_survives_wrong_values_and_an_empty_shop(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::withQueryParams(['sort' => 'nope', 'idle' => '7', 'channel' => 'abc', 'period' => 'nope'])->test(ProductsReport::class)
            ->assertOk()->assertViewHas('selectedSort', 'sales')->assertViewHas('idleDays', 60)
            ->assertSee('1–15 Dec')->assertSee('No sales in these days')->assertSee('Nothing here');
    }

    public function test_long_not_selling_list_opens_on_request(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        foreach (range(1, 12) as $number) {
            $this->product("Shelf {$number}", ['price' => $number], 1);
        }

        Livewire::test(ProductsReport::class)->assertSee('Shelf 12')->assertDontSee('Shelf 2<', false)->assertSee('Show all 12')
            ->set('allIdle', true)->assertSee('Shelf 2<', false)->assertDontSee('Show all');
    }
}
