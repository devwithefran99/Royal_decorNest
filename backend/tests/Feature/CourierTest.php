<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Exceptions\ShopRuleException;
use App\Filament\Pages\Delivery\FailedParcels;
use App\Filament\Pages\Settings\CourierSettings;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Services\CourierService;
use App\Services\OrderService;
use App\Services\ReturnService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CourierTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $vase;

    private OrderService $orders;

    /** What the pretend Steadfast says about a parcel, by invoice or parcel id. A missing one is not found. */
    private array $parcels = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        Filament::setCurrentPanel('admin');
        SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
        $this->vase = Product::create(['name' => 'Gold Vase', 'price' => 1000, 'buy_price' => 600])->variants()->create(['opening_stock' => 10]);
        $this->orders = app(OrderService::class);

        config(['services.steadfast.key' => 'test-key', 'services.steadfast.secret' => 'test-secret']);
        $this->app['env'] = 'production';
        Http::preventStrayRequests();
    }

    private function courier(): CourierService
    {
        return app(CourierService::class);
    }

    private function order(array $changes = []): Order
    {
        return $this->orders->createManual([...[
            'sales_channel_id' => SalesChannel::where('type', 'page')->value('id'),
            'items' => [['product_variant_id' => $this->vase->id, 'quantity' => 2, 'unit_price' => 1000]],
            'customer_name' => 'Rahim', 'customer_phone' => '01712345678', 'address' => 'House 1, Mugda, Dhaka',
            'zone' => 'inside', 'delivery_charge' => 80, 'note' => 'Staff only words',
        ], ...$changes])->fresh();
    }

    /** Takes every parcel, except the invoices in $refuse. */
    private function steadfastTakes(array $refuse = []): void
    {
        Http::fake([
            '*/create_order/bulk-order' => fn (Request $request) => Http::response(collect(json_decode($request['data'], true))
                ->map(fn (array $parcel): array => in_array($parcel['invoice'], $refuse, true)
                    ? ['invoice' => $parcel['invoice'], 'consignment_id' => null, 'tracking_code' => null, 'status' => 'error']
                    : ['invoice' => $parcel['invoice'], 'consignment_id' => 900 + (int) substr($parcel['invoice'], 2), 'tracking_code' => 'TRK'.$parcel['invoice'], 'status' => 'success'])->all()),
            '*/status_by_*' => function (Request $request) {
                $status = $this->parcels[basename($request->url())] ?? null;

                return $status ? Http::response(['status' => 200, 'delivery_status' => $status]) : Http::response(['status' => 404, 'message' => 'Not found'], 404);
            },
        ]);
    }

    private function sent(): Order
    {
        $order = $this->order();
        $this->steadfastTakes();
        $this->courier()->send([$order->id]);

        return $order->fresh();
    }

    private function says(Order $order, string $status): Order
    {
        $this->parcels[$order->courier_id ?? $order->number] = $status;
        $this->courier()->checkAll();

        return $order->fresh();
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

    public function test_an_order_is_sent_with_the_right_amount(): void
    {
        $order = $this->order(['advance' => 500, 'advance_method' => 'bkash']);
        $this->steadfastTakes();

        $this->assertSame([$order->number], $this->courier()->send([$order->id, $order->id])['sent']);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($order): bool {
            $this->assertSame([['invoice' => $order->number, 'recipient_name' => 'Rahim', 'recipient_phone' => '01712345678', 'recipient_address' => 'House 1, Mugda, Dhaka',
                'cod_amount' => 1580, 'note' => '', 'item_description' => 'Gold Vase x 2']], json_decode($request['data'], true));

            return $request->hasHeader('Api-Key', 'test-key') && $request->hasHeader('Secret-Key', 'test-secret')
                && $request->url() === 'https://portal.packzy.com/api/v1/create_order/bulk-order';
        });
        $order->refresh();
        $this->assertSame([OrderStatus::Shipped, 'in_review', "TRK{$order->number}", 1580], [$order->status, $order->courier_status, $order->courier_code, $order->courier_cod]);

        // Never twice
        $this->assertSame([$order->number => 'Already sent to Steadfast.'], $this->courier()->send([$order->id])['failed']);
        Http::assertSentCount(1);
    }

    public function test_nothing_is_sent_outside_the_live_website_or_without_keys(): void
    {
        $order = $this->order();
        $this->app['env'] = 'local';
        $this->assertRefused('only from the live website', fn () => $this->courier()->send([$order->id]));

        $this->app['env'] = 'production';
        config(['services.steadfast.secret' => '']);
        $this->assertRefused('keys are not set', fn () => $this->courier()->send([$order->id]));
        Http::assertNothingSent();
        $this->assertNull($order->fresh()->courier_claimed_at);
    }

    public function test_one_bad_order_does_not_stop_the_others(): void
    {
        $good = $this->order();
        $refused = $this->order();
        $long = $this->order(['address' => str_repeat('a', 251)]);
        $pending = $this->orders->createManual(['sales_channel_id' => $good->sales_channel_id, 'items' => [['product_variant_id' => $this->vase->id, 'quantity' => 1, 'unit_price' => 1]], 'customer_name' => 'K', 'customer_phone' => '01712345678', 'address' => 'Mugda'], confirm: false);
        $shop = $this->order(['sales_channel_id' => SalesChannel::where('type', 'shop')->value('id')]);
        $this->steadfastTakes(refuse: [$refused->number]);

        $result = $this->courier()->send([$good->id, $refused->id, $long->id, $pending->id, $shop->id]);

        $this->assertSame([$good->number], $result['sent']);
        $this->assertEqualsCanonicalizing([$refused->number, $long->number, $pending->number, $shop->number], array_keys($result['failed']));
        $this->assertStringContainsString('too long', $result['failed'][$long->number]);
        $refused->refresh();
        $this->assertSame([OrderStatus::Confirmed, null], [$refused->status, $refused->courier_claimed_at]);
        $this->assertStringContainsString('refused', $refused->courier_error);
    }

    public function test_the_website_takes_no_address_that_steadfast_refuses(): void
    {
        $send = fn (string $address) => $this->postJson('/api/orders', [
            'checkout_key' => (string) Str::uuid(), 'items' => [['variant_id' => $this->vase->id, 'quantity' => 1]], 'expected_total' => 1080,
            'name' => 'Rahim', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'Mugda', 'address' => $address, 'zone' => 'inside',
        ]);

        // With ", Mugda, Dhaka" behind it
        $send(str_repeat('ক', 237))->assertJsonValidationErrors('address');
        $send(str_repeat('ক', 236))->assertCreated();
        $this->assertSame(250, mb_strlen(Order::sole()->address));
    }

    public function test_wrong_keys_release_the_orders(): void
    {
        $order = $this->order();
        Http::fake(['*' => Http::response(['message' => 'Unauthorized'], 401)]);

        $this->assertSame([$order->number => 'Steadfast did not accept the keys.'], $this->courier()->send([$order->id])['failed']);
        $this->assertNull($order->fresh()->courier_claimed_at);
    }

    public function test_an_unclear_answer_never_makes_a_second_parcel(): void
    {
        $order = $this->order();
        $down = true;
        Http::fake(function (Request $request) use (&$down) {
            if ($down) {
                return Http::failedConnection();
            }
            $status = $this->parcels[basename($request->url())] ?? null;

            return $status ? Http::response(['status' => 200, 'delivery_status' => $status]) : Http::response(['status' => 404], 404);
        });

        $this->assertSame([$order->number], $this->courier()->send([$order->id])['unsure']);
        $this->assertTrue($order->refresh()->isBeingSent());
        $this->assertSame([$order->number], array_keys($this->courier()->send([$order->id])['failed']));

        // Nothing about it can change until this is clear
        foreach (['ship', 'cancel', 'delete'] as $step) {
            $this->assertRefused('is being sent', fn () => $this->orders->{$step}($order));
        }
        $this->assertRefused('is being sent', fn () => $this->orders->recordAdvance($order, 100, PaymentMethod::Cash));

        // Still down, then "not found" too early, then late enough
        $this->assertSame(0, $this->courier()->checkAll());
        $down = false;
        $this->courier()->checkAll();
        $this->assertTrue($order->refresh()->isBeingSent());
        $this->travel(20)->minutes();
        $this->courier()->checkAll();
        $this->assertSame([null, OrderStatus::Confirmed], [$order->refresh()->courier_claimed_at, $order->status]);

        // The other way: it did arrive
        $down = true;
        $this->courier()->send([$order->id]);
        $down = false;
        $this->says($order->fresh(), 'unknown');
        $this->assertTrue($order->refresh()->isBeingSent());
        $this->assertSame([OrderStatus::Shipped, 'pending'], [$this->says($order->fresh(), 'pending')->status, $order->refresh()->courier_status]);
    }

    public function test_steadfast_marks_it_delivered(): void
    {
        $order = $this->sent();

        foreach (['pending', 'hold', 'delivered_approval_pending', 'a_new_word'] as $status) {
            $order = $this->says($order, $status);
            $this->assertSame([OrderStatus::Shipped, $status], [$order->status, $order->courier_status]);
        }
        $this->assertSame('A New Word', $order->courierLabel());

        $order = $this->says($order, 'delivered');
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->delivered_at);

        // Finished: not asked about again
        Http::assertSentCount(6);
        $this->courier()->checkAll();
        Http::assertSentCount(6);
    }

    public function test_a_parcel_coming_back_waits_for_staff(): void
    {
        $order = $this->sent();
        $this->assertSame(8, $this->vase->fresh()->stock);

        foreach (['cancelled', 'partial_delivered'] as $status) {
            $order = $this->says($order, $status);
            $this->assertSame([OrderStatus::Shipped, 8], [$order->status, $this->vase->fresh()->stock]);
            Livewire::test(FailedParcels::class)->assertCanSeeTableRecords([$order]);
        }
        $this->assertSame('1', FailedParcels::getNavigationBadge());

        $return = app(ReturnService::class)->create($order, [$order->items->sole()->id => ['quantity' => 1]], ReturnReason::Damaged, ReturnWish::Exchange);
        $this->assertSame([OrderStatus::Delivered, 9], [$order->status, $this->vase->fresh()->stock]);
        Livewire::test(FailedParcels::class)->assertCanNotSeeTableRecords([$order]);

        // The exchange is a parcel of its own
        $exchange = $this->orders->createManual(['sales_channel_id' => $order->sales_channel_id, 'items' => [['product_variant_id' => $this->vase->id, 'quantity' => 1, 'unit_price' => 1000]],
            'customer_name' => 'Rahim', 'customer_phone' => '01712345678', 'address' => 'Mugda'], exchange: $return);
        $this->assertSame([$exchange->number], $this->courier()->send([$exchange->id])['sent']);
    }

    public function test_the_admin_sends_and_checks(): void
    {
        [$first, $second, $third] = [$this->order(), $this->order(), $this->order()];
        $this->steadfastTakes();
        $page = fn (Order $order) => Livewire::test(ViewOrder::class, ['record' => $order->id]);

        Livewire::test(ListOrders::class)->callTableBulkAction('sendToCourier', [$first, $second])->assertNotified('2 orders sent to Steadfast');
        $page($third)->callAction('sendToCourier')->assertNotified("{$third->number} sent to Steadfast");
        $this->assertSame(3, Order::where('status', OrderStatus::Shipped)->count());

        $first->refresh();
        $page($first)->assertSee(['Waiting for pickup', $first->courier_code])->assertActionHidden('sendToCourier')->assertActionVisible('deliver');
        $this->parcels[$first->courier_id] = 'cancelled';
        $page($first)->callAction('checkCourier')->assertNotified('Steadfast: Not delivered')->assertSee('did not take this parcel');

        // An advance written later: Steadfast still has the old amount
        $this->orders->recordAdvance($second, 500, PaymentMethod::Cash);
        $page($second)->assertSee('The rider will still ask for ৳2,080, not ৳1,580.');

        // Only a super admin may overrule Steadfast
        $this->actingAs(Admin::factory()->create(), 'admin');
        $page($first)->assertActionHidden('deliver')->assertActionVisible('return');
        $this->assertFalse(CourierSettings::canAccess());
    }

    public function test_the_buttons_are_hidden_without_keys(): void
    {
        $order = $this->order();
        config(['services.steadfast.key' => null]);

        Livewire::test(ViewOrder::class, ['record' => $order->id])->assertActionHidden('sendToCourier')->assertActionVisible('ship');
        Livewire::test(ListOrders::class)->assertTableBulkActionHidden('sendToCourier');
        Livewire::test(CourierSettings::class)->assertSee('No keys yet')->assertActionHidden('test');
    }

    public function test_the_settings_page_never_shows_the_keys(): void
    {
        Http::fake(['*/get_balance' => Http::response(['status' => 200, 'current_balance' => 1234])]);

        Livewire::test(CourierSettings::class)->assertSee(['Keys are set', 'The hourly check is not running'])
            ->callAction('test')->assertNotified()->assertDontSee(['test-key', 'test-secret']);

        $this->courier()->checkAll();
        Livewire::test(CourierSettings::class)->assertDontSee('The hourly check is not running');
        $this->artisan('courier:check')->assertSuccessful();

        $this->app['env'] = 'local';
        Livewire::test(CourierSettings::class)->assertSee('This is not the live website');
    }
}
