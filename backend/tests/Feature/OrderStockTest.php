<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Exceptions\ShopRuleException;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Models\StockMovement;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStockTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orders;

    private ProductVariant $vase;

    private SalesChannel $page;

    private SalesChannel $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->orders = app(OrderService::class);
        $product = Product::create(['name' => 'Gold Vase', 'price' => 2000, 'discount_type' => 'amount', 'discount_value' => 500]);
        $this->vase = $product->variants()->create(['color' => 'Gold', 'size' => 'Small', 'opening_stock' => 5]);
        $this->page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
        $this->shop = SalesChannel::where('type', 'shop')->sole();
    }

    private function order(array $changes = [], int $quantity = 2, bool $confirm = true): Order
    {
        return $this->orders->createManual([...[
            'sales_channel_id' => $this->page->id,
            'items' => [['product_variant_id' => $this->vase->id, 'quantity' => $quantity, 'unit_price' => 1500]],
            'customer_name' => 'Rahim',
            'customer_phone' => '01712345678',
            'address' => 'House 1, Mugda',
            'zone' => 'inside',
            'delivery_charge' => 80,
        ], ...$changes], $confirm);
    }

    private function assertStock(int $expected): void
    {
        $this->assertSame($expected, $this->vase->fresh()->stock);
        $this->assertSame($expected, (int) StockMovement::where('product_variant_id', $this->vase->id)->sum('change'));
        $this->assertSame($expected, $this->vase->movements()->latest('id')->first()->balance_after);
    }

    public function test_opening_stock_and_auto_code(): void
    {
        $this->assertStock(5);
        $this->assertMatchesRegularExpression('/^P\d{4}$/', $this->vase->product->fresh()->code);
    }

    public function test_pending_order_keeps_stock_and_confirming_takes_it_once(): void
    {
        $order = $this->order(confirm: false);
        $this->assertStock(5);

        $this->orders->confirm($order);
        $this->assertStock(3);

        try {
            $this->orders->confirm($order);
            $this->fail('Confirmed twice');
        } catch (ShopRuleException) {
        }
        $this->assertStock(3);
        $this->assertSame(3080, $order->total);
        $this->assertTrue($order->is_manual);
    }

    public function test_cancel_puts_stock_back_only_when_it_was_taken(): void
    {
        $this->orders->cancel($this->order(confirm: false));
        $this->assertStock(5);

        $order = $this->order();
        $this->orders->cancel($order);
        $this->assertStock(5);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_cannot_sell_more_than_stock_and_nothing_is_saved(): void
    {
        try {
            $this->order(quantity: 6);
            $this->fail('Oversold');
        } catch (ShopRuleException $e) {
            $this->assertSame('Only 5 left of Gold Vase (Gold / Small).', $e->getMessage());
        }
        $this->assertStock(5);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_same_product_on_two_lines_counts_together(): void
    {
        $line = ['product_variant_id' => $this->vase->id, 'quantity' => 3, 'unit_price' => 1500];

        $this->expectException(ShopRuleException::class);
        try {
            $this->order(['items' => [$line, $line]]);
        } finally {
            $this->assertStock(5);
        }
    }

    public function test_shop_sale_is_delivered_at_once_without_customer_or_delivery_charge(): void
    {
        $order = $this->order(['sales_channel_id' => $this->shop->id, 'customer_name' => null, 'customer_phone' => null], confirm: false);

        $this->assertStock(3);
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(3000, $order->total);
        $this->assertNull($order->customer_id);
    }

    public function test_return_puts_good_items_back_and_writes_off_damaged_ones(): void
    {
        $good = $this->order();
        $this->orders->ship($good);
        $this->orders->return($good);
        $this->assertStock(5);

        $broken = $this->order();
        $this->orders->ship($broken);
        $this->orders->deliver($broken);
        $this->orders->return($broken, [$broken->items->first()->id]);
        $this->assertStock(3);
        $this->assertSame(StockReason::Damage, $this->vase->movements()->latest('id')->first()->type);
    }

    public function test_shipped_order_cannot_be_cancelled(): void
    {
        $order = $this->order();
        $this->orders->ship($order);

        $this->expectException(ShopRuleException::class);
        $this->orders->cancel($order);
    }

    public function test_count_correction(): void
    {
        app(StockService::class)->setCount($this->vase, 4);
        $this->assertStock(4);
        $this->assertSame(-1, $this->vase->movements()->latest('id')->first()->change);
    }

    public function test_manual_customer_is_created_once_and_found_by_number(): void
    {
        $this->order(quantity: 1);
        $this->order(['customer_phone' => '+88 01712-345678', 'customer_name' => null, 'address' => 'New address'], 1);

        $customer = Customer::sole();
        $this->assertTrue($customer->is_manual);
        $this->assertSame('Rahim', $customer->name);
        $this->assertSame('New address', $customer->address);
        $this->assertSame(2, $customer->orders()->count());
    }

    public function test_website_customer_details_are_not_changed_by_staff_orders(): void
    {
        $customer = Customer::factory()->create(['phone' => '01712345678', 'name' => 'Karim', 'address' => 'Own address']);
        $order = $this->order();

        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame(['Karim', 'Own address', false], [$customer->fresh()->name, $customer->fresh()->address, $customer->fresh()->is_manual]);
    }

    public function test_manual_customer_cannot_sign_in_but_can_register_without_seeing_staff_data(): void
    {
        $order = $this->order();
        auth('admin')->logout();

        foreach (['anything', ' '] as $password) {
            $this->postJson('/api/customer/login', ['login' => '01712345678', 'password' => $password])->assertUnprocessable();
        }

        $this->postJson('/api/customer/register', ['name' => 'Rahim U', 'login' => '01712345678', 'password' => 'secret123'])
            ->assertCreated()
            ->assertJsonPath('customer.id', $order->customer_id)
            ->assertJsonPath('customer.address', null);
        $this->assertFalse(Customer::sole()->is_manual);
        $this->assertSame('House 1, Mugda', $order->fresh()->address);

        $this->postJson('/api/customer/register', ['name' => 'Other', 'login' => '01712345678', 'password' => 'secret456'])->assertUnprocessable();
    }

    public function test_blocked_manual_customer_cannot_register(): void
    {
        $this->order();
        Customer::sole()->block('Fake orders');

        $this->postJson('/api/customer/register', ['name' => 'Rahim', 'login' => '01712345678', 'password' => 'secret123'])->assertUnprocessable();
    }
}
