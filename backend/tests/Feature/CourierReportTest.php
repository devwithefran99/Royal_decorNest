<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Filament\Pages\Delivery\CodReconciliation;
use App\Filament\Pages\Delivery\Shipments;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Admin;
use App\Models\CourierPayment;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Services\CourierPayments;
use App\Services\DeliveryReport;
use App\Services\OrderService;
use App\Services\ReturnService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** The delivery dashboard, Steadfast's payments, and what a number did before. */
class CourierReportTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $vase;

    private OrderService $orders;

    /** @var array<int, array<int, array<string, mixed>>> the pretend Steadfast's payments, page by page */
    private array $pages = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        Filament::setCurrentPanel('admin');
        SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
        $this->vase = Product::create(['name' => 'Gold Vase', 'price' => 1000, 'buy_price' => 600])->variants()->create(['opening_stock' => 500]);
        $this->orders = app(OrderService::class);

        config(['services.steadfast.key' => 'test-key', 'services.steadfast.secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([
            '*/payments?*' => fn (Request $request) => Http::response(['status' => 200, 'payments' => array_map(
                fn (array $payment): array => array_diff_key($payment, ['consignments' => 0]), $this->pages[(int) $request['page']] ?? [])]),
            '*/payments/*' => fn (Request $request) => Http::response(['status' => 200, 'payment' => collect($this->pages)->flatten(1)->firstWhere('payment_id', basename($request->url()))]),
            '*/get_balance' => Http::response(['status' => 200, 'current_balance' => 4321]),
        ]);
    }

    /** ৳1,000 and ৳80 delivery. */
    private function order(string $phone = '01712345678', bool $confirm = true, int $quantity = 1): Order
    {
        return $this->orders->createManual([
            'sales_channel_id' => SalesChannel::where('type', 'page')->value('id'),
            'items' => [['product_variant_id' => $this->vase->id, 'quantity' => $quantity, 'unit_price' => 1000]],
            'customer_name' => 'Rahim', 'customer_phone' => $phone, 'address' => 'Mugda', 'zone' => 'inside', 'delivery_charge' => 80,
        ], $confirm)->fresh();
    }

    private function parcel(string $status = 'pending', string $phone = '01712345678', int $quantity = 1): Order
    {
        $order = $this->order($phone, quantity: $quantity);
        $order->update(['courier_claimed_at' => now(), 'courier_id' => (string) (900 + $order->id), 'courier_code' => 'TRK1', 'courier_status' => $status, 'courier_cod' => $order->toCollect()]);
        $this->orders->ship($order);
        if ($status === 'delivered') {
            $this->orders->deliver($order);
        }

        return $order->fresh();
    }

    private function comesBack(Order $order, int $quantity, ReturnReason $reason = ReturnReason::Refused): void
    {
        app(ReturnService::class)->create($order, [$order->items()->sole()->id => ['quantity' => $quantity]], $reason, ReturnWish::ReturnOnly);
    }

    /** @param array<int|string, int> $parcels what was collected, by parcel ID */
    private function payment(string $id, array $parcels, string $label = 'paid', string $made = 'now'): array
    {
        $amount = array_sum($parcels);
        $made = CarbonImmutable::parse($made, 'Asia/Dhaka')->format('Y-m-d H:i:s');

        return [
            'payment_id' => $id, 'amount' => $amount, 'charges' => 70, 'due_bills' => 5, 'paid_bills' => 0, 'total' => $amount - 75, 'method' => 'bank',
            'status_label' => $label, 'created_at' => $made, 'ready_at' => $made, 'paid_at' => $label === 'paid' ? $made : null,
            'consignments' => collect($parcels)->map(fn (int $cod, int|string $parcel): array => ['consignment_id' => (int) $parcel, 'cod_amount' => $cod, 'status' => 'delivered', 'recipient_name' => 'Secret Person', 'recipient_phone' => '01999999999'])->values()->all(),
        ];
    }

    private function read(): int
    {
        return app(CourierPayments::class)->read();
    }

    public function test_every_parcel_is_in_one_group(): void
    {
        $now = CarbonImmutable::parse('2026-12-20 12:00', 'Asia/Dhaka');
        // Just before midnight in Dhaka is still the day before
        $this->travelTo($now->startOfDay()->subMinute());
        $yesterday = $this->parcel();
        $this->travelTo($now->startOfDay());
        $this->parcel('delivered');
        $this->travelTo($now);

        foreach (['delivered', 'in_review', 'delivered_approval_pending', 'a_new_word', 'hold', 'unknown', 'partial_delivered', 'cancelled'] as $status) {
            $this->parcel($status);
        }
        $this->comesBack($this->parcel(quantity: 2), 1);
        $this->comesBack($this->parcel('cancelled'), 1);
        $this->order(); // not sent

        $today = new DeliveryReport($now->startOfDay(), $now->startOfDay());
        $expected = ['sent' => 11, 'taken' => 2, 'way' => 3, 'hold' => 2, 'part' => 2, 'back' => 2, 'success' => 50];
        $this->assertSame($expected, $today->totals());
        foreach (array_keys(DeliveryReport::GROUPS) as $group) {
            $this->assertSame($expected[$group], $today->orders($group)->count(), $group);
        }

        $before = new DeliveryReport($now->startOfDay()->subDay(), $now->startOfDay()->subDay());
        $this->assertSame([1, null], [$before->totals()['sent'], $before->totals()['success']]);
        $this->assertSame([$yesterday->id], $before->orders()->pluck('id')->all());

        // The graph: one day alone shows the two weeks up to it
        $graph = $today->timeline();
        $this->assertCount(14, $graph);
        $this->assertSame(['label' => '20 Dec', 'taken' => 2, 'way' => 3, 'hold' => 2, 'part' => 2, 'back' => 2], $graph[13]);
        $this->assertSame(['label' => '19 Dec', 'taken' => 0, 'way' => 1, 'hold' => 0, 'part' => 0, 'back' => 0], $graph[12]);
        $this->assertCount(20, (new DeliveryReport($now->startOfMonth(), $now->startOfDay()))->timeline());

        // On the way 4, on hold 2; not the two coming back. Delivered: 2, and the one that kept a part.
        $this->assertSame(['parcels' => 6, 'cod' => 6 * 1080, 'today' => 3], DeliveryReport::now());
    }

    public function test_the_dashboard_shows_the_orders_of_a_number(): void
    {
        [$taken, $way] = [$this->parcel('delivered'), $this->parcel()];
        app(CourierPayments::class)->readBalance();

        $page = Livewire::test(Shipments::class)->assertSee(['100%', '৳4,321'])->assertCanSeeTableRecords([$taken, $way])
            ->call('show', 'way')->assertCanSeeTableRecords([$way])->assertCanNotSeeTableRecords([$taken])
            ->call('choosePeriod', 'yesterday')->assertCanNotSeeTableRecords([$way]);
        $page->call('choosePeriod', 'custom')->assertSee('From')->set('group', "x' OR 1=1")->assertOk();

        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(Shipments::class)->assertOk()->assertDontSee('4,321');
        $this->assertFalse(CodReconciliation::canAccess());
        $this->get(CodReconciliation::getUrl())->assertForbidden();
    }

    public function test_payments_are_read_page_by_page(): void
    {
        $this->pages = [1 => [$this->payment('OLD', [1 => 500], made: '-1 year')]];
        $this->assertSame(0, $this->read());
        Http::assertNothingSent(); // nothing was ever sent, so nothing can be paid

        [$first, $second, $open] = [$this->parcel('delivered'), $this->parcel('delivered'), $this->parcel('delivered')];
        $this->pages[1][] = $this->payment('A', [$first->courier_id => 1080, 5 => 300, 6 => 0]);
        $this->pages[2] = [$this->payment('B', [$second->courier_id => 1080], 'processing')];

        $this->assertSame(2, $this->read());
        $payment = CourierPayment::where('payment_id', 'A')->sole();
        $this->assertSame([1380, 70, 5, 1305, 3], [$payment->collected, $payment->charges, $payment->bills, $payment->received, $payment->parcels]);
        $this->assertSame([$payment->id, 1080], [$first->fresh()->courier_payment_id, $first->fresh()->courier_paid]);
        $this->assertSame(2, CourierPayment::count());
        foreach (['courier_payments', 'orders', 'settings', 'customers'] as $table) {
            $this->assertStringNotContainsString('Secret Person', DB::table($table)->get()->toJson());
        }
        // Not finished is not paid
        $this->assertEqualsCanonicalizing([$second->id, $open->id], Order::waitingForMoney()->pluck('id')->all());

        // Finished meanwhile, and a new page after it
        $this->pages[2][0] = $this->payment('B', [$second->courier_id => 1080]);
        $this->pages[3] = [$this->payment('C', [$open->courier_id => 1000])];
        $this->assertSame(2, $this->read());
        $this->assertSame(0, Order::waitingForMoney()->count());
        $this->assertSame([$open->id], Order::paidDifferently()->pluck('id')->all());

        // Again: nothing changes, and old pages are left alone
        Http::fake();
        $this->assertSame(0, $this->read());
        $this->assertSame(3, CourierPayment::count());
    }

    public function test_steadfast_stopping_keeps_what_was_read(): void
    {
        $order = $this->parcel('delivered');
        $this->pages = [1 => [$this->payment('A', [$order->courier_id => 1080])], 2 => [['payment_id' => 'BROKEN', 'created_at' => now()->toDateTimeString()]]];

        Livewire::test(CodReconciliation::class)->callAction('read')->assertNotified('Steadfast did not answer. Try again in a few minutes.')->assertSee('not yet');
        $this->assertSame(1080, $order->fresh()->courier_paid);
        $this->artisan('courier:payments')->assertSuccessful();
    }

    public function test_a_part_return_expects_less_money(): void
    {
        $order = $this->parcel(quantity: 2);
        $this->comesBack($order, 1);
        $this->pages = [1 => [$this->payment('A', [$order->courier_id => 1080])]];

        Livewire::test(CodReconciliation::class)->assertSee('৳1,080')->callAction('read')->assertNotified('1 payment read');
        $this->assertSame(0, Order::paidDifferently()->count());
        $order->fresh()->update(['courier_paid' => 2080]);
        $this->assertSame(1, Order::paidDifferently()->count());
    }

    public function test_the_money_page(): void
    {
        $late = $this->parcel('delivered');
        $this->travel(8)->days();
        [$new, $wrong] = [$this->parcel('delivered'), $this->parcel('delivered')];
        $this->pages = [1 => [$this->payment('PAY1', [$wrong->courier_id => 500, 5 => 100])]];

        $page = Livewire::test(CodReconciliation::class)->callAction('read')->assertSee('৳2,160')->assertSee(['Ask Steadfast about these', '৳1,080', '৳525', '7 to 13 days', 'What Steadfast collected'])
            ->assertCanSeeTableRecords([$late, $new])->assertCanNotSeeTableRecords([$wrong]);
        $page->call('choose', 'late')->assertCanSeeTableRecords([$late])->assertCanNotSeeTableRecords([$new]);
        $page->call('choose', 'different')->assertCanSeeTableRecords([$wrong])->assertCanNotSeeTableRecords([$new]);
        $page->call('choose', 'payments')->assertSee(['PAY1', '1 of 2 parcels', '৳600', '৳525']);
        Livewire::test(ViewOrder::class, ['record' => $wrong->id])->assertSee(['Paid by Steadfast', '৳500']);
    }

    public function test_the_customer_sees_where_the_parcel_is(): void
    {
        $courier = function (Order $order): ?array {
            return $this->postJson('/api/orders/track', ['number' => $order->number, 'phone' => '01712345678'])->assertOk()->json('order.courier');
        };
        $states = ['in_review' => 'waiting', 'pending' => 'moving', 'a_new_word' => 'moving', 'hold' => 'held', 'cancelled' => 'call', 'partial_delivered' => 'call', 'unknown' => 'call'];
        $order = $this->parcel();

        foreach ($states as $status => $state) {
            $order->update(['courier_status' => $status]);
            $this->assertSame(['state' => $state, 'code' => 'TRK1'], $courier($order), $status);
        }
        $this->assertNull($courier($this->order()));
        $this->assertNull($courier($this->parcel('delivered')));
    }

    public function test_staff_are_warned_about_returned_parcels(): void
    {
        $past = fn (Order $order): ?array => $order->fresh()->pastDeliveries();
        $order = $this->order(confirm: false);
        $this->assertNull($past($order));
        $this->parcel('delivered', '01800000000'); // somebody else

        // Our own mistake is not the customer's
        $this->comesBack($this->parcel(), 1, ReturnReason::Damaged);
        $this->assertNull($past($order));

        $this->comesBack($this->parcel(), 1);
        $this->assertSame(['text' => 'Before: 0 taken, 1 not taken', 'risky' => true], $past($order));
        $this->parcel('delivered');
        $this->assertSame(['text' => 'Before: 1 taken, 1 not taken', 'risky' => false], $past($order));
        $this->parcel('cancelled'); // still on its way back
        $this->assertSame(['text' => 'Before: 1 taken, 2 not taken', 'risky' => true], $past($order));

        // The list counts the same, in its own query
        $this->assertSame($past($order), Order::withPastDeliveries()->find($order->id)->pastDeliveries());
        Livewire::test(ListOrders::class)->assertSee('Before: 1 taken, 2 not taken');
        Livewire::test(ViewOrder::class, ['record' => $order->id])->assertSee(['Before: 1 taken, 2 not taken', 'delivery charge in advance'])
            ->callAction('confirm')->assertHasNoActionErrors();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        // A shop sale without a number
        $walkIn = $this->orders->createManual(['sales_channel_id' => SalesChannel::where('type', 'shop')->value('id'), 'items' => [['product_variant_id' => $this->vase->id, 'quantity' => 1, 'unit_price' => 1]]]);
        $this->assertNull($past($walkIn));
    }
}
