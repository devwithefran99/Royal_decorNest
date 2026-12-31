<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $product = Product::create(['name' => 'Gold Vase', 'price' => 1000, 'buy_price' => 613]);
        $variant = $product->variants()->create(['color' => 'Gold', 'opening_stock' => 5]);
        $this->order = app(OrderService::class)->createManual([
            'sales_channel_id' => SalesChannel::create(['name' => 'Page 1', 'type' => 'page'])->id,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price' => 900]],
            'customer_name' => 'Rahim Secret',
            'customer_phone' => '01712345678',
            'address' => 'House 77',
            'delivery_charge' => 80,
            'discount' => 50,
            'note' => 'Private note',
        ], confirm: false);
    }

    private function track(?string $number = null, string $phone = '01712345678'): TestResponse
    {
        return $this->postJson('/api/orders/track', ['number' => $number ?? $this->order->number, 'phone' => $phone]);
    }

    public function test_the_customer_sees_the_order_and_nothing_private(): void
    {
        // The exact answer: a new field must be added here on purpose
        $this->track()->assertOk()->assertExactJson(['order' => [
            'number' => $this->order->number,
            'status' => 'pending',
            'placed_at' => $this->order->created_at->toIso8601String(),
            'confirmed_at' => null,
            'delivered_at' => null,
            'items' => [['name' => 'Gold Vase', 'option' => 'Gold', 'quantity' => 2, 'total' => 1800]],
            'subtotal' => 1800,
            'delivery_charge' => 80,
            'discount' => 50,
            'total' => 1830,
            'advance' => 0,
            'exchange_credit' => 0,
            'returned' => 0,
            'to_collect' => 1830,
            'courier' => null,
        ]]);
    }

    public function test_an_advance_is_taken_off_but_its_transaction_number_stays_private(): void
    {
        app(OrderService::class)->recordAdvance($this->order, 500, PaymentMethod::Bkash, 'TRX9SECRET');

        $this->track()->assertOk()
            ->assertJsonPath('order.total', 1830)
            ->assertJsonPath('order.advance', 500)
            ->assertJsonPath('order.to_collect', 1330)
            ->assertDontSee('TRX9SECRET')
            ->assertDontSee('bkash');
    }

    public function test_numbers_can_be_typed_in_different_ways(): void
    {
        $digits = substr($this->order->number, 2);
        $bangla = strtr($digits, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);

        $this->track("#rd{$digits}")->assertOk();
        $this->track(" {$digits} ")->assertOk();
        $this->track("RD {$bangla}", '+88 ০১৭১২-৩৪৫৬৭৮')->assertOk();
    }

    public function test_a_wrong_number_and_a_wrong_phone_get_the_same_answer(): void
    {
        $wrongPhone = $this->track(phone: '01812345678')->assertNotFound();
        $wrongNumber = $this->track('RD99999')->assertNotFound();

        $this->assertSame($wrongPhone->json('message'), $wrongNumber->json('message'));
        $this->track('hello')->assertNotFound();
        $this->track(phone: '123')->assertNotFound();
        $this->track(number: '')->assertJsonValidationErrors('number');
    }

    public function test_an_order_without_a_phone_cannot_be_found(): void
    {
        $this->order->update(['customer_phone' => null]);

        $this->track()->assertNotFound();
        $this->track(phone: '')->assertJsonValidationErrors('phone');
    }

    public function test_it_follows_the_steps_of_the_order(): void
    {
        $orders = app(OrderService::class);

        $orders->confirm($this->order);
        $this->assertNotNull($this->track()->assertJsonPath('order.status', 'confirmed')->json('order.confirmed_at'));
        $orders->ship($this->order);
        $this->track()->assertJsonPath('order.status', 'shipped');
        $orders->deliver($this->order);
        $this->assertNotNull($this->track()->assertJsonPath('order.status', 'delivered')->json('order.delivered_at'));

        $this->order->update(['status' => OrderStatus::Returned]);
        $this->track()->assertJsonPath('order.status', 'returned');

        $this->order->update(['status' => OrderStatus::Cancelled]);
        $this->track()->assertJsonPath('order.status', 'cancelled');
    }

    public function test_guessing_is_slowed_down(): void
    {
        foreach (range(1, 10) as $try) {
            $this->track("RD{$try}")->assertNotFound();
        }

        $this->track()->assertTooManyRequests();
    }
}
