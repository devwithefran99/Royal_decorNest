<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** A short line per order, with Confirm, Cancel and Delete. Everything else is on the order's page. Also used on a customer's own page. */
class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['channel', 'items.variant.product', 'returns'])->withPastDeliveries())
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search order, name or phone')
            ->columns([
                // In a layout component, so rows are drawn by the view instead of as table cells
                Stack::make([
                    ViewColumn::make('number')
                        ->view('filament.orders.row')
                        ->searchable(['number', 'customer_name', 'customer_phone']),
                ]),
            ])
            ->recordClasses('rd-product-record rd-order-record')
            ->recordActions(OrderActions::forList())
            ->filters([
                SelectFilter::make('sales_channel_id')->label('Sold on')->relationship('channel', 'name'),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->emptyStateHeading('No orders here');
    }
}
