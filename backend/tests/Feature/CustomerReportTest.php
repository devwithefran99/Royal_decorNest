<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Filament\Pages\Reports\CustomersReport;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\SalesChannel;
use App\Services\CustomerReport;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerReportTest extends TestCase
{
    use RefreshDatabase;

    private const RAHIM = '01712345678';

    private const KARIM = '01812345678';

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

    private function order(string $dhakaTime, ?string $phone, int $total, array $data = []): Order
    {
        return Order::create([
            'sales_channel_id' => SalesChannel::website()->id,
            'status' => OrderStatus::Delivered,
            'customer_phone' => $phone,
            'customer_name' => $phone ? 'Rahim' : null,
            'subtotal' => $total,
            'total' => $total,
            'created_at' => $this->at($dhakaTime)->utc(),
            ...$data,
        ]);
    }

    private function giveBack(Order $order, int $value): OrderReturn
    {
        return $order->returns()->create(['reason' => ReturnReason::cases()[0], 'wants' => ReturnWish::Exchange, 'goods_value' => $value]);
    }

    private function report(string $from = '2026-12-01', string $to = '2026-12-15', ?int $channel = null): CustomerReport
    {
        return new CustomerReport($this->at($from), $this->at($to), $channel);
    }

    public function test_one_number_is_one_customer_with_or_without_an_account(): void
    {
        $account = Customer::factory()->create(['phone' => self::RAHIM]);
        $this->order('2026-12-02', self::RAHIM, 1000, ['customer_name' => 'Old name']);
        $this->order('2026-12-10', self::RAHIM, 500, ['customer_id' => $account->id, 'customer_name' => 'New name']);
        $this->order('2026-12-11', self::KARIM, 300);
        $this->order('2026-12-11', self::KARIM, 9999, ['status' => OrderStatus::Pending]);

        $this->assertSame(['customers' => 2, 'new' => 2, 'returning' => 0, 'average' => 900], $this->report()->totals());
        $this->assertSame([
            ['phone' => self::RAHIM, 'name' => 'New name', 'orders' => 2, 'spent' => 1500, 'ever' => 2, 'is_new' => true, 'customer_id' => $account->id],
            ['phone' => self::KARIM, 'name' => 'Rahim', 'orders' => 1, 'spent' => 300, 'ever' => 1, 'is_new' => true, 'customer_id' => null],
        ], $this->report()->top()->all());
    }

    public function test_new_or_bought_before_looks_at_sales_on_every_channel(): void
    {
        $page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
        $this->order('2026-11-30 23:59:59', self::RAHIM, 100, ['sales_channel_id' => $page->id]);
        $this->order('2026-12-01 00:00:00', self::RAHIM, 200);
        // A cancelled order is not buying
        $this->order('2026-11-20', self::KARIM, 100, ['status' => OrderStatus::Cancelled]);
        $this->order('2026-12-15 01:00', self::KARIM, 300);

        $report = $this->report(channel: SalesChannel::website()->id);
        $this->assertSame(['customers' => 2, 'new' => 1, 'returning' => 1, 'average' => 250], $report->totals());
        $this->assertSame([self::KARIM => [1, true], self::RAHIM => [2, false]], $report->top()->mapWithKeys(fn (array $row): array => [$row['phone'] => [$row['ever'], $row['is_new']]])->all());
        $this->assertSame(['new' => 300, 'returning' => 200], $report->money());
        $this->assertSame(0, $this->report(channel: $page->id)->totals()['customers']);
    }

    public function test_replacement_is_not_buying_again(): void
    {
        // Kept a part, so both orders are sales
        $kept = $this->giveBack($this->order('2026-12-02', self::RAHIM, 1000), 400);
        $this->order('2026-12-04', self::RAHIM, 450, ['exchange_return_id' => $kept->id]);
        // Gave everything back, so only the replacement is a sale
        $all = $this->giveBack($this->order('2026-12-02', self::KARIM, 800, ['status' => OrderStatus::Returned]), 800);
        $this->order('2026-12-04', self::KARIM, 700, ['exchange_return_id' => $all->id]);

        $rows = $this->report()->top()->keyBy('phone');
        $this->assertSame([1, 1, 1050], [$rows[self::RAHIM]['orders'], $rows[self::RAHIM]['ever'], $rows[self::RAHIM]['spent']]);
        $this->assertSame([1, 1, 700], [$rows[self::KARIM]['orders'], $rows[self::KARIM]['ever'], $rows[self::KARIM]['spent']]);
    }

    public function test_sales_without_a_number_are_apart_and_nothing_is_lost(): void
    {
        $this->order('2026-12-02', null, 400);
        $this->order('2026-12-03', null, 600);
        $this->giveBack($this->order('2026-12-04', self::RAHIM, 1000), 250);

        $report = $this->report();
        $this->assertSame(['orders' => 2, 'sales' => 1000], $report->unknown());
        $this->assertSame(1, $report->totals()['customers']);
        $this->assertSame((new SalesReport($this->at('2026-12-01'), $this->at('2026-12-15')))->totals()['sales'], 1000 + $report->top()->sum('spent'));
    }

    public function test_sorts_by_money_or_times_bought(): void
    {
        $this->order('2026-12-02', self::RAHIM, 5000);
        $this->order('2026-12-02', self::KARIM, 100);
        $this->order('2026-12-03', self::KARIM, 100);

        $this->assertSame([self::RAHIM, self::KARIM], $this->report()->top('spent')->pluck('phone')->all());
        $this->assertSame([self::KARIM, self::RAHIM], $this->report()->top('orders')->pluck('phone')->all());
    }

    public function test_page_links_to_the_customer_or_to_the_orders_of_the_number(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $account = Customer::factory()->create(['phone' => self::RAHIM]);
        $this->order('2026-12-02', self::RAHIM, 1000);
        $this->order('2026-12-02', self::KARIM, 300);
        $this->order('2026-12-02', null, 77);

        Livewire::test(CustomersReport::class)
            ->assertSee(CustomerResource::getUrl('view', ['record' => $account->id]))
            ->assertSee(OrderResource::getUrl('index', ['search' => self::KARIM]))
            ->assertSee('1 sale without a mobile number')->assertSee('৳77');
    }

    public function test_page_survives_wrong_values_and_an_empty_shop(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::withQueryParams(['sort' => 'nope', 'channel' => 'abc', 'period' => 'nope'])->test(CustomersReport::class)
            ->assertOk()->assertViewHas('selectedSort', 'spent')->assertSee('1–15 Dec')->assertSee('No customers with a mobile number');
    }
}
