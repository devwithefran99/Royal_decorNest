<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Support\ReviewPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Reviews on a product's page. Everyone can write one; staff approve it first. */
class ReviewController extends Controller
{
    private const PER_PAGE = 6;

    private const THANKS = 'Thank you! Your review has been submitted.';

    public function index(string $slug): JsonResponse
    {
        $approved = $this->product($slug)->reviews()->approved();
        $counts = (clone $approved)->selectRaw('rating, count(*) as total')->groupBy('rating')->toBase()->pluck('total', 'rating');
        $count = (int) $counts->sum();
        $page = $approved->latest('id')->simplePaginate(self::PER_PAGE);

        return response()->json([
            'summary' => [
                'count' => $count,
                'average' => $count ? round($counts->map(fn ($total, $rating): int => $total * $rating)->sum() / $count, 1) : null,
                'stars' => collect([5, 4, 3, 2, 1])->map(fn (int $star): array => ['star' => $star, 'count' => (int) ($counts[$star] ?? 0)]),
            ],
            'reviews' => $page->getCollection()->map(fn (Review $review): array => $review->toPublicArray()),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $product = $this->product($slug);

        // Hidden "website" field: people never fill it, spam bots do. Pretend it worked.
        if (filled($request->input('website'))) {
            return response()->json(['message' => self::THANKS], 201);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:'.Review::MAX_PHOTOS],
            // The website makes photos smaller before sending; a huge one would use up the server's memory
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=3000,max_height=3000'],
        ], [
            'name.*' => 'Enter your name.',
            'rating.*' => 'Choose how many stars.',
            'comment.required' => 'Write a few words about the product.',
            'comment.min' => 'Write a little more about the product.',
            'comment.max' => 'Keep the review under 1000 characters.',
            'photos.max' => 'Add '.Review::MAX_PHOTOS.' photos at most.',
            'photos.*' => 'This photo cannot be used. Try another one.',
        ]);

        $photos = [];

        try {
            foreach ($request->file('photos', []) as $file) {
                $photos[] = ReviewPhoto::store($file) ?? $this->fail('photos', 'One of the photos cannot be used. Try another one.');
            }

            // Its status is the default: pending
            $product->reviews()->create([
                'name' => $data['name'],
                'rating' => $data['rating'],
                'comment' => $data['comment'],
                'photos' => $photos,
            ]);
        } catch (ValidationException $e) {
            Storage::disk('public')->delete($photos);
            throw $e;
        }

        return response()->json(['message' => self::THANKS], 201);
    }

    /** The same products as the website's own list (CatalogController). */
    private function product(string $slug): Product
    {
        return Product::where('is_active', true)->has('variants')->where('slug', $slug)->firstOrFail();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
