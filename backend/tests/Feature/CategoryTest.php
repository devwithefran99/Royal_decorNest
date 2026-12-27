<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    private function decor(): Category
    {
        return Category::where('slug', 'home-decor')->sole();
    }

    private function vase(): Product
    {
        $product = Product::create(['name' => 'Gold Vase', 'price' => 1000, 'category' => 'home-decor', 'subcategory' => 'vase']);
        $product->variants()->create(['opening_stock' => 1]);

        return $product;
    }

    public function test_the_old_categories_are_kept(): void
    {
        $this->getJson('/api/catalog')->assertOk()
            ->assertJsonPath('categories.*.slug', ['home-decor', 'kitchen', 'gifts'])
            ->assertJsonPath('categories.0.subcategories.2', ['slug' => 'vase', 'name' => 'Vases'])
            ->assertJsonCount(5, 'categories.2.subcategories');
    }

    public function test_staff_add_a_category_with_types_and_the_website_gets_it(): void
    {
        $undo = Repeater::fake();
        Livewire::test(ManageCategories::class)
            ->callAction('create', data: [
                'name' => 'Wall Clocks', 'tagline' => 'Time, in style', 'icon' => 'clock', 'is_active' => true,
                'subcategories' => [['name' => 'Wooden'], ['name' => 'Metal']],
            ])->assertHasNoActionErrors();
        $undo();

        $this->getJson('/api/catalog')->assertJsonPath('categories.3', [
            'slug' => 'wall-clocks', 'name' => 'Wall Clocks', 'tagline' => 'Time, in style', 'icon' => 'clock',
            'subcategories' => [['slug' => 'wooden', 'name' => 'Wooden'], ['slug' => 'metal', 'name' => 'Metal']],
        ]);
        $this->assertSame(['wooden' => 'Wooden', 'metal' => 'Metal'], Subcategory::options('wall-clocks'));
    }

    public function test_the_same_name_or_the_same_type_twice_is_refused(): void
    {
        $undo = Repeater::fake();
        Livewire::test(ManageCategories::class)
            ->callAction('create', data: ['name' => 'Gifts', 'icon' => 'gift'])
            ->assertHasActionErrors(['name' => 'unique']);
        Livewire::test(ManageCategories::class)
            ->callAction('create', data: ['name' => 'Clocks', 'icon' => 'clock', 'subcategories' => [['name' => 'Metal'], ['name' => 'Metal']]])
            ->assertHasActionErrors(['subcategories.0.name']);
        $undo();

        $this->assertSame(3, Category::count());
    }

    public function test_renaming_keeps_the_address_and_the_products(): void
    {
        $product = $this->vase();
        $page = Livewire::test(ManageCategories::class)
            ->mountAction(TestAction::make('edit')->table($this->decor()));
        $type = 'record-'.Subcategory::where('slug', 'vase')->value('id');

        $page->set('mountedActions.0.data.name', 'Decoration')
            ->set("mountedActions.0.data.subcategories.{$type}.name", 'Flower Vases')
            ->callMountedAction()->assertHasNoActionErrors();

        $this->assertSame('Decoration', $this->decor()->name);
        $this->assertSame('Flower Vases', Subcategory::options('home-decor')['vase']);
        $this->assertCount(5, Subcategory::options('home-decor'));
        Livewire::test(ListProducts::class)->assertSee('Decoration')
            ->filterTable('category', 'home-decor')->assertCanSeeTableRecords([$product]);
    }

    public function test_a_hidden_category_leaves_the_website_but_its_products_stay_for_sale(): void
    {
        $this->vase();
        $this->decor()->update(['is_active' => false]);

        $this->getJson('/api/catalog')
            ->assertJsonPath('categories.*.slug', ['kitchen', 'gifts'])
            ->assertJsonCount(1, 'products');
        $this->assertSame('Home Decor (hidden)', Category::options()['home-decor']);
    }

    public function test_only_what_has_no_products_can_be_deleted(): void
    {
        $this->vase()->update(['is_active' => false]); // not for sale still counts
        $delete = fn (Category $category): array => [TestAction::make('edit')->table($category), TestAction::make('delete')];

        Livewire::test(ManageCategories::class)
            ->assertActionHidden($delete($this->decor()));
        Livewire::test(ManageCategories::class)
            ->callAction($delete(Category::where('slug', 'gifts')->sole()));

        $this->assertFalse($this->decor()->delete());
        $this->assertFalse(Subcategory::where('slug', 'vase')->sole()->delete());
        $this->assertTrue(Subcategory::where('slug', 'showpiece')->sole()->delete());
        $this->assertSame(['home-decor', 'kitchen'], Category::orderBy('sort')->pluck('slug')->all());
        $this->assertSame([], Subcategory::options('gifts'));
    }

    public function test_the_website_follows_the_order_set_in_the_admin(): void
    {
        $ids = Category::orderBy('sort')->pluck('id')->reverse()->values()->all();
        Livewire::test(ManageCategories::class)->call('reorderTable', $ids);

        $this->getJson('/api/catalog')->assertJsonPath('categories.*.slug', ['gifts', 'kitchen', 'home-decor']);
    }

    public function test_addresses_are_unique_and_never_empty(): void
    {
        $slugs = collect(['Rugs & Mats', 'Rugs Mats', '★★★', str_repeat('long name ', 5)])
            ->map(fn (string $name): string => Category::create(['name' => $name])->slug);

        $this->assertSame(['rugs-mats', 'rugs-mats-2', 'category'], $slugs->take(3)->all());
        $this->assertLessThanOrEqual(50, strlen($slugs->last()));
        // The same type name may be used in two categories
        $this->assertSame('vase', Category::create(['name' => 'Garden'])->subcategories()->create(['name' => 'Vase'])->slug);
    }
}
