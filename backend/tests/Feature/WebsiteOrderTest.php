<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebsiteOrderTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $vase;

    protected function setUp(): void
    {
        parent::setUp();

        // Sells at 900
        $product = Product::create(['name' => 'Gold Vase', 'price' => 1000, 'buy_price' => 600, 'discount_type' => 'percent', 'discount_value' => 10]);
        $this->vase = $product->variants()->create(['color' => 'Gold', 'opening_stock' => 5]);
    }

    private function order(array $changes = [], int $quantity = 2): TestResponse
    {
        return $this->postJson('/api/orders', [...[
            'checkout_key' => (string) Str::uuid(),
            'items' => [['variant_id' => $this->vase->id, 'quantity' => $quantity]],
            'expected_total' => 1880,
            'name' => 'Rahim',
            'phone' => '+88 ০১৭১২-৩৪৫৬৭৮',
            'district' => 'Dhaka',
            'area' => 'Mugda',
            'address' => 'House 1, Road 2',
            'zone' => 'inside',
        ], ...$changes]);
    }

    public function test_order_reaches_the_admin_as_pending_and_takes_stock_when_confirmed(): void
    {
        $this->order()->assertCreated()->assertExactJson(['order' => ['number' => Order::sole()->number, 'total' => 1880]]);

        $order = Order::sole();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('Website', $order->channel->name);
        $this->assertFalse($order->is_manual);
        $this->assertNull($order->admin_id);
        $this->assertSame(['Rahim', '01712345678', 'House 1, Road 2, Mugda, Dhaka'], [$order->customer_name, $order->customer_phone, $order->address]);
        $this->assertEquals([1800, 80, 1880], [$order->subtotal, $order->delivery_charge, $order->total]);
        $this->assertEquals([900, 600, 2], [$order->items[0]->unit_price, $order->items[0]->buy_price, $order->items[0]->quantity]);
        $this->assertSame(5, $this->vase->fresh()->stock);

        app(OrderService::class)->confirm($order);
        $this->assertSame(3, $this->vase->fresh()->stock);
    }

    public function test_a_different_total_is_refused_with_the_right_one(): void
    {
        $this->order(['expected_total' => 100])->assertUnprocessable()->assertJson(['code' => 'total', 'total' => 1880]);
        $this->assertSame(0, Order::count());
    }

    public function test_delivery_is_80_in_the_city_100_in_the_suburbs_and_150_elsewhere(): void
    {
        $this->order(['district' => 'Khulna', 'zone' => 'inside'])->assertJson(['code' => 'total', 'total' => 1950]);
        $this->order(['district' => 'Gazipur', 'zone' => 'suburb'])->assertJson(['code' => 'total', 'total' => 1950]);
        $this->order(['zone' => 'outside'])->assertJson(['code' => 'total', 'total' => 1900]); // nowhere in Dhaka costs 150
        $this->order(['zone' => 'moon'])->assertJsonValidationErrors('zone');
        $this->assertSame(0, Order::count());

        $this->travel(2)->minutes(); // five orders a minute at most
        $this->order(['area' => 'Savar', 'zone' => 'suburb', 'expected_total' => 1900])->assertCreated();
        $this->assertSame(['suburb', 100], [Order::sole()->zone, Order::sole()->delivery_charge]);
        $this->order(['district' => 'Narayanganj', 'zone' => 'outside', 'expected_total' => 1950])->assertCreated();
        $this->assertSame('outside', Order::latest('id')->first()->zone);
    }

    public function test_a_suburb_of_dhaka_never_gets_the_city_charge(): void
    {
        $this->order(['area' => 'Savar', 'zone' => 'inside'])->assertUnprocessable()->assertJson(['code' => 'total', 'total' => 1900]);
        $this->order(['area' => ' keraniganj ', 'zone' => 'inside'])->assertJson(['code' => 'total', 'total' => 1900]);
        $this->assertSame(0, Order::count());

        // A name that is not in the list follows what the customer chose
        $this->order(['area' => 'Hemayetpur', 'zone' => 'suburb', 'expected_total' => 1900])->assertCreated();
        $this->order(['area' => 'Mugda'])->assertCreated();
        // Bogura has places with any name; only the district counts there
        $this->order(['district' => 'Bogura', 'area' => 'Savar', 'zone' => 'inside'])->assertJson(['code' => 'total', 'total' => 1950]);
        $this->assertSame(['suburb', 'inside'], Order::orderBy('id')->pluck('zone')->all());
    }

    public function test_not_enough_stock_or_not_for_sale_is_refused(): void
    {
        $this->order(quantity: 6)->assertUnprocessable()
            ->assertJson(['code' => 'items', 'items' => [['variant_id' => $this->vase->id, 'available' => 5]]]);

        $this->vase->product->update(['is_active' => false]);
        $this->order()->assertUnprocessable()
            ->assertJson(['code' => 'items', 'items' => [['variant_id' => $this->vase->id, 'available' => 0]]]);
        $this->order(['items' => [['variant_id' => 999, 'quantity' => 1]]])->assertUnprocessable()->assertJson(['code' => 'items']);

        $this->assertSame(0, Order::count());
    }

    public function test_the_same_checkout_twice_makes_one_order(): void
    {
        $key = (string) Str::uuid();
        $first = $this->order(['checkout_key' => $key])->json('order.number');

        $this->assertSame($first, $this->order(['checkout_key' => $key])->assertSuccessful()->json('order.number'));
        $this->assertSame(1, Order::count());
    }

    public function test_guest_is_linked_by_phone_but_cannot_change_that_customer(): void
    {
        $customer = Customer::factory()->create(['name' => 'Karim', 'phone' => '01712345678', 'address' => 'Old house']);
        $customer->forceFill(['is_manual' => true])->save();

        $this->order()->assertCreated();

        $this->assertSame($customer->id, Order::sole()->customer_id);
        $this->assertSame(['Karim', 'Old house'], [$customer->fresh()->name, $customer->fresh()->address]);
    }

    public function test_new_guest_order_works_without_a_customer_record(): void
    {
        $this->order()->assertCreated();
        $this->assertNull(Order::sole()->customer_id);
        $this->assertSame(0, Customer::count());
    }

    public function test_signed_in_customer_owns_the_order_even_with_another_phone(): void
    {
        Customer::factory()->create(['phone' => '01712345678']);
        $me = Customer::factory()->create(['phone' => '01812345678']);

        $this->withToken($me->createToken('web')->plainTextToken)->order()->assertCreated();
        $this->assertSame($me->id, Order::sole()->customer_id);
    }

    public function test_wrong_details_are_refused(): void
    {
        $this->order(['phone' => '12345'])->assertJsonValidationErrors(['phone']);
        $this->order(['address' => '', 'name' => ''])->assertJsonValidationErrors(['address', 'name']);
        $this->order(['items' => []])->assertJsonValidationErrors(['items']);
        $this->order(quantity: 0)->assertJsonValidationErrors(['items.0.quantity']);
        $this->assertSame(0, Order::count());
    }
}
