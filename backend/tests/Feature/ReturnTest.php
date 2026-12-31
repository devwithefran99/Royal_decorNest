<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Exceptions\ShopRuleException;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Returns\Pages\ListReturns;
use App\Filament\Resources\Returns\Pages\ViewReturn;
use App\Filament\Resources\Returns\ReturnResource;
use App\Filament\Widgets\ShopStats;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Models\StockMovement;
use App\Services\OrderService;
use App\Services\ReturnService;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReturnTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orders;

    private ReturnService $returns;

    private ProductVariant $vase;

    private ProductVariant $lamp;

    private SalesChannel $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->create(), 'admin');
        Filament::setCurrentPanel('admin');
        $this->orders = app(OrderService::class);
        $this->returns = app(ReturnService::class);
        $this->vase = Product::create(['name' => 'Gold Vase', 'price' => 1000, 'buy_price' => 600])->variants()->create(['opening_stock' => 10]);
        $this->lamp = Product::create(['name' => 'Lamp', 'price' => 500, 'buy_price' => 300])->variants()->create(['opening_stock' => 10]);
        $this->page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
    }

    /** 2 vases (৳1,000) and 1 lamp (৳500), ৳250 off, ৳80 delivery: ৳2,330. The rider is with the customer. */
    private function order(array $changes = []): Order
    {
        $order = $this->orders->createManual([...[
            'sales_channel_id' => $this->page->id,
            'items' => [
                ['product_variant_id' => $this->vase->id, 'quantity' => 2, 'unit_price' => 1000],
                ['product_variant_id' => $this->lamp->id, 'quantity' => 1, 'unit_price' => 500],
            ],
            'customer_name' => 'Rahim', 'customer_phone' => '01712345678', 'address' => 'House 1, Mugda',
            'zone' => 'inside', 'delivery_charge' => 80, 'discount' => 250,
        ], ...$changes]);
        $this->orders->ship($order);

        return $order->fresh();
    }

    private function giveBack(Order $order, int $vases, int $lamps = 0, ReturnReason $reason = ReturnReason::ChangedMind, ReturnWish $wants = ReturnWish::Exchange, int $damagedVases = 0): OrderReturn
    {
        [$vase, $lamp] = $order->items()->orderBy('id')->pluck('id')->all();

        return $this->returns->create($order, [
            $vase => ['quantity' => $vases, 'damaged' => $damagedVases],
            $lamp => ['quantity' => $lamps],
        ], $reason, $wants);
    }

    private function replace(OrderReturn $return, ProductVariant $variant, int $price, array $changes = []): Order
    {
        return $this->orders->createManual([...[
            'sales_channel_id' => $return->order->sales_channel_id,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => $price]],
            'customer_name' => 'Rahim', 'customer_phone' => '01712345678', 'address' => 'House 1, Mugda', 'zone' => 'inside', 'delivery_charge' => 0,
        ], ...$changes], exchange: $return);
    }

    private function assertStock(int $vases, int $lamps): void
    {
        $this->assertSame([$vases, $lamps], [$this->vase->fresh()->stock, $this->lamp->fresh()->stock]);
        $this->assertSame($vases, (int) StockMovement::where('product_variant_id', $this->vase->id)->sum('change'));
    }

    private function assertRefused(string $message, callable $work): void
    {
        try {
            $work();
        } catch (ShopRuleException $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }

        $this->fail("Not refused: {$message}");
    }

    public function test_the_customer_keeps_a_part_and_pays_only_for_that(): void
    {
        $order = $this->order();
        $this->assertStock(8, 9);
        $this->assertRefused('Only 2 of Gold Vase', fn () => $this->giveBack($order, vases: 3));
        $this->assertRefused('Choose what came back', fn () => $this->giveBack($order, vases: 0));
        $this->assertRefused('damaged than came back', fn () => $this->giveBack($order, vases: 1, damagedVases: 2));
        $this->assertStock(8, 9);

        $return = $this->giveBack($order, vases: 1);

        $this->assertSame([900, 0, OrderStatus::Delivered, 1430], [$return->goods_value, $return->credit, $order->status, $order->toCollect()]);
        $this->assertNotNull($order->delivered_at);
        $this->assertTrue($order->isPartReturned());
        $this->assertStock(9, 9);
    }

    public function test_the_whole_parcel_comes_back(): void
    {
        $order = $this->order();
        $return = $this->giveBack($order, 2, 1, ReturnReason::Refused, ReturnWish::ReturnOnly, damagedVases: 1);

        $this->assertSame([2250, OrderStatus::Returned, false], [$return->goods_value, $order->status, $return->waitsForReplacement()]);
        $this->assertStock(9, 10);
    }

    public function test_nothing_is_taken_back_after_the_rider_left(): void
    {
        $delivered = $this->order();
        $this->orders->deliver($delivered);
        $this->assertRefused('only while the rider is with the customer', fn () => $this->giveBack($delivered, vases: 1));

        $partReturned = $this->order();
        $this->giveBack($partReturned, vases: 1);
        $this->assertRefused('only while the rider is with the customer', fn () => $this->giveBack($partReturned, vases: 1));
        Livewire::test(ViewOrder::class, ['record' => $delivered->id])->assertActionHidden('return');
        $this->assertStock(7, 8);
    }

    public function test_an_advance_pays_for_what_was_kept_and_then_for_the_exchange(): void
    {
        $advance = fn (int $amount): array => ['advance' => $amount, 'advance_method' => 'bkash'];

        // Kept ৳1,430 worth, so ৳500 is used up
        $small = $this->order($advance(500));
        $this->assertSame([0, 930], [$this->giveBack($small, vases: 1)->credit, $small->toCollect()]);

        $big = $this->order($advance(2000));
        $this->assertSame([570, 0], [$this->giveBack($big, vases: 1)->credit, $big->toCollect()]);

        $all = $this->giveBack($this->order($advance(500)), 2, 1);
        $this->assertSame(500, $all->credit);
        $exchange = $this->replace($all, $this->vase, 1000, ['delivery_charge' => 80]);
        $this->assertSame([500, 580, 0], [$exchange->exchange_credit, $exchange->toCollect(), $all->fresh()->creditLeft()]);
        $this->assertRefused('left to pay, ৳580', fn () => $this->orders->recordAdvance($exchange, 581, PaymentMethod::Cash));

        // It goes along to the next one, too
        $this->orders->ship($exchange);
        $again = $this->returns->create($exchange, [$exchange->items->sole()->id => ['quantity' => 1]], ReturnReason::Damaged, ReturnWish::ReturnOnly);
        $this->assertSame(500, $again->creditLeft());
    }

    public function test_one_payment_is_not_counted_twice_on_the_exchange(): void
    {
        $return = $this->giveBack($this->order(['advance' => 500, 'advance_method' => 'bkash', 'advance_trx' => 'ABC1']), 2, 1);
        $exchange = $this->replace($return, $this->vase, 1000);

        $this->assertRefused('already on order', fn () => $this->orders->recordAdvance($exchange, 500, PaymentMethod::Bkash, 'abc1'));
        $this->orders->cancel($exchange);
        $this->orders->recordAdvance($next = $this->order(), 500, PaymentMethod::Bkash, 'abc1');
        $this->assertSame(500, $next->advance);
    }

    public function test_a_shop_sale_is_already_paid(): void
    {
        $order = $this->order(['sales_channel_id' => SalesChannel::where('type', 'shop')->sole()->id]);

        $this->assertSame(900, $this->giveBack($order, vases: 1)->credit);
    }

    public function test_an_exchange_waits_until_it_is_sent(): void
    {
        $return = $this->giveBack($this->order(), vases: 1);
        $waiting = fn (): array => [$return->fresh()->waitsForReplacement(), OrderReturn::waiting()->count(), OrderReturn::settled()->count()];
        $this->assertSame([true, 1, 0], $waiting());

        $exchange = $this->replace($return, $this->lamp, 500);
        $this->assertSame([false, 0, 1], $waiting());
        $this->assertStock(9, 8);
        $this->assertRefused("already made: {$exchange->number}", fn () => $this->replace($return, $this->lamp, 500));
        $this->assertRefused("already made: {$exchange->number}", fn () => $this->returns->withoutExchange($return));

        $this->orders->cancel($exchange);
        $this->assertSame([true, 1, 0], $waiting());
        $this->returns->withoutExchange($return);
        $this->assertSame([false, 0, 1], $waiting());
    }

    public function test_deleting_puts_back_only_what_the_customer_still_has(): void
    {
        $order = $this->order();
        $exchange = $this->replace($this->giveBack($order, vases: 1), $this->lamp, 500);
        $this->assertRefused("{$exchange->number} was sent as a replacement", fn () => $this->orders->delete($order));

        $this->orders->delete($exchange);
        $this->orders->delete($order);
        $this->assertStock(10, 10);
        $this->assertSame(0, OrderReturn::count());
    }

    public function test_returned_pieces_leave_the_sales(): void
    {
        $this->giveBack($this->order(), vases: 1, damagedVases: 1);
        $today = CarbonImmutable::now('Asia/Dhaka')->startOfDay();
        $report = new SalesReport($today, $today);

        $this->assertSame([
            'orders' => 1, 'products' => 1500, 'delivery' => 80, 'discount' => 150, 'sales' => 1430,
            'pieces' => 2, 'profit' => 450, 'uncosted' => 0, 'average' => 1430,
        ], $report->totals());
        $this->assertEquals([['Gold Vase', 1, 1000], ['Lamp', 1, 500]], $report->topProducts()->map(fn ($p): array => [$p->name, $p->pieces, $p->sales])->all());
        Livewire::test(ShopStats::class)->assertSee('৳1,430');

        $this->giveBack($this->order(), vases: 2);
        $this->assertEquals(1, (new SalesReport($today, $today))->topProducts()->firstWhere('name', 'Gold Vase')->pieces);
    }

    public function test_return_from_the_admin(): void
    {
        $order = $this->order();
        [$vase, $lamp] = $order->items->pluck('id')->all();
        $page = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id]);
        $data = fn (int $quantity, int $damaged = 0): array => [
            'items' => [$vase => ['quantity' => $quantity, 'damaged' => $damaged], $lamp => ['quantity' => 0, 'damaged' => 0]], 'reason' => 'damaged', 'wants' => 'exchange',
        ];

        $page()->mountAction('return')->assertActionDataSet(["items.{$vase}.quantity" => 2, "items.{$lamp}.quantity" => 1]);
        $page()->callAction('return', data: $data(3))->assertHasActionErrors(["items.{$vase}.quantity"]);
        $page()->callAction('return', data: $data(1, 2))->assertHasActionErrors(["items.{$vase}.damaged"]);
        $page()->callAction('return', data: [...$data(1), 'wants' => null])->assertHasActionErrors(['wants']);
        $page()->callAction('return', data: $data(1, 1))->assertHasNoActionErrors()->assertRedirect(ReturnResource::getUrl('view', ['record' => OrderReturn::sole()]));

        $return = OrderReturn::sole();
        $page()->assertSee(['Part returned', 'Send exchange', '1 came back', 'Collected on delivery', '৳1,430']);
        Livewire::test(ListOrders::class)->assertSee('Part returned');
        Livewire::test(ListReturns::class)->assertCanSeeTableRecords([$return])->assertSee(['Rahim', 'Gold Vase × 1'])
            ->searchTable($order->number)->assertCanSeeTableRecords([$return])
            ->searchTable('nobody')->assertCanNotSeeTableRecords([$return]);

        $view = fn () => Livewire::test(ViewReturn::class, ['record' => $return->id]);
        $view()->assertSee('1 damaged')->assertActionVisible('replace')->callAction('withoutExchange')->assertHasNoActionErrors();
        $view()->assertSee(['Return only', 'Done'])->assertActionHidden('withoutExchange')->assertActionVisible('replace');
        Livewire::test(ListReturns::class)->assertCanNotSeeTableRecords([$return])->set('activeTab', 'done')->assertCanSeeTableRecords([$return]);
    }

    public function test_the_exchange_form_is_filled_in(): void
    {
        $website = SalesChannel::website();
        $order = $this->order();
        $order->update(['sales_channel_id' => $website->id]);
        $return = $this->giveBack($order->fresh(), vases: 1, reason: ReturnReason::Damaged);
        $url = ['return' => $return->id];

        // Not our mistake: delivery is paid again. Our mistake: only the product.
        $other = $this->giveBack($this->order(), vases: 1);
        Livewire::withQueryParams(['return' => $other->id])->test(CreateOrder::class)->assertSet('data.delivery_charge', 80);
        Livewire::withQueryParams($url)->test(CreateOrder::class)
            ->assertSee("Exchange for {$order->number}")
            ->assertSet('data.sales_channel_id', $website->id)
            ->assertSet('data.customer_name', 'Rahim')
            ->assertSet('data.delivery_charge', 0)
            ->call('create')->assertHasNoFormErrors();

        $exchange = Order::latest('id')->first();
        $this->assertSame([$website->id, $return->id, 900], [$exchange->sales_channel_id, $exchange->exchange_return_id, $exchange->toCollect()]);
        Livewire::test(ViewOrder::class, ['record' => $exchange->id])->assertSee(['Exchange for', $order->number]);
        Livewire::test(ViewReturn::class, ['record' => $return->id])->assertSee($exchange->number)->assertActionHidden('replace');

        // Already exchanged: a normal, empty order
        Livewire::withQueryParams($url)->test(CreateOrder::class)->assertSet('exchangeReturnId', null)->assertSet('data.customer_name', null);
    }

    public function test_the_form_shows_what_was_paid_before(): void
    {
        $return = $this->giveBack($this->order(['advance' => 500, 'advance_method' => 'bkash']), 2, 1);

        Livewire::withQueryParams(['return' => $return->id])->test(CreateOrder::class)->assertSee(['paid before ৳500', '৳1,830']);
    }
}
