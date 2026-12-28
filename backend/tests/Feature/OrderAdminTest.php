<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\SalesChannels\Pages\ManageSalesChannels;
use App\Filament\Resources\Stock\Pages\ListStock;
use App\Filament\Resources\Stock\Pages\ViewStock;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $vase;

    private SalesChannel $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->create(), 'admin');
        Filament::setCurrentPanel('admin');
        $this->vase = Product::create(['name' => 'Gold Vase', 'price' => 2000, 'discount_type' => 'amount', 'discount_value' => 500])
            ->variants()->create(['color' => 'Gold', 'opening_stock' => 3]);
        $this->page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);
    }

    public function test_choosing_the_delivery_zone_fills_in_the_charge(): void
    {
        $form = Livewire::test(CreateOrder::class)->fillForm(['sales_channel_id' => $this->page->id]);

        foreach (['suburb' => 100, 'outside' => 150, 'inside' => 80] as $zone => $charge) {
            $form->set('data.zone', $zone)->assertSet('data.delivery_charge', $charge);
        }
    }

    private function fillOrder(int $quantity = 1)
    {
        $undo = Repeater::fake();
        $test = Livewire::test(CreateOrder::class)->fillForm([
            'sales_channel_id' => $this->page->id,
            'items' => [['product_variant_id' => $this->vase->id, 'quantity' => $quantity, 'unit_price' => 1500]],
            'customer_phone' => '০১৭১২৩৪৫৬৭৮',
            'customer_name' => 'Rahim',
            'address' => 'House 1, Mugda',
        ]);
        $undo();

        return $test;
    }

    public function test_every_page_opens(): void
    {
        $this->fillOrder()->call('create')->assertHasNoFormErrors();
        $order = Order::sole();

        foreach (['', '/orders', '/orders/create', "/orders/{$order->id}", '/products', '/products/create', "/products/{$this->vase->product_id}/edit",
            '/stock', "/stock/{$this->vase->id}", '/stock-movements', '/sales-pages', '/customers', "/customers/{$order->customer_id}"] as $path) {
            $this->get('/admin'.$path)->assertOk();
        }
        $this->get("/admin/orders/{$order->id}")->assertSee('Manual');
    }

    public function test_page_order_from_the_form(): void
    {
        $this->fillOrder(2)->call('create')->assertHasNoFormErrors();

        $order = Order::sole();
        $this->assertSame([OrderStatus::Confirmed, '01712345678', 3080, true], [$order->status, $order->customer_phone, $order->total, $order->is_manual]);
        $this->assertSame(1, $this->vase->fresh()->stock);

        Livewire::test(ListCustomers::class)->set('activeTab', 'manual')->assertCanSeeTableRecords([Customer::sole()]);
    }

    public function test_keep_pending_then_confirm_then_return_damaged(): void
    {
        $this->fillOrder()->call('createPending')->assertHasNoFormErrors();
        $order = Order::sole();
        $this->assertSame(3, $this->vase->fresh()->stock);

        $view = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id]);
        $view()->assertActionHidden('ship')->callAction('confirm');
        $this->assertSame(2, $this->vase->fresh()->stock);
        $view()->callAction('ship');
        $view()->assertActionHidden('cancel')->callAction('return', data: ['damaged' => [$order->items->first()->id]]);
        $this->assertSame(OrderStatus::Returned, $order->fresh()->status);
        $this->assertSame(2, $this->vase->fresh()->stock);
    }

    public function test_list_shows_a_short_line_and_finds_orders(): void
    {
        $this->travelTo(now()->parse('2027-01-10 15:05', 'Asia/Dhaka'));
        $this->vase->product->update(['image' => 'products/vase.webp']);
        $this->fillOrder(2)->call('create')->assertHasNoFormErrors();
        $order = Order::sole();

        $list = fn () => Livewire::test(ListOrders::class);
        $list()->assertSee(['products/vase.webp', 'Gold Vase', '× 2', 'Rahim', '01712-345678', $order->number, 'Page 1', '10 Jan, 3:05 PM', 'Confirmed', 'Manual']);

        foreach ([$order->number, 'Rahim', '01712345678'] as $search) {
            $list()->searchTable($search)->assertCanSeeTableRecords([$order]);
        }
        $list()->searchTable('Karim')->assertCanNotSeeTableRecords([$order]);
    }

    public function test_details_page_shows_everything_to_pack_and_send(): void
    {
        $this->travelTo(now()->parse('2027-01-10 15:05', 'Asia/Dhaka'));
        $this->vase->product->update(['image' => 'products/vase.webp']);
        $this->fillOrder(2)->call('create')->assertHasNoFormErrors();
        $order = Order::sole();
        $order->update(['note' => 'Gift <b>wrap</b>']);

        $page = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id]);
        $page()->assertSee(['products/vase.webp', 'Gold Vase', '× 2', '2 pieces', '৳3,080', 'Rahim', '01712-345678', 'House 1, Mugda',
            '10 Jan, 3:05 PM', 'Manual', 'Gift <b>wrap</b>', 'tel:01712345678', 'https://wa.me/8801712345678'])
            ->assertSeeHtml('aria-current="step"');

        $page()->callAction('cancel');
        $page()->assertSee('Cancelled')->assertDontSeeHtml('aria-current="step"');
    }

    public function test_confirm_and_cancel_from_the_list(): void
    {
        $this->fillOrder()->call('createPending')->assertHasNoFormErrors();
        $order = Order::sole();
        $list = fn () => Livewire::test(ListOrders::class);

        $list()->callTableAction('confirm', $order);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame(2, $this->vase->fresh()->stock);

        $list()->assertTableActionHidden('confirm', $order)->callTableAction('cancel', $order);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(3, $this->vase->fresh()->stock);

        $list()->assertTableActionHidden('cancel', $order);
    }

    public function test_too_many_shows_a_message_and_saves_nothing(): void
    {
        $this->fillOrder(4)->call('create')->assertNotified('Only 3 left of Gold Vase (Gold).');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_page_order_needs_customer_but_shop_sale_does_not(): void
    {
        Livewire::test(CreateOrder::class)
            ->fillForm(['sales_channel_id' => $this->page->id])
            ->call('create')
            ->assertHasFormErrors(['customer_phone', 'customer_name', 'address']);

        $undo = Repeater::fake();
        Livewire::test(CreateOrder::class)
            ->fillForm([
                'sales_channel_id' => SalesChannel::where('type', 'shop')->value('id'),
                'items' => [['product_variant_id' => $this->vase->id, 'quantity' => 1, 'unit_price' => 1400]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $undo();
        $this->assertSame([OrderStatus::Delivered, 1400], [Order::sole()->status, Order::sole()->total]);
    }

    public function test_known_number_fills_name_and_address(): void
    {
        $this->fillOrder()->call('create');

        Livewire::test(CreateOrder::class)
            ->assertSchemaStateSet(['sales_channel_id' => $this->page->id])
            ->set('data.customer_phone', '01712345678')
            ->assertSchemaStateSet(['customer_name' => 'Rahim', 'address' => 'House 1, Mugda']);
    }

    public function test_product_form_creates_variants_with_opening_stock(): void
    {
        ProductOption::create(['type' => 'color', 'name' => 'Black']);
        ProductOption::create(['type' => 'color', 'name' => 'White']);
        $undo = Repeater::fake();
        $form = ['name' => 'Lamp', 'price' => 900, 'variants' => [
            ['color' => 'Black', 'size' => '', 'opening_stock' => 4, 'low_stock_at' => 1],
            ['color' => 'Black', 'size' => null, 'opening_stock' => 0, 'low_stock_at' => 1],
        ]];
        Livewire::test(CreateProduct::class)->fillForm($form)->call('create')->assertHasFormErrors(['variants']);

        $form['variants'][1]['color'] = 'White';
        Livewire::test(CreateProduct::class)->fillForm($form)->call('create')->assertHasNoFormErrors();
        $undo();

        $lamp = Product::where('name', 'Lamp')->sole();
        $this->assertSame([4, 0], $lamp->variants()->orderBy('id')->pluck('stock')->all());

        Livewire::test(EditProduct::class, ['record' => $lamp->id])->fillForm(['price' => 950])->call('save')->assertHasNoFormErrors();
        $this->assertSame([4, 0], $lamp->variants()->orderBy('id')->pluck('stock')->all());
    }

    public function test_stock_actions_and_search(): void
    {
        $view = fn () => Livewire::test(ViewStock::class, ['record' => $this->vase->id]);
        $view()->callAction('addStock', data: ['quantity' => 5]);
        $view()->callAction('removeStock', data: ['quantity' => 2, 'reason' => 'damage']);
        $this->assertSame(6, $this->vase->fresh()->stock);
        $view()->callAction('correctCount', data: ['quantity' => 0]);
        $this->assertSame(0, $this->vase->fresh()->stock);

        $lamp = Product::create(['name' => 'Lamp', 'price' => 1])->variants()->create(['opening_stock' => 9]);
        Livewire::test(ListStock::class)->searchTable('vase gold')->assertCanSeeTableRecords([$this->vase])->assertCanNotSeeTableRecords([$lamp]);
        Livewire::test(ListStock::class)->set('activeTab', 'out')->assertCanSeeTableRecords([$this->vase])->assertCanNotSeeTableRecords([$lamp]);
    }

    public function test_facebook_page_can_be_added(): void
    {
        Livewire::test(ManageSalesChannels::class)->callAction('create', data: ['name' => 'Page 2', 'is_active' => true])->assertHasNoActionErrors();
        $this->assertSame('page', SalesChannel::where('name', 'Page 2')->value('type'));
    }
}
