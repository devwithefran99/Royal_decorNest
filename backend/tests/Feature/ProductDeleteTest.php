<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Stock\Pages\ListStock;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ProductDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Product $vase;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        $this->vase = Product::create(['name' => 'Gold Vase', 'price' => 1000]);
        $this->variant = $this->vase->variants()->create(['opening_stock' => 5]);
    }

    private function orderData(): array
    {
        return [
            'checkout_key' => (string) Str::uuid(), 'expected_total' => 1080, 'items' => [['variant_id' => $this->variant->id, 'quantity' => 1]],
            'name' => 'Rahim', 'phone' => '+8801712345678', 'district' => 'Dhaka', 'area' => 'Mirpur', 'address' => 'House 1, Road 2', 'zone' => 'inside',
        ];
    }

    private function deleteVase(): void
    {
        Livewire::test(ListProducts::class)->callAction(TestAction::make('delete')->table($this->vase))->assertNotified('Gold Vase deleted');
    }

    public function test_a_deleted_product_leaves_the_shop_and_the_lists(): void
    {
        $this->deleteVase();

        Livewire::test(ListProducts::class)->assertCanNotSeeTableRecords([$this->vase])
            ->set('activeTab', 'deleted')->assertCanSeeTableRecords([$this->vase]);
        Livewire::test(ListStock::class)->assertCanNotSeeTableRecords([$this->variant]);
        $this->assertSame(0, ProductVariant::ofActiveProducts()->count());
        $this->getJson('/api/catalog')->assertJsonCount(0, 'products');
        $this->postJson('/api/orders', $this->orderData())->assertStatus(422);
        $this->assertSame(0, Order::count());
    }

    public function test_its_old_orders_still_work(): void
    {
        $order = app(OrderService::class)->createFromWebsite($this->orderData());
        $this->deleteVase();
        app(OrderService::class)->confirm($order);

        $this->assertSame([OrderStatus::Confirmed, 4], [$order->fresh()->status, $this->variant->fresh()->stock]);
        $panel = Filament::getPanel('admin')->getUrl();
        foreach (['orders', "orders/{$order->id}", 'reports/sales', 'reports/products', 'stock-movements', "products/{$this->vase->id}/edit"] as $page) {
            $this->get("{$panel}/{$page}")->assertOk()->assertSee('Gold Vase');
        }
    }

    public function test_it_can_be_brought_back(): void
    {
        $this->deleteVase();
        $new = Product::create(['name' => 'Gold Vase', 'price' => 1]); // the address of the deleted one is kept for it
        $this->assertNotSame($this->vase->slug, $new->slug);

        Livewire::test(ListProducts::class)->set('activeTab', 'deleted')->callAction(TestAction::make('restore')->table($this->vase));
        $this->getJson('/api/catalog')->assertJsonPath('products.0.slug', 'gold-vase')->assertJsonPath('products.0.variants.0.available', 5);
    }

    public function test_only_the_super_admin_can_delete(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(ListProducts::class)->assertActionHidden(TestAction::make('delete')->table($this->vase));

        $this->vase->delete();
        Livewire::test(EditProduct::class, ['record' => $this->vase->id])->assertActionHidden('restore');
    }
}
