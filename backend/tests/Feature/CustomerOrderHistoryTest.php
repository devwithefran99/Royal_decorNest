<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '01712345678';

    private ProductVariant $vase;

    protected function setUp(): void
    {
        parent::setUp();

        $product = Product::create(['name' => 'Gold Vase', 'price' => 900, 'buy_price' => 613]);
        $this->vase = $product->variants()->create(['color' => 'Gold', 'opening_stock' => 5]);
    }

    /** Through the service, as the website allows only five orders a minute. */
    private function place(?Customer $customer): Order
    {
        return app(OrderService::class)->createFromWebsite([
            'checkout_key' => (string) Str::uuid(),
            'items' => [['variant_id' => $this->vase->id, 'quantity' => 2]],
            'expected_total' => 1880,
            'name' => 'Rahim Secret',
            'phone' => self::PHONE,
            'district' => 'Dhaka',
            'area' => 'Mugda',
            'address' => 'House 77',
            'zone' => 'inside',
            'note' => 'Private note',
        ], $customer);
    }

    private function history(Customer $customer, string $query = ''): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($customer->createToken('web')->plainTextToken)->getJson("/api/customer/orders{$query}");
    }

    public function test_an_order_sent_while_signed_in_is_listed_with_nothing_private(): void
    {
        $me = Customer::factory()->create(['phone' => '01812345678']);

        $this->withToken($me->createToken('web')->plainTextToken)->postJson('/api/orders', [
            'checkout_key' => (string) Str::uuid(),
            'items' => [['variant_id' => $this->vase->id, 'quantity' => 2]],
            'expected_total' => 1880,
            'name' => 'Rahim Secret',
            'phone' => self::PHONE,
            'district' => 'Dhaka',
            'area' => 'Mugda',
            'address' => 'House 77',
            'zone' => 'inside',
            'note' => 'Private note',
        ])->assertCreated();

        $order = Order::sole();
        $this->history($me)->assertOk()->assertExactJson(['next_cursor' => null, 'orders' => [[
            'number' => $order->number,
            'status' => 'pending',
            'placed_at' => $order->created_at->toIso8601String(),
            'confirmed_at' => null,
            'delivered_at' => null,
            'items' => [['name' => 'Gold Vase', 'option' => 'Gold', 'quantity' => 2, 'total' => 1800]],
            'subtotal' => 1800,
            'delivery_charge' => 80,
            'discount' => 0,
            'total' => 1880,
            'advance' => 0,
            'exchange_credit' => 0,
            'returned' => 0,
            'to_collect' => 1880,
            'courier' => null,
        ]]]);
    }

    public function test_guest_and_staff_orders_with_my_number_are_not_listed(): void
    {
        $me = Customer::factory()->create(['phone' => self::PHONE]);
        $this->place(null);
        app(OrderService::class)->createManual([
            'sales_channel_id' => SalesChannel::create(['name' => 'Page 1', 'type' => 'page'])->id,
            'items' => [['product_variant_id' => $this->vase->id, 'quantity' => 1, 'unit_price' => 900]],
            'customer_phone' => self::PHONE,
        ], confirm: false);

        $this->assertSame(2, $me->orders()->count()); // linked by the number all the same
        $this->history($me)->assertOk()->assertJsonCount(0, 'orders');
    }

    public function test_signing_up_with_a_number_does_not_show_its_old_orders(): void
    {
        $manual = Customer::factory()->create(['phone' => self::PHONE]);
        $manual->forceFill(['is_manual' => true])->save();
        $this->place(null);

        $token = $this->postJson('/api/customer/register', ['name' => 'Stranger', 'login' => self::PHONE, 'password' => 'longpassword'])
            ->assertCreated()->json('token');

        $this->assertSame($manual->id, Order::sole()->customer_id);
        $this->withToken($token)->getJson('/api/customer/orders')->assertOk()->assertJsonCount(0, 'orders');
    }

    public function test_only_my_own_orders_and_only_when_signed_in(): void
    {
        $this->getJson('/api/customer/orders')->assertUnauthorized();

        [$me, $other] = Customer::factory()->count(2)->create();
        $mine = $this->place($me);
        $this->place($other);

        $this->history($me)->assertJsonCount(1, 'orders')->assertJsonPath('orders.0.number', $mine->number);
    }

    public function test_newest_first_and_ten_at_a_time(): void
    {
        $me = Customer::factory()->create();
        $numbers = collect(range(1, 12))->map(fn (): string => $this->place($me)->number)->reverse()->values();

        $first = $this->history($me)->assertOk();
        $this->assertSame($numbers->take(10)->all(), $first->json('orders.*.number'));

        $second = $this->history($me, '?cursor='.$first->json('next_cursor'))->assertJsonPath('next_cursor', null);
        $this->assertSame($numbers->skip(10)->values()->all(), $second->json('orders.*.number'));
    }
}
