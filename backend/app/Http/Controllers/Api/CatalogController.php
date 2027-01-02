<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\HeroSlide;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReviewShot;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/** Everything the website sells. Fields are picked one by one, so nothing private slips out. */
class CatalogController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::where('is_active', true)
            ->has('variants')
            ->with(['variants' => fn ($query) => $query->orderBy('id')])
            ->withCount(['reviews' => fn ($query) => $query->approved()])
            ->withAvg(['reviews' => fn ($query) => $query->approved()], 'rating')
            ->latest('id')
            ->get();

        $categories = Category::where('is_active', true)->with('subcategories')->orderBy('sort')->orderBy('id')->get();

        return response()->json([
            'categories' => $categories->map(fn (Category $category): array => [
                ...$category->only(['slug', 'name', 'tagline', 'icon']),
                'subcategories' => $category->subcategories->map->only(['slug', 'name']),
            ]),
            'products' => $products->map($this->product(...)),
            'hero' => HeroSlide::forWebsite(),
            'review_shots' => ReviewShot::forWebsite(),
            // Followers, products and rating, as staff typed them; {} when all are empty
            'numbers' => (object) array_filter(Setting::numbers(), filled(...)),
            // Only the ones staff uploaded; the website has its own for the rest
            'photos' => (object) array_map(fn (string $path): string => "/storage/{$path}", array_filter(Setting::photos(), filled(...))),
        ]);
    }

    /** @return array<string, mixed> */
    private function product(Product $product): array
    {
        $cheapest = $product->cheapestVariant();

        return [
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category,
            'subcategory' => $product->subcategory,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'images' => $product->photoUrls(),
            // Of the cheapest size; each variant has its own below
            'price' => $cheapest->fullPrice(),
            'selling_price' => $cheapest->sellingPrice(),
            'is_featured' => $product->home_section === Product::BEST_SELLER,
            'is_new' => $product->home_section === Product::NEW_ARRIVAL,
            'reviews_count' => $product->reviews_count,
            'rating' => $product->reviews_count ? round((float) $product->reviews_avg_rating, 1) : null,
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'design' => $variant->design,
                'color' => $variant->color,
                'size' => $variant->size,
                'image' => $variant->image ? "/storage/{$variant->image}" : null,
                'price' => $variant->fullPrice(),
                'selling_price' => $variant->sellingPrice(),
                'available' => $variant->availableOnline(),
            ]),
        ];
    }
}
