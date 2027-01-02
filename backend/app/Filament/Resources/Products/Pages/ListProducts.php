<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public function getSubheading(): ?string
    {
        return 'Tap a product to change it.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add product')->icon(Heroicon::OutlinedPlus)];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(Product::count() ?: null)
                ->badgeColor('gray'),
            'offer' => Tab::make('On offer')
                ->badge(Product::onOffer()->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->onOffer()),
            'low' => Tab::make('Low stock')
                ->badge(Product::lowStock()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->lowStock()),
            'off' => Tab::make('Not for sale')
                ->badge(Product::where('is_active', false)->count() ?: null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),
            'deleted' => Tab::make('Deleted')
                ->badge(Product::onlyTrashed()->count() ?: null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->onlyTrashed()),
        ];
    }
}
