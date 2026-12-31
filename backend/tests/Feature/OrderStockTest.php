<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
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
use App\Services\ReturnService;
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

    private function returnAll(Order $order, bool $damaged = false): void
    {
        $lines = $order->items->mapWithKeys(fn ($item): array => [$item->id => ['quantity' => $item->quantity, 'damaged' => $damaged ? $item->quantity : 0]])->all();
        app(ReturnService::class)->create($order, $lines, ReturnReason::Other, ReturnWish::ReturnOnly);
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

    public function test_shop_sale_is_confirmed_at_once_without_customer_or_delivery_charge(): void
    {
        $order = $this->order(['sales_channel_id' => $this->shop->id, 'customer_name' => null, 'customer_phone' => null], confirm: false);

        $this->assertStock(3);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNull($order->delivered_at);
        $this->assertSame(3000, $order->total);
        $this->assertNull($order->customer_id);
    }

    public function test_deleting_an_order_puts_back_only_the_stock_it_still_holds(): void
    {
        $pending = $this->order(confirm: false);
        $cancelled = $this->order();
        $this->orders->cancel($cancelled);
        $returned = $this->order();
        $this->orders->ship($returned);
        $this->returnAll($returned);
        foreach ([$pending, $cancelled, $returned] as $order) {
            $this->orders->delete($order);
            $this->assertStock(5);
        }

        $confirmed = $this->order();
        $shipped = $this->order(quantity: 1);
        $this->orders->ship($shipped);
        $this->orders->deliver($shipped);
        $this->assertStock(2);
        $this->orders->delete($shipped);
        $this->assertStock(3);
        $this->orders->delete($confirmed);
        $this->assertStock(5);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(2, StockMovement::where('note', "{$confirmed->number} (deleted order)")->count());

        $this->expectExceptionMessage('already deleted');
        $this->orders->delete($confirmed);
    }

    public function test_return_puts_good_items_back_and_writes_off_damaged_ones(): void
    {
        $good = $this->order();
        $this->orders->ship($good);
        $this->returnAll($good);
        $this->assertStock(5);

        $broken = $this->order();
        $this->orders->ship($broken);
        $this->returnAll($broken, damaged: true);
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

    public function test_advance_is_saved_corrected_and_removed(): void
    {
        $order = $this->order();
        $this->orders->recordAdvance($order, 1000, PaymentMethod::Bkash, ' 9ab 12cd ');
        $order = $order->fresh();
        $this->assertSame([1000, 2080, 3080, '9AB12CD', PaymentMethod::Bkash], [$order->advance, $order->toCollect(), $order->total, $order->advance_trx, $order->advance_method]);
        $this->assertNotNull($order->advance_at);
        $this->assertSame(auth('admin')->id(), $order->advanceAdmin->id);

        $this->orders->ship($order);
        $this->orders->recordAdvance($order, 3080, PaymentMethod::Cash, 'not kept for cash');
        $this->assertSame([0, null], [$order->fresh()->toCollect(), $order->fresh()->advance_trx]);

        $this->orders->recordAdvance($order, 0);
        $order = $order->fresh();
        $this->assertSame([0, null, null, null], [$order->advance, $order->advance_method, $order->advance_at, $order->advance_admin_id]);
    }

    public function test_advance_rules(): void
    {
        $refused = function (string $message, callable $work): void {
            try {
                $work();
            } catch (ShopRuleException $e) {
                $this->assertStringContainsString($message, $e->getMessage());

                return;
            }
            $this->fail("Was not refused: {$message}");
        };
        [$first, $second] = [$this->order(), $this->order()];

        $refused('more than the total', fn () => $this->orders->recordAdvance($first, 3081, PaymentMethod::Nagad));
        $refused('Choose how', fn () => $this->orders->recordAdvance($first, 100));

        // One payment, one order; it can move once the first order is cancelled
        $this->orders->recordAdvance($first, 500, PaymentMethod::Bkash, 'ABC123');
        $refused($first->number, fn () => $this->orders->recordAdvance($second, 500, PaymentMethod::Bkash, 'abc123'));
        $this->assertSame(0, $second->fresh()->advance);
        $this->orders->cancel($first);
        $this->orders->recordAdvance($second, 500, PaymentMethod::Bkash, 'abc123');
        $this->assertSame('ABC123', $second->fresh()->advance_trx);

        $refused('already Cancelled', fn () => $this->orders->recordAdvance($first, 0));
        $this->orders->deliver($second);
        $refused('already Delivered', fn () => $this->orders->recordAdvance($second, 100, PaymentMethod::Cash));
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
