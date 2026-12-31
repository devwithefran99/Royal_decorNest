<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** What Google and Facebook get from the live website. */
class WebsiteSeoTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'seo');
        file_put_contents($this->file, '<html><head><meta name="description" content="old" /><title>Old</title></head><body><div id="root"></div></body></html>');
        config(['seo.index_file' => $this->file, 'app.frontend_url' => 'https://shop.test', 'app.admin_path' => 'secret-door-9']);
        $this->app->detectEnvironment(fn (): string => 'production');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    private function vase(array $data = [], int $stock = 7): Product
    {
        $product = Product::create(['name' => 'Gold  Vase', 'price' => 1500, 'buy_price' => 613, 'category' => 'home-decor', 'subcategory' => 'vase', 'image' => 'products/a.webp', ...$data]);
        $product->variants()->create(['opening_stock' => $stock]);

        return $product->fresh();
    }

    private function schema(TestResponse $page): array
    {
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $page->getContent(), $found);

        return collect(json_decode($found[1], true)['@graph'])->keyBy('@type')->all();
    }

    public function test_a_product_page_has_its_own_title_price_and_picture(): void
    {
        $this->vase(['description' => 'A tall vase for the living room.', 'discount_type' => 'amount', 'discount_value' => 300]);
        $page = $this->get('/products/gold-vase')->assertOk()
            ->assertSee('<title>Gold Vase Price in Bangladesh | Royal DecorNest</title>', false)
            ->assertSee('content="A tall vase for the living room. Price ৳1,200. Cash on Delivery across Bangladesh."', false)
            ->assertSee('<link rel="canonical" href="https://shop.test/products/gold-vase">', false)
            ->assertSee('<meta property="og:image" content="https://shop.test/storage/products/a.webp">', false)
            ->assertSee('index, follow', false)
            ->assertSee('<h1>Gold Vase</h1>', false)
            ->assertDontSee('Old')->assertDontSee('613')
            ->assertCookieMissing(config('session.cookie'));

        $schema = $this->schema($page);
        $this->assertSame(1200, $schema['Product']['offers']['price']);
        $this->assertSame('BDT', $schema['Product']['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $schema['Product']['offers']['availability']);
        $this->assertArrayNotHasKey('aggregateRating', $schema['Product']);
        $this->assertSame(['Home', 'Home Decor', 'Gold Vase'], array_column($schema['BreadcrumbList']['itemListElement'], 'name'));
    }

    public function test_google_gets_the_short_text_in_the_result_and_both_on_the_page(): void
    {
        $this->vase(['short_description' => 'A tall golden vase.', 'description' => 'Brass, 40 cm high.']);
        $page = $this->get('/products/gold-vase')->assertOk()
            ->assertSee('content="A tall golden vase. Price ৳1,500. Cash on Delivery across Bangladesh."', false)
            ->assertSeeInOrder(['<p>A tall golden vase.', 'Brass, 40 cm high.</p>'], false);

        $this->assertSame('Brass, 40 cm high.', $this->schema($page)['Product']['description']);
    }

    public function test_a_sold_out_product_without_description_or_photo_still_works(): void
    {
        $this->vase(['image' => null, 'category' => null, 'subcategory' => null], stock: 0);
        $page = $this->get('/products/gold-vase')->assertOk()
            ->assertSee('Buy Gold Vase online in Bangladesh from Royal DecorNest. Price ৳1,500.', false)
            ->assertSee('content="https://shop.test/share.jpg"', false);

        $this->assertSame('https://schema.org/OutOfStock', $this->schema($page)['Product']['offers']['availability']);
    }

    public function test_words_typed_by_staff_cannot_become_code(): void
    {
        $this->vase(['name' => 'Vase "><script>alert(1)</script>', 'description' => '</script><script>alert(2)</script> $1 \\0']);
        $page = $this->get('/products/'.Product::sole()->slug)->assertOk()
            ->assertDontSee('<script>alert', false)->assertSee('$1 \\0', false);

        $this->assertStringContainsString('<script>alert(2)', $this->schema($page)['Product']['description']);
    }

    public function test_category_and_type_pages(): void
    {
        $this->vase();
        $this->get('/category/home-decor')->assertOk()
            ->assertSee('<title>Home Decor Price in Bangladesh | Royal DecorNest</title>', false)
            ->assertSee('from ৳1,500', false)
            ->assertSee('<a href="/products/gold-vase">', false);
        $this->get('/category/home-decor?sub=vase&sort=newest&max=2000')->assertOk()
            ->assertSee('<title>Vases – Home Decor in Bangladesh | Royal DecorNest</title>', false)
            ->assertSee('href="https://shop.test/category/home-decor?sub=vase"', false);
        // Filters and wrong types belong to the category's own address
        $this->get('/category/home-decor?sub=nothing&sale=1')->assertSee('rel="canonical" href="https://shop.test/category/home-decor"', false);
        $this->get('/category/home-decor?sub[]=vase&q[]=x')->assertOk();
        $this->get('/category/gifts')->assertOk()->assertSee('content="noindex"', false);
    }

    public function test_every_fixed_page_has_its_own_title_and_description(): void
    {
        foreach (config('seo.pages') as $path => $page) {
            $this->get($path)->assertOk()->assertSee('<title>'.e($page['title']).'</title>', false)
                ->assertSee('rel="canonical" href="https://shop.test'.$path.'"', false);
            $this->assertLessThanOrEqual(160, mb_strlen($page['description']), $path);
        }

        $pages = collect(config('seo.pages'));
        $this->assertCount($pages->count(), $pages->pluck('title')->unique());
        $this->assertCount($pages->count(), $pages->pluck('description')->unique());
        $this->assertSame('Dhaka', $this->schema($this->get('/'))['HomeGoodsStore']['address']['addressLocality']);
        $this->assertCount(4, $this->schema($this->get('/page/faq'))['FAQPage']['mainEntity']);
    }

    public function test_the_website_shows_the_same_words(): void
    {
        $pages = file_get_contents(base_path('../frontend/src/pages/ContentPage.jsx'));
        foreach (collect(config('seo.pages'))->pluck('sections')->filter() as $sections) {
            foreach ($sections as $title => $text) {
                $this->assertStringContainsString("['{$title}', '{$text}']", $pages);
            }
        }

        $shop = file_get_contents(base_path('../frontend/src/lib/format.js'));
        foreach ([ltrim(config('seo.shop.phone'), '+'), config('seo.shop.street'), ...config('seo.shop.links')] as $text) {
            $this->assertStringContainsString($text, $shop);
        }
    }

    public function test_private_pages_and_search_stay_off_google(): void
    {
        foreach (['/cart', '/checkout', '/account', '/order/RD-1', '/shop?q=vase'] as $path) {
            $this->get($path)->assertOk()->assertSee('content="noindex"', false)->assertDontSee('rel="canonical"', false);
        }
    }

    public function test_wrong_addresses_are_not_found(): void
    {
        $this->vase(['is_active' => false]);
        Category::where('slug', 'gifts')->update(['is_active' => false]);

        foreach (['/products/gold-vase', '/products/nothing', '/category/gifts', '/nothing', '/a/b/c'] as $path) {
            $this->get($path)->assertNotFound()->assertSee('Page not found')->assertSee('content="noindex"', false);
        }

        $this->get('/missing.png')->assertNotFound()->assertDontSee('id="root"', false);
        $this->getJson('/api/nothing')->assertNotFound()->assertJsonStructure(['message']);
        $this->get('/page/privacy')->assertStatus(301)->assertRedirect('/privacy-policy');
    }

    public function test_the_sitemap_lists_only_what_is_for_sale(): void
    {
        $this->vase();
        $this->vase(['name' => 'Old Lamp', 'is_active' => false, 'subcategory' => 'table-lamp']);
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent());
        $urls = array_map(strval(...), $xml->xpath('//*[local-name()="url"]/*[local-name()="loc"]'));

        $this->assertSame([
            ...array_map(fn (string $path): string => "https://shop.test{$path}", array_keys(config('seo.pages'))),
            'https://shop.test/category/home-decor',
            'https://shop.test/category/home-decor?sub=vase',
            'https://shop.test/products/gold-vase',
        ], $urls);
    }

    public function test_robots_opens_only_the_live_site_and_keeps_the_admin_secret(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://shop.test/sitemap.xml')->assertDontSee('secret-door-9');

        $this->app->detectEnvironment(fn (): string => 'local');
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->getContent());
        $this->get('/shop')->assertSee('content="noindex"', false);
    }

    public function test_the_website_asks_for_titles_while_moving_between_pages(): void
    {
        $this->vase();
        $this->getJson('/api/seo?path=/category/home-decor&sub=vase')->assertOk()->assertExactJson([
            'title' => 'Vases – Home Decor in Bangladesh | Royal DecorNest',
            'description' => 'Buy Vases online in Bangladesh from ৳1,500. Cash on Delivery in all 64 districts from Royal DecorNest.',
            'canonical' => 'https://shop.test/category/home-decor?sub=vase',
            'index' => true,
        ]);
        $this->getJson('/api/seo?path=/nothing')->assertOk()->assertJsonPath('index', false);
    }

    public function test_only_the_home_page_loads_the_first_slide_early(): void
    {
        $this->get('/')->assertOk()->assertSee('<link rel="preload" as="image" href="/storage/hero/crystal-gold-candleholder-trio.webp">', false);
        $this->get('/shop')->assertOk()->assertDontSee('rel="preload"', false);
    }
}
