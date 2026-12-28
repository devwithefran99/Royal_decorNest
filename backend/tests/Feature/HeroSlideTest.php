<?php

namespace Tests\Feature;

use App\Filament\Resources\HeroSlides\Pages\ManageHeroSlides;
use App\Models\Admin;
use App\Models\Category;
use App\Models\HeroSlide;
use App\Models\Product;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HeroSlideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    private function form(array $data = []): array
    {
        return [
            'image' => UploadedFile::fake()->image('vase.png', 600, 600),
            'name' => 'Gold Vase', 'tag' => 'Vases', 'eyebrow' => null, 'headline' => "Gold\n\n for you ", 'text' => null,
            'link_type' => 'shop', 'is_active' => true, ...$data,
        ];
    }

    public function test_the_old_slides_are_kept(): void
    {
        $this->getJson('/api/catalog')->assertOk()
            ->assertJsonCount(3, 'hero')
            ->assertJsonPath('hero.0', [
                'image' => '/storage/hero/crystal-gold-candleholder-trio.webp',
                'name' => 'Crystal Gold Candleholder Trio',
                'tag' => 'Candleholders',
                'eyebrow' => 'New arrival · Candleholders',
                'text' => 'A trio of crystal and gold candleholders that turns any table into a warm, glowing centrepiece.',
                'headline' => ['Crystal &', 'gold glow', 'for your', 'table'],
                'link' => '/shop',
                'button' => 'Explore the collection',
            ]);

        foreach (HeroSlide::pluck('image') as $photo) {
            $this->assertFileExists(database_path('hero-slides/'.basename($photo)));
        }
    }

    public function test_staff_add_a_slide_and_the_website_gets_it_last(): void
    {
        Livewire::test(ManageHeroSlides::class)
            ->callAction('create', data: $this->form(['link_type' => 'category', 'link_slug' => 'kitchen']))
            ->assertHasNoActionErrors();

        $slide = HeroSlide::where('name', 'Gold Vase')->sole();
        Storage::disk('public')->assertExists($slide->image);
        $this->getJson('/api/catalog')
            ->assertJsonPath('hero.3.image', "/storage/{$slide->image}")
            ->assertJsonPath('hero.3.headline', ['Gold', 'for you'])
            ->assertJsonPath('hero.3.link', '/category/kitchen')
            ->assertJsonPath('hero.3.button', 'Shop Kitchen Delights');
    }

    public function test_a_headline_that_does_not_fit_is_refused(): void
    {
        foreach (["a\nb\nc\nd\ne", 'This line is much too long'] as $headline) {
            Livewire::test(ManageHeroSlides::class)
                ->callAction('create', data: $this->form(['headline' => $headline]))
                ->assertHasActionErrors(['headline']);
        }
        Livewire::test(ManageHeroSlides::class)
            ->callAction('create', data: $this->form(['link_type' => 'product']))
            ->assertHasActionErrors(['link_slug' => 'required']);

        $this->assertSame(3, HeroSlide::count());
    }

    public function test_hidden_slides_and_the_order_reach_the_website(): void
    {
        $ids = HeroSlide::orderBy('sort')->pluck('id');
        Livewire::test(ManageHeroSlides::class)->call('reorderTable', $ids->reverse()->values()->all());
        HeroSlide::find($ids[1])->update(['is_active' => false]);

        $this->getJson('/api/catalog')->assertJsonPath('hero.*.name', ['Ornate Golden Lantern Trio', 'Crystal Gold Candleholder Trio']);
    }

    public function test_the_button_opens_the_shop_when_its_page_is_gone(): void
    {
        $product = Product::create(['name' => 'Gold Vase', 'price' => 1000]);
        $product->variants()->create(['opening_stock' => 1]);
        [$first, $second] = HeroSlide::orderBy('sort')->get();
        $first->update(['link_type' => 'product', 'link_slug' => 'gold-vase']);
        $second->update(['link_type' => 'category', 'link_slug' => 'gifts']);

        $this->getJson('/api/catalog')->assertJsonPath('hero.*.link', ['/products/gold-vase', '/category/gifts', '/shop']);

        $product->fresh()->update(['is_active' => false]);
        Category::where('slug', 'gifts')->sole()->update(['is_active' => false]);

        $this->getJson('/api/catalog')->assertJsonPath('hero.*.link', ['/shop', '/shop', '/shop']);
    }

    public function test_photos_no_longer_used_are_removed(): void
    {
        $disk = Storage::disk('public');
        foreach (['a', 'b', 'c'] as $name) {
            $disk->put("hero/{$name}.webp", 'x');
        }
        $slide = HeroSlide::first();
        $slide->update(['image' => 'hero/a.webp']);
        $slide->update(['name' => 'Same photo']);
        $disk->assertExists('hero/a.webp');

        $slide->update(['image' => 'hero/b.webp']);
        $disk->assertMissing('hero/a.webp');

        Livewire::test(ManageHeroSlides::class)
            ->callAction([TestAction::make('edit')->table($slide), TestAction::make('delete')]);
        $this->assertModelMissing($slide);
        $disk->assertMissing('hero/b.webp');
        $disk->assertExists('hero/c.webp');
    }
}
