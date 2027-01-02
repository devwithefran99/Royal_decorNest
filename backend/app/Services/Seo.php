<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * What Google and Facebook see for each address of the website. The website asks
 * for the same titles (GET /api/seo) when a customer moves between pages.
 */
class Seo
{
    /** @return array<string, mixed> status, title, description, canonical, index, image, type, heading, text, sections, photos, price, links, schema */
    public function page(string $path, ?string $sub = null, ?string $search = null): array
    {
        $path = '/'.trim($path, '/');
        $parts = explode('/', trim($path, '/'));

        if ($path === '/shop' && filled($search)) {
            return $this->hidden('Search results');
        }

        if ($page = config('seo.pages')[$path] ?? null) {
            return $this->fixed($path, $page);
        }

        if ($title = config('seo.private_pages')[$path] ?? null) {
            return $this->hidden($title);
        }

        if (count($parts) === 2) {
            $found = match ($parts[0]) {
                'products' => $this->product($parts[1]),
                'category' => $this->category($parts[1], $sub),
                'order' => $this->hidden('Order placed'),
                default => null,
            };
        }

        return $found ?? $this->hidden('Page not found', 404);
    }

    /** Every address Google should know. @return array<int, array{url: string, changed: ?string, photos: array<string>}> */
    public function sitemap(): array
    {
        $entry = fn (string $path, ?string $changed = null, array $photos = []): array => [
            'url' => $this->url($path), 'changed' => $changed, 'photos' => array_map($this->url(...), $photos),
        ];
        $products = $this->products()->get();
        $urls = array_map($entry, array_keys(config('seo.pages')));

        foreach ($this->categories() as $category) {
            $inside = $products->where('category', $category->slug);

            if ($inside->isEmpty()) {
                continue;
            }

            $urls[] = $entry("/category/{$category->slug}");

            foreach ($category->subcategories->whereIn('slug', $inside->pluck('subcategory')) as $type) {
                $urls[] = $entry("/category/{$category->slug}?sub={$type->slug}");
            }
        }

        foreach ($products as $product) {
            $urls[] = $entry("/products/{$product->slug}", $product->updated_at?->toAtomString(), $product->photoUrls());
        }

        return $urls;
    }

    public function url(string $path): string
    {
        return rtrim(config('app.frontend_url'), '/').$path;
    }

