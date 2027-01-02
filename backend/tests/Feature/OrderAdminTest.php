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

    public function test_changing_the_quantity_updates_the_price(): void
    {
        $form = $this->fillOrder()->assertSee('৳1,580')->assertDontSee('1 × ৳1,500');
        $row = array_key_first($form->get('data.items'));

        $form->set("data.items.{$row}.quantity", 3)->assertSee(['3 × ৳1,500 = ৳4,500', '৳4,580']);
        $this->assertStringContainsString("wire:model.live.debounce.500=\"data.items.{$row}.quantity\"", $form->html());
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
        $view()->assertActionHidden('cancel')->callAction('return', data: [
            'items' => [$order->items->first()->id => ['quantity' => 1, 'damaged' => 1]], 'reason' => 'damaged', 'wants' => 'return',
        ])->assertHasNoActionErrors();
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

    public function test_advance_while_adding_the_order(): void
    {
        $this->fillOrder(2)->assertDontSee('How did it come?')
            ->fillForm(['advance' => 1000])->assertSee(['How did it come?', '৳2,080'])
            ->call('create')->assertHasFormErrors(['advance_method']);
        $this->fillOrder(2)->fillForm(['advance' => 3081, 'advance_method' => 'bkash'])->call('create')->assertHasFormErrors(['advance']);
        $this->assertSame(0, Order::count());

        $this->fillOrder(2)->fillForm(['advance' => 1000, 'advance_method' => 'bkash', 'advance_trx' => 'abc123'])
            ->call('create')->assertHasNoFormErrors();
        $order = Order::sole();
        $this->assertSame([OrderStatus::Confirmed, 1000, 2080, 'ABC123'], [$order->status, $order->advance, $order->toCollect(), $order->advance_trx]);
        $this->assertSame(1, $this->vase->fresh()->stock);

        // The same payment again: nothing is saved and no stock is taken
        $this->fillOrder()->fillForm(['advance' => 500, 'advance_method' => 'bkash', 'advance_trx' => 'abc123'])
            ->call('create')->assertNotified("This transaction number is already on order {$order->number}.");
        $this->assertSame([1, 1], [Order::count(), $this->vase->fresh()->stock]);

        $this->fillOrder()->fillForm(['advance' => 300, 'advance_method' => 'cash'])->call('createPending')->assertHasNoFormErrors();
        $this->assertSame([OrderStatus::Pending, 300], [Order::latest('id')->first()->status, Order::latest('id')->first()->advance]);
    }

    public function test_a_shop_sale_has_no_advance(): void
    {
        $shop = SalesChannel::where('type', 'shop')->sole();
        $this->fillOrder()->fillForm(['advance' => 500, 'advance_method' => 'cash'])->fillForm(['sales_channel_id' => $shop->id])
            ->assertDontSee('Advance received')
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame([OrderStatus::Confirmed, 0], [Order::sole()->status, Order::sole()->advance]);
        Livewire::test(ViewOrder::class, ['record' => Order::sole()->id])->assertActionHidden('advance')->assertActionVisible('ship');
    }

    public function test_advance_from_the_order_page(): void
    {
        $this->fillOrder(2)->call('create')->assertHasNoFormErrors();
        $order = Order::sole();
        $page = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id]);

        $page()->assertDontSee('Collect on delivery')
            ->callAction('advance', data: ['amount' => 0, 'method' => 'bkash'])->assertHasActionErrors(['amount']);
        $page()->callAction('advance', data: ['amount' => 3081, 'method' => 'bkash'])->assertHasActionErrors(['amount']);
        $page()->callAction('advance', data: ['amount' => 1000])->assertHasActionErrors(['method']);
        $page()->callAction('advance', data: ['amount' => 1000, 'method' => 'bkash', 'trx' => 'abc123'])->assertHasNoActionErrors();
        $page()->assertSee(['Collect on delivery', '৳2,080', 'bKash', 'ABC123']);
        Livewire::test(ListOrders::class)->assertSee('Advance ৳1,000');

        $page()->callAction('advance', data: ['amount' => 0])->assertHasNoActionErrors();
        $this->assertSame(0, $order->fresh()->advance);

        $page()->callAction('advance', data: ['amount' => 700, 'method' => 'cash'])->assertHasNoActionErrors();
        $page()->callAction('cancel');
        $page()->assertActionHidden('advance')->assertSee('Advance ৳700 was received.')->assertDontSee('Collect on delivery');
    }

    public function test_a_payment_used_on_another_order_keeps_the_form_open(): void
    {
        $this->fillOrder()->call('create');
        $this->fillOrder()->call('create');
        [$first, $second] = Order::orderBy('id')->get()->all();
        $data = ['amount' => 500, 'method' => 'nagad', 'trx' => 'SAME1'];

        Livewire::test(ViewOrder::class, ['record' => $first->id])->callAction('advance', data: $data);
        Livewire::test(ViewOrder::class, ['record' => $second->id])->callAction('advance', data: $data)
            ->assertActionHalted('advance')
            ->assertNotified("This transaction number is already on order {$first->number}.");
        $this->assertSame(0, $second->fresh()->advance);
    }

    public function test_shipping_a_big_order_without_advance_warns_but_works(): void
    {
        $this->fillOrder()->call('create');
        $order = Order::sole();
        $ship = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id])->mountAction('ship');

        $ship()->assertMountedActionModalDontSee('No advance is written down');
        $order->update(['total' => 5001]);
        $ship()->assertMountedActionModalSee('No advance is written down')->callMountedAction();
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_only_a_super_admin_deletes_a_false_order_from_the_list(): void
    {
        $this->fillOrder(2)->call('create')->assertHasNoFormErrors();
        $order = Order::sole();
        Livewire::test(ListOrders::class)->assertTableActionHidden('delete', $order);

        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        Livewire::test(ListOrders::class)->mountTableAction('delete', $order)
            ->assertMountedActionModalSee(["Delete {$order->number} for good?", 'go back into stock'])
            ->callMountedTableAction()->assertCanNotSeeTableRecords([$order]);
        $this->assertSame([0, 3], [Order::count(), $this->vase->fresh()->stock]);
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
        $this->assertSame([OrderStatus::Confirmed, 1400], [Order::sole()->status, Order::sole()->total]);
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
        $form = ['name' => 'Lamp', 'price' => 900, 'has_choices' => true, 'cards' => [
            ['design' => '', 'color' => 'Black', 'sizes' => [['id' => null, 'size' => '', 'pieces' => 4]]],
            ['design' => '', 'color' => 'Black', 'sizes' => [['id' => null, 'size' => '', 'pieces' => 0]]],
        ]];
        Livewire::test(CreateProduct::class)->fillForm($form)->call('create')->assertHasFormErrors(['cards']);

        $form['cards'][1]['color'] = 'White';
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
