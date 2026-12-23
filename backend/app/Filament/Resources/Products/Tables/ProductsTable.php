<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withSum('variants', 'stock'))
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Search name or code')
            ->columns([
                Split::make([
                    ImageColumn::make('image')->disk('public')->visibility('public')->imageSize(48)->square()->grow(false),
                    Stack::make([
                        TextColumn::make('name')->weight(FontWeight::SemiBold)->searchable()->sortable(),
                        TextColumn::make('code')->color('gray')->size('xs')->searchable(),
                    ])->space(1),
                    Stack::make([
                        TextColumn::make('price')
                            ->state(fn (Product $record): string => '৳'.number_format($record->sellingPrice()))
                            ->description(fn (Product $record): ?HtmlString => $record->hasActiveDiscount()
                                ? new HtmlString('<s>৳'.number_format($record->price).'</s>')
                                : null)
                            ->weight(FontWeight::SemiBold)
                            ->alignEnd(),
                        TextColumn::make('discount')
                            ->state(fn (Product $record): ?string => $record->hasActiveDiscount() ? $record->discountLabel() : null)
                            ->badge()
                            ->color('warning')
                            ->alignEnd(),
                        TextColumn::make('variants_sum_stock')
                            ->formatStateUsing(fn (Product $record): string => $record->is_active ? (int) $record->variants_sum_stock.' in stock' : 'Off')
                            ->badge()
                            ->color(fn (Product $record): string => match (true) {
                                ! $record->is_active => 'gray',
                                (int) $record->variants_sum_stock === 0 => 'danger',
                                default => 'success',
                            })
                            ->alignEnd(),
                    ])->space(1)->grow(false),
                ])->from('xs'),
            ])
            ->filters([
                SelectFilter::make('category')->options(Product::CATEGORIES),
                TernaryFilter::make('is_active')->label('For sale'),
            ])
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedCube)
            ->emptyStateHeading('No products yet')
            ->emptyStateDescription('Add your real products with how many you have now.');
    }
}