    /** @param  array<string, mixed>  $page */
    private function fixed(string $path, array $page): array
    {
        $schema = [];
        $links = [];

        if ($path === '/') {
            $schema = [$this->shop(), ['@type' => 'WebSite', 'name' => config('seo.brand'), 'url' => $this->url('/')]];
        } elseif (in_array($path, ['/about', '/contact'], true)) {
            $schema = [$this->shop()];
        } elseif ($page['is_faq'] ?? false) {
            $schema = [['@type' => 'FAQPage', 'mainEntity' => collect($page['sections'])->map(fn (string $answer, string $question): array => [
                '@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ])->values()->all()]];
        }

        if (in_array($path, ['/', '/shop'], true)) {
            $links = $this->productLinks($this->products()->get());
        }

        return $this->result([
            'title' => $page['title'],
            'description' => $page['description'],
            'canonical' => $this->url($path),
            'heading' => $page['heading'],
            'text' => $page['description'],
            'sections' => $page['sections'] ?? [],
            'links' => $links,
            'schema' => $schema,
        ]);
    }

    private function category(string $slug, ?string $sub): ?array
    {
        $category = $this->categories()->firstWhere('slug', $slug);

        if (! $category) {
            return null;
        }

        $type = $category->subcategories->firstWhere('slug', $sub);
        $products = $this->products()
            ->where('category', $slug)
            ->when($type, fn (Builder $query) => $query->where('subcategory', $type->slug))
            ->get();
        $name = $type->name ?? $category->name;
        $path = "/category/{$slug}";
        $trail = [$category->name => $path];

        if ($type) {
            $path .= "?sub={$type->slug}";
            $trail[$type->name] = $path;
        }

        $from = $products->isEmpty() ? '' : ' from '.$this->taka($products->min(fn (Product $product): int => $product->lowestPrice()));
        $tagline = $type || blank($category->tagline) ? '' : rtrim($category->tagline, '.').'. ';

        return $this->result([
            'title' => $type
                ? "{$name} – {$category->name} in Bangladesh | ".config('seo.brand')
                : "{$name} Price in Bangladesh | ".config('seo.brand'),
            'description' => "Buy {$name} online in Bangladesh{$from}. {$tagline}Cash on Delivery in all 64 districts from ".config('seo.brand').'.',
            'canonical' => $this->url($path),
            'index' => $products->isNotEmpty(), // an empty page would only look bad on Google
            'heading' => $name,
            'text' => $category->tagline,
            'links' => $this->productLinks($products),
            'schema' => [$this->breadcrumbs($trail)],
        ]);
    }

    private function product(string $slug): ?array
    {
        $product = $this->products()->firstWhere('slug', $slug);

        if (! $product) {
            return null;
        }

        $name = Str::squish($product->name);
        $short = Str::squish((string) $product->short_description);
        $long = Str::squish((string) $product->description);
        $about = $short ?: $long;
        $price = $product->lowestPrice();
        $highest = $product->highestPrice();
        $facts = ($highest > $price ? 'Price from ' : 'Price ')."{$this->taka($price)}. Cash on Delivery across Bangladesh.";
        $category = $this->categories()->firstWhere('slug', $product->category);
        $path = "/products/{$product->slug}";
        $photos = array_map($this->url(...), $product->photoUrls());
        $inStock = $product->variants->contains(fn (ProductVariant $variant): bool => $variant->availableOnline() > 0);

        return $this->result([
            'title' => "{$name} Price in Bangladesh | ".config('seo.brand'),
            'description' => $about === ''
                ? "Buy {$name} online in Bangladesh from ".config('seo.brand').". {$facts}"
                : rtrim(Str::limit($about, 100, '…', preserveWords: true), '. ').". {$facts}",
            'canonical' => $this->url($path),
            'image' => $photos[0] ?? null,
            'type' => 'product',
            'heading' => $name,
            'text' => implode("\n\n", array_filter([$product->short_description, $product->description], filled(...))),
            'photos' => $photos,
            'price' => $price,
            'in_stock' => $inStock,
            'schema' => [
                array_filter([
                    '@type' => 'Product',
                    'name' => $name,
                    'description' => $long ?: $short ?: null,
                    'image' => $photos,
                    'category' => $category?->name,
                    'offers' => array_filter([
                        '@type' => $highest > $price ? 'AggregateOffer' : 'Offer',
                        'url' => $this->url($path),
                        ...($highest > $price
                            ? ['lowPrice' => $price, 'highPrice' => $highest, 'offerCount' => $product->variants->count()]
                            : ['price' => $price]),
                        'priceCurrency' => 'BDT',
                        'priceValidUntil' => $product->hasActiveDiscount() ? $product->discount_ends_on?->toDateString() : null,
                        'availability' => 'https://schema.org/'.($inStock ? 'InStock' : 'OutOfStock'),
                        'itemCondition' => 'https://schema.org/NewCondition',
                        'seller' => ['@type' => 'Organization', 'name' => config('seo.brand')],
                    ]),
                ]),
                $this->breadcrumbs([
                    ...($category ? [$category->name => "/category/{$category->slug}"] : ['Shop' => '/shop']),
                    $name => $path,
                ]),
            ],
        ]);
    }

    /** Pages that Google should not show. */
    private function hidden(string $title, int $status = 200): array
    {
        return $this->result([
            'status' => $status,
            'title' => "{$title} | ".config('seo.brand'),
            'description' => config('seo.pages')['/']['description'],
            'index' => false,
            'heading' => $title,
        ]);
    }

    /** @param  array<string, mixed>  $page */
    private function result(array $page): array
    {
        $page += [
            'status' => 200, 'canonical' => null, 'index' => true, 'image' => null, 'type' => 'website',
            'text' => null, 'sections' => [], 'photos' => [], 'price' => null, 'in_stock' => null, 'links' => [], 'schema' => [],
        ];
        $page['image'] ??= $this->url(config('seo.share_image'));
        // A copy of the site for testing must never compete with the real one
        $page['index'] = $page['index'] && app()->isProduction();
        $page['canonical'] = $page['index'] || ! app()->isProduction() ? $page['canonical'] : null;

        return $page;
    }

    /** The same products as the website's own list (CatalogController). */
    private function products(): Builder
    {
        return Product::where('is_active', true)->has('variants')->with('variants')->latest('id');
    }

    /** @return Collection<int, Category> */
    public function categories(): Collection
    {
        return once(fn (): Collection => Category::where('is_active', true)->with('subcategories')->orderBy('sort')->orderBy('id')->get());
    }

    /** @param  Collection<int, Product>  $products @return array<string, string> address => words */
    private function productLinks(Collection $products): array
    {
        return $products->mapWithKeys(fn (Product $product): array => [
            "/products/{$product->slug}" => Str::squish($product->name).' – '.$this->taka($product->lowestPrice()),
        ])->all();
    }

    /** @param  array<string, string>  $trail name => address */
    private function breadcrumbs(array $trail): array
    {
        $items = [];

        foreach (['Home' => '/', ...$trail] as $name => $path) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => (string) $name, 'item' => $this->url($path)];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    private function shop(): array
    {
        $shop = config('seo.shop');

        return [
            '@type' => 'HomeGoodsStore',
            '@id' => $this->url('/#shop'),
            'name' => config('seo.brand'),
            'url' => $this->url('/'),
            'logo' => $this->url('/logo.png'),
            'image' => $this->url(config('seo.share_image')),
            'telephone' => $shop['phone'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $shop['street'],
                'addressLocality' => $shop['city'],
                'postalCode' => $shop['postcode'],
                'addressCountry' => 'BD',
            ],
            'areaServed' => 'BD',
            'sameAs' => $shop['links'],
        ];
    }

    private function taka(int $amount): string
    {
        return '৳'.number_format($amount);
    }
}
