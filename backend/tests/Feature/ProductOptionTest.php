<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductOptions\Pages\ManageProductOptions;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Services\OrderService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ProductOptionTest extends TestCase
{
    use RefreshDatabase;

    private ProductOption $gold;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->gold = ProductOption::create(['type' => 'color', 'name' => 'Gold']);
    }

    private function vase(string $color = 'Gold'): ProductVariant
    {
        return Product::create(['name' => 'Vase', 'price' => 1000])->variants()->create(['color' => $color, 'opening_stock' => 5]);
    }

    private function addProduct(array $variant)
    {
        $undo = Repeater::fake();
        $page = Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Lamp', 'price' => 900, 'has_choices' => true, 'cards' => [
                ['design' => '', 'color' => $variant['color'], 'sizes' => [['id' => null, 'size' => $variant['size'] ?? '', 'pieces' => 1]]],
            ]])
            ->call('create');
        $undo();

        return $page;
    }

    public function test_staff_add_colours_and_sizes_on_their_own_tabs(): void
    {
        Livewire::test(ManageProductOptions::class)
            ->callAction('create', data: ['name' => ' White ', 'is_active' => true])->assertHasNoActionErrors()
            ->assertCanSeeTableRecords(ProductOption::where('type', 'color')->get());
        // The same name may be a colour and a size
        Livewire::test(ManageProductOptions::class)->set('activeTab', 'size')
            ->callAction('create', data: ['name' => 'Gold', 'is_active' => true])->assertHasNoActionErrors()
            ->assertCanNotSeeTableRecords([$this->gold]);

        $this->assertSame(['Gold' => 'Gold', 'White' => 'White'], ProductOption::options('color'));
        $this->assertSame(['Gold' => 'Gold'], ProductOption::options('size'));
    }

    public function test_the_same_name_twice_is_refused(): void
    {
        Livewire::test(ManageProductOptions::class)
            ->callAction('create', data: ['name' => 'gold '])->assertHasActionErrors(['name']);
        $white = ProductOption::create(['type' => 'color', 'name' => 'White']);
        Livewire::test(ManageProductOptions::class)
            ->callAction(TestAction::make('edit')->table($white), data: ['name' => 'GOLD'])->assertHasActionErrors(['name']);

        $this->assertSame(2, ProductOption::count());
    }

    public function test_a_new_name_reaches_products_but_not_old_orders(): void
    {
        $vase = $this->vase();
        $black = $this->vase('Black');
        $order = app(OrderService::class)->createManual([
            'sales_channel_id' => SalesChannel::query()->value('id') ?? SalesChannel::create(['name' => 'Page'])->id,
            'items' => [['product_variant_id' => $vase->id, 'quantity' => 1, 'unit_price' => 1000]],
        ]);

        Livewire::test(ManageProductOptions::class)
            ->callAction(TestAction::make('edit')->table($this->gold), data: ['name' => 'Golden'])->assertHasNoActionErrors();

        $this->assertSame('Golden', $vase->fresh()->color);
        $this->assertSame('Black', $black->fresh()->color);
        $this->assertSame('Gold', Order::findOrFail($order->id)->items()->sole()->variant_name);
        $this->getJson('/api/catalog')->assertJsonFragment(['color' => 'Golden']);
    }

    public function test_only_unused_ones_can_be_deleted(): void
    {
        $white = ProductOption::create(['type' => 'color', 'name' => 'White']);
        $this->vase()->product->update(['is_active' => false]); // not for sale still counts
        $delete = fn (ProductOption $option): array => [TestAction::make('edit')->table($option), TestAction::make('delete')];

        Livewire::test(ManageProductOptions::class)->assertSee('1 product')->assertActionHidden($delete($this->gold));
        Livewire::test(ManageProductOptions::class)->callAction($delete($white));

        $this->assertFalse($this->gold->delete());
        $this->assertSame(['Gold'], ProductOption::pluck('name')->all());
    }

    public function test_one_switched_off_stays_on_its_products_only(): void
    {
        $vase = $this->vase();
        $this->gold->update(['is_active' => false]);

        $this->addProduct(['color' => 'Gold'])->assertHasFormErrors(['cards']);
        Livewire::test(EditProduct::class, ['record' => $vase->product_id])
            ->fillForm(['price' => 950])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Gold', $vase->fresh()->color);
        $this->assertSame(950, $vase->product->fresh()->price);
    }

    public function test_a_product_takes_only_names_from_the_list(): void
    {
        ProductOption::create(['type' => 'size', 'name' => '12']);

        $this->addProduct(['color' => 'Golden'])->assertHasFormErrors(['cards']);
        $this->addProduct(['color' => 'Gold', 'size' => '12'])->assertHasNoFormErrors();

        $this->assertSame('Gold / 12', ProductVariant::sole()->label());
    }

    public function test_a_missing_colour_is_added_from_the_product_form(): void
    {
        $undo = Repeater::fake();
        $add = TestAction::make('createOption')->schemaComponent('colors');
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Lamp', 'price' => 900, 'pieces' => 1, 'has_choices' => true])
            ->callAction($add, data: ['name' => 'gold'])->assertHasActionErrors(['name'])
            ->unmountAction()
            ->callAction($add, data: ['name' => 'Rose Gold'])->assertHasNoActionErrors()
            ->call('create')->assertHasNoFormErrors();
        $undo();

        $this->assertSame('Rose Gold', ProductVariant::sole()->color);
        $this->assertArrayHasKey('Rose Gold', ProductOption::options('color'));
    }

    public function test_the_list_starts_with_what_products_already_have(): void
    {
        $this->vase();
        $lower = $this->vase('gold');
        $this->vase('Golden')->update(['size' => 'Small']);
        $migration = require database_path('migrations/2026_12_27_150000_create_product_options_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame(['Gold', 'Golden'], DB::table('product_options')->where('type', 'color')->orderBy('sort')->pluck('name')->all());
        $this->assertSame(['Small' => 'Small'], ProductOption::options('size'));
        $this->assertSame('Gold', $lower->fresh()->color);
    }
}
