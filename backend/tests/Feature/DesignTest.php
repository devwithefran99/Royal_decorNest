<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Services\OrderService;
use App\Services\ProductReport;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Designs of one product, and a price for each size. */
class DesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Filament::setCurrentPanel('admin');

        foreach (['Small', 'Large'] as $size) {
            ProductOption::create(['type' => 'size', 'name' => $size]);
        }
        foreach (['main', 'one', 'two'] as $photo) {
            Storage::disk('public')->put("products/{$photo}.jpg", $photo);
        }
    }

    private function signIn(bool $super = true): void
    {
        $this->actingAs($super ? Admin::factory()->superAdmin()->create() : Admin::factory()->create(), 'admin');
    }

    /** Two designs in two sizes; only the large size has its own prices. */
    private function lamp(array $data = []): Product
    {
        $lamp = Product::create(['name' => 'Table Lamp', 'price' => 1000, 'buy_price' => 600, 'image' => 'products/main.jpg', ...$data]);

        foreach (['Design 1' => 'products/one.jpg', 'Design 2' => 'products/two.jpg'] as $design => $image) {
            $lamp->variants()->create(['design' => $design, 'size' => 'Small', 'image' => $image, 'opening_stock' => 5]);
            $lamp->variants()->create(['design' => $design, 'size' => 'Large', 'image' => $image, 'price' => 1500, 'buy_price' => 900, 'opening_stock' => 5]);
        }

        return $lamp;
    }

    private function order(array $lines, int $total): array
    {
        return [
            'checkout_key' => (string) Str::uuid(), 'expected_total' => $total,
            'items' => array_map(fn (int $id, int $quantity): array => ['variant_id' => $id, 'quantity' => $quantity], array_keys($lines), $lines),
            'name' => 'Rahim', 'phone' => '+8801712345678', 'district' => 'Dhaka', 'area' => 'Mirpur', 'address' => 'House 1, Road 2', 'zone' => 'inside',
        ];
    }

    public function test_five_photos_become_five_designs(): void
    {
        $this->signIn();
        $page = Livewire::test(CreateProduct::class)->fillForm(['name' => 'Lamp', 'price' => 1600])->set('data.has_choices', true)
            ->callAction(TestAction::make('addDesigns')->schemaComponent('designs'), data: ['files' => array_map(fn (int $i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 5))])
            ->assertHasNoActionErrors();

        $stock = 1;
        foreach ($page->get('data.cards') as $key => $card) {
            $page->set("data.cards.{$key}.sizes.".array_key_first($card['sizes']).'.pieces', $stock++);
        }
        $page->call('create')->assertHasNoFormErrors();

        $variants = ProductVariant::orderBy('id')->get();
        $this->assertSame(['Design 1' => 1, 'Design 2' => 2, 'Design 3' => 3, 'Design 4' => 4, 'Design 5' => 5], $variants->pluck('stock', 'design')->all());
        $this->assertCount(5, $variants->pluck('image')->filter()->unique());
        Storage::disk('public')->assertExists($variants->pluck('image')->all());
        $this->assertSame($variants[0]->image, Product::sole()->image);
        $this->getJson('/api/catalog')->assertJsonPath('products.0.variants.3.design', 'Design 4')
            ->assertJsonPath('products.0.variants.3.image', "/storage/{$variants[3]->image}");
    }

    public function test_a_design_gets_its_own_name_and_more_can_be_added_later(): void
    {
        $this->signIn();
        $lamp = $this->lamp();
        $page = Livewire::test(EditProduct::class, ['record' => $lamp->id])->assertSet('data.has_choices', true);
        $first = array_key_first($page->get('data.cards'));

        $page->callAction(TestAction::make('rename')->schemaComponent('cards')->arguments(['item' => $first]), data: ['design' => 'Flower'])
            ->assertHasNoActionErrors()
            ->callAction(TestAction::make('addDesigns')->schemaComponent('designs'), data: ['files' => [UploadedFile::fake()->image('new.jpg')]])
            ->assertHasNoActionErrors();
        $last = array_key_last($page->get('data.cards'));
        foreach (array_keys($page->get("data.cards.{$last}.sizes")) as $row) {
            $page->set("data.cards.{$last}.sizes.{$row}.pieces", 3);
        }
        $page->call('save')->assertHasNoFormErrors();

        $variants = $lamp->variants()->orderBy('id')->get();
        $this->assertSame(
            ['Flower / Small', 'Flower / Large', 'Design 2 / Small', 'Design 2 / Large', 'Design 1 / Small', 'Design 1 / Large'],
            $variants->map->label()->all(),
        );
        $this->assertSame(['products/one.jpg', 'products/one.jpg', 'products/two.jpg', 'products/two.jpg'], $variants->take(4)->pluck('image')->all());
        $this->assertNotNull($variants[4]->image);
        $this->assertSame([null, 1500, null, 1500, null, 1500], $variants->pluck('price')->all());
        $this->assertSame([5, 5, 5, 5, 3, 3], $variants->pluck('stock')->all());
    }

    public function test_a_new_name_changes_only_that_card(): void
    {
        $this->signIn();
        $set = Product::create(['name' => 'Sura Set', 'price' => 4500]);
        foreach ([['Design 1', 'Sky'], ['Design 3', 'Purple'], ['Design 1', 'Red']] as [$design, $color]) {
            ProductOption::create(['type' => 'color', 'name' => $color]);
            $set->variants()->create(['design' => $design, 'color' => $color, 'opening_stock' => 5]);
        }
        $page = Livewire::test(EditProduct::class, ['record' => $set->id]);

        $page->callAction(TestAction::make('rename')->schemaComponent('cards')->arguments(['item' => array_key_last($page->get('data.cards'))]), data: ['design' => 'Design 2', 'color' => 'Red'])
            ->assertHasNoActionErrors()->call('save')->assertHasNoFormErrors();

        $this->assertSame(['Design 1 / Sky', 'Design 3 / Purple', 'Design 2 / Red'], $set->variants()->orderBy('id')->get()->map->label()->all());
    }

    public function test_saved_designs_stay_when_the_choices_are_switched_off(): void
    {
        $this->signIn();
        Livewire::test(EditProduct::class, ['record' => $this->lamp()->id])
            ->set('data.has_choices', false)->assertSet('data.has_choices', true)->assertNotified('Design 1, Design 2, Small, Large stay')
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(4, ProductVariant::count());
    }

    public function test_each_size_has_its_price_and_the_discount_is_for_all(): void
    {
        $this->signIn();
        $lamp = $this->lamp();
        $page = Livewire::test(EditProduct::class, ['record' => $lamp->id]);
        [, $large] = array_keys($page->get('data.size_prices'));

        $page->set("data.size_prices.{$large}.price", 2000)->set("data.size_prices.{$large}.buy_price", 1200)
            ->fillForm(['discount_type' => 'percent', 'discount_value' => 10])
            ->call('save')->assertHasNoFormErrors();
        $prices = fn (): array => ProductVariant::orderBy('id')->get()->map(fn (ProductVariant $v): array => [$v->fullPrice(), $v->sellingPrice(), $v->cost()])->take(2)->all();
        $this->assertSame([[1000, 900, 600], [2000, 1800, 1200]], $prices());

        $page = Livewire::test(EditProduct::class, ['record' => $lamp->id]);
        $page->set('data.size_prices.'.array_key_first($page->get('data.size_prices')).'.price', 300)
            ->fillForm(['discount_type' => 'amount', 'discount_value' => 300])->call('save')->assertHasFormErrors(['discount_value'])
            ->fillForm(['discount_value' => 100])->call('save')->assertHasNoFormErrors();
        $this->assertSame([[300, 200, 600], [2000, 1900, 1200]], $prices());

        $this->getJson('/api/catalog')
            ->assertJsonPath('products.0.price', 300)->assertJsonPath('products.0.selling_price', 200)
            ->assertJsonPath('products.0.variants.1.price', 2000)->assertJsonPath('products.0.variants.1.selling_price', 1900);
    }

    public function test_other_staff_never_see_the_buy_price_and_their_saving_keeps_it(): void
    {
        $this->signIn(super: false);
        $lamp = $this->lamp();
        $page = Livewire::test(EditProduct::class, ['record' => $lamp->id])->assertDontSee('Buy price');
        $this->assertDoesNotMatchRegularExpression('/:"?900\b/', json_encode($page->get('data')));

        $page->callAction(TestAction::make('addDesigns')->schemaComponent('designs'), data: ['files' => [UploadedFile::fake()->image('new.jpg')]]);
        $last = array_key_last($page->get('data.cards'));
        foreach (array_keys($page->get("data.cards.{$last}.sizes")) as $row) {
            $page->set("data.cards.{$last}.sizes.{$row}.pieces", 1);
        }
        $page->call('save')->assertHasNoFormErrors();

        $this->assertSame([null, 900, null, 900, null, 900], $lamp->variants()->orderBy('id')->pluck('buy_price')->all());
        $this->assertStringNotContainsString('buy_price', $this->getJson('/api/catalog')->content());
    }

    public function test_an_order_has_the_chosen_designs_with_their_price_and_photo(): void
    {
        $lamp = $this->lamp();
        [$oneSmall, , , $twoLarge] = $lamp->variants()->orderBy('id')->get()->all();
        $order = $this->order([$oneSmall->id => 2, $twoLarge->id => 1], 2 * 1000 + 1500 + 80);

        $this->postJson('/api/orders', [...$order, 'expected_total' => 3 * 1000 + 80])->assertStatus(422)->assertJsonPath('code', 'total')->assertJsonPath('total', 3580);
        $this->assertSame(0, Order::count());
        $this->postJson('/api/orders', $order)->assertSuccessful();

        $twoLarge->update(['image' => 'products/main.jpg', 'design' => 'New name']);
        $items = Order::sole()->items()->orderBy('id')->get();
        $this->assertSame(
            [['Design 1 / Small', 2, 1000, 600, 'products/one.jpg'], ['Design 2 / Large', 1, 1500, 900, 'products/two.jpg']],
            $items->map(fn ($i): array => [$i->variant_name, $i->quantity, $i->unit_price, $i->buy_price, $i->photo()])->all(),
        );

        $this->signIn();
        $this->get(Filament::getPanel('admin')->getUrl().'/orders')->assertSee('Design 1 / Small')->assertSee('products/one.jpg');
        $this->get(Filament::getPanel('admin')->getUrl().'/orders/'.Order::sole()->id)->assertSee('Design 2 / Large')->assertSee('products/two.jpg');
    }

    public function test_unsold_stock_is_counted_at_the_price_of_each_size(): void
    {
        $lamp = $this->lamp();
        $lamp->forceFill(['created_at' => now()->subYear()])->save();
        $row = ProductReport::notSelling(30)->sole();
        $this->assertSame([20, 10 * 1000 + 10 * 1500, 10 * 600 + 10 * 900], [$row['stock'], $row['value'], $row['cost']]);

        $lamp->update(['buy_price' => null]); // the small size has no cost now
        $this->assertNull(ProductReport::notSelling(30)->sole()['cost']);
    }

    public function test_the_migration_keeps_what_there_was(): void
    {
        $vase = Product::create(['name' => 'Vase', 'price' => 500])->variants()->create(['color' => 'Gold', 'opening_stock' => 3]);
        $order = app(OrderService::class)->createFromWebsite($this->order([$vase->id => 1], 580));
        $migration = require database_path('migrations/2027_01_02_110000_add_design_and_prices_to_product_variants.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('product_variants', 'design'));
        $migration->up();

        $this->assertSame(['', 'Gold', 3, null], array_values($vase->fresh()->only(['design', 'color', 'stock', 'price'])));
        $this->assertSame('Gold', DB::table('order_items')->where('order_id', $order->id)->value('variant_name'));
        $this->assertSame(500, $vase->fresh()->sellingPrice());
    }
}
