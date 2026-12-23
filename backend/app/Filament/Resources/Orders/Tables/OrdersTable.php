<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Phone;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Also used on a customer's own page. */
class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('channel'))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search order, name or phone')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('customer_name')
                            ->placeholder('Walk-in customer')
                            ->weight(FontWeight::SemiBold)
                            ->searchable(),
                        TextColumn::make('number')
                            ->formatStateUsing(fn (Order $record): string => implode(' · ', array_filter([$record->number, $record->channel->name])))
                            ->color('gray')
                            ->size('xs')
                            ->searchable(),
                        TextColumn::make('created_at')->dateTime('j M, g:i A')->color('gray')->size('xs'),
                    ])->space(1),
                    TextColumn::make('customer_phone')
                        ->formatStateUsing(fn (?string $state): ?string => Phone::format($state))
                        ->color('gray')
                        ->searchable()
                        ->visibleFrom('md'),
                    Stack::make([
                        TextColumn::make('total')
                            ->formatStateUsing(fn (int $state): string => '৳'.number_format($state))
                            ->weight(FontWeight::SemiBold)
                            ->alignEnd(),
                        TextColumn::make('status')->badge()->alignEnd(),
                        TextColumn::make('is_manual')
                            ->state(fn (Order $record): ?string => $record->is_manual ? 'Manual' : null)
                            ->badge()
                            ->color('gray')
                            ->alignEnd(),
                    ])->space(1)->grow(false),
                ])->from('xs'),
            ])
            ->filters([
                SelectFilter::make('sales_channel_id')->label('Sold on')->relationship('channel', 'name'),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->emptyStateHeading('No orders here');
    }
}
