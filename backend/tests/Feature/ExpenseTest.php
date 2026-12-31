<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Filament\Pages\Finance\FinancialReports;
use App\Filament\Pages\Reports\SalesReport as SalesReportPage;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Models\Admin;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Services\ProfitReport;
use App\Services\ReturnService;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['amount' => 15000, 'category' => 'rent', 'spent_on' => '2026-12-15', 'method' => 'cash', 'note' => 'December rent'];

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        // Already the 15th in Dhaka, still the 14th in UTC
        $this->travelTo(CarbonImmutable::parse('2026-12-15 02:00', 'Asia/Dhaka'));
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
    }

    private function expense(string $day, int $amount, ExpenseCategory $category = ExpenseCategory::Rent): Expense
    {
        return Expense::create(['amount' => $amount, 'category' => $category, 'spent_on' => $day, 'method' => PaymentMethod::Cash]);
    }

    private function order(string $dhakaDay, int $quantity, int $price, ?int $buy, array $data = []): Order
    {
        $data = ['status' => OrderStatus::Confirmed, 'delivery_charge' => 0, 'discount' => 0, ...$data];
        $order = Order::create([
            'sales_channel_id' => SalesChannel::website()->id,
            'subtotal' => $quantity * $price,
            'total' => $quantity * $price + $data['delivery_charge'] - $data['discount'],
            'created_at' => CarbonImmutable::parse($dhakaDay, 'Asia/Dhaka')->utc(),
            ...$data,
        ]);
        $variant = Product::create(['name' => "Vase {$order->id}", 'price' => $price])->variants()->firstOrCreate([]);
        $order->items()->create(['product_variant_id' => $variant->id, 'product_name' => 'Vase', 'variant_name' => '', 'unit_price' => $price, 'buy_price' => $buy, 'quantity' => $quantity]);

        return $order;
    }

    private function report(string $from, string $to): ProfitReport
    {
        return new ProfitReport(CarbonImmutable::parse($from, 'Asia/Dhaka'), CarbonImmutable::parse($to, 'Asia/Dhaka'));
    }

    public function test_super_admin_adds_changes_and_deletes_an_expense(): void
    {
        Livewire::test(ManageExpenses::class)->callAction('create', data: self::FORM)->assertHasNoActionErrors()
            ->assertSee('Shop rent')->assertSee('December rent')->assertSee('Total: ৳15,000');

        $expense = Expense::sole();
        $this->assertSame(['2026-12-15', auth('admin')->id()], [$expense->spent_on->toDateString(), $expense->admin_id]);

        Livewire::test(ManageExpenses::class)
            ->callAction(TestAction::make('edit')->table($expense), data: ['amount' => 16000])
            ->assertHasNoActionErrors();
        $this->assertSame(16000, $expense->fresh()->amount);

        Livewire::test(ManageExpenses::class)->callAction([TestAction::make('edit')->table($expense), TestAction::make('delete')]);
        $this->assertModelMissing($expense);
    }

    public function test_wrong_expenses_are_refused(): void
    {
        foreach ([
            'amount' => ['amount' => 0],
            'spent_on' => ['spent_on' => '2026-12-16'],
            'category' => ['category' => 'products'],
            'note' => ['category' => 'other', 'note' => ''],
        ] as $field => $wrong) {
            Livewire::test(ManageExpenses::class)->callAction('create', data: [...self::FORM, ...$wrong])->assertHasActionErrors([$field]);
        }
        $this->assertSame(0, Expense::count());

        Livewire::test(ManageExpenses::class)->callAction('create', data: [...self::FORM, 'note' => ''])->assertHasNoActionErrors();
    }

    public function test_the_total_follows_the_filters(): void
    {
        $this->expense('2026-11-30', 1);
        $this->expense('2026-12-01', 20);
        $this->expense('2026-12-15', 300, ExpenseCategory::Ads);

        Livewire::test(ManageExpenses::class)->assertSee('Total: ৳321')
            ->filterTable('month', '2026-12')->assertSee('Total: ৳320')
            ->filterTable('category', 'ads')->assertSee('Total: ৳300');
    }

    public function test_other_staff_cannot_open_the_pages(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(ExpenseResource::getUrl())->assertForbidden();
        $this->get(FinancialReports::getUrl())->assertForbidden();
        $this->get(SalesReportPage::getUrl())->assertOk()->assertDontSee('after expenses');
    }

    public function test_net_profit_is_the_profit_minus_the_expenses_of_those_days(): void
    {
        $this->order('2026-12-01', 2, 1000, 600, ['delivery_charge' => 80, 'discount' => 100]);
        $this->order('2026-12-15', 1, 500, null);
        $this->expense('2026-11-30', 7777);
        $this->expense('2026-12-01', 300);
        $this->expense('2026-12-15', 50, ExpenseCategory::Ads);
        $this->expense('2026-12-15', 400, ExpenseCategory::Ads);

        $report = $this->report('2026-12-01', '2026-12-15');
        $this->assertSame([
            'products' => 2500, 'discount' => 100, 'cost' => 1200, 'unknown' => 500,
            'uncosted' => 1, 'profit' => 700, 'expenses' => 750, 'net' => -50,
        ], $report->totals());
        $this->assertSame(['Ads' => 450, 'Shop rent' => 300], $report->byCategory()->all());

        $timeline = $report->timeline();
        $this->assertSame(['label' => '1 Dec', 'profit' => 700, 'expenses' => 300, 'net' => 400], $timeline[0]);
        $this->assertSame(-50, array_sum(array_column($timeline, 'net')));
    }

    public function test_a_long_period_keeps_every_expense(): void
    {
        $this->expense('2026-01-01', 1);
        $this->expense('2026-10-31', 10);
        $this->expense('2026-12-15', 100);

        $months = $this->report('2026-01-01', '2026-12-15')->timeline();
        $this->assertSame([12, 1, 10, 100], [count($months), $months[0]['expenses'], $months[9]['expenses'], $months[11]['expenses']]);
    }

    public function test_returned_pieces_leave_the_profit_the_same_way_as_in_the_sales_report(): void
    {
        $order = $this->order('2026-12-10', 3, 1000, 600, ['status' => OrderStatus::Shipped, 'discount' => 300]);
        app(ReturnService::class)->create($order, [$order->items()->sole()->id => ['quantity' => 1]], ReturnReason::cases()[0], ReturnWish::ReturnOnly);

        $totals = $this->report('2026-12-10', '2026-12-10')->totals();
        $day = CarbonImmutable::parse('2026-12-10', 'Asia/Dhaka');
        $this->assertSame([600, 1200, 0], [$totals['profit'], $totals['cost'], $totals['unknown']]);
        $this->assertSame((new SalesReport($day, $day))->totals()['profit'], $totals['profit']);
    }

    public function test_the_page_shows_a_loss_and_the_days_before(): void
    {
        $this->order('2026-12-10', 1, 1000, 600);
        $this->expense('2026-12-12', 2400);
        $this->expense('2026-11-12', 900);

        Livewire::test(FinancialReports::class)
            ->assertSee('1–15 Dec')->assertSee('1–15 Nov')
            ->assertSee('৳400')->assertSee('৳2,400')->assertSee('−৳2,000')->assertSee('Before: ৳900')
            ->call('choosePeriod', 'today')->assertSee('No expenses written for these days');
    }
}
