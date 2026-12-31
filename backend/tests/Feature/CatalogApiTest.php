<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Admin;
use App\Models\Product;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $data = [], int $stock = 5): Product
    {
        $product = Product::create(['name' => 'Gold Vase', 'price' => 1000, ...$data]);
        $product->variants()->create(['color' => 'Gold', 'opening_stock' => $stock]);

        return $product;
    }

    public function test_shows_products_for_sale_with_todays_price(): void
    {
        $this->product([
            'category' => 'home-decor', 'subcategory' => 'vase', 'short_description' => 'Shiny.', 'description' => 'Made of brass.', 'home_section' => 'best_seller',
            'image' => 'products/a.webp', 'gallery' => ['products/b.webp'],
            'discount_type' => 'percent', 'discount_value' => 10,
        ])->variants()->create(['color' => 'Black']);
        $this->product(['name' => 'Old Tray', 'is_active' => false]);
        Product::create(['name' => 'No variants yet', 'price' => 10]);

        $this->getJson('/api/catalog')->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJson(['products' => [[
                'slug' => 'gold-vase', 'category' => 'home-decor', 'subcategory' => 'vase', 'short_description' => 'Shiny.', 'description' => 'Made of brass.',
                'images' => ['/storage/products/a.webp', '/storage/products/b.webp'],
                'price' => 1000, 'selling_price' => 900, 'is_featured' => true, 'is_new' => false,
                'variants' => [['color' => 'Gold', 'available' => 5], ['color' => 'Black', 'available' => 0]],
            ]]]);
    }

    public function test_a_product_is_in_one_home_page_row_at_most(): void
    {
        $this->product(['name' => 'Plain']);
        $this->product(['name' => 'Best', 'home_section' => 'best_seller']);
        $this->product(['name' => 'New', 'home_section' => 'new_arrival']);

        $rows = collect($this->getJson('/api/catalog')->json('products'))->mapWithKeys(fn (array $p): array => [$p['name'] => [$p['is_featured'], $p['is_new']]]);
        $this->assertSame([false, false], $rows['Plain']);
        $this->assertSame([true, false], $rows['Best']);
        $this->assertSame([false, true], $rows['New']);
    }

    public function test_never_shows_the_buy_price_or_the_real_stock(): void
    {
        $this->product(['buy_price' => 637], stock: 943);

        $body = $this->getJson('/api/catalog')->assertJsonPath('products.0.variants.0.available', 20)->content();
        $this->assertStringNotContainsString('buy_price', $body);
        $this->assertStringNotContainsString('637', $body);
        $this->assertStringNotContainsString('943', $body);
    }

    public function test_slugs_are_unique_and_stay_when_the_name_changes(): void
    {
        $first = $this->product();
        $second = $this->product();
        $symbols = $this->product(['name' => '★★★']);

        $this->assertSame('gold-vase', $first->slug);
        $this->assertSame('gold-vase-'.strtolower($second->code), $second->slug);
        $this->assertSame(strtolower($symbols->code), $symbols->slug);

        $first->update(['name' => 'Silver Vase']);
        $this->assertSame('gold-vase', $first->fresh()->slug);
    }

    public function test_admin_form_saves_the_website_fields(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');

        $undo = Repeater::fake();
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Lamp', 'price' => 1000, 'category' => 'home-decor'])
            ->fillForm([
                'subcategory' => 'table-lamp', 'short_description' => 'Warm light.', 'description' => "Brass base.\nLinen shade.", 'home_section' => 'new_arrival',
                'gallery' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')],
                'variants' => [['color' => '', 'size' => '', 'opening_stock' => 1, 'low_stock_at' => 1]],
            ])
            ->call('create')->assertHasNoFormErrors();
        $undo();

        $lamp = Product::sole();
        $this->assertSame(['table-lamp', 'Warm light.', "Brass base.\nLinen shade.", 'new_arrival'], [$lamp->subcategory, $lamp->short_description, $lamp->description, $lamp->home_section]);
        $this->assertCount(2, $lamp->gallery);

        Livewire::test(EditProduct::class, ['record' => $lamp->id])
            ->set('data.category', 'kitchen')
            ->assertSchemaStateSet(['subcategory' => null])
            ->assertSchemaStateSet(['home_section' => 'new_arrival'])
            ->fillForm(['home_section' => 'none'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertNull($lamp->fresh()->home_section);
        $this->assertNull($lamp->fresh()->subcategory);
        $this->assertCount(2, $lamp->fresh()->gallery);
    }
}
