<?php

namespace Tests\Feature;

use App\Filament\Pages\Content\HomepageSections;
use App\Models\Admin;
use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SectionPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    private function upload(string $name): string
    {
        Livewire::test(HomepageSections::class)
            ->fillForm([$name => [UploadedFile::fake()->image('photo.jpg', 800, 1000)]])
            ->call('save')->assertHasNoFormErrors();

        return Setting::photos()[$name];
    }

    public function test_without_uploads_the_website_uses_its_own_photos(): void
    {
        $this->assertStringContainsString('"photos":{}', $this->getJson('/api/catalog')->assertOk()->getContent());
    }

    public function test_an_uploaded_photo_reaches_the_website_and_the_numbers_stay(): void
    {
        $kitchen = $this->upload('kitchen_1');
        $about = $this->upload('about_hero');

        Storage::disk('public')->assertExists([$kitchen, $about]);
        $this->getJson('/api/catalog')
            ->assertJsonPath('photos', ['kitchen_1' => "/storage/{$kitchen}", 'about_hero' => "/storage/{$about}"])
            ->assertJsonPath('numbers.followers', '230K+');
    }

    public function test_the_old_file_goes_when_a_photo_is_replaced_or_removed(): void
    {
        $first = $this->upload('kitchen_1');

        Livewire::test(HomepageSections::class)->call('save')->assertHasNoFormErrors();
        $this->assertSame($first, Setting::photos()['kitchen_1']);
        Storage::disk('public')->assertExists($first);

        $second = $this->upload('kitchen_1');
        Storage::disk('public')->assertMissing($first)->assertExists($second);

        Livewire::test(HomepageSections::class)->fillForm(['kitchen_1' => null])->call('save')->assertHasNoFormErrors();
        Storage::disk('public')->assertMissing($second);
        $this->assertNull(Setting::photos()['kitchen_1']);
    }

    public function test_a_page_left_open_does_not_bring_back_a_deleted_photo(): void
    {
        $this->upload('kitchen_1');
        $open = Livewire::test(HomepageSections::class);
        $new = $this->upload('kitchen_1');

        $open->call('save');

        $this->assertSame($new, Setting::photos()['kitchen_1']);
        Storage::disk('public')->assertExists($new);
    }

    public function test_a_file_of_another_part_of_the_shop_is_never_touched(): void
    {
        Storage::disk('public')->put('products/vase.webp', 'x');

        Setting::putPhoto('kitchen_1', 'products/vase.webp');
        Setting::putPhoto('kitchen_1', null);

        Storage::disk('public')->assertExists('products/vase.webp');
        $this->assertNull(Setting::photos()['kitchen_1']);
    }

    public function test_only_images_are_accepted(): void
    {
        Livewire::test(HomepageSections::class)
            ->fillForm(['about_story_1' => UploadedFile::fake()->create('list.pdf', 50, 'application/pdf')])
            ->call('save')->assertHasFormErrors(['about_story_1']);
    }
}
