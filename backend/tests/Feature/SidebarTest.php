<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Admin;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    /** Products is at the top, outside the groups, with Add product inside it. Only the open one is marked. */
    #[TestWith(['index', 'Products'])]
    #[TestWith(['create', 'Add product'])]
    public function test_products_are_one_tap_away(string $page, string $active): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get(ProductResource::getUrl($page, panel: 'admin'))->assertOk();

        $top = collect(Filament::getPanel('admin')->getNavigation())->first();
        $items = collect($top->getItems());

        $this->assertNull($top->getLabel());
        $this->assertSame(['Overview', 'Products'], $items->map(fn (NavigationItem $item) => $item->getLabel())->values()->all());

        $inside = collect($items->last()->getChildItems());
        $this->assertSame(['Add product'], $inside->map(fn (NavigationItem $item) => $item->getLabel())->values()->all());
        $this->assertSame([$active], $items->concat($inside)->filter(fn (NavigationItem $item) => $item->isActive())->map(fn (NavigationItem $item) => $item->getLabel())->values()->all());
    }
}
