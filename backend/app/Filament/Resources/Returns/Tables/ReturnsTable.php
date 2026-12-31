<?php

namespace App\Filament\Resources\Returns\Tables;

use App\Enums\ReturnReason;
use App\Filament\Resources\Returns\ReturnResource;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Each return is a card on phones: who, what came back, and if an exchange must still be sent. */
class ReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['order', 'items.orderItem', 'exchangeOrders']))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search order, name or phone')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('order.customer_name')
                            ->default('Walk-in customer')
                            ->weight(FontWeight::SemiBold)
                            ->searchable(['number', 'customer_name', 'customer_phone']),
                        TextColumn::make('products')
                            ->state(fn (OrderReturn $record): string => $record->items
                                ->map(fn (OrderReturnItem $item): string => "{$item->orderItem->product_name} × {$item->quantity}")
                                ->implode(', '))
                            ->limit(90)
                            ->color('gray')
                            ->wrap(),
                        TextColumn::make('info')
                            ->state(fn (OrderReturn $record): string => implode(' · ', array_filter([
                                $record->order->number, $record->reason->getLabel(), ($order = $record->replacement()) ? "Exchanged with {$order->number}" : null,
                            ])))
                            ->size('xs')
                            ->color('gray'),
                    ])->space(1),
                    Stack::make([
                        TextColumn::make('created_at')->since()->dateTimeTooltip('j M Y, g:i A')->size('xs')->color('gray')->alignEnd(),
                        TextColumn::make('state')
                            ->state(fn (OrderReturn $record): string => $record->waitsForReplacement() ? 'Send exchange' : 'Done')
                            ->badge()
                            ->color(fn (OrderReturn $record): string => $record->waitsForReplacement() ? 'warning' : 'success')
                            ->alignEnd(),
                    ])->space(2)->grow(false),
                ])->from('xs'),
            ])
            ->filters([SelectFilter::make('reason')->options(ReturnReason::class)])
            ->recordUrl(fn (OrderReturn $record): string => ReturnResource::getUrl('view', ['record' => $record]))
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedArrowUturnLeft)
            ->emptyStateHeading('No returns here')
            ->emptyStateDescription('When the rider brings something back, open the order and tap “Return / exchange”.');
    }
}
