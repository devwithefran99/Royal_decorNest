<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Admin;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Services\OrderService;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
    }

    private function product(array $data = []): Product
    {
        return Product::create(['name' => 'Gold Vase', 'price' => 1000, ...$data]);
    }

    private function create(array $data)
    {
        $undo = Repeater::fake();
        $test = Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Lamp', 'price' => 1000,
            'variants' => [['color' => '', 'size' => '', 'opening_stock' => 1, 'low_stock_at' => 1]],
            ...$data,
        ])->call('create');
        $undo();

        return $test;
    }

    public function test_discount_in_percent_or_taka(): void
    {
        $this->assertSame(1000, $this->product()->sellingPrice());
        $this->assertSame(900, $this->product(['discount_type' => 'percent', 'discount_value' => 10])->sellingPrice());
        $this->assertSame(850, $this->product(['discount_type' => 'amount', 'discount_value' => 150])->sellingPrice());
        $this->assertSame(849, $this->product(['price' => 999, 'discount_type' => 'percent', 'discount_value' => 15])->sellingPrice());
        $this->assertSame(1, $this->product(['price' => 10, 'discount_type' => 'percent', 'discount_value' => 99])->sellingPrice());
    }

    public function test_offer_runs_only_on_its_days_in_dhaka(): void
    {
        $product = $this->product(['discount_type' => 'percent', 'discount_value' => 10, 'discount_starts_on' => '2027-01-10', 'discount_ends_on' => '2027-01-12'])->fresh();

        foreach ([
            '2027-01-09 23:59' => 1000,
            '2027-01-10 00:01' => 900,
            '2027-01-12 23:59' => 900,
            '2027-01-13 00:01' => 1000,
        ] as $time => $price) {
            $this->travelTo(now()->parse($time, 'Asia/Dhaka'));
            $this->assertSame($price, $product->sellingPrice(), $time);
        }
    }

    public function test_form_saves_prices_without_asking_for_a_code(): void
    {
        Livewire::test(CreateProduct::class)->assertFormFieldDoesNotExist('code');

        $this->create(['buy_price' => 600, 'discount_type' => 'percent', 'discount_value' => 10, 'discount_ends_on' => '2099-01-01'])
            ->assertHasNoFormErrors();

        $lamp = Product::sole();
        $this->assertSame([600, 1000, 900], [$lamp->buy_price, $lamp->price, $lamp->sellingPrice()]);
        $this->assertSame('2099-01-01', $lamp->discount_ends_on->toDateString());
        $this->assertMatchesRegularExpression('/^P\d{4}$/', $lamp->code);

        Livewire::test(EditProduct::class, ['record' => $lamp->id])
            ->assertSchemaStateSet(['buy_price' => 600, 'discount_type' => 'percent', 'discount_value' => 10])
            ->assertSee('৳900')
            ->assertSee('৳300')
            ->fillForm(['discount_type' => 'none'])
            ->call('save')
            ->assertHasNoFormErrors();

        $lamp->refresh();
        $this->assertNull($lamp->discount_type);
        $this->assertNull($lamp->discount_value);
        $this->assertNull($lamp->discount_ends_on);
        $this->assertSame(600, $lamp->buy_price);
    }

    public function test_wrong_discounts_are_refused(): void
    {
        $this->create(['discount_type' => 'percent', 'discount_value' => 100])->assertHasFormErrors(['discount_value']);
        $this->create(['discount_type' => 'amount', 'discount_value' => 1000])->assertHasFormErrors(['discount_value']);
        $this->create(['discount_type' => 'amount', 'discount_value' => null])->assertHasFormErrors(['discount_value']);
        $this->create(['discount_type' => 'percent', 'discount_value' => 5, 'discount_starts_on' => '2027-01-10', 'discount_ends_on' => '2027-01-09'])
            ->assertHasFormErrors(['discount_ends_on']);
        $this->assertSame(0, Product::count());
    }

    public function test_other_staff_never_get_the_buy_price_and_cannot_change_it(): void
    {
        $product = $this->product(['buy_price' => 637]);
        $product->variants()->create(['opening_stock' => 1]);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $page = Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertFormFieldHidden('buy_price')
            ->assertDontSee('637');
        $this->assertStringNotContainsString('637', json_encode($page->get('data')));

        $page->set('data.buy_price', 1)->fillForm(['price' => 1100])->call('save')->assertHasNoFormErrors();
        $this->assertSame([637, 1100], [$product->fresh()->buy_price, $product->fresh()->price]);
        $this->assertArrayNotHasKey('buy_price', $product->fresh()->toArray());
    }

    public function test_orders_use_the_discount_and_remember_the_buy_price(): void
    {
        $product = $this->product(['buy_price' => 600, 'discount_type' => 'amount', 'discount_value' => 150]);
        $variant = $product->variants()->create(['opening_stock' => 5]);
        $page = SalesChannel::create(['name' => 'Page 1', 'type' => 'page']);

        $undo = Repeater::fake();
        Livewire::test(CreateOrder::class)
            ->fillForm(['items' => [['quantity' => 1]]])
            ->set('data.items.0.product_variant_id', $variant->id)
            ->assertSchemaStateSet(['items.0.unit_price' => 850]);
        $undo();

        app(OrderService::class)->createManual([
            'sales_channel_id' => $page->id,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 850]],
            'customer_phone' => '01712345678', 'customer_name' => 'Rahim', 'address' => 'Mugda',
        ]);
        $product->update(['buy_price' => 700]);
        $this->assertSame(600, (int) OrderItem::sole()->buy_price);

        Livewire::test(ListProducts::class)->assertSee('৳850')->assertSee('৳150 off');
    }

    public function test_list_tabs_and_search(): void
    {
        $make = function (string $name, int $stock, array $data = []): Product {
            $product = $this->product(['name' => $name, ...$data]);
            $product->variants()->create(['opening_stock' => $stock, 'low_stock_at' => 2]);

            return $product;
        };
        $plain = $make('Plain Lamp', 9, ['buy_price' => 637]);
        $offer = $make('Offer Vase', 9, ['discount_type' => 'percent', 'discount_value' => 10]);
        $ended = $make('Ended Bowl', 9, ['discount_type' => 'percent', 'discount_value' => 10, 'discount_ends_on' => now('Asia/Dhaka')->subDay()->toDateString()]);
        $lastDay = $make('Last Day Jar', 9, ['discount_type' => 'percent', 'discount_value' => 10, 'discount_ends_on' => now('Asia/Dhaka')->toDateString()]);
        $low = $make('Low Candle', 1);
        $off = $make('Old Tray', 0, ['is_active' => false, 'discount_type' => 'percent', 'discount_value' => 10]);

        $list = fn () => Livewire::test(ListProducts::class);
        $list()->assertCanSeeTableRecords([$plain, $offer, $ended, $lastDay, $low, $off])
            ->assertSee(['1 left', 'Finished', 'Not for sale', '9 in stock'])
            ->assertDontSee('637');
        $list()->set('activeTab', 'offer')->assertCanSeeTableRecords([$offer, $lastDay])->assertCanNotSeeTableRecords([$plain, $ended, $low, $off]);
        $list()->set('activeTab', 'low')->assertCanSeeTableRecords([$low])->assertCanNotSeeTableRecords([$plain, $offer, $off]);
        $list()->set('activeTab', 'off')->assertCanSeeTableRecords([$off])->assertCanNotSeeTableRecords([$plain, $low]);
        $list()->searchTable('vase')->assertCanSeeTableRecords([$offer])->assertCanNotSeeTableRecords([$plain]);
        $list()->searchTable($plain->code)->assertCanSeeTableRecords([$plain])->assertCanNotSeeTableRecords([$offer]);
    }
}
