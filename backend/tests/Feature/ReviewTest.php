<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Admin;
use App\Models\Product;
use App\Models\Review;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->product = Product::create(['name' => 'Gold Vase', 'price' => 1000]);
        $this->product->variants()->create(['opening_stock' => 5]);
    }

    private function send(array $data = [], string $slug = 'gold-vase'): TestResponse
    {
        return $this->withoutMiddleware(ThrottleRequests::class)->post("/api/products/{$slug}/reviews", [
            'name' => 'Rahim', 'rating' => 5, 'comment' => 'Very nice vase', ...$data,
        ], ['Accept' => 'application/json']);
    }

    private function review(array $data = []): Review
    {
        return $this->product->reviews()->create(['status' => 'approved', 'name' => 'Karim', 'rating' => 4, 'comment' => 'Good one', ...$data]);
    }

    private function asStaff(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_a_review_waits_for_staff_and_shows_after_approval(): void
    {
        $this->send(['status' => 'approved'])->assertCreated()->assertJsonPath('message', 'Thank you! Your review has been submitted.');

        $review = Review::sole();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->getJson('/api/products/gold-vase/reviews')->assertOk()->assertJsonPath('summary.count', 0)->assertJsonCount(0, 'reviews');
        $this->getJson('/api/catalog')->assertJsonPath('products.0.reviews_count', 0)->assertJsonPath('products.0.rating', null);

        $this->asStaff();
        Livewire::test(ManageReviews::class)
            ->assertCanSeeTableRecords([$review])
            ->callAction(TestAction::make('approve')->table($review))
            ->assertNotified('It is on the website now.');

        // The exact answer: a new field must be added here on purpose
        $this->getJson('/api/products/gold-vase/reviews')->assertExactJson([
            'summary' => ['count' => 1, 'average' => 5, 'stars' => [
                ['star' => 5, 'count' => 1], ['star' => 4, 'count' => 0], ['star' => 3, 'count' => 0], ['star' => 2, 'count' => 0], ['star' => 1, 'count' => 0],
            ]],
            'reviews' => [[
                'id' => $review->id, 'name' => 'Rahim', 'rating' => 5, 'comment' => 'Very nice vase',
                'photos' => [], 'date' => $review->created_at->toIso8601String(),
            ]],
            'has_more' => false,
        ]);
        $this->getJson('/api/catalog')->assertJsonPath('products.0.reviews_count', 1)->assertJsonPath('products.0.rating', 5);
    }

    public function test_staff_take_a_review_off_and_delete_it(): void
    {
        $review = $this->review();
        $this->asStaff();

        Livewire::test(ManageReviews::class)
            ->assertActionHidden(TestAction::make('approve')->table($review))
            ->callAction(TestAction::make('reject')->table($review));
        $this->assertSame(ReviewStatus::Rejected, $review->fresh()->status);
        $this->getJson('/api/products/gold-vase/reviews')->assertJsonCount(0, 'reviews');

        Livewire::test(ManageReviews::class)->callAction([TestAction::make('view')->table($review), TestAction::make('delete')]);
        $this->assertModelMissing($review);
    }

    public function test_a_review_shows_only_on_its_own_product(): void
    {
        Product::create(['name' => 'Lamp', 'price' => 500])->variants()->create(['opening_stock' => 1]);
        $this->send(slug: 'lamp')->assertCreated();
        Review::sole()->update(['status' => 'approved']);

        $this->getJson('/api/products/lamp/reviews')->assertJsonCount(1, 'reviews');
        $this->getJson('/api/products/gold-vase/reviews')->assertJsonCount(0, 'reviews');
        $this->getJson('/api/catalog')->assertJsonPath('review_shots', []);
    }

    public function test_a_bot_that_fills_the_hidden_field_saves_nothing(): void
    {
        $this->send(['website' => 'http://spam.test'])->assertCreated();
        $this->assertSame(0, Review::count());
    }

    public function test_photos_are_saved_smaller_and_removed_with_the_review(): void
    {
        $this->send(['photos' => [UploadedFile::fake()->image('a.jpg', 2400, 1200), UploadedFile::fake()->image('b.png', 300, 300)]])->assertCreated();

        $review = Review::sole();
        $this->assertCount(2, $review->photos);
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($review->photos[0]));
        $this->assertSame([1200, 600, IMAGETYPE_WEBP], [$width, $height, $type]);

        [$first, $second] = $review->photos;
        $review->update(['photos' => [$second]]);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
        $review->delete();
        Storage::disk('public')->assertMissing($second);
    }

    public function test_bad_input_is_refused_and_leaves_nothing_behind(): void
    {
        $photo = fn () => UploadedFile::fake()->image('a.jpg', 50, 50);

        $this->send(['photos' => [$photo(), $photo(), $photo(), $photo()]])->assertJsonValidationErrors('photos');
        $this->send(['photos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]])->assertJsonValidationErrors('photos.0');
        $this->send(['rating' => 6])->assertJsonValidationErrors('rating');
        $this->send(['rating' => ''])->assertJsonValidationErrors('rating');
        $this->send(['name' => ''])->assertJsonValidationErrors('name');
        $this->send(['comment' => 'ok'])->assertJsonValidationErrors('comment');
        $this->send(slug: 'nothing')->assertNotFound();

        $this->assertSame(0, Review::count());
        $this->assertSame([], Storage::disk('public')->allFiles('reviews'));
    }

    public function test_average_and_pages(): void
    {
        foreach ([5, 5, 4, 3, 5, 5, 5] as $rating) {
            $this->review(['rating' => $rating]);
        }
        $this->review(['rating' => 1, 'status' => 'pending']);

        $this->getJson('/api/products/gold-vase/reviews')
            ->assertJsonPath('summary.count', 7)->assertJsonPath('summary.average', 4.6)
            ->assertJsonCount(6, 'reviews')->assertJsonPath('has_more', true);
        $this->getJson('/api/products/gold-vase/reviews?page=2')->assertJsonCount(1, 'reviews')->assertJsonPath('has_more', false);
    }

    public function test_sending_is_slowed_down_and_the_page_is_for_staff(): void
    {
        // Looking at products does not use up the tries
        foreach (range(1, 6) as $view) {
            $this->getJson('/api/products/gold-vase/reviews')->assertOk();
            $this->getJson('/api/seo?path=/shop')->assertOk();
        }
        foreach (range(1, 5) as $try) {
            $this->postJson('/api/products/gold-vase/reviews')->assertUnprocessable();
        }
        $this->postJson('/api/products/gold-vase/reviews')->assertTooManyRequests();

        $this->get('/admin/reviews')->assertRedirect('/admin/login');
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/reviews')->assertOk();
    }
}
