<?php

namespace Tests\Feature;

use App\Filament\Resources\ReviewShots\Pages\ManageReviewShots;
use App\Models\Admin;
use App\Models\ReviewShot;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewShotTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_drag_the_images_into_order(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
        [$a, $b, $c] = array_map(fn (string $name) => ReviewShot::create(['image' => "review-shots/{$name}.webp", 'source' => 'facebook']), ['a', 'b', 'c']);
        $shown = fn (): array => array_map(fn (string $url): string => basename($url, '.webp'), $this->getJson('/api/catalog')->json('review_shots.*.image'));
        $this->assertSame(['c', 'b', 'a'], $shown());

        Livewire::test(ManageReviewShots::class)->call('reorderTable', [$b->id, $a->id, $c->id]);
        $this->assertSame(['b', 'a', 'c'], $shown());

        // A new one still comes first
        ReviewShot::create(['image' => 'review-shots/d.webp', 'source' => 'tiktok']);
        $this->assertSame(['d', 'b', 'a', 'c'], $shown());
    }

    public function test_staff_upload_change_and_delete_images(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->getJson('/api/catalog')->assertJsonPath('review_shots', []);
        $photo = fn (string $name) => UploadedFile::fake()->image($name, 400, 800);

        Livewire::test(ManageReviewShots::class)->callAction('upload', data: ['images' => []])->assertHasActionErrors(['images', 'source']);
        Livewire::test(ManageReviewShots::class)
            ->callAction('upload', data: ['source' => 'tiktok', 'images' => [$photo('a.png'), $photo('b.png')]])
            ->assertHasNoActionErrors()->assertNotified('2 screenshots added');

        [$new, $old] = ReviewShot::latest('id')->get();
        Storage::disk('public')->assertExists([$new->image, $old->image]);
        $this->getJson('/api/catalog')->assertJsonPath('review_shots', [
            ['image' => "/storage/{$new->image}", 'source' => 'tiktok'],
            ['image' => "/storage/{$old->image}", 'source' => 'tiktok'],
        ]);

        Livewire::test(ManageReviewShots::class)
            ->mountAction(TestAction::make('edit')->table($old))
            ->fillForm(['image' => []]) // the form still holds the old image
            ->fillForm(['image' => [$photo('c.png')]])
            ->callMountedAction()
            ->assertHasNoActionErrors();
        Storage::disk('public')->assertMissing($old->image);
        Storage::disk('public')->assertExists($old->fresh()->image);

        Livewire::test(ManageReviewShots::class)->callAction([TestAction::make('edit')->table($new), TestAction::make('delete')]);
        $this->assertModelMissing($new);
        Storage::disk('public')->assertMissing($new->image);
        $this->getJson('/api/catalog')->assertJsonCount(1, 'review_shots');
    }
}
