<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Admin;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ProductFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');

        foreach (['color' => ['Gold', 'Red', 'Blue'], 'size' => ['Small', 'Big']] as $type => $names) {
            foreach ($names as $name) {
                ProductOption::create(['type' => $type, 'name' => $name]);
            }
        }
    }

    private function newProduct(): Testable
    {
        return Livewire::test(CreateProduct::class)->fillForm(['name' => 'Surah set', 'price' => 900]);
    }

    /** Where the pieces of this colour and size are typed. */
    private function pieces(Testable $page, string $color, string $size = ''): string
    {
        $card = $this->card($page, $color);

        return "data.cards.{$card}.sizes.".collect($page->get("data.cards.{$card}.sizes"))->search(fn (array $row): bool => $row['size'] === $size).'.pieces';
    }

    private function card(Testable $page, string $color): string
    {
        return collect($page->get('data.cards'))->search(fn (array $card): bool => $card['color'] === $color);
    }

    private function saved(): Product
    {
        foreach (['main', 'gold'] as $photo) {
            Storage::disk('public')->put("products/{$photo}.jpg", $photo);
        }
        $product = Product::create(['name' => 'Vase', 'price' => 500, 'image' => 'products/main.jpg']);
        $product->variants()->create(['color' => 'Gold', 'image' => 'products/gold.jpg', 'opening_stock' => 5, 'low_stock_at' => 1]);
        $product->variants()->create(['color' => 'Red', 'opening_stock' => 3, 'low_stock_at' => 4]);

        return $product;
    }

    public function test_a_simple_product_needs_only_a_name_a_price_and_a_number(): void
    {
        $this->newProduct()
            ->assertDontSee('Add design photos')
            ->fillForm(['pieces' => 7])->call('create')->assertHasNoFormErrors();

        $variant = ProductVariant::sole();
        $this->assertSame(['', '', '', 7, 2, null], [$variant->design, $variant->color, $variant->size, $variant->stock, $variant->low_stock_at, $variant->image]);
    }

    public function test_the_first_photo_is_the_main_one(): void
    {
        $this->newProduct()->fillForm(['photos' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')]])
            ->call('create')->assertHasNoFormErrors();
        $product = Product::sole();
        $this->assertCount(1, $product->gallery);

        Livewire::test(EditProduct::class, ['record' => $product->id])->assertDontSee('Add design photos')->call('save')->assertHasNoFormErrors();
        $this->assertSame([$product->image, $product->gallery], [$product->fresh()->image, $product->fresh()->gallery]);
        $this->assertSame(1, ProductVariant::count());
    }

    public function test_switching_the_choices_off_keeps_the_pieces(): void
    {
        $page = $this->newProduct()->set('data.pieces', 4)->set('data.has_choices', true)->set('data.colors', ['Gold', 'Red'])->set('data.sizes', ['Small']);
        $this->assertSame(4, (int) $page->get($this->pieces($page, 'Gold', 'Small')));

        $page->set('data.has_choices', false)->assertSet('data.cards', [])->assertSet('data.pieces', 4)->call('create')->assertHasNoFormErrors();
        $this->assertSame(['Standard', 4], [ProductVariant::sole()->label(), ProductVariant::sole()->stock]);
    }

    public function test_colours_are_chosen_together_each_with_its_number_and_photo(): void
    {
        $page = $this->newProduct()->set('data.has_choices', true)->set('data.colors', ['Gold', 'Red', 'Blue'])->set('data.sizes', ['Small']);

        foreach (['Gold' => 5, 'Red' => 4, 'Blue' => 3] as $color => $stock) {
            $page->set($this->pieces($page, $color, 'Small'), $stock);
        }
        $page->set("data.cards.{$this->card($page, 'Red')}.photo", [UploadedFile::fake()->image('red.jpg')])
            ->set('data.low_stock_at', 1)
            ->call('create')->assertHasNoFormErrors();

        $product = Product::sole();
        $red = $product->variants()->firstWhere('color', 'Red');
        $this->assertSame(['Gold' => 5, 'Red' => 4, 'Blue' => 3], $product->variants()->orderBy('id')->pluck('stock', 'color')->all());
        $this->assertSame([1, 1, 1], $product->variants()->pluck('low_stock_at')->all());
        Storage::disk('public')->assertExists($red->image);
        $this->assertSame($red->image, $product->image); // no main photo was given
        $this->assertNull($product->variants()->firstWhere('color', 'Gold')->image);

        $this->getJson('/api/catalog')
            ->assertJsonPath('products.0.images', ["/storage/{$red->image}"])
            ->assertJsonPath('products.0.variants.0.image', null)
            ->assertJsonPath('products.0.variants.1.image', "/storage/{$red->image}");
    }

    public function test_a_size_left_empty_is_not_made(): void
    {
        $page = $this->newProduct()->set('data.has_choices', true)->set('data.colors', ['Gold', 'Red'])->set('data.sizes', ['Small', 'Big']);
        $page->set($this->pieces($page, 'Gold', 'Small'), 2)->set($this->pieces($page, 'Gold', 'Big'), 0)
            ->call('create')->assertHasFormErrors(['cards']) // nothing written for red
            ->set($this->pieces($page, 'Red', 'Small'), 3)
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame(['Gold / Small' => 2, 'Gold / Big' => 0, 'Red / Small' => 3], ProductVariant::orderBy('id')->get()->mapWithKeys(fn ($v): array => [$v->label() => $v->stock])->all());

        // Big red ones come in later
        $page = Livewire::test(EditProduct::class, ['record' => Product::sole()->id]);
        $page->set($this->pieces($page, 'Red', 'Big'), 6)->call('save')->assertHasNoFormErrors();
        $this->assertSame([2, 0, 3, 6], ProductVariant::orderBy('id')->pluck('stock')->all());
    }

    public function test_a_new_card_can_be_removed(): void
    {
        $page = $this->newProduct()->set('data.has_choices', true)->set('data.colors', ['Gold', 'Red']);
        $page->callAction(TestAction::make('delete')->schemaComponent('cards')->arguments(['item' => $this->card($page, 'Red')]))
            ->assertSet('data.colors', ['Gold'])->call('create')->assertHasNoFormErrors();

        $this->assertSame('Gold', ProductVariant::sole()->label());
    }

    public function test_photos_stay_when_another_colour_is_added(): void
    {
        $page = Livewire::test(EditProduct::class, ['record' => $this->saved()->id])
            ->assertSet('data.colors', ['Gold', 'Red'])
            ->set('data.colors', ['Gold', 'Red', 'Blue']);
        $page->set($this->pieces($page, 'Blue'), 9)->call('save')->assertHasNoFormErrors();

        $variants = ProductVariant::orderBy('id')->get();
        $this->assertSame(['Gold', 'Red', 'Blue'], $variants->pluck('color')->all());
        $this->assertSame(['products/gold.jpg', null, null], $variants->pluck('image')->all());
        $this->assertSame([5, 3, 9], $variants->pluck('stock')->all());
        $this->assertSame([1, 4, 2], $variants->pluck('low_stock_at')->all()); // were not the same, so left alone
        $this->assertSame('products/main.jpg', Product::sole()->image);
    }

    public function test_a_saved_colour_stays_and_staff_are_told(): void
    {
        Livewire::test(EditProduct::class, ['record' => $this->saved()->id])
            ->set('data.colors', ['Gold'])
            ->assertSet('data.colors', ['Gold', 'Red'])
            ->assertNotified('Red stays')
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(2, ProductVariant::count());
    }

    public function test_a_wrong_colour_of_a_saved_line_is_put_right_with_its_photo(): void
    {
        $product = $this->saved();
        $gold = $product->variants()->firstWhere('color', 'Gold');
        $rename = function (string $from, string $to) use ($product): Testable {
            $page = Livewire::test(EditProduct::class, ['record' => $product->id]);

            return $page->callAction(TestAction::make('rename')->schemaComponent('cards')->arguments(['item' => $this->card($page, $from)]), data: ['color' => $to])
                ->assertHasNoActionErrors();
        };

        $rename('Gold', 'Blue')->assertSet('data.colors', ['Blue', 'Red'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Blue', '', 'products/gold.jpg', 5], array_values($gold->fresh()->only(['color', 'size', 'image', 'stock'])));

        $page = $rename('Blue', 'Red')->call('save')->assertHasFormErrors(['cards']);

        // The two swapped: fine
        $second = collect($page->get('data.cards'))->keys()->last();
        $page->callAction(TestAction::make('rename')->schemaComponent('cards')->arguments(['item' => $second]), data: ['color' => 'Blue'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Red' => 5, 'Blue' => 3], ProductVariant::orderBy('id')->pluck('stock', 'color')->all());
    }

    public function test_a_wrong_size_is_put_right_and_keeps_its_price(): void
    {
        $product = Product::create(['name' => 'Vase', 'price' => 500]);
        $product->variants()->create(['size' => 'Small', 'opening_stock' => 1]);
        $big = $product->variants()->create(['size' => 'Big', 'price' => 800, 'opening_stock' => 1]);
        ProductOption::create(['type' => 'size', 'name' => 'Huge']);
        $page = Livewire::test(EditProduct::class, ['record' => $product->id]);
        $card = $this->card($page, '');
        [$small, $row] = array_keys($page->get("data.cards.{$card}.sizes"));

        $page->callAction(TestAction::make('rename')->schemaComponent('cards')->arguments(['item' => $card]), data: ['sizes' => [$small => 'Small', $row => 'Huge']])
            ->assertHasNoActionErrors()->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Huge', 800], array_values($big->fresh()->only(['size', 'price'])));
    }

    public function test_the_website_shows_the_main_photo_and_those_of_the_colours(): void
    {
        $product = $this->saved();
        $product->update(['gallery' => ['products/side.jpg']]);
        $product->variants()->create(['color' => 'Gold', 'size' => 'Big', 'image' => 'products/gold.jpg']);

        $this->assertSame(['/storage/products/main.jpg', '/storage/products/gold.jpg'], $product->fresh()->photoUrls());

        // Without photos of their own, the extra ones are still there
        $product->variants()->update(['image' => null]);
        $this->assertSame(['/storage/products/main.jpg', '/storage/products/side.jpg'], $product->fresh()->photoUrls());
    }

    public function test_with_choices_there_is_only_a_main_photo(): void
    {
        Storage::fake('public');
        $this->newProduct()->fillForm(['photos' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')]])
            ->set('data.has_choices', true)
            ->assertFormFieldHidden('photos')->assertFormFieldVisible('main_photo')
            ->set('data.colors', ['Gold'])
            ->call('create')->assertHasNoFormErrors();

        $product = Product::sole();
        Storage::disk('public')->assertExists($product->image);
        $this->assertEmpty($product->gallery);

        // Extra photos from before are not lost by saving
        $product->update(['gallery' => ['products/side.jpg']]);
        Livewire::test(EditProduct::class, ['record' => $product->id])->assertFormFieldVisible('main_photo')->call('save')->assertHasNoFormErrors();
        $this->assertSame([$product->image, ['products/side.jpg']], array_values($product->fresh()->only(['image', 'gallery'])));
    }

    public function test_the_same_picture_as_main_photo_and_colour_is_shown_once(): void
    {
        Storage::fake('public');
        $product = $this->saved();
        foreach (['main' => 'a', 'gold' => 'a', 'red' => 'b'] as $file => $content) {
            Storage::disk('public')->put("products/{$file}.jpg", $content);
        }
        $product->variants()->where('color', 'Red')->update(['image' => 'products/red.jpg']);
        Livewire::test(EditProduct::class, ['record' => $product->id])->call('save')->assertHasNoFormErrors();

        $this->assertSame(['/storage/products/gold.jpg', '/storage/products/red.jpg'], $product->fresh()->photoUrls());
    }

    public function test_switching_back_keeps_the_photos(): void
    {
        Storage::fake('public');
        $this->newProduct()->fillForm(['photos' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')]])
            ->set('data.has_choices', true)->set('data.has_choices', false)
            ->call('create')->assertHasNoFormErrors();
        $this->assertCount(1, Product::sole()->gallery);
        $this->assertNotNull(Product::sole()->image);
    }

    public function test_saved_photos_load_from_the_address_the_admin_was_opened_at(): void
    {
        // A full address would be another website for the browser when APP_URL is localhost and the page is 127.0.0.1
        $this->assertSame('/storage/products/a.webp', config('filesystems.disks.public.url').'/products/a.webp');
    }

    public function test_discount_and_for_sale_are_not_hidden(): void
    {
        Livewire::test(CreateProduct::class)->assertSeeInOrder(['Discount and website', 'For sale', 'Show on home page', 'More options', 'Full description']);
    }
}
