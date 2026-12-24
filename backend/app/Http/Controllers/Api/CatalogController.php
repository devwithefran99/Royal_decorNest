<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;

/** Everything the website sells. Fields are picked one by one, so nothing private slips out. */
class CatalogController extends Controller
{
    private const NEW_FOR_DAYS = 30;

    public function index(): JsonResponse
    {
        $products = Product::where('is_active', true)
            ->has('variants')
            ->with(['variants' => fn ($query) => $query->orderBy('id')])
            ->latest('id')
            ->get();

        return response()->json(['products' => $products->map($this->product(...))]);
    }

    /** @return array<string, mixed> */
    private function product(Product $product): array
    {
        return [
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category,
            'subcategory' => $product->subcategory,
            'description' => $product->description,
            'images' => $product->photoUrls(),
            'price' => $product->price,
            'selling_price' => $product->sellingPrice(),
            'is_featured' => $product->is_featured,
            'is_new' => $product->created_at?->gt(now()->subDays(self::NEW_FOR_DAYS)) ?? false,
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'color' => $variant->color,
                'size' => $variant->size,
                'available' => $variant->availableOnline(),
            ]),
        ];
    }
}
