<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductActions;
use App\Models\Category;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** A simple list: photo, name, price and stock on one line, stacked on phones. */
class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['variants', 'categoryRecord']))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search name or code')
            ->columns([
                // In a layout component, so rows are drawn by the view instead of as table cells
                Stack::make([
                    ViewColumn::make('name')
                        ->view('filament.products.row')
                        ->searchable(['name', 'code']),
                ]),
            ])
            ->recordClasses('rd-product-record rd-has-delete')
            ->recordActions([ProductActions::delete()->iconButton(), ProductActions::restore()->button()])
            ->filters([
                SelectFilter::make('category')->options(fn (): array => Category::options()),
            ])
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedCube)
            ->emptyStateHeading('No products here')
            ->emptyStateDescription('Products you add show up here with their photo, price and stock.');
    }
}
