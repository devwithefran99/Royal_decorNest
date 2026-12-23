<?php

namespace App\Filament\Resources\Stock\Pages;

use App\Filament\Resources\Stock\StockResource;
use App\Models\ProductVariant;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStock extends ListRecords
{
    protected static string $resource = StockResource::class;

    public function getSubheading(): ?string
    {
        return 'One stock for the shop and all your pages.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'low' => Tab::make('Running low')
                ->badge(ProductVariant::ofActiveProducts()->lowStock()->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->ofActiveProducts()->lowStock()),
            'out' => Tab::make('Finished')
                ->badge(ProductVariant::ofActiveProducts()->outOfStock()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->ofActiveProducts()->outOfStock()),
        ];
    }
}
