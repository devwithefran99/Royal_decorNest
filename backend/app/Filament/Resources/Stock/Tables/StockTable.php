<?php

namespace App\Filament\Resources\Stock\Tables;

use App\Filament\Resources\Stock\StockActions;
use App\Filament\Resources\Stock\StockResource;
use App\Models\ProductVariant;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->notDeleted()->with('product'))
            ->defaultSort('stock')
            ->searchPlaceholder('Search name, code, design, colour or size')
            ->searchUsing(fn (Builder $query, string $search) => $query->matching($search))
            ->columns([
                Split::make([
                    ImageColumn::make('photo')->state(fn (ProductVariant $record): ?string => $record->photo())->disk('public')->visibility('public')->imageSize(48)->square()->grow(false),
                    Stack::make([
                        TextColumn::make('product.name')->weight(FontWeight::SemiBold)->searchable(),
                        TextColumn::make('kind')
                            ->state(fn (ProductVariant $record): string => $record->label().' · '.$record->product->code)
                            ->color('gray')
                            ->size('xs'),
                    ])->space(1),
                    TextColumn::make('stock')
                        ->formatStateUsing(fn (int $state): string => $state === 0 ? 'Finished' : "{$state} left")
                        ->badge()
                        ->color(fn (ProductVariant $record): string => StockResource::color($record))
                        ->sortable()
                        ->grow(false),
                ])->from('xs'),
            ])
            ->recordUrl(fn (ProductVariant $record): string => StockResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([StockActions::add(), StockActions::remove(), StockActions::count()])
                    ->icon(Heroicon::EllipsisVertical),
            ])
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedArchiveBox)
            ->emptyStateHeading('Nothing here')
            ->emptyStateDescription('Add products first, then their stock shows here.');
    }
}
