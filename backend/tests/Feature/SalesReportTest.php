<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Pages\Reports\SalesReport as SalesReportPage;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->travelTo(CarbonImmutable::parse('2026-12-15 14:00', 'Asia/Dhaka'));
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
            'created_at' => CarbonImmutable::parse($dhakaTime, 'Asia/Dhaka')->utc(),
            ...$data,
        ]);

        foreach ($lines as [$name, $quantity, $price, $buy]) {
            $variant = (Product::where('name', $name)->first() ?? Product::create(['name' => $name, 'price' => $price]))->variants()->firstOrCreate([]);
            $order->items()->create(['product_variant_id' => $variant->id, 'product_name' => $name, 'variant_name' => '', 'unit_price' => $price, 'buy_price' => $buy, 'quantity' => $quantity]);
        }

        return $order;
    }

    private function report(string $from, string $to, ?int $channel = null): SalesReport
    {
        return new SalesReport(CarbonImmutable::parse($from, 'Asia/Dhaka'), CarbonImmutable::parse($to, 'Asia/Dhaka'), $channel);
    }

    public function test_adds_up_sales_and_profit(): void
    {
        $this->order('2026-12-10', [['Vase', 2, 1000, 600], ['Lamp', 1, 500, 300]], ['delivery_charge' => 80, 'discount' => 100]);
        $this->order('2026-12-11', [['Vase', 1, 1000, 600]], ['status' => OrderStatus::Delivered]);

        $this->assertSame([
            'orders' => 2, 'products' => 3500, 'delivery' => 80, 'discount' => 100, 'sales' => 3480,
            'pieces' => 4, 'profit' => 1300, 'uncosted' => 0, 'average' => 1740,
        ], $this->report('2026-12-01', '2026-12-15')->totals());
    }

    public function test_only_confirmed_orders_count_and_the_others_are_listed(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->order('2026-12-10', [['Vase', 1, 1000, 600]], ['status' => $status]);
        }
        $report = $this->report('2026-12-10', '2026-12-10');

        $this->assertSame([3, 3000], [$report->totals()['orders'], $report->totals()['sales']]);
        $this->assertEquals(3, $report->topProducts()->sole()->pieces);
        $one = ['orders' => 1, 'total' => 1000];
        $this->assertSame(['pending' => $one, 'cancelled' => $one, 'returned' => $one], $report->notCounted());
    }

    public function test_days_start_and_end_at_midnight_in_dhaka(): void
    {
        $this->order('2026-12-09 23:59:59', [['Vase', 1, 1, null]]);
        $this->order('2026-12-10 00:00:00', [['Vase', 1, 10, null]]);
        $this->order('2026-12-10 23:59:59', [['Vase', 1, 100, null]]);
        $this->order('2026-12-11 00:00:00', [['Vase', 1, 1000, null]]);

        $this->assertSame(110, $this->report('2026-12-10', '2026-12-10')->totals()['sales']);
        $this->assertSame([1, 110, 1000], array_column($this->report('2026-12-09', '2026-12-11')->timeline(), 'sales'));
    }

    public function test_lines_without_a_buy_price_are_left_out_of_the_profit(): void
    {
        // Half of the money has a buy price, so half of the discount belongs to it
        $this->order('2026-12-10', [['Vase', 1, 1000, 600], ['Old Tray', 2, 500, null]], ['discount' => 200]);
        // A free one is a known price
        $this->order('2026-12-10', [['Sample', 1, 50, 0]]);

        $totals = $this->report('2026-12-10', '2026-12-10')->totals();
        $this->assertSame([350, 2], [$totals['profit'], $totals['uncosted']]);
    }

    public function test_long_periods_are_grouped_and_nothing_is_lost(): void
    {
        $this->order('2026-01-01', [['Vase', 1, 1, null]]);
        $this->order('2026-10-20', [['Vase', 1, 10, null]]);
        $this->order('2026-12-15', [['Vase', 1, 100, null]]);

        $this->assertCount(31, $this->report('2026-11-15', '2026-12-15')->timeline());
        $weeks = $this->report('2026-10-16', '2026-12-15')->timeline();
        $this->assertSame([9, '16–22 Oct', '11–15 Dec', 110], [count($weeks), $weeks[0]['label'], $weeks[8]['label'], array_sum(array_column($weeks, 'sales'))]);
        $months = $this->report('2026-01-01', '2026-12-15')->timeline();
        $this->assertSame([12, 'Jan 2026', 'Dec 2026', 111], [count($months), $months[0]['label'], $months[11]['label'], array_sum(array_column($months, 'sales'))]);
    }

    public function test_splits_by_channel_and_lists_the_best_products_first(): void
    {
        $page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
        $this->order('2026-12-10', [['Vase', 1, 1000, null]]);
        $this->order('2026-12-10', [['Lamp', 3, 900, null]], ['sales_channel_id' => $page->id]);

        $report = $this->report('2026-12-10', '2026-12-10');
        $this->assertSame([$page->id, SalesChannel::website()->id], $report->channels()->keys()->all());
        $this->assertSame(['Lamp', 'Vase'], $report->topProducts()->pluck('name')->all());

        $only = $this->report('2026-12-10', '2026-12-10', $page->id);
        $this->assertSame(2700, $only->totals()['sales']);
        $this->assertSame(['Lamp'], $only->topProducts()->pluck('name')->all());
    }

    public function test_page_compares_with_the_same_days_before(): void
    {
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        $this->order('2026-12-10', [['Vase', 3, 1000, 600]]);
        $this->order('2026-11-15 23:00', [['Vase', 2, 1000, 600]]);
        $this->order('2026-11-16', [['Vase', 1, 7777, 600]]); // after the 15th: not compared

        Livewire::test(SalesReportPage::class)
            ->assertSee('1–15 Dec')->assertSee('1–15 Nov')
            ->assertSee('৳3,000')->assertSee('+50%')->assertSee('৳2,000')
            ->assertSee('Profit')->assertSee('৳1,200')
            ->call('choosePeriod', 'last_month')
            ->assertSee('1–30 Nov')->assertSee('1–31 Oct')->assertSee('৳9,777')
            ->call('choosePeriod', 'today')
            ->assertSee('No sales in these days');
    }

    public function test_only_the_super_admin_gets_the_profit(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->order('2026-12-10', [['Vase', 1, 1000, 387]]);

        Livewire::test(SalesReportPage::class)->assertSee('৳1,000')->assertSee('Pieces sold')
            ->assertDontSee('Profit')->assertDontSee('buy price')->assertDontSee('613')->assertDontSee('387');
    }

    public function test_dates_from_the_address_bar_are_made_safe(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $page = fn (array $query) => Livewire::withQueryParams(['period' => 'custom', ...$query])->test(SalesReportPage::class)->assertOk();

        $page(['from' => '2026-12-12', 'to' => '2026-12-10'])->assertSee('10–12 Dec'); // the wrong way round
        $page(['from' => 'x', 'to' => '2026-99-99', 'channel' => 'abc'])->assertSee('15 Dec');
        $page(['from' => '2026-12-14', 'to' => '2030-01-01'])->assertSee('14–15 Dec');
        $page(['from' => '2000-01-01', 'to' => '2026-12-15'])->assertSee('15 Dec 2025 – 15 Dec 2026');
        Livewire::withQueryParams(['period' => 'nope'])->test(SalesReportPage::class)->assertSee('1–15 Dec');
    }

    public function test_choosing_dates_starts_from_the_days_on_the_screen(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(SalesReportPage::class)->call('choosePeriod', 'week')->call('choosePeriod', 'custom')
            ->assertSet('from', '2026-12-09')->assertSet('to', '2026-12-15');
    }
}
